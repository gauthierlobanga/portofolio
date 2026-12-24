@props(['row'])

@php
    $assessment = $row['assessment'];
    $attempt = $row['attempt'];
    $isLocked = $assessment->type === 'exam' ? !$row['hasContentAccess'] : $row['isLocked'];
    $destination =
        $assessment->type === 'exam'
            ? route('assessments.exams.show', $assessment)
            : route('assessments.take', $assessment);
    $typeLabel = match ($assessment->type) {
        'exam' => 'Examen final',
        'admission' => 'Test d’admission',
        'exercise', 'practical' => 'Exercice pratique',
        default => 'Quiz',
    };
    $status = match (true) {
        $isLocked => ['Verrouillée', 'bg-[#eaf5f1] text-[#71877f] dark:bg-[#12251f] dark:text-[#8aa39c]'],
        $attempt?->status === 'started' => [
            'En cours',
            'bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
        ],
        $attempt?->status === 'completed' => [
            'Correction en cours',
            'bg-blue-50 text-blue-800 dark:bg-blue-950/40 dark:text-blue-300',
        ],
        $attempt?->status === 'graded' && $attempt->passed => [
            'Réussie',
            'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
        ],
        $attempt?->status === 'graded' => [
            'À reprendre',
            'bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
        ],
        default => ['À faire', 'bg-[#eaf5f1] text-[#36524a] dark:bg-[#12251f] dark:text-[#b8c9c2]'],
    };
    $actionLabel = match ($attempt?->status) {
        'started' => 'Reprendre',
        'completed' => 'Voir la correction',
        'graded' => 'Voir le résultat',
        default => 'Commencer',
    };
@endphp

<article wire:key="assessment-row-{{ $assessment->getKey() }}"
    class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-start gap-3">
        <span
            class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-lg bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300">
            <flux:icon
                :name="match ($assessment->type) { 'exam' => 'academic-cap', 'exercise', 'practical' => 'code-bracket', default => 'question-mark-circle' }"
                class="size-4" />
        </span>
        <div class="min-w-0">
            <h4 class="font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $assessment->localized('title') }}</h4>
            <p class="mt-1 text-xs text-[#587068] dark:text-[#8aa39c]">{{ $typeLabel }} ·
                {{ $assessment->questions_count }} question{{ $assessment->questions_count === 1 ? '' : 's' }}
                @if ($assessment->duration_minutes)
                    · {{ $assessment->duration_minutes }} min
                @endif · seuil {{ number_format((float) $assessment->passing_score, 0) }} %</p>
            @if ($attempt?->status === 'graded')
                <p class="mt-1 text-xs font-medium text-[#36524a] dark:text-[#b8c9c2]">Dernier score :
                    {{ number_format((float) $attempt->score, 0, ',', ' ') }} %</p>
            @elseif ($isLocked && $row['module'])
                <p class="mt-1 text-xs text-[#71877f] dark:text-[#8aa39c]">
                    {{ __('Validez le prérequis et l’accès au module pour ouvrir cette évaluation.') }}</p>
            @endif
        </div>
    </div>
    <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end">
        <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $status[1] }}">{{ $status[0] }}</span>
        @if (!$isLocked && ($assessment->questions_count ?? 0) > 0)
            <a href="{{ $destination }}" wire:navigate
                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-emerald-800 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#050d0b] dark:hover:bg-emerald-400">{{ $assessment->type === 'exam' ? 'Consulter les prérequis' : $actionLabel }}
                <flux:icon.arrow-right class="size-4" /></a>
        @else
            <span
                class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-[#cfe3dc] px-3.5 py-2 text-sm font-medium text-[#71877f] dark:border-[#1a332c] dark:text-[#71877f]"
                aria-disabled="true">{{ $isLocked ? 'Verrouillée' : 'Bientôt disponible' }}</span>
        @endif
    </div>
</article>
