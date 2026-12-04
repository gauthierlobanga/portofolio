<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('formations', function (Blueprint $table): void {
            $table->fullText(
                ['title', 'subtitle', 'excerpt', 'content', 'location', 'niveau'],
                'formations_search_fulltext',
            );
        });

        Schema::table('formation_modules', function (Blueprint $table): void {
            $table->fullText(['title', 'description'], 'formation_modules_search_fulltext');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('formation_modules', function (Blueprint $table): void {
            $table->dropFullText('formation_modules_search_fulltext');
        });

        Schema::table('formations', function (Blueprint $table): void {
            $table->dropFullText('formations_search_fulltext');
        });
    }
};
