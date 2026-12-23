<?php
namespace App\Support;

use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait PandokiTutorial {
    private function tutorialStep(int $id):?int {
        $step=DB::table('player_profiles')->where('user_id',$id)->value('tutorial_step');
        return $step===null?null:(int)$step;
    }
    private function tutorialLive(int $id,object $pos):?array {
        if($pos->region!=='tutorial'||(int)$pos->room_owner!==$id)return null;
        $step=$this->tutorialStep($id);$cfg=config('pandoki_tutorial');
        if($step===null||!isset($cfg['steps'][$step]))return null;
        return ['step'=>$step,'total'=>count($cfg['steps']),'task'=>$cfg['steps'][$step],'guide'=>$cfg['guide'],'rewards'=>$cfg['rewards']];
    }
    private function tutorialAdvance(Request $r,PlayerProfile $profile,object $pos):array {
        $v=$r->validate(['step'=>'required|integer|min:0|max:5']);
        $id=(int)$profile->user_id;$step=$profile->tutorial_step;
        abort_unless($step!==null&&$pos->region==='tutorial'&&(int)$pos->room_owner===$id,403,'Du bist nicht im Tutorial.');
        $step=(int)$step;$cfg=config('pandoki_tutorial');
        abort_unless((int)$v['step']===$step&&isset($cfg['steps'][$step]),422,'Dieser Tutorials-Schritt ist noch nicht dran.');
        $task=$cfg['steps'][$step];
        if($task['target'])abort_unless(hypot($pos->x-$task['target'][0],$pos->y-$task['target'][1])<=($step===0?36:55),422,'Gehe bitte zuerst zur markierten Stelle.');
        $response=['message'=>$task['success'],'tutorial_step'=>$step,'tutorial_effect'=>$task['key']];
        if($task['key']==='wave')$this->touch($id,['emote'=>'wave','emote_until'=>now()->addSeconds(4)]);
        if($step===count($cfg['steps'])-1){
            $profile->tutorial_step=null;$profile->tutorial_completed_at=now();$profile->save();
            $this->reward($profile,'tutorial:graduation',$cfg['rewards']['coins'],$cfg['rewards']['xp']);
            $this->travel($id,'glade');
            $response['tutorial_finished']=true;
        }else{
            $profile->tutorial_step=$step+1;$profile->save();
        }
        return $response;
    }
}
