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
        Schema::table('campus_groups', function (Blueprint $table): void {
            $table->string('visibility', 16)->default('public')->index();
            $table->string('join_policy', 16)->default('open');
            $table->index(['is_active', 'visibility']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campus_groups', function (Blueprint $table): void {
            $table->dropIndex(['is_active', 'visibility']);
            $table->dropIndex(['visibility']);
            $table->dropColumn(['visibility', 'join_policy']);
        });
    }
};
