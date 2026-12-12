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
        Schema::create('campus_group_updates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_group_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->index();
            $table->string('title', 180);
            $table->text('body');
            $table->string('cover_path')->nullable();
            $table->timestamp('event_starts_at')->nullable();
            $table->timestamp('event_ends_at')->nullable();
            $table->string('event_format', 24)->nullable();
            $table->string('event_location', 255)->nullable();
            $table->boolean('invite_all_members')->default(false);
            $table->boolean('is_active')->default(true);
            $table->index(['campus_group_id', 'type', 'event_starts_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_group_updates');
    }
};
