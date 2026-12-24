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
        Schema::table('campus_group_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('campus_group_messages', 'poll_mode')) {
                $table->string('poll_mode', 16)->default('single')->after('poll_allows_multiple');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_required')) {
                $table->boolean('poll_required')->default(false)->after('poll_mode');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_anonymous')) {
                $table->boolean('poll_anonymous')->default(false)->after('poll_required');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_quorum')) {
                $table->unsignedSmallInteger('poll_quorum')->nullable()->after('poll_anonymous');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_results_visible_after_close')) {
                $table->boolean('poll_results_visible_after_close')->default(false)->after('poll_quorum');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_option_metadata')) {
                $table->json('poll_option_metadata')->nullable()->after('poll_options');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_meeting_url')) {
                $table->string('event_meeting_url')->nullable()->after('event_location');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_capacity')) {
                $table->unsignedSmallInteger('event_capacity')->nullable()->after('event_meeting_url');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_waitlist')) {
                $table->boolean('event_waitlist')->default(false)->after('event_capacity');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_reminder_at')) {
                $table->timestamp('event_reminder_at')->nullable()->after('event_waitlist');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $columns = [
                'poll_mode',
                'poll_required',
                'poll_anonymous',
                'poll_quorum',
                'poll_results_visible_after_close',
                'poll_option_metadata',
                'event_meeting_url',
                'event_capacity',
                'event_waitlist',
                'event_reminder_at',
            ];
            $existing = array_values(array_filter(
                $columns,
                fn (string $column): bool => Schema::hasColumn('campus_group_messages', $column),
            ));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
