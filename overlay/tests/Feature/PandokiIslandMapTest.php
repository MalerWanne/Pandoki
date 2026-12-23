<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PandokiIslandMapTest extends TestCase {
    use RefreshDatabase;

    private function player(string $name): User {
        $u=User::factory()->create(['name'=>$name]);
        $p=$u->playerProfile()->create();$p->avatar_created_at=now();$p->save();
        $this->actingAs($u)->postJson('/world/state')->assertOk();
        return $u;
    }
    private function act(User $u,string $action,array $fields=[]) {
        return $this->actingAs($u)->postJson('/world/action',['action'=>$action]+$fields);
    }
    public function test_map_counts_visible_pandas_and_own_visits(): void {
        $a=$this->player('KartenPanda');$b=$this->player('StadtPanda');$c=$this->player('HausPanda');$d=$this->player('TeamPanda');
        $this->act($b,'travel',['region'=>'town'])->assertOk();
        $this->act($c,'travel',['region'=>'home'])->assertOk();
        DB::table('pandoki_presences')->where('user_id',$d->id)->update(['spectating'=>true]);
        $map=$this->act($a,'panel')->assertOk()->json('panel.map');
        $this->assertSame(1,$map['players']['glade']);
        $this->assertSame(1,$map['players']['town']);
        $this->assertArrayNotHasKey('home',$map['players']);
        $this->assertNotContains('town',$map['visited']);
        $this->act($a,'travel',['region'=>'town'])->assertOk()->assertJsonPath('panel.map.players.town',2);
        $this->assertContains('town',$this->act($a,'panel')->json('panel.map.visited'));
        DB::table('pandoki_presences')->where('user_id',$b->id)->update(['last_seen_at'=>now()->subMinute()]);
        $this->act($a,'panel')->assertJsonPath('panel.map.players.town',1);
    }
    public function test_every_world_action_has_a_drawn_object(): void {
        $source=file_get_contents(public_path('pandoki/objects.js'));
        foreach(array_keys(config('adventure.interactions')) as $key)$this->assertMatchesRegularExpression('/\b'.preg_quote($key,'/').':\'/',$source,$key);
        foreach(config('adventure.life.nodes') as $node)$this->assertMatchesRegularExpression('/\b'.$node['resource'].':\'/',$source,$node['resource']);
        $this->assertFileExists(public_path('pandoki/art/objects.webp'));
    }
    public function test_locked_regions_stay_closed_on_the_server(): void {
        $this->travelTo(now('Europe/Berlin')->setTime(12,0));
        $a=$this->player('TagPanda');
        foreach(['night_grove','clubhouse','club_garden','moon_temple','grotto','tutorial'] as $region)
            $this->act($a,'travel',['region'=>$region])->assertForbidden();
    }
    public function test_game_page_keeps_every_control_inside_the_window(): void {
        $html=$this->actingAs($this->player('FensterPanda'))->get('/world')->assertOk()->getContent();
        foreach(['pandoki/game.css','id="room-chat"','id="chat-form"','id="game-status"','id="first-steps"','id="next-hud"','id="spectate-exit"','data-panel="map"','data-panel="islandlife"','pandoki/effects.js','pandoki/objects.js','id="scene-title"','id="level-up"','id="effects-toggle"','id="arrows-toggle"'] as $part)
            $this->assertStringContainsString($part,$html);
        preg_match_all('/\sid="([^"]+)"/',$html,$ids);
        $this->assertSame($ids[1],array_values(array_unique($ids[1])));
    }
}
