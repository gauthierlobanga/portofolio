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

<flux:main
    data-tour="learning-tasks-board"
    data-no-global-animations
    x-data="{
        query: '',
        filter: 'all',
        matches(task) {
            const search = this.query.trim().toLocaleLowerCase();
            const text = (task.dataset.search ?? '').toLocaleLowerCase();
            const state = task.dataset.attention;
            const matchesSearch = ! search || text.includes(search);
            const matchesFilter = this.filter === 'all'
                || (this.filter === 'priority' && ['overdue', 'today'].includes(state))
                || (this.filter === 'soon' && state === 'soon')
                || (this.filter === 'waiting' && state === 'waiting');

            return matchesSearch && matchesFilter;
        },
        visibleTasksCount() {
            return [...document.querySelectorAll('[data-tour=learning-tasks-board] [data-task-row]')].filter((task) => this.matches(task)).length;
        },
        sectionVisibleCount(section) {
            return [...section.querySelectorAll('[data-task-row]')].filter((task) => this.matches(task)).length;
        },
        sectionHasVisibleTasks(section) {
            return [...section.querySelectorAll('[data-task-row]')].some((task) => this.matches(task));
        },
    }"
    class="min-h-dvh min-w-0 bg-[#f4faf8] px-4 py-6 text-[#10231b] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-8"
>
    <div class="mx-auto flex w-full max-w-6xl min-w-0 flex-col gap-5 sm:gap-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#587068] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('dashboard') }}" wire:navigate class="transition-colors hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:text-emerald-300">
                {{ __('Mon espace') }}
            </a>
            <flux:icon.chevron-right class="size-4" aria-hidden="true" />
            <span aria-current="page" class="font-medium text-[#10231b] dark:text-[#e8f2ef]">{{ __('Tâches à suivre') }}</span>
        </nav>

        <header class="relative overflow-hidden rounded-sm border border-[#cfe3dc] border-s-4 border-s-emerald-600 bg-white p-5 dark:border-[#1a332c] dark:border-s-emerald-400 dark:bg-[#0c1815] sm:p-7">
            <div class="flex min-w-0 flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div class="min-w-0 max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                        {{ $role === 'trainer' ? __('Espace formateur') : __('Espace apprenant') }}
                    </p>
                    <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Tâches à suivre') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">
                        {{ $role === 'trainer'
                            ? __('Les remises, évaluations et concours à examiner, regroupés selon ce qui demande votre attention.')
                            : __('Vos prochaines étapes de formation, travaux et évaluations, avec les échéances à surveiller.') }}
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-3 border-t border-[#e2eee8] pt-4 dark:border-[#1a332c] md:border-s-1 md:border-t-0 md:ps-5 md:pt-0" aria-live="polite">
                    <span class="grid size-10 shrink-0 place-items-center border border-emerald-700/15 bg-[#eaf5f1] text-emerald-800 dark:border-emerald-400/20 dark:bg-[#12251f] dark:text-emerald-300" aria-hidden="true">
                        <flux:icon.queue-list class="size-5" />
                    </span>
                    <div>
                        <p class="text-2xl font-semibold leading-none tabular-nums">{{ $total }}</p>
                        <p class="mt-1 text-xs text-[#587068] dark:text-[#a6b9b1]">{{ __('éléments ouverts') }}</p>
                    </div>
                </div>
            </div>
        </header>

        @if ($total === 0)
            <section class="rounded-sm border border-dashed border-[#bdd8cd] bg-white px-5 py-12 text-center dark:border-[#294b3f] dark:bg-[#0c1815]" aria-labelledby="tasks-empty-title">
                <span class="mx-auto grid size-12 place-items-center border border-emerald-700/15 bg-[#eaf5f1] text-emerald-800 dark:border-emerald-400/20 dark:bg-[#12251f] dark:text-emerald-300" aria-hidden="true">
                    <flux:icon.check-badge class="size-6" />
                </span>
                <h2 id="tasks-empty-title" class="mt-4 text-lg font-semibold">{{ __('Tout est à jour') }}</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">
                    {{ __('Aucune action en attente dans les formations, évaluations ou concours accessibles actuellement.') }}
                </p>
                <a href="{{ $role === 'trainer' ? route('trainer.submissions.index') : route('formations.suivi') }}" wire:navigate class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-sm bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0c1815] motion-reduce:transition-none">
                    {{ $role === 'trainer' ? __('Ouvrir les remises') : __('Voir mes formations') }}
                    <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                </a>
            </section>
        @else
            @if ($next_task)
                <section class="grid min-w-0 gap-4 rounded-sm border border-emerald-700/20 bg-[#edf7f2] p-4 dark:border-emerald-400/20 dark:bg-[#0d2019] sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:items-center sm:p-5" aria-labelledby="next-task-title">
                    <span class="grid size-11 shrink-0 place-items-center border border-emerald-700/15 bg-white text-emerald-800 dark:border-emerald-400/20 dark:bg-[#10231b] dark:text-emerald-300" aria-hidden="true">
                        <flux:icon.bolt class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Prochaine action') }}</p>
                        <h2 id="next-task-title" class="mt-1 break-words text-base font-semibold">{{ $next_task['title'] }}</h2>
                        <p class="mt-1 break-words text-sm text-[#587068] dark:text-[#a6b9b1]">{{ $next_task['section_title'] }} · {{ $next_task['context'] }}</p>
                        <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[#587068] dark:text-[#a6b9b1]">
                            <span class="font-medium text-[#10231b] dark:text-[#e8f2ef]">{{ $next_task['status'] }}</span>
                            @if ($next_task['attention_label'])
                                <span aria-hidden="true">·</span>
                                <span>{{ $next_task['attention_label'] }}</span>
                            @endif
                            @if ($next_task['date'])
                                <span aria-hidden="true">·</span>
                                <span>{{ $next_task['date_label'] }} {{ $next_task['date'] }}</span>
                            @endif
                        </p>
                    </div>
                    <a href="{{ $next_task['url'] }}" wire:navigate class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-sm border border-emerald-800 bg-emerald-800 px-4 text-sm font-semibold text-white transition-colors hover:border-emerald-900 hover:bg-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#062014] dark:hover:border-emerald-300 dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0d2019] sm:w-auto">
                        {{ __('Continuer') }}
                        <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </section>
            @endif

            <section class="grid min-w-0 grid-cols-2 gap-px overflow-hidden rounded-sm border border-[#cfe3dc] bg-[#dceae4] dark:border-[#1a332c] dark:bg-[#1a332c] sm:grid-cols-4" aria-label="{{ __('Résumé des tâches') }}">
                @php
                    $taskFilters = [
                        ['key' => 'all', 'label' => __('À suivre'), 'count' => $stats['open'], 'icon' => 'queue-list'],
                        ['key' => 'priority', 'label' => __('Urgentes'), 'count' => $stats['priority'], 'icon' => 'exclamation-triangle'],
                        ['key' => 'soon', 'label' => __('Sous 7 jours'), 'count' => $stats['soon'], 'icon' => 'calendar-days'],
                        ['key' => 'waiting', 'label' => __('En attente'), 'count' => $stats['waiting'], 'icon' => 'clock'],
                    ];
                @endphp

                @foreach ($taskFilters as $taskFilter)
                    <button
                        type="button"
                        @click="filter = '{{ $taskFilter['key'] }}'"
                        :aria-pressed="filter === '{{ $taskFilter['key'] }}'"
                        :class="filter === '{{ $taskFilter['key'] }}' ? 'bg-[#eaf5f1] dark:bg-[#10231b]' : 'bg-white hover:bg-[#f6faf8] dark:bg-[#0c1815] dark:hover:bg-[#102019]'"
                        class="flex min-w-0 items-center gap-3 p-3 text-start outline-none transition-colors focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 motion-reduce:transition-none sm:p-4"
                    >
                        <span class="grid size-9 shrink-0 place-items-center border border-[#d7e7df] bg-white text-emerald-800 dark:border-[#29483d] dark:bg-[#101f1a] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon :name="$taskFilter['icon']" class="size-4" />
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-xs font-medium text-[#587068] dark:text-[#a6b9b1]">{{ $taskFilter['label'] }}</span>
                            <span class="mt-0.5 block text-xl font-semibold tabular-nums">{{ $taskFilter['count'] }}</span>
                        </span>
                    </button>
                @endforeach
            </section>

            <section class="flex min-w-0 flex-col gap-3 border-y border-[#dceae4] py-4 dark:border-[#1a332c] sm:flex-row sm:items-center sm:justify-between" aria-label="{{ __('Rechercher et filtrer les tâches') }}">
                <label class="relative block min-w-0 flex-1 sm:max-w-xl">
                    <span class="sr-only">{{ __('Rechercher parmi vos tâches') }}</span>
                    <flux:icon.magnifying-glass class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-[#71877f]" aria-hidden="true" />
                    <input
                        type="search"
                        x-model="query"
                        placeholder="{{ __('Formation, module, apprenant…') }}"
                        class="min-h-11 w-full rounded-sm border border-[#cfe3dc] bg-white py-2 ps-10 pe-3 text-sm text-[#10231b] placeholder:text-[#71877f] outline-none transition-colors focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/15 dark:border-[#29483d] dark:bg-[#0c1815] dark:text-[#e8f2ef] dark:placeholder:text-[#8aa39c] dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15 motion-reduce:transition-none"
                    >
                </label>
                <p class="shrink-0 text-xs text-[#587068] dark:text-[#a6b9b1]" aria-live="polite">
                    <span x-text="visibleTasksCount()"></span> {{ __('éléments affichés') }}
                </p>
            </section>

            <div class="grid min-w-0 gap-4 xl:grid-cols-2">
                @foreach ($sections as $section)
                    <section
                        wire:key="learning-task-section-{{ $section['key'] }}"
                        x-cloak
                        x-show="sectionHasVisibleTasks($el)"
                        class="min-w-0 overflow-hidden rounded-sm border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]"
                        aria-labelledby="task-section-{{ $section['key'] }}"
                    >
                        <header class="flex min-w-0 items-start justify-between gap-3 border-b border-[#e2eee8] px-4 py-4 dark:border-[#1a332c] sm:px-5">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="grid size-9 shrink-0 place-items-center border border-emerald-700/15 bg-[#eaf5f1] text-emerald-800 dark:border-emerald-400/20 dark:bg-[#12251f] dark:text-emerald-300" aria-hidden="true">
                                    <flux:icon :name="$section['icon']" class="size-4" />
                                </span>
                                <div class="min-w-0">
                                    <h2 id="task-section-{{ $section['key'] }}" class="text-base font-semibold">{{ $section['title'] }}</h2>
                                    <p class="mt-1 text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $section['description'] }}</p>
                                </div>
                            </div>
                            <span class="inline-flex h-7 min-w-7 shrink-0 items-center justify-center border border-[#d7e7df] px-2 text-xs font-semibold tabular-nums text-[#274d3c] dark:border-[#29483d] dark:text-[#c2d9cf]">
                                <span x-text="sectionVisibleCount($el.closest('section'))"></span>
                            </span>
                        </header>

                        <ul class="divide-y divide-[#e7f0eb] dark:divide-[#1a332c]">
                            @foreach ($section['tasks'] as $task)
                                <li
                                    wire:key="learning-task-{{ $section['key'] }}-{{ md5($task['url']) }}"
                                    data-task-row
                                    data-attention="{{ $task['attention_state'] }}"
                                    data-search="{{ Str::lower($task['title'].' '.$task['context'].' '.$task['status'].' '.$task['date_label']) }}"
                                    x-show="matches($el)"
                                >
                                    <a href="{{ $task['url'] }}" wire:navigate class="group flex min-h-20 min-w-0 items-start gap-3 px-4 py-4 outline-none transition-colors hover:bg-[#f6faf8] focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 dark:hover:bg-[#102019] sm:gap-4 sm:px-5 motion-reduce:transition-none">
                                        <span class="mt-0.5 grid size-9 shrink-0 place-items-center border border-[#d7e7df] bg-white text-emerald-800 dark:border-[#29483d] dark:bg-[#101f1a] dark:text-emerald-300" aria-hidden="true">
                                            <flux:icon :name="$task['icon']" class="size-4" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <span class="break-words text-sm font-semibold text-[#10231b] group-hover:text-emerald-800 dark:text-[#edf5f1] dark:group-hover:text-emerald-300">{{ $task['title'] }}</span>
                                                <span @class([
                                                    'inline-flex max-w-full items-center rounded-sm border px-2 py-0.5 text-[11px] font-semibold',
                                                    'border-rose-700/20 bg-rose-50 text-rose-800 dark:border-rose-400/20 dark:bg-rose-950/30 dark:text-rose-200' => $task['attention_state'] === 'overdue',
                                                    'border-amber-700/20 bg-amber-50 text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/30 dark:text-amber-200' => $task['attention_state'] === 'today',
                                                    'border-emerald-700/15 bg-[#eaf5f1] text-emerald-800 dark:border-emerald-400/20 dark:bg-[#12251f] dark:text-emerald-300' => in_array($task['attention_state'], ['soon', 'waiting'], true),
                                                    'border-[#d7e7df] bg-[#f6faf8] text-[#587068] dark:border-[#29483d] dark:bg-[#101f1a] dark:text-[#a6b9b1]' => in_array($task['attention_state'], ['open', 'scheduled'], true),
                                                ])>{{ $task['status'] }}</span>
                                            </span>
                                            <span class="mt-1 block break-words text-xs leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $task['context'] }}</span>
                                            <span class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[#6a8078] dark:text-[#9db2aa]">
                                                @if ($task['attention_label'])
                                                    <span class="font-medium">{{ $task['attention_label'] }}</span>
                                                @endif
                                                @if ($task['date'])
                                                    @if ($task['attention_label'])<span aria-hidden="true">·</span>@endif
                                                    <span><span class="font-medium">{{ $task['date_label'] }} :</span> {{ $task['date'] }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        <flux:icon.arrow-up-right class="mt-1 size-4 shrink-0 text-[#80978e] transition-colors group-hover:text-emerald-700 dark:group-hover:text-emerald-300 motion-reduce:transition-none" aria-hidden="true" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>

            <section x-cloak x-show="visibleTasksCount() === 0" class="rounded-sm border border-dashed border-[#bdd8cd] bg-white px-5 py-10 text-center dark:border-[#294b3f] dark:bg-[#0c1815]" aria-live="polite">
                <span class="mx-auto grid size-10 place-items-center border border-[#d7e7df] text-[#587068] dark:border-[#29483d] dark:text-[#a6b9b1]" aria-hidden="true">
                    <flux:icon.magnifying-glass class="size-4" />
                </span>
                <h2 class="mt-3 text-base font-semibold">{{ __('Aucun résultat') }}</h2>
                <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Essayez un autre terme ou choisissez un autre filtre.') }}</p>
                <button type="button" @click="query = ''; filter = 'all'" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-sm border border-[#cfe3dc] px-3 text-sm font-medium text-emerald-800 transition-colors hover:bg-[#f6faf8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#29483d] dark:text-emerald-300 dark:hover:bg-[#102019] motion-reduce:transition-none">
                    {{ __('Effacer les filtres') }}
                </button>
            </section>

            <p class="text-xs leading-5 text-[#71877f] dark:text-[#8aa39c]">
                {{ __('Les priorités reposent sur les échéances enregistrées et le temps écoulé depuis une remise. Les éléments sans échéance restent visibles dans leur catégorie.') }}
            </p>
        @endif
    </div>
</flux:main>
