<?php
namespace App\Http\Controllers;

use App\Support\PandokiClub;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

/**
 * Test checkout only. Real money is deliberately impossible in this release.
 * Stripe is an optional dependency; normal gameplay does not require it.
 */
class ClubBillingController extends Controller {
    private function stripe(): \Stripe\StripeClient {
        abort_unless(PandokiClub::enabled(),503,'Der Zahlungs-Testmodus ist nicht konfiguriert.');
        return new \Stripe\StripeClient(config('pandoki_club.stripe_secret'));
    }
    public function index(Request $r) {
        return view('pandoki_club',['club'=>PandokiClub::info((int)$r->user()->id)]);
    }
    public function checkout(Request $r) {
        $stripe=$this->stripe();
        $v=$r->validate(['plan'=>['required',Rule::in(array_keys(config('pandoki_club.plans')))],'adult_test'=>'accepted']);
        $id=(int)$r->user()->id;$key=$v['plan'];$plan=config('pandoki_club.plans')[$key];
        $order=DB::transaction(function()use($id,$key,$plan){
            DB::table('users')->where('id',$id)->lockForUpdate()->first();
            abort_if(PandokiClub::active($id),409,'Du besitzt bereits eine aktive Mitgliedschaft.');
            $existing=DB::table('pandoki_club_orders')->where(['user_id'=>$id,'status'=>'pending'])->first();
            if($existing){abort_unless($existing->plan===$key,409,'Du hast bereits einen offenen Test-Checkout.');return $existing;}
            $order=['id'=>(string)Str::uuid(),'user_id'=>$id,'plan'=>$key,'amount'=>$plan['amount'],'status'=>'pending','created_at'=>now(),'updated_at'=>now()];
            DB::table('pandoki_club_orders')->insert($order);return (object)$order;
        },3);
        if(!empty($order->session_id)){
            $old=$stripe->checkout->sessions->retrieve($order->session_id);
            if($old->status==='open'&&$old->url)return redirect()->away($old->url);
            if($old->status==='expired'){DB::table('pandoki_club_orders')->where(['id'=>$order->id,'status'=>'pending'])->update(['status'=>'expired','updated_at'=>now()]);return redirect()->route('pandoki.club')->with('club_notice','Test-Checkout abgelaufen. Du kannst einen neuen starten.');}
            return redirect()->route('pandoki.club')->with('club_notice','Status wird durch den Zahlungsanbieter bestätigt.');
        }
        // Fail closed if a pending order lost its checkout response beyond Stripe's idempotency window.
        abort_if(Carbon::parse($order->created_at)->addHours(20)->isPast(),409,'Dieser Testauftrag muss vom Betreiber geprüft werden.');
        // Stable parameters and an idempotency key prevent duplicate checkout creation.
        $metadata=['order_id'=>$order->id,'plan'=>$key];
        $price=['currency'=>'eur','unit_amount'=>$plan['amount'],'product_data'=>['name'=>'Pandoki Club – '.$plan['name'].' (TEST)']];
        if($plan['months'])$price['recurring']=['interval'=>'month','interval_count'=>$plan['months']];
        $params=['mode'=>$plan['months']?'subscription':'payment','line_items'=>[['price_data'=>$price,'quantity'=>1]],'client_reference_id'=>$order->id,'metadata'=>$metadata,
            'success_url'=>route('pandoki.club',['return'=>'checkout']),'cancel_url'=>route('pandoki.club',['return'=>'cancelled'])];
        $customer=DB::table('pandoki_club_memberships')->where('user_id',$id)->where('source','stripe_test')->value('customer_id');
        if($customer)$params['customer']=$customer;else{$params['customer_email']=$r->user()->email;if(!$plan['months'])$params['customer_creation']='always';}
        if($plan['months'])$params['subscription_data']=['metadata'=>$metadata];else $params['payment_intent_data']=['metadata'=>$metadata];
        // Never allow actual live keys. Customer uses Stripe's hosted test form.
        $session=$stripe->checkout->sessions->create($params,['idempotency_key'=>'pandoki-test-'.$order->id]);
        abort_unless($session->livemode===false&&$session->url,503,'Test-Checkout konnte nicht erzeugt werden.');
        DB::table('pandoki_club_orders')->where('id',$order->id)->update(['session_id'=>$session->id,'session_url'=>$session->url,'updated_at'=>now()]);
        return redirect()->away($session->url);
    }
    public function portal(Request $r) {
        $stripe=$this->stripe();
        $customer=DB::table('pandoki_club_memberships')->where('user_id',$r->user()->id)->where('source','stripe_test')->value('customer_id');
        abort_unless($customer,404,'Keine Test-Mitgliedschaft gefunden.');
        $session=$stripe->billingPortal->sessions->create(['customer'=>$customer,'return_url'=>route('pandoki.club')]);
        return redirect()->away($session->url);
    }
    private function period($sub): int {
        return (int)($sub->items->data[0]->current_period_end??$sub->current_period_end??0);
    }
    public function webhook(Request $r) {
        $stripe=$this->stripe();
        try{$e=\Stripe\Webhook::constructEvent($r->getContent(),(string)$r->header('Stripe-Signature'),config('pandoki_club.webhook_secret'));}catch(\UnexpectedValueException|\Stripe\Exception\SignatureVerificationException $ex){return response('Invalid signature',400);}
        if($e->livemode!==false)return response('Test events only',400);
        DB::transaction(function()use($e,$stripe){
            if(!DB::table('pandoki_club_events')->insertOrIgnore(['id'=>$e->id,'created_at'=>now()]))return;
            $o=$e->data->object;
            if(in_array($e->type,['checkout.session.completed','checkout.session.async_payment_succeeded','checkout.session.expired'],true)){
                $orderId=$o->metadata->order_id??null;if(!$orderId)return;
                $order=DB::table('pandoki_club_orders')->where('id',$orderId)->lockForUpdate()->first();if(!$order||$order->status!=='pending')return;
                if($order->session_id&&$order->session_id!==$o->id)return;
                if($e->type==='checkout.session.expired'){DB::table('pandoki_club_orders')->where('id',$orderId)->update(['status'=>'expired','updated_at'=>now()]);return;}
                $plan=config('pandoki_club.plans')[$order->plan]??null;
                if(!$plan||$o->payment_status!=='paid'||$o->currency!=='eur'||(int)$o->amount_total!==(int)$order->amount||$o->mode!==($plan['months']?'subscription':'payment'))return;
                DB::table('users')->where('id',$order->user_id)->lockForUpdate()->first();
                if(PandokiClub::active((int)$order->user_id))return;
                $expiry=null;
                if($plan['months']){
                    if(!$o->subscription)return;$sub=$stripe->subscriptions->retrieve($o->subscription);
                    if($sub->livemode!==false||$sub->status!=='active'||$this->period($sub)<=time())return;
                    $expiry=Carbon::createFromTimestamp($this->period($sub),'UTC');
                }else{if(!$o->payment_intent)return;$intent=$stripe->paymentIntents->retrieve($o->payment_intent);if($intent->livemode!==false||$intent->status!=='succeeded'||(int)$intent->amount_received!==(int)$order->amount)return;}
                DB::table('pandoki_club_memberships')->updateOrInsert(['user_id'=>$order->user_id],['plan'=>$order->plan,'source'=>'stripe_test','status'=>'active','lifetime'=>!$plan['months'],'expires_at'=>$expiry,
                    'customer_id'=>$o->customer,'subscription_id'=>$o->subscription??null,'payment_intent'=>$o->payment_intent??null,'created_at'=>now(),'updated_at'=>now()]);
                DB::table('pandoki_club_orders')->where('id',$orderId)->update(['session_id'=>$o->id,'status'=>'paid','updated_at'=>now()]);return;
            }
            if(in_array($e->type,['invoice.paid','customer.subscription.updated','customer.subscription.deleted'],true)){
                $sid=$e->type==='invoice.paid'?($o->parent->subscription_details->subscription??$o->subscription??null):$o->id;if(!$sid)return;
                $membership=DB::table('pandoki_club_memberships')->where('subscription_id',$sid)->where('source','stripe_test')->lockForUpdate()->first();if(!$membership)return;
                $sub=$stripe->subscriptions->retrieve($sid);if($sub->livemode!==false)return;
                $period=$this->period($sub);
                if(in_array($sub->status,['canceled','unpaid','incomplete_expired'],true))DB::table('pandoki_club_memberships')->where('subscription_id',$sid)->update(['status'=>'ended','updated_at'=>now()]);
                elseif($e->type==='invoice.paid'&&$sub->status==='active'&&$period>time())DB::table('pandoki_club_memberships')->where('subscription_id',$sid)->update(['status'=>'active','expires_at'=>Carbon::createFromTimestamp($period,'UTC'),'updated_at'=>now()]);
                return;
            }
            if($e->type==='charge.refunded'&&$o->refunded&&$o->payment_intent){
                DB::table('pandoki_club_memberships')->where('payment_intent',$o->payment_intent)->where('source','stripe_test')->update(['status'=>'refunded','updated_at'=>now()]);
            }
        },3);
        return response('OK',200);
    }
}
