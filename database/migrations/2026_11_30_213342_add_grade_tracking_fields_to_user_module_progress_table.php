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
        Schema::table('user_module_progress', function (Blueprint $table): void {
            $table->timestamp('started_at')->nullable()->after('status');
            $table->decimal('score', 5, 2)->nullable()->after('started_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_module_progress', function (Blueprint $table): void {
            $table->dropColumn(['started_at', 'score']);
        });
    }
};
