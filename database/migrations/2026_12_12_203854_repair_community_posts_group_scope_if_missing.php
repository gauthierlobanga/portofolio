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
        if (Schema::hasColumn('community_posts', 'campus_group_id')) {
            return;
        }

        Schema::table('community_posts', function (Blueprint $table): void {
            $table->foreignUuid('campus_group_id')
                ->nullable()
                ->after('formation_id')
                ->constrained('campus_groups')
                ->cascadeOnDelete();

            $table->index(['campus_group_id', 'created_at']);
        });
    }

    /**
     * Keep the repaired column to avoid deleting existing group assignments.
     */
    public function down(): void {}
};
