<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\PlayerProfile;
use App\Support\PandokiRanks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PandokiTeamHorizonController extends Controller {
    private function actor(Request $r):User {
        $actor=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
        abort_unless(PandokiRanks::canModerate($actor),403);return $actor;
    }
    private function audit(User $actor,User $target,string $kind,string $reason):void {
        DB::table('pandoki_moderation_actions')->insert(['actor_id'=>$actor->id,'subject_id'=>$target->id,'kind'=>$kind,'reason'=>$reason,'created_at'=>now()]);
    }
    public function index(Request $r) {
        abort_unless(PandokiRanks::canModerate($r->user()),403);
        $v=$r->validate(['q'=>'nullable|string|max:20|regex:/\A[A-Za-z0-9_]+\z/']);
        $players=DB::table('users as u')->join('player_profiles as p','p.user_id','=','u.id')->leftJoin('pandoki_presences as w','w.user_id','=','u.id')->whereNotNull('p.avatar_created_at')->select('u.id','u.name','u.role','p.coins','p.level','p.experience','w.region','w.last_seen_at');
        if(!empty($v['q']))$players->where('u.username_key','like',strtolower($v['q']).'%');
        $events=DB::table('pandoki_events')->orderByDesc('id')->limit(15)->get();
        $tickets=DB::table('pandoki_tickets as t')->join('users as u','u.id','=','t.user_id')->where('t.status','open')->orderBy('t.id')->limit(40)->select('t.*','u.name','u.role')->get()->filter(fn($t)=>PandokiRanks::canActOn($r->user(),(object)['id'=>$t->user_id,'role'=>$t->role]));
        $items=array_filter(config('adventure.items'),fn($i)=>empty($i['club_only'])&&empty($i['beta_only'])&&empty($i['team_only'])&&empty($i['event_only'])&&empty($i['album_only'])&&empty($i['quest_only'])&&empty($i['craft_only'])&&($i['price']??999)<=50);
        return view('pandoki_team_horizon',['players'=>$players->orderBy('u.name')->paginate(20)->withQueryString(),'q'=>$v['q']??'','events'=>$events,'tickets'=>$tickets,'items'=>$items,'actor'=>$r->user(),'config'=>config('pandoki_horizon')]);
    }
    public function event(Request $r) {
        $cfg=config('pandoki_horizon');$v=$r->validate(['kind'=>['required',Rule::in(array_keys($cfg['events']))],'region'=>['required',Rule::in($cfg['event_regions'])],'duration'=>['required',Rule::in([10,15,30])]]);
        DB::transaction(function()use($r,$v){
            $actor=$this->actor($r);DB::table('pandoki_settings')->where('id',1)->lockForUpdate()->first();
            abort_if(DB::table('pandoki_events')->whereNull('cancelled_at')->where('ends_at','>',now())->exists(),422,'Ein Event ist bereits aktiv.');
            abort_if(DB::table('pandoki_events')->where('actor_id',$actor->id)->where('created_at','>=',now()->subDay())->count()>=3,429,'Maximal drei Events in 24 Stunden.');
            DB::table('pandoki_events')->insert(['actor_id'=>$actor->id,'kind'=>$v['kind'],'region'=>$v['region'],'created_at'=>now(),'ends_at'=>now()->addMinutes((int)$v['duration'])]);
        },3);
        return back()->with('moderation_status','Team-Event gestartet.');
    }
    public function stop(Request $r,int $event) {
        DB::transaction(function()use($r,$event){
            $actor=$this->actor($r);$e=DB::table('pandoki_events')->where('id',$event)->lockForUpdate()->first();abort_unless($e,404);
            abort_unless((int)$e->actor_id===$actor->id||in_array($actor->role,['founder','administrator'],true),403);
            DB::table('pandoki_events')->where('id',$event)->whereNull('cancelled_at')->update(['cancelled_at'=>now(),'cancelled_by'=>$actor->id]);
        },3);
        return back()->with('moderation_status','Event beendet.');
    }
    public function ticket(Request $r,int $ticket) {
        $v=$r->validate(['reply'=>'required|string|min:5|max:500']);
        DB::transaction(function()use($r,$ticket,$v){
            $actor=$this->actor($r);$t=DB::table('pandoki_tickets')->where('id',$ticket)->lockForUpdate()->first();abort_unless($t&&$t->status==='open',404);
            $u=User::whereKey($t->user_id)->firstOrFail();abort_unless(PandokiRanks::canActOn($actor,$u),403);
            DB::table('pandoki_tickets')->where('id',$ticket)->update(['reply'=>$v['reply'],'status'=>'closed','resolved_by'=>$actor->id,'resolved_at'=>now()]);
            $this->audit($actor,$u,'ticket','Ticket #'.$ticket);
        },3);
        return back()->with('moderation_status','Ticket beantwortet.');
    }
    public function player(Request $r,int $target) {
        $v=$r->validate(['kind'=>['required',Rule::in(['relocate','gift'])],'reason'=>'required|string|min:5|max:32','item'=>'nullable|string|max:32']);
        DB::transaction(function()use($r,$target,$v){
            $actor=$this->actor($r);$u=User::whereKey($target)->lockForUpdate()->firstOrFail();abort_unless(PandokiRanks::canActOn($actor,$u),403);
            $p=PlayerProfile::where('user_id',$target)->lockForUpdate()->firstOrFail();abort_unless($p->avatar_created_at,422);
            $count=DB::table('pandoki_moderation_actions')->where(['actor_id'=>$actor->id,'kind'=>$v['kind']])->where('created_at','>=',now()->subDay())->count();
            abort_if($count>=($v['kind']==='gift'?3:10),429,'Team-Tageslimit erreicht.');
            if($v['kind']==='relocate'){
                abort_unless(DB::table('pandoki_presences')->where('user_id',$target)->where('last_seen_at','>=',now()->subSeconds(18))->exists(),422,'Dieser Panda ist nicht online.');
                DB::table('pandoki_presences')->where('user_id',$target)->update(['region'=>'glade','room_owner'=>0,'home_room'=>'hall','spectating'=>false,'x'=>480,'y'=>440,'emote'=>null,'emote_until'=>null]);
                $reason=$v['reason'];
            }else{
                $key=$v['item']??'';$item=config('adventure.items')[$key]??null;
                abort_unless($item&&empty($item['club_only'])&&empty($item['beta_only'])&&empty($item['team_only'])&&empty($item['event_only'])&&empty($item['album_only'])&&empty($item['quest_only'])&&empty($item['craft_only'])&&($item['price']??999)<=50,403,'Nur normale günstige Shop-Gegenstände.');
                abort_unless(DB::table('pandoki_items')->insertOrIgnore(['user_id'=>$target,'item'=>$key]),422,'Gegenstand bereits vorhanden.');
                $reason=mb_substr($key.' · '.$v['reason'],0,64);
            }
            $this->audit($actor,$u,$v['kind'],$reason);
        },3);
        return back()->with('moderation_status','Spieleraktion ausgeführt und protokolliert.');
    }
}
