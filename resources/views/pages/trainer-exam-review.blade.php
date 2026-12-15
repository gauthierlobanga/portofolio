<?php

use App\Actions\Formations\AutoGradeAssessmentAttempt;
use App\Models\User;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Détail et correction de l’examen')] #[Layout('layouts::app.sidebar')] class extends Component {
    #[Locked]
    public string $attemptId = '';

    public string $feedback = '';

    /** @var array<string, array{points: float|string, is_correct: bool|null}> */
    public array $grades = [];

    public function mount(UserAssessmentAttempt $attempt): void
    {
        $user = Auth::user();
        $attempt->loadMissing(['assessment.formation', 'assessment.questions.options', 'user.media', 'answers', 'codeSubmissions']);
        $this->authorizeAttempt($user, $attempt);

        $this->attemptId = (string) $attempt->getKey();
        $this->feedback = (string) ($attempt->feedback ?? '');
        $this->syncGradesFromAttempt($attempt);
    }

    public function runAutoGrade(): void
    {
        $attempt = $this->loadAuthorizedAttempt();
        $updated = app(AutoGradeAssessmentAttempt::class)->execute($attempt);
        $this->syncGradesFromAttempt($updated);

        Flux::toast(heading: __('Auto-correction recalculée'), text: __('Score automatique actualisé à :score %.', ['score' => number_format((float) ($updated->score ?? 0), 1, ',', ' ')]), variant: 'success');
    }

    public function saveReview(): void
    {
        $attempt = $this->loadAuthorizedAttempt();
        $attempt->loadMissing(['assessment.questions', 'answers']);

        $validated = $this->validate([
            'feedback' => ['nullable', 'string', 'max:4000'],
            'grades' => ['array'],
        ]);

        foreach ($attempt->assessment->questions as $question) {
            $answer = $attempt->answers->firstWhere('assessment_question_id', $question->getKey());
            if (!$answer) {
                $answer = UserAssessmentAnswer::query()->create([
                    'user_assessment_attempt_id' => $attempt->getKey(),
                    'assessment_question_id' => $question->getKey(),
                    'answer_text' => null,
                ]);
            }

            $input = $this->grades[$question->getKey()] ?? ['points' => 0, 'is_correct' => false];
            $maxPoints = (float) $question->points;
            $points = max(0.0, min($maxPoints, (float) ($input['points'] ?? 0)));
            $isCorrect = $input['is_correct'];
            if ($isCorrect === null) {
                $isCorrect = $maxPoints > 0 ? $points >= $maxPoints * 0.5 : $points > 0;
            }

            $answer->update([
                'points_awarded' => $points,
                'is_correct' => (bool) $isCorrect,
            ]);
        }

        $attempt->update([
            'feedback' => filled($validated['feedback'] ?? null) ? trim($validated['feedback']) : null,
            'status' => 'completed',
        ]);

        $attempt->recalculateScore();
        $attempt->refresh();

        Flux::toast(heading: __('Copie finalisée et notée'), text: __('Note finale : :score %. L’apprenant a été notifié.', ['score' => number_format((float) ($attempt->score ?? 0), 1, ',', ' ')]), variant: 'success');
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $attempt = $this->loadAuthorizedAttempt();
        $attempt->loadMissing(['assessment.formation', 'assessment.questions.options', 'user.media', 'answers', 'codeSubmissions']);

        return [
            'attempt' => $attempt,
        ];
    }

    private function syncGradesFromAttempt(UserAssessmentAttempt $attempt): void
    {
        $answers = $attempt->answers->keyBy('assessment_question_id');
        $grades = [];

        foreach ($attempt->assessment->questions as $question) {
            $answer = $answers->get($question->getKey());
            $grades[$question->getKey()] = [
                'points' => (float) ($answer?->points_awarded ?? 0),
                'is_correct' => $answer?->is_correct,
            ];
        }

        $this->grades = $grades;
    }

    private function loadAuthorizedAttempt(): UserAssessmentAttempt
    {
        $user = Auth::user();
        $attempt = UserAssessmentAttempt::query()
            ->with(['assessment.formation'])
            ->findOrFail($this->attemptId);

        $this->authorizeAttempt($user, $attempt);

        return $attempt;
    }

    private function authorizeAttempt(?User $user, UserAssessmentAttempt $attempt): void
    {
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $isAdmin = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $isOwner = (string) $attempt->assessment?->formation?->user_id === (string) $user->getKey();

        abort_unless($isAdmin || $isOwner, 403);
    }
};
?>

<flux:main data-no-global-animations
    class="gaudev-shared-design min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full max-w-6xl space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]"
            aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('dashboard') }}" wire:navigate
                class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Espace formateur') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <a href="{{ route('trainer.exams') }}" wire:navigate
                class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Examens finaux') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page" class="text-[#0b1a16] dark:text-[#e8f2ef]">{{ $attempt->user?->name }}</span>
        </nav>

        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:flex-row sm:items-center sm:p-6">
            <div class="flex items-center gap-4">
                <x-user-avatar :user="$attempt->user" size="size-14" shape="rounded-2xl" />
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-semibold sm:text-2xl">{{ $attempt->assessment?->title }}</h1>
                        <flux:badge size="sm"
                            color="{{ $attempt->status === 'graded' ? ($attempt->passed ? 'emerald' : 'rose') : 'amber' }}">
                            {{ $attempt->status === 'graded' ? ($attempt->passed ? __('Réussi') : __('Non validé')) : __('À finaliser') }}
                        </flux:badge>
                    </div>
                    <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">
                        {{ $attempt->user?->name }} · {{ $attempt->assessment?->formation?->title }} ·
                        {{ __('Seuil :') }} {{ number_format((float) $attempt->assessment?->passing_score, 0) }} %
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div
                    class="rounded-xl border border-[#cfe3dc] bg-[#f4faf8] px-4 py-2 text-center dark:border-[#1a332c] dark:bg-[#09120f]">
                    <p class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Score actuel') }}</p>
                    <p class="text-xl font-bold tabular-nums">
                        {{ $attempt->score !== null ? number_format((float) $attempt->score, 1, ',', ' ') . ' %' : '—' }}
                    </p>
                </div>
                <flux:button type="button" variant="outline" icon="sparkles" wire:click="runAutoGrade">
                    {{ __('Recalculer auto-correction') }}
                </flux:button>
            </div>
        </header>

        <section class="grid gap-3 sm:grid-cols-3" aria-label="{{ __('Repères de correction') }}">
            <article
                class="rounded-xl border border-[#cfe3dc] bg-white px-4 py-3 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Questions de l’examen') }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums">{{ $attempt->assessment->questions->count() }}</p>
            </article>
            <article
                class="rounded-xl border border-[#cfe3dc] bg-white px-4 py-3 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Barème total') }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums">
                    {{ number_format((float) $attempt->assessment->questions->sum('points'), 1, ',', ' ') }} <span
                        class="text-sm font-semibold">{{ __('points') }}</span></p>
            </article>
            <article
                class="flex items-center gap-3 rounded-xl border border-emerald-700/20 bg-emerald-50/70 px-4 py-3 dark:border-emerald-400/20 dark:bg-emerald-950/20">
                <flux:icon.shield-check class="size-5 shrink-0 text-emerald-700 dark:text-emerald-400"
                    aria-hidden="true" />
                <p class="text-xs leading-5 text-[#345448] dark:text-[#c5d9d0]">
                    {{ __('Vérifiez les réponses libres et le barème avant de publier le résultat final.') }}</p>
            </article>
        </section>

        <form wire:submit="saveReview" class="space-y-4">
            @foreach ($attempt->assessment->questions as $question)
                @php
                    $answer = $attempt->answers->firstWhere('assessment_question_id', $question->getKey());
                    $selectedOption =
                        $question->type === 'multiple_choice'
                            ? $question->options->firstWhere('id', $answer?->answer_text)
                            : null;
                    $correctOption =
                        $question->type === 'multiple_choice'
                            ? $question->options->firstWhere('is_correct', true)
                            : null;
                    $codeSub =
                        $question->type === 'code_editor'
                            ? $attempt->codeSubmissions->firstWhere('assessment_question_id', $question->getKey())
                            : null;
                @endphp
                <article wire:key="exam-q-{{ $question->getKey() }}"
                    class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <span class="font-mono text-xs uppercase text-emerald-700 dark:text-emerald-400">
                                {{ __('Question :num', ['num' => $loop->iteration]) }} · {{ $question->type }} ·
                                {{ $question->points }} pt(s)
                            </span>
                            <h2 class="text-base font-semibold">{{ $question->localized('question_text') }}</h2>
                        </div>

                        @if ($answer?->is_correct === true)
                            <flux:badge color="emerald" icon="check-circle">{{ __('Correcte (auto/validée)') }}
                            </flux:badge>
                        @elseif ($answer?->is_correct === false)
                            <flux:badge color="rose" icon="x-circle">{{ __('Incorrecte') }}</flux:badge>
                        @else
                            <flux:badge color="amber" icon="clock">{{ __('Revue manuelle requise') }}</flux:badge>
                        @endif
                    </div>

                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        <div
                            class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3.5 text-sm dark:border-zinc-800 dark:bg-zinc-900/50">
                            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                {{ __('Réponse de l’apprenant') }}</p>
                            @if ($selectedOption)
                                <p class="mt-1.5 font-medium">{{ $selectedOption->option_text }}</p>
                            @elseif (filled($answer?->answer_text))
                                <p class="mt-1.5 whitespace-pre-line font-mono text-xs leading-6">
                                    {{ $answer->answer_text }}</p>
                            @else
                                <p class="mt-1.5 italic text-zinc-400">{{ __('Aucune réponse soumise') }}</p>
                            @endif

                            @if ($codeSub)
                                <p class="mt-2 text-xs text-zinc-500">Sortie Judge0 :
                                    <code>{{ $codeSub->run_output ?: '—' }}</code></p>
                            @endif
                        </div>

                        <div
                            class="rounded-xl border border-emerald-500/20 bg-emerald-50/40 p-3.5 text-sm dark:bg-emerald-950/15">
                            <p
                                class="text-xs font-semibold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                {{ __('Référence & barème') }}</p>
                            @if ($correctOption)
                                <p class="mt-1.5 font-medium text-emerald-900 dark:text-emerald-200">
                                    {{ __('Bonne option :') }} {{ $correctOption->option_text }}</p>
                            @elseif (filled($question->accepted_answers))
                                <p class="mt-1.5 whitespace-pre-line text-xs">{{ $question->accepted_answers }}</p>
                            @elseif (filled($question->expected_output))
                                <p class="mt-1.5 font-mono text-xs">{{ __('Sortie attendue :') }}
                                    {{ $question->expected_output }}</p>
                            @else
                                <p class="mt-1.5 text-xs text-zinc-500">{{ __('Correction libre sur barème.') }}</p>
                            @endif

                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <label class="text-xs font-medium">
                                    {{ __('Points (max :max)', ['max' => $question->points]) }}
                                    <input type="number" step="0.5" min="0" max="{{ $question->points }}"
                                        wire:model="grades.{{ $question->getKey() }}.points"
                                        class="mt-1 block w-24 rounded-lg border border-zinc-300 bg-white px-2.5 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                                </label>
                                <label class="inline-flex items-center gap-2 pt-4 text-xs font-medium">
                                    <input type="checkbox" wire:model="grades.{{ $question->getKey() }}.is_correct"
                                        class="size-4 rounded border-zinc-300 text-emerald-600">
                                    <span>{{ __('Validée') }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach

            <section
                class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
                <flux:field>
                    <flux:label>{{ __('Appréciation globale du formateur') }}</flux:label>
                    <flux:textarea wire:model="feedback" rows="3"
                        :placeholder="__('Points forts, axes d’amélioration, félicitations…')" />
                </flux:field>
                <div class="mt-4 flex justify-end gap-3">
                    <a href="{{ route('trainer.exams') }}" wire:navigate
                        class="inline-flex min-h-10 items-center rounded-xl border border-zinc-200 px-4 text-sm font-semibold dark:border-zinc-700">{{ __('Retour') }}</a>
                    <flux:button type="submit" variant="primary" icon="check-circle">
                        {{ __('Valider & Publier la note finale') }}</flux:button>
                </div>
            </section>
        </form>
    </div>
</flux:main>
