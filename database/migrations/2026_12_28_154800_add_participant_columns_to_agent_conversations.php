<?php

use App\Models\User;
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
        $conversationsTable = config('ai.conversations.tables.conversations', 'agent_conversations');
        $messagesTable = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        if (! Schema::hasColumn($conversationsTable, 'participant_type') || ! Schema::hasColumn($conversationsTable, 'participant_id')) {
            Schema::table($conversationsTable, function (Blueprint $table) use ($conversationsTable): void {
                if (! Schema::hasColumn($conversationsTable, 'participant_type')) {
                    $table->string('participant_type')->nullable();
                }

                if (! Schema::hasColumn($conversationsTable, 'participant_id')) {
                    $table->string('participant_id', 36)->nullable();
                }

                $table->index(['participant_type', 'participant_id', 'updated_at'], 'agent_conversations_participant_updated_index');
            });
        }

        if (! Schema::hasColumn($messagesTable, 'participant_type')
            || ! Schema::hasColumn($messagesTable, 'participant_id')
            || ! Schema::hasColumn($messagesTable, 'approval_state')) {
            Schema::table($messagesTable, function (Blueprint $table) use ($messagesTable): void {
                if (! Schema::hasColumn($messagesTable, 'participant_type')) {
                    $table->string('participant_type')->nullable();
                }

                if (! Schema::hasColumn($messagesTable, 'participant_id')) {
                    $table->string('participant_id', 36)->nullable();
                }

                if (! Schema::hasColumn($messagesTable, 'approval_state')) {
                    $table->text('approval_state')->nullable();
                }

                $table->index(['conversation_id', 'participant_type', 'participant_id', 'updated_at'], 'agent_messages_conversation_participant_index');
                $table->index(['participant_type', 'participant_id'], 'agent_messages_participant_index');
            });
        }

        $userParticipantType = (new User)->getMorphClass();

        DB::table($conversationsTable)
            ->whereNotNull('user_id')
            ->whereNull('participant_type')
            ->update([
                'participant_type' => $userParticipantType,
                'participant_id' => DB::raw('user_id'),
            ]);

        DB::table($messagesTable)
            ->whereNotNull('user_id')
            ->whereNull('participant_type')
            ->update([
                'participant_type' => $userParticipantType,
                'participant_id' => DB::raw('user_id'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $conversationsTable = config('ai.conversations.tables.conversations', 'agent_conversations');
        $messagesTable = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        if (Schema::hasColumn($messagesTable, 'participant_type') && Schema::hasColumn($messagesTable, 'participant_id')) {
            Schema::table($messagesTable, function (Blueprint $table): void {
                $table->dropIndex('agent_messages_conversation_participant_index');
                $table->dropIndex('agent_messages_participant_index');
                $table->dropColumn(['participant_type', 'participant_id']);
            });
        }

        if (Schema::hasColumn($messagesTable, 'approval_state')) {
            Schema::table($messagesTable, function (Blueprint $table): void {
                $table->dropColumn('approval_state');
            });
        }

        if (Schema::hasColumn($conversationsTable, 'participant_type') && Schema::hasColumn($conversationsTable, 'participant_id')) {
            Schema::table($conversationsTable, function (Blueprint $table): void {
                $table->dropIndex('agent_conversations_participant_updated_index');
                $table->dropColumn(['participant_type', 'participant_id']);
            });
        }
    }
};
