<?php

use App\Models\User;
use App\Support\LearningGuideCatalog;
use App\ValueObjects\UserPreferences;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Guide d’utilisation')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public string $audience = 'all';

    public string $search = '';

    /** @var list<string> */
    public array $completedGuideKeys = [];

    public string $completionMessage = '';

    public function mount(LearningGuideCatalog $catalog): void
    {
        $user = auth()->user();
        abort_unless(
            $user instanceof User
                && $user->is_active
                && ($user->canAccessLearnerDashboard() || $user->canAccessTrainerDashboard()),
            403,
        );

        $this->audience = $catalog->defaultAudienceFor($user);
        $savedProgress = $user->getPreference(UserPreferences::KEY_LEARNING_GUIDE_PROGRESS, []);
        $savedProgress = is_array($savedProgress)
            ? array_values(array_filter($savedProgress, 'is_string'))
            : [];

        $this->completedGuideKeys = array_values(array_intersect($savedProgress, $catalog->completionKeysFor($user)));
    }

    /** @return array<string, string> */
    #[Computed]
    public function availableAudiences(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $audiences = [];

        if ($user->canAccessLearnerDashboard() && $user->canAccessTrainerDashboard()) {
            $audiences['all'] = __('Tous les guides');
        }

        if ($user->canAccessLearnerDashboard()) {
            $audiences['learner'] = __('Apprenant');
        }

        if ($user->canAccessTrainerDashboard()) {
            $audiences['trainer'] = __('Formateur');
        }

        return $audiences;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function allGuides(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return array_values(app(LearningGuideCatalog::class)->forUser($user));
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function guideCards(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $search = Str::lower(trim($this->search));

        return array_values(array_filter(
            app(LearningGuideCatalog::class)->forUser($user),
            function (array $guide) use ($search): bool {
                $matchesAudience = $this->audience === 'all'
                    || $guide['audience'] === 'shared'
                    || $guide['audience'] === $this->audience;

                if (! $matchesAudience || $search === '') {
                    return $matchesAudience;
                }

                $searchableContent = implode(' ', [
                    $guide['category'],
                    $guide['title'],
                    $guide['summary'],
                    $guide['outcome'],
                    ...$guide['steps'],
                ]);

                return str_contains(Str::lower($searchableContent), $search);
            },
        ));
    }

    /** @return array{completed: int, total: int, percentage: int} */
    #[Computed]
    public function progressSummary(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $total = count(app(LearningGuideCatalog::class)->forUser($user));
        $completed = count(array_intersect(
            app(LearningGuideCatalog::class)->completionKeysFor($user),
            $this->completedGuideKeys,
        ));

        return [
            'completed' => $completed,
            'total' => $total,
            'percentage' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
        ];
    }

    public function selectAudience(string $audience, LearningGuideCatalog $catalog): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if ($catalog->canSelectAudience($user, $audience)) {
            $this->audience = $audience;
        }
    }

    public function toggleGuideCompletion(string $completionKey, LearningGuideCatalog $catalog): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        abort_unless(in_array($completionKey, $catalog->completionKeysFor($user), true), 404);

        if (in_array($completionKey, $this->completedGuideKeys, true)) {
            $this->completedGuideKeys = array_values(array_diff($this->completedGuideKeys, [$completionKey]));
            $this->completionMessage = __('Guide retiré de vos guides parcourus.');
        } else {
            $this->completedGuideKeys[] = $completionKey;
            $this->completedGuideKeys = array_values(array_unique($this->completedGuideKeys));
            $this->completionMessage = __('Guide marqué comme parcouru.');
        }

        $user->setPreference(UserPreferences::KEY_LEARNING_GUIDE_PROGRESS, $this->completedGuideKeys);
    }
}; ?>

@php
    $summary = $this->progressSummary;
    $ringCircumference = 238.76;
    $ringOffset = round($ringCircumference * (1 - ($summary['percentage'] / 100)), 2);
    $masteryLabel = match (true) {
        $summary['percentage'] >= 100 => __('Parcours maîtrisé'),
        $summary['percentage'] >= 65 => __('Maîtrise avancée'),
        $summary['percentage'] >= 25 => __('En bonne voie'),
        default => __('Prêt à démarrer'),
    };
    $guideCardsList = $this->allGuides;
    $nextGuide = collect($this->guideCards)->first(fn (array $g): bool => ! in_array($g['completion_key'], $completedGuideKeys, true));
    $guidesById = collect($guideCardsList)->keyBy('id')->all();
    $guideIndex = collect($guideCardsList)->map(function (array $g) use ($completedGuideKeys): array {
        $blob = Str::lower(Str::ascii(implode(' ', [
            $g['category'],
            $g['title'],
            $g['summary'],
            $g['outcome'],
            ...$g['steps'],
        ])));

        return [
            'id' => $g['id'],
            'audience' => $g['audience'],
            'done' => in_array($g['completion_key'], $completedGuideKeys, true),
            'key' => $g['completion_key'],
            'blob' => $blob,
        ];
    })->values()->all();
@endphp

<flux:main data-tour="learning-guide-library" data-no-global-animations
    class="min-h-dvh min-w-0 overflow-x-clip bg-[#f5faf8] px-4 py-6 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 sm:py-8 lg:px-8">
    <div id="usage-guide-root"
        data-guide-view="grid"
        x-bind:data-guide-view="viewMode"
        x-data="{
            activeAudience: @js($audience),
            defaultAudience: @js($audience),
            statusFilter: 'all',
            searchQuery: @js($search),
            viewMode: 'grid',
            activeGuide: null,
            stepChecks: {},
            guideIndex: [],
            guidesMap: {},
            init() {
                try {
                    const indexEl = this.$refs.guideIndexJson;
                    if (indexEl) { this.guideIndex = JSON.parse(indexEl.textContent || '[]'); }
                    const mapEl = this.$refs.guidesMapJson;
                    if (mapEl) { this.guidesMap = JSON.parse(mapEl.textContent || '{}'); }
                } catch {}
                try {
                    const savedView = localStorage.getItem('gaudev_guide_view');
                    if (savedView === 'grid' || savedView === 'list') {
                        this.viewMode = savedView;
                        this.$el.dataset.guideView = savedView;
                    }
                    const savedChecks = JSON.parse(localStorage.getItem('gaudev_guide_step_checks') || '{}');
                    if (savedChecks && typeof savedChecks === 'object') { this.stepChecks = savedChecks; }
                } catch {}
            },
            normalize(text) {
                return (text || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            },
            isGuideDone(completionKey) {
                return Array.isArray($wire.completedGuideKeys) && $wire.completedGuideKeys.includes(completionKey);
            },
            matchesGuideId(id) {
                const item = this.guideIndex.find((entry) => entry.id === id);
                if (!item) return true;
                const audienceOk = this.activeAudience === 'all' || item.audience === 'shared' || item.audience === this.activeAudience;
                if (!audienceOk) return false;
                const done = this.isGuideDone(item.key);
                if (this.statusFilter === 'done' && !done) return false;
                if (this.statusFilter === 'todo' && done) return false;
                const q = this.normalize(this.searchQuery);
                if (q === '') return true;
                return item.blob.includes(q);
            },
            get visibleCount() {
                if (this.guideIndex.length === 0) return {{ count($guideCardsList) }};
                return this.guideIndex.filter((item) => this.matchesGuideId(item.id)).length;
            },
            resetFilters() {
                this.searchQuery = '';
                this.statusFilter = 'all';
                this.activeAudience = this.defaultAudience;
            },
            setView(mode) {
                this.viewMode = mode === 'list' ? 'list' : 'grid';
                const root = document.getElementById('usage-guide-root');
                if (root) { root.setAttribute('data-guide-view', this.viewMode); }
                try { localStorage.setItem('gaudev_guide_view', this.viewMode); } catch {}
            },
            openGuideById(id) {
                const guide = this.guidesMap[id];
                if (guide) { this.activeGuide = guide; }
            },
            closeGuide() {
                this.activeGuide = null;
            },
            toggleStepCheck(guideId, idx) {
                const current = Array.isArray(this.stepChecks[guideId]) ? [...this.stepChecks[guideId]] : [];
                const pos = current.indexOf(idx);
                if (pos >= 0) { current.splice(pos, 1); } else { current.push(idx); }
                this.stepChecks[guideId] = current;
                try { localStorage.setItem('gaudev_guide_step_checks', JSON.stringify(this.stepChecks)); } catch {}
            },
            isStepChecked(guideId, idx) {
                return Array.isArray(this.stepChecks[guideId]) && this.stepChecks[guideId].includes(idx);
            },
            checkedCount(guideId) {
                return Array.isArray(this.stepChecks[guideId]) ? this.stepChecks[guideId].length : 0;
            }
        }"
        x-on:keydown.window="
            if ($event.key === 'Escape' && activeGuide) { closeGuide(); return; }
            const tag = ($event.target.tagName || '').toLowerCase();
            if ((($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') || ($event.key === '/' && tag !== 'input' && tag !== 'textarea' && !$event.target.isContentEditable)) {
                $event.preventDefault();
                document.getElementById('guide-search-input')?.focus();
            }
        "
        class="mx-auto flex w-full max-w-7xl min-w-0 flex-col gap-6 sm:gap-8">
        <script>
            (() => {
                try {
                    const v = localStorage.getItem('gaudev_guide_view');
                    const root = document.getElementById('usage-guide-root');
                    if (root && (v === 'grid' || v === 'list')) { root.dataset.guideView = v; }
                } catch {}
            })();
        </script>
        <script type="application/json" x-ref="guideIndexJson">{!! json_encode($guideIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
        <script type="application/json" x-ref="guidesMapJson">{!! json_encode($guidesById, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
        <nav aria-label="{{ __('Fil d’Ariane') }}" class="flex min-w-0 flex-wrap items-center justify-between gap-3 text-xs font-medium text-[#587068] dark:text-[#91a89f] sm:text-sm">
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-9 items-center hover:text-emerald-800 dark:hover:text-emerald-300">{{ __('Mon espace') }}</a>
                <flux:icon.chevron-right class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Guide d’utilisation') }}</span>
            </div>
            <a href="{{ route('assistant') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-emerald-500/[0.06] px-3 py-1 text-[11px] font-semibold text-emerald-800 transition hover:bg-emerald-500/12 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300 dark:hover:bg-emerald-400/20">
                <flux:icon.sparkles class="size-3.5" aria-hidden="true" />
                {{ __('Assistant IA') }}
            </a>
        </nav>

        {{-- Hero Cockpit --}}
        <header class="relative isolate grid min-w-0 gap-6 overflow-hidden rounded-3xl border border-emerald-950/[0.09] bg-white p-6 shadow-sm shadow-emerald-950/[0.04] dark:border-white/[0.09] dark:bg-[#091310] sm:p-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-center">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
                <div class="absolute -right-24 -top-24 size-80 rounded-full bg-emerald-400/[0.09] blur-3xl dark:bg-emerald-500/[0.08]"></div>
                <div class="absolute -left-24 bottom-0 size-64 rounded-full bg-cyan-400/[0.06] blur-3xl dark:bg-teal-500/[0.06]"></div>
                <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(16,185,129,0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.04)_1px,transparent_1px)] bg-[size:36px_36px] [mask-image:linear-gradient(to_bottom,black,transparent_70%)] dark:opacity-35"></div>
            </div>

            <div class="min-w-0">
                <span class="inline-flex min-h-7 items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-500/[0.07] px-3 font-mono text-[10.5px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <flux:icon.book-open class="size-3.5" aria-hidden="true" />
                    {{ __('Centre d’accompagnement GauDev') }}
                </span>
                <h1 class="mt-4 max-w-3xl text-balance text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-4xl">
                    {{ __('Avancez avec un guide clair,') }}
                    <span class="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 bg-clip-text text-transparent dark:from-emerald-300 dark:via-teal-300 dark:to-cyan-300">{{ __('à chaque étape.') }}</span>
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-[#4f6d63] dark:text-[#a6b9b1] sm:text-base sm:leading-7">
                    {{ __('Des parcours interactifs avec checklists intégrées expliquent quoi faire, où le faire et comment vérifier le résultat.') }}
                </p>

                <div class="mt-5 flex flex-wrap items-center gap-2.5">
                    @if ($nextGuide)
                        <button type="button" x-on:click="openGuideById('{{ $nextGuide['id'] }}')"
                            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                            <flux:icon.play class="size-4" aria-hidden="true" />
                            <span>{{ __('Continuer : :title', ['title' => Str::limit($nextGuide['title'], 34)]) }}</span>
                        </button>
                    @endif
                    <a href="#guide-library" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-emerald-950/[0.1] bg-white px-4 text-sm font-semibold text-[#173d31] transition hover:border-emerald-600/35 hover:bg-emerald-50/60 dark:border-white/[0.12] dark:bg-white/[0.04] dark:text-[#d5e7df] dark:hover:bg-white/[0.08]">
                        {{ __('Parcourir les guides') }}
                        <flux:icon.arrow-down class="size-4" aria-hidden="true" />
                    </a>
                </div>
            </div>

            {{-- Radial Mastery Gauge --}}
            <section aria-labelledby="guide-progress-title" class="min-w-0 rounded-2xl border border-emerald-950/[0.08] bg-[#f8fbf9]/90 p-5 backdrop-blur-sm dark:border-white/[0.09] dark:bg-white/[0.03]">
                <div class="flex items-center gap-4">
                    <div class="relative size-[5.5rem] shrink-0" role="progressbar" aria-label="{{ __('Progression des guides') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $summary['percentage'] }}">
                        <svg class="size-full -rotate-90" viewBox="0 0 92 92" aria-hidden="true">
                            <defs>
                                <linearGradient id="guide-mastery-grad" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0%" stop-color="#10b981" />
                                    <stop offset="55%" stop-color="#14b8a6" />
                                    <stop offset="100%" stop-color="#06b6d4" />
                                </linearGradient>
                            </defs>
                            <circle cx="46" cy="46" r="38" fill="none" stroke="currentColor" class="text-emerald-950/[0.08] dark:text-white/[0.1]" stroke-width="7" />
                            <circle cx="46" cy="46" r="38" fill="none" stroke="url(#guide-mastery-grad)" stroke-width="7" stroke-linecap="round"
                                stroke-dasharray="{{ $ringCircumference }}" stroke-dashoffset="{{ $ringOffset }}"
                                class="transition-all duration-700 ease-[cubic-bezier(0.22,1,0.36,1)]" />
                        </svg>
                        <div class="absolute inset-0 grid place-items-center">
                            <span class="font-mono text-lg font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $summary['percentage'] }}%</span>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h2 id="guide-progress-title" class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Votre progression') }}</h2>
                        <p class="mt-1 text-base font-bold text-[#0b1f1a] dark:text-white">{{ $masteryLabel }}</p>
                        <p class="mt-0.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                            <strong class="tabular-nums text-[#0b1f1a] dark:text-white">{{ $summary['completed'] }}</strong> / {{ $summary['total'] }} {{ __('guides parcourus') }}
                        </p>
                    </div>
                </div>
                <p class="mt-3.5 border-t border-emerald-950/[0.07] pt-3 text-[11px] text-[#5c7d71] dark:border-white/[0.08] dark:text-[#8ea99e]">
                    {{ __('Progression synchronisée automatiquement avec votre compte GauDev.') }}
                </p>
            </section>
        </header>

        <section id="guide-library" aria-labelledby="guide-library-title" class="min-w-0 scroll-mt-6">
            <div class="flex min-w-0 flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div class="min-w-0 shrink-0">
                    <p class="font-mono text-[10.5px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-400">{{ __('Bibliothèque pratique') }}</p>
                    <h2 id="guide-library-title" class="mt-1.5 whitespace-nowrap text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">{{ __('Choisissez votre prochaine étape') }}</h2>
                </div>

                <div class="flex min-w-0 flex-wrap items-center gap-2">
                    @if (count($this->availableAudiences) > 1)
                        <div class="inline-flex h-10 w-fit shrink-0 items-center gap-1 overflow-x-auto rounded-xl border border-emerald-950/[0.09] bg-white p-1 dark:border-white/[0.1] dark:bg-[#0c1815]" role="group" aria-label="{{ __('Filtrer les guides par espace') }}">
                            @foreach ($this->availableAudiences as $audienceKey => $audienceLabel)
                                <button type="button" wire:key="guide-audience-{{ $audienceKey }}"
                                    x-on:click="activeAudience = '{{ $audienceKey }}'"
                                    x-bind:aria-pressed="activeAudience === '{{ $audienceKey }}'"
                                    x-bind:class="activeAudience === '{{ $audienceKey }}'
                                        ? 'bg-emerald-700 text-white dark:bg-emerald-500 dark:text-[#04120c]'
                                        : 'text-[#587068] hover:bg-emerald-950/[0.04] hover:text-[#173d31] dark:text-[#9cb2a9] dark:hover:bg-white/[0.06] dark:hover:text-white'"
                                    class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-lg px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                    {{ $audienceLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Instant Status Filter --}}
                    <div class="inline-flex h-10 w-fit shrink-0 items-center gap-1 rounded-xl border border-emerald-950/[0.09] bg-white p-1 dark:border-white/[0.1] dark:bg-[#0c1815]" role="group" aria-label="{{ __('Filtrer par statut') }}">
                        @foreach ([['all', __('Tous')], ['todo', __('À faire')], ['done', __('Parcourus')]] as [$sKey, $sLabel])
                            <button type="button" x-on:click="statusFilter = '{{ $sKey }}'"
                                x-bind:aria-pressed="statusFilter === '{{ $sKey }}'"
                                x-bind:class="statusFilter === '{{ $sKey }}' ? 'bg-emerald-500/12 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200' : 'text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'"
                                class="inline-flex h-8 shrink-0 items-center whitespace-nowrap rounded-lg px-2.5 text-xs font-semibold transition-colors">{{ $sLabel }}</button>
                        @endforeach
                    </div>

                    <label class="relative block w-full shrink-0 sm:w-52">
                        <span class="sr-only">{{ __('Rechercher un guide') }}</span>
                        <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#71877f] dark:text-[#91a89f]" aria-hidden="true" />
                        <input id="guide-search-input" type="search" x-model="searchQuery" maxlength="100" autocomplete="off" placeholder="{{ __('Rechercher… (/)') }}"
                            class="h-10 w-full min-w-0 rounded-xl border border-emerald-950/[0.1] bg-white py-2 pl-9 pr-3 text-sm text-[#0b1f1a] outline-none transition-colors placeholder:text-[#71877f] focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15 dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-white dark:placeholder:text-[#91a89f] dark:focus:border-emerald-400" />
                    </label>

                    <div class="inline-flex h-10 w-fit shrink-0 items-center gap-0.5 rounded-xl border border-emerald-950/[0.09] bg-white p-1 dark:border-white/[0.1] dark:bg-[#0c1815]" role="group" aria-label="{{ __('Mode d’affichage') }}">
                        <flux:tooltip content="{{ __('Vue grille') }}" position="top">
                            <button type="button" x-on:click="setView('grid')" x-bind:aria-pressed="viewMode === 'grid'" aria-label="{{ __('Vue grille') }}"
                                x-bind:class="viewMode === 'grid' ? 'bg-emerald-500/12 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200' : 'text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'"
                                class="grid size-8 shrink-0 place-items-center rounded-lg transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40">
                                <flux:icon.squares-2x2 class="size-4" aria-hidden="true" />
                            </button>
                        </flux:tooltip>
                        <flux:tooltip content="{{ __('Vue liste') }}" position="top">
                            <button type="button" x-on:click="setView('list')" x-bind:aria-pressed="viewMode === 'list'" aria-label="{{ __('Vue liste') }}"
                                x-bind:class="viewMode === 'list' ? 'bg-emerald-500/12 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200' : 'text-[#5c7d71] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white'"
                                class="grid size-8 shrink-0 place-items-center rounded-lg transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40">
                                <flux:icon.bars-3 class="size-4" aria-hidden="true" />
                            </button>
                        </flux:tooltip>
                    </div>
                </div>
            </div>

            <p class="sr-only" aria-live="polite" aria-atomic="true" x-text="visibleCount + ' {{ __('guide(s) affiché(s)') }}'"></p>

            <div x-show="visibleCount === 0" x-cloak class="mt-5 rounded-2xl border border-dashed border-[#bdd8cd] bg-white px-5 py-12 text-center dark:border-[#294b3f] dark:bg-[#0c1815]">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon.magnifying-glass class="size-5" aria-hidden="true" /></span>
                <h3 class="mt-3 text-base font-semibold text-[#0b1f1a] dark:text-white">{{ __('Aucun guide ne correspond à cette recherche') }}</h3>
                <p class="mt-1 text-sm text-[#587068] dark:text-[#9cb2a9]">{{ __('Essayez un autre mot-clé ou réinitialisez vos filtres.') }}</p>
                <button type="button" x-on:click="resetFilters()" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-xl border border-[#cfe3dc] px-4 text-sm font-semibold text-[#173d31] hover:bg-[#f4faf8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#29483d] dark:text-[#d5e7df] dark:hover:bg-[#12251f]">{{ __('Réinitialiser les filtres') }}</button>
            </div>

            <div x-show="visibleCount > 0"
                class="usage-guide-grid mt-5 min-w-0">
                @foreach ($guideCardsList as $guide)
                    @php
                        $isCompleted = in_array($guide['completion_key'], $completedGuideKeys, true);
                        $guideStepTotal = count($guide['steps']);
                    @endphp
                    <article
                        wire:key="guide-card-{{ $guide['id'] }}"
                        id="guide-{{ $guide['id'] }}"
                        x-show="matchesGuideId('{{ $guide['id'] }}')"
                        class="usage-guide-card group flex h-full min-w-0 flex-col rounded-xl border border-emerald-950/[0.08] bg-white transition-[border-color] duration-150 hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/35">
                            <div class="flex min-w-0 flex-1 flex-col">
                                <header class="flex min-w-0 items-center justify-between gap-2">
                                    <span @class([
                                        'grid size-8.5 shrink-0 place-items-center rounded-lg transition-colors',
                                        'bg-emerald-500/12 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300' => $isCompleted,
                                        'bg-emerald-950/[0.04] text-emerald-800 dark:bg-white/[0.06] dark:text-emerald-300' => ! $isCompleted,
                                    ]) aria-hidden="true">
                                        <flux:icon :name="$isCompleted ? 'check-circle' : match ($guide['audience']) { 'learner' => 'academic-cap', 'trainer' => 'presentation-chart-bar', default => 'squares-2x2' }" class="size-4.5" />
                                    </span>
                                    <div class="flex min-w-0 shrink-0 flex-nowrap items-center justify-end gap-1.5">
                                        <span class="inline-flex h-5.5 items-center whitespace-nowrap rounded-md border border-emerald-950/[0.07] px-2 text-[10px] font-medium text-[#587068] dark:border-white/[0.09] dark:text-[#a6b9b1]">{{ $guide['audience_label'] }}</span>
                                        <span class="inline-flex h-5.5 items-center whitespace-nowrap rounded-md bg-[#f1f6f3] px-2 text-[10px] font-medium text-[#587068] dark:bg-white/[0.06] dark:text-[#a6b9b1]">{{ $guide['duration'] }}</span>
                                    </div>
                                </header>
                                <p class="mt-3 font-mono text-[10px] font-medium uppercase tracking-[0.12em] text-emerald-700/90 dark:text-emerald-400/90">{{ $guide['category'] }}</p>
                                <h3 class="mt-1 break-words text-[15px] font-semibold leading-5 text-[#0b1f1a] group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-200">{{ $guide['title'] }}</h3>
                                <p class="usage-guide-card-summary mt-1.5 min-w-0 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $guide['summary'] }}</p>

                                {{-- Local step progress indicator --}}
                                <div class="mt-auto pt-3.5">
                                    <div class="flex items-center gap-2 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                        <div class="h-1 flex-1 overflow-hidden rounded-full bg-emerald-950/[0.07] dark:bg-white/[0.08]">
                                            <div class="h-full rounded-full bg-emerald-500 transition-[width] duration-200"
                                                x-bind:style="{ width: ({{ $isCompleted ? '100' : 'Math.min(100, Math.round((checkedCount(\''.$guide['id'].'\') / '.max(1, $guideStepTotal).') * 100))' }}) + '%' }"></div>
                                        </div>
                                        <span class="shrink-0 font-mono text-[10.5px] tabular-nums">
                                            @if ($isCompleted)
                                                {{ $guideStepTotal }}/{{ $guideStepTotal }}
                                            @else
                                                <span x-text="checkedCount('{{ $guide['id'] }}')">0</span>/{{ $guideStepTotal }}
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3.5 flex items-center gap-2 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.07]">
                                <button type="button" x-on:click="openGuideById('{{ $guide['id'] }}')"
                                    class="inline-flex h-8.5 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-emerald-700 px-3 text-xs font-semibold text-white transition-colors hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/45 focus-visible:ring-offset-1 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                                    <flux:icon.list-bullet class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span>{{ __('Ouvrir le guide') }}</span>
                                </button>
                                <flux:tooltip content="{{ $guide['action'] }}" position="top" class="min-w-0 flex-1 justify-end">
                                    <a href="{{ $guide['url'] }}" wire:navigate aria-label="{{ $guide['action'] }}"
                                        class="inline-flex h-8.5 max-w-full min-w-0 items-center justify-center gap-1 whitespace-nowrap rounded-lg border border-emerald-950/[0.1] bg-white px-2.5 text-xs font-medium text-[#173d31] transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/60 dark:border-white/[0.1] dark:bg-white/[0.03] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:bg-white/[0.07]">
                                        <span class="sr-only sm:not-sr-only sm:truncate">{{ $guide['action'] }}</span>
                                        <flux:icon.arrow-up-right class="size-3.5 shrink-0" aria-hidden="true" />
                                    </a>
                                </flux:tooltip>
                            </div>
                    </article>
                    @endforeach
                </div>
        </section>

        <p class="sr-only" aria-live="polite" aria-atomic="true">{{ $completionMessage }}</p>

        <aside class="flex min-w-0 flex-col gap-4 rounded-2xl border border-emerald-950/[0.08] bg-white p-5 shadow-xs dark:border-white/[0.09] dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div class="flex min-w-0 items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true"><flux:icon.sparkles class="size-5" /></span>
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Une question qui dépasse le guide ?') }}</h2>
                    <p class="mt-1 text-xs leading-5 text-[#587068] dark:text-[#9cb2a9]">{{ __('Posez votre question à l’Assistant IA, consultez la FAQ ou contactez notre équipe.') }}</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                <a href="{{ route('assistant') }}" wire:navigate class="inline-flex h-9.5 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 text-xs font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">{{ __('Assistant IA') }}</a>
                <a href="{{ route('faq') }}" wire:navigate class="inline-flex h-9.5 items-center justify-center rounded-xl border border-emerald-950/[0.1] px-3.5 text-xs font-semibold text-[#173d31] hover:bg-[#f4faf8] dark:border-white/[0.12] dark:text-[#d5e7df] dark:hover:bg-white/[0.06]">{{ __('FAQ') }}</a>
                <a href="{{ route('support') }}" wire:navigate class="inline-flex h-9.5 items-center justify-center rounded-xl border border-emerald-950/[0.1] px-3.5 text-xs font-semibold text-[#173d31] hover:bg-[#f4faf8] dark:border-white/[0.12] dark:text-[#d5e7df] dark:hover:bg-white/[0.06]">{{ __('Support') }}</a>
            </div>
        </aside>

        {{-- Interactive Step-by-Step Guide Slide-Over Drawer --}}
    <div x-show="activeGuide" x-cloak
        x-transition:enter="transition ease-out duration-180"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-140"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click.self="closeGuide()"
        role="dialog" aria-modal="true" aria-label="{{ __('Détails du guide') }}"
        style="display: none;"
        class="fixed inset-0 z-50 flex justify-end bg-[#040a08]/55 backdrop-blur-[2px]">
        <template x-if="activeGuide">
            <div x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-240"
                x-transition:enter-start="translate-x-full opacity-0"
                x-transition:enter-end="translate-x-0 opacity-100"
                class="flex h-full w-full max-w-lg flex-col border-l border-emerald-950/[0.1] bg-white shadow-2xl dark:border-white/[0.12] dark:bg-[#091310]">
                <header class="flex items-start justify-between gap-4 border-b border-emerald-950/[0.07] px-6 py-5 dark:border-white/[0.08]">
                    <div class="min-w-0">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400" x-text="activeGuide.category + ' · ' + activeGuide.duration"></p>
                        <h2 class="mt-1 text-lg font-bold leading-snug text-[#0b1f1a] dark:text-white" x-text="activeGuide.title"></h2>
                    </div>
                    <button type="button" x-on:click="closeGuide()" aria-label="{{ __('Fermer le guide') }}"
                        class="grid size-8 shrink-0 place-items-center rounded-lg text-[#5c7d71] transition hover:bg-emerald-950/[0.06] hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:bg-white/[0.08] dark:hover:text-white">
                        <flux:icon.x-mark class="size-4.5" />
                    </button>
                </header>

                <div class="flex-1 overflow-y-auto px-6 py-5">
                    <p class="text-sm leading-6 text-[#4f6d63] dark:text-[#a6b9b1]" x-text="activeGuide.summary"></p>

                    <div class="mt-5">
                        <div class="mb-2 flex items-center justify-between text-xs font-semibold text-[#173d31] dark:text-[#d5e7df]">
                            <span>{{ __('Étapes interactives') }}</span>
                            <span class="font-mono tabular-nums text-emerald-700 dark:text-emerald-300" x-text="checkedCount(activeGuide.id) + ' / ' + activeGuide.steps.length"></span>
                        </div>
                        <div class="mb-4 h-1.5 overflow-hidden rounded-full bg-emerald-950/[0.08] dark:bg-white/[0.1]">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-300"
                                x-bind:style="{ width: (activeGuide.steps.length ? Math.round((checkedCount(activeGuide.id) / activeGuide.steps.length) * 100) : 0) + '%' }"></div>
                        </div>

                        <ol class="space-y-2.5">
                            <template x-for="(step, sIdx) in activeGuide.steps" :key="sIdx">
                                <li>
                                    <button type="button" x-on:click="toggleStepCheck(activeGuide.id, sIdx)"
                                        x-bind:class="isStepChecked(activeGuide.id, sIdx) ? 'border-emerald-600/30 bg-emerald-500/[0.07] dark:border-emerald-400/25 dark:bg-emerald-400/10' : 'border-emerald-950/[0.08] bg-[#f8fbf9] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-white/[0.03]'"
                                        class="flex w-full items-start gap-3 rounded-xl border p-3.5 text-left text-sm leading-6 transition-colors">
                                        <span x-bind:class="isStepChecked(activeGuide.id, sIdx) ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#04120c]' : 'border-emerald-950/25 bg-white dark:border-white/25 dark:bg-transparent'"
                                            class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-md border font-mono text-[10px] font-bold transition-colors">
                                            <span x-text="isStepChecked(activeGuide.id, sIdx) ? '✓' : (sIdx + 1)"></span>
                                        </span>
                                        <span x-bind:class="isStepChecked(activeGuide.id, sIdx) ? 'line-through opacity-70' : ''" class="text-[#173d31] dark:text-[#e2f1ea]" x-text="step"></span>
                                    </button>
                                </li>
                            </template>
                        </ol>
                    </div>

                    <div class="mt-5 rounded-2xl border border-emerald-600/20 bg-emerald-500/[0.06] p-4 dark:border-emerald-400/20 dark:bg-emerald-400/[0.07]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Résultat attendu') }}</p>
                        <p class="mt-1.5 text-xs leading-5 text-[#2d4c40] dark:text-[#cfe3db]" x-text="activeGuide.outcome"></p>
                    </div>
                </div>

                <footer class="flex flex-wrap items-center justify-between gap-2.5 border-t border-emerald-950/[0.07] bg-[#f8fbf9]/80 px-6 py-4 dark:border-white/[0.08] dark:bg-[#08120e]/80">
                    <button type="button"
                        x-on:click="$wire.call('toggleGuideCompletion', activeGuide.completion_key)"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-emerald-950/[0.12] bg-white px-4 text-xs font-semibold text-[#173d31] transition hover:border-emerald-600/40 dark:border-white/[0.14] dark:bg-white/[0.05] dark:text-[#eaf5f1]">
                        <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <span x-text="($wire.completedGuideKeys || []).includes(activeGuide.completion_key) ? '{{ __('Retirer des parcourus') }}' : '{{ __('Marquer parcouru') }}'"></span>
                    </button>
                    <a x-bind:href="activeGuide.url" wire:navigate
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-emerald-700 px-4 text-xs font-semibold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                        <span x-text="activeGuide.action"></span>
                        <flux:icon.arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                    </a>
                </footer>
            </div>
        </template>
    </div>
    </div>
</flux:main>
