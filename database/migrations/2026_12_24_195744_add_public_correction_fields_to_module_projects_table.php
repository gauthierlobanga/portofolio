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
        Schema::table('module_projects', function (Blueprint $table): void {
            $table->string('activity_type', 24)->default('project');
            $table->longText('correction_content')->nullable();
            $table->boolean('correction_is_public')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('module_projects', function (Blueprint $table): void {
            $table->dropColumn(['activity_type', 'correction_content', 'correction_is_public']);
        });
    }
};
