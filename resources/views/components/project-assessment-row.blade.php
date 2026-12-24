@props(['project', 'submission', 'formation', 'module'])

@php
    $status = match ($submission?->status) {
        \App\Models\UserProjectSubmission::STATUS_SUBMITTED => ['Envoyé · en correction', 'border-sky-600/25 bg-sky-500/10 text-sky-800 dark:text-sky-300'],
        \App\Models\UserProjectSubmission::STATUS_GRADED => ['Corrigé · '.number_format((float) $submission->grade, 0, ',', ' ').'/'.$project->points, 'border-emerald-600/25 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300'],
        \App\Models\UserProjectSubmission::STATUS_REJECTED => ['À reprendre', 'border-amber-500/25 bg-amber-500/10 text-amber-800 dark:text-amber-300'],
        default => ['À remettre', 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#4f6d63] dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#9cb2a9]'],
    };
    $submissionUrl = route('formations.projects.show', ['formation' => $formation->slug, 'project' => $project->slug]);
@endphp

<article wire:key="module-project-evaluation-{{ $project->getKey() }}"
    class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-start gap-3">
        <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
            <flux:icon.code-bracket class="size-4" />
        </span>
        <div class="min-w-0">
            <h4 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $project->localized('title') }}</h4>
            <p class="mt-1 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                {{ __('Exercice pratique') }} · {{ $project->points }} {{ __('points') }} · {{ $module->localized('title') }}
            </p>
            @if (filled($submission?->feedback))
                <p class="mt-2 line-clamp-2 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $submission->feedback }}</p>
            @endif
        </div>
    </div>
    <div class="flex shrink-0 items-center justify-between gap-2.5 sm:justify-end">
        <span class="rounded-xs border px-2.5 py-1 text-xs font-semibold {{ $status[1] }}">{{ $status[0] }}</span>
        <a href="{{ $submissionUrl }}" wire:navigate
            class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.12] bg-white px-3 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:text-emerald-300">
            {{ $submission?->status === \App\Models\UserProjectSubmission::STATUS_SUBMITTED ? 'Voir la remise' : ($submission?->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Voir le retour' : 'Remettre') }}
            <flux:icon.arrow-up-right class="size-3.5" />
        </a>
    </div>
</article>
