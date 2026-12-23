<?php
use App\Http\Controllers\AdminController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\WorldController;
use App\Http\Middleware\SecureTransport;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::middleware(['guest',SecureTransport::class])->group(function(){
    Route::get('/forgot-password',[\App\Http\Controllers\PandokiPasswordController::class,'request'])->name('password.request');
    Route::post('/forgot-password',[\App\Http\Controllers\PandokiPasswordController::class,'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}',[\App\Http\Controllers\PandokiPasswordController::class,'form'])->where('token','[A-Za-z0-9]{32,128}')->name('password.reset');
    Route::post('/reset-password',[\App\Http\Controllers\PandokiPasswordController::class,'reset'])->middleware('throttle:10,1')->name('password.update');
});
Route::middleware(['auth', SecureTransport::class])->group(function() {
    Route::get('/dashboard',[GameController::class,'dashboard'])->name('dashboard');
    Route::get('/character',[GameController::class,'character'])->name('character');
    Route::post('/character',[GameController::class,'choose'])->name('character.choose')->middleware('throttle:10,1');
    Route::get('/world',[GameController::class,'world'])->name('world');
    Route::prefix('world')->middleware('throttle:world')->group(function() {
        Route::post('/state',[WorldController::class,'state'])->name('world.state');
        Route::post('/move',[WorldController::class,'move'])->name('world.move');
        Route::post('/emote',[WorldController::class,'emote'])->name('world.emote');
        Route::post('/claim',[WorldController::class,'claim'])->name('world.claim');
    });
    Route::get('/admin',[AdminController::class,'index'])->name('admin')->middleware('can:manage-pandoki');
});

require __DIR__.'/pandoki_portal.php';
