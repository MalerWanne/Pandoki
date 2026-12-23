<?php
namespace App\Support;

use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

// All inventory, progress, event and co-op mutations run under the profile lock.
trait PandokiHorizon {
    private function horizonData(int $id):array {
        return array_replace(['fish'=>[],'treasures'=>0,'care'=>[],'music'=>'forest','spot_cooldowns'=>[]],$this->unpack(DB::table('pandoki_horizon')->where('user_id',$id)->value('data')));
    }
    private function saveHorizon(int $id,array $data):void {
        DB::table('pandoki_horizon')->updateOrInsert(['user_id'=>$id],['data'=>json_encode($data,JSON_THROW_ON_ERROR)]);
    }
    private function horizonEvent():?object {
        return DB::table('pandoki_events')->whereNull('cancelled_at')->where('ends_at','>',now())->orderByDesc('id')->first();
    }
    private function horizonLive(int $id):array {
        $event=$this->horizonEvent();$cfg=config('pandoki_horizon');$data=$this->horizonData($id);
        $e=$event?['id'=>(int)$event->id,'kind'=>$event->kind,'region'=>$event->region,'ends_at'=>Carbon::parse($event->ends_at)->timestamp,'claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>'horizon-event:'.$this->today()])->exists()]+$cfg['events'][$event->kind]:null;
        $treasures=['forest_cache','harbor_cache','frost_cache','market_cache','cave_cache'];
        return ['event'=>$e,'treasure_clue'=>$treasures[abs(crc32($this->today()))%count($treasures)],'music'=>$data['music'],'season'=>match((int)now('Europe/Berlin')->month){12,1,2=>'winter',3,4,5=>'spring',6,7,8=>'summer',default=>'autumn'}];
    }
    private function horizonPanel(int $id,object $a,$friends):array {
        $data=$this->horizonData($id);$cfg=config('pandoki_horizon');$accepted=$friends->filter(fn($x)=>$x['status']==='accepted')->pluck('id')->map(fn($x)=>(int)$x)->all();
        $records=DB::table('pandoki_coop')->where('week',$this->weekStart())->where(function($q)use($id){$q->where('low_id',$id)->orWhere('high_id',$id);})->get();
        $relay=[];foreach($records as $r){
            $other=(int)$r->low_id===$id?(int)$r->high_id:(int)$r->low_id;if(!in_array($other,$accepted,true))continue;
            $next=(int)$r->turn%2===0?(int)$r->low_id:(int)$r->high_id;
            $relay[]=['id'=>(int)$r->id,'other'=>$other,'inviter'=>(int)$r->inviter,'status'=>$r->status,'turn'=>(int)$r->turn,'correct'=>(int)$r->correct,'my_turn'=>$next===$id,'symbol'=>$next===$id&&(string)$r->status==='active'?(int)$r->symbol:null];
        }
        $garden=DB::table('pandoki_garden')->where('user_id',$id)->get()->map(fn($g)=>['plot'=>(int)$g->plot,'crop'=>$g->crop,'ready'=>Carbon::parse($g->ready_at)->isPast(),'ready_at'=>Carbon::parse($g->ready_at)->timestamp])->values();
        $story=$this->storyProgress($id);$club=PandokiClub::active($id);$owned=$this->dokiCollection($id,$a);
        $tickets=DB::table('pandoki_tickets')->where('user_id',$id)->orderByDesc('id')->limit(15)->select('id','category','body','status','reply','created_at')->get();
        return ['fish'=>$data['fish'],'treasures'=>$data['treasures'],'care'=>$a->pet?($data['care'][$a->pet]??['bond'=>0,'next'=>0]):null,'garden'=>$garden,'music'=>$data['music'],'relay'=>$relay,
            'relay_claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>'relay:'.$this->weekStart()])->exists(),
            'eggs'=>['starfox'=>['ready'=>count($data['fish'])>=3||$story['horizon_heart']['status']==='done','owned'=>isset($owned['starfox'])],'club_moth'=>['ready'=>$club&&$story['club_palace_quest']['status']==='done','owned'=>isset($owned['club_moth'])]],
            'club_week_claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>'club-week:'.$this->weekStart()])->exists(),
            'tickets'=>$tickets,'live'=>$this->horizonLive($id),'server_time'=>time()];
    }
    private function horizonSpot(PlayerProfile $p,object $pos,string $key,array $spot):array {
        $id=(int)$p->user_id;$data=$this->horizonData($id);$kind=$spot['activity'];$message=$spot['description'];$effect=$spot['effect'];
        abort_unless($pos->region===$spot['region']&&hypot($pos->x-$spot['x'],$pos->y-$spot['y'])<=60,422,'Geh näher an den Ort.');
        abort_if(!empty($spot['club_only'])&&!PandokiClub::active($id),403);
        if(in_array($kind,['sit','swing','tea','stars'],true)){
            $emote=match($kind){'sit'=>'sit','swing'=>'swing','tea'=>'sit',default=>'dance'};
            $this->touch($id,['emote'=>$emote,'emote_until'=>now()->addSeconds(8)]);
            $message=match($kind){'sit'=>'Du machst eine gemütliche Pause.','swing'=>'Dein Panda schaukelt.','tea'=>'Der warme Bambustee duftet.','stars'=>'Eine Sternschnuppe zieht vorbei.'};
        }elseif($kind==='fish'){
            abort_if(($data['spot_cooldowns'][$key]??0)>time(),422,'Warte, bis wieder Fische anbeißen.');
            $pool=config('pandoki_horizon.pools.'.$pos->region);$fish=$pool[random_int(0,count($pool)-1)];
            $data['spot_cooldowns'][$key]=time()+90;$data['fish'][$fish]=min(999,(int)($data['fish'][$fish]??0)+1);
            // Once per location per day, independently of the random collection.
            $this->reward($p,'horizon-fish:'.$this->today().':'.$key,3,3);
            $message='Gefangen: '.config('pandoki_horizon.fish.'.$fish.'.name').'! Im Fischalbum gespeichert.';$effect='water';
        }elseif($kind==='treasure'){
            $live=$this->horizonLive($id);
            if($live['treasure_clue']!==$key)$message='Heute ist dieses Versteck leer. Suche im Inselpass nach einem Hinweis.';
            else{abort_unless($this->reward($p,'horizon-treasure:'.$this->today(),10,5),422,'Den Tagesschatz hast du bereits gefunden.');$data['treasures']++;$message='Tagesschatz gefunden! +10 Credits';}
        }
        $this->saveHorizon($id,$data);
        return ['message'=>$message,'interaction'=>['effect'=>$effect,'x'=>$spot['x'],'y'=>$spot['y'],'rewarded'=>false]];
    }
    private function horizonAction(Request $r,PlayerProfile $p,object $pos,object $a,string $action):array {
        $id=(int)$p->user_id;$data=$this->horizonData($id);$cfg=config('pandoki_horizon');$message='Gespeichert.';
        switch($action){
            case 'horizon_care':
                abort_unless($a->pet&&$this->petAllowed($a->pet,PandokiClub::active($id),PandokiClub::beta($id)),422,'Wähle einen Doki.');
                $care=$data['care'][$a->pet]??['bond'=>0,'next'=>0];abort_if($care['next']>time(),422,'Dein Doki ist gerade bestens versorgt.');
                $care['bond']=min(100,$care['bond']+10);$care['next']=time()+1800;
                $data['care'][$a->pet]=$care;$this->changes($id,['pet_xp'=>(int)$a->pet_xp+4]);$this->saveHorizon($id,$data);
                $message='Dein Doki fühlt sich wohl. +4 Doki-XP und Freundschaft.';break;
            case 'horizon_egg':
                $v=$r->validate(['pet'=>['required',Rule::in(['starfox','club_moth'])]]);$key=$v['pet'];$owned=$this->dokiCollection($id,$a);
                abort_if(isset($owned[$key]),422,'Das Ei ist bereits geschlüpft.');
                $story=$this->storyProgress($id);
                if($key==='club_moth'){abort_unless(PandokiClub::active($id),403);abort_unless($story['club_palace_quest']['status']==='done',422,'Schließe zuerst das Palastabenteuer ab.');}
                else abort_unless(count($data['fish'])>=3||$story['horizon_heart']['status']==='done',422,'Entdecke drei Fischarten oder beende das Wächterabenteuer.');
                $this->saveActiveDoki($id,$a);
                DB::table('pandoki_doki_collection')->insert(['user_id'=>$id,'pet_key'=>$key,'xp'=>0,'fed_at'=>now(),'played_at'=>null,'created_at'=>now(),'updated_at'=>now()]);
                $this->changes($id,['pet'=>$key,'pet_xp'=>0,'pet_fed_at'=>now(),'pet_played_at'=>null]);$message='Dein Ei ist geschlüpft!';break;
            case 'garden_plant':case 'garden_harvest':
                abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403,'Pflanzen kannst du nur zu Hause.');
                $v=$r->validate(['plot'=>'required|integer|between:1,3','crop'=>['required_if:action,garden_plant','nullable',Rule::in(array_keys($cfg['crops']))]]);
                $plot=(int)$v['plot'];$key=['user_id'=>$id,'plot'=>$plot];$g=DB::table('pandoki_garden')->where($key)->lockForUpdate()->first();
                if($action==='garden_plant'){
                    abort_if($g,422,'Dieses Beet ist belegt.');$c=$cfg['crops'][$v['crop']];abort_if($p->coins<$c['cost'],422,'Zu wenig Credits.');
                    $this->give($p,-$c['cost'],0);DB::table('pandoki_garden')->insert($key+['crop'=>$v['crop'],'ready_at'=>now()->addMinutes($c['minutes'])]);$message='Dein Beet ist bepflanzt.';
                }else{abort_unless($g&&Carbon::parse($g->ready_at)->isPast(),422,'Die Pflanze wächst noch.');$c=$cfg['crops'][$g->crop];$l=$this->life($id);$qty=($l['resources'][$c['resource']]??0)+$c['amount'];abort_if($qty>999,422,'Vorrat voll.');$l['resources'][$c['resource']]=$qty;$this->saveLife($id,$l);DB::table('pandoki_garden')->where($key)->delete();$message='Geerntet: '.$c['name'].' × '.$c['amount'];}break;
            case 'home_music':
                abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403);$v=$r->validate(['music'=>['required',Rule::in(array_keys($cfg['music']))]]);$data['music']=$v['music'];$this->saveHorizon($id,$data);$message='Hausmusik gespeichert.';break;
            case 'relay_invite':
                $v=$r->validate(['target'=>'required|integer|min:1']);$other=(int)$v['target'];
                abort_unless($this->friend($id,$other),403,'Nur bestätigte Freunde können mitspielen.');
                $cap=DB::table('pandoki_coop')->where('week',$this->weekStart())->where(fn($q)=>$q->where('low_id',$id)->orWhere('high_id',$id))->count();abort_if($cap>=10,422,'Wochenlimit der Einladungen erreicht.');
                abort_unless(DB::table('pandoki_coop')->insertOrIgnore($this->pair($id,$other)+['inviter'=>$id,'week'=>$this->weekStart(),'status'=>'pending','symbol'=>random_int(0,3),'created_at'=>now()]),422,'Ihr habt bereits eine Wochenrunde.');$message='Einladung zur Laternenstaffel verschickt.';break;
            case 'relay_accept':case 'relay_step':case 'relay_claim':case 'relay_decline':
                $v=$r->validate(['run'=>'required|integer|min:1','symbol'=>'required_if:action,relay_step|nullable|integer|between:0,3','turn'=>'required_if:action,relay_step|nullable|integer|between:0,5']);
                $g=DB::table('pandoki_coop')->where('id',$v['run'])->where('week',$this->weekStart())->where(fn($q)=>$q->where('low_id',$id)->orWhere('high_id',$id))->lockForUpdate()->first();
                abort_unless($g,404);$other=(int)$g->low_id===$id?(int)$g->high_id:(int)$g->low_id;abort_unless($this->friend($id,$other),403);
                $query=DB::table('pandoki_coop')->where('id',$g->id);
                if($action==='relay_accept'||$action==='relay_decline'){
                    abort_unless($g->status==='pending'&&(int)$g->inviter!==$id,422,'Keine offene Einladung.');
                    $query->update(['status'=>$action==='relay_accept'?'active':'declined']);$message=$action==='relay_accept'?'Laternenstaffel gestartet.':'Einladung abgelehnt.';
                }elseif($action==='relay_step'){
                    $next=(int)$g->turn%2===0?(int)$g->low_id:(int)$g->high_id;abort_unless($g->status==='active'&&$next===$id&&(int)$v['turn']===(int)$g->turn,422,'Du bist gerade nicht an der Reihe.');
                    $correct=(int)$g->correct+((int)$v['symbol']===(int)$g->symbol?1:0);$turn=(int)$g->turn+1;$query->update(['turn'=>$turn,'correct'=>$correct,'symbol'=>random_int(0,3),'status'=>$turn===6?'done':'active']);$message=$turn===6?'Staffel beendet!':'Dein Freund ist an der Reihe.';
                }else{abort_unless($g->status==='done'&&(int)$g->correct>=5,422,'Mindestens fünf richtige Symbole sind nötig.');abort_unless($this->reward($p,'relay:'.$this->weekStart(),20,15),422,'Wochenbelohnung bereits abgeholt.');$message='Gemeinsame Belohnung erhalten.';}break;
            case 'horizon_event_claim':
                $event=$this->horizonEvent();abort_unless($event&&$pos->region===$event->region&&hypot($pos->x-480,$pos->y-440)<=80,422,'Besuche den aktuellen Team-Eventpunkt.');
                abort_unless($this->reward($p,'horizon-event:'.$this->today(),8,5),422,'Du hast deine Tages-Eventbelohnung bereits abgeholt.');$message='Team-Event abgeschlossen!';break;
            case 'horizon_club_week':
                abort_unless(PandokiClub::active($id),403);abort_unless($this->storyProgress($id)['club_palace_quest']['status']==='done'&&in_array('cloud_palace_finish',$this->interactionProgress($id),true),422,'Entzünde heute die Palastlaternen.');
                abort_unless($this->reward($p,'club-week:'.$this->weekStart(),0,0),422,'Wochenabzeichen bereits abgeholt.');
                DB::table('pandoki_items')->insertOrIgnore(['user_id'=>$id,'item'=>'scarf_palace']);$message='Palast-Sternenseide freigeschaltet.';break;
            case 'ticket_create':
                $v=$r->validate(['category'=>['required',Rule::in(array_keys($cfg['ticket_categories']))],'body'=>'required|string|min:10|max:500']);
                abort_if(DB::table('pandoki_tickets')->where('user_id',$id)->where('status','open')->count()>=3||DB::table('pandoki_tickets')->where('user_id',$id)->where('created_at','>=',now()->subDay())->count()>=5,422,'Zu viele Tickets. Warte auf eine Teamantwort.');
                DB::table('pandoki_tickets')->insert(['user_id'=>$id,'category'=>$v['category'],'body'=>$v['body'],'status'=>'open','created_at'=>now()]);$message='Deine Anfrage wurde privat an das Team geschickt.';break;
        }
        return ['message'=>$message];
    }
}
