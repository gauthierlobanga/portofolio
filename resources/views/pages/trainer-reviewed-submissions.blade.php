<?php

use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\ModuleProject;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use App\Notifications\ModuleProjectSubmissionReminder;
use App\Support\SearchTerm;
use Flux\Flux;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Remises de projets')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    #[Url(as: 'module', except: 'all')]
    public string $moduleFilter = 'all';

    #[Locked]
    public int $activityYear;

    #[Locked]
    public ?string $reminderProjectId = null;

    #[Locked]
    public ?string $reminderLearnerId = null;

    public bool $showProjectReminderModal = false;

    public string $projectReminderMessage = '';

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $this->activityYear = now()->year;

        $canManageAllSubmissions = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $isTrainer = $user->hasAnyRole(['trainer', 'formateur']);

        abort_unless($canManageAllSubmissions || $isTrainer, 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(string $value): void
    {
        $this->search = SearchTerm::normalize($value);
    }

    public function setStatusFilter(string $filter): void
    {
        abort_unless(in_array($filter, [
            'all',
            UserProjectSubmission::STATUS_SUBMITTED,
            UserProjectSubmission::STATUS_GRADED,
            UserProjectSubmission::STATUS_REJECTED,
        ], true), 404);

        $this->statusFilter = $filter;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->moduleFilter = 'all';
        $this->resetPage();
    }

    public function setModuleFilter(string $moduleId): void
    {
        if ($moduleId !== 'all') {
            abort_unless($this->availableModulesQuery()->whereKey($moduleId)->exists(), 404);
        }

        $this->moduleFilter = $moduleId;
        $this->resetPage();
    }

    public function setActivityYear(int $year): void
    {
        abort_unless(in_array($year, $this->availableActivityYears(), true), 404);

        $this->activityYear = $year;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $trainer = Auth::user();
        abort_unless($trainer instanceof User, 403);
        $trainer->loadMissing('media');

        $reviewedSubmissions = $this->reviewedSubmissionsQuery();
        $submissionCount = (clone $this->submissionScopeQuery())
            ->whereIn('status', [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED])
            ->count();
        $pendingCount = (clone $this->submissionScopeQuery())
            ->where('status', UserProjectSubmission::STATUS_SUBMITTED)
            ->count();
        $pendingSubmissions = (clone $this->submissionScopeQuery())
            ->where('status', UserProjectSubmission::STATUS_SUBMITTED)
            ->with(['user.media', 'project.module.formation', 'media'])
            ->orderByDesc('submitted_at')
            ->limit(4)
            ->get();
        $moduleProjectReminderCandidates = $this->moduleProjectReminderCandidates();
        $reviewedCounts = (clone $reviewedSubmissions)
            ->toBase()
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as graded_count', [UserProjectSubmission::STATUS_GRADED])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as rework_count', [UserProjectSubmission::STATUS_REJECTED])
            ->first();
        $totalCount = (int) ($reviewedCounts->total_count ?? 0);
        $gradedCount = (int) ($reviewedCounts->graded_count ?? 0);
        $reworkCount = (int) ($reviewedCounts->rework_count ?? 0);
        $activityYear = $this->activityYear;
        $yearStart = CarbonImmutable::create($activityYear, 1, 1)->startOfDay();
        $yearEnd = CarbonImmutable::create($activityYear, 12, 31)->endOfDay();
        $dailyCounts = [];
        $monthlyGradedCounts = array_fill(0, 12, 0);
        $monthlyReworkCounts = array_fill(0, 12, 0);

        (clone $reviewedSubmissions)
            ->whereBetween('graded_at', [$yearStart, $yearEnd])
            ->selectRaw('DATE(graded_at) as activity_date, status, COUNT(*) as activity_count')
            ->groupByRaw('DATE(graded_at), status')
            ->get()
            ->each(function (object $activity) use (&$dailyCounts, &$monthlyGradedCounts, &$monthlyReworkCounts): void {
                $activityDate = (string) $activity->activity_date;
                $activityCount = (int) $activity->activity_count;
                $monthIndex = (int) substr($activityDate, 5, 2) - 1;

                $dailyCounts[$activityDate] = ($dailyCounts[$activityDate] ?? 0) + $activityCount;

                if ($activity->status === UserProjectSubmission::STATUS_GRADED) {
                    $monthlyGradedCounts[$monthIndex] += $activityCount;
                } else {
                    $monthlyReworkCounts[$monthIndex] += $activityCount;
                }
            });

        $yearActivityCount = array_sum($dailyCounts);
        $yearDays = $yearStart->isLeapYear() ? 366 : 365;
        $elapsedDays = $activityYear === now()->year ? now()->dayOfYear : $yearDays;
        $bestActivityCount = $dailyCounts === [] ? 0 : max($dailyCounts);
        $bestActivityDate = $bestActivityCount > 0
            ? CarbonImmutable::parse((string) array_search($bestActivityCount, $dailyCounts, true))->translatedFormat('j M')
            : null;
        $monthLabels = collect(range(1, 12))
            ->map(fn (int $month): string => CarbonImmutable::create($activityYear, $month, 1)->translatedFormat('M'))
            ->all();
        $monthlyTotalCounts = array_map(
            static fn (int $gradedCount, int $reworkCount): int => $gradedCount + $reworkCount,
            $monthlyGradedCounts,
            $monthlyReworkCounts,
        );
        $yearGradedCount = array_sum($monthlyGradedCounts);
        $yearReworkCount = array_sum($monthlyReworkCounts);
        $quarterLabels = [
            __('T1 · janvier à mars'),
            __('T2 · avril à juin'),
            __('T3 · juillet à septembre'),
            __('T4 · octobre à décembre'),
        ];
        $quarterActivityCounts = array_map('array_sum', array_chunk($monthlyTotalCounts, 3));
        $correctionOutcomeBreakdown = array_map(
            fn (string $label, int $count, string $color): array => [
                'label' => $label,
                'count' => $count,
                'percentage' => $yearActivityCount > 0 ? round(($count / $yearActivityCount) * 100, 1) : 0.0,
                'color' => $color,
            ],
            [__('Notes publiées'), __('Reprises demandées')],
            [$yearGradedCount, $yearReworkCount],
            ['#059669', '#d97706'],
        );
        $contributionQuarterBreakdown = array_map(
            fn (string $label, int $count, string $color): array => [
                'label' => $label,
                'count' => $count,
                'percentage' => $yearActivityCount > 0 ? round(($count / $yearActivityCount) * 100, 1) : 0.0,
                'color' => $color,
            ],
            $quarterLabels,
            $quarterActivityCounts,
            ['#059669', '#0ea5e9', '#f59e0b', '#8b5cf6'],
        );
        $submissions = $this->submissionScopeQuery()
            ->whereIn('status', [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED]);

        if (in_array($this->statusFilter, [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED], true)) {
            $submissions->where('status', $this->statusFilter);
        }

        $search = SearchTerm::normalize($this->search);

        if ($search !== '') {
            $submissions->where(function (Builder $query) use ($search): void {
                $query
                    ->whereHas('user', fn (Builder $users): Builder => SearchTerm::whereLike($users, ['name', 'email'], $search))
                    ->orWhereHas('project', fn (Builder $projects): Builder => SearchTerm::whereLike($projects, 'title', $search)
                        ->orWhereHas('module', fn (Builder $modules): Builder => SearchTerm::whereLike($modules, 'title', $search)
                            ->orWhereHas('formation', fn (Builder $formations): Builder => SearchTerm::whereLike($formations, 'title', $search))));
            });
        }

        return [
            'trainer' => $trainer,
            'isTrainerProfile' => $trainer->hasAnyRole(['trainer', 'formateur']) && ! $trainer->hasAnyRole(['super_admin', 'admin', 'Manager']),
            'submissionCount' => $submissionCount,
            'pendingCount' => $pendingCount,
            'pendingSubmissions' => $pendingSubmissions,
            'moduleProjectReminderCandidates' => $moduleProjectReminderCandidates,
            'reminderProject' => $this->reminderProjectId !== null
                ? ModuleProject::query()->with('module.formation')->find($this->reminderProjectId)
                : null,
            'reminderLearner' => $this->reminderLearnerId !== null
                ? User::query()->find($this->reminderLearnerId)
                : null,
            'gradedCount' => $gradedCount,
            'reworkCount' => $reworkCount,
            'totalCount' => $totalCount,
            'correctionRate' => $submissionCount > 0 ? (int) round(($totalCount / $submissionCount) * 100) : 0,
            'gradedPercent' => $totalCount > 0 ? (int) round(($gradedCount / $totalCount) * 100) : 0,
            'reworkPercent' => $totalCount > 0 ? (int) round(($reworkCount / $totalCount) * 100) : 0,
            'activityYear' => $activityYear,
            'activityYears' => $this->availableActivityYears(),
            'yearActivityCount' => $yearActivityCount,
            'averageActivityPerDay' => $elapsedDays > 0 ? round($yearActivityCount / $elapsedDays, 1) : 0,
            'bestActivityDate' => $bestActivityDate,
            'bestActivityCount' => $bestActivityCount,
            'correctionOutcomeBreakdown' => $correctionOutcomeBreakdown,
            'contributionQuarterBreakdown' => $contributionQuarterBreakdown,
            'moduleFilter' => $this->moduleFilter,
            'moduleOptions' => $this->availableModulesQuery()
                ->with('formation:id,title')
                ->orderBy('title')
                ->get(['id', 'formation_id', 'title'])
                ->map(fn (FormationModule $module): array => [
                    'id' => (string) $module->getKey(),
                    'label' => $module->formation->localized('title').' · '.$module->localized('title'),
                ]),
            'correctionChartData' => [
                'labels' => $monthLabels,
                'graded' => $monthlyGradedCounts,
                'rework' => $monthlyReworkCounts,
            ],
            'correctionDistributionChartData' => [
                'type' => 'doughnut',
                'labels' => [__('Notes publiées'), __('Reprises demandées')],
                'series' => [[
                    'label' => __('Corrections'),
                    'data' => [$yearGradedCount, $yearReworkCount],
                    'percentages' => array_column($correctionOutcomeBreakdown, 'percentage'),
                    'colors' => ['#059669', '#d97706'],
                    'totalValue' => $yearActivityCount,
                ]],
            ],
            'contributionVolumeChartData' => [
                'type' => 'bar',
                'orientation' => 'vertical',
                'labels' => $monthLabels,
                'series' => [[
                    'label' => __('Corrections'),
                    'data' => $monthlyTotalCounts,
                    'valueLabels' => array_map(
                        static fn (int $count): string => $count > 0 ? number_format($count, 0, ',', ' ') : '',
                        $monthlyTotalCounts,
                    ),
                    'color' => '#059669',
                ]],
            ],
            'contributionQuarterChartData' => [
                'type' => 'doughnut',
                'labels' => $quarterLabels,
                'series' => [[
                    'label' => __('Corrections'),
                    'data' => $quarterActivityCounts,
                    'percentages' => array_column($contributionQuarterBreakdown, 'percentage'),
                    'colors' => ['#059669', '#0ea5e9', '#f59e0b', '#8b5cf6'],
                    'totalValue' => $yearActivityCount,
                ]],
            ],
            'reviewedSubmissions' => $submissions
                ->with(['user.media', 'project.module.formation', 'media'])
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [UserProjectSubmission::STATUS_SUBMITTED])
                ->orderByDesc('submitted_at')
                ->orderByDesc('graded_at')
                ->orderByDesc('updated_at')
                ->paginate(8),
        ];
    }

    public function openProjectReminder(string $projectId, string $learnerId): void
    {
        $this->projectReminderContext($projectId, $learnerId);

        $this->reminderProjectId = $projectId;
        $this->reminderLearnerId = $learnerId;
        $this->projectReminderMessage = '';
        $this->resetValidation();
        $this->showProjectReminderModal = true;
    }

    public function sendProjectReminder(): void
    {
        abort_unless($this->reminderProjectId !== null && $this->reminderLearnerId !== null, 404);

        ['trainer' => $trainer, 'learner' => $learner, 'project' => $project, 'assessment' => $assessment] = $this->projectReminderContext(
            $this->reminderProjectId,
            $this->reminderLearnerId,
        );

        $validated = $this->validate([
            'projectReminderMessage' => ['nullable', 'string', 'max:2000'],
        ]);
        $message = trim((string) ($validated['projectReminderMessage'] ?? ''));

        $learner->notify(new ModuleProjectSubmissionReminder(
            $project,
            $assessment,
            $trainer->name,
            $message !== '' ? $message : null,
        ));

        $this->showProjectReminderModal = false;
        $this->reminderProjectId = null;
        $this->reminderLearnerId = null;
        $this->projectReminderMessage = '';

        Flux::toast(
            heading: __('Rappel envoyé'),
            text: __('Le rappel du projet a été transmis à l’apprenant par ses canaux de notification activés.'),
            variant: 'success',
        );
    }

    /**
     * @return list<array{project: ModuleProject, module: FormationModule, formation: Formation, learner: User, evaluatedAt: string}>
     */
    private function moduleProjectReminderCandidates(): array
    {
        $trainer = Auth::user();
        abort_unless($trainer instanceof User, 403);

        $modulesQuery = FormationModule::query()
            ->where('is_active', true)
            ->whereHas('formation', fn (Builder $formations): Builder => $formations
                ->where('is_active', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now()))
            ->whereHas('projects', fn (Builder $projects): Builder => $projects->where('is_mandatory', true));

        if (! $trainer->hasAnyRole(['super_admin', 'admin', 'Manager'])) {
            $modulesQuery->whereHas('formation', fn (Builder $formations): Builder => $formations->where('user_id', $trainer->getKey()));
        }

        $modules = $modulesQuery
            ->with(['formation', 'projects'])
            ->get()
            ->keyBy(fn (FormationModule $module): string => (string) $module->getKey());

        if ($modules->isEmpty()) {
            return [];
        }

        $projectIds = $modules
            ->flatMap(fn (FormationModule $module): array => $module->projects->where('is_mandatory', true)->modelKeys())
            ->unique()
            ->values()
            ->all();
        $attempts = UserAssessmentAttempt::query()
            ->whereIn('status', ['completed', 'graded'])
            ->whereNotNull('completed_at')
            ->whereHas('assessment', fn (Builder $assessments): Builder => $assessments
                ->where('is_active', true)
                ->whereIn('formation_module_id', $modules->keys()->all()))
            ->with(['user', 'assessment'])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(500)
            ->get()
            ->unique(fn (UserAssessmentAttempt $attempt): string => $attempt->user_id.'|'.$attempt->assessment->formation_module_id)
            ->values();

        if ($attempts->isEmpty()) {
            return [];
        }

        $existingSubmissionKeys = UserProjectSubmission::query()
            ->whereIn('user_id', $attempts->pluck('user_id')->unique()->values()->all())
            ->whereIn('module_project_id', $projectIds)
            ->get(['user_id', 'module_project_id'])
            ->mapWithKeys(fn (UserProjectSubmission $submission): array => [
                $submission->user_id.'|'.$submission->module_project_id => true,
            ])
            ->all();
        $candidates = [];

        foreach ($attempts as $attempt) {
            $learner = $attempt->user;
            $module = $modules->get((string) $attempt->assessment->formation_module_id);

            if (! $learner instanceof User || ! $module instanceof FormationModule || $attempt->completed_at === null) {
                continue;
            }

            $formation = $module->formation;

            if (! $learner->hasVerifiedEmail()
                || ! $formation->canAccessModuleContent($module, $learner)
                || ! $module->prerequisitesSatisfiedFor((string) $learner->getKey())) {
                continue;
            }

            foreach ($module->projects->where('is_mandatory', true) as $project) {
                $candidateKey = $learner->getKey().'|'.$project->getKey();

                if (isset($existingSubmissionKeys[$candidateKey]) || isset($candidates[$candidateKey])) {
                    continue;
                }

                $candidates[$candidateKey] = [
                    'project' => $project,
                    'module' => $module,
                    'formation' => $formation,
                    'learner' => $learner,
                    'evaluatedAt' => $attempt->completed_at->translatedFormat('d M Y à H:i'),
                ];
            }
        }

        return array_slice(array_values($candidates), 0, 8);
    }

    /**
     * @return array{trainer: User, learner: User, project: ModuleProject, assessment: Assessment}
     */
    private function projectReminderContext(string $projectId, string $learnerId): array
    {
        $trainer = Auth::user();
        abort_unless($trainer instanceof User, 403);

        $project = ModuleProject::query()
            ->with('module.formation')
            ->findOrFail($projectId);
        $learner = User::query()->findOrFail($learnerId);
        $module = $project->module;
        $formation = $module->formation;

        abort_unless(
            $trainer->hasAnyRole(['super_admin', 'admin', 'Manager'])
                || (string) $formation->user_id === (string) $trainer->getKey(),
            403,
        );
        abort_unless(
            $project->is_mandatory
                && $module->is_active
                && $formation->is_active
                && $formation->published_at?->isPast()
                && $learner->hasVerifiedEmail()
                && $formation->canAccessModuleContent($module, $learner)
                && $module->prerequisitesSatisfiedFor((string) $learner->getKey()),
            404,
        );
        abort_unless(
            ! UserProjectSubmission::query()
                ->where('user_id', $learner->getKey())
                ->where('module_project_id', $project->getKey())
                ->exists(),
            409,
        );

        $attempt = UserAssessmentAttempt::query()
            ->where('user_id', $learner->getKey())
            ->whereIn('status', ['completed', 'graded'])
            ->whereNotNull('completed_at')
            ->whereHas('assessment', fn (Builder $assessments): Builder => $assessments
                ->where('is_active', true)
                ->where('formation_module_id', $module->getKey()))
            ->with('assessment')
            ->latest('completed_at')
            ->firstOrFail();

        return [
            'trainer' => $trainer,
            'learner' => $learner,
            'project' => $project,
            'assessment' => $attempt->assessment,
        ];
    }

    private function reviewedSubmissionsQuery(): Builder
    {
        return $this->submissionScopeQuery()
            ->whereIn('status', [UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED]);
    }

    private function submissionScopeQuery(): Builder
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $query = UserProjectSubmission::query();

        if (! $user->hasAnyRole(['super_admin', 'admin', 'Manager'])) {
            $query->whereHas('project.module.formation', fn (Builder $formations): Builder => $formations->where('user_id', $user->getKey()));
        }

        if ($this->moduleFilter !== 'all') {
            $query->whereHas('project.module', fn (Builder $modules): Builder => $modules->whereKey($this->moduleFilter));
        }

        return $query;
    }

    private function availableModulesQuery(): Builder
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $modules = FormationModule::query()
            ->without('projects')
            ->whereHas('projects.submissions', fn (Builder $submissions): Builder => $submissions->whereIn('status', [
                UserProjectSubmission::STATUS_SUBMITTED,
                UserProjectSubmission::STATUS_GRADED,
                UserProjectSubmission::STATUS_REJECTED,
            ]));

        if (! $user->hasAnyRole(['super_admin', 'admin', 'Manager'])) {
            $modules->whereHas('formation', fn (Builder $formations): Builder => $formations->where('user_id', $user->getKey()));
        }

        return $modules;
    }

    /** @return list<int> */
    private function availableActivityYears(): array
    {
        return range(now()->year, now()->year - 4);
    }

}; ?>

<flux:main data-tour="trainer-submissions-board" data-no-global-animations class="gaudev-shared-design min-h-dvh bg-[#f4faf8] px-3 py-6 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-7 sm:py-7 lg:px-10">
    <div class="mx-auto w-full max-w-7xl space-y-6">
        <header class="relative isolate overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.035)_1px,transparent_1px)] bg-[size:28px_28px]"></div>

            <div class="relative flex flex-col gap-6 xl:flex-row xl:items-start xl:justify-between">
                <div class="min-w-0 max-w-2xl flex-1">
                    <flux:badge color="green" icon="clipboard-document-check">{{ __('Espace formateur') }}</flux:badge>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Remises de projets') }}</h1>
                    <p class="mt-2.5 text-sm leading-6 text-[#587068] dark:text-[#a4b8b0] sm:text-base">
                        {{ __('Corrigez les exercices et travaux pratiques remis par vos apprenants, puis retrouvez chaque note et demande de reprise.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 xl:shrink-0 xl:flex-nowrap">
                    <div class="flex items-center gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-2 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <x-user-avatar :user="$trainer" size="size-9" />
                        <span class="min-w-0">
                            <span class="block text-[11px] text-[#71877f] dark:text-[#8aa39c]">{{ $isTrainerProfile ? __('Espace formateur') : __('Vue globale') }}</span>
                            <span class="block max-w-40 truncate text-sm font-semibold">{{ $trainer->name }}</span>
                        </span>
                    </div>

                    <a href="#reviewed-filter-panel" class="inline-flex min-h-10 items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-3 text-xs font-semibold text-emerald-800 transition-colors hover:border-emerald-600/35 hover:bg-[#f4faf8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:bg-emerald-950/30 sm:text-sm">
                        <flux:icon.magnifying-glass class="size-4" aria-hidden="true" />
                        {{ __('Rechercher une remise') }}
                    </a>
                    <flux:button :href="route('dashboard')" variant="outline" size="sm" icon="arrow-left" wire:navigate class="whitespace-nowrap">
                        {{ __('Retour à l’espace formateur') }}
                    </flux:button>
                </div>
            </div>

            <div class="relative mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <x-stat-card
                    :label="__('Corrections au total')"
                    :value="number_format($totalCount, 0, ',', ' ')"
                    :badge="$correctionRate.'% '.__('traité')"
                    icon="clipboard-document-check"
                    tone="blue"
                    :series="[0, max(1, (int) round($submissionCount / 2)), max(1, (int) $totalCount)]"
                />
                <x-stat-card
                    :label="__('Notes publiées')"
                    :value="number_format($gradedCount, 0, ',', ' ')"
                    :badge="$gradedPercent.'% '.__('publiées')"
                    icon="check-circle"
                    tone="emerald"
                    :series="[0, max(0, (int) round($gradedCount / 2)), max(1, (int) $gradedCount)]"
                />
                <x-stat-card
                    :label="__('Reprises demandées')"
                    :value="number_format($reworkCount, 0, ',', ' ')"
                    :badge="$reworkPercent.'% '.__('à revoir')"
                    icon="arrow-path"
                    tone="amber"
                    :series="[0, max(0, (int) $reworkCount), max(0, (int) round($reworkCount * 0.8))]"
                />
            </div>
        </header>

        @if ($pendingCount > 0)
            <section class="overflow-hidden rounded-sm border border-emerald-600/20 bg-white p-5 dark:border-emerald-400/20 dark:bg-[#0c1815] sm:p-6" aria-labelledby="pending-submissions-heading">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                            <flux:icon.clipboard-document-check class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 id="pending-submissions-heading" class="text-lg font-semibold tracking-tight">{{ __('À corriger maintenant') }}</h2>
                                <flux:badge color="amber" icon="clock">{{ number_format($pendingCount, 0, ',', ' ') }} {{ __('en attente') }}</flux:badge>
                            </div>
                            <p class="mt-1 text-sm leading-6 text-[#587068] dark:text-[#a4b8b0]">{{ __('Les remises les plus récentes sont prêtes à être évaluées depuis cet espace.') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('trainer.submissions.index', ['status' => \App\Models\UserProjectSubmission::STATUS_SUBMITTED]) }}" wire:navigate class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-xs bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:bg-emerald-500 dark:text-[#052018] dark:hover:bg-emerald-400">
                        {{ __('Ouvrir la file complète') }} <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($pendingSubmissions as $pendingSubmission)
                        <article wire:key="pending-submission-{{ $pendingSubmission->getKey() }}" class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <div class="flex items-start gap-3">
                                <x-user-avatar :user="$pendingSubmission->user" size="size-10" shape="rounded-xs" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold">{{ $pendingSubmission->user->name }}</p>
                                    <p class="mt-0.5 truncate text-xs text-[#71877f] dark:text-[#8aa39c]">{{ $pendingSubmission->project->module->formation->localized('title') }}</p>
                                </div>
                            </div>
                            <h3 class="mt-3 line-clamp-2 min-h-10 text-sm font-semibold leading-5">{{ $pendingSubmission->project->localized('title') }}</h3>
                            <div class="mt-3 flex items-center justify-between gap-2 text-xs text-[#71877f] dark:text-[#8aa39c]">
                                <span class="truncate">{{ $pendingSubmission->project->points }} {{ __('points') }}</span>
                                <span class="shrink-0">{{ $pendingSubmission->submitted_at?->diffForHumans() ?? __('Date indisponible') }}</span>
                            </div>
                            <a href="{{ route('trainer.submissions.review', ['submission' => $pendingSubmission]) }}" wire:navigate class="mt-4 inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-xs border border-emerald-600/20 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-500/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-emerald-400/20 dark:text-emerald-300 dark:hover:bg-emerald-950/30">
                                {{ __('Corriger la remise') }} <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($moduleProjectReminderCandidates !== [])
            <section class="overflow-hidden rounded-sm border border-amber-500/25 bg-white p-5 dark:border-amber-400/20 dark:bg-[#0c1815] sm:p-6" aria-labelledby="project-reminder-heading">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300"><flux:icon.bell-alert class="size-5" aria-hidden="true" /></span>
                        <div>
                            <h2 id="project-reminder-heading" class="text-lg font-semibold">{{ __('Projets de module à rappeler') }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[#587068] dark:text-[#a4b8b0]">{{ __('Ces apprenants ont terminé une évaluation sans remettre le projet obligatoire du module. Un rappel automatique leur est aussi envoyé après l’évaluation.') }}</p>
                        </div>
                    </div>
                    <flux:badge color="amber" icon="clock">{{ count($moduleProjectReminderCandidates) }} {{ __('à suivre') }}</flux:badge>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($moduleProjectReminderCandidates as $candidate)
                        <article wire:key="module-project-reminder-{{ $candidate['learner']->getKey() }}-{{ $candidate['project']->getKey() }}" class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <x-user-avatar :user="$candidate['learner']" size="size-9" shape="rounded-xs" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold">{{ $candidate['learner']->name }}</p>
                                    <p class="truncate text-[11px] text-[#71877f] dark:text-[#8aa39a]">{{ $candidate['formation']->localized('title') }}</p>
                                </div>
                            </div>
                            <h3 class="mt-3 line-clamp-2 text-sm font-semibold">{{ $candidate['project']->localized('title') }}</h3>
                            <p class="mt-1 truncate text-xs text-[#71877f] dark:text-[#8aa39a]">{{ $candidate['module']->localized('title') }}</p>
                            <p class="mt-2 text-[11px] text-[#71877f] dark:text-[#8aa39a]">{{ __('Évaluation terminée le :date', ['date' => $candidate['evaluatedAt']]) }}</p>
                            <button type="button" wire:click="openProjectReminder('{{ $candidate['project']->getKey() }}', '{{ $candidate['learner']->getKey() }}')" wire:loading.attr="disabled" class="mt-3 inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-xs border border-amber-600/25 px-3 py-2 text-xs font-semibold text-amber-900 transition-colors hover:bg-amber-500/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600 disabled:opacity-60 dark:border-amber-400/25 dark:text-amber-200">
                                <flux:icon.paper-airplane class="size-3.5" aria-hidden="true" /> {{ __('Écrire à l’apprenant') }}
                            </button>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section wire:key="correction-chart-{{ $activityYear }}-{{ $moduleFilter }}" x-data="trainerCorrectionActivityChart(@js($correctionChartData))" class="min-w-0 overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="correction-trend-heading" data-correction-chart-page>
            <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(35rem,auto)] xl:items-center">
                <div class="min-w-0">
                    <flux:badge color="green" icon="chart-bar">{{ __('Analyse des corrections') }}</flux:badge>
                    <h2 id="correction-trend-heading" class="mt-3 text-xl font-semibold">{{ __('Évolution mensuelle') }}</h2>
                    <p class="mt-1 max-w-3xl text-sm leading-6 text-[#71877f] dark:text-[#8aa39c]">Notes publiées et demandes de reprise en {{ $activityYear }}. Survolez une barre pour afficher son détail.</p>
                </div>
                <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between xl:flex-nowrap xl:justify-end">
                    <span class="shrink-0 whitespace-nowrap text-sm font-medium text-[#587068] dark:text-[#a4b8b0]">{{ number_format($yearActivityCount, 0, ',', ' ') }} correction{{ $yearActivityCount === 1 ? '' : 's' }} en {{ $activityYear }}</span>
                    @if ($yearActivityCount > 0)
                        <div class="flex flex-wrap gap-2 xl:flex-nowrap" role="group" aria-label="{{ __('Afficher ou masquer les séries du graphique') }}">
                            <button type="button" @click="toggleDataset(0)" :aria-pressed="isDatasetVisible(0)" :class="isDatasetVisible(0) ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-[#dcebe5] bg-white text-[#71877f] dark:border-[#1a332c] dark:bg-[#102019] dark:text-[#71877f]'" class="inline-flex min-h-9 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold" aria-label="{{ __('Afficher ou masquer les notes publiées') }}">
                                <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Notes publiées') }}
                            </button>
                            <button type="button" @click="toggleDataset(1)" :aria-pressed="isDatasetVisible(1)" :class="isDatasetVisible(1) ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300' : 'border-[#dcebe5] bg-white text-[#71877f] dark:border-[#1a332c] dark:bg-[#102019] dark:text-[#71877f]'" class="inline-flex min-h-9 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold" aria-label="{{ __('Afficher ou masquer les reprises demandées') }}">
                                <flux:icon.arrow-path class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" />{{ __('Reprises demandées') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            @if ($yearActivityCount > 0)
                <div class="mt-5 grid min-w-0 gap-5 lg:grid-cols-[minmax(0,1.25fr)_minmax(15rem,0.75fr)]">
                    <div class="min-w-0">
                        <p class="mb-2 text-xs font-medium text-[#587068] dark:text-[#a4b8b0]">{{ __('Notes et reprises par mois') }}</p>
                        <div class="relative h-64 min-w-0 w-full sm:h-72">
                            <canvas x-ref="canvas" wire:ignore role="img" aria-label="{{ __('Graphique des notes publiées et des reprises demandées par mois') }}"></canvas>
                            <div
                                x-ref="tooltip"
                                x-cloak
                                x-show="tooltip.visible"
                                role="status"
                                aria-live="polite"
                                class="pointer-events-none absolute left-0 top-0 z-50 w-60 max-w-[calc(100%_-_1rem)] rounded-xl border border-[#cfe3dc] bg-white p-2.5 text-[#0b1a16] shadow-lg dark:border-[#24483c] dark:bg-[#102019] dark:text-[#e8f2ef]"
                                style="transform: translate3d(-9999px, -9999px, 0); will-change: transform;">
                                <strong class="text-xs font-semibold" x-text="tooltip.title"></strong>
                                <div class="mt-1.5 space-y-1">
                                    <template x-for="entry in tooltip.entries" :key="entry.label">
                                        <div class="flex items-center justify-between gap-4 text-xs">
                                            <span class="flex min-w-0 items-center gap-2 text-[#587068] dark:text-[#a4b8b0]">
                                                <span class="size-2 shrink-0 rounded-full" :style="{ backgroundColor: entry.color }"></span>
                                                <span class="truncate" x-text="entry.label"></span>
                                            </span>
                                            <span class="shrink-0 font-semibold" x-text="new Intl.NumberFormat('fr-FR').format(entry.value)"></span>
                                        </div>
                                    </template>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between border-t border-[#e3eee9] pt-1.5 text-[11px] dark:border-[#1a332c]">
                                    <span class="text-[#71877f] dark:text-[#8aa39c]">{{ __('Total du mois') }}</span>
                                    <strong x-text="new Intl.NumberFormat('fr-FR').format(tooltip.total)"></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-2 text-xs font-medium text-[#587068] dark:text-[#a4b8b0]">{{ __('Répartition annuelle') }}</p>
                        <div class="relative mx-auto h-56 min-w-0 max-w-sm" data-portfolio-bar-chart="{{ json_encode($correctionDistributionChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full" role="img" tabindex="0" aria-label="{{ __('Graphique en anneau des notes publiées et des reprises demandées pour :year', ['year' => $activityYear]) }}"></canvas>
                        </div>
                    </div>
                    <ul class="grid min-w-0 gap-x-4 gap-y-2 border-t border-[#e3eee9] pt-4 sm:grid-cols-2 dark:border-[#1a332c] lg:col-span-2" aria-label="{{ __('Répartition des corrections') }}">
                        @foreach ($correctionOutcomeBreakdown as $outcome)
                            <li class="flex min-w-0 items-center gap-2.5 text-xs">
                                <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $outcome['color'] }}" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1 truncate font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ $outcome['label'] }}</span>
                                <span class="shrink-0 tabular-nums text-[#587068] dark:text-[#a4b8b0]">{{ number_format($outcome['count'], 0, ',', ' ') }} · {{ number_format($outcome['percentage'], 1, ',', ' ') }} %</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="mt-5 border-t border-[#e3eee9] py-8 text-center text-sm text-[#71877f] dark:border-[#1a332c] dark:text-[#8aa39c]" role="status">
                    {{ __('Les graphiques apparaîtront après la première correction sur cette période.') }}
                </div>
            @endif
        </section>

        <section class="min-w-0 overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="correction-activity-heading">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <flux:badge color="green" icon="squares-2x2">{{ __('Activité de contribution') }}</flux:badge>
                    <h2 id="correction-activity-heading" class="mt-3 text-xl font-semibold">{{ __('Historique des corrections') }}</h2>
                    <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Volume des corrections et évolution mensuelle des notes publiées et des demandes de reprise.') }}</p>
                </div>

                <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Choisir l’année de l’activité') }}">
                    @foreach ($activityYears as $year)
                        <button
                            wire:key="correction-year-{{ $year }}"
                            type="button"
                            wire:click="setActivityYear({{ $year }})"
                            wire:loading.attr="disabled"
                            wire:target="setActivityYear"
                            aria-pressed="{{ $activityYear === $year ? 'true' : 'false' }}"
                            class="rounded-xs border px-3 py-1.5 text-sm font-semibold {{ $activityYear === $year ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#062018]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#587068] hover:border-emerald-500/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#a4b8b0]' }}">
                            {{ $year }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-3" aria-label="{{ __('Statistiques générales de l’activité') }}">
                <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">Total en {{ $activityYear }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ number_format($yearActivityCount, 0, ',', ' ') }}</p>
                </div>
                <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Moyenne par jour') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ number_format($averageActivityPerDay, 1, ',', ' ') }}</p>
                </div>
                <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Meilleure journée') }}</p>
                    <p class="mt-1 text-xl font-semibold">
                        @if ($bestActivityDate)
                            {{ $bestActivityDate }} <span class="text-sm font-medium text-[#71877f] dark:text-[#8aa39c]">· {{ $bestActivityCount }} correction{{ $bestActivityCount === 1 ? '' : 's' }}</span>
                        @else
                            <span class="text-base font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucune activité') }}</span>
                        @endif
                    </p>
                </div>
            </div>

            @if ($yearActivityCount > 0)
                <div class="mt-6 grid min-w-0 gap-5 border-t border-[#e3eee9] pt-5 dark:border-[#1a332c] lg:grid-cols-2" data-correction-history-charts>
                    <div class="min-w-0">
                        <p class="mb-2 text-xs font-medium text-[#587068] dark:text-[#a4b8b0]">{{ __('Volume des corrections par mois') }}</p>
                        <div class="relative h-56 min-w-0" data-portfolio-bar-chart="{{ json_encode($contributionVolumeChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full" role="img" tabindex="0" aria-label="{{ __('Nombre de corrections par mois en :year', ['year' => $activityYear]) }}"></canvas>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-2 text-xs font-medium text-[#587068] dark:text-[#a4b8b0]">{{ __('Part de l’activité par trimestre') }}</p>
                        <div class="relative mx-auto h-56 min-w-0 max-w-sm" data-portfolio-bar-chart="{{ json_encode($contributionQuarterChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full" role="img" tabindex="0" aria-label="{{ __('Graphique en anneau de la part des corrections par trimestre en :year', ['year' => $activityYear]) }}"></canvas>
                        </div>
                    </div>
                    <ul class="grid min-w-0 gap-x-4 gap-y-2 border-t border-[#e3eee9] pt-4 sm:grid-cols-2 lg:col-span-2 dark:border-[#1a332c]" aria-label="{{ __('Détail des corrections par trimestre') }}">
                        @foreach ($contributionQuarterBreakdown as $quarter)
                            <li class="flex min-w-0 items-center gap-2.5 text-xs">
                                <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $quarter['color'] }}" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1 truncate font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ $quarter['label'] }}</span>
                                <span class="shrink-0 tabular-nums text-[#587068] dark:text-[#a4b8b0]">{{ number_format($quarter['count'], 0, ',', ' ') }} · {{ number_format($quarter['percentage'], 1, ',', ' ') }} %</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="mt-6 border-t border-[#e3eee9] py-8 text-center text-sm text-[#71877f] dark:border-[#1a332c] dark:text-[#8aa39c]" role="status">
                    {{ __('Aucune activité de correction enregistrée en :year.', ['year' => $activityYear]) }}
                </div>
            @endif

        </section>

        <section id="reviewed-filter-panel" class="relative z-20 min-w-0 scroll-mt-24 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5" aria-label="{{ __('Recherche et filtres') }}">
            <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1.25fr)_minmax(14rem,0.9fr)_auto] xl:items-end">
                <div class="min-w-0 w-full">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        type="search"
                        icon="magnifying-glass"
                        placeholder="{{ __('Rechercher un apprenant, un exercice, un TP ou une formation…') }}"
                        aria-label="{{ __('Rechercher dans les remises de projets') }}"
                        class="w-full min-w-0" />
                </div>

                @php
                    $selectedModuleLabel = $moduleFilter === 'all'
                        ? __('Toutes les formations et tous les modules')
                        : data_get(collect($moduleOptions)->firstWhere('id', $moduleFilter), 'label', __('Choisir une formation ou un module'));
                @endphp
                <div class="flex min-w-0 w-full flex-col gap-1.5">
                    <span class="text-xs font-semibold text-[#71877f] dark:text-[#8aa39c]">{{ __('Formation et module') }}</span>
                    <div x-data="{ open: false, search: '' }" @keydown.escape.window="open = false" @click.outside="open = false" class="relative min-w-0">
                        <button
                            id="submission-module-filter"
                            type="button"
                            aria-label="{{ __('Filtrer par formation et module') }}"
                            aria-haspopup="listbox"
                            aria-controls="submission-module-options"
                            :aria-expanded="open.toString()"
                            @click="open = ! open; search = ''"
                            wire:loading.attr="disabled"
                            wire:target="setModuleFilter"
                            class="flex min-h-10 w-full min-w-0 items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-2 text-left text-sm font-medium text-[#24433a] transition hover:border-emerald-500/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/25 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e5df] dark:hover:border-emerald-400/30">
                            <span class="flex min-w-0 items-center gap-2.5">
                                <flux:icon.funnel class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                <span class="truncate">{{ $selectedModuleLabel }}</span>
                            </span>
                            <flux:icon.chevron-down class="size-4 shrink-0 text-[#71877f] transition-transform dark:text-[#8aa39c]" x-bind:class="open ? 'rotate-180' : ''" aria-hidden="true" />
                        </button>

                        <div
                            id="submission-module-options"
                            x-cloak
                            x-show="open"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            role="listbox"
                            aria-labelledby="submission-module-filter"
                            class="absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-sm border border-emerald-950/[0.1] bg-white p-2 dark:border-white/[0.1] dark:bg-[#0c1815]">
                            <label class="flex min-w-0 items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                                <flux:icon.magnifying-glass class="size-4 shrink-0 text-[#71877f] dark:text-[#8aa39c]" aria-hidden="true" />
                                <input
                                    x-model.debounce.100ms="search"
                                    type="search"
                                    autocomplete="off"
                                    placeholder="{{ __('Rechercher une formation ou un module…') }}"
                                    aria-label="{{ __('Rechercher une formation ou un module') }}"
                                    class="min-h-10 w-full min-w-0 border-0 bg-transparent p-0 text-sm text-[#24433a] outline-none placeholder:text-[#8aa39c] focus:ring-0 dark:text-[#d5e5df]" />
                            </label>

                            <div class="mt-2 max-h-72 space-y-1 overflow-y-auto overscroll-contain" role="presentation">
                                <button
                                    type="button"
                                    role="option"
                                    aria-selected="{{ $moduleFilter === 'all' ? 'true' : 'false' }}"
                                    wire:click="setModuleFilter('all')"
                                    @click="open = false"
                                    class="flex min-h-10 w-full items-center justify-between gap-3 rounded-xl px-3 py-2 text-left text-sm transition {{ $moduleFilter === 'all' ? 'bg-emerald-50 font-semibold text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200' : 'text-[#36524a] hover:bg-[#f4faf8] dark:text-[#c5d4ce] dark:hover:bg-[#102019]' }}">
                                    <span class="min-w-0 break-words">{{ __('Toutes les formations et tous les modules') }}</span>
                                    @if ($moduleFilter === 'all')
                                        <flux:icon.check class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                    @endif
                                </button>

                                @foreach ($moduleOptions as $moduleOption)
                                    <button
                                        wire:key="submission-module-option-{{ $moduleOption['id'] }}"
                                        type="button"
                                        role="option"
                                        aria-selected="{{ $moduleFilter === $moduleOption['id'] ? 'true' : 'false' }}"
                                        data-submission-module-option
                                        x-show="! search.trim() || @js(mb_strtolower($moduleOption['label'])).includes(search.trim().toLowerCase())"
                                        wire:click="setModuleFilter('{{ $moduleOption['id'] }}')"
                                        @click="open = false"
                                        class="flex min-h-10 w-full items-center justify-between gap-3 rounded-xl px-3 py-2 text-left text-sm leading-5 transition {{ $moduleFilter === $moduleOption['id'] ? 'bg-emerald-50 font-semibold text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200' : 'text-[#36524a] hover:bg-[#f4faf8] dark:text-[#c5d4ce] dark:hover:bg-[#102019]' }}">
                                        <span class="min-w-0 break-words">{{ $moduleOption['label'] }}</span>
                                        @if ($moduleFilter === $moduleOption['id'])
                                            <flux:icon.check class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                        @endif
                                    </button>
                                @endforeach

                                @if (collect($moduleOptions)->isEmpty())
                                    <p class="px-3 py-5 text-center text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucun module ne correspond à ces filtres.') }}</p>
                                @else
                                    <p x-cloak x-show="search.trim() && ! Array.from($el.parentElement.querySelectorAll('[data-submission-module-option]')).some((option) => option.getClientRects().length)" class="px-3 py-5 text-center text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucun module ne correspond à cette recherche.') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex min-w-0 flex-wrap gap-2 md:col-span-2 xl:col-span-1 xl:justify-end" role="group" aria-label="{{ __('Filtrer les remises') }}">
                    <flux:button size="sm" class="whitespace-nowrap" :variant="$statusFilter === 'all' ? 'primary' : 'outline'" wire:click="setStatusFilter('all')" wire:loading.attr="disabled" wire:target="setStatusFilter">
                        {{ __('Toutes') }} <span class="ms-1 opacity-75">{{ $submissionCount }}</span>
                    </flux:button>
                    <flux:button size="sm" class="whitespace-nowrap" :variant="$statusFilter === \App\Models\UserProjectSubmission::STATUS_SUBMITTED ? 'primary' : 'outline'" wire:click="setStatusFilter('submitted')" wire:loading.attr="disabled" wire:target="setStatusFilter">
                        {{ __('À corriger') }} <span class="ms-1 opacity-75">{{ $pendingCount }}</span>
                    </flux:button>
                    <flux:button size="sm" class="whitespace-nowrap" :variant="$statusFilter === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'primary' : 'outline'" wire:click="setStatusFilter('graded')" wire:loading.attr="disabled" wire:target="setStatusFilter">
                        {{ __('Notes publiées') }} <span class="ms-1 opacity-75">{{ $gradedCount }}</span>
                    </flux:button>
                    <flux:button size="sm" class="whitespace-nowrap" :variant="$statusFilter === \App\Models\UserProjectSubmission::STATUS_REJECTED ? 'primary' : 'outline'" wire:click="setStatusFilter('rejected')" wire:loading.attr="disabled" wire:target="setStatusFilter">
                        {{ __('Reprises') }} <span class="ms-1 opacity-75">{{ $reworkCount }}</span>
                    </flux:button>
                </div>
            </div>
        </section>

        @if ($reviewedSubmissions->isNotEmpty())
            <section class="grid gap-4 xl:grid-cols-2" aria-label="{{ __('Liste des remises de projets') }}">
                @foreach ($reviewedSubmissions as $submission)
                    @php
                        $isPending = $submission->status === \App\Models\UserProjectSubmission::STATUS_SUBMITTED;
                        $isGraded = $submission->status === \App\Models\UserProjectSubmission::STATUS_GRADED;
                        $formation = $submission->project->module->formation;
                    @endphp

                    <article wire:key="reviewed-submission-{{ $submission->getKey() }}" class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <div class="p-5 sm:p-6">
                            <div class="flex items-start gap-4">
                                <x-user-avatar :user="$submission->user" size="size-11" shape="rounded-xs" />

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="truncate text-lg font-semibold">{{ $submission->project->title }}</h2>
                                        <flux:badge :color="$isPending ? 'amber' : ($isGraded ? 'green' : 'zinc')" :icon="$isPending ? 'clock' : ($isGraded ? 'check-circle' : 'arrow-path')">
                                            {{ $isPending ? __('À corriger') : ($isGraded ? __('Note publiée') : __('Reprise demandée')) }}
                                        </flux:badge>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-[#587068] dark:text-[#a4b8b0]">{{ $submission->user->name }}</p>
                                    <p class="mt-1 truncate text-sm text-[#71877f] dark:text-[#8aa39c]">{{ $formation->localized('title') }} · {{ $submission->project->module->title }}</p>
                                </div>
                            </div>

                            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <div class="rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Résultat') }}</p>
                                    <p class="mt-1 font-semibold">{{ $isPending ? __('À évaluer') : ($isGraded ? number_format((float) $submission->grade, 1, ',', ' ').' / '.$submission->project->points : __('À reprendre')) }}</p>
                                </div>
                                <div class="rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ $isPending ? __('Remis le') : __('Traité le') }}</p>
                                    <p class="mt-1 font-semibold">{{ ($submission->graded_at ?? $submission->submitted_at)?->translatedFormat('j M Y') ?? __('Date indisponible') }}</p>
                                </div>
                                <div class="col-span-2 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 dark:border-white/[0.06] dark:bg-[#08120e] sm:col-span-1">
                                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Éléments remis') }}</p>
                                    <p class="mt-1 font-semibold">{{ $submission->getMedia('evidence')->count() + (filled($submission->submission_url) ? 1 : 0) + (filled($submission->source_code) ? 1 : 0) }}</p>
                                </div>
                            </div>

                            @if (filled($submission->feedback) && ! $isPending)
                                <div class="mt-4 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.12em] text-[#71877f] dark:text-[#8aa39c]">{{ __('Votre retour') }}</p>
                                    <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-6 text-[#36524a] dark:text-[#c5d4ce]">{{ $submission->feedback }}</p>
                                </div>
                            @endif

                <div class="mt-5 space-y-2">
                                <a href="{{ route('trainer.submissions.review', ['submission' => $submission]) }}" wire:navigate class="inline-flex items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-2 text-sm font-semibold text-[#174f3d] transition-colors hover:border-emerald-500/35 hover:bg-emerald-500/10 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-emerald-300">
                                    {{ $isPending ? __('Corriger la remise') : __('Consulter le retour') }} <flux:icon.arrow-up-right class="size-4" />
                                </a>

                    <details class="group w-full">
                                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xs px-3 py-2 text-sm font-semibold text-[#587068] hover:bg-[#f4faf8] dark:text-[#a4b8b0] dark:hover:bg-[#102019]">
                                        {{ __('Détails de la remise') }}
                                        <flux:icon.chevron-down class="size-4 group-open:rotate-180" />
                                    </summary>

                                    <div class="mt-3 w-full rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e] sm:min-w-96">
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            <div>
                                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#71877f] dark:text-[#8aa39c]">{{ __('Date de remise') }}</p>
                                                <p class="mt-1 text-sm font-medium">{{ $submission->submitted_at?->translatedFormat('j F Y à H:i') ?? 'Date indisponible' }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#71877f] dark:text-[#8aa39c]">{{ __('Barème') }}</p>
                                                <p class="mt-1 text-sm font-medium">{{ $submission->project->points }} points</p>
                                            </div>
                                        </div>

                                        @if (filled($submission->notes))
                                            <div class="mt-4 border-t border-[#e3eee9] pt-4 dark:border-[#1a332c]">
                                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#71877f] dark:text-[#8aa39c]">{{ __('Commentaire de l’apprenant') }}</p>
                                                <p class="mt-2 whitespace-pre-line text-sm leading-6">{{ $submission->notes }}</p>
                                            </div>
                                        @endif

                                        @if (filled($submission->submission_url))
                                            <div class="mt-4 border-t border-[#e3eee9] pt-4 dark:border-[#1a332c]">
                                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#71877f] dark:text-[#8aa39c]">{{ __('Lien du dépôt') }}</p>
                                                <a href="{{ $submission->submission_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 block break-all text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-300">{{ $submission->submission_url }}</a>
                                            </div>
                                        @endif

                                        @if ($submission->getMedia('evidence')->isNotEmpty())
                                            <div class="mt-4 border-t border-[#e3eee9] pt-4 dark:border-[#1a332c]">
                                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#71877f] dark:text-[#8aa39c]">{{ __('Pièces jointes') }}</p>
                                                <ul class="mt-2 space-y-2">
                                                    @foreach ($submission->getMedia('evidence') as $evidence)
                                                        <li wire:key="reviewed-evidence-{{ $evidence->getKey() }}">
                                                            <a href="{{ route('formations.project-evidence', [$submission, $evidence]) }}" class="flex items-center justify-between gap-3 rounded-xl border border-[#dcebe5] px-3 py-2 text-sm hover:bg-white dark:border-[#1a332c] dark:hover:bg-[#102019]">
                                                                <span class="truncate font-medium">{{ $evidence->file_name }}</span>
                                                                <span class="shrink-0 text-xs text-[#71877f] dark:text-[#8aa39c]">{{ number_format($evidence->size / 1024 / 1024, 1, ',', ' ') }} Mo</span>
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                        @if (filled($submission->source_code))
                                            <details class="mt-4 border-t border-[#e3eee9] pt-4 dark:border-[#1a332c]">
                                                <summary class="cursor-pointer text-sm font-semibold">{{ __('Afficher le code source') }}</summary>
                                                <div class="mt-3">
                                                    <x-code-source-viewer :code="$submission->source_code" />
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                </details>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>

            <div class="pt-1">{{ $reviewedSubmissions->links() }}</div>
        @else
            <section class="rounded-sm border border-dashed border-emerald-950/[0.15] bg-white px-6 py-14 text-center dark:border-white/[0.12] dark:bg-[#0c1815]">
                <span class="mx-auto grid size-14 place-items-center rounded-sm bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                    <flux:icon.clipboard-document-check class="size-7" />
                </span>
                <h2 class="mt-5 text-xl font-semibold">{{ $statusFilter === \App\Models\UserProjectSubmission::STATUS_SUBMITTED ? __('Aucune remise à corriger') : __('Aucune remise trouvée') }}</h2>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-[#71877f] dark:text-[#8aa39c]">
                    @if (filled($search))
                        {{ __('Essayez un autre nom, exercice, TP ou formation, ou effacez votre recherche.') }}
                    @elseif ($statusFilter === \App\Models\UserProjectSubmission::STATUS_SUBMITTED)
                        {{ __('Les nouvelles remises apparaîtront ici dès qu’un apprenant aura transmis son travail.') }}
                    @else
                        {{ __('Les remises, notes publiées et demandes de reprise apparaîtront ici avec leur historique.') }}
                    @endif
                </p>
                @if (filled($search) || $statusFilter !== 'all')
                    <div class="mt-5">
                        <flux:button variant="outline" wire:click="clearFilters" wire:loading.attr="disabled">{{ __('Effacer les filtres') }}</flux:button>
                    </div>
                @endif
            </section>
        @endif
    </div>

    <flux:modal wire:model="showProjectReminderModal" variant="floating" class="w-full max-w-xl">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Rappeler la remise du projet') }}</flux:heading>
                <p class="mt-1 text-sm leading-6 text-[#71877f] dark:text-[#a4b8b0]">{{ __('Un e-mail et une notification push seront envoyés selon les préférences de l’apprenant.') }}</p>
            </div>

            @if ($reminderProject && $reminderLearner)
                <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 text-sm dark:border-white/[0.08] dark:bg-[#08120e]">
                    <p><span class="font-semibold">{{ __('À') }} :</span> {{ $reminderLearner->name }}</p>
                    <p class="mt-1"><span class="font-semibold">{{ __('Projet') }} :</span> {{ $reminderProject->localized('title') }}</p>
                    <p class="mt-1 text-xs text-[#71877f] dark:text-[#a4b8b0]">{{ $reminderProject->module->localized('title') }} · {{ $reminderProject->module->formation->localized('title') }}</p>
                </div>
            @endif

            <flux:textarea wire:model="projectReminderMessage" rows="4" maxlength="2000" label="{{ __('Votre message (facultatif)') }}" description="{{ __('Rappelez le projet à remettre ou indiquez la prochaine étape à suivre.') }}" placeholder="{{ __('Bonjour, pense à remettre le projet du module après ton évaluation. Ouvre la formation, puis le module concerné.') }}" />
            <flux:error name="projectReminderMessage" />

            <div class="flex flex-col-reverse gap-2 border-t border-emerald-950/[0.08] pt-4 dark:border-white/[0.08] sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button type="button" variant="outline">{{ __('Annuler') }}</flux:button>
                </flux:modal.close>
                <flux:button type="button" variant="primary" icon="paper-airplane" wire:click="sendProjectReminder" wire:loading.attr="disabled" wire:target="sendProjectReminder">
                    <span wire:loading.remove wire:target="sendProjectReminder">{{ __('Envoyer le rappel') }}</span>
                    <span wire:loading wire:target="sendProjectReminder">{{ __('Envoi…') }}</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>
</flux:main>
