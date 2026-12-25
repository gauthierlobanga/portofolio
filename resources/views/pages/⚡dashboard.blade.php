<?php

use App\Actions\Formations\GenerateFormationCertificateQrCode;
use App\Actions\Recommendations\BuildLearningRecommendations;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Support\Notifications\NotificationBadge;
use App\ValueObjects\UserPreferences;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Mon espace apprenant')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public string $careerGoal = UserPreferences::DEFAULT_LEARNING_CAREER_GOAL;

    public string $careerGoalContext = '';

    public bool $careerGoalSaved = false;

    public function mount(): void
    {
        $user = auth()->user();

        if ($user instanceof User && $user->canAccessLearnerDashboard()) {
            $careerGoal = $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL);
            $careerGoalContext = $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL_CONTEXT, '');
            $this->careerGoal = is_string($careerGoal) && in_array($careerGoal, UserPreferences::AVAILABLE_LEARNING_CAREER_GOALS, true)
                ? $careerGoal
                : UserPreferences::DEFAULT_LEARNING_CAREER_GOAL;
            $this->careerGoalContext = is_string($careerGoalContext) ? $careerGoalContext : '';
        }
    }

    public function saveCareerGoal(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->canAccessLearnerDashboard(), 403);

        $validated = $this->validate([
            'careerGoal' => ['required', 'string', Rule::in(UserPreferences::AVAILABLE_LEARNING_CAREER_GOALS)],
            'careerGoalContext' => ['nullable', 'string', 'max:180'],
        ]);
        $careerGoalContext = Str::squish((string) ($validated['careerGoalContext'] ?? ''));

        $user->setPreferences([
            UserPreferences::KEY_LEARNING_CAREER_GOAL => $validated['careerGoal'],
            UserPreferences::KEY_LEARNING_CAREER_GOAL_CONTEXT => $careerGoalContext,
        ]);

        $this->careerGoalContext = $careerGoalContext;
        $this->careerGoalSaved = true;
    }

    public function updatedCareerGoal(): void
    {
        $this->careerGoalSaved = false;
    }

    public function updatedCareerGoalContext(): void
    {
        $this->careerGoalSaved = false;
    }

    #[Computed]
    public function dashboardAudience(): string
    {
        $user = auth()->user();

        if ($user instanceof User && $user->canAccessTrainerDashboard()) {
            return 'trainer';
        }

        return $user instanceof User && $user->canAccessLearnerDashboard() ? 'learner' : 'restricted';
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function dashboardData(): array
    {
        $qrCodeGenerator = app(GenerateFormationCertificateQrCode::class);
        $user = auth()->user();

        if ($user->canAccessTrainerDashboard()) {
            $canManageAllFormations = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
            $trainerFormationsQuery = Formation::query()
                ->withCount([
                    'registrations as pending_registrations_count' => fn (Builder $registrations): Builder => $registrations->whereIn('status', [FormationRegistration::STATUS_PENDING, FormationRegistration::STATUS_WAITLISTED]),
                    'registrations as approved_registrations_count' => fn (Builder $registrations): Builder => $registrations->withActiveAccess(),
                    'modules as active_modules_count' => fn (Builder $modules): Builder => $modules->where('is_active', true),
                ]);

            if (! $canManageAllFormations) {
                $trainerFormationsQuery->where('user_id', $user->getKey());
            }

            $trainerFormationCount = (clone $trainerFormationsQuery)->count();
            $activeTrainerFormationCount = (clone $trainerFormationsQuery)->where('is_active', true)->count();
            $trainerFormations = $trainerFormationsQuery->latest()->limit(8)->get();
            $trainerRegistrationQuery = FormationRegistration::query()
                ->whereHas('formation', fn (Builder $formations): Builder => $formations->when(
                    ! $canManageAllFormations,
                    fn (Builder $query): Builder => $query->where('user_id', $user->getKey()),
                ));

            $totalRegistrationsCount = (clone $trainerRegistrationQuery)->count();
            $pendingRegistrationsCount = (clone $trainerRegistrationQuery)
                ->whereIn('status', [FormationRegistration::STATUS_PENDING, FormationRegistration::STATUS_WAITLISTED])
                ->count();
            $approvedRegistrationsCount = (clone $trainerRegistrationQuery)->withActiveAccess()->count();
            $unreadNotificationsCount = $user->unreadNotifications()->count();
            $recentNotificationsTotal = max(1, $user->notifications()->count());

            $trendDays = collect(range(6, 0))->map(fn (int $offset): CarbonImmutable => CarbonImmutable::now()->subDays($offset)->startOfDay());
            $dailyRegistrations = (clone $trainerRegistrationQuery)
                ->where('created_at', '>=', $trendDays->first())
                ->get(['created_at', 'status'])
                ->groupBy(fn (FormationRegistration $registration): string => $registration->created_at->toDateString());

            $dailyNotifications = $user->notifications()
                ->where('created_at', '>=', $trendDays->first())
                ->get(['created_at'])
                ->groupBy(fn ($notification): string => $notification->created_at->toDateString());

            $trainerCharts = [
                'registrationsByFormation' => [
                    'labels' => $trainerFormations->take(6)->map(fn (Formation $formation): string => Str::limit($formation->localized('title'), 20))->values()->all(),
                    'approved' => $trainerFormations->take(6)->map(fn (Formation $formation): int => (int) $formation->approved_registrations_count)->values()->all(),
                    'pending' => $trainerFormations->take(6)->map(fn (Formation $formation): int => (int) $formation->pending_registrations_count)->values()->all(),
                ],
                'activityTrend' => [
                    'labels' => $trendDays->map(fn (CarbonImmutable $day): string => Str::ucfirst($day->translatedFormat('D')))->all(),
                    'values' => $trendDays->map(fn (CarbonImmutable $day): int => $dailyRegistrations->get($day->toDateString(), collect())->count())->all(),
                ],
            ];

            $trainerFormationIds = $trainerFormations->pluck('id');
            $recentExamAttempts = UserAssessmentAttempt::query()
                ->whereIn('status', ['completed', 'graded'])
                ->whereHas('assessment', fn (Builder $query): Builder => $query
                    ->where('type', 'exam')
                    ->whereIn('formation_id', $trainerFormationIds))
                ->with(['user.media', 'assessment.formation:id,title', 'answers:id,user_assessment_attempt_id,is_correct'])
                ->latest('completed_at')
                ->latest('updated_at')
                ->limit(6)
                ->get();

            return [
                'dashboardAudience' => 'trainer',
                'trainerFormations' => $trainerFormations,
                'trainerCharts' => $trainerCharts,
                'recentExamAttempts' => $recentExamAttempts,
                'trainerStats' => [
                    'formations' => $trainerFormationCount,
                    'formationsPct' => $trainerFormationCount > 0 ? (int) round(($activeTrainerFormationCount / $trainerFormationCount) * 100) : 0,
                    'formationsSparkline' => $trainerFormations->take(7)->map(fn (Formation $formation): int => max(1, (int) $formation->active_modules_count))->values()->all() ?: [0, 0, 0, 0],
                    'pendingRegistrations' => $pendingRegistrationsCount,
                    'pendingPct' => $totalRegistrationsCount > 0 ? (int) round(($pendingRegistrationsCount / $totalRegistrationsCount) * 100) : 0,
                    'pendingSparkline' => $trendDays->map(fn (CarbonImmutable $day): int => $dailyRegistrations->get($day->toDateString(), collect())->whereIn('status', [FormationRegistration::STATUS_PENDING, FormationRegistration::STATUS_WAITLISTED])->count())->all(),
                    'approvedRegistrations' => $approvedRegistrationsCount,
                    'approvedPct' => $totalRegistrationsCount > 0 ? (int) round(($approvedRegistrationsCount / $totalRegistrationsCount) * 100) : 0,
                    'approvedSparkline' => $trendDays->map(fn (CarbonImmutable $day): int => $dailyRegistrations->get($day->toDateString(), collect())->where('status', FormationRegistration::STATUS_APPROVED)->count())->all(),
                    'unreadNotifications' => $unreadNotificationsCount,
                    'unreadPct' => (int) round(($unreadNotificationsCount / $recentNotificationsTotal) * 100),
                    'unreadSparkline' => $trendDays->map(fn (CarbonImmutable $day): int => $dailyNotifications->get($day->toDateString(), collect())->count())->all(),
                ],
                'notifications' => $user->unreadNotifications()->latest()->limit(6)->get(),
            ];
        }

        if (! $user->canAccessLearnerDashboard()) {
            return [
                'dashboardAudience' => 'restricted',
                'featuredFormations' => Formation::query()
                    ->published()
                    ->with(['media', 'localizedContentTranslations'])
                    ->withCount([
                        'modules as active_modules_count' => fn (Builder $modules): Builder => $modules->where('is_active', true),
                    ])
                    ->orderBy('sort_order')
                    ->orderByDesc('published_at')
                    ->limit(12)
                    ->get([
                        'id',
                        'title',
                        'slug',
                        'subtitle',
                        'excerpt',
                        'niveau',
                        'duration',
                        'delivery_mode',
                        'price',
                        'currency',
                        'sort_order',
                        'published_at',
                    ]),
            ];
        }

        $recommendations = app(BuildLearningRecommendations::class)->execute($user);

        $registrations = $user
            ->formationRegistrations()
            ->with([
                'certificate',
                'formation' => fn (BelongsTo $query): BelongsTo => $query->with(['user.media'])->withCount([
                    'modules as active_modules_count' => fn (Builder $modules): Builder => $modules->where('is_active', true),
                    'modules as completed_modules_count' => fn (Builder $modules): Builder => $modules->where('is_active', true)->whereHas('userProgress', fn (Builder $progress): Builder => $progress->where('user_id', $user->id)->where('status', 'completed')),
                ]),
            ])
            ->latest()
            ->get();

        $accessibleRegistrations = $registrations->filter(fn (FormationRegistration $registration): bool => $registration->hasActiveAccess() && $registration->formation !== null)->values();
        $publishedCertificates = $accessibleRegistrations
            ->filter(fn (FormationRegistration $registration): bool => $registration->certificate?->published_at !== null && $registration->certificate?->revoked_at === null)
            ->values();
        $certificateDownloadQrCodes = $publishedCertificates->mapWithKeys(fn (FormationRegistration $registration): array => [
            (string) $registration->certificate->getKey() => $qrCodeGenerator->generateDownload($registration->certificate),
        ]);
        $formationIds = $accessibleRegistrations->pluck('formation_id')->all();
        $totalModules = (int) $accessibleRegistrations->sum(fn (FormationRegistration $registration): int => (int) ($registration->formation?->active_modules_count ?? 0));
        $completedModules = (int) $accessibleRegistrations->sum(fn (FormationRegistration $registration): int => (int) ($registration->formation?->completed_modules_count ?? 0));

        $progressQuery = UserModuleProgress::query()->where('user_id', $user->id)->whereHas('module', fn (Builder $modules): Builder => $modules->whereIn('formation_id', $formationIds)->where('is_active', true));
        $inProgressModules = (clone $progressQuery)->where('status', 'in_progress')->count();
        $activityStart = CarbonImmutable::now()->startOfWeek();
        $activityEnd = CarbonImmutable::now()->endOfWeek();
        $activity = (clone $progressQuery)
            ->whereBetween('updated_at', [$activityStart, $activityEnd])
            ->get(['updated_at'])
            ->groupBy(fn (UserModuleProgress $progress): string => $progress->updated_at->toDateString());
        $weekDays = collect(range(0, 6))->map(fn (int $day): CarbonImmutable => $activityStart->addDays($day));

        $gradedAttempts = UserAssessmentAttempt::query()
            ->with('assessment:id,type')
            ->where('user_id', $user->id)
            ->where('status', 'graded')
            ->get(['id', 'assessment_id', 'score', 'passed']);
        $scoreByType = $gradedAttempts->filter(fn (UserAssessmentAttempt $attempt): bool => $attempt->assessment !== null)->groupBy(fn (UserAssessmentAttempt $attempt): string => $attempt->assessment->type)->map(fn ($attempts): float => round((float) $attempts->avg('score')));

        $learningModules = FormationModule::query()
            ->whereIn('formation_id', $formationIds)
            ->where('is_active', true)
            ->with(['formation:id,title,slug', 'userProgress' => fn ($query) => $query->where('user_id', $user->id)])
            ->orderBy('formation_id')
            ->orderBy('sort_order')
            ->get();

        $gradedModuleAttempts = UserAssessmentAttempt::query()
            ->with('assessment:id,formation_module_id')
            ->where('user_id', $user->id)
            ->where('status', 'graded')
            ->whereHas('assessment.module', fn (Builder $modules): Builder => $modules->whereIn('formation_id', $formationIds))
            ->get(['id', 'assessment_id', 'score', 'passed'])
            ->groupBy(fn (UserAssessmentAttempt $attempt): string => (string) $attempt->assessment?->formation_module_id);

        $moduleStats = $learningModules->map(function (FormationModule $module) use ($gradedModuleAttempts): array {
            $attempts = $gradedModuleAttempts->get((string) $module->getKey(), collect());
            $progress = $module->userProgress->first();
            $moduleStatus = match ($progress?->status ?? 'not_started') {
                'completed' => [
                    'Validé',
                    'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200',
                ],
                'in_progress' => [
                    'En cours',
                    'bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300',
                ],
                default => ['À démarrer', 'bg-[#eaf5f1] text-[#36524a] dark:bg-[#12251f] dark:text-[#b8c9c2]'],
            };

            return [
                'module' => $module,
                'status' => $progress?->status ?? 'not_started',
                'statusLabel' => $moduleStatus[0],
                'statusClasses' => $moduleStatus[1],
                'attemptCount' => $attempts->count(),
                'averageScore' => $attempts->isNotEmpty() ? (int) round((float) $attempts->avg('score')) : null,
                'bestScore' => $attempts->isNotEmpty() ? (int) round((float) $attempts->max('score')) : null,
                'passedCount' => $attempts->where('passed', true)->count(),
            ];
        });

        $lastProgress = (clone $progressQuery)->with('module.formation')->whereNotNull('last_accessed_at')->latest('last_accessed_at')->first();
        $resumeModules = $lastProgress?->module?->formation_id !== null
            ? $learningModules->where('formation_id', $lastProgress->module->formation_id)->values()
            : collect();
        $resumeCompletedModules = $resumeModules
            ->filter(fn (FormationModule $module): bool => $module->userProgress->first()?->status === 'completed')
            ->count();
        $resumeFormationCompleted = $resumeModules->isNotEmpty() && $resumeCompletedModules === $resumeModules->count();
        $resumeModuleIndex = $lastProgress?->module
            ? $resumeModules->search(fn (FormationModule $module): bool => (string) $module->getKey() === (string) $lastProgress->module->getKey())
            : false;
        $resumeSuggestedModule = null;

        if (! $resumeFormationCompleted && $lastProgress?->module) {
            $resumeSuggestedModule = $lastProgress->status === 'completed'
                ? $resumeModules->first(fn (FormationModule $module): bool => $module->userProgress->first()?->status !== 'completed')
                : $lastProgress->module;
        }

        $resumeSuggestedModuleIndex = $resumeSuggestedModule
            ? $resumeModules->search(fn (FormationModule $module): bool => (string) $module->getKey() === (string) $resumeSuggestedModule->getKey())
            : false;

        $resumeSuggestedModuleAccessible = $resumeSuggestedModule instanceof FormationModule
            && $resumeSuggestedModule->prerequisitesSatisfiedFor((string) $user->getKey())
            && $lastProgress->module->formation->canAccessModuleContent($resumeSuggestedModule, $user);
        $completedFormationRegistration = $resumeFormationCompleted
            ? $accessibleRegistrations->first(fn (FormationRegistration $registration): bool => (string) $registration->formation_id === (string) $lastProgress->module->formation_id)
            : null;
        $resumeCertificate = $completedFormationRegistration?->certificate;
        $resumeCertificate = $resumeCertificate?->published_at !== null && $resumeCertificate?->revoked_at === null
            ? $resumeCertificate
            : null;
        $nextFormationRecommendation = $recommendations['formations'][0] ?? null;
        $quizAttemptsCount = UserAssessmentAttempt::query()
            ->where('user_id', $user->id)
            ->whereHas('assessment', fn (Builder $assessments): Builder => $assessments->where('type', 'quiz'))
            ->count();

        return [
            'dashboardAudience' => 'learner',
            'registrations' => $registrations,
            'accessibleRegistrations' => $accessibleRegistrations,
            'publishedCertificates' => $publishedCertificates,
            'certificateDownloadQrCodes' => $certificateDownloadQrCodes,
            'stats' => [
                'courses' => $accessibleRegistrations->count(),
                'publishedCertificates' => $publishedCertificates->count(),
                'completedCourses' => $accessibleRegistrations->filter(fn (FormationRegistration $registration): bool => (int) ($registration->formation?->active_modules_count ?? 0) > 0 && (int) ($registration->formation?->completed_modules_count ?? 0) >= (int) $registration->formation->active_modules_count)->count(),
                'pendingRegistrations' => $registrations->whereIn('status', [FormationRegistration::STATUS_PENDING, FormationRegistration::STATUS_WAITLISTED])->count(),
                'totalModules' => $totalModules,
                'completedModules' => $completedModules,
                'inProgressModules' => $inProgressModules,
                'moduleCompletion' => $totalModules > 0 ? (int) round(($completedModules / $totalModules) * 100) : 0,
                'assessmentAverage' => $gradedAttempts->isNotEmpty() ? round((float) $gradedAttempts->avg('score')) : 0,
                'gradedAssessments' => $gradedAttempts->count(),
                'passedAssessments' => $gradedAttempts->where('passed', true)->count(),
                'unreadNotifications' => $user->unreadNotifications()->count(),
                'submittedProjects' => $user->projectSubmissions()->where('status', 'submitted')->whereHas('project.module', fn (Builder $modules): Builder => $modules->whereIn('formation_id', $formationIds))->count(),
            ],
            'lastProgress' => $lastProgress,
            'resumeProgressPercentage' => $resumeModules->isNotEmpty()
                ? (int) round(($resumeCompletedModules / $resumeModules->count()) * 100)
                : 0,
            'resumeCompletedModules' => $resumeCompletedModules,
            'resumeTotalModules' => $resumeModules->count(),
            'resumeModuleNumber' => $resumeModuleIndex === false ? null : $resumeModuleIndex + 1,
            'resumeSuggestedModuleNumber' => $resumeSuggestedModuleIndex === false ? null : $resumeSuggestedModuleIndex + 1,
            'resumeFormationCompleted' => $resumeFormationCompleted,
            'resumeSuggestedModule' => $resumeSuggestedModule,
            'resumeSuggestedModuleAccessible' => $resumeSuggestedModuleAccessible,
            'resumeCertificate' => $resumeCertificate,
            'nextFormationRecommendation' => $nextFormationRecommendation,
            'quizAttemptsCount' => $quizAttemptsCount,
            'moduleStats' => $moduleStats,
            'notifications' => $user->unreadNotifications()->latest()->limit(4)->get(),
            'recommendations' => $recommendations,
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
            ],
            'careerGoalOptions' => $this->careerGoalLabels(),
            'careerPlanSteps' => $this->buildCareerPlanSteps(
                $gradedAttempts->isNotEmpty() ? (float) $gradedAttempts->avg('score') : 0,
                $recommendations,
            ),
        ];
    }

    /** @return array<string, string> */
    private function careerGoalLabels(): array
    {
        return [
            'full_stack' => __('Développement Full-Stack'),
            'backend' => __('Backend et API'),
            'frontend' => __('Frontend et interfaces web'),
            'freelance' => __('Freelance et portfolio'),
            'devops' => __('DevOps et qualité de livraison'),
        ];
    }

    /**
     * @param  array{
     *     formations: list<array{title: string, url: string, reason: string}>,
     *     projects: list<array{title: string, url: string, reason: string}>,
     *     articles: list<array{title: string, url: string, reason: string}>
     * }  $recommendations
     * @return list<array{label: string, title: string, detail: string, url: string}>
     */
    private function buildCareerPlanSteps(float $assessmentAverage, array $recommendations): array
    {
        $formation = $recommendations['formations'][0] ?? null;
        $project = $recommendations['projects'][0] ?? null;
        $article = $recommendations['articles'][0] ?? null;

        return [
            [
                'label' => __('Formation'),
                'title' => $formation['title'] ?? __('Explorer les formations'),
                'detail' => $assessmentAverage > 0 && $assessmentAverage < 70
                    ? __('Consolidez les notions évaluées avant de passer aux nouveaux modules.')
                    : __('Commencez par une formation en lien avec votre objectif et vos compétences.'),
                'url' => $formation['url'] ?? route('formations.index'),
            ],
            [
                'label' => __('Projet pratique'),
                'title' => $project['title'] ?? __('Choisir un projet pratique'),
                'detail' => __('Construisez un livrable, documentez vos choix et demandez un retour au formateur.'),
                'url' => $project['url'] ?? route('projects.index'),
            ],
            [
                'label' => __('Ressource'),
                'title' => $article['title'] ?? __('Parcourir les articles'),
                'detail' => __('Renforcez une compétence ciblée, puis appliquez-la dans votre projet.'),
                'url' => $article['url'] ?? route('posts.index'),
            ],
        ];
    }
};
?>

<flux:main data-tour="learning-dashboard" data-no-global-animations class="min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-7 sm:py-7 lg:px-10">
    <div class="mx-auto flex w-full min-w-0 max-w-7xl flex-col gap-6">
        @island(name: 'trainer-dashboard', lazy: true, skip: $this->dashboardAudience !== 'trainer')
        @placeholder
            @if ($this->dashboardAudience === 'trainer')
                <section class="space-y-5" role="status" aria-live="polite" aria-busy="true" aria-label="{{ __('Chargement du tableau de bord formateur') }}">
                    <span class="sr-only">{{ __('Chargement des formations, inscriptions et retours récents…') }}</span>
                    <div class="animate-pulse rounded-sm border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
                        <div class="h-6 w-48 max-w-full rounded bg-[#eaf5f1] dark:bg-[#12251f]"></div>
                        <div class="mt-4 h-4 w-2/3 max-w-full rounded bg-[#eaf5f1] dark:bg-[#12251f]"></div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach (range(1, 4) as $skeletonCard)
                            <div wire:key="trainer-dashboard-placeholder-{{ $skeletonCard }}" class="h-28 animate-pulse rounded-sm border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]"></div>
                        @endforeach
                    </div>
                    <div class="grid gap-5 xl:grid-cols-2">
                        <div class="h-64 animate-pulse rounded-sm border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]"></div>
                        <div class="h-64 animate-pulse rounded-sm border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]"></div>
                    </div>
                </section>
            @endif
        @endplaceholder
            @php
                $trainerStats = $this->dashboardData['trainerStats'];
            @endphp
            <header class="relative isolate flex flex-wrap items-start justify-between gap-6 overflow-hidden rounded-sm border border-[#cfe3dc] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:items-end sm:p-10">
                <div class="min-w-0 flex-1">
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                    <flux:icon.academic-cap class="size-4" /> {{ __('Espace formateur') }}
                </span>
                <h1 class="mt-5 break-words text-2xl font-semibold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef] sm:text-3xl">Bonjour {{ auth()->user()->name }}</h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Suivez vos formations, les demandes en attente et les retours transmis par vos apprenants.') }}</p>
                </div>
                <div class="flex w-full min-w-0 flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
                    <flux:button as="a" href="{{ route('learning.guide') }}" wire:navigate variant="outline" icon="book-open" class="w-full max-w-full justify-center sm:w-auto">
                        {{ __('Guide d’utilisation') }}
                    </flux:button>
                    <flux:button as="a" href="{{ route('trainer.portfolio-analytics') }}" wire:navigate variant="primary" icon="chart-bar" class="w-full max-w-full justify-center sm:w-auto">
                        {{ __('Analyse de vos formations') }}
                    </flux:button>
                </div>
            </header>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Indicateurs formateur') }}">
                @php
                    $trainerMetricCards = [
                        [
                            'label' => __('Formations'),
                            'value' => $trainerStats['formations'],
                            'badge' => $trainerStats['formationsPct'].'% '.__('actives'),
                            'icon' => 'academic-cap',
                            'tone' => 'emerald',
                            'series' => $trainerStats['formationsSparkline'],
                        ],
                        [
                            'label' => __('Demandes à traiter'),
                            'value' => $trainerStats['pendingRegistrations'],
                            'badge' => $trainerStats['pendingPct'].'% '.__('des demandes'),
                            'icon' => 'clock',
                            'tone' => 'amber',
                            'series' => $trainerStats['pendingSparkline'],
                        ],
                        [
                            'label' => __('Inscriptions approuvées'),
                            'value' => $trainerStats['approvedRegistrations'],
                            'badge' => $trainerStats['approvedPct'].'% '.__('validées'),
                            'icon' => 'check-badge',
                            'tone' => 'blue',
                            'series' => $trainerStats['approvedSparkline'],
                        ],
                        [
                            'label' => __('Notifications non lues'),
                            'value' => $trainerStats['unreadNotifications'],
                            'badge' => $trainerStats['unreadPct'].'% '.__('à consulter'),
                            'icon' => 'bell-alert',
                            'tone' => 'purple',
                            'series' => $trainerStats['unreadSparkline'],
                        ],
                    ];
                @endphp
                @foreach ($trainerMetricCards as $card)
                    <x-stat-card
                        :label="$card['label']"
                        :value="$card['value']"
                        :badge="$card['badge']"
                        :icon="$card['icon']"
                        :tone="$card['tone']"
                        :series="$card['series']"
                    />
                @endforeach
            </section>

            @php
                $trainerCharts = $this->dashboardData['trainerCharts'];
            @endphp
            <section class="grid min-w-0 gap-5 lg:grid-cols-2" data-trainer-dashboard-charts data-chart-data="{{ json_encode($trainerCharts, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" aria-label="{{ __('Graphiques de suivi formateur') }}">
                <article class="min-w-0 rounded-sm border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Inscriptions par formation') }}</h2>
                            <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Approuvées vs demandes en attente') }}</p>
                        </div>
                        <flux:icon.chart-bar class="size-5 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <div class="relative mt-4 h-56 w-full min-w-0">
                        <canvas wire:ignore data-trainer-chart="registrationsByFormation" class="block h-full w-full" role="img" aria-label="{{ __('Inscriptions par formation') }}"></canvas>
                    </div>
                </article>
                <article class="min-w-0 rounded-sm border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Activité des 7 derniers jours') }}</h2>
                            <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Nouvelles inscriptions enregistrées') }}</p>
                        </div>
                        <flux:icon.presentation-chart-line class="size-5 text-sky-600 dark:text-sky-400" />
                    </div>
                    <div class="relative mt-4 h-56 w-full min-w-0">
                        <canvas wire:ignore data-trainer-chart="activityTrend" class="block h-full w-full" role="img" aria-label="{{ __('Activité des 7 derniers jours') }}"></canvas>
                    </div>
                </article>
            </section>

            @php
                $trainerFormations = $this->dashboardData['trainerFormations'];
            @endphp
            <section class="rounded-sm border border-[#cfe3dc]/70 bg-white p-6 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-0">
                        <p class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            <flux:icon.academic-cap class="size-4" /> {{ __('Votre activité') }}
                        </p>
                        <h2 class="mt-2 text-2xl font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Formations suivies') }}</h2>
                    </div>
                    <a href="{{ route('trainer.learners') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline hover:text-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">
                        <flux:icon.user-group class="size-4" />
                        <span>{{ __('Suivi des apprenants') }}</span>
                        <flux:icon.arrow-right class="size-4" />
                    </a>
                </div>
                <div class="mt-6 grid min-w-0 gap-3 md:grid-cols-2">
                    @forelse ($trainerFormations as $formation)
                        @php
                            $modeIcon = match ($formation->delivery_mode) {
                                'online' => 'video-camera',
                                'in_person' => 'map-pin',
                                default => 'sparkles',
                            };
                        @endphp
                        <article class="min-w-0 rounded-sm border border-[#dce9e4]/80 bg-[#f7fbf9] p-4 transition-colors hover:border-emerald-300 dark:border-[#203a32] dark:bg-[#091410] dark:hover:border-emerald-800 sm:p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-[#587068] dark:text-[#a6b9b1]">
                                    <flux:icon :name="$modeIcon" class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                    {{ $formation->delivery_mode_label }}
                                </span>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <flux:badge size="sm" color="emerald" icon="check-circle">{{ $formation->approved_registrations_count }} inscrit(s)</flux:badge>
                                    @if ($formation->pending_registrations_count > 0)
                                        <flux:badge size="sm" color="amber" icon="clock">{{ $formation->pending_registrations_count }} en attente</flux:badge>
                                    @endif
                                </div>
                            </div>
                            <h3 class="mt-2.5 break-words text-lg font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $formation->localized('title') }}</h3>
                            <p class="mt-2 flex items-center gap-2 text-xs text-[#587068] dark:text-[#a6b9b1]">
                                <flux:icon.squares-2x2 class="size-3.5" />
                                <span>{{ $formation->active_modules_count }} module(s) actif(s)</span>
                            </p>
                        </article>
                    @empty
                        <p class="rounded-sm bg-[#f7fbf9] p-5 text-sm text-[#587068] dark:bg-[#091410] dark:text-[#a6b9b1]">{{ __('Aucune formation ne vous est encore affectée. L’administrateur peut vous attribuer une formation depuis Filament.') }}</p>
                    @endforelse
                </div>
            </section>

            @php
                $notifications = $this->dashboardData['notifications'];
            @endphp
            <section class="rounded-sm border border-[#cfe3dc]/70 bg-white p-6 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-8" aria-labelledby="trainer-notifications-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            <flux:icon.bell-alert class="size-4" /> {{ __('À traiter') }}
                        </p>
                        <h2 id="trainer-notifications-title" class="mt-2 text-2xl font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Notifications récentes') }}</h2>
                    </div>
                    <a href="{{ route('notifications') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline hover:text-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">
                        <span>{{ __('Centre de notifications') }}</span>
                        <flux:icon.arrow-right class="size-4" />
                    </a>
                </div>
                <div class="mt-5 divide-y divide-[#dce9e4] dark:divide-[#203a32]">
                    @forelse ($notifications as $notification)
                        @php
                            $nData = $notification->data ?? [];
                            $nType = (string) ($nData['type'] ?? '');
                            $nBadge = NotificationBadge::forData($nData);
                            $nIcon = match (true) {
                                str_contains($nType, 'assessment') => 'clipboard-document-check',
                                str_contains($nType, 'submission') => 'pencil-square',
                                str_contains($nType, 'question') => 'chat-bubble-left-right',
                                str_contains($nType, 'registration') => 'user-plus',
                                str_contains($nType, 'certificate') => 'trophy',
                                default => 'bell',
                            };
                        @endphp
                        <a href="{{ route('notifications.show', $notification->id) }}" wire:navigate class="flex min-w-0 flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                            <span class="flex min-w-0 items-start gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <flux:icon :name="$nIcon" class="size-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="break-words font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ $nData['title'] ?? 'Nouvelle notification' }}</span>
                                        <flux:badge size="sm" :color="$nBadge['color']" :icon="$nBadge['icon']">{{ $nBadge['label'] }}</flux:badge>
                                    </span>
                                    <span class="mt-1 block break-words text-sm leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $nData['message'] ?? 'Consultez les détails dans le centre de notifications.' }}</span>
                                </span>
                            </span>
                            <span class="text-xs text-[#587068] dark:text-[#a6b9b1] sm:shrink-0">{{ $notification->created_at?->diffForHumans() }}</span>
                        </a>
                    @empty
                        <p class="py-4 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Aucune notification récente.') }}</p>
                    @endforelse
                </div>
            </section>

            @php
                $recentExamAttempts = $this->dashboardData['recentExamAttempts'];
            @endphp
            <section class="rounded-sm border border-[#cfe3dc]/70 bg-white p-6 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-8" aria-labelledby="trainer-exams-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            <flux:icon.document-check class="size-4" /> {{ __('Auto-correction & notes') }}
                        </p>
                        <h2 id="trainer-exams-title" class="mt-2 text-2xl font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Examens finaux récents') }}</h2>
                    </div>
                    <a href="{{ route('trainer.exams') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline hover:text-emerald-900 dark:text-emerald-300 dark:hover:text-emerald-200">
                        <span>{{ __('Gérer tous les examens') }}</span>
                        <flux:icon.arrow-right class="size-4" />
                    </a>
                </div>
                <div class="mt-5 divide-y divide-[#dce9e4] dark:divide-[#203a32]">
                    @forelse ($recentExamAttempts as $examAttempt)
                        @php
                            $autoGradedCount = $examAttempt->answers->whereNotNull('is_correct')->count();
                        @endphp
                        <a href="{{ route('trainer.exams.review', $examAttempt) }}" wire:navigate class="flex min-w-0 flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-user-avatar :user="$examAttempt->user" size="size-10" />
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="truncate font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $examAttempt->user?->name ?? __('Apprenant') }}</span>
                                        <flux:badge size="sm" color="{{ $examAttempt->status === 'graded' ? ($examAttempt->passed ? 'emerald' : 'rose') : 'amber' }}">
                                            {{ $examAttempt->status === 'graded' ? ($examAttempt->passed ? __('Réussi') : __('Non validé')) : __('À finaliser') }}
                                        </flux:badge>
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-[#587068] dark:text-[#a6b9b1]">
                                        {{ $examAttempt->assessment?->formation?->title }} · {{ $examAttempt->assessment?->title }} · {{ $autoGradedCount }}/{{ $examAttempt->answers->count() }} auto-corrigée(s)
                                    </p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full border border-[#cfe3dc] bg-[#f7fbf9] px-3 py-1 text-sm font-semibold tabular-nums dark:border-[#1a332c] dark:bg-[#091410]">
                                {{ $examAttempt->score !== null ? number_format((float) $examAttempt->score, 1, ',', ' ').' %' : '—' }}
                            </span>
                        </a>
                    @empty
                        <p class="py-4 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Aucun examen final soumis pour le moment.') }}</p>
                    @endforelse
                </div>
            </section>
        @endisland

        @island(name: 'restricted-dashboard', lazy: true, skip: $this->dashboardAudience !== 'restricted')
        @placeholder
            @if ($this->dashboardAudience === 'restricted')
                <section class="space-y-5" role="status" aria-live="polite" aria-busy="true" aria-label="{{ __('Chargement du catalogue de formations') }}">
                    <span class="sr-only">{{ __('Chargement des formations disponibles…') }}</span>
                    <div class="h-64 animate-pulse rounded-sm border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]"></div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach (range(1, 6) as $skeletonCard)
                            <div wire:key="restricted-dashboard-placeholder-{{ $skeletonCard }}" class="h-72 animate-pulse rounded-sm border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]"></div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endplaceholder
        @if ($this->dashboardAudience === 'restricted')
            @php
                $featuredFormations = $this->dashboardData['featuredFormations'];
            @endphp

            <div class="space-y-8">
                <section class="relative isolate min-w-0 overflow-hidden rounded-sm border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]" aria-labelledby="learning-access-title">
                    <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_55%_90%_at_100%_0%,rgba(16,185,129,0.14),transparent_70%)] dark:bg-[radial-gradient(ellipse_55%_90%_at_100%_0%,rgba(16,185,129,0.12),transparent_70%)]" aria-hidden="true"></div>
                    <div class="grid gap-8 p-5 sm:p-8 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-center lg:p-10">
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                                <flux:icon.academic-cap class="size-4" /> {{ __('Espace apprenant') }}
                            </span>
                            <h1 id="learning-access-title" class="mt-5 max-w-2xl text-3xl font-semibold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef] sm:text-4xl">
                                {{ __('Votre prochain parcours commence ici') }}
                            </h1>
                            <p class="mt-3 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1] sm:text-base">
                                {{ __('Choisissez une formation pour débloquer votre espace de suivi, vos évaluations et les outils de progression. Votre profil et vos paramètres de sécurité restent accessibles.') }}
                            </p>
                            @if (session('learning-access-notice'))
                                <p class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-100" role="status">
                                    {{ session('learning-access-notice') }}
                                </p>
                            @endif
                            <div class="mt-6 flex flex-wrap gap-3">
                                <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex min-h-11 max-w-full items-center justify-center gap-2 rounded-xl bg-emerald-800 px-5 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#06100d] dark:hover:bg-emerald-400">
                                    {{ __('Explorer le catalogue') }} <flux:icon.arrow-right class="size-4" />
                                </a>
                                <a href="{{ route('community') }}" wire:navigate class="inline-flex min-h-11 max-w-full items-center justify-center gap-2 rounded-xl border border-[#cfe3dc] bg-white/80 px-5 py-2.5 text-center text-sm font-semibold text-[#24483b] transition hover:border-emerald-500 hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:border-[#28483d] dark:bg-[#0a1511]/80 dark:text-[#d5e1dc] dark:hover:text-emerald-300">
                                    <flux:icon.user-group class="size-4" /> {{ __('Découvrir la communauté') }}
                                </a>
                            </div>
                        </div>

                        <aside class="rounded-sm border border-[#cfe3dc] bg-[#f7fbf9]/90 p-5 dark:border-[#1a332c] dark:bg-[#091410]/85" aria-label="{{ __('Les étapes pour démarrer') }}">
                            <div class="flex items-center gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300"><flux:icon.sparkles class="size-5" /></span>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Démarrage simple') }}</p>
                                    <h2 class="mt-0.5 font-semibold text-[#10231c] dark:text-[#e8f2ef]">{{ __('Votre parcours en trois étapes') }}</h2>
                                </div>
                            </div>
                            <ol class="mt-5 space-y-4">
                                <li class="flex gap-3"><span class="grid size-7 shrink-0 place-items-center rounded-full border border-emerald-700/20 text-xs font-bold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">1</span><span class="pt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Choisissez un sujet et un niveau adaptés.') }}</span></li>
                                <li class="flex gap-3"><span class="grid size-7 shrink-0 place-items-center rounded-full border border-emerald-700/20 text-xs font-bold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">2</span><span class="pt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Consultez le programme et les modalités d’accès.') }}</span></li>
                                <li class="flex gap-3"><span class="grid size-7 shrink-0 place-items-center rounded-full border border-emerald-700/20 text-xs font-bold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">3</span><span class="pt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Retrouvez votre progression depuis ce tableau de bord.') }}</span></li>
                            </ol>
                        </aside>
                    </div>
                </section>

                <section aria-labelledby="featured-formations-title">
                    <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('À découvrir') }}</p>
                            <h2 id="featured-formations-title" class="mt-1 text-2xl font-semibold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Des formations pour commencer') }}</h2>
                            <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Une sélection du catalogue, mise à jour avec les parcours publiés.') }}</p>
                        </div>
                        <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-emerald-800 hover:text-emerald-950 dark:text-emerald-300 dark:hover:text-emerald-200">
                            {{ __('Explorer tout le catalogue') }} <flux:icon.arrow-right class="size-4" />
                        </a>
                    </div>

                    @if ($featuredFormations->isNotEmpty())
                        <div class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($featuredFormations as $formation)
                                @php
                                    $formationCover = $formation->large_url;
                                    $formationTitle = $formation->localized('title');
                                    $formationSubtitle = $formation->localized('subtitle');
                                    $formationExcerpt = $formation->localizedPlainText('excerpt', 120);
                                @endphp
                                <a wire:key="dashboard-discovery-formation-{{ $formation->getKey() }}" href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="group flex min-w-0 flex-col overflow-hidden rounded-sm border border-[#cfe3dc] bg-white transition duration-200 hover:-translate-y-0.5 hover:border-emerald-500/50 hover:shadow-lg hover:shadow-emerald-950/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#1a332c] dark:bg-[#0c1815] dark:hover:border-emerald-500/40 dark:hover:shadow-emerald-950/20">
                                    <div class="relative aspect-[16/9] overflow-hidden bg-[#eaf5f1] dark:bg-[#12251f]">
                                        @if (filled($formationCover))
                                            <img src="{{ $formationCover }}" alt="{{ $formationTitle }}" loading="lazy" decoding="async" class="size-full object-contain transition-opacity duration-300 group-hover:opacity-95 motion-reduce:transition-none" />
                                        @else
                                            <div class="grid size-full place-items-center bg-[radial-gradient(ellipse_at_top_right,rgba(16,185,129,.18),transparent_60%)] text-emerald-800 dark:text-emerald-300"><flux:icon.book-open-text class="size-10" /></div>
                                        @endif
                                        <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-white/70 bg-white/90 px-3 py-1 text-xs font-semibold text-[#24483b] shadow-sm backdrop-blur dark:border-white/10 dark:bg-[#091410]/90 dark:text-[#d5e1dc]">
                                            {{ (float) $formation->price > 0 ? \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency ?: 'USD') : __('Gratuit') }}
                                        </span>
                                    </div>
                                    <div class="flex flex-1 flex-col p-5">
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-[#71877f] dark:text-[#91a89f]">
                                            @if (filled($formation->niveau)) <span>{{ $formation->niveau }}</span>@endif
                                            @if (filled($formation->niveau) && filled($formation->delivery_mode)) <span aria-hidden="true">·</span>@endif
                                            @if (filled($formation->delivery_mode)) <span>{{ \App\Models\Formation::deliveryModes()[$formation->delivery_mode] ?? $formation->delivery_mode }}</span>@endif
                                        </div>
                                        <h3 class="mt-3 line-clamp-2 text-lg font-semibold leading-6 text-[#10231c] group-hover:text-emerald-800 dark:text-[#e8f2ef] dark:group-hover:text-emerald-300">{{ $formationTitle }}</h3>
                                        @if (filled($formationSubtitle))
                                            <p class="mt-1 line-clamp-1 text-sm font-medium text-[#587068] dark:text-[#a6b9b1]">{{ $formationSubtitle }}</p>
                                        @endif
                                        <p class="mt-3 line-clamp-3 flex-1 text-sm leading-6 text-[#71877f] dark:text-[#91a89f]">{{ $formationExcerpt ?: __('Découvrez un parcours pratique, avec des modules et des objectifs de progression clairement présentés.') }}</p>
                                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#e2eee8] pt-4 text-xs font-medium text-[#587068] dark:border-[#1a332c] dark:text-[#a6b9b1]">
                                            <span class="inline-flex items-center gap-1.5"><flux:icon.document-check class="size-4" />{{ trans_choice(':count module|:count modules', (int) $formation->active_modules_count, ['count' => (int) $formation->active_modules_count]) }}</span>
                                            @if (filled($formation->duration)) <span class="inline-flex items-center gap-1.5"><flux:icon.clock class="size-4" />{{ $formation->duration }}</span>@endif
                                        </div>
                                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Consulter le parcours') }} <flux:icon.arrow-right class="size-4 transition-transform group-hover:translate-x-1 motion-reduce:transition-none" /></span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-sm border border-dashed border-[#b7d1c7] bg-white p-6 text-sm text-[#587068] dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#a6b9b1]">
                            {{ __('Le catalogue se met à jour. Consultez-le pour voir les prochains parcours publiés.') }}
                            <a href="{{ route('formations.index') }}" wire:navigate class="ml-1 font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300">{{ __('Ouvrir le catalogue') }}</a>
                        </div>
                    @endif
                </section>
            </div>
        @endif
        @endisland

        @island(name: 'learner-dashboard', lazy: true, skip: $this->dashboardAudience !== 'learner')
        @placeholder
            @if ($this->dashboardAudience === 'learner')
                <section class="space-y-5" role="status" aria-live="polite" aria-busy="true" aria-label="{{ __('Chargement du tableau de bord apprenant') }}">
                    <span class="sr-only">{{ __('Chargement de vos formations, de votre progression et de vos notifications…') }}</span>
                    <div class="animate-pulse rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8">
                        <div class="h-6 w-48 max-w-full rounded-xs bg-[#eaf5f1] dark:bg-[#12251f]"></div>
                        <div class="mt-4 h-4 w-2/3 max-w-full rounded-xs bg-[#eaf5f1] dark:bg-[#12251f]"></div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach (range(1, 6) as $skeletonCard)
                            <div wire:key="learner-dashboard-placeholder-{{ $skeletonCard }}" class="h-28 animate-pulse rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]"></div>
                        @endforeach
                    </div>
                    <div class="grid gap-5 xl:grid-cols-2">
                        <div class="h-64 animate-pulse rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]"></div>
                        <div class="h-64 animate-pulse rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]"></div>
                    </div>
                </section>
            @endif
        @endplaceholder
        @php
            $stats = $this->dashboardData['stats'];
        @endphp
        <header
            class="relative isolate min-w-0 overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white px-5 py-6 dark:border-white/[0.08] dark:bg-[#0c1815] sm:px-8 sm:py-8">
            <div class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_right,rgba(16,185,129,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.035)_1px,transparent_1px)] bg-[size:28px_28px]"
                aria-hidden="true"></div>
            <div class="flex flex-col gap-6">
                <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                    <div class="max-w-2xl min-w-0">
                        <span
                            class="inline-flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                            <flux:icon.sparkles class="size-4" /> {{ __('Espace apprenant') }}
                        </span>
                        <h1 class="mt-2.5 break-words text-2xl font-bold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef] sm:text-4xl">
                            Bonjour {{ auth()->user()->name }}</h1>
                        <p class="mt-2 max-w-xl text-sm leading-6 text-[#587068] dark:text-[#91a89f]">{{ __('Retrouvez votre progression, vos prochaines étapes et les retours de vos formations au même endroit.') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:button :href="route('learning.guide')" wire:navigate variant="outline" icon="book-open">{{ __('Guide d’utilisation') }}</flux:button>
                        <flux:button :href="route('formations.index')" wire:navigate variant="outline" icon="magnifying-glass">{{ __('Catalogue') }}</flux:button>
                        <flux:button :href="route('formations.suivi')" wire:navigate variant="primary" color="emerald" icon="academic-cap">{{ __('Mes formations') }}</flux:button>
                    </div>
                </div>
                <nav aria-label="{{ __('Raccourcis apprenant') }}" class="grid w-full min-w-0 grid-cols-1 gap-2.5 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08] sm:grid-cols-2 2xl:grid-cols-4">
                    <a href="{{ route('formations.index') }}" wire:navigate
                        class="group flex min-h-12 min-w-0 items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-2.5 text-sm font-semibold text-[#20362f] transition-colors hover:border-emerald-500/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#d5e1dc] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <span class="inline-flex min-w-0 items-center gap-2.5">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xs bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"><flux:icon.magnifying-glass class="size-4" /></span>
                            <span class="truncate">{{ __('Explorer les formations') }}</span>
                        </span>
                        <flux:icon.arrow-right class="size-4 shrink-0 opacity-60 transition-transform group-hover:translate-x-0.5 group-hover:opacity-100" />
                    </a>
                    <a href="{{ route('assessments.index') }}" wire:navigate
                        class="group flex min-h-12 min-w-0 items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-2.5 text-sm font-semibold text-[#20362f] transition-colors hover:border-emerald-500/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#d5e1dc] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <span class="inline-flex min-w-0 items-center gap-2.5">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xs bg-sky-500/10 text-sky-700 dark:text-sky-300"><flux:icon.clipboard-document-check class="size-4" /></span>
                            <span class="truncate">{{ __('Mes évaluations') }}</span>
                        </span>
                        <flux:icon.arrow-right class="size-4 shrink-0 opacity-60 transition-transform group-hover:translate-x-0.5 group-hover:opacity-100" />
                    </a>
                    <a href="{{ route('formations.suivi') }}" wire:navigate
                        class="group flex min-h-12 min-w-0 items-center justify-between gap-3 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-3.5 py-2.5 text-sm font-semibold text-emerald-900 transition-colors hover:bg-emerald-500/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-emerald-400/25 dark:bg-emerald-400/10 dark:text-emerald-200 dark:hover:bg-emerald-400/15">
                        <span class="inline-flex min-w-0 items-center gap-2.5">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xs bg-emerald-600 text-white dark:bg-emerald-400 dark:text-[#04120c]"><flux:icon.academic-cap class="size-4" /></span>
                            <span class="truncate">{{ __('Mes formations') }}</span>
                        </span>
                        <flux:icon.arrow-right class="size-4 shrink-0 opacity-75 transition-transform group-hover:translate-x-0.5 group-hover:opacity-100" />
                    </a>
                    <a href="{{ route('dashboard', ['section' => 'certificates']) }}#mes-certificats" wire:navigate
                        class="group flex min-h-12 min-w-0 items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-2.5 text-sm font-semibold text-[#20362f] transition-colors hover:border-emerald-500/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#d5e1dc] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <span class="inline-flex min-w-0 items-center gap-2.5">
                            <span class="grid size-8 shrink-0 place-items-center rounded-xs bg-amber-500/10 text-amber-700 dark:text-amber-300"><flux:icon.trophy class="size-4" /></span>
                            <span class="truncate">{{ __('Mes certificats') }}</span>
                        </span>
                        <flux:icon.arrow-right class="size-4 shrink-0 opacity-60 transition-transform group-hover:translate-x-0.5 group-hover:opacity-100" />
                    </a>
                </nav>
            </div>
        </header>

        <section class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="{{ __('Indicateurs d’apprentissage') }}">
            @php
                $metrics = [
                    [
                        'label' => __('Formations actives'),
                        'value' => $stats['courses'],
                        'badge' => $stats['completedCourses'].' '.__('terminée(s)'),
                        'icon' => 'academic-cap',
                        'tone' => 'emerald',
                        'series' => [1, max(1, (int) $stats['courses']), max(1, (int) $stats['completedCourses'] + 1), max(2, (int) $stats['courses'])],
                    ],
                    [
                        'label' => __('Progression des modules'),
                        'value' => $stats['moduleCompletion'].'%',
                        'badge' => $stats['completedModules'].' / '.$stats['totalModules'].' '.__('modules'),
                        'icon' => 'chart-bar',
                        'tone' => 'teal',
                        'series' => [10, max(15, (int) ($stats['moduleCompletion'] / 2)), max(20, (int) $stats['moduleCompletion']), max(25, (int) $stats['moduleCompletion'])],
                    ],
                    [
                        'label' => __('Score moyen'),
                        'value' => $stats['assessmentAverage'].'%',
                        'badge' => $stats['passedAssessments'].' '.__('éval. réussie(s)'),
                        'icon' => 'trophy',
                        'tone' => 'amber',
                        'series' => [20, max(20, (int) ($stats['assessmentAverage'] * 0.7)), max(30, (int) $stats['assessmentAverage']), max(30, (int) $stats['assessmentAverage'])],
                    ],
                    [
                        'label' => __('Projets à corriger'),
                        'value' => $stats['submittedProjects'],
                        'badge' => __('Soumis'),
                        'icon' => 'code-bracket-square',
                        'tone' => 'blue',
                        'series' => [0, max(1, (int) $stats['submittedProjects']), max(0, (int) $stats['submittedProjects'] - 1), max(1, (int) $stats['submittedProjects'])],
                    ],
                    [
                        'label' => __('À consulter'),
                        'value' => $stats['unreadNotifications'],
                        'badge' => $stats['pendingRegistrations'].' '.__('en attente'),
                        'icon' => 'bell-alert',
                        'tone' => 'purple',
                        'series' => [0, 2, max(1, (int) $stats['unreadNotifications']), max(1, (int) $stats['unreadNotifications'])],
                    ],
                    [
                        'label' => __('Mes certificats'),
                        'value' => $stats['publishedCertificates'],
                        'badge' => __('Certificats publiés'),
                        'icon' => 'check-badge',
                        'tone' => 'emerald',
                        'series' => [0, max(0, (int) $stats['publishedCertificates']), max(1, (int) $stats['publishedCertificates'])],
                    ],
                ];
            @endphp
            @foreach ($metrics as $metric)
                <x-stat-card
                    :label="$metric['label']"
                    :value="$metric['value']"
                    :badge="$metric['badge']"
                    :icon="$metric['icon']"
                    :tone="$metric['tone']"
                    :series="$metric['series']"
                />
            @endforeach
        </section>

        @php
            $dashboardData = $this->dashboardData;
            $lastProgress = $dashboardData['lastProgress'];
            $resumeProgressPercentage = $dashboardData['resumeProgressPercentage'];
            $resumeCompletedModules = $dashboardData['resumeCompletedModules'];
            $resumeTotalModules = $dashboardData['resumeTotalModules'];
            $resumeModuleNumber = $dashboardData['resumeModuleNumber'];
            $resumeSuggestedModuleNumber = $dashboardData['resumeSuggestedModuleNumber'];
            $resumeFormationCompleted = $dashboardData['resumeFormationCompleted'];
            $resumeSuggestedModule = $dashboardData['resumeSuggestedModule'];
            $resumeSuggestedModuleAccessible = $dashboardData['resumeSuggestedModuleAccessible'];
            $resumeCertificate = $dashboardData['resumeCertificate'];
            $nextFormationRecommendation = $dashboardData['nextFormationRecommendation'];
        @endphp
        @if ($lastProgress?->module?->formation)
            @php
                $resumeProgress = $lastProgress->module->formation;
                $resumeActionModule = $resumeSuggestedModule ?? $lastProgress->module;
                $resumeActionUrl = $resumeSuggestedModuleAccessible && $resumeActionModule
                    ? route('formations.learn', ['formation' => $resumeProgress->slug, 'module' => $resumeActionModule->slug])
                    : route('formations.show', $resumeProgress->slug);
            @endphp
            <section
                class="min-w-0 rounded-sm border border-emerald-600/20 bg-white p-5 dark:border-emerald-400/20 dark:bg-[#0c1815] sm:p-6">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-6">
                    <x-progress-ring :value="$resumeProgressPercentage" :label="__('Progression de la formation')" size="size-24" text-size="text-xl" background-class="bg-[#e4f1ec] dark:bg-[#143027]" class="text-[#0b1a16] dark:text-[#e8f2ef]" />
                    <div class="min-w-0 flex-1">
                        <p class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                            {{ $resumeFormationCompleted ? __('Formation terminée') : ($lastProgress->status === 'completed' ? __('Module suivant suggéré') : __('Reprendre là où vous en étiez')) }}
                        </p>
                        <h2 class="mt-1.5 break-words text-lg font-bold text-[#0b1a16] dark:text-[#e8f2ef] sm:text-xl">
                            {{ $resumeFormationCompleted ? $resumeProgress->localized('title') : ($resumeSuggestedModule?->localized('title') ?? $lastProgress->module->localized('title')) }}
                        </h2>
                        <p class="mt-1 break-words text-sm text-[#405e54] dark:text-[#a6b9b1]">
                            @if ($resumeFormationCompleted)
                                {{ __('Tous les modules de cette formation sont validés.') }}
                                @if ($nextFormationRecommendation)
                                    {{ __('Poursuivez avec :title.', ['title' => $nextFormationRecommendation['title']]) }}
                                @else
                                    {{ __('Découvrez une autre formation pour continuer votre parcours.') }}
                                @endif
                            @else
                                {{ $resumeProgress->localized('title') }}
                                @if ($resumeModuleNumber && $resumeTotalModules > 0)
                                    · {{ __('Module :number sur :total', ['number' => $resumeSuggestedModuleNumber ?? $resumeModuleNumber, 'total' => $resumeTotalModules]) }}
                                @endif
                            @endif
                        </p>
                        <x-progress-bar :value="$resumeProgressPercentage" :label="__('Progression de la formation')" height="h-2" animated class="mt-4" />
                        <p class="mt-2 text-xs text-[#587068] dark:text-[#8aa39c]">{{ $resumeCompletedModules }} module(s) terminé(s) sur {{ $resumeTotalModules }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                        <a href="{{ $resumeFormationCompleted ? ($nextFormationRecommendation['url'] ?? route('formations.index')) : $resumeActionUrl }}" wire:navigate
                            class="inline-flex min-h-10 max-w-full items-center justify-center gap-2 rounded-xs bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#050d0b] dark:hover:bg-emerald-400">
                            @if ($resumeFormationCompleted)
                                <flux:icon.academic-cap class="size-4" /> {{ $nextFormationRecommendation ? __('Découvrir la formation suivante') : __('Explorer les formations') }}
                            @else
                                <flux:icon.play class="size-4" />
                                {{ $resumeSuggestedModuleAccessible ? ($lastProgress->status === 'completed' ? __('Commencer le module suivant') : __('Continuer la leçon')) : __('Voir les accès du parcours') }}
                            @endif
                        </a>
                        @if ($resumeFormationCompleted && $resumeCertificate)
                            <a href="{{ route('formations.certificates.show', $resumeCertificate->certificate_number) }}" wire:navigate
                                class="inline-flex min-h-10 max-w-full items-center justify-center gap-2 rounded-xs border border-emerald-600/25 px-4 py-2 text-center text-sm font-semibold text-emerald-800 transition-colors hover:bg-emerald-50 dark:border-emerald-400/25 dark:text-emerald-300 dark:hover:bg-emerald-950/50">
                                <flux:icon.document-check class="size-4" /> {{ __('Voir mon certificat') }}
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @php
            $recommendations = $this->dashboardData['recommendations'];
        @endphp
        <section class="min-w-0 space-y-4" aria-labelledby="learning-recommendations-title">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Pour la suite de votre parcours') }}</p>
                    <h2 id="learning-recommendations-title" class="mt-1 text-xl font-semibold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef] sm:text-2xl">{{ __('Des ressources qui vous correspondent') }}</h2>
                </div>
                <p class="max-w-xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Suggestions basées sur les compétences consultées, vos modules suivis, vos évaluations et les projets que vous étoilez.') }}</p>
            </div>

            <div class="grid min-w-0 gap-4 lg:grid-cols-3">
                @foreach ([
                    ['key' => 'formations', 'title' => __('Formations'), 'icon' => 'academic-cap'],
                    ['key' => 'projects', 'title' => __('Projets'), 'icon' => 'code-bracket-square'],
                    ['key' => 'articles', 'title' => __('Articles'), 'icon' => 'document-text'],
                ] as $recommendationGroup)
                    <article class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5">
                        <h3 class="flex items-center gap-2 text-base font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">
                            <flux:icon :name="$recommendationGroup['icon']" class="size-5 text-emerald-700 dark:text-emerald-300" />
                            {{ $recommendationGroup['title'] }}
                        </h3>
                        <div class="mt-3 space-y-2">
                            @forelse ($recommendations[$recommendationGroup['key']] ?? [] as $recommendation)
                                <a href="{{ $recommendation['url'] }}" wire:navigate class="group block min-w-0 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 transition-colors hover:border-emerald-500/30 hover:bg-emerald-50/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-white/[0.06] dark:bg-[#08120e] dark:hover:border-emerald-400/25 dark:hover:bg-[#10221b] dark:focus-visible:ring-emerald-400">
                                    <span class="block break-words text-sm font-semibold text-[#20362f] group-hover:text-emerald-800 dark:text-[#d5e1dc] dark:group-hover:text-emerald-300">{{ $recommendation['title'] }}</span>
                                    <span class="mt-1 block break-words text-xs leading-5 text-[#587068] dark:text-[#8aa39c]">{{ $recommendation['reason'] }}</span>
                                </a>
                            @empty
                                <p class="rounded-xs border border-dashed border-emerald-950/[0.12] px-3 py-4 text-sm leading-5 text-[#587068] dark:border-white/[0.1] dark:text-[#8aa39c]">{{ __('Aucune suggestion disponible pour le moment.') }}</p>
                            @endforelse
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        @php
            $dashboardData = $this->dashboardData;
            $careerGoalOptions = $dashboardData['careerGoalOptions'];
            $careerPlanSteps = $dashboardData['careerPlanSteps'];
            $stats = $dashboardData['stats'];
        @endphp
        <section class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="career-path-title">
            <div class="grid min-w-0 gap-6 xl:grid-cols-[minmax(16rem,0.8fr)_minmax(0,1.2fr)] xl:gap-8">
                <div class="min-w-0">
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Assistant de parcours') }}</p>
                    <h2 id="career-path-title" class="mt-2 text-xl font-bold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef] sm:text-2xl">{{ __('Un objectif clair, un parcours utile, un projet concret.') }}</h2>
                    <p class="mt-3 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Le parcours s’appuie sur vos compétences consultées, vos inscriptions et vos évaluations. Ajustez votre objectif pour orienter les prochaines suggestions.') }}</p>

                    <form wire:submit="saveCareerGoal" class="mt-5 space-y-4">
                        <x-listbox-select
                            id="career-goal"
                            wire:model="careerGoal"
                            :label="__('Objectif professionnel')"
                            :options="$careerGoalOptions"
                        />
                        <div>
                            <label for="career-goal-context" class="mb-1.5 block text-sm font-semibold text-[#20362f] dark:text-[#d5e1dc]">{{ __('Précisez votre objectif (facultatif)') }}</label>
                            <textarea id="career-goal-context" wire:model="careerGoalContext" rows="3" maxlength="180" aria-describedby="career-goal-context-help career-goal-context-error" placeholder="{{ __('Ex. : créer des applications métier avec Laravel et décrocher mes premiers contrats.') }}" class="w-full min-w-0 resize-y rounded-xs border border-emerald-950/[0.12] bg-[#f8fbf9] px-3 py-2.5 text-sm leading-6 text-[#20362f] placeholder:text-[#71877f] focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#e8f2ef] dark:placeholder:text-[#71877f] dark:focus:border-emerald-400 dark:focus:ring-emerald-400/20"></textarea>
                            <p id="career-goal-context-help" class="mt-1.5 text-xs leading-5 text-[#71877f] dark:text-[#8aa39c]">{{ __('Quelques mots-clés techniques aident à cibler les ressources. 180 caractères maximum.') }}</p>
                            @error('careerGoalContext')
                                <p id="career-goal-context-error" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center">
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveCareerGoal" class="inline-flex min-h-10 max-w-full items-center justify-center gap-2 rounded-xs bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:text-[#050d0b] dark:hover:bg-emerald-400">
                                <span>{{ __('Actualiser mon parcours') }}</span>
                                <span wire:loading wire:target="saveCareerGoal" role="status" class="sr-only">{{ __('Actualisation…') }}</span>
                                <flux:icon.arrow-path wire:loading wire:target="saveCareerGoal" class="size-4 animate-spin" />
                                <flux:icon.arrow-right wire:loading.remove wire:target="saveCareerGoal" class="size-4" />
                            </button>
                            <div class="min-h-5" aria-live="polite">
                                @if ($this->careerGoalSaved)
                                    <p role="status" class="text-sm font-medium text-emerald-800 dark:text-emerald-300">{{ __('Votre objectif et vos suggestions sont à jour.') }}</p>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Votre plan personnalisé') }}</p>
                            <p class="mt-1 break-words text-sm font-medium text-[#405e54] dark:text-[#b8c9c2]">{{ $careerGoalOptions[$this->careerGoal] ?? __('Développement Full-Stack') }}@if (filled($this->careerGoalContext)) <span class="font-normal">· {{ $this->careerGoalContext }}</span>@endif</p>
                        </div>
                        <p class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Mis à jour selon votre activité') }}</p>
                    </div>

                    <ol class="mt-4 grid min-w-0 gap-3 sm:grid-cols-3">
                        @foreach ($careerPlanSteps as $index => $step)
                            <li class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                <span class="inline-flex size-7 items-center justify-center rounded-xs bg-emerald-500/12 font-mono text-xs font-bold text-emerald-800 dark:text-emerald-300">0{{ $index + 1 }}</span>
                                <p class="mt-3 text-xs font-semibold uppercase tracking-[0.1em] text-[#71877f] dark:text-[#8aa39c]">{{ $step['label'] }}</p>
                                <h3 class="mt-1 break-words text-sm font-semibold leading-5 text-[#20362f] dark:text-[#d5e1dc]">{{ $step['title'] }}</h3>
                                <p class="mt-2 text-xs leading-5 text-[#587068] dark:text-[#8aa39c]">{{ $step['detail'] }}</p>
                                <a href="{{ $step['url'] }}" wire:navigate class="mt-4 inline-flex min-h-8 items-center gap-1.5 text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:text-emerald-300 dark:focus-visible:ring-emerald-400">
                                    {{ __('Explorer') }} <flux:icon.arrow-up-right class="size-4" />
                                </a>
                            </li>
                        @endforeach
                    </ol>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <p class="text-xs text-[#587068] dark:text-[#8aa39c]">{{ __('Modules terminés') }}</p>
                            <p class="mt-1 text-lg font-semibold text-[#20362f] dark:text-[#e8f2ef]">{{ $stats['completedModules'] }} / {{ $stats['totalModules'] }}</p>
                        </div>
                        <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <p class="text-xs text-[#587068] dark:text-[#8aa39c]">{{ __('Moyenne des évaluations') }}</p>
                            <p class="mt-1 text-lg font-semibold text-[#20362f] dark:text-[#e8f2ef]">{{ $stats['assessmentAverage'] }} % <span class="text-xs font-normal text-[#71877f] dark:text-[#8aa39c]">· {{ __(':count résultat(s)', ['count' => $stats['gradedAssessments']]) }}</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @php
            $dashboardData = $this->dashboardData;
            $publishedCertificates = $dashboardData['publishedCertificates'];
            $quizAttemptsCount = $dashboardData['quizAttemptsCount'];
            $stats = $dashboardData['stats'];
        @endphp
        <section class="grid min-w-0 gap-4 2xl:grid-cols-[1.2fr_1fr]" aria-labelledby="learner-achievements-title">
            <article class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Réussite') }}</p>
                        <h2 id="learner-achievements-title" class="mt-1 text-lg font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Certificats et badges') }}</h2>
                    </div>
                    <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 text-xs font-semibold text-[#24483b] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8d6ca]">{{ $publishedCertificates->count() }} certificat(s)</span>
                </div>
                @if ($publishedCertificates->isNotEmpty())
                    <a href="{{ route('formations.certificates.show', $publishedCertificates->first()->certificate->certificate_number) }}" wire:navigate class="mt-5 flex min-w-0 items-start gap-3 rounded-xs border border-emerald-600/20 bg-emerald-50/60 p-3.5 text-[#0b1a16] hover:border-emerald-500/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/25 dark:text-[#e8f2ef] sm:items-center sm:gap-4 sm:p-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xs bg-white text-emerald-800 dark:bg-[#10251d] dark:text-emerald-300"><flux:icon.trophy class="size-5" /></span>
                        <span class="min-w-0 flex-1"><span class="block break-words text-sm font-semibold">Badge Certifié · {{ $publishedCertificates->first()->formation?->title }}</span><span class="mt-1 block break-words text-xs text-[#587068] dark:text-[#a6b9b1]">{{ __('Votre réussite a été validée et votre certificat est disponible.') }}</span></span>
                        <flux:icon.arrow-up-right class="size-4 shrink-0 text-emerald-800 dark:text-emerald-300" />
                    </a>
                @else
                    <div class="mt-5 flex min-w-0 items-start gap-3 rounded-xs border border-dashed border-emerald-950/[0.12] bg-[#f8fbf9] p-3.5 dark:border-white/[0.12] dark:bg-[#08120e] sm:items-center sm:gap-4 sm:p-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xs bg-white text-[#648278] dark:bg-[#12251f] dark:text-[#8aa39c]"><flux:icon.trophy class="size-5" /></span>
                        <div class="min-w-0"><p class="break-words text-sm font-semibold text-[#20362f] dark:text-[#d5e1dc]">{{ __('Badge Certifié à débloquer') }}</p><p class="mt-1 text-xs leading-5 text-[#587068] dark:text-[#8aa39c]">{{ __('Terminez les modules actifs, réussissez l’examen final et faites évaluer les preuves finales demandées.') }}</p></div>
                    </div>
                @endif
            </article>
            <article class="grid min-w-0 grid-cols-2 gap-3 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:grid-cols-3 sm:p-5" aria-label="{{ __('Badges de progression') }}">
                <div class="flex flex-col items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] px-3 py-4 text-center dark:border-white/[0.06] dark:bg-[#08120e]">
                    <span class="grid size-10 place-items-center rounded-xs {{ $quizAttemptsCount > 0 ? 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' : 'bg-[#eef5f2] text-[#8aa39c] dark:bg-[#12201b] dark:text-[#71877f]' }}"><flux:icon.bolt class="size-5" /></span>
                    <span class="text-xs font-medium {{ $quizAttemptsCount > 0 ? 'text-[#405e54] dark:text-[#b8c9c2]' : 'text-[#71877f] dark:text-[#71877f]' }}">{{ __('Premier quiz') }}</span>
                </div>
                <div class="flex flex-col items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] px-3 py-4 text-center dark:border-white/[0.06] dark:bg-[#08120e]">
                    <span class="grid size-10 place-items-center rounded-xs {{ $stats['completedModules'] > 0 ? 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' : 'bg-[#eef5f2] text-[#8aa39c] dark:bg-[#12201b] dark:text-[#71877f]' }}"><flux:icon.check-badge class="size-5" /></span>
                    <span class="text-xs font-medium {{ $stats['completedModules'] > 0 ? 'text-[#405e54] dark:text-[#b8c9c2]' : 'text-[#71877f] dark:text-[#71877f]' }}">{{ __('Module validé') }}</span>
                </div>
                <div class="col-span-2 flex flex-col items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] px-3 py-4 text-center dark:border-white/[0.06] dark:bg-[#08120e] sm:col-span-1">
                    <span class="grid size-10 place-items-center rounded-xs {{ $publishedCertificates->isNotEmpty() ? 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' : 'bg-[#eef5f2] text-[#8aa39c] dark:bg-[#12201b] dark:text-[#71877f]' }}"><flux:icon.trophy class="size-5" /></span>
                    <span class="text-xs font-medium {{ $publishedCertificates->isNotEmpty() ? 'text-[#405e54] dark:text-[#b8c9c2]' : 'text-[#71877f] dark:text-[#71877f]' }}">{{ __('Certifié') }}</span>
                </div>
            </article>
        </section>

        @php
            $dashboardData = $this->dashboardData;
            $chartData = $dashboardData['chartData'];
            $stats = $dashboardData['stats'];
        @endphp
        <section class="grid min-w-0 gap-4 xl:grid-cols-2" data-learning-dashboard-charts data-chart-data="{{ json_encode($chartData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" aria-label="{{ __('Graphiques de progression') }}">
            <header class="flex min-w-0 flex-col justify-between gap-3 xl:col-span-2 sm:flex-row sm:items-end">
                <div class="min-w-0">
                    <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                        <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        {{ __('Votre progression') }}
                    </p>
                    <h2 class="mt-1 text-lg font-semibold tracking-tight text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Les chiffres de votre parcours') }}</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-[#587068] dark:text-[#8aa39c]">{{ __('Suivez votre activité, l’avancement des modules et vos résultats au même endroit.') }}</p>
                </div>
                <span class="inline-flex w-fit shrink-0 items-center gap-2 border border-emerald-950/[0.08] bg-white px-3 py-2 text-xs font-medium text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                    <flux:icon.chart-bar class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                    {{ __('Vue d’ensemble') }}
                </span>
            </header>

            <article
                class="min-w-0 border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5"
                data-dashboard-chart-card>
                <div class="flex items-start justify-between gap-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-9 shrink-0 place-items-center border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400">
                            <flux:icon.calendar-days class="size-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Activité d’apprentissage') }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-[#71877f] dark:text-[#8aa39c]">{{ __('Modules consultés cette semaine') }}</p>
                        </div>
                    </div>
                </div>
                @if (array_sum($chartData['activity']['values']) > 0)
                    <div class="relative mt-4 h-52 w-full min-w-0 sm:h-60"><canvas wire:ignore data-dashboard-chart="activity" class="block h-full w-full" role="img"
                            aria-label="{{ __('Activité d’apprentissage sur les sept derniers jours') }}"></canvas></div>
                @else
                    <div class="mt-4 flex min-h-52 flex-col items-center justify-center gap-2 border border-dashed border-emerald-950/[0.1] bg-[#f8fbf9] px-5 py-8 text-center dark:border-white/[0.1] dark:bg-[#08120e] sm:min-h-60">
                        <flux:icon.chart-bar class="size-6 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <p class="text-sm font-medium text-[#345448] dark:text-[#b8cdc4]">{{ __('Votre activité de la semaine apparaîtra ici.') }}</p>
                        <p class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Ouvrez un module pour commencer à suivre votre progression.') }}</p>
                    </div>
                @endif
            </article>

            <article
                class="min-w-0 border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5"
                data-dashboard-chart-card>
                <div class="flex items-start justify-between gap-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-9 shrink-0 place-items-center border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400">
                            <flux:icon.chart-pie class="size-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('État des modules') }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-[#71877f] dark:text-[#8aa39c]">{{ __('Répartition sur vos formations accessibles') }}</p>
                        </div>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-2 text-[11px] text-[#587068] dark:text-[#a6b9b1]">
                    <span class="inline-flex items-center gap-1.5 border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-1 dark:border-white/[0.08] dark:bg-[#08120e]"><span class="size-1.5 bg-emerald-500" aria-hidden="true"></span>{{ __('Terminés') }}</span>
                    <span class="inline-flex items-center gap-1.5 border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-1 dark:border-white/[0.08] dark:bg-[#08120e]"><span class="size-1.5 bg-amber-500" aria-hidden="true"></span>{{ __('En cours') }}</span>
                    <span class="inline-flex items-center gap-1.5 border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-1 dark:border-white/[0.08] dark:bg-[#08120e]"><span class="size-1.5 bg-slate-400" aria-hidden="true"></span>{{ __('À démarrer') }}</span>
                </div>
                @if (array_sum($chartData['modules']['values']) > 0)
                    <div class="relative mt-2 h-48 w-full min-w-0 sm:h-56"><canvas wire:ignore data-dashboard-chart="modules" class="block h-full w-full" role="img"
                            aria-label="{{ __('Répartition des modules terminés, en cours et à démarrer') }}"></canvas></div>
                @else
                    <div class="mt-2 flex min-h-48 flex-col items-center justify-center gap-2 border border-dashed border-emerald-950/[0.1] bg-[#f8fbf9] px-5 py-8 text-center dark:border-white/[0.1] dark:bg-[#08120e] sm:min-h-56">
                        <flux:icon.academic-cap class="size-6 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <p class="text-sm font-medium text-[#345448] dark:text-[#b8cdc4]">{{ __('Aucun module à représenter pour le moment.') }}</p>
                        <a href="{{ route('formations.index') }}" wire:navigate class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300">{{ __('Explorer les formations →') }}</a>
                    </div>
                @endif
            </article>

            <article
                class="min-w-0 border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5 xl:col-span-2"
                data-dashboard-chart-card>
                <div class="flex items-start justify-between gap-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-9 shrink-0 place-items-center border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400">
                            <flux:icon.presentation-chart-bar class="size-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Résultats des évaluations') }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-[#71877f] dark:text-[#8aa39c]">{{ __('Votre score moyen par type d’évaluation') }} · {{ $stats['gradedAssessments'] }} {{ trans_choice('évaluation notée|évaluations notées', $stats['gradedAssessments']) }}</p>
                        </div>
                    </div>
                </div>
                @if ($stats['gradedAssessments'] > 0)
                    <div class="relative mt-4 h-52 w-full min-w-0 sm:h-60"><canvas wire:ignore data-dashboard-chart="assessments" class="block h-full w-full" role="img"
                            aria-label="{{ __('Scores moyens par type d’évaluation') }}"></canvas></div>
                @else
                    <div class="mt-4 flex min-h-52 flex-col items-center justify-center gap-2 border border-dashed border-emerald-950/[0.1] bg-[#f8fbf9] px-5 py-8 text-center dark:border-white/[0.1] dark:bg-[#08120e] sm:min-h-60">
                        <flux:icon.clipboard-document-check class="size-6 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <p class="text-sm font-medium text-[#345448] dark:text-[#b8cdc4]">{{ __('Vos résultats apparaîtront après la correction de votre première évaluation.') }}</p>
                        <a href="{{ route('assessments.index') }}" wire:navigate class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300">{{ __('Voir mes évaluations →') }}</a>
                    </div>
                @endif
            </article>
        </section>

        @php
            $moduleStats = $this->dashboardData['moduleStats'];
        @endphp
        <section
            class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6"
            aria-labelledby="module-statistics-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="module-statistics-title" class="text-lg font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Évaluations et résultats
                        par module') }}</h2>
                    <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('État d’avancement et résultats de chaque
                        étape suivie.') }}</p>
                </div>
                <a href="{{ route('assessments.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-900 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">{{ __('Toutes les évaluations') }} <flux:icon.arrow-right class="size-4" /></a>
            </div>
            <div class="mt-5 divide-y divide-[#e3eee9] dark:divide-[#1a332c]">
                @forelse ($moduleStats as $moduleStat)
                    <article wire:key="dashboard-module-stat-{{ $moduleStat['module']->getKey() }}"
                        class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">
                                {{ $moduleStat['module']->formation?->title }}</p>
                            <h3 class="mt-1 truncate font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $moduleStat['module']->title }}
                            </h3>
                            <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">
                                @if ($moduleStat['attemptCount'] > 0)
                                    {{ $moduleStat['attemptCount'] }} tentative(s) · {{ $moduleStat['passedCount'] }}
                                    réussite(s) · moyenne {{ $moduleStat['averageScore'] }} % · meilleur score
                                    {{ $moduleStat['bestScore'] }} %
                                @else
                                    Aucune évaluation notée pour le moment
                                @endif
                            </p>
                        </div>
                        <div class="flex min-w-0 flex-wrap items-center gap-3 sm:shrink-0">
                            <span
                                class="rounded-xs px-2.5 py-1 text-xs font-semibold {{ $moduleStat['statusClasses'] }}">{{ $moduleStat['statusLabel'] }}</span>
                            <a href="{{ route('formations.show', ['formation' => $moduleStat['module']->formation?->slug, 'module' => $moduleStat['module']->slug]) }}"
                                wire:navigate
                                class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-900 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">
                                {{ __('Ouvrir') }} <flux:icon.arrow-up-right class="size-4" />
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="py-8 text-center text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Les statistiques de vos modules
                        apparaîtront lorsque vous aurez accès à une formation.') }}</p>
                @endforelse
            </div>
        </section>

        <div class="grid min-w-0 gap-6 2xl:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.8fr)]">
            @php
                $dashboardData = $this->dashboardData;
                $accessibleRegistrations = $dashboardData['accessibleRegistrations'];
                $stats = $dashboardData['stats'];
            @endphp
            <section
                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6"
                aria-labelledby="active-courses-title">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 id="active-courses-title" class="text-lg font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Mes
                            parcours') }}</h2>
                        <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Progression et prochaines étapes') }}</p>
                    </div>
                    <a href="{{ route('formations.suivi') }}" wire:navigate
                        class="text-sm font-semibold text-emerald-900 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">{{ __('Tout
                        voir') }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="mt-5 space-y-3">
                    @forelse ($accessibleRegistrations as $registration)
                        @php
                            $formation = $registration->formation;
                            $moduleCount = (int) ($formation->active_modules_count ?? 0);
                            $doneCount = (int) ($formation->completed_modules_count ?? 0);
                            $percentage =
                                $moduleCount > 0 ? min(100, (int) round(($doneCount / $moduleCount) * 100)) : 0;
                            $onlineUrl = $formation->hasOnlineAccess() ? $formation->safeOnlineUrl() : null;
                        @endphp
                        <article wire:key="dashboard-course-{{ $registration->id }}"
                            class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <div class="flex min-w-0 flex-col justify-between gap-4 sm:flex-row sm:items-center">
                                <div class="min-w-0">
                                    <h3 class="break-words font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">
                                        {{ $formation->localized('title') }}</h3>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-[#71877f] dark:text-[#8aa39c]">
                                        @if ($formation->user)
                                            <span class="inline-flex items-center gap-1.5 font-medium text-[#30443d] dark:text-[#b8c9c2]">
                                                <x-user-avatar :user="$formation->user" size="size-4" />
                                                <span>{{ $formation->user->name }}</span>
                                            </span>
                                            <span aria-hidden="true">·</span>
                                        @endif
                                        <span>{{ $doneCount }} / {{ $moduleCount }} modules terminés</span>
                                    </div>
                                </div>
                                <span
                                    class="shrink-0 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2.5 py-1 text-sm font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-200">{{ $percentage }}%</span>
                            </div>
                            <x-progress-bar :value="$percentage" :label="__('Progression de :formation', ['formation' => $formation->localized('title')])" height="h-2" animated class="mt-3" />
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                <a href="{{ route('formations.show', $formation) }}" wire:navigate
                                    class="inline-flex items-center gap-1 text-sm font-medium text-emerald-900 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">{{ __('Ouvrir
                                    la formation') }} <flux:icon.arrow-up-right class="size-4" /></a>
                                @if ($onlineUrl)
                                    <a href="{{ $onlineUrl }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-sm font-medium text-sky-800 hover:text-sky-600 dark:text-sky-300"><flux:icon.arrow-top-right-on-square
                                            class="size-4" /> {{ __('Rejoindre la session') }}</a>
                                @endif
                                @if ($registration->certificate?->published_at !== null && $registration->certificate?->revoked_at === null)
                                    <a href="{{ route('formations.certificates.show', $registration->certificate->certificate_number) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1 text-sm font-medium text-[#587068] hover:text-[#0b1a16] dark:text-[#b8c9c2] dark:hover:text-white"><flux:icon.document-check
                                            class="size-4" /> {{ __('Certificat') }}</a>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div
                            class="rounded-sm border border-dashed border-emerald-950/[0.12] px-5 py-9 text-center dark:border-white/[0.1]">
                            <flux:icon.academic-cap class="mx-auto size-8 text-[#8aa39c]" />
                            <p class="mt-3 font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Aucune formation accessible pour le moment') }}</p>
                            <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Explorez le catalogue pour trouver votre prochain parcours.') }}</p>
                            <a href="{{ route('formations.index') }}" wire:navigate
                                class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-900 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">{{ __('Explorer le catalogue') }} <flux:icon.arrow-right class="size-4" /></a>
                        </div>
                    @endforelse
                </div>
                @if ($stats['pendingRegistrations'] > 0)
                            <p
                        class="mt-4 flex items-center gap-2 rounded-xs border border-amber-600/20 bg-amber-50/70 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/40 dark:text-amber-200">
                        <flux:icon.clock class="size-4 shrink-0" /> {{ $stats['pendingRegistrations'] }}
                        inscription(s) en attente de confirmation.
                    </p>
                @endif
            </section>

            @php
                $dashboardData = $this->dashboardData;
                $stats = $dashboardData['stats'];
                $notifications = $dashboardData['notifications'];
            @endphp
            <aside
                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6"
                aria-labelledby="dashboard-notifications-title">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="dashboard-notifications-title"
                            class="text-lg font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Notifications') }}</h2>
                        <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Les dernières nouvelles de vos parcours') }}</p>
                    </div>
                    @if ($stats['unreadNotifications'] > 0)
                        <span
                            class="rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-900 dark:border-emerald-400/20 dark:text-emerald-200">{{ $stats['unreadNotifications'] }}
                            non lue(s)</span>
                    @endif
                </div>
                <ul class="mt-5 space-y-2.5">
                    @forelse ($notifications as $notification)
                        @php
                            $notificationData = $notification->data ?? [];
                        @endphp
                        <li wire:key="dashboard-notification-{{ $notification->id }}"
                            class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <div class="flex gap-3">
                                <span
                                    class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-xs bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"><flux:icon.bell-alert
                                        class="size-4" /></span>
                                <div class="min-w-0">
                            <p class="break-words font-medium text-[#0b1a16] dark:text-[#e8f2ef]">
                                        {{ $notificationData['project_title'] ?? ($notificationData['assessment_title'] ?? ($notificationData['formation_title'] ?? 'Mise à jour de votre parcours')) }}
                                    </p>
                                    <p class="mt-1 line-clamp-2 break-words text-sm text-[#587068] dark:text-[#8aa39c]">
                                        @switch($notificationData['type'] ?? '')
                                            @case('formation_registration_submitted')
                                                Ta demande d’inscription a bien été reçue.
                                            @break

                                            @case('formation_registration_status_changed')
                                                Le statut de ton inscription a été mis à jour :
                                                {{ $notificationData['status'] ?? 'mis à jour' }}.
                                            @break

                                            @case('project_submission_reviewed')
                                                Ton projet a été corrigé. Consulte le retour du formateur dans ton parcours.
                                            @break

                                            @case('project_submission_received')
                                                {{ $notificationData['message'] ?? 'Une nouvelle remise attend votre correction.' }}
                                            @break

                                            @case('assessment_attempt_reviewed')
                                                Évaluation corrigée :
                                                {{ number_format((float) ($notificationData['score'] ?? 0), 0, ',', ' ') }} %.
                                            @break

                                            @default
                                                Une mise à jour est disponible pour ton parcours de formation.
                                        @endswitch
                                    </p>
                                    <p class="mt-2 text-xs text-[#71877f] dark:text-[#8aa39c]">
                                        {{ $notification->created_at?->diffForHumans() }}</p>
                                    <a href="{{ route('notifications.show', ['notificationId' => $notification->id]) }}" wire:navigate class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-emerald-900 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">{{ __('Lire le détail') }} <flux:icon.arrow-right class="size-3.5" /></a>
                                </div>
                            </div>
                        </li>
                        @empty
                            <li
                                class="rounded-sm border border-dashed border-emerald-950/[0.12] px-4 py-8 text-center dark:border-white/[0.1]">
                                <flux:icon.check-circle class="mx-auto size-7 text-emerald-600 dark:text-emerald-300" />
                                <p class="mt-3 text-sm font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Vous êtes à jour') }}</p>
                                <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Les nouvelles validations et retours apparaîtront ici.') }}</p>
                            </li>
                        @endforelse
                    </ul>
                    <a href="{{ route('notifications') }}" wire:navigate
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-900 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">{{ __('Ouvrir toutes les notifications') }} <flux:icon.arrow-right class="size-4" /></a>
                </aside>
            </div>
            @php
                $dashboardData = $this->dashboardData;
                $publishedCertificates = $dashboardData['publishedCertificates'];
                $certificateDownloadQrCodes = $dashboardData['certificateDownloadQrCodes'];
            @endphp
            <section id="mes-certificats"
                class="scroll-mt-24 min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7"
                aria-labelledby="learner-certificates-title">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-0">
                        <p class="inline-flex items-center gap-1.5 font-mono text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">
                            <flux:icon.sparkles class="size-4" /> {{ __('Vos réussites') }}
                        </p>
                        <h2 id="learner-certificates-title" class="mt-2 flex items-center gap-2 text-xl font-bold text-[#0b1a16] dark:text-[#e8f2ef]">
                            <flux:icon.trophy class="size-5 text-emerald-700 dark:text-emerald-400" />
                            <span>{{ __('Mes certificats') }}</span>
                        </h2>
                        <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Vos certificats validés et disponibles sont réunis ici.') }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-3 py-1.5 text-sm font-semibold text-emerald-900 dark:border-emerald-400/20 dark:text-emerald-200">
                        <flux:icon.check-badge class="size-4" />
                        {{ $publishedCertificates->count() }} certificat(s)
                    </span>
                </div>
                @if ($publishedCertificates->isNotEmpty())
                    <div class="mt-5 grid min-w-0 gap-3 md:grid-cols-2">
                        @foreach ($publishedCertificates as $registration)
                            @php
                                $certificate = $registration->certificate;
                                $certificateDownloadUrl = route('formations.certificates.download', $certificate->certificate_number);
                                $certificateDarkDownloadUrl = route('formations.certificates.download', ['certificate' => $certificate->certificate_number, 'theme' => 'dark']);
                                $certificateDownloadQrCode = $certificateDownloadQrCodes[(string) $certificate->getKey()];
                            @endphp
                            <article wire:key="learner-certificate-{{ $certificate->getKey() }}"
                                class="flex min-w-0 flex-col justify-between gap-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e] sm:flex-row sm:items-start sm:p-5">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xs bg-emerald-500/12 text-emerald-800 dark:text-emerald-300"><flux:icon.trophy class="size-5" /></span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium uppercase tracking-wide text-[#71877f] dark:text-[#8aa39c]">{{ __('Certificat de réussite') }}</p>
                                        <h3 class="mt-1 break-words font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $registration->formation?->title }}</h3>
                                        <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">N° {{ $certificate->certificate_number }}@if ($certificate->issued_at) · délivré le {{ $certificate->issued_at->translatedFormat('d F Y') }}@endif</p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 flex-col items-center gap-2 self-center sm:self-auto">
                                    <img src="{{ $certificateDownloadQrCode }}"
                                        alt="QR code pour télécharger le certificat de {{ $registration->formation?->title }}"
                                        width="128" height="128" loading="lazy" decoding="async"
                                        class="size-28 rounded-xs border border-emerald-950/[0.1] bg-white p-1 dark:border-white/[0.1]">
                                    <p class="max-w-36 text-center text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ __('Scannez avec votre téléphone pour télécharger la version claire.') }}</p>
                                    <a href="{{ $certificateDownloadUrl }}" download
                                        class="inline-flex min-h-9 max-w-full items-center justify-center gap-2 rounded-xs bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:bg-emerald-500 dark:text-[#050d0b] dark:hover:bg-emerald-400">
                                        <flux:icon.arrow-down-tray class="size-4" /> {{ __('Version claire') }}
                                    </a>
                                    <a href="{{ $certificateDarkDownloadUrl }}" download
                                        class="inline-flex min-h-9 max-w-full items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-3.5 py-1.5 text-sm font-semibold text-[#24483b] transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#c8ded5] dark:hover:bg-[#10231c]">
                                        <flux:icon.moon class="size-4" /> {{ __('Version sombre') }}
                                    </a>
                                    <a href="{{ route('formations.certificates.show', $certificate->certificate_number) }}" wire:navigate
                                        class="inline-flex min-h-8 items-center gap-1 text-xs font-medium text-[#587068] underline-offset-4 hover:text-[#0b1a16] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:text-[#b8c9c2] dark:hover:text-white dark:focus-visible:ring-emerald-400">
                                        {{ __('Consulter le certificat') }} <flux:icon.arrow-up-right class="size-3.5" />
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="mt-5 flex flex-col items-start gap-4 rounded-sm border border-dashed border-emerald-950/[0.12] bg-[#f8fbf9] p-5 dark:border-white/[0.1] dark:bg-[#08120e] sm:flex-row sm:items-center">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xs bg-emerald-500/12 text-emerald-800 dark:text-emerald-300"><flux:icon.document-check class="size-5" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Aucun certificat publié pour le moment') }}</p>
                            <p class="mt-1 text-sm leading-6 text-[#71877f] dark:text-[#8aa39c]">{{ __('Terminez les modules actifs, réussissez l’examen final et faites évaluer les preuves finales demandées. Votre certificat apparaîtra ici dès que les conditions seront remplies.') }}</p>
                        </div>
                        <a href="{{ route('formations.suivi') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-emerald-800 underline-offset-4 hover:text-emerald-900 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">{{ __('Voir ma progression') }} <flux:icon.arrow-right class="size-4" /></a>
                    </div>
                @endif
            </section>
        @endisland
        </div>
    </flux:main>
