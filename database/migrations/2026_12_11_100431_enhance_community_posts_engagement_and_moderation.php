<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->boolean('is_solved')->default(false)->after('is_pinned')->index();
            $table->foreignUuid('solution_comment_id')
                ->nullable()
                ->after('is_solved')
                ->constrained('comments')
                ->nullOnDelete();
            $table->boolean('is_locked')->default(false)->after('solution_comment_id');
            $table->string('resource_url', 500)->nullable()->after('tags');
            $table->string('poll_question', 180)->nullable()->after('resource_url');
            $table->json('poll_options')->nullable()->after('poll_question');
            $table->unsignedInteger('views_count')->default(0)->after('comments_count');
        });

        Schema::create('community_post_bookmarks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['community_post_id', 'user_id']);
        });

        Schema::create('community_post_poll_votes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('option_index');
            $table->timestamps();

            $table->unique(['community_post_id', 'user_id']);
        });

        Schema::table('comment_reports', function (Blueprint $table): void {
            $table->foreignUuid('community_post_id')
                ->nullable()
                ->after('formation_question_reply_id')
                ->constrained('community_posts', 'id', 'community_reports_post_fk')
                ->cascadeOnDelete();
            $table->unique(['community_post_id', 'user_id'], 'community_reports_post_user_unique');
        });
    }

    public function down(): void
    {
        Schema::table('comment_reports', function (Blueprint $table): void {
            $table->dropForeign('community_reports_post_fk');
            $table->dropUnique('community_reports_post_user_unique');
            $table->dropColumn('community_post_id');
        });

        Schema::dropIfExists('community_post_poll_votes');
        Schema::dropIfExists('community_post_bookmarks');

        Schema::table('community_posts', function (Blueprint $table): void {
            $table->dropForeign(['solution_comment_id']);
            $table->dropIndex(['is_solved']);
            $table->dropColumn([
                'is_solved',
                'solution_comment_id',
                'is_locked',
                'resource_url',
                'poll_question',
                'poll_options',
                'views_count',
            ]);
        });
    }
};
