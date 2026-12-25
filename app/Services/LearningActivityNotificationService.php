<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Notifications\LearningActivityAvailable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class LearningActivityNotificationService
{
    public function notifyPublicProjectCorrection(ModuleProject $project): void
    {
        $project->loadMissing('module.formation');
        $module = $project->module;
        $formation = $module?->formation;

        if (! $project->hasPublicCorrection()
            || ! $module?->is_active
            || ! $this->isPublished($formation)) {
            return;
        }

        $this->notifyRegisteredLearners(
            $formation,
            static fn (User $user): bool => $formation->canAccessLearningContent($user)
                && $formation->canAccessModuleContent($module, $user)
                && $module->prerequisitesSatisfiedFor((string) $user->getKey()),
            new LearningActivityAvailable(
                activityType: 'project_correction',
                activityId: (string) $project->getKey(),
                activityTitle: $project->title,
                formationId: (string) $formation->getKey(),
                formationTitle: $formation->title,
                title: __('Une correction pédagogique est disponible'),
                message: __('La démonstration de « :project » est publiée dans « :formation ».', [
                    'project' => $project->title,
                    'formation' => $formation->title,
                ]),
                url: route('formations.corrections.show', [
                    'formation' => $formation->slug,
                    'project' => $project->slug,
                ]),
                preferenceCategory: 'announcements',
                availableAt: now()->toIso8601String(),
            ),
        );
    }

    public function notifyNewModule(FormationModule $module): void
    {
        $module->loadMissing('formation');
        $formation = $module->formation;

        if (! $module->is_active || ! $this->isPublished($formation)) {
            return;
        }

        $this->notifyRegisteredLearners(
            $formation,
            static fn (User $user): bool => $formation->canAccessModuleContent($module, $user)
                && $module->prerequisitesSatisfiedFor((string) $user->getKey()),
            new LearningActivityAvailable(
                activityType: 'module',
                activityId: (string) $module->getKey(),
                activityTitle: $module->title,
                formationId: (string) $formation->getKey(),
                formationTitle: $formation->title,
                title: __('Un nouveau module vous attend'),
                message: __('Commencez le module « :module » dans la formation « :formation ».', [
                    'module' => $module->title,
                    'formation' => $formation->title,
                ]),
                url: route('formations.learn', array_filter([
                    'formation' => $formation->slug,
                    'module' => filled($module->slug) ? $module->slug : null,
                ])),
                preferenceCategory: 'announcements',
            ),
        );
    }

    public function notifyAssessmentIfAvailable(Assessment $assessment): void
    {
        DB::transaction(function () use ($assessment): void {
            $lockedAssessment = Assessment::query()
                ->whereKey($assessment->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedAssessment->loadMissing(['formation', 'module.formation']);

            if (! $lockedAssessment->is_active
                || $lockedAssessment->availability_notified_at !== null
                || $lockedAssessment->availabilityState() !== 'available') {
                return;
            }

            $formation = $lockedAssessment->module?->formation ?? $lockedAssessment->formation;

            if (! $this->isPublished($formation)) {
                return;
            }

            $module = $lockedAssessment->module;
            $isAdmissionAssessment = $lockedAssessment->type === 'admission';
            $registrations = $formation->registrations();

            if ($isAdmissionAssessment) {
                $registrations->whereIn('status', [
                    FormationRegistration::STATUS_PENDING,
                    FormationRegistration::STATUS_WAITLISTED,
                ]);
            } else {
                $registrations->withActiveAccess();
            }

            $assessmentLabel = match ($lockedAssessment->type) {
                'exam' => __('examen'),
                'tp' => __('travail pratique'),
                'td' => __('travail dirigé'),
                'admission' => __('test d’admission'),
                default => __('évaluation'),
            };

            $this->notifyRegisteredLearners(
                $formation,
                function (User $user) use ($lockedAssessment, $module, $formation, $isAdmissionAssessment): bool {
                    if ($isAdmissionAssessment) {
                        return true;
                    }

                    if (! $formation->canAccessLearningContent($user)) {
                        return false;
                    }

                    if ($module !== null
                        && (! $formation->canAccessModuleContent($module, $user)
                            || ! $module->prerequisitesSatisfiedFor((string) $user->getKey()))) {
                        return false;
                    }

                    return ! $lockedAssessment->requiresRegisteredParticipants()
                        || $lockedAssessment->hasActiveParticipant($user);
                },
                new LearningActivityAvailable(
                    activityType: 'assessment',
                    activityId: (string) $lockedAssessment->getKey(),
                    activityTitle: $lockedAssessment->title,
                    formationId: (string) $formation->getKey(),
                    formationTitle: $formation->title,
                    title: __('Une nouvelle :activity vous attend', ['activity' => $assessmentLabel]),
                    message: __('Préparez-vous pour « :activity » dans la formation « :formation ».', [
                        'activity' => $lockedAssessment->title,
                        'formation' => $formation->title,
                    ]),
                    url: route('assessments.take', ['assessment' => $lockedAssessment->getKey()]),
                    preferenceCategory: 'evaluations',
                    availableAt: $lockedAssessment->opens_at?->toIso8601String(),
                ),
                $registrations,
            );

            $lockedAssessment->forceFill(['availability_notified_at' => now()])->saveQuietly();
        }, attempts: 3);
    }

    /** @param Closure(User): bool $isEligible */
    private function notifyRegisteredLearners(
        Formation $formation,
        Closure $isEligible,
        LearningActivityAvailable $notification,
        Builder|HasMany|null $registrationQuery = null,
    ): void {
        $registrations = $registrationQuery ?? $formation->registrations()->withActiveAccess();

        $registrations
            ->whereHas('user', fn (Builder $users): Builder => $users
                ->where('is_active', true)
                ->whereNotNull('email_verified_at'))
            ->with('user')
            ->orderBy('id')
            ->chunkById(200, function ($registrationChunk) use ($isEligible, $notification): void {
                $recipients = $registrationChunk
                    ->pluck('user')
                    ->filter(fn (mixed $user): bool => $user instanceof User && $isEligible($user))
                    ->unique(fn (User $user): string => (string) $user->getKey())
                    ->values();

                if ($recipients->isNotEmpty()) {
                    Notification::send($recipients, $notification);
                }
            });
    }

    private function isPublished(?Formation $formation): bool
    {
        return $formation !== null
            && $formation->is_active
            && $formation->published_at !== null
            && $formation->published_at->lte(now());
    }
}
