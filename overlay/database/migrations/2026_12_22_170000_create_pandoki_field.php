<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('pandoki_field_runs',function(Blueprint $t){
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->uuid('token');$t->string('station',32);$t->unsignedInteger('turn')->default(0);
            $t->unsignedInteger('mask')->default(0);$t->text('sequence');
            $t->unsignedBigInteger('ready_at');$t->unsignedBigInteger('expires_at');
        });
        Schema::create('pandoki_field_badges',function(Blueprint $t){
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('station',32);
            $t->timestamp('created_at');$t->primary(['user_id','station']);
        });
        Schema::create('pandoki_field_shared',function(Blueprint $t){
            $t->string('station',32)->primary();$t->unsignedBigInteger('active_until')->default(0);
        });
    }
    public function down():void {
        Schema::dropIfExists('pandoki_field_shared');Schema::dropIfExists('pandoki_field_badges');Schema::dropIfExists('pandoki_field_runs');
    }
};
