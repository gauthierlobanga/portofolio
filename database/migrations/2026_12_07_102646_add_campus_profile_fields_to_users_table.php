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
        Schema::table('users', function (Blueprint $table) {
            $table->string('campus_university', 180)->nullable();
            $table->string('campus_faculty', 180)->nullable();
            $table->string('campus_program', 180)->nullable();
            $table->string('campus_promotion', 80)->nullable();
            $table->string('campus_email')->nullable();
            $table->string('campus_status', 24)->default('not_requested')->index();
            $table->text('campus_semester_goal')->nullable();
            $table->timestamp('campus_consent_at')->nullable();
            $table->timestamp('campus_verified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['campus_status']);
            $table->dropColumn([
                'campus_university',
                'campus_faculty',
                'campus_program',
                'campus_promotion',
                'campus_email',
                'campus_status',
                'campus_semester_goal',
                'campus_consent_at',
                'campus_verified_at',
            ]);
        });
    }
};
