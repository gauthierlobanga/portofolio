<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_group_conversations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_group_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('participant_one_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('participant_two_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['campus_group_id', 'participant_one_id', 'participant_two_id'],
                'campus_group_conversation_participants_unique',
            );
            $table->index(['campus_group_id', 'last_message_at'], 'campus_group_conversation_recent_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_group_conversations');
    }
};
