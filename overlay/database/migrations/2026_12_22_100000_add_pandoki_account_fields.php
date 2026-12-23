<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (DB::table('users')->exists()) throw new RuntimeException('Bestandskonten erfordern eine separate Migration.');
        Schema::table('users', function(Blueprint $table) {
            $table->string('username_key',255)->unique();
            $table->string('role',32)->default('player')->index();
            $table->boolean('is_beta_tester')->default(false);
            $table->boolean('is_premium')->default(false);
        });
    }
    public function down(): void {
        Schema::table('users', function(Blueprint $table) {
            $table->dropUnique(['username_key']); $table->dropIndex(['role']);
            $table->dropColumn(['username_key','role','is_beta_tester','is_premium']);
        });
    }
};
