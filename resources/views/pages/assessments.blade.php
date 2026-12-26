<?php

use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\UserAssessmentAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Mes évaluations')] #[Layout('layouts::app.sidebar')] class extends Component
{
    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = auth()->user();
        $registrations = $user->formationRegistrations()
            ->withActiveAccess()
            ->whereHas('formation', fn (Builder $formation): Builder => $formation
                ->where('is_active', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now()))
            ->with([
                'formation.assessments' => fn (HasMany $assessments): HasMany => $assessments
                    ->where('is_active', true)
                    ->whereNull('formation_module_id')
                    ->withCount('questions'),
                'formation.modules' => fn (HasMany $modules): HasMany => $modules
                    ->without('projects')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->with([
                        'assessments' => fn (HasMany $assessments): HasMany => $assessments
                            ->where('is_active', true)
                            ->withCount('questions'),
                        'projects.submissions' => fn (HasMany $submissions): HasMany => $submissions
                            ->where('user_id', $user->getKey())
                            ->latest('submitted_at'),
                    ]),
            ])
            ->latest()
            ->get()
            ->unique('formation_id')
            ->values();

        $formations = $registrations
            ->map(fn (FormationRegistration $registration): ?Formation => $registration->formation)
            ->filter()
            ->values();

        $assessments = $formations
            ->flatMap(fn (Formation $formation) => $formation->assessments->concat(
                $formation->modules->flatMap(fn (FormationModule $module) => $module->assessments),
            ))
            ->unique('id')
            ->values();

        $attempts = $assessments->isEmpty()
            ? collect()
            : $user->assessmentAttempts()
                ->whereIn('assessment_id', $assessments->pluck('id'))
                ->latest('started_at')
                ->get()
                ->unique('assessment_id')
                ->keyBy('assessment_id');

        $formationRows = $formations->map(function (Formation $formation) use ($attempts, $user): array {
            $makeRow = function (Assessment $assessment, ?FormationModule $module = null) use ($formation, $attempts, $user): array {
                $attempt = $attempts->get($assessment->getKey());
                $isLocked = $module !== null && ! $module->prerequisitesSatisfiedFor((string) $user->getKey());
                $hasContentAccess = $module === null || $formation->canAccessModuleContent($module, $user);

                return [
                    'assessment' => $assessment,
                    'attempt' => $attempt,
                    'isLocked' => $isLocked || ! $hasContentAccess,
                    'hasContentAccess' => $hasContentAccess,
                    'module' => $module,
                ];
            };

            $modules = $formation->modules
                ->map(fn (FormationModule $module): array => [
                    'module' => $module,
                    'rows' => $module->assessments
                        ->map(fn (Assessment $assessment): array => $makeRow($assessment, $module))
                        ->values(),
                    'projects' => $module->projects
                        ->map(fn (ModuleProject $project): array => [
                            'project' => $project,
                            'submission' => $project->submissions->first(),
                        ])
                        ->values(),
                ])
                ->filter(fn (array $module): bool => $module['rows']->isNotEmpty() || $module['projects']->isNotEmpty())
                ->values();

            return [
                'formation' => $formation,
                'unassigned' => $formation->assessments
                    ->map(fn (Assessment $assessment): array => $makeRow($assessment))
                    ->values(),
                'modules' => $modules,
            ];
        });

        $gradedAttempts = $attempts->filter(fn (UserAssessmentAttempt $attempt): bool => $attempt->status === 'graded');

        return [
            'formationRows' => $formationRows,
            'stats' => [
                'total' => $assessments->count(),
                'graded' => $gradedAttempts->count(),
                'passed' => $gradedAttempts->where('passed', true)->count(),
                'average' => $gradedAttempts->isNotEmpty() ? (int) round((float) $gradedAttempts->avg('score')) : null,
                'inProgress' => $attempts->where('status', 'started')->count(),
                'projects' => $formations->sum(fn (Formation $formation): int => $formation->modules
                    ->sum(fn (FormationModule $module): int => $module->projects->count())),
            ],
        ];
    }
};
?>

<flux:main data-tour="assessment-overview" data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-8 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-7">
        <header class="relative isolate overflow-hidden rounded-2xl border border-[#cfe3dc] bg-white p-6 shadow-sm shadow-emerald-950/[0.04] dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-9">
            <div class="pointer-events-none absolute -right-20 -top-24 -z-10 size-72 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>
            <nav class="mb-6 flex items-center gap-2 text-sm text-[#587068] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
                <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Mon espace') }}</a>
                <flux:icon.chevron-right class="size-4" />
                <span aria-current="page" class="font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Évaluations') }}</span>
            </nav>
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-[#eaf5f1] px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-900/70 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon.clipboard-document-check class="size-4" /> {{ __('Mes évaluations') }}</span>
                    <h1 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Mes évaluations') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('par module.') }}</span></h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Quiz, exercices pratiques et examens : retrouvez les consignes, vos tentatives et vos résultats pour chaque formation.') }}</p>
                </div>
                <a href="{{ route('formations.suivi') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-[#cfe3dc] bg-white px-4 py-2.5 text-sm font-semibold text-[#20362f] hover:border-emerald-500 hover:text-emerald-800 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#d5e1dc] dark:hover:text-emerald-300"><flux:icon.academic-cap class="size-4" /> {{ __('Mes formations') }}</a>
            </div>

            <section class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="{{ __('Résumé de vos évaluations') }}">
                @foreach ([
                    ['label' => __('Quiz et examens'), 'value' => $stats['total'], 'badge' => __('Total'), 'icon' => 'clipboard-document-list', 'tone' => 'emerald', 'series' => [1, max(1, (int) $stats['total']), max(1, (int) $stats['total'])]],
                    ['label' => __('Résultats disponibles'), 'value' => $stats['graded'], 'badge' => __('Corrigés'), 'icon' => 'check-circle', 'tone' => 'blue', 'series' => [0, max(1, (int) $stats['graded']), max(1, (int) $stats['graded'])]],
                    ['label' => __('Réussites'), 'value' => $stats['passed'], 'badge' => __('Validées'), 'icon' => 'trophy', 'tone' => 'teal', 'series' => [0, max(1, (int) $stats['passed']), max(1, (int) $stats['passed'])]],
                    ['label' => __('Moyenne'), 'value' => $stats['average'] === null ? '—' : $stats['average'].' %', 'badge' => __('Score'), 'icon' => 'chart-bar', 'tone' => 'amber', 'series' => [20, max(25, (int) (($stats['average'] ?? 0) * 0.7)), max(25, (int) ($stats['average'] ?? 0))]],
                    ['label' => __('Exercices pratiques'), 'value' => $stats['projects'], 'badge' => __('Projets'), 'icon' => 'code-bracket', 'tone' => 'purple', 'series' => [0, max(1, (int) $stats['projects']), max(1, (int) $stats['projects'])]],
                ] as $stat)
                    <x-stat-card
                        :label="$stat['label']"
                        :value="$stat['value']"
                        :badge="$stat['badge']"
                        :icon="$stat['icon']"
                        :tone="$stat['tone']"
                        :series="$stat['series']"
                    />
                @endforeach
            </section>
        </header>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_19rem]">
            <div class="min-w-0 space-y-7">
                @forelse ($formationRows as $formationRow)
                    <section class="space-y-4" aria-labelledby="formation-evaluations-{{ $formationRow['formation']->getKey() }}">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div><p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-400">{{ __('Formation') }}</p><h2 id="formation-evaluations-{{ $formationRow['formation']->getKey() }}" class="mt-1 text-xl font-semibold tracking-tight">{{ $formationRow['formation']->title }}</h2></div>
                            <a href="{{ route('formations.learn', $formationRow['formation']) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-800 hover:text-emerald-600 dark:text-emerald-400">{{ __('Ouvrir le cours') }} <flux:icon.arrow-up-right class="size-4" /></a>
                        </div>

                        @if ($formationRow['unassigned']->isNotEmpty())
                            <article class="overflow-hidden rounded-xl border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]">
                                <div class="border-b border-[#cfe3dc] bg-[#eaf5f1] px-5 py-4 dark:border-[#1a332c] dark:bg-[#12251f]"><h3 class="text-base font-semibold sm:text-lg">{{ __('Évaluations générales') }}</h3></div>
                                <div class="divide-y divide-[#e3eee9] dark:divide-[#1a332c]">
                                    @foreach ($formationRow['unassigned'] as $row)
                                        <x-assessment-row :row="$row" />
                                    @endforeach
                                </div>
                            </article>
                        @endif

                        @foreach ($formationRow['modules'] as $moduleRow)
                            <article wire:key="evaluation-module-{{ $moduleRow['module']->getKey() }}" class="overflow-hidden rounded-xl border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]">
                                <div class="flex items-center gap-3 border-b border-[#cfe3dc] bg-[#eaf5f1] px-5 py-4 dark:border-[#1a332c] dark:bg-[#12251f]">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-emerald-700/20 bg-white text-xs font-bold text-emerald-800 dark:border-emerald-800 dark:bg-[#0c1815] dark:text-emerald-300">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }}</span>
                                    <div class="min-w-0"><h3 class="truncate text-base font-semibold">{{ $moduleRow['module']->title }}</h3><p class="mt-0.5 text-xs text-[#587068] dark:text-[#8aa39c]">{{ $moduleRow['rows']->count() }} évaluation{{ $moduleRow['rows']->count() === 1 ? '' : 's' }}</p></div>
                                </div>
                                <div class="divide-y divide-[#e3eee9] dark:divide-[#1a332c]">
                                    @foreach ($moduleRow['rows'] as $row)
                                        <x-assessment-row :row="$row" />
                                    @endforeach
                                    @foreach ($moduleRow['projects'] as $projectRow)
                                        <x-project-assessment-row :project="$projectRow['project']" :submission="$projectRow['submission']" :formation="$formationRow['formation']" :module="$moduleRow['module']" />
                                    @endforeach
                                </div>
                            </article>
                        @endforeach
                    </section>
                @empty
                    <section class="rounded-xl border border-dashed border-[#b7d1c7] bg-white px-6 py-14 text-center dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <span class="mx-auto grid size-14 place-items-center rounded-xl bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon.clipboard-document-list class="size-7" /></span>
                        <h2 class="mt-4 text-lg font-semibold">{{ __('Aucune évaluation accessible') }}</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Les évaluations apparaîtront ici après votre inscription à une formation et leur publication par le formateur.') }}</p>
                        <a href="{{ route('formations.index') }}" wire:navigate class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#050d0b] dark:hover:bg-emerald-400">{{ __('Découvrir les formations') }} <flux:icon.arrow-right class="size-4" /></a>
                    </section>
                @endforelse
            </div>

            <aside class="space-y-4 xl:sticky xl:top-6" aria-label="{{ __('Informations sur les évaluations') }}">
                <section class="rounded-xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <h2 class="font-semibold">{{ __('Seuils de réussite') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-[#587068] dark:text-[#8aa39c]">{{ __('Chaque évaluation affiche son propre seuil. Les résultats sont calculés à partir des réponses et du barème configurés par le formateur.') }}</p>
                    <div class="mt-4 flex items-start gap-2 rounded-lg bg-[#eaf5f1] p-3 text-sm text-[#36524a] dark:bg-[#12251f] dark:text-[#b8c9c2]"><flux:icon.information-circle class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" /><p>{{ __('Les réponses libres et les exercices transmis au formateur peuvent rester en correction jusqu’à publication du résultat.') }}</p></div>
                </section>
                <section class="rounded-xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <div class="flex items-center gap-3"><span class="grid size-10 place-items-center rounded-lg bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon.bell class="size-5" /></span><div><h2 class="text-lg font-semibold">{{ __('Vos résultats') }}</h2><p class="mt-0.5 text-xs text-[#587068] dark:text-[#8aa39c]">{{ __('Corrections et mises à jour') }}</p></div></div>
                    <a href="{{ route('notifications') }}" wire:navigate class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-emerald-800 hover:text-emerald-600 dark:text-emerald-400">{{ __('Ouvrir les notifications') }} <flux:icon.arrow-right class="size-4" /></a>
                </section>
            </aside>
        </div>
    </div>
</flux:main>
