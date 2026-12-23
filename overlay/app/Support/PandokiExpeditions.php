<?php
namespace App\Support;
use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

trait PandokiExpeditions {
    private function expeditionConfig():array {return config('adventure.expeditions');}
    private function albumKeys(bool $club=false):array {
        return array_keys(array_filter(config('adventure.landmarks'),fn($s)=>!empty($s['album'])&&(!empty($s['club_only'])===$club)));
    }
    private function albumCount(int $id,bool $club=false):int {
        return DB::table('pandoki_claims')->where('user_id',$id)->whereIn('landmark',$this->albumKeys($club))->count();
    }
    private function visitedObjects(int $id):array {return DB::table('pandoki_explored_objects')->where('user_id',$id)->pluck('object_key')->all();}
    private function markExplored(int $id,string $key):void {DB::table('pandoki_explored_objects')->insertOrIgnore(['user_id'=>$id,'object_key'=>$key,'created_at'=>now()]);}
    private function weekStart():string {return now('Europe/Berlin')->startOfWeek()->toDateString();}
    private function missionMetrics(int $id,string $from,string $to):array {
        $rows=DB::table('pandoki_contributions')->where('user_id',$id)->whereBetween('day',[$from,$to])->pluck('activity');
        $metrics=['gather'=>0,'interact'=>0,'craft'=>0,'game'=>0,'post'=>0,'visits'=>0];
        foreach($rows as $activity){$prefix=explode(':',$activity,2)[0];if(isset($metrics[$prefix])&&$prefix!=='post'&&$prefix!=='visits')$metrics[$prefix]++;}
        $free=array_keys(array_filter(config('adventure.regions'),fn($r)=>empty($r['club_only'])));
        $metrics['visits']=DB::table('pandoki_visits')->where('user_id',$id)->whereBetween('day',[$from,$to])->whereIn('region',$free)->distinct()->count('region');
        $metrics['post']=DB::table('pandoki_postcards')->where('sender_id',$id)->whereBetween('day',[$from,$to])->count();
        return $metrics;
    }
    private function expeditionMissions(int $id):array {
        $cfg=$this->expeditionConfig();$today=$this->today();$week=$this->weekStart();
        $dailyKeys=array_keys($cfg['daily']);$offset=(int)now('Europe/Berlin')->dayOfYear%count($dailyKeys);
        $daily=[];for($i=0;$i<3;$i++){$k=$dailyKeys[($i+$offset)%count($dailyKeys)];$daily[$k]=$cfg['daily'][$k];}
        $dailyMetrics=$this->missionMetrics($id,$today,$today);$weeklyMetrics=$this->missionMetrics($id,$week,$today);
        $out=[];foreach(['daily'=>[$daily,$today,$dailyMetrics],'weekly'=>[$cfg['weekly'],$week,$weeklyMetrics]] as $scope=>[$list,$period,$metrics]){
            foreach($list as $key=>$m){
                $reward='expedition:'.$scope.':'.$period.':'.$key;
                $out[$scope][$key]=array_merge($m,['progress'=>$metrics[$m['metric']]??0,'period'=>$period,'claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>$reward])->exists()]);
            }
        }
        return $out;
    }
    private function petAllowed(?string $pet,bool $club,bool $beta=false):bool {
        if(!$pet)return true;
        $cfg=config('adventure.pets')[$pet]??null;
        return $cfg!==null&&(empty($cfg['club_only'])||$club)&&(empty($cfg['beta_only'])||$beta);
    }
    // Preserve the installed Beta 7 active companion including its experience and cooldowns.
    private function saveActiveDoki(int $id,object $a):void {
        if(!$a->pet)return;
        $key=['user_id'=>$id,'pet_key'=>$a->pet];DB::table('pandoki_doki_collection')->insertOrIgnore($key+['created_at'=>now(),'updated_at'=>now()]);DB::table('pandoki_doki_collection')->where($key)->update(['xp'=>(int)$a->pet_xp,'fed_at'=>$a->pet_fed_at,'played_at'=>$a->pet_played_at,'updated_at'=>now()]);
    }
    private function dokiCollection(int $id,object $a):array {
        $out=[];foreach(DB::table('pandoki_doki_collection')->where('user_id',$id)->get() as $row){
            if(isset(config('adventure.pets')[$row->pet_key]))$out[$row->pet_key]=['xp'=>(int)$row->xp,'level'=>1+intdiv((int)$row->xp,20),'fed_at'=>$row->fed_at,'played_at'=>$row->played_at];
        }
        if($a->pet&&isset(config('adventure.pets')[$a->pet]))$out[$a->pet]=['xp'=>(int)$a->pet_xp,'level'=>1+intdiv((int)$a->pet_xp,20),'fed_at'=>$a->pet_fed_at,'played_at'=>$a->pet_played_at];
        return $out;
    }
    private function activateDoki(int $id,string $key,array $owned):void {
        $p=$owned[$key];$this->changes($id,['pet'=>$key,'pet_xp'=>$p['xp'],'pet_fed_at'=>$p['fed_at'],'pet_played_at'=>$p['played_at']]);
    }
    private function normalizeDoki(int $id,object $a):object {
        if($a->pet&&!$this->petAllowed($a->pet,PandokiClub::active($id),PandokiClub::beta($id))){
            $this->saveActiveDoki($id,$a);$owned=$this->dokiCollection($id,$a);$found=false;
            foreach($owned as $key=>$v)if($this->petAllowed($key,PandokiClub::active($id),PandokiClub::beta($id))){$this->activateDoki($id,$key,$owned);$found=true;break;}
            if(!$found)$this->changes($id,['pet'=>null,'pet_xp'=>0,'pet_fed_at'=>null,'pet_played_at'=>null]);
            return $this->adventure($id);
        }
        return $a;
    }
    private function friendWeek(int $id,array $friendIds):array {
        $ids=array_values(array_unique(array_merge([$id],$friendIds)));$q=DB::table('pandoki_contributions')->whereIn('user_id',$ids)->whereBetween('day',[$this->weekStart(),$this->today()]);
        $counts=$q->groupBy('user_id')->select('user_id',DB::raw('COUNT(*) as total'))->pluck('total','user_id');
        $mine=(int)($counts[$id]??0);$goal=$this->expeditionConfig()['friend_goal'];
        return ['mine'=>$mine,'goal'=>$goal,'claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>'friend-expedition:'.$this->weekStart()])->exists(),'friends'=>array_map(fn($f)=>['id'=>$f,'progress'=>(int)($counts[$f]??0),'ready'=>$mine>=$goal&&(int)($counts[$f]??0)>=$goal],$friendIds)];
    }
    private function expeditionPanel(int $id,object $a,$friends):array {
        $cfg=$this->expeditionConfig();$club=PandokiClub::active($id);
        $found=$this->albumCount($id);$clubFound=$this->albumCount($id,true);
        $album=[];foreach($cfg['album_rewards'] as $k=>$m)$album[$k]=array_merge($m,['progress'=>!empty($m['club_only'])?$clubFound:$found,'claimed'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>'album:'.$k])->exists()]);
        $explored=$this->visitedObjects($id);$mastered=DB::table('pandoki_rewards')->where('user_id',$id)->where('reward','like','mastery:%')->pluck('reward')->map(fn($k)=>substr($k,8))->all();
        $friendIds=$friends->filter(fn($f)=>$f['status']==='accepted')->pluck('id')->map(fn($f)=>(int)$f)->all();
        $inbox=DB::table('pandoki_postcards as c')->join('users as u','u.id','=','c.sender_id')->where('c.recipient_id',$id)->whereIn('c.sender_id',$friendIds)->orderByDesc('c.id')->limit(40)->select('c.id','c.sender_id','u.name','c.kind','c.frame','c.day','c.read_at')->get();
        $sent=DB::table('pandoki_postcards')->where('sender_id',$id)->where('day',$this->today())->pluck('recipient_id')->map(fn($v)=>(int)$v)->all();
        return ['missions'=>$this->expeditionMissions($id),'found'=>$found,'club_found'=>$clubFound,'album'=>$album,'explored'=>$explored,'mastered'=>$mastered,'doki'=>$this->dokiCollection($id,$a),'postcards'=>$inbox,'sent_today'=>$sent,'unread'=>$inbox->whereNull('read_at')->count(),'friend_week'=>$this->friendWeek($id,$friendIds),'club_active'=>$club];
    }
    private function expeditionAction(Request $r,PlayerProfile $p,object $pos,object $a,string $action):array {
        $id=(int)$p->user_id;$cfg=$this->expeditionConfig();$message='Gespeichert.';$extra=[];
        switch($action){
            case 'mission_claim':
                $v=$r->validate(['scope'=>['required',Rule::in(['daily','weekly'])],'mission'=>'required|string|max:32']);$m=$this->expeditionMissions($id)[$v['scope']][$v['mission']]??null;
                abort_unless($m&&$m['progress']>=$m['target']&&!$m['claimed'],422,'Diese Mission ist nicht verfügbar, noch nicht fertig oder bereits belohnt.');
                abort_unless($this->reward($p,'expedition:'.$v['scope'].':'.$m['period'].':'.$v['mission'],$m['coins'],$m['xp']),422,'Bereits erhalten.');$message='Missionsbelohnung erhalten!';break;
            case 'album_claim':
                $v=$r->validate(['milestone'=>['required',Rule::in(array_keys($cfg['album_rewards']))]]);$m=$cfg['album_rewards'][$v['milestone']];$club=!empty($m['club_only']);
                abort_if($club&&!PandokiClub::active($id),403,'Dieses Albumabzeichen gehört zum Club.');
                abort_if($this->albumCount($id,$club)<$m['target'],422,'Dir fehlen noch Albumfunde.');
                abort_unless($this->reward($p,'album:'.$v['milestone'],$m['coins'],$m['xp']),422,'Bereits erhalten.');
                DB::table('pandoki_items')->insertOrIgnore(['user_id'=>$id,'item'=>$m['item']]);$message='Albumabzeichen und exklusiver Schal erhalten!';break;
            case 'mastery_claim':
                $v=$r->validate(['region'=>['required',Rule::in(array_keys($cfg['mastery']))]]);$k=$v['region'];$m=$cfg['mastery'][$k];
                abort_if(!$this->regionAllowed($id,$k),403,'Dieses Gebiet ist noch gesperrt.');
                abort_if(array_diff($m['objects'],$this->visitedObjects($id)),422,'Entdecke zuerst beide Weltaktionen.');
                $club=!empty($m['club_only']);
                abort_unless($this->reward($p,'mastery:'.$k,$club?0:8,$club?0:8),422,'Abzeichen bereits erhalten.');$message='Gebietsabzeichen für '.config('adventure.regions')[$k]['name'].' erhalten!';break;
            case 'adopt':
                $v=$r->validate(['pet'=>['required',Rule::in(array_keys(config('adventure.pets')))]]);$key=$v['pet'];$pet=config('adventure.pets')[$key];abort_if(!empty($pet['egg_only']),422,'Dieses Doki schlüpft aus einem Abenteuer-Ei.');
                abort_unless($this->petAllowed($key,PandokiClub::active($id),PandokiClub::beta($id)),403,'Dieser Doki benötigt den passenden Club- oder Beta-Status.');
                $owned=$this->dokiCollection($id,$a);abort_if(isset($owned[$key]),422,'Du hast diesen Doki bereits.');abort_if($p->coins<$pet['price'],422,'Nicht genug Credits.');
                $this->saveActiveDoki($id,$a);$this->give($p,-$pet['price'],0);
                DB::table('pandoki_doki_collection')->insert(['user_id'=>$id,'pet_key'=>$key,'xp'=>0,'fed_at'=>now(),'played_at'=>null,'created_at'=>now(),'updated_at'=>now()]);
                $this->changes($id,['pet'=>$key,'pet_xp'=>0,'pet_fed_at'=>now(),'pet_played_at'=>null]);$message='Dein neuer Doki begleitet dich!';break;
            case 'doki_select':
                $v=$r->validate(['pet'=>['required',Rule::in(array_keys(config('adventure.pets')))]]);$key=$v['pet'];
                abort_unless($this->petAllowed($key,PandokiClub::active($id),PandokiClub::beta($id)),403,'Dieser Doki benötigt den passenden Club- oder Beta-Status.');
                $owned=$this->dokiCollection($id,$a);abort_unless(isset($owned[$key]),422,'Adoptiere diesen Doki zuerst.');
                $this->saveActiveDoki($id,$a);$this->activateDoki($id,$key,$owned);$message='Begleiter gewechselt.';break;
            case 'doki_trick':
                $v=$r->validate(['trick'=>['required',Rule::in(array_keys($cfg['tricks']))]]);$t=$cfg['tricks'][$v['trick']];
                abort_unless($a->pet&&$this->petAllowed($a->pet,PandokiClub::active($id),PandokiClub::beta($id)),422,'Wähle einen Begleiter.');
                abort_if((int)$a->pet_xp<$t['xp'],422,'Dieser Trick ist noch nicht freigeschaltet.');
                $message=$t['name'].'!';$extra=['doki_trick'=>$v['trick']];break;
            case 'postcard_send':
                $v=$r->validate(['target'=>'required|integer|min:1','kind'=>['required',Rule::in(array_keys($cfg['postcards']))],'frame'=>['required',Rule::in(array_keys($cfg['frames']))]]);
                $recipient=(int)$v['target'];abort_unless($this->friend($id,$recipient),403,'Postkarten gehen nur an bestätigte Freunde.');
                abort_if($a->muted_until&&Carbon::parse($a->muted_until)->isFuture(),403,'Deine Kommunikation ist vorübergehend eingeschränkt.');
                abort_if(!empty($cfg['frames'][$v['frame']]['club_only'])&&!PandokiClub::active($id),403,'Dieser Rahmen gehört zum Club.');
                abort_if(DB::table('pandoki_postcards')->where(['sender_id'=>$id,'day'=>$this->today()])->count()>=5,422,'Du kannst heute höchstens fünf Postkarten verschicken.');
                $ok=DB::table('pandoki_postcards')->insertOrIgnore(['sender_id'=>$id,'recipient_id'=>$recipient,'kind'=>$v['kind'],'frame'=>$v['frame'],'day'=>$this->today(),'created_at'=>now()]);
                abort_unless($ok,422,'Du hast diesem Freund heute schon eine Postkarte geschickt.');$message='Postkarte verschickt!';break;
            case 'postcard_read':
                $v=$r->validate(['card'=>'required|integer|min:1']);$card=DB::table('pandoki_postcards')->where(['id'=>$v['card'],'recipient_id'=>$id])->first();
                abort_unless($card&&$this->friend($id,(int)$card->sender_id),404,'Postkarte nicht gefunden.');
                DB::table('pandoki_postcards')->where(['id'=>$card->id,'recipient_id'=>$id])->whereNull('read_at')->update(['read_at'=>now()]);$message='Gelesen.';break;
            case 'friend_expedition':
                $v=$r->validate(['target'=>'required|integer|min:1']);$friend=(int)$v['target'];
                abort_unless($this->friend($id,$friend),403,'Nur mit bestätigten Freunden möglich.');
                $week=$this->friendWeek($id,[$friend]);abort_unless($week['friends'][0]['ready']&&!$week['claimed'],422,'Ihr benötigt beide Wochenbeiträge; maximal eine Belohnung pro Woche.');
                abort_unless($this->reward($p,'friend-expedition:'.$this->weekStart(),20,15),422,'Bereits erhalten.');$message='Freundschaftsexpedition geschafft!';break;
        }
        return array_merge(['message'=>$message],$extra);
    }
}
