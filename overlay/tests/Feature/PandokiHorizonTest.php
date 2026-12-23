<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PandokiHorizonTest extends TestCase {
    use RefreshDatabase;
    private function panda(string $name,string $role='player'):User {
        $u=User::factory()->create(['name'=>$name]);$u->forceFill(['role'=>$role])->save();
        $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->coins=300;$p->save();return $u;
    }
    private function act(string $action,array $fields=[]) {return $this->postJson('/world/action',['action'=>$action]+$fields);}
    private function reg(string $name,array $extra=[]):array {
        return ['name'=>$name,'email'=>strtolower($name).'@example.test','password'=>'Panda-test-2026!','password_confirmation'=>'Panda-test-2026!']+$extra;
    }
    public function test_beta_code_settings_permissions_rotation_and_audit():void {
        $owner=$this->panda('IslandOwner','founder');$admin=$this->panda('IslandAdmin','administrator');$gm=$this->panda('IslandGM','game_master');$player=$this->panda('NormalPanda');
        foreach([$gm,$player] as $u){
            $this->actingAs($u)->get('/admin/settings')->assertForbidden();
            $this->postJson('/admin/settings',['beta_required'=>true,'new_code'=>'First-2026'])->assertForbidden();
        }
        $this->actingAs($owner)->postJson('/admin/settings',['beta_required'=>true])->assertUnprocessable();
        $this->post('/admin/settings',['beta_required'=>true,'new_code'=>'First-2026'])->assertRedirect(route('pandoki.settings'));
        $s=DB::table('pandoki_settings')->first();$this->assertTrue((bool)$s->beta_required);$this->assertTrue(Hash::check('First-2026',$s->beta_hash));
        $this->get('/admin/settings')->assertOk()->assertDontSee('First-2026')->assertDontSee($s->beta_hash);
        $this->actingAs($admin)->post('/admin/settings',['beta_required'=>true,'new_code'=>'Second-2026'])->assertRedirect();
        $s2=DB::table('pandoki_settings')->first();$this->assertTrue(Hash::check('Second-2026',$s2->beta_hash));$this->assertFalse(Hash::check('First-2026',$s2->beta_hash));
        $this->assertDatabaseCount('pandoki_settings_audit',2);
        $audit=DB::table('pandoki_settings_audit')->get()->toJson();$this->assertStringNotContainsString('First-2026',$audit);$this->assertStringNotContainsString('Second-2026',$audit);
        $this->post('/admin/settings',['beta_required'=>false])->assertRedirect();
        $this->assertFalse((bool)DB::table('pandoki_settings')->value('beta_required'));
    }
    public function test_registration_enforces_beta_code_and_assigns_only_beta():void {
        $this->get('/register')->assertOk()->assertDontSee('BETA-CODE');
        DB::table('pandoki_settings')->where('id',1)->update(['beta_required'=>true,'beta_hash'=>Hash::make('Valid-Code-2026')]);
        $this->get('/register')->assertOk()->assertSee('BETA-CODE');
        $this->post('/register',$this->reg('NoCode'))->assertSessionHasErrors('beta_code');
        $this->post('/register',$this->reg('WrongCode',['beta_code'=>'Wrong-Code-2026']))->assertSessionHasErrors('beta_code');
        $this->assertNull(session()->getOldInput('beta_code'));
        $this->assertDatabaseCount('users',0);
        $this->post('/register',$this->reg('BetaPanda',['beta_code'=>'Valid-Code-2026','role'=>'founder','is_premium'=>true]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users',['name'=>'BetaPanda','is_beta_tester'=>true,'role'=>'player','is_premium'=>false]);
        $this->assertAuthenticated();
        $u=User::where('name','BetaPanda')->firstOrFail();
        $this->assertContains('BETA',\App\Support\PandokiRanks::tags($u));
    }
    public function test_open_registration_cannot_self_assign_beta_status():void {
        $this->post('/register',$this->reg('OpenPanda',['is_beta_tester'=>true,'beta_code'=>'Some-Code-2026']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users',['name'=>'OpenPanda','is_beta_tester'=>false]);
    }
    public function test_garden_waits_and_harvests_only_at_own_house():void {
        $u=$this->panda('GardenPanda');$this->actingAs($u);
        $this->act('garden_plant',['plot'=>1,'crop'=>'bamboo'])->assertForbidden();
        $this->act('travel',['region'=>'home'])->assertOk();
        $this->act('garden_plant',['plot'=>1,'crop'=>'bamboo'])->assertOk()->assertJsonPath('panel.coins',298);
        $this->act('garden_plant',['plot'=>1,'crop'=>'bamboo'])->assertUnprocessable();
        $this->act('garden_harvest',['plot'=>1])->assertUnprocessable();
        DB::table('pandoki_garden')->where('user_id',$u->id)->update(['ready_at'=>now()->subMinute()]);
        $this->act('garden_harvest',['plot'=>1])->assertOk()->assertJsonPath('panel.life.resources.bamboo',3);
        $this->act('garden_harvest',['plot'=>1])->assertUnprocessable();
        $this->act('home_music',['music'=>'stars'])->assertOk()->assertJsonPath('panel.horizon.music','stars');
    }
    public function test_fish_gating_and_doki_egg_care():void {
        $u=$this->panda('EggPanda');$this->actingAs($u);
        $this->act('horizon_egg',['pet'=>'starfox'])->assertUnprocessable();
        $this->act('horizon_egg',['pet'=>'club_moth'])->assertForbidden();
        $this->act('adopt',['pet'=>'starfox'])->assertUnprocessable();
        $this->act('interact',['object'=>'beach_fish'])->assertUnprocessable();
        $this->act('travel',['region'=>'beach'])->assertOk();
        $o=config('adventure.interactions.beach_fish');DB::table('pandoki_presences')->where('user_id',$u->id)->update(['x'=>$o['x'],'y'=>$o['y']]);
        $this->act('interact',['object'=>'beach_fish'])->assertOk()->assertJsonPath('panel.coins',303);
        $this->act('interact',['object'=>'beach_fish'])->assertUnprocessable();
        DB::table('pandoki_horizon')->where('user_id',$u->id)->update(['data'=>json_encode(['fish'=>['sunfin'=>1,'shellfin'=>1,'moonfin'=>1]])]);
        $this->act('horizon_egg',['pet'=>'starfox'])->assertOk()->assertJsonPath('panel.pet.key','starfox');
        $this->act('horizon_egg',['pet'=>'starfox'])->assertUnprocessable();
        $this->act('horizon_care')->assertOk()->assertJsonPath('panel.pet.xp',4)->assertJsonPath('panel.horizon.care.bond',10);
        $this->act('horizon_care')->assertUnprocessable();
    }
    public function test_relay_requires_accepted_friend_and_correct_turn():void {
        $a=$this->panda('RelayAlpha');$b=$this->panda('RelayBeta');$outsider=$this->panda('RelayOther');
        $this->actingAs($a)->act('relay_invite',['target'=>$b->id])->assertForbidden();
        DB::table('pandoki_friendships')->insert(['low_id'=>$a->id,'high_id'=>$b->id,'requester'=>$a->id,'status'=>'accepted','created_at'=>now()]);
        $this->act('relay_invite',['target'=>$b->id])->assertOk();
        $run=DB::table('pandoki_coop')->first();$id=$run->id;
        $this->act('relay_accept',['run'=>$id])->assertUnprocessable();
        $this->actingAs($outsider)->act('relay_accept',['run'=>$id])->assertNotFound();
        $this->actingAs($b)->act('relay_accept',['run'=>$id])->assertOk();
        for($turn=0;$turn<6;$turn++){
            $r=DB::table('pandoki_coop')->where('id',$id)->first();$current=$turn%2===0?$a:$b;
            $this->actingAs($current)->act('relay_step',['run'=>$id,'turn'=>$turn,'symbol'=>$r->symbol])->assertOk();
            $this->act('relay_step',['run'=>$id,'turn'=>$turn,'symbol'=>$r->symbol])->assertUnprocessable();
        }
        $this->actingAs($a)->act('relay_claim',['run'=>$id])->assertOk()->assertJsonPath('panel.coins',320);
        $this->act('relay_claim',['run'=>$id])->assertUnprocessable();
        $this->actingAs($b)->act('relay_claim',['run'=>$id])->assertOk()->assertJsonPath('panel.coins',320);
    }
    public function test_event_and_ticket_team_permissions_and_single_reward():void {
        $a=$this->panda('EventPanda');$gm=$this->panda('EventGM','game_master');
        $this->actingAs($a)->postJson('/admin/team/events',['kind'=>'lantern','region'=>'town','duration'=>10])->assertForbidden();
        $this->act('ticket_create',['category'=>'bug','body'=>'Ein Testproblem im Spiel.'])->assertOk();
        $id=DB::table('pandoki_tickets')->value('id');
        $this->postJson('/admin/team/tickets/'.$id,['reply'=>'Testantwort'])->assertForbidden();
        $this->actingAs($gm)->post('/admin/team/events',['kind'=>'lantern','region'=>'town','duration'=>10])->assertRedirect();
        $this->post('/admin/team/tickets/'.$id,['reply'=>'Danke für deinen Hinweis.'])->assertRedirect();
        $this->actingAs($a)->act('panel')->assertOk()->assertJsonPath('panel.horizon.tickets.0.status','closed');
        $this->act('horizon_event_claim')->assertUnprocessable();
        $this->act('travel',['region'=>'town'])->assertOk();
        $this->act('horizon_event_claim')->assertOk()->assertJsonPath('panel.coins',308);
        $this->act('horizon_event_claim')->assertUnprocessable();
    }
}
