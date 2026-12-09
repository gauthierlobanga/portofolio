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
        Schema::create('competition_seasons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('title', 180);
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('competition_reward_claims', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('announcement_registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('formation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('formation_registration_id')->nullable()->constrained('formation_registrations')->nullOnDelete();
            $table->string('mentoring_mode', 24)->default('online');
            $table->text('availability')->nullable();
            $table->string('status', 24)->default('requested')->index();
            $table->foreignUuid('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('oral_verified_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('trainer_note')->nullable();
            $table->timestamps();
            $table->index(['announcement_id', 'status']);
        });

        Schema::create('competition_reward_meetings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('competition_reward_claim_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->string('modality', 24)->default('online');
            $table->string('meeting_url', 2048)->nullable();
            $table->string('status', 24)->default('requested')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['competition_reward_claim_id', 'starts_at'], 'comp_reward_meeting_claim_start_index');
        });

        Schema::create('competition_review_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('announcement_registration_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('request_type', 24)->default('appeal');
            $table->text('message');
            $table->text('response')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['announcement_registration_id', 'request_type'], 'comp_review_registration_type_unique');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_review_requests');
        Schema::dropIfExists('competition_reward_meetings');
        Schema::dropIfExists('competition_reward_claims');
        Schema::dropIfExists('competition_seasons');
    }
};
