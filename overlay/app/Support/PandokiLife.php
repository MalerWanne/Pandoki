<?php
namespace App\Support;
use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

trait PandokiLife {
    private function lifeDefaults(): array {
        return ['resources'=>[],'jobs'=>[],'collection'=>[],'cooldowns'=>[],'crafted'=>0,'trained'=>0,'contributed'=>0,'daily'=>'','streak'=>0,'home_level'=>1,'house_style'=>'classic','team'=>null,'team_day'=>'','titles'=>[],'title'=>null];
    }
    private function life(int $id): array {
        return array_replace($this->lifeDefaults(),$this->unpack(DB::table('pandoki_life')->where('user_id',$id)->value('data')));
    }
    private function saveLife(int $id,array $l): void {DB::table('pandoki_life')->updateOrInsert(['user_id'=>$id],['data'=>json_encode($l,JSON_THROW_ON_ERROR)]);}
    private function contribute(int $id,string $activity,?array &$l=null): void {
        $own=$l===null;if($own)$l=$this->life($id);
        $added=DB::table('pandoki_contributions')->insertOrIgnore(['user_id'=>$id,'day'=>$this->today(),'activity'=>$activity,'team'=>$l['team']]);
        if($added){$l['contributed']++;if($own)$this->saveLife($id,$l);}
    }
    private function challenge(int $id,?string $team=null): array {
        $q=DB::table('pandoki_contributions')->where('day',$this->today());if($team!==null)$q->where('team',$team);
        $config=config('adventure.life.world_event');$target=$team?$config['group_target']:$config['target'];$min=$team?$config['group_minimum_players']:$config['minimum_players'];
        $count=(clone $q)->count();$participants=(clone $q)->distinct()->count('user_id');$mine=(clone $q)->where('user_id',$id)->count();
        $key='community:'.$this->today().':'.($team?'team':'island');
        return ['progress'=>$count,'target'=>$target,'participants'=>$participants,'minimum_players'=>$min,'mine'=>$mine,'ready'=>$count>=$target&&$participants>=$min&&$mine>0,'claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>$key])->exists(),'reward'=>$team?$config['group_reward']:$config['reward']];
    }
    private function lifeMetrics(int $id,array $l): array {
        $story=$this->storyProgress($id);$done=0;foreach(config('adventure.story_quests') as $key=>$q)if(($q['chapter']??0)>0&&($story[$key]['status']??'')==='done')$done++;
        return ['collection'=>count($l['collection']),'crafted'=>$l['crafted'],'trained'=>$l['trained'],'contributed'=>$l['contributed'],'story'=>$done];
    }
    private function lifePanel(int $id): array {
        $l=$this->life($id);$club=PandokiClub::info($id);
        $blocked=DB::table('pandoki_blocks')->where('user_id',$id)->select('blocked_id');$blockedBy=DB::table('pandoki_blocks')->where('blocked_id',$id)->select('user_id');
        $market=DB::table('pandoki_trade_offers as t')->join('users as u','u.id','=','t.seller_id')->where('t.status','open')->whereNotIn('u.id',$blocked)->whereNotIn('u.id',$blockedBy)->orderByDesc('t.id')->select('t.id','t.seller_id','u.name','t.resource','t.amount','t.price');
        $trades=(clone $market)->where('t.seller_id',$id)->get()->concat((clone $market)->where('t.seller_id','!=',$id)->limit(40)->get())->values();
        $leaders=DB::table('pandoki_contributions as c')->join('users as u','u.id','=','c.user_id')->where('c.day',$this->today())->whereNotIn('u.id',$blocked)->whereNotIn('u.id',$blockedBy)->groupBy('u.id','u.name')->select('u.name',DB::raw('COUNT(*) as points'))->orderByDesc('points')->orderBy('u.id')->limit(10)->get();
        return array_merge($l,['metrics'=>$this->lifeMetrics($id,$l),'today'=>$this->today(),'server_time'=>time(),'club'=>$club,'event'=>$this->challenge($id),'group'=>$l['team']?$this->challenge($id,$l['team']):null,'trades'=>$trades,'leaders'=>$leaders]);
    }
    private function regionAllowed(int $id,string $key): bool {
        $r=config('adventure.regions')[$key]??null;if(!$r||!empty($r['tutorial_only']))return false;
        if(!empty($r['night_only'])&&!$this->night())return false;
        if(!empty($r['club_only'])&&!PandokiClub::active($id))return false;
        if(!empty($r['story_unlock'])&&($this->storyProgress($id)[$r['story_unlock']]['status']??null)!=='done')return false;
        return true;
    }
    private function npcPosition(string $key): array {
        $n=config('adventure.npcs')[$key];$hour=now('Europe/Berlin')->hour;
        if($n['region']!=='glade'){
            $phase=((time()+abs(crc32($key))%100)%32)/32;
            $offset=(int)round(22*sin(2*M_PI*$phase));
            $n['x']=max(155,min(805,$n['x']+($hour<10?-20:($hour>=18?20:0))+$offset));
        }
        return $n;
    }
    private function worldLife(int $id,object $pos): array {
        $l=$this->life($id);$owner=$pos->region==='home'?(int)$pos->room_owner:$id;$house=$owner===$id?$l:$this->life($owner);
        $style=$house['house_style'];if($style==='royal'&&!PandokiClub::active($owner))$style='classic';
        $hour=now('Europe/Berlin')->hour;$weather=$pos->region==='frost'?'snow':($pos->region==='home'||$pos->region==='boutique'||$pos->region==='clubhouse'||in_array($pos->region,['archive','cafe','moon_temple'],true)?'indoor':(['clear','clear','breeze','rain','mist','storm'][abs(crc32($this->today().':'.intdiv($hour,3).':'.$pos->region))%6]));
        $npcs=[];foreach(config('adventure.npcs') as $key=>$n){if($n['region']===$pos->region)$npcs[$key]=$this->npcPosition($key);}
        return ['hour'=>$hour,'weather'=>$weather,'npcs'=>$npcs,'house_style'=>$style,'title'=>$l['title'],'club'=>PandokiClub::info($id),'cooldowns'=>$l['cooldowns'],'server_time'=>time(),'tutorial'=>$this->tutorialLive($id,$pos),'next'=>$this->nextLive($id,$pos),'field'=>$this->fieldLive($id,$pos),'horizon'=>$this->horizonLive($id),'explored'=>DB::table('pandoki_explored_objects')->where('user_id',$id)->whereIn('object_key',config('adventure.expeditions.mastery')[$pos->region]['objects']??[])->pluck('object_key')->all()];
    }
    private function lifeAction(Request $r,PlayerProfile $p,object $pos,object $a,string $action): array {
        $id=(int)$p->user_id;$l=$this->life($id);$cfg=config('adventure.life');$message='Gespeichert.';$extra=[];
        switch($action){
            case 'gather':
                $v=$r->validate(['node'=>['required',Rule::in(array_keys($cfg['nodes']))]]);$key=$v['node'];$n=$cfg['nodes'][$key];
                abort_unless($pos->region===$n['region']&&hypot($pos->x-$n['x'],$pos->y-$n['y'])<=60,422,'Laufe zuerst zur Sammelstelle.');
                abort_if(($l['cooldowns'][$key]??0)>time(),422,'Hier wächst gerade etwas nach.');
                $qty=($l['resources'][$n['resource']]??0)+$n['amount'];abort_if($qty>999,422,'Dein Vorrat ist voll.');
                $l['resources'][$n['resource']]=$qty;$l['jobs'][$n['job']]=($l['jobs'][$n['job']]??0)+$n['xp'];$l['cooldowns'][$key]=time()+$n['cooldown'];$l['collection'][$key]=true;
                $this->contribute($id,'gather:'.$key,$l);$message='+'.$n['amount'].' '.$cfg['resources'][$n['resource']]['name'].' · Berufserfahrung gesammelt.';$extra=['interaction'=>['effect'=>'leaf','x'=>$n['x'],'y'=>$n['y'],'rewarded'=>false]];break;
            case 'craft':
                $v=$r->validate(['recipe'=>['required',Rule::in(array_keys($cfg['recipes']))]]);$key=$v['recipe'];$recipe=$cfg['recipes'][$key];
                abort_if(($l['jobs'][$recipe['job']]??0)<$recipe['requires'],422,'Dir fehlt Berufserfahrung.');
                if(isset($recipe['item'])){abort_unless(PandokiClub::allowed($recipe['item'],PandokiClub::active($id)),403,'Dieser Gegenstand gehört zum Club.');abort_if(DB::table('pandoki_items')->where(['user_id'=>$id,'item'=>$recipe['item']])->exists(),422,'Du besitzt diesen Gegenstand schon.');}
                foreach($recipe['ingredients'] as $k=>$n){abort_if(($l['resources'][$k]??0)<$n,422,'Dir fehlen Materialien.');$l['resources'][$k]-=$n;}
                foreach($recipe['output']??[] as $k=>$n){$l['resources'][$k]=($l['resources'][$k]??0)+$n;abort_if($l['resources'][$k]>999,422,'Dein Vorrat ist voll.');}
                if(isset($recipe['item']))DB::table('pandoki_items')->insert(['user_id'=>$id,'item'=>$recipe['item']]);
                $l['crafted']++;$l['jobs'][$recipe['job']]=($l['jobs'][$recipe['job']]??0)+$recipe['xp'];$this->contribute($id,'craft:'.$key,$l);$message='Hergestellt: '.$recipe['name'];break;
            case 'daily_claim':
                abort_if($l['daily']===$this->today(),422,'Heute bereits abgeholt.');
                abort_unless($this->reward($p,'daily-login:'.$this->today(),10,5),422,'Heute bereits abgeholt.');
                $l['streak']=$l['daily']===now('Europe/Berlin')->subDay()->toDateString()?$l['streak']+1:1;$l['daily']=$this->today();$message='Dein Tagesgeschenk: 10 Credits + 5 XP.';break;
            case 'home_upgrade':
                abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403,'Nur in deinem Baumhaus.');
                abort_if($l['home_level']>=3,422,'Dein Baumhaus ist vollständig ausgebaut.');$cost=80*$l['home_level'];abort_if($p->coins<$cost,422,'Nicht genug Credits.');$this->give($p,-$cost,0);$l['home_level']++;$message='Mehr Platz für deine Möbel!';break;
            case 'home_style':
                $v=$r->validate(['style'=>['required',Rule::in(array_keys($cfg['house_styles']))]]);abort_unless($pos->region==='home'&&(int)$pos->room_owner===$id,403,'Nur in deinem Baumhaus.');abort_if(!empty($cfg['house_styles'][$v['style']]['club_only'])&&!PandokiClub::active($id),403,'Club-Stil.');$l['house_style']=$v['style'];$message='Baumhaus-Stil geändert.';break;
            case 'pet_train':
                abort_unless($a->pet,422,'Adoptiere zuerst einen Doki.');abort_if(($l['cooldowns']['pet_train']??0)>time(),422,'Dein Doki braucht eine Pause.');abort_if(($l['resources']['snack']??0)<1,422,'Backe oder handle zuerst einen Doki-Snack.');
                $l['resources']['snack']--;$l['trained']++;$l['cooldowns']['pet_train']=time()+600;$this->changes($id,['pet_xp'=>(int)$a->pet_xp+8]);$this->contribute($id,'pet:train',$l);$message='Dein Doki hat einen Trick gelernt! +8 Doki-XP.';break;
            case 'team_join':
                $v=$r->validate(['team'=>['required',Rule::in(array_keys($cfg['teams']))]]);abort_if($l['team_day']===$this->today(),422,'Du kannst deine Gemeinschaft einmal täglich wechseln.');
                $l['team']=$v['team'];$l['team_day']=$this->today();$message='Willkommen bei '.$cfg['teams'][$v['team']]['name'].'!';break;
            case 'community_claim':
                $v=$r->validate(['scope'=>['required',Rule::in(['island','team'])]]);abort_if($v['scope']==='team'&&!$l['team'],422,'Tritt einer Gemeinschaft bei.');
                $c=$this->challenge($id,$v['scope']==='team'?$l['team']:null);abort_unless($c['ready']&&!$c['claimed'],422,'Das Ziel ist noch nicht erreicht oder wurde schon belohnt.');
                abort_unless($this->reward($p,'community:'.$this->today().':'.$v['scope'],$c['reward'],15),422,'Bereits erhalten.');$message='Gemeinschaftsbelohnung erhalten!';break;
            case 'title_claim':
                $v=$r->validate(['title'=>['required',Rule::in(array_keys($cfg['titles']))]]);$key=$v['title'];$t=$cfg['titles'][$key];abort_unless(($this->lifeMetrics($id,$l)[$t['metric']]??0)>=$t['target'],422,'Erfolg noch nicht erreicht.');
                if($this->reward($p,'title:'.$key,$t['credits'],10))$l['titles'][$key]=true;
                $l['title']=$key;$message='Titel ausgerüstet: '.$t['name'];break;
            case 'title_clear':$l['title']=null;break;
            case 'trade_offer':
                $v=$r->validate(['resource'=>['required',Rule::in(array_keys($cfg['resources']))],'amount'=>'required|integer|min:1|max:25','price'=>'required|integer|min:1|max:200']);
                abort_if(DB::table('pandoki_trade_offers')->where(['seller_id'=>$id,'status'=>'open'])->count()>=5,422,'Du hast bereits fünf offene Angebote.');
                abort_if(($l['resources'][$v['resource']]??0)<$v['amount'],422,'Nicht genug Material.');
                $l['resources'][$v['resource']]-=$v['amount'];DB::table('pandoki_trade_offers')->insert(['seller_id'=>$id,'resource'=>$v['resource'],'amount'=>$v['amount'],'price'=>$v['price'],'status'=>'open','created_at'=>now(),'updated_at'=>now()]);$message='Angebot erstellt. Material sicher reserviert.';break;
            case 'trade_buy':case 'trade_cancel':
                $v=$r->validate(['offer'=>'required|integer|min:1']);$offer=DB::table('pandoki_trade_offers')->where('id',$v['offer'])->lockForUpdate()->first();
                abort_unless($offer&&$offer->status==='open',422,'Das Angebot ist nicht mehr verfügbar.');$seller=(int)$offer->seller_id;$res=$offer->resource;abort_unless(isset($cfg['resources'][$res]),422,'Unbekanntes Material.');
                $qty=($l['resources'][$res]??0)+(int)$offer->amount;abort_if($qty>999,422,'Dein Vorrat ist voll.');
                if($action==='trade_cancel'){abort_unless($seller===$id,403,'Nicht dein Angebot.');$status='cancelled';$buyer=null;$message='Material zurückgegeben.';}
                else{abort_if($seller===$id||$this->blocked($id,$seller),403,'Dieses Angebot ist nicht verfügbar.');abort_if($p->coins<$offer->price,422,'Nicht genug Credits.');$sp=$this->lockedProfile($seller);$this->give($p,-(int)$offer->price,0);$this->give($sp,(int)$offer->price,0);$status='filled';$buyer=$id;$message='Handel erfolgreich abgeschlossen.';}
                $l['resources'][$res]=$qty;DB::table('pandoki_trade_offers')->where('id',$offer->id)->update(['status'=>$status,'buyer_id'=>$buyer,'updated_at'=>now()]);break;
        }
        $this->saveLife($id,$l);return array_merge(['message'=>$message],$extra);
    }
}
