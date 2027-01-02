@php
    $formationLearningParameters = ['formation' => $formation?->slug];
    $nextModuleSuggestion = $showResults && $attempt->passed ? $suggestedNextModule : null;
    $learningModule = $nextModuleSuggestion ?? $assessment->module;
    if ($formation && $learningModule) {
        $formationLearningParameters['module'] = $learningModule->slug;
    }
    $formationLearningUrl = $formation
        ? route('formations.learn', $formationLearningParameters)
        : route('dashboard');
    $formationReturnUrl = $formation && $isAdmissionAssessment
        ? route('formations.show', $formation->slug)
        : $formationLearningUrl;
@endphp
<div id="assessment-page" class="gaudev-shared-design" data-no-global-animations>
    @if ($assessment->type === 'exam' && $attempt->competition_announcement_id === null && ! $showResults)
        <div class="mx-auto max-w-5xl px-4 pt-5 sm:px-6" role="note">
            <div class="flex items-start gap-3 rounded-xl border border-amber-500/35 bg-amber-50 p-4 text-sm text-amber-950 dark:bg-amber-950/30 dark:text-amber-100">
                <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-semibold">{{ __('Règles de la session privée') }}</p>
                    <p class="mt-1 leading-6">{{ __('Restez sur cette page pendant l’examen. Quitter la page, changer d’onglet ou ouvrir une autre fenêtre peut clôturer automatiquement votre copie. Les réponses enregistrées seront corrigées et le résultat sera disponible dans vos évaluations.') }}</p>
                </div>
            </div>
        </div>
    @endif

@if ($showResults)
    @php
        $resultIsGraded = $attempt->status === 'graded';
        $score = min(100, max(0, (float) ($attempt->score ?? 0)));
        $passingScore = min(100, max(0, (float) $assessment->passing_score));
        $questionsCount = $assessment->questions->count();
        $earnedPoints = $attempt->answers->sum(fn ($answer): float => (float) ($answer->points_awarded ?? 0));
        $availablePoints = $assessment->questions->sum('points');
        $correctAnswers = $attempt->answers->where('is_correct', true)->count();
        $submittedAt = $attempt->completed_at?->translatedFormat('d F Y');
        $durationMinutes = $attempt->started_at && $attempt->completed_at
            ? (int) $attempt->completed_at->diffInMinutes($attempt->started_at)
            : null;
        $moduleHasPendingWork = $assessment->module
            ? ($this->moduleHasPendingRequiredProjects || $this->moduleHasUnpassedAssessments)
            : false;
        $moduleRequirementsMet = $resultIsGraded && $attempt->passed && ! $moduleHasPendingWork;
        $moduleStepsCompleted = (int) ($resultIsGraded && $attempt->passed)
            + (int) $moduleRequirementsMet
            + (int) $this->moduleProgressCompleted;
    @endphp
    <div class="min-h-dvh bg-[#f4faf8] px-4 py-6 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 lg:px-8 lg:py-9">
        <div class="mx-auto w-full max-w-6xl space-y-5">
            <nav class="flex flex-wrap items-center justify-between gap-3 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]" aria-label="{{ __('Fil d’Ariane') }}">
                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                    @if ($formation)
                        <a href="{{ $formationReturnUrl }}" wire:navigate class="max-w-full truncate hover:text-emerald-700 dark:hover:text-emerald-300">{{ $formation->localized('title') }}</a>
                        <flux:icon.chevron-right class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
                    @endif
                    <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Résultats') }}</span>
                </div>
                <a href="{{ route('dashboard') }}" wire:navigate
                    class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-white px-3 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df]">
                    <flux:icon.squares-2x2 class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                    {{ __('Tableau de bord') }}
                </a>
            </nav>

            <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7" aria-labelledby="assessment-result-title">
                <div class="grid items-center gap-6 sm:grid-cols-[minmax(0,1fr)_170px] sm:gap-8">
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                            <flux:icon.chart-bar class="size-3.5" aria-hidden="true" />
                            {{ __('Résultats de votre évaluation') }}
                        </span>
                        <h1 id="assessment-result-title" class="mt-3 max-w-3xl text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                            {{ $assessment->localized('title') }}
                        </h1>
                        @if ($assessment->module || $formation)
                            <p class="mt-1.5 text-sm text-[#4f6d63] dark:text-[#9cb2a9]">
                                @if ($assessment->module){{ $assessment->module->title }}@endif
                                @if ($assessment->module && $formation)<span class="mx-1.5">·</span>@endif
                                @if ($formation){{ $formation->localized('title') }}@endif
                            </p>
                        @endif
                        <div class="mt-4">
                            @if (! $resultIsGraded)
                                <span class="inline-flex items-center gap-1.5 rounded-xs border border-amber-500/25 bg-amber-500/10 px-3 py-1 text-xs font-semibold text-amber-800 dark:border-amber-400/25 dark:text-amber-300">
                                    <flux:icon.clock class="size-4" aria-hidden="true" /> {{ __('Correction en cours') }}
                                </span>
                            @elseif ($attempt->passed)
                                <span class="inline-flex items-center gap-1.5 rounded-xs bg-emerald-600 px-3 py-1 text-xs font-semibold text-white dark:bg-emerald-500 dark:text-[#05120d]">
                                    <flux:icon.check-circle class="size-4" aria-hidden="true" /> {{ __('Évaluation réussie') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-xs border border-amber-500/25 bg-amber-500/10 px-3 py-1 text-xs font-semibold text-amber-800 dark:border-amber-400/25 dark:text-amber-300">
                                    <flux:icon.arrow-path class="size-4" aria-hidden="true" /> {{ __('À retravailler') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="relative mx-auto size-40" role="img" aria-label="{{ $resultIsGraded ? 'Note : '.number_format($score, 2, ',', ' ').' %' : 'Note en attente de correction' }}">
                        <svg class="size-full -rotate-90" viewBox="0 0 170 170" aria-hidden="true">
                            <circle cx="85" cy="85" r="70" fill="none" stroke="currentColor" stroke-opacity=".1" stroke-width="11" />
                            <circle cx="85" cy="85" r="70" fill="none" stroke="url(#assessment-score-gradient)" stroke-dasharray="439.8" stroke-dashoffset="{{ 439.8 * (1 - ($resultIsGraded ? $score : 0) / 100) }}" stroke-linecap="round" stroke-width="11" />
                            <defs><linearGradient id="assessment-score-gradient" x1="0" x2="1"><stop offset="0" stop-color="#059669" /><stop offset="1" stop-color="#34d399" /></linearGradient></defs>
                        </svg>
                        <div class="absolute inset-0 grid content-center justify-items-center text-center">
                            <strong class="text-2xl font-bold leading-none tabular-nums text-[#0b1f1a] dark:text-white">{{ $resultIsGraded ? number_format($score, 2, ',', ' ').' %' : '—' }}</strong>
                            <span class="mt-1 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $resultIsGraded ? __('Votre note') : __('En attente') }}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                        <span>{{ __('Progression vers le seuil de réussite') }}</span>
                        <span class="font-mono font-semibold">{{ __('Seuil requis :') }} {{ number_format($passingScore, 0, ',', ' ') }} %</span>
                    </div>
                    <div class="relative h-2 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]" role="progressbar" aria-label="{{ __('Progression vers le seuil de réussite') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $resultIsGraded ? $score : 0 }}">
                        <div class="h-full {{ $attempt->passed ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-amber-500' }}" style="width: {{ $resultIsGraded ? $score : 0 }}%"></div>
                        <span class="absolute -top-0.5 h-3 w-0.5 bg-[#0b1f1a]/60 dark:bg-white/60" style="left: {{ $passingScore }}%" aria-hidden="true"></span>
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <dt class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Points obtenus') }}</dt>
                        <dd class="mt-1 text-sm font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $resultIsGraded ? number_format($earnedPoints, 2, ',', ' ').' / '.number_format((float) $availablePoints, 2, ',', ' ') : __('En attente') }}</dd>
                    </div>
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <dt class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Questions') }}</dt>
                        <dd class="mt-1 text-sm font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $resultIsGraded ? $correctAnswers.' / '.$questionsCount.' '.__('correctes') : __('En attente') }}</dd>
                    </div>
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <dt class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Tentative') }}</dt>
                        <dd class="mt-1 text-sm font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $attemptNumber === 1 ? '1ʳᵉ' : $attemptNumber.'ᵉ' }} {{ __('sur') }} {{ $attemptsLimit }}</dd>
                    </div>
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <dt class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Soumise le') }}</dt>
                        <dd class="mt-1 text-sm font-bold text-[#0b1f1a] dark:text-white">{{ $submittedAt ?? '—' }}</dd>
                    </div>
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <dt class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Durée') }}</dt>
                        <dd class="mt-1 text-sm font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $durationMinutes !== null ? ($durationMinutes < 1 ? __('moins d’une min') : $durationMinutes.' min') : '—' }}</dd>
                    </div>
                </dl>
            </section>

            @if ($isAdmissionAssessment)
                <section class="rounded-sm border p-5 sm:p-6 {{ $resultIsGraded && $attempt->passed ? 'border-emerald-600/30 bg-white dark:border-emerald-400/25 dark:bg-[#0c1815]' : ($resultIsGraded ? 'border-amber-500/30 bg-white dark:border-amber-400/25 dark:bg-[#0c1815]' : 'border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]') }}" aria-labelledby="admission-verdict-title">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3.5">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xs {{ $resultIsGraded && $attempt->passed ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300' }}">
                                <flux:icon :name="$resultIsGraded && $attempt->passed ? 'academic-cap' : ($resultIsGraded ? 'exclamation-triangle' : 'clock')" class="size-5" />
                            </span>
                            <div>
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Décision d’admission') }}</p>
                                <h2 id="admission-verdict-title" class="mt-0.5 text-base font-semibold text-[#0b1f1a] dark:text-white">
                                    @if (! $resultIsGraded)
                                        {{ __('Candidature en cours d’évaluation') }}
                                    @elseif ($attempt->passed)
                                        {{ __('Admission validée ! Votre inscription à la formation est débloquée.') }}
                                    @elseif ($attemptsRemaining > 0)
                                        {{ __('Seuil d’admission non atteint — :count tentative restante', ['count' => $attemptsRemaining]) }}
                                    @else
                                        {{ __('Seuil d’admission non atteint et tentatives épuisées') }}
                                    @endif
                                </h2>
                                <p class="mt-1 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                    @if (! $resultIsGraded)
                                        {{ __('Certaines réponses nécessitent la validation d’un formateur. Vous serez notifié dès la publication de votre score.') }}
                                    @elseif ($attempt->passed)
                                        {{ __('Score requis : :passing % · Votre résultat : :score %.', ['passing' => number_format($passingScore, 0), 'score' => number_format($score, 1, ',', ' ')]) }}
                                    @else
                                        @if ($attemptsRemaining > 0)
                                            {{ __('Seuil exigé : :passing %. Analysez vos réponses ci-dessous avant votre prochaine tentative.', ['passing' => number_format($passingScore, 0)]) }}
                                        @else
                                            {{ __('Les tentatives sont épuisées. Consultez la correction et demandez un accompagnement à l’équipe pédagogique si vous devez repasser cette évaluation.') }}
                                        @endif
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if ($formation && $resultIsGraded && $attempt->passed)
                            <a href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                {{ __('M’inscrire à la formation') }} <flux:icon.arrow-right class="size-4" />
                            </a>
                        @elseif ($resultIsGraded && ! $attempt->passed && $attemptsRemaining > 0)
                            <button type="button" wire:click="retry" wire:loading.attr="disabled" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xs bg-[#0b1f1a] px-4 text-xs font-semibold text-white hover:bg-[#173d31] dark:bg-white dark:text-[#05120d]">
                                <flux:icon.arrow-path class="size-4" /> {{ __('Réessayer (:count)', ['count' => $attemptsRemaining]) }}
                            </button>
                        @endif
                    </div>
                </section>
            @endif

            @if ($resultIsGraded && ! $attempt->passed && ! $isAdmissionAssessment)
                <flux:callout variant="warning" icon="exclamation-triangle" :heading="$attemptsRemaining > 0 ? __('Résultat à retravailler') : __('Tentatives épuisées')">
                    <flux:callout.text>
                        @if ($attemptsRemaining > 0)
                            {{ trans_choice('Vous disposez encore de :count tentative. Relisez les explications puis recommencez lorsque vous êtes prêt.|Vous disposez encore de :count tentatives. Relisez les explications puis recommencez lorsque vous êtes prêt.', $attemptsRemaining, ['count' => $attemptsRemaining]) }}
                        @else
                            {{ __('Vous avez utilisé toutes les tentatives autorisées. Votre résultat et la correction restent consultables. Si cette évaluation conditionne la suite du module, demandez une révision pédagogique à votre formateur. Aucune tentative supplémentaire ne s’ouvre automatiquement.') }}
                        @endif
                    </flux:callout.text>
                    @if ($attemptsRemaining > 0)
                        <div class="mt-4 flex w-full flex-wrap items-center gap-3">
                            <flux:button variant="primary" color="emerald" size="sm" icon="arrow-path" wire:click="retry" wire:target="retry" class="!w-fit shrink-0 whitespace-nowrap px-4 shadow-sm shadow-emerald-900/10 transition duration-200 hover:-translate-y-0.5 hover:shadow-md focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                                {{ __('Recommencer l’évaluation') }}
                            </flux:button>
                            <span wire:loading wire:target="retry" class="text-xs font-medium text-emerald-800 dark:text-emerald-300" role="status">{{ __('Préparation de votre nouvelle tentative…') }}</span>
                        </div>
                    @else
                        <a href="{{ route('support') }}" class="mt-3 inline-flex min-h-9 items-center gap-2 text-sm font-semibold text-emerald-800 underline underline-offset-4 dark:text-emerald-300">
                            {{ __('Contacter le support') }} <flux:icon.arrow-up-right class="size-4" />
                        </a>
                    @endif
                </flux:callout>
            @endif

            <div class="flex flex-col gap-5">
                @if ($assessment->module)
                    <section class="order-2 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="assessment-module-progress-title">
                        <div class="flex items-center gap-3">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                <flux:icon.lock-closed class="size-4" />
                            </span>
                            <div>
                                <h2 id="assessment-module-progress-title" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Étapes restantes dans ce module') }}</h2>
                                <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $moduleStepsCompleted }} étape{{ $moduleStepsCompleted > 1 ? 's' : '' }} validée{{ $moduleStepsCompleted > 1 ? 's' : '' }} sur 3</p>
                            </div>
                        </div>
                        <div class="my-4 h-1.5 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]">
                            <div class="h-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ $moduleStepsCompleted / 3 * 100 }}%"></div>
                        </div>
                        <ol class="space-y-2.5">
                            <li class="flex items-start gap-3 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                <span class="grid size-8 shrink-0 place-items-center rounded-xs {{ $resultIsGraded && $attempt->passed ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}"><flux:icon :name="$resultIsGraded && $attempt->passed ? 'check-circle' : 'clock'" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ __('Évaluation :title', ['title' => $assessment->localized('title')]) }}</h3>
                                    <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">@if (! $resultIsGraded){{ __('Correction en attente.') }}@elseif ($attempt->passed){{ __('Réussie avec :score %.', ['score' => number_format($score, 2)]) }}@else{{ __('À reprendre avant de continuer.') }}@endif</p>
                                </div>
                                <span class="rounded-xs px-2 py-0.5 font-mono text-[10px] font-semibold {{ $resultIsGraded && $attempt->passed ? 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-800 dark:text-amber-300' }}">{{ ! $resultIsGraded ? __('En attente') : ($attempt->passed ? __('Validée') : __('À reprendre')) }}</span>
                            </li>
                            <li class="flex items-start gap-3 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                <span class="grid size-8 shrink-0 place-items-center rounded-xs {{ $moduleRequirementsMet ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}"><flux:icon :name="$moduleRequirementsMet ? 'check-circle' : 'clock'" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ __('Prérequis du module') }}</h3>
                                    <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">@if ($this->moduleHasPendingRequiredProjects){{ __('Le formateur doit encore approuver les projets obligatoires.') }}@elseif ($this->moduleHasUnpassedAssessments){{ __('D’autres évaluations actives doivent encore être réussies.') }}@elseif ($moduleRequirementsMet){{ __('Les prérequis du module sont validés.') }}@else{{ __('Cette étape s’ouvrira après validation de l’évaluation.') }}@endif</p>
                                </div>
                                <span class="rounded-xs px-2 py-0.5 font-mono text-[10px] font-semibold {{ $moduleRequirementsMet ? 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' : 'bg-amber-500/15 text-amber-800 dark:text-amber-300' }}">{{ $moduleRequirementsMet ? __('Validés') : __('En attente') }}</span>
                            </li>
                            <li class="flex items-start gap-3 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                <span class="grid size-8 shrink-0 place-items-center rounded-xs {{ $this->moduleProgressCompleted ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-black/5 text-[#5c7d71] dark:bg-white/5 dark:text-[#8ea99e]' }}"><flux:icon :name="$this->moduleProgressCompleted ? 'check-circle' : 'lock-closed'" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $nextModuleSuggestion?->localized('title') ?? __('Module suivant') }}</h3>
                                    <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $nextModuleSuggestion ? __('Ce module est débloqué pour poursuivre votre parcours.') : ($this->moduleProgressCompleted ? __('Votre parcours peut continuer depuis la formation.') : __('S’ouvrira après validation des projets et évaluations requis.')) }}</p>
                                </div>
                                <span class="rounded-xs px-2 py-0.5 font-mono text-[10px] font-semibold {{ $this->moduleProgressCompleted ? 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' : 'bg-black/5 text-[#5c7d71] dark:bg-white/5 dark:text-[#8ea99e]' }}">{{ $this->moduleProgressCompleted ? __('Disponible') : __('Verrouillé') }}</span>
                            </li>
                        </ol>
                    </section>
                @endif

                @if ($this->automatedFeedback)
                    @php
                        $pedagogicalFeedback = $this->automatedFeedback;
                    @endphp
                    <section class="order-1 rounded-sm border {{ $attempt->passed ? 'border-emerald-600/25 bg-emerald-50/70 dark:border-emerald-400/20 dark:bg-emerald-950/20' : 'border-amber-500/30 bg-amber-50/70 dark:border-amber-400/20 dark:bg-amber-950/15' }} p-5 shadow-sm shadow-emerald-950/[0.03] sm:p-6" aria-labelledby="assessment-automated-feedback-title">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xs {{ $attempt->passed ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'bg-amber-500/15 text-amber-800 dark:text-amber-300' }}">
                                <flux:icon :name="$attempt->passed ? 'sparkles' : 'light-bulb'" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] {{ $attempt->passed ? 'text-emerald-800 dark:text-emerald-300' : 'text-amber-800 dark:text-amber-300' }}">{{ __('Bilan pédagogique automatique') }}</p>
                                    <span class="rounded-xs border px-2.5 py-1 text-xs font-semibold {{ $attempt->passed ? 'border-emerald-600/25 bg-emerald-500/[0.06] text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300' : 'border-amber-600/25 bg-amber-500/[0.06] text-amber-800 dark:border-amber-400/25 dark:text-amber-300' }}">{{ $attempt->passed ? __('Réussite') : __('À consolider') }}</span>
                                </div>
                                <h2 id="assessment-automated-feedback-title" class="mt-2 text-xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">{{ $pedagogicalFeedback['headline'] }}</h2>
                                <p class="mt-2 max-w-4xl text-[15px] leading-7 text-[#345448] dark:text-[#b8cdc4]">{{ $pedagogicalFeedback['message'] }}</p>
                            </div>
                        </div>

                        <dl class="mt-5 grid gap-2.5 text-sm sm:grid-cols-2 xl:grid-cols-5">
                            @if ($pedagogicalFeedback['formation_title'])
                                <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white/70 px-3.5 py-3 dark:border-white/[0.08] dark:bg-black/10"><dt class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Formation') }}</dt><dd class="mt-1.5 font-semibold leading-snug text-[#18372c] dark:text-[#e3eee9]">{{ $pedagogicalFeedback['formation_title'] }}</dd></div>
                            @endif
                            @if ($pedagogicalFeedback['module_title'])
                                <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white/70 px-3.5 py-3 dark:border-white/[0.08] dark:bg-black/10"><dt class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Module') }}</dt><dd class="mt-1.5 font-semibold leading-snug text-[#18372c] dark:text-[#e3eee9]">{{ $pedagogicalFeedback['module_title'] }}</dd></div>
                            @endif
                            <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white/70 px-3.5 py-3 dark:border-white/[0.08] dark:bg-black/10"><dt class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Votre score') }}</dt><dd class="mt-1.5 font-semibold tabular-nums text-[#18372c] dark:text-[#e3eee9]">{{ number_format($pedagogicalFeedback['score'], 2, ',', ' ') }} %</dd></div>
                            <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white/70 px-3.5 py-3 dark:border-white/[0.08] dark:bg-black/10"><dt class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Seuil de réussite') }}</dt><dd class="mt-1.5 font-semibold tabular-nums text-[#18372c] dark:text-[#e3eee9]">{{ number_format($pedagogicalFeedback['passing_score'], 2, ',', ' ') }} %</dd></div>
                            @if ($pedagogicalFeedback['correct_answers'] !== null)
                                <div class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white/70 px-3.5 py-3 dark:border-white/[0.08] dark:bg-black/10"><dt class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Réponses correctes') }}</dt><dd class="mt-1.5 font-semibold tabular-nums text-[#18372c] dark:text-[#e3eee9]">{{ $pedagogicalFeedback['correct_answers'] }} / {{ $pedagogicalFeedback['total_questions'] }}</dd></div>
                            @endif
                        </dl>

                        @if (! $attempt->passed && $pedagogicalFeedback['focus_areas'] !== [])
                            <div class="mt-4 rounded-sm border border-amber-600/15 bg-white/70 p-4 dark:border-amber-400/15 dark:bg-black/10">
                                <p class="text-xs font-semibold uppercase tracking-wide text-amber-900 dark:text-amber-200">{{ __('À retravailler en priorité') }}</p>
                                <ul class="mt-2 grid gap-2 text-sm leading-5 text-[#345448] sm:grid-cols-2 dark:text-[#b8cdc4]">
                                    @foreach ($pedagogicalFeedback['focus_areas'] as $focusArea)
                                        <li wire:key="assessment-focus-{{ $loop->index }}" class="flex items-start gap-2 rounded-xs bg-amber-50/70 px-3 py-2.5 dark:bg-amber-400/[0.06]"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-amber-600 dark:bg-amber-400" aria-hidden="true"></span><span>{{ $focusArea }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="mt-4 rounded-sm border border-emerald-700/15 bg-white/75 px-4 py-3.5 dark:border-emerald-300/15 dark:bg-black/10">
                            <p class="flex items-center gap-2 text-sm font-semibold text-[#18372c] dark:text-[#e3eee9]"><flux:icon.arrow-right class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />{{ __('Prochaine étape') }}</p>
                            <p class="mt-1.5 text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">{{ $pedagogicalFeedback['next_step'] }}</p>
                        </div>
                    </section>
                @endif

                <section class="order-3 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="assessment-feedback-title">
                    <div class="flex items-center gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                            <flux:icon.chat-bubble-left-right class="size-4" />
                        </span>
                        <div>
                            <h2 id="assessment-feedback-title" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Message du formateur') }}</h2>
                            <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Un accompagnement humain, distinct du bilan automatique.') }}</p>
                        </div>
                    </div>
                    @if (filled($attempt->feedback))
                        <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-[#345448] dark:text-[#b8cdc4]">{{ $attempt->feedback }}</p>
                    @elseif (! $resultIsGraded)
                        <p class="mt-4 text-xs leading-relaxed text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Le formateur pourra ajouter son retour ici une fois la correction terminée.') }}</p>
                    @else
                        <div class="mt-4 rounded-sm border border-dashed border-emerald-950/[0.12] bg-[#f8fbf9] px-4 py-7 text-center dark:border-white/[0.12] dark:bg-[#08120e]">
                            <flux:icon.chat-bubble-left-right class="mx-auto size-6 text-[#5c7d71] dark:text-[#8ea99e]" />
                            <p class="mt-2 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Aucun commentaire complémentaire n’a été ajouté.') }}</p>
                        </div>
                    @endif
                </section>
            </div>

            @if ($attempt->answers->isNotEmpty())
                <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6" aria-labelledby="assessment-answer-results-heading">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                                <flux:icon.list-bullet class="size-4" />
                            </span>
                            <div>
                                <h2 id="assessment-answer-results-heading" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Détail des réponses') }}</h2>
                                <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Points obtenus pour chaque question') }}</p>
                            </div>
                        </div>
                        <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 font-mono text-[11px] font-semibold text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                            {{ $attempt->answers->count() }} {{ __('réponses') }}
                        </span>
                    </div>
                    <div class="space-y-2.5">
                        @foreach ($attempt->answers as $answer)
                            @php
                                $answerQuestion = $answer->question;
                                $submittedAnswer = $answer->answer_text;
                                $answerId = (string) $answer->getKey();

                                if ($answerQuestion && in_array($answerQuestion->type, ['multiple_choice', 'qcm'], true)) {
                                    if ($answerQuestion->allows_multiple_answers) {
                                        $selectedOptionIds = json_decode((string) $answer->answer_text, true);
                                        $selectedOptionIds = is_array($selectedOptionIds) ? array_map('strval', $selectedOptionIds) : [];
                                        $submittedAnswer = $answerQuestion->options
                                            ->whereIn('id', $selectedOptionIds)
                                            ->map(fn ($option): string => $option->localized('option_text'))
                                            ->implode(', ');
                                    } else {
                                        $submittedAnswer = $answerQuestion->options->firstWhere('id', (string) $answer->answer_text)?->localized('option_text') ?? $answer->answer_text;
                                    }
                                } elseif ($answerQuestion && in_array($answerQuestion->type, ['code_editor', 'code'], true)) {
                                    $submittedAnswer = $attempt->codeSubmissions->firstWhere('id', (string) $answer->file_path)?->source_code ?? __('Votre code a été envoyé.');
                                }

                                $answerStatus = match ($answer->is_correct) {
                                    true => __('Correcte'),
                                    false => __('À revoir'),
                                    default => __('En attente de correction'),
                                };
                                $answerStatusClasses = match ($answer->is_correct) {
                                    true => 'border-emerald-600/25 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300',
                                    false => 'border-amber-500/25 bg-amber-500/10 text-amber-800 dark:border-amber-400/25 dark:text-amber-300',
                                    default => 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#5c7d71] dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#8ea99e]',
                                };
                            @endphp
                            <article wire:key="assessment-answer-{{ $answerId }}" x-data="{ isOpen: false }" class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#08120e]">
                                <button id="assessment-answer-toggle-{{ $answerId }}" type="button" x-on:click="isOpen = ! isOpen" x-bind:aria-expanded="isOpen.toString()" aria-controls="assessment-answer-detail-{{ $answerId }}"
                                    class="flex w-full items-center gap-3 px-4 py-3.5 text-left transition-colors hover:bg-white dark:hover:bg-[#0c1815] sm:px-5">
                                    <div class="min-w-0 flex-1">
                                        <span class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">Question {{ $loop->iteration }}</span>
                                        <h3 class="mt-0.5 text-sm font-semibold leading-5 text-[#0b1f1a] dark:text-white">{{ $answerQuestion?->question_text }}</h3>
                                    </div>
                                    <span class="hidden rounded-xs border px-2 py-0.5 font-mono text-[10px] font-semibold sm:inline-flex {{ $answerStatusClasses }}">{{ $answerStatus }}</span>
                                    <span class="shrink-0 text-right">
                                        <strong class="block text-xs tabular-nums text-[#0b1f1a] dark:text-white">{{ number_format((float) ($answer->points_awarded ?? 0), 2, ',', ' ') }} / {{ number_format((float) ($answerQuestion?->points ?? 0), 2, ',', ' ') }}</strong>
                                        <span class="text-[10px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('points') }}</span>
                                    </span>
                                    <flux:icon.chevron-down x-bind:class="isOpen ? 'rotate-180 text-emerald-600 dark:text-emerald-400' : ''" class="size-4 shrink-0 text-[#5c7d71] transition-transform duration-150 dark:text-[#8ea99e]" />
                                </button>
                                <div id="assessment-answer-detail-{{ $answerId }}" x-cloak x-show="isOpen"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    role="region" aria-labelledby="assessment-answer-toggle-{{ $answerId }}">
                                    <div class="grid gap-3 border-t border-emerald-950/[0.06] bg-white px-4 py-4 dark:border-white/[0.06] dark:bg-[#0c1815] sm:px-5">
                                        <span class="w-fit rounded-xs border px-2 py-0.5 font-mono text-[10px] font-semibold sm:hidden {{ $answerStatusClasses }}">{{ $answerStatus }}</span>
                                        <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                                            <p class="mb-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Votre réponse') }}</p>
                                            @if (in_array($answerQuestion?->type, ['code_editor', 'code'], true))
                                                <pre class="overflow-x-auto whitespace-pre-wrap break-words text-xs leading-5 text-[#173d31] dark:text-[#d5e7df]"><code>{{ $submittedAnswer }}</code></pre>
                                            @else
                                                <p class="whitespace-pre-wrap break-words text-xs leading-6 text-[#173d31] dark:text-[#d5e7df]">{{ filled($submittedAnswer) ? $submittedAnswer : __('Aucune réponse enregistrée.') }}</p>
                                            @endif
                                        </div>
                                        @if (filled($answer->justification_text))
                                            <div class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                                                <p class="mb-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Votre justification') }}</p>
                                                <p class="whitespace-pre-wrap break-words text-xs leading-6 text-[#173d31] dark:text-[#d5e7df]">{{ $answer->justification_text }}</p>
                                            </div>
                                        @endif
                                        <p class="flex items-start gap-2 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">
                                            @if ($answer->is_correct === true)
                                                <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                {{ __('Réponse conforme à la correction attendue.') }}
                                            @elseif ($answer->is_correct === false)
                                                <flux:icon.exclamation-circle class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                                {{ __('Cette réponse ne correspond pas à la correction attendue.') }}
                                            @else
                                                <flux:icon.clock class="mt-0.5 size-4 shrink-0" />
                                                {{ __('Votre réponse attend une correction manuelle.') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="flex flex-wrap gap-2.5 pt-1 print:hidden">
                @if ($formation)
                    <a href="{{ $formationReturnUrl }}" wire:navigate class="inline-flex h-10 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                        <flux:icon.arrow-left class="size-4" />
                        {{ $nextModuleSuggestion ? __('Commencer le module suivant') : ($assessment->type === 'admission' && $formation->requires_admission_test && $formation->admission_assessment_id === $assessment->getKey() && $attempt->passed ? __('Poursuivre vers l’inscription') : __('Retour à la formation')) }}
                    </a>
                @endif
                @if ($attempt->status === 'graded' && ! $attempt->passed && $attemptsRemaining > 0)
                    <button type="button" wire:click="retry" wire:loading.attr="disabled" class="inline-flex h-10 items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.1] bg-white px-4 text-xs font-semibold text-[#0b1f1a] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-white">
                        <flux:icon.arrow-path class="size-4" /> {{ __('Recommencer (:count restante)', ['count' => $attemptsRemaining]) }}
                    </button>
                @endif
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex h-10 items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.1] bg-white px-4 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df]">
                    <flux:icon.squares-2x2 class="size-4" /> {{ __('Tableau de bord') }}
                </a>
                <button type="button" x-data x-on:click="window.print()" class="inline-flex h-10 items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.1] bg-white px-4 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df]">
                    <flux:icon.printer class="size-4" /> {{ __('Imprimer / PDF') }}
                </button>
            </div>
        </div>
    </div>
@else
@php
    $question = $assessment->questions->get($currentQuestionIndex);
    $assessmentTypeLabel = match ($assessment->type) {
        'exam' => __('Examen final'),
        'admission' => __('Test d’admission'),
        default => __('Évaluation de module'),
    };
    $totalQuestions = $assessment->questions->count();
    $unansweredCount = max(0, $totalQuestions - $this->answeredQuestions);
@endphp
    <div class="min-h-dvh bg-[#f4faf8] px-4 py-6 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 lg:px-8 lg:py-8"
        wire:poll.30s.visible="heartbeat"
        data-finish-url="{{ route('assessments.finish-on-leave', $attempt) }}"
        x-data="{
            privateExam: @js($assessment->type === 'exam' && $attempt->competition_announcement_id === null),
            submitting: false,
            remainingSeconds: @js($remainingSeconds),
            startToastVisible: @js($showStartToast),
            notifiedTimeThresholds: [],
            timerToastMessage: '',
            timerToastVisible: false,
            timerInterval: null,
            timerToastTimeout: null,
            timerSubmitRequested: false,
            timerReminderMessages: @js([
                'tenMinutes' => __('Il vous reste 10 minutes pour terminer cette évaluation.'),
                'fiveMinutes' => __('Il vous reste 5 minutes pour terminer cette évaluation.'),
                'oneMinute' => __('Il vous reste 1 minute pour terminer cette évaluation.'),
                'thirtySeconds' => __('Il vous reste moins de 30 secondes.'),
            ]),
            startTimer() {
                if (this.remainingSeconds === null) return;
                this.checkTimeReminder();
                this.timerInterval = setInterval(() => {
                    if (this.remainingSeconds > 0) this.remainingSeconds--;
                    this.checkTimeReminder();
                    if (this.remainingSeconds === 0 && !this.timerSubmitRequested) {
                        this.timerSubmitRequested = true;
                        clearInterval(this.timerInterval);
                        $wire.submit();
                    }
                }, 1000);
            },
            checkTimeReminder() {
                let threshold = null;
                let message = '';
                if (this.remainingSeconds <= 30) {
                    threshold = 30;
                    message = this.timerReminderMessages.thirtySeconds;
                } else if (this.remainingSeconds <= 60) {
                    threshold = 60;
                    message = this.timerReminderMessages.oneMinute;
                } else if (this.remainingSeconds <= 300) {
                    threshold = 300;
                    message = this.timerReminderMessages.fiveMinutes;
                } else if (this.remainingSeconds <= 600) {
                    threshold = 600;
                    message = this.timerReminderMessages.tenMinutes;
                }
                if (threshold === null || this.notifiedTimeThresholds.includes(threshold)) return;
                this.notifiedTimeThresholds.push(threshold);
                this.timerToastMessage = message;
                this.timerToastVisible = true;
                clearTimeout(this.timerToastTimeout);
                this.timerToastTimeout = setTimeout(() => this.timerToastVisible = false, 6500);
            },
            formatRemainingTime() {
                return String(Math.floor(this.remainingSeconds / 60)).padStart(2, '0') + ':' + String(this.remainingSeconds % 60).padStart(2, '0');
            },
            finishOnLeave() {
                if (this.timerInterval) clearInterval(this.timerInterval);
                if (this.timerToastTimeout) clearTimeout(this.timerToastTimeout);
                const endpoint = this.$el.dataset.finishUrl;
                const token = document.querySelector('meta[name=csrf-token]')?.content;
                if (!endpoint || !token || this.$el.dataset.finishSent === 'true') return;
                this.$el.dataset.finishSent = 'true';
                const payload = new FormData();
                payload.append('_token', token);
                if (!navigator.sendBeacon(endpoint, payload)) {
                    fetch(endpoint, { method: 'POST', body: payload, credentials: 'same-origin', keepalive: true, headers: { Accept: 'application/json' } }).catch(() => {});
                }
            },
            finishAndReturn() {
                if (!this.privateExam || this.$el.dataset.finishSent === 'true') return;
                const endpoint = this.$el.dataset.finishUrl;
                const token = document.querySelector('meta[name=csrf-token]')?.content;
                if (!endpoint || !token) return;
                this.$el.dataset.finishSent = 'true';
                clearInterval(this.timerInterval);
                const payload = new FormData();
                payload.append('_token', token);
                fetch(endpoint, { method: 'POST', body: payload, credentials: 'same-origin', keepalive: true, headers: { Accept: 'application/json' } })
                    .then(response => {
                        if (!response.ok) throw new Error('Submission failed');
                        window.location.assign(@js(route('dashboard.assessments.result', ['assessment' => $assessment, 'resultAttempt' => $attempt])));
                    })
                    .catch(() => { delete this.$el.dataset.finishSent; });
            }
        }"
        x-init="startTimer()"
        x-on:gaudev-confirm-action-started.window="if ($event.detail.componentId === @js($this->getId()) && $event.detail.method === 'submit') submitting = true"
        x-on:gaudev-confirm-action-finished.window="if ($event.detail.componentId === @js($this->getId()) && $event.detail.method === 'submit') submitting = false"
        x-on:livewire:navigate.window="if (!submitting) { if (privateExam) { $event.preventDefault(); finishAndReturn() } else finishOnLeave() }"
        x-on:pagehide.window="if (!submitting) finishOnLeave()"
        x-on:visibilitychange.document="if (document.hidden && !submitting) { if (privateExam) finishAndReturn(); else finishOnLeave() }"
        x-on:blur.window="if (privateExam && !submitting) finishAndReturn()"
        x-on:keydown.window="
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) || $event.target.closest('.monaco-editor')) {
                return;
            }
            if ($event.key === 'ArrowRight' && {{ $currentQuestionIndex + 1 < $totalQuestions ? 'true' : 'false' }}) {
                $wire.nextQuestion();
            } else if ($event.key === 'ArrowLeft' && {{ $currentQuestionIndex > 0 ? 'true' : 'false' }}) {
                $wire.previousQuestion();
            }
        ">
        <div x-cloak x-show="startToastVisible"
            x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-280"
            x-transition:enter-start="translate-y-4 scale-[0.98] opacity-0"
            x-transition:enter-end="translate-y-0 scale-100 opacity-100"
            x-transition:leave="transition ease-in duration-180"
            x-transition:leave-start="translate-y-0 scale-100 opacity-100"
            x-transition:leave-end="translate-y-3 scale-[0.98] opacity-0"
            class="fixed inset-x-0 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-40 mx-auto w-[min(calc(100vw-1.5rem),36rem)]"
            role="status" aria-live="polite" aria-atomic="true">
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-950/[0.12] bg-white/95 px-3.5 py-2.5 text-[#0b1f1a] shadow-[0_14px_38px_-14px_rgba(11,31,26,0.28)] backdrop-blur-xl sm:gap-3.5 sm:px-4 dark:border-emerald-400/20 dark:bg-[#0b1713]/95 dark:text-[#eaf5f1] dark:shadow-[0_18px_42px_-14px_rgba(0,0,0,0.68)]">
                <span class="relative grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-600/10 text-emerald-700 ring-1 ring-emerald-600/15 dark:bg-emerald-400/12 dark:text-emerald-300 dark:ring-emerald-400/20" aria-hidden="true">
                    <span class="size-2 rounded-full bg-emerald-500 animate-pulse"></span>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[13px] font-semibold leading-snug">{{ filled($competitionId) ? __('Épreuve en cours') : __('Évaluation en cours') }}</p>
                    <p class="truncate text-[11px] leading-4 text-[#5c7d71] dark:text-[#9cb2a9]">{{ __('Chronomètre actif jusqu’à l’envoi') }}</p>
                </div>
                <div class="shrink-0 rounded-xl border border-emerald-600/20 bg-emerald-500/[0.08] px-3 py-1.5 text-right dark:border-emerald-400/20 dark:bg-emerald-400/10">
                    <span class="block font-mono text-[8.5px] font-semibold uppercase tracking-[0.14em] text-emerald-800/75 dark:text-emerald-200/75">{{ __('Restant') }}</span>
                    @if ($remainingSeconds !== null)
                        <time class="block font-mono text-[15px] font-bold leading-tight tabular-nums text-emerald-800 dark:text-emerald-200" role="timer" aria-live="off" x-text="formatRemainingTime()"></time>
                    @else
                        <span class="block text-xs font-bold leading-tight text-emerald-800 dark:text-emerald-200">{{ __('Sans limite') }}</span>
                    @endif
                </div>
                <button type="button" x-on:click="startToastVisible = false"
                    class="grid size-7 shrink-0 place-items-center rounded-lg text-[#7c948b] transition-colors hover:bg-emerald-950/[0.05] hover:text-[#0b1f1a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/40 dark:text-[#8ea99e] dark:hover:bg-white/[0.08] dark:hover:text-white"
                    aria-label="{{ __('Masquer la barre du chronomètre') }}">
                    <flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                </button>
            </div>
        </div>

        @if ($remainingSeconds !== null)
            <div x-cloak x-show="timerToastVisible"
                x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-220"
                x-transition:enter-start="translate-y-2 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-y-0 opacity-100"
                x-transition:leave-end="translate-y-2 opacity-0"
                class="fixed inset-x-0 z-40 mx-auto w-[min(calc(100vw-1.5rem),32rem)] transition-[bottom] duration-200"
                :class="startToastVisible ? 'bottom-[calc(max(0.75rem,env(safe-area-inset-bottom))+4.75rem)]' : 'bottom-[max(0.75rem,env(safe-area-inset-bottom))]'"
                role="status" aria-live="polite" aria-atomic="true">
                <div class="flex items-center gap-3 rounded-2xl border border-amber-400/50 bg-white/95 px-3.5 py-2.5 text-[#173d31] shadow-[0_14px_34px_-14px_rgba(11,31,26,0.24)] backdrop-blur-xl dark:border-amber-400/30 dark:bg-[#12221c]/95 dark:text-[#eaf5f1]">
                    <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-amber-500/12 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300">
                        <flux:icon.clock class="size-4" aria-hidden="true" />
                    </span>
                    <p class="min-w-0 flex-1 text-xs font-semibold leading-5 sm:text-[13px]" x-text="timerToastMessage"></p>
                    <button type="button" x-on:click="timerToastVisible = false" class="grid size-7 shrink-0 place-items-center rounded-lg text-[#587068] transition hover:bg-amber-500/10 hover:text-[#173d31] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/40 dark:text-[#a6b9b1] dark:hover:bg-white/5 dark:hover:text-white" aria-label="{{ __('Fermer le rappel du temps') }}">
                        <flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                    </button>
                </div>
            </div>
        @endif

        <div class="mx-auto w-full max-w-7xl space-y-5 pb-24 sm:pb-20">
            {{-- Top Navigation & Live Timer Strip --}}
            <nav class="flex flex-wrap items-center justify-between gap-3 text-xs font-medium" aria-label="{{ __('Fil d’Ariane') }}">
                <div class="flex flex-wrap items-center gap-2 text-[#5c7d71] dark:text-[#8ea99e]">
                    @if ($formation)
                        <a href="{{ $formationReturnUrl }}" wire:navigate class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ $formation->localized('title') }}</a>
                        <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                    @endif
                    <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ $assessmentTypeLabel }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-1.5 font-semibold text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                        {{ __('Tentative') }} {{ $attemptNumber }} / {{ $attemptsLimit }}
                    </span>

                    @if ($remainingSeconds !== null)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-xs border px-2.5 py-1.5 font-mono text-xs font-semibold tabular-nums"
                            :class="remainingSeconds <= 300 ? 'border-amber-500/40 bg-amber-500/10 text-amber-800 dark:text-amber-300' : 'border-emerald-950/[0.08] bg-white text-[#0b1f1a] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-white'"
                            role="timer" aria-label="{{ __('Temps restant') }}">
                            <flux:icon.clock class="size-3.5" aria-hidden="true" />
                            <span x-text="formatRemainingTime()"></span>
                        </span>
                    @endif

                    <a href="{{ $formationReturnUrl }}" wire:navigate
                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-3 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-[#0b1f1a] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:text-white">
                        <flux:icon.arrow-left class="size-3.5" aria-hidden="true" />
                        {{ $isAdmissionAssessment ? __('Retour à la formation') : __('Quitter l’évaluation') }}
                    </a>
                </div>
            </nav>

            @if ($isAdmissionAssessment)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-sm border border-emerald-600/25 bg-white px-4 py-3 text-xs text-[#173d31] dark:border-emerald-400/25 dark:bg-[#0c1815] dark:text-[#d5e7df]">
                    <div class="flex items-center gap-2.5">
                        <flux:icon.academic-cap class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <p class="leading-relaxed">
                            <strong class="font-semibold">{{ __('Test d’admission préalable :') }}</strong>
                            {{ __('Atteignez au moins :score % sur :limit tentative(s) pour débloquer votre inscription à « :formation ».', [
                                'score' => number_format((float) $assessment->passing_score, 0),
                                'limit' => $attemptsLimit,
                                'formation' => $formation?->localized('title') ?? $assessment->localized('title'),
                            ]) }}
                        </p>
                    </div>
                    <span class="rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2.5 py-1 font-mono text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">
                        {{ __('Seuil :') }} {{ number_format((float) $assessment->passing_score, 0) }} %
                    </span>
                </div>
            @endif

            {{-- Clean Assessment Header Card --}}
            <header class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                <div class="grid items-center gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                            <flux:icon.clipboard-document-check class="size-3.5" aria-hidden="true" />
                            {{ $assessmentTypeLabel }}
                        </span>
                        <h1 class="mt-3 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                            {{ $assessment->localized('title') }}
                        </h1>
                        @if (filled($assessment->localized('description')))
                            <div class="prose prose-sm mt-2 max-w-2xl break-words leading-relaxed text-[#4f6d63] prose-a:font-semibold prose-a:text-emerald-700 dark:prose-invert dark:text-[#9cb2a9] dark:prose-a:text-emerald-300">
                                {!! str($assessment->localized('description'))->sanitizeHtml() !!}
                            </div>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-[#345448] dark:text-[#b8cdc4]">
                            <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 dark:border-white/[0.08] dark:bg-[#08120e]">
                                <flux:icon.question-mark-circle class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                {{ $totalQuestions }} {{ __('questions') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 dark:border-white/[0.08] dark:bg-[#08120e]">
                                <flux:icon.star class="size-3.5 text-amber-500" />
                                {{ $assessment->questions->sum('points') }} {{ __('points') }}
                            </span>
                            @if ($assessment->duration_minutes)
                                <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <flux:icon.clock class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                    {{ __('Environ') }} {{ $assessment->duration_minutes }} min
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <span class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Votre progression') }}</span>
                            <span class="font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $this->answeredQuestions }} / {{ $totalQuestions }}</span>
                        </div>
                        <div class="mt-2.5 h-2 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]" role="progressbar" aria-label="{{ __('Questions auxquelles vous avez répondu') }}" aria-valuemin="0" aria-valuemax="{{ $totalQuestions }}" aria-valuenow="{{ $this->answeredQuestions }}">
                            <div class="h-full bg-emerald-600 transition-all duration-300 dark:bg-emerald-400" style="width: {{ $this->progressPercentage }}%"></div>
                        </div>
                        <p class="mt-2 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $this->progressPercentage }} % {{ __('des réponses complétées') }}</p>
                    </div>
                </div>
            </header>

            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <form wire:submit="submit" class="min-w-0 space-y-5">
                    @if ($question)
                        @php
                            $questionTypeLabel = match ($question->type) {
                                'multiple_choice', 'qcm' => $question->allows_multiple_answers ? __('Choix multiples') : __('Choix unique'),
                                'text' => __('Réponse rédigée'),
                                'code', 'code_editor' => __('Exercice de code'),
                                default => __('Question'),
                            };
                            $isQuestionFlagged = in_array((string) $question->getKey(), $flaggedQuestions, true);
                        @endphp
                        <section wire:key="assessment-question-{{ $question->id }}" class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="question-{{ $question->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.08] bg-[#f8fbf9] px-5 py-3.5 dark:border-white/[0.08] dark:bg-[#08120e] sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 font-mono text-xs font-bold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                        {{ str_pad((string) ($currentQuestionIndex + 1), 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">
                                            {{ __('Question :num sur :total', ['num' => $currentQuestionIndex + 1, 'total' => $totalQuestions]) }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $questionTypeLabel }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-1 text-xs font-semibold text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                        {{ $question->points }} point{{ $question->points === 1 ? '' : 's' }}
                                    </span>
                                    <button type="button" wire:click="toggleQuestionFlag('{{ $question->id }}')" wire:loading.attr="disabled" wire:target="toggleQuestionFlag"
                                        aria-pressed="{{ $isQuestionFlagged ? 'true' : 'false' }}"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $isQuestionFlagged ? 'border-amber-500/35 bg-amber-500/10 text-amber-800 dark:border-amber-400/35 dark:text-amber-300' : 'border-emerald-950/[0.08] bg-white text-[#4f6d63] hover:border-amber-500/35 hover:text-amber-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9]' }}">
                                        <flux:icon.flag class="size-3.5" aria-hidden="true" />
                                        {{ $isQuestionFlagged ? __('À revoir') : __('Marquer à revoir') }}
                                    </button>
                                </div>
                            </div>

                            <div class="p-5 sm:p-6">
                                <h2 id="question-{{ $question->id }}" class="max-w-3xl text-lg font-semibold leading-relaxed text-[#0b1f1a] dark:text-white sm:text-xl">
                                    {{ $question->localized('question_text') }}
                                </h2>

                                @if (in_array($question->type, ['multiple_choice', 'qcm'], true))
                                    @if ($question->allows_multiple_answers)
                                        <fieldset class="mt-5 space-y-2.5">
                                            <legend class="mb-2 text-xs font-medium text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Sélectionnez toutes les réponses correctes.') }}</legend>
                                            @foreach ($question->options as $option)
                                                <label wire:key="assessment-option-{{ $option->id }}" class="flex cursor-pointer items-start gap-3 rounded-sm border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 py-3 text-sm text-[#173d31] transition-colors hover:border-emerald-600/40 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-500/[0.07] dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/40 dark:has-[:checked]:border-emerald-400 dark:has-[:checked]:bg-emerald-500/[0.08]">
                                                    <input type="checkbox" wire:model.live="answers.{{ $question->id }}" value="{{ $option->id }}" class="mt-0.5 size-4 rounded-xs border-emerald-950/25 text-emerald-600 focus:ring-emerald-600 dark:border-white/25 dark:bg-[#0c1815] dark:checked:bg-emerald-400" />
                                                    <span>{{ $option->localized('option_text') }}</span>
                                                </label>
                                            @endforeach
                                        </fieldset>
                                    @else
                                        <flux:radio.group wire:model.live="answers.{{ $question->id }}" label="{{ __('Sélectionnez la meilleure réponse.') }}" variant="cards" class="mt-5 grid grid-cols-1 gap-2.5">
                                            @foreach ($question->options as $option)
                                                <flux:radio wire:key="assessment-option-{{ $option->id }}" :value="$option->id" :label="$option->localized('option_text')" />
                                            @endforeach
                                        </flux:radio.group>
                                    @endif
                                @elseif ($question->type === 'text')
                                    <label class="mt-5 block">
                                        <span class="mb-2 block text-xs font-semibold text-[#173d31] dark:text-[#d5e7df]">{{ __('Votre réponse') }}</span>
                                        <textarea wire:model.live.debounce.500ms="answers.{{ $question->id }}" rows="6" maxlength="20000"
                                            class="block w-full rounded-sm border border-emerald-950/[0.12] bg-[#f8fbf9] px-3.5 py-3 text-sm leading-6 text-[#0b1f1a] placeholder:text-[#6b8b7f] focus:border-emerald-600 focus:outline-none dark:border-white/[0.12] dark:bg-[#08120e] dark:text-white dark:placeholder:text-[#7d998e]"
                                            placeholder="{{ __('Présentez votre raisonnement et les éléments importants…') }}"></textarea>
                                        <span class="mt-2 block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Votre réponse sera transmise au formateur pour correction.') }}</span>
                                    </label>
                                @elseif (in_array($question->type, ['code_editor', 'code'], true))
                                    <div class="mt-5 overflow-hidden rounded-sm border border-emerald-950/[0.12] dark:border-white/[0.12]" x-data="codeEditor({{ $question->id }}, @js($this->answers[$question->id] ?? ''))" x-init="init()">
                                        <div wire:ignore x-show="editorLoaded" class="min-h-[300px] w-full"><div id="editor_container_{{ $question->id }}" class="min-h-[300px] w-full"></div></div>
                                        <div x-show="!editorLoaded" class="min-h-[300px] w-full bg-[#f8fbf9] p-4 dark:bg-[#08120e]">
                                            <label class="sr-only" for="code_fallback_{{ $question->id }}">{{ __('Éditeur de code de secours') }}</label>
                                            <textarea id="code_fallback_{{ $question->id }}" wire:model.live.debounce.500ms="answers.{{ $question->id }}" rows="10"
                                                class="min-h-[300px] w-full resize-y rounded-xs border border-emerald-950/[0.12] bg-white p-3.5 font-mono text-sm text-[#0b1f1a] focus:border-emerald-600 focus:outline-none dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-white"
                                                placeholder="{{ __('Écrivez votre solution ici…') }}"></textarea>
                                            <p class="mt-2 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('L’éditeur se charge. Vous pouvez utiliser cette zone si nécessaire.') }}</p>
                                        </div>
                                    </div>
                                @endif
                                @if ($question->allows_justification)
                                    <label class="mt-5 block">
                                        <span class="mb-2 block text-xs font-semibold text-[#173d31] dark:text-[#d5e7df]">
                                            {{ __('Justifiez votre réponse') }}
                                            @if ($question->requires_justification)<span class="text-rose-600 dark:text-rose-400">*</span>@else<span class="font-normal text-[#5c7d71] dark:text-[#8ea99e]">({{ __('facultatif') }})</span>@endif
                                        </span>
                                        <textarea wire:model.live.debounce.500ms="justifications.{{ $question->id }}" rows="3" maxlength="10000"
                                            @if ($question->requires_justification) required @endif
                                            class="block w-full rounded-sm border border-emerald-950/[0.12] bg-[#f8fbf9] px-3.5 py-3 text-sm leading-6 text-[#0b1f1a] placeholder:text-[#6b8b7f] focus:border-emerald-600 focus:outline-none dark:border-white/[0.12] dark:bg-[#08120e] dark:text-white dark:placeholder:text-[#7d998e]"
                                            placeholder="{{ __('Expliquez brièvement votre raisonnement…') }}"></textarea>
                                        @error('justifications.' . $question->id)
                                            <span class="mt-2 block text-xs font-semibold text-rose-600 dark:text-rose-400" role="alert">{{ $message }}</span>
                                        @enderror
                                    </label>
                                @endif
                                @error('answers.' . $question->id)
                                    <p class="mt-3 text-xs font-semibold text-rose-600 dark:text-rose-400" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </section>

                        <div class="flex flex-col gap-3 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <p class="max-w-xl text-xs leading-5 text-[#5c7d71] dark:text-[#8ea99e]">
                                {{ $assessment->type === 'exam' ? __('L’examen est corrigé après l’envoi. Navigation clavier : ← et →.') : __('Vos réponses sont sauvegardées automatiquement entre les questions.') }}
                            </p>
                            <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                                @if ($currentQuestionIndex > 0)
                                    <button type="button" wire:click="previousQuestion" wire:loading.attr="disabled" wire:target="previousQuestion, answers.{{ $question->id }}"
                                        class="inline-flex h-10 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 disabled:opacity-60 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                        <flux:icon.arrow-left class="size-4" /> {{ __('Précédente') }}
                                    </button>
                                @endif
                                @if ($currentQuestionIndex + 1 < $totalQuestions)
                                    <button type="button" wire:click="nextQuestion" wire:loading.attr="disabled" wire:target="nextQuestion, answers.{{ $question->id }}"
                                        class="inline-flex h-10 items-center gap-1.5 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 dark:bg-emerald-500 dark:text-[#05120d]">
                                        <span wire:loading.remove wire:target="nextQuestion, answers.{{ $question->id }}">{{ __('Question suivante') }}</span>
                                        <span wire:loading wire:target="nextQuestion, answers.{{ $question->id }}">{{ __('Vérification…') }}</span>
                                        <flux:icon.arrow-right class="size-4" />
                                    </button>
                                @else
                                    <button type="button" x-data
                                        @click="$dispatch('gaudev-confirm', {
                                            componentId: @js($this->getId()),
                                            method: 'submit',
                                            kicker: @js($assessmentTypeLabel),
                                            title: @js(__('Soumettre votre évaluation ?')),
                                            message: @js($unansweredCount > 0 ? trans_choice('Il reste :count question sans réponse.|Il reste :count questions sans réponse.', $unansweredCount, ['count' => $unansweredCount]) : __('Toutes vos réponses sont renseignées. Confirmez pour finaliser et afficher votre résultat.')),
                                            confirmLabel: @js(__('Soumettre l’évaluation')),
                                            cancelLabel: @js(__('Relire mes réponses')),
                                            variant: 'primary'
                                        })"
                                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                        <span>{{ __('Soumettre l’évaluation') }}</span>
                                        <flux:icon.paper-airplane class="size-4" />
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </form>

                <aside class="space-y-4 xl:sticky xl:top-6" aria-label="{{ __('Repères de l’évaluation') }}">
                    <section class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="question-plan-title">
                        <div class="border-b border-emerald-950/[0.08] bg-[#f8fbf9] px-5 py-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 id="question-plan-title" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Plan de l’évaluation') }}</h2>
                                    <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Naviguez entre les questions.') }}</p>
                                </div>
                                <span class="rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 text-xs font-semibold tabular-nums text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">{{ $this->answeredQuestions }}/{{ $totalQuestions }}</span>
                            </div>
                        </div>
                        <nav class="p-4" aria-label="{{ __('Navigation dans les questions') }}">
                            <div class="grid grid-cols-5 gap-2 sm:grid-cols-8 xl:grid-cols-5">
                                @foreach ($assessment->questions as $index => $navigationQuestion)
                                    @php
                                        $navigationQuestionId = (string) $navigationQuestion->getKey();
                                        $navigationIsCurrent = $currentQuestionIndex === $index;
                                        $navigationIsAnswered = filled($answers[$navigationQuestionId] ?? null);
                                        $navigationIsFlagged = in_array($navigationQuestionId, $flaggedQuestions, true);
                                        $navigationClasses = $navigationIsCurrent
                                            ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-400 dark:bg-emerald-500 dark:text-[#05120d]'
                                            : ($navigationIsFlagged
                                                ? 'border-amber-500/35 bg-amber-500/10 text-amber-800 dark:border-amber-400/35 dark:text-amber-300'
                                                : ($navigationIsAnswered
                                                    ? 'border-emerald-600/25 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300'
                                                    : 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#9cb2a9]'));
                                    @endphp
                                    <button type="button" wire:key="assessment-question-nav-{{ $navigationQuestionId }}" wire:click="goToQuestion({{ $index }})" wire:loading.attr="disabled" wire:target="goToQuestion"
                                        aria-label="Aller à la question {{ $index + 1 }}{{ $navigationIsAnswered ? ', répondue' : ', sans réponse' }}{{ $navigationIsFlagged ? ', à revoir' : '' }}"
                                        aria-current="{{ $navigationIsCurrent ? 'step' : 'false' }}"
                                        class="relative grid size-9 place-items-center rounded-xs border text-xs font-semibold transition-colors {{ $navigationClasses }}">
                                        {{ $index + 1 }}
                                        @if ($navigationIsFlagged && ! $navigationIsCurrent)
                                            <flux:icon.flag class="absolute -right-1 -top-1 size-3.5 text-amber-600 dark:text-amber-400" aria-hidden="true" />
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                            <p class="mt-3 text-[11px] leading-5 text-[#5c7d71] dark:text-[#8ea99e]" role="status" aria-live="polite">
                                @if ($unansweredCount > 0)
                                    {{ trans_choice('Il vous reste :count question à compléter.|Il vous reste :count questions à compléter.', $unansweredCount, ['count' => $unansweredCount]) }}
                                @else
                                    {{ __('Toutes les questions ont une réponse. Vérifiez les repères « À revoir » avant de finaliser.') }}
                                @endif
                            </p>
                            <div class="mt-4 grid gap-2 border-t border-emerald-950/[0.06] pt-3.5 text-xs text-[#4f6d63] dark:border-white/[0.06] dark:text-[#9cb2a9]">
                                <p class="flex items-center gap-2"><flux:icon.play-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Question actuelle') }}</p>
                                <p class="flex items-center gap-2"><flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Réponse saisie') }}</p>
                                <p class="flex items-center gap-2"><flux:icon.flag class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" />{{ __('À revoir') }}</p>
                            </div>
                        </nav>
                    </section>

                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="assessment-criteria-title">
                        <h2 id="assessment-criteria-title" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Critères et repères') }}</h2>
                        <dl class="mt-3 divide-y divide-emerald-950/[0.06] text-xs dark:divide-white/[0.06]">
                            <div class="flex items-center justify-between gap-3 py-2.5"><dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Seuil de réussite') }}</dt><dd class="font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ number_format((float) $assessment->passing_score, 0) }} %</dd></div>
                            <div class="flex items-center justify-between gap-3 py-2.5"><dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Questions répondues') }}</dt><dd class="font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $this->answeredQuestions }} {{ __('sur') }} {{ $totalQuestions }}</dd></div>
                            @if ($this->flaggedQuestionCount > 0)
                                <div class="flex items-center justify-between gap-3 py-2.5"><dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('À revoir') }}</dt><dd class="font-bold tabular-nums text-amber-700 dark:text-amber-300">{{ $this->flaggedQuestionCount }}</dd></div>
                            @endif
                        </dl>
                        <div class="mt-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 text-xs leading-relaxed text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                            <p class="flex items-center gap-1.5 font-semibold text-[#0b1f1a] dark:text-white"><flux:icon.information-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /> {{ __('Avant l’envoi') }}</p>
                            <p class="mt-1">{{ __('Vérifiez vos réponses dans le plan. Toute question sans réponse devra être complétée avant la soumission.') }}</p>
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </div>
@endif
</div>
