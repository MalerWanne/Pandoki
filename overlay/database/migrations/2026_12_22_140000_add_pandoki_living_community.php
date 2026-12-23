<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('pandoki_life',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();$t->text('data');});
        Schema::create('pandoki_contributions',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->date('day');$t->string('activity',80);$t->string('team',32)->nullable();$t->unique(['user_id','day','activity']);$t->index(['day','team']);});
        Schema::create('pandoki_trade_offers',function(Blueprint $t){$t->id();$t->foreignId('seller_id')->constrained('users')->cascadeOnDelete();$t->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();$t->string('resource',32);$t->unsignedInteger('amount');$t->unsignedInteger('price');$t->string('status',20)->default('open')->index();$t->timestamps();});
        Schema::create('pandoki_club_memberships',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();$t->string('plan',32);$t->string('status',20);$t->boolean('lifetime')->default(false);$t->timestamp('expires_at')->nullable();$t->string('source',20);$t->string('customer_id')->nullable();$t->string('subscription_id')->nullable()->unique();$t->string('payment_intent')->nullable()->unique();$t->timestamps();});
        Schema::create('pandoki_club_orders',function(Blueprint $t){$t->uuid('id')->primary();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->string('plan',32);$t->unsignedInteger('amount');$t->string('status',20)->default('pending');$t->string('session_id')->nullable()->unique();$t->text('session_url')->nullable();$t->timestamps();});
        Schema::create('pandoki_club_events',function(Blueprint $t){$t->string('id')->primary();$t->timestamp('created_at');});
    }
    public function down(): void {
        foreach(['pandoki_club_events','pandoki_club_orders','pandoki_club_memberships','pandoki_trade_offers','pandoki_contributions','pandoki_life'] as $table)Schema::dropIfExists($table);
    }
};
