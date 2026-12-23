<?php
namespace App\Providers;
use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
class FortifyServiceProvider extends ServiceProvider
{
    private function resolveLogin(mixed $value): ?User
    {
        if (!is_string($value)) return null;
        $value = Str::lower(trim($value));
        if ($value === '' || strlen($value) > 255) return null;
        // The two namespaces are disjoint: valid player names cannot contain @.
        if (str_contains($value, '@')) return User::where('email', $value)->first();
        if (!preg_match('/\A[A-Za-z0-9_]{3,20}\z/', $value)) return null;
        return User::where('username_key', $value)->first();
    }

    public function register(): void {}
    public function boot(): void
    {
        // Build reset URLs from the configured canonical HTTPS domain, not the Host header.
        ResetPassword::createUrlUsing(function(User $u,string $token){
            return rtrim((string)config('app.url'),'/').route('password.reset',['token'=>$token,'email'=>$u->getEmailForPasswordReset()],false);
        });
        // Require encryption for SMTP STARTTLS and avoid hanging the request.
        config(['mail.mailers.smtp.require_tls'=>true,'mail.mailers.smtp.timeout'=>15]);
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::loginView(fn() => view('auth', ['mode'=>'login']));
        Fortify::registerView(fn() => view('auth', ['mode'=>'register']));
        Fortify::authenticateUsing(function (Request $request) {
            $user = $this->resolveLogin($request->input('email'));
            $password = $request->input('password');
            if (!is_string($password)) return null;
            // Keep Fortify's normal session and password verification flow.
            return $user && Hash::check($password, $user->password) ? $user : null;
        });

        RateLimiter::for('login', function(Request $request) {
            $value = $request->input('email');
            $identifier = is_string($value) ? Str::lower(trim($value)) : '';
            $user = $this->resolveLogin($value);
            $account = $user ? 'user:'.$user->getKey() : 'unknown:'.hash('sha256', $identifier);
            $ip = $request->ip();
            // The email and player name use the same per-account/IP bucket.
            return [
                Limit::perMinute(5)->by('pandoki-login:'.$account.'|'.$ip),
                Limit::perMinute(30)->by('pandoki-login-ip:'.$ip),
            ];
        });
    }
}
