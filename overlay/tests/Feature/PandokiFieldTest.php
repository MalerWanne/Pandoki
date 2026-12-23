<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class PandokiFieldTest extends TestCase {
    use RefreshDatabase;
    private function panda():User {
        $u=User::factory()->create(['name'=>'Panda'.fake()->unique()->numberBetween(1000,999999)]);
        $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->coins=1000;$p->save();
        $this->actingAs($u)->postJson('/world/state')->assertOk();return $u;
    }
    private function act(string $action,array $fields=[]) {return $this->postJson('/world/action',['action'=>$action]+$fields);}
    private function place(User $u,array $xy,string $region='glade'):void {
        DB::table('pandoki_presences')->where('user_id',$u->id)->update(['region'=>$region,'x'=>$xy[0],'y'=>$xy[1]]);
    }
    public function test_field_requires_real_position_and_reward_is_daily():void {
        $p=$this->panda();$c=config('pandoki_field.stations.glade');
        $this->place($p,[100,185]);$this->act('field_start')->assertUnprocessable();
        $this->place($p,$c['start']);$this->act('field_start')->assertOk();
        $run=DB::table('pandoki_field_runs')->where('user_id',$p->id)->first();
        // Force deterministic trail in all modes by configuring this room for the test.
        config(['pandoki_field.stations.glade.mode'=>'trail']);
        for($round=0;$round<2;$round++){
            $this->place($p,$c['start']);$this->act('field_cancel')->assertOk();
            $run=$this->act('field_start')->assertOk()->json('living.field.active');
            for($i=0;$i<4;$i++){
                $n=$run['next'];$this->place($p,$c['nodes'][$n]);
                $r=$this->act('field_step',['node'=>$n,'turn'=>$i,'token'=>$run['token']])->assertOk();
                $run=$r->json('living.field.active');
                if($i<3)$this->assertNotNull($run);
            }
            $this->assertNull($run);
        }
        $this->assertDatabaseCount('pandoki_field_badges',1);
        $this->assertDatabaseCount('pandoki_rewards',1);
        $this->assertEquals(1005,$p->playerProfile()->first()->coins);
    }
    public function test_shared_effect_visible_to_other_player():void {
        $this->freezeTime();$a=$this->panda();$b=$this->panda();$this->actingAs($a);
        $this->place($a,config('pandoki_field.shared.glade.point'));
        $this->act('field_shared')->assertOk();
        $this->actingAs($b)->postJson('/world/state')->assertOk()->assertJsonPath('living.field.shared_until',now()->timestamp+25);
    }
    public function test_exclusive_items_and_dokis_are_checked_server_side():void {
        $p=$this->panda();
        $this->act('buy',['item'=>'hat_beta_16_0'])->assertForbidden();
        $this->act('buy',['item'=>'hat_club_16_0'])->assertForbidden();
        $this->act('adopt',['pet'=>'doki16_8'])->assertForbidden();
        $this->act('adopt',['pet'=>'doki16_4'])->assertForbidden();
        $p->forceFill(['is_beta_tester'=>true])->save();
        $this->actingAs($p)->act('buy',['item'=>'hat_beta_16_0'])->assertOk();
        $this->act('equip',['slot'=>'hat','item'=>'hat_beta_16_0'])->assertOk();
        $this->act('adopt',['pet'=>'doki16_8'])->assertOk();
        $p->forceFill(['is_beta_tester'=>false])->save();
        $this->actingAs($p)->postJson('/world/state')->assertOk()->assertJsonPath('me.pet',null)->assertJsonMissingPath('me.equipped.hat');
        $this->act('doki_select',['pet'=>'doki16_8'])->assertForbidden();
        $this->act('equip',['slot'=>'hat','item'=>'hat_beta_16_0'])->assertForbidden();
    }
}
