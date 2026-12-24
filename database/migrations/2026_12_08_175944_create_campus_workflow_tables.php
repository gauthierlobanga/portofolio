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
        Schema::create('campus_projects', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('technical_supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180)->nullable();
            $table->text('abstract')->nullable();
            $table->string('phase', 32)->default('proposal')->index();
            $table->string('status', 24)->default('active')->index();
            $table->json('milestones')->nullable();
            $table->timestamp('defense_at')->nullable();
            $table->decimal('similarity_percent', 5, 2)->nullable();
            $table->string('submission_url', 2048)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->index(['academic_supervisor_id', 'phase']);
            $table->index(['technical_supervisor_id', 'phase']);
        });

        Schema::create('campus_meetings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('campus_project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('topic', 180);
            $table->string('modality', 24)->default('online');
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->string('status', 24)->default('requested')->index();
            $table->string('meeting_url', 2048)->nullable();
            $table->text('student_note')->nullable();
            $table->text('trainer_note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'starts_at']);
            $table->index(['trainer_id', 'status', 'starts_at']);
        });

        Schema::create('campus_journal_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('author_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('campus_project_id')->nullable()->constrained()->nullOnDelete();
            $table->text('content');
            $table->string('visibility', 24)->default('shared')->index();
            $table->timestamps();
            $table->index(['student_id', 'created_at']);
        });

        Schema::create('campus_groups', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 140);
            $table->text('description')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('campus_group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('campus_group_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24)->default('active');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['campus_group_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('campus_privacy_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('request_type', 24);
            $table->string('status', 24)->default('pending')->index();
            $table->text('message')->nullable();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'request_type', 'created_at']);
        });

        Schema::create('campus_access_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 48);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_access_logs');
        Schema::dropIfExists('campus_privacy_requests');
        Schema::dropIfExists('campus_group_members');
        Schema::dropIfExists('campus_groups');
        Schema::dropIfExists('campus_journal_entries');
        Schema::dropIfExists('campus_meetings');
        Schema::dropIfExists('campus_projects');
    }
};
