<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class PandokiNextTest extends TestCase {
    use RefreshDatabase;
    private function panda():User {
        $u=User::factory()->create(['name'=>'Panda'.fake()->unique()->numberBetween(1000,999999)]);
        $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->coins=1000;$p->save();
        $this->actingAs($u)->postJson('/world/state')->assertOk();return $u;
    }
    private function act(string $action,array $fields=[]) {return $this->postJson('/world/action',['action'=>$action]+$fields);}
    public function test_outfit_slots_and_egg_entitlements():void {
        $u=$this->panda();
        $this->act('next_outfit_save',['slot'=>1])->assertOk()->assertJsonPath('panel.next.outfit_limit',3);
        $this->act('next_outfit_save',['slot'=>4])->assertForbidden();
        $this->act('next_outfit_load',['slot'=>1])->assertOk();
        $this->act('next_egg_start',['pet'=>'doki26_10'])->assertForbidden();
        $this->act('next_egg_start',['pet'=>'doki26_15'])->assertForbidden();
        $this->act('adopt',['pet'=>'doki26_0'])->assertUnprocessable();
        $this->act('next_egg_start',['pet'=>'doki26_0'])->assertOk();
        $this->act('next_egg_start',['pet'=>'doki26_0'])->assertUnprocessable();
        $this->act('next_egg_hatch',['pet'=>'doki26_0'])->assertUnprocessable();
        $this->travel(4)->minutes();
        $this->act('next_egg_hatch',['pet'=>'doki26_0'])->assertOk()->assertJsonPath('me.pet','doki26_0');
        $this->assertDatabaseHas('pandoki_doki_collection',['user_id'=>$u->id,'pet_key'=>'doki26_0']);
        $this->assertEquals(940,$u->playerProfile()->first()->coins);
    }
    public function test_rooms_are_separate_and_club_room_locked():void {
        $u=$this->panda();
        $this->act('travel',['region'=>'home'])->assertOk();
        $this->act('next_home_room',['room'=>'observatory'])->assertForbidden();
        $this->act('next_home_room',['room'=>'kitchen'])->assertOk()->assertJsonPath('me.home_room','kitchen');
        $this->act('buy',['item'=>'stool'])->assertOk();
        $this->act('decorate',['item'=>'stool','x'=>480,'y'=>450])->assertOk();
        $this->act('next_home_room',['room'=>'hall'])->assertOk()->assertJsonMissingPath('panel.home.stool');
        $this->act('next_home_room',['room'=>'kitchen'])->assertOk()->assertJsonPath('panel.home.stool.x',480);
        $this->act('next_visitors',['mode'=>'closed'])->assertOk()->assertJsonPath('panel.next.visitors','closed');
    }
    public function test_season_marks_only_reward_once_and_require_proximity():void {
        $u=$this->panda();
        $this->act('interact',['object'=>'seasonal_mark0'])->assertUnprocessable();
        $this->act('travel',['region'=>'festival'])->assertOk();
        $o=config('adventure.interactions.seasonal_mark0');
        DB::table('pandoki_presences')->where('user_id',$u->id)->update(['x'=>$o['x'],'y'=>$o['y']]);
        $this->act('interact',['object'=>'seasonal_mark0'])->assertOk();
        $this->act('interact',['object'=>'seasonal_mark0'])->assertOk();
        $this->assertDatabaseCount('pandoki_rewards',1);
        $this->assertEquals(1002,$u->playerProfile()->first()->coins);
    }
    public function test_world_sanction_is_enforced():void {
        $u=$this->panda();$actor=User::factory()->create();
        DB::table('pandoki_next_sanctions')->insert(['user_id'=>$u->id,'actor_id'=>$actor->id,'until'=>now()->addHour(),'reason'=>'spam','created_at'=>now()]);
        $this->postJson('/world/state')->assertForbidden();
        $this->postJson('/world/action',['action'=>'next_outfit_save','slot'=>1])->assertForbidden();
    }
}
