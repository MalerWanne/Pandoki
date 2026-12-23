<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PandokiTutorialTest extends TestCase {
    use RefreshDatabase;
    private function newPanda():User {
        $u=User::factory()->create(['name'=>'NewPanda'.fake()->unique()->numberBetween(1000,999999)]);
        $u->playerProfile()->create();
        $this->actingAs($u)->post('/character',['style'=>'classic'])->assertRedirect('/world');
        $this->postJson('/world/state')->assertOk()->assertJsonPath('me.region','tutorial')->assertJsonPath('me.room_owner',$u->id);
        return $u;
    }
    private function progress(int $step) {
        return $this->postJson('/world/action',['action'=>'tutorial_progress','step'=>$step]);
    }
    public function test_new_players_are_isolated_and_cannot_bypass_the_academy():void {
        $a=$this->newPanda();$b=$this->newPanda();
        $this->actingAs($a)->postJson('/world/state')->assertOk()->assertJsonCount(1,'players')->assertJsonPath('players.0.id',$a->id);
        $this->postJson('/world/action',['action'=>'travel','region'=>'glade'])->assertForbidden();
        $this->postJson('/world/action',['action'=>'buy','item'=>'stool'])->assertForbidden();
        $this->progress(5)->assertUnprocessable();
        $this->progress(0)->assertUnprocessable();
        // Simulate a completed training walk to the first target.
        DB::table('pandoki_presences')->where('user_id',$a->id)->update(['x'=>150,'y'=>480]);
        $this->progress(0)->assertOk()->assertJsonPath('living.tutorial.step',1);
        $this->postJson('/world/state')->assertOk()->assertJsonPath('living.tutorial.step',1);
        $this->actingAs($b)->postJson('/world/state')->assertOk()->assertJsonPath('living.tutorial.step',0);
    }
    public function test_training_graduation_is_saved_and_rewarded_only_once():void {
        $u=$this->newPanda();$coins=$u->playerProfile()->first()->coins;
        foreach(config('pandoki_tutorial.steps') as $step=>$task){
            if($task['target'])DB::table('pandoki_presences')->where('user_id',$u->id)->update(['x'=>$task['target'][0],'y'=>$task['target'][1]]);
            $res=$this->progress($step)->assertOk();
            if($step<5)$res->assertJsonPath('living.tutorial.step',$step+1);
            else $res->assertJsonPath('me.region','glade')->assertJsonPath('tutorial_finished',true);
        }
        $this->assertDatabaseHas('pandoki_rewards',['user_id'=>$u->id,'reward'=>'tutorial:graduation']);
        $this->assertEquals($coins+25,$u->playerProfile()->first()->coins);
        $this->assertNull($u->playerProfile()->first()->tutorial_step);
        $this->assertNotNull($u->playerProfile()->first()->tutorial_completed_at);
        $this->progress(5)->assertForbidden();
        $this->postJson('/world/action',['action'=>'travel','region'=>'tutorial'])->assertForbidden();
        $this->postJson('/world/state')->assertOk()->assertJsonPath('me.region','glade')->assertJsonPath('living.tutorial',null);
    }
    public function test_existing_players_are_not_sent_back_to_training():void {
        $u=User::factory()->create();$p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->save();
        $this->actingAs($u)->postJson('/world/state')->assertOk()->assertJsonPath('me.region','glade')->assertJsonPath('living.tutorial',null);
        $this->postJson('/world/action',['action'=>'travel','region'=>'town'])->assertOk();
    }
}
