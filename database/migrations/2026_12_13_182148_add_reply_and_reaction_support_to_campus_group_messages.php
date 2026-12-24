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
            $table->foreignUuid('reply_to_message_id')
                ->nullable()
                ->after('sender_id')
                ->constrained('campus_group_messages')
                ->nullOnDelete();
            $table->timestamp('edited_at')->nullable()->after('deleted_for_everyone_at');
        });

        Schema::create('campus_group_message_reactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_group_message_id')
                ->constrained('campus_group_messages')
                ->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->timestamps();

            $table->unique(
                ['campus_group_message_id', 'user_id'],
                'campus_msg_reactions_message_user_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_group_message_reactions');

        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reply_to_message_id');
            $table->dropColumn('edited_at');
        });
    }
};
