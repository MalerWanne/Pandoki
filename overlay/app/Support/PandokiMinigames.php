<?php
namespace App\Support;

use App\Models\PlayerProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait PandokiMinigames {
    private function gameNow(): int {return (int)floor(microtime(true)*1000);}
    private function gameStart(Request $r,PlayerProfile $profile,object $pos): array {
        $id=(int)$profile->user_id;
        $v=$r->validate(['game'=>['required',Rule::in(array_keys(config('adventure.games')))]]);
        $key=$v['game'];$g=config('adventure.games')[$key];
        abort_unless($pos->region===$g['region'],422,'Besuche zuerst den passenden Spielort.');
        $old=DB::table('pandoki_games')->where('user_id',$id)->first();
        abort_if($old&&Carbon::parse($old->issued_at)->addSeconds(12)->isFuture(),422,'Warte kurz, bevor du ein neues Spiel startest.');
        $token=(string)Str::uuid();$now=$this->gameNow();$data=['turn'=>0];
        $challenge=['token'=>$token,'game'=>$key,'turn'=>0,'expires_seconds'=>$key==='race'?75:120];
        if($key==='fishing'){
            $data+=['round'=>0,'caught'=>0,'bite_at'=>$now+random_int(2400,4300),'started'=>$now];
            $challenge+=['round'=>1,'caught'=>0,'bite_ms'=>$data['bite_at']-$now,'window_ms'=>1600];
        }elseif($key==='starpath'){
            $layouts=[[1,5,7,10],[2,5,9,10],[4,5,9,14],[4,8,10,13]];$blocks=$layouts[array_rand($layouts)];
            $data+=['blocked'=>$blocks,'position'=>0,'moves'=>0];
            $challenge+=['blocked'=>$blocks,'position'=>0,'moves'=>0,'max_moves'=>12,'goal'=>15];
        }elseif($key==='post_sort'){
            $parcels=[];for($i=0;$i<8;$i++)$parcels[]=random_int(0,3);
            $data+=['parcels'=>$parcels,'round'=>0,'correct'=>0,'next_at'=>$now];
            $challenge+=['symbol'=>$parcels[0],'round'=>1,'correct'=>0];
        }elseif($key==='runes'){
            $pattern=[];for($i=0;$i<3;$i++)$pattern[]=random_int(0,3);
            $data+=['pattern'=>$pattern,'index'=>0,'round'=>1,'next_at'=>$now+2200];
            $challenge+=['pattern'=>$pattern,'round'=>1,'index'=>0,'preview_ms'=>2200];
        }elseif(in_array($key,['memory','fair_lights'],true)){
            $deck=[0,0,1,1,2,2,3,3];shuffle($deck);
            $data+=['deck'=>$deck,'first'=>null,'matched'=>[],'pairs'=>0,'next_at'=>$now];
            $challenge+=['size'=>8,'matched'=>[],'pairs'=>0];
        }elseif($key==='treasure'){
            $targets=array_keys(config('adventure.treasure_sites'));shuffle($targets);
            $data+=['targets'=>array_slice($targets,0,3),'index'=>0];
            $challenge+=['index'=>0,'clue'=>config('adventure.treasure_sites.'.$data['targets'][0].'.clue')];
        }
        DB::table('pandoki_games')->updateOrInsert(['user_id'=>$id],['token'=>$token,'game'=>$key,'answer'=>'0','round_data'=>json_encode($data),'issued_at'=>now(),'consumed'=>false]);
        return ['message'=>match($key){'fishing'=>'Warte, bis die Angelpose untertaucht!','memory'=>'Finde vier passende Lichtpaare.','treasure'=>'Folge dem ersten Waldhinweis.','race'=>'Laufe zur ersten Wegmarke!','runes'=>'Merke dir die Runenkette.','fair_lights'=>'Finde vier Sternpaare.','starpath'=>'Erreiche den goldenen Stern!','post_sort'=>'Ordne die Sendungen ihrem Zielsymbol zu.'},'challenge'=>$challenge];
    }

    private function gameWin(PlayerProfile $p,object $game): array {
        $prefix='game:'.$this->today().':';
        $count=DB::table('pandoki_rewards')->where('user_id',$p->user_id)->where('reward','like',$prefix.'%')->count();
        $rewarded=$count<5&&$this->reward($p,$prefix.$game->token,(int)config('adventure.games.'.$game->game.'.reward'),$game->game==='race'?15:10);
        if($rewarded)$this->contribute((int)$p->user_id,'game:'.$game->game);
        $this->storyEvent((int)$p->user_id,'game',$game->game);
        return ['won'=>true,'rewarded'=>$rewarded,'message'=>$rewarded?'Geschafft! Credits und XP erhalten.':'Geschafft! Dein tägliches Spielbelohnungslimit ist erreicht.'];
    }

    private function gameStep(Request $r,PlayerProfile $p,object $pos): array {
        $v=$r->validate(['token'=>['required','uuid'],'turn'=>['required','integer','min:0','max:100'],'index'=>['sometimes','integer','between:0,15'],'target'=>['sometimes','string','max:32']]);
        $id=(int)$p->user_id;$g=DB::table('pandoki_games')->where('user_id',$id)->first();
        abort_unless($g&&in_array($g->game,['fishing','memory','treasure','runes','fair_lights','starpath','post_sort'],true)&&!$g->consumed&&hash_equals($g->token,$v['token'])&&Carbon::parse($g->issued_at)->addSeconds(120)->isFuture(),422,'Dieses Spiel ist abgelaufen.');
        abort_unless(config('adventure.games.'.$g->game.'.region')===$pos->region,422,'Du hast den Spielort verlassen.');
        $d=$this->unpack($g->round_data);abort_unless(isset($d['turn'])&&(int)$d['turn']===(int)$v['turn'],422,'Diese Aktion wurde bereits verarbeitet.');
        $now=$this->gameNow();$done=false;$won=false;$message='';$result=[];
        if($g->game==='fishing'){
            // Use receipt time, with a small network grace period; client timestamps are never trusted.
            $caught=$now>=$d['bite_at']-250&&$now<=$d['bite_at']+1850;
            $d['caught']+=(int)$caught;$d['round']++;$done=$d['round']>=3;$won=$done&&$d['caught']>=2;
            $message=$caught?'Der Fisch ist am Haken!':'Der Fisch ist entwischt.';
            $result=['caught'=>$d['caught'],'round'=>min(3,$d['round']+1),'hit'=>$caught,'window_ms'=>1600];
            if(!$done){$d['bite_at']=$now+random_int(2700,4600);$result['bite_ms']=$d['bite_at']-$now;}
        }elseif($g->game==='starpath'){
            $i=$v['index']??-1;$old=$d['position'];
            $dist=abs(intdiv(max(0,$i),4)-intdiv($old,4))+abs(max(0,$i)%4-$old%4);
            abort_unless($i>=0&&$i<=15&&$dist===1&&!in_array($i,$d['blocked'],true),422,'Wähle ein freies Nachbarfeld.');
            $d['position']=$i;$d['moves']++;$won=$i===15;$done=$won||$d['moves']>=12;$message=$won?'Der Sternenpfad ist vollständig!':'Sternenpfad verbunden.';
            $result=['position'=>$i,'moves'=>$d['moves']];
        }elseif($g->game==='post_sort'){
            abort_if($now<$d['next_at'],422,'Warte kurz auf die nächste Sendung.');
            $i=$v['index']??-1;abort_unless($i>=0&&$i<=3,422,'Wähle einen Postkasten.');
            $hit=$d['parcels'][$d['round']]===$i;$d['correct']+=(int)$hit;$d['round']++;
            $done=$d['round']===8;$won=$done&&$d['correct']>=6;$d['next_at']=$now+250;$message=$hit?'Richtig sortiert!':'Dieses Paket gehört zu einem anderen Ziel.';
            $result=['correct'=>$d['correct'],'round'=>min(8,$d['round']+1),'hit'=>$hit,'symbol'=>$done?null:$d['parcels'][$d['round']]];
        }elseif($g->game==='runes'){
            abort_if($now<$d['next_at'],422,'Warte, bis die Runen verblassen.');
            $index=$v['index']??-1;abort_unless($index>=0&&$index<=3,422,'Wähle eine Rune.');
            if($d['pattern'][$d['index']]!==$index){$done=true;$won=false;$message='Die Runenkette war nicht richtig.';}
            else{
                $d['index']++;$message='Richtige Rune!';
                if($d['index']===count($d['pattern'])){
                    if($d['round']===3){$done=true;$won=true;}
                    else{$d['round']++;$d['index']=0;$pattern=[];for($i=0;$i<$d['round']+2;$i++)$pattern[]=random_int(0,3);$d['pattern']=$pattern;$d['next_at']=$now+2200;$result=['pattern'=>$pattern,'preview_ms'=>2200];$message='Nächste Runenkette!';}
                }
            }
            $result+=['round'=>$d['round'],'index'=>$d['index'],'size'=>count($d['pattern'])];
        }elseif(in_array($g->game,['memory','fair_lights'],true)){
            abort_if($now<$d['next_at'],422,'Warte einen Augenblick, bis sich die Laternen wieder umdrehen.');
            $i=$v['index']??-1;abort_unless(isset($d['deck'][$i])&&!in_array($i,$d['matched'],true)&&$i!==$d['first'],422,'Wähle eine verdeckte Laterne.');
            $result['revealed']=[['index'=>$i,'face'=>$d['deck'][$i]]];
            if($d['first']===null){$d['first']=$i;$d['next_at']=$now+250;$message='Wähle eine zweite Laterne.';}
            else{
                $first=$d['first'];$result['revealed'][]=['index'=>$first,'face'=>$d['deck'][$first]];
                $match=$d['deck'][$i]===$d['deck'][$first];$d['pairs']++;
                if($match){array_push($d['matched'],$first,$i);$message='Ein Lichtpaar gefunden!';}
                else $message='Diese Laternen gehören nicht zusammen.';
                $d['first']=null;$d['next_at']=$now+850;$result['pair_checked']=true;$result['match']=$match;
                $won=count($d['matched'])===8;$done=$won||$d['pairs']>=12;
            }
            $result['matched']=$d['matched'];$result['pairs']=$d['pairs'];
        }else{
            $site=config('adventure.treasure_sites')[$v['target']??'']??null;
            abort_unless($site&&hypot($pos->x-$site['x'],$pos->y-$site['y'])<=48,422,'Laufe zuerst zum Versteck.');
            $correct=$d['targets'][$d['index']]===$v['target'];
            if($correct){$d['index']++;$message='Ein Waldschatz gefunden!';}else $message='Hier ist nichts. Lies den Hinweis noch einmal.';
            $done=$d['index']===3;$won=$done;
            $result=['index'=>$d['index'],'correct'=>$correct,'clue'=>$done?'':config('adventure.treasure_sites.'.$d['targets'][$d['index']].'.clue')];
        }
        $d['turn']++;$result+=['turn'=>$d['turn'],'finished'=>$done];
        DB::table('pandoki_games')->where('user_id',$id)->update(['round_data'=>json_encode($d),'consumed'=>$done]);
        if($done&&$won)return array_merge($result,$this->gameWin($p,$g));
        if($done){$message.=' Die Runde ist vorbei. Versuche es erneut!';$result['won']=false;}
        return array_merge($result,['message'=>$message]);
    }
}
