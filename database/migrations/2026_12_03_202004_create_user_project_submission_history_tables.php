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
        // A failed MySQL DDL statement can leave a table behind without recording the migration.
        Schema::dropIfExists('user_project_submission_reviews');
        Schema::dropIfExists('user_project_submission_versions');

        if (! Schema::hasColumn('user_project_submissions', 'attempt_number')) {
            Schema::table('user_project_submissions', function (Blueprint $table): void {
                $table->unsignedSmallInteger('attempt_number')->default(0)->after('status');
            });
        }

        Schema::create('user_project_submission_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_project_submission_id')
                ->constrained('user_project_submissions', 'id', 'submission_versions_submission_fk')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->string('submission_url', 2048)->nullable();
            $table->longText('source_code')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['user_project_submission_id', 'attempt_number'], 'submission_versions_attempt_unique');
        });

        Schema::create('user_project_submission_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_project_submission_id')
                ->constrained('user_project_submissions', 'id', 'submission_reviews_submission_fk')
                ->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')
                ->nullable()
                ->constrained('users', 'id', 'submission_reviews_reviewer_fk')
                ->nullOnDelete();
            $table->string('status', 24);
            $table->decimal('grade', 8, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('published_at');
            $table->timestamps();

            $table->index(['user_project_submission_id', 'published_at'], 'submission_reviews_history_index');
        });

        DB::table('user_project_submissions')
            ->whereNotNull('submitted_at')
            ->orderBy('id')
            ->chunkById(500, function ($submissions): void {
                foreach ($submissions as $submission) {
                    DB::table('user_project_submissions')
                        ->where('id', $submission->id)
                        ->update(['attempt_number' => 1]);

                    DB::table('user_project_submission_versions')->insert([
                        'user_project_submission_id' => $submission->id,
                        'attempt_number' => 1,
                        'submission_url' => $submission->submission_url,
                        'source_code' => $submission->source_code,
                        'notes' => $submission->notes,
                        'submitted_at' => $submission->submitted_at,
                        'created_at' => $submission->submitted_at,
                        'updated_at' => $submission->submitted_at,
                    ]);

                    if (! in_array($submission->status, ['graded', 'rejected'], true)) {
                        continue;
                    }

                    DB::table('user_project_submission_reviews')->insert([
                        'user_project_submission_id' => $submission->id,
                        'reviewer_id' => null,
                        'status' => $submission->status,
                        'grade' => $submission->grade,
                        'feedback' => $submission->feedback,
                        'published_at' => $submission->graded_at ?? $submission->updated_at ?? $submission->submitted_at,
                        'created_at' => $submission->graded_at ?? $submission->updated_at ?? $submission->submitted_at,
                        'updated_at' => $submission->graded_at ?? $submission->updated_at ?? $submission->submitted_at,
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_project_submission_reviews');
        Schema::dropIfExists('user_project_submission_versions');

        Schema::table('user_project_submissions', function (Blueprint $table): void {
            $table->dropColumn('attempt_number');
        });
    }
};
