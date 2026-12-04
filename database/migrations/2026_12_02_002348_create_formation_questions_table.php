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
        if (! Schema::hasTable('formation_questions')) {
            Schema::create('formation_questions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('formation_module_id')->constrained()->cascadeOnDelete();
                $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
                $table->string('title', 200);
                $table->text('body');
                $table->boolean('is_resolved')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasIndex('formation_questions', 'formation_questions_module_resolved_created_idx')) {
            Schema::table('formation_questions', function (Blueprint $table): void {
                $table->index(['formation_module_id', 'is_resolved', 'created_at'], 'formation_questions_module_resolved_created_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formation_questions');
    }
};
