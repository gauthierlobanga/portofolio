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
        Schema::table('assessment_questions', function (Blueprint $table): void {
            $table->boolean('allows_multiple_answers')->default(false)->after('type');
            $table->boolean('allows_justification')->default(false)->after('allows_multiple_answers');
            $table->boolean('requires_justification')->default(false)->after('allows_justification');
        });

        Schema::table('user_assessment_answers', function (Blueprint $table): void {
            $table->text('justification_text')->nullable()->after('answer_text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_assessment_answers', function (Blueprint $table): void {
            $table->dropColumn('justification_text');
        });

        Schema::table('assessment_questions', function (Blueprint $table): void {
            $table->dropColumn([
                'allows_multiple_answers',
                'allows_justification',
                'requires_justification',
            ]);
        });
    }
};
