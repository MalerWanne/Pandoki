<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('pandoki_story_progress',function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('quest_key',48);
            $t->unsignedSmallInteger('step')->default(0);
            $t->timestamp('accepted_at');
            $t->timestamp('completed_at')->nullable();
            $t->unique(['user_id','quest_key']);
        });
        Schema::table('pandoki_games',function(Blueprint $t){$t->text('round_data')->nullable();});
    }
    public function down(): void {
        Schema::table('pandoki_games',function(Blueprint $t){$t->dropColumn('round_data');});
        Schema::dropIfExists('pandoki_story_progress');
    }
};
