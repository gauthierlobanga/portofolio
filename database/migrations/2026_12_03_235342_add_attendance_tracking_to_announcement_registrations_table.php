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
            $table->string('attendance_status', 24)->default('registered')->after('payment_status');
            $table->timestamp('attendance_marked_at')->nullable()->after('paid_at');
            $table->foreignUuid('attendance_marked_by')->nullable()->after('attendance_marked_at')->constrained('users')->nullOnDelete();
            $table->index(['announcement_id', 'attendance_status'], 'announcement_registrations_event_attendance_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcement_registrations', function (Blueprint $table) {
            $table->dropForeign(['attendance_marked_by']);
            $table->dropIndex('announcement_registrations_event_attendance_index');
            $table->dropColumn(['attendance_status', 'attendance_marked_at', 'attendance_marked_by']);
        });
    }
};
