<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('player_profiles', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('avatar_style',32)->default('classic');
            $t->unsignedSmallInteger('level')->default(1); $t->unsignedBigInteger('experience')->default(0);
            $t->unsignedBigInteger('coins')->default(0);
            $t->timestamp('avatar_created_at')->nullable(); $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
        Schema::create('pandoki_presences', function(Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('x')->default(480); $t->unsignedSmallInteger('y')->default(440);
            $t->string('emote',20)->nullable(); $t->timestamp('emote_until')->nullable();
            $t->timestamp('last_seen_at')->index();
        });
        Schema::create('pandoki_claims', function(Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('landmark',32); $t->unsignedSmallInteger('coins'); $t->timestamp('created_at');
            $t->unique(['user_id','landmark']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('pandoki_claims'); Schema::dropIfExists('pandoki_presences'); Schema::dropIfExists('player_profiles');
    }
};
