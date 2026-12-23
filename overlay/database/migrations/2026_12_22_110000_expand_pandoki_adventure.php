<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('pandoki_presences',function(Blueprint $t){
   $t->string('region',24)->default('glade');
   $t->unsignedBigInteger('room_owner')->default(0);
   $t->unsignedBigInteger('move_ms')->default(0);
   $t->index(['region','room_owner','last_seen_at'],'pandoki_room_active_idx');
  });
  Schema::create('pandoki_adventures',function(Blueprint $t){
   $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
   $t->text('equipped')->nullable();$t->text('home')->nullable();
   $t->string('pet',24)->nullable();$t->unsignedInteger('pet_xp')->default(0);
   $t->timestamp('pet_fed_at')->nullable();$t->timestamp('pet_played_at')->nullable();
   $t->timestamp('muted_until')->nullable();$t->boolean('showcase')->default(false);
  });
  Schema::create('pandoki_items',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('item',32);$t->unique(['user_id','item']);});
  Schema::create('pandoki_visits',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('region',24);$t->date('day');$t->unique(['user_id','region','day']);});
  Schema::create('pandoki_rewards',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('reward',80);$t->timestamp('created_at');$t->unique(['user_id','reward']);});
  Schema::create('pandoki_games',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();$t->string('token',48);$t->string('game',24);$t->string('answer',24);$t->timestamp('issued_at');$t->boolean('consumed')->default(false);});
  Schema::create('pandoki_friendships',function(Blueprint $t){$t->id();$t->foreignId('low_id')->constrained('users')->cascadeOnDelete();$t->foreignId('high_id')->constrained('users')->cascadeOnDelete();$t->unsignedBigInteger('requester');$t->string('status',12);$t->timestamp('created_at');$t->unique(['low_id','high_id']);});
  Schema::create('pandoki_blocks',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();$t->unique(['user_id','blocked_id']);});
  Schema::create('pandoki_house_votes',function(Blueprint $t){$t->id();$t->foreignId('voter_id')->constrained('users')->cascadeOnDelete();$t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();$t->string('month',7);$t->unique(['voter_id','owner_id','month']);$t->index(['month','owner_id']);});
  Schema::create('pandoki_reports',function(Blueprint $t){$t->id();$t->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();$t->foreignId('target_id')->constrained('users')->cascadeOnDelete();$t->string('reason',32);$t->string('region',24);$t->string('status',16)->default('open');$t->timestamp('created_at');$t->timestamp('resolved_at')->nullable();$t->unsignedBigInteger('resolved_by')->nullable();$t->index(['status','created_at']);});
 }
 public function down(): void {
  foreach(['pandoki_reports','pandoki_house_votes','pandoki_blocks','pandoki_friendships','pandoki_games','pandoki_rewards','pandoki_visits','pandoki_items','pandoki_adventures'] as $table)Schema::dropIfExists($table);
  Schema::table('pandoki_presences',function(Blueprint $t){$t->dropIndex('pandoki_room_active_idx');$t->dropColumn(['region','room_owner','move_ms']);});
 }
};
