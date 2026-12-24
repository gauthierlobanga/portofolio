<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('reward_points_balance')->default(0)->after('trainer_calendar_settings');
            $table->unsignedInteger('reward_points_lifetime')->default(0)->after('reward_points_balance');
            $table->unsignedInteger('learning_streak_days')->default(0)->after('reward_points_lifetime');
            $table->unsignedInteger('longest_streak_days')->default(0)->after('learning_streak_days');
            $table->date('last_learning_activity_date')->nullable()->after('longest_streak_days');
            $table->string('reward_tier', 24)->default('bronze')->after('last_learning_activity_date');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'reward_points_balance',
                'reward_points_lifetime',
                'learning_streak_days',
                'longest_streak_days',
                'last_learning_activity_date',
                'reward_tier',
            ]);
        });
    }
};
