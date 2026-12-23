<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PandokiQuestlandsTest extends TestCase {
    use RefreshDatabase;
    private User $player;
    protected function setUp(): void {
        parent::setUp();
        $this->player=User::factory()->create(['name'=>'QuestPanda','email'=>'quest@example.test']);
        $p=$this->player->playerProfile()->create();$p->avatar_created_at=now();$p->coins=100;$p->save();
        $this->actingAs($this->player)->postJson('/world/state')->assertOk();
    }
    private function action(string $action,array $fields=[]){return $this->postJson('/world/action',['action'=>$action]+$fields);}
    private function position(string $region,int $x,int $y):void {
        DB::table('pandoki_presences')->where('user_id',$this->player->id)->update(compact('region','x','y'));
    }
    private function visitObject(string $key) {
        $o=config('adventure.interactions')[$key];$this->position($o['region'],$o['x'],$o['y']);
        return $this->action('interact',['object'=>$key]);
    }
    private function gameData():array {return json_decode(DB::table('pandoki_games')->where('user_id',$this->player->id)->value('round_data'),true);}
    private function saveData(array $d):void {DB::table('pandoki_games')->where('user_id',$this->player->id)->update(['round_data'=>json_encode($d)]);}
    public function test_story_acceptance_order_persistence_and_claim():void {
        $key='green_start';
        $this->action('story_accept',['quest'=>$key])->assertUnprocessable();
        $this->position('glade',410,295);
        $this->action('story_accept',['quest'=>'glade_lights'])->assertUnprocessable();
        $this->action('npc_talk',['npc'=>'miko'])->assertOk()->assertJsonPath('panel.story.green_start.status','available');
        $this->action('story_accept',['quest'=>$key,'step'=>100])->assertOk()->assertJsonPath('panel.story.green_start.step',0);
        $this->action('story_claim',['quest'=>$key])->assertUnprocessable();
        $this->visitObject('water_garden')->assertOk()->assertJsonPath('panel.story.green_start.step',0);
        $this->visitObject('plant_seed')->assertUnprocessable();
        foreach(['fill_pail','plant_seed','water_garden','harvest_bamboo'] as $i=>$o)
            $this->visitObject($o)->assertOk()->assertJsonPath('panel.story.green_start.step',$i+1);
        $this->postJson('/world/state')->assertJsonPath('story.green_start.status','ready');
        $this->action('story_claim',['quest'=>$key])->assertUnprocessable();
        $this->position('glade',410,295);
        $this->action('story_claim',['quest'=>$key,'coins'=>100000])->assertOk()->assertJsonPath('story_reward.coins',22)->assertJsonPath('panel.story.green_start.status','done')->assertJsonPath('panel.story.cafe_supply.status','available');
        $this->action('story_claim',['quest'=>$key])->assertUnprocessable();
        $this->assertDatabaseHas('pandoki_rewards',['user_id'=>$this->player->id,'reward'=>'story:green_start']);
    }
    public function test_memory_has_hidden_deck_and_rejects_repeated_turns():void {
        $this->action('travel',['region'=>'harbor'])->assertOk();
        $c=$this->action('game_start',['game'=>'memory'])->assertOk()->json('challenge');
        $this->assertArrayNotHasKey('deck',$c);$this->assertArrayNotHasKey('answer',$c);
        $deck=$this->gameData()['deck'];$turn=0;
        foreach(range(0,3) as $face){
            foreach(array_keys($deck,$face,true) as $i){
                $d=$this->gameData();$d['next_at']=0;$this->saveData($d);
                $result=$this->action('game_step',['token'=>$c['token'],'turn'=>$turn,'index'=>$i])->assertOk()->assertJsonPath('revealed.0.face',$face);
                $this->action('game_step',['token'=>$c['token'],'turn'=>$turn,'index'=>$i])->assertUnprocessable();$turn++;
            }
        }
        $result->assertJsonPath('won',true)->assertJsonPath('rewarded',true)->assertJsonPath('panel.coins',112);
    }
    public function test_woodland_game_requires_real_positions_and_correct_clues():void {
        $this->action('travel',['region'=>'forest'])->assertOk();
        $c=$this->action('game_start',['game'=>'treasure'])->assertOk()->json('challenge');
        $this->assertArrayNotHasKey('targets',$c);$targets=$this->gameData()['targets'];
        foreach($targets as $i=>$key){
            $p=config('adventure.treasure_sites')[$key];
            $this->position('forest',120,535);
            if(hypot(120-$p['x'],535-$p['y'])>48)$this->action('game_step',['token'=>$c['token'],'turn'=>$i,'target'=>$key])->assertUnprocessable();
            $this->position('forest',$p['x'],$p['y']);
            $response=$this->action('game_step',['token'=>$c['token'],'turn'=>$i,'target'=>$key])->assertOk()->assertJsonPath('index',$i+1);
        }
        $response->assertJsonPath('won',true)->assertJsonPath('panel.coins',110);
    }
    public function test_furniture_lamp_persists_and_interaction_requires_proximity():void {
        $this->action('buy',['item'=>'lamp'])->assertOk();
        $this->action('travel',['region'=>'home'])->assertOk();
        $this->action('decorate',['item'=>'lamp','x'=>760,'y'=>400])->assertOk();
        $this->action('furniture_interact',['item'=>'lamp'])->assertUnprocessable();
        $this->position('home',760,400);
        $this->action('furniture_interact',['item'=>'lamp'])->assertOk();
        $this->postJson('/world/state')->assertJsonPath('home.lamp.lit',false);
        $this->action('furniture_interact',['item'=>'lamp'])->assertOk();
        $this->postJson('/world/state')->assertJsonPath('home.lamp.lit',true);
    }
}
