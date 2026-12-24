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
            $table->longText('source_code')->nullable()->after('submission_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_project_submissions', function (Blueprint $table) {
            $table->dropColumn('source_code');
        });
    }
};
