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
        Schema::table('user_project_submissions', function (Blueprint $table) {
            $table->string('submission_url', 2048)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->timestamp('graded_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_project_submissions', function (Blueprint $table) {
            $table->dropIndex(['submitted_at']);
            $table->dropColumn(['submission_url', 'notes', 'submitted_at', 'graded_at']);
        });
    }
};
