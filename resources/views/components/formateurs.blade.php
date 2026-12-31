@props(['trainers'])

@php
    $list = collect($trainers);
    $domainCounts = $list
        ->flatMap(fn (array $trainer): array => array_unique($trainer['display_domains'] ?? $trainer['domains']))
        ->countBy()
        ->sortKeys();

    $totalFormations = (int) $list->sum(fn (array $trainer): int => (int) ($trainer['stats']['formations'] ?? 0));
    $totalModules = (int) $list->sum(fn (array $trainer): int => (int) ($trainer['stats']['modules'] ?? 0));
    $totalPosts = (int) $list->sum(fn (array $trainer): int => (int) ($trainer['stats']['posts'] ?? 0));
    $isSingle = $list->count() === 1;
@endphp

<section
    class="bg-[#f8fbfa] px-4 py-12 text-[#17201c] dark:bg-[#060f0c] dark:text-[#e8f2ef] sm:px-6 sm:py-16 lg:px-8"
    x-data="{
        activeDomain: '',
        activeDomainTabId: 'formateurs-domain-all',
        search: '',
        sortBy: 'name-asc',
        matches(card) {
            const query = this.search.trim().toLocaleLowerCase();
            const domains = JSON.parse(card.dataset.domains);

            return (!this.activeDomain || domains.includes(this.activeDomain))
                && card.dataset.search.toLocaleLowerCase().includes(query);
        },
        visibleCount() {
            const grid = this.$refs.grid;

            return grid
                ? [...grid.querySelectorAll('[data-trainer-card]')].filter((card) => this.matches(card)).length
                : 0;
        },
        sortCards() {
            const grid = this.$refs.grid;

            if (!grid) return;

            const cards = [...grid.querySelectorAll('[data-trainer-card]')];

            cards.sort((first, second) => {
                if (this.sortBy === 'formations-desc') {
                    const diff = Number(second.dataset.formations) - Number(first.dataset.formations);
                    if (diff !== 0) return diff;
                }

                const direction = this.sortBy === 'name-desc' ? -1 : 1;
                return direction * first.dataset.name.localeCompare(second.dataset.name, 'fr', { sensitivity: 'base' });
            });
            cards.forEach((card) => grid.append(card));
        },
        moveTab(current, direction) {
            const tabs = [...this.$refs.domainTabs.querySelectorAll('[role=tab]')];
            const nextIndex = (tabs.indexOf(current) + direction + tabs.length) % tabs.length;

            tabs[nextIndex]?.focus();
            tabs[nextIndex]?.click();
        },
        focusTab(edge) {
            const tabs = [...this.$refs.domainTabs.querySelectorAll('[role=tab]')];
            const target = tabs[edge === 'first' ? 0 : tabs.length - 1];

            target?.focus();
            target?.click();
        },
        animateMatches() {
            this.$nextTick(() => {
                const grid = this.$refs.grid;

                if (!grid || !window.gsap || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

                const visibleCards = [...grid.querySelectorAll('[data-trainer-card]')].filter((card) => this.matches(card));

                window.gsap.fromTo(visibleCards, { autoAlpha: 0, y: 10 }, {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.28,
                    stagger: 0.035,
                    ease: 'power2.out',
                    overwrite: true,
                    clearProps: 'opacity,visibility,transform',
                });
            });
        },
        resetFilters() {
            this.activeDomain = '';
            this.activeDomainTabId = 'formateurs-domain-all';
            this.search = '';
            this.sortBy = 'name-asc';
            this.sortCards();
            this.animateMatches();
        },
        init() {
            this.sortCards();
            this.$watch('activeDomain', () => this.animateMatches());
            this.$watch('search', () => this.animateMatches());
            this.$watch('sortBy', () => {
                this.sortCards();
                this.animateMatches();
            });
            this.$nextTick(() => this.animateMatches());
        },
    }">
    <div class="mx-auto max-w-6xl">
        <header class="mb-9 grid gap-8 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-7">
                <p class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                    <span aria-hidden="true" class="h-px w-6 bg-emerald-700/60 dark:bg-emerald-300/60"></span>
                    {{ __('L’équipe pédagogique GauDev') }}
                </p>
                <h1 class="mt-3 text-balance text-3xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white sm:text-4xl lg:text-[2.75rem] lg:leading-[1.12]">
                    {{ __('Apprenez avec des praticiens') }}
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-[#52645c] dark:text-[#a8bfb6] sm:text-base">
                    {{ __('Découvrez les formateurs et formatrices vérifiés qui conçoivent nos parcours, partagent leur expérience terrain et vous accompagnent dans votre progression.') }}
                </p>
            </div>

            @if ($list->isNotEmpty())
                <dl class="grid grid-cols-2 gap-3 lg:col-span-5">
                    <div class="flex items-center gap-3 rounded-lg border border-emerald-950/[0.07] bg-white px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#0b1814]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.users class="size-4" />
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">{{ __('Formateurs') }}</dt>
                            <dd class="text-lg font-semibold tabular-nums leading-tight text-[#0b1f1a] dark:text-white">{{ $list->count() }}</dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-lg border border-emerald-950/[0.07] bg-white px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#0b1814]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.academic-cap class="size-4" />
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">{{ __('Formations') }}</dt>
                            <dd class="text-lg font-semibold tabular-nums leading-tight text-[#0b1f1a] dark:text-white">{{ $totalFormations }}</dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-lg border border-emerald-950/[0.07] bg-white px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#0b1814]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.book-open class="size-4" />
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">{{ __('Modules') }}</dt>
                            <dd class="text-lg font-semibold tabular-nums leading-tight text-[#0b1f1a] dark:text-white">{{ $totalModules }}</dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-lg border border-emerald-950/[0.07] bg-white px-3.5 py-3 dark:border-white/[0.08] dark:bg-[#0b1814]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.document-text class="size-4" />
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">{{ __('Articles') }}</dt>
                            <dd class="text-lg font-semibold tabular-nums leading-tight text-[#0b1f1a] dark:text-white">{{ $totalPosts }}</dd>
                        </div>
                    </div>
                </dl>
            @endif
        </header>

        @if ($list->isNotEmpty())
            <div class="space-y-6">
                <div class="rounded-xl border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0b1814] sm:p-5">
                    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_14rem] sm:items-end">
                        <div class="min-w-0 flex-1">
                            <label for="formateurs-search" class="mb-2 block text-xs font-semibold tracking-wide text-[#365047] dark:text-[#b4c9c0]">
                                {{ __('Rechercher un formateur') }}
                            </label>
                            <div class="relative">
                                <flux:icon.magnifying-glass class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-[#66776e] dark:text-[#9cb5ab]" aria-hidden="true" />
                                <input id="formateurs-search" type="search" x-model="search" autocomplete="off"
                                    placeholder="{{ __('Nom, titre, domaine ou compétence…') }}"
                                    class="min-h-12 w-full rounded-lg border border-[#d6e3dd] bg-[#fbfdfc] pr-4 pl-11 text-sm text-[#17201c] placeholder:text-[#66776e] outline-none transition-colors focus-visible:border-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/25 dark:border-white/12 dark:bg-[#07120f] dark:text-white dark:placeholder:text-[#9cb5ab] dark:focus-visible:border-emerald-400 dark:focus-visible:ring-emerald-400/25">
                            </div>
                        </div>
                        <div class="min-w-0">
                            <label for="formateurs-sort" class="mb-2 block text-xs font-semibold tracking-wide text-[#365047] dark:text-[#b4c9c0]">
                                {{ __('Trier par') }}
                            </label>
                            <x-responsive-select
                                id="formateurs-sort"
                                aria-label="{{ __('Trier par') }}"
                                x-model="sortBy"
                                value="name-asc"
                                :options="[
                                    'name-asc' => __('Nom A–Z'),
                                    'name-desc' => __('Nom Z–A'),
                                    'formations-desc' => __('Plus de formations'),
                                ]"
                                class="[&>button]:min-h-12 [&>button]:rounded-lg [&>button]:border-[#d6e3dd] [&>button]:bg-[#fbfdfc] [&>button]:px-3.5 [&>button]:text-sm [&>button]:text-[#17201c] dark:[&>button]:border-white/12 dark:[&>button]:bg-[#07120f] dark:[&>button]:text-white [&>button]:focus-visible:border-emerald-700 [&>button]:focus-visible:ring-2 [&>button]:focus-visible:ring-emerald-600/25 dark:[&>button]:focus-visible:border-emerald-400 dark:[&>button]:focus-visible:ring-emerald-400/25" />
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.07]">
                        <div x-ref="domainTabs" role="tablist" aria-label="{{ __('Filtrer par domaine') }}"
                            class="flex min-w-0 flex-1 gap-1.5 overflow-x-auto overscroll-x-contain pb-1">
                            <button type="button" role="tab" id="formateurs-domain-all"
                                aria-controls="formateurs-grid" :aria-selected="activeDomain === ''"
                                :tabindex="activeDomain === '' ? 0 : -1"
                                @click="activeDomain = ''; activeDomainTabId = 'formateurs-domain-all'"
                                @keydown.right.prevent="moveTab($event.currentTarget, 1)"
                                @keydown.left.prevent="moveTab($event.currentTarget, -1)"
                                @keydown.home.prevent="focusTab('first')" @keydown.end.prevent="focusTab('last')"
                                class="inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 motion-reduce:transition-none dark:focus-visible:outline-emerald-300"
                                :class="activeDomain === '' ? 'border-emerald-700/35 bg-emerald-700/[0.08] font-semibold text-emerald-900 dark:border-emerald-300/35 dark:bg-emerald-300/15 dark:text-emerald-200' : 'border-emerald-950/[0.08] bg-transparent text-[#52645c] hover:border-emerald-700/25 hover:text-[#17201c] dark:border-white/10 dark:text-[#a8bfb6] dark:hover:text-white'">
                                {{ __('Tous') }}
                                <span class="opacity-70">{{ $list->count() }}</span>
                            </button>
                            @foreach ($domainCounts as $domain => $count)
                                <button type="button" role="tab" id="formateurs-domain-{{ $loop->index }}"
                                    aria-controls="formateurs-grid" :aria-selected="activeDomain === @js($domain)"
                                    :tabindex="activeDomain === @js($domain) ? 0 : -1"
                                    @click="activeDomain = @js($domain); activeDomainTabId = 'formateurs-domain-{{ $loop->index }}'"
                                    @keydown.right.prevent="moveTab($event.currentTarget, 1)"
                                    @keydown.left.prevent="moveTab($event.currentTarget, -1)"
                                    @keydown.home.prevent="focusTab('first')" @keydown.end.prevent="focusTab('last')"
                                    class="inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 motion-reduce:transition-none dark:focus-visible:outline-emerald-300"
                                    :class="activeDomain === @js($domain) ? 'border-emerald-700/35 bg-emerald-700/[0.08] font-semibold text-emerald-900 dark:border-emerald-300/35 dark:bg-emerald-300/15 dark:text-emerald-200' : 'border-emerald-950/[0.08] bg-transparent text-[#52645c] hover:border-emerald-700/25 hover:text-[#17201c] dark:border-white/10 dark:text-[#a8bfb6] dark:hover:text-white'">
                                    {{ $domain }}
                                    <span class="opacity-70">{{ $count }}</span>
                                </button>
                            @endforeach
                        </div>

                        <p class="shrink-0 text-xs font-medium text-[#52645c] dark:text-[#9cb5ab]" aria-live="polite">
                            <span class="font-semibold tabular-nums text-[#0b1f1a] dark:text-white" x-text="visibleCount()"></span>
                            <span x-text="visibleCount() > 1 ? ' {{ __('formateurs affichés') }}' : ' {{ __('formateur affiché') }}'"></span>
                        </p>
                    </div>
                </div>

                <div id="formateurs-grid" x-ref="grid" role="tabpanel"
                    :aria-labelledby="activeDomainTabId" tabindex="0"
                    class="grid items-stretch gap-5 {{ $isSingle ? 'grid-cols-1' : 'sm:grid-cols-2 xl:grid-cols-3' }}">
                    @foreach ($list as $trainer)
                        @php
                            $stats = $trainer['stats'] ?? ['formations' => 0, 'modules' => 0, 'posts' => 0];
                            $displayDomains = $trainer['display_domains'] ?? $trainer['domains'];
                        @endphp
                        <article data-trainer-card
                            data-name="{{ $trainer['name'] }}"
                            data-formations="{{ $stats['formations'] }}"
                            data-search="{{ mb_strtolower($trainer['name'].' '.($trainer['title'] ?? '').' '.implode(' ', $displayDomains).' '.implode(' ', $trainer['skills'])) }}"
                            data-domains="{{ json_encode($displayDomains, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                            x-show="matches($el)"
                            class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/30 dark:border-white/[0.08] dark:bg-[#0b1814] dark:hover:border-emerald-400/30 {{ $isSingle ? 'md:flex-row' : '' }}">

                            <div class="flex flex-1 flex-col p-6 {{ $isSingle ? 'md:grid md:grid-cols-12 md:gap-8' : '' }}">
                                <div class="{{ $isSingle ? 'md:col-span-5 md:flex md:flex-col md:justify-between md:border-r md:border-emerald-950/[0.07] md:pr-8 dark:md:border-white/[0.07]' : '' }}">
                                    <div class="flex items-start gap-4">
                                        <div class="relative shrink-0">
                                            @if ($trainer['photo'])
                                                <img src="{{ $trainer['photo'] }}"
                                                    alt="{{ __('Portrait de :name', ['name' => $trainer['name']]) }}"
                                                    loading="lazy" decoding="async"
                                                    class="size-20 rounded-lg border border-emerald-950/[0.08] object-cover dark:border-white/10">
                                            @else
                                                <span aria-hidden="true"
                                                    class="grid size-20 place-items-center rounded-lg border border-emerald-700/15 bg-emerald-700/[0.06] text-2xl font-semibold text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-300/[0.06] dark:text-emerald-200">
                                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($trainer['name'], 0, 1)) }}
                                                </span>
                                            @endif
                                            <span title="{{ __('Formateur vérifié GauDev') }}"
                                                class="absolute -right-1 -bottom-1 grid size-6 place-items-center rounded-full bg-emerald-600 text-white ring-2 ring-white dark:bg-emerald-400 dark:text-[#06110e] dark:ring-[#0b1814]">
                                                <flux:icon.check-badge class="size-3.5" aria-hidden="true" />
                                            </span>
                                        </div>

                                        <div class="min-w-0 flex-1 pt-0.5">
                                            <h2 class="text-lg font-semibold leading-6 tracking-tight text-[#0b1f1a] dark:text-white">{{ $trainer['name'] }}</h2>
                                            @if (filled($trainer['title']))
                                                <p class="mt-1 text-sm font-medium text-emerald-800 dark:text-emerald-300">{{ $trainer['title'] }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($stats['formations'] > 0 || $stats['modules'] > 0 || $stats['posts'] > 0)
                                        <div class="mt-5 grid grid-cols-3 gap-2">
                                            <div class="rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-2.5 py-2 text-center dark:border-white/[0.07] dark:bg-white/[0.025]">
                                                <p class="inline-flex items-center justify-center gap-1 text-sm font-semibold tabular-nums text-[#0b1f1a] dark:text-white">
                                                    <flux:icon.academic-cap class="size-3.5 text-emerald-700/80 dark:text-emerald-300/80" aria-hidden="true" />
                                                    {{ $stats['formations'] }}
                                                </p>
                                                <p class="mt-0.5 text-[11px] text-[#52645c] dark:text-[#9cb5ab]">{{ trans_choice('Formation|Formations', $stats['formations']) }}</p>
                                            </div>
                                            <div class="rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-2.5 py-2 text-center dark:border-white/[0.07] dark:bg-white/[0.025]">
                                                <p class="inline-flex items-center justify-center gap-1 text-sm font-semibold tabular-nums text-[#0b1f1a] dark:text-white">
                                                    <flux:icon.book-open class="size-3.5 text-emerald-700/80 dark:text-emerald-300/80" aria-hidden="true" />
                                                    {{ $stats['modules'] }}
                                                </p>
                                                <p class="mt-0.5 text-[11px] text-[#52645c] dark:text-[#9cb5ab]">{{ trans_choice('Module|Modules', $stats['modules']) }}</p>
                                            </div>
                                            <div class="rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-2.5 py-2 text-center dark:border-white/[0.07] dark:bg-white/[0.025]">
                                                <p class="inline-flex items-center justify-center gap-1 text-sm font-semibold tabular-nums text-[#0b1f1a] dark:text-white">
                                                    <flux:icon.document-text class="size-3.5 text-emerald-700/80 dark:text-emerald-300/80" aria-hidden="true" />
                                                    {{ $stats['posts'] }}
                                                </p>
                                                <p class="mt-0.5 text-[11px] text-[#52645c] dark:text-[#9cb5ab]">{{ trans_choice('Article|Articles', $stats['posts']) }}</p>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($isSingle)
                                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-emerald-950/[0.07] pt-5 dark:border-white/[0.07]">
                                            @if ($trainer['social_links'] !== [])
                                                <x-formateurs.social-links :links="$trainer['social_links']" :name="$trainer['name']" />
                                            @else
                                                <span></span>
                                            @endif
                                            <a href="{{ $trainer['profile_url'] }}" wire:navigate
                                                class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:bg-emerald-400 dark:text-[#05110d] dark:hover:bg-emerald-300 dark:focus-visible:outline-emerald-300">
                                                <span>{{ __('Voir le profil') }}<span class="sr-only"> {{ __('de :name', ['name' => $trainer['name']]) }}</span></span>
                                                <flux:icon.arrow-right class="size-3.5 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-1 flex-col {{ $isSingle ? 'mt-6 md:col-span-7 md:mt-0 md:justify-center' : '' }}">
                                    @if (filled($trainer['bio']))
                                        <p class="text-sm leading-6 text-[#52645c] dark:text-[#b4c9c0] {{ $isSingle ? 'line-clamp-4' : 'mt-4 line-clamp-3' }}">{{ $trainer['bio'] }}</p>
                                    @endif

                                    @if ($displayDomains !== [])
                                        <ul class="mt-4 flex flex-wrap gap-1.5" aria-label="{{ __('Domaines d’expertise') }}">
                                            @foreach (array_slice($displayDomains, 0, $isSingle ? 5 : 4) as $domain)
                                                <li wire:key="trainer-{{ $trainer['id'] }}-domain-{{ $loop->index }}"
                                                    class="rounded-md border border-emerald-950/[0.07] bg-[#f4faf7] px-2.5 py-1 text-xs font-medium text-emerald-900 dark:border-white/10 dark:bg-white/[0.04] dark:text-emerald-200">
                                                    {{ $domain }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    @if ($trainer['skills'] !== [])
                                        <ul class="mt-2 flex flex-wrap gap-1.5" aria-label="{{ __('Compétences') }}">
                                            @foreach (array_slice($trainer['skills'], 0, 5) as $skill)
                                                <li wire:key="trainer-{{ $trainer['id'] }}-skill-{{ $loop->index }}"
                                                    class="rounded-md border border-emerald-950/[0.07] px-2 py-0.5 text-xs text-[#52645c] dark:border-white/10 dark:text-[#a8bfb6]">
                                                    {{ $skill }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    @if (! $isSingle)
                                        <div class="mt-auto flex items-center justify-between gap-3 border-t border-emerald-950/[0.07] pt-5 dark:border-white/[0.07]">
                                            @if ($trainer['social_links'] !== [])
                                                <x-formateurs.social-links :links="$trainer['social_links']" :name="$trainer['name']" />
                                            @else
                                                <span></span>
                                            @endif
                                            <a href="{{ $trainer['profile_url'] }}" wire:navigate
                                                class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:bg-emerald-400 dark:text-[#05110d] dark:hover:bg-emerald-300 dark:focus-visible:outline-emerald-300">
                                                <span>{{ __('Voir le profil') }}<span class="sr-only"> {{ __('de :name', ['name' => $trainer['name']]) }}</span></span>
                                                <flux:icon.arrow-right class="size-3.5 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div x-cloak x-show="visibleCount() === 0" role="status"
                    class="rounded-xl border border-dashed border-[#cbd9d1] bg-white px-6 py-12 text-center dark:border-white/15 dark:bg-[#0b1814]">
                    <h2 class="text-lg font-semibold">{{ __('Aucun formateur ne correspond à ces critères') }}</h2>
                    <p class="mt-2 text-sm text-[#52645c] dark:text-[#b8cdc4]">{{ __('Essayez un autre nom, une compétence ou un domaine.') }}</p>
                    <button type="button" @click="resetFilters()"
                        class="mt-5 inline-flex min-h-10 items-center justify-center rounded-lg border border-emerald-700/25 bg-emerald-700/[0.06] px-4 text-sm font-semibold text-emerald-900 transition-colors hover:bg-emerald-700/12 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-emerald-300/25 dark:bg-emerald-300/[0.08] dark:text-emerald-200 dark:hover:bg-emerald-300/15 dark:focus-visible:outline-emerald-300">
                        {{ __('Réinitialiser les filtres') }}
                    </button>
                </div>
            </div>
        @else
            <div role="status" class="rounded-xl border border-dashed border-[#cbd9d1] bg-white px-6 py-12 text-center dark:border-white/15 dark:bg-[#0b1814]">
                <h2 class="text-lg font-semibold">{{ __('Nos formateurs arrivent bientôt') }}</h2>
                <p class="mt-2 text-sm text-[#52645c] dark:text-[#b8cdc4]">{{ __('Les formateurs seront présentés ici dès qu’ils auront choisi de publier leur fiche.') }}</p>
            </div>
        @endif
    </div>
</section>
