<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\PlayerProfile;
use App\Support\PandokiRanks;
use App\Support\PandokiClub;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PandokiPlayerAdminController extends Controller {
    private function canEdit(User $actor,User $subject):bool {
        return $actor->role==='founder'||($actor->role==='administrator'&&PandokiRanks::canActOn($actor,$subject));
    }
    private function fields(User $u,?PlayerProfile $profile):array {
        return ['name'=>$u->name,'role'=>$u->role,'is_beta_tester'=>(bool)$u->is_beta_tester,'is_premium'=>(bool)$u->is_premium,
          'avatar_style'=>$profile?->avatar_style,'coins'=>$profile?->coins,'experience'=>$profile?->experience];
    }
    private function fingerprint(array $fields):string {return hash('sha256',json_encode($fields,JSON_THROW_ON_ERROR));}
    private function roles(User $actor,User $subject):array {
        // Account editing is independent of moderation. Founders may edit all
        // profiles, but the founder role itself is console-managed.
        if($actor->role==='founder'&&$subject->role==='founder')return ['founder'=>PandokiRanks::RANKS['founder']];
        $level=PandokiRanks::RANKS[$actor->role]['priority']??0;
        return array_filter(PandokiRanks::RANKS,fn($rank)=>$rank['priority']<$level);
    }
    public function index(Request $r) {
        $v=$r->validate(['q'=>'nullable|string|max:20|regex:/\A[A-Za-z0-9_]+\z/']);$query=User::query()->select('id','name','role','is_beta_tester','is_premium','created_at');
        if(!empty($v['q']))$query->where('username_key','like',strtolower($v['q']).'%');
        $users=$query->orderBy('name')->paginate(30)->withQueryString();$clubIds=PandokiClub::activeQuery()->whereIn('user_id',$users->pluck('id'))->pluck('user_id')->all();
        return view('pandoki_players',['players'=>$users,'clubIds'=>$clubIds,'viewer'=>$r->user(),'q'=>$v['q']??'']);
    }
    public function edit(Request $r,User $player) {
        abort_unless($this->canEdit($r->user(),$player),403,'Du darfst diesen Rang nicht bearbeiten.');
        $profile=$player->playerProfile()->first();$fields=$this->fields($player,$profile);
        $history=DB::table('pandoki_admin_edits as e')->leftJoin('users as u','u.id','=','e.actor_id')->where('e.subject_id',$player->id)->orderByDesc('e.id')->limit(20)->select('e.reason','e.created_at','u.name','e.before','e.after')->get();
        return view('pandoki_player_edit',['player'=>$player,'fields'=>$fields,'profile'=>$profile,'roles'=>$this->roles($r->user(),$player),'fingerprint'=>$this->fingerprint($fields),'club'=>PandokiClub::info($player->id),'history'=>$history]);
    }
    public function update(Request $r,User $player) {
        abort_unless($this->canEdit($r->user(),$player),403,'Du darfst diesen Rang nicht bearbeiten.');
        $v=$r->validate([
            'name'=>['required','string','regex:/\A[A-Za-z0-9_]{3,20}\z/'],'role'=>['required',Rule::in(array_keys($this->roles($r->user(),$player)))],
            'is_beta_tester'=>'required|boolean','is_premium'=>'required|boolean',
            'avatar_style'=>['nullable',Rule::in(array_keys(config('pandoki.styles')))],'coins'=>'nullable|integer|min:0|max:1000000','experience'=>'nullable|integer|min:0|max:1000000',
            'fingerprint'=>'required|string|size:64','reason'=>'required|string|min:5|max:160',
        ]);
        $actorId=(int)$r->user()->id;$targetId=(int)$player->id;
        try {
            DB::transaction(function()use($v,$actorId,$targetId){
                $users=User::whereIn('id',[$actorId,$targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');$actor=$users->get($actorId);$target=$users->get($targetId);
                abort_unless($actor&&$target&&$this->canEdit($actor,$target)&&isset($this->roles($actor,$target)[$v['role']]),403,'Keine Berechtigung, diesen Rang zu bearbeiten.');
                $profile=PlayerProfile::where('user_id',$targetId)->lockForUpdate()->first();$before=$this->fields($target,$profile);
                abort_unless(hash_equals($this->fingerprint($before),$v['fingerprint']),409,'Der Spieler wurde zwischenzeitlich geändert. Bitte öffne ihn erneut.');
                $reserved=['admin','administrator','founder','owner','gamemaster','game_master','gameassistant','game_assistant','developer','helper','staff','support','moderator','system','pandoki','club'];
                if(strtolower($target->name)!==strtolower($v['name'])){
                    if(in_array(strtolower($v['name']),$reserved,true)||User::where('username_key',strtolower($v['name']))->where('id','!=',$targetId)->exists())throw ValidationException::withMessages(['name'=>'Der Name ist reserviert oder vergeben.']);
                }
                $target->name=$v['name'];$target->role=$v['role'];$target->is_beta_tester=(bool)$v['is_beta_tester'];$target->is_premium=(bool)$v['is_premium'];$target->save();
                if($profile){
                    if(($v['avatar_style']??null)!==null&&$profile->avatar_created_at)$profile->avatar_style=$v['avatar_style'];
                    if(($v['coins']??null)!==null)$profile->coins=(int)$v['coins'];
                    if(($v['experience']??null)!==null){$profile->experience=(int)$v['experience'];$profile->level=1+intdiv($profile->experience,25);}
                    $profile->save();
                }
                $after=$this->fields($target,$profile);
                if($before!==$after)DB::table('pandoki_admin_edits')->insert(['actor_id'=>$actorId,'subject_id'=>$targetId,'reason'=>$v['reason'],'before'=>json_encode($before,JSON_THROW_ON_ERROR),'after'=>json_encode($after,JSON_THROW_ON_ERROR),'created_at'=>now()]);
            },3);
        }catch(UniqueConstraintViolationException $e){throw ValidationException::withMessages(['name'=>'Dieser Spielername ist bereits vergeben.']);}
        return redirect()->route('pandoki.players.edit',$targetId)->with('success','Spieler gespeichert.');
    }
}
