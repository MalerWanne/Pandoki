<?php
namespace App\Http\Controllers;

use App\Models\PlayerProfile;
use App\Support\PandokiChat;
use App\Support\PandokiClub;
use App\Support\PandokiLife;
use App\Support\PandokiExpeditions;
use App\Support\PandokiHorizon;
use App\Support\PandokiField;
use App\Support\PandokiNext;
use App\Support\PandokiTutorial;
use App\Support\PandokiRanks;
use App\Support\PandokiStory;
use App\Support\PandokiMinigames;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class WorldController extends Controller
{
    use PandokiStory, PandokiMinigames, PandokiLife, PandokiExpeditions, PandokiHorizon, PandokiField, PandokiNext, PandokiTutorial;
    private function lockedProfile(int $id): PlayerProfile {
        $p=PlayerProfile::where('user_id',$id)->lockForUpdate()->firstOrFail();
        abort_unless($p->avatar_created_at,403,'Erstelle zuerst deinen Panda.');
        return $p;
    }
    private function adventure(int $id): object {
        DB::table('pandoki_adventures')->insertOrIgnore(['user_id'=>$id]);
        return DB::table('pandoki_adventures')->where('user_id',$id)->first();
    }
    private function changes(int $id,array $data): void {DB::table('pandoki_adventures')->where('user_id',$id)->update($data);}
    private function unpack(?string $json): array {return json_decode($json??'[]',true)?:[];}
    private function today(): string {return now('Europe/Berlin')->toDateString();}
    private function pair(int $a,int $b): array {return ['low_id'=>min($a,$b),'high_id'=>max($a,$b)];}
    private function blocked(int $a,int $b): bool {
        return DB::table('pandoki_blocks')->where(function($q)use($a,$b){$q->where(['user_id'=>$a,'blocked_id'=>$b])->orWhere(['user_id'=>$b,'blocked_id'=>$a]);})->exists();
    }
    private function friend(int $a,int $b): bool {
        return $a!==$b&&!$this->blocked($a,$b)&&DB::table('pandoki_friendships')->where($this->pair($a,$b))->where('status','accepted')->exists();
    }
    private function visit(int $id,string $region): void {
        if(isset(config('adventure.regions')[$region]['pin']))
            DB::table('pandoki_visits')->insertOrIgnore(['user_id'=>$id,'region'=>$region,'day'=>$this->today()]);
    }
    private function presence(int $id): object {
        $p=DB::table('pandoki_presences')->where('user_id',$id)->first();
        if(!$p){DB::table('pandoki_presences')->insert(['user_id'=>$id,'x'=>480,'y'=>440,'region'=>'glade','room_owner'=>0,'last_seen_at'=>now()]);$p=DB::table('pandoki_presences')->where('user_id',$id)->first();}
        $training=$this->tutorialStep($id);
        if($training!==null){
            if($p->region!=='tutorial'||(int)$p->room_owner!==$id){
                [$x,$y]=config('pandoki_tutorial.entry');
                $this->touch($id,['region'=>'tutorial','room_owner'=>$id,'home_room'=>'hall','spectating'=>false,'x'=>$x,'y'=>$y,'move_ms'=>0,'emote'=>null,'emote_until'=>null]);
                $p=DB::table('pandoki_presences')->where('user_id',$id)->first();
            }
            return $p;
        }
        if(!$this->regionAllowed($id,$p->region)||($p->region==='home'&&(int)$p->room_owner!==$id&&!$this->homeAccessible($id,(int)$p->room_owner))){
            $this->touch($id,['region'=>'glade','room_owner'=>0,'home_room'=>'hall','spectating'=>false,'x'=>480,'y'=>440,'emote'=>null,'emote_until'=>null]);
            $p=DB::table('pandoki_presences')->where('user_id',$id)->first();
        }
        if($p->region==='home'&&!$this->roomAllowed((int)$p->room_owner,$p->home_room??'hall')){
            $this->touch($id,['home_room'=>'hall','x'=>480,'y'=>440]);$p=DB::table('pandoki_presences')->where('user_id',$id)->first();
        }
        if(!empty($p->spectating)&&(!in_array($this->nextRole($id),['founder','administrator','game_master'],true)||$p->region==='home')){
            $this->touch($id,['spectating'=>false]);$p=DB::table('pandoki_presences')->where('user_id',$id)->first();
        }
        return $p;
    }
    private function touch(int $id,array $data=[]): void {
        DB::table('pandoki_presences')->where('user_id',$id)->update(array_merge($data,['last_seen_at'=>now()]));
    }
    private function give(PlayerProfile $p,int $coins,int $xp): void {
        $p->coins += $coins;$p->experience += $xp;$p->level=1+intdiv($p->experience,25);$p->save();
    }
    private function reward(PlayerProfile $p,string $key,int $coins,int $xp): bool {
        $added=DB::table('pandoki_rewards')->insertOrIgnore(['user_id'=>$p->user_id,'reward'=>$key,'created_at'=>now()]);
        if(!$added)return false;
        $this->give($p,$coins,$xp);return true;
    }
    private function interactionProgress(int $id): array {
        $prefix='interact:'.$this->today().':';
        return DB::table('pandoki_rewards')->where('user_id',$id)->where('reward','like',$prefix.'%')->pluck('reward')
            ->map(fn($reward)=>substr($reward,strlen($prefix)))->values()->all();
    }
    private function me(PlayerProfile $p,object $presence,object $a): array {
        return ['id'=>(int)$p->user_id,'x'=>(int)$presence->x,'y'=>(int)$presence->y,'region'=>$presence->region,'room_owner'=>(int)$presence->room_owner,'home_room'=>$presence->home_room??'hall','spectating'=>(bool)($presence->spectating??false),'petgear'=>$this->petGear($this->nextData((int)$p->user_id),$a->pet,PandokiClub::active((int)$p->user_id),PandokiClub::beta((int)$p->user_id),$this->nextRole((int)$p->user_id)),
            'coins'=>$p->coins,'level'=>$p->level,'experience'=>$p->experience,'style'=>$p->avatar_style,'equipped'=>$this->nextEquipment((int)$p->user_id,$this->unpack($a->equipped)),'pet'=>$this->petAllowed($a->pet,PandokiClub::active((int)$p->user_id),PandokiClub::beta((int)$p->user_id))?$a->pet:null,'pet_xp'=>(int)$a->pet_xp,'emote_key'=>$presence->emote_until&&Carbon::parse($presence->emote_until)->isFuture()?$presence->emote:null];
    }
    public function state(Request $request) {
        $id=(int)$request->user()->id;
        [$me,$presence]=DB::transaction(function()use($id){
            $profile=$this->lockedProfile($id);$p=$this->presence($id);$a=$this->normalizeDoki($id,$this->adventure($id));
            $this->touch($id);$this->visit($id,$p->region);
            if(!$profile->last_seen_at||$profile->last_seen_at->lt(now()->subMinute())){$profile->last_seen_at=now();$profile->save();}
            return [$this->me($profile,$p,$a),$p];
        },3);
        $players=DB::table('pandoki_presences as p')->join('users as u','u.id','=','p.user_id')->join('player_profiles as f','f.user_id','=','p.user_id')
            ->leftJoin('pandoki_adventures as a','a.user_id','=','p.user_id')->leftJoin('pandoki_next_data as nx','nx.user_id','=','p.user_id')->leftJoinSub(PandokiClub::activeQuery()->select('user_id'),'club','club.user_id','=','u.id')
            ->where('p.region',$presence->region)->where('p.room_owner',$presence->room_owner)->where('p.home_room',$presence->home_room??'hall')->where(fn($q)=>$q->where('p.spectating',false)->orWhere('p.user_id',$id))->where('p.last_seen_at','>=',now()->subSeconds(18))
            ->whereNotIn('u.id',DB::table('pandoki_blocks')->where('user_id',$id)->select('blocked_id'))
            ->whereNotIn('u.id',DB::table('pandoki_blocks')->where('blocked_id',$id)->select('user_id'))
            ->orderByDesc('p.last_seen_at')->limit(80)->select('u.id','u.name','u.role','u.is_beta_tester','u.is_premium','p.x','p.y','f.avatar_style','p.emote','p.emote_until','a.equipped','a.pet','a.pet_xp','nx.data as next_data','club.user_id as club_user_id')->get()
            ->map(fn($r)=>['id'=>(int)$r->id,'name'=>$r->name,'tags'=>PandokiClub::tags($r,$r->club_user_id!==null),'x'=>(int)$r->x,'y'=>(int)$r->y,'style'=>$r->avatar_style,'equipped'=>PandokiClub::equipment($this->unpack($r->equipped),$r->club_user_id!==null,(bool)$r->is_beta_tester,$r->role),'pet'=>$this->petAllowed($r->pet,$r->club_user_id!==null,(bool)$r->is_beta_tester)?$r->pet:null,'pet_xp'=>(int)$r->pet_xp,'petgear'=>$this->petGear($this->unpack($r->next_data),$r->pet,$r->club_user_id!==null,(bool)$r->is_beta_tester,$r->role),
                'emote_key'=>$r->emote_until&&Carbon::parse($r->emote_until)->isFuture()?$r->emote:null,
                'emote'=>$r->emote_until&&Carbon::parse($r->emote_until)->isFuture()?(config('adventure.emotes')[$r->emote]??null):null]);
        $claimed=DB::table('pandoki_claims')->where('user_id',$id)->pluck('landmark');
        $home=$presence->region==='home'?$this->roomFurniture((int)$presence->room_owner,$presence->home_room??'hall'):[];
        $home=PandokiClub::furniture($home,PandokiClub::active((int)$presence->room_owner));$living=$this->worldLife($id,$presence);
        $event=$this->event();$chat=$presence->region==='tutorial'?['messages'=>[],'free_text'=>false,'muted'=>false]:PandokiChat::history($id,$presence);$completed_interactions=$this->interactionProgress($id);$me['name']=$request->user()->name;$me['tags']=PandokiClub::tags($request->user(),PandokiClub::active($id));$story=$this->storyProgress($id);
        return response()->json(compact('me','players','claimed','home','event','chat','completed_interactions','story','living'))->header('Cache-Control','no-store');
    }
    public function chat(Request $request) {
        $d=$request->validate(['kind'=>['required',Rule::in(['text','preset','emoji'])],'body'=>['required','string','max:160']]);
        $id=(int)$request->user()->id;$body=PandokiChat::validateBody($d['kind'],$d['body']);
        return response()->json(DB::transaction(function()use($id,$d,$body){
            $this->lockedProfile($id);$p=$this->presence($id);abort_if($p->region==='tutorial',403,'Der Raumchat wird nach dem Tutorial verfügbar.');$a=$this->adventure($id);
            abort_if(!empty($p->spectating),403,'Beobachtungsmodus aktiv.');
            abort_if($a->muted_until&&Carbon::parse($a->muted_until)->isFuture(),403,'Deine Kommunikation ist vorübergehend eingeschränkt.');
            $last=DB::table('pandoki_chat_messages')->where('sender_id',$id)->orderByDesc('id')->first();
            abort_if($last&&Carbon::parse($last->created_at)->addSeconds(2)->isFuture(),429,'Bitte warte einen Augenblick.');
            abort_if($last&&$last->body===$body&&Carbon::parse($last->created_at)->addSeconds(10)->isFuture(),429,'Bitte wiederhole Nachrichten nicht so schnell.');
            $messageId=DB::table('pandoki_chat_messages')->insertGetId(['sender_id'=>$id,'region'=>$p->region,'room_owner'=>$p->room_owner,'body'=>$body,'kind'=>$d['kind'],'created_at'=>now()]);
            $this->touch($id);return ['ok'=>true,'id'=>$messageId,'chat'=>PandokiChat::history($id,$p)];
        },3))->header('Cache-Control','no-store');
    }
    public function reportChat(Request $request) {
        $d=$request->validate(['message_id'=>['required','integer','min:1'],'reason'=>['required',Rule::in(['harassment','personal','spam','other'])]]);
        $id=(int)$request->user()->id;
        return response()->json(DB::transaction(function()use($id,$d){
            $this->lockedProfile($id);$p=$this->presence($id);
            $m=DB::table('pandoki_chat_messages')->where('id',$d['message_id'])->where('region',$p->region)->where('room_owner',$p->room_owner)->whereNull('hidden_at')->where('created_at','>=',now()->subMinutes((int)config('pandoki_chat.history_minutes',30)))->first();
            abort_unless($m&&(int)$m->sender_id!==$id&&!$this->blocked($id,(int)$m->sender_id),404,'Diese Nachricht ist nicht verfügbar.');
            $count=DB::table('pandoki_chat_reports')->where('reporter_id',$id)->where('created_at','>=',now()->subHour())->count();
            abort_if($count>=10,429,'Du hast das Meldelimit erreicht.');
            DB::table('pandoki_chat_reports')->insertOrIgnore(['message_id'=>$m->id,'reporter_id'=>$id,'reason'=>$d['reason'],'status'=>'open','created_at'=>now()]);
            return ['ok'=>true,'message'=>'Deine Meldung wurde dem Team übermittelt.'];
        },3));
    }
    public function move(Request $request) {
        $d=$request->validate(['x'=>['required','integer','between:85,875'],'y'=>['required','integer','between:180,535']]);$id=(int)$request->user()->id;
        return response()->json(DB::transaction(function()use($id,$d){
            $this->lockedProfile($id);$p=$this->presence($id);
            if($p->region!=='glade'){
                $d['x']=max(120,min(840,$d['x']));$d['y']=max($p->region==='beach'?400:345,min(535,$d['y']));
            }
            $now=(int)floor(microtime(true)*1000);$elapsed=$p->move_ms?max(0,$now-(int)$p->move_ms):290;
            $allowed=min(62,$elapsed*.23);$dx=$d['x']-$p->x;$dy=$d['y']-$p->y;$dist=hypot($dx,$dy);$factor=$dist>$allowed?$allowed/max(.001,$dist):1;
            $x=(int)round($p->x+$dx*$factor);$y=(int)round($p->y+$dy*$factor);
            if($elapsed>=40)$this->touch($id,['x'=>$x,'y'=>$y,'move_ms'=>$now]+((hypot($x-$p->x,$y-$p->y)>1&&in_array($p->emote,['sit','sleep','swing','swim'],true))?['emote'=>null,'emote_until'=>null]:[]));else{$x=(int)$p->x;$y=(int)$p->y;}
            return compact('x','y');
        },3));
    }
    public function emote(Request $request) {
        $d=$request->validate(['emote'=>['required',Rule::in(array_keys(config('adventure.emotes')))]]);$id=(int)$request->user()->id;
        abort_if($d['emote']==='star_dance'&&!PandokiClub::active($id),403,'Club-Emote.');
        DB::transaction(function()use($id,$d){$this->lockedProfile($id);$pos=$this->presence($id);abort_if($pos->region==='tutorial',403,'Benutze die Winken-Taste im Tutorial.');abort_if(!empty($pos->spectating),403,'Beobachtungsmodus aktiv.');$a=$this->adventure($id);
            abort_if($a->muted_until&&Carbon::parse($a->muted_until)->isFuture(),403,'Deine Kommunikation ist vorübergehend eingeschränkt.');
            $this->touch($id,['emote'=>$d['emote'],'emote_until'=>now()->addSeconds(4)]);},3);
        return response()->json(['ok'=>true]);
    }
    public function claim(Request $request) {
        $d=$request->validate(['landmark'=>['required',Rule::in(array_keys(config('adventure.landmarks')))]]);$id=(int)$request->user()->id;$key=$d['landmark'];$site=config('adventure.landmarks')[$key];
        return response()->json(DB::transaction(function()use($id,$key,$site){
            $profile=$this->lockedProfile($id);$p=$this->presence($id);
            abort_if(!empty($p->spectating),403,'Beobachtungsmodus aktiv.');
            abort_if(!empty($site['club_only'])&&!PandokiClub::active($id),403,'Dieser Fund gehört zum Club.');
            abort_unless($p->region===$site['region']&&hypot($p->x-$site['x'],$p->y-$site['y'])<=80,422,'Geh näher an den Fundort.');
            $awarded=DB::table('pandoki_claims')->insertOrIgnore(['user_id'=>$id,'landmark'=>$key,'coins'=>$site['coins'],'created_at'=>now()])===1;
            if($awarded)$this->give($profile,$site['coins'],$site['coins']*2);
            return ['awarded'=>$awarded,'coins'=>$profile->coins,'level'=>$profile->level,'experience'=>$profile->experience];
        },3));
    }
    private function event(): array {
        $date=now('Europe/Berlin');$m=$date->month;$day=$date->day;
        $name=match(true){$m===12||($m===1&&$day<=7)=>'Winterliches Laternenfest',$m===3||$m===4=>'Frühlingsblütenfest',$m>=6&&$m<=8=>'Sonnenfest',$m===10=>'Nebelmondfest',default=>'Lichter der Insel'};
        return ['name'=>$name,'day'=>$this->today(),'coins'=>15,'region'=>'harbor'];
    }
    private function metrics(int $id,object $a): array {
        $freeRegions=array_keys(array_filter(config('adventure.regions'),fn($reg)=>empty($reg['club_only'])));$visits=DB::table('pandoki_visits')->where('user_id',$id)->whereIn('region',$freeRegions);
        return ['visited'=>(clone $visits)->distinct()->count('region'),'today'=>(clone $visits)->where('day',$this->today())->count(),
          'finds'=>DB::table('pandoki_claims')->where('user_id',$id)->whereNotIn('landmark',$this->albumKeys(true))->count(),'pet'=>$a->pet?1:0,'decorations'=>count($this->unpack($a->home)),
          'interactions'=>DB::table('pandoki_rewards')->where('user_id',$id)->where('reward','like','interact:'.$this->today().':%')->whereNotIn('reward',array_map(fn($k)=>'interact:'.$this->today().':'.$k,array_keys(array_filter(config('adventure.interactions'),fn($o)=>!empty($o['club_only'])))))->count(),
          'wins'=>DB::table('pandoki_rewards')->where('user_id',$id)->where('reward','like','game:%')->count()];
    }
    private function questKey(string $key,array $q): string {return 'quest:'.$key.(!empty($q['daily'])?':'.$this->today():'');}
    private function panels(PlayerProfile $p,object $a): array {
        $id=(int)$p->user_id;
        $owned=DB::table('pandoki_items')->where('user_id',$id)->pluck('item')->all();
        $rewards=DB::table('pandoki_rewards')->where('user_id',$id)->whereIn('reward',array_merge(array_map(fn($k)=>$this->questKey($k,config('adventure.quests')[$k]),array_keys(config('adventure.quests'))),['event:'.$this->today()]))->pluck('reward')->all();
        $metrics=$this->metrics($id,$a);$quests=[];
        foreach(config('adventure.quests') as $key=>$q)$quests[$key]=array_merge($q,['progress'=>$metrics[$q['metric']],'claimed'=>in_array($this->questKey($key,$q),$rewards,true)]);
        $relationships=DB::table('pandoki_friendships')->where(fn($q)=>$q->where('low_id',$id)->orWhere('high_id',$id))
            ->whereNotIn('low_id',DB::table('pandoki_blocks')->where('user_id',$id)->select('blocked_id'))
            ->whereNotIn('high_id',DB::table('pandoki_blocks')->where('user_id',$id)->select('blocked_id'))
            ->whereNotIn('low_id',DB::table('pandoki_blocks')->where('blocked_id',$id)->select('user_id'))
            ->whereNotIn('high_id',DB::table('pandoki_blocks')->where('blocked_id',$id)->select('user_id'))->get();
        $ids=$relationships->map(fn($r)=>(int)$r->low_id===$id?(int)$r->high_id:(int)$r->low_id)->all();
        $names=DB::table('users')->whereIn('id',$ids)->pluck('name','id');
        $presences=DB::table('pandoki_presences')->whereIn('user_id',$ids)->where('region','!=','tutorial')->where('spectating',false)->where('last_seen_at','>=',now()->subSeconds(18))->get()->keyBy('user_id');
        $friends=$relationships->map(function($r)use($id,$names,$presences){
           $other=(int)$r->low_id===$id?(int)$r->high_id:(int)$r->low_id;$pr=$presences->get($other);
           return ['id'=>$other,'name'=>$names[$other]??'Panda','status'=>$r->status,'incoming'=>(int)$r->requester!==$id,'online'=>$pr!==null,'region'=>$pr&&$pr->region!=='home'?$pr->region:null];
        })->values();
        $blocks=DB::table('pandoki_blocks as b')->join('users as u','u.id','=','b.blocked_id')->where('b.user_id',$id)->select('u.id','u.name')->get();
        $pet=['key'=>$a->pet,'xp'=>(int)$a->pet_xp,'level'=>1+intdiv((int)$a->pet_xp,20),'fed_at'=>$a->pet_fed_at,'played_at'=>$a->pet_played_at];
        $month=now('Europe/Berlin')->format('Y-m');
        $contest=DB::table('pandoki_house_votes as v')->join('users as u','u.id','=','v.owner_id')->join('pandoki_adventures as a','a.user_id','=','v.owner_id')
          ->where('v.month',$month)->where('a.showcase',true)->groupBy('u.id','u.name')->select('u.id','u.name',DB::raw('COUNT(*) as votes'))->orderByDesc('votes')->orderBy('u.id')->limit(10)->get();
        $event=array_merge($this->event(),['claimed'=>in_array('event:'.$this->today(),$rewards,true)]);
        return ['owned'=>$owned,'equipped'=>$this->nextEquipment($id,$this->unpack($a->equipped)),'home'=>$this->roomFurniture($id,$this->presence($id)->region==='home'?($this->presence($id)->home_room??'hall'):'hall'),'pet'=>$pet,'quests'=>$quests,'story'=>$this->storyProgress($id),'friends'=>$friends,'blocks'=>$blocks,'event'=>$event,'contest'=>['month'=>$month,'opted_in'=>(bool)$a->showcase,'leaders'=>$contest],'metrics'=>$metrics,'coins'=>$p->coins,'level'=>$p->level,'experience'=>$p->experience,'life'=>$this->lifePanel($id),'expeditions'=>$this->expeditionPanel($id,$a,$friends),'next'=>$this->nextPanel($id,$a,$friends),'field'=>$this->fieldPanel($id),'horizon'=>$this->horizonPanel($id,$a,$friends),'map'=>$this->islandMap($id)];
    }
    /** Where the player has been and how many pandas are visible per region. Homes and observers stay private. */
    private function islandMap(int $id): array {
        return [
            'visited'=>DB::table('pandoki_visits')->where('user_id',$id)->distinct()->pluck('region')->all(),
            'players'=>(object)DB::table('pandoki_presences')->whereNotIn('region',['home','tutorial'])->where('spectating',false)->where('last_seen_at','>=',now()->subSeconds(18))
                ->groupBy('region')->selectRaw('region, COUNT(*) as pandas')->pluck('pandas','region')->map(fn($n)=>(int)$n)->all(),
        ];
    }
    private function travel(int $id,string $region,int $owner=0): void {
        abort_if($region==='tutorial',403,'Nur neue Spieler können die Akademie betreten.');
        abort_unless($this->regionAllowed($id,$region),403,'Dieses Gebiet ist noch nicht freigeschaltet.');
        if($region==='home'){
            if(!$owner)$owner=$id;
            abort_unless($this->homeAccessible($id,$owner),403,'Dieses Baumhaus ist privat.');
            abort_unless(PlayerProfile::where('user_id',$owner)->whereNotNull('avatar_created_at')->exists(),404,'Kein Baumhaus gefunden.');
        }else $owner=0;
        $this->touch($id,['region'=>$region,'room_owner'=>$owner,'home_room'=>'hall','spectating'=>false,'x'=>480,'y'=>440,'emote'=>null,'emote_until'=>null,'move_ms'=>0]);
        $this->visit($id,$region);
    }
    private function target(Request $r,int $id): int {
        $data=$r->validate(['target'=>['required','integer','min:1']]);$target=(int)$data['target'];
        abort_if($target===$id,422,'Wähle einen anderen Panda.');
        abort_unless(PlayerProfile::where('user_id',$target)->whereNotNull('avatar_created_at')->exists(),404,'Panda nicht gefunden.');
        return $target;
    }
    public function action(Request $r) {
        $d=$r->validate(['action'=>['required','string','max:32']]);$id=(int)$r->user()->id;
        return response()->json(DB::transaction(function()use($r,$d,$id){
            $p=$this->lockedProfile($id);$a=$this->normalizeDoki($id,$this->adventure($id));$pos=$this->presence($id);$key=$d['action'];$message='Gespeichert.';$extra=[];
            abort_if($pos->region==='tutorial'&&!in_array($key,['tutorial_progress','panel'],true),403,'Schließe zuerst das Tutorial ab.');
            abort_if(!empty($pos->spectating)&&!in_array($key,['panel','next_spectate_exit'],true),403,'Beende zuerst den Beobachtungsmodus.');
            switch($key){
              case 'panel': break;
              case 'tutorial_progress':
                $extra=$this->tutorialAdvance($r,$p,$pos);$message=$extra['message'];break;
              case 'next_outfit_save':case 'next_outfit_load':case 'next_outfit_remove':case 'next_egg_start':case 'next_egg_hatch':case 'next_petgear':case 'next_home_room':case 'next_room_color':case 'next_visitors':case 'next_party':case 'next_sell':case 'next_job_cancel':case 'next_gift':case 'next_show_enter':case 'next_show_vote':case 'next_club_month':case 'next_spectate_exit':
                $extra=$this->nextAction($r,$p,$pos,$a,$key);$message=$extra['message'];break;
              case 'field_start':case 'field_step':case 'field_cancel':case 'field_shared':
                $extra=$this->fieldAction($r,$p,$pos,$key);$message=$extra['message'];break;
              case 'horizon_care':case 'horizon_egg':case 'garden_plant':case 'garden_harvest':case 'home_music':case 'relay_invite':case 'relay_accept':case 'relay_decline':case 'relay_step':case 'relay_claim':case 'horizon_event_claim':case 'horizon_club_week':case 'ticket_create':
                $extra=$this->horizonAction($r,$p,$pos,$a,$key);$message=$extra['message'];break;
              case 'mission_claim':case 'album_claim':case 'mastery_claim':case 'adopt':case 'doki_select':case 'doki_trick':case 'postcard_send':case 'postcard_read':case 'friend_expedition':
                $extra=$this->expeditionAction($r,$p,$pos,$a,$key);$message=$extra['message'];break;
              case 'gather':case 'craft':case 'daily_claim':case 'home_upgrade':case 'home_style':case 'pet_train':case 'team_join':case 'community_claim':case 'title_claim':case 'title_clear':case 'trade_offer':case 'trade_buy':case 'trade_cancel':
                $extra=$this->lifeAction($r,$p,$pos,$a,$key);$message=$extra['message'];break;
              case 'npc_talk':case 'story_accept':case 'story_claim':
                $extra=$this->storyAction($r,$p,$pos,$key);$message=$extra['message'];break;
              case 'travel':
                $v=$r->validate(['region'=>['required',Rule::in(array_keys(config('adventure.regions')))],'owner'=>['sometimes','integer','min:1']]);
                $this->travel($id,$v['region'],(int)($v['owner']??0));$message='Willkommen!';break;
              case 'style':
                $v=$r->validate(['style'=>['required',Rule::in(array_keys(config('pandoki.styles')))]]);
                $p->avatar_style=$v['style'];$p->save();break;
              case 'buy':
                $v=$r->validate(['item'=>['required',Rule::in(array_keys(config('adventure.items')))]]);
                $item=config('adventure.items')[$v['item']];abort_unless($this->nextItemAllowed($id,$v['item']),403,'Dieser Gegenstand benötigt den passenden Club- oder Beta-Status.');abort_if(!empty($item['event_only'])||!empty($item['album_only'])||!empty($item['quest_only'])||!empty($item['craft_only']),422,'Dieses Stück wird durch ein Abenteuer, Herstellung oder Fest verdient.');
                abort_if(DB::table('pandoki_items')->where(['user_id'=>$id,'item'=>$v['item']])->exists(),422,'Du besitzt diesen Gegenstand schon.');
                abort_if($p->coins<$item['price'],422,'Du hast nicht genug Münzen.');
                DB::table('pandoki_items')->insert(['user_id'=>$id,'item'=>$v['item']]);$p->coins-=$item['price'];$p->save();$message='Dein neuer Gegenstand ist im Inventar.';break;
              case 'equip':
                $v=$r->validate(['slot'=>['required',Rule::in(array_keys(config('pandoki_next.slots')))],'item'=>['nullable','string','max:32']]);
                $equipment=$this->unpack($a->equipped);$item=$v['item']??null;
                if($item){abort_unless($this->nextItemAllowed($id,$item),403,'Dieser Gegenstand benötigt den passenden Club- oder Beta-Status.');abort_unless((config('adventure.items')[$item]['type']??null)===$v['slot']&&DB::table('pandoki_items')->where(['user_id'=>$id,'item'=>$item])->exists(),422,'Du besitzt diesen Gegenstand nicht.');$equipment[$v['slot']]=$item;}
                else unset($equipment[$v['slot']]);
                $this->changes($id,['equipped'=>json_encode($equipment)]);break;
              case 'decorate':
                abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403,'Nur dein eigenes Baumhaus kann bearbeitet werden.');
                $v=$r->validate(['item'=>['required','string','max:32'],'x'=>['required','integer','between:100,850'],'y'=>['required','integer','between:310,525'],'rotation'=>['sometimes','integer','between:0,3']]);
                abort_unless((config('adventure.items')[$v['item']]['type']??null)==='furniture'&&DB::table('pandoki_items')->where(['user_id'=>$id,'item'=>$v['item']])->exists(),422,'Kaufe zuerst dieses Möbelstück.');
                $home=$this->roomFurniture($id,$pos->home_room??'hall');
                abort_if($this->furnitureElsewhere($id,$pos->home_room??'hall',$v['item']),422,'Dieses Möbel steht bereits in einem anderen Zimmer.');
                abort_unless($this->nextItemAllowed($id,$v['item']),403,'Club-Möbel.');
                abort_if(!isset($home[$v['item']])&&count($home)>=[1=>6,2=>10,3=>16][$this->life($id)['home_level']],422,'Baue dein Baumhaus aus, um mehr Möbel aufzustellen.');
                foreach($home as $other=>$where) {
                    if($other===$v['item']||(config('adventure.items')[$other]['art_key']??$other)==='rug'||(config('adventure.items')[$v['item']]['art_key']??$v['item'])==='rug')continue;
                    abort_if(hypot($where['x']-$v['x'],$where['y']-$v['y'])<40,422,'Lass etwas Platz zwischen den Möbeln.');
                }
                $old=$home[$v['item']]??[];$home[$v['item']]=['x'=>$v['x'],'y'=>$v['y'],'rotation'=>$v['rotation']??($old['rotation']??0)]+array_intersect_key($old,['lit'=>true]);$this->saveRoomFurniture($id,$pos->home_room??'hall',$home);break;
              case 'undecorate':
                abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403,'Nur dein eigenes Baumhaus kann bearbeitet werden.');
                $v=$r->validate(['item'=>['required','string','max:32']]);$home=$this->roomFurniture($id,$pos->home_room??'hall');unset($home[$v['item']]);$this->saveRoomFurniture($id,$pos->home_room??'hall',$home);break;
              case 'showcase':
                $v=$r->validate(['enabled'=>['required','boolean']]);$this->changes($id,['showcase'=>(bool)$v['enabled']]);$message=$v['enabled']?'Dein Baumhaus nimmt am Monatswettbewerb teil.':'Teilnahme beendet.';break;
              case 'house_vote':
                $owner=(int)$pos->room_owner;$month=now('Europe/Berlin')->format('Y-m');
                abort_unless($pos->region==='home'&&$owner!==$id&&$this->friend($id,$owner)&&DB::table('pandoki_adventures')->where('user_id',$owner)->where('showcase',true)->exists(),422,'Dieses Baumhaus nimmt nicht teil oder ist dein eigenes.');
                abort_if(DB::table('pandoki_house_votes')->where(['voter_id'=>$id,'month'=>$month])->count()>=5,422,'Du hast deine fünf Monatsstimmen bereits vergeben.');
                $voted=DB::table('pandoki_house_votes')->insertOrIgnore(['voter_id'=>$id,'owner_id'=>$owner,'month'=>$month]);$message=$voted?'Deine Stimme wurde gespeichert.':'Du hast schon für dieses Haus gestimmt.';break;
              case 'interact':
                $v=$r->validate(['object'=>['required',Rule::in(array_keys(config('adventure.interactions')))]]);
                $object=config('adventure.interactions')[$v['object']];
                abort_unless($pos->region===$object['region']&&hypot($pos->x-$object['x'],$pos->y-$object['y'])<=60,422,'Laufe zuerst zum Weltobjekt.');
                if($object['kind']==='next'){$extra=$this->nextSpot($p,$pos,$a,$v['object'],$object);$message=$extra['message'];}
                elseif($object['kind']==='horizon'){$extra=$this->horizonSpot($p,$pos,$v['object'],$object);$message=$extra['message'];}
                elseif($object['kind']==='activity'){
                    $done=$this->interactionProgress($id);
                    foreach($object['requires']??[] as $required) {
                        abort_unless(in_array($required,$done,true),422,'Zuerst erledigen: '.config('adventure.interactions.'.$required.'.name'));
                    }
                    $first=$this->reward($p,'interact:'.$this->today().':'.$v['object'],(int)$object['credits'],(int)$object['xp']);
                    if($first&&empty($object['club_only']))$this->contribute($id,'interact:'.$v['object']);
                    $message=$object['name'].' – '.(!empty($object['club_only'])?$object['description']:($first?'+'.$object['credits'].' Credits und '.$object['xp'].' XP':'heute bereits belohnt.'));
                    $extra=['interaction'=>['effect'=>$object['effect'],'x'=>$object['x'],'y'=>$object['y'],'rewarded'=>$first&&$object['credits']>0,'object'=>$v['object'],'completed'=>$this->interactionProgress($id)]];
                }elseif($object['kind']==='ambient'){
                    $message=$object['description'];$extra=['interaction'=>['effect'=>$object['effect'],'x'=>$object['x'],'y'=>$object['y'],'rewarded'=>false]];
                }elseif($object['kind']==='travel'){
                    $this->travel($id,$object['destination']);$message='Willkommen!';$extra=['interaction'=>['travel'=>true]];
                }else{$message=$object['description'];$extra=['interaction'=>['panel'=>$object['panel']]];}
                if(!empty($object['expedition']))$this->markExplored($id,$v['object']);
                $this->storyEvent($id,'interact',$v['object']);
                break;
              case 'furniture_interact':
                $v=$r->validate(['item'=>['required',Rule::in(array_keys(array_filter(config('adventure.items'),fn($i)=>$i['type']==='furniture')))]]);
                abort_unless($pos->region==='home',422,'Betritt zuerst ein Baumhaus.');
                $owner=(int)$pos->room_owner;
                $home=$this->roomFurniture($owner,$pos->home_room??'hall');
                $where=PandokiClub::furniture($home,PandokiClub::active($owner))[$v['item']]??null;$base=config('adventure.items')[$v['item']]['art_key']??$v['item'];
                abort_unless($where&&hypot($pos->x-$where['x'],$pos->y-$where['y'])<=58,422,'Geh näher an das Möbelstück.');
                $effects=['rug'=>['rest','Du ruhst dich auf dem Teppich aus.'],'plant'=>['water','Du gießt die Bambuspflanze.'],'lamp'=>['light','Die Laterne leuchtet.'],'cushion'=>['rest','Du machst es dir auf dem Kissen gemütlich.'],'chest'=>['spark','Du untersuchst die Truhe.'],'stool'=>['rest','Du machst eine kurze Pause.']];
                [$effect,$message]=$effects[$base];
                if($base==='lamp'&&$owner===$id){
                    $home[$v['item']]['lit']=!($where['lit']??true);
                    $this->saveRoomFurniture($id,$pos->home_room??'hall',$home);
                    $message=$home[$v['item']]['lit']?'Laterne eingeschaltet.':'Laterne ausgeschaltet.';
                    if(!$home[$v['item']]['lit'])$effect='rest';
                }
                $extra=['interaction'=>['effect'=>$effect,'x'=>$where['x'],'y'=>$where['y'],'rewarded'=>false]];
                break;
              case 'feed':case 'petplay':
                abort_unless($a->pet,422,'Adoptiere zuerst einen Doki.');
                $column=$key==='feed'?'pet_fed_at':'pet_played_at';$cooldown=$key==='feed'?60:15;
                abort_if($a->$column&&Carbon::parse($a->$column)->addMinutes($cooldown)->isFuture(),422,'Dein Doki braucht noch eine Pause.');
                if($key==='feed'){abort_if($p->coins<2,422,'Futter kostet 2 Münzen.');$p->coins-=2;$p->save();}
                $this->changes($id,[$column=>now(),'pet_xp'=>(int)$a->pet_xp+($key==='feed'?5:3)]);$message='Dein Doki freut sich!';break;
              case 'quest':
                $v=$r->validate(['quest'=>['required',Rule::in(array_keys(config('adventure.quests')))]]);
                $q=config('adventure.quests')[$v['quest']];abort_if($this->metrics($id,$a)[$q['metric']]<$q['target'],422,'Diese Aufgabe ist noch nicht fertig.');
                $message=$this->reward($p,$this->questKey($v['quest'],$q),$q['coins'],$q['xp'])?'Questbelohnung erhalten!':'Bereits eingesammelt.';break;
              case 'event':
                abort_unless($pos->region==='harbor',422,'Besuche zuerst den Laternenhafen.');
                $won=$this->reward($p,'event:'.$this->today(),15,15);if($won)DB::table('pandoki_items')->insertOrIgnore(['user_id'=>$id,'item'=>'scarf_fest']);$message=$won?'Deine Festbelohnung: Münzen, XP und Festtagswickel!':'Heute schon abgeholt.';break;
              case 'game_start':
                $extra=$this->gameStart($r,$p,$pos);$message=$extra['message'];break;
              case 'game_step':
                $extra=$this->gameStep($r,$p,$pos);$message=$extra['message'];break;
              case 'race_checkpoint':
                $v=$r->validate(['token'=>['required','uuid']]);$g=DB::table('pandoki_games')->where('user_id',$id)->first();
                abort_unless($g&&$g->game==='race'&&!$g->consumed&&hash_equals($g->token,$v['token'])&&Carbon::parse($g->issued_at)->addSeconds(75)->isFuture()&&$pos->region==='mountain',422,'Das Rennen ist abgelaufen.');
                $points=config('adventure.games.race.checkpoints');$index=(int)$g->answer;abort_unless(isset($points[$index])&&hypot($pos->x-$points[$index][0],$pos->y-$points[$index][1])<=45,422,'Laufe zuerst zur aktuellen Wegmarke.');
                $index++;$finished=$index===count($points);DB::table('pandoki_games')->where('user_id',$id)->update(['answer'=>(string)$index,'consumed'=>$finished]);
                $extra=['checkpoint'=>$index,'finished'=>$finished];$message='Wegmarke erreicht!';
                if($finished){$win=$this->gameWin($p,$g);$extra=array_merge($extra,$win);$message=$win['message'];}break;
              case 'game_finish':
                abort(422,'Dieses Minispiel verwendet jetzt die neue Spielmechanik.');
              case 'find_friend':
                $v=$r->validate(['name'=>['required','string','min:3','max:20']]);
                $found=DB::table('users as u')->join('player_profiles as p','p.user_id','=','u.id')->where('u.username_key',strtolower($v['name']))->whereNotNull('p.avatar_created_at')->select('u.id','u.name')->first();
                abort_unless($found&&(int)$found->id!==$id&&!$this->blocked($id,(int)$found->id),404,'Panda nicht gefunden.');
                $extra=['found'=>['id'=>(int)$found->id,'name'=>$found->name]];break;
              case 'friend_request':case 'friend_accept':case 'friend_remove':case 'block':case 'unblock':case 'report':case 'join_friend':
                $target=$this->target($r,$id);$pair=$this->pair($id,$target);
                if($key==='unblock'){DB::table('pandoki_blocks')->where(['user_id'=>$id,'blocked_id'=>$target])->delete();break;}
                if($key==='block'){DB::table('pandoki_blocks')->insertOrIgnore(['user_id'=>$id,'blocked_id'=>$target]);DB::table('pandoki_friendships')->where($pair)->delete();$message='Panda blockiert.';break;}
                if($key==='report'){
                    $v=$r->validate(['reason'=>['required',Rule::in(['name','harassment','spam','other'])]]);
                    abort_if(DB::table('pandoki_reports')->where(['reporter_id'=>$id,'target_id'=>$target])->where('created_at','>=',now()->subDay())->exists(),422,'Für diesen Panda wurde bereits eine Meldung abgegeben.');
                    DB::table('pandoki_reports')->insert(['reporter_id'=>$id,'target_id'=>$target,'reason'=>$v['reason'],'region'=>$pos->region,'created_at'=>now()]);$message='Meldung an das Team gespeichert.';break;
                }
                abort_if($this->blocked($id,$target),403,'Diese Aktion ist nicht möglich.');
                if($key==='friend_request'){
                    $count=DB::table('pandoki_friendships')->where(fn($q)=>$q->where('low_id',$id)->orWhere('high_id',$id))->count();
                    abort_if($count>=100,422,'Deine Freundesliste ist voll.');
                    DB::table('pandoki_friendships')->insertOrIgnore(array_merge($pair,['requester'=>$id,'status'=>'pending','created_at'=>now()]));$message='Freundschaftsanfrage gespeichert.';
                }elseif($key==='friend_accept'){
                    $updated=DB::table('pandoki_friendships')->where($pair)->where('status','pending')->where('requester',$target)->update(['status'=>'accepted']);
                    abort_unless($updated,422,'Keine offene Anfrage gefunden.');$message='Ihr seid jetzt Freunde!';
                }elseif($key==='friend_remove'){DB::table('pandoki_friendships')->where($pair)->delete();}
                elseif($key==='join_friend'){
                    abort_unless($this->friend($id,$target),403,'Nur Freunde können einander besuchen.');
                    $friend=DB::table('pandoki_presences')->where('user_id',$target)->where('spectating',false)->where('last_seen_at','>=',now()->subSeconds(18))->first();
                    abort_unless($friend&&!in_array($friend->region,['home','tutorial'],true),422,'Dieser Panda ist gerade nicht öffentlich unterwegs.');
                    $this->travel($id,$friend->region);
                }break;
              default: abort(422,'Unbekannte Aktion.');
            }
            $a=$this->adventure($id);$pos=$this->presence($id);
            $me=$this->me($p,$pos,$a);$me['name']=$r->user()->name;$me['tags']=PandokiClub::tags($r->user(),PandokiClub::active($id));
            return array_merge(['ok'=>true,'message'=>$message,'me'=>$me,'panel'=>$this->panels($p,$a),'living'=>$this->worldLife($id,$pos)],$extra);
        },3))->header('Cache-Control','no-store');
    }
}
