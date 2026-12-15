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
        Schema::table('assessments', function (Blueprint $table): void {
            $table->unsignedSmallInteger('attempts_limit')->default(2)->change();
        });

        DB::table('assessments')
            ->where('attempts_limit', '>', 2)
            ->update(['attempts_limit' => 2]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table): void {
            $table->unsignedSmallInteger('attempts_limit')->default(3)->change();
        });
    }
};
