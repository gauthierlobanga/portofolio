<?php

namespace App\Http\Controllers;

use App\Actions\Formations\GenerateFormationCertificatePdf;
use App\Actions\Formations\GenerateFormationCertificateQrCode;
use App\Models\FormationCertificate;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormationCertificateController extends Controller
{
    public function __invoke(
        FormationCertificate $certificate,
        GenerateFormationCertificateQrCode $qrCodeGenerator,
    ): View {
        $certificate->load([
            'formation.modules' => fn (HasMany $modules): HasMany => $modules
                ->without('projects')
                ->where('is_active', true)
                ->orderBy('sort_order'),
            'registration',
            'user',
        ]);
        abort_unless($certificate->published_at !== null, 404);

        $isValid = $certificate->isValid();
        $downloadQrCode = $qrCodeGenerator->generateDownload($certificate);
        $verificationUrl = $qrCodeGenerator->verificationUrl($certificate);

        return view('formations.certificate', compact('certificate', 'isValid', 'downloadQrCode', 'verificationUrl'));
    }

    public function download(
        Request $request,
        FormationCertificate $certificate,
        GenerateFormationCertificatePdf $pdfGenerator,
    ): StreamedResponse {
        $certificate->loadMissing(['formation', 'registration', 'user']);
        abort_unless($certificate->isValid(), 404);
        $theme = $request->query('theme', 'light');
        abort_unless(in_array($theme, ['light', 'dark'], true), 404);

        $filename = 'gaudev-certificat-'.$theme.'-'.strtolower(substr($certificate->certificate_number, 0, 8)).'.pdf';
        $pdf = $pdfGenerator($certificate, $theme === 'dark');

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf;
            },
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
