<?php

namespace App\Actions\Formations;

use App\Models\FormationCertificate;
use App\Models\FormationModule;
use Endroid\QrCode\Matrix\MatrixInterface;
use Illuminate\Support\Collection;

class GenerateFormationCertificatePdf
{
    private const PAGE_WIDTH = 842;

    private const PAGE_HEIGHT = 595;

    public function __construct(private GenerateFormationCertificateQrCode $qrCodeGenerator) {}

    public function __invoke(FormationCertificate $certificate, bool $darkMode = false): string
    {
        $certificate->loadMissing(['formation', 'registration', 'user']);

        $applicationName = trim((string) config('app.name', 'Gaudev')) ?: 'Gaudev';
        $formationTitle = $certificate->formation?->title ?: 'Formation';
        $learnerName = $certificate->user?->name ?: 'Apprenant';
        $issuedAt = $certificate->issued_at?->locale('fr')->translatedFormat('d F Y') ?: 'Date indisponible';
        $verificationUrl = $this->qrCodeGenerator->verificationUrl($certificate);
        $downloadUrl = $this->qrCodeGenerator->downloadUrl($certificate);
        $isValid = $certificate->isValid();
        $palette = $this->palette($darkMode);
        $modules = $certificate->formation?->modules()
            ->without('projects')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'formation_id', 'title', 'sort_order']) ?? collect();

        $commands = [
            $this->rectangle(0, 0, self::PAGE_WIDTH, self::PAGE_HEIGHT, $palette['page']),
            $this->rectangle(18, 18, 240, 559, $palette['panel']),
            $this->rectangle(18, 18, 806, 559, null, $palette['border'], 0.8),
            $this->line(258, 19, 258, 576, $palette['border'], 0.8),
            $this->rectangle(688, 269, 132, 66, $palette['watermarkBar']),
            $this->rectangle(751, 239, 69, 30, $palette['watermarkBar']),
            $this->text(668, 154, 'G', 348, 'F2', true, $palette['watermark']),
            ...$this->seal(138, 514, $palette),
            $this->text(138, 450, sprintf('%d MODULES VALIDÉS', $modules->count()), 8, 'F2', true, $palette['accent']),
            $this->text(32, 318, 'PROGRAMME & MODULES VALIDÉS', 7.4, 'F2', false, $palette['muted']),
            $this->line(32, 309, 244, 309, $palette['border'], 0.7),
            ...$this->moduleList($modules, $palette),
            $this->line(32, 56, 244, 56, $palette['border'], 0.7),
            $this->text(32, 38, $this->hostName(), 7, 'F1', false, $palette['muted']),
            $this->text(244, 38, $isValid ? 'CERTIFIÉ' : 'NON VALIDE', 7, 'F2', false, $isValid ? $palette['accent'] : $palette['danger']),
            ...$this->brandHeader($applicationName, $palette),
            $this->text(302, 407, $issuedAt, 9, 'F1', false, $palette['muted']),
        ];

        $learnerLines = $this->wrapText($learnerName, 38);
        $learnerStartY = count($learnerLines) > 1 ? 380 : 367;
        $learnerFontSize = count($learnerLines) > 2 ? 19 : 25;

        foreach ($learnerLines as $lineIndex => $line) {
            $commands[] = $this->text(302, $learnerStartY - ($lineIndex * 25), $line, $learnerFontSize, 'F2', false, $palette['foreground']);
        }

        $learnerLastY = $learnerStartY - ((count($learnerLines) - 1) * 25);
        $programLineY = $learnerLastY - 28;
        $commands[] = $this->text(302, $programLineY, 'a complété avec succès le programme de spécialisation professionnelle', 10.5, 'F1', false, $palette['muted']);

        $formationLines = $this->wrapText($formationTitle, 48);
        $formationFontSize = count($formationLines) > 2 ? 15 : 17;
        $formationLineHeight = $formationFontSize + 4;
        $formationStartY = $programLineY - 31;

        foreach ($formationLines as $lineIndex => $line) {
            $commands[] = $this->text(302, $formationStartY - ($lineIndex * $formationLineHeight), $line, $formationFontSize, 'F2', false, $palette['foreground']);
        }

        $formationLastY = $formationStartY - ((count($formationLines) - 1) * $formationLineHeight);
        $accentLineY = $formationLastY - 17;
        $commands[] = $this->rectangle(302, $accentLineY, 48, 2.5, $palette['accent']);

        $paragraph = 'Ce certificat atteste que le titulaire a validé avec succès l’ensemble des modules théoriques et pratiques dispensés par '.$applicationName.'.';
        $paragraphLines = $this->wrapText($paragraph, 91);

        foreach ($paragraphLines as $lineIndex => $line) {
            $commands[] = $this->text(302, $accentLineY - 23 - ($lineIndex * 13), $line, 8.8, 'F1', false, $palette['muted']);
        }

        $commands[] = $this->line(302, 128, 820, 128, $palette['border'], 0.7);
        $commands[] = $this->text(302, 92, 'Direction Pédagogique', 8.5, 'F2', false, $palette['foreground']);
        $commands[] = $this->text(302, 75, $applicationName.' — GauDev', 8, 'F1', false, $palette['muted']);
        $commands[] = $this->text(302, 58, 'Émetteur du certificat', 7, 'F1', false, $palette['muted']);
        $commands[] = $this->text(530, 101, 'SCANNER POUR TÉLÉCHARGER LE PDF', 6.2, 'F2', false, $palette['muted']);
        $commands[] = $this->text(530, 86, $downloadUrl, 5.2, 'F1', false, $palette['accent']);
        $commands[] = $this->text(530, 71, 'VÉRIFICATION : '.$verificationUrl, 5.2, 'F1', false, $palette['muted']);
        $commands[] = $this->text(530, 57, 'ID : '.$certificate->certificate_number, 6.3, 'F2', false, $palette['muted']);
        $commands[] = $this->qrCode($this->qrCodeGenerator->downloadMatrix($certificate), 765, 52, 58);

        return $this->assemble(implode("\n", $commands));
    }

    /** @return array{page: string, panel: string, border: string, foreground: string, muted: string, accent: string, watermark: string, watermarkBar: string, danger: string, logoBackground: string, logoForeground: string} */
    private function palette(bool $darkMode): array
    {
        if ($darkMode) {
            return [
                'page' => '0.02 0.04 0.03',
                'panel' => '0.035 0.085 0.06',
                'border' => '0.07 0.22 0.15',
                'foreground' => '0.92 0.96 0.94',
                'muted' => '0.56 0.65 0.61',
                'accent' => '0.05 0.72 0.51',
                'watermark' => '0.035 0.12 0.085',
                'watermarkBar' => '0.025 0.20 0.13',
                'danger' => '0.95 0.36 0.42',
                'logoBackground' => '0.025 0.055 0.04',
                'logoForeground' => '0.96 0.985 0.97',
            ];
        }

        return [
            'page' => '0.995 0.999 0.997',
            'panel' => '0.94 0.97 0.95',
            'border' => '0.79 0.87 0.83',
            'foreground' => '0.04 0.10 0.08',
            'muted' => '0.34 0.43 0.39',
            'accent' => '0.02 0.58 0.40',
            'watermark' => '0.94 0.975 0.955',
            'watermarkBar' => '0.90 0.965 0.935',
            'danger' => '0.72 0.14 0.20',
            'logoBackground' => '0.015 0.05 0.035',
            'logoForeground' => '0.995 0.999 0.997',
        ];
    }

    /** @param array{page: string, panel: string, border: string, foreground: string, muted: string, accent: string, watermark: string, watermarkBar: string, danger: string, logoBackground: string, logoForeground: string} $palette
     * @return list<string>
     */
    private function seal(float $centerX, float $centerY, array $palette): array
    {
        return [
            $this->circle($centerX, $centerY, 47, null, $palette['foreground'], 0.9, true),
            $this->circle($centerX, $centerY, 42, $palette['logoBackground'], $palette['foreground'], 0.8),
            $this->circle($centerX, $centerY, 38.5, null, $palette['accent'], 1.4),
            $this->circle($centerX, $centerY, 26.5, $palette['logoBackground'], $palette['border'], 0.8),
            $this->arcText('PROFESSIONAL CERTIFICATE', $centerX, $centerY, 34, 4.5, $palette['logoForeground'], 153, 27),
            $this->arcText('GAUDEV CERTIFIED', $centerX, $centerY, 34, 4.5, $palette['accent'], 207, 333),
            $this->text($centerX, $centerY - 9, 'G', 31, 'F2', true, $palette['logoForeground']),
            $this->rectangle($centerX + 1, $centerY + 5, 11, 3, $palette['accent']),
        ];
    }

    /** @param array{page: string, panel: string, border: string, foreground: string, muted: string, accent: string, watermark: string, watermarkBar: string, danger: string, logoBackground: string, logoForeground: string} $palette
     * @return list<string>
     */
    private function brandHeader(string $applicationName, array $palette): array
    {
        $subtitle = 'Applications web, logiciels métier et ERP sur mesure.';

        return [
            $this->rectangle(302, 548, 30, 30, $palette['logoBackground']),
            $this->text(317, 555, 'G', 18, 'F2', true, $palette['logoForeground']),
            $this->rectangle(319, 563, 8, 2.5, $palette['accent']),
            $this->text(341, 560, $applicationName, 15, 'F2', false, $palette['foreground']),
            $this->text(341, 547, $subtitle, 7, 'F1', false, $palette['muted']),
            $this->rectangle(587, 552, 233, 18, $palette['panel'], $palette['border'], 0.6),
            $this->text(703.5, 558, 'CERTIFICAT DE FORMATION PROFESSIONNELLE', 7.2, 'F2', true, $palette['accent']),
        ];
    }

    /** @param Collection<int, FormationModule> $modules
     * @param  array{page: string, panel: string, border: string, foreground: string, muted: string, accent: string, watermark: string, watermarkBar: string, danger: string, logoBackground: string, logoForeground: string}  $palette
     * @return list<string>
     */
    private function moduleList($modules, array $palette): array
    {
        $moduleCount = $modules->count();
        $displayedModules = $modules->take(12);
        $fontSize = $moduleCount > 8 ? 7 : 8.2;
        $lineHeight = $fontSize + 2;
        $rowGap = $moduleCount > 8 ? 1.2 : 4;
        $cursorY = 291;
        $commands = [];

        foreach ($displayedModules as $index => $module) {
            $lines = array_slice($this->wrapText($module->title, 43), 0, 2);
            $badgeY = $cursorY - (($lineHeight * count($lines)) / 2) + 1;
            $commands[] = $this->circle(38, $badgeY, 5.2, $palette['accent'], null, 0);
            $commands[] = $this->text(38, $badgeY - 2.2, (string) ($index + 1), 5.5, 'F2', true, $palette['panel']);

            foreach ($lines as $lineIndex => $line) {
                $commands[] = $this->text(49, $cursorY - ($lineIndex * $lineHeight), $line, $fontSize, 'F1', false, $palette['foreground']);
            }

            $cursorY -= ($lineHeight * count($lines)) + $rowGap;
        }

        $remainingModules = $moduleCount - $displayedModules->count();

        if ($remainingModules > 0) {
            $commands[] = $this->text(49, $cursorY, '+ '.$remainingModules.' autres modules validés', 6.6, 'F2', false, $palette['accent']);
        }

        return $commands;
    }

    /** @param array{page: string, panel: string, border: string, foreground: string, muted: string, accent: string, watermark: string, watermarkBar: string, danger: string} $palette */
    private function circle(float $centerX, float $centerY, float $radius, ?string $fill, ?string $stroke, float $strokeWidth, bool $dashed = false): string
    {
        $control = $radius * 0.55228475;
        $path = sprintf(
            '%s %s m %s %s %s %s %s %s c %s %s %s %s %s %s c %s %s %s %s %s %s c %s %s %s %s %s %s c h',
            $this->number($centerX + $radius),
            $this->number($centerY),
            $this->number($centerX + $radius),
            $this->number($centerY + $control),
            $this->number($centerX + $control),
            $this->number($centerY + $radius),
            $this->number($centerX),
            $this->number($centerY + $radius),
            $this->number($centerX - $control),
            $this->number($centerY + $radius),
            $this->number($centerX - $radius),
            $this->number($centerY + $control),
            $this->number($centerX - $radius),
            $this->number($centerY),
            $this->number($centerX - $radius),
            $this->number($centerY - $control),
            $this->number($centerX - $control),
            $this->number($centerY - $radius),
            $this->number($centerX),
            $this->number($centerY - $radius),
            $this->number($centerX + $control),
            $this->number($centerY - $radius),
            $this->number($centerX + $radius),
            $this->number($centerY - $control),
            $this->number($centerX + $radius),
            $this->number($centerY),
        );
        $commands = [];

        if ($fill !== null) {
            $commands[] = $fill.' rg '.$path.' f';
        }

        if ($stroke !== null) {
            $dashPattern = $dashed ? '[1.4 1.8] 0 d ' : '';
            $resetDashPattern = $dashed ? ' [] 0 d' : '';

            $commands[] = $dashPattern.$stroke.' RG '.$this->number($strokeWidth).' w '.$path.' S'.$resetDashPattern;
        }

        return implode("\n", $commands);
    }

    private function arcText(string $value, float $centerX, float $centerY, float $radius, float $fontSize, string $color, float $startAngle, float $endAngle): string
    {
        $letters = mb_str_split(mb_strtoupper($value));
        $step = count($letters) > 1 ? ($endAngle - $startAngle) / (count($letters) - 1) : 0;
        $commands = [];

        foreach ($letters as $index => $letter) {
            $angle = deg2rad($startAngle + ($step * $index));
            $rotation = deg2rad($startAngle + ($step * $index) - 90);
            $x = $centerX + (cos($angle) * $radius) - (cos($rotation) * $fontSize * 0.25);
            $y = $centerY + (sin($angle) * $radius) - (sin($rotation) * $fontSize * 0.25);
            $a = cos($rotation);
            $b = sin($rotation);

            $commands[] = sprintf(
                '%s rg BT /F2 %s Tf %s %s %s %s %s %s Tm (%s) Tj ET',
                $color,
                $this->number($fontSize),
                $this->number($a),
                $this->number($b),
                $this->number(-$b),
                $this->number($a),
                $this->number($x),
                $this->number($y),
                $this->escapeText($this->encodeText($letter)),
            );
        }

        return implode("\n", $commands);
    }

    private function rectangle(float $x, float $y, float $width, float $height, ?string $fill, ?string $stroke = null, float $strokeWidth = 0): string
    {
        $command = '';

        if ($fill !== null) {
            $command = $fill.' rg '.$this->number($x).' '.$this->number($y).' '.$this->number($width).' '.$this->number($height).' re f';
        }

        if ($stroke !== null) {
            $command .= ($command === '' ? '' : "\n").$stroke.' RG '.$this->number($strokeWidth).' w '.$this->number($x).' '.$this->number($y).' '.$this->number($width).' '.$this->number($height).' re S';
        }

        return $command;
    }

    private function line(float $x1, float $y1, float $x2, float $y2, string $color, float $width): string
    {
        return sprintf('%s RG %s w %s %s m %s %s l S', $color, $this->number($width), $this->number($x1), $this->number($y1), $this->number($x2), $this->number($y2));
    }

    private function text(float $x, float $y, string $value, float $fontSize, string $font, bool $center = false, string $color = '0.04 0.10 0.08'): string
    {
        $encoded = $this->encodeText($value);

        if ($center) {
            $x -= $this->estimateTextWidth($encoded, $fontSize) / 2;
        }

        return sprintf(
            '%s rg BT /%s %s Tf %s %s Td (%s) Tj ET',
            $color,
            $font,
            $this->number($fontSize),
            $this->number($x),
            $this->number($y),
            $this->escapeText($encoded),
        );
    }

    private function qrCode(MatrixInterface $matrix, float $x, float $y, float $size): string
    {
        $scale = $size / $matrix->getOuterSize();
        $moduleSize = $matrix->getBlockSize() * $scale;
        $margin = $matrix->getMarginLeft() * $scale;
        $commands = [
            sprintf('1 1 1 rg %s %s %s %s re f', $this->number($x), $this->number($y), $this->number($size), $this->number($size)),
            '0.02 0.08 0.06 rg',
        ];

        for ($row = 0; $row < $matrix->getBlockCount(); $row++) {
            for ($column = 0; $column < $matrix->getBlockCount(); $column++) {
                if ($matrix->getBlockValue($row, $column) !== 1) {
                    continue;
                }

                $moduleX = $x + $margin + ($column * $moduleSize);
                $moduleY = $y + $size - $margin - (($row + 1) * $moduleSize);
                $commands[] = sprintf('%s %s %s %s re f', $this->number($moduleX), $this->number($moduleY), $this->number($moduleSize), $this->number($moduleSize));
            }
        }

        return implode("\n", $commands);
    }

    /** @return list<string> */
    private function wrapText(string $value, int $maxCharacters): array
    {
        $words = preg_split('/\s+/u', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $line = '';

        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;

            if ($line !== '' && mb_strlen($candidate) > $maxCharacters) {
                $lines[] = $line;
                $line = $word;

                continue;
            }

            $line = $candidate;
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines === [] ? [''] : $lines;
    }

    private function hostName(): string
    {
        $publicUrl = config('services.formation_certificates.public_url') ?: config('app.url');
        $host = parse_url((string) $publicUrl, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : (string) config('app.name', 'Gaudev');
    }

    private function encodeText(string $value): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);

        return $encoded === false ? mb_convert_encoding($value, 'Windows-1252', 'UTF-8') : $encoded;
    }

    private function escapeText(string $value): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]/', ' ', $value) ?? '';

        return strtr($value, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    }

    private function estimateTextWidth(string $value, float $fontSize): float
    {
        $width = 0;

        foreach (str_split($value) as $character) {
            $width += match ($character) {
                ' ' => 278,
                'i', 'l', '!' => 222,
                'I', '|', '.', ',', ':', ';' => 278,
                'f', 't', 'r' => 333,
                'm', 'w', 'M', 'W' => 778,
                'A', 'B', 'D', 'E', 'F', 'H', 'K', 'N', 'P', 'R', 'S', 'T', 'V', 'X', 'Y', 'Z' => 667,
                default => 556,
            };
        }

        return ($width / 1000) * $fontSize;
    }

    private function assemble(string $content): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream",
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $objectNumber = $index + 1;
            $pdf .= "{$objectNumber} 0 obj\n{$object}\nendobj\n";
        }

        $crossReferenceOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$crossReferenceOffset}\n%%EOF";

        return $pdf;
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
