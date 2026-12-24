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
        Schema::table('campus_group_invitations', function (Blueprint $table): void {
            $table->foreignUuid('invited_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->index(['campus_group_id', 'invited_user_id', 'expires_at'], 'campus_group_invites_recipient_expiry_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campus_group_invitations', function (Blueprint $table): void {
            $table->dropIndex('campus_group_invites_recipient_expiry_index');
            $table->dropConstrainedForeignId('invited_user_id');
        });
    }
};
