<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PandokiLivingCommunityTest extends TestCase {
    use RefreshDatabase;
    private function panda(): User {
        $u=User::factory()->create();$p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->coins=300;$p->save();$this->actingAs($u)->postJson('/world/state')->assertOk();return $u;
    }
    private function act(string $action,array $fields=[]) {return $this->postJson('/world/action',['action'=>$action]+$fields);}
    private function place(User $u,string $region,int $x,int $y):void {DB::table('pandoki_presences')->where('user_id',$u->id)->update(compact('region','x','y'));}
    private function resources(User $u,array $resources): void {DB::table('pandoki_life')->updateOrInsert(['user_id'=>$u->id],['data'=>json_encode(['resources'=>$resources])]);}
    private function life(User $u): array {return json_decode(DB::table('pandoki_life')->where('user_id',$u->id)->value('data'),true);}
    public function test_free_player_can_travel_and_buy_normal_clothes_but_not_club_items():void {
        $u=$this->panda();$this->act('travel',['region'=>'coral'])->assertOk();$this->act('buy',['item'=>'hat_explorer'])->assertOk();
        $this->act('buy',['item'=>'hat_royal','club_active'=>true])->assertForbidden();$this->act('travel',['region'=>'clubhouse'])->assertForbidden();
        $this->act('travel',['region'=>'grotto'])->assertForbidden();$this->act('equip',['slot'=>'hat','item'=>'hat_royal'])->assertForbidden();
        $this->assertDatabaseMissing('pandoki_items',['user_id'=>$u->id,'item'=>'hat_royal']);
        $this->assertSame([599,1599,3399,5099,6999,9999],array_column(config('pandoki_club.plans'),'amount'));
    }
    public function test_expired_club_cannot_keep_wearing_items_or_stay_in_clubhouse():void {
        $u=$this->panda();DB::table('pandoki_club_memberships')->insert(['user_id'=>$u->id,'plan'=>'monthly','status'=>'active','source'=>'preview','lifetime'=>false,'expires_at'=>now()->addMonth(),'created_at'=>now(),'updated_at'=>now()]);
        $this->act('travel',['region'=>'clubhouse'])->assertOk();$this->act('buy',['item'=>'hat_royal'])->assertOk();$this->act('equip',['slot'=>'hat','item'=>'hat_royal'])->assertOk()->assertJsonPath('me.equipped.hat','hat_royal');
        DB::table('pandoki_club_memberships')->where('user_id',$u->id)->update(['expires_at'=>now()->subDay()]);
        $this->postJson('/world/state')->assertOk()->assertJsonPath('me.region','glade')->assertJsonMissingPath('me.equipped.hat')->assertJsonPath('living.club.active',false);
        $this->act('equip',['slot'=>'hat','item'=>'hat_royal'])->assertForbidden();
        $this->assertDatabaseHas('pandoki_items',['user_id'=>$u->id,'item'=>'hat_royal']);
    }
    public function test_gather_cooldown_craft_and_daily_reward():void {
        $u=$this->panda();$this->place($u,'glade',100,180);
        $this->act('gather',['node'=>'bamboo_glade'])->assertUnprocessable();
        $this->place($u,'glade',530,475);
        $this->act('gather',['node'=>'bamboo_glade'])->assertOk()->assertJsonPath('panel.life.resources.bamboo',1);
        $this->act('gather',['node'=>'bamboo_glade'])->assertUnprocessable();
        $this->act('craft',['recipe'=>'fabric'])->assertUnprocessable();
        $this->resources($u,['bamboo'=>3,'flower'=>1]);
        $this->act('craft',['recipe'=>'fabric'])->assertOk()->assertJsonPath('panel.life.resources.fabric',2)->assertJsonPath('panel.life.resources.bamboo',0);
        $this->act('daily_claim',['coins'=>100000])->assertOk()->assertJsonPath('panel.coins',310);
        $this->act('daily_claim')->assertUnprocessable();
    }
    public function test_trade_escrow_purchase_and_no_double_buy():void {
        $seller=$this->panda();$this->resources($seller,['shell'=>5]);
        $this->act('trade_offer',['resource'=>'shell','amount'=>3,'price'=>25])->assertOk()->assertJsonPath('panel.life.resources.shell',2);
        $offer=DB::table('pandoki_trade_offers')->where('seller_id',$seller->id)->value('id');
        $this->act('trade_buy',['offer'=>$offer])->assertForbidden();
        $buyer=$this->panda();$this->act('trade_buy',['offer'=>$offer])->assertOk()->assertJsonPath('panel.coins',275)->assertJsonPath('panel.life.resources.shell',3);
        $this->act('trade_buy',['offer'=>$offer])->assertUnprocessable();
        $this->assertDatabaseHas('player_profiles',['user_id'=>$seller->id,'coins'=>325]);
        $this->actingAs($seller);$this->act('trade_cancel',['offer'=>$offer])->assertUnprocessable();
    }
    public function test_community_contribution_shared_once_and_no_early_claim():void {
        $u=$this->panda();$this->act('team_join',['team'=>'bamboo'])->assertOk();$this->act('team_join',['team'=>'lights'])->assertUnprocessable();$this->place($u,'glade',530,475);
        $this->act('gather',['node'=>'bamboo_glade'])->assertOk()->assertJsonPath('panel.life.group.mine',1);
        $this->act('community_claim',['scope'=>'team'])->assertUnprocessable();
        $this->assertDatabaseCount('pandoki_contributions',1);
    }
    public function test_billing_disabled_and_fake_success_does_not_unlock_club():void {
        config(['pandoki_club.test_checkout'=>false]);$u=$this->panda();$this->get('/club?return=checkout')->assertOk();
        $this->post('/club/checkout',['plan'=>'lifetime','adult_test'=>'1'])->assertStatus(503);
        $this->post('/club/webhook',[])->assertStatus(503);
        $this->assertDatabaseMissing('pandoki_club_memberships',['user_id'=>$u->id]);
    }
    public function test_runes_requires_correct_server_pattern_and_turn():void {
        $u=$this->panda();$this->act('travel',['region'=>'temple'])->assertOk();
        $c=$this->act('game_start',['game'=>'runes'])->assertOk()->json('challenge');
        $this->act('game_step',['token'=>$c['token'],'turn'=>0,'index'=>$c['pattern'][0]])->assertUnprocessable();
        $g=DB::table('pandoki_games')->where('user_id',$u->id)->first();$data=json_decode($g->round_data,true);$data['next_at']=0;DB::table('pandoki_games')->where('user_id',$u->id)->update(['round_data'=>json_encode($data)]);
        $this->act('game_step',['token'=>$c['token'],'turn'=>0,'index'=>$c['pattern'][0]])->assertOk()->assertJsonPath('index',1);
        $this->act('game_step',['token'=>$c['token'],'turn'=>0,'index'=>$c['pattern'][0]])->assertUnprocessable();
    }
}
