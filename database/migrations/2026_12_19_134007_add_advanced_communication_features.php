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
        Schema::table('campus_group_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('campus_group_messages', 'media_kind')) {
                $table->string('media_kind', 16)->nullable()->after('media_mime_type');
            }
            if (! Schema::hasColumn('campus_group_messages', 'media_transcript')) {
                $table->text('media_transcript')->nullable()->after('media_kind');
            }
            if (! Schema::hasColumn('campus_group_messages', 'forwarded_from_message_id')) {
                $table->foreignUuid('forwarded_from_message_id')->nullable()->after('reply_to_message_id');
            }
            if (! Schema::hasColumn('campus_group_messages', 'metadata')) {
                $table->json('metadata')->nullable()->after('edited_at');
            }
        });

        if (! Schema::hasTable('campus_message_states')) {
            Schema::create('campus_message_states', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('campus_group_message_id');
                $table->foreignUuid('user_id');
                $table->timestamp('pinned_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamp('deleted_at')->nullable();
                $table->timestamp('last_read_at')->nullable();
                $table->timestamps();
                $table->foreign('campus_group_message_id', 'campus_msg_state_message_fk')
                    ->references('id')->on('campus_group_messages')->cascadeOnDelete();
                $table->foreign('user_id', 'campus_msg_state_user_fk')
                    ->references('id')->on('users')->cascadeOnDelete();
                $table->unique(['campus_group_message_id', 'user_id'], 'campus_msg_state_message_user_unique');
            });
        }

        if (! Schema::hasTable('campus_conversation_states')) {
            Schema::create('campus_conversation_states', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('campus_group_conversation_id');
                $table->foreignUuid('user_id');
                $table->timestamp('pinned_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->string('folder', 40)->default('inbox');
                $table->text('draft_body')->nullable();
                $table->boolean('notifications_enabled')->default(true);
                $table->boolean('presence_visible')->default(true);
                $table->timestamps();
                $table->foreign('campus_group_conversation_id', 'campus_conv_state_conv_fk')
                    ->references('id')->on('campus_group_conversations')->cascadeOnDelete();
                $table->foreign('user_id', 'campus_conv_state_user_fk')
                    ->references('id')->on('users')->cascadeOnDelete();
                $table->unique(['campus_group_conversation_id', 'user_id'], 'campus_conv_state_conversation_user_unique');
            });
        }

        if (! Schema::hasTable('campus_group_resources')) {
            Schema::create('campus_group_resources', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('campus_group_id');
                $table->foreignUuid('author_id');
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->string('resource_url')->nullable();
                $table->string('file_path')->nullable();
                $table->string('file_mime_type', 100)->nullable();
                $table->boolean('is_pinned')->default(false);
                $table->timestamps();
                $table->foreign('campus_group_id', 'campus_resource_group_fk')
                    ->references('id')->on('campus_groups')->cascadeOnDelete();
                $table->foreign('author_id', 'campus_resource_author_fk')
                    ->references('id')->on('users')->cascadeOnDelete();
                $table->index(['campus_group_id', 'is_pinned'], 'campus_resource_group_pinned_index');
            });
        }

        if (! Schema::hasTable('campus_group_activity_logs')) {
            Schema::create('campus_group_activity_logs', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('campus_group_id');
                $table->foreignUuid('actor_id')->nullable();
                $table->string('action', 40);
                $table->string('subject_type', 120)->nullable();
                $table->uuid('subject_id')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->foreign('campus_group_id', 'campus_activity_group_fk')
                    ->references('id')->on('campus_groups')->cascadeOnDelete();
                $table->foreign('actor_id', 'campus_activity_actor_fk')
                    ->references('id')->on('users')->nullOnDelete();
                $table->index(['campus_group_id', 'created_at'], 'campus_activity_group_created_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_group_activity_logs');
        Schema::dropIfExists('campus_group_resources');
        Schema::dropIfExists('campus_conversation_states');
        Schema::dropIfExists('campus_message_states');

        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $columns = [];
            if (Schema::hasColumn('campus_group_messages', 'media_kind')) {
                $columns[] = 'media_kind';
            }
            if (Schema::hasColumn('campus_group_messages', 'media_transcript')) {
                $columns[] = 'media_transcript';
            }
            if (Schema::hasColumn('campus_group_messages', 'metadata')) {
                $columns[] = 'metadata';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
            if (Schema::hasColumn('campus_group_messages', 'forwarded_from_message_id')) {
                $table->dropForeign(['forwarded_from_message_id']);
                $table->dropColumn('forwarded_from_message_id');
            }
        });
    }
};
