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
        Schema::table('portfolio_analytics_events', function (Blueprint $table) {
            $table->foreignUuid('user_id')->nullable()->after('visitor_id')->constrained()->nullOnDelete();
            $table->string('platform', 32)->nullable();
            $table->string('device_type', 24)->nullable();
            $table->string('traffic_source', 24)->nullable();
            $table->string('social_network', 32)->nullable();
            $table->string('referrer_host', 255)->nullable();
            $table->string('route_name', 120)->nullable();
            $table->string('http_method', 10)->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->char('account_hash', 64)->nullable();
            $table->string('action_name', 80)->nullable();

            $table->index(['platform', 'created_at']);
            $table->index(['device_type', 'created_at']);
            $table->index(['traffic_source', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portfolio_analytics_events', function (Blueprint $table) {
            $table->dropIndex('portfolio_analytics_events_platform_created_at_index');
            $table->dropIndex('portfolio_analytics_events_device_type_created_at_index');
            $table->dropIndex('portfolio_analytics_events_traffic_source_created_at_index');
            $table->dropIndex('portfolio_analytics_events_user_id_created_at_index');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'platform',
                'device_type',
                'traffic_source',
                'social_network',
                'referrer_host',
                'route_name',
                'http_method',
                'status_code',
                'account_hash',
                'action_name',
            ]);
        });
    }
};
