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
        Schema::table('comment_reports', function (Blueprint $table): void {
            $table->uuid('comment_id')->nullable()->change();
            $table->foreignUuid('formation_question_id')
                ->nullable()
                ->constrained(table: 'formation_questions', indexName: 'community_reports_question_fk')
                ->cascadeOnDelete();
            $table->foreignUuid('formation_question_reply_id')
                ->nullable()
                ->constrained(table: 'formation_question_replies', indexName: 'community_reports_reply_fk')
                ->cascadeOnDelete();
            $table->foreignUuid('moderated_by')
                ->nullable()
                ->constrained(table: 'users', indexName: 'community_reports_moderator_fk')
                ->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->string('resolution_note', 1000)->nullable();
            $table->unique(['formation_question_id', 'user_id'], 'community_reports_question_user_unique');
            $table->unique(['formation_question_reply_id', 'user_id'], 'community_reports_reply_user_unique');
        });

        Schema::table('formation_questions', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false)->index('formation_questions_hidden_idx');
        });

        Schema::table('formation_question_replies', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false)->index('formation_question_replies_hidden_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('comment_reports')
            ->whereNotNull('formation_question_id')
            ->orWhereNotNull('formation_question_reply_id')
            ->delete();

        Schema::table('formation_question_replies', function (Blueprint $table): void {
            $table->dropIndex('formation_question_replies_hidden_idx');
            $table->dropColumn('is_hidden');
        });

        Schema::table('formation_questions', function (Blueprint $table): void {
            $table->dropIndex('formation_questions_hidden_idx');
            $table->dropColumn('is_hidden');
        });

        Schema::table('comment_reports', function (Blueprint $table): void {
            $table->dropForeign('community_reports_question_fk');
            $table->dropForeign('community_reports_reply_fk');
            $table->dropForeign('community_reports_moderator_fk');
            $table->dropUnique('community_reports_question_user_unique');
            $table->dropUnique('community_reports_reply_user_unique');
            $table->dropColumn(['formation_question_id', 'formation_question_reply_id', 'moderated_by', 'moderated_at', 'resolution_note']);
            $table->uuid('comment_id')->nullable(false)->change();
        });
    }
};
