<?php
namespace App\Support;

use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

trait PandokiNext {
    private function nextData(int $id):array {
        return array_replace(['outfits'=>[],'eggs'=>[],'petgear'=>[],'pet_rest'=>[],'rooms'=>[],'room_colors'=>[],'visitors'=>'friends','party_until'=>0,'job'=>null,'sold_day'=>'','sold'=>0],$this->unpack(DB::table('pandoki_next_data')->where('user_id',$id)->value('data')));
    }
    private function saveNext(int $id,array $n):void {
        DB::table('pandoki_next_data')->updateOrInsert(['user_id'=>$id],['data'=>json_encode($n,JSON_THROW_ON_ERROR)]);
    }
    private function nextRole(int $id):string {return (string)(DB::table('users')->where('id',$id)->value('role')??'player');}
    private function nextItemAllowed(int $id,string $key):bool {
        return PandokiClub::allowed($key,PandokiClub::active($id),PandokiClub::beta($id),$this->nextRole($id));
    }
    private function nextOwned(int $id,string $key):bool {return DB::table('pandoki_items')->where(['user_id'=>$id,'item'=>$key])->exists();}
    private function nextEquipment(int $id,array $eq):array {
        $club=PandokiClub::active($id);$beta=PandokiClub::beta($id);$role=$this->nextRole($id);
        return PandokiClub::equipment($eq,$club,$beta,$role);
    }
    private function night():bool {$h=now('Europe/Berlin')->hour;return $h>=20||$h<6;}
    private function marketOpen():bool {$h=now('Europe/Berlin')->hour;return $h>=6&&$h<23;}
    private function nextSeason():array {
        $d=now('Europe/Berlin');$m=$d->month;$day=$d->day;
        [$key,$name,$tile]=match(true){
            $m===12&&$day>=30||$m===1&&$day===1=>['newyear','Sternensilvester',[0,0]],
            $m===12&&$day<30||$m===1||$m===2=>['winter','Winterglanz',[0,0]],
            $m===10=>['spooky','Kürbisnacht',[1,0]],
            $m>=3&&$m<=5=>['spring','Blüten- und Eiersuche',[0,1]],
            $m>=6&&$m<=8=>['summer','Sonnenfest',[1,1]],
            $m===9=>['birthday','Inselgeburtstag',[1,1]],
            default=>['lantern','Laternenfest',[1,0]],
        };
        // January belongs to the winter season of its calendar year; each festival has its own collection.
        return ['key'=>$key,'name'=>$name,'tile'=>$tile,'period'=>$d->year.'-'.$key,'day'=>$this->today()];
    }
    private function nextSeasonMarks(int $id,array $s):array {
        $prefix='season:'.$s['period'].':';
        return DB::table('pandoki_rewards')->where('user_id',$id)->where('reward','like',$prefix.'%')->pluck('reward')->map(fn($k)=>(int)substr($k,strlen($prefix)))->all();
    }
    private function homeAccessible(int $id,int $owner):bool {
        if($id===$owner)return true;
        return $this->friend($id,$owner)&&$this->nextData($owner)['visitors']==='friends';
    }
    private function roomAllowed(int $owner,string $room):bool {
        $cfg=config('pandoki_next.rooms')[$room]??null;
        return $cfg&&(int)$this->life($owner)['home_level']>=$cfg['level']&&(empty($cfg['club_only'])||PandokiClub::active($owner));
    }
    private function roomFurniture(int $owner,string $room):array {
        return $room==='hall'?$this->unpack(DB::table('pandoki_adventures')->where('user_id',$owner)->value('home')):($this->nextData($owner)['rooms'][$room]??[]);
    }
    private function saveRoomFurniture(int $id,string $room,array $home):void {
        if($room==='hall'){$this->changes($id,['home'=>json_encode($home)]);return;}
        $n=$this->nextData($id);$n['rooms'][$room]=$home;$this->saveNext($id,$n);
    }
    private function furnitureElsewhere(int $id,string $room,string $item):bool {
        if($room!=='hall'&&isset($this->roomFurniture($id,'hall')[$item]))return true;
        foreach($this->nextData($id)['rooms'] as $name=>$f)if($room!==$name&&isset($f[$item]))return true;
        return false;
    }
    private function petGear(array $n,?string $pet,bool $club,bool $beta,string $role):?string {
        if(!$pet)return null;$key=$n['petgear'][$pet]??null;
        return $key&&PandokiClub::allowed($key,$club,$beta,$role)?$key:null;
    }
    private function petNeeds(object $a,array $n):?array {
        if(!$a->pet)return null;$now=now()->timestamp;
        $feed=$a->pet_fed_at?Carbon::parse($a->pet_fed_at)->timestamp:$now;
        $play=$a->pet_played_at?Carbon::parse($a->pet_played_at)->timestamp:$now;
        $rest=(int)($n['pet_rest'][$a->pet]??$now);
        return ['hunger'=>max(25,100-(int)max(0,floor(($now-$feed)/1800))*8),'joy'=>max(25,100-(int)max(0,floor(($now-$play)/1800))*7),'energy'=>max(25,100-(int)max(0,floor(($now-$rest)/2700))*6),'stage'=>1+((int)$a->pet_xp>=30?1:0)+((int)$a->pet_xp>=80?1:0)];
    }
    private function nextLive(int $id,object $pos):array {
        $n=$this->nextData($id);$season=$this->nextSeason();$room=$pos->home_room??'hall';
        $owner=$pos->region==='home'?(int)$pos->room_owner:$id;$ownerData=$owner===$id?$n:$this->nextData($owner);
        $color=$ownerData['room_colors'][$room]??null;
        if($color==='royal'&&!PandokiClub::active($owner))$color='classic';
        $announcement=DB::table('pandoki_next_announcements')->where('ends_at','>',now())->orderByDesc('id')->first();
        return ['night'=>$this->night(),'market_open'=>$this->marketOpen(),'season'=>$season,'marks'=>$pos->region==='festival'?$this->nextSeasonMarks($id,$season):[],
            'room'=>$room,'room_color'=>$color,'party_until'=>(int)$ownerData['party_until'],'job'=>$n['job'],
            'warning'=>($n['warning']['until']??0)>now()->timestamp?($n['warning']['reason']??'other'):null,'announcement'=>$announcement?config('pandoki_next.announcements.'.$announcement->kind):null,'spectating'=>(bool)($pos->spectating??false),'now'=>now()->timestamp];
    }
    private function nextPanel(int $id,object $a,$friends):array {
        $n=$this->nextData($id);$pos=$this->presence($id);$season=$this->nextSeason();$accepted=$friends->filter(fn($f)=>$f['status']==='accepted')->pluck('id')->all();
        $friendships=DB::table('pandoki_next_friendship')->where(fn($q)=>$q->where('low_id',$id)->orWhere('high_id',$id))->get();
        $points=[];foreach($friendships as $f){$other=(int)$f->low_id===$id?(int)$f->high_id:(int)$f->low_id;if(in_array($other,$accepted))$points[$other]=(int)$f->points;}
        $gifts=DB::table('pandoki_next_gifts as g')->join('users as u','u.id','=','g.sender_id')->where('receiver_id',$id)->whereIn('sender_id',$accepted)->orderByDesc('g.id')->limit(15)->select('g.resource','g.amount','u.name','g.created_at')->get();
        $shows=DB::table('pandoki_next_showcases as s')->join('users as u','u.id','=','s.user_id')->where('s.week',$this->weekStart())->whereNotIn('s.user_id',DB::table('pandoki_blocks')->where('user_id',$id)->select('blocked_id'))->whereNotIn('s.user_id',DB::table('pandoki_blocks')->where('blocked_id',$id)->select('user_id'))->orderByDesc('s.id')->limit(40)->select('s.*','u.name','u.role','u.is_beta_tester')->get();
        $showIds=$shows->pluck('id');$votes=DB::table('pandoki_next_votes')->whereIn('showcase_id',$showIds)->groupBy('showcase_id')->selectRaw('showcase_id, count(*) as count')->pluck('count','showcase_id');$mine=DB::table('pandoki_next_votes')->whereIn('showcase_id',$showIds)->where('user_id',$id)->pluck('showcase_id')->all();
        $clubIds=PandokiClub::activeQuery()->whereIn('user_id',$shows->pluck('user_id'))->pluck('user_id')->all();
        $showData=$shows->map(function($s)use($votes,$mine,$clubIds){
            $snap=$this->unpack($s->snapshot);$club=in_array($s->user_id,$clubIds);$beta=(bool)$s->is_beta_tester;
            if($s->kind==='fashion')$snap['equipment']=PandokiClub::equipment($snap['equipment']??[],$club,$beta,$s->role);
            elseif(!$this->petAllowed($snap['pet']??null,$club,$beta))$snap['pet']=null;
            return ['id'=>(int)$s->id,'user_id'=>(int)$s->user_id,'name'=>$s->name,'kind'=>$s->kind,'snapshot'=>$snap,'votes'=>(int)($votes[$s->id]??0),'voted'=>in_array($s->id,$mine)];
        })->values();
        $rooms=[];$owner=$pos->region==='home'?(int)$pos->room_owner:$id;
        foreach(config('pandoki_next.rooms') as $k=>$r)$rooms[$k]=['name'=>$r['name'],'allowed'=>$this->roomAllowed($owner,$k),'level'=>$r['level'],'club_only'=>!empty($r['club_only'])];
        return ['outfits'=>$n['outfits'],'eggs'=>$n['eggs'],'petgear'=>$n['petgear'],'needs'=>$this->petNeeds($a,$n),'rooms'=>$rooms,'visitors'=>$n['visitors'],'party_until'=>$n['party_until'],'job'=>$n['job'],
           'season'=>$season,'marks'=>$this->nextSeasonMarks($id,$season),'friend_points'=>$points,'gifts'=>$gifts,'shows'=>$showData,'market_open'=>$this->marketOpen(),'now'=>now()->timestamp,
           'club_month_claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>'club-month:'.now('Europe/Berlin')->format('Y-m')])->exists(),
           'outfit_limit'=>PandokiClub::active($id)?8:3];
    }
    private function nextNear(object $pos,array $s):void {
        abort_unless($pos->region===$s['region']&&hypot($pos->x-$s['x'],$pos->y-$s['y'])<=60,422,'Laufe zuerst zum Weltobjekt.');
    }
    private function nextSpot(PlayerProfile $p,object $pos,object $a,string $key,array $s):array {
        $this->nextNear($pos,$s);$id=(int)$p->user_id;$n=$this->nextData($id);$out=['interaction'=>['effect'=>'spark','x'=>$s['x'],'y'=>$s['y']]];$message=$s['name'];
        switch($s['activity']){
            case 'transport':$this->travel($id,$s['destination']);$out=['interaction'=>['travel'=>true]];$message='Gute Reise!';break;
            case 'ride':case 'music':
                $this->touch($id,['emote'=>$s['activity']==='ride'?'swing':'dance','emote_until'=>now()->addSeconds(12)]);
                $out['interaction']['effect']=$s['activity']==='music'?'bell':'spark';$message=$s['activity']==='ride'?'Dein Panda hat Spaß am Fahrgeschäft!':'Die Insel spielt Musik!';break;
            case 'night':
                $this->reward($p,'nightfire:'.$this->today(),5,5);$message='Glühwürmchen gefunden!';break;
            case 'job_start':
                abort_if($n['job']&&$n['job']['expires']>now()->timestamp,422,'Du hast bereits einen Auftrag.');
                $job=$s['job'];$cfg=config('pandoki_next.jobs.'.$job);$n['job']=['key'=>$job,'expires'=>now()->timestamp+600];$this->saveNext($id,$n);
                $message=$cfg['name'].' angenommen. Ziel: '.config('adventure.interactions.'.$cfg['finish'].'.name');break;
            case 'job_finish':
                $job=$s['job'];abort_unless($n['job']&&$n['job']['key']===$job&&$n['job']['expires']>now()->timestamp,422,'Hole zuerst einen aktuellen Auftrag ab.');
                $l=$this->life($id);$cfg=config('pandoki_next.jobs.'.$job);
                abort_unless($this->reward($p,'job:'.$this->today().':'.$job,10,6),422,'Diesen Tagesauftrag hast du schon erfüllt.');
                foreach($cfg['requirements'] as $r=>$qty){abort_if(($l['resources'][$r]??0)<$qty,422,'Benötigte Materialien fehlen.');$l['resources'][$r]-=$qty;}
                $l['jobs'][$job]=($l['jobs'][$job]??0)+8;$this->contribute($id,'job:'.$job,$l);$this->saveLife($id,$l);
                $n['job']=null;$this->saveNext($id,$n);$message='Auftrag erledigt! +10 Credits, +6 XP, +8 Berufserfahrung.';break;
            case 'seasonal':
                $season=$this->nextSeason();$this->reward($p,'season:'.$season['period'].':'.$s['mark'],2,2);
                if(count($this->nextSeasonMarks($id,$season))>=5&&$this->reward($p,'season-complete:'.$season['period'],12,8)){
                    DB::table('pandoki_items')->insertOrIgnore(['user_id'=>$id,'item'=>'fest_'.$season['key']]);$message='Alle Festfunde entdeckt! Saison-Schal freigeschaltet.';
                }else $message='Festfund im Sammelbuch gespeichert.';break;
            case 'pulse':
                $hour=now('Europe/Berlin')->hour;$goal=2+intdiv($hour,6)%2;
                abort_unless(DB::table('pandoki_contributions')->where(['user_id'=>$id,'day'=>$this->today()])->count()>=$goal,422,'Erledige heute mindestens '.$goal.' Inselaktivitäten.');
                $this->reward($p,'pulse:'.$this->today().':'.intdiv($hour,6),5,4);$message='Inselaufgabe erledigt!';break;
            case 'shop':$out=['interaction'=>['panel'=>'jobs']];break;
            case 'school':
                abort_unless($a->pet,422,'Bring einen Doki mit.');abort_unless($this->reward($p,'school:'.$this->today(),0,0),422,'Heute bereits in der Schule gewesen.');
                $this->changes($id,['pet_xp'=>(int)$a->pet_xp+8]);$message='Training abgeschlossen! +8 Doki-XP.';break;
            case 'pet_rest':
                abort_unless($a->pet,422,'Bring einen Doki mit.');$n['pet_rest'][$a->pet]=now()->timestamp;$this->saveNext($id,$n);$message='Dein Doki ist erholt.';break;
            case 'fashion':case 'pet_show':$out=['interaction'=>['panel'=>'show']];break;
        }
        return $out+['message'=>$message];
    }
    private function nextAction(Request $r,PlayerProfile $p,object $pos,object $a,string $action):array {
        $id=(int)$p->user_id;$n=$this->nextData($id);$message='Gespeichert.';$cfg=config('pandoki_next');$club=PandokiClub::active($id);$beta=PandokiClub::beta($id);
        switch($action){
            case 'next_outfit_save':case 'next_outfit_load':case 'next_outfit_remove':
                $v=$r->validate(['slot'=>'required|integer|between:1,8']);$slot=(int)$v['slot'];
                abort_if($slot>($club?8:3)&&$action!=='next_outfit_remove',403,'Dieser Outfitplatz gehört zum Club.');
                if($action==='next_outfit_save')$n['outfits'][$slot]=['equipment'=>$this->nextEquipment($id,$this->unpack($a->equipped)),'style'=>$p->avatar_style];
                elseif($action==='next_outfit_remove')unset($n['outfits'][$slot]);
                else{
                    $o=$n['outfits'][$slot]??null;abort_unless($o,404);$eq=$this->nextEquipment($id,$o['equipment']);
                    $owned=DB::table('pandoki_items')->where('user_id',$id)->pluck('item')->all();
                    $eq=array_filter($eq,fn($key)=>in_array($key,$owned,true));$this->changes($id,['equipped'=>json_encode($eq)]);
                    if(isset(config('pandoki.styles')[$o['style']])){$p->avatar_style=$o['style'];$p->save();}
                }break;
            case 'next_egg_start':case 'next_egg_hatch':
                $v=$r->validate(['pet'=>['required',Rule::in(array_keys(config('adventure.pets')))]]);$key=$v['pet'];$pet=config('adventure.pets')[$key];
                abort_unless(isset($pet['hatch_minutes'])&&$this->petAllowed($key,$club,$beta),403,'Dieses Ei ist nicht verfügbar.');
                $owned=$this->dokiCollection($id,$a);abort_if(isset($owned[$key]),422,'Diesen Doki besitzt du bereits.');
                if($action==='next_egg_start'){
                    abort_if(isset($n['eggs'][$key]),422,'Dieses Ei brütet bereits.');abort_if(count($n['eggs'])>=3,422,'Maximal drei Eier gleichzeitig.');
                    abort_if($p->coins<$pet['price'],422,'Nicht genug Credits.');$this->give($p,-$pet['price'],0);
                    $n['eggs'][$key]=now()->timestamp+$pet['hatch_minutes']*60;$message='Das Ei wird ausgebrütet.';
                }else{
                    abort_unless(isset($n['eggs'][$key])&&$n['eggs'][$key]<=now()->timestamp,422,'Das Ei ist noch nicht bereit.');
                    $this->saveActiveDoki($id,$a);DB::table('pandoki_doki_collection')->insert(['user_id'=>$id,'pet_key'=>$key,'xp'=>0,'fed_at'=>now(),'played_at'=>null,'created_at'=>now(),'updated_at'=>now()]);
                    $this->changes($id,['pet'=>$key,'pet_xp'=>0,'pet_fed_at'=>now(),'pet_played_at'=>null]);unset($n['eggs'][$key]);$n['pet_rest'][$key]=now()->timestamp;$message='Dein Doki ist geschlüpft!';
                }break;
            case 'next_petgear':
                abort_unless($a->pet,422,'Wähle einen Doki.');$v=$r->validate(['item'=>'nullable|string|max:32']);$k=$v['item']??null;
                if($k){abort_unless((config('adventure.items')[$k]['type']??null)==='petgear'&&$this->nextItemAllowed($id,$k)&&$this->nextOwned($id,$k),403,'Gegenstand nicht verfügbar.');$n['petgear'][$a->pet]=$k;}else unset($n['petgear'][$a->pet]);break;
            case 'next_home_room':
                abort_unless($pos->region==='home',422,'Betritt zuerst ein Baumhaus.');$v=$r->validate(['room'=>['required',Rule::in(array_keys($cfg['rooms']))]]);
                abort_unless($this->roomAllowed((int)$pos->room_owner,$v['room']),403,'Raum gesperrt.');
                $this->touch($id,['home_room'=>$v['room'],'x'=>480,'y'=>440,'move_ms'=>0,'emote'=>null,'emote_until'=>null]);$message=$cfg['rooms'][$v['room']]['name'];break;
            case 'next_room_color':
                abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403);$v=$r->validate(['color'=>['required',Rule::in(array_keys($cfg['palette']))]]);
                abort_if(!empty($cfg['palette'][$v['color']]['club_only'])&&!$club,403);$n['room_colors'][$pos->home_room]=$v['color'];break;
            case 'next_visitors':
                $v=$r->validate(['mode'=>'required|in:friends,closed']);$n['visitors']=$v['mode'];if($v['mode']==='closed')$n['party_until']=0;break;
            case 'next_party':
                abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403);
                $n['party_until']=$n['party_until']>now()->timestamp?0:now()->timestamp+1800;if($n['party_until'])$n['visitors']='friends';break;
            case 'next_sell':
                $s=config('adventure.interactions.market_sell');$this->nextNear($pos,$s);abort_unless($this->marketOpen(),422,'Der Ankauf ist von 06 bis 23 Uhr geöffnet.');
                $v=$r->validate(['resource'=>['required',Rule::in(array_keys($cfg['sell']))],'amount'=>'required|integer|between:1,10']);$qty=(int)$v['amount'];$l=$this->life($id);
                if($n['sold_day']!==$this->today()){$n['sold_day']=$this->today();$n['sold']=0;}
                abort_if($n['sold']+$qty>25,422,'Tageslimit: 25 Materialien.');abort_if(($l['resources'][$v['resource']]??0)<$qty,422,'Nicht genug Material.');
                $l['resources'][$v['resource']]-=$qty;$n['sold']+=$qty;$coins=$qty*$cfg['sell'][$v['resource']];$this->give($p,$coins,0);$this->saveLife($id,$l);$message='+'.$coins.' Credits durch Verkauf.';break;
            case 'next_job_cancel':$n['job']=null;break;
            case 'next_gift':
                $v=$r->validate(['target'=>'required|integer|min:1','resource'=>['required',Rule::in(array_keys(config('adventure.life.resources')))]]);
                $other=(int)$v['target'];abort_unless($this->friend($id,$other),403,'Nur bestätigte Freunde.');
                $this->lockedProfile($other);$l=$this->life($id);$recipient=$this->life($other);$key=$v['resource'];
                abort_if(DB::table('pandoki_next_gifts')->where(['sender_id'=>$id,'day'=>$this->today()])->count()>=3,422,'Drei Geschenke pro Tag.');
                abort_if(($l['resources'][$key]??0)<1||($recipient['resources'][$key]??0)>=999,422,'Material fehlt oder Vorrat voll.');
                $l['resources'][$key]--;$recipient['resources'][$key]=($recipient['resources'][$key]??0)+1;
                $this->saveLife($id,$l);$this->saveLife($other,$recipient);
                DB::table('pandoki_next_gifts')->insert(['sender_id'=>$id,'receiver_id'=>$other,'resource'=>$key,'amount'=>1,'day'=>$this->today(),'created_at'=>now()]);
                $pair=$this->pair($id,$other);DB::table('pandoki_next_friendship')->insertOrIgnore($pair);DB::table('pandoki_next_friendship')->where($pair)->increment('points');$message='Geschenk geschickt! Freundschaft +1.';break;
            case 'next_show_enter':
                $v=$r->validate(['kind'=>'required|in:fashion,pet']);$kind=$v['kind'];$this->nextNear($pos,config('adventure.interactions.'.($kind==='fashion'?'fashion_stage':'pet_show')));
                if($kind==='pet'){abort_unless($a->pet,422,'Bring deinen Doki mit.');$snap=['pet'=>$a->pet,'stage'=>$this->petNeeds($a,$n)['stage']];}
                else $snap=['style'=>$p->avatar_style,'equipment'=>$this->nextEquipment($id,$this->unpack($a->equipped))];
                abort_unless(DB::table('pandoki_next_showcases')->insertOrIgnore(['user_id'=>$id,'kind'=>$kind,'week'=>$this->weekStart(),'snapshot'=>json_encode($snap),'created_at'=>now()]),422,'Du nimmst diese Woche bereits teil.');
                $message='Teilnahme gespeichert!';break;
            case 'next_show_vote':
                $v=$r->validate(['show'=>'required|integer|min:1']);$show=DB::table('pandoki_next_showcases')->where('id',$v['show'])->where('week',$this->weekStart())->first();
                abort_unless($show&&(int)$show->user_id!==$id&&!$this->blocked($id,(int)$show->user_id),403);
                abort_if(DB::table('pandoki_next_votes')->where(['user_id'=>$id,'day'=>$this->today()])->count()>=5,422,'Fünf Stimmen pro Tag.');
                abort_unless(DB::table('pandoki_next_votes')->insertOrIgnore(['user_id'=>$id,'showcase_id'=>$show->id,'day'=>$this->today(),'created_at'=>now()]),422,'Bereits abgestimmt.');$message='Stimme abgegeben.';break;
            case 'next_club_month':
                abort_unless($club,403,'Nur mit aktiver Clubmitgliedschaft.');abort_unless($this->reward($p,'club-month:'.now('Europe/Berlin')->format('Y-m'),0,0),422,'Monatsgeschenk abgeholt.');
                DB::table('pandoki_items')->insertOrIgnore(['user_id'=>$id,'item'=>'club_month_hat']);$message='Club-Monatsstern erhalten.';break;
            case 'next_spectate_exit':
                $this->touch($id,['spectating'=>false,'region'=>'glade','room_owner'=>0,'home_room'=>'hall','x'=>480,'y'=>440,'move_ms'=>0]);$message='Beobachtung beendet.';break;
        }
        $this->saveNext($id,$n);return ['message'=>$message];
    }
}
