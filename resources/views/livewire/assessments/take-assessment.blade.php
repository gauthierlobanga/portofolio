<div id="assessment-page" data-no-global-animations>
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
    <div class="relative isolate min-h-dvh overflow-hidden bg-[#f2f6fa] px-4 py-5 text-[#0e1f1b] dark:bg-[#06100e] dark:text-[#e7f3ef] sm:px-6 lg:px-9 lg:py-7">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_85%_0%,rgba(217,214,251,0.48),transparent_45%),radial-gradient(ellipse_at_5%_18%,rgba(191,240,220,0.54),transparent_45%)] dark:bg-[radial-gradient(ellipse_at_85%_0%,rgba(42,42,94,0.38),transparent_45%),radial-gradient(ellipse_at_5%_18%,rgba(15,77,58,0.42),transparent_45%)]"></div>
        <div class="relative mx-auto w-full max-w-5xl">
            <nav class="mb-5 flex flex-wrap items-center gap-3 text-sm text-[#5a6e67] dark:text-[#8da79f]" aria-label="{{ __('Fil d’Ariane') }}">
                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                    @if ($formation)
                        <a href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="max-w-full truncate hover:text-emerald-700 dark:hover:text-emerald-300">{{ $formation->localized('title') }}</a>
                        <flux:icon.chevron-right class="size-4 shrink-0" />
                    @endif
                    <span aria-current="page" class="font-semibold text-[#0e1f1b] dark:text-white">{{ __('Résultats') }}</span>
                </div>
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-emerald-950/10 bg-white/90 px-3.5 font-medium text-[#0e1f1b] hover:bg-white dark:border-emerald-50/10 dark:bg-[#12221e] dark:text-white dark:hover:bg-[#12221e]">
                    <flux:icon.squares-2x2 class="size-4" /> {{ __('Tableau de bord') }}
                </a>
            </nav>

            <div class="grid gap-4">
                <section class="overflow-hidden rounded-2xl border border-emerald-950/10 bg-white/90 p-5 dark:border-emerald-50/10 dark:bg-[#12221e] sm:p-7" aria-labelledby="assessment-result-title">
                    <div class="grid items-center gap-6 sm:grid-cols-[minmax(0,1fr)_180px] sm:gap-8">
                        <div class="min-w-0">
                            <p class="inline-flex items-center gap-2 rounded-full bg-emerald-100/80 px-3 py-1.5 font-mono text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300"><flux:icon.chart-bar class="size-4" /> {{ __('Résultats de votre évaluation') }}</p>
                            <h1 id="assessment-result-title" class="mt-4 max-w-3xl text-[clamp(1.6rem,4vw,2.25rem)] font-semibold leading-tight tracking-tight text-[#0e1f1b] dark:text-white">{{ $assessment->localized('title') }}</h1>
                            @if ($assessment->module || $formation)
                                <p class="mt-2 text-sm leading-6 text-[#5a6e67] dark:text-[#8da79f]">@if ($assessment->module){{ $assessment->module->title }}@endif @if ($assessment->module && $formation)<span class="mx-1.5">·</span>@endif @if ($formation){{ $formation->localized('title') }}@endif</p>
                            @endif
                            <div class="mt-4">
                                @if (! $resultIsGraded)
                                    <span class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3.5 py-2 text-sm font-semibold text-amber-900 dark:bg-amber-400/10 dark:text-amber-300"><flux:icon.clock class="size-4" /> {{ __('Correction en cours') }}</span>
                                @elseif ($attempt->passed)
                                    <span class="inline-flex items-center gap-2 rounded-full bg-emerald-100 px-3.5 py-2 text-sm font-semibold text-emerald-900 dark:bg-emerald-400/10 dark:text-emerald-300"><flux:icon.check-circle class="size-4" /> {{ __('Évaluation réussie') }}</span>
                                @else
                                    <span class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3.5 py-2 text-sm font-semibold text-amber-900 dark:bg-amber-400/10 dark:text-amber-300"><flux:icon.arrow-path class="size-4" /> {{ __('À retravailler') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="relative mx-auto size-40" role="img" aria-label="{{ $resultIsGraded ? 'Note : '.number_format($score, 2, ',', ' ').' %' : 'Note en attente de correction' }}">
                            <svg class="size-full -rotate-90" viewBox="0 0 170 170" aria-hidden="true">
                                <circle cx="85" cy="85" r="70" fill="none" stroke="currentColor" stroke-opacity=".1" stroke-width="12" />
                                <circle cx="85" cy="85" r="70" fill="none" stroke="url(#assessment-score-gradient)" stroke-dasharray="439.8" stroke-dashoffset="{{ 439.8 * (1 - ($resultIsGraded ? $score : 0) / 100) }}" stroke-linecap="round" stroke-width="12" class="" />
                                <defs><linearGradient id="assessment-score-gradient" x1="0" x2="1"><stop offset="0" stop-color="#10b981" /><stop offset="1" stop-color="#2dd4bf" /></linearGradient></defs>
                            </svg>
                            <div class="absolute inset-0 grid content-center justify-items-center text-center">
                                <strong class="text-3xl font-semibold leading-none tracking-tight text-[#0e1f1b] dark:text-white">{{ $resultIsGraded ? number_format($score, 2, ',', ' ').' %' : '—' }}</strong>
                                <span class="mt-1 text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ $resultIsGraded ? 'Votre note' : 'En attente' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#5a6e67] dark:text-[#8da79f]">
                            <span>{{ __('Progression vers le seuil de réussite') }}</span>
                            <span class="font-mono">Seuil requis : {{ number_format($passingScore, 0, ',', ' ') }} %</span>
                        </div>
                        <div class="relative h-2 rounded-full bg-emerald-950/10 dark:bg-emerald-50/10" role="progressbar" aria-label="{{ __('Progression vers le seuil de réussite') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $resultIsGraded ? $score : 0 }}">
                            <div class="h-full rounded-full {{ $attempt->passed ? 'bg-gradient-to-r from-emerald-600 to-teal-400' : 'bg-gradient-to-r from-amber-500 to-emerald-500' }}" style="width: {{ $resultIsGraded ? $score : 0 }}%"></div>
                            <span class="absolute -top-1 h-4 w-0.5 rounded-full bg-[#0e1f1b]/60 dark:bg-white/60" style="left: {{ $passingScore }}%" aria-hidden="true"></span>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-5">
                        <div class="rounded-xl border border-emerald-950/10 bg-white/90 px-3.5 py-3 dark:border-emerald-50/10 dark:bg-[#0b1713]"><dt class="text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ __('Points obtenus') }}</dt><dd class="mt-1 text-base font-semibold tabular-nums text-[#0e1f1b] dark:text-white">{{ $resultIsGraded ? number_format($earnedPoints, 2, ',', ' ').' / '.number_format((float) $availablePoints, 2, ',', ' ') : 'En attente' }}</dd></div>
                        <div class="rounded-xl border border-emerald-950/10 bg-white/90 px-3.5 py-3 dark:border-emerald-50/10 dark:bg-[#0b1713]"><dt class="text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ __('Questions') }}</dt><dd class="mt-1 text-base font-semibold tabular-nums text-[#0e1f1b] dark:text-white">{{ $resultIsGraded ? $correctAnswers.' / '.$questionsCount.' correctes' : 'En attente' }}</dd></div>
                        <div class="rounded-xl border border-emerald-950/10 bg-white/90 px-3.5 py-3 dark:border-emerald-50/10 dark:bg-[#0b1713]"><dt class="text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ __('Tentative') }}</dt><dd class="mt-1 text-base font-semibold tabular-nums text-[#0e1f1b] dark:text-white">{{ $attemptNumber === 1 ? '1ʳᵉ' : $attemptNumber.'ᵉ' }} sur {{ $attemptsLimit }}</dd></div>
                        <div class="rounded-xl border border-emerald-950/10 bg-white/90 px-3.5 py-3 dark:border-emerald-50/10 dark:bg-[#0b1713]"><dt class="text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ __('Soumise le') }}</dt><dd class="mt-1 text-base font-semibold text-[#0e1f1b] dark:text-white">{{ $submittedAt ?? '—' }}</dd></div>
                        <div class="rounded-xl border border-emerald-950/10 bg-white/90 px-3.5 py-3 dark:border-emerald-50/10 dark:bg-[#0b1713]"><dt class="text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ __('Durée') }}</dt><dd class="mt-1 text-base font-semibold tabular-nums text-[#0e1f1b] dark:text-white">{{ $durationMinutes !== null ? ($durationMinutes < 1 ? 'moins d’une min' : $durationMinutes.' min') : '—' }}</dd></div>
                    </dl>
                </section>

                @if ($isAdmissionAssessment)
                    <section class="rounded-2xl border p-5 sm:p-6 {{ $resultIsGraded && $attempt->passed ? 'border-emerald-500/35 bg-emerald-50/85 dark:border-emerald-400/25 dark:bg-emerald-950/35' : ($resultIsGraded ? 'border-amber-500/35 bg-amber-50/85 dark:border-amber-400/25 dark:bg-amber-950/30' : 'border-emerald-950/10 bg-white/90 dark:border-emerald-50/10 dark:bg-[#12221e]') }}" aria-labelledby="admission-verdict-title">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-start gap-3.5">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $resultIsGraded && $attempt->passed ? 'bg-emerald-600 text-white dark:bg-emerald-400 dark:text-zinc-950' : 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300' }}">
                                    <flux:icon :name="$resultIsGraded && $attempt->passed ? 'academic-cap' : ($resultIsGraded ? 'exclamation-triangle' : 'clock')" class="size-5" />
                                </span>
                                <div>
                                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#5a6e67] dark:text-[#8da79f]">{{ __('Décision d’admission') }}</p>
                                    <h2 id="admission-verdict-title" class="mt-0.5 text-base font-semibold text-[#0e1f1b] dark:text-white">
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
                                    <p class="mt-1 text-xs leading-5 text-[#5a6e67] dark:text-[#b1c2bb]">
                                        @if (! $resultIsGraded)
                                            {{ __('Certaines réponses nécessitent la validation d’un formateur. Vous serez notifié dès la publication de votre score.') }}
                                        @elseif ($attempt->passed)
                                            {{ __('Score requis : :passing % · Votre résultat : :score %.', ['passing' => number_format($passingScore, 0), 'score' => number_format($score, 1, ',', ' ')]) }}
                                        @else
                                            {{ __('Seuil exigé : :passing %. Analysez vos réponses ci-dessous avant une nouvelle tentative.', ['passing' => number_format($passingScore, 0)]) }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @if ($formation && $resultIsGraded && $attempt->passed)
                                <a href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-400 dark:text-[#06100e] dark:hover:bg-emerald-300">
                                    {{ __('M’inscrire à la formation') }} <flux:icon.arrow-right class="size-4" />
                                </a>
                            @elseif ($resultIsGraded && ! $attempt->passed && $attemptsRemaining > 0)
                                <button type="button" wire:click="retry" wire:loading.attr="disabled" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-zinc-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
                                    <flux:icon.arrow-path class="size-4" /> {{ __('Réessayer (:count)', ['count' => $attemptsRemaining]) }}
                                </button>
                            @endif
                        </div>
                    </section>
                @endif

                <div class="grid items-stretch gap-4 lg:grid-cols-[1.25fr_1fr]">
                    @if ($assessment->module)
                        <section class="rounded-2xl border border-emerald-950/10 bg-white/90 p-5 dark:border-emerald-50/10 dark:bg-[#12221e] sm:p-6" aria-labelledby="assessment-module-progress-title">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300"><flux:icon.lock-closed class="size-5" /></span>
                                <div><h2 id="assessment-module-progress-title" class="font-semibold text-[#0e1f1b] dark:text-white">{{ __('Étapes restantes dans ce module') }}</h2><p class="mt-0.5 text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ $moduleStepsCompleted }} étape{{ $moduleStepsCompleted > 1 ? 's' : '' }} validée{{ $moduleStepsCompleted > 1 ? 's' : '' }} sur 3</p></div>
                            </div>
                            <div class="my-4 h-1.5 overflow-hidden rounded-full bg-emerald-950/10 dark:bg-emerald-50/10"><div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-teal-400" style="width: {{ $moduleStepsCompleted / 3 * 100 }}%"></div></div>
                            <ol class="space-y-1">
                                <li class="relative flex gap-3 py-2">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $resultIsGraded && $attempt->passed ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300' }}"><flux:icon :name="$resultIsGraded && $attempt->passed ? 'check-circle' : 'clock'" class="size-5" /></span>
                                    <div class="min-w-0 flex-1"><h3 class="text-sm font-semibold text-[#0e1f1b] dark:text-white">{{ __('Évaluation :title', ['title' => $assessment->localized('title')]) }}</h3><p class="mt-1 text-xs text-[#5a6e67] dark:text-[#8da79f]">@if (! $resultIsGraded){{ __('Correction en attente.') }}@elseif ($attempt->passed){{ __('Réussie avec :score %.', ['score' => number_format($score, 2)]) }}@else{{ __('À reprendre avant de continuer.') }}@endif</p></div>
                                    <span class="h-fit rounded-full px-2.5 py-1 font-mono text-[10px] font-semibold {{ $resultIsGraded && $attempt->passed ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'bg-amber-100 text-amber-900 dark:bg-amber-400/10 dark:text-amber-300' }}">{{ ! $resultIsGraded ? 'En attente' : ($attempt->passed ? 'Validée' : 'À reprendre') }}</span>
                                </li>
                                <li class="relative flex gap-3 py-2">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $moduleRequirementsMet ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300' }}"><flux:icon :name="$moduleRequirementsMet ? 'check-circle' : 'clock'" class="size-5" /></span>
                                    <div class="min-w-0 flex-1"><h3 class="text-sm font-semibold text-[#0e1f1b] dark:text-white">{{ __('Prérequis du module') }}</h3><p class="mt-1 text-xs text-[#5a6e67] dark:text-[#8da79f]">@if ($this->moduleHasPendingRequiredProjects)Le formateur doit encore approuver les projets obligatoires.@elseif ($this->moduleHasUnpassedAssessments)D’autres évaluations actives doivent encore être réussies.@elseif ($moduleRequirementsMet)Les prérequis du module sont validés.@elseCette étape s’ouvrira après validation de l’évaluation.@endif</p></div>
                                    <span class="h-fit rounded-full px-2.5 py-1 font-mono text-[10px] font-semibold {{ $moduleRequirementsMet ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'bg-amber-100 text-amber-900 dark:bg-amber-400/10 dark:text-amber-300' }}">{{ $moduleRequirementsMet ? 'Validés' : 'En attente' }}</span>
                                </li>
                                <li class="flex gap-3 py-2">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $this->moduleProgressCompleted ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'bg-emerald-950/5 text-[#5a6e67] dark:bg-emerald-50/5 dark:text-[#8da79f]' }}"><flux:icon :name="$this->moduleProgressCompleted ? 'check-circle' : 'lock-closed'" class="size-5" /></span>
                                    <div class="min-w-0 flex-1"><h3 class="text-sm font-semibold text-[#0e1f1b] dark:text-white">{{ __('Module suivant') }}</h3><p class="mt-1 text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ $this->moduleProgressCompleted ? 'Votre parcours peut continuer depuis la formation.' : 'S’ouvrira après validation des projets et évaluations requis.' }}</p></div>
                                    <span class="h-fit rounded-full px-2.5 py-1 font-mono text-[10px] font-semibold {{ $this->moduleProgressCompleted ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'bg-emerald-950/5 text-[#5a6e67] dark:bg-emerald-50/5 dark:text-[#8da79f]' }}">{{ $this->moduleProgressCompleted ? 'Disponible' : 'Verrouillé' }}</span>
                                </li>
                            </ol>
                        </section>
                    @endif

                    <section class="rounded-2xl border border-emerald-950/10 bg-white/90 p-5 dark:border-emerald-50/10 dark:bg-[#12221e] sm:p-6" aria-labelledby="assessment-feedback-title">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300"><flux:icon.chat-bubble-left-right class="size-5" /></span>
                            <h2 id="assessment-feedback-title" class="font-semibold text-[#0e1f1b] dark:text-white">{{ __('Retour du formateur') }}</h2>
                        </div>
                        @if (filled($attempt->feedback))
                            <p class="mt-4 whitespace-pre-line text-sm leading-6 text-[#5a6e67] dark:text-[#b1c2bb]">{{ $attempt->feedback }}</p>
                        @elseif (! $resultIsGraded)
                            <p class="mt-4 text-sm leading-6 text-[#5a6e67] dark:text-[#8da79f]">{{ __('Le formateur pourra ajouter son retour ici une fois la correction terminée.') }}</p>
                        @else
                            <div class="grid justify-items-center gap-3 py-5 text-center"><span class="grid size-14 place-items-center rounded-full bg-emerald-950/5 text-[#5a6e67] dark:bg-emerald-50/5 dark:text-[#8da79f]"><flux:icon.chat-bubble-left-right class="size-6" /></span><p class="text-sm text-[#5a6e67] dark:text-[#8da79f]">{{ __('Aucun commentaire complémentaire n’a été ajouté.') }}</p></div>
                        @endif
                    </section>
                </div>

                @if ($attempt->answers->isNotEmpty())
                    <section class="rounded-2xl border border-emerald-950/10 bg-white/90 p-5 dark:border-emerald-50/10 dark:bg-[#12221e] sm:p-6" aria-labelledby="assessment-answer-results-heading">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3"><span class="grid size-10 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300"><flux:icon.list-bullet class="size-5" /></span><div><h2 id="assessment-answer-results-heading" class="font-semibold text-[#0e1f1b] dark:text-white">{{ __('Détail des réponses') }}</h2><p class="mt-0.5 text-xs text-[#5a6e67] dark:text-[#8da79f]">{{ __('Points obtenus pour chaque question') }}</p></div></div>
                            <span class="rounded-full bg-emerald-950/5 px-3 py-1.5 font-mono text-[11px] font-semibold text-[#5a6e67] dark:bg-emerald-50/5 dark:text-[#b1c2bb]">{{ $attempt->answers->count() }} réponses</span>
                        </div>
                        <div class="space-y-2.5">
                            @foreach ($attempt->answers as $answer)
                                @php
                                    $answerQuestion = $answer->question;
                                    $submittedAnswer = $answer->answer_text;
                                    $answerId = (string) $answer->getKey();

                                    if ($answerQuestion && in_array($answerQuestion->type, ['multiple_choice', 'qcm'], true)) {
                                        $submittedAnswer = $answerQuestion->options->firstWhere('id', (string) $answer->answer_text)?->option_text ?? $answer->answer_text;
                                    } elseif ($answerQuestion && in_array($answerQuestion->type, ['code_editor', 'code'], true)) {
                                        $submittedAnswer = $attempt->codeSubmissions->firstWhere('id', (string) $answer->file_path)?->source_code ?? 'Votre code a été envoyé.';
                                    }

                                    $answerStatus = match ($answer->is_correct) {
                                        true => 'Correcte',
                                        false => 'À revoir',
                                        default => 'En attente de correction',
                                    };
                                    $answerStatusClasses = match ($answer->is_correct) {
                                        true => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300',
                                        false => 'bg-amber-100 text-amber-900 dark:bg-amber-400/10 dark:text-amber-300',
                                        default => 'bg-emerald-950/5 text-[#5a6e67] dark:bg-emerald-50/5 dark:text-[#b1c2bb]',
                                    };
                                @endphp
                                <article wire:key="assessment-answer-{{ $answerId }}" x-data="{ isOpen: false }" class="overflow-hidden rounded-xl border border-emerald-950/10 bg-white/90 transition-colors duration-150 dark:border-emerald-50/10 dark:bg-[#0b1713]">
                                    <button id="assessment-answer-toggle-{{ $answerId }}" type="button" x-on:click="isOpen = ! isOpen" x-bind:aria-expanded="isOpen.toString()" aria-controls="assessment-answer-detail-{{ $answerId }}" class="flex w-full items-center gap-3 px-4 py-3.5 text-left hover:bg-emerald-50/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600/60 dark:hover:bg-white/[0.03] dark:focus-visible:ring-emerald-300/50 sm:px-5">
                                        <div class="min-w-0 flex-1"><span class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5a6e67] dark:text-[#8da79f]">Question {{ $loop->iteration }}</span><h3 class="mt-0.5 text-sm font-semibold leading-5 text-[#0e1f1b] dark:text-white">{{ $answerQuestion?->question_text }}</h3></div>
                                        <span class="hidden rounded-full px-2.5 py-1 font-mono text-[10px] font-semibold sm:inline-flex {{ $answerStatusClasses }}">{{ $answerStatus }}</span>
                                        <span class="shrink-0 text-right"><strong class="block text-sm tabular-nums text-[#0e1f1b] dark:text-white">{{ number_format((float) ($answer->points_awarded ?? 0), 2, ',', ' ') }} / {{ number_format((float) ($answerQuestion?->points ?? 0), 2, ',', ' ') }}</strong><span class="text-[10px] text-[#5a6e67] dark:text-[#8da79f]">{{ __('points') }}</span></span>
                                        <flux:icon.chevron-down x-bind:class="isOpen ? 'rotate-180 text-emerald-700 dark:text-emerald-300' : ''" class="size-4 shrink-0 text-[#5a6e67] transition-transform duration-150 motion-reduce:transition-none dark:text-[#8da79f]" />
                                    </button>
                                    <div id="assessment-answer-detail-{{ $answerId }}" x-cloak x-show="isOpen" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="-translate-y-1 opacity-0" role="region" aria-labelledby="assessment-answer-toggle-{{ $answerId }}">
                                        <div class="grid gap-3 border-t border-dashed border-emerald-950/10 px-4 py-4 dark:border-emerald-50/10 sm:px-5">
                                            <span class="w-fit rounded-full px-2.5 py-1 font-mono text-[10px] font-semibold sm:hidden {{ $answerStatusClasses }}">{{ $answerStatus }}</span>
                                            <div class="rounded-lg border border-emerald-950/10 bg-[#f2f6fa]/80 p-3.5 dark:border-emerald-50/10 dark:bg-[#06100e]/70"><p class="mb-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#5a6e67] dark:text-[#8da79f]">{{ __('Votre réponse') }}</p>@if (in_array($answerQuestion?->type, ['code_editor', 'code'], true))<pre class="overflow-x-auto whitespace-pre-wrap break-words text-xs leading-5 text-[#30443d] dark:text-[#c5d5ce]"><code>{{ $submittedAnswer }}</code></pre>@else<p class="whitespace-pre-wrap break-words text-sm leading-6 text-[#30443d] dark:text-[#c5d5ce]">{{ filled($submittedAnswer) ? $submittedAnswer : 'Aucune réponse enregistrée.' }}</p>@endif</div>
                                            <p class="flex items-start gap-2 text-xs leading-5 text-[#5a6e67] dark:text-[#8da79f]">
                                                @if ($answer->is_correct === true)<flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />Réponse conforme à la correction attendue.@elseif ($answer->is_correct === false)<flux:icon.exclamation-circle class="mt-0.5 size-4 shrink-0 text-amber-700 dark:text-amber-300" />Cette réponse ne correspond pas à la correction attendue.@else<flux:icon.clock class="mt-0.5 size-4 shrink-0" />Votre réponse attend une correction manuelle.@endif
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
                        <a href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-emerald-700 to-emerald-500 px-4 py-2.5 text-sm font-semibold text-white dark:from-emerald-400 dark:to-teal-300 dark:text-[#06100e]"><flux:icon.arrow-left class="size-4" />{{ $assessment->type === 'admission' && $formation->requires_admission_test && $formation->admission_assessment_id === $assessment->getKey() && $attempt->passed ? 'Poursuivre vers l’inscription' : 'Retour à la formation' }}</a>
                    @endif
                    @if ($attempt->status === 'graded' && ! $attempt->passed && $attemptsRemaining > 0)
                        <button type="button" wire:click="retry" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-emerald-950/10 bg-white px-4 py-2.5 text-sm font-semibold text-[#0e1f1b] hover:border-emerald-600/40 disabled:opacity-60 dark:border-emerald-50/10 dark:bg-[#12221e] dark:text-white dark:hover:border-emerald-300/40"><flux:icon.arrow-path class="size-4" /> {{ __('Recommencer (:count restante)', ['count' => $attemptsRemaining]) }}</button>
                    @endif
                    <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-emerald-950/10 bg-white px-4 py-2.5 text-sm font-semibold text-[#0e1f1b] hover:bg-white dark:border-emerald-50/10 dark:bg-[#12221e] dark:text-white dark:hover:bg-[#12221e]"><flux:icon.squares-2x2 class="size-4" /> {{ __('Tableau de bord') }}</a>
                    <button type="button" x-data x-on:click="window.print()" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-emerald-950/10 bg-white px-4 py-2.5 text-sm font-semibold text-[#0e1f1b] hover:bg-white dark:border-emerald-50/10 dark:bg-[#12221e] dark:text-white dark:hover:bg-[#12221e]"><flux:icon.printer class="size-4" /> {{ __('Imprimer / PDF') }}</button>
                </div>
            </div>
        </div>
    </div>
@else
@php
    $question = $assessment->questions->get($currentQuestionIndex);
    $assessmentTypeLabel = match ($assessment->type) {
        'exam' => 'Examen final',
        'admission' => 'Test d’admission',
        default => 'Évaluation de module',
    };
    $totalQuestions = $assessment->questions->count();
@endphp
    <div class="relative isolate min-h-dvh overflow-hidden bg-[#f3f8f5] px-4 py-7 text-zinc-900 dark:bg-[#07110d] dark:text-zinc-100 sm:px-6 lg:px-8 lg:py-10">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_6%_0%,rgba(16,185,129,0.08),transparent_34%),radial-gradient(ellipse_at_100%_28%,rgba(52,120,86,0.06),transparent_32%)] dark:bg-[radial-gradient(ellipse_at_6%_0%,rgba(16,185,129,0.08),transparent_34%),radial-gradient(ellipse_at_100%_28%,rgba(52,120,86,0.08),transparent_32%)]"></div>
    <div class="mx-auto w-full max-w-7xl">
        <nav class="mb-6 flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="{{ __('Fil d’Ariane') }}">
            <div class="flex flex-wrap items-center gap-2 text-zinc-500 dark:text-zinc-400">
                @if ($formation)
                    <a href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="font-medium text-emerald-800 hover:text-emerald-700 dark:text-emerald-300">{{ $formation->localized('title') }}</a>
                    <flux:icon.chevron-right class="size-4" />
                @endif
                <span aria-current="page" class="font-medium text-zinc-800 dark:text-zinc-200">{{ $assessmentTypeLabel }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-emerald-950/10 bg-white/90 px-3 py-2 text-xs font-semibold text-zinc-600 dark:border-emerald-50/10 dark:bg-[#0b1713] dark:text-zinc-300">Tentative {{ $attemptNumber }} sur {{ $attemptsLimit }}</span>
                @if ($remainingSeconds !== null)
                    <span x-data="{ seconds: {{ (int) $remainingSeconds }}, submitted: false, formatTime() { return String(Math.floor(this.seconds / 60)).padStart(2, '0') + ':' + String(this.seconds % 60).padStart(2, '0') } }" x-init="const timer = setInterval(() => { if (seconds > 0) seconds--; if (seconds === 0 && !submitted) { submitted = true; clearInterval(timer); $wire.submit(); } }, 1000)" class="inline-flex items-center gap-2 rounded-full border px-3 py-2 font-mono text-xs font-semibold tabular-nums" :class="seconds <= 300 ? 'border-amber-500/50 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200' : 'border-emerald-950/10 bg-white/90 text-zinc-600 dark:border-emerald-50/10 dark:bg-[#0b1713] dark:text-zinc-300'" role="timer" aria-label="{{ __('Temps restant') }}">
                        <flux:icon.clock class="size-4" /> <span x-text="formatTime()"></span>
                    </span>
                @endif
                <a href="{{ $isAdmissionAssessment && $formation ? route('formations.show', $formation->slug) : ($formation ? route('formations.learn', $formation) : route('dashboard')) }}" wire:navigate class="inline-flex items-center gap-2 font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white">
                    <flux:icon.arrow-left class="size-4" /> {{ $isAdmissionAssessment ? __('Retour à la formation') : __('Quitter l’évaluation') }}
                </a>
            </div>
        </nav>

        @if ($isAdmissionAssessment)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-700/20 bg-emerald-50/85 px-5 py-3.5 text-xs text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-950/35 dark:text-emerald-100">
                <div class="flex items-center gap-2.5">
                    <flux:icon.academic-cap class="size-5 shrink-0 text-emerald-700 dark:text-emerald-300" />
                    <p class="leading-5">
                        <strong class="font-semibold">{{ __('Test d’admission préalable :') }}</strong>
                        {{ __('Atteignez au moins :score % sur :limit tentative(s) pour débloquer votre inscription à « :formation ».', [
                            'score' => number_format((float) $assessment->passing_score, 0),
                            'limit' => $attemptsLimit,
                            'formation' => $formation?->localized('title') ?? $assessment->localized('title'),
                        ]) }}
                    </p>
                </div>
                <span class="rounded-full bg-white/85 px-3 py-1 font-mono text-[11px] font-semibold text-emerald-800 dark:bg-zinc-900/80 dark:text-emerald-300">
                    {{ __('Seuil :') }} {{ number_format((float) $assessment->passing_score, 0) }} %
                </span>
            </div>
        @endif

        <header class="relative isolate overflow-hidden rounded-2xl border border-[#dce9e1] bg-gradient-to-br from-white via-[#f1f8f3] to-[#eaf4ee] dark:border-emerald-950 dark:from-[#0d1a13] dark:via-[#0c2017] dark:to-[#08130e]">
            <div class="pointer-events-none absolute -right-24 -top-36 -z-10 size-[28rem] rounded-full border-[4rem] border-emerald-600/[0.06] dark:border-emerald-300/[0.05]" aria-hidden="true"></div>
            <div class="grid gap-7 p-6 sm:p-8 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-end lg:p-9">
                <div class="max-w-3xl">
                    <p class="inline-flex items-center gap-2 rounded-full border border-emerald-700/15 bg-white px-3.5 py-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-900 dark:bg-zinc-900/70 dark:text-emerald-200">
                        <flux:icon.clipboard-document-check class="size-4" /> {{ $assessmentTypeLabel }}
                    </p>
                    <h1 class="mt-4 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ $assessment->localized('title') }}</h1>
                    @if (filled($assessment->localized('description')))
                        <div class="prose prose-sm mt-2 max-w-2xl break-words leading-6 text-zinc-600 prose-a:font-semibold prose-a:text-emerald-700 prose-a:underline dark:prose-invert dark:text-zinc-300 dark:prose-a:text-emerald-300">
                            {!! str($assessment->localized('description'))->sanitizeHtml() !!}
                        </div>
                    @endif
                    <div class="mt-5 flex flex-wrap gap-2 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#dce9e1] bg-white/90 px-3.5 py-2 dark:border-zinc-700 dark:bg-zinc-900/70"><flux:icon.question-mark-circle class="size-4 text-emerald-700 dark:text-emerald-300" /> {{ $totalQuestions }} questions</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#dce9e1] bg-white/90 px-3.5 py-2 dark:border-zinc-700 dark:bg-zinc-900/70"><flux:icon.star class="size-4 text-amber-600 dark:text-amber-300" /> {{ $assessment->questions->sum('points') }} points</span>
                        @if ($assessment->duration_minutes)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#dce9e1] bg-white/90 px-3.5 py-2 dark:border-zinc-700 dark:bg-zinc-900/70"><flux:icon.clock class="size-4 text-emerald-700 dark:text-emerald-300" /> Environ {{ $assessment->duration_minutes }} min</span>
                        @endif
                    </div>
                </div>
                <div class="rounded-xl border border-white/90 bg-white/90 p-5 dark:border-zinc-700 dark:bg-zinc-900/70">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="font-semibold text-zinc-800 dark:text-zinc-100">{{ __('Votre progression') }}</span>
                        <span class="tabular-nums text-zinc-600 dark:text-zinc-300">{{ $this->answeredQuestions }}/{{ $totalQuestions }}</span>
                    </div>
                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-[#e9f0eb] dark:bg-zinc-700" role="progressbar" aria-label="{{ __('Questions auxquelles vous avez répondu') }}" aria-valuemin="0" aria-valuemax="{{ $totalQuestions }}" aria-valuenow="{{ $this->answeredQuestions }}">
                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-700 to-emerald-500 dark:from-emerald-500 dark:to-emerald-300" style="width: {{ $this->progressPercentage }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ $this->progressPercentage }} % des réponses complétées</p>
                </div>
            </div>
        </header>

        <div class="mt-7 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <form wire:submit="submit" class="min-w-0 space-y-5">
                @if ($question)
                    @php
                        $questionTypeLabel = match ($question->type) {
                            'multiple_choice', 'qcm' => 'Choix multiple',
                            'text' => 'Réponse rédigée',
                            'code', 'code_editor' => 'Exercice de code',
                            default => 'Question',
                        };
                        $isQuestionFlagged = in_array((string) $question->getKey(), $flaggedQuestions, true);
                    @endphp
                    <section wire:key="assessment-question-{{ $question->id }}" class="overflow-hidden rounded-2xl border border-[#dfeae3] bg-white dark:border-zinc-800 dark:bg-[#0b1711]" aria-labelledby="question-{{ $question->id }}">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e5eee8] bg-[#f8fbf9] px-5 py-4 dark:border-zinc-800 dark:bg-zinc-950/40 sm:px-7">
                            <div class="flex items-center gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-emerald-700/10 bg-[#e4f2e9] text-sm font-bold text-emerald-900 dark:border-emerald-500/20 dark:bg-emerald-950/70 dark:text-emerald-200">{{ str_pad((string) ($currentQuestionIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-zinc-500 dark:text-zinc-400">Question {{ $currentQuestionIndex + 1 }} sur {{ $totalQuestions }}</p>
                                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $questionTypeLabel }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full border border-[#dce9e1] bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">{{ $question->points }} point{{ $question->points === 1 ? '' : 's' }}</span>
                                <button type="button" wire:click="toggleQuestionFlag('{{ $question->id }}')" wire:loading.attr="disabled" wire:target="toggleQuestionFlag" aria-pressed="{{ $isQuestionFlagged ? 'true' : 'false' }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold {{ $isQuestionFlagged ? 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200' : 'border-zinc-200 bg-white text-zinc-600 hover:border-amber-300 hover:text-amber-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:text-amber-200' }}">
                                    <flux:icon.flag class="size-4" /> {{ $isQuestionFlagged ? 'À revoir' : 'Marquer à revoir' }}
                                </button>
                            </div>
                        </div>

                        <div class="p-5 sm:p-7">
                            <h2 id="question-{{ $question->id }}" class="max-w-3xl text-xl font-semibold leading-8 text-zinc-950 dark:text-white sm:text-2xl">{{ $question->localized('question_text') }}</h2>

                            @if (in_array($question->type, ['multiple_choice', 'qcm'], true))
                                <flux:radio.group wire:model.live="answers.{{ $question->id }}" label="{{ __('Sélectionnez la meilleure réponse.') }}" variant="cards" class="mt-6 flex-col">
                                    @foreach ($question->options as $option)
                                        <flux:radio wire:key="assessment-option-{{ $option->id }}" :value="$option->id" :label="$option->localized('option_text')" />
                                    @endforeach
                                </flux:radio.group>
                                @if (isset($instantFeedback[$question->id]))
                                    <div class="mt-4 flex items-start gap-3 rounded-lg border p-4 text-sm {{ $instantFeedback[$question->id]['is_correct'] ? 'border-emerald-200 bg-emerald-50 text-emerald-950 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-100' : 'border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-100' }}" role="status" aria-live="polite">
                                        <flux:icon :name="$instantFeedback[$question->id]['is_correct'] ? 'check-circle' : 'light-bulb'" class="mt-0.5 size-5 shrink-0" />
                                        <div><p class="font-semibold">{{ $instantFeedback[$question->id]['is_correct'] ? 'Bonne réponse' : 'Gardez ce point en tête' }}</p>@unless ($instantFeedback[$question->id]['is_correct'])<p class="mt-1">Réponse attendue : {{ $instantFeedback[$question->id]['correct_answer'] }}</p>@endunless</div>
                                    </div>
                                @endif
                            @elseif ($question->type === 'text')
                                <label class="mt-6 block">
                                    <span class="mb-2 block text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Votre réponse') }}</span>
                                    <textarea wire:model.live.debounce.500ms="answers.{{ $question->id }}" rows="6" maxlength="20000" class="block w-full rounded-xl border border-[#dfeae3] bg-[#f8fbf9] px-4 py-3.5 text-sm leading-6 text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-600 focus:outline-none focus:ring-4 focus:ring-emerald-600/10 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white" placeholder="{{ __('Présentez votre raisonnement et les éléments importants…') }}"></textarea>
                                    <span class="mt-2 block text-xs text-zinc-500 dark:text-zinc-400">{{ __('Votre réponse sera transmise au formateur pour correction.') }}</span>
                                </label>
                            @elseif (in_array($question->type, ['code_editor', 'code'], true))
                                <div class="mt-6 overflow-hidden rounded-xl border border-[#dfeae3] dark:border-zinc-700" x-data="codeEditor({{ $question->id }}, @js($this->answers[$question->id] ?? ''))" x-init="init()">
                                    <div wire:ignore x-show="editorLoaded" class="min-h-[300px] w-full"><div id="editor_container_{{ $question->id }}" class="min-h-[300px] w-full"></div></div>
                                    <div x-show="!editorLoaded" class="min-h-[300px] w-full bg-zinc-50 p-4 dark:bg-zinc-900">
                                        <label class="sr-only" for="code_fallback_{{ $question->id }}">{{ __('Éditeur de code de secours') }}</label>
                                        <textarea id="code_fallback_{{ $question->id }}" wire:model.live.debounce.500ms="answers.{{ $question->id }}" rows="10" class="min-h-[300px] w-full resize-y rounded-lg border border-zinc-200 bg-white p-4 font-mono text-sm text-zinc-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white" placeholder="{{ __('Écrivez votre solution ici…') }}"></textarea>
                                        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ __('L’éditeur se charge. Vous pouvez utiliser cette zone si nécessaire.') }}</p>
                                    </div>
                                </div>
                            @endif
                            @error('answers.' . $question->id)
                                <p class="mt-3 text-sm font-medium text-red-700 dark:text-red-400" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </section>

                    <div class="flex flex-col gap-4 rounded-xl border border-[#dfeae3] bg-white/90 p-4 dark:border-zinc-800 dark:bg-[#0b1711] sm:flex-row sm:items-center sm:justify-between sm:p-5">
                        <p class="max-w-xl text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                            @if ($assessment->type === 'exam')
                                L’examen est corrigé après l’envoi. Les réponses libres et le code peuvent nécessiter une correction du formateur.
                            @else
                                Les réponses à choix sont corrigées à la sélection. Les réponses libres et le code peuvent nécessiter une correction du formateur.
                            @endif
                        </p>
                        <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                            @if ($currentQuestionIndex > 0)
                                <button type="button" wire:click="previousQuestion" wire:loading.attr="disabled" wire:target="previousQuestion, answers.{{ $question->id }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[#dce9e1] bg-white px-4 py-2 text-sm font-semibold text-zinc-700 hover:border-emerald-500/50 hover:bg-[#f5faf6] disabled:cursor-wait disabled:opacity-60 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">
                                    <flux:icon.arrow-left class="size-4" /> {{ __('Précédente') }}
                                </button>
                            @endif
                            @if ($currentQuestionIndex + 1 < $totalQuestions)
                                <button type="button" wire:click="nextQuestion" wire:loading.attr="disabled" wire:target="nextQuestion, answers.{{ $question->id }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    <span wire:loading.remove wire:target="nextQuestion, answers.{{ $question->id }}">{{ __('Question suivante') }}</span>
                                    <span wire:loading wire:target="nextQuestion, answers.{{ $question->id }}">{{ __('Vérification…') }}</span>
                                    <flux:icon.arrow-right class="size-4" />
                                </button>
                            @else
                                <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    <span wire:loading.remove wire:target="submit">{{ __('Soumettre l’évaluation') }}</span>
                                    <span wire:loading wire:target="submit">{{ __('Envoi en cours…') }}</span>
                                    <flux:icon.paper-airplane class="size-4" />
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            </form>

            <aside class="space-y-4 xl:sticky xl:top-6" aria-label="{{ __('Repères de l’évaluation') }}">
                <section class="overflow-hidden rounded-xl border border-[#dfeae3] bg-white/95 dark:border-zinc-800 dark:bg-[#0b1711]" aria-labelledby="question-plan-title">
                    <div class="border-b border-[#e5eee8] bg-[#f8fbf9] px-5 py-4 dark:border-zinc-800 dark:bg-zinc-950/40">
                        <div class="flex items-start justify-between gap-3"><div><h2 id="question-plan-title" class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Plan de l’évaluation') }}</h2><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Naviguez entre les questions.') }}</p></div><span class="rounded-lg bg-zinc-100 px-2 py-1 text-xs font-semibold tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $this->answeredQuestions }}/{{ $totalQuestions }}</span></div>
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
                                        ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-zinc-950'
                                        : ($navigationIsFlagged
                                            ? 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200'
                                            : ($navigationIsAnswered
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200'
                                                : 'border-zinc-200 bg-white text-zinc-600 hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300'));
                                @endphp
                                <button type="button" wire:key="assessment-question-nav-{{ $navigationQuestionId }}" wire:click="goToQuestion({{ $index }})" wire:loading.attr="disabled" wire:target="goToQuestion" aria-label="Aller à la question {{ $index + 1 }}{{ $navigationIsAnswered ? ', répondue' : ', sans réponse' }}{{ $navigationIsFlagged ? ', à revoir' : '' }}" aria-current="{{ $navigationIsCurrent ? 'step' : 'false' }}" class="relative grid size-10 place-items-center rounded-lg border text-sm font-semibold {{ $navigationClasses }}">
                                    {{ $index + 1 }}
                                    @if ($navigationIsFlagged && ! $navigationIsCurrent)<flux:icon.flag class="absolute -right-1 -top-1 size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" />@endif
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4 grid gap-2 border-t border-zinc-100 pt-4 text-xs text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
                            <p class="flex items-center gap-2"><flux:icon.play-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Question actuelle') }}</p>
                            <p class="flex items-center gap-2"><flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Réponse saisie') }}</p>
                            <p class="flex items-center gap-2"><flux:icon.flag class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" />{{ __('À revoir') }}</p>
                        </div>
                    </nav>
                </section>

                <section class="rounded-xl border border-[#dfeae3] bg-white/95 p-5 dark:border-zinc-800 dark:bg-[#0b1711]" aria-labelledby="assessment-criteria-title">
                    <h2 id="assessment-criteria-title" class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Critères et repères') }}</h2>
                    <dl class="mt-3 divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                        <div class="flex items-center justify-between gap-3 py-3"><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Seuil de réussite') }}</dt><dd class="font-semibold tabular-nums text-zinc-900 dark:text-white">{{ number_format((float) $assessment->passing_score, 0) }} %</dd></div>
                        <div class="flex items-center justify-between gap-3 py-3"><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Questions répondues') }}</dt><dd class="font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $this->answeredQuestions }} sur {{ $totalQuestions }}</dd></div>
                        @if ($this->flaggedQuestionCount > 0)
                            <div class="flex items-center justify-between gap-3 py-3"><dt class="text-zinc-500 dark:text-zinc-400">{{ __('À revoir') }}</dt><dd class="font-semibold tabular-nums text-amber-800 dark:text-amber-200">{{ $this->flaggedQuestionCount }}</dd></div>
                        @endif
                    </dl>
                    <div class="mt-3 rounded-xl border border-[#e1ece4] bg-[#f3f8f4] p-3.5 text-xs leading-5 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-950/60 dark:text-zinc-300">
                        <p class="flex items-center gap-2 font-semibold"><flux:icon.information-circle class="size-4 shrink-0" /> {{ __('Avant l’envoi') }}</p>
                        <p class="mt-1">{{ __('Vérifiez vos réponses dans le plan. Toute question sans réponse devra être complétée avant la soumission.') }}</p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</div>
@endif
</div>
