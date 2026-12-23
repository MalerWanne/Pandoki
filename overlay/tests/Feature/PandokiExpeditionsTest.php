<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PandokiExpeditionsTest extends TestCase {
    use RefreshDatabase;
    private function panda(string $name,string $role='player'):User {
        $u=User::factory()->create(['name'=>$name]);$u->forceFill(['role'=>$role])->save();
        $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->coins=800;$p->save();
        $this->actingAs($u)->postJson('/world/state')->assertOk();return $u;
    }
    private function act(string $action,array $fields=[]) {return $this->postJson('/world/action',['action'=>$action]+$fields);}
    private function place(User $u,string $region,int $x,int $y):void {
        DB::table('pandoki_presences')->where('user_id',$u->id)->update(compact('region','x','y'));
    }
    private function club(User $u):void {
        DB::table('pandoki_club_memberships')->insert(['user_id'=>$u->id,'plan'=>'monthly','status'=>'active','source'=>'preview','lifetime'=>false,'expires_at'=>now()->addMonth(),'created_at'=>now(),'updated_at'=>now()]);
    }
    public function test_club_area_pet_quest_and_album_are_server_gated():void {
        $u=$this->panda('ClubPanda');
        $this->act('travel',['region'=>'club_garden'])->assertForbidden();
        $this->act('adopt',['pet'=>'griffin','club_active'=>true])->assertForbidden();
        $this->act('story_accept',['quest'=>'club_evening'])->assertForbidden();
        $this->act('album_claim',['milestone'=>'club_album'])->assertForbidden();
        $this->postJson('/world/claim',['landmark'=>'club_album_star'])->assertForbidden();
        $this->act('adopt',['pet'=>'cloudfox'])->assertOk();
        $this->club($u);$this->act('adopt',['pet'=>'griffin'])->assertOk()->assertJsonPath('panel.pet.key','griffin');
        $this->act('travel',['region'=>'club_garden'])->assertOk()->assertJsonPath('me.region','club_garden');
        $this->assertContains('CLUB',$this->postJson('/world/state')->assertOk()->json('me.tags'));
        DB::table('pandoki_club_memberships')->where('user_id',$u->id)->update(['expires_at'=>now()->subDay()]);
        $this->postJson('/world/state')->assertOk()->assertJsonPath('me.region','glade')->assertJsonPath('me.pet','cloudfox');
        $this->act('doki_select',['pet'=>'griffin'])->assertForbidden();
        $this->assertDatabaseHas('pandoki_doki_collection',['user_id'=>$u->id,'pet_key'=>'griffin']);
    }
    public function test_two_stage_region_mastery_rewards_are_unique():void {
        $u=$this->panda('TrailPanda');$this->act('mastery_claim',['region'=>'glade'])->assertUnprocessable();
        $o=config('adventure.interactions.glade_finish');$this->place($u,'glade',$o['x'],$o['y']);
        $this->act('interact',['object'=>'glade_finish'])->assertUnprocessable();
        foreach(['glade_prepare','glade_finish'] as $key){
            $o=config('adventure.interactions.'.$key);$this->place($u,'glade',$o['x'],$o['y']);
            $this->act('interact',['object'=>$key])->assertOk();
        }
        $this->act('mastery_claim',['region'=>'glade'])->assertOk();$this->act('mastery_claim',['region'=>'glade'])->assertUnprocessable();
        $this->assertDatabaseCount('pandoki_explored_objects',2);
        $this->assertDatabaseHas('pandoki_rewards',['user_id'=>$u->id,'reward'=>'mastery:glade']);
    }
    public function test_album_cosmetic_reward_cannot_be_bought_or_redeemed_twice():void {
        $u=$this->panda('AlbumPanda');
        $this->act('buy',['item'=>'scarf_album_aurora'])->assertUnprocessable();
        $this->act('album_claim',['milestone'=>'trail'])->assertUnprocessable();
        foreach(['album_dewdrop','album_music','album_seaglass'] as $key){
            $s=config('adventure.landmarks.'.$key);$this->place($u,$s['region'],$s['x'],$s['y']);
            $this->postJson('/world/claim',['landmark'=>$key])->assertOk();
        }
        $this->act('album_claim',['milestone'=>'trail'])->assertOk();
        $this->assertDatabaseHas('pandoki_items',['user_id'=>$u->id,'item'=>'scarf_album_aurora']);
        $this->act('album_claim',['milestone'=>'trail'])->assertUnprocessable();
    }
    public function test_pet_switch_keeps_experience_and_prevents_duplicate_adoption():void {
        $u=$this->panda('DokiPanda');$this->act('adopt',['pet'=>'cloudfox'])->assertOk();
        DB::table('pandoki_adventures')->where('user_id',$u->id)->update(['pet_xp'=>42]);
        $this->act('adopt',['pet'=>'axolotl'])->assertOk();$this->act('doki_select',['pet'=>'cloudfox'])->assertOk()->assertJsonPath('panel.pet.xp',42);
        $this->act('adopt',['pet'=>'cloudfox'])->assertUnprocessable();
        $this->act('doki_trick',['trick'=>'bounce'])->assertOk()->assertJsonPath('doki_trick','bounce');
        $this->act('doki_trick',['trick'=>'spark'])->assertUnprocessable();
    }
    public function test_postcards_only_to_accepted_friends_and_no_duplicate_or_club_frame():void {
        $a=$this->panda('MailPanda');$b=$this->panda('FriendPanda');$this->actingAs($a);
        $fields=['target'=>$b->id,'kind'=>'hello','frame'=>'leaf'];
        $this->act('postcard_send',$fields)->assertForbidden();
        DB::table('pandoki_friendships')->insert(['low_id'=>min($a->id,$b->id),'high_id'=>max($a->id,$b->id),'requester'=>$a->id,'status'=>'accepted','created_at'=>now()]);
        $this->act('postcard_send',array_replace($fields,['frame'=>'club']))->assertForbidden();
        $this->act('postcard_send',$fields)->assertOk();$this->act('postcard_send',$fields)->assertUnprocessable();
        $id=DB::table('pandoki_postcards')->where('sender_id',$a->id)->value('id');
        $this->act('postcard_read',['card'=>$id])->assertNotFound();
        $this->actingAs($b);$this->act('postcard_read',['card'=>$id])->assertOk()->assertJsonPath('panel.expeditions.unread',0);
    }
    public function test_admin_can_only_edit_lower_rank_and_audit_changes():void {
        $target=$this->panda('EditablePanda');$admin=$this->panda('AdminPanda','administrator');$gm=$this->panda('GmPanda','game_master');
        $this->get('/admin/players')->assertForbidden();
        $this->actingAs($admin);$this->get('/admin/players')->assertOk();$this->get('/admin/players/'.$admin->id.'/edit')->assertForbidden();
        $f=$this->get('/admin/players/'.$target->id.'/edit')->assertOk()->viewData('fingerprint');
        $payload=['fingerprint'=>$f,'reason'=>'Spieler korrigiert','name'=>'EditedPanda','role'=>'helper','is_beta_tester'=>true,'is_premium'=>false,'avatar_style'=>'mint','coins'=>150,'experience'=>75,'club_active'=>true];
        $this->post('/admin/players/'.$target->id.'/edit',$payload)->assertRedirect();
        $this->assertDatabaseHas('users',['id'=>$target->id,'name'=>'EditedPanda','role'=>'helper','is_beta_tester'=>true]);
        $this->assertDatabaseHas('player_profiles',['user_id'=>$target->id,'coins'=>150,'experience'=>75,'level'=>4,'avatar_style'=>'mint']);
        $this->assertDatabaseCount('pandoki_admin_edits',1);$this->assertDatabaseMissing('pandoki_club_memberships',['user_id'=>$target->id]);
        $this->post('/admin/players/'.$target->id.'/edit',$payload)->assertStatus(409);
    }
    public function test_mission_cannot_be_claimed_early_or_twice():void {
        $u=$this->panda('MissionPanda');$this->act('mission_claim',['scope'=>'weekly','mission'=>'interact'])->assertUnprocessable();
        $today=now('Europe/Berlin')->toDateString();
        foreach(array_slice(array_keys(array_filter(config('adventure.interactions'),fn($o)=>$o['kind']==='activity'&&empty($o['club_only']))),0,16) as $key){
            DB::table('pandoki_contributions')->insert(['user_id'=>$u->id,'day'=>$today,'activity'=>'interact:'.$key,'team'=>null]);
        }
        $this->act('mission_claim',['scope'=>'weekly','mission'=>'interact'])->assertOk();
        $this->act('mission_claim',['scope'=>'weekly','mission'=>'interact'])->assertUnprocessable();
    }
    public function test_starpath_enforces_free_adjacent_cells_and_turn():void {
        $u=$this->panda('StarPanda');$this->act('travel',['region'=>'observatory'])->assertOk();
        $c=$this->act('game_start',['game'=>'starpath'])->assertOk()->json('challenge');
        $this->act('game_step',['token'=>$c['token'],'turn'=>0,'index'=>15])->assertUnprocessable();
        $next=in_array(1,$c['blocked'],true)?4:1;
        $this->act('game_step',['token'=>$c['token'],'turn'=>0,'index'=>$next])->assertOk()->assertJsonPath('position',$next);
        $this->act('game_step',['token'=>$c['token'],'turn'=>0,'index'=>0])->assertUnprocessable();
    }
}
