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
        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $table->string('media_path')->nullable()->after('body');
            $table->string('media_mime_type', 100)->nullable()->after('media_path');
            $table->unsignedBigInteger('media_size')->nullable()->after('media_mime_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campus_group_messages', function (Blueprint $table): void {
            $table->dropColumn(['media_path', 'media_mime_type', 'media_size']);
        });
    }
};
