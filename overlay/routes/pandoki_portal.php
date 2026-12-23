<?php
use App\Http\Middleware\SecureTransport;
use App\Http\Controllers\WorldController;
use App\Http\Controllers\PandokiModerationController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/worlds', function () {
    $active=DB::table('pandoki_presences')->where('region','!=','tutorial')->where('last_seen_at','>=',now()->subSeconds(18))->count();
    return view('worlds',compact('active'));
})->middleware(['auth', SecureTransport::class])->name('worlds');

Route::post('/world/action',[WorldController::class,'action'])->middleware(['auth',SecureTransport::class,'throttle:world','throttle:60,1'])->name('world.action');
Route::post('/world/chat',[WorldController::class,'chat'])->middleware(['auth',SecureTransport::class,'throttle:pandoki-chat'])->name('world.chat');
Route::post('/world/chat/report',[WorldController::class,'reportChat'])->middleware(['auth',SecureTransport::class,'throttle:pandoki-chat-report'])->name('world.chat.report');

Route::middleware(['auth',SecureTransport::class,'can:moderate-pandoki'])->prefix('admin')->group(function(){
    Route::get('/reports',[PandokiModerationController::class,'index'])->name('pandoki.reports');
    Route::middleware('throttle:pandoki-moderation')->group(function(){
        Route::post('/reports/{report}',[PandokiModerationController::class,'resolve'])->name('pandoki.reports.resolve');
        Route::post('/chat-reports/{report}',[PandokiModerationController::class,'resolveChat'])->name('pandoki.chat.reports.resolve');
        Route::post('/chat/{message}/hide',[PandokiModerationController::class,'hideChat'])->name('pandoki.chat.hide');
        Route::post('/players/{target}/moderate',[PandokiModerationController::class,'playerAction'])->name('pandoki.players.moderate');
        Route::post('/credits',[PandokiModerationController::class,'credits'])->name('pandoki.credits');
    });
});

Route::middleware(['auth',SecureTransport::class])->group(function(){
    Route::get('/club',[\App\Http\Controllers\ClubBillingController::class,'index'])->name('pandoki.club');
    Route::post('/club/checkout',[\App\Http\Controllers\ClubBillingController::class,'checkout'])->middleware('throttle:5,1')->name('pandoki.club.checkout');
    Route::post('/club/portal',[\App\Http\Controllers\ClubBillingController::class,'portal'])->middleware('throttle:5,1')->name('pandoki.club.portal');
});
// The payment-provider webhook authenticates via Stripe's signed payload, not a browser session.
Route::post('/club/webhook',[\App\Http\Controllers\ClubBillingController::class,'webhook'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class])
    ->name('pandoki.club.webhook');

// Separate player editor, strict hierarchy and audit log. GMs retain the moderation panel only.
Route::middleware(['auth',SecureTransport::class,'can:manage-pandoki'])->prefix('admin')->group(function(){
    Route::get('/players',[\App\Http\Controllers\PandokiPlayerAdminController::class,'index'])->name('pandoki.players.index');
    Route::get('/players/{player}/edit',[\App\Http\Controllers\PandokiPlayerAdminController::class,'edit'])->name('pandoki.players.edit');
    Route::post('/players/{player}/edit',[\App\Http\Controllers\PandokiPlayerAdminController::class,'update'])->middleware('throttle:15,1')->name('pandoki.players.update');
});

Route::middleware(['auth',SecureTransport::class,'can:manage-pandoki'])->prefix('admin')->group(function(){
    Route::get('/settings',[\App\Http\Controllers\PandokiSettingsController::class,'index'])->name('pandoki.settings');
    Route::post('/settings',[\App\Http\Controllers\PandokiSettingsController::class,'update'])->middleware('throttle:10,1')->name('pandoki.settings.update');
});

Route::middleware(['auth',SecureTransport::class,'can:moderate-pandoki'])->prefix('admin/team')->group(function(){
    Route::get('/live',[\App\Http\Controllers\PandokiTeamHorizonController::class,'index'])->name('pandoki.team.live');
    Route::middleware('throttle:pandoki-moderation')->group(function(){
        Route::post('/events',[\App\Http\Controllers\PandokiTeamHorizonController::class,'event'])->name('pandoki.team.event');
        Route::post('/events/{event}/stop',[\App\Http\Controllers\PandokiTeamHorizonController::class,'stop'])->name('pandoki.team.stop');
        Route::post('/tickets/{ticket}',[\App\Http\Controllers\PandokiTeamHorizonController::class,'ticket'])->name('pandoki.team.ticket');
        Route::post('/player/{target}',[\App\Http\Controllers\PandokiTeamHorizonController::class,'player'])->name('pandoki.team.player');
    });
});

Route::middleware(['auth',SecureTransport::class,'can:moderate-pandoki'])->prefix('admin/team')->group(function(){
    Route::get('/tools',[\App\Http\Controllers\PandokiNextAdminController::class,'index'])->name('pandoki.team.tools');
    Route::post('/tools/announce',[\App\Http\Controllers\PandokiNextAdminController::class,'announce'])->middleware('throttle:pandoki-moderation')->name('pandoki.team.announce');
    Route::post('/tools/{target}',[\App\Http\Controllers\PandokiNextAdminController::class,'action'])->middleware('throttle:pandoki-moderation')->name('pandoki.team.tools.action');
});
