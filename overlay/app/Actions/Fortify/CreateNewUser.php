<?php
namespace App\Actions\Fortify;
use App\Models\User;
use App\Support\PandokiBeta;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
class CreateNewUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        // Never put this shared secret in flashed validation input.
        $code=$input['beta_code']??null; request()->merge(['beta_code'=>null]);
        $key = 'pandoki-register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            throw ValidationException::withMessages(['email'=>'Bitte warte einen Moment und versuche es erneut.']);
        }
        RateLimiter::hit($key, 60);
        if (is_string($input['email'] ?? null)) $input['email'] = strtolower(trim($input['email']));
        Validator::make($input, [
            'name'=>['bail','required','string','regex:/\A[A-Za-z0-9_]{3,20}\z/', function($attribute,$value,$fail){
                $key = strtolower($value);
                $reserved = ['admin','administrator','founder','owner','gamemaster','game_master','gameassistant','game_assistant','developer','helper','staff','support','moderator','system','pandoki'];
                if (in_array($key,$reserved,true)) $fail('Dieser Spielername ist reserviert.');
                elseif (User::where('username_key',$key)->exists()) $fail('Dieser Spielername ist schon vergeben.');
            }],
            'email'=>['required','string','email','max:255',Rule::unique(User::class)],
            'password'=>['required','string','min:8','max:72','confirmed',function($a,$value,$fail){if(is_string($value)&&strlen($value)>72)$fail('Das Passwort darf höchstens 72 UTF-8-Bytes lang sein.');}],
        ],['name.regex'=>'3–20 Buchstaben, Zahlen oder Unterstriche verwenden.','password.min'=>'Bitte verwende mindestens 8 Zeichen.'])->validate();
        try {
            return DB::transaction(function() use ($input,$code): User {
                $beta=PandokiBeta::redeem($code);
                $user=User::create(['name'=>$input['name'],'email'=>$input['email'],'password'=>Hash::make($input['password'])]);
                $user->forceFill(['is_beta_tester'=>$beta])->save();
                $user->playerProfile()->create();
                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            if (User::where('username_key',strtolower($input['name']))->exists()) throw ValidationException::withMessages(['name'=>'Dieser Spielername ist schon vergeben.']);
            if (User::where('email',$input['email'])->exists()) throw ValidationException::withMessages(['email'=>'Diese E-Mail-Adresse ist schon registriert.']);
            throw $e;
        }
    }
}
