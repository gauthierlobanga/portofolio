<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('formation_registrations', function (Blueprint $table) {
            $table->string('payment_reference_fingerprint', 64)->nullable()->after('payment_reference');
        });

        $duplicateReferences = DB::table('formation_registrations')
            ->selectRaw('LOWER(TRIM(payment_reference)) AS normalized_reference')
            ->whereNotNull('payment_reference')
            ->whereRaw("TRIM(payment_reference) <> ''")
            ->groupByRaw('LOWER(TRIM(payment_reference))')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('normalized_reference');

        DB::table('formation_registrations')
            ->select(['id', 'payment_reference'])
            ->whereNotNull('payment_reference')
            ->whereRaw("TRIM(payment_reference) <> ''")
            ->orderBy('id')
            ->chunkById(500, function ($registrations) use ($duplicateReferences): void {
                foreach ($registrations as $registration) {
                    $normalizedReference = trim((string) $registration->payment_reference);

                    if ($duplicateReferences->contains(mb_strtolower($normalizedReference))) {
                        continue;
                    }

                    DB::table('formation_registrations')
                        ->where('id', $registration->id)
                        ->update([
                            'payment_reference_fingerprint' => hash('sha256', mb_strtoupper($normalizedReference)),
                        ]);
                }
            });

        Schema::table('formation_registrations', function (Blueprint $table) {
            $table->unique('payment_reference_fingerprint', 'formation_registrations_payment_reference_fingerprint_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('formation_registrations', function (Blueprint $table) {
            $table->dropUnique('formation_registrations_payment_reference_fingerprint_unique');
            $table->dropColumn('payment_reference_fingerprint');
        });
    }
};
