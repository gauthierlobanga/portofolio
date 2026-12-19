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
            if (! Schema::hasColumn('campus_group_messages', 'type')) {
                $table->string('type', 16)->default('text')->after('body');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_description')) {
                $table->text('event_description')->nullable()->after('type');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_starts_at')) {
                $table->timestamp('event_starts_at')->nullable()->after('event_description');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_ends_at')) {
                $table->timestamp('event_ends_at')->nullable()->after('event_starts_at');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_format')) {
                $table->string('event_format', 20)->nullable()->after('event_ends_at');
            }
            if (! Schema::hasColumn('campus_group_messages', 'event_location')) {
                $table->string('event_location')->nullable()->after('event_format');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_options')) {
                $table->json('poll_options')->nullable()->after('event_location');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_allows_multiple')) {
                $table->boolean('poll_allows_multiple')->default(false)->after('poll_options');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_closes_at')) {
                $table->timestamp('poll_closes_at')->nullable()->after('poll_allows_multiple');
            }
            if (! Schema::hasColumn('campus_group_messages', 'poll_closed_at')) {
                $table->timestamp('poll_closed_at')->nullable()->after('poll_closes_at');
            }
        });

        if (! Schema::hasTable('campus_group_message_poll_votes')) {
            Schema::create('campus_group_message_poll_votes', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('campus_group_message_id');
                $table->foreignUuid('user_id');
                $table->unsignedTinyInteger('option_index');
                $table->timestamps();

                $table->foreign('campus_group_message_id', 'campus_msg_poll_message_fk')
                    ->references('id')
                    ->on('campus_group_messages')
                    ->cascadeOnDelete();
                $table->foreign('user_id', 'campus_msg_poll_user_fk')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
                $table->unique(
                    ['campus_group_message_id', 'user_id', 'option_index'],
                    'campus_msg_poll_votes_message_user_option_unique',
                );
                $table->index(
                    ['campus_group_message_id', 'option_index'],
                    'campus_msg_poll_votes_message_option_index',
                );
            });
        }

        if (! Schema::hasTable('campus_group_message_event_responses')) {
            Schema::create('campus_group_message_event_responses', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('campus_group_message_id');
                $table->foreignUuid('user_id');
                $table->string('response', 12);
                $table->timestamps();

                $table->foreign('campus_group_message_id', 'campus_msg_event_message_fk')
                    ->references('id')
                    ->on('campus_group_messages')
                    ->cascadeOnDelete();
                $table->foreign('user_id', 'campus_msg_event_user_fk')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
                $table->unique(
                    ['campus_group_message_id', 'user_id'],
                    'campus_msg_event_responses_message_user_unique',
                );
                $table->index(
                    ['campus_group_message_id', 'response'],
                    'campus_msg_event_responses_message_response_index',
                );
            });
        } else {
            Schema::table('campus_group_message_event_responses', function (Blueprint $table): void {
                $table->unique(
                    ['campus_group_message_id', 'user_id'],
                    'campus_msg_event_responses_message_user_unique',
                );
                $table->index(
                    ['campus_group_message_id', 'response'],
                    'campus_msg_event_responses_message_response_index',
                );
                $table->foreign('campus_group_message_id', 'campus_msg_event_message_fk')
                    ->references('id')
                    ->on('campus_group_messages')
                    ->cascadeOnDelete();
                $table->foreign('user_id', 'campus_msg_event_user_fk')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_group_message_event_responses');
        Schema::dropIfExists('campus_group_message_poll_votes');

        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $table->dropColumn([
                'type',
                'event_description',
                'event_starts_at',
                'event_ends_at',
                'event_format',
                'event_location',
                'poll_options',
                'poll_allows_multiple',
                'poll_closes_at',
                'poll_closed_at',
            ]);
        });
    }
};
