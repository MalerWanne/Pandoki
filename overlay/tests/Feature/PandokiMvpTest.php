<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PandokiMvpTest extends TestCase
{
    use RefreshDatabase;
    private function registration(array $overrides=[]): array {
        return array_merge(['name'=>'NightWolf','email'=>'panda@example.test','password'=>'TestPanda!2026','password_confirmation'=>'TestPanda!2026'],$overrides);
    }
    private function player(bool $avatar=true): User {
        $u=User::factory()->create(['name'=>'WorldPanda','email'=>'world@example.test','password'=>Hash::make('TestPanda!2026')]);
        $p=$u->playerProfile()->create();
        if($avatar){$p->avatar_created_at=now();$p->save();}
        return $u;
    }
    public function test_pages_and_guest_access(): void {
        $this->get('/')->assertOk()->assertSee('Bambuslichtung');
        $this->get('/login')->assertOk()->assertSee('Anmelden');
        $this->get('/register')->assertOk()->assertSee('Account erstellen');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/world')->assertRedirect('/login');
    }
    public function test_registration_creates_profile_safely(): void {
        $this->post('/register',$this->registration(['role'=>'founder','is_premium'=>true,'coins'=>9999,'level'=>99]))->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $u=User::where('email','panda@example.test')->firstOrFail();
        $this->assertSame('NightWolf',$u->name);
        $this->assertSame('nightwolf',$u->username_key);
        $this->assertSame('player',$u->role);
        $this->assertFalse($u->is_premium);
        $this->assertTrue(Hash::check('TestPanda!2026',$u->password));
        $this->assertDatabaseHas('player_profiles',['user_id'=>$u->id,'level'=>1,'coins'=>0,'experience'=>0]);
        $this->get('/dashboard')->assertOk()->assertSee('NightWolf');
    }
    public function test_duplicate_and_reserved_names_are_rejected(): void {
        $this->player(false);
        $this->post('/register',$this->registration(['name'=>'worldpanda']))->assertSessionHasErrors('name');
        $this->post('/register',$this->registration(['name'=>'Admin']))->assertSessionHasErrors('name');
        $this->post('/register',$this->registration(['name'=>'Panda King']))->assertSessionHasErrors('name');
        $this->assertDatabaseCount('users',1);
    }
    public function test_login_and_logout(): void {
        $u=$this->player(false);
        $this->post('/login',['email'=>$u->email,'password'=>'TestPanda!2026'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($u);
        $this->post('/logout')->assertRedirect(); $this->assertGuest();
    }
    public function test_character_creation_validates_and_is_once_only(): void {
        $u=$this->player(false);
        $this->actingAs($u)->get('/character')->assertOk();
        $this->get('/world')->assertRedirect('/character');
        $this->post('/character',['style'=>'invalid'])->assertSessionHasErrors('style');
        $this->post('/character',['style'=>'mint'])->assertRedirect('/world');
        $this->post('/character',['style'=>'night'])->assertRedirect('/world');
        $this->assertDatabaseHas('player_profiles',['user_id'=>$u->id,'avatar_style'=>'mint']);
        $this->get('/world')->assertOk()->assertSee('Bambuslichtung');
    }
    public function test_non_admin_is_forbidden_and_founder_can_view(): void {
        $u=$this->player();
        $this->actingAs($u)->get('/admin')->assertForbidden();
        $u->role='founder';$u->save();
        $this->actingAs($u->fresh())->get('/admin')->assertOk()->assertSee('Pandoki Verwaltung');
    }
    public function test_world_state_and_movement_are_bounded(): void {
        $u=$this->player();
        $this->actingAs($u)->postJson('/world/state')->assertOk()->assertJsonPath('me.x',480)->assertJsonPath('me.y',440);
        $move=$this->postJson('/world/move',['x'=>875,'y'=>535])->assertOk()->json();
        $this->assertLessThanOrEqual(63,hypot($move['x']-480,$move['y']-440));
        $this->postJson('/world/move',['x'=>9999,'y'=>440])->assertUnprocessable();
        $this->postJson('/world/emote',['emote'=>'free text'])->assertUnprocessable();
        $this->postJson('/world/emote',['emote'=>'wave'])->assertOk();
        $this->postJson('/world/state')->assertJsonFragment(['emote'=>'Hallo!']);
    }
    public function test_rewards_are_server_defined_and_only_once(): void {
        $u=$this->player();
        $this->actingAs($u)->postJson('/world/state')->assertOk();
        $this->postJson('/world/claim',['landmark'=>'spring','coins'=>9999])->assertUnprocessable();
        DB::table('pandoki_presences')->where('user_id',$u->id)->update(['x'=>250,'y'=>320]);
        $this->postJson('/world/claim',['landmark'=>'spring','coins'=>9999])->assertOk()->assertJsonPath('awarded',true)->assertJsonPath('coins',5);
        $this->postJson('/world/claim',['landmark'=>'spring'])->assertOk()->assertJsonPath('awarded',false)->assertJsonPath('coins',5);
        $this->assertDatabaseCount('pandoki_claims',1);
    }
    public function test_two_players_are_visible_without_private_account_data(): void {
        $one=$this->player();
        $two=User::factory()->create(['name'=>'SecondPanda','email'=>'second@example.test']);
        $p=$two->playerProfile()->create();$p->avatar_created_at=now();$p->save();
        $this->actingAs($one)->postJson('/world/state')->assertOk();
        $data=$this->actingAs($two)->postJson('/world/state')->assertOk()->json();
        $this->assertCount(2,$data['players']);
        $this->assertArrayNotHasKey('email',$data['players'][0]);
    }
}
