<?php
namespace App\Support;

use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

trait PandokiStory {
    private function storyProgress(int $id): array {
        $rows=DB::table('pandoki_story_progress')->where('user_id',$id)->get()->keyBy('quest_key');
        $out=[];$club=PandokiClub::active($id);
        foreach(config('adventure.story_quests') as $key=>$q){
            $stored=$rows->get($key);
            $step=(int)($stored->step??0);
            $status=$stored?($stored->completed_at?'done':($step>=count($q['steps'])?'ready':'active')):
                ($q['after']&&!($rows->get($q['after'])?->completed_at)?'locked':'available');
            if(!empty($q['club_only'])&&!$club&&$status!=='done')$status='locked';
            $out[$key]=['step'=>$step,'status'=>$status];
        }
        return $out;
    }

    // Only called by verified gameplay events, inside the locked profile transaction.
    private function storyEvent(int $id,string $event,string $target): void {
        $active=DB::table('pandoki_story_progress')->where('user_id',$id)->whereNull('completed_at')->get();
        $quests=config('adventure.story_quests');
        foreach($active as $row){
            if(!empty($quests[$row->quest_key]['club_only'])&&!PandokiClub::active($id))continue;
            $next=$quests[$row->quest_key]['steps'][(int)$row->step]??null;
            if($next&&$next['event']===$event&&$next['target']===$target){
                DB::table('pandoki_story_progress')->where('id',$row->id)->where('step',$row->step)->increment('step');
            }
        }
    }

    private function storyAction(Request $r,PlayerProfile $profile,object $pos,string $action): array {
        $id=(int)$profile->user_id;
        if($action==='npc_talk'){
            $v=$r->validate(['npc'=>['required',Rule::in(array_keys(config('adventure.npcs')))]]);
            $npc=$v['npc']; $quest=null;
        }else{
            $v=$r->validate(['quest'=>['required',Rule::in(array_keys(config('adventure.story_quests')))]]);
            $quest=config('adventure.story_quests')[$v['quest']];$npc=$quest['npc'];
        }
        $n=$this->npcPosition($npc);
        abort_if((!empty($n['club_only'])||!empty($quest['club_only']))&&!PandokiClub::active($id),403,'Dieser Auftrag gehört zum Club.');
        abort_unless($n['region']===$pos->region&&hypot($pos->x-$n['x'],$pos->y-$n['y'])<=65,422,'Geh zuerst zu '.$n['name'].'.');
        if($action==='npc_talk'){
            $this->storyEvent($id,'npc',$npc);
            return ['message'=>$n['greeting'],'npc'=>$npc];
        }
        $key=$v['quest'];$state=$this->storyProgress($id)[$key];
        if($action==='story_accept'){
            abort_unless($state['status']==='available',422,'Dieser Auftrag ist noch nicht verfügbar oder bereits angenommen.');
            DB::table('pandoki_story_progress')->insert(['user_id'=>$id,'quest_key'=>$key,'step'=>0,'accepted_at'=>now()]);
            return ['message'=>'Auftrag angenommen: '.$quest['name'],'npc'=>$npc];
        }
        abort_unless($state['status']==='ready',422,'Erledige zuerst alle Aufgaben dieses Auftrags.');
        $earned=$this->reward($profile,'story:'.$key,$quest['coins'],$quest['xp']);
        if($earned&&!empty($quest['item']))DB::table('pandoki_items')->insertOrIgnore(['user_id'=>$id,'item'=>$quest['item']]);
        DB::table('pandoki_story_progress')->where(['user_id'=>$id,'quest_key'=>$key])->whereNull('completed_at')->update(['completed_at'=>now()]);
        return ['message'=>$quest['finish'],'npc'=>$npc,'story_reward'=>['coins'=>$quest['coins'],'xp'=>$quest['xp']]];
    }
}
