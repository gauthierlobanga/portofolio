<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('professional_title', 120)->nullable()->after('last_name');
            $table->text('bio')->nullable()->after('professional_title');
            $table->json('social_links')->nullable()->after('bio');
            $table->json('trainer_calendar_settings')->nullable()->after('preferences');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'professional_title',
                'bio',
                'social_links',
                'trainer_calendar_settings',
            ]);
        });
    }
};
