<?php
namespace App\Providers;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        if (app()->isProduction()) URL::forceScheme('https');
        Gate::define('moderate-pandoki', fn(User $user): bool => \App\Support\PandokiRanks::canModerate($user));
        Gate::define('manage-pandoki', fn(User $user): bool => in_array($user->role, ['founder','administrator'], true));
        RateLimiter::for('pandoki-chat', fn(Request $request) => Limit::perMinute(15)->by((string)($request->user()?->id ?? $request->ip())));
        RateLimiter::for('pandoki-chat-report', fn(Request $request) => Limit::perMinute(10)->by((string)($request->user()?->id ?? $request->ip())));
        RateLimiter::for('pandoki-moderation', fn(Request $request) => Limit::perMinute(30)->by((string)($request->user()?->id ?? $request->ip())));
        RateLimiter::for('world', fn(Request $request) => Limit::perMinute(240)->by((string)($request->user()?->id ?? $request->ip())));
    }
}
