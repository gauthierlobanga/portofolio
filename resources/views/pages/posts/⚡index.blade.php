<?php

use Livewire\Component;
use App\Support\SearchTerm;
use App\Models\Post;
use App\Models\PostCategory;
use App\Actions\Newsletter\SubscribeToNewsletter;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Transition;
use Livewire\Attributes\Lazy;
use Livewire\WithPagination;
use App\Settings\AboutSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;

new #[Lazy] #[Layout('layouts::main')] class extends Component {
    use \Livewire\WithPagination;

    protected $scrollToTop = false;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'cat')]
    public ?string $category = null;

    #[Url(as: 'sort')]
    public string $sort = 'newest';

    #[Validate('required|email:rfc|max:254', message: 'Veuillez entrer une adresse e-mail valide.', as: 'adresse e-mail')]
    public string $newsletterEmail = '';

    public bool $newsletterSubscribed = false;

    public function mount(): void
    {
        $this->search = SearchTerm::normalize($this->search);
    }

    public function with(): array
    {
        $sorts = ['newest', 'oldest', 'popular', 'name-asc', 'name-desc'];
        $categories = PostCategory::actifs()->get();
        $this->search = SearchTerm::normalize($this->search);

        if (!$categories->contains('slug', $this->category)) {
            $this->category = null;
        }

        if (!in_array($this->sort, $sorts, true)) {
            $this->sort = 'newest';
        }

        $isDefaultListing = $this->search === '' && $this->category === null && $this->sort === 'newest';
        $selectedFeaturedPost = $isDefaultListing
            ? Post::with(['user.media', 'categories', 'media'])
                    ->published()
                    ->pinned()
                    ->latest('published_at')
                    ->first() ??
                Post::with(['user.media', 'categories', 'media'])
                    ->published()
                    ->latest('published_at')
                    ->first()
            : null;
        $featuredPost = $this->getPage() === 1 ? $selectedFeaturedPost : null;

        $posts = $this->search === '' ? $this->applyPostFilters(Post::query(), $selectedFeaturedPost?->id)->paginate(9) : Post::search($this->search)->query(fn(Builder $query): Builder => $this->applyPostFilters($query))->paginate(9);

        return [
            'posts' => $posts,
            'categories' => $categories,
            'featuredPost' => $featuredPost,
        ];
    }

    private function applyPostFilters(Builder $query, ?string $excludedPostId = null): Builder
    {
        return $query
            ->with(['user.media', 'categories', 'media'])
            ->published()
            ->when($excludedPostId, fn(Builder $query): Builder => $query->where('id', '!=', $excludedPostId))
            ->when($this->category, fn(Builder $query): Builder => $query->whereHas('categories', fn(Builder $categoryQuery): Builder => $categoryQuery->where('slug', $this->category)))
            ->when($this->sort === 'oldest', fn(Builder $query): Builder => $query->oldest('published_at'))
            ->when($this->sort === 'popular', fn(Builder $query): Builder => $query->orderByDesc('views_count'))
            ->when($this->sort === 'name-asc', fn(Builder $query): Builder => $query->orderBy('title'))
            ->when($this->sort === 'name-desc', fn(Builder $query): Builder => $query->orderByDesc('title'))
            ->when($this->sort === 'newest', fn(Builder $query): Builder => $query->latest('published_at'));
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

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function subscribeToNewsletter(SubscribeToNewsletter $subscribeToNewsletter): void
    {
        $this->newsletterEmail = Str::lower(trim($this->newsletterEmail));
        $validated = $this->validate();

        $subscribeToNewsletter($validated['newsletterEmail'], 'formulaire', 'blog_index');

        $this->reset('newsletterEmail');
        $this->newsletterSubscribed = true;

        Flux::toast(heading: 'Demande prise en compte', text: 'Si cette adresse peut être inscrite, un courriel de confirmation sera envoyé.', variant: 'success');
    }

    private function normalizeSearch(string $value): string
    {
        return SearchTerm::normalize($value);
    }

    #[Transition(skip: true)]
    public function clearFilters(): void
    {
        $this->reset(['search', 'category', 'sort']);
        $this->resetPage();
    }

    public function getStatsProperty(): array
    {
        return [
            'Articles' => Post::published()->count(),
            'Catégories' => PostCategory::count(),
            'Auteurs' => Post::published()->distinct('user_id')->count('user_id'),
        ];
    }

    public function getAboutProperty(): AboutSettings
    {
        return app(AboutSettings::class);
    }
};
?>

<div class="gaudev-shared-design min-h-screen bg-[#f4faf8] text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef]">
    {{-- ========== HEADER ========== --}}
    <x-posts-banner :stats="$this->stats" :about="$this->about" />

    @if ($featuredPost)
        <section wire:key="posts-featured-{{ $featuredPost->id }}"
            class="mx-auto max-w-7xl px-5 py-10 sm:px-8 lg:px-8" aria-labelledby="featured-post-heading">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p
                        class="inline-flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                        <span class="h-px w-6 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        {{ __('Sélection éditoriale') }}
                    </p>
                    <h2 id="featured-post-heading"
                        class="mt-2 text-2xl font-bold tracking-tight text-[#10231c] dark:text-white sm:text-3xl">
                        {{ __('Actualité à la une') }}
                    </h2>
                </div>
                <a href="{{ route('posts.index') }}#scroll-to-reference" wire:navigate
                    class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">
                    {{ __('Tous les articles') }} <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                </a>
            </div>

            <a href="{{ route('posts.show', $featuredPost) }}" wire:navigate
                class="group grid overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white transition-colors hover:border-emerald-500/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/35 lg:grid-cols-2"
                aria-label="Lire l’article : {{ $featuredPost->title }}">
                <div
                    class="relative min-h-64 overflow-hidden bg-[#f8fbf9] dark:bg-[#08120f] sm:min-h-80 lg:min-h-[24rem]">
                    @if ($featuredPost->hasMedia('featured'))
                        <img loading="eager" decoding="async"
                            src="{{ $featuredPost->getFeaturedImageUrl('medium') }}"
                            alt="{{ $featuredPost->title }}"
                            class="absolute inset-0 h-full w-full object-contain transition-opacity duration-300 group-hover:opacity-95" />
                    @else
                        <div
                            class="absolute inset-0 grid place-items-center bg-[#eaf5ef] dark:bg-[#091712]">
                            <span
                                class="font-mono text-6xl font-semibold tracking-tight text-emerald-700/80 dark:text-emerald-400/80"
                                aria-hidden="true">&lt;/&gt;</span>
                        </div>
                    @endif
                    <span
                        class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-xs border border-white/20 bg-zinc-950/85 px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-white backdrop-blur-sm dark:bg-emerald-400 dark:text-zinc-950">
                        <flux:icon.star class="size-3.5" aria-hidden="true" />
                        {{ __('À la une') }}
                    </span>
                </div>

                <div class="flex flex-col justify-center gap-4 p-6 sm:p-8 lg:p-10">
                    <div class="flex flex-wrap items-center gap-3 text-sm text-[#64776f] dark:text-[#91a89f]">
                        @if ($featuredPost->categories->isNotEmpty())
                            <span
                                class="rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                {{ $featuredPost->categories->first()->nom }}
                            </span>
                        @endif
                        <time datetime="{{ $featuredPost->published_at?->toIso8601String() }}">
                            {{ $featuredPost->published_at?->translatedFormat('d F Y') ?? $featuredPost->created_at->translatedFormat('d F Y') }}
                        </time>
                        @if ($featuredPost->reading_time)
                            <span aria-hidden="true">·</span>
                            <span>{{ $featuredPost->reading_time }} min de lecture</span>
                        @endif
                    </div>

                    <h3
                        class="font-outfit text-2xl font-bold leading-tight tracking-tight text-[#10231c] transition-colors group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300 sm:text-3xl">
                        {{ $featuredPost->title }}
                    </h3>
                    <p class="max-w-2xl text-sm leading-7 text-[#566b62] dark:text-[#a4b9b1] sm:text-base">
                        {{ $featuredPost->localizedPlainText('excerpt', 260) ?: $featuredPost->localizedPlainText('content', 260) }}
                    </p>
                    <span
                        class="mt-1 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                        {{ __('Lire l’article') }} <flux:icon.arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                    </span>
                </div>
            </a>
        </section>
    @endif

    {{-- ========== SECTION FILTRES + LISTE ========== --}}

    <section wire:key="posts-list-section" x-cloak id="scroll-to-reference" data-preserve-scroll x-data="{ showFilters: false, sortOpen: false }"
        @keydown.window.slash="if (!$event.target.matches('input, textarea, select, [contenteditable]')) { $event.preventDefault(); $refs.searchInput.focus() }"
        aria-label="{{ __('Recherche et filtres des articles') }}"
        class="mx-auto max-w-7xl scroll-mt-11 px-5 py-8 sm:px-8 lg:px-8">

        <div class="mb-5">
            <h2 class="text-2xl font-bold text-[#10231c] dark:text-white">{{ __('Tous les articles') }}</h2>
            <p class="text-sm text-[#64776f] dark:text-[#91a89f]">
                {{ __('Parcourez les actualités et publications de GauDev') }}</p>
        </div>

        {{-- Barre de recherche + bouton filtres --}}
        <section class="flex w-full flex-col-reverse gap-3 sm:flex-row-reverse sm:items-center" role="search"
            aria-label="{{ __('Rechercher dans les articles') }}">
            <div class="flex shrink-0 items-center gap-2">
                <button x-cloak type="button" x-ref="filtersButton" @click="showFilters = !showFilters"
                    :aria-expanded="showFilters" aria-controls="filters-panel"
                    class="inline-flex h-12 items-center gap-2 rounded-xl border border-[#d2e1d8] bg-white px-4 text-sm font-semibold text-[#28463a] shadow-sm transition hover:border-emerald-600/45 hover:bg-emerald-50/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/35 dark:border-[#20362d] dark:bg-[#0b1711] dark:text-[#d7e6df] dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                    <flux:icon.funnel class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                    <span>{{ __('Filtres') }}</span>
                    <span x-cloak x-show="$wire.category" class="grid size-5 place-items-center rounded-full bg-emerald-700 text-[11px] font-bold text-white dark:bg-emerald-400 dark:text-[#07130e]">1</span>
                </button>

                <button type="button" x-cloak
                    x-show="$wire.category || $wire.sort !== 'newest' || $wire.search !== ''"
                    wire:click="clearFilters" @click="showFilters = false"
                    class="inline-flex h-12 items-center gap-2 rounded-xl border border-[#d2e1d8] bg-white px-3.5 text-sm font-semibold text-[#52665b] transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/30 dark:border-[#20362d] dark:bg-[#0b1711] dark:text-[#a8bbb1] dark:hover:border-rose-400/30 dark:hover:bg-rose-400/10 dark:hover:text-rose-200">
                    <flux:icon.x-mark class="size-4" aria-hidden="true" />
                    <span>{{ __('Effacer') }}</span>
                    <span class="grid size-5 place-items-center rounded-full bg-emerald-700 px-1 text-[11px] font-bold text-white dark:bg-emerald-400 dark:text-[#07130e]" x-text="($wire.category ? 1 : 0) + ($wire.sort !== 'newest' ? 1 : 0) + ($wire.search !== '' ? 1 : 0)"></span>
                </button>
            </div>

            <div class="min-w-0 grow">
                <x-public-search-field id="post-search" :label="__('Rechercher un article')" :placeholder="__('Rechercher un article…')" :clearable="false" target="search,category,sort,clearFilters,gotoPage,nextPage,previousPage" />
            </div>
        </section>

        {{-- Panneau de filtre (catégories) --}}
        <div x-cloak id="filters-panel" x-show="showFilters" x-collapse style="display: none">
            <div class="mt-5 flex flex-col gap-4">
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Catégorie :') }}
                    </legend>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click.preserve-scroll="$set('category', null)"
                            class="cursor-pointer select-none px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95"
                            :class="!$wire.category ?
                                'bg-emerald-500 text-white shadow-emerald-500/20 hover:bg-emerald-600' :
                                'bg-zinc-50 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                            {{ __('Toutes') }}
                        </button>

                        @foreach ($categories as $cat)
                            <button type="button"
                                wire:click.preserve-scroll="$set('category', '{{ $cat->slug }}')"
                                class="cursor-pointer select-none px-4 py-2 text-sm font-medium transition-all duration-300 ease-out active:scale-95"
                                :class="$wire.category === '{{ $cat->slug }}' ?
                                    'bg-emerald-500 text-white shadow-emerald-500/20 hover:bg-emerald-600' :
                                    'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 hover:text-zinc-800 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'">
                                {{ $cat->localized('nom') }}
                            </button>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ __('Trier par :') }}
                    </legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([
        'newest' => 'Plus récents',
        'oldest' => 'Plus anciens',
        'popular' => 'Populaires',
        'name-asc' => 'Titre A→Z',
        'name-desc' => 'Titre Z→A',
    ] as $value => $label)
                            <button type="button" wire:click.preserve-scroll="$set('sort', '{{ $value }}')"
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
                {{ $posts->links('pagination::custom') }}
            </nav>
        </div>
        {{-- Grille des articles --}}
        <div wire:loading.class="opacity-50 pointer-events-none"
            wire:target="search,category,sort,clearFilters,gotoPage,nextPage,previousPage"
            class="mt-5 transition-opacity duration-300 min-h-136" aria-label="{{ __('Liste des articles') }}">
            <div wire:transition="cards-grid"
                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 items-start gap-4">
                @forelse ($posts as $post)
                    <a href="{{ route('posts.show', $post) }}" wire:navigate
                        class="group relative flex h-full flex-col overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white transition-colors hover:border-emerald-500/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/35 dark:focus-visible:ring-offset-[#050d0b]"
                        wire:key="{{ $post->id }}" aria-label="{{ $post->localized('title') }}">
                        {{-- Image + badge statut --}}
                        <div class="relative flex aspect-video w-full items-center justify-center overflow-hidden bg-[#f8fbf9] dark:bg-[#08120f]">
                            @if ($post->hasMedia('featured'))
                                <img loading="lazy" decoding="async" src="{{ $post->getFirstMediaUrl('featured') }}"
                                    alt="{{ $post->localized('title') }}" class="h-full w-full object-contain transition-opacity duration-300 group-hover:opacity-95" />
                            @else
                                <div
                                    class="flex aspect-video w-full items-center justify-center bg-[#f1f8f5] text-emerald-700/70 dark:bg-[#10231c] dark:text-emerald-300/70">
                                    <flux:icon.document-text class="size-10" />
                                </div>
                            @endif
                        </div>

                        {{-- Corps de la carte --}}
                        <div class="flex flex-1 flex-col gap-3 p-5">
                            {{-- Titre avec losange animé --}}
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
                                <p
                                    class="line-clamp-2 font-outfit text-lg font-semibold leading-snug text-zinc-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">
                                    {{ $post->localized('title') }}
                                </p>
                            </div>

                            {{-- Extrait --}}
                            <p class="line-clamp-3 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                {{ $post->localizedPlainText('excerpt', 120) ?: $post->localizedPlainText('content', 120) }}
                            </p>

                            {{-- Métadonnées --}}
                            <div class="mt-3 flex items-center justify-between gap-3">
                                <span class="text-sm text-zinc-500 dark:text-zinc-400 flex items-center gap-1">
                                    @if ($post->categories->isNotEmpty())
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200/60 bg-white px-2 py-0.5 text-xs font-medium dark:border-zinc-700 dark:bg-zinc-800">
                                            {{ $post->categories->first()->nom }}
                                        </span>
                                    @endif
                                </span>
                                <time class="text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $post->published_at?->translatedFormat('d F Y') ?? $post->created_at->translatedFormat('d F Y') }}
                                </time>
                            </div>

                            {{-- Auteur + vues --}}
                            <div class="mt-2 flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-2">
                                    <x-user-avatar :user="$post->user" size="size-10" />
                                    <span class="max-w-40 truncate text-sm text-zinc-600 dark:text-zinc-400">
                                        <strong>{{ $post->user?->name ?? 'GauDev' }}</strong>
                                    </span>
                                </div>
                                <span class="flex items-center gap-1 text-sm text-zinc-500 dark:text-zinc-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    {{ $post->views_count ?? 0 }}
                                </span>
                            </div>
                        </div>

                        {{-- Barre d'action --}}
                        <div class="flex h-11 items-stretch text-sm font-medium">
                            <div
                                class="inline-flex grow items-center justify-between gap-3 px-4 bg-emerald-50 text-emerald-700 transition-all duration-300 ease-out group-hover:bg-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-300 dark:group-hover:bg-emerald-900/30">
                                <span>{{ __('Lire l\'article') }}</span>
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
                @empty
                    <div class="col-span-full py-12">
                        <div
                            class="mx-auto max-w-7xl rounded-sm border border-dashed border-emerald-950/[0.15] bg-white px-8 py-12 text-center dark:border-white/[0.12] dark:bg-[#0c1815]">
                            <div
                                class="mx-auto mb-5 flex size-16 items-center justify-center rounded-sm bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                <flux:icon.document-text class="size-8" />
                            </div>
                            <h3 class="text-xl font-bold text-[#10231c] dark:text-white">
                                {{ __('Aucun article trouvé') }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-[#64776f] dark:text-[#91a89f]">
                                {{ __('Il n\'y a pas encore d\'article correspondant à cette recherche. Essayez d\'ajuster vos filtres ou votre terme de recherche.') }}
                            </p>
                            @if ($search || $category || $sort !== 'newest')
                                <flux:button type="button" wire:click="clearFilters" variant="primary" color="emerald" icon="arrow-path" class="mt-6">
                                    {{ __('Réinitialiser les filtres') }}
                                </flux:button>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Pagination -->
        <div class="mt-2 flex flex-wrap items-center justify-start gap-4">
            <nav class="flex items-center gap-1">
                {{ $posts->links('pagination::custom') }}
            </nav>
        </div>
    </section>

    <section id="blog-newsletter-section" wire:key="blog-newsletter-section" class="mx-auto max-w-7xl scroll-mt-24 px-5 py-10 sm:px-8 lg:px-8"
        aria-labelledby="blog-newsletter-heading">
        <div
            class="relative grid overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white px-6 py-8 dark:border-white/[0.08] dark:bg-[#0c1815] sm:px-10 sm:py-10 lg:grid-cols-2 lg:items-center lg:gap-12">
            <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.03)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.03)_1px,transparent_1px)] bg-[size:28px_28px]"
                aria-hidden="true"></div>

            <div class="relative z-10">
                <p
                    class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                    <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    {{ __('La newsletter') }}
                </p>
                <h2 id="blog-newsletter-heading"
                    class="mt-3 max-w-xl text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">
                    {{ __('Recevez les prochains articles') }}
                </h2>
                <p class="mt-4 max-w-xl text-base leading-7 text-zinc-600 dark:text-zinc-300">
                    {{ __('Une newsletter pour ne rien manquer des nouveaux tutoriels et des nouvelles formations.') }}
                </p>
            </div>

            <div class="relative z-10 mt-8 lg:mt-0">
                @if ($newsletterSubscribed)
                    <div role="status"
                        class="rounded-xs border border-emerald-600/20 bg-emerald-50/70 px-5 py-4 text-sm leading-6 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {{ __('Merci ! Si cette adresse peut être inscrite, un courriel de confirmation vous sera envoyé.') }}
                    </div>
                @else
                    <form wire:submit="subscribeToNewsletter" class="space-y-4">
                        <flux:input type="email" id="newsletter-email-blog" wire:model="newsletterEmail"
                            autocomplete="email" placeholder="vous@exemple.com"
                            label="{{ __('Adresse e-mail') }}" />

                        <flux:button type="submit" variant="primary" :loading="false" wire:loading.attr="disabled"
                            wire:target="subscribeToNewsletter"
                            class="group w-full justify-center">
                            <span wire:loading.remove wire:target="subscribeToNewsletter"
                                class="inline-flex items-center justify-center gap-2">
                                <span>{{ __('S’abonner') }}</span>
                                <flux:icon.arrow-right
                                    class="size-4 shrink-0 transition-transform group-hover:translate-x-0.5" />
                            </span>
                            <span wire:loading.inline-flex wire:target="subscribeToNewsletter"
                                class="items-center justify-center gap-2">
                                <flux:icon.arrow-path class="size-4 shrink-0 animate-spin" />
                                <span>{{ __('Inscription en cours…') }}</span>
                            </span>
                        </flux:button>
                    </form>
                @endif
            </div>
        </div>
    </section>

</div>

@placeholder
    @php
        $stats = [
            'Articles' => \App\Models\Post::published()->count(),
            'Catégories' => \App\Models\PostCategory::count(),
            'Auteurs' => \App\Models\Post::published()->distinct('user_id')->count('user_id'),
        ];
        $about = app(\App\Settings\AboutSettings::class);
    @endphp
    <div class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
        <x-posts-banner :stats="$stats" :about="$about" />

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

            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                @for ($i = 0; $i < 6; $i++)
                    <div
                        class="flex h-96 flex-col overflow-hidden rounded-sm border border-zinc-200/50 bg-white dark:border-zinc-700/60 dark:bg-zinc-900">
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
