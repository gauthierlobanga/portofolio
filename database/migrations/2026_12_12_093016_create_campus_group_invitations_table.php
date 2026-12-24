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
        Schema::create('campus_group_invitations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_group_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->unsignedSmallInteger('max_uses')->default(25);
            $table->unsignedSmallInteger('uses_count')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->index(['campus_group_id', 'expires_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_group_invitations');
    }
};
