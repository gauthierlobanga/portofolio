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
        Schema::table('projects', function (Blueprint $table): void {
            $table->boolean('is_pinned')->default(false)->after('is_active');
            $table->index(['is_active', 'is_pinned'], 'projects_active_pinned_index');
        });

        Schema::create('project_stars', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'project_id'], 'project_stars_user_project_unique');
            $table->index(['project_id', 'created_at'], 'project_stars_project_created_index');
        });

        Schema::create('project_pins', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'project_id'], 'project_pins_user_project_unique');
            $table->index(['user_id', 'position'], 'project_pins_user_position_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_pins');
        Schema::dropIfExists('project_stars');

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex('projects_active_pinned_index');
            $table->dropColumn('is_pinned');
        });
    }
};
