<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_post_mentions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['community_post_id', 'user_id']);
        });

        Schema::create('community_post_reactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->timestamps();

            $table->unique(['community_post_id', 'user_id', 'emoji'], 'community_post_reactions_unique');
            $table->index(['community_post_id', 'emoji']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_post_reactions');
        Schema::dropIfExists('community_post_mentions');
    }
};
