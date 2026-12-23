<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\PlayerProfile;
use App\Support\PandokiRanks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PandokiNextAdminController extends Controller {
    private function actor(Request $r):User {
        $actor=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless(PandokiRanks::canModerate($actor),403);return $actor;
    }
    private function audit(User $actor,User $subject,string $kind,string $reason):void {
        DB::table('pandoki_moderation_actions')->insert(['actor_id'=>$actor->id,'subject_id'=>$subject->id,'kind'=>$kind,'reason'=>$reason,'created_at'=>now()]);
    }
    public function index(Request $r) {
        $v=$r->validate(['q'=>'nullable|string|max:20|regex:/\A[A-Za-z0-9_]+\z/']);
        $q=DB::table('users as u')->join('player_profiles as p','p.user_id','=','u.id')->leftJoin('pandoki_presences as w','w.user_id','=','u.id')->leftJoin('pandoki_next_sanctions as s','s.user_id','=','u.id')->leftJoin('pandoki_club_memberships as c','c.user_id','=','u.id')
          ->select('u.id','u.name','u.role','w.region','w.last_seen_at','s.until','c.plan','c.status','c.source','c.expires_at');
        if(!empty($v['q']))$q->where('u.username_key','like',strtolower($v['q']).'%');
        $regions=DB::table('pandoki_presences')->where('last_seen_at','>=',now()->subSeconds(18))->where('spectating',false)->whereNotIn('region',['home','tutorial'])->groupBy('region')->selectRaw('region,count(*) as total')->get();
        return view('pandoki_next_admin',['actor'=>$r->user(),'q'=>$v['q']??'','players'=>$q->orderBy('u.name')->paginate(20)->withQueryString(),'regions'=>$regions,'sanctions'=>DB::table('pandoki_next_sanctions')->where('until','>',now())->count(),'total'=>User::count(),'announcements'=>config('pandoki_next.announcements')]);
    }
    public function announce(Request $r) {
        $v=$r->validate(['kind'=>['required',Rule::in(array_keys(config('pandoki_next.announcements')))]]);
        DB::transaction(function() use($r,$v){
            $actor=$this->actor($r);
            abort_if(!in_array($actor->role,['founder','administrator'],true),403);
            DB::table('pandoki_settings')->where('id',1)->lockForUpdate()->first();
            abort_if(DB::table('pandoki_next_announcements')->where('ends_at','>',now())->exists(),422,'Eine Durchsage ist bereits aktiv.');
            DB::table('pandoki_next_announcements')->insert(['actor_id'=>$actor->id,'kind'=>$v['kind'],'created_at'=>now(),'ends_at'=>now()->addMinutes(3)]);
            $this->audit($actor,$actor,'announcement',$v['kind']);
        },3);
        return back()->with('moderation_status','Durchsage für drei Minuten veröffentlicht.');
    }
    public function action(Request $r,int $target) {
        $v=$r->validate(['kind'=>'required|in:warn,ban1h,ban24h,unban,teleport,observe,club_grant,club_revoke','reason'=>'required|in:spam,harassment,rule_violation,support,other','plan'=>['nullable',Rule::in(array_keys(config('pandoki_club.plans')))]]);
        DB::transaction(function()use($r,$target,$v){
            $actor=$this->actor($r);$u=User::whereKey($target)->lockForUpdate()->firstOrFail();abort_unless(PandokiRanks::canActOn($actor,$u),403);
            $profiles=PlayerProfile::whereIn('user_id',[$actor->id,$target])->orderBy('user_id')->lockForUpdate()->get()->keyBy('user_id');$p=$profiles->get($target);abort_unless($p,422);
            $kind=$v['kind'];$reason=$v['reason'];
            if($kind==='warn'){
                $n=json_decode(DB::table('pandoki_next_data')->where('user_id',$target)->value('data')??'{}',true)?:[];
                $n['warning']=['reason'=>$reason,'until'=>now()->addMinutes(15)->timestamp];DB::table('pandoki_next_data')->updateOrInsert(['user_id'=>$target],['data'=>json_encode($n)]);
            }elseif(in_array($kind,['ban1h','ban24h','unban'],true)){
                if($kind==='unban')DB::table('pandoki_next_sanctions')->where('user_id',$target)->delete();
                else{DB::table('pandoki_next_sanctions')->updateOrInsert(['user_id'=>$target],['until'=>now()->addHours($kind==='ban1h'?1:24),'actor_id'=>$actor->id,'reason'=>$reason,'created_at'=>now()]);DB::table('pandoki_presences')->where('user_id',$target)->delete();}
            }elseif(in_array($kind,['teleport','observe'],true)){
                $pos=DB::table('pandoki_presences')->where('user_id',$target)->where('last_seen_at','>=',now()->subSeconds(18))->where('spectating',false)->first();
                $reg=config('adventure.regions.'.($pos->region??'none'));
                abort_unless($pos&&!in_array($pos->region,['home','tutorial'],true)&&$reg&&empty($reg['club_only'])&&empty($reg['story_unlock'])&&empty($reg['night_only']),422,'Nur öffentliche, freie Gebiete und aktive Spieler.');
                abort_unless($profiles->get($actor->id)?->avatar_created_at,422,'Erstelle zuerst deinen Panda.');
                abort_unless(DB::table('pandoki_presences')->where('user_id',$actor->id)->exists(),422,'Betritt zuerst die Spielwelt.');
                DB::table('pandoki_presences')->where('user_id',$actor->id)->update(['region'=>$pos->region,'room_owner'=>0,'home_room'=>'hall','x'=>$pos->x,'y'=>$pos->y,'spectating'=>$kind==='observe','emote'=>null,'emote_until'=>null,'move_ms'=>0,'last_seen_at'=>now()]);
            }else{
                abort_unless(in_array($actor->role,['founder','administrator'],true),403);
                $m=DB::table('pandoki_club_memberships')->where('user_id',$target)->lockForUpdate()->first();
                abort_if($m&&str_starts_with($m->source,'stripe'),422,'Zahlungsanbieter-Mitgliedschaften nicht manuell ändern.');
                if($kind==='club_revoke')DB::table('pandoki_club_memberships')->where('user_id',$target)->where('source','manual')->update(['status'=>'cancelled','updated_at'=>now()]);
                else{
                    $plan=$v['plan']??null;$cfg=config('pandoki_club.plans.'.$plan);abort_unless($plan&&$cfg,422,'Wähle die Laufzeit.');
                    DB::table('pandoki_club_memberships')->updateOrInsert(['user_id'=>$target],['plan'=>$plan,'status'=>'active','lifetime'=>$cfg['months']===null,'expires_at'=>$cfg['months']===null?null:now()->addMonthsNoOverflow($cfg['months']),'source'=>'manual','created_at'=>now(),'updated_at'=>now()]);
                    $reason=$plan.':'.$reason;
                }
            }
            $this->audit($actor,$u,$kind,$reason);
        },3);
        return back()->with('moderation_status','Aktion gespeichert und protokolliert.');
    }
}
