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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('campus_verification_proof_path')->nullable();
            $table->text('campus_rejection_reason')->nullable();
            $table->foreignUuid('campus_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('campus_show_in_directory')->default(false);
            $table->boolean('campus_share_progress')->default(false);
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->foreignUuid('competition_season_id')->nullable()->constrained('competition_seasons')->nullOnDelete();
            $table->foreignUuid('competition_assessment_id')->nullable()->constrained('assessments')->nullOnDelete();
            $table->json('competition_rubric')->nullable();
            $table->unsignedSmallInteger('competition_question_count')->default(5);
            $table->unsignedSmallInteger('competition_duration_minutes')->default(30);
            $table->unsignedSmallInteger('competition_max_participants')->nullable();
            $table->unsignedTinyInteger('competition_max_laureates')->default(3);
            $table->unsignedTinyInteger('competition_finalist_places')->default(5);
            $table->unsignedTinyInteger('competition_finalist_discount_percent')->default(0);
            $table->unsignedTinyInteger('competition_reward_sessions')->default(4);
            $table->timestamp('competition_results_published_at')->nullable();
            $table->timestamp('competition_reward_claim_deadline')->nullable();
            $table->index(['competition_season_id', 'event_type', 'is_active']);
        });

        Schema::table('announcement_registrations', function (Blueprint $table): void {
            $table->foreignUuid('competition_reward_coupon_id')->nullable()->constrained('payment_coupons')->nullOnDelete();
            $table->longText('competition_submission_source')->nullable();
            $table->string('competition_pseudonym', 32)->nullable();
            $table->decimal('competition_similarity_percent', 5, 2)->nullable();
            $table->json('competition_score_breakdown')->nullable();
            $table->string('competition_correction_status', 24)->default('pending')->index();
        });

        Schema::table('user_assessment_attempts', function (Blueprint $table): void {
            $table->json('question_order')->nullable();
            $table->foreignUuid('competition_announcement_id')->nullable()->constrained('announcements')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_assessment_attempts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('competition_announcement_id');
            $table->dropColumn('question_order');
        });

        Schema::table('announcement_registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('competition_reward_coupon_id');
            $table->dropIndex(['competition_correction_status']);
            $table->dropColumn([
                'competition_submission_source',
                'competition_pseudonym',
                'competition_similarity_percent',
                'competition_score_breakdown',
                'competition_correction_status',
            ]);
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->dropIndex(['competition_season_id', 'event_type', 'is_active']);
            $table->dropConstrainedForeignId('competition_season_id');
            $table->dropConstrainedForeignId('competition_assessment_id');
            $table->dropColumn([
                'competition_rubric',
                'competition_question_count',
                'competition_duration_minutes',
                'competition_max_participants',
                'competition_max_laureates',
                'competition_finalist_places',
                'competition_finalist_discount_percent',
                'competition_reward_sessions',
                'competition_results_published_at',
                'competition_reward_claim_deadline',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campus_verified_by');
            $table->dropColumn([
                'campus_verification_proof_path',
                'campus_rejection_reason',
                'campus_show_in_directory',
                'campus_share_progress',
            ]);
        });
    }
};
