<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PandokiCommunityTest extends TestCase {
    use RefreshDatabase;
    private function panda(string $name,string $role='player',bool $beta=false): User {
        $u=User::factory()->create(['name'=>$name,'email'=>strtolower($name).'@example.test']);
        $u->role=$role;$u->is_beta_tester=$beta;$u->save();
        $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->coins=100;$p->save();
        return $u;
    }
    public function test_tags_are_server_owned_and_gm_has_separate_access():void {
        $gm=$this->panda('ModPanda','game_master',true);$player=$this->panda('RegularPanda');
        $this->actingAs($player)->postJson('/world/state',['role'=>'founder'])->assertOk()->assertJsonPath('me.tags',[]);
        $this->get('/admin/reports')->assertForbidden();
        $this->actingAs($gm)->postJson('/world/state')->assertOk()->assertJsonPath('me.tags',['GM','BETA']);
        $this->get('/admin/reports')->assertOk();$this->get('/admin')->assertForbidden();
    }
    public function test_room_chat_is_scoped_and_chat_moderation_hides_and_mutes():void {
        $a=$this->panda('ChatPanda');$b=$this->panda('ReaderPanda');$gm=$this->panda('ModPanda','game_master');
        $this->actingAs($a)->postJson('/world/chat',['kind'=>'text','body'=>'Hallo zusammen!','sender_id'=>$gm->id])->assertOk()->assertJsonPath('chat.messages.0.sender_id',$a->id);
        $this->postJson('/world/chat',['kind'=>'text','body'=>'Spam'])->assertStatus(429);
        $this->actingAs($b)->postJson('/world/state')->assertOk()->assertJsonPath('chat.messages.0.body','Hallo zusammen!');
        $m=DB::table('pandoki_chat_messages')->first();
        $this->postJson('/world/chat/report',['message_id'=>$m->id,'reason'=>'spam'])->assertOk();
        $this->postJson('/world/action',['action'=>'travel','region'=>'town'])->assertOk();
        $this->postJson('/world/state')->assertOk()->assertJsonCount(0,'chat.messages');
        $this->postJson('/world/chat/report',['message_id'=>$m->id,'reason'=>'spam'])->assertNotFound();
        $report=DB::table('pandoki_chat_reports')->first();
        $this->actingAs($gm)->post('/admin/chat-reports/'.$report->id,['decision'=>'mute15'])->assertRedirect();
        $this->actingAs($a)->postJson('/world/state')->assertOk()->assertJsonCount(0,'chat.messages')->assertJsonPath('chat.muted',true);
        $this->postJson('/world/chat',['kind'=>'emoji','body'=>'😀'])->assertForbidden();
        $this->postJson('/world/emote',['emote'=>'wave'])->assertForbidden();
        $this->assertDatabaseHas('pandoki_moderation_actions',['actor_id'=>$gm->id,'subject_id'=>$a->id,'kind'=>'mute15']);
    }
    public function test_chat_filter_allowlists_and_blocking():void {
        $a=$this->panda('ChatPanda');$b=$this->panda('ReaderPanda');
        $this->actingAs($a)->postJson('/world/chat',['kind'=>'text','body'=>'https://example.test'])->assertUnprocessable();
        $this->postJson('/world/chat',['kind'=>'preset','body'=>'not allowed'])->assertUnprocessable();
        $this->postJson('/world/chat',['kind'=>'emoji','body'=>'😀'])->assertOk();
        $this->actingAs($b)->postJson('/world/state')->assertOk()->assertJsonCount(1,'chat.messages');
        $this->postJson('/world/action',['action'=>'block','target'=>$a->id])->assertOk();
        $this->postJson('/world/state')->assertOk()->assertJsonCount(0,'chat.messages');
    }
    public function test_credit_grants_have_caps_hierarchy_and_idempotency():void {
        $a=$this->panda('RegularPanda');$gm=$this->panda('ModPanda','game_master');$admin=$this->panda('BossPanda','administrator');
        $fields=['player'=>$a->name,'amount'=>250,'reason'=>'event','request_key'=>(string)Str::uuid()];
        $this->actingAs($a)->post('/admin/credits',$fields)->assertForbidden();
        $this->actingAs($gm)->post('/admin/credits',$fields)->assertRedirect();
        $this->post('/admin/credits',$fields)->assertRedirect();
        $this->assertDatabaseHas('player_profiles',['user_id'=>$a->id,'coins'=>350]);
        $this->post('/admin/credits',array_merge($fields,['player'=>$gm->name,'request_key'=>(string)Str::uuid()]))->assertForbidden();
        $this->post('/admin/credits',array_merge($fields,['player'=>$admin->name,'request_key'=>(string)Str::uuid()]))->assertForbidden();
        $this->post('/admin/credits',array_merge($fields,['amount'=>251,'request_key'=>(string)Str::uuid()]))->assertStatus(422);
        for($i=0;$i<3;$i++)$this->post('/admin/credits',array_merge($fields,['request_key'=>(string)Str::uuid()]))->assertRedirect();
        $this->post('/admin/credits',array_merge($fields,['request_key'=>(string)Str::uuid()]))->assertStatus(422);
        $this->assertDatabaseHas('player_profiles',['user_id'=>$a->id,'coins'=>1100]);
        $this->assertDatabaseCount('pandoki_moderation_actions',4);
    }
    public function test_world_interaction_needs_proximity_and_rewards_only_once():void {
        $a=$this->panda('ExplorerPanda');$this->actingAs($a)->postJson('/world/state')->assertOk();
        $this->postJson('/world/action',['action'=>'interact','object'=>'water_garden'])->assertUnprocessable();
        DB::table('pandoki_presences')->where('user_id',$a->id)->update(['x'=>720,'y'=>440]);
        $this->postJson('/world/action',['action'=>'interact','object'=>'water_garden','credits'=>99999])->assertOk()->assertJsonPath('interaction.rewarded',true)->assertJsonPath('me.coins',104);
        $this->postJson('/world/action',['action'=>'interact','object'=>'water_garden'])->assertOk()->assertJsonPath('interaction.rewarded',false)->assertJsonPath('me.coins',104);
        $this->postJson('/world/action',['action'=>'interact','object'=>'cave_crystal'])->assertUnprocessable();
        $this->assertDatabaseCount('pandoki_rewards',1);
    }
}
