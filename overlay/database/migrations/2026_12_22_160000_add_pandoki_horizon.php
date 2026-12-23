<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up():void {
        Schema::create('pandoki_settings',function(Blueprint $t){$t->unsignedTinyInteger('id')->primary();$t->boolean('beta_required')->default(false);$t->string('beta_hash')->nullable();$t->unsignedBigInteger('updated_by')->nullable();$t->timestamp('updated_at')->nullable();});
        DB::table('pandoki_settings')->insert(['id'=>1,'beta_required'=>false]);
        Schema::create('pandoki_settings_audit',function(Blueprint $t){$t->id();$t->unsignedBigInteger('actor_id');$t->boolean('beta_required');$t->boolean('code_rotated');$t->timestamp('created_at');});
        Schema::create('pandoki_horizon',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();$t->text('data');});
        Schema::create('pandoki_garden',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->unsignedTinyInteger('plot');$t->string('crop',24);$t->timestamp('ready_at');$t->unique(['user_id','plot']);});
        Schema::create('pandoki_events',function(Blueprint $t){$t->id();$t->unsignedBigInteger('actor_id');$t->string('kind',24);$t->string('region',24);$t->timestamp('created_at');$t->timestamp('ends_at');$t->timestamp('cancelled_at')->nullable();$t->unsignedBigInteger('cancelled_by')->nullable();$t->index(['ends_at','cancelled_at']);});
        Schema::create('pandoki_coop',function(Blueprint $t){$t->id();$t->foreignId('low_id')->constrained('users')->cascadeOnDelete();$t->foreignId('high_id')->constrained('users')->cascadeOnDelete();$t->unsignedBigInteger('inviter');$t->string('week',10);$t->string('status',12);$t->unsignedTinyInteger('turn')->default(0);$t->unsignedTinyInteger('symbol')->default(0);$t->unsignedTinyInteger('correct')->default(0);$t->timestamp('created_at');$t->unique(['low_id','high_id','week']);});
        Schema::create('pandoki_tickets',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->string('category',24);$t->string('body',500);$t->string('status',16)->default('open');$t->string('reply',500)->nullable();$t->unsignedBigInteger('resolved_by')->nullable();$t->timestamp('created_at');$t->timestamp('resolved_at')->nullable();$t->index(['status','created_at']);});
    }
    public function down():void {foreach(['pandoki_tickets','pandoki_coop','pandoki_events','pandoki_garden','pandoki_horizon','pandoki_settings_audit','pandoki_settings'] as $name)Schema::dropIfExists($name);}
};
