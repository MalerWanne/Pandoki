<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable
{
    use HasFactory, Notifiable;
    protected $fillable = ['name','email','password'];
    protected $hidden = ['password','remember_token','username_key'];
    protected static function booted(): void
    {
        static::saving(function (User $u) { $u->username_key = strtolower($u->name); });
    }
    public function playerProfile(): HasOne { return $this->hasOne(PlayerProfile::class); }
    protected function casts(): array {
        return ['email_verified_at'=>'datetime', 'password'=>'hashed', 'is_beta_tester'=>'boolean','is_premium'=>'boolean'];
    }
}
