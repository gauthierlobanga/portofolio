@props(['project', 'submission', 'formation', 'module'])

@php
    $status = match ($submission?->status) {
        \App\Models\UserProjectSubmission::STATUS_SUBMITTED => ['Envoyé · en correction', 'bg-blue-50 text-blue-800 dark:bg-blue-950/40 dark:text-blue-300'],
        \App\Models\UserProjectSubmission::STATUS_GRADED => ['Corrigé · '.number_format((float) $submission->grade, 0, ',', ' ').'/'.$project->points, 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'],
        \App\Models\UserProjectSubmission::STATUS_REJECTED => ['À reprendre', 'bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300'],
        default => ['À remettre', 'bg-[#eaf5f1] text-[#36524a] dark:bg-[#12251f] dark:text-[#b8c9c2]'],
    };
    $submissionUrl = route('formations.projects.show', ['formation' => $formation->slug, 'project' => $project->slug]);
@endphp

<article wire:key="module-project-evaluation-{{ $project->getKey() }}" class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-start gap-3">
        <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-lg bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon.code-bracket class="size-4" /></span>
        <div class="min-w-0"><h4 class="font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $project->localized('title') }}</h4><p class="mt-1 text-xs text-[#587068] dark:text-[#8aa39c]">{{ __('Exercice pratique') }} · {{ $project->points }} {{ __('points') }} · {{ $module->localized('title') }}</p>
            @if (filled($submission?->feedback))<p class="mt-2 line-clamp-2 text-xs leading-5 text-[#587068] dark:text-[#8aa39c]">{{ $submission->feedback }}</p>@endif
        </div>
    </div>
    <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end"><span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $status[1] }}">{{ $status[0] }}</span><a href="{{ $submissionUrl }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[#cfe3dc] bg-white px-3.5 py-2 text-sm font-semibold text-[#20362f] hover:border-emerald-500 hover:text-emerald-900 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#d5e1dc] dark:hover:text-emerald-300">{{ $submission?->status === \App\Models\UserProjectSubmission::STATUS_SUBMITTED ? 'Voir la remise' : ($submission?->status === \App\Models\UserProjectSubmission::STATUS_GRADED ? 'Voir le retour' : 'Remettre') }} <flux:icon.arrow-up-right class="size-4" /></a></div>
</article>
