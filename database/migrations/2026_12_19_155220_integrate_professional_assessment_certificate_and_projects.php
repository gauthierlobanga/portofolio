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
        Schema::table('assessments', function (Blueprint $table): void {
            if (! Schema::hasColumn('assessments', 'randomize_questions')) {
                $table->boolean('randomize_questions')->default(false);
            }
            if (! Schema::hasColumn('assessments', 'secure_mode')) {
                $table->boolean('secure_mode')->default(false);
            }
            if (! Schema::hasColumn('assessments', 'adaptive_enabled')) {
                $table->boolean('adaptive_enabled')->default(false);
            }
            if (! Schema::hasColumn('assessments', 'allow_backtracking')) {
                $table->boolean('allow_backtracking')->default(true);
            }
            if (! Schema::hasColumn('assessments', 'time_limit_per_question')) {
                $table->unsignedSmallInteger('time_limit_per_question')->nullable();
            }
            if (! Schema::hasColumn('assessments', 'question_pool_count')) {
                $table->unsignedSmallInteger('question_pool_count')->nullable();
            }
            if (! Schema::hasColumn('assessments', 'feedback_mode')) {
                $table->string('feedback_mode', 24)->default('after_completion');
            }
        });

        Schema::table('assessment_questions', function (Blueprint $table): void {
            if (! Schema::hasColumn('assessment_questions', 'skill')) {
                $table->string('skill', 120)->nullable();
            }
            if (! Schema::hasColumn('assessment_questions', 'difficulty')) {
                $table->string('difficulty', 24)->default('medium');
            }
            if (! Schema::hasColumn('assessment_questions', 'objective')) {
                $table->string('objective', 180)->nullable();
            }
            if (! Schema::hasColumn('assessment_questions', 'weight')) {
                $table->unsignedInteger('weight')->default(1);
            }
        });

        Schema::table('module_projects', function (Blueprint $table): void {
            if (! Schema::hasColumn('module_projects', 'deliverables')) {
                $table->json('deliverables')->nullable();
            }
            if (! Schema::hasColumn('module_projects', 'rubric_id')) {
                $table->foreignUuid('rubric_id')->nullable();
            }
            if (! Schema::hasColumn('module_projects', 'repository_required')) {
                $table->boolean('repository_required')->default(false);
            }
            if (! Schema::hasColumn('module_projects', 'sandbox_enabled')) {
                $table->boolean('sandbox_enabled')->default(false);
            }
        });

        Schema::table('formation_certificates', function (Blueprint $table): void {
            if (! Schema::hasColumn('formation_certificates', 'qr_payload')) {
                $table->text('qr_payload')->nullable();
            }
            if (! Schema::hasColumn('formation_certificates', 'badge_payload')) {
                $table->json('badge_payload')->nullable();
            }
            if (! Schema::hasColumn('formation_certificates', 'skills')) {
                $table->json('skills')->nullable();
            }
            if (! Schema::hasColumn('formation_certificates', 'criteria')) {
                $table->json('criteria')->nullable();
            }
            if (! Schema::hasColumn('formation_certificates', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
        });

        if (! Schema::hasTable('project_rubrics')) {
            Schema::create('project_rubrics', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('formation_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_rubric_criteria')) {
            Schema::create('project_rubric_criteria', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('project_rubric_id')->constrained('project_rubrics')->cascadeOnDelete();
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->unsignedInteger('points')->default(1);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['project_rubric_id', 'sort_order'], 'rubric_criteria_rubric_sort_index');
            });
        }

        if (Schema::hasColumn('module_projects', 'rubric_id')) {
            try {
                Schema::table('module_projects', function (Blueprint $table): void {
                    $table->foreign('rubric_id', 'module_project_rubric_fk')
                        ->references('id')
                        ->on('project_rubrics')
                        ->nullOnDelete();
                });
            } catch (Throwable) {
                // The constraint may already exist on an upgraded database.
            }
        }

        if (! Schema::hasTable('learner_repository_connections')) {
            Schema::create('learner_repository_connections', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
                $table->string('provider', 24);
                $table->string('external_user_id', 180)->nullable();
                $table->string('repository_url')->nullable();
                $table->text('access_token')->nullable();
                $table->timestamp('connected_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'provider'], 'learner_repository_user_provider_unique');
            });
        }

        if (! Schema::hasTable('learning_peer_reviews')) {
            Schema::create('learning_peer_reviews', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('reviewer_id')->constrained('users')->cascadeOnDelete();
                $table->foreignUuid('reviewed_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignUuid('module_project_id')->constrained('module_projects')->cascadeOnDelete();
                $table->unsignedBigInteger('submission_id')->nullable();
                $table->foreign('submission_id', 'peer_review_submission_fk')
                    ->references('id')
                    ->on('user_project_submissions')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('score')->nullable();
                $table->text('feedback')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->unique(['reviewer_id', 'submission_id'], 'peer_review_reviewer_submission_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_peer_reviews');
        Schema::dropIfExists('learner_repository_connections');

        Schema::table('module_projects', function (Blueprint $table): void {
            try {
                $table->dropForeign('module_project_rubric_fk');
            } catch (Throwable) {
            }
            $columns = array_values(array_filter([
                Schema::hasColumn('module_projects', 'deliverables') ? 'deliverables' : null,
                Schema::hasColumn('module_projects', 'rubric_id') ? 'rubric_id' : null,
                Schema::hasColumn('module_projects', 'repository_required') ? 'repository_required' : null,
                Schema::hasColumn('module_projects', 'sandbox_enabled') ? 'sandbox_enabled' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('project_rubric_criteria');
        Schema::dropIfExists('project_rubrics');

        Schema::table('formation_certificates', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('formation_certificates', 'qr_payload') ? 'qr_payload' : null,
                Schema::hasColumn('formation_certificates', 'badge_payload') ? 'badge_payload' : null,
                Schema::hasColumn('formation_certificates', 'skills') ? 'skills' : null,
                Schema::hasColumn('formation_certificates', 'criteria') ? 'criteria' : null,
                Schema::hasColumn('formation_certificates', 'expires_at') ? 'expires_at' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('assessment_questions', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('assessment_questions', 'skill') ? 'skill' : null,
                Schema::hasColumn('assessment_questions', 'difficulty') ? 'difficulty' : null,
                Schema::hasColumn('assessment_questions', 'objective') ? 'objective' : null,
                Schema::hasColumn('assessment_questions', 'weight') ? 'weight' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('assessments', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('assessments', 'randomize_questions') ? 'randomize_questions' : null,
                Schema::hasColumn('assessments', 'secure_mode') ? 'secure_mode' : null,
                Schema::hasColumn('assessments', 'adaptive_enabled') ? 'adaptive_enabled' : null,
                Schema::hasColumn('assessments', 'allow_backtracking') ? 'allow_backtracking' : null,
                Schema::hasColumn('assessments', 'time_limit_per_question') ? 'time_limit_per_question' : null,
                Schema::hasColumn('assessments', 'question_pool_count') ? 'question_pool_count' : null,
                Schema::hasColumn('assessments', 'feedback_mode') ? 'feedback_mode' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
