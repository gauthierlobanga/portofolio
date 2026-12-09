<?php

use Livewire\Component;
use App\Models\Formation;
use App\Models\FormationCategory;
use App\Models\Skill;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Transition;
use Livewire\Attributes\Lazy;
use App\Settings\AboutSettings;
use Illuminate\Database\Eloquent\Builder;

new #[Lazy] #[Layout('layouts::main')] class extends Component {
    use \Livewire\WithPagination;

    protected $scrollToTop = false;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'cat')]
    public ?string $category = null;

    #[Url(as: 'niveau')]
    public ?string $niveau = null;

    #[Url(as: 'format')]
    public ?string $deliveryMode = null;

    #[Url(as: 'access')]
    public ?string $priceType = null;

    #[Url(as: 'skill')]
    public ?string $skill = null;

    #[Url(as: 'sort')]
    public string $sort = 'newest';

    #[Url(as: 'session', except: 'all')]
    public string $sessionTopic = 'all';

    public function with(): array
    {
        if (!array_key_exists($this->deliveryMode ?? '', Formation::deliveryModes())) {
            $this->deliveryMode = null;
        }

        if ($this->deliveryMode === 'in_person') {
            if (!in_array($this->sessionTopic, ['all', 'laravel', 'livewire', 'react'], true)) {
                $this->sessionTopic = 'all';
            }

            return [
                'sessions' => $this->inPersonSessionsQuery()->paginate(6),
                'nextSession' => $this->nextInPersonSession(),
            ];
        }

        $sorts = ['newest', 'oldest', 'popular', 'name-asc', 'name-desc'];
        $categories = FormationCategory::orderBy('sort_order')->get();
        $levels = Formation::published()->whereNotNull('niveau')->distinct()->orderBy('niveau')->pluck('niveau');
        $skills = Skill::query()
            ->whereHas('formationModules', fn(Builder $query): Builder => $query->where('is_active', true)->whereHas('formation', fn(Builder $formationQuery): Builder => $formationQuery->published()))
            ->orderBy('name')
            ->get(['id', 'name']);

        if (!$categories->contains('slug', $this->category)) {
            $this->category = null;
        }

        if (!$levels->contains($this->niveau)) {
            $this->niveau = null;
        }

        if (!in_array($this->priceType, ['free', 'paid'], true)) {
            $this->priceType = null;
        }

        if ($this->skill !== null && !$skills->contains(fn(Skill $option): bool => (string) $option->id === $this->skill)) {
            $this->skill = null;
        }

        if (!in_array($this->sort, $sorts, true)) {
            $this->sort = 'newest';
        }

        $formations = $this->search === '' ? $this->applyFormationFilters(Formation::query())->paginate(6) : Formation::search($this->search)->query(fn(Builder $query): Builder => $this->applyFormationFilters($query))->paginate(6);

        return [
            'formations' => $formations,
            'categories' => $categories,
            'levels' => $levels,
            'skills' => $skills,
        ];
    }

    private function applyFormationFilters(Builder $query): Builder
    {
        return $query
            ->with(['category', 'media', 'user.media'])
            ->withCount(['modules as active_modules_count' => fn(Builder $query): Builder => $query->where('is_active', true)])
            ->withExists(['modules as has_paid_modules' => fn(Builder $query): Builder => $query->where('is_active', true)->where('is_paid', true)])
            ->published()
            ->when($this->category, fn(Builder $query): Builder => $query->whereHas('category', fn(Builder $categoryQuery): Builder => $categoryQuery->where('slug', $this->category)))
            ->when($this->niveau, fn(Builder $query): Builder => $query->where('niveau', $this->niveau))
            ->when($this->deliveryMode, fn(Builder $query): Builder => $query->where('delivery_mode', $this->deliveryMode))
            ->when($this->skill, fn(Builder $query): Builder => $query->whereHas('modules', fn(Builder $moduleQuery): Builder => $moduleQuery->where('is_active', true)->whereHas('skills', fn(Builder $skillQuery): Builder => $skillQuery->whereKey($this->skill))))
            ->when(
                $this->priceType === 'paid',
                fn(Builder $query): Builder => $query->where(function (Builder $priceQuery): void {
                    $priceQuery->where('price', '>', 0)->orWhereHas('modules', fn(Builder $moduleQuery): Builder => $moduleQuery->where('is_active', true)->where('is_paid', true));
                }),
            )
            ->when($this->priceType === 'free', fn(Builder $query): Builder => $query->where(fn(Builder $priceQuery): Builder => $priceQuery->whereNull('price')->orWhere('price', '<=', 0))->whereDoesntHave('modules', fn(Builder $moduleQuery): Builder => $moduleQuery->where('is_active', true)->where('is_paid', true)))
            ->when($this->sort === 'oldest', fn(Builder $query): Builder => $query->oldest('created_at'))
            ->when($this->sort === 'name-asc', fn(Builder $query): Builder => $query->orderBy('title'))
            ->when($this->sort === 'name-desc', fn(Builder $query): Builder => $query->orderByDesc('title'))
            ->when($this->sort === 'popular', fn(Builder $query): Builder => $query->orderByDesc('views_count')->orderByDesc('created_at'))
            ->when($this->sort === 'newest', fn(Builder $query): Builder => $query->latest('created_at'));
    }

    private function inPersonSessionsQuery(): Builder
    {
        return Formation::query()
            ->withCount(['registrations as reserved_seats_count' => fn(Builder $query): Builder => $query->activeForCapacity()])
            ->published()
            ->where('delivery_mode', 'in_person')
            ->where('status', 'planned')
            ->whereDate('start_date', '>=', today())
            ->when($this->search !== '', function (Builder $query): Builder {
                return $query->where(function (Builder $searchQuery): void {
                    $searchQuery
                        ->where('title', 'like', '%' . $this->search . '%')
                        ->orWhere('subtitle', 'like', '%' . $this->search . '%')
                        ->orWhere('location', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->sessionTopic !== 'all', function (Builder $query): Builder {
                $topic = $this->sessionTopic;

                return $query->where(function (Builder $topicQuery) use ($topic): void {
                    $topicQuery->where('title', 'like', '%' . $topic . '%')->orWhereHas('category', fn(Builder $categoryQuery): Builder => $categoryQuery->where('name', 'like', '%' . $topic . '%'));
                });
            })
            ->orderBy('start_date')
            ->orderBy('sort_order');
    }

    private function nextInPersonSession(): ?Formation
    {
        return Formation::query()
            ->withCount(['registrations as reserved_seats_count' => fn(Builder $query): Builder => $query->activeForCapacity()])
            ->published()
            ->where('delivery_mode', 'in_person')
            ->where('status', 'planned')
            ->whereDate('start_date', '>=', today())
            ->orderBy('start_date')
            ->first();
    }

    public function setSessionTopic(string $topic): void
    {
        if (in_array($topic, ['all', 'laravel', 'livewire', 'react'], true)) {
            $this->sessionTopic = $topic;
            $this->resetPage();
        }
    }

    public function updatedSearch(string $value): void
    {
        $this->search = $this->normalizeSearch($value);
        $this->resetPage();
    }

    public function updatedCategory(?string $value = null): void
    {
        $this->resetPage();
    }

    public function updatedNiveau(?string $value = null): void
    {
        $this->resetPage();
    }

    public function updatedDeliveryMode(?string $value = null): void
    {
        $this->resetPage();
    }

    public function updatedPriceType(?string $value = null): void
    {
        $this->resetPage();
    }

    public function updatedSkill(?string $value = null): void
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
        $this->reset(['search', 'category', 'niveau', 'deliveryMode', 'priceType', 'skill', 'sort']);
        $this->resetPage();
    }

    public function getAboutProperty(): AboutSettings
    {
        return app(AboutSettings::class);
    }
};
?>

<div class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
    @if ($deliveryMode === 'in_person')
        <x-formations.in-person-index :sessions="$sessions" :next-session="$nextSession" :session-topic="$sessionTopic" :search="$search" />
    @else
        {{-- ========== HEADER ========== --}}
        <x-formations-banner :about="$this->about" />

        <nav class="border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-800 dark:bg-zinc-950"
            aria-label="{{ __('Format des formations') }}">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-2">
                <a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate aria-current="page"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-5 font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                    <flux:icon.computer-desktop class="size-4" /> {{ __('En ligne') }}
                </a>
                <a href="{{ route('formations.index', ['format' => 'in_person']) }}" wire:navigate
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-zinc-200 px-5 font-semibold text-zinc-700 hover:border-emerald-500 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-200 dark:hover:border-emerald-500 dark:hover:text-emerald-300">
                    <flux:icon.map-pin class="size-4" /> {{ __('En présentiel') }}
                </a>
            </div>
        </nav>

        <section class="border-b border-zinc-200 bg-white py-8 dark:border-zinc-800 dark:bg-zinc-950 sm:py-10"
            aria-label="{{ __('Les avantages des formations') }}">
            <div class="mx-auto grid max-w-7xl gap-4 px-5 sm:grid-cols-3 sm:px-8 lg:px-12">
                @foreach ([['title' => 'Cours en ligne', 'detail' => 'Accessibles à tout moment', 'icon' => 'screen'], ['title' => 'Pratique guidée', 'detail' => 'Exercices et mini-projets', 'icon' => 'code'], ['title' => 'Suivi de progression', 'detail' => 'Reprenez où vous en étiez', 'icon' => 'check']] as $feature)
                    <div
                        class="flex items-center gap-4 rounded-2xl border border-zinc-200 bg-slate-50 p-5 dark:border-zinc-800 dark:bg-zinc-900">
                        <span
                            class="grid size-14 shrink-0 place-items-center rounded-2xl border border-emerald-800/20 bg-emerald-100 text-emerald-800 dark:border-emerald-300/20 dark:bg-emerald-950/70 dark:text-emerald-300"
                            aria-hidden="true">
                            @if ($feature['icon'] === 'screen')
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8">
                                    <rect x="3" y="4" width="18" height="13" rx="1" />
                                    <path stroke-linecap="round" d="M8 21h8m-4-4v4" />
                                </svg>
                            @elseif ($feature['icon'] === 'code')
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m8 8-4 4 4 4m8-8 4 4-4 4m-3-13-2 18" />
                                </svg>
                            @else
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                </svg>
                            @endif
                        </span>
                        <span>
                            <span
                                class="block font-semibold text-zinc-950 dark:text-white">{{ $feature['title'] }}</span>
                            <span
                                class="mt-1 block text-sm text-zinc-600 dark:text-zinc-400">{{ $feature['detail'] }}</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ========== SECTION FILTRES + LISTE ========== --}}

        <section id="scroll-to-reference" data-preserve-scroll x-data="{ showFilters: false, sortOpen: false }"
            @keydown.window.slash="if (!$event.target.matches('input, textarea, select, [contenteditable]')) { $event.preventDefault(); $refs.searchInput.focus() }"
            aria-label="{{ __('Recherche et filtres des formations') }}"
            class="scroll-mt-11 px-5 py-8 xs:px-8 md:p-10 mx-auto max-w-7xl lg:px-12">

            <div class="mb-7">
                <p
                    class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-400">
                    <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    {{ __('Catalogue') }}
                </p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Choisissez
                    votre parcours') }}</h2>
                <div class="mt-5 flex flex-wrap gap-2.5" aria-label="{{ __('Filtrer par niveau') }}">
                    <button type="button" wire:click.preserve-scroll="$set('niveau', null)"
                        aria-pressed="{{ $niveau ? 'false' : 'true' }}"
                        class="rounded-full border px-4 py-2 text-sm font-semibold transition {{ $niveau ? 'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300' : 'border-emerald-700 bg-emerald-50 text-emerald-800 dark:border-emerald-500 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                        {{ __('Tous') }}
                    </button>
                    @foreach ($levels as $level)
                        <button type="button" wire:key="level-filter-{{ $level }}"
                            wire:click.preserve-scroll="$set('niveau', '{{ $level }}')"
                            aria-pressed="{{ $niveau === $level ? 'true' : 'false' }}"
                            class="rounded-full border px-4 py-2 text-sm font-semibold transition {{ $niveau === $level ? 'border-emerald-700 bg-emerald-50 text-emerald-800 dark:border-emerald-500 dark:bg-emerald-950/60 dark:text-emerald-300' : 'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300' }}">
                            {{ $level }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Barre de recherche + bouton filtres --}}
            <section class="flex w-full flex-col-reverse gap-3 sm:flex-row sm:items-center" role="search"
                aria-label="{{ __('Rechercher dans les formations') }}">
                <div class="flex items-center">
                    {{-- Bouton Filtres --}}
                    <button type="button" x-ref="filtersButton" @click="showFilters = !showFilters"
                        :aria-expanded="showFilters" aria-controls="filters-panel"
                        class="group inline-flex h-10 items-center cursor-pointer gap-2 border border-zinc-200 bg-white px-4 text-sm font-medium text-zinc-600 transition-all duration-300 ease-out hover:border-zinc-300 hover:bg-zinc-50 hover:text-zinc-800 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:border-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-zinc-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 focus-visible:ring-offset-2 active:scale-[0.97]"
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

                    {{-- Bouton Reset (affiché si au moins un filtre actif) --}}
                    <div x-show="$wire.category || $wire.niveau || $wire.deliveryMode || $wire.priceType || $wire.skill || $wire.sort !== 'newest' || $wire.search !== ''"
                        x-cloak x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="grid transition-all duration-500 ease-out">
                        <div class="flex items-center overflow-hidden">
                            <div class="px-1 transition-opacity duration-500 ease-out opacity-100">
                                <svg class="h-px w-5 text-zinc-300 dark:text-zinc-600" viewBox="0 0 20 1"
                                    fill="none">
                                    <line stroke="currentColor" y1="0.5" x2="20" y2="0.5"
                                        stroke-dasharray="4 4" />
                                </svg>
                            </div>
                            <button type="button" wire:click="clearFilters" @click="showFilters = false"
                                :inert="!$wire.category && !$wire.niveau && !$wire.deliveryMode && !$wire.priceType && !$wire
                                    .skill && $wire.sort === 'newest' && $wire.search === ''"
                                :aria-hidden="!$wire.category && !$wire.niveau && !$wire.deliveryMode && !$wire.priceType && !$wire
                                    .skill && $wire.sort === 'newest' && $wire.search === ''"
                                class="group inline-flex h-10 items-center justify-center gap-1.5 border border-zinc-200 bg-white px-3 text-sm font-medium text-zinc-600 shadow-sm transition-all duration-300 ease-out hover:border-red-300 hover:bg-red-50 hover:text-red-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:border-red-800 dark:hover:bg-red-900/20 dark:hover:text-red-400 active:scale-[0.97]">
                                <svg class="size-4 transition-transform duration-300 group-hover:rotate-180"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>{{ __('Réinitialiser') }}</span>
                                <span
                                    class="inline-grid h-5 min-w-5 place-items-center rounded-full bg-emerald-500 px-1 text-xs font-bold text-white"
                                    x-text="($wire.category ? 1 : 0) + ($wire.niveau ? 1 : 0) + ($wire.deliveryMode ? 1 : 0) + ($wire.priceType ? 1 : 0) + ($wire.skill ? 1 : 0) + ($wire.sort !== 'newest' ? 1 : 0) + ($wire.search !== '' ? 1 : 0)"></span>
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
                        <input autocomplete="off" id="formation-search" type="search" enterkeyhint="search"
                            class="h-full w-full border-0 bg-transparent pl-10 pr-12 text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-100 dark:placeholder:text-zinc-500"
                            wire:model.live.debounce.250ms.preserve-scroll="search" x-ref="searchInput"
                            placeholder="{{ __('Rechercher une formation...') }}" aria-label="{{ __('Rechercher une formation') }}">
                        <button x-cloak x-show="$wire.search !== ''"
                            @click="$wire.set('search', ''); $nextTick(() => $refs.searchInput?.focus())"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 scale-75"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-75"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-zinc-400 transition-colors hover:text-zinc-600 dark:hover:text-zinc-300"
                            aria-label="{{ __('Effacer la recherche') }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                        <span wire:loading.delay
                            wire:target="search,category,niveau,deliveryMode,priceType,skill,sort,clearFilters,gotoPage,nextPage,previousPage"
                            class="pointer-events-none absolute right-10 inline-flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400"
                            aria-live="polite">
                            <span class="size-3 animate-spin rounded-full border-2 border-current border-r-transparent"
                                aria-hidden="true"></span>
                            <span class="sr-only">{{ __('Recherche en cours') }}</span>
                        </span>
                    </div>
                </div>
            </section>

            {{-- Panneau de filtre (catégories) --}}
            <div x-cloak id="filters-panel" x-show="showFilters" x-collapse style="display: none">
                <div class="mt-5 flex flex-col gap-4">
                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Catégorie :') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click.preserve-scroll="$set('category', null)"
                                class="cursor-pointer select-none rounded px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95"
                                :class="!$wire.category ?
                                    'bg-emerald-500 text-white shadow-sm shadow-emerald-500/20 hover:bg-emerald-600' :
                                    'bg-zinc-50 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                                {{ __('Toutes') }}
                            </button>

                            @foreach ($categories as $cat)
                                <button type="button" wire:key="cat-{{ $cat->id }}"
                                    wire:click.preserve-scroll="$set('category', '{{ $cat->slug }}')"
                                    class="cursor-pointer select-none rounded px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95 shadow-sm hover:shadow-md"
                                    :class="$wire.category === '{{ $cat->slug }}' ?
                                        'bg-emerald-500 text-white shadow-emerald-500/20 hover:bg-emerald-600' :
                                        'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                                    {{ $cat->localized('name') }}
                                </button>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Niveau :') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click.preserve-scroll="$set('niveau', null)"
                                class="cursor-pointer select-none rounded px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95"
                                :class="!$wire.niveau ?
                                    'bg-emerald-500 text-white shadow-sm shadow-emerald-500/20 hover:bg-emerald-600' :
                                    'bg-zinc-50 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                                {{ __('Tous') }}
                            </button>

                            @foreach ($levels as $lvl)
                                <button type="button" wire:key="lvl-{{ $lvl }}"
                                    wire:click.preserve-scroll="$set('niveau', '{{ $lvl }}')"
                                    class="cursor-pointer select-none rounded px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95 shadow-sm hover:shadow-md"
                                    :class="$wire.niveau === '{{ $lvl }}' ?
                                        'bg-emerald-500 text-white shadow-emerald-500/20 hover:bg-emerald-600' :
                                        'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                                    {{ $lvl }}
                                </button>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Format :') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click.preserve-scroll="$set('deliveryMode', null)"
                                class="rounded border px-4 py-2 text-sm font-medium transition-colors"
                                :class="!$wire.deliveryMode ?
                                    'border-emerald-500 bg-emerald-50 text-emerald-700 dark:border-emerald-400 dark:bg-emerald-900/30 dark:text-emerald-300' :
                                    'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'">
                                {{ __('Tous les formats') }}
                            </button>
                            @foreach (\App\Models\Formation::deliveryModes() as $value => $label)
                                <button type="button" wire:key="format-{{ $value }}"
                                    wire:click.preserve-scroll="$set('deliveryMode', '{{ $value }}')"
                                    class="rounded border px-4 py-2 text-sm font-medium transition-colors"
                                    :class="$wire.deliveryMode === '{{ $value }}' ?
                                        'border-emerald-500 bg-emerald-50 text-emerald-700 dark:border-emerald-400 dark:bg-emerald-900/30 dark:text-emerald-300' :
                                        'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Accès :') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click.preserve-scroll="$set('priceType', null)"
                                class="rounded border px-4 py-2 text-sm font-medium transition-colors"
                                :class="!$wire.priceType ?
                                    'border-emerald-500 bg-emerald-50 text-emerald-700 dark:border-emerald-400 dark:bg-emerald-900/30 dark:text-emerald-300' :
                                    'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'">
                                {{ __('Tous les tarifs') }}
                            </button>
                            <button type="button" wire:click.preserve-scroll="$set('priceType', 'free')"
                                class="rounded border px-4 py-2 text-sm font-medium transition-colors"
                                :class="$wire.priceType === 'free' ?
                                    'border-emerald-500 bg-emerald-50 text-emerald-700 dark:border-emerald-400 dark:bg-emerald-900/30 dark:text-emerald-300' :
                                    'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'">
                                {{ __('Gratuit') }}
                            </button>
                            <button type="button" wire:click.preserve-scroll="$set('priceType', 'paid')"
                                class="rounded border px-4 py-2 text-sm font-medium transition-colors"
                                :class="$wire.priceType === 'paid' ?
                                    'border-emerald-500 bg-emerald-50 text-emerald-700 dark:border-emerald-400 dark:bg-emerald-900/30 dark:text-emerald-300' :
                                    'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-300 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'">
                                {{ __('Payant ou avec options payantes') }}
                            </button>
                        </div>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Les formations avec des modules à
                            l’achat
                            séparé apparaissent dans les options payantes.') }}</p>
                    </fieldset>

                    <fieldset class="max-w-md">
                        <x-responsive-select id="formation-skill-filter" label="{{ __('Compétence à développer') }}"
                            model="skill" :value="$skill" :options="['' => 'Toutes les compétences'] +
                                $skills
                                    ->mapWithKeys(fn($skillOption) => [(string) $skillOption->id => $skillOption->name])
                                    ->all()" searchable />
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Trier par :') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ([
        'newest' => 'Plus récents',
        'oldest' => 'Plus anciens',
        'popular' => 'Populaires',
        'name-asc' => 'Titre A→Z',
        'name-desc' => 'Titre Z→A',
    ] as $value => $label)
                                <button type="button" wire:key="sort-{{ $value }}"
                                    wire:click.preserve-scroll="$set('sort', '{{ $value }}')"
                                    class="rounded border px-4 py-2 text-sm font-medium transition-all duration-200"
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
                    {{ $formations->links('pagination::custom') }}
                </nav>
            </div>

            {{-- ========== SECTION GRILLE  ========== --}}
            <div id="formations-list" wire:loading.class="opacity-50 pointer-events-none"
                wire:target="search,category,niveau,deliveryMode,priceType,skill,sort,clearFilters,gotoPage,nextPage,previousPage"
                wire:transition
                class="mt-5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 auto-rows-fr items-start gap-4 transition-opacity duration-300"
                aria-label="{{ __('Liste des formations') }}">
                @forelse ($formations as $formation)
                    <a wire:navigate href="{{ route('formations.show', $formation) }}"
                        class="group relative flex h-full flex-col overflow-hidden rounded border border-zinc-200 bg-white shadow-sm shadow-zinc-950/3 transition duration-200 hover:border-emerald-300 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:border-zinc-700/70 dark:bg-zinc-900 dark:hover:border-emerald-700 dark:focus-visible:ring-offset-zinc-950"
                        wire:key="formation-{{ $formation->id }}" aria-label="{{ $formation->localized('title') }}">

                        {{-- Corps de la carte --}}
                        <div class="flex flex-1 flex-col gap-2 p-4">
                            <div class="flex items-start gap-3">
                                <div class="size-20 shrink-0">
                                    <div
                                        class="flex size-full items-center justify-center overflow-hidden rounded-xl text-emerald-600 dark:text-emerald-400">
                                        @if ($formation->hasMedia('gallery'))
                                            <img loading="lazy" decoding="async"
                                                src="{{ $formation->getFirstMediaUrl('gallery') }}"
                                                alt="{{ $formation->localized('title') }}" class="size-full object-contain" />
                                        @else
                                            <svg class="h-10 w-10" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="1.5"
                                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                            </svg>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex flex-col gap-1.5 pt-1">
                                    @if ($formation->category)
                                        <span
                                            class="text-[11px] font-semibold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">
                                            {{ $formation->category->localized('name') }}
                                        </span>
                                    @endif
                                    @if ($formation->niveau)
                                        <span
                                            class="inline-flex items-center rounded bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700 w-fit">
                                            {{ $formation->niveau }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <h3
                                class="mt-2 line-clamp-2 text-lg font-semibold leading-snug text-zinc-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">
                                {{ $formation->localized('title') }}
                            </h3>

                            <p class="line-clamp-3 flex-1 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                {{ $formation->localizedPlainText('excerpt', 100) ?: $formation->localizedPlainText('content', 100) }}
                            </p>

                            <div
                                class="mt-4 flex flex-wrap items-center gap-4 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-zinc-400 dark:text-zinc-500" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    {{ $formation->active_modules_count }}
                                    {{ $formation->active_modules_count === 1 ? 'module' : 'modules' }}
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <flux:icon.computer-desktop class="size-4 text-zinc-400 dark:text-zinc-500" />
                                    {{ $formation->delivery_mode_label }}
                                </span>
                                {{-- @if ($formation->duration)
                                    <span class="inline-flex items-center gap-1.5">
                                        <flux:icon.clock class="size-4 text-zinc-400 dark:text-zinc-500" />
                                        {{ $formation->duration }}
                                    </span>
                                @endif
                                @if ($formation->start_date)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-4 w-4 text-zinc-400 dark:text-zinc-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        {{ $formation->start_date->translatedFormat('d M Y') }}
                                    </span>
                                @endif --}}
                            </div>

                            @if ($formation->user)
                                <div class="mt-1 flex items-center justify-between gap-2 border-t border-zinc-100 pt-3 text-xs dark:border-zinc-800">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <x-user-avatar :user="$formation->user" size="size-7" />
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-zinc-800 dark:text-zinc-200">{{ $formation->user->name }}</p>
                                            @if (filled($formation->user->professional_title))
                                                <p class="truncate text-[11px] text-zinc-500 dark:text-zinc-400">{{ $formation->user->professional_title }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full border border-emerald-500/25 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        {{ __('Formateur') }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Barre inférieure (statut + bouton) --}}
                        <div class="flex h-11 items-stretch text-sm font-medium">
                            <div
                                class="inline-flex min-w-25 items-center justify-center border-r border-r-white/20 dark:border-r-zinc-700/30 px-3 bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                <span
                                    class="inline-flex items-center gap-1.5 bg-transparent px-1 py-0.5 text-xs font-semibold">
                                    {{ match ($formation->status) {
                                        'planned' => 'Planifié',
                                        'ongoing' => 'En cours',
                                        'completed' => 'Terminé',
                                        default => $formation->status,
                                    } }}
                                </span>
                            </div>
                            <div
                                class="inline-flex grow items-center justify-between gap-3 px-4 bg-emerald-50 text-emerald-700 transition-all duration-300 ease-out group-hover:bg-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-300 dark:group-hover:bg-emerald-900/30">
                                <span>{{ __('Voir les détails') }}</span>
                                <span class="transition duration-300 ease-out group-hover:translate-x-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 28 22"
                                        fill="none">
                                        <path class="fill-current"
                                            d="M1 10H5.96046e-08V12H1V10ZM27 12C27.5523 12 28 11.5523 28 11C28 10.4477 27.5523 10 27 10V12ZM18 1V5.96046e-08H16V1H18ZM26.4207 11.7774C26.9055 12.0419 27.5129 11.8632 27.7774 11.3783C28.0419 10.8935 27.8632 10.286 27.3783 10.0216L26.4207 11.7774ZM15.9999 20.8995V21.8995H17.9999V20.8995H15.9999ZM1 12H26.8994V10H1V12ZM26.8994 12H27V10H26.8994V12ZM16 1C16 2.47241 16.7953 3.87873 17.7716 5.0769C18.7678 6.29956 20.0716 7.44977 21.3383 8.42854C22.6109 9.41186 23.8784 10.2469 24.825 10.835C25.2993 11.1295 25.6952 11.3635 25.9738 11.5245C26.1131 11.605 26.2233 11.6674 26.2993 11.71C26.3374 11.7314 26.3669 11.7478 26.3873 11.7591C26.3975 11.7647 26.4055 11.7691 26.411 11.7721C26.4138 11.7737 26.416 11.7749 26.4176 11.7758C26.4184 11.7762 26.4191 11.7765 26.4196 11.7768C26.4199 11.777 26.4201 11.7771 26.4202 11.7772C26.4205 11.7773 26.4207 11.7774 26.8995 10.8995C27.3783 10.0216 27.3784 10.0217 27.3785 10.0217C27.3785 10.0217 27.3785 10.0217 27.3785 10.0217C27.3784 10.0216 27.3781 10.0215 27.3777 10.0213C27.3769 10.0208 27.3756 10.0201 27.3736 10.019C27.3697 10.0168 27.3634 10.0134 27.3549 10.0087C27.3378 9.99926 27.3118 9.98479 27.2773 9.96547C27.2084 9.92682 27.1058 9.86878 26.9745 9.79288C26.7117 9.64102 26.3342 9.41799 25.8804 9.13606C24.9708 8.57104 23.7635 7.77501 22.5612 6.84596C21.353 5.91235 20.182 4.86894 19.322 3.81356C18.4422 2.73371 18 1.77759 18 1H16ZM26.8994 11C26.5248 10.0728 26.5245 10.0729 26.5242 10.0731C26.524 10.0731 26.5237 10.0733 26.5234 10.0734C26.5228 10.0736 26.522 10.0739 26.5211 10.0743C26.5193 10.0751 26.5169 10.076 26.5138 10.0773C26.5078 10.0797 26.4994 10.0832 26.4888 10.0876C26.4674 10.0964 26.4369 10.1091 26.3979 10.1257C26.3199 10.1587 26.2077 10.2071 26.0662 10.2703C25.7834 10.3967 25.3826 10.5825 24.903 10.824C23.9463 11.3055 22.6639 12.0142 21.3751 12.919C20.0914 13.8201 18.7665 14.94 17.7546 16.2535C16.7415 17.5685 15.9999 19.1342 15.9999 20.8995H17.9999C17.9999 19.715 18.4958 18.5685 19.3389 17.4742C20.1831 16.3784 21.333 15.3922 22.5242 14.5559C23.7103 13.7232 24.9028 13.0632 25.8022 12.6104C26.2507 12.3846 26.6233 12.2119 26.8818 12.0965C27.011 12.0388 27.1115 11.9955 27.1785 11.967C27.212 11.9528 27.2371 11.9424 27.2533 11.9357C27.2613 11.9324 27.2671 11.93 27.2706 11.9286C27.2724 11.9279 27.2735 11.9274 27.2741 11.9271C27.2744 11.927 27.2745 11.927 27.2745 11.927C27.2745 11.927 27.2744 11.927 27.2744 11.927C27.2742 11.9271 27.274 11.9272 26.8994 11Z" />
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </a>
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
                                <h3 class="text-xl font-bold text-zinc-900 dark:text-white">{{ __('Aucune formation trouvée') }}
                                </h3>
                                <p class="mt-2 text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">
                                    {{ __('Essayez d\'ajuster votre recherche ou vos filtres.') }}
                                </p>
                                @if ($search || $category || $niveau || $deliveryMode || $priceType || $skill || $sort !== 'newest')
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

        </section>

        <section
            class="border-t border-zinc-200 bg-emerald-50/70 px-5 py-16 dark:border-zinc-800 dark:bg-emerald-950/10 sm:px-8 sm:py-20 lg:px-12"
            aria-labelledby="formation-steps-heading">
            <div class="mx-auto max-w-7xl">
                <p
                    class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-400">
                    <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    {{ __('Fonctionnement') }}
                </p>
                <h2 id="formation-steps-heading"
                    class="mt-3 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Comment ça
                    marche') }}</h2>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([['number' => '01', 'title' => 'Créez votre compte', 'detail' => 'Inscrivez-vous pour accéder à votre espace personnel d’apprentissage.'], ['number' => '02', 'title' => 'Choisissez un parcours', 'detail' => 'Sélectionnez la formation qui correspond à votre niveau et à votre objectif.'], ['number' => '03', 'title' => 'Apprenez et pratiquez', 'detail' => 'Suivez les leçons, faites les exercices et construisez vos propres projets.'], ['number' => '04', 'title' => 'Suivez votre progression', 'detail' => 'Retrouvez vos cours en cours et reprenez exactement là où vous vous êtes arrêté.']] as $step)
                        <article
                            class="min-h-60 rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900 sm:p-7">
                            <span
                                class="font-mono text-sm font-semibold text-emerald-700 dark:text-emerald-400">{{ $step['number'] }}</span>
                            <h3 class="mt-5 text-xl font-semibold leading-snug text-zinc-950 dark:text-white">
                                {{ $step['title'] }}</h3>
                            <p class="mt-3 leading-7 text-zinc-600 dark:text-zinc-300">{{ $step['detail'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="px-5 py-16 sm:px-8 sm:py-20 lg:px-12" aria-labelledby="learner-login-heading">
            <div
                class="relative mx-auto grid max-w-7xl overflow-hidden rounded-3xl border border-zinc-200 bg-white px-6 py-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:px-10 sm:py-12 lg:grid-cols-2 lg:items-center lg:gap-12 lg:px-14 lg:py-14">
                <div aria-hidden="true"
                    class="pointer-events-none absolute -bottom-56 -left-40 size-120 rounded-full border border-emerald-700/10 dark:border-emerald-400/10">
                </div>
                <div class="relative z-10">
                    <p
                        class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-400">
                        <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        {{ __('Espace apprenant') }}
                    </p>
                    <h2 id="learner-login-heading"
                        class="mt-3 max-w-xl text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">
                        {{ __('Déjà inscrit ?') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('Reprenez vos cours.') }}</span>
                    </h2>
                    <p class="mt-4 max-w-xl text-base leading-7 text-zinc-600 dark:text-zinc-300">
                        {{ __('Connectez-vous pour retrouver vos formations, votre progression et vos exercices.') }}
                    </p>
                </div>

                <div class="relative z-10 mt-8 lg:mt-0">
                    @auth
                        <a href="{{ route('learners.index') }}" wire:navigate
                            class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                            {{ __('Accéder à mon espace apprenant') }}
                        </a>
                    @else
                        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label for="learner-email"
                                    class="mb-2 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">{{ __('Adresse
                                    e-mail') }}</label>
                                <input id="learner-email" type="email" name="email" value="{{ old('email') }}"
                                    autocomplete="username" required
                                    class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3.5 text-base text-zinc-900 placeholder:text-zinc-400 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:placeholder:text-zinc-500 dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                @error('email')
                                    <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="learner-password"
                                    class="mb-2 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">{{ __('Mot de
                                    passe') }}</label>
                                <input id="learner-password" type="password" name="password"
                                    autocomplete="current-password" required
                                    class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3.5 text-base text-zinc-900 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15">
                                @error('password')
                                    <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex justify-end">
                                <a href="{{ route('password.request') }}"
                                    class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">{{ __('Mot
                                    de passe oublié ?') }}</a>
                            </div>
                            <button type="submit"
                                class="min-h-12 w-full rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                {{ __('Se connecter') }}
                            </button>
                            <p class="pt-1 text-center text-sm text-zinc-600 dark:text-zinc-400">
                                {{ __('Pas encore de compte ?') }} <a href="{{ route('register') }}" wire:navigate
                                    class="font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">{{ __('Créer
                                    un compte') }}</a>
                            </p>
                        </form>
                    @endauth
                </div>
            </div>
        </section>

    @endif
</div>

@placeholder
    @php
        $stats = [
            'Formations' => \App\Models\Formation::published()->count(),
            'Catégories' => \App\Models\FormationCategory::count(),
            'Niveaux' => \App\Models\Formation::published()->distinct()->count(),
        ];
        $about = app(\App\Settings\AboutSettings::class);
    @endphp
    <div class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
        <x-formations-banner :about="$about" />

        {{-- Skeleton pour la zone Filtres + Liste --}}
        <section class="px-5 py-8 xs:px-8 md:p-10 mx-auto max-w-7xl lg:px-12 animate-pulse">
            <div class="mb-5 space-y-3">
                <div class="h-8 w-48 bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
                <div class="h-4 w-72 bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
            </div>

            <div class="flex w-full flex-col-reverse gap-3 sm:flex-row sm:items-center">
                <div class="h-10 w-24 bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
                <div class="h-10 grow bg-zinc-200 dark:bg-zinc-800 rounded-lg"></div>
            </div>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-7">
                @for ($i = 0; $i < 8; $i++)
                    <div
                        class="flex h-96 flex-col border border-zinc-200/50 bg-white dark:border-zinc-700/60 dark:bg-zinc-900 rounded-xl overflow-hidden">
                        <div class="aspect-video w-full bg-zinc-200 dark:bg-zinc-800"></div>
                        <div class="flex flex-1 flex-col gap-4 p-4">
                            <div class="h-6 w-3/4 bg-zinc-200 dark:bg-zinc-800 rounded"></div>
                            <div class="space-y-2">
                                <div class="h-4 w-full bg-zinc-200 dark:bg-zinc-800 rounded"></div>
                                <div class="h-4 w-5/6 bg-zinc-200 dark:bg-zinc-800 rounded"></div>
                            </div>
                            <div class="mt-auto flex items-center justify-between">
                                <div class="h-4 w-20 bg-zinc-200 dark:bg-zinc-800 rounded"></div>
                                <div class="h-6 w-16 bg-zinc-200 dark:bg-zinc-800 rounded-full"></div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </section>
    </div>
@endplaceholder
