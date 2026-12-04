<?php

use App\Actions\Projects\ToggleProjectStar;
use App\Models\Project;
use App\Models\User;
use App\Settings\AboutSettings;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Transition;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Lazy] #[Layout('layouts::main')] class extends Component
{
    use \Livewire\WithPagination;

    protected $scrollToTop = false;

    #[Url(as: 'status')]
    public string $filter = 'all';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'sort')]
    public string $sort = 'newest';

    public function with(): array
    {
        $statuses = ['all' => 'Tous', 'planned' => 'Planifiés', 'ongoing' => 'En cours', 'completed' => 'Terminés'];
        $sorts = ['newest', 'oldest', 'name-asc', 'name-desc'];

        if (! array_key_exists($this->filter, $statuses)) {
            $this->filter = 'all';
        }

        if (! in_array($this->sort, $sorts, true)) {
            $this->sort = 'newest';
        }

        $projects = $this->search === '' ? $this->applyProjectFilters(Project::query())->paginate(9) : Project::search($this->search)->query(fn (Builder $query): Builder => $this->applyProjectFilters($query))->paginate(9);
        $user = auth()->user();
        $starredProjectIds = $user instanceof User
            ? $user->starredProjects()
                ->whereIn('projects.id', $projects->getCollection()->modelKeys())
                ->pluck('projects.id')
                ->map(static fn ($id): string => (string) $id)
                ->all()
            : [];

        return [
            'projects' => $projects,
            'statuses' => $statuses,
            'starredProjectIds' => $starredProjectIds,
        ];
    }

    public function toggleStar(string $projectId, ToggleProjectStar $toggleProjectStar): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $project = Project::query()->active()->whereKey($projectId)->firstOrFail();
        $isStarred = $toggleProjectStar($project, $user);

        Flux::toast(
            $isStarred ? 'Le projet a été ajouté à vos étoiles.' : 'Le projet a été retiré de vos étoiles.',
            heading: $isStarred ? 'Projet ajouté aux favoris' : 'Étoile retirée',
            variant: 'success',
        );
    }

    private function applyProjectFilters(Builder $query): Builder
    {
        return $query
            ->with(['media', 'tags'])
            ->withCount('stars')
            ->active()
            ->orderByDesc('is_pinned')
            ->when($this->filter !== 'all', fn (Builder $query): Builder => $query->where('status', $this->filter))
            ->when($this->sort === 'oldest', fn (Builder $query): Builder => $query->oldest('start_date'))
            ->when($this->sort === 'name-asc', fn (Builder $query): Builder => $query->orderBy('title'))
            ->when($this->sort === 'name-desc', fn (Builder $query): Builder => $query->orderByDesc('title'))
            ->when($this->sort === 'newest', fn (Builder $query): Builder => $query->latest('start_date'));
    }

    public function updatedSearch(string $value): void
    {
        $this->search = $this->normalizeSearch($value);
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    private function normalizeSearch(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';

        return mb_substr($value, 0, 120);
    }

    #[Transition(skip: true)]
    public function clearFilters(): void
    {
        $this->reset(['filter', 'search', 'sort']);
        $this->resetPage();
    }

    public function getAboutProperty(): AboutSettings
    {
        return app(AboutSettings::class);
    }
};
?>

<div class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
    {{-- ==================== HERO ==================== --}}
    <x-projects-banner :about="$this->about" />

    {{-- ========== SECTION FILTRES + LISTE ========== --}}

        <section wire:cloak id="scroll-to-reference" data-preserve-scroll x-data="{ showFilters: false, sortOpen: false }"
            @keydown.window.slash="if (!$event.target.matches('input, textarea, select, [contenteditable]')) { $event.preventDefault(); $refs.searchInput.focus() }"
            aria-label="{{ __('Recherche et filtres des projets') }}"
            class="mx-auto max-w-7xl scroll-mt-11 px-5 py-10 xs:px-8 md:py-14 lg:px-12 lg:py-16">

            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="site-eyebrow mb-3">{{ __('La galerie') }}</p>
                    <h2 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">{{ __('Tous les projets') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Parcourez les projets de GauDev') }}</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-900/10 bg-white/80 px-3.5 py-2 text-xs font-semibold text-emerald-800 shadow-sm dark:border-emerald-300/15 dark:bg-zinc-900/80 dark:text-emerald-300">
                    <span class="size-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                    {{ number_format($projects->total(), 0, ',', ' ') }} réalisations
                </span>
            </div>

            {{-- Bandeau informatif --}}
            <div class="group relative mb-8 overflow-hidden rounded-2xl border border-zinc-200/80 bg-gradient-to-br from-white via-white to-emerald-50/70 px-5 py-5 shadow-sm shadow-zinc-950/[0.03] dark:border-zinc-800 dark:from-zinc-900 dark:via-zinc-900 dark:to-emerald-950/30 sm:px-6">
                <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-16 size-44 rounded-full border border-emerald-800/10 transition-transform duration-500 group-hover:scale-110 dark:border-emerald-300/10"></div>
                <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-4">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-emerald-900/10 bg-emerald-100/80 text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-400/10 dark:text-emerald-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Vous avez un projet en tête ?') }}
                            </h3>
                            <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Nous sommes à l\'écoute de vos idées pour le
                                développement rural.') }}</p>
                        </div>
                    </div>
                    {{-- Bouton avec animation de texte --}}
                    <div x-data="buttonTextReveal()">
                        <a href="{{ route('contact') }}" wire:navigate
                            class="group relative inline-flex min-h-11 items-center gap-2.5 rounded-xl border border-zinc-200 bg-white/90 px-5 py-2.5 text-sm font-semibold text-zinc-800 shadow-sm backdrop-blur-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-50 hover:shadow-lg hover:shadow-emerald-500/10 dark:border-zinc-700 dark:bg-zinc-900/90 dark:text-zinc-200 dark:hover:border-emerald-700 dark:hover:bg-emerald-950/60">
                            {{-- Icône enveloppe --}}
                            <svg class="h-4 w-4 shrink-0 transition-transform duration-500 group-hover:scale-110"
                                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>

                            {{-- Texte (animé sans SplitText) --}}
                            <span data-text class="whitespace-nowrap">{{ __('Proposer un projet') }}</span>

                            {{-- Flèche --}}
                            <svg class="h-3.5 w-3.5 shrink-0 transition-transform duration-500 group-hover:translate-x-0.5"
                                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Barre de recherche + bouton filtres --}}
            <section class="flex w-full flex-col-reverse gap-3 sm:flex-row sm:items-center" role="search"
                aria-label="{{ __('Rechercher dans les projets') }}">
                <div class="flex items-center">
                    {{-- Bouton Filtres --}}
                    <button type="button" x-ref="filtersButton" @click="showFilters = !showFilters"
                        :aria-expanded="showFilters" aria-controls="filters-panel"
                        class="group inline-flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 text-sm font-medium text-zinc-700 shadow-sm transition-all duration-300 ease-out hover:border-emerald-300 hover:bg-emerald-50/70 hover:text-zinc-950 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:border-emerald-700 dark:hover:bg-emerald-950/40 dark:hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 focus-visible:ring-offset-2 active:scale-[0.97]"
                        :class="showFilters ?
                            'border-emerald-500! bg-emerald-50! text-emerald-700! shadow-emerald-100! hover:bg-emerald-100! dark:border-emerald-400! dark:bg-emerald-900/20! dark:text-emerald-300! dark:hover:bg-emerald-900/30!' :
                            ''">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 5H3"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 0ms;" />
                            <path d="M12 19H3"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 30ms;" />
                            <path d="M14 3v4"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 60ms;" />
                            <path d="M16 17v4"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 90ms;" />
                            <path d="M21 12h-9"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 120ms;" />
                            <path d="M21 19h-5"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 150ms;" />
                            <path d="M21 5h-7"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 180ms;" />
                            <path d="M8 10v4"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 210ms;" />
                            <path d="M8 12H3"
                                class="transition-all duration-200 ease-out opacity-40 group-hover:opacity-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
                                style="transition-delay: 240ms;" />
                        </svg>
                        <span>{{ __('Filtres') }}</span>
                    </button>

                    {{-- Bouton Reset --}}
                    <div x-show="$wire.filter !== 'all' || $wire.sort !== 'newest' || $wire.search !== ''" x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="grid transition-all duration-500 ease-out">
                        <div class="flex items-center overflow-hidden">
                            <div class="px-1 transition-opacity duration-500 ease-out opacity-100">
                                <svg class="h-px w-5 text-zinc-300 dark:text-zinc-600" viewBox="0 0 20 1" fill="none">
                                    <line stroke="currentColor" y1="0.5" x2="20" y2="0.5"
                                        stroke-dasharray="4 4" />
                                </svg>
                            </div>
                            <button type="button" wire:click="clearFilters" @click="showFilters = false"
                                :inert="$wire.filter === 'all' && $wire.sort === 'newest' && $wire
                                    .search === ''"
                                :aria-hidden="$wire.filter === 'all' && $wire.sort === 'newest' && $wire
                                    .search === ''"
                                class="group inline-flex h-10 items-center justify-center gap-1.5 border border-zinc-200 bg-white px-3 text-sm font-medium text-zinc-600 shadow-sm transition-all duration-300 ease-out hover:border-red-300 hover:bg-red-50 hover:text-red-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:border-red-800 dark:hover:bg-red-900/20 dark:hover:text-red-400 active:scale-[0.97]">
                                <svg class="size-4 transition-transform duration-300 group-hover:rotate-180"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>{{ __('Réinitialiser') }}</span>
                                <span
                                    class="inline-grid h-5 min-w-5 place-items-center rounded-full bg-emerald-500 px-1 text-xs font-bold text-white"
                                    x-text="($wire.filter !== 'all' ? 1 : 0) + ($wire.sort !== 'newest' ? 1 : 0) + ($wire.search !== '' ? 1 : 0)"></span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Champ de recherche --}}
                <div class="grow">
                    <div
                        class="group relative flex h-10 items-center border border-zinc-200 bg-white transition-all duration-300 focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20 dark:border-zinc-700 dark:bg-zinc-800">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <svg class="h-5 w-5 text-zinc-400 transition-colors duration-300 group-focus-within:text-emerald-500 dark:text-zinc-500 dark:group-focus-within:text-emerald-400"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input autocomplete="off" id="project-search" type="search" enterkeyhint="search"
                            class="h-full w-full border-0 bg-transparent pl-10 pr-12 text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                            wire:model.live.debounce.250ms.preserve-scroll="search" x-ref="searchInput"
                            placeholder="{{ __('Rechercher un projet...') }}" aria-label="{{ __('Rechercher un projet') }}">
                        <input type="hidden" wire:model.live.preserve-scroll="filter">
                        <button x-cloak x-show="$wire.search !== ''"
                            @click="$wire.set('search', ''); $nextTick(() => $refs.searchInput?.focus())"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 scale-75" x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-75"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-zinc-400 transition-colors hover:text-zinc-600 dark:hover:text-zinc-300"
                            aria-label="{{ __('Effacer la recherche') }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                        <span wire:loading.delay
                            wire:target="search,filter,sort,clearFilters,gotoPage,nextPage,previousPage"
                            class="pointer-events-none absolute right-10 inline-flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400"
                            aria-live="polite">
                            <span class="size-3 animate-spin rounded-full border-2 border-current border-r-transparent"
                                aria-hidden="true"></span>
                            <span class="sr-only">{{ __('Recherche en cours') }}</span>
                        </span>
                    </div>
                </div>
            </section>

            {{-- Panneau de filtre (statuts) --}}
            <div wire:cloak id="filters-panel" x-show="showFilters" x-collapse style="display: none">
                <div class="mt-5 flex flex-col gap-4">
                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Statut :') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click.preserve-scroll="$set('filter', 'all')"
                                class="cursor-pointer select-none rounded px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95"
                                :class="$wire.filter === 'all' ?
                                    'bg-emerald-500 text-white shadow-sm shadow-emerald-500/20 hover:bg-emerald-600' :
                                    'bg-zinc-50 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                                {{ __('Tous') }}
                            </button>

                            @foreach ($statuses as $key => $label)
                                @if ($key !== 'all')
                                    <button type="button" wire:key="status-{{ $key }}"
                                        wire:click.preserve-scroll="$set('filter', '{{ $key }}')"
                                        class="cursor-pointer select-none rounded px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95 shadow-sm hover:shadow-md"
                                        :class="$wire.filter === '{{ $key }}' ?
                                            'bg-emerald-500 text-white shadow-emerald-500/20 hover:bg-emerald-600' :
                                            'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                                        {{ $label }}
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Trier par :') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ([
            'newest' => 'Plus récents',
            'oldest' => 'Plus anciens',
            'name-asc' => 'Titre A→Z',
            'name-desc' => 'Titre Z→A',
        ] as $value => $label)
                                <button type="button" wire:key="sort-{{ $value }}"
                                    wire:click.preserve-scroll="$set('sort', '{{ $value }}')"
                                    class="rounded-full border px-4 py-2 text-sm font-medium transition-all duration-200"
                                    :class="$wire.sort === '{{ $value }}' ?
                                        'border-emerald-500 bg-emerald-50 text-emerald-700 dark:border-emerald-400 dark:bg-emerald-900/30 dark:text-emerald-300' :
                                        'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-300 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:border-emerald-500 dark:hover:text-emerald-200'">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </div>
            <!-- Pagination -->
            <div class="mt-2 flex flex-wrap items-center justify-end gap-4">
                <nav class="flex items-center gap-1">
                    {{ $projects->links('pagination::custom') }}
                </nav>
            </div>
            {{-- Grille des projets --}}
            <div wire:loading.class="opacity-50 pointer-events-none"
                wire:target="search,filter,sort,clearFilters,gotoPage,nextPage,previousPage"
                class="mt-5 transition-opacity duration-300 min-h-136" aria-label="{{ __('Liste des projets') }}">
                @if ($projects->isNotEmpty())
                    @php
                        $featuredProject = $projects->first();
                    @endphp
                    <article class="relative mb-8">
                    <a wire:navigate href="{{ route('projects.show', $featuredProject) }}"
                        class="group grid overflow-hidden rounded-[1.75rem] border border-slate-200/90 bg-white shadow-[0_24px_70px_-42px_rgba(15,23,42,.32)] transition duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-[0_28px_80px_-42px_rgba(16,185,129,.28)] lg:grid-cols-2 dark:border-slate-700/80 dark:bg-[#0b1713] dark:hover:border-emerald-800"
                        aria-label="Projet sélectionné : {{ $featuredProject->title }}">
                        <div class="relative min-h-64 overflow-hidden border-b border-slate-200 bg-slate-100 p-5 sm:p-7 lg:min-h-96 lg:border-b-0 lg:border-r dark:border-slate-700 dark:bg-[#0e211a]">
                            <div class="mb-4 flex items-center gap-1.5" aria-hidden="true">
                                <span class="size-2.5 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                                <span class="size-2.5 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                                <span class="size-2.5 rounded-full bg-emerald-700 dark:bg-emerald-400"></span>
                            </div>
                            @if ($featuredProject->hasMedia('cover'))
                                <img loading="eager" decoding="async" src="{{ $featuredProject->getFirstMediaUrl('cover', 'card') }}" alt="Aperçu de {{ $featuredProject->title }}" class="h-52 w-full rounded-2xl border border-slate-200 object-cover transition duration-700 group-hover:scale-[1.02] sm:h-64 lg:h-80 dark:border-slate-700" />
                            @else
                                <div class="grid h-52 place-items-center rounded-xl border border-emerald-900/10 bg-white text-emerald-800 sm:h-64 lg:h-80 dark:border-emerald-200/10 dark:bg-[#09140f] dark:text-emerald-400" aria-hidden="true">
                                    <flux:icon.rectangle-stack class="size-14" />
                                </div>
                            @endif
                        </div>
                        <div class="flex flex-col justify-center p-6 sm:p-9 lg:p-12">
                            <span class="site-tech-chip w-fit">{{ $featuredProject->is_pinned ? 'Projet épinglé' : 'Projet à la une' }}</span>
                            <h2 class="mt-5 text-2xl font-semibold tracking-tight text-slate-950 transition-colors group-hover:text-emerald-900 sm:text-3xl dark:text-white dark:group-hover:text-emerald-300">{{ $featuredProject->title }}</h2>
                            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600 dark:text-slate-300">{{ $featuredProject->getPlainTextContent(220) }}</p>
                            @if ($featuredProject->tags->isNotEmpty())
                                <div class="mt-5 flex flex-wrap gap-2">
                                    @foreach ($featuredProject->tags->take(4) as $tag)
                                        <span class="site-tech-chip">{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <span class="mt-7 inline-flex items-center gap-2 font-semibold text-emerald-800 dark:text-emerald-400">{{ __('Voir le projet') }} <flux:icon.arrow-right class="size-4 transition-transform duration-300 group-hover:translate-x-1" /></span>
                        </div>
                    </a>
                    <button type="button" wire:click="toggleStar('{{ $featuredProject->getKey() }}')" wire:loading.attr="disabled" wire:target="toggleStar" aria-label="{{ in_array((string) $featuredProject->getKey(), $starredProjectIds, true) ? 'Retirer l’étoile de' : 'Étoiler' }} {{ $featuredProject->title }}" aria-pressed="{{ in_array((string) $featuredProject->getKey(), $starredProjectIds, true) ? 'true' : 'false' }}" class="absolute right-4 top-4 z-10 inline-flex min-h-10 items-center gap-2 rounded-xl border border-amber-300/70 bg-white/95 px-3 text-sm font-semibold text-amber-900 backdrop-blur transition hover:bg-amber-50 disabled:opacity-50 dark:border-amber-500/30 dark:bg-[#0b1713]/95 dark:text-amber-200 dark:hover:bg-amber-950/60">
                        <flux:icon.star class="size-4 {{ in_array((string) $featuredProject->getKey(), $starredProjectIds, true) ? 'fill-current' : '' }}" />
                        {{ number_format((int) $featuredProject->stars_count) }}
                    </button>
                    </article>
                @endif

                <div wire:transition="cards-grid"
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 auto-rows-fr items-start gap-7">

                    @forelse($projects as $project)
                        @if (!$loop->first)
                        <article wire:key="project-{{ $project->id }}" class="relative h-full">
                        <a wire:navigate href="{{ route('projects.show', $project) }}"
                            class="group relative flex h-full flex-col overflow-hidden rounded-[1.5rem] border border-zinc-200/90 bg-white shadow-sm shadow-zinc-950/[0.04] transition duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-xl hover:shadow-emerald-950/[0.08] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:border-zinc-800 dark:bg-zinc-900/90 dark:hover:border-emerald-700 dark:hover:shadow-emerald-950/30 dark:focus-visible:ring-offset-zinc-950"
                            aria-label="{{ $project->title }}">

                            {{-- Image + badge statut --}}
                            <div
                                class="relative overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                                @if ($project->hasMedia('cover'))
                                    <img loading="eager" decoding="async"
                                        src="{{ $project->getFirstMediaUrl('cover', 'card') }}"
                                        alt="{{ $project->title }}"
                                    class="aspect-video w-full object-cover transition duration-700 group-hover:scale-105" />
                                @else
                                    <div
                                        class="flex aspect-video w-full items-center justify-center bg-gradient-to-br from-emerald-50 to-zinc-100 text-emerald-800/50 dark:from-emerald-950/50 dark:to-zinc-800 dark:text-emerald-300/50">
                                        <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                @endif
                            </div>

                            {{-- Corps de la carte --}}
                            <div class="flex flex-1 flex-col gap-3 p-5">
                                {{-- Titre avec animation de losanges --}}
                                <div
                                    class="relative transition duration-300 ease-out will-change-transform group-hover:translate-x-4.5">
                                    <div x-data="rotatingBadge()" class="absolute top-1/2 -left-4 -translate-y-1/2">
                                        <div
                                            class="translate-x-0.5 opacity-0 transition duration-300 ease-out will-change-transform group-hover:translate-x-0 group-hover:opacity-100">
                                            <div data-rotating class="flex items-center gap-0.75">
                                                <div class="flex flex-col gap-1">
                                                    <div data-box class="size-0.75 bg-current"></div>
                                                    <div data-box class="size-0.75 bg-current"></div>
                                                </div>
                                                <div data-box class="size-0.75 bg-current"></div>
                                            </div>
                                        </div>
                                    </div>

                                @if ($project->is_pinned)
                                    <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full border border-emerald-700/20 bg-white/95 px-2.5 py-1 text-xs font-semibold text-emerald-900 dark:border-emerald-300/20 dark:bg-[#0b1713]/95 dark:text-emerald-200"><flux:icon.bookmark class="size-3.5" /> {{ __('Épinglé') }}</span>
                                @endif
                                <p
                                        class="line-clamp-2 font-outfit text-lg font-semibold leading-snug text-zinc-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">
                                        {{ $project->title }}
                                    </p>
                                </div>

                                {{-- Extrait du contenu --}}
                                <p class="line-clamp-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                    {{ $project->getPlainTextContent(120) }}
                                </p>

                                {{-- Localisation --}}
                                <div class="mt-5 flex items-center justify-between gap-3">
                                    <span class="text-sm text-zinc-500 dark:text-zinc-400 flex items-center gap-1">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        {{ $project->location ?? 'Kasaï Central' }}
                                    </span>
                                </div>
                            </div>

                            {{-- Barre d'action : statut + détails --}}
                            @php
                                $statusColors = [
                                    'completed' =>
                                        'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                    'ongoing' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                    'planned' =>
                                        'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
                                ];
                                $statusLabels = [
                                    'completed' => 'Terminé',
                                    'ongoing' => 'En cours',
                                    'planned' => 'Planifié',
                                ];
                                $colorClass = $statusColors[$project->status] ?? $statusColors['planned'];
                                $label = $statusLabels[$project->status] ?? 'Planifié';
                            @endphp

                            <div class="flex h-11 items-stretch text-sm font-medium">
                                {{-- Bloc statut avec son propre fond coloré --}}
                                <div
                                    class="inline-flex min-w-25 items-center justify-center border-r border-r-white/20 dark:border-r-zinc-700/30 px-3 {{ $colorClass }}">
                                    <span
                                        class="inline-flex items-center gap-1.5 bg-transparent dark:bg-transparent px-2.5 py-0.5 text-xs font-semibold
                         {{ $colorClass }}">
                                        {{ $label }}
                                    </span>
                                </div>

                                {{-- Bloc "Détails" avec fond émeraude indépendant --}}
                                <div
                                    class="inline-flex grow items-center justify-between gap-3 px-4
                    bg-emerald-50 text-emerald-700 transition-all duration-300 ease-out
                    group-hover:bg-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-300 dark:group-hover:bg-emerald-900/30">
                                    <span>{{ __('Détails') }}</span>
                                    <span class="transition duration-300 ease-out group-hover:translate-x-1">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3" viewBox="0 0 28 22"
                                            fill="none">
                                            <path class="fill-current"
                                                d="M1 10H5.96046e-08V12H1V10ZM27 12C27.5523 12 28 11.5523 28 11C28 10.4477 27.5523 10 27 10V12ZM18 1V5.96046e-08H16V1H18ZM26.4207 11.7774C26.9055 12.0419 27.5129 11.8632 27.7774 11.3783C28.0419 10.8935 27.8632 10.286 27.3783 10.0216L26.4207 11.7774ZM15.9999 20.8995V21.8995H17.9999V20.8995H15.9999ZM1 12H26.8994V10H1V12ZM26.8994 12H27V10H26.8994V12ZM16 1C16 2.47241 16.7953 3.87873 17.7716 5.0769C18.7678 6.29956 20.0716 7.44977 21.3383 8.42854C22.6109 9.41186 23.8784 10.2469 24.825 10.835C25.2993 11.1295 25.6952 11.3635 25.9738 11.5245C26.1131 11.605 26.2233 11.6674 26.2993 11.71C26.3374 11.7314 26.3669 11.7478 26.3873 11.7591C26.3975 11.7647 26.4055 11.7691 26.411 11.7721C26.4138 11.7737 26.416 11.7749 26.4176 11.7758C26.4184 11.7762 26.4191 11.7765 26.4196 11.7768C26.4199 11.777 26.4201 11.7771 26.4202 11.7772C26.4205 11.7773 26.4207 11.7774 26.8995 10.8995C27.3783 10.0216 27.3784 10.0217 27.3785 10.0217C27.3785 10.0217 27.3785 10.0217 27.3785 10.0217C27.3784 10.0216 27.3781 10.0215 27.3777 10.0213C27.3769 10.0208 27.3756 10.0201 27.3736 10.019C27.3697 10.0168 27.3634 10.0134 27.3549 10.0087C27.3378 9.99926 27.3118 9.98479 27.2773 9.96547C27.2084 9.92682 27.1058 9.86878 26.9745 9.79288C26.7117 9.64102 26.3342 9.41799 25.8804 9.13606C24.9708 8.57104 23.7635 7.77501 22.5612 6.84596C21.353 5.91235 20.182 4.86894 19.322 3.81356C18.4422 2.73371 18 1.77759 18 1H16ZM26.8994 11C26.5248 10.0728 26.5245 10.0729 26.5242 10.0731C26.524 10.0731 26.5237 10.0733 26.5234 10.0734C26.5228 10.0736 26.522 10.0739 26.5211 10.0743C26.5193 10.0751 26.5169 10.076 26.5138 10.0773C26.5078 10.0797 26.4994 10.0832 26.4888 10.0876C26.4674 10.0964 26.4369 10.1091 26.3979 10.1257C26.3199 10.1587 26.2077 10.2071 26.0662 10.2703C25.7834 10.3967 25.3826 10.5825 24.903 10.824C23.9463 11.3055 22.6639 12.0142 21.3751 12.919C20.0914 13.8201 18.7665 14.94 17.7546 16.2535C16.7415 17.5685 15.9999 19.1342 15.9999 20.8995H17.9999C17.9999 19.715 18.4958 18.5685 19.3389 17.4742C20.1831 16.3784 21.333 15.3922 22.5242 14.5559C23.7103 13.7232 24.9028 13.0632 25.8022 12.6104C26.2507 12.3846 26.6233 12.2119 26.8818 12.0965C27.011 12.0388 27.1115 11.9955 27.1785 11.967C27.212 11.9528 27.2371 11.9424 27.2533 11.9357C27.2613 11.9324 27.2671 11.93 27.2706 11.9286C27.2724 11.9279 27.2735 11.9274 27.2741 11.9271C27.2744 11.927 27.2745 11.927 27.2745 11.927C27.2745 11.927 27.2744 11.927 27.2744 11.927C27.2742 11.9271 27.274 11.9272 26.8994 11Z" />
                                        </svg>
                                    </span>
                                </div>
                            </div>
                        </a>
                        <button type="button" wire:click="toggleStar('{{ $project->getKey() }}')" wire:loading.attr="disabled" wire:target="toggleStar" aria-label="{{ in_array((string) $project->getKey(), $starredProjectIds, true) ? 'Retirer l’étoile de' : 'Étoiler' }} {{ $project->title }}" aria-pressed="{{ in_array((string) $project->getKey(), $starredProjectIds, true) ? 'true' : 'false' }}" class="absolute right-3 top-3 z-10 inline-flex min-h-9 items-center gap-2 rounded-lg border border-amber-300/70 bg-white/95 px-2.5 text-xs font-semibold text-amber-900 backdrop-blur transition hover:bg-amber-50 disabled:opacity-50 dark:border-amber-500/30 dark:bg-[#0b1713]/95 dark:text-amber-200 dark:hover:bg-amber-950/60">
                            <flux:icon.star class="size-3.5 {{ in_array((string) $project->getKey(), $starredProjectIds, true) ? 'fill-current' : '' }}" />
                            {{ number_format((int) $project->stars_count) }}
                        </button>
                        </article>
                        @endif
                    @empty
                        <div class="col-span-full py-16 lg:py-24">
                            <div x-data="{ shown: false }" x-intersect="shown = true"
                                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                                class="transition-all duration-300 ease-out">
                                <div
                                    class="mx-auto max-w-7xl rounded-3xl border border-dashed border-zinc-300 bg-zinc-50/60 px-8 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900/60">
                                    <div
                                        class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/30">
                                        <svg class="h-10 w-10 text-emerald-600 dark:text-emerald-400" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9.5a2 2 0 00-2-2h-2" />
                                        </svg>
                                    </div>
                                    <h3 class="text-xl font-bold text-zinc-900 dark:text-white">{{ __('Aucun projet trouvé') }}</h3>
                                    <p class="mt-2 text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">{{ __('Essayez
                                        d\'ajuster
                                        vos filtres ou votre terme de recherche.') }}</p>
                                    @if ($filter !== 'all' || $search || $sort !== 'newest')
                                        <button wire:click="clearFilters"
                                            class="mt-6 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm shadow-emerald-200 transition-all duration-200 hover:bg-emerald-700 hover:shadow-md dark:bg-emerald-500 dark:hover:bg-emerald-400 dark:shadow-emerald-900/50">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                            {{ __('Réinitialiser les filtres') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

</div>

@placeholder
    @php
        $stats = [
            'projets'   => \App\Models\Project::active()->count(),
            'en_cours'  => \App\Models\Project::active()->where('status', 'ongoing')->count(),
            'termines'  => \App\Models\Project::active()->where('status', 'completed')->count(),
        ];
        $about = app(\App\Settings\AboutSettings::class);
    @endphp
    <div class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
        <x-projects-banner :stats="$stats" :about="$about" />

        {{-- Skeleton filtres + grille --}}
        <section class="px-5 py-8 xs:px-8 md:p-10 mx-auto max-w-7xl lg:px-12 animate-pulse">
            <div class="mb-5 space-y-3">
                <div class="h-8 w-48 bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
                <div class="h-4 w-72 bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
            </div>

            <div class="flex w-full flex-col-reverse gap-3 sm:flex-row sm:items-center">
                <div class="h-10 w-24 bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
                <div class="h-10 grow bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
            </div>

            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                @for ($i = 0; $i < 6; $i++)
                    <div class="flex h-96 flex-col border border-zinc-200/50 bg-white dark:border-zinc-700/60 dark:bg-zinc-900 rounded-xl overflow-hidden">
                        <div class="aspect-video w-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="flex flex-1 flex-col gap-4 p-4">
                            <div class="h-5 w-20 bg-zinc-200 dark:bg-zinc-800 rounded-full"></div>
                            <div class="h-6 w-3/4 bg-zinc-200 dark:bg-zinc-800 rounded"></div>
                            <div class="space-y-2">
                                <div class="h-4 w-full bg-zinc-200 dark:bg-zinc-800 rounded"></div>
                                <div class="h-4 w-5/6 bg-zinc-200 dark:bg-zinc-800 rounded"></div>
                            </div>
                            <div class="mt-auto flex flex-wrap gap-2">
                                <div class="h-5 w-16 bg-zinc-200 dark:bg-zinc-800 rounded-full"></div>
                                <div class="h-5 w-20 bg-zinc-200 dark:bg-zinc-800 rounded-full"></div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </section>
    </div>
@endplaceholder
