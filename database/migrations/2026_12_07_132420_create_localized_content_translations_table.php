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
        Schema::create('localized_content_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('translatable_type');
            $table->string('translatable_id', 64);
            $table->string('locale', 5);
            $table->json('data');
            $table->string('status', 24)->default('draft');
            $table->foreignUuid('translated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['translatable_type', 'translatable_id', 'locale'], 'localized_content_owner_locale_unique');
            $table->index(['locale', 'status', 'published_at'], 'localized_content_publication_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('localized_content_translations');
    }
};
