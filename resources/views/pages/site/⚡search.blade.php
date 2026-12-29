<?php

use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Formation;
use App\Models\Skill;
use App\Actions\Analytics\TrackPortfolioEvent;
use App\Actions\Assistant\SearchPortfolioSemantically;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component {
    /** @var array<string, array<int, string>> */
    private const SEARCH_SYNONYMS = [
        'formation' => ['cours', 'apprentissage', 'course', 'learning'],
        'competence' => ['skill', 'skills', 'technologie', 'technology'],
        'laravel' => ['php', 'livewire', 'framework'],
        'projet' => ['project', 'portfolio', 'realisation'],
        'article' => ['blog', 'post', 'actualite'],
    ];

    /** @var list<string> */
    private const STOP_WORDS = ['a', 'au', 'aux', 'avec', 'de', 'des', 'du', 'en', 'et', 'la', 'le', 'les', 'pour', 'un', 'une'];

    #[Url(as: 'q', history: true)]
    public string $query = '';

    /** @var list<array{type: string, title: string, excerpt: string, url: string}> */
    public array $semanticResults = [];

    public string $semanticSearchError = '';

    public bool $semanticSearchEnabled = false;

    public function mount(): void
    {
        $this->normalizeQuery();
    }

    public function updatedQuery(): void
    {
        $this->normalizeQuery();
        $this->semanticResults = [];
        $this->semanticSearchError = '';
        $this->semanticSearchEnabled = false;

        if ($this->query !== '') {
            app(TrackPortfolioEvent::class)('search', null, ['query_length' => mb_strlen($this->query)]);
        }
    }

    public function runSemanticSearch(): void
    {
        $this->normalizeQuery();
        $this->semanticSearchEnabled = true;
        $this->semanticResults = [];
        $this->semanticSearchError = '';

        if ($this->query === '') {
            return;
        }

        $search = app(SearchPortfolioSemantically::class);

        if (!$search->isAvailable()) {
            $this->semanticSearchError = 'La recherche avancée par le sens est temporairement indisponible. Vous pouvez continuer à utiliser la recherche par mots-clés ci-dessus.';

            return;
        }

        $visitorIdentifier = (string) (auth()->id() ?? (request()->ip() ?? session()->getId()));
        $rateLimitKey = 'portfolio-semantic-search:' . hash('sha256', $visitorIdentifier);

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $this->semanticSearchError = 'La recherche avancée est temporairement limitée. Réessaie dans une minute.';

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        try {
            $this->semanticResults = $search->execute($this->query)->all();
        } catch (\Throwable $exception) {
            report($exception);
            $this->semanticSearchError = 'La recherche avancée est momentanément indisponible. La recherche classique reste utilisable.';
        }
    }

    public function with(): array
    {
        if ($this->query === '') {
            return ['results' => collect()];
        }

        $termGroups = $this->searchTermGroups();

        if ($termGroups === []) {
            return ['results' => array_fill_keys(['posts', 'projects', 'services', 'formations', 'skills'], collect())];
        }

        return [
            'results' => [
                'posts' => $this->applySearchTerms(Post::published()->with('media'), $termGroups, ['title', 'content', 'excerpt', 'meta_keywords'])
                    ->latest('published_at')
                    ->limit(5)
                    ->get(['id', 'title', 'slug'])
                    ->map(
                        fn(Post $post): object => (object) [
                            'title' => $post->localized('title'),
                            'url' => route('posts.show', $post->slug),
                            'image' => $post->getFeaturedImageUrl('medium'),
                        ],
                    ),
                'projects' => $this->applySearchTerms(Project::active()->with('media'), $termGroups, ['title', 'content', 'excerpt', 'problematic', 'solution', 'results'])
                    ->latest('start_date')
                    ->limit(5)
                    ->get(['id', 'title', 'slug'])
                    ->map(
                        fn(Project $project): object => (object) [
                            'title' => $project->localized('title'),
                            'url' => route('projects.show', $project),
                            'image' => $project->getFirstMediaUrl('cover') ?: null,
                        ],
                    ),
                'services' => $this->applySearchTerms(Service::active()->with('media'), $termGroups, ['title', 'content', 'excerpt'])
                    ->orderBy('sort_order')
                    ->limit(5)
                    ->get(['id', 'title', 'slug'])
                    ->map(
                        fn(Service $service): object => (object) [
                            'title' => $service->localized('title'),
                            'url' => route('services.show', $service),
                            'image' => $service->image_url,
                        ],
                    ),
                'formations' => $this->applySearchTerms(Formation::published()->with('media'), $termGroups, ['title', 'subtitle', 'excerpt', 'content', 'location', 'niveau'])
                    ->latest('published_at')
                    ->limit(5)
                    ->get(['id', 'title', 'slug'])
                    ->map(
                        fn(Formation $formation): object => (object) [
                            'title' => $formation->localized('title'),
                            'url' => route('formations.show', $formation),
                            'image' => $formation->large_url,
                        ],
                    ),
                'skills' => $this->searchSkills($termGroups),
            ],
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $termGroups
     * @param  array<int, string>  $columns
     */
    private function applySearchTerms(Builder $query, array $termGroups, array $columns): Builder
    {
        foreach ($termGroups as $variants) {
            $query->where(fn(Builder $termQuery): Builder => $this->whereTermVariants($termQuery, $variants, $columns));
        }

        return $query;
    }

    /**
     * @param  array<int, string>  $variants
     * @param  array<int, string>  $columns
     */
    private function whereTermVariants(Builder $query, array $variants, array $columns): Builder
    {
        return $query->where(function (Builder $variantsQuery) use ($variants, $columns): void {
            foreach ($variants as $variant) {
                foreach ($columns as $column) {
                    SearchTerm::orWhereLike($variantsQuery, $column, $variant);
                }
            }
        });
    }

    /**
     * @param  array<int, array<int, string>>  $termGroups
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function searchSkills(array $termGroups): \Illuminate\Support\Collection
    {
        $query = Skill::query()->with(['categorySkill', 'media']);

        foreach ($termGroups as $variants) {
            $query->where(fn(Builder $termQuery): Builder => $this->whereTermVariants($termQuery, $variants, ['name', 'category'])->orWhereHas('categorySkill', fn(Builder $categoryQuery): Builder => $this->whereTermVariants($categoryQuery, $variants, ['name'])));
        }

        return $query
            ->orderByDesc('level')
            ->limit(5)
            ->get(['id', 'name', 'skill_category_id', 'logo_url'])
            ->map(
                fn(Skill $skill): object => (object) [
                    'title' => $skill->localized('name'),
                    'url' => route('skill', ['q' => $skill->getRawOriginal('name')]),
                    'image' => $skill->icon,
                ],
            );
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function searchTermGroups(): array
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($this->query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_values(array_filter($tokens, fn(string $token): bool => !in_array(Str::ascii($token), self::STOP_WORDS, true)));

        return array_map(function (string $token): array {
            $asciiToken = Str::ascii($token);
            $variants = [$token, $asciiToken];

            foreach (self::SEARCH_SYNONYMS as $canonical => $synonyms) {
                $dictionary = [$canonical, ...$synonyms];
                $matchesDictionary = in_array($asciiToken, $dictionary, true) || (mb_strlen($asciiToken) >= 5 && collect($dictionary)->contains(fn(string $word): bool => $this->isSingleEditAway($asciiToken, $word)));

                if ($matchesDictionary) {
                    $variants = [...$variants, ...$dictionary];
                    break;
                }
            }

            return array_values(array_unique(array_filter($variants)));
        }, $tokens);
    }

    private function isSingleEditAway(string $first, string $second): bool
    {
        if (levenshtein($first, $second) <= 1) {
            return true;
        }

        if (strlen($first) !== strlen($second)) {
            return false;
        }

        $differentPositions = [];

        for ($index = 0; $index < strlen($first); $index++) {
            if ($first[$index] !== $second[$index]) {
                $differentPositions[] = $index;
            }
        }

        return count($differentPositions) === 2 && $differentPositions[1] === $differentPositions[0] + 1 && $first[$differentPositions[0]] === $second[$differentPositions[1]] && $first[$differentPositions[1]] === $second[$differentPositions[0]];
    }

    private function normalizeQuery(): void
    {
        $this->query = SearchTerm::normalize($this->query);
    }
};
?>

<main
    x-data="{
        activeGroup: 'all',
        recentSearches: [],
        init() {
            try {
                const stored = JSON.parse(localStorage.getItem('gaudev_recent_searches') || '[]');
                this.recentSearches = Array.isArray(stored) ? stored.slice(0, 5) : [];
            } catch {
                this.recentSearches = [];
            }
            const current = @js($query);
            if (current && current.length >= 2) {
                this.saveSearch(current);
            }
            this.$watch('$wire.query', (value) => {
                this.activeGroup = 'all';
                if (typeof value === 'string' && value.trim().length >= 2) {
                    this.saveSearch(value.trim());
                }
            });
        },
        saveSearch(term) {
            const cleaned = term.trim().slice(0, 60);
            if (!cleaned) return;
            this.recentSearches = [cleaned, ...this.recentSearches.filter(t => t.toLowerCase() !== cleaned.toLowerCase())].slice(0, 5);
            try { localStorage.setItem('gaudev_recent_searches', JSON.stringify(this.recentSearches)); } catch {}
        },
        clearRecent() {
            this.recentSearches = [];
            try { localStorage.removeItem('gaudev_recent_searches'); } catch {}
        },
        focusSearch() {
            const el = document.getElementById('portfolio-search');
            if (el) { el.focus(); el.select?.(); }
        }
    }"
    x-on:keydown.window="
        const tag = ($event.target.tagName || '').toLowerCase();
        if ((($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') || ($event.key === '/' && tag !== 'input' && tag !== 'textarea' && !$event.target.isContentEditable)) {
            $event.preventDefault();
            focusSearch();
        }
    "
    class="min-h-screen bg-[#f5faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    <section
        class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div
                class="absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.05)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.05)_1px,transparent_1px)] bg-size-[40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_90%)] dark:opacity-50">
            </div>
            <div
                class="absolute -right-40 -top-52 size-[34rem] rounded-full border border-emerald-700/[0.07] dark:border-emerald-300/[0.08]">
            </div>
            <div
                class="absolute -left-40 -top-40 size-[28rem] rounded-full bg-emerald-400/[0.09] blur-3xl dark:bg-emerald-500/[0.07]">
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-5 pb-12 pt-5 sm:px-8 sm:pb-16 sm:pt-7 lg:px-12 lg:pb-18">
            <nav class="relative flex items-center justify-between gap-4 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]"
                aria-label="{{ __('Fil d’Ariane') }}">
                <div class="flex items-center gap-2">
                    <a href="{{ route('home') }}" wire:navigate
                        class="transition hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                    <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                    <span class="font-semibold text-[#0b1f1a] dark:text-white" aria-current="page">{{ __('Recherche') }}</span>
                </div>
                <div class="hidden items-center gap-2 sm:flex">
                    <a href="{{ route('assistant') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-emerald-500/[0.06] px-3 py-1 text-[11px] font-semibold text-emerald-800 transition hover:border-emerald-600/40 hover:bg-emerald-500/12 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300 dark:hover:bg-emerald-400/15">
                        <flux:icon.sparkles class="size-3.5" aria-hidden="true" />
                        {{ __('Assistant IA') }}
                    </a>
                    <a href="{{ route('gallery') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-full border border-emerald-950/[0.09] bg-white px-3 py-1 text-[11px] font-medium text-[#345448] transition hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.09] dark:bg-white/[0.04] dark:text-[#b8cdc4] dark:hover:text-white">
                        <flux:icon.rectangle-stack class="size-3.5" aria-hidden="true" />
                        {{ __('Galerie') }}
                    </a>
                </div>
            </nav>

            <div
                class="relative mt-8 grid items-center gap-10 lg:mt-12 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.7fr)]">
                <div class="gsap-hero-reveal max-w-3xl">
                    <p
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-500/[0.07] px-3 py-1 font-mono text-[10.5px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        {{ __('Recherche intelligente') }}
                    </p>
                    <h1
                        class="site-public-hero-title mt-5 text-pretty font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                        {{ __('Trouvez le bon contenu') }}
                        <span class="block bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 bg-clip-text text-transparent dark:from-emerald-300 dark:via-teal-300 dark:to-cyan-300">{{ __('en un instant.') }}</span>
                    </h1>
                    <p
                        class="site-public-hero-subtitle mt-4 max-w-2xl text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ __('Articles, projets, formations, services et compétences : une recherche rapide, tolérante aux fautes et reliée à l’Assistant IA.') }}
                    </p>
                </div>

                <div class="relative hidden aspect-square w-full max-w-[20rem] justify-self-center lg:flex"
                    aria-hidden="true">
                    <div class="absolute inset-12 rounded-full bg-emerald-300/25 blur-3xl dark:bg-emerald-500/15"></div>
                    <div class="absolute inset-4 rounded-full border border-emerald-950/[0.07] dark:border-white/[0.08]"></div>
                    <div class="absolute inset-14 rounded-full border border-emerald-600/15 dark:border-emerald-400/15"></div>
                    <div class="absolute inset-24 rounded-full border border-emerald-950/[0.07] dark:border-white/[0.08]"></div>
                    <div class="absolute inset-0 grid place-items-center">
                        <div
                            class="grid size-24 place-items-center rounded-[1.75rem] border border-emerald-600/15 bg-white/90 text-emerald-700 shadow-lg shadow-emerald-950/[0.06] backdrop-blur dark:border-emerald-400/20 dark:bg-[#0c1815]/90 dark:text-emerald-300">
                            <flux:icon.magnifying-glass class="size-10" />
                        </div>
                    </div>
                    <span class="absolute left-0 top-1/4 rounded-full border border-emerald-950/[0.09] bg-white/95 px-3 py-1.5 text-xs font-medium text-[#345448] shadow-xs dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#cfe3db]">{{ __('Articles') }}</span>
                    <span class="absolute right-0 top-1/3 rounded-full border border-emerald-600/20 bg-emerald-50/95 px-3 py-1.5 text-xs font-semibold text-emerald-800 shadow-xs dark:border-emerald-400/20 dark:bg-emerald-950/70 dark:text-emerald-200">{{ __('Projets') }}</span>
                    <span class="absolute bottom-1/4 left-1/4 rounded-full border border-emerald-950/[0.09] bg-white/95 px-3 py-1.5 text-xs font-medium text-[#345448] shadow-xs dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#cfe3db]">{{ __('Formations') }}</span>
                </div>
            </div>

            <div
                class="relative mt-9 rounded-3xl border border-emerald-950/[0.1] bg-[#f8fbf9]/90 p-3 shadow-sm shadow-emerald-950/[0.04] backdrop-blur-md sm:mt-11 sm:p-4 dark:border-white/[0.1] dark:bg-[#0c1815]/90">
                <form role="search" wire:submit.prevent="$refresh" class="flex flex-col gap-3 sm:flex-row">
                    <div class="relative min-w-0 flex-1">
                        <x-public-search-field id="portfolio-search" model="query" :label="__('Rechercher sur GauDev')"
                            :placeholder="__('Que souhaitez-vous trouver ? (Ctrl+K ou /)')" target="query" />
                    </div>
                    <button type="submit" wire:loading.attr="disabled" wire:target="query"
                        class="inline-flex min-h-14 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-2xl bg-emerald-700 px-6 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-wait disabled:opacity-75 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                        <span wire:loading.class="hidden" wire:target="query" class="inline-flex items-center gap-2 whitespace-nowrap">
                            <flux:icon.magnifying-glass class="size-4 shrink-0" aria-hidden="true" />
                            <span>{{ __('Rechercher') }}</span>
                        </span>
                        <span wire:loading.class="inline-flex" wire:loading.class.remove="hidden" wire:target="query" class="hidden items-center gap-2 whitespace-nowrap">
                            <span class="assistant-dot-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
                            <span>{{ __('Recherche…') }}</span>
                        </span>
                    </button>
                </form>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 px-1">
                    <div class="flex flex-wrap items-center gap-1.5" aria-label="{{ __('Recherches suggérées') }}">
                        <span class="mr-1 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('À explorer') }}</span>
                        @foreach (['Laravel', 'formation', 'sécurité', 'projet'] as $suggestion)
                            <button type="button" wire:click="$set('query', '{{ $suggestion }}')"
                                class="rounded-full border border-emerald-950/[0.09] bg-white px-3 py-1 text-xs font-medium text-[#345448] transition hover:border-emerald-600/35 hover:bg-emerald-50/70 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-white/[0.1] dark:bg-white/[0.04] dark:text-[#cfe3db] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/10 dark:hover:text-emerald-200">{{ $suggestion }}</button>
                        @endforeach
                    </div>

                    <div x-show="recentSearches.length > 0" x-cloak class="flex flex-wrap items-center gap-1.5" aria-label="{{ __('Recherches récentes') }}">
                        <span class="mr-1 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#7c948b] dark:text-[#6f867d]">{{ __('Récent') }}</span>
                        <template x-for="term in recentSearches" :key="term">
                            <button type="button" x-on:click="$wire.set('query', term)" x-text="term"
                                class="max-w-[10rem] truncate rounded-full border border-dashed border-emerald-950/[0.14] bg-transparent px-2.5 py-1 text-[11px] font-medium text-[#4f6d63] transition hover:border-emerald-600/40 hover:bg-white hover:text-emerald-800 dark:border-white/[0.16] dark:text-[#9cb2a9] dark:hover:bg-white/[0.06] dark:hover:text-white"></button>
                        </template>
                        <flux:tooltip content="{{ __('Effacer l’historique') }}" position="top">
                            <button type="button" x-on:click="clearRecent()" aria-label="{{ __('Effacer l’historique') }}"
                                class="grid size-6 place-items-center rounded-full text-[#7c948b] transition hover:bg-rose-500/10 hover:text-rose-600 dark:text-[#6f867d] dark:hover:text-rose-400">
                                <flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                            </button>
                        </flux:tooltip>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12" aria-live="polite">
        @if (filled($query))
            @php
                $resultGroups = [
                    'posts' => ['label' => 'Articles'],
                    'projects' => ['label' => 'Projets'],
                    'services' => ['label' => 'Services'],
                    'formations' => ['label' => 'Formations'],
                    'skills' => ['label' => 'Compétences'],
                ];
                $hasResults = collect($results)->contains(fn($items) => $items->isNotEmpty());
                $totalResults = collect($results)->sum(fn($items) => $items->count());
            @endphp

            <div
                class="mb-6 flex flex-col gap-4 border-b border-emerald-950/[0.08] pb-5 sm:flex-row sm:items-end sm:justify-between dark:border-white/[0.08]">
                <div>
                    <p
                        class="inline-flex items-center gap-2 font-mono text-[10.5px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                        <span class="h-px w-6 bg-emerald-600 dark:bg-emerald-400"></span>{{ __('Résultats de recherche') }}</p>
                    <h2 class="mt-2.5 text-2xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                        Pour « {{ $query }} »</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <p
                        class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-950/[0.09] bg-white px-3.5 py-1.5 text-xs font-semibold tabular-nums text-[#345448] dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#cfe3db]">
                        <flux:icon.magnifying-glass class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        {{ $totalResults }} {{ $totalResults > 1 ? 'résultats' : 'résultat' }}
                    </p>
                    <a href="{{ route('assistant') }}" wire:navigate
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/25 bg-emerald-500/[0.08] px-3.5 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-500/15 dark:border-emerald-400/25 dark:bg-emerald-400/10 dark:text-emerald-300 dark:hover:bg-emerald-400/20">
                        <flux:icon.sparkles class="size-3.5" aria-hidden="true" />
                        {{ __('Demander à l’Assistant') }}
                    </a>
                </div>
            </div>

            @if ($hasResults)
                {{-- Onglets de filtre instantanés par catégorie --}}
                <div class="mb-6 flex flex-wrap gap-1.5" role="tablist" aria-label="{{ __('Filtrer les résultats par type') }}">
                    <button type="button" role="tab" x-on:click="activeGroup = 'all'"
                        x-bind:aria-selected="activeGroup === 'all'"
                        x-bind:class="activeGroup === 'all' ? 'border-emerald-600 bg-emerald-700 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#04120c]' : 'border-emerald-950/[0.09] bg-white text-[#345448] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#cfe3db] dark:hover:border-emerald-400/35'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors">
                        {{ __('Tout') }}
                        <span class="font-mono text-[10px] opacity-80">{{ $totalResults }}</span>
                    </button>
                    @foreach ($resultGroups as $group => $details)
                        @if ($results[$group]->isNotEmpty())
                            <button type="button" role="tab" x-on:click="activeGroup = '{{ $group }}'"
                                x-bind:aria-selected="activeGroup === '{{ $group }}'"
                                x-bind:class="activeGroup === '{{ $group }}' ? 'border-emerald-600 bg-emerald-700 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#04120c]' : 'border-emerald-950/[0.09] bg-white text-[#345448] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#cfe3db] dark:hover:border-emerald-400/35'"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors">
                                {{ $details['label'] }}
                                <span class="font-mono text-[10px] opacity-80">{{ $results[$group]->count() }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>

                <div class="grid items-start gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($resultGroups as $group => $details)
                        @if ($results[$group]->isNotEmpty())
                            <section
                                x-show="activeGroup === 'all' || activeGroup === '{{ $group }}'"
                                x-transition.opacity.duration.150ms
                                class="rounded-2xl border border-emerald-950/[0.08] bg-white p-5 shadow-xs dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6"
                                aria-labelledby="search-{{ $group }}">
                                <div class="mb-5 flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span
                                            class="grid size-11 shrink-0 place-items-center rounded-2xl border border-emerald-900/10 bg-emerald-50 text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                stroke-linejoin="round" aria-hidden="true">
                                                @switch ($group)
                                                    @case('posts')
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                                        <path d="M14 2v6h6M8 13h8M8 17h5" />
                                                    @break

                                                    @case('projects')
                                                        <path d="M3 7.5 12 3l9 4.5-9 4.5-9-4.5Z" />
                                                        <path d="m3 12 9 4.5 9-4.5M3 16.5 12 21l9-4.5" />
                                                    @break

                                                    @case('services')
                                                        <rect x="3" y="7" width="18" height="14" rx="2" />
                                                        <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2" />
                                                    @break

                                                    @case('formations')
                                                        <path d="m2 9 10-5 10 5-10 5L2 9Z" />
                                                        <path d="M6 11v5c3.5 2.7 8.5 2.7 12 0v-5M22 9v6" />
                                                    @break

                                                    @case('skills')
                                                        <path d="m8 6-6 6 6 6M16 6l6 6-6 6M14 4l-4 16" />
                                                    @break
                                                @endswitch
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <h3 id="search-{{ $group }}"
                                                class="truncate text-lg font-semibold text-zinc-900 dark:text-white">
                                                {{ $details['label'] }}</h3>
                                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Contenus correspondants') }}</p>
                                        </div>
                                    </div>
                                    <span
                                        class="grid size-8 shrink-0 place-items-center rounded-full bg-zinc-100 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $results[$group]->count() }}</span>
                                </div>
                                <ul class="space-y-2">
                                    @foreach ($results[$group] as $item)
                                        <li>
                                            <a href="{{ $item->url }}"
                                                class="group flex min-h-14 items-center gap-3 rounded-sm border border-zinc-200/80 bg-zinc-50/70 px-3 py-3 transition hover:border-emerald-300 hover:bg-emerald-50/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-zinc-800 dark:bg-zinc-950/60 dark:hover:border-emerald-800 dark:hover:bg-emerald-950/30"
                                                aria-label="Découvrir {{ $item->title }}">
                                                @if (!empty($item->image))
                                                    <img src="{{ $item->image }}" alt="" loading="lazy" decoding="async"
                                                        class="size-8 shrink-0 rounded-sm border border-zinc-200/70 bg-white object-contain dark:border-zinc-800 dark:bg-zinc-900" />
                                                @else
                                                    <span
                                                        class="grid size-8 shrink-0 place-items-center rounded-lg border border-zinc-200/70 bg-white text-emerald-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-emerald-300">
                                                        @switch($group)
                                                            @case('posts')
                                                                <flux:icon.newspaper class="size-4" />
                                                                @break
                                                            @case('projects')
                                                                <flux:icon.rectangle-stack class="size-4" />
                                                                @break
                                                            @case('services')
                                                                <flux:icon.briefcase class="size-4" />
                                                                @break
                                                            @case('formations')
                                                                <flux:icon.academic-cap class="size-4" />
                                                                @break
                                                            @default
                                                                <flux:icon.cpu-chip class="size-4" />
                                                        @endswitch
                                                    </span>
                                                @endif
                                                <span
                                                    class="min-w-0 flex-1 text-sm font-medium leading-5 text-zinc-800 dark:text-zinc-100">{{ $item->title }}</span>
                                                <svg class="size-4 shrink-0 text-zinc-400 transition group-hover:translate-x-0.5 group-hover:text-emerald-700 dark:group-hover:text-emerald-300"
                                                    viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                    aria-hidden="true">
                                                    <path d="M5 12h14m-6-6 6 6-6 6" stroke-width="1.8"
                                                        stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    @endforeach
                </div>
            @else
                <div
                    class="rounded-3xl border border-dashed border-zinc-300 bg-white px-6 py-14 text-center dark:border-zinc-700 dark:bg-zinc-900/50">
                    <span
                        class="mx-auto grid size-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                            <path d="m16 16 4 4" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                    </span>
                    <h3 class="mt-4 text-lg font-semibold">{{ __('Aucun résultat pour cette recherche') }}</h3>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Essayez un autre mot-clé ou une formulation plus courte.') }}</p>
                    <button type="button" wire:click="$set('query', '')"
                        class="mt-5 inline-flex min-h-10 items-center justify-center rounded-xl border border-zinc-200 px-4 text-sm font-semibold text-zinc-700 transition hover:border-emerald-300 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-zinc-700 dark:text-zinc-200 dark:hover:border-emerald-800 dark:hover:text-emerald-200">{{ __('Effacer la recherche') }}</button>
                </div>
            @endif

            <section
                class="mt-8 rounded-3xl border border-emerald-200 bg-linear-to-br from-white to-emerald-50/70 p-6 shadow-sm dark:border-emerald-900/60 dark:from-zinc-900 dark:to-emerald-950/20 sm:p-8"
                aria-labelledby="semantic-search-title">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="max-w-2xl">
                        <p
                            class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                            {{ __('Recherche avancée') }}</p>
                        <h3 id="semantic-search-title" class="mt-2 text-xl font-semibold tracking-tight">{{ __('Chercher par intention et par sens') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ __('Explorez nos articles, projets et formations par thématique ou formulation naturelle pour trouver plus vite le contenu adapté à votre besoin.') }}</p>
                    </div>
                    <button type="button" wire:click="runSemanticSearch" wire:loading.attr="disabled"
                        wire:target="runSemanticSearch"
                        class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-2xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-wait disabled:opacity-75 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                        <span wire:loading.class="hidden" wire:target="runSemanticSearch" class="inline-flex items-center gap-2 whitespace-nowrap">
                            <flux:icon.sparkles class="size-4 shrink-0" aria-hidden="true" />
                            <span>{{ __('Rechercher par le sens') }}</span>
                        </span>
                        <span wire:loading.class="inline-flex" wire:loading.class.remove="hidden" wire:target="runSemanticSearch" class="hidden items-center gap-2 whitespace-nowrap">
                            <span class="assistant-dot-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
                            <span>{{ __('Analyse…') }}</span>
                        </span>
                    </button>
                </div>

                @if ($semanticSearchError !== '')
                    <p class="mt-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100"
                        role="status">{{ $semanticSearchError }}</p>
                @elseif ($semanticSearchEnabled)
                    @if ($semanticResults !== [])
                        <ul class="mt-6 grid gap-3 md:grid-cols-2">
                            @foreach ($semanticResults as $item)
                                <li>
                                    <a href="{{ $item['url'] }}"
                                        class="group block h-full rounded-2xl border border-emerald-200/80 bg-white/80 p-4 transition hover:border-emerald-400 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-emerald-900/70 dark:bg-zinc-950/50 dark:hover:border-emerald-700">
                                        <span
                                            class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">{{ $item['type'] }}</span>
                                        <span
                                            class="mt-1 block font-semibold text-zinc-900 dark:text-white">{{ $item['title'] }}</span>
                                        <span
                                            class="mt-2 block text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $item['excerpt'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-5 rounded-xl bg-white/70 px-4 py-3 text-sm text-zinc-700 dark:bg-zinc-950/40 dark:text-zinc-300"
                            role="status">{{ __('Aucun contenu public suffisamment proche n’a été trouvé.') }}</p>
                    @endif
                @endif
            </section>
        @else
            <section
                class="rounded-[2rem] border border-zinc-200 bg-white p-6 shadow-sm shadow-zinc-900/5 dark:border-zinc-800 dark:bg-zinc-900/50 sm:p-8 lg:p-10"
                aria-labelledby="searchable-content-title">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p
                            class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                            {{ __('GauDev') }}</p>
                        <h2 id="searchable-content-title"
                            class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                            {{ __('Vous pouvez rechercher dans') }}</h2>
                    </div>
                    <p class="max-w-md text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Un seul mot-clé suffit pour explorer les contenus et trouver la bonne piste.') }}</p>
                </div>

                <div class="mt-7 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    @foreach ([
                        ['label' => 'Articles', 'description' => 'Analyses, conseils et actualités', 'icon' => 'newspaper'],
                        ['label' => 'Projets', 'description' => 'Réalisations et études de cas', 'icon' => 'rectangle-stack'],
                        ['label' => 'Formations', 'description' => 'Parcours et apprentissage', 'icon' => 'academic-cap'],
                        ['label' => 'Compétences', 'description' => 'Technologies et expertises', 'icon' => 'cpu-chip'],
                        ['label' => 'Services', 'description' => 'Accompagnement et expertise', 'icon' => 'briefcase'],
                    ] as $area)
                        <article
                            class="group rounded-2xl border border-zinc-200/70 bg-zinc-50/80 p-4 transition-colors hover:border-emerald-300 hover:bg-emerald-50/70 dark:border-zinc-800/70 dark:bg-zinc-950/50 dark:hover:border-emerald-800 dark:hover:bg-emerald-950/20 sm:p-5">
                            <span
                                class="grid size-10 place-items-center rounded-xl border border-emerald-900/10 bg-white text-emerald-800 dark:border-emerald-300/15 dark:bg-zinc-900 dark:text-emerald-300">
                                <flux:icon :name="$area['icon']" class="size-5" />
                            </span>
                            <h3 class="mt-4 font-semibold text-zinc-900 dark:text-white">{{ $area['label'] }}</h3>
                            <p class="mt-1.5 text-sm leading-5 text-zinc-600 dark:text-zinc-400">
                                {{ $area['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
</main>
