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
        Schema::create('campus_group_topics', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['campus_group_id', 'name']);
            $table->index(['campus_group_id', 'sort_order']);
        });

        Schema::table('community_posts', function (Blueprint $table): void {
            $table->foreignUuid('campus_group_topic_id')
                ->nullable()
                ->constrained('campus_group_topics')
                ->nullOnDelete();
            $table->index(['campus_group_id', 'campus_group_topic_id'], 'community_posts_group_topic_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->dropIndex('community_posts_group_topic_index');
            $table->dropConstrainedForeignId('campus_group_topic_id');
        });

        Schema::dropIfExists('campus_group_topics');
    }
};
