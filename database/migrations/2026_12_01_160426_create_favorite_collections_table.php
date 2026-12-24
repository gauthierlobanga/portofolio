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
        Schema::create('favorite_collections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        Schema::create('favorite_collection_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('favorite_collection_id')->constrained()->cascadeOnDelete();
            $table->uuidMorphs('favoritable');
            $table->timestamps();

            $table->unique(['favorite_collection_id', 'favoritable_type', 'favoritable_id'], 'favorite_collection_items_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favorite_collection_items');
        Schema::dropIfExists('favorite_collections');
    }
};
