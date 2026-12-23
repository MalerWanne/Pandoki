<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Support\PandokiBeta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PandokiSettingsController extends Controller {
    private function allowed(User $u):bool {return in_array($u->role,['founder','administrator'],true);}
    public function index(Request $r) {
        abort_unless($this->allowed($r->user()),403);
        $s=PandokiBeta::settings();
        $history=DB::table('pandoki_settings_audit as a')->leftJoin('users as u','u.id','=','a.actor_id')->orderByDesc('a.id')->limit(20)->select('a.beta_required','a.code_rotated','a.created_at','u.name')->get();
        return view('pandoki_settings',['required'=>(bool)$s->beta_required,'hasCode'=>!empty($s->beta_hash),'history'=>$history]);
    }
    public function update(Request $r) {
        $raw=$r->input('new_code');$r->merge(['new_code'=>null]); // exclude secret from old form values
        $v=Validator::make(['new_code'=>$raw,'beta_required'=>$r->input('beta_required')],['new_code'=>['nullable','string','regex:/\A[A-Za-z0-9._-]{8,64}\z/'],'beta_required'=>'required|boolean'],['new_code.regex'=>'8–64 Buchstaben, Zahlen, Punkte, Unterstriche oder Bindestriche.'])->validate();
        DB::transaction(function()use($r,$v){
            $actor=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->allowed($actor),403);
            $s=PandokiBeta::settings(true);$rotate=!empty($v['new_code']);$required=(bool)$v['beta_required'];
            abort_if($required&&!$rotate&&!$s->beta_hash,422,'Lege zuerst einen Beta-Code fest.');
            DB::table('pandoki_settings')->where('id',1)->update(['beta_required'=>$required,'beta_hash'=>$rotate?Hash::make($v['new_code']):$s->beta_hash,'updated_by'=>$actor->id,'updated_at'=>now()]);
            DB::table('pandoki_settings_audit')->insert(['actor_id'=>$actor->id,'beta_required'=>$required,'code_rotated'=>$rotate,'created_at'=>now()]);
        },3);
        return redirect()->route('pandoki.settings')->with('settings_status','Registrierungseinstellungen gespeichert.');
    }
}
