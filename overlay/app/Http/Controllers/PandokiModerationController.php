<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PlayerProfile;
use App\Support\PandokiRanks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class PandokiModerationController extends Controller
{
    private function actor(Request $request): User {
        $actor=User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless(PandokiRanks::canModerate($actor),403);
        return $actor;
    }
    private function target(User $actor,int $id): User {
        $target=User::whereKey($id)->firstOrFail();
        abort_unless(PandokiRanks::canActOn($actor,$target),403,'Du darfst diesen Rang nicht moderieren.');
        return $target;
    }
    private function audit(User $actor,User $subject,string $kind,string $reason,?int $message=null,?int $amount=null,?string $token=null): void {
        DB::table('pandoki_moderation_actions')->insert(['actor_id'=>$actor->id,'subject_id'=>$subject->id,'kind'=>$kind,'reason'=>$reason,'message_id'=>$message,'amount'=>$amount,'request_key'=>$token,'created_at'=>now()]);
    }
    private function mute(User $subject,int $minutes): void {
        PlayerProfile::where('user_id',$subject->id)->lockForUpdate()->firstOrFail();
        DB::table('pandoki_adventures')->insertOrIgnore(['user_id'=>$subject->id]);
        DB::table('pandoki_adventures')->where('user_id',$subject->id)->update(['muted_until'=>now()->addMinutes($minutes)]);
        DB::table('pandoki_presences')->where('user_id',$subject->id)->update(['emote'=>null,'emote_until'=>null]);
    }
    public function index(Request $request) {
        $input=$request->validate(['player'=>['nullable','string','max:20'],'tab'=>['nullable',Rule::in(['overview','chat','players','credits','audit'])]]);
        $actor=$request->user();$tab=$input['tab']??'overview';$search=trim($input['player']??'');
        $limits=PandokiRanks::creditLimits($actor);
        $spent=(int)DB::table('pandoki_moderation_actions')->where(['actor_id'=>$actor->id,'kind'=>'credit'])->where('created_at','>=',now('Europe/Berlin')->startOfDay()->utc())->sum('amount');
        $openChats=DB::table('pandoki_chat_reports')->where('status','open')->count();
        $openPlayers=DB::table('pandoki_reports')->where('status','open')->count();
        $activeMutes=DB::table('pandoki_adventures')->where('muted_until','>',now())->count();
        $online=DB::table('pandoki_presences')->where('last_seen_at','>=',now()->subSeconds(18))->count();
        $reports=DB::table('pandoki_reports as r')->join('users as reporter','r.reporter_id','=','reporter.id')->join('users as target','r.target_id','=','target.id')
            ->where('r.status','open')->orderBy('r.created_at')->select('r.*','reporter.name as reporter_name','target.name as target_name','target.role as target_role')->limit(30)->get();
        $chatReports=DB::table('pandoki_chat_reports as r')->join('pandoki_chat_messages as m','r.message_id','=','m.id')->join('users as reporter','r.reporter_id','=','reporter.id')->join('users as sender','m.sender_id','=','sender.id')
            ->where('r.status','open')->orderBy('r.created_at')->select('r.*','reporter.name as reporter_name','sender.name as sender_name','sender.id as sender_id','sender.role as sender_role','m.body','m.region','m.hidden_at')->limit(30)->get();
        $q=DB::table('pandoki_chat_messages as m')->join('users as u','u.id','=','m.sender_id')->where('m.created_at','>=',now()->subDay());
        if($search!=='')$q->where('u.username_key',strtolower($search));
        $messages=$q->orderByDesc('m.id')->limit(60)->select('m.*','u.name','u.role','u.is_beta_tester','u.is_premium')->get();
        $players=DB::table('users as u')->join('player_profiles as p','p.user_id','=','u.id')->leftJoin('pandoki_adventures as a','a.user_id','=','u.id')->leftJoin('pandoki_presences as presence','presence.user_id','=','u.id')->whereNotNull('p.avatar_created_at');
        if($search!=='')$players->where('u.username_key',strtolower($search));
        else $players->where(function($q){$q->where('presence.last_seen_at','>=',now()->subSeconds(18))->orWhere('a.muted_until','>',now());});
        $players=$players->select('u.id','u.name','u.role','u.is_beta_tester','u.is_premium','p.coins','p.level','a.muted_until','presence.region','presence.last_seen_at')->orderBy('u.name')->limit(60)->get();
        $audit=DB::table('pandoki_moderation_actions as a')->join('users as actor','a.actor_id','=','actor.id')->join('users as subject','a.subject_id','=','subject.id')
            ->select('a.*','actor.name as actor_name','subject.name as subject_name')->orderByDesc('a.id')->limit(60)->get();
        return view('pandoki_reports',compact('actor','tab','search','limits','spent','openChats','openPlayers','activeMutes','online','reports','chatReports','messages','players','audit'));
    }
    public function resolve(Request $request,int $report) {
        $d=$request->validate(['decision'=>['required',Rule::in(['dismiss','mute'])]]);
        DB::transaction(function()use($request,$report,$d){
            $actor=$this->actor($request);
            $record=DB::table('pandoki_reports')->where('id',$report)->lockForUpdate()->first();
            abort_unless($record&&$record->status==='open',404);
            $target=$this->target($actor,(int)$record->target_id);
            if($d['decision']==='mute')$this->mute($target,1440);
            DB::table('pandoki_reports')->where('id',$report)->update(['status'=>$d['decision'],'resolved_at'=>now(),'resolved_by'=>$actor->id]);
            $this->audit($actor,$target,$d['decision']==='mute'?'mute_1440':'dismiss_report','player_report');
        },3);
        return redirect()->route('pandoki.reports')->with('moderation_status','Spielermeldung bearbeitet.');
    }
    public function resolveChat(Request $request,int $report) {
        $d=$request->validate(['decision'=>['required',Rule::in(['dismiss','hide','mute15','mute60','mute1440'])]]);
        DB::transaction(function()use($request,$report,$d){
            $actor=$this->actor($request);$r=DB::table('pandoki_chat_reports')->where('id',$report)->lockForUpdate()->first();
            abort_unless($r&&$r->status==='open',404);
            $m=DB::table('pandoki_chat_messages')->where('id',$r->message_id)->lockForUpdate()->first();
            abort_unless($m,404);$target=$this->target($actor,(int)$m->sender_id);
            $decision=$d['decision'];
            if($decision!=='dismiss') {
                DB::table('pandoki_chat_messages')->where('id',$m->id)->update(['hidden_at'=>now(),'hidden_by'=>$actor->id]);
                if(str_starts_with($decision,'mute'))$this->mute($target,(int)substr($decision,4));
                // Resolves duplicate reports about the same removed message.
                DB::table('pandoki_chat_reports')->where('message_id',$m->id)->where('status','open')->update(['status'=>$decision,'resolved_at'=>now(),'resolved_by'=>$actor->id]);
            }else DB::table('pandoki_chat_reports')->where('id',$r->id)->update(['status'=>'dismiss','resolved_at'=>now(),'resolved_by'=>$actor->id]);
            $this->audit($actor,$target,$decision,'chat_report',(int)$m->id);
        },3);
        return redirect()->route('pandoki.reports')->with('moderation_status','Chatmeldung bearbeitet.');
    }
    public function hideChat(Request $request,int $message) {
        DB::transaction(function()use($request,$message){
            $actor=$this->actor($request);$m=DB::table('pandoki_chat_messages')->where('id',$message)->lockForUpdate()->first();abort_unless($m,404);
            $target=$this->target($actor,(int)$m->sender_id);
            if($m->hidden_at)return;
            DB::table('pandoki_chat_messages')->where('id',$message)->update(['hidden_at'=>now(),'hidden_by'=>$actor->id]);
            DB::table('pandoki_chat_reports')->where('message_id',$message)->where('status','open')->update(['status'=>'hide','resolved_at'=>now(),'resolved_by'=>$actor->id]);
            $this->audit($actor,$target,'hide','chat_review',$message);
        },3);
        return redirect()->route('pandoki.reports',['tab'=>'chat'])->with('moderation_status','Nachricht verborgen.');
    }
    public function playerAction(Request $request,int $target) {
        $d=$request->validate(['decision'=>['required',Rule::in(['mute15','mute60','mute1440','unmute'])],'reason'=>['required',Rule::in(['spam','harassment','personal','other'])]]);
        DB::transaction(function()use($request,$target,$d){
            $actor=$this->actor($request);$subject=$this->target($actor,$target);
            if($d['decision']==='unmute'){
                PlayerProfile::where('user_id',$subject->id)->lockForUpdate()->firstOrFail();
                DB::table('pandoki_adventures')->where('user_id',$subject->id)->update(['muted_until'=>null]);
            }else $this->mute($subject,(int)substr($d['decision'],4));
            $this->audit($actor,$subject,$d['decision'],$d['reason']);
        },3);
        return redirect()->route('pandoki.reports',['tab'=>'players'])->with('moderation_status','Kommunikationsstatus aktualisiert.');
    }
    public function credits(Request $request) {
        $d=$request->validate(['player'=>['required','string','min:3','max:20'],'amount'=>['required','integer','min:1','max:1000'],'reason'=>['required',Rule::in(['event','support','contest','compensation'])],'request_key'=>['required','uuid']]);
        $result=DB::transaction(function()use($request,$d){
            // Serializes the per-moderator daily budget and idempotency checks.
            $actor=$this->actor($request);
            $subject=User::where('username_key',strtolower(trim($d['player'])))->firstOrFail();
            abort_unless(PandokiRanks::canActOn($actor,$subject),403,'Du darfst keine Credits an dich selbst oder gleich-/höhergestellte Teammitglieder geben.');
            $existing=DB::table('pandoki_moderation_actions')->where('request_key',$d['request_key'])->first();
            if($existing){
                abort_unless((int)$existing->actor_id===(int)$actor->id&&(int)$existing->subject_id===(int)$subject->id&&(int)$existing->amount===(int)$d['amount']&&$existing->kind==='credit'&&$existing->reason===$d['reason'],409,'Diese Anfragenummer ist bereits vergeben.');
                return 'Diese Gutschrift wurde bereits ausgeführt.';
            }
            $limits=PandokiRanks::creditLimits($actor);
            $spent=(int)DB::table('pandoki_moderation_actions')->where(['actor_id'=>$actor->id,'kind'=>'credit'])->where('created_at','>=',now('Europe/Berlin')->startOfDay()->utc())->sum('amount');
            abort_if((int)$d['amount']>$limits['per_grant']||$spent+(int)$d['amount']>$limits['per_day'],422,'Das Credits-Limit wird überschritten.');
            $p=PlayerProfile::where('user_id',$subject->id)->lockForUpdate()->firstOrFail();abort_unless($p->avatar_created_at,422,'Der Panda hat noch keinen Charakter.');
            $p->coins+=(int)$d['amount'];$p->save();$this->audit($actor,$subject,'credit',$d['reason'],null,(int)$d['amount'],$d['request_key']);
            return $d['amount'].' Credits an '.$subject->name.' gutgeschrieben.';
        },3);
        return redirect()->route('pandoki.reports',['tab'=>'credits'])->with('moderation_status',$result);
    }
}
