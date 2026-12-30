<?php

namespace App\Actions\Formations;

use App\Models\FormationModule;
use App\Models\UserAssessmentAttempt;
use App\Notifications\ModuleProjectSubmissionReminder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotifyLearnerOfModuleProjectSubmission
{
    public function __invoke(UserAssessmentAttempt $attempt): void
    {
        $attempt->loadMissing('user', 'assessment.module.formation');
        $learner = $attempt->user;
        $assessment = $attempt->assessment;
        $module = $assessment->module;

        if (! $module instanceof FormationModule
            || ! in_array($attempt->status, ['completed', 'graded'], true)
            || $attempt->competition_announcement_id !== null
            || $assessment->type === 'admission') {
            return;
        }

        $formation = $module->formation;

        if (! $formation->is_active
            || $formation->published_at === null
            || $formation->published_at->isFuture()
            || ! $formation->canAccessModuleContent($module, $learner)
            || ! $module->prerequisitesSatisfiedFor((string) $learner->getKey())) {
            return;
        }

        $projects = $module->projects()
            ->where('is_mandatory', true)
            ->whereDoesntHave('submissions', fn (Builder $submissions): Builder => $submissions
                ->where('user_id', $learner->getKey()))
            ->get();

        if ($projects->isEmpty()) {
            return;
        }

        $trainerName = $formation->user->name ?? __('Votre formateur');
        $alreadyNotifiedProjectIds = $learner->notifications()
            ->where('type', ModuleProjectSubmissionReminder::class)
            ->where('data->automatic', true)
            ->latest()
            ->limit(100)
            ->pluck('data->project_id')
            ->map(fn (mixed $projectId): string => (string) $projectId)
            ->all();

        foreach ($projects as $project) {
            if (in_array((string) $project->getKey(), $alreadyNotifiedProjectIds, true)) {
                continue;
            }

            try {
                $learner->notify(new ModuleProjectSubmissionReminder(
                    $project,
                    $assessment,
                    $trainerName,
                    automatic: true,
                ));
            } catch (Throwable $exception) {
                Log::warning('L’évaluation est enregistrée, mais le rappel du projet n’a pas pu être envoyé.', [
                    'attempt_id' => $attempt->getKey(),
                    'project_id' => $project->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        }
    }
}
