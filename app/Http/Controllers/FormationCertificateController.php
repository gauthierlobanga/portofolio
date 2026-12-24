<?php

namespace App\Http\Controllers;

use App\Actions\Formations\GenerateFormationCertificatePdf;
use App\Actions\Formations\GenerateFormationCertificateQrCode;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\UserAssessmentAttempt;
use Illuminate\Database\Eloquent\Relations\Relation;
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
            'formation.user',
            'formation.modules' => function (Relation $modules): void {
                $modules
                    ->without('projects')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->with([
                        'assessments' => function (Relation $assessments): void {
                            $assessments->where('is_active', true);
                        },
                    ]);
            },
            'registration',
            'user',
        ]);
        abort_unless($certificate->published_at !== null, 404);
        abort_unless($certificate->formation instanceof Formation, 404);

        $isValid = $certificate->isValid();
        $downloadQrCode = $qrCodeGenerator->generateDownload($certificate);
        $verificationUrl = route('certificates.verify', ['code' => $certificate->certificate_number]);

        $formation = $certificate->formation;
        $modules = $formation->modules;
        $finalExams = $formation->assessments()
            ->whereNull('formation_module_id')
            ->where('type', 'exam')
            ->where('is_active', true)
            ->get(['id', 'title', 'type', 'passing_score']);
        $assessmentIds = $modules
            ->flatMap(fn ($module) => $module->assessments->pluck('id'))
            ->merge($finalExams->pluck('id'))
            ->unique()
            ->values();

        $bestAttemptsByAssessment = $assessmentIds->isNotEmpty()
            ? UserAssessmentAttempt::query()
                ->where('user_id', $certificate->user_id)
                ->whereIn('assessment_id', $assessmentIds)
                ->where('status', 'graded')
                ->orderByDesc('score')
                ->get()
                ->groupBy('assessment_id')
                ->map(fn ($attempts) => $attempts->first())
            : collect();

        $moduleTranscriptRows = $modules->values()->map(function ($module, int $index) use ($bestAttemptsByAssessment): array {
            $assessments = $module->assessments;
            $scores = $assessments
                ->map(fn ($assessment) => $bestAttemptsByAssessment->get($assessment->getKey())?->score)
                ->filter(fn ($score): bool => $score !== null);

            $moduleScore = $scores->isNotEmpty() ? round((float) $scores->avg(), 1) : null;
            $evalLabel = $assessments->isEmpty()
                ? __('Validation pratique')
                : ($assessments->contains('type', 'exam') ? __('Examen & module') : __('Quiz et exercice'));

            return [
                'number' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'title' => $module->localized('title'),
                'evaluation' => $evalLabel,
                'score' => $moduleScore,
                'passing_score' => $assessments->isNotEmpty() ? round((float) $assessments->avg('passing_score'), 0) : 70,
            ];
        });

        $examTranscriptRows = $finalExams->values()->map(function ($exam, int $index) use ($bestAttemptsByAssessment, $modules): array {
            $attempt = $bestAttemptsByAssessment->get($exam->getKey());

            return [
                'number' => str_pad((string) ($modules->count() + $index + 1), 2, '0', STR_PAD_LEFT),
                'title' => $exam->localized('title'),
                'evaluation' => __('Examen final'),
                'score' => $attempt?->score,
                'passing_score' => round((float) $exam->passing_score, 0),
            ];
        });

        $transcriptRows = $moduleTranscriptRows->concat($examTranscriptRows)->values();

        $gradedRows = $transcriptRows->filter(fn (array $row): bool => $row['score'] !== null);
        $finalScore = $gradedRows->isNotEmpty() ? round((float) $gradedRows->avg('score'), 1) : 100.0;
        $passingThreshold = $transcriptRows->isNotEmpty()
            ? (int) round((float) $transcriptRows->avg('passing_score'))
            : 70;

        $mention = match (true) {
            $finalScore >= 90 => __('Très bien'),
            $finalScore >= 80 => __('Bien'),
            $finalScore >= 70 => __('Assez bien'),
            default => __('Validé'),
        };

        return view('formations.certificate', compact(
            'certificate',
            'isValid',
            'downloadQrCode',
            'verificationUrl',
            'transcriptRows',
            'finalScore',
            'passingThreshold',
            'mention',
        ));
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
