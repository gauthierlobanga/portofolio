<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('portfolio_analytics_presences', function (Blueprint $table) {
            $table->char('visitor_id', 64)->primary();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->char('account_hash', 64)->nullable();
            $table->string('platform', 32);
            $table->string('device_type', 24);
            $table->string('traffic_source', 24);
            $table->string('social_network', 32)->nullable();
            $table->string('referrer_host', 255)->nullable();
            $table->string('route_name', 120)->nullable();
            $table->timestamp('last_seen_at');
            $table->timestamps();

            $table->index(['account_hash', 'last_seen_at']);
            $table->index(['user_id', 'last_seen_at']);
            $table->index(['last_seen_at', 'platform']);
            $table->index(['last_seen_at', 'device_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolio_analytics_presences');
    }
};
