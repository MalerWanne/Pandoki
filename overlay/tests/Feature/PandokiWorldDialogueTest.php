<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PandokiWorldDialogueTest extends TestCase {
    use RefreshDatabase;

    private function act(string $action, array $fields=[]){
        return $this->postJson('/world/action',['action'=>$action]+$fields);
    }
    private function place(User $u,array $xy):void{
        DB::table('pandoki_presences')->where('user_id',$u->id)->update(['x'=>$xy[0],'y'=>$xy[1]]);
    }
    public function test_new_field_quest_requires_unlock_proximity_and_actual_solution():void{
        $u=User::factory()->create(['name'=>'WegPanda']);
        $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->save();
        $this->actingAs($u)->postJson('/world/state')->assertOk();
        $this->place($u,[410,295]);
        $this->act('story_accept',['quest'=>'pathkeeper'])->assertUnprocessable();
        DB::table('pandoki_story_progress')->insert(['user_id'=>$u->id,'quest_key'=>'green_start','step'=>4,'accepted_at'=>now(),'completed_at'=>now()]);
        $this->act('story_accept',['quest'=>'pathkeeper'])->assertOk()->assertJsonPath('panel.story.pathkeeper.status','active');
        $this->act('story_claim',['quest'=>'pathkeeper'])->assertUnprocessable();
        $cfg=config('pandoki_field.stations.glade');
        $this->place($u,$cfg['start']);
        $run=$this->act('field_start')->assertOk()->json('living.field.active');
        for($i=0;$i<4;$i++){
            $node=$run['next'];$this->place($u,$cfg['nodes'][$node]);
            $response=$this->act('field_step',['node'=>$node,'turn'=>$i,'token'=>$run['token']])->assertOk();
            $run=$response->json('living.field.active');
        }
        $response->assertJsonPath('panel.story.pathkeeper.step',1);
        $this->place($u,config('pandoki_field.shared.glade.point'));
        $this->act('field_shared')->assertOk()->assertJsonPath('panel.story.pathkeeper.status','ready');
        $this->place($u,[410,295]);
        $this->act('story_claim',['quest'=>'pathkeeper'])->assertOk()->assertJsonPath('panel.story.pathkeeper.status','done');
        $this->act('story_claim',['quest'=>'pathkeeper'])->assertUnprocessable();
        $this->assertDatabaseHas('pandoki_rewards',['user_id'=>$u->id,'reward'=>'story:pathkeeper']);
    }
    public function test_owner_can_edit_self_and_other_founder_but_cannot_demote_them():void{
        $owner=User::factory()->create(['name'=>'OwnerPanda']);
        $owner->forceFill(['role'=>'founder'])->save();
        $other=User::factory()->create(['name'=>'OtherPanda']);
        $other->forceFill(['role'=>'founder'])->save();
        $admin=User::factory()->create(['name'=>'AdminPanda']);
        $admin->forceFill(['role'=>'administrator'])->save();
        $this->actingAs($owner)->get('/admin/players')->assertOk()->assertSee('Mein Account');
        foreach([$owner,$other] as $u){
            $url='/admin/players/'.$u->id.'/edit';
            $fp=$this->get($url)->assertOk()->viewData('fingerprint');
            $payload=['name'=>$u->name,'role'=>'founder','is_beta_tester'=>true,'is_premium'=>false,'reason'=>'Beta Test markieren','fingerprint'=>$fp];
            $this->post($url,$payload)->assertRedirect();
            $this->assertDatabaseHas('users',['id'=>$u->id,'role'=>'founder','is_beta_tester'=>true]);
            $payload['fingerprint']=$this->get($url)->assertOk()->viewData('fingerprint');
            $payload['role']='player';
            $this->postJson($url,$payload)->assertUnprocessable();
        }
        $this->assertDatabaseCount('pandoki_admin_edits',2);
        $this->actingAs($admin)->get('/admin/players/'.$owner->id.'/edit')->assertForbidden();
        $this->get('/admin/players/'.$admin->id.'/edit')->assertForbidden();
    }
}
