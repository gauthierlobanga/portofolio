<?php

use App\Models\FormationModule;
use App\Models\User;
use App\Models\UserProjectSubmission;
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
        $dailyGradedCounts = [];
        $dailyReworkCounts = [];
        $monthlyGradedCounts = array_fill(0, 12, 0);
        $monthlyReworkCounts = array_fill(0, 12, 0);

        (clone $reviewedSubmissions)
            ->whereBetween('graded_at', [$yearStart, $yearEnd])
            ->selectRaw('DATE(graded_at) as activity_date, status, COUNT(*) as activity_count')
            ->groupByRaw('DATE(graded_at), status')
            ->get()
            ->each(function (object $activity) use (&$dailyCounts, &$dailyGradedCounts, &$dailyReworkCounts, &$monthlyGradedCounts, &$monthlyReworkCounts): void {
                $activityDate = (string) $activity->activity_date;
                $activityCount = (int) $activity->activity_count;
                $monthIndex = (int) substr($activityDate, 5, 2) - 1;

                $dailyCounts[$activityDate] = ($dailyCounts[$activityDate] ?? 0) + $activityCount;

                if ($activity->status === UserProjectSubmission::STATUS_GRADED) {
                    $dailyGradedCounts[$activityDate] = ($dailyGradedCounts[$activityDate] ?? 0) + $activityCount;
                    $monthlyGradedCounts[$monthIndex] += $activityCount;
                } else {
                    $dailyReworkCounts[$activityDate] = ($dailyReworkCounts[$activityDate] ?? 0) + $activityCount;
                    $monthlyReworkCounts[$monthIndex] += $activityCount;
                }
            });

        $heatmap = $this->buildActivityHeatmap($activityYear, $dailyCounts, $dailyGradedCounts, $dailyReworkCounts);
        $yearActivityCount = array_sum($dailyCounts);
        $yearDays = $yearStart->isLeapYear() ? 366 : 365;
        $elapsedDays = $activityYear === now()->year ? now()->dayOfYear : $yearDays;
        $bestActivityCount = $dailyCounts === [] ? 0 : max($dailyCounts);
        $bestActivityDate = $bestActivityCount > 0
            ? CarbonImmutable::parse((string) array_search($bestActivityCount, $dailyCounts, true))->translatedFormat('j M')
            : null;
        $heatmapWeekdays = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
        $heatmapMonthLabels = collect($heatmap['months'])
            ->mapWithKeys(fn (array $month): array => ['week-'.$month['week'] => $month['label']])
            ->all();
        $heatmapChartSeries = collect($heatmapWeekdays)
            ->map(fn (string $weekdayLabel, int $weekdayIndex): array => [
                'name' => $weekdayLabel,
                'data' => collect($heatmap['weeks'])
                    ->map(function (array $week, int $weekIndex) use ($weekdayIndex): array {
                        $day = $week[$weekdayIndex];

                        return [
                            'x' => 'week-'.$weekIndex,
                            'y' => $day['level'],
                            'activity' => [
                                'dateLabel' => $day['dateLabel'],
                                'count' => $day['count'],
                                'gradedCount' => $day['gradedCount'],
                                'reworkCount' => $day['reworkCount'],
                                'inYear' => $day['inYear'],
                            ],
                        ];
                    })
                    ->all(),
            ])
            ->all();
        $submissions = $this->submissionScopeQuery()
            ->whereIn('status', [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED]);

        if (in_array($this->statusFilter, [UserProjectSubmission::STATUS_SUBMITTED, UserProjectSubmission::STATUS_GRADED, UserProjectSubmission::STATUS_REJECTED], true)) {
            $submissions->where('status', $this->statusFilter);
        }

        $search = trim($this->search);

        if ($search !== '') {
            $submissions->where(function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';

                $query
                    ->whereHas('user', fn (Builder $users): Builder => $users->where('name', 'like', $like)->orWhere('email', 'like', $like))
                    ->orWhereHas('project', fn (Builder $projects): Builder => $projects
                        ->where('title', 'like', $like)
                        ->orWhereHas('module', fn (Builder $modules): Builder => $modules
                            ->where('title', 'like', $like)
                            ->orWhereHas('formation', fn (Builder $formations): Builder => $formations->where('title', 'like', $like))));
            });
        }

        return [
            'trainer' => $trainer,
            'isTrainerProfile' => $trainer->hasAnyRole(['trainer', 'formateur']) && ! $trainer->hasAnyRole(['super_admin', 'admin', 'Manager']),
            'submissionCount' => $submissionCount,
            'pendingCount' => $pendingCount,
            'pendingSubmissions' => $pendingSubmissions,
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
            'moduleFilter' => $this->moduleFilter,
            'moduleOptions' => $this->availableModulesQuery()
                ->with('formation:id,title')
                ->orderBy('title')
                ->get(['id', 'formation_id', 'title'])
                ->map(fn (FormationModule $module): array => [
                    'id' => (string) $module->getKey(),
                    'label' => $module->formation->localized('title').' · '.$module->localized('title'),
                ]),
            'heatmapChartData' => [
                'series' => array_reverse($heatmapChartSeries),
                'monthLabels' => $heatmapMonthLabels,
                'weekdays' => $heatmapWeekdays,
            ],
            'correctionChartData' => [
                'labels' => collect(range(1, 12))
                    ->map(fn (int $month): string => CarbonImmutable::create($activityYear, $month, 1)->translatedFormat('M'))
                    ->all(),
                'graded' => $monthlyGradedCounts,
                'rework' => $monthlyReworkCounts,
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

    /**
     * @param  array<string, int>  $dailyCounts
     * @param  array<string, int>  $dailyGradedCounts
     * @param  array<string, int>  $dailyReworkCounts
     * @return array{
     *     weeks: list<list<array{date: string, dateLabel: string, count: int, gradedCount: int, reworkCount: int, level: int, weekday: int, inYear: bool}>>{{ __(',
     *     months: list') }}<array{week: int, label: string}>
     * }
     */
    private function buildActivityHeatmap(int $year, array $dailyCounts, array $dailyGradedCounts, array $dailyReworkCounts): array
    {
        $firstWeek = CarbonImmutable::create($year, 1, 1)->startOfWeek(CarbonImmutable::MONDAY);
        $lastWeek = CarbonImmutable::create($year, 12, 31)->startOfWeek(CarbonImmutable::MONDAY);
        $weeks = [];
        $months = [];
        $weekStart = $firstWeek;
        $weekIndex = 0;

        while ($weekStart->lte($lastWeek)) {
            $days = [];

            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $date = $weekStart->addDays($dayOffset);
                $isInYear = (int) $date->format('Y') === $year;
                $dateKey = $date->format('Y-m-d');
                $count = $isInYear ? (int) ($dailyCounts[$dateKey] ?? 0) : 0;
                $level = match (true) {
                    ! $isInYear || $count === 0 => 0,
                    $count === 1 => 1,
                    $count <= 3 => 2,
                    $count <= 6 => 3,
                    default => 4,
                };

                $days[] = [
                    'date' => $dateKey,
                    'dateLabel' => $date->translatedFormat('j F Y'),
                    'count' => $count,
                    'gradedCount' => $isInYear ? (int) ($dailyGradedCounts[$dateKey] ?? 0) : 0,
                    'reworkCount' => $isInYear ? (int) ($dailyReworkCounts[$dateKey] ?? 0) : 0,
                    'level' => $level,
                    'weekday' => $dayOffset + 1,
                    'inYear' => $isInYear,
                ];

                if ($isInYear && $date->day === 1) {
                    $months[] = [
                        'week' => $weekIndex,
                        'label' => $date->translatedFormat('M'),
                    ];
                }
            }

            $weeks[] = $days;
            $weekStart = $weekStart->addWeek();
            $weekIndex++;
        }

        return [
            'weeks' => $weeks,
            'months' => $months,
        ];
    }
}; ?>

<flux:main data-no-global-animations class="gaudev-shared-design min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full max-w-7xl space-y-7">
        <header class="relative isolate overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
            <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full border border-emerald-500/15"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -right-5 -top-14 size-48 rounded-full border border-emerald-500/10"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <flux:badge color="green" icon="clipboard-document-check">{{ __('Espace formateur') }}</flux:badge>
                    <h1 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Remises de projets') }}</h1>
                    <p class="mt-3 text-base leading-7 text-[#587068] dark:text-[#a4b8b0]">
                        {{ __('Corrigez les exercices et travaux pratiques remis par vos apprenants, puis retrouvez chaque note et demande de reprise.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-3 rounded-2xl border border-[#dcebe5] bg-[#f5faf8] px-3 py-2 dark:border-[#1a332c] dark:bg-[#102019]">
                        <x-user-avatar :user="$trainer" size="size-10" class="border-emerald-700/50 dark:border-emerald-500/50" />
                        <span class="min-w-0">
                            <span class="block text-xs text-[#71877f] dark:text-[#8aa39c]">{{ $isTrainerProfile ? 'Espace formateur' : 'Vue globale' }}</span>
                            <span class="block max-w-40 truncate text-sm font-semibold">{{ $trainer->name }}</span>
                        </span>
                    </div>

                    <a href="#reviewed-filter-panel" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-emerald-700/20 bg-white px-4 text-sm font-semibold text-emerald-800 transition-colors hover:border-emerald-600/40 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:bg-emerald-950/30">
                        <flux:icon.magnifying-glass class="size-4" aria-hidden="true" />
                        {{ __('Rechercher une remise') }}
                    </a>
                    <flux:button :href="route('dashboard')" variant="outline" icon="arrow-left" wire:navigate>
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
            <section class="overflow-hidden rounded-3xl border border-emerald-700/20 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-5 dark:border-emerald-500/20 dark:from-[#0e211b] dark:via-[#0c1815] dark:to-[#0b211b] sm:p-6" aria-labelledby="pending-submissions-heading">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl border border-emerald-600/20 bg-white text-emerald-700 shadow-sm dark:border-emerald-400/20 dark:bg-[#102019] dark:text-emerald-300">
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
                    <a href="{{ route('trainer.submissions.index', ['status' => \App\Models\UserProjectSubmission::STATUS_SUBMITTED]) }}" wire:navigate class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#052018] dark:hover:bg-emerald-400">
                        {{ __('Ouvrir la file complète') }} <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($pendingSubmissions as $pendingSubmission)
                        <article wire:key="pending-submission-{{ $pendingSubmission->getKey() }}" class="min-w-0 rounded-2xl border border-[#d5e7df] bg-white/90 p-4 dark:border-[#24483c] dark:bg-[#102019]/90">
                            <div class="flex items-start gap-3">
                                <x-user-avatar :user="$pendingSubmission->user" size="size-10" shape="rounded-xl" />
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
                            <a href="{{ route('trainer.submissions.review', ['submission' => $pendingSubmission]) }}" wire:navigate class="mt-4 inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-xl border border-emerald-700/20 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-emerald-400/25 dark:text-emerald-300 dark:hover:bg-emerald-950/30">
                                {{ __('Corriger la remise') }} <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section wire:key="correction-chart-{{ $activityYear }}-{{ $moduleFilter }}" x-data="trainerCorrectionActivityChart(@js($correctionChartData))" class="min-w-0 overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white p-4 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6" aria-labelledby="correction-trend-heading">
            <div class="flex min-w-0 flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <flux:badge color="green" icon="chart-bar">{{ __('Analyse des corrections') }}</flux:badge>
                    <h2 id="correction-trend-heading" class="mt-3 text-xl font-semibold">{{ __('Évolution mensuelle') }}</h2>
                    <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">Notes publiées et demandes de reprise en {{ $activityYear }}. Survolez une barre ou cliquez dessus pour garder son détail.</p>
                </div>
                <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between xl:justify-end">
                    <span class="text-sm font-medium text-[#587068] dark:text-[#a4b8b0]">{{ number_format($yearActivityCount, 0, ',', ' ') }} correction{{ $yearActivityCount === 1 ? '' : 's' }} en {{ $activityYear }}</span>
                    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Afficher ou masquer les séries du graphique') }}">
                        <button type="button" @click="toggleDataset(0)" :aria-pressed="isDatasetVisible(0)" :class="isDatasetVisible(0) ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-[#dcebe5] bg-white text-[#71877f] dark:border-[#1a332c] dark:bg-[#102019] dark:text-[#71877f]'" class="inline-flex min-h-9 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold" aria-label="{{ __('Afficher ou masquer les notes publiées') }}">
                            <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Notes publiées') }}
                        </button>
                        <button type="button" @click="toggleDataset(1)" :aria-pressed="isDatasetVisible(1)" :class="isDatasetVisible(1) ? 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300' : 'border-[#dcebe5] bg-white text-[#71877f] dark:border-[#1a332c] dark:bg-[#102019] dark:text-[#71877f]'" class="inline-flex min-h-9 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold" aria-label="{{ __('Afficher ou masquer les reprises demandées') }}">
                            <flux:icon.arrow-path class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" />{{ __('Reprises demandées') }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="relative mt-5 h-64 min-w-0 w-full sm:h-72">
                <canvas x-ref="canvas" wire:ignore role="img" aria-label="{{ __('Graphique des notes publiées et des reprises demandées par mois') }}"></canvas>
                <div
                    x-cloak
                    x-show="tooltip.visible"
                    :style="tooltipStyle()"
                    role="status"
                    aria-live="polite"
                    class="absolute z-50 w-60 max-w-[calc(100%_-_1rem)] rounded-xl border border-[#cfe3dc] bg-white p-2.5 text-[#0b1a16] shadow-lg dark:border-[#24483c] dark:bg-[#102019] dark:text-[#e8f2ef]">
                    <div class="flex items-start justify-between gap-3">
                        <strong class="text-xs font-semibold" x-text="tooltip.title"></strong>
                        <button
                            type="button"
                            @click.stop="dismissTooltip()"
                            aria-label="{{ __('Fermer le détail du graphique') }}"
                            class="grid size-5 shrink-0 place-items-center rounded-full text-[#71877f] hover:bg-[#f4faf8] dark:text-[#a4b8b0] dark:hover:bg-[#0c1815]">×</button>
                    </div>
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
                    <p x-show="tooltip.pinned" class="mt-1 text-[10px] text-[#71877f] dark:text-[#8aa39c]">{{ __('Détail épinglé') }}</p>
                </div>
            </div>
        </section>

        <section class="min-w-0 overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white p-4 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6" aria-labelledby="correction-activity-heading">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <flux:badge color="green" icon="squares-2x2">{{ __('Activité de contribution') }}</flux:badge>
                    <h2 id="correction-activity-heading" class="mt-3 text-xl font-semibold">{{ __('Historique des corrections') }}</h2>
                    <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Chaque case représente une journée. La couleur s’intensifie avec le nombre de corrections.') }}</p>
                </div>

                <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Choisir l’année de l’activité') }}">
                    @foreach ($activityYears as $year)
                        <button
                            wire:key="correction-year-{{ $year }}"
                            type="button"
                            wire:click="setActivityYear({{ $year }})"
                            wire:loading.attr="disabled"
                            wire:target="setActivityYear"
                            aria-pressed="{{ $activityYear === $year ? 'true' : 'false' }}"
                            class="rounded-xl border px-3 py-2 text-sm font-semibold {{ $activityYear === $year ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#062018]' : 'border-[#dcebe5] bg-white text-[#587068] hover:bg-[#f5faf8] dark:border-[#1a332c] dark:bg-[#102019] dark:text-[#a4b8b0] dark:hover:bg-[#142820]' }}">
                            {{ $year }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-3" aria-label="{{ __('Statistiques générales de l’activité') }}">
                <div class="rounded-2xl border border-[#e3eee9] bg-[#f8fbfa] px-4 py-3 dark:border-[#1a332c] dark:bg-[#102019]">
                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">Total en {{ $activityYear }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ number_format($yearActivityCount, 0, ',', ' ') }}</p>
                </div>
                <div class="rounded-2xl border border-[#e3eee9] bg-[#f8fbfa] px-4 py-3 dark:border-[#1a332c] dark:bg-[#102019]">
                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Moyenne par jour') }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ number_format($averageActivityPerDay, 1, ',', ' ') }}</p>
                </div>
                <div class="rounded-2xl border border-[#e3eee9] bg-[#f8fbfa] px-4 py-3 dark:border-[#1a332c] dark:bg-[#102019]">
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

            <div class="mt-6 w-full overflow-x-auto pb-2">
                <div
                    wire:key="correction-heatmap-{{ $activityYear }}-{{ $moduleFilter }}"
                    x-data="trainerCorrectionsHeatmap(@js($heatmapChartData))"
                    class="trainer-corrections-heatmap w-full min-w-[42rem]">
                    <div x-ref="chart" role="img" aria-label="{{ __('Calendrier thermique des corrections, de janvier à décembre') }}" class="w-full"></div>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-[#e3eee9] pt-4 dark:border-[#1a332c]">
                <p class="text-sm text-[#71877f] dark:text-[#8aa39c]">
                    <strong class="text-[#36524a] dark:text-[#c5d4ce]">{{ number_format($yearActivityCount, 0, ',', ' ') }}</strong>
                    correction{{ $yearActivityCount === 1 ? '' : 's' }} enregistrée{{ $yearActivityCount === 1 ? '' : 's' }} en {{ $activityYear }}
                </p>
                <div class="flex items-center gap-1.5 text-xs text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Légende du volume d’activité') }}">
                    <span>{{ __('Moins') }}</span>
                    <span class="size-3 rounded-[3px] border border-[#e4ece8] bg-[#edf3f0] dark:border-[#1a2923] dark:bg-[#15211d]"></span>
                    <span class="size-3 rounded-[3px] border border-emerald-300 bg-emerald-200 dark:border-emerald-900 dark:bg-emerald-950"></span>
                    <span class="size-3 rounded-[3px] border border-emerald-400 bg-emerald-400 dark:border-emerald-800 dark:bg-emerald-800"></span>
                    <span class="size-3 rounded-[3px] border border-emerald-500 bg-emerald-500 dark:border-emerald-600 dark:bg-emerald-600"></span>
                    <span class="size-3 rounded-[3px] border border-emerald-600 bg-emerald-700 dark:border-emerald-400 dark:bg-emerald-400"></span>
                    <span>{{ __('Plus') }}</span>
                </div>
            </div>
        </section>

        <section id="reviewed-filter-panel" class="relative z-20 min-w-0 scroll-mt-24 rounded-3xl border border-[#cfe3dc] bg-white p-4 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-5" aria-label="{{ __('Recherche et filtres') }}">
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
                            class="flex min-h-11 w-full min-w-0 items-center justify-between gap-3 rounded-xl border border-[#cfe3dc] bg-white px-3.5 py-2.5 text-left text-sm font-medium text-[#24433a] shadow-sm transition hover:border-emerald-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/25 dark:border-[#24483c] dark:bg-[#102019] dark:text-[#d5e5df] dark:hover:border-emerald-700 dark:focus-visible:ring-emerald-400/25">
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
                            class="absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-2xl border border-[#cfe3dc] bg-white p-2 shadow-xl shadow-[#15372b]/10 dark:border-[#24483c] dark:bg-[#0c1815] dark:shadow-black/30">
                            <label class="flex min-w-0 items-center gap-2 rounded-xl border border-[#e3eee9] bg-[#f7fbf9] px-3 dark:border-[#1a332c] dark:bg-[#08120f]">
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

                    <article wire:key="reviewed-submission-{{ $submission->getKey() }}" class="overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <div class="p-5 sm:p-6">
                            <div class="flex items-start gap-4">
                                <x-user-avatar :user="$submission->user" size="size-12" shape="rounded-2xl" />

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
                                <div class="rounded-2xl bg-[#f5faf8] p-3 dark:bg-[#102019]">
                                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Résultat') }}</p>
                                    <p class="mt-1 font-semibold">{{ $isPending ? __('À évaluer') : ($isGraded ? number_format((float) $submission->grade, 1, ',', ' ').' / '.$submission->project->points : __('À reprendre')) }}</p>
                                </div>
                                <div class="rounded-2xl bg-[#f5faf8] p-3 dark:bg-[#102019]">
                                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ $isPending ? __('Remis le') : __('Traité le') }}</p>
                                    <p class="mt-1 font-semibold">{{ ($submission->graded_at ?? $submission->submitted_at)?->translatedFormat('j M Y') ?? __('Date indisponible') }}</p>
                                </div>
                                <div class="col-span-2 rounded-2xl bg-[#f5faf8] p-3 dark:bg-[#102019] sm:col-span-1">
                                    <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Éléments remis') }}</p>
                                    <p class="mt-1 font-semibold">{{ $submission->getMedia('evidence')->count() + (filled($submission->submission_url) ? 1 : 0) + (filled($submission->source_code) ? 1 : 0) }}</p>
                                </div>
                            </div>

                            @if (filled($submission->feedback) && ! $isPending)
                                <div class="mt-4 rounded-2xl border border-[#dcebe5] bg-[#fbfdfc] p-4 dark:border-[#1a332c] dark:bg-[#0a1512]">
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#71877f] dark:text-[#8aa39c]">{{ __('Votre retour') }}</p>
                                    <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-6 text-[#36524a] dark:text-[#c5d4ce]">{{ $submission->feedback }}</p>
                                </div>
                            @endif

                <div class="mt-5 space-y-2">
                                <a href="{{ route('trainer.submissions.review', ['submission' => $submission]) }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl border border-[#cfe3dc] px-4 py-2.5 text-sm font-semibold text-[#174f3d] hover:bg-[#f4faf8] dark:border-[#24483c] dark:text-emerald-300 dark:hover:bg-[#102019]">
                                    {{ $isPending ? __('Corriger la remise') : __('Consulter le retour') }} <flux:icon.arrow-up-right class="size-4" />
                                </a>

                    <details class="group w-full">
                                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold text-[#587068] hover:bg-[#f4faf8] dark:text-[#a4b8b0] dark:hover:bg-[#102019]">
                                        {{ __('Détails de la remise') }}
                                        <flux:icon.chevron-down class="size-4 group-open:rotate-180" />
                                    </summary>

                                    <div class="mt-3 w-full rounded-2xl border border-[#dcebe5] bg-[#fbfdfc] p-4 dark:border-[#1a332c] dark:bg-[#0a1512] sm:min-w-96">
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
            <section class="rounded-3xl border border-dashed border-[#bfd8ce] bg-white px-6 py-14 text-center dark:border-[#24483c] dark:bg-[#0c1815]">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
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
</flux:main>
