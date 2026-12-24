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
            $table->boolean('is_paid')->default(false)->after('is_active');
            $table->decimal('price', total: 10, places: 2)->nullable()->after('is_paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('formation_modules', function (Blueprint $table) {
            $table->dropColumn(['is_paid', 'price']);
        });
    }
};
