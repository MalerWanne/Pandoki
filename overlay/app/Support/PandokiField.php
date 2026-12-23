<?php
namespace App\Support;

use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

trait PandokiField {
    private function fieldClock():int {return now()->timestamp;}
    private function fieldNear(object $pos,array $xy):void {
        abort_unless(hypot($pos->x-$xy[0],$pos->y-$xy[1])<=59,422,'Laufe zuerst zum Weltobjekt.');
    }
    private function fieldPanel(int $id):array {
        return ['badges'=>DB::table('pandoki_field_badges')->where('user_id',$id)->pluck('station')->all()];
    }
    private function fieldLive(int $id,object $pos):array {
        $now=$this->fieldClock();$region=$pos->region;$cfg=config('pandoki_field');
        $run=DB::table('pandoki_field_runs')->where('user_id',$id)->where('station',$region)->where('expires_at','>',$now)->first();
        $active=null;
        if($run&&isset($cfg['stations'][$region])){
            $mode=$cfg['stations'][$region]['mode'];$seq=$this->unpack($run->sequence);
            $active=['token'=>$run->token,'turn'=>(int)$run->turn,'mode'=>$mode,'mask'=>(int)$run->mask,'ready_at'=>(int)$run->ready_at,'expires_at'=>(int)$run->expires_at];
            if($mode==='pattern'&&$now<(int)$run->ready_at)$active['preview']=$seq;
            if($mode==='trail')$active['next']=$seq[(int)$run->turn]??null;
        }
        $garden=[];
        if($region==='home'&&($pos->home_room??'hall')==='garden')foreach(DB::table('pandoki_garden')->where('user_id',$pos->room_owner)->get() as $g)
            $garden[(int)$g->plot]=['crop'=>$g->crop,'ready'=>Carbon::parse($g->ready_at)->timestamp<=$now];
        return ['active'=>$active,'server_time'=>$now,'garden'=>$garden,'shared_until'=>(int)DB::table('pandoki_field_shared')->where('station',$region)->value('active_until'),'done_today'=>DB::table('pandoki_rewards')->where(['user_id'=>$id,'reward'=>'field:'.$this->today().':'.$region])->exists()];
    }
    private function fieldAction(Request $r,PlayerProfile $p,object $pos,string $action):array {
        $id=(int)$p->user_id;$region=$pos->region;$now=$this->fieldClock();
        $q=DB::table('pandoki_field_runs')->where('user_id',$id);$cfg=config('pandoki_field');
        if($action==='field_cancel'){$q->delete();return ['message'=>'Rätsel beendet.'];}
        if($action==='field_shared'){
            $spec=$cfg['shared'][$region]??null;abort_unless($spec,422,'Hier gibt es kein Weltobjekt.');
            abort_if($spec['club_only']&&!PandokiClub::active($id),403);
            $this->fieldNear($pos,$spec['point']);
            DB::table('pandoki_field_shared')->insertOrIgnore(['station'=>$region,'active_until'=>0]);
            $shared=DB::table('pandoki_field_shared')->where('station',$region);$row=$shared->lockForUpdate()->first();
            if($row->active_until<=$now)$shared->update(['active_until'=>$now+25]);
            $this->storyEvent($id,'shared',$region);
            return ['message'=>$spec['name'].' leuchtet für alle Pandas in diesem Gebiet!','interaction'=>['effect'=>'bell','x'=>$spec['point'][0],'y'=>$spec['point'][1]]];
        }
        $spec=$cfg['stations'][$region]??null;abort_unless($spec,422,'Hier gibt es keine Rätselstation.');
        abort_if($spec['club_only']&&!PandokiClub::active($id),403);
        $run=$q->lockForUpdate()->first();$mode=$spec['mode'];
        if($action==='field_start'){
            $this->fieldNear($pos,$spec['start']);
            if($run&&$run->station===$region&&$run->expires_at>$now)return ['message'=>'Dein Rätsel läuft bereits.'];
            $seq=[0,1,2,3];shuffle($seq);$mask=0;
            if($mode==='switch'){
                do{$mask=15;foreach([0,1,2,3] as $i)if(random_int(0,1))$mask^=(1<<$i)|(1<<(($i+1)%4));}while($mask===15);
            }
            DB::table('pandoki_field_runs')->updateOrInsert(['user_id'=>$id],['station'=>$region,'token'=>(string)Str::uuid(),'turn'=>0,'mask'=>$mask,'sequence'=>json_encode($seq),'ready_at'=>$now+($mode==='pattern'?8:0),'expires_at'=>$now+150]);
            return ['message'=>match($mode){'trail'=>'Folge den leuchtenden Wegmarken.','pattern'=>'Merke dir die Reihenfolge! Danach berühre die Runen.','switch'=>'Jeder Stein schaltet sich und seinen Nachbarn um. Bringe alle vier zum Leuchten.'}];
        }
        $v=$r->validate(['token'=>'required|uuid','turn'=>'required|integer|min:0|max:64','node'=>'required|integer|between:0,3']);
        abort_unless($run&&$run->station===$region&&$run->expires_at>$now&&hash_equals($run->token,$v['token'])&&(int)$run->turn===(int)$v['turn'],422,'Diese Rätselrunde ist nicht mehr aktuell.');
        abort_if($now<$run->ready_at,422,'Merke dir zunächst die Reihenfolge.');
        $node=(int)$v['node'];$this->fieldNear($pos,$spec['nodes'][$node]);$turn=(int)$run->turn+1;$mask=(int)$run->mask;
        $sequence=$this->unpack($run->sequence);
        if($mode==='switch'){$mask^=(1<<$node)|(1<<(($node+1)%4));$success=$mask===15;}
        else {
            if(($sequence[$turn-1]??null)!==$node){$q->delete();return ['message'=>'Nicht ganz richtig. Starte an der Station einen neuen Versuch.'];}
            $success=$turn===4;
        }
        if($success){
            $q->delete();DB::table('pandoki_field_badges')->insertOrIgnore(['user_id'=>$id,'station'=>$region,'created_at'=>now()]);
            $earned=$this->reward($p,'field:'.$this->today().':'.$region,$spec['club_only']?0:5,$spec['club_only']?0:4);
            $this->storyEvent($id,'field',$region);
            $message='Rätsel gelöst! Gebietszeichen gesammelt.'.($earned&&!$spec['club_only']?' +5 Credits, +4 XP':'');
            return ['message'=>$message,'interaction'=>['effect'=>'spark','x'=>$spec['nodes'][$node][0],'y'=>$spec['nodes'][$node][1],'rewarded'=>$earned&&!$spec['club_only']]];
        }
        if($turn>=64){$q->delete();return ['message'=>'Versuche es erneut an der Station.'];}
        $q->update(['turn'=>$turn,'mask'=>$mask]);
        return ['message'=>'Weiter so!','interaction'=>['effect'=>'spark','x'=>$spec['nodes'][$node][0],'y'=>$spec['nodes'][$node][1]]];
    }
}
