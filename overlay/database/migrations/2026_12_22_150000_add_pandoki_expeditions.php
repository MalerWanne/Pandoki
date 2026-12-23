<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up():void {
        Schema::create('pandoki_explored_objects',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->string('object_key',48);$t->timestamp('created_at');$t->unique(['user_id','object_key']);});
        Schema::create('pandoki_doki_collection',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->string('pet_key',32);$t->unsignedInteger('xp')->default(0);$t->timestamp('fed_at')->nullable();$t->timestamp('played_at')->nullable();$t->timestamps();$t->unique(['user_id','pet_key']);});
        Schema::create('pandoki_postcards',function(Blueprint $t){$t->id();$t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();$t->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();$t->string('kind',32);$t->string('frame',32);$t->date('day');$t->timestamp('created_at');$t->timestamp('read_at')->nullable();$t->unique(['sender_id','recipient_id','day']);$t->index(['recipient_id','created_at']);});
        Schema::create('pandoki_admin_edits',function(Blueprint $t){$t->id();$t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();$t->foreignId('subject_id')->nullable()->constrained('users')->nullOnDelete();$t->string('reason',160);$t->text('before');$t->text('after');$t->timestamp('created_at');$t->index(['subject_id','created_at']);});
    }
    public function down():void {
        foreach(['pandoki_admin_edits','pandoki_postcards','pandoki_doki_collection','pandoki_explored_objects'] as $name)Schema::dropIfExists($name);
    }
};
