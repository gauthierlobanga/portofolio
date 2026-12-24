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
        Schema::create('formation_question_replies', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('formation_question_id')->constrained('formation_questions')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_best_answer')->default(false);
            $table->timestamps();
            $table->index(['formation_question_id', 'is_best_answer'], 'formation_question_replies_question_best_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formation_question_replies');
    }
};
