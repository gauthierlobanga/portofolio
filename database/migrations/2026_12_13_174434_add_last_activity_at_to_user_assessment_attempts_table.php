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
        Schema::table('user_assessment_attempts', function (Blueprint $table): void {
            $table->timestamp('last_activity_at')->nullable()->after('started_at')->index();
        });

        DB::table('user_assessment_attempts')
            ->whereNull('last_activity_at')
            ->update(['last_activity_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_assessment_attempts', function (Blueprint $table): void {
            $table->dropIndex(['last_activity_at']);
            $table->dropColumn('last_activity_at');
        });
    }
};
