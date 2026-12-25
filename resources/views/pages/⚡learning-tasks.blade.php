<?php

use App\Actions\Learning\BuildLearningTaskBoard;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Mes tâches d’apprentissage')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active
            && ($user->canAccessTrainerDashboard() || $user->canAccessLearnerDashboard()), 403);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return app(BuildLearningTaskBoard::class)->for($user);
    }
};
?>

<flux:main data-tour="learning-tasks-board" data-no-global-animations class="min-h-dvh min-w-0 bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#587068] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Mon espace') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page" class="font-medium text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Tâches à suivre') }}</span>
        </nav>

        <header class="rounded-2xl border border-[#cfe3dc] bg-white p-5 shadow-sm shadow-emerald-950/[0.04] dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div class="max-w-3xl">
                    <span class="inline-flex min-h-8 items-center gap-2 rounded-full border border-emerald-600/20 bg-[#eaf5f1] px-3 text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-500/25 dark:bg-[#12251f] dark:text-emerald-300">
                        <flux:icon.check-circle class="size-4" />
                        {{ $role === 'trainer' ? __('Espace formateur') : __('Espace apprenant') }}
                    </span>
                    <h1 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Tâches à suivre') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">
                        {{ $role === 'trainer'
                            ? __('Retrouvez au même endroit les remises, évaluations et concours qui attendent votre action.')
                            : __('Retrouvez les travaux, évaluations et participations à poursuivre dans votre parcours.') }}
                    </p>
                </div>
                <div class="flex min-h-16 min-w-36 items-center gap-3 rounded-xl border border-[#dceae4] bg-[#f7fbf9] px-4 dark:border-[#203a32] dark:bg-[#101f1a]" aria-live="polite">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-emerald-600/10 text-emerald-800 dark:text-emerald-300"><flux:icon.queue-list class="size-5" /></span>
                    <div><p class="text-2xl font-semibold leading-none">{{ $total }}</p><p class="mt-1 text-xs text-[#587068] dark:text-[#a6b9b1]">{{ __('éléments ouverts') }}</p></div>
                </div>
            </div>
        </header>

        @if ($total === 0)
            <section class="rounded-2xl border border-dashed border-[#bdd8cd] bg-white px-5 py-12 text-center dark:border-[#294b3f] dark:bg-[#0c1815]" aria-labelledby="tasks-empty-title">
                <span class="mx-auto grid size-12 place-items-center rounded-xl bg-emerald-600/10 text-emerald-800 dark:text-emerald-300"><flux:icon.check-badge class="size-6" /></span>
                <h2 id="tasks-empty-title" class="mt-4 text-lg font-semibold">{{ __('Tout est à jour') }}</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Aucune action en attente dans les formations, évaluations ou concours accessibles actuellement.') }}</p>
                <a href="{{ $role === 'trainer' ? route('trainer.submissions.index') : route('formations.suivi') }}" wire:navigate class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0c1815]">
                    {{ $role === 'trainer' ? __('Ouvrir les remises') : __('Voir mes formations') }} <flux:icon.arrow-right class="size-4" />
                </a>
            </section>
        @else
            <div class="grid min-w-0 gap-5 xl:grid-cols-2">
                @foreach ($sections as $section)
                    <section wire:key="learning-task-section-{{ $section['key'] }}" class="min-w-0 overflow-hidden rounded-2xl border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]" aria-labelledby="task-section-{{ $section['key'] }}">
                        <div class="flex items-start justify-between gap-3 border-b border-[#e2eee8] px-5 py-4 dark:border-[#1a332c] sm:px-6">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon :name="$section['icon']" class="size-5" /></span>
                                <div class="min-w-0"><h2 id="task-section-{{ $section['key'] }}" class="text-base font-semibold sm:text-lg">{{ $section['title'] }}</h2><p class="mt-1 text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $section['description'] }}</p></div>
                            </div>
                            <span class="inline-flex h-7 min-w-7 shrink-0 items-center justify-center rounded-full bg-[#edf5f1] px-2 text-xs font-semibold text-[#274d3c] dark:bg-[#152a23] dark:text-[#c2d9cf]">{{ count($section['tasks']) }}</span>
                        </div>

                        @if ($section['tasks'] === [])
                            <p class="px-5 py-7 text-sm text-[#587068] dark:text-[#a6b9b1] sm:px-6">{{ __('Aucune action dans cette catégorie.') }}</p>
                        @else
                            <ul class="divide-y divide-[#e7f0eb] dark:divide-[#1a332c]">
                                @foreach ($section['tasks'] as $task)
                                    <li wire:key="learning-task-{{ $section['key'] }}-{{ md5($task['url']) }}">
                                        <a href="{{ $task['url'] }}" wire:navigate class="group flex min-h-20 min-w-0 items-start gap-3 px-5 py-4 outline-none transition hover:bg-[#f6faf8] focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 dark:hover:bg-[#102019] sm:gap-4 sm:px-6">
                                            <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-lg border border-[#d7e7df] bg-white text-emerald-800 dark:border-[#29483d] dark:bg-[#101f1a] dark:text-emerald-300"><flux:icon :name="$task['icon']" class="size-4" /></span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex flex-wrap items-center gap-2"><span class="break-words text-sm font-semibold text-[#10231b] group-hover:text-emerald-800 dark:text-[#edf5f1] dark:group-hover:text-emerald-300">{{ $task['title'] }}</span><span class="rounded-full border border-emerald-700/15 bg-emerald-600/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">{{ $task['status'] }}</span></span>
                                                <span class="mt-1 block break-words text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $task['context'] }}</span>
                                                @if ($task['date'])<span class="mt-1.5 inline-flex flex-wrap items-center gap-1 text-xs text-[#6a8078] dark:text-[#9db2aa]"><span class="font-medium">{{ $task['date_label'] }} :</span> {{ $task['date'] }}</span>@endif
                                            </span>
                                            <flux:icon.arrow-up-right class="mt-1 size-4 shrink-0 text-[#80978e] transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-emerald-700 dark:group-hover:text-emerald-300" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</flux:main>
