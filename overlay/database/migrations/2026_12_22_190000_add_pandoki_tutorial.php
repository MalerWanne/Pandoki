<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up():void {
        Schema::table('player_profiles',function(Blueprint $t){
            // Null deliberately preserves all existing players and their story progress.
            $t->unsignedTinyInteger('tutorial_step')->nullable();
            $t->timestamp('tutorial_completed_at')->nullable();
        });
    }
    public function down():void {
        Schema::table('player_profiles',function(Blueprint $t){$t->dropColumn(['tutorial_step','tutorial_completed_at']);});
    }
};
