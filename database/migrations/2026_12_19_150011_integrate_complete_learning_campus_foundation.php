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
        foreach ([
            'platform_user_consents',
            'platform_audit_logs',
            'platform_ai_requests',
            'payment_transactions',
            'career_opportunity_applications',
            'career_opportunities',
            'learning_credentials',
            'learner_portfolio_entries',
            'learner_portfolios',
            'learning_question_bank_items',
            'learning_question_banks',
            'campus_meeting_tasks',
            'campus_meeting_minutes',
            'trainer_availabilities',
            'campus_academic_attendance',
            'campus_academic_sessions',
            'campus_cohort_members',
            'campus_cohorts',
            'formation_lesson_bookmarks',
            'formation_lesson_progress',
            'formation_lessons',
            'formation_chapters',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('formation_chapters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('formation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('formation_module_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['formation_id', 'sort_order'], 'formation_chapter_formation_sort_index');
        });

        Schema::create('formation_lessons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('formation_chapter_id')->constrained('formation_chapters')->cascadeOnDelete();
            $table->foreignUuid('formation_module_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 220);
            $table->text('summary')->nullable();
            $table->longText('content')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('transcript_path')->nullable();
            $table->string('subtitle_path')->nullable();
            $table->json('download_urls')->nullable();
            $table->boolean('is_preview')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['formation_chapter_id', 'slug'], 'formation_lesson_chapter_slug_unique');
            $table->index(['formation_chapter_id', 'sort_order'], 'formation_lesson_chapter_sort_index');
        });

        Schema::create('formation_lesson_progress', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('formation_lesson_id')->constrained('formation_lessons')->cascadeOnDelete();
            $table->unsignedInteger('position_seconds')->default(0);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->decimal('completion_percent', 5, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'formation_lesson_id'], 'lesson_progress_user_lesson_unique');
            $table->index(['formation_lesson_id', 'completed_at'], 'lesson_progress_lesson_completed_index');
        });

        Schema::create('formation_lesson_bookmarks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('formation_lesson_id')->constrained('formation_lessons')->cascadeOnDelete();
            $table->unsignedInteger('position_seconds')->nullable();
            $table->string('label', 120)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'formation_lesson_id', 'position_seconds'], 'lesson_bookmark_unique');
        });

        Schema::create('campus_cohorts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_group_id')->nullable()->constrained('campus_groups')->nullOnDelete();
            $table->string('name', 180);
            $table->string('academic_year', 40);
            $table->string('semester', 40)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['academic_year', 'status'], 'cohort_academic_status_index');
        });

        Schema::create('campus_cohort_members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_cohort_id')->constrained('campus_cohorts')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 24)->default('learner');
            $table->string('status', 24)->default('active');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['campus_cohort_id', 'user_id'], 'cohort_member_cohort_user_unique');
        });

        Schema::create('campus_academic_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_cohort_id')->nullable()->constrained('campus_cohorts')->cascadeOnDelete();
            $table->foreignUuid('campus_group_id')->nullable()->constrained('campus_groups')->cascadeOnDelete();
            $table->foreignUuid('formation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('type', 24)->default('class');
            $table->string('modality', 20)->default('in_person');
            $table->string('location')->nullable();
            $table->string('meeting_url')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('attendance_locked_at')->nullable();
            $table->timestamps();
            $table->index(['campus_cohort_id', 'starts_at'], 'academic_session_cohort_start_index');
            $table->index(['trainer_id', 'starts_at'], 'academic_session_trainer_start_index');
        });

        Schema::create('campus_academic_attendance', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_academic_session_id')->constrained('campus_academic_sessions')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24)->default('registered');
            $table->timestamp('checked_in_at')->nullable();
            $table->string('checkin_method', 24)->nullable();
            $table->text('justification')->nullable();
            $table->timestamp('justified_at')->nullable();
            $table->timestamps();
            $table->unique(['campus_academic_session_id', 'user_id'], 'session_attendance_session_user_unique');
        });

        Schema::create('trainer_availabilities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('trainer_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('modality', 20)->default('online');
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->index(['trainer_id', 'starts_at', 'ends_at'], 'trainer_availability_range_index');
        });

        Schema::create('campus_meeting_minutes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_meeting_id')->constrained('campus_meetings')->cascadeOnDelete();
            $table->foreignUuid('author_id')->constrained('users')->cascadeOnDelete();
            $table->longText('summary');
            $table->json('decisions')->nullable();
            $table->json('next_steps')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->unique(['campus_meeting_id'], 'meeting_minutes_meeting_unique');
        });

        Schema::create('campus_meeting_tasks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_meeting_id')->constrained('campus_meetings')->cascadeOnDelete();
            $table->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->string('status', 24)->default('open');
            $table->timestamps();
            $table->index(['assigned_to', 'status', 'due_at'], 'meeting_task_owner_status_due_index');
        });

        Schema::create('learning_question_banks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('formation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('formation_module_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('learning_question_bank_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('learning_question_bank_id')->constrained('learning_question_banks')->cascadeOnDelete();
            $table->foreignUuid('assessment_question_id')->nullable()->constrained('assessment_questions')->nullOnDelete();
            $table->string('skill', 120)->nullable();
            $table->string('difficulty', 24)->default('medium');
            $table->unsignedInteger('weight')->default(1);
            $table->timestamps();
            $table->index(['learning_question_bank_id', 'skill', 'difficulty'], 'qbank_item_bank_skill_difficulty_index');
        });

        Schema::create('learner_portfolios', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 220)->unique();
            $table->text('headline')->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('career_ready')->default(false);
            $table->timestamp('career_ready_at')->nullable();
            $table->timestamps();
        });

        Schema::create('learner_portfolio_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('learner_portfolio_id')->constrained('learner_portfolios')->cascadeOnDelete();
            $table->string('entry_type', 24);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('url')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['learner_portfolio_id', 'entry_type'], 'portfolio_entry_owner_type_index');
        });

        Schema::create('learning_credentials', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('formation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('formation_certificate_id')->nullable()->constrained('formation_certificates')->nullOnDelete();
            $table->string('credential_number', 80)->unique();
            $table->string('title', 180);
            $table->json('skills')->nullable();
            $table->json('criteria')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'issued_at'], 'learning_credential_user_issued_index');
        });

        Schema::create('career_opportunities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->string('company', 180);
            $table->string('type', 32);
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('apply_url')->nullable();
            $table->json('required_skills')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'published_at', 'expires_at'], 'career_opportunity_status_index');
        });

        Schema::create('career_opportunity_applications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('career_opportunity_id')->constrained('career_opportunities')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24)->default('applied');
            $table->text('message')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['career_opportunity_id', 'user_id'], 'career_application_opportunity_user_unique');
        });

        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 32);
            $table->string('provider_reference', 255)->nullable();
            $table->string('paymentable_type', 120)->nullable();
            $table->uuid('paymentable_id')->nullable();
            $table->string('currency', 8)->default('USD');
            $table->decimal('amount', 12, 2);
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->string('status', 24)->default('pending');
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_reference'], 'payment_transaction_provider_ref_unique');
            $table->index(['paymentable_type', 'paymentable_id'], 'paymentable_subject_index');
            $table->index(['user_id', 'status'], 'payment_transaction_user_status_index');
        });

        Schema::create('platform_ai_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 40);
            $table->string('subject_type', 120)->nullable();
            $table->uuid('subject_id')->nullable();
            $table->text('prompt')->nullable();
            $table->longText('response')->nullable();
            $table->json('citations')->nullable();
            $table->string('status', 24)->default('pending');
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'feature', 'status'], 'ai_request_user_feature_status_index');
        });

        Schema::create('platform_audit_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80);
            $table->string('subject_type', 120)->nullable();
            $table->uuid('subject_id')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['actor_id', 'created_at'], 'audit_actor_created_index');
            $table->index(['subject_type', 'subject_id'], 'audit_subject_index');
        });

        Schema::create('platform_user_consents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 80);
            $table->boolean('accepted');
            $table->string('version', 40);
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'purpose', 'version'], 'platform_consent_user_purpose_version_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ([
            'platform_user_consents',
            'platform_audit_logs',
            'platform_ai_requests',
            'payment_transactions',
            'career_opportunity_applications',
            'career_opportunities',
            'learning_credentials',
            'learner_portfolio_entries',
            'learner_portfolios',
            'learning_question_bank_items',
            'learning_question_banks',
            'campus_meeting_tasks',
            'campus_meeting_minutes',
            'trainer_availabilities',
            'campus_academic_attendance',
            'campus_academic_sessions',
            'campus_cohort_members',
            'campus_cohorts',
            'formation_lesson_bookmarks',
            'formation_lesson_progress',
            'formation_lessons',
            'formation_chapters',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
