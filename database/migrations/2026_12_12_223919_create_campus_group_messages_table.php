<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_group_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_group_conversation_id')
                ->constrained('campus_group_conversations')
                ->cascadeOnDelete();
            $table->foreignUuid('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(
                ['campus_group_conversation_id', 'created_at'],
                'campus_group_messages_conversation_created_index',
            );
            $table->index(['sender_id', 'read_at'], 'campus_group_messages_sender_read_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_group_messages');
    }
};
