<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::table('pandoki_presences',function(Blueprint $t){
            $t->string('home_room',24)->default('hall');
            $t->boolean('spectating')->default(false);
            $t->index(['region','room_owner','home_room','spectating'],'pandoki_room_lookup');
        });
        Schema::create('pandoki_next_data',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();$t->longText('data');});
        Schema::create('pandoki_next_gifts',function(Blueprint $t){
            $t->id();$t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();$t->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $t->string('resource',32);$t->unsignedInteger('amount');$t->date('day');$t->timestamp('created_at');$t->index(['sender_id','day']);$t->index(['receiver_id','created_at']);
        });
        Schema::create('pandoki_next_friendship',function(Blueprint $t){
            $t->foreignId('low_id')->constrained('users')->cascadeOnDelete();$t->foreignId('high_id')->constrained('users')->cascadeOnDelete();$t->unsignedInteger('points')->default(0);$t->primary(['low_id','high_id']);
        });
        Schema::create('pandoki_next_showcases',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('kind',16);$t->string('week',10);$t->text('snapshot');$t->timestamp('created_at');$t->unique(['user_id','kind','week']);
        });
        Schema::create('pandoki_next_votes',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('showcase_id')->constrained('pandoki_next_showcases')->cascadeOnDelete();$t->date('day');$t->timestamp('created_at');$t->unique(['user_id','showcase_id']);$t->index(['user_id','day']);
        });
        Schema::create('pandoki_next_announcements',function(Blueprint $t){
            $t->id();$t->foreignId('actor_id')->constrained('users')->cascadeOnDelete();$t->string('kind',32);$t->timestamp('created_at');$t->timestamp('ends_at')->index();
        });
        Schema::create('pandoki_next_sanctions',function(Blueprint $t){
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();$t->timestamp('until')->index();$t->foreignId('actor_id')->constrained('users')->cascadeOnDelete();$t->string('reason',32);$t->timestamp('created_at');
        });
    }
    public function down():void {
        foreach(['pandoki_next_sanctions','pandoki_next_announcements','pandoki_next_votes','pandoki_next_showcases','pandoki_next_friendship','pandoki_next_gifts','pandoki_next_data'] as $table)Schema::dropIfExists($table);
        Schema::table('pandoki_presences',function(Blueprint $t){$t->dropIndex('pandoki_room_lookup');$t->dropColumn(['home_room','spectating']);});
    }
};
