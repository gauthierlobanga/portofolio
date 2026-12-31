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

    <section id="skills-catalog" class="bg-[#f4faf8] dark:bg-[#050d0b]" aria-labelledby="skills-domains-title">
        <div class="sticky top-0 z-20 border-y border-emerald-950/[0.08] bg-white py-3 shadow-[0_6px_20px_-18px_rgba(11,31,24,0.35)] dark:border-white/[0.08] dark:bg-[#08120e] sm:py-3.5">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="grid min-w-0 gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(9rem,11rem)]">
                    <x-public-search-field id="skills-search" :label="__('Rechercher une compétence')"
                        :placeholder="__('Rechercher une compétence…')"
                        target="search,filter,sort,clearFilters,gotoPage,nextPage,previousPage" compact />
                    <x-responsive-select
                        id="skills-sort"
                        :aria-label="__('Trier les compétences')"
                        model="sort"
                        :value="$sort"
                        :options="[
                            'level-desc' => __('Niveau max'),
                            'level-asc' => __('Niveau min'),
                            'name-asc' => __('Titre A→Z'),
                            'name-desc' => __('Titre Z→A'),
                            'category' => __('Catégorie'),
                        ]"
                    />
                </div>

                <div tabindex="0" class="skills-domain-filters mt-2.5 flex min-w-0 gap-2 overflow-x-auto pb-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600" role="group" aria-label="{{ __('Filtrer par domaine') }}">
                    @foreach ($this->statuses as $categoryId => $categoryName)
                        <button type="button" wire:key="skills-filter-{{ $categoryId }}" wire:click="$set('filter', '{{ (string) $categoryId }}')"
                            aria-pressed="{{ (string) $categoryId === $filter ? 'true' : 'false' }}"
                            @class([
                                'inline-flex min-h-10 shrink-0 items-center justify-center rounded-xs border px-3.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 motion-reduce:transition-none',
                                'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#04120c]' => (string) $categoryId === $filter,
                                'border-emerald-950/[0.1] bg-white text-[#526b60] hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0a1712] dark:text-[#a7bcb1] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300' => (string) $categoryId !== $filter,
                            ])>
                            {{ $categoryName }}
                        </button>
                    @endforeach
                </div>

                @if ($filter !== 'all' || filled($search) || $sort !== 'level-desc')
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-emerald-950/[0.07] pt-2 text-xs dark:border-white/[0.07]">
                        <span class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Filtres appliqués') }}</span>
                        @if (filled($search))
                            <span class="max-w-full truncate font-medium text-[#173d31] dark:text-[#d5e7df]">{{ __('Recherche') }} : {{ $search }}</span>
                        @endif
                        @if ($filter !== 'all')
                            <span class="font-medium text-[#173d31] dark:text-[#d5e7df]">{{ $this->statuses[$filter] ?? __('Domaine sélectionné') }}</span>
                        @endif
                        <button type="button" wire:click="clearFilters" class="ml-auto inline-flex min-h-8 items-center gap-1 rounded-xs px-2 font-semibold text-emerald-800 transition-colors hover:bg-emerald-500/[0.08] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-emerald-300 motion-reduce:transition-none">
                            <flux:icon.x-mark class="size-3.5" aria-hidden="true" />{{ __('Effacer les filtres') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
                <div class="min-w-0 max-w-3xl">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">{{ __('Bibliothèque pratique') }}</p>
                    <h2 id="skills-domains-title" class="mt-2 text-balance text-3xl font-bold tracking-tight text-[#0b1f1a] sm:text-4xl dark:text-white">{{ __('Les compétences derrière mes projets') }}</h2>
                    <p class="mt-2.5 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Parcourez les domaines, explorez une technologie et retrouvez les projets ou certifications associés.') }}</p>
                </div>
                <span class="inline-flex h-9 w-fit shrink-0 items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-3 font-mono text-xs font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                    <flux:icon.check-badge class="size-3.5" aria-hidden="true" />
                    {{ $this->summary['documented'] }} / {{ $this->summary['skills'] }} {{ __('documentées') }}
                </span>
            </div>

            @if ($this->categories->isEmpty())
                <div class="mt-8 rounded-sm border border-dashed border-emerald-950/[0.18] bg-white px-6 py-12 text-center dark:border-white/[0.18] dark:bg-[#0c1815]">
                    <span class="mx-auto grid size-12 place-items-center rounded-xs border border-emerald-600/20 bg-[#f8fbf9] text-emerald-700 dark:border-emerald-400/20 dark:bg-[#08120e] dark:text-emerald-300">
                        <flux:icon.magnifying-glass class="size-5" aria-hidden="true" />
                    </span>
                    <h3 class="mt-4 text-lg font-bold text-[#0b1f1a] dark:text-white">{{ __('Aucune compétence trouvée') }}</h3>
                    <p class="mt-1.5 text-sm text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Essayez un autre terme ou choisissez un autre domaine.') }}</p>
                    @if ($filter !== 'all' || $search || $sort !== 'level-desc')
                        <button type="button" wire:click="clearFilters" class="mt-5 inline-flex min-h-10 items-center gap-1.5 rounded-xs bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400 motion-reduce:transition-none">{{ __('Réinitialiser') }}</button>
                    @endif
                </div>
            @else
                <div wire:loading.class="pointer-events-none opacity-50" wire:target="search,filter,sort,clearFilters,gotoPage,nextPage,previousPage" class="mt-8 space-y-8 transition-opacity duration-200 motion-reduce:transition-none">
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
                            $categoryProjects = $category->skills->flatMap->projects->unique('id')->take(2);
                            $categoryCertifications = $category->skills->flatMap->certifications->unique('id')->take(2);
                        @endphp

                        <section wire:key="skill-domain-{{ $category->id }}" class="grid min-w-0 gap-5 border-b border-emerald-950/[0.08] pb-8 dark:border-white/[0.08] lg:grid-cols-[minmax(12rem,0.28fr)_minmax(0,1fr)] lg:gap-8">
                            <div class="min-w-0 lg:pt-1">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300">
                                        @if ($category->icon)
                                            @svg('heroicon-o-' . $category->icon, 'size-5')
                                        @else
                                            <flux:icon.squares-plus class="size-5" aria-hidden="true" />
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="truncate text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ $category->name }}</h3>
                                        <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ trans_choice(':count outil|:count outils', $category->count, ['count' => $category->count]) }}</p>
                                    </div>
                                </div>
                                <p class="mt-3 max-w-sm text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __($domainDescription) }}</p>
                            </div>

                            <div class="min-w-0">
                                <div class="grid min-w-0 grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($category->skills as $skill)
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
                                            $skillEvidenceCount = $skill->projects->count() + $skill->certifications->count() + $skill->formationModules->count();
                                        @endphp
                                        <button type="button" wire:key="skill-chip-{{ $skill->id }}" wire:click="exploreSkill({{ (int) $skill->getKey() }})" aria-label="{{ __('Explorer la compétence :name', ['name' => $skill->localized('name')]) }}"
                                            class="group flex min-h-[4.5rem] min-w-0 items-center gap-3 rounded-xs border border-emerald-950/[0.09] bg-white px-3 py-2.5 text-left transition duration-200 hover:-translate-y-px hover:border-emerald-600/35 hover:shadow-[0_8px_22px_-18px_rgba(11,31,24,0.4)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.09] dark:bg-[#0c1815] dark:text-white dark:hover:border-emerald-400/35 dark:hover:bg-[#102019] motion-reduce:transform-none motion-reduce:transition-none">
                                            <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-950/[0.07] bg-[#f8fbf9] p-1.5 text-emerald-700 dark:border-white/[0.07] dark:bg-[#08120e] dark:text-emerald-300">
                                                @if ($skillIconUrl)
                                                    <img src="{{ $skillIconUrl }}" alt="" aria-hidden="true" width="24" height="24" loading="lazy" decoding="async" class="size-6 object-contain">
                                                @else
                                                    <svg data-skill-logo-placeholder viewBox="0 0 40 40" fill="none" aria-hidden="true"
                                                        class="size-6 shrink-0 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:scale-110 motion-reduce:transition-none">
                                                        <defs>
                                                            <linearGradient id="skill-cube-top-{{ $skill->getKey() }}" x1="9" y1="4" x2="31" y2="21" gradientUnits="userSpaceOnUse">
                                                                <stop stop-color="#a7f3d0" />
                                                                <stop offset="1" stop-color="#10b981" />
                                                            </linearGradient>
                                                            <linearGradient id="skill-cube-left-{{ $skill->getKey() }}" x1="5" y1="14" x2="21" y2="34" gradientUnits="userSpaceOnUse">
                                                                <stop stop-color="#047857" />
                                                                <stop offset="1" stop-color="#064e3b" />
                                                            </linearGradient>
                                                            <linearGradient id="skill-cube-right-{{ $skill->getKey() }}" x1="21" y1="19" x2="36" y2="32" gradientUnits="userSpaceOnUse">
                                                                <stop stop-color="#34d399" />
                                                                <stop offset="1" stop-color="#0f766e" />
                                                            </linearGradient>
                                                        </defs>
                                                        <ellipse cx="20" cy="35" rx="12" ry="2.5" fill="#022c22" fill-opacity=".2" />
                                                        <path d="M20 3 37 12 20 21 3 12 20 3Z" fill="url(#skill-cube-top-{{ $skill->getKey() }})" />
                                                        <path d="M3 12 20 21V37L3 28V12Z" fill="url(#skill-cube-left-{{ $skill->getKey() }})" />
                                                        <path d="M37 12 20 21V37L37 28V12Z" fill="url(#skill-cube-right-{{ $skill->getKey() }})" />
                                                        <path d="M20 3 37 12 20 21 3 12 20 3Z" stroke="white" stroke-opacity=".55" stroke-width=".8" />
                                                        <path d="m3 12 17 9v16M37 12l-17 9" stroke="white" stroke-opacity=".32" stroke-width=".8" />
                                                        <path d="m20 12 6 3.2-6 3.3-6-3.3 6-3.2Z" fill="#ecfdf5" />
                                                        <path d="m14 15.2 6 3.3v6.8l-6-3.4v-6.7Z" fill="#34d399" />
                                                        <path d="m26 15.2-6 3.3v6.8l6-3.4v-6.7Z" fill="#059669" />
                                                        <path d="m20 12 6 3.2-6 3.3-6-3.3 6-3.2Z" stroke="white" stroke-opacity=".75" stroke-width=".6" />
                                                        <circle cx="33.5" cy="6.5" r="2" fill="#d1fae5" />
                                                        <path d="m32.2 8.2-2 2.1" stroke="#d1fae5" stroke-linecap="round" stroke-width=".8" />
                                                    </svg>
                                                @endif
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-[#14251d] group-hover:text-emerald-800 dark:text-[#e8f2ed] dark:group-hover:text-emerald-300">{{ $skill->localized('name') }}</span>
                                                <span class="mt-0.5 block truncate text-[11px] text-[#64776f] dark:text-[#a7bcb1]">
                                                    @if ($skillEvidenceCount > 0)
                                                        {{ trans_choice(':count référence associée|:count références associées', $skillEvidenceCount, ['count' => $skillEvidenceCount]) }}
                                                    @else
                                                        {{ __('Technologie référencée') }}
                                                    @endif
                                                </span>
                                            </span>
                                            <flux:icon.arrow-up-right class="size-3.5 shrink-0 text-[#8ca398] transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-emerald-700 dark:group-hover:text-emerald-300 motion-reduce:transition-none" aria-hidden="true" />
                                        </button>
                                    @endforeach
                                </div>

                                @if ($categoryProjects->isNotEmpty() || $categoryCertifications->isNotEmpty())
                                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-emerald-950/[0.07] pt-3 dark:border-white/[0.07]">
                                        <span class="mr-1 font-mono text-[10px] font-semibold uppercase tracking-[0.1em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Références') }}</span>
                                        @foreach ($categoryProjects as $project)
                                            <a href="{{ route('projects.show', $project) }}" wire:navigate class="inline-flex min-h-8 max-w-full items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300 motion-reduce:transition-none">
                                                <flux:icon.rectangle-stack class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                                <span class="max-w-48 truncate">{{ $project->localized('title') }}</span>
                                                <flux:icon.arrow-up-right class="size-3 shrink-0 opacity-60" aria-hidden="true" />
                                            </a>
                                        @endforeach
                                        @foreach ($categoryCertifications as $certification)
                                            @php
                                                $safeCredentialUrl = is_string($certification->credential_url)
                                                    && in_array(strtolower((string) parse_url($certification->credential_url, PHP_URL_SCHEME)), ['http', 'https'], true)
                                                    ? $certification->credential_url
                                                    : null;
                                            @endphp
                                            @if ($safeCredentialUrl)
                                                <a href="{{ $safeCredentialUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-8 max-w-full items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] px-2.5 text-xs font-medium text-emerald-900 transition-colors hover:border-emerald-600/40 hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200 dark:hover:border-emerald-400/40 dark:hover:text-white motion-reduce:transition-none">
                                                    <flux:icon.check-badge class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                                    <span class="max-w-48 truncate">{{ $certification->name }}</span>
                                                    <span class="font-mono text-[10px] uppercase tracking-wider">{{ __('Vérifier') }}</span>
                                                </a>
                                            @else
                                                <span class="inline-flex min-h-8 max-w-full items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] px-2.5 text-xs font-medium text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                                                    <flux:icon.check-badge class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                                    <span class="max-w-48 truncate">{{ $certification->name }}</span>
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </section>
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
