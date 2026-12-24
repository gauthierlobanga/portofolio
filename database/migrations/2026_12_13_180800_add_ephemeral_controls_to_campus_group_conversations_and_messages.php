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
        Schema::table('campus_group_conversations', function (Blueprint $table): void {
            $table->unsignedInteger('ephemeral_ttl_seconds')->nullable()->after('last_message_at');
        });

        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $table->boolean('is_view_once')->default(false)->after('media_size');
            $table->timestamp('viewed_at')->nullable()->after('is_view_once');
            $table->foreignUuid('viewed_by_id')->nullable()->after('viewed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable()->after('viewed_by_id');
            $table->timestamp('deleted_for_everyone_at')->nullable()->after('expires_at');
            $table->index('expires_at', 'campus_group_messages_expires_index');
            $table->index(['is_view_once', 'viewed_at'], 'campus_group_messages_view_once_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $table->dropIndex('campus_group_messages_expires_index');
            $table->dropIndex('campus_group_messages_view_once_index');
            $table->dropConstrainedForeignId('viewed_by_id');
            $table->dropColumn(['is_view_once', 'viewed_at', 'expires_at', 'deleted_for_everyone_at']);
        });

        Schema::table('campus_group_conversations', function (Blueprint $table): void {
            $table->dropColumn('ephemeral_ttl_seconds');
        });
    }
};
