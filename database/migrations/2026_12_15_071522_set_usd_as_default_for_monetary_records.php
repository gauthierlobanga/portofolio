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
        Schema::table('formations', function (Blueprint $table): void {
            $table->char('currency', 3)->default('USD')->change();
        });

        Schema::table('formation_registrations', function (Blueprint $table): void {
            $table->char('currency', 3)->default('USD')->change();
        });

        Schema::table('formation_module_purchases', function (Blueprint $table): void {
            $table->char('currency', 3)->default('USD')->change();
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->char('currency', 3)->default('USD')->change();
        });

        Schema::table('announcement_registrations', function (Blueprint $table): void {
            $table->char('currency', 3)->default('USD')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('formations', function (Blueprint $table): void {
            $table->char('currency', 3)->default('EUR')->change();
        });

        Schema::table('formation_registrations', function (Blueprint $table): void {
            $table->char('currency', 3)->default('EUR')->change();
        });

        Schema::table('formation_module_purchases', function (Blueprint $table): void {
            $table->char('currency', 3)->default('EUR')->change();
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->char('currency', 3)->default('EUR')->change();
        });

        Schema::table('announcement_registrations', function (Blueprint $table): void {
            $table->char('currency', 3)->default('EUR')->change();
        });
    }
};
