<?php

namespace App\Actions\Formations;

use App\Models\FormationCertificate;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Matrix\MatrixInterface;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\SvgWriter;

class GenerateFormationCertificateQrCode
{
    public function generate(FormationCertificate $certificate): string
    {
        return $this->build($this->verificationUrl($certificate))->getDataUri();
    }

    public function generateDownload(FormationCertificate $certificate, bool $darkMode = false): string
    {
        return $this->build($this->downloadUrl($certificate, $darkMode))->getDataUri();
    }

    public function verificationUrl(FormationCertificate $certificate): string
    {
        return $this->routeUrl('formations.certificates.show', ['certificate' => $certificate->certificate_number]);
    }

    public function downloadUrl(FormationCertificate $certificate, bool $darkMode = false): string
    {
        $parameters = ['certificate' => $certificate->certificate_number];

        if ($darkMode) {
            $parameters['theme'] = 'dark';
        }

        return $this->routeUrl('formations.certificates.download', $parameters);
    }

    public function verificationMatrix(FormationCertificate $certificate): MatrixInterface
    {
        return $this->build($this->verificationUrl($certificate))->getMatrix();
    }

    public function downloadMatrix(FormationCertificate $certificate): MatrixInterface
    {
        return $this->build($this->downloadUrl($certificate))->getMatrix();
    }

    /** @param array<string, string> $parameters */
    private function routeUrl(string $routeName, array $parameters): string
    {
        $publicUrl = trim((string) config('services.formation_certificates.public_url', ''));

        if ($publicUrl === '') {
            return route($routeName, $parameters);
        }

        return rtrim($publicUrl, '/').route($routeName, $parameters, false);
    }

    private function build(string $url): ResultInterface
    {
        return Builder::create()
            ->writer(new SvgWriter)
            ->data($url)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::High)
            ->size(240)
            ->margin(12)
            ->build();
    }
}
