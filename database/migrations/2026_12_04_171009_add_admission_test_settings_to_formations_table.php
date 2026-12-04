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
            $table->boolean('requires_admission_test')->default(false)->after('requires_registration_approval');
            $table->foreignUuid('admission_assessment_id')
                ->nullable()
                ->after('requires_admission_test')
                ->constrained('assessments')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('formations', function (Blueprint $table): void {
            $table->dropForeign(['admission_assessment_id']);
            $table->dropColumn(['requires_admission_test', 'admission_assessment_id']);
        });
    }
};
