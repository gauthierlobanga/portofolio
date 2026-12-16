<?php

use App\Models\FormationRegistration;
use App\Models\FormationModule;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Suivi de mes formations')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = auth()->user();
        $registrations = $user->formationRegistrations()
            ->with([
                'certificate',
                'formation' => fn (BelongsTo $query): BelongsTo => $query
                    ->with([
                        'user.media',
                        'modules' => fn ($modules) => $modules
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->with([
                                'userProgress' => fn ($progress) => $progress->where('user_id', $user->id),
                                'prerequisiteModule.userProgress' => fn ($progress) => $progress->where('user_id', $user->id),
                            ]),
                    ])
                    ->withCount([
                    'modules as active_modules_count' => fn (Builder $modules): Builder => $modules->where('is_active', true),
                    'modules as completed_modules_count' => fn (Builder $modules): Builder => $modules
                        ->where('is_active', true)
                        ->whereHas('userProgress', fn (Builder $progress): Builder => $progress
                            ->where('user_id', $user->id)
                            ->where('status', 'completed')),
                    'modules as in_progress_modules_count' => fn (Builder $modules): Builder => $modules
                        ->where('is_active', true)
                        ->whereHas('userProgress', fn (Builder $progress): Builder => $progress
                            ->where('user_id', $user->id)
                            ->where('status', 'in_progress')),
                ]),
            ])
            ->latest()
            ->get();

        $accessibleRegistrations = $registrations->filter(fn (FormationRegistration $registration): bool => $registration->hasActiveAccess() && $registration->formation !== null
        )->values();
        $completedRegistrations = $registrations->filter(function (FormationRegistration $registration): bool {
            $formation = $registration->formation;
            if ($formation === null) {
                return false;
            }

            $certificate = $registration->certificate;
            $hasPublishedCertificate = $certificate?->published_at !== null && $certificate?->revoked_at === null;
            $moduleCount = (int) ($formation->active_modules_count ?? 0);
            $completedModuleCount = (int) ($formation->completed_modules_count ?? 0);
            $hasCompletedCourse = $registration->status === FormationRegistration::STATUS_APPROVED
                && $registration->hasEligiblePayment()
                && $moduleCount > 0
                && $completedModuleCount >= $moduleCount;

            return $hasPublishedCertificate || $hasCompletedCourse;
        })->values();
        $formationIds = $accessibleRegistrations->pluck('formation_id')->all();
        $totalModules = (int) $accessibleRegistrations->sum(fn (FormationRegistration $registration): int => (int) ($registration->formation?->active_modules_count ?? 0)
        );
        $completedModules = (int) $accessibleRegistrations->sum(fn (FormationRegistration $registration): int => (int) ($registration->formation?->completed_modules_count ?? 0)
        );

        $progressQuery = UserModuleProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('module', fn (Builder $modules): Builder => $modules
                ->whereIn('formation_id', $formationIds)
                ->where('is_active', true));
        $moduleScoreAverages = (clone $progressQuery)
            ->with('module:id,formation_id')
            ->whereNotNull('score')
            ->get(['id', 'formation_module_id', 'score'])
            ->groupBy(fn (UserModuleProgress $progress): string => (string) $progress->module?->formation_id)
            ->map(fn ($moduleProgress): float => round((float) $moduleProgress->avg('score'), 2));
        $inProgressModules = (clone $progressQuery)->where('status', 'in_progress')->count();
        $activityStart = CarbonImmutable::now()->subDays(6)->startOfDay();
        $activityEnd = CarbonImmutable::now()->endOfDay();
        $activity = (clone $progressQuery)
            ->whereBetween('updated_at', [$activityStart, $activityEnd])
            ->get(['updated_at'])
            ->groupBy(fn (UserModuleProgress $progress): string => $progress->updated_at->toDateString());
        $weekDays = collect(range(0, 6))->map(fn (int $day): CarbonImmutable => $activityStart->addDays($day));

        $gradedAttemptsQuery = UserAssessmentAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', 'graded');
        $assessmentMetrics = (clone $gradedAttemptsQuery)
            ->selectRaw('COUNT(*) as attempts_count, SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed_count, AVG(score) as average_score')
            ->first();
        $scoreByType = UserAssessmentAttempt::query()
            ->join('assessments', 'assessments.id', '=', 'user_assessment_attempts.assessment_id')
            ->where('user_assessment_attempts.user_id', $user->id)
            ->where('user_assessment_attempts.status', 'graded')
            ->whereNull('user_assessment_attempts.competition_announcement_id')
            ->where(function (Builder $assessments): void {
                $assessments->whereNotNull('assessments.formation_id')
                    ->orWhereNotNull('assessments.formation_module_id');
            })
            ->selectRaw('assessments.type as type, AVG(user_assessment_attempts.score) as average_score')
            ->groupBy('assessments.type')
            ->get()
            ->pluck('average_score', 'type')
            ->map(fn (mixed $average): float => round((float) $average));
        $assessmentHistory = UserAssessmentAttempt::query()
            ->with(['assessment.module.formation', 'assessment.formation'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['started', 'completed', 'graded'])
            ->whereNull('competition_announcement_id')
            ->whereHas('assessment', fn (Builder $assessments): Builder => $assessments
                ->where(fn (Builder $formationAssessments): Builder => $formationAssessments
                    ->whereNotNull('formation_id')
                    ->orWhereNotNull('formation_module_id')))
            ->latest('started_at')
            ->simplePaginate(10, ['id', 'assessment_id', 'status', 'score', 'passed', 'started_at', 'completed_at'], 'assessment-history-page');
        $moduleHistory = UserModuleProgress::query()
            ->with(['module.formation'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['completed', 'failed'])
            ->whereHas('module')
            ->latest('completed_at')
            ->simplePaginate(10, ['id', 'formation_module_id', 'status', 'score', 'completed_at', 'updated_at'], 'module-history-page');
        $courseProgress = $accessibleRegistrations->map(function (FormationRegistration $registration): array {
            $formation = $registration->formation;
            $moduleCount = (int) ($formation?->active_modules_count ?? 0);
            $completedCount = (int) ($formation?->completed_modules_count ?? 0);

            return [
                'label' => Str::limit((string) ($formation?->localized('title') ?? __('Formation')), 24),
                'value' => $moduleCount > 0 ? min(100, (int) round(($completedCount / $moduleCount) * 100)) : 0,
            ];
        });

        $lastProgress = (clone $progressQuery)
            ->with('module.formation')
            ->whereNotNull('last_accessed_at')
            ->latest('last_accessed_at')
            ->first();
        $learningSuggestions = [];

        foreach ($registrations as $registration) {
            $learningSuggestions[(string) $registration->getKey()] = $this->buildLearningSuggestion($registration, $user);
        }

        $resumeRegistration = $lastProgress?->module?->formation_id !== null
            ? $accessibleRegistrations->first(fn (FormationRegistration $registration): bool => (string) $registration->formation_id === (string) $lastProgress->module->formation_id)
            : null;
        $resumeLearningSuggestion = $resumeRegistration
            ? ($learningSuggestions[(string) $resumeRegistration->getKey()] ?? null)
            : null;
        $unreadNotifications = $user->unreadNotifications()->count();

        return [
            'registrations' => $registrations,
            'accessibleRegistrations' => $accessibleRegistrations,
            'completedRegistrations' => $completedRegistrations,
            'assessmentHistory' => $assessmentHistory,
            'moduleHistory' => $moduleHistory,
            'notifications' => $user->unreadNotifications()->latest()->limit(4)->get(),
            'stats' => [
                'courses' => $accessibleRegistrations->count(),
                'completedCourses' => $completedRegistrations->count(),
                'pendingRegistrations' => $registrations->filter(fn (FormationRegistration $registration): bool => in_array($registration->status, [FormationRegistration::STATUS_PENDING, FormationRegistration::STATUS_WAITLISTED], true)
                    || ($registration->status === FormationRegistration::STATUS_APPROVED && $registration->payment_status === FormationRegistration::PAYMENT_PENDING)
                )->count(),
                'totalModules' => $totalModules,
                'completedModules' => $completedModules,
                'inProgressModules' => $inProgressModules,
                'moduleCompletion' => $totalModules > 0 ? (int) round(($completedModules / $totalModules) * 100) : 0,
                'assessmentAverage' => (int) round((float) ($assessmentMetrics?->average_score ?? 0)),
                'gradedAssessments' => (int) ($assessmentMetrics?->attempts_count ?? 0),
                'passedAssessments' => (int) ($assessmentMetrics?->passed_count ?? 0),
                'unreadNotifications' => $unreadNotifications,
                'certificateCount' => $completedRegistrations->filter(fn (FormationRegistration $registration): bool => $registration->certificate?->published_at !== null && $registration->certificate?->revoked_at === null)->count(),
            ],
            'lastProgress' => $lastProgress,
            'learningSuggestions' => $learningSuggestions,
            'resumeLearningSuggestion' => $resumeLearningSuggestion,
            'moduleScoreAverages' => $moduleScoreAverages,
            'chartData' => [
                'activity' => [
                    'labels' => $weekDays->map(fn (CarbonImmutable $day): string => Str::ucfirst($day->translatedFormat('D')))->all(),
                    'values' => $weekDays->map(fn (CarbonImmutable $day): int => $activity->get($day->toDateString(), collect())->count())->all(),
                ],
                'modules' => [
                    'values' => [$completedModules, $inProgressModules, max(0, $totalModules - $completedModules - $inProgressModules)],
                ],
                'assessments' => [
                    'labels' => $scoreByType->keys()->map(fn (string $type): string => Str::headline($type))->all(),
                    'values' => $scoreByType->values()->all(),
                ],
                'courses' => [
                    'labels' => $courseProgress->pluck('label')->all(),
                    'values' => $courseProgress->pluck('value')->all(),
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     state: 'completed'|'next'|'none',
     *     completed: int,
     *     total: int,
     *     module: FormationModule|null,
     *     module_number: int|null,
     *     can_open_module: bool,
     *     action_label: string
     * }
     */
    private function buildLearningSuggestion(FormationRegistration $registration, User $user): array
    {
        $formation = $registration->formation;
        $modules = $formation?->modules ?? collect();
        $completed = $modules->filter(fn (FormationModule $module): bool => $module->userProgress->first()?->status === 'completed')->count();
        $total = $modules->count();

        if (! $formation || $total === 0) {
            return [
                'state' => 'none',
                'completed' => $completed,
                'total' => $total,
                'module' => null,
                'module_number' => null,
                'can_open_module' => false,
                'action_label' => __('Accéder à la formation'),
            ];
        }

        if ($completed >= $total) {
            return [
                'state' => 'completed',
                'completed' => $completed,
                'total' => $total,
                'module' => null,
                'module_number' => null,
                'can_open_module' => false,
                'action_label' => __('Explorer les formations'),
            ];
        }

        $nextModule = $modules->first(fn (FormationModule $module): bool => $module->userProgress->first()?->status !== 'completed');
        $prerequisite = $nextModule?->prerequisiteModule;
        $prerequisiteIsComplete = ! $nextModule?->prerequisite_module_id
            || ($prerequisite
                && (string) $prerequisite->formation_id === (string) $nextModule->formation_id
                && (! $prerequisite->is_active || $prerequisite->userProgress->first()?->status === 'completed'));
        $canOpenModule = $nextModule instanceof FormationModule
            && $prerequisiteIsComplete
            && $formation->canAccessModuleContent($nextModule, $user);
        $nextModuleIndex = $nextModule
            ? $modules->search(fn (FormationModule $module): bool => (string) $module->getKey() === (string) $nextModule->getKey())
            : false;
        $moduleStatus = $nextModule?->userProgress->first()?->status;

        return [
            'state' => 'next',
            'completed' => $completed,
            'total' => $total,
            'module' => $nextModule,
            'module_number' => $nextModuleIndex === false ? null : $nextModuleIndex + 1,
            'can_open_module' => $canOpenModule,
            'action_label' => ! $canOpenModule
                ? __('Consulter les accès')
                : (in_array($moduleStatus, ['in_progress', 'failed'], true)
                    ? __('Continuer le module')
                    : ($completed > 0 ? __('Commencer le module suivant') : __('Commencer la formation'))),
        ];
    }
};
?>

<flux:main data-no-global-animations class="min-h-dvh bg-zinc-50 px-4 py-7 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 sm:px-6 lg:px-8 lg:py-10" wire:poll.90s x-data x-on:portfolio-notification-received.window="$wire.$refresh()">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-7">
        <header class="relative isolate overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <div class="pointer-events-none absolute -right-16 -top-28 -z-10 size-96 rounded-full bg-emerald-400/15 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-36 left-1/3 -z-10 size-80 rounded-full bg-cyan-400/10 blur-3xl" aria-hidden="true"></div>
            <div class="flex flex-col justify-between gap-8 p-6 sm:p-9 lg:flex-row lg:items-end lg:p-10">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-900/70 dark:bg-emerald-950/50 dark:text-emerald-200">
                        <flux:icon.sparkles class="size-4" /> {{ __('Espace apprenant') }}
                    </span>
                    <h1 class="mt-4 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">{{ __('Votre parcours, en un coup d’œil') }}</h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Suivez votre progression, reprenez vos modules et retrouvez les retours de vos formateurs depuis un espace unique.') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('notifications') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700  hover:border-emerald-300 hover:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:border-emerald-800 dark:hover:text-emerald-300">
                        <flux:icon.bell class="size-4" /> Notifications
                        @if ($stats['unreadNotifications'] > 0)<span class="flex min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1.5 py-0.5 text-[11px] text-white">{{ $stats['unreadNotifications'] }}</span>@endif
                    </a>
                    <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-zinc-950 px-4 py-2.5 text-sm font-semibold text-white  hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500 dark:bg-white dark:text-zinc-950 dark:hover:bg-emerald-200">
                        {{ __('Explorer le catalogue') }} <flux:icon.arrow-up-right class="size-4" />
                    </a>
                </div>
            </div>
            <div class="grid border-t border-zinc-200/80 bg-zinc-50/70 sm:grid-cols-3 dark:border-zinc-800 dark:bg-zinc-950/40">
                <div class="flex items-center gap-3 px-6 py-4 sm:px-9">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"><flux:icon.academic-cap class="size-5" /></span>
                    <div><p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Parcours accessibles') }}</p><p class="font-semibold tabular-nums">{{ $stats['courses'] }} <span class="font-normal text-zinc-500">· {{ $stats['completedCourses'] }} terminé(s)</span></p></div>
                </div>
                <div class="flex items-center gap-3 border-t border-zinc-200/80 px-6 py-4 sm:border-s sm:border-t-0 sm:px-9 dark:border-zinc-800">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200"><flux:icon.chart-bar class="size-5" /></span>
                    <div class="min-w-0 flex-1"><div class="flex items-center justify-between gap-3 text-xs"><span class="text-zinc-500 dark:text-zinc-400">{{ __('Progression globale') }}</span><span class="font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $stats['moduleCompletion'] }}%</span></div><div x-data="progressReveal({{ $stats['moduleCompletion'] }})" x-intersect.once="reveal()" class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-cyan-400 transition-[width] duration-1000 ease-out motion-reduce:transition-none" x-bind:style="{ width: animatedWidth }"></div></div></div>
                </div>
                <div class="flex items-center gap-3 border-t border-zinc-200/80 px-6 py-4 sm:border-s sm:border-t-0 sm:px-9 dark:border-zinc-800">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-200"><flux:icon.trophy class="size-5" /></span>
                    <div><p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Certificats obtenus') }}</p><p class="font-semibold tabular-nums">{{ $stats['certificateCount'] }}</p></div>
                </div>
            </div>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Indicateurs d’apprentissage') }}">
            @php
                $metrics = [
                    ['label' => __('Modules terminés'), 'value' => $stats['completedModules'].' / '.$stats['totalModules'], 'badge' => $stats['inProgressModules'].' '.__('en cours'), 'icon' => 'check-badge', 'tone' => 'emerald', 'series' => [0, max(1, (int) $stats['inProgressModules']), max(1, (int) $stats['completedModules'])]],
                    ['label' => __('Taux de complétion'), 'value' => $stats['moduleCompletion'].'%', 'badge' => __('Progression'), 'icon' => 'chart-pie', 'tone' => 'blue', 'series' => [10, max(15, (int) round($stats['moduleCompletion'] * 0.6)), max(20, (int) $stats['moduleCompletion'])]],
                    ['label' => __('Score moyen'), 'value' => $stats['assessmentAverage'].'%', 'badge' => $stats['passedAssessments'].' '.__('réussie(s)'), 'icon' => 'trophy', 'tone' => 'amber', 'series' => [15, max(20, (int) round($stats['assessmentAverage'] * 0.7)), max(25, (int) $stats['assessmentAverage'])]],
                    ['label' => __('Demandes en attente'), 'value' => $stats['pendingRegistrations'], 'badge' => __('À confirmer'), 'icon' => 'clock', 'tone' => 'purple', 'series' => [0, max(1, (int) $stats['pendingRegistrations']), max(0, (int) $stats['pendingRegistrations'])]],
                ];
            @endphp
            @foreach ($metrics as $metric)
                <x-stat-card
                    wire:key="learning-metric-{{ Str::slug($metric['label']) }}"
                    :label="$metric['label']"
                    :value="$metric['value']"
                    :badge="$metric['badge']"
                    :icon="$metric['icon']"
                    :tone="$metric['tone']"
                    :series="$metric['series']"
                />
            @endforeach
        </section>

        @if ($lastProgress?->module?->formation)
            @php
                $resumeFormation = $lastProgress->module->formation;
                $resumeSuggestion = $resumeLearningSuggestion;
                $resumeIsComplete = $resumeSuggestion['state'] === 'completed';
                $resumeModule = $resumeSuggestion['module'] ?? $lastProgress->module;
                $resumePercent = $resumeSuggestion['total'] > 0
                    ? (int) round(($resumeSuggestion['completed'] / $resumeSuggestion['total']) * 100)
                    : 0;
                $resumeUrl = $resumeIsComplete
                    ? route('formations.index')
                    : ($resumeSuggestion['can_open_module']
                        ? route('formations.learn', ['formation' => $resumeFormation->slug, 'module' => $resumeModule->slug])
                        : route('formations.show', $resumeFormation->slug));
            @endphp
            <section class="relative isolate overflow-hidden rounded-2xl border border-[#cfe3dc] bg-gradient-to-br from-white via-[#f4faf8] to-[#eaf5f1] p-5 shadow-sm dark:border-[#24483c] dark:from-[#0c1815] dark:via-[#102019] dark:to-[#0d211a] sm:p-6">
                <div class="pointer-events-none absolute -right-12 -top-20 -z-10 size-56 rounded-full bg-emerald-400/15 blur-3xl" aria-hidden="true"></div>
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div class="grid size-16 shrink-0 place-items-center rounded-2xl bg-white text-emerald-700 shadow-sm ring-1 ring-emerald-100 dark:bg-[#0b1511] dark:text-emerald-300 dark:ring-[#24483c]">
                        @if ($resumeIsComplete)
                            <flux:icon.check-badge class="size-8" />
                        @else
                            <flux:icon.play class="size-7" />
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ $resumeIsComplete ? __('Formation terminée') : __('Prochaine étape de votre parcours') }}</p>
                        <h2 class="mt-1 break-words text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $resumeIsComplete ? $resumeFormation->localized('title') : $resumeModule->localized('title') }}</h2>
                        <p class="mt-1 text-sm leading-5 text-zinc-600 dark:text-zinc-400">
                            @if ($resumeIsComplete)
                                {{ __('Vous avez validé les :total modules de cette formation. Continuez avec un autre parcours.', ['total' => $resumeSuggestion['total']]) }}
                            @else
                                {{ $resumeFormation->localized('title') }} · {{ __('Module :number sur :total', ['number' => $resumeSuggestion['module_number'] ?? 1, 'total' => $resumeSuggestion['total']]) }}
                            @endif
                        </p>
                        <div class="mt-3 flex items-center gap-3">
                            <div class="h-2 min-w-0 flex-1 overflow-hidden rounded-full bg-emerald-100 dark:bg-[#1a332c]" role="progressbar" aria-label="{{ __('Progression de la formation') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $resumePercent }}">
                                <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-teal-400 dark:from-emerald-400 dark:to-teal-300" style="width: {{ $resumePercent }}%"></div>
                            </div>
                            <span class="shrink-0 text-xs font-semibold tabular-nums text-emerald-900 dark:text-emerald-200">{{ $resumePercent }} %</span>
                        </div>
                    </div>
                    <a href="{{ $resumeUrl }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#07110d] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0c1815]">
                        @if ($resumeIsComplete)
                            <flux:icon.academic-cap class="size-4" /> {{ __('Explorer les formations') }}
                        @else
                            <flux:icon.play class="size-4" /> {{ $resumeSuggestion['action_label'] }}
                        @endif
                        <flux:icon.arrow-right class="size-4" />
                    </a>
                </div>
            </section>
        @endif

        <section
            class="grid gap-5 xl:grid-cols-2"
            aria-label="{{ __('Analyses d’apprentissage') }}"
            data-learning-dashboard-charts
            data-chart-data="{{ json_encode($chartData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
        >
            <article class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" data-dashboard-chart-card>
                <div class="flex items-start justify-between gap-4"><div><h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Rythme d’apprentissage') }}</h2><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Activité sur les sept derniers jours') }}</p></div><flux:icon.calendar-days class="size-5 text-emerald-600 dark:text-emerald-300" /></div>
                <div class="relative mt-5 h-64"><canvas wire:ignore data-dashboard-chart="activity" class="block h-full w-full" role="img" aria-label="{{ __('Activité d’apprentissage sur les sept derniers jours') }}"></canvas></div>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" data-dashboard-chart-card>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('État des modules') }}</h2>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Répartition de votre charge de formation') }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-zinc-600 dark:text-zinc-400">
                            <span class="inline-flex items-center gap-1.5"><flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Terminés') }}</span>
                            <span class="inline-flex items-center gap-1.5"><flux:icon.play class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" />{{ __('En cours') }}</span>
                            <span class="inline-flex items-center gap-1.5"><flux:icon.clock class="size-4 text-slate-500 dark:text-slate-400" aria-hidden="true" />{{ __('À démarrer') }}</span>
                        </div>
                    </div>
                    <flux:icon.chart-pie class="size-5 text-blue-600 dark:text-blue-300" />
                </div>
                <div class="relative mt-5 h-64"><canvas wire:ignore data-dashboard-chart="modules" class="block h-full w-full" role="img" aria-label="{{ __('Répartition des modules terminés, en cours et à démarrer') }}"></canvas></div>
            </article>
            <article class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" data-dashboard-chart-card>
                <div class="flex items-start justify-between gap-4"><div><h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Résultats des évaluations') }}</h2><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Votre score par type d’évaluation · {{ $stats['gradedAssessments'] }} résultat(s)</p></div><flux:icon.presentation-chart-bar class="size-5 text-violet-600 dark:text-violet-300" /></div>
                <div class="relative mt-5 h-64"><canvas wire:ignore data-dashboard-chart="assessments" class="block h-full w-full" role="img" aria-label="{{ __('Scores moyens par type d’évaluation') }}"></canvas></div>
                @if ($stats['gradedAssessments'] === 0)<p class="mt-2 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('Les résultats apparaîtront ici après votre première évaluation.') }}</p>@endif
            </article>
            <article class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" data-dashboard-chart-card>
                <div class="flex items-start justify-between gap-4"><div><h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Progression par formation') }}</h2><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Comparaison de vos parcours accessibles') }}</p></div><flux:icon.presentation-chart-line class="size-5 text-cyan-600 dark:text-cyan-300" /></div>
                <div class="relative mt-5 h-64"><canvas wire:ignore data-dashboard-chart="courses" class="block h-full w-full" role="img" aria-label="{{ __('Progression de chaque formation accessible') }}"></canvas></div>
                @if ($accessibleRegistrations->isEmpty())<p class="mt-2 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('Vos formations accessibles apparaîtront ici.') }}</p>@endif
            </article>
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(18rem,0.75fr)]">
            <section class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" aria-labelledby="learning-courses-title" x-data="{ search: '', filter: 'all', matches(title, status) { return (this.filter === 'all' || this.filter === status) && title.toLowerCase().includes(this.search.trim().toLowerCase()) } }">
                <header class="border-b border-zinc-100 pb-5 dark:border-zinc-800">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div class="flex items-start gap-3.5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200"><flux:icon.academic-cap class="size-5" /></span>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Mon espace de formation') }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2.5"><h2 id="learning-courses-title" class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Mes parcours') }}</h2><span class="rounded-md bg-zinc-100 px-2 py-1 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $registrations->count() }}</span></div>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Suivez vos jalons, vos accès et les prochaines étapes.') }}</p>
                            </div>
                        </div>
                        <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex min-h-9 shrink-0 items-center justify-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-xs font-semibold text-zinc-700 hover:border-emerald-300 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-200 dark:hover:text-emerald-200"><flux:icon.plus class="size-4" /> {{ __('Découvrir une formation') }}</a>
                    </div>
                    <div class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <label class="relative block w-full lg:max-w-xs"><span class="sr-only">{{ __('Rechercher une formation') }}</span><flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" /><input type="search" x-model="search" placeholder="{{ __('Rechercher un parcours…') }}" class="min-h-10 w-full rounded-lg border border-zinc-200 bg-zinc-50 py-2 pl-10 pr-3 text-sm text-zinc-900 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"></label>
                        <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Filtrer les formations') }}">
                            <button type="button" @click="filter = 'all'" :aria-pressed="filter === 'all'" class="rounded-lg border px-3 py-2 text-xs font-semibold" :class="filter === 'all' ? 'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-950' : 'border-zinc-200 text-zinc-600 hover:border-zinc-400 dark:border-zinc-700 dark:text-zinc-300'">{{ __('Tout') }} <span class="ml-1 opacity-70">{{ $registrations->count() }}</span></button>
                            <button type="button" @click="filter = 'active'" :aria-pressed="filter === 'active'" class="rounded-lg border px-3 py-2 text-xs font-semibold" :class="filter === 'active' ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-zinc-950' : 'border-zinc-200 text-zinc-600 hover:border-emerald-300 dark:border-zinc-700 dark:text-zinc-300'">{{ __('En cours') }} <span class="ml-1 opacity-70">{{ $accessibleRegistrations->filter(fn ($registration) => (int) ($registration->formation?->active_modules_count ?? 0) === 0 || (int) ($registration->formation?->completed_modules_count ?? 0) < (int) ($registration->formation?->active_modules_count ?? 0))->count() }}</span></button>
                            <button type="button" @click="filter = 'completed'" :aria-pressed="filter === 'completed'" class="rounded-lg border px-3 py-2 text-xs font-semibold" :class="filter === 'completed' ? 'border-blue-700 bg-blue-700 text-white dark:border-blue-400 dark:bg-blue-400 dark:text-zinc-950' : 'border-zinc-200 text-zinc-600 hover:border-blue-300 dark:border-zinc-700 dark:text-zinc-300'">{{ __('Terminés') }} <span class="ml-1 opacity-70">{{ $stats['completedCourses'] }}</span></button>
                            <button type="button" @click="filter = 'pending'" :aria-pressed="filter === 'pending'" class="rounded-lg border px-3 py-2 text-xs font-semibold" :class="filter === 'pending' ? 'border-amber-700 bg-amber-700 text-white dark:border-amber-400 dark:bg-amber-400 dark:text-zinc-950' : 'border-zinc-200 text-zinc-600 hover:border-amber-300 dark:border-zinc-700 dark:text-zinc-300'">{{ __('En attente') }} <span class="ml-1 opacity-70">{{ $stats['pendingRegistrations'] }}</span></button>
                        </div>
                    </div>
                </header>

                <div class="mt-5 space-y-4">
                    @forelse ($registrations as $registration)
                        @php
                            $formation = $registration->formation;
                            $learningSuggestion = $learningSuggestions[(string) $registration->getKey()] ?? null;
                            $canAccess = $registration->hasActiveAccess();
                            $onlineUrl = $canAccess && $formation?->hasOnlineAccess()
                                ? $formation?->safeOnlineUrl()
                                : null;
                            $moduleCount = (int) ($formation?->active_modules_count ?? 0);
                            $completedModuleCount = (int) ($formation?->completed_modules_count ?? 0);
                            $inProgressModuleCount = (int) ($formation?->in_progress_modules_count ?? 0);
                            $progress = $moduleCount > 0 ? min(100, (int) round(($completedModuleCount / $moduleCount) * 100)) : 0;
                            $moduleProgressLabel = $completedModuleCount.' sur '.$moduleCount.' modules terminés';
                            if ($inProgressModuleCount > 0) {
                                $moduleProgressLabel .= ' · '.$inProgressModuleCount.' en cours';
                            }
                            $isAwaitingAccess = in_array($registration->status, [\App\Models\FormationRegistration::STATUS_PENDING, \App\Models\FormationRegistration::STATUS_WAITLISTED], true)
                                || ($registration->status === \App\Models\FormationRegistration::STATUS_APPROVED && $registration->payment_status === \App\Models\FormationRegistration::PAYMENT_PENDING);
                            $courseFilter = ! $canAccess ? ($isAwaitingAccess ? 'pending' : 'closed') : ($moduleCount > 0 && $progress >= 100 ? 'completed' : 'active');
                            $statusConfig = match ($registration->status) {
                                'approved' => ['label' => 'Approuvée', 'classes' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'],
                                'pending' => ['label' => 'En attente', 'classes' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300'],
                                'waitlisted' => ['label' => 'Liste d’attente', 'classes' => 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300'],
                                'rejected' => ['label' => 'Refusée', 'classes' => 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300'],
                                'cancelled' => ['label' => 'Annulée', 'classes' => 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'],
                                default => ['label' => ucfirst($registration->status), 'classes' => 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'],
                            };
                        @endphp
                        <article wire:key="tracking-course-{{ $registration->id }}" data-course-card x-show="matches(@js(Str::lower((string) ($formation?->localized('title') ?? __('Formation indisponible')))), @js($courseFilter))" class="group overflow-hidden rounded-xl border border-zinc-200 bg-white hover:border-emerald-300 dark:border-zinc-800 dark:bg-zinc-950/30 dark:hover:border-emerald-900">
                            <div class="flex flex-col sm:flex-row">
                                <div class="relative aspect-[16/7] w-full shrink-0 overflow-hidden bg-gradient-to-br from-emerald-50 via-white to-slate-100 sm:aspect-auto sm:min-h-44 sm:w-48 dark:from-zinc-900 dark:via-emerald-950/30 dark:to-zinc-950 lg:w-52">
                                    @if ($formation?->thumb_url)<img src="{{ $formation->thumb_url }}" alt="{{ $formation->localized('title') }}" loading="lazy" decoding="async" class="size-full object-contain p-4 sm:p-3">@else<div class="flex size-full min-h-36 items-center justify-center text-emerald-700 dark:text-emerald-300"><flux:icon.academic-cap class="size-10" /></div>@endif
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col p-4 sm:p-5">
                                    <div class="flex flex-wrap items-center justify-between gap-2"><div class="flex flex-wrap items-center gap-2"><p class="text-xs text-zinc-500 dark:text-zinc-400">Inscrit·e le {{ $registration->created_at?->translatedFormat('j F Y') }}</p><span class="rounded-md border px-2 py-1 text-xs font-semibold {{ $statusConfig['classes'] }}">{{ $statusConfig['label'] }}</span></div>@if ($registration->certificate?->published_at !== null && $registration->certificate?->revoked_at === null)<span class="inline-flex items-center gap-1 rounded-md bg-violet-50 px-2 py-1 text-xs font-semibold text-violet-800 dark:bg-violet-950/50 dark:text-violet-200"><flux:icon.document-check class="size-3.5" /> {{ __('Certificat') }}</span>@endif</div>
                                    <h3 class="mt-2.5 text-lg font-semibold leading-6 text-zinc-950 dark:text-white">{{ $formation?->localized('title') ?? __('Formation indisponible') }}</h3>
                                    <p class="mt-1 line-clamp-2 text-sm leading-5 text-zinc-600 dark:text-zinc-400">{{ $formation?->localizedPlainText('excerpt', 130) ?: $formation?->localizedPlainText('content', 130) ?: __('Retrouvez les ressources et les étapes de cette formation.') }}</p>
                                    @if ($formation && (filled($formation->niveau) || filled($formation->duration) || filled($formation->delivery_mode) || $formation->user))
                                        <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                            @if ($formation->user)
                                                <span class="inline-flex items-center gap-1.5 font-medium text-zinc-700 dark:text-zinc-200">
                                                    <x-user-avatar :user="$formation->user" size="size-5" />
                                                    {{ $formation->user->name }}
                                                </span>
                                            @endif
                                            @if (filled($formation->niveau))<span class="inline-flex items-center gap-1"><flux:icon.signal class="size-3.5" /> {{ $formation->niveau }}</span>@endif
                                            @if (filled($formation->duration))<span class="inline-flex items-center gap-1"><flux:icon.clock class="size-3.5" /> {{ $formation->duration }}</span>@endif
                                            @if (filled($formation->delivery_mode))<span class="inline-flex items-center gap-1"><flux:icon.computer-desktop class="size-3.5" /> {{ ucfirst($formation->delivery_mode) }}</span>@endif
                                        </div>
                                    @endif
                                    @if ($canAccess && $moduleCount > 0)
                                        <div class="mt-4 flex flex-col gap-2"><div class="flex items-center justify-between gap-3 text-xs"><span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $moduleProgressLabel }}</span><span class="font-semibold tabular-nums text-zinc-950 dark:text-white">{{ $progress }} %</span></div><div x-data="progressReveal({{ $progress }})" x-intersect.once="reveal()" class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800" role="progressbar" aria-label="Progression de {{ $formation->localized('title') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}"><div class="h-full rounded-full bg-emerald-600 transition-[width] duration-1000 ease-out dark:bg-emerald-400 motion-reduce:transition-none" x-bind:style="{ width: animatedWidth }"></div></div>@if ($moduleScoreAverages->has((string) $formation->getKey()))<p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Moyenne des notes des modules :') }} <span class="font-semibold tabular-nums text-zinc-800 dark:text-zinc-200">{{ number_format($moduleScoreAverages->get((string) $formation->getKey()), 2, ',', ' ') }} %</span></p>@endif</div>
                                    @elseif ($canAccess)
                                        <p class="mt-4 rounded-xl bg-emerald-50 px-3.5 py-3 text-sm text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ __('Votre accès est actif. Les ressources du cours sont disponibles.') }}</p>
                                    @else
                                        <p class="mt-4 rounded-xl bg-amber-50 px-3.5 py-3 text-sm leading-5 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">@if ($registration->status === \App\Models\FormationRegistration::STATUS_REJECTED)Votre demande d’inscription n’a pas été retenue. Consultez vos notifications pour les détails.@elseif ($registration->status === \App\Models\FormationRegistration::STATUS_CANCELLED)Cette inscription a été annulée.@elseif ($registration->access_expires_at && $registration->access_expires_at->isPast())Votre accès à cette formation a expiré. Contactez l’équipe si vous souhaitez le renouveler.@elseif ($registration->status === \App\Models\FormationRegistration::STATUS_APPROVED && $registration->payment_status === \App\Models\FormationRegistration::PAYMENT_PENDING)Votre accès sera activé dès confirmation du paiement.@elseVotre inscription doit être approuvée avant l’accès au cours.@endif</p>
                                    @endif
                                    <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-4">
                                        @if ($formation && ($canAccess || $learningSuggestion['state'] === 'completed'))
                                            @php
                                                $learningActionUrl = $learningSuggestion['state'] === 'completed'
                                                    ? route('formations.index')
                                                    : ($learningSuggestion['can_open_module'] && $learningSuggestion['module'] instanceof FormationModule
                                                        ? route('formations.learn', ['formation' => $formation->slug, 'module' => $learningSuggestion['module']->slug])
                                                        : route('formations.show', $formation->slug));
                                            @endphp
                                            <a href="{{ $learningActionUrl }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-zinc-950 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 dark:bg-white dark:text-zinc-950 dark:hover:bg-emerald-200">
                                                @if ($learningSuggestion['state'] === 'completed')
                                                    <flux:icon.academic-cap class="size-4" /> {{ __('Explorer les formations') }}
                                                @elseif ($learningSuggestion['can_open_module'])
                                                    <flux:icon.play class="size-4" /> {{ $learningSuggestion['action_label'] }}
                                                @else
                                                    <flux:icon.lock-open class="size-4" /> {{ __('Consulter les accès') }}
                                                @endif
                                            </a>
                                        @else
                                            <span class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-zinc-200 px-3.5 py-2 text-sm font-medium text-zinc-500 dark:border-zinc-800 dark:text-zinc-400"><flux:icon.lock-closed class="size-4" /> {{ __('Accès en attente') }}</span>
                                        @endif
                                        @if ($onlineUrl)
                                            <a href="{{ $onlineUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2 text-sm font-semibold text-sky-800  hover:border-sky-300 hover:bg-sky-100 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200 dark:hover:bg-sky-950/70">
                                                <flux:icon.arrow-top-right-on-square class="size-4" /> {{ __('Rejoindre la session') }}
                                            </a>
                                        @endif
                                        @if ($registration->certificate?->published_at !== null && $registration->certificate?->revoked_at === null)<a href="{{ route('formations.certificates.show', $registration->certificate->certificate_number) }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-violet-800 hover:text-violet-600 dark:text-violet-300"><flux:icon.document-check class="size-4" /> {{ __('Consulter mon certificat') }}</a>@endif
                                    </div>
                                    @if ($learningSuggestion['state'] === 'completed')
                                        <div role="status" class="mt-4 flex min-w-0 items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50/80 px-4 py-3 dark:border-emerald-900/70 dark:bg-emerald-950/30">
                                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white text-emerald-700 dark:bg-[#102019] dark:text-emerald-300"><flux:icon.check-badge class="size-5" /></span>
                                            <div class="min-w-0"><p class="text-sm font-semibold text-emerald-950 dark:text-emerald-200">{{ __('Formation terminée') }}</p><p class="mt-0.5 text-sm leading-5 text-emerald-900/75 dark:text-emerald-200/75">{{ __('Vous avez validé les :total modules. Découvrez un autre parcours pour continuer.', ['total' => $learningSuggestion['total']]) }}</p></div>
                                        </div>
                                    @elseif ($canAccess && $learningSuggestion['state'] === 'next' && $learningSuggestion['can_open_module'] && $learningSuggestion['module'] instanceof FormationModule)
                                        <div role="status" class="mt-4 flex min-w-0 items-start gap-3 rounded-xl border border-[#cfe3dc] bg-[#f4faf8] px-4 py-3 dark:border-[#24483c] dark:bg-[#102019]">
                                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white text-emerald-700 dark:bg-[#0c1815] dark:text-emerald-300"><flux:icon.play class="size-4" /></span>
                                            <div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Prochaine étape') }}</p><p class="mt-0.5 break-words text-sm font-semibold text-zinc-900 dark:text-white">{{ $learningSuggestion['module']->localized('title') }}</p><p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Module :number sur :total · :completed module(s) validé(s)', ['number' => $learningSuggestion['module_number'], 'total' => $learningSuggestion['total'], 'completed' => $learningSuggestion['completed']]) }}</p></div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-zinc-300 px-5 py-12 text-center dark:border-zinc-700"><span class="mx-auto flex size-11 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"><flux:icon.academic-cap class="size-6" /></span><h3 class="mt-4 font-semibold text-zinc-950 dark:text-white">{{ __('Votre parcours commence ici') }}</h3><p class="mx-auto mt-1 max-w-md text-sm text-zinc-600 dark:text-zinc-400">{{ __('Vous n’avez pas encore d’inscription. Parcourez le catalogue pour trouver votre prochaine formation.') }}</p><a href="{{ route('formations.index') }}" wire:navigate class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Parcourir le catalogue') }} <flux:icon.arrow-right class="size-4" /></a></div>
                    @endforelse
                </div>
                @if ($registrations->isNotEmpty())<p x-show="!Array.from($el.parentElement.querySelectorAll('[data-course-card]')).some((card) => card.getClientRects().length)" x-cloak class="mt-6 rounded-xl border border-dashed border-zinc-300 px-4 py-8 text-center text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">{{ __('Aucun parcours ne correspond à cette recherche.') }}</p>@endif
            </section>

            <aside class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" aria-labelledby="tracking-notifications-title">
                <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-[0.14em] text-violet-700 dark:text-violet-300">{{ __('À ne pas manquer') }}</p><h2 id="tracking-notifications-title" class="mt-1 text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Notifications récentes') }}</h2><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Suivez les validations et retours') }}</p></div>@if ($stats['unreadNotifications'] > 0)<span class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-900 dark:bg-violet-900/60 dark:text-violet-100">{{ $stats['unreadNotifications'] }} non lue(s)</span>@endif</div>
                <ul class="mt-5 space-y-3">
                    @forelse ($notifications as $notification)
                        @php
                            $notificationData = $notification->data ?? [];
                        @endphp
                        <li wire:key="tracking-notification-{{ $notification->id }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800"><div class="flex gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300"><flux:icon.bell-alert class="size-4" /></span><div class="min-w-0"><p class="font-medium text-zinc-900 dark:text-white">{{ $notificationData['project_title'] ?? $notificationData['assessment_title'] ?? $notificationData['formation_title'] ?? 'Mise à jour de votre parcours' }}</p><p class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">@switch($notificationData['type'] ?? '') @case('formation_registration_submitted') Votre demande d’inscription a bien été reçue. @break @case('formation_registration_status_changed') Le statut de votre inscription a été mis à jour : {{ $notificationData['status'] ?? 'mis à jour' }}. @break @case('project_submission_reviewed') Votre projet a reçu un retour du formateur. @break @case('assessment_attempt_reviewed') Évaluation corrigée : {{ number_format((float) ($notificationData['score'] ?? 0), 0, ',', ' ') }} %. @break @default Une mise à jour est disponible pour votre parcours. @endswitch</p><time class="mt-2 block text-xs text-zinc-500 dark:text-zinc-400" datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->diffForHumans() }}</time></div></div></li>
                    @empty
                        <li class="rounded-xl border border-dashed border-zinc-300 px-4 py-8 text-center dark:border-zinc-700"><flux:icon.check-circle class="mx-auto size-7 text-emerald-600 dark:text-emerald-300" /><p class="mt-3 text-sm font-medium text-zinc-900 dark:text-white">{{ __('Vous êtes à jour') }}</p><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Les validations et retours apparaîtront ici.') }}</p></li>
                    @endforelse
                </ul>
                <a href="{{ route('notifications') }}" wire:navigate class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-violet-800 hover:text-violet-600 dark:text-violet-300">{{ __('Ouvrir toutes les notifications') }} <flux:icon.arrow-right class="size-4" /></a>
            </aside>
        </div>

        @if ($moduleHistory->isNotEmpty())
            <section class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" aria-labelledby="module-history-title">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Progression conservée') }}</p>
                        <h2 id="module-history-title" class="mt-1 text-xl font-semibold text-zinc-950 dark:text-white">{{ __('Historique des modules') }}</h2>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Les modules terminés restent visibles même après la fin de l’accès à une formation.') }}</p>
                    </div>
                    <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $moduleHistory->count() }} {{ __('module(s) affiché(s)') }}</span>
                </div>

                <ol class="mt-2 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($moduleHistory as $progress)
                        @php
                            $moduleStatus = match ($progress->status) {
                                'completed' => [__('Terminé'), 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200'],
                                default => [__('À reprendre'), 'bg-rose-50 text-rose-800 dark:bg-rose-950/50 dark:text-rose-200'],
                            };
                        @endphp
                        <li wire:key="module-history-{{ $progress->getKey() }}" class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-zinc-950 dark:text-white">{{ $progress->module?->localized('title') ?? __('Module') }}</p>
                                <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">{{ $progress->module?->formation?->localized('title') ?? __('Formation') }}</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $moduleStatus[1] }}">{{ $moduleStatus[0] }}</span>
                                @if ($progress->score !== null)
                                    <span class="font-mono text-sm font-semibold tabular-nums text-zinc-800 dark:text-zinc-200">{{ number_format((float) $progress->score, 0, ',', ' ') }}%</span>
                                @endif
                                <time class="w-full text-xs text-zinc-500 dark:text-zinc-400 sm:w-auto" datetime="{{ ($progress->completed_at ?? $progress->updated_at)?->toIso8601String() }}">{{ ($progress->completed_at ?? $progress->updated_at)?->translatedFormat('j M Y · H:i') }}</time>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-4 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                    {{ $moduleHistory->links() }}
                </div>
            </section>
        @endif

        @if ($assessmentHistory->isNotEmpty())
            <section class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" aria-labelledby="assessment-history-title">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-sky-700 dark:text-sky-300">{{ __('Résultats détaillés') }}</p>
                        <h2 id="assessment-history-title" class="mt-1 text-xl font-semibold text-zinc-950 dark:text-white">{{ __('Historique des exercices et examens') }}</h2>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Retrouvez les évaluations terminées, les réussites et les tentatives à reprendre.') }}</p>
                    </div>
                    <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $assessmentHistory->count() }} {{ __('résultat(s) affiché(s)') }}</span>
                </div>

                <ol class="mt-2 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($assessmentHistory as $attempt)
                        @php
                            $assessment = $attempt->assessment;
                            $assessmentFormation = $assessment?->module?->formation ?? $assessment?->formation;
                            $assessmentTypeLabel = match ($assessment?->type) {
                                'tp' => 'TP',
                                'td' => 'TD',
                                'exam' => __('Examen'),
                                'quiz' => __('Quiz'),
                                default => Str::headline((string) $assessment?->type),
                            };
                            $assessmentStatus = match (true) {
                                $attempt->status === 'started' => [__('En cours'), 'bg-sky-50 text-sky-800 dark:bg-sky-950/50 dark:text-sky-200'],
                                $attempt->status === 'completed' => [__('Correction en cours'), 'bg-amber-50 text-amber-800 dark:bg-amber-950/50 dark:text-amber-200'],
                                $attempt->passed => [__('Réussie'), 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200'],
                                default => [__('Échec · à retenter'), 'bg-rose-50 text-rose-800 dark:bg-rose-950/50 dark:text-rose-200'],
                            };
                        @endphp
                        <li wire:key="assessment-history-{{ $attempt->getKey() }}" class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-zinc-950 dark:text-white">{{ $assessment?->localized('title') ?? __('Évaluation') }}</p>
                                <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $assessmentTypeLabel }}
                                    @if ($assessment?->module)
                                        · {{ $assessment->module->localized('title') }}
                                    @endif
                                    @if ($assessmentFormation)
                                        · {{ $assessmentFormation->localized('title') }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $assessmentStatus[1] }}">{{ $assessmentStatus[0] }}</span>
                                @if ($attempt->score !== null)
                                    <span class="font-mono text-sm font-semibold tabular-nums text-zinc-800 dark:text-zinc-200">{{ number_format((float) $attempt->score, 0, ',', ' ') }}%</span>
                                @endif
                                <time class="w-full text-xs text-zinc-500 dark:text-zinc-400 sm:w-auto" datetime="{{ ($attempt->completed_at ?? $attempt->started_at)?->toIso8601String() }}">{{ ($attempt->completed_at ?? $attempt->started_at)?->translatedFormat('j M Y · H:i') }}</time>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-4 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                    {{ $assessmentHistory->links() }}
                </div>
            </section>
        @endif

        @if ($completedRegistrations->isNotEmpty())
            <section class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6" aria-labelledby="completed-certificates-title">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Réussites & attestations') }}</p>
                        <h2 id="completed-certificates-title" class="mt-1 text-xl font-semibold text-zinc-950 dark:text-white">{{ __('Formations terminées & Certificats obtenus') }}</h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <flux:icon.trophy class="size-4" /> {{ $completedRegistrations->count() }} {{ __('accomplissement(s)') }}
                    </span>
                </div>

                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    @foreach ($completedRegistrations as $completedRegistration)
                        @php
                            $cert = $completedRegistration->certificate;
                        @endphp
                        <article wire:key="suivi-completed-{{ $completedRegistration->getKey() }}" class="flex flex-col justify-between gap-4 rounded-xl border border-emerald-500/20 bg-emerald-50/30 p-4 dark:bg-emerald-950/15">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                        <flux:icon.check-circle class="size-3.5" /> {{ __('Parcours terminé') }}
                                    </span>
                                    <h3 class="mt-2 truncate font-semibold text-zinc-950 dark:text-white">{{ $completedRegistration->formation?->localized('title') }}</h3>
                                    @if ($cert?->published_at !== null && $cert?->revoked_at === null)
                                        <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">Certificat N° {{ $cert->certificate_number }}@if ($cert->issued_at) · {{ $cert->issued_at->translatedFormat('d M Y') }}@endif</p>
                                    @else
                                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Modules complétés — certificat en attente de publication ou examen final.') }}</p>
                                    @endif
                                </div>
                                @if ($completedRegistration->formation?->user)
                                    <x-user-avatar :user="$completedRegistration->formation->user" size="size-9" />
                                @endif
                            </div>

                            @if ($cert?->published_at !== null && $cert?->revoked_at === null)
                                <div class="flex flex-wrap items-center gap-2 border-t border-emerald-500/15 pt-3" x-data="{ copied: false }">
                                    <a href="{{ route('formations.certificates.show', $cert->certificate_number) }}" wire:navigate class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950">
                                        <flux:icon.document-check class="size-4" /> {{ __('Voir') }}
                                    </a>
                                    <a href="{{ route('formations.certificates.download', $cert->certificate_number) }}" download class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 text-xs font-semibold text-zinc-800 hover:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                                        <flux:icon.arrow-down-tray class="size-4" /> {{ __('PDF') }}
                                    </a>
                                    <button type="button"
                                        @click="navigator.clipboard?.writeText('{{ route('formations.certificates.show', $cert->certificate_number) }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 text-xs font-semibold text-zinc-700 hover:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                                        <flux:icon.link class="size-3.5" />
                                        <span x-text="copied ? '{{ __('Lien copié !') }}' : '{{ __('Copier le lien vérifiable') }}'"></span>
                                    </button>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</flux:main>
