<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('announcement_registrations', function (Blueprint $table) {
            $table->string('reminder_channel', 16)->nullable()->after('reminders_opt_in');
        });

        DB::table('announcement_registrations')
            ->where('reminders_opt_in', true)
            ->whereNull('reminder_channel')
            ->update(['reminder_channel' => 'email']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcement_registrations', function (Blueprint $table) {
            $table->dropColumn('reminder_channel');
        });
    }
};
