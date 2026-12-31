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
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('trainer_profile_public')->default(false)->after('public_learning_profile');
            $table->json('trainer_domains')->nullable()->after('social_links');
            $table->json('trainer_skills')->nullable()->after('trainer_domains');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'trainer_profile_public',
                'trainer_domains',
                'trainer_skills',
            ]);
        });
    }
};
