<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PandokiAdventureTest extends TestCase {
 use RefreshDatabase;
 private function player(string $name,int $coins=300): User {
  $u=User::factory()->create(['name'=>$name,'email'=>strtolower($name).'@example.test']);
  $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->coins=$coins;$p->save();return $u;
 }
 private function action(string $action,array $fields=[]){return $this->postJson('/world/action',array_merge(['action'=>$action],$fields));}
 public function test_free_regions_are_travelable_and_presence_is_room_scoped():void{
  $this->travelTo(now('Europe/Berlin')->setTime(21,0)); // the firefly garden is only open at night
  $a=$this->player('AlphaPanda');$b=$this->player('BetaPanda');
  $this->actingAs($a)->postJson('/world/state')->assertOk();
  $this->actingAs($b)->postJson('/world/state')->assertOk()->assertJsonCount(2,'players');
  $this->actingAs($a);
  foreach(config('adventure.regions') as $key=>$v)if(isset($v['pin'])&&empty($v['club_only'])&&empty($v['story_unlock']))$this->action('travel',['region'=>$key])->assertOk()->assertJsonPath('me.region',$key);
  $this->postJson('/world/state')->assertOk()->assertJsonCount(1,'players');
  $this->assertSame(22,DB::table('pandoki_visits')->where('user_id',$a->id)->distinct()->count('region'));
  $this->action('quest',['quest'=>'island_explorer'])->assertOk()->assertJsonPath('panel.coins',365);
  $this->action('quest',['quest'=>'island_explorer'])->assertOk()->assertJsonPath('panel.coins',365);
  $this->action('travel',['region'=>'not-a-room'])->assertUnprocessable();
 }
 public function test_remote_claims_and_arbitrary_prices_are_rejected():void{
  $a=$this->player('ClaimPanda',30);$this->actingAs($a);
  $this->action('travel',['region'=>'cave'])->assertOk();
  $this->postJson('/world/claim',['landmark'=>'spring'])->assertUnprocessable();
  $this->action('buy',['item'=>'hat_leaf','price'=>0])->assertOk()->assertJsonPath('panel.coins',10);
  $this->action('buy',['item'=>'hat_leaf'])->assertUnprocessable();
  $this->action('buy',['item'=>'hat_star'])->assertUnprocessable();
  $this->action('equip',['slot'=>'hat','item'=>'hat_star'])->assertUnprocessable();
  $this->action('equip',['slot'=>'hat','item'=>'hat_leaf'])->assertOk()->assertJsonPath('panel.equipped.hat','hat_leaf');
  $this->action('equip',['slot'=>'scarf','item'=>'hat_leaf'])->assertUnprocessable();
 }
 public function test_house_and_pet_persist_and_only_owner_can_decorate():void{
  $a=$this->player('HomePanda');$b=$this->player('VisitorPanda');
  $this->actingAs($a);
  $this->action('buy',['item'=>'rug'])->assertOk();
  $this->action('decorate',['item'=>'rug','x'=>400,'y'=>450])->assertForbidden();
  $this->action('travel',['region'=>'home'])->assertOk()->assertJsonPath('me.room_owner',$a->id);
  $this->action('decorate',['item'=>'rug','x'=>400,'y'=>450])->assertOk();
  $this->postJson('/world/state')->assertOk()->assertJsonPath('home.rug.x',400);
  $this->action('adopt',['pet'=>'sprout','price'=>0])->assertOk()->assertJsonPath('panel.pet.key','sprout');
  $this->action('adopt',['pet'=>'sprout'])->assertUnprocessable();
  $this->action('feed')->assertUnprocessable();
  $this->action('petplay')->assertOk()->assertJsonPath('panel.pet.xp',3);
  $this->action('petplay')->assertUnprocessable();
  $this->actingAs($b)->postJson('/world/action',['action'=>'travel','region'=>'home','owner'=>$a->id])->assertForbidden();
 }
 public function test_friend_acceptance_home_visits_and_blocking():void{
  $a=$this->player('FriendPanda');$b=$this->player('OtherPanda');
  $this->actingAs($a);$this->action('friend_request',['target'=>$b->id])->assertOk();
  $this->action('friend_accept',['target'=>$b->id])->assertUnprocessable();
  $this->actingAs($b);$this->action('friend_accept',['target'=>$a->id])->assertOk();
  $this->action('travel',['region'=>'home','owner'=>$a->id])->assertOk()->assertJsonPath('me.room_owner',$a->id);
  $this->action('decorate',['item'=>'rug','x'=>400,'y'=>450])->assertForbidden();
  $this->actingAs($a);$this->action('block',['target'=>$b->id])->assertOk();
  $this->actingAs($b)->postJson('/world/state')->assertOk()->assertJsonPath('me.region','glade');
  $this->action('travel',['region'=>'home','owner'=>$a->id])->assertForbidden();
 }
 public function test_minigame_reward_does_not_accept_replays_or_forged_tokens():void{
  $a=$this->player('GamePanda',0);$this->actingAs($a);
  $this->action('game_start',['game'=>'fishing'])->assertUnprocessable();
  $this->action('travel',['region'=>'beach'])->assertOk();
  $challenge=$this->action('game_start',['game'=>'fishing'])->assertOk()->json('challenge');
  $this->action('game_step',['token'=>(string)\Illuminate\Support\Str::uuid(),'turn'=>0])->assertUnprocessable();
  $this->action('game_finish',['token'=>$challenge['token'],'answer'=>'000'])->assertUnprocessable();
  for($turn=0;$turn<3;$turn++){
   // Force the server's bite moment to the present so this suite is deterministic.
   $row=DB::table('pandoki_games')->where('user_id',$a->id)->first();
   $round=json_decode($row->round_data,true);
   $round['bite_at']=(int)floor(microtime(true)*1000);
   DB::table('pandoki_games')->where('user_id',$a->id)->update(['round_data'=>json_encode($round)]);
   $result=$this->action('game_step',['token'=>$challenge['token'],'turn'=>$turn,'coins'=>9999])->assertOk()->assertJsonPath('hit',true);
  }
  $result->assertJsonPath('rewarded',true)->assertJsonPath('panel.coins',8);
  $this->action('game_step',['token'=>$challenge['token'],'turn'=>2])->assertUnprocessable();
  $this->assertDatabaseCount('pandoki_rewards',1);
 }
 public function test_race_requires_all_three_server_checked_positions():void{
  $a=$this->player('RacePanda',0);$this->actingAs($a);
  $this->action('travel',['region'=>'mountain'])->assertOk();
  $challenge=$this->action('game_start',['game'=>'race'])->assertOk()->json('challenge');
  $this->action('race_checkpoint',['token'=>$challenge['token']])->assertUnprocessable();
  foreach(config('adventure.games.race.checkpoints') as $i=>$point){
   DB::table('pandoki_presences')->where('user_id',$a->id)->update(['x'=>$point[0],'y'=>$point[1]]);
   $this->action('race_checkpoint',['token'=>$challenge['token']])->assertOk()->assertJsonPath('checkpoint',$i+1);
  }
  $this->assertDatabaseHas('player_profiles',['user_id'=>$a->id,'coins'=>15]);
  $this->action('race_checkpoint',['token'=>$challenge['token']])->assertUnprocessable();
 }
 public function test_moderation_gate_daily_event_and_presets():void{
  $a=$this->player('ReportPanda',0);$b=$this->player('OtherPanda');
  $this->actingAs($a);$this->action('report',['target'=>$b->id,'reason'=>'spam'])->assertOk();
  $this->action('report',['target'=>$b->id,'reason'=>'spam'])->assertUnprocessable();
  $this->get('/admin/reports')->assertForbidden();
  $this->action('event')->assertUnprocessable();$this->action('travel',['region'=>'harbor'])->assertOk();
  $this->action('event')->assertOk()->assertJsonPath('panel.coins',15);
  $this->action('event')->assertOk()->assertJsonPath('panel.coins',15);
  $this->postJson('/world/emote',['emote'=>'arbitrary free text'])->assertUnprocessable();
  $a->role='founder';$a->save();$this->actingAs($a->fresh())->get('/admin/reports')->assertOk();
  $report=DB::table('pandoki_reports')->first();
  $this->post('/admin/reports/'.$report->id,['decision'=>'mute'])->assertRedirect('/admin/reports');
  $this->actingAs($b)->postJson('/world/emote',['emote'=>'wave'])->assertForbidden();
 }
}
