<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class PandokiBeta {
    public static function settings(bool $lock=false):object {
        $q=DB::table('pandoki_settings')->where('id',1);
        $row=($lock?$q->lockForUpdate():$q)->first();abort_unless($row,503,"Beta-Einstellungen nicht initialisiert.");return $row;
    }
    public static function required():bool {return (bool)self::settings()->beta_required;}
    // Called within the account-creation transaction, after rate limiting.
    public static function redeem(mixed $code):bool {
        $s=self::settings(true);
        if(!$s->beta_required)return false;
        if(!is_string($code)||strlen($code)<8||strlen($code)>64||!$s->beta_hash||!Hash::check($code,$s->beta_hash)) {
            throw ValidationException::withMessages(['beta_code'=>'Der Beta-Code fehlt oder ist ungültig.']);
        }
        return true;
    }
}
