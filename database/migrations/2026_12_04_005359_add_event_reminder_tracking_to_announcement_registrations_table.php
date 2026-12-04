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
        Schema::table('announcement_registrations', function (Blueprint $table) {
            $table->timestamp('event_reminder_sent_at')->nullable()->after('reminders_opt_in');
            $table->index(
                ['reminders_opt_in', 'event_reminder_sent_at', 'payment_status'],
                'announcement_registrations_event_reminders_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcement_registrations', function (Blueprint $table) {
            $table->dropIndex('announcement_registrations_event_reminders_index');
            $table->dropColumn('event_reminder_sent_at');
        });
    }
};
