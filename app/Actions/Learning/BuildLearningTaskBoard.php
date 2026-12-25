<?php

namespace App\Actions\Learning;

use App\Models\AnnouncementRegistration;
use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

final class BuildLearningTaskBoard
{
    /** @return array{role: string, sections: list<array{key: string, title: string, description: string, icon: string, tasks: list<array<string, string|null>>}>, total: int} */
    public function for(User $user): array
    {
        return $user->canAccessTrainerDashboard()
            ? $this->forTrainer($user)
            : $this->forLearner($user);
    }

    /** @return array{role: string, sections: list<array{key: string, title: string, description: string, icon: string, tasks: list<array<string, string|null>>}>, total: int} */
    private function forLearner(User $user): array
    {
        $user->loadMissing('subscriptions');
        $hasPremiumAccess = $user->hasActivePremiumSubscription();
        $registrations = FormationRegistration::query()
            ->withActiveAccess()
            ->whereBelongsTo($user, 'user')
            ->get();
        $registrationByFormation = $registrations->keyBy('formation_id');
        $formations = Formation::query()
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->when(! $hasPremiumAccess, fn (Builder $query): Builder => $query->whereIn('id', $registrations->pluck('formation_id')))
            ->orderBy('title')
            ->limit(100)
            ->get(['id', 'title', 'slug', 'is_active', 'published_at']);
        $accessibleFormations = $formations
            ->filter(fn (Formation $formation): bool => $formation->canAccessLearningContent($user))
            ->keyBy(fn (Formation $formation): string => (string) $formation->getKey());
        $formationIds = $accessibleFormations->keys();

        $moduleTasks = [];

        if ($formationIds->isNotEmpty()) {
            $modules = FormationModule::query()
                ->where('is_active', true)
                ->whereIn('formation_id', $formationIds)
                ->with('formation:id,title,slug,is_active,published_at')
                ->orderBy('sort_order')
                ->limit(150)
                ->get();
            $moduleProgress = UserModuleProgress::query()
                ->whereBelongsTo($user, 'user')
                ->whereIn('formation_module_id', $modules->modelKeys())
                ->get(['formation_module_id', 'status'])
                ->keyBy('formation_module_id');

            foreach ($modules as $module) {
                $formation = $module->formation;

                if (! $formation instanceof Formation) {
                    continue;
                }

                if (! $module->prerequisitesSatisfiedFor((string) $user->getKey())) {
                    continue;
                }

                if ($moduleProgress->get($module->getKey())?->status === 'completed') {
                    continue;
                }

                $moduleTasks[] = $this->task(
                    title: $module->title,
                    context: $formation->title,
                    status: $moduleProgress->has($module->getKey()) ? __('À continuer') : __('À découvrir'),
                    url: route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]),
                    icon: 'book-open',
                    date: null,
                    dateLabel: __('Progression'),
                );
            }
        }
        $projectTasks = [];

        if ($formationIds->isNotEmpty()) {
            $projects = ModuleProject::query()
                ->with([
                    'module.formation',
                    'submissions' => fn (HasMany $query): HasMany => $query
                        ->whereBelongsTo($user, 'user')
                        ->latest('created_at'),
                ])
                ->whereHas('module', fn (Builder $query): Builder => $query
                    ->where('is_active', true)
                    ->whereIn('formation_id', $formationIds))
                ->whereDoesntHave('submissions', fn (Builder $query): Builder => $query
                    ->whereBelongsTo($user, 'user')
                    ->whereIn('status', [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED]))
                ->orderBy('created_at')
                ->limit(75)
                ->get();

            foreach ($projects as $project) {
                $module = $project->module;
                $formation = $module?->formation;

                if (! $module instanceof FormationModule || ! $formation instanceof Formation) {
                    continue;
                }

                $registration = $registrationByFormation->get($formation->getKey());

                if (! $formation->is_active || $formation->published_at?->isPast() !== true
                    || ! $formation->canAccessModuleContent($module, $user)
                    || ! $module->prerequisitesSatisfiedFor((string) $user->getKey())) {
                    continue;
                }

                $submission = $project->submissions->first();
                $deadline = $registration?->created_at?->copy()->addDays(max(1, (int) ($project->deadline_days ?? 7)));
                $type = ModuleProject::activityTypes()[$project->activity_type] ?? __('Travail');

                $projectTasks[] = $this->task(
                    title: $project->title,
                    context: $formation->title.' · '.$module->title.' · '.$type,
                    status: $submission?->status === UserProjectSubmission::STATUS_REJECTED ? __('À reprendre') : __('À rendre'),
                    url: route('formations.projects.show', ['formation' => $formation->slug, 'project' => $project->slug]),
                    icon: 'code-bracket',
                    date: $deadline,
                    dateLabel: __('Échéance'),
                );
            }
        }

        $assessmentTasks = [];

        if ($formationIds->isNotEmpty()) {
            $assessments = Assessment::query()
                ->where('is_active', true)
                ->where('type', '!=', 'admission')
                ->where(function (Builder $query) use ($formationIds): void {
                    $query->whereIn('formation_id', $formationIds)
                        ->orWhereHas('module', fn (Builder $modules): Builder => $modules
                            ->where('is_active', true)
                            ->whereIn('formation_id', $formationIds));
                })
                ->with(['formation', 'module.formation'])
                ->orderBy('opens_at')
                ->limit(100)
                ->get();
            $attempts = UserAssessmentAttempt::query()
                ->whereBelongsTo($user, 'user')
                ->whereIn('assessment_id', $assessments->modelKeys())
                ->latest('created_at')
                ->get()
                ->groupBy('assessment_id');

            foreach ($assessments as $assessment) {
                $attempt = $attempts->get($assessment->getKey())?->first();
                $formation = $assessment->formation_module_id !== null
                    ? $assessment->module?->formation
                    : $assessment->formation;

                if (! $formation instanceof Formation || ! $formation->is_active || $formation->published_at?->isPast() !== true) {
                    continue;
                }

                if ($attempt?->status === 'started') {
                    $assessmentTasks[] = $this->task(
                        title: $assessment->title,
                        context: $formation->title,
                        status: __('À terminer'),
                        url: route('assessments.take', $assessment),
                        icon: 'clipboard-document-check',
                        date: $assessment->closes_at,
                        dateLabel: __('Clôture'),
                    );

                    continue;
                }

                if ($attempt?->status === 'completed') {
                    $assessmentTasks[] = $this->task(
                        title: $assessment->title,
                        context: $formation->title,
                        status: __('En correction'),
                        url: route('dashboard.assessments.result', ['assessment' => $assessment, 'resultAttempt' => $attempt]),
                        icon: 'clock',
                        date: $attempt->completed_at,
                        dateLabel: __('Soumise'),
                    );

                    continue;
                }

                if (! $attempt && $assessment->availabilityState() === 'available' && $assessment->isAvailableFor($user)) {
                    $assessmentTasks[] = $this->task(
                        title: $assessment->title,
                        context: $formation->title,
                        status: __('À commencer'),
                        url: route('assessments.take', $assessment),
                        icon: 'clipboard-document-check',
                        date: $assessment->closes_at,
                        dateLabel: __('Clôture'),
                    );
                }
            }
        }

        $competitionTasks = [];

        $registrations = AnnouncementRegistration::query()
            ->with('announcement')
            ->whereBelongsTo($user, 'user')
            ->whereNull('competition_submission_submitted_at')
            ->whereHas('announcement', fn (Builder $query): Builder => $query
                ->where('event_type', 'competition')
                ->where('is_active', true))
            ->latest('created_at')
            ->limit(50)
            ->get();

        foreach ($registrations as $registration) {
            $announcement = $registration->announcement;

            if ($announcement === null) {
                continue;
            }

            $deadline = $announcement->competition_submission_deadline ?? $announcement->event_ends_at;

            if ($deadline !== null && ! $deadline->isFuture()) {
                continue;
            }

            $competitionTasks[] = $this->task(
                title: $announcement->title,
                context: __('Concours · dépôt de votre participation'),
                status: __('À soumettre'),
                url: route('concours.show', $announcement),
                icon: 'trophy',
                date: $deadline,
                dateLabel: __('Échéance'),
            );
        }

        return $this->board('learner', [
            ['key' => 'modules', 'title' => __('Parcours de formation'), 'description' => __('Modules accessibles à découvrir ou à poursuivre.'), 'icon' => 'book-open', 'tasks' => $moduleTasks],
            ['key' => 'projects', 'title' => __('Formations et travaux pratiques'), 'description' => __('Travaux à remettre ou à reprendre dans vos formations.'), 'icon' => 'academic-cap', 'tasks' => $projectTasks],
            ['key' => 'assessments', 'title' => __('Évaluations'), 'description' => __('Évaluations à commencer, terminer ou dont le résultat est en attente.'), 'icon' => 'clipboard-document-check', 'tasks' => $assessmentTasks],
            ['key' => 'competitions', 'title' => __('Concours'), 'description' => __('Participations inscrites qui attendent encore votre dépôt.'), 'icon' => 'trophy', 'tasks' => $competitionTasks],
        ]);
    }

    /** @return array{role: string, sections: list<array{key: string, title: string, description: string, icon: string, tasks: list<array<string, string|null>>}>, total: int} */
    private function forTrainer(User $user): array
    {
        $isManager = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $formationIds = Formation::query()
            ->when(! $isManager, fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
            ->pluck('id');
        $projectTasks = UserProjectSubmission::query()
            ->with(['user', 'project.module.formation'])
            ->where('status', UserProjectSubmission::STATUS_SUBMITTED)
            ->when(! $isManager, fn (Builder $query): Builder => $query->whereHas('project.module.formation', fn (Builder $formations): Builder => $formations->where('user_id', $user->getKey())))
            ->orderBy('submitted_at')
            ->limit(75)
            ->get()
            ->map(function (UserProjectSubmission $submission): ?array {
                $project = $submission->project;
                $formation = $project?->module?->formation;
                $learner = $submission->user;

                if (! $project instanceof ModuleProject || ! $formation instanceof Formation || ! $learner instanceof User) {
                    return null;
                }

                return $this->task(
                    title: $project->title,
                    context: $learner->name.' · '.$formation->title,
                    status: __('À corriger'),
                    url: route('trainer.submissions.review', $submission),
                    icon: 'clipboard-document-check',
                    date: $submission->submitted_at,
                    dateLabel: __('Soumise'),
                );
            })
            ->filter()
            ->values()
            ->all();

        $assessmentTasks = UserAssessmentAttempt::query()
            ->with(['user', 'assessment.formation', 'assessment.module.formation'])
            ->where('status', 'completed')
            ->whereNull('competition_announcement_id')
            ->whereHas('assessment', fn (Builder $query): Builder => $query
                ->where('type', '!=', 'admission')
                ->where(function (Builder $assessments) use ($formationIds): void {
                    $assessments->whereIn('formation_id', $formationIds)
                        ->orWhereHas('module', fn (Builder $modules): Builder => $modules->whereIn('formation_id', $formationIds));
                }))
            ->latest('completed_at')
            ->limit(75)
            ->get()
            ->map(function (UserAssessmentAttempt $attempt): ?array {
                $assessment = $attempt->assessment;
                $formation = $assessment->formation_module_id !== null
                    ? $assessment->module?->formation
                    : $assessment->formation;

                if (! $formation instanceof Formation || ! $attempt->user instanceof User) {
                    return null;
                }

                return $this->task(
                    title: $assessment->title,
                    context: $attempt->user->name.' · '.$formation->title,
                    status: __('À valider'),
                    url: route('trainer.exams.review', $attempt),
                    icon: 'document-check',
                    date: $attempt->completed_at,
                    dateLabel: __('Soumise'),
                );
            })
            ->filter()
            ->values()
            ->all();

        $competitionTasks = AnnouncementRegistration::query()
            ->with('announcement')
            ->whereNotNull('competition_submission_submitted_at')
            ->whereIn('competition_correction_status', ['pending', 'flagged'])
            ->whereHas('announcement', fn (Builder $query): Builder => $query
                ->where('event_type', 'competition')
                ->whereNotNull('event_ends_at')
                ->where('event_ends_at', '<=', now())
                ->when(! $isManager, fn (Builder $announcements): Builder => $announcements->where('created_by', $user->getKey())))
            ->orderBy('competition_submission_submitted_at')
            ->limit(75)
            ->get()
            ->map(function (AnnouncementRegistration $registration): ?array {
                $announcement = $registration->announcement;

                if ($announcement === null) {
                    return null;
                }

                return $this->task(
                    title: $announcement->title,
                    context: ($registration->full_name ?: __('Candidat')).' · '.__('Correction du concours'),
                    status: $registration->competition_correction_status === 'flagged' ? __('À vérifier') : __('À corriger'),
                    url: route('trainer.competitions.corrections', $announcement),
                    icon: 'trophy',
                    date: $registration->competition_submission_submitted_at,
                    dateLabel: __('Soumise'),
                );
            })
            ->filter()
            ->values()
            ->all();

        return $this->board('trainer', [
            ['key' => 'projects', 'title' => __('Remises de formation'), 'description' => __('Travaux transmis par les apprenants qui attendent votre retour.'), 'icon' => 'clipboard-document-check', 'tasks' => array_values($projectTasks)],
            ['key' => 'assessments', 'title' => __('Évaluations à valider'), 'description' => __('Examens terminés qui attendent une vérification pédagogique.'), 'icon' => 'document-check', 'tasks' => array_values($assessmentTasks)],
            ['key' => 'competitions', 'title' => __('Corrections de concours'), 'description' => __('Copies à noter ou à vérifier après la clôture des épreuves.'), 'icon' => 'trophy', 'tasks' => array_values($competitionTasks)],
        ]);
    }

    /** @return array<string, string|null> */
    private function task(string $title, string $context, string $status, string $url, string $icon, CarbonInterface|string|null $date, string $dateLabel): array
    {
        $date = is_string($date) ? Carbon::parse($date) : $date;

        return [
            'title' => $title,
            'context' => $context,
            'status' => $status,
            'url' => $url,
            'icon' => $icon,
            'date' => $date?->translatedFormat('j M Y · H:i'),
            'date_label' => $dateLabel,
        ];
    }

    /** @param list<array{key: string, title: string, description: string, icon: string, tasks: list<array<string, string|null>>}> $sections
     * @return array{role: string, sections: list<array{key: string, title: string, description: string, icon: string, tasks: list<array<string, string|null>>}>, total: int}
     */
    private function board(string $role, array $sections): array
    {
        return [
            'role' => $role,
            'sections' => $sections,
            'total' => array_sum(array_map(fn (array $section): int => count($section['tasks']), $sections)),
        ];
    }
}
