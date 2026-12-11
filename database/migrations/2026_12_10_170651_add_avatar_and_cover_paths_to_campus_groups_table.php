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
        Schema::table('campus_groups', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('description');
            $table->string('cover_path')->nullable()->after('avatar_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campus_groups', function (Blueprint $table) {
            $table->dropColumn(['avatar_path', 'cover_path']);
        });
    }
};
