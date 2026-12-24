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
        Schema::table('formation_modules', function (Blueprint $table) {
            $table->foreignUuid('prerequisite_module_id')
                ->nullable()
                ->constrained('formation_modules')
                ->nullOnDelete();
            $table->json('objectives')->nullable();
        });

        Schema::table('user_module_progress', function (Blueprint $table) {
            $table->timestamp('last_accessed_at')->nullable();
            $table->foreignUuid('last_accessed_project_id')
                ->nullable()
                ->constrained('module_projects')
                ->nullOnDelete();
        });

        Schema::create('formation_module_skill', function (Blueprint $table) {
            $table->foreignUuid('formation_module_id')->constrained('formation_modules')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['formation_module_id', 'skill_id'], 'formation_module_skill_primary');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formation_module_skill');

        Schema::table('user_module_progress', function (Blueprint $table) {
            $table->dropForeign(['last_accessed_project_id']);
            $table->dropColumn(['last_accessed_project_id', 'last_accessed_at']);
        });

        Schema::table('formation_modules', function (Blueprint $table) {
            $table->dropForeign(['prerequisite_module_id']);
            $table->dropColumn(['prerequisite_module_id', 'objectives']);
        });
    }
};
