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
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('competition_format', 32)->nullable();
            $table->timestamp('competition_registration_deadline')->nullable();
            $table->timestamp('competition_submission_deadline')->nullable();
            $table->text('competition_rules')->nullable();
            $table->text('competition_prize')->nullable();
            $table->text('competition_judging_criteria')->nullable();
            $table->boolean('competition_show_leaderboard')->default(false);
        });

        Schema::table('announcement_registrations', function (Blueprint $table) {
            $table->string('competition_submission_title', 160)->nullable();
            $table->string('competition_submission_url', 2048)->nullable();
            $table->text('competition_submission_description')->nullable();
            $table->timestamp('competition_submission_submitted_at')->nullable();
            $table->decimal('competition_score', 8, 2)->nullable();
            $table->unsignedInteger('competition_rank')->nullable();
            $table->text('competition_feedback')->nullable();
            $table->boolean('competition_public_consent')->default(false);
            $table->index(['announcement_id', 'competition_rank'], 'announcement_registration_competition_rank_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcement_registrations', function (Blueprint $table) {
            $table->dropIndex('announcement_registration_competition_rank_index');
            $table->dropColumn([
                'competition_submission_title',
                'competition_submission_url',
                'competition_submission_description',
                'competition_submission_submitted_at',
                'competition_score',
                'competition_rank',
                'competition_feedback',
                'competition_public_consent',
            ]);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn([
                'competition_format',
                'competition_registration_deadline',
                'competition_submission_deadline',
                'competition_rules',
                'competition_prize',
                'competition_judging_criteria',
                'competition_show_leaderboard',
            ]);
        });
    }
};
