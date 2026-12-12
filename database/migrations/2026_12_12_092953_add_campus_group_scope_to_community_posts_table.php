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
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->foreignUuid('campus_group_id')->nullable()->after('formation_id')->constrained()->cascadeOnDelete();
            $table->index(['campus_group_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->dropIndex(['campus_group_id', 'created_at']);
            $table->dropConstrainedForeignId('campus_group_id');
        });
    }
};
