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
            $table->text('accepted_answers')->nullable()->after('points');
            $table->longText('code_test_input')->nullable()->after('accepted_answers');
            $table->longText('expected_output')->nullable()->after('code_test_input');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_questions', function (Blueprint $table): void {
            $table->dropColumn(['accepted_answers', 'code_test_input', 'expected_output']);
        });
    }
};
