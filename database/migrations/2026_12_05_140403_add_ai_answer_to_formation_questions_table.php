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
        Schema::table('formation_questions', function (Blueprint $table) {
            $table->text('ai_answer')->nullable()->after('body');
            $table->timestamp('ai_answered_at')->nullable()->after('ai_answer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('formation_questions', function (Blueprint $table) {
            $table->dropColumn(['ai_answer', 'ai_answered_at']);
        });
    }
};
