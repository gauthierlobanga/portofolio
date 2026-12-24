<?php

namespace Database\Seeders;

use App\Actions\Formations\IssueFormationCertificate;
use App\Models\FormationRegistration;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class FormationCertificateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $issuer = app(IssueFormationCertificate::class);

        FormationRegistration::query()
            ->where('status', FormationRegistration::STATUS_APPROVED)
            ->whereIn('payment_status', [
                FormationRegistration::PAYMENT_FREE,
                FormationRegistration::PAYMENT_PAID,
            ])
            ->chunkById(100, function (Collection $registrations) use ($issuer): void {
                foreach ($registrations as $registration) {
                    $issuer($registration);
                }
            });
    }
}
