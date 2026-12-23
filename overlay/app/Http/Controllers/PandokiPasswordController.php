<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PandokiPasswordController extends Controller {
    private function enabled():void {
        abort_unless(config('pandoki_auth.password_reset_enabled'),404);
        // Never send a production reset token to Laravel's development log mailer.
        if(app()->isProduction()){
            abort_unless(config('mail.default')==='smtp'&&parse_url((string)config('app.url'),PHP_URL_SCHEME)==='https'&&\App\Support\PandokiSmtp::safe(),503,'Die Passwort-Hilfe wird gerade eingerichtet.');
        }
    }
    private function page(string $mode,array $data=[]){
        return response()->view('password-help',['mode'=>$mode]+$data)->header('Cache-Control','no-store')->header('Referrer-Policy','no-referrer');
    }
    public function request(){
        $this->enabled();return $this->page('request');
    }
    public function send(Request $r){
        $this->enabled();
        $v=$r->validate(['identifier'=>'required|string|max:255']);
        $value=Str::lower(trim($v['identifier']));
        // The confirmation is identical for unknown names and existing accounts.
        // SMTP work is deferred until the response is sent; broker also throttles issuance.
        app()->terminating(function()use($value){
            try{
                $u=str_contains($value,'@')?User::where('email',$value)->first():User::where('username_key',$value)->first();
                if($u)Password::broker('users')->sendResetLink(['email'=>$u->email]);
            }catch(\Throwable $e){
                Log::warning('Pandoki password reset mail could not be sent.',['exception'=>get_class($e)]);
            }
        });
        return back()->with('password_status','Falls ein passender Account existiert, erhältst du eine E-Mail mit einem Link zum Zurücksetzen. Bitte prüfe auch deinen Spam-Ordner.');
    }
    public function form(Request $r,string $token){
        $this->enabled();
        return $this->page('reset',['token'=>$token,'email'=>is_string($r->query('email'))?$r->query('email'):'']);
    }
    public function reset(Request $r){
        $this->enabled();
        $r->merge(['email'=>is_string($r->input('email'))?Str::lower(trim($r->input('email'))):null]);
        $v=Validator::make($r->all(),[
            'email'=>'required|email|max:255','token'=>'required|string|max:128',
            'password'=>['required','string','min:8','max:72','confirmed',function($a,$value,$fail){if(is_string($value)&&strlen($value)>72)$fail('Das Passwort darf höchstens 72 UTF-8-Bytes lang sein.');}],
        ],['password.min'=>'Bitte verwende mindestens 8 Zeichen.','password.confirmed'=>'Die Passwörter stimmen nicht überein.'])->validate();
        $status=Password::broker('users')->reset($v+['password_confirmation'=>$r->input('password_confirmation')],function(User $u,string $password){
            DB::transaction(function()use($u,$password){
                $u->forceFill(['password'=>Hash::make($password)])->setRememberToken(Str::random(60));$u->save();
                // Log out older database-backed sessions and invalidate remember cookies.
                if(config('session.driver')==='database'){
                    DB::connection(config('session.connection'))->table(config('session.table','sessions'))->where('user_id',$u->id)->delete();
                }
            });
            event(new PasswordReset($u));
        });
        if($status===Password::PasswordReset)return redirect()->route('login')->with('status','Dein Passwort wurde geändert. Du kannst dich jetzt anmelden.');
        return back()->withErrors(['email'=>'Der Link ist ungültig oder abgelaufen. Fordere bitte einen neuen Link an.'])->onlyInput('email');
    }
}
