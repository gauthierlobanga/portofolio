<?php

namespace App\Actions\Formations;

use App\Models\FormationCertificate;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\RewardTransaction;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use App\Notifications\CertificatePublished;
use App\Services\RewardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class IssueFormationCertificate
{
    public function __invoke(FormationRegistration $registration): ?FormationCertificate
    {
        $wasPublished = false;

        $certificate = DB::transaction(function () use ($registration, &$wasPublished): ?FormationCertificate {
            $registration = FormationRegistration::query()
                ->lockForUpdate()
                ->with(['formation', 'user'])
                ->find($registration->getKey());

            if (! $registration || ! $registration->hasActiveAccess()) {
                return null;
            }

            $formation = $registration->formation;

            if (! $formation || ! $formation->canAccessLearningContent($registration->user)) {
                return null;
            }

            $activeModuleIds = $formation
                ->modules()
                ->where('is_active', true)
                ->pluck('id');

            if ($activeModuleIds->isEmpty()) {
                return null;
            }

            $completedModuleCount = UserModuleProgress::query()
                ->where('user_id', $registration->user_id)
                ->whereIn('formation_module_id', $activeModuleIds)
                ->where('status', 'completed')
                ->count();

            if ($completedModuleCount !== $activeModuleIds->count()) {
                return null;
            }

            $finalAssessmentIds = $formation->assessments()
                ->where('is_active', true)
                ->where('type', 'exam')
                ->whereNull('formation_module_id')
                ->pluck('id');

            if ($finalAssessmentIds->isEmpty()) {
                return null;
            }

            $passedFinalAssessmentCount = UserAssessmentAttempt::query()
                ->where('user_id', $registration->user_id)
                ->whereIn('assessment_id', $finalAssessmentIds)
                ->where('status', 'graded')
                ->where('passed', true)
                ->whereHas('assessment', fn ($query) => $query->whereColumn('user_assessment_attempts.score', '>=', 'assessments.passing_score'))
                ->distinct('assessment_id')
                ->count('assessment_id');

            if ($passedFinalAssessmentCount !== $finalAssessmentIds->count()) {
                return null;
            }

            $finalProjectIds = ModuleProject::query()
                ->where('is_final_evidence', true)
                ->whereHas('module', fn ($query) => $query->where('formation_id', $formation->getKey())->where('is_active', true))
                ->pluck('id');

            if ($finalProjectIds->isNotEmpty()) {
                $gradedFinalProjectIds = UserProjectSubmission::query()
                    ->where('user_id', $registration->user_id)
                    ->whereIn('module_project_id', $finalProjectIds)
                    ->where('status', UserProjectSubmission::STATUS_GRADED)
                    ->distinct()
                    ->pluck('module_project_id');

                if ($finalProjectIds->diff($gradedFinalProjectIds)->isNotEmpty()) {
                    return null;
                }
            }

            $certificate = FormationCertificate::query()->firstOrCreate(
                ['formation_registration_id' => $registration->getKey()],
                [
                    'formation_id' => $registration->formation_id,
                    'user_id' => $registration->user_id,
                    'certificate_number' => Str::upper(Str::random(32)),
                    'issued_at' => now(),
                    'published_at' => now(),
                ],
            );

            if ($certificate->revoked_at !== null) {
                return $certificate;
            }

            if ($certificate->published_at === null) {
                $certificate->forceFill(['published_at' => now()])->save();
                $wasPublished = true;
            } else {
                $wasPublished = $certificate->wasRecentlyCreated;
            }

            return $certificate;
        }, attempts: 3);

        if (! $certificate || ! $wasPublished || $certificate->revoked_at !== null) {
            return $certificate;
        }

        $certificate->loadMissing(['formation', 'user']);
        try {
            $certificate->user->notify(new CertificatePublished($certificate));
        } catch (Throwable $exception) {
            Log::warning('Le certificat est publié, mais sa notification a échoué.', [
                'certificate_id' => $certificate->getKey(),
                'exception' => $exception::class,
            ]);
        }

        app(RewardService::class)->awardPoints(
            user: $certificate->user,
            points: RewardService::POINTS_CERTIFICATE_EARNED,
            actionType: RewardTransaction::ACTION_CERTIFICATE_EARNED,
            description: __('Certificat obtenu : :title', ['title' => $certificate->formation?->title ?? __('Formation')]),
            source: $certificate,
            idempotencyKey: 'certificate_earned:'.$certificate->getKey(),
            recordDailyStreak: true,
        );

        return $certificate;
    }
}
