<?php

use Livewire\Component;
use App\Models\Certification;
use App\Models\FormationModule;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use App\Settings\AboutSettings;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use App\Concerns\Traits\HasImageUrl;
use Livewire\WithPagination;
use Livewire\Attributes\Url;
use Livewire\Attributes\Transition;

new #[Layout('layouts::main')] class extends Component {
    use HasImageUrl;

    use WithPagination;

    protected $scrollToTop = false;

    protected const PER_PAGE = 6;

    protected const SORT_OPTIONS = ['level-asc', 'level-desc', 'name-asc', 'name-desc', 'category'];

    #[Url(as: 'category')]
    public string $filter = 'all';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'sort')]
    public string $sort = 'level-desc';

    public function mount(): void
    {
        $this->normalizeFilterState();
        $this->rememberConsultedSkill();
    }

    public function updatedSearch(): void
    {
        $this->normalizeFilterState();
        $this->resetPage();
        $this->rememberConsultedSkill();
    }

    public function exploreSkill(int $skillId): void
    {
        $skill = Skill::query()->find($skillId);

        if (! $skill instanceof Skill) {
            return;
        }

        $this->search = $skill->name;
        $this->filter = 'all';
        $this->resetPage();
        $this->rememberConsultedSkill((int) $skill->getKey());
    }

    public function updatedFilter(): void
    {
        $this->normalizeFilterState();
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->normalizeFilterState();
        $this->resetPage();
    }

    #[Transition(skip: true)]
    public function clearFilters(): void
    {
        $this->reset(['filter', 'search', 'sort']);
        $this->resetPage();
    }

    private function normalizeFilterState(): void
    {
        $this->search = SearchTerm::normalize($this->search);

        if ($this->filter !== 'all' && (! ctype_digit($this->filter) || ! \App\Models\SkillCategory::query()->whereKey($this->filter)->exists())) {
            $this->filter = 'all';
        }

        if (! in_array($this->sort, self::SORT_OPTIONS, true)) {
            $this->sort = 'level-desc';
        }
    }

    private function rememberConsultedSkill(?int $skillId = null): void
    {
        $user = auth()->user();
        $search = trim($this->search);

        if (! $user instanceof User || ($skillId === null && mb_strlen($search) < 3)) {
            return;
        }

        $skillId ??= Skill::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($search)])
            ->value('id');

        if (! is_numeric($skillId)) {
            return;
        }

        $storedSkillIds = $user->getPreference('learning_interest_skill_ids', []);
        $storedSkillIds = is_array($storedSkillIds) ? $storedSkillIds : [];
        $recentSkillIds = collect($storedSkillIds)
            ->filter(fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn (mixed $id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === (int) $skillId)
            ->prepend((int) $skillId)
            ->unique()
            ->take(20)
            ->values()
            ->all();

        $normalizedStoredIds = collect($storedSkillIds)
            ->filter(fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($recentSkillIds !== $normalizedStoredIds) {
            $user->setPreference('learning_interest_skill_ids', $recentSkillIds);
        }
    }

    #[Computed]
    public function statuses(): array
    {
        $categories = SkillCategory::query()->whereHas('skills')->orderBy('sort_order')->get();
        $statuses = ['all' => 'Toutes'];
        foreach ($categories as $cat) {
            $statuses[$cat->id] = $cat->name;
        }
        return $statuses;
    }

    #[Computed]
    public function skills(): Collection
    {
        $applyFilters = function ($query) {
            $query->with([
                'categorySkill',
                'media',
                'projects' => fn ($projects) => $projects->where('is_active', true)->orderBy('title'),
                'certifications' => fn ($certifications) => $certifications->where('is_active', true)->orderBy('sort_order'),
                'formationModules' => fn ($modules) => $modules
                    ->where('is_active', true)
                    ->whereHas('formation', fn (Builder $formations): Builder => $formations->published())
                    ->with('formation:id,title,slug')
                    ->orderBy('title'),
            ]);
            if ($this->filter !== 'all') {
                $query->where('skill_category_id', $this->filter);
            }
            return $query;
        };

        if (trim($this->search) === '') {
            $skills = $applyFilters(Skill::query())->get();
        } else {
            $skills = Skill::search($this->search)->query($applyFilters)->get();
        }

        if ($this->sort === 'level-asc') {
            $skills = $skills->sortBy('level');
        } elseif ($this->sort === 'level-desc') {
            $skills = $skills->sortByDesc('level');
        } elseif ($this->sort === 'name-asc') {
            $skills = $skills->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
        } elseif ($this->sort === 'name-desc') {
            $skills = $skills->sortByDesc('name', SORT_NATURAL | SORT_FLAG_CASE);
        } else {
            $skills = $skills->sortBy([['categorySkill.sort_order', 'asc'], ['level', 'desc']]);
        }

        return $skills->values();
    }

    #[Computed]
    public function categories(): LengthAwarePaginator
    {
        $grouped = $this->skills->groupBy(fn($skill) => $skill->skill_category_id ?? 'none');

        $items = $grouped
            ->map(function (Collection $skills, string $key) {
                $category = $skills->first()->categorySkill;

                return (object) [
                    'id' => $key,
                    'name' => $category?->name ?? 'Non classé',
                    'color' => $category?->color ?? '#10b981',
                    'icon' => $category?->icon,
                    'skills' => $skills,
                    'count' => $skills->count(),
                'evidence_count' => $skills->sum(fn (Skill $skill): int => $skill->projects->count() + $skill->certifications->count() + $skill->formationModules->count()),
                ];
            })
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = self::PER_PAGE;
        $sliced = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator($sliced, $items->count(), $perPage, $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }

    #[Computed]
    public function summary(): array
    {
        $skills = Skill::query()
            ->withCount([
                'projects as active_projects_count' => fn (Builder $projects): Builder => $projects->where('is_active', true),
                'certifications as active_certifications_count' => fn (Builder $certifications): Builder => $certifications->where('is_active', true),
                'formationModules as active_modules_count' => fn (Builder $modules): Builder => $modules
                    ->where('is_active', true)
                    ->whereHas('formation', fn (Builder $formations): Builder => $formations->published()),
            ])
            ->get(['id', 'level']);

        return [
            'skills' => $skills->count(),
            'domains' => SkillCategory::query()->whereHas('skills')->count(),
            'documented' => $skills->filter(fn (Skill $skill): bool =>
                $skill->active_projects_count + $skill->active_certifications_count + $skill->active_modules_count > 0
            )->count(),
            'projects' => Project::query()->where('is_active', true)->whereHas('skills')->count(),
            'modules' => FormationModule::query()->where('is_active', true)
                ->whereHas('formation', fn (Builder $formations): Builder => $formations->published())
                ->whereHas('skills')
                ->count(),
            'certifications' => Certification::query()->where('is_active', true)->whereHas('skills')->count(),
            'average_level' => $skills->isNotEmpty() ? (int) round((float) $skills->avg('level')) : 0,
        ];
    }
};
?>

<div class="min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    {{-- ==================== HERO ==================== --}}
    <x-skills-banner :summary="$this->summary" />

    {{-- ==================== ARCHITECTURE ==================== --}}
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-[#f4faf8] py-12 sm:py-16 dark:border-white/[0.08] dark:bg-[#050d0b]" aria-labelledby="skills-architecture-title">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <div class="absolute inset-0 opacity-50 [background-image:radial-gradient(rgba(16,185,129,0.13)_1px,transparent_1px)] [background-size:26px_26px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)] dark:opacity-30"></div>
        </div>

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Architecture') }}</p>
                <h2 id="skills-architecture-title" class="mt-2.5 text-balance text-3xl font-bold tracking-tight text-[#0b1f1a] sm:text-4xl dark:text-white">{{ __('Deux façons de construire une application') }}</h2>
                <p class="mt-3 text-sm leading-7 text-[#4f6d63] sm:text-base dark:text-[#9cb2a9]">{{ __('Laravel reste le socle commun. Selon le besoin, j’associe un front-end piloté par le serveur ou une application monopage.') }}</p>
            </div>

            @php
                $skillLogos = $this->skills
                    ->mapWithKeys(fn (Skill $item): array => [mb_strtolower(trim($item->name)) => $item->icon])
                    ->filter();
            @endphp
            <div class="mt-8 grid gap-5 lg:grid-cols-2">
                @foreach ([
                    [
                        'index' => '01',
                        'title' => 'TALL stack',
                        'badge' => 'Piloté par le serveur',
                        'description' => "Des interfaces dynamiques en restant dans l'écosystème PHP, avec très peu de JavaScript à écrire.",
                        'skills' => [
                            ['name' => 'Tailwind CSS', 'description' => "Le style de l'interface", 'si' => 'tailwindcss', 'color' => '#06B6D4'],
                            ['name' => 'Alpine.js', 'description' => 'Les petites interactions côté navigateur', 'si' => 'alpinedotjs', 'color' => '#0F766E'],
                            ['name' => 'Livewire', 'description' => 'Les composants dynamiques en PHP', 'si' => 'livewire', 'color' => '#FB70A9'],
                            ['name' => 'Laravel', 'description' => 'Le socle : routes, données, logique métier', 'si' => 'laravel', 'color' => '#FF2D20', 'featured' => true],
                        ],
                    ],
                    [
                        'index' => '02',
                        'title' => 'React Starter Kit',
                        'badge' => 'Application monopage',
                        'description' => 'Une expérience fluide façon application, avec Laravel qui continue de piloter les données et les routes.',
                        'skills' => [
                            ['name' => 'React', 'description' => "Les composants de l'interface", 'si' => 'react', 'color' => '#0EA5E9'],
                            ['name' => 'Inertia.js', 'description' => 'Le lien entre le front-end et Laravel, sans API à écrire', 'si' => 'inertia', 'color' => '#9553E9'],
                            ['name' => 'Laravel', 'description' => 'Le socle : routes, données, logique métier', 'si' => 'laravel', 'color' => '#FF2D20', 'featured' => true],
                        ],
                    ],
                ] as $architecture)
                    <article class="flex h-full flex-col rounded-sm border border-emerald-950/[0.09] bg-white p-5 sm:p-7 dark:border-white/[0.09] dark:bg-[#0c1815]">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.07] pb-4 dark:border-white/[0.07]">
                            <div class="flex items-center gap-3">
                                <span class="grid size-8 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] font-mono text-xs font-bold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ $architecture['index'] }}</span>
                                <h3 class="text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ $architecture['title'] }}</h3>
                            </div>
                            <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] px-2.5 py-1 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ $architecture['badge'] }}</span>
                        </div>
                        <p class="mt-4 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $architecture['description'] }}</p>
                        <ul class="mt-5 space-y-2.5">
                            @foreach ($architecture['skills'] as $skill)
                                @php
                                    $configuredLogo = $skillLogos->get(mb_strtolower($skill['name']));
                                @endphp
                                <li @class([
                                    'flex items-center gap-3.5 rounded-xs border px-3.5 py-2.5 transition-colors',
                                    'border-emerald-600/30 bg-emerald-500/[0.08] text-[#0b1f1a] dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-white' => $skill['featured'] ?? false,
                                    'border-emerald-950/[0.07] bg-[#f8fbf9] text-[#0b1f1a] hover:border-emerald-600/25 dark:border-white/[0.07] dark:bg-[#08120e] dark:text-white dark:hover:border-emerald-400/25' => ! ($skill['featured'] ?? false),
                                ])>
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-950/[0.07] bg-white p-1.5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                        @if ($configuredLogo)
                                            <img src="{{ $configuredLogo }}" alt="{{ $skill['name'] }}" loading="lazy" decoding="async" class="size-5 object-contain" />
                                        @else
                                            <x-dynamic-component :component="'si-' . $skill['si']" class="size-4.5" style="color: {{ $skill['color'] }}" />
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-sm font-semibold">{{ $skill['name'] }}</h4>
                                            @if ($skill['featured'] ?? false)
                                                <span class="rounded-xs bg-emerald-600/15 px-1.5 py-0.5 font-mono text-[9px] font-semibold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">{{ __('Socle') }}</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $skill['description'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ========== DOMAINES DE COMPÉTENCE ========== --}}
    <section class="border-b border-emerald-950/[0.08] bg-white py-12 sm:py-16 dark:border-white/[0.08] dark:bg-[#08120e]" aria-labelledby="skills-domains-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
                <div class="min-w-0 flex-1">
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Domaines') }}</p>
                    <h2 id="skills-domains-title" class="mt-2.5 text-balance text-3xl font-bold tracking-tight text-[#0b1f1a] sm:text-4xl dark:text-white">{{ __('Ce que je maîtrise') }}</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Filtrez par domaine ou recherchez une technologie pour découvrir les projets, modules et certifications associés.') }}</p>
                </div>
                <span class="inline-flex h-9 w-fit shrink-0 items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-3 font-mono text-xs font-semibold tabular-nums text-emerald-800 sm:ml-auto dark:border-emerald-400/20 dark:text-emerald-300">
                    <flux:icon.check-badge class="size-3.5" aria-hidden="true" />
                    {{ $this->summary['documented'] }} / {{ $this->summary['skills'] }} {{ __('documentées') }}
                </span>
            </div>

            {{-- Barre de recherche & filtres unifiée --}}
            <div class="mt-7 rounded-sm border border-emerald-950/[0.09] bg-[#f8fbf9] p-3.5 sm:p-4 dark:border-white/[0.09] dark:bg-[#0c1815]">
                <div class="grid min-w-0 gap-3 sm:grid-cols-[minmax(14rem,1.4fr)_minmax(0,0.8fr)_minmax(0,0.8fr)]">
                    <x-public-search-field id="skills-search" :label="__('Rechercher une compétence')"
                        :placeholder="__('Rechercher une compétence…')"
                        target="search,filter,sort,clearFilters,gotoPage,nextPage,previousPage" />
                    <x-responsive-select id="skills-filter" aria-label="{{ __('Filtrer par domaine') }}" model="filter" :value="$filter" :options="$this->statuses" />
                    <x-responsive-select id="skills-sort" aria-label="{{ __('Trier les compétences') }}" model="sort" :value="$sort" :options="['level-desc' => 'Niveau max', 'level-asc' => 'Niveau min', 'name-asc' => 'Titre A→Z', 'name-desc' => 'Titre Z→A', 'category' => 'Catégorie']" />
                </div>

                @if ($filter !== 'all' || filled($search) || $sort !== 'level-desc')
                    @php
                        $sortLabels = [
                            'level-desc' => __('Niveau max'),
                            'level-asc' => __('Niveau min'),
                            'name-asc' => __('Titre A→Z'),
                            'name-desc' => __('Titre Z→A'),
                            'category' => __('Catégorie'),
                        ];
                    @endphp
                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-emerald-950/[0.07] pt-3 text-xs dark:border-white/[0.08]" aria-label="{{ __('Filtres actifs') }}">
                        <span class="mr-1 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Filtres actifs') }}</span>
                        @if (filled($search))
                            <button type="button" wire:click="$set('search', '')" class="inline-flex max-w-full items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-white px-2.5 py-1 font-medium text-emerald-800 hover:border-emerald-600/45 dark:border-emerald-400/25 dark:bg-[#08120e] dark:text-emerald-300">
                                <span class="truncate">{{ __('Recherche') }} · {{ $search }}</span><flux:icon.x-mark class="size-3.5 shrink-0" aria-hidden="true" />
                            </button>
                        @endif
                        @if ($filter !== 'all')
                            <button type="button" wire:click="$set('filter', 'all')" class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-white px-2.5 py-1 font-medium text-emerald-800 hover:border-emerald-600/45 dark:border-emerald-400/25 dark:bg-[#08120e] dark:text-emerald-300">
                                {{ __('Domaine') }} · {{ $this->statuses[$filter] ?? __('Sélectionné') }}<flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                            </button>
                        @endif
                        @if ($sort !== 'level-desc')
                            <button type="button" wire:click="$set('sort', 'level-desc')" class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-white px-2.5 py-1 font-medium text-emerald-800 hover:border-emerald-600/45 dark:border-emerald-400/25 dark:bg-[#08120e] dark:text-emerald-300">
                                {{ __('Tri') }} · {{ $sortLabels[$sort] ?? $sort }}<flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                            </button>
                        @endif
                        <button type="button" wire:click="clearFilters" class="ml-auto inline-flex items-center gap-1 rounded-xs px-2.5 py-1 font-semibold text-[#5c7d71] transition hover:bg-rose-500/10 hover:text-rose-700 dark:text-[#9cb2a9] dark:hover:text-rose-300">
                            <flux:icon.x-mark class="size-3.5" aria-hidden="true" />{{ __('Effacer tout') }}
                        </button>
                    </div>
                @endif
            </div>

            @if ($this->categories->isEmpty())
                <div class="mt-8 rounded-sm border border-dashed border-emerald-950/[0.18] bg-[#f8fbf9] px-6 py-12 text-center dark:border-white/[0.18] dark:bg-[#0c1815]">
                    <span class="mx-auto grid size-12 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#08120e] dark:text-emerald-300">
                        <flux:icon.magnifying-glass class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="mt-4 text-lg font-bold text-[#0b1f1a] dark:text-white">{{ __('Aucune compétence trouvée') }}</h3>
                    <p class="mt-1.5 text-sm text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Essayez un autre terme ou choisissez un autre domaine.') }}</p>
                    @if ($filter !== 'all' || $search || $sort !== 'level-desc')
                        <button type="button" wire:click="clearFilters" class="mt-5 inline-flex h-9 items-center gap-1.5 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">{{ __('Réinitialiser') }}</button>
                    @endif
                </div>
            @else
                <div wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,sort,clearFilters,gotoPage,nextPage,previousPage"
                    class="mt-7 grid auto-rows-fr grid-cols-1 gap-4 transition-opacity duration-300 md:grid-cols-2 xl:grid-cols-3 lg:gap-5">
                    @foreach ($this->categories as $category)
                        @php
                            $domainDescription = match (\Illuminate\Support\Str::slug($category->name)) {
                                'back-end', 'backend' => 'Logique métier, base de données, authentification et API.',
                                'front-end', 'frontend' => 'Interfaces soignées, réactives et adaptées à tous les écrans.',
                                'full-stack', 'fullstack' => "Relier proprement le serveur et l'interface dans un même projet.",
                                'outils' => 'Versionnement et workflow de développement.',
                                'pedagogie' => 'Concevoir des cours clairs et accompagner les apprenants.',
                                default => 'Technologies et méthodes utilisées dans mes projets et mes formations.',
                            };
                            $avgCategoryLevel = (int) round((float) $category->skills->avg('level'));
                        @endphp
                        <article wire:key="skill-domain-{{ $category->id }}" class="group relative flex h-full flex-col overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-[#f8fbf9] p-5 transition-colors hover:border-emerald-600/35 hover:bg-white sm:p-6 dark:border-white/[0.09] dark:bg-[#0c1815] dark:hover:border-emerald-400/35 dark:hover:bg-[#102019]">
                            <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-emerald-500/75 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>

                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3.5">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#08120e] dark:text-emerald-300">
                                        @if ($category->icon)
                                            @svg('heroicon-o-' . $category->icon, 'size-5')
                                        @else
                                            <flux:icon.squares-plus class="size-5" aria-hidden="true" />
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="truncate text-lg font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ $category->name }}</h3>
                                        <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ trans_choice(':count outil|:count outils', $category->count, ['count' => $category->count]) }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-xs border border-emerald-950/[0.07] bg-white px-2 py-0.5 font-mono text-[11px] font-semibold tabular-nums text-emerald-800 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-emerald-300">{{ $avgCategoryLevel }}%</span>
                            </div>

                            <p class="mt-3.5 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $domainDescription }}</p>

                            <div class="mt-4 flex flex-wrap gap-1.5">
                                @foreach ($category->skills->take(5) as $skill)
                                    @php
                                        $brandLogo = match (mb_strtolower($skill->name)) {
                                            'tailwind css' => 'tailwindcss/06B6D4',
                                            'alpine.js' => 'alpinedotjs/8BC0D0',
                                            'inertia.js' => 'inertia/9553E9',
                                            'react' => 'react/61DAFB',
                                            'vue.js' => 'vuedotjs/4FC08D',
                                            default => null,
                                        };
                                        $skillIconUrl = $skill->icon ?: ($brandLogo ? 'https://cdn.simpleicons.org/'.$brandLogo.'?viewbox=auto' : null);
                                    @endphp
                                    <button type="button" wire:key="skill-chip-{{ $skill->id }}" wire:click="exploreSkill({{ (int) $skill->getKey() }})" aria-label="{{ __('Explorer la compétence :name', ['name' => $skill->localized('name')]) }}"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.09] bg-white px-2.5 font-mono text-[11px] font-medium text-[#173d31] transition-colors hover:border-emerald-600/40 hover:bg-emerald-500/[0.08] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.09] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/40 dark:hover:text-emerald-300">
                                        @if ($skillIconUrl)
                                            <img src="{{ $skillIconUrl }}" alt="" aria-hidden="true" loading="lazy" decoding="async" class="size-3.5 shrink-0 object-contain">
                                        @endif
                                        <span>{{ $skill->localized('name') }}</span>
                                    </button>
                                @endforeach
                                @if ($category->count > 5)
                                    <span class="inline-flex h-8 items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2 font-mono text-[11px] font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">+{{ $category->count - 5 }}</span>
                                @endif
                            </div>

                            @php
                                $categoryProjects = $category->skills->flatMap->projects->unique('id')->take(2);
                                $categoryCertifications = $category->skills->flatMap->certifications->unique('id')->take(2);
                            @endphp
                            @if ($categoryProjects->isNotEmpty() || $categoryCertifications->isNotEmpty())
                                <div class="mt-auto pt-5">
                                    <div class="space-y-1.5 border-t border-emerald-950/[0.07] pt-3.5 text-xs dark:border-white/[0.07]">
                                        @foreach ($categoryProjects as $project)
                                            <a href="{{ route('projects.show', $project) }}" wire:navigate
                                                class="flex items-center justify-between gap-2 rounded-xs border border-emerald-950/[0.07] bg-white px-2.5 py-1.5 text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.07] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                                <span class="inline-flex min-w-0 items-center gap-1.5 truncate">
                                                    <flux:icon.rectangle-stack class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                                    <span class="truncate">{{ $project->localized('title') }}</span>
                                                </span>
                                                <flux:icon.arrow-up-right class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
                                            </a>
                                        @endforeach
                                        @foreach ($categoryCertifications as $certification)
                                            @php
                                                $safeCredentialUrl = is_string($certification->credential_url)
                                                    && in_array(strtolower((string) parse_url($certification->credential_url, PHP_URL_SCHEME)), ['http', 'https'], true)
                                                    ? $certification->credential_url
                                                    : null;
                                            @endphp
                                            <div class="flex items-center justify-between gap-2 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] px-2.5 py-1.5 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                                                <span class="inline-flex min-w-0 items-center gap-1.5 truncate">
                                                    <flux:icon.check-badge class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                                    <span class="truncate font-medium">{{ $certification->name }}</span>
                                                </span>
                                                @if ($safeCredentialUrl)
                                                    <a href="{{ $safeCredentialUrl }}" target="_blank" rel="noopener noreferrer"
                                                        class="shrink-0 font-mono text-[10px] underline decoration-emerald-500/50 underline-offset-2 hover:text-emerald-700 dark:hover:text-emerald-100">
                                                        {{ __('Vérifier') }}
                                                    </a>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <div class="mt-8 flex justify-center">
                    {{ $this->categories->links('pagination::custom') }}
                </div>
            @endif
        </div>
    </section>

    {{-- ==================== CTA FORMATIONS ==================== --}}
    <section class="bg-[#f4faf8] py-12 sm:py-16 dark:bg-[#050d0b]" aria-labelledby="skills-learning-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="relative isolate overflow-hidden rounded-sm border border-emerald-500/20 bg-gradient-to-br from-[#081f18] via-[#0b2a20] to-[#061812] px-6 py-10 text-white sm:px-10 sm:py-12 lg:px-12">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
                    <div class="absolute inset-0 opacity-30 [background-image:linear-gradient(to_right,rgba(52,211,153,0.18)_1px,transparent_1px),linear-gradient(to_bottom,rgba(52,211,153,0.18)_1px,transparent_1px)] [background-size:36px_36px] [mask-image:radial-gradient(ellipse_at_top_right,black_10%,transparent_75%)]"></div>
                    <div class="absolute -right-24 -top-24 size-80 rounded-full bg-emerald-400/20 blur-3xl"></div>
                </div>
                <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-2xl">
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-300">{{ __('Formations guidées') }}</p>
                        <h2 id="skills-learning-title" class="mt-2.5 text-balance text-3xl font-bold tracking-tight text-white sm:text-4xl">
                            {{ __('Envie de') }} <span class="text-emerald-300">{{ __('les apprendre ?') }}</span>
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-emerald-100/80 sm:text-base">{{ __('Ces technologies sont au cœur de mes formations, pas à pas et avec de la pratique.') }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-2.5">
                        <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-xs bg-emerald-500 px-4 text-sm font-semibold text-[#04120c] transition-colors hover:bg-emerald-400">
                            <span>{{ __('Voir les formations') }}</span>
                            <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-xs border border-white/20 bg-white/[0.06] px-4 text-sm font-semibold text-white transition-colors hover:bg-white/[0.12]">
                            {{ __('Me contacter') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
