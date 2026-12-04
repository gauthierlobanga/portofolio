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
        Schema::table('formations', function (Blueprint $table): void {
            $table->index('title', 'formations_title_prefix_index');
        });

        Schema::table('formation_modules', function (Blueprint $table): void {
            $table->index('title', 'formation_modules_title_prefix_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('formation_modules', function (Blueprint $table): void {
            $table->dropIndex('formation_modules_title_prefix_index');
        });

        Schema::table('formations', function (Blueprint $table): void {
            $table->dropIndex('formations_title_prefix_index');
        });
    }
};
