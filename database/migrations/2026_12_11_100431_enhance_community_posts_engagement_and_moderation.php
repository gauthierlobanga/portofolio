<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('community_posts', 'is_solved')) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->boolean('is_solved')->default(false)->after('is_pinned');
            });
        }

        $hasSolvedIndex = collect(Schema::getIndexes('community_posts'))
            ->contains(fn (array $index): bool => $index['columns'] === ['is_solved']);

        if (! $hasSolvedIndex) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->index('is_solved');
            });
        }

        if (! Schema::hasColumn('community_posts', 'solution_comment_id')) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->foreignUuid('solution_comment_id')
                    ->nullable()
                    ->after('is_solved')
                    ->constrained('comments')
                    ->nullOnDelete();
            });
        } else {
            $hasSolutionForeignKey = collect(Schema::getForeignKeys('community_posts'))
                ->contains(fn (array $foreignKey): bool => $foreignKey['columns'] === ['solution_comment_id']);

            if (! $hasSolutionForeignKey) {
                Schema::table('community_posts', function (Blueprint $table): void {
                    $table->foreign('solution_comment_id', 'community_posts_solution_comment_id_foreign')
                        ->references('id')
                        ->on('comments')
                        ->nullOnDelete();
                });
            }
        }

        if (! Schema::hasColumn('community_posts', 'is_locked')) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->boolean('is_locked')->default(false)->after('solution_comment_id');
            });
        }

        if (! Schema::hasColumn('community_posts', 'resource_url')) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->string('resource_url', 500)->nullable()->after('tags');
            });
        }

        if (! Schema::hasColumn('community_posts', 'poll_question')) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->string('poll_question', 180)->nullable()->after('resource_url');
            });
        }

        if (! Schema::hasColumn('community_posts', 'poll_options')) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->json('poll_options')->nullable()->after('poll_question');
            });
        }

        if (! Schema::hasColumn('community_posts', 'views_count')) {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->unsignedInteger('views_count')->default(0)->after('comments_count');
            });
        }

        if (! Schema::hasTable('community_post_bookmarks')) {
            Schema::create('community_post_bookmarks', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('community_post_id')->constrained('community_posts')->cascadeOnDelete();
                $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['community_post_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('community_post_poll_votes')) {
            Schema::create('community_post_poll_votes', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('community_post_id')->constrained('community_posts')->cascadeOnDelete();
                $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedTinyInteger('option_index');
                $table->timestamps();

                $table->unique(['community_post_id', 'user_id']);
            });
        }

        if (! Schema::hasColumn('comment_reports', 'community_post_id')) {
            Schema::table('comment_reports', function (Blueprint $table): void {
                $table->foreignUuid('community_post_id')
                    ->nullable()
                    ->after('formation_question_reply_id')
                    ->constrained('community_posts', 'id', 'community_reports_post_fk')
                    ->cascadeOnDelete();
            });
        } else {
            $hasPostForeignKey = collect(Schema::getForeignKeys('comment_reports'))
                ->contains(fn (array $foreignKey): bool => $foreignKey['columns'] === ['community_post_id']);

            if (! $hasPostForeignKey) {
                Schema::table('comment_reports', function (Blueprint $table): void {
                    $table->foreign('community_post_id', 'community_reports_post_fk')
                        ->references('id')
                        ->on('community_posts')
                        ->cascadeOnDelete();
                });
            }
        }

        if (! Schema::hasIndex('comment_reports', 'community_reports_post_user_unique')) {
            Schema::table('comment_reports', function (Blueprint $table): void {
                $table->unique(['community_post_id', 'user_id'], 'community_reports_post_user_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('comment_reports', 'community_post_id')) {
            if (Schema::hasIndex('comment_reports', 'community_reports_post_user_unique')) {
                Schema::table('comment_reports', function (Blueprint $table): void {
                    $table->dropUnique('community_reports_post_user_unique');
                });
            }

            $hasPostForeignKey = collect(Schema::getForeignKeys('comment_reports'))
                ->contains(fn (array $foreignKey): bool => $foreignKey['name'] === 'community_reports_post_fk');

            if ($hasPostForeignKey) {
                Schema::table('comment_reports', function (Blueprint $table): void {
                    $table->dropForeign('community_reports_post_fk');
                });
            }

            Schema::table('comment_reports', function (Blueprint $table): void {
                $table->dropColumn('community_post_id');
            });
        }

        Schema::dropIfExists('community_post_poll_votes');
        Schema::dropIfExists('community_post_bookmarks');

        $columnsToDrop = collect([
            'is_locked',
            'resource_url',
            'poll_question',
            'poll_options',
            'views_count',
        ])->filter(fn (string $column): bool => Schema::hasColumn('community_posts', $column))->all();

        if ($columnsToDrop !== []) {
            Schema::table('community_posts', function (Blueprint $table) use ($columnsToDrop): void {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
