<?php

use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Support\SearchTerm;
use App\Actions\Recommendations\BuildLearningRecommendations;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    #[Url(as: 'type', except: 'all')]
    public string $activeType = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'sort', except: 'recommended')]
    public string $sort = 'recommended';

    #[Locked]
    public int $visibleCount = 9;

    public function updatedActiveType(): void
    {
        $this->visibleCount = 9;
    }

    public function mount(): void
    {
        $this->search = SearchTerm::normalize($this->search);
    }

    public function updatedSearch(string $value): void
    {
        $this->search = SearchTerm::normalize($value);
        $this->visibleCount = 9;
    }

    public function updatedSort(): void
    {
        $this->visibleCount = 9;
    }

    public function showMore(): void
    {
        $this->visibleCount += 9;
    }

    public function with(): array
    {
        $type = in_array($this->activeType, ['all', 'project', 'article', 'service', 'formation'], true)
            ? $this->activeType
            : 'all';
        $catalogLimit = filled($this->search) || $this->sort === 'title'
            ? null
            : max(24, $this->visibleCount + 12);
        $items = collect([
            ...($type === 'all' || $type === 'project'
                ? Project::query()->active()->with('media')
                ->when($catalogLimit !== null, fn ($query) => $query
                    ->orderBy('start_date', $this->sort === 'oldest' ? 'asc' : 'desc')
                    ->limit($catalogLimit))
                ->get()
                ->map(fn (Project $project): array => [
                    'key' => 'project-'.$project->getKey(),
                    'type' => 'project',
                    'label' => 'Projet',
                    'title' => $project->localized('title'),
                    'excerpt' => $project->localizedPlainText('excerpt', 180) ?: $project->localizedPlainText('content', 180),
                    'date' => $project->start_date,
                    'url' => route('projects.show', $project),
                    'image' => $project->getFirstMediaUrl('cover') ?: $project->getFirstMediaUrl('gallery'),
                ])
                : collect()),
            ...($type === 'all' || $type === 'article'
                ? Post::query()->published()->with('media')
                ->when($catalogLimit !== null, fn ($query) => $query
                    ->orderBy('published_at', $this->sort === 'oldest' ? 'asc' : 'desc')
                    ->limit($catalogLimit))
                ->get()
                ->map(fn (Post $post): array => [
                    'key' => 'post-'.$post->getKey(),
                    'type' => 'article',
                    'label' => 'Article',
                    'title' => $post->localized('title'),
                    'excerpt' => $post->localizedPlainText('excerpt', 180) ?: $post->localizedPlainText('content', 180),
                    'date' => $post->published_at,
                    'url' => route('posts.show', $post->slug),
                    'image' => $post->getFirstMediaUrl('featured') ?: $post->getFeaturedImageUrl('medium'),
                ])
                : collect()),
            ...($type === 'all' || $type === 'service'
                ? Service::query()->active()->with('media')
                ->when($catalogLimit !== null, fn ($query) => $query
                    ->orderBy('updated_at', $this->sort === 'oldest' ? 'asc' : 'desc')
                    ->limit($catalogLimit))
                ->get()
                ->map(fn (Service $service): array => [
                    'key' => 'service-'.$service->getKey(),
                    'type' => 'service',
                    'label' => 'Service',
                    'title' => $service->localized('title'),
                    'excerpt' => $service->localizedPlainText('excerpt', 180) ?: $service->localizedPlainText('content', 180),
                    'date' => $service->updated_at,
                    'url' => route('services.show', $service),
                    'image' => $service->image_url,
                ])
                : collect()),
            ...($type === 'all' || $type === 'formation'
                ? Formation::query()->published()->with('media')
                ->when($catalogLimit !== null, fn ($query) => $query
                    ->orderBy('published_at', $this->sort === 'oldest' ? 'asc' : 'desc')
                    ->limit($catalogLimit))
                ->get()
                ->map(fn (Formation $formation): array => [
                    'key' => 'formation-'.$formation->getKey(),
                    'type' => 'formation',
                    'label' => 'Formation',
                    'title' => $formation->localized('title'),
                    'excerpt' => $formation->localizedPlainText('excerpt', 180) ?: $formation->localizedPlainText('content', 180) ?: (string) $formation->localized('subtitle'),
                    'date' => $formation->published_at,
                    'url' => route('formations.show', $formation->slug),
                    'image' => $formation->large_url ?: $formation->getFirstMediaUrl('gallery', 'large'),
                ])
                : collect()),
        ])->values();

        $user = auth()->user();
        $learningRecommendations = $this->sort === 'recommended' && $user instanceof User
            ? app(BuildLearningRecommendations::class)->execute($user)
            : [];
        $recommendationGroups = collect($learningRecommendations)
            ->map(fn (array $recommendations): array => array_values($recommendations));
        $rankedRecommendations = collect();

        for ($index = 0; $index < ($recommendationGroups->max(fn (array $recommendations): int => count($recommendations)) ?? 0); $index++) {
            foreach ($recommendationGroups as $recommendations) {
                if (isset($recommendations[$index])) {
                    $rankedRecommendations->push($recommendations[$index]);
                }
            }
        }

        $recommendationByUrl = $rankedRecommendations
            ->reject(fn (array $recommendation): bool => $recommendation['reason'] === __('Recently featured on GauDev.'))
            ->values()
            ->mapWithKeys(fn (array $recommendation, int $rank): array => [
                $recommendation['url'] => [
                    'rank' => $rank,
                    'reason' => $recommendation['reason'],
                ],
            ]);

        $items = $items->map(function (array $item) use ($recommendationByUrl): array {
            $recommendation = $recommendationByUrl->get($item['url']);

            return [
                ...$item,
                'recommendation_rank' => $recommendation['rank'] ?? null,
                'recommendation_reason' => $recommendation['reason'] ?? null,
            ];
        });

        $search = mb_strtolower(SearchTerm::normalize($this->search));
        $counts = $type === 'all'
            ? collect(['project', 'article', 'service', 'formation'])
                ->mapWithKeys(fn (string $itemType): array => [$itemType => $items->where('type', $itemType)->count()])
                ->all()
            : [
                'project' => $type === 'project' ? $items->where('type', 'project')->count() : Project::query()->active()->count(),
                'article' => $type === 'article' ? $items->where('type', 'article')->count() : Post::query()->published()->count(),
                'service' => $type === 'service' ? $items->where('type', 'service')->count() : Service::query()->active()->count(),
                'formation' => $type === 'formation' ? $items->where('type', 'formation')->count() : Formation::query()->published()->count(),
            ];

        $filteredItems = $items
            ->when($type !== 'all', fn (Collection $collection): Collection => $collection->where('type', $type))
            ->when($search !== '', fn (Collection $collection): Collection => $collection->filter(
                fn (array $item): bool => str_contains(mb_strtolower($item['title'].' '.$item['excerpt']), $search),
            ));

        $personalizedCount = $filteredItems->whereNotNull('recommendation_rank')->count();

        $filteredItems = match ($this->sort) {
            'oldest' => $filteredItems->sortBy(fn (array $item): int => $item['date']?->getTimestamp() ?? 0),
            'title' => $filteredItems->sortBy(fn (array $item): string => mb_strtolower($item['title'])),
            'recommended' => $personalizedCount > 0
                ? $filteredItems->sort(function (array $first, array $second): int {
                    $firstRank = $first['recommendation_rank'] ?? PHP_INT_MAX;
                    $secondRank = $second['recommendation_rank'] ?? PHP_INT_MAX;

                    return ($firstRank <=> $secondRank)
                        ?: (($second['date']?->getTimestamp() ?? 0) <=> ($first['date']?->getTimestamp() ?? 0));
                })
                : $this->diversifyRecentItems($filteredItems),
            default => $filteredItems->sortByDesc(fn (array $item): int => $item['date']?->getTimestamp() ?? 0),
        };

        return [
            'items' => $filteredItems->take(max(9, $this->visibleCount))->values(),
            'counts' => $counts,
            'totalCount' => array_sum($counts),
            'filteredCount' => $filteredItems->count(),
            'hasMore' => $filteredItems->count() > $this->visibleCount,
            'personalizedCount' => $personalizedCount,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    private function diversifyRecentItems(Collection $items): Collection
    {
        $itemsByType = $items
            ->sortByDesc(fn (array $item): int => $item['date']?->getTimestamp() ?? 0)
            ->groupBy('type')
            ->map(fn (Collection $typeItems): Collection => $typeItems->values());
        $typeOrder = ['project', 'formation', 'article', 'service'];
        $maximumByType = $itemsByType->max(fn (Collection $typeItems): int => $typeItems->count()) ?? 0;
        $diversifiedItems = collect();

        for ($index = 0; $index < $maximumByType; $index++) {
            foreach ($typeOrder as $type) {
                $item = $itemsByType->get($type)?->get($index);

                if ($item !== null) {
                    $diversifiedItems->push($item);
                }
            }
        }

        return $diversifiedItems;
    }
};
?>

<main
    x-data="{
        viewMode: 'grid',
        preview: null,
        init() {
            try {
                const saved = localStorage.getItem('gaudev_gallery_view');
                if (saved === 'grid' || saved === 'list') { this.viewMode = saved; }
            } catch {}
        },
        setView(mode) {
            this.viewMode = mode;
            try { localStorage.setItem('gaudev_gallery_view', mode); } catch {}
        },
        openPreview(item) {
            this.preview = item;
        },
        closePreview() {
            this.preview = null;
        }
    }"
    x-on:keydown.window="
        if ($event.key === 'Escape' && preview) { closePreview(); return; }
        const tag = ($event.target.tagName || '').toLowerCase();
        if ($event.key === '/' && tag !== 'input' && tag !== 'textarea' && !$event.target.isContentEditable) {
            $event.preventDefault();
            document.getElementById('gallery-search')?.focus();
        }
    "
    class="bg-[#f5faf8] text-[#0b1f1a] dark:bg-[#040a08] dark:text-[#edf5f0]">
    {{-- Modale d’aperçu rapide --}}
    <div x-show="preview" x-cloak
        x-transition:enter="transition ease-out duration-180"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-140"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click.self="closePreview()"
        role="dialog" aria-modal="true" aria-label="{{ __('Aperçu rapide') }}"
        style="display: none;"
        class="fixed inset-0 z-50 grid place-items-center bg-[#040a08]/60 p-4 backdrop-blur-sm">
        <template x-if="preview">
            <div x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-220"
                x-transition:enter-start="scale-95 translate-y-2 opacity-0"
                x-transition:enter-end="scale-100 translate-y-0 opacity-100"
                class="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-emerald-950/[0.1] bg-white shadow-2xl dark:border-white/[0.12] dark:bg-[#0b1713]">
                <button type="button" x-on:click="closePreview()" aria-label="{{ __('Fermer l’aperçu') }}"
                    class="absolute right-3 top-3 z-10 grid size-8 place-items-center rounded-full border border-emerald-950/[0.1] bg-white/90 text-[#345448] backdrop-blur transition hover:bg-white hover:text-rose-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/40 dark:border-white/[0.16] dark:bg-[#0b1814]/90 dark:text-[#cfe3db] dark:hover:border-white/30 dark:hover:bg-[#152d25] dark:hover:text-white dark:focus-visible:ring-emerald-400/40">
                    <flux:icon.x-mark class="size-4" aria-hidden="true" />
                </button>
                <div class="aspect-[16/9] w-full overflow-hidden border-b border-emerald-950/[0.06] bg-[#eef5f2] dark:border-white/[0.06] dark:bg-[#0d2018]">
                    <img x-show="preview.image" x-bind:src="preview.image" alt="" class="h-full w-full object-cover object-center" />
                    <template x-if="!preview.image">
                        <div class="size-full">
                            <div x-show="preview.type === 'article'" class="size-full">
                                <x-media-placeholder-3d variant="article" uid="gal-modal-article" />
                            </div>
                            <div x-show="preview.type === 'service'" class="size-full">
                                <x-media-placeholder-3d variant="service" uid="gal-modal-service" />
                            </div>
                            <div x-show="preview.type === 'formation'" class="size-full">
                                <x-media-placeholder-3d variant="formation" uid="gal-modal-formation" />
                            </div>
                            <div x-show="!preview.type || preview.type === 'project'" class="size-full">
                                <x-media-placeholder-3d variant="project" uid="gal-modal-project" />
                            </div>
                        </div>
                    </template>
                </div>
                <div class="p-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border border-emerald-600/25 bg-emerald-500/[0.08] px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300" x-text="preview.label"></span>
                        <span class="font-mono text-xs text-[#64796e] dark:text-[#8ea99e]" x-text="preview.dateLabel"></span>
                    </div>
                    <h3 class="mt-3 text-xl font-bold text-[#0b1f1a] dark:text-white" x-text="preview.title"></h3>
                    <p x-show="preview.excerpt" class="mt-3 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]" x-text="preview.excerpt"></p>
                    <p x-show="preview.reason" class="mt-3 flex items-start gap-2 rounded-xl border border-emerald-600/20 bg-emerald-500/[0.06] px-3 py-2 text-xs text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-200">
                        <flux:icon.sparkles class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                        <span x-text="preview.reason"></span>
                    </p>
                    <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-emerald-950/[0.07] pt-4 dark:border-white/[0.08]">
                        <button type="button" x-on:click="closePreview()" class="inline-flex h-9 items-center rounded-xl border border-emerald-950/[0.1] px-3.5 text-xs font-semibold text-[#345448] transition hover:bg-[#f4faf8] dark:border-white/[0.12] dark:text-[#cfe3db] dark:hover:bg-white/[0.06]">{{ __('Fermer') }}</button>
                        <a x-bind:href="preview.url" wire:navigate class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-emerald-700 px-4 text-xs font-semibold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                            {{ __('Ouvrir la ressource') }}
                            <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </div>
        </template>
    </div>
    <section data-mouse-follow data-hero-animation="alternance" class="mouse-follow-hero relative isolate overflow-hidden border-b border-[#dce9e2] bg-[#f4f9f6] px-4 py-12 dark:border-emerald-950 dark:bg-[#040907] sm:px-6 sm:py-16 lg:py-20">
        <div class="pointer-events-none absolute inset-0 -z-10 opacity-60 dark:opacity-35" aria-hidden="true" style="background-image: linear-gradient(rgba(16, 120, 83, .05) 1px, transparent 1px), linear-gradient(90deg, rgba(16, 120, 83, .05) 1px, transparent 1px); background-size: 52px 52px;"></div>
        <div class="pointer-events-none absolute -right-40 -top-48 -z-10 size-[34rem] rounded-full border border-emerald-700/[0.08] bg-emerald-400/[0.035] dark:border-emerald-400/[0.1] dark:bg-emerald-500/[0.03]" aria-hidden="true"></div>
        <div class="mouse-follow-content relative z-10 mx-auto grid max-w-7xl items-center gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="min-w-0 lg:col-span-7">
                <p class="inline-flex items-center gap-2 font-mono text-[11px] font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">
                    <span aria-hidden="true" class="size-1.5 bg-emerald-500"></span>{{ __('Galerie GauDev') }}
                </p>
                <h1 class="site-public-hero-title mt-4 max-w-3xl font-bold tracking-tight">
                    {{ __('Ce que je construis, écris') }}
                    <span class="block text-emerald-700 dark:text-emerald-400">{{ __('et enseigne') }}</span>
                </h1>
                <p class="site-public-hero-subtitle mt-5 max-w-2xl text-[#586d62] dark:text-[#9aafa4]">{{ __('Un aperçu des projets, des idées et du travail réalisés sur le terrain.') }}</p>
                <div class="mt-7 flex flex-wrap items-center gap-2.5">
                    <a href="#contenus" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-sm bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#03130d] dark:hover:bg-emerald-300">
                        {{ __('Explorer la galerie') }} <flux:icon.arrow-down class="size-4" aria-hidden="true" />
                    </a>
                    <a href="{{ route('contact') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-sm border border-[#cbdcd2] bg-white/70 px-4 text-sm font-semibold text-[#345448] transition-colors hover:border-emerald-600/30 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-emerald-950 dark:bg-[#0a1510]/80 dark:text-zinc-100 dark:hover:border-emerald-700 dark:hover:text-emerald-300">{{ __('Me contacter') }}</a>
                </div>
            </div>

            <aside class="relative overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0b1711] lg:col-span-5" aria-label="{{ __('Explorer les contenus par catégorie') }}">
                <div class="flex items-start justify-between gap-4 border-b border-emerald-950/[0.07] pb-4 dark:border-white/[0.08]">
                    <div>
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">{{ __('Collection GauDev') }}</p>
                        <p class="mt-1 text-sm font-medium text-[#5b7065] dark:text-[#9aafa4]">{{ __('Parcourir par thème') }}</p>
                    </div>
                    <span class="grid size-9 shrink-0 place-items-center border border-emerald-600/15 bg-emerald-50 text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-400/[0.08] dark:text-emerald-300">
                        <flux:icon.rectangle-stack class="size-4" aria-hidden="true" />
                    </span>
                </div>
                <div class="mt-4 flex items-end gap-3">
                    <span class="font-mono text-4xl font-semibold leading-none tracking-tight text-[#10231c] dark:text-white">{{ number_format($totalCount) }}</span>
                    <span class="pb-0.5 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#71877e] dark:text-[#91a89f]">{{ __('contenus') }}</span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    @foreach ([['project', __('Projets'), $counts['project'], 'rectangle-stack'], ['article', __('Articles'), $counts['article'], 'newspaper'], ['formation', __('Formations'), $counts['formation'], 'academic-cap'], ['service', __('Services'), $counts['service'], 'briefcase']] as [$type, $label, $count, $icon])
                        <a href="{{ route('gallery', ['type' => $type]) }}#contenus" wire:navigate aria-label="{{ $label }} · {{ $count }}"
                            class="group flex min-w-0 items-center gap-2.5 border border-[#e0ebe5] bg-[#f8fbf9]/80 px-2.5 py-2.5 text-left transition-colors hover:border-emerald-600/25 hover:bg-emerald-50/70 dark:border-[#183027] dark:bg-[#08120e]/80 dark:hover:border-emerald-400/25 dark:hover:bg-emerald-400/[0.06]">
                            <flux:icon :name="$icon" class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                            <span class="min-w-0 flex-1 truncate text-xs font-medium text-[#345448] dark:text-[#b8cdc4]">{{ $label }}</span>
                            <span class="font-mono text-[10px] tabular-nums text-[#71877e] dark:text-[#91a89f]">{{ $count }}</span>
                        </a>
                    @endforeach
                </div>
            </aside>
        </div>
    </section>

    <section id="contenus" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_auto] xl:items-start">
            <div class="flex min-w-0 flex-wrap gap-2" role="group" aria-label="{{ __('Filtrer par type de contenu') }}">
                @foreach ([['all', 'Tout', $totalCount], ['project', 'Projets', $counts['project']], ['article', 'Articles', $counts['article']], ['service', 'Services', $counts['service']], ['formation', 'Formations', $counts['formation']]] as [$type, $label, $count])
                    <button type="button" wire:click="$set('activeType', '{{ $type }}')" @class([
                        'inline-flex min-h-10 items-center gap-2 rounded-sm border px-3.5 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/30',
                        'border-emerald-600/40 bg-emerald-100 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' => $activeType === $type,
                        'border-[#dce8e1] bg-white text-[#52665b] hover:border-emerald-500/40 dark:border-[#13251d] dark:bg-[#0b1711] dark:text-[#9aafa4]' => $activeType !== $type,
                    ])>
                        {{ $label }} <span @class(['rounded-sm px-1.5 py-0.5 font-mono text-[10px] tabular-nums', 'bg-emerald-500 text-[#032014]' => $activeType === $type, 'bg-[#e7f0eb] text-[#52665b] dark:bg-[#13251d] dark:text-[#9aafa4]' => $activeType !== $type])>{{ $count }}</span>
                    </button>
                @endforeach
            </div>
            <div class="grid min-w-0 gap-3 sm:grid-cols-[minmax(15rem,16rem)_auto_auto]" role="search" aria-label="{{ __('Rechercher dans la galerie') }}">
                <x-public-search-field id="gallery-search" :label="__('Rechercher dans la galerie')"
                    :placeholder="__('Rechercher… (touche /)')" target="search,activeType,sort" />
                <x-responsive-select id="gallery-sort" :aria-label="__('Trier la galerie')" model="sort"
                    :value="$sort" :options="[
                        'recommended' => __('Recommandé pour vous'),
                        'recent' => __('Plus récents'),
                        'oldest' => __('Plus anciens'),
                        'title' => __('A à Z'),
                    ]"
                    class="sm:w-60 [&>button]:min-h-10 [&>button]:rounded-sm [&>button]:border-emerald-950/[0.12] [&>button]:bg-white [&>button]:px-3.5 [&>button]:text-[#14251d] dark:[&>button]:border-white/[0.12] dark:[&>button]:bg-[#0b1713] dark:[&>button]:text-white" />
                <div class="inline-flex h-10 items-center rounded-xl border border-emerald-950/[0.1] bg-white p-1 dark:border-white/[0.1] dark:bg-[#0b1713]" role="group" aria-label="{{ __('Mode d’affichage') }}">
                    <flux:tooltip content="{{ __('Vue grille') }}" position="top">
                        <button type="button" x-on:click="setView('grid')" x-bind:aria-pressed="viewMode === 'grid'" aria-label="{{ __('Vue grille') }}"
                            x-bind:class="viewMode === 'grid' ? 'bg-emerald-500/12 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200' : 'text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'"
                            class="grid size-8 place-items-center rounded-lg transition-colors">
                            <flux:icon.squares-2x2 class="size-4" aria-hidden="true" />
                        </button>
                    </flux:tooltip>
                    <flux:tooltip content="{{ __('Vue liste') }}" position="top">
                        <button type="button" x-on:click="setView('list')" x-bind:aria-pressed="viewMode === 'list'" aria-label="{{ __('Vue liste') }}"
                            x-bind:class="viewMode === 'list' ? 'bg-emerald-500/12 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200' : 'text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'"
                            class="grid size-8 place-items-center rounded-lg transition-colors">
                            <flux:icon.bars-3 class="size-4" aria-hidden="true" />
                        </button>
                    </flux:tooltip>
                </div>
            </div>

            @if ($activeType !== 'all' || filled($search) || $sort !== 'recommended')
                @php
                    $activeTypeLabel = match ($activeType) {
                        'project' => __('Projets'),
                        'article' => __('Articles'),
                        'service' => __('Services'),
                        'formation' => __('Formations'),
                        default => __('Type sélectionné'),
                    };
                    $activeSortLabel = match ($sort) {
                        'recent' => __('Plus récents'),
                        'oldest' => __('Plus anciens'),
                        'title' => __('A à Z'),
                        default => __('Recommandé pour vous'),
                    };
                @endphp
                <div class="flex min-w-0 flex-wrap items-center gap-2 border-t border-emerald-950/[0.07] pt-3 text-xs dark:border-white/[0.08] xl:col-span-2" aria-label="{{ __('Filtres actifs') }}">
                    <span class="mr-1 font-semibold uppercase tracking-[0.12em] text-[#60776b] dark:text-[#91a89f]">{{ __('Filtres actifs') }}</span>
                    @if ($activeType !== 'all')
                        <button type="button" wire:click="$set('activeType', 'all')" class="inline-flex items-center gap-1.5 rounded-sm border border-emerald-700/20 bg-emerald-50 px-2.5 py-1.5 font-medium text-emerald-900 hover:border-emerald-600/45 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            {{ __('Type') }} · {{ $activeTypeLabel }}<flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                        </button>
                    @endif
                    @if (filled($search))
                        <button type="button" wire:click="$set('search', '')" class="inline-flex max-w-full items-center gap-1.5 rounded-sm border border-emerald-700/20 bg-emerald-50 px-2.5 py-1.5 font-medium text-emerald-900 hover:border-emerald-600/45 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            <span class="truncate">{{ __('Recherche') }} · {{ $search }}</span><flux:icon.x-mark class="size-3.5 shrink-0" aria-hidden="true" />
                        </button>
                    @endif
                    @if ($sort !== 'recommended')
                        <button type="button" wire:click="$set('sort', 'recommended')" class="inline-flex items-center gap-1.5 rounded-sm border border-emerald-700/20 bg-emerald-50 px-2.5 py-1.5 font-medium text-emerald-900 hover:border-emerald-600/45 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            {{ __('Tri') }} · {{ $activeSortLabel }}<flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                        </button>
                    @endif
                </div>
            @endif
        </div>

        @if ($sort === 'recommended')
            <aside class="mt-6 flex flex-col gap-4 rounded-sm border border-emerald-600/20 bg-white p-4 dark:border-emerald-500/20 dark:bg-[#0b1711] sm:flex-row sm:items-center sm:justify-between sm:p-5" aria-label="{{ __('Comment les contenus sont recommandés') }}">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xs bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"><flux:icon.sparkles class="size-5" /></span>
                    <div>
                        <p class="text-sm font-semibold">{{ $personalizedCount > 0 ? __('Des idées liées à votre parcours') : __('Une sélection variée à découvrir') }}</p>
                        <p class="mt-1 text-xs leading-5 text-[#5b7065] dark:text-[#9aafa4]">{{ $personalizedCount > 0 ? __('Les suggestions tiennent compte de vos compétences, de votre progression et de vos projets favoris.') : __('Les contenus récents sont répartis entre projets, formations, articles et services. Vos activités affineront les prochaines suggestions.') }}</p>
                    </div>
                </div>
                @if ($personalizedCount > 0)
                    <span class="w-fit shrink-0 rounded-xs border border-emerald-600/20 bg-emerald-500/5 px-3 py-1.5 font-mono text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Suggestions personnalisées : :count', ['count' => $personalizedCount]) }}</span>
                @endif
            </aside>
        @endif

        @if ($items->isNotEmpty())
            @php($featuredItem = $items->firstWhere('type', 'project') ?? $items->first())
            @php($remainingItems = $items->reject(fn (array $item): bool => $item['key'] === $featuredItem['key']))
            <div
                x-bind:class="viewMode === 'list' ? 'grid-cols-1' : 'sm:grid-cols-2 lg:grid-cols-3'"
                class="mt-8 grid gap-5">
                <article wire:key="gallery-featured-{{ $featuredItem['key'] }}"
                    x-bind:class="viewMode === 'list' ? 'sm:col-span-1 sm:grid-cols-[16rem_minmax(0,1fr)]' : 'sm:col-span-2 sm:grid-cols-2'"
                    class="gallery-card-reveal group overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/35 dark:border-white/[0.08] dark:bg-[#0b1711] dark:hover:border-emerald-400/30 sm:grid">
                    <a href="{{ $featuredItem['url'] }}" wire:navigate aria-label="Découvrir {{ $featuredItem['title'] }}" class="relative flex min-h-64 items-center justify-center overflow-hidden bg-[#eef5f2] dark:bg-[#0d2018] sm:min-h-[22rem]">
                        @if ($featuredItem['image'])
                            <img src="{{ $featuredItem['image'] }}" alt="{{ $featuredItem['title'] }}" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-[1.03]">
                        @else
                            <x-media-placeholder-3d :variant="$featuredItem['type']" :uid="'gal-feat-'.$featuredItem['key']" />
                        @endif
                    </a>
                    <div class="flex min-h-full flex-col p-6 sm:p-8">
                        <span class="w-fit rounded-md border border-emerald-700/15 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-900 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-200">{{ $featuredItem['label'] }} · {{ __('À la une') }}</span>
                        <h2 class="mt-4 text-2xl font-semibold leading-tight tracking-tight sm:text-3xl">{{ $featuredItem['title'] }}</h2>
                        @if ($featuredItem['excerpt'] !== '')
                            <p class="mt-3 text-sm leading-7 text-[#52645c] dark:text-[#a8bfb6]">{{ $featuredItem['excerpt'] }}</p>
                        @endif
                        @if (filled($featuredItem['recommendation_reason']))
                            <p class="mt-4 flex items-start gap-2 text-xs leading-5 text-emerald-800 dark:text-emerald-300"><flux:icon.sparkles class="mt-0.5 size-4 shrink-0" /><span><span class="font-semibold">{{ __('Recommandé pour vous') }}</span> · {{ $featuredItem['recommendation_reason'] }}</span></p>
                        @endif
                        <div class="mt-auto flex items-end justify-between gap-4 border-t border-emerald-950/[0.06] pt-5 dark:border-white/[0.07]">
                            <span class="font-mono text-xs text-[#64796e] dark:text-[#8ca296]">{{ $featuredItem['date']?->translatedFormat('d/m/Y') ?? 'GauDev' }}</span>
                            <a href="{{ $featuredItem['url'] }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:text-emerald-950 dark:text-emerald-300 dark:hover:text-emerald-200">
                                <span>{{ __('Découvrir') }}</span>
                                <flux:icon.arrow-right class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                </article>

                @foreach ($remainingItems as $item)
                    @php($typeStyles = match ($item['type']) {
                        'article' => ['badge' => 'border-sky-700/15 bg-sky-50 text-sky-900 dark:border-sky-400/20 dark:bg-sky-400/10 dark:text-sky-200', 'link' => 'text-emerald-800 dark:text-emerald-300'],
                        'service' => ['badge' => 'border-amber-700/15 bg-amber-50 text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200', 'link' => 'text-emerald-800 dark:text-emerald-300'],
                        'formation' => ['badge' => 'border-teal-700/15 bg-teal-50 text-teal-900 dark:border-teal-400/20 dark:bg-teal-400/10 dark:text-teal-200', 'link' => 'text-emerald-800 dark:text-emerald-300'],
                        default => ['badge' => 'border-emerald-700/15 bg-emerald-50 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200', 'link' => 'text-emerald-800 dark:text-emerald-300'],
                    })
                    <article wire:key="gallery-{{ $item['key'] }}"
                        x-bind:class="viewMode === 'list' ? 'min-h-0 sm:grid sm:grid-cols-[15rem_minmax(0,1fr)]' : 'flex-col'"
                        class="gallery-card-reveal group flex overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/30 dark:border-white/[0.08] dark:bg-[#0b1711] dark:hover:border-emerald-400/30">
                        <a href="{{ $item['url'] }}" wire:navigate aria-label="Voir {{ $item['title'] }}" class="relative block aspect-[16/9] w-full overflow-hidden border-b border-emerald-950/[0.06] bg-[#eef5f2] dark:border-white/[0.06] dark:bg-[#0d2018]" x-bind:class="viewMode === 'list' ? 'sm:aspect-auto sm:h-full sm:border-r sm:border-b-0' : ''">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" decoding="async" class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-[1.03]">
                            @else
                                <x-media-placeholder-3d :variant="$item['type']" :uid="'gal-'.$item['key']" />
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            <span class="w-fit rounded-md border px-2 py-0.5 text-[11px] font-medium {{ $typeStyles['badge'] }}">{{ $item['label'] }}</span>
                            <h2 class="mt-3 line-clamp-2 text-lg font-semibold leading-snug text-[#0b1f1a] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">{{ $item['title'] }}</h2>
                            @if ($item['excerpt'] !== '')
                                <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#52645c] dark:text-[#a8bfb6]">{{ $item['excerpt'] }}</p>
                            @endif
                            @if (filled($item['recommendation_reason']))
                                <p class="mt-3 flex items-start gap-2 text-xs leading-5 text-emerald-800 dark:text-emerald-300"><flux:icon.sparkles class="mt-0.5 size-4 shrink-0" /><span><span class="font-semibold">{{ __('Pour vous') }}</span> · {{ $item['recommendation_reason'] }}</span></p>
                            @endif
                            <div class="mt-auto flex items-center justify-between gap-3 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.07]">
                                <span class="font-mono text-xs text-[#64796e] dark:text-[#8ca296]">{{ $item['date']?->translatedFormat('d/m/Y') ?? 'À découvrir' }}</span>
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                        x-on:click="openPreview(@js([
                                            'type' => $item['type'],
                                            'title' => $item['title'],
                                            'label' => $item['label'],
                                            'excerpt' => $item['excerpt'],
                                            'image' => $item['image'],
                                            'url' => $item['url'],
                                            'reason' => $item['recommendation_reason'],
                                            'dateLabel' => $item['date']?->translatedFormat('d/m/Y') ?? 'À découvrir',
                                        ]))"
                                        class="inline-flex h-7 items-center gap-1 rounded-lg border border-emerald-950/[0.09] px-2 text-[11px] font-medium text-[#4f6d63] transition hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:text-[#9cb2a9] dark:hover:border-emerald-400/35 dark:hover:text-white">
                                        <flux:icon.eye class="size-3.5" aria-hidden="true" />
                                        <span class="hidden sm:inline">{{ __('Aperçu') }}</span>
                                    </button>
                                    <a href="{{ $item['url'] }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline {{ $typeStyles['link'] }}">
                                        <span>{{ $item['type'] === 'article' ? __('Lire') : __('Découvrir') }}</span>
                                        <flux:icon.arrow-right class="size-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($hasMore)
                <div class="mt-8 flex flex-col items-center gap-3 border-t border-[#dce9e2] pt-7 text-center dark:border-[#183027]" aria-live="polite">
                    <p class="text-sm text-[#5b7065] dark:text-[#9aafa4]">{{ __(':count contenus affichés. La suite est chargée à la demande.', ['count' => $items->count()]) }}</p>
                    <button type="button" wire:click="showMore" wire:loading.attr="disabled" wire:target="showMore" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-sm border border-emerald-700 bg-emerald-700 px-6 font-semibold text-white transition hover:border-emerald-800 hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/30 disabled:cursor-wait disabled:opacity-70 dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#03130d] dark:hover:bg-emerald-400">
                        <span wire:loading.remove wire:target="showMore" class="inline-flex items-center gap-2">{{ __('Voir plus') }} <flux:icon.arrow-down class="size-4" aria-hidden="true" /></span>
                        <span wire:loading wire:target="showMore">{{ __('Chargement des contenus…') }}</span>
                    </button>
                </div>
            @endif
        @else
            <div class="mt-8 rounded-xl border border-dashed border-[#cbdcd2] bg-white px-6 py-16 text-center dark:border-white/15 dark:bg-[#0b1711]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true">
                    <flux:icon.magnifying-glass class="size-6" />
                </span>
                <h2 class="mt-5 text-xl font-semibold">{{ __('Aucun contenu trouvé') }}</h2>
                <p class="mt-2 text-[#5b7065] dark:text-[#9aafa4]">{{ __('Essaie un autre terme ou sélectionne une autre catégorie.') }}</p>
                <button type="button" wire:click="$set('search', '')" class="mt-5 inline-flex min-h-10 items-center justify-center rounded-lg border border-[#cbdcd2] px-4 text-sm font-semibold transition-colors hover:border-emerald-600 dark:border-white/15">{{ __('Effacer la recherche') }}</button>
            </div>
        @endif

        <section class="mt-16 rounded-xl border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0b1711] sm:flex sm:items-center sm:justify-between sm:gap-8 sm:p-10">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ __('Un projet en tête ?') }}</p>
                <h2 class="mt-3 text-2xl font-bold sm:text-3xl">{{ __('Parlons de ce que nous pouvons construire ensemble.') }}</h2>
            </div>
            <a href="{{ route('work-with-us') }}" wire:navigate class="mt-6 inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#03130d] dark:hover:bg-emerald-300 sm:mt-0">{{ __('Travaillons ensemble') }} <flux:icon.arrow-right class="size-4" aria-hidden="true" /></a>
        </section>
    </section>
</main>
