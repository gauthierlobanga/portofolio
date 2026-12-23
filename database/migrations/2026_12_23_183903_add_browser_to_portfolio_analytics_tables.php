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
            $table->string('browser', 24)->nullable()->after('device_type');
            $table->index(['browser', 'created_at']);
        });

        Schema::table('portfolio_analytics_presences', function (Blueprint $table) {
            $table->string('browser', 24)->default('other')->after('device_type');
            $table->index(['last_seen_at', 'browser']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portfolio_analytics_presences', function (Blueprint $table) {
            $table->dropIndex('portfolio_analytics_presences_last_seen_at_browser_index');
            $table->dropColumn('browser');
        });

        Schema::table('portfolio_analytics_events', function (Blueprint $table) {
            $table->dropIndex('portfolio_analytics_events_browser_created_at_index');
            $table->dropColumn('browser');
        });
    }
};
