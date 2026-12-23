<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('pandoki_chat_messages', function(Blueprint $t){
            $t->id();
            $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $t->string('region',32);
            $t->unsignedBigInteger('room_owner')->default(0);
            $t->string('body',160);
            $t->string('kind',16);
            $t->timestamp('created_at');
            $t->timestamp('hidden_at')->nullable();
            $t->unsignedBigInteger('hidden_by')->nullable();
            $t->index(['region','room_owner','created_at'],'pchat_room_time_idx');
            $t->index(['sender_id','created_at'],'pchat_sender_time_idx');
        });
        Schema::create('pandoki_chat_reports',function(Blueprint $t){
            $t->id();$t->foreignId('message_id')->constrained('pandoki_chat_messages')->cascadeOnDelete();
            $t->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $t->string('reason',32);$t->string('status',20)->default('open');
            $t->timestamp('created_at');$t->timestamp('resolved_at')->nullable();$t->unsignedBigInteger('resolved_by')->nullable();
            $t->unique(['message_id','reporter_id'],'pchat_report_unique');
            $t->index(['status','created_at'],'pchat_report_status_idx');
        });
        Schema::create('pandoki_moderation_actions',function(Blueprint $t){
            $t->id();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('subject_id')->constrained('users')->restrictOnDelete();
            $t->unsignedBigInteger('message_id')->nullable();$t->string('kind',32);
            $t->string('reason',64);$t->unsignedInteger('amount')->nullable();
            $t->string('request_key',36)->nullable()->unique();$t->timestamp('created_at');
            $t->index(['actor_id','kind','created_at'],'pmod_actor_kind_time_idx');
        });
    }
    public function down(): void {
        Schema::dropIfExists('pandoki_moderation_actions');
        Schema::dropIfExists('pandoki_chat_reports');
        Schema::dropIfExists('pandoki_chat_messages');
    }
};
