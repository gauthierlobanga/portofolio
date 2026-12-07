<?php

use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    #[Url(as: 'type', except: 'all')]
    public string $activeType = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'sort', except: 'recent')]
    public string $sort = 'recent';

    public function with(): array
    {
        $items = collect([
            ...Project::query()->active()->with('media')->latest('start_date')->limit(24)->get()
                ->map(fn (Project $project): array => [
                    'key' => 'project-'.$project->getKey(),
                    'type' => 'project',
                    'label' => 'Projet',
                    'title' => $project->localized('title'),
                    'excerpt' => $project->localizedPlainText('excerpt', 180) ?: $project->localizedPlainText('content', 180),
                    'date' => $project->start_date,
                    'url' => route('projects.show', $project),
                    'image' => $project->getFirstMediaUrl('cover', 'thumb') ?: $project->getFirstMediaUrl('gallery', 'thumb'),
                ]),
            ...Post::query()->published()->with('media')->latest('published_at')->limit(24)->get()
                ->map(fn (Post $post): array => [
                    'key' => 'post-'.$post->getKey(),
                    'type' => 'article',
                    'label' => 'Article',
                    'title' => $post->localized('title'),
                    'excerpt' => $post->localizedPlainText('excerpt', 180) ?: $post->localizedPlainText('content', 180),
                    'date' => $post->published_at,
                    'url' => route('posts.show', $post->slug),
                    'image' => $post->getFirstMediaUrl('featured', 'card') ?: $post->getFirstMediaUrl('featured'),
                ]),
            ...Service::query()->active()->with('media')->ordered()->limit(24)->get()
                ->map(fn (Service $service): array => [
                    'key' => 'service-'.$service->getKey(),
                    'type' => 'service',
                    'label' => 'Service',
                    'title' => $service->localized('title'),
                    'excerpt' => $service->localizedPlainText('excerpt', 180) ?: $service->localizedPlainText('content', 180),
                    'date' => $service->updated_at,
                    'url' => route('services.show', $service),
                    'image' => $service->image_thumb_url,
                ]),
            ...Formation::query()->published()->with('media')->latest('published_at')->limit(24)->get()
                ->map(fn (Formation $formation): array => [
                    'key' => 'formation-'.$formation->getKey(),
                    'type' => 'formation',
                    'label' => 'Formation',
                    'title' => $formation->localized('title'),
                    'excerpt' => $formation->localizedPlainText('excerpt', 180) ?: $formation->localizedPlainText('content', 180) ?: (string) $formation->localized('subtitle'),
                    'date' => $formation->published_at,
                    'url' => route('formations.show', $formation->slug),
                    'image' => $formation->getFirstMediaUrl('cover', 'card') ?: $formation->getFirstMediaUrl('gallery', 'card'),
                ]),
        ])->values();

        $type = in_array($this->activeType, ['all', 'project', 'article', 'service', 'formation'], true)
            ? $this->activeType
            : 'all';
        $search = mb_strtolower(trim($this->search));
        $counts = collect(['project', 'article', 'service', 'formation'])
            ->mapWithKeys(fn (string $itemType): array => [$itemType => $items->where('type', $itemType)->count()]);

        $filteredItems = $items
            ->when($type !== 'all', fn (Collection $collection): Collection => $collection->where('type', $type))
            ->when($search !== '', fn (Collection $collection): Collection => $collection->filter(
                fn (array $item): bool => str_contains(mb_strtolower($item['title'].' '.$item['excerpt']), $search),
            ));

        $filteredItems = match ($this->sort) {
            'oldest' => $filteredItems->sortBy(fn (array $item): int => $item['date']?->getTimestamp() ?? 0),
            'title' => $filteredItems->sortBy(fn (array $item): string => mb_strtolower($item['title'])),
            default => $filteredItems->sortByDesc(fn (array $item): int => $item['date']?->getTimestamp() ?? 0),
        };

        return [
            'items' => $filteredItems->values(),
            'counts' => $counts,
            'totalCount' => $items->count(),
        ];
    }
};
?>

<main class="bg-[#f4f9f6] text-[#0b1713] dark:bg-[#040907] dark:text-[#edf5f0]">
    <section class="relative isolate overflow-hidden border-b border-[#dce9e2] bg-[#f4f9f6] px-4 py-20 dark:border-emerald-950 dark:bg-[#040907] sm:px-6 sm:py-28 lg:py-32">
        <div class="pointer-events-none absolute inset-0 -z-10 opacity-70 dark:opacity-40" aria-hidden="true" style="background-image: linear-gradient(rgba(16, 120, 83, .055) 1px, transparent 1px), linear-gradient(90deg, rgba(16, 120, 83, .055) 1px, transparent 1px); background-size: 58px 58px;"></div>
        <div class="pointer-events-none absolute left-1/2 top-1/2 -z-10 aspect-[2/1] w-[min(92vw,74rem)] -translate-x-1/2 -translate-y-1/2 rounded-[50%] border border-emerald-700/20 dark:border-emerald-500/20" aria-hidden="true"></div>
        <div class="pointer-events-none absolute left-1/2 top-1/2 -z-10 aspect-[2/1] w-[min(70vw,52rem)] -translate-x-1/2 -translate-y-1/2 rounded-[50%] border border-emerald-700/20 dark:border-emerald-500/20" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl text-center">
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700 dark:text-emerald-400">{{ __('Galerie') }}</p>
            <h1 class="mx-auto mt-5 max-w-4xl text-4xl font-bold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl">{{ __('Ce que je construis, écris') }}<br class="hidden sm:block"> {{ __('et enseigne') }}<span class="ml-2 inline-block h-[0.8em] w-2.5 translate-y-1 rounded-sm bg-emerald-500" aria-hidden="true"></span></h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-[#586d62] dark:text-[#9aafa4] sm:text-xl">{{ __('Un aperçu des projets, des idées et du travail réalisés sur le terrain.') }}</p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="#contenus" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-emerald-500 px-6 font-semibold text-[#03130d] transition hover:bg-emerald-400 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/30">{{ __('Explorer la galerie') }} <span class="ml-2" aria-hidden="true">↓</span></a>
                <a href="{{ route('contact') }}" wire:navigate class="inline-flex min-h-12 items-center justify-center rounded-xl border border-[#cbdcd2] bg-white/80 px-6 font-semibold text-[#14251d] transition hover:border-emerald-600 dark:border-emerald-950 dark:bg-[#0a1510] dark:text-zinc-100 dark:hover:border-emerald-700">{{ __('Me contacter') }}</a>
            </div>
        </div>
        <span class="absolute left-[8%] top-[28%] hidden -rotate-6 items-center gap-2 rounded-2xl border border-[#cfe3dc] bg-white/90 px-4 py-2.5 text-sm font-semibold dark:border-emerald-950 dark:bg-[#0b1711] lg:inline-flex">
            <flux:icon.rectangle-stack class="size-4 text-emerald-600 dark:text-emerald-400" /> {{ __('Projets') }}
        </span>
        <span class="absolute right-[8%] top-[26%] hidden rotate-6 items-center gap-2 rounded-2xl border border-[#cfe3dc] bg-white/90 px-4 py-2.5 text-sm font-semibold dark:border-emerald-950 dark:bg-[#0b1711] lg:inline-flex">
            <flux:icon.newspaper class="size-4 text-sky-600 dark:text-sky-400" /> {{ __('Articles') }}
        </span>
        <span class="absolute bottom-[20%] left-[12%] hidden rotate-3 items-center gap-2 rounded-2xl border border-[#cfe3dc] bg-white/90 px-4 py-2.5 text-sm font-semibold dark:border-emerald-950 dark:bg-[#0b1711] lg:inline-flex">
            <flux:icon.academic-cap class="size-4 text-rose-600 dark:text-rose-400" /> {{ __('Formations') }}
        </span>
        <span class="absolute bottom-[22%] right-[11%] hidden -rotate-3 items-center gap-2 rounded-2xl border border-[#cfe3dc] bg-white/90 px-4 py-2.5 text-sm font-semibold dark:border-emerald-950 dark:bg-[#0b1711] lg:inline-flex">
            <flux:icon.briefcase class="size-4 text-amber-600 dark:text-amber-400" /> {{ __('Services') }}
        </span>
    </section>

    <section id="contenus" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Filtrer par type de contenu') }}">
                @foreach ([['all', 'Tout', $totalCount], ['project', 'Projets', $counts['project']], ['article', 'Articles', $counts['article']], ['service', 'Services', $counts['service']], ['formation', 'Formations', $counts['formation']]] as [$type, $label, $count])
                    <button type="button" wire:click="$set('activeType', '{{ $type }}')" @class([
                        'inline-flex min-h-11 items-center gap-2 rounded-xl border px-4 font-medium transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/25',
                        'border-emerald-600/40 bg-emerald-100 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' => $activeType === $type,
                        'border-[#dce8e1] bg-white text-[#52665b] hover:border-emerald-500/40 dark:border-[#13251d] dark:bg-[#0b1711] dark:text-[#9aafa4]' => $activeType !== $type,
                    ])>
                        {{ $label }} <span @class(['rounded-lg px-2 py-0.5 text-xs', 'bg-emerald-500 text-[#032014]' => $activeType === $type, 'bg-[#e7f0eb] text-[#52665b] dark:bg-[#13251d] dark:text-[#9aafa4]' => $activeType !== $type])>{{ $count }}</span>
                    </button>
                @endforeach
            </div>
            <div class="grid gap-3 sm:grid-cols-[minmax(15rem,1fr)_auto]">
                <label class="sr-only" for="gallery-search">{{ __('Rechercher dans la galerie') }}</label>
                <input id="gallery-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Rechercher dans la galerie') }}" class="min-h-12 w-full rounded-xl border border-[#d2e1d8] bg-white px-4 text-[#14251d] outline-none placeholder:text-[#73877c] focus:border-emerald-600 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#183027] dark:bg-[#09120e] dark:text-white dark:placeholder:text-[#748a7e]">
                <label class="sr-only" for="gallery-sort">{{ __('Trier la galerie') }}</label>
                <select id="gallery-sort" wire:model.live="sort" class="min-h-12 rounded-xl border border-[#d2e1d8] bg-white px-4 text-[#14251d] outline-none focus:border-emerald-600 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#183027] dark:bg-[#09120e] dark:text-white">
                    <option value="recent">{{ __('Plus récents') }}</option>
                    <option value="oldest">{{ __('Plus anciens') }}</option>
                    <option value="title">{{ __('A à Z') }}</option>
                </select>
            </div>
        </div>

        @if ($items->isNotEmpty())
            @php($featuredItem = $items->firstWhere('type', 'project') ?? $items->first())
            @php($remainingItems = $items->reject(fn (array $item): bool => $item['key'] === $featuredItem['key']))
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <article class="group overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white transition hover:border-emerald-500/40 dark:border-[#1a332c] dark:bg-[#0b1711] sm:col-span-2 sm:grid sm:grid-cols-2">
                    <a href="{{ $featuredItem['url'] }}" wire:navigate aria-label="Découvrir {{ $featuredItem['title'] }}" class="relative flex min-h-64 items-center justify-center overflow-hidden bg-[#edf5f0] dark:bg-[#0d2018] sm:min-h-[24rem]">
                        @if ($featuredItem['image'])
                            <img src="{{ $featuredItem['image'] }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
                        @else
                            <div class="absolute inset-0 opacity-60 dark:opacity-40" aria-hidden="true" style="background-image: linear-gradient(rgba(16, 120, 83, .08) 1px, transparent 1px), linear-gradient(90deg, rgba(16, 120, 83, .08) 1px, transparent 1px); background-size: 32px 32px;"></div>
                            <span class="relative flex size-20 items-center justify-center rounded-2xl border border-emerald-600 bg-white text-emerald-700 dark:border-emerald-500 dark:bg-[#0a1510] dark:text-emerald-400" aria-hidden="true"><svg class="size-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8-4 8 4-8 4-8-4Zm0 5 8 4 8-4M4 17l8 4 8-4" /></svg></span>
                        @endif
                    </a>
                    <div class="flex min-h-full flex-col p-6 sm:p-8">
                        <span class="w-fit rounded-full border border-emerald-600 px-3 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:border-emerald-500 dark:text-emerald-400">{{ $featuredItem['label'] }} · À la une</span>
                        <h2 class="mt-5 text-2xl font-bold leading-tight sm:text-3xl">{{ $featuredItem['title'] }}</h2>
                        @if ($featuredItem['excerpt'] !== '')
                            <p class="mt-4 leading-7 text-[#5b7065] dark:text-[#9aafa4]">{{ $featuredItem['excerpt'] }}</p>
                        @endif
                        <div class="mt-auto flex items-end justify-between gap-4 border-t border-[#e0ebe5] pt-5 dark:border-[#183027]">
                            <span class="font-mono text-xs text-[#64796e] dark:text-[#8ca296]">{{ $featuredItem['date']?->translatedFormat('d/m/Y') ?? 'GauDev' }}</span>
                            <a href="{{ $featuredItem['url'] }}" wire:navigate class="inline-flex items-center gap-2 font-semibold text-emerald-700 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">{{ __('Découvrir') }} <span aria-hidden="true">→</span></a>
                        </div>
                    </div>
                </article>

                @foreach ($remainingItems as $item)
                    @php($typeStyles = match ($item['type']) {
                        'article' => ['icon' => 'border-sky-600 text-sky-700 dark:border-sky-500 dark:text-sky-400', 'badge' => 'border-sky-600 text-sky-700 dark:border-sky-500 dark:text-sky-400', 'link' => 'text-sky-700 dark:text-sky-400'],
                        'service' => ['icon' => 'border-amber-600 text-amber-700 dark:border-amber-500 dark:text-amber-400', 'badge' => 'border-amber-600 text-amber-700 dark:border-amber-500 dark:text-amber-400', 'link' => 'text-amber-700 dark:text-amber-400'],
                        'formation' => ['icon' => 'border-rose-600 text-rose-700 dark:border-rose-500 dark:text-rose-400', 'badge' => 'border-rose-600 text-rose-700 dark:border-rose-500 dark:text-rose-400', 'link' => 'text-rose-700 dark:text-rose-400'],
                        default => ['icon' => 'border-emerald-600 text-emerald-700 dark:border-emerald-500 dark:text-emerald-400', 'badge' => 'border-emerald-600 text-emerald-700 dark:border-emerald-500 dark:text-emerald-400', 'link' => 'text-emerald-700 dark:text-emerald-400'],
                    })
                    <article wire:key="gallery-{{ $item['key'] }}" class="group flex min-h-[25rem] flex-col overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white transition hover:border-emerald-500/40 dark:border-[#1a332c] dark:bg-[#0b1711]">
                        <a href="{{ $item['url'] }}" wire:navigate aria-label="Voir {{ $item['title'] }}" class="relative flex h-44 items-center justify-center overflow-hidden bg-[#edf5f0] dark:bg-[#0d2018]">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
                            @else
                                <div class="absolute inset-0 opacity-60 dark:opacity-40" aria-hidden="true" style="background-image: linear-gradient(rgba(16, 120, 83, .08) 1px, transparent 1px), linear-gradient(90deg, rgba(16, 120, 83, .08) 1px, transparent 1px); background-size: 32px 32px;"></div>
                                <span class="relative flex size-16 items-center justify-center rounded-2xl border bg-white dark:bg-[#0a1510] {{ $typeStyles['icon'] }}" aria-hidden="true">
                                    @if ($item['type'] === 'article')
                                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 4v5h5M9 13h6m-6 3h6"/></svg>
                                    @elseif ($item['type'] === 'formation')
                                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="m3 8 9-4 9 4-9 4-9-4Zm4 2v5c3 2 7 2 10 0v-5m5-2v6"/></svg>
                                    @else
                                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="m8 8-4 4 4 4m8-8 4 4-4 4m-3-11-2 14"/></svg>
                                    @endif
                                </span>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-5 sm:p-6">
                            <span class="w-fit rounded-full border px-3 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.18em] {{ $typeStyles['badge'] }}">{{ $item['label'] }}</span>
                            <h2 class="mt-4 text-xl font-bold leading-snug">{{ $item['title'] }}</h2>
                            @if ($item['excerpt'] !== '')
                                <p class="mt-3 line-clamp-3 leading-6 text-[#5b7065] dark:text-[#9aafa4]">{{ $item['excerpt'] }}</p>
                            @endif
                            <div class="mt-auto flex items-center justify-between gap-3 border-t border-[#e0ebe5] pt-4 dark:border-[#183027]">
                                <span class="font-mono text-xs text-[#64796e] dark:text-[#8ca296]">{{ $item['date']?->translatedFormat('d/m/Y') ?? 'À découvrir' }}</span>
                                <a href="{{ $item['url'] }}" wire:navigate class="inline-flex items-center gap-2 font-semibold hover:underline {{ $typeStyles['link'] }}">{{ $item['type'] === 'article' ? 'Lire' : 'Découvrir' }} <span aria-hidden="true">→</span></a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="mt-8 rounded-3xl border border-dashed border-[#cbdcd2] bg-white px-6 py-16 text-center dark:border-[#183027] dark:bg-[#0b1711]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300" aria-hidden="true">⌕</span>
                <h2 class="mt-5 text-xl font-semibold">{{ __('Aucun contenu trouvé') }}</h2>
                <p class="mt-2 text-[#5b7065] dark:text-[#9aafa4]">{{ __('Essaie un autre terme ou sélectionne une autre catégorie.') }}</p>
                <button type="button" wire:click="$set('search', '')" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl border border-[#cbdcd2] px-5 font-semibold hover:border-emerald-600 dark:border-[#183027]">{{ __('Effacer la recherche') }}</button>
            </div>
        @endif

        <section class="mt-16 rounded-3xl border border-emerald-600/40 bg-white p-6 dark:border-emerald-800 dark:bg-[#0b1711] sm:flex sm:items-center sm:justify-between sm:gap-8 sm:p-10">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ __('Un projet en tête ?') }}</p>
                <h2 class="mt-3 text-2xl font-bold sm:text-3xl">{{ __('Parlons de ce que nous pouvons construire ensemble.') }}</h2>
            </div>
            <a href="{{ route('work-with-us') }}" wire:navigate class="mt-6 inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-emerald-500 px-6 font-semibold text-[#03130d] transition hover:bg-emerald-400 sm:mt-0">{{ __('Travaillons ensemble') }} <span class="ml-2" aria-hidden="true">→</span></a>
        </section>
    </section>
</main>
