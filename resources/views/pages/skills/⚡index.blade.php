<?php

use Livewire\Component;
use App\Models\Certification;
use App\Models\FormationModule;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use App\Settings\AboutSettings;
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
        $this->search = mb_substr(trim($this->search), 0, 120);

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

        if (empty($this->search)) {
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

<div class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
    {{-- ==================== HERO ==================== --}}
    <x-skills-banner />
    <section class="bg-[#f4faf7] py-16 dark:bg-[#06100d] sm:py-20 lg:py-24" aria-labelledby="skills-architecture-title">
        <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
            <div class="max-w-4xl">
                <p class="site-eyebrow mb-4">{{ __('Architecture') }}</p>
                <h2 id="skills-architecture-title" class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">{{ __('Deux façons de construire une application') }}</h2>
                <p class="mt-4 max-w-3xl text-base leading-7 text-zinc-600 dark:text-zinc-300 sm:text-lg sm:leading-8">{{ __('Laravel reste le socle commun. Selon le besoin, j\'associe un front-end piloté par le serveur ou une application monopage.') }}</p>
            </div>

            @php
                $skillLogos = $this->skills
                    ->mapWithKeys(fn (Skill $item): array => [mb_strtolower(trim($item->name)) => $item->icon])
                    ->filter();
            @endphp
            <div class="mt-10 grid gap-6 lg:grid-cols-2 lg:gap-8">
                @foreach ([
                    [
                        'title' => 'TALL stack',
                        'badge' => 'Piloté par le serveur',
                        'description' => "Des interfaces dynamiques en restant dans l'écosystème PHP, avec très peu de JavaScript à écrire.",
                        'skills' => [
                            ['name' => 'Tailwind CSS', 'description' => "Le style de l'interface", 'si' => 'tailwindcss', 'color' => '#06B6D4'],
                            ['name' => 'Alpine.js', 'description' => 'Les petites interactions côté navigateur', 'si' => 'alpinedotjs', 'color' => '#8BC0D0'],
                            ['name' => 'Livewire', 'description' => 'Les composants dynamiques en PHP', 'si' => 'livewire', 'color' => '#FB70A9'],
                            ['name' => 'Laravel', 'description' => 'Le socle : routes, données, logique métier', 'si' => 'laravel', 'color' => '#FF2D20', 'featured' => true],
                        ],
                    ],
                    [
                        'title' => 'React Starter Kit',
                        'badge' => 'Application monopage',
                        'description' => 'Une expérience fluide façon application, avec Laravel qui continue de piloter les données et les routes.',
                        'skills' => [
                            ['name' => 'React', 'description' => "Les composants de l'interface", 'si' => 'react', 'color' => '#61DAFB'],
                            ['name' => 'Inertia.js', 'description' => 'Le lien entre le front-end et Laravel, sans API à écrire', 'si' => 'inertia', 'color' => '#9553E9'],
                            ['name' => 'Laravel', 'description' => 'Le socle : routes, données, logique métier', 'si' => 'laravel', 'color' => '#FF2D20', 'featured' => true],
                        ],
                    ],
                ] as $architecture)
                    <article class="rounded-3xl border border-zinc-200/70 bg-white p-6 dark:border-zinc-800/70 dark:bg-[#0b1713] sm:p-7 lg:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <h3 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $architecture['title'] }}</h3>
                            <span class="rounded-full border border-emerald-900/10 bg-[#edf6f1] px-3 py-1.5 font-mono text-xs font-semibold text-zinc-600 dark:border-emerald-300/10 dark:bg-emerald-950/40 dark:text-zinc-300">{{ $architecture['badge'] }}</span>
                        </div>
                        <p class="mt-4 min-h-14 text-sm leading-6 text-zinc-600 dark:text-zinc-300 sm:text-base">{{ $architecture['description'] }}</p>
                        <ul class="mt-6 space-y-3">
                            @foreach ($architecture['skills'] as $skill)
                                @php
                                    $configuredLogo = $skillLogos->get(mb_strtolower($skill['name']));
                                @endphp
                                <li @class([
                                    'flex min-h-16 items-center gap-4 rounded-2xl border px-4 py-3 transition',
                                    'border-emerald-700/30 bg-[#d4e8df] text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-950/60 dark:text-emerald-300' => $skill['featured'] ?? false,
                                    'border-[#d7e3dd] bg-[#edf6f1] text-zinc-900 dark:border-zinc-800 dark:bg-[#10231c] dark:text-zinc-100' => ! ($skill['featured'] ?? false),
                                ])>
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/85 p-1.5 ring-1 ring-zinc-900/5 dark:bg-zinc-900/80 dark:ring-white/10">
                                        @if ($configuredLogo)
                                            <img src="{{ $configuredLogo }}" alt="{{ $skill['name'] }}" loading="lazy" decoding="async" class="size-6 object-contain" />
                                        @else
                                            <x-dynamic-component :component="'si-' . $skill['si']" class="size-5" style="color: {{ $skill['color'] }}" />
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="font-semibold">{{ $skill['name'] }}</h4>
                                        <p class="mt-1 text-sm leading-5 text-zinc-600 dark:text-zinc-400">{{ $skill['description'] }}</p>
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
    <section class="border-y border-emerald-950/10 bg-[#edf6f1] py-16 dark:border-zinc-800 dark:bg-[#08120f] sm:py-20 lg:py-24" aria-labelledby="skills-domains-title">
        <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="site-eyebrow mb-4">{{ __('Domaines') }}</p>
                    <h2 id="skills-domains-title" class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">{{ __('Ce que je maîtrise') }}</h2>
                </div>

                <div class="grid min-w-0 gap-3 sm:grid-cols-[minmax(14rem,1fr)_minmax(0,0.7fr)_minmax(0,0.7fr)] lg:min-w-[34rem]">
                    <label class="relative block">
                        <span class="sr-only">{{ __('Rechercher une compétence') }}</span>
                        <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                        <input type="search" wire:model.live.debounce.250ms="search" placeholder="{{ __('Rechercher une compétence...') }}"
                            autocomplete="off" spellcheck="false"
                            class="min-h-11 w-full rounded-xl border border-[#d7e3dd] bg-white pl-10 pr-4 text-sm text-zinc-900 placeholder:text-zinc-400 shadow-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white dark:focus:border-emerald-500">
                    </label>
                    <x-responsive-select id="skills-filter" aria-label="{{ __('Filtrer par domaine') }}" model="filter" :value="$filter" :options="$this->statuses" />
                    <x-responsive-select id="skills-sort" aria-label="{{ __('Trier les compétences') }}" model="sort" :value="$sort" :options="['level-desc' => 'Niveau max', 'level-asc' => 'Niveau min', 'name-asc' => 'Titre A→Z', 'name-desc' => 'Titre Z→A', 'category' => 'Catégorie']" />
                </div>
            </div>

            @if ($this->categories->isEmpty())
                <div class="mt-10 rounded-3xl border border-dashed border-emerald-900/20 bg-white/70 px-6 py-14 text-center dark:border-zinc-700 dark:bg-zinc-900/60">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.magnifying-glass class="size-6" />
                    </span>
                    <h3 class="mt-5 text-xl font-semibold text-zinc-950 dark:text-white">{{ __('Aucune compétence trouvée') }}</h3>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Essayez un autre terme ou choisissez un autre domaine.') }}</p>
                    @if ($filter !== 'all' || $search || $sort !== 'level-desc')
                        <button type="button" wire:click="clearFilters" class="mt-5 rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-900 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ __('Réinitialiser') }}</button>
                    @endif
                </div>
            @else
                <div wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,sort,clearFilters,gotoPage,nextPage,previousPage"
                    class="mt-9 grid grid-cols-1 gap-5 transition-opacity duration-300 md:grid-cols-2 xl:grid-cols-3">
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
                        @endphp
                        <article wire:key="skill-domain-{{ $category->id }}" class="group flex min-h-64 flex-col rounded-3xl border border-white/90 bg-white p-6 shadow-sm shadow-emerald-950/[0.03] transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-emerald-950/[0.08] dark:border-zinc-800 dark:bg-[#0b1713] dark:hover:border-emerald-800 sm:p-7">
                            <div class="flex items-center gap-4">
                                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-800 ring-1 ring-emerald-900/10 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-300/15">
                                    @if ($category->icon)
                                        @svg('heroicon-o-' . $category->icon, 'size-6')
                                    @else
                                        <flux:icon.squares-plus class="size-6" />
                                    @endif
                                </span>
                                <h3 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $category->localized('name') }}</h3>
                            </div>

                            <p class="mt-5 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $domainDescription }}</p>

                            <div class="mt-auto flex flex-wrap gap-2 pt-6">
                                @foreach ($category->skills->take(4) as $skill)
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
                                    <button type="button" wire:key="skill-chip-{{ $skill->id }}" wire:click="exploreSkill({{ (int) $skill->getKey() }})" aria-label="{{ __('Explorer la compétence :name', ['name' => $skill->localized('name')]) }}" class="inline-flex min-h-8 items-center gap-2 rounded-full border border-[#d7e3dd] bg-[#edf6f1] px-3 font-mono text-xs font-medium text-zinc-600 transition-colors hover:border-emerald-600 hover:bg-emerald-50 hover:text-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-zinc-700 dark:bg-[#10231c] dark:text-zinc-300 dark:hover:border-emerald-500 dark:hover:bg-emerald-950/40 dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">
                                        @if ($skillIconUrl)
                                            <img src="{{ $skillIconUrl }}" alt="" aria-hidden="true" loading="lazy" decoding="async" class="size-4 shrink-0 object-contain">
                                        @endif
                                        <span>{{ $skill->localized('name') }}</span>
                                    </button>
                                @endforeach
                                @if ($category->count > 4)
                                    <span class="inline-flex min-h-8 items-center rounded-full border border-emerald-800/15 bg-emerald-50 px-3 font-mono text-xs font-medium text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-950/50 dark:text-emerald-300">+{{ $category->count - 4 }}</span>
                                @endif
                            </div>

                            @php
                                $categoryProjects = $category->skills->flatMap->projects->unique('id')->take(2);
                                $categoryCertifications = $category->skills->flatMap->certifications->unique('id')->take(2);
                            @endphp
                            @if ($categoryProjects->isNotEmpty() || $categoryCertifications->isNotEmpty())
                                <div class="mt-5 space-y-2 border-t border-zinc-200/70 pt-4 text-xs dark:border-zinc-800/80">
                                    @foreach ($categoryProjects as $project)
                                        <a href="{{ route('projects.show', $project) }}" wire:navigate
                                            class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200/70 bg-zinc-50/70 px-2.5 py-1.5 text-zinc-700 transition hover:border-emerald-400 hover:text-emerald-800 dark:border-zinc-800 dark:bg-zinc-900/70 dark:text-zinc-300 dark:hover:border-emerald-700 dark:hover:text-emerald-300">
                                            <span class="inline-flex min-w-0 items-center gap-1.5 truncate">
                                                <flux:icon.rectangle-stack class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                <span class="truncate">{{ $project->localized('title') }}</span>
                                            </span>
                                            <flux:icon.arrow-up-right class="size-3.5 shrink-0 opacity-60" />
                                        </a>
                                    @endforeach
                                    @foreach ($categoryCertifications as $certification)
                                        @php
                                            $safeCredentialUrl = is_string($certification->credential_url)
                                                && in_array(strtolower((string) parse_url($certification->credential_url, PHP_URL_SCHEME)), ['http', 'https'], true)
                                                ? $certification->credential_url
                                                : null;
                                        @endphp
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-emerald-500/20 bg-emerald-50/50 px-2.5 py-1.5 text-emerald-900 dark:border-emerald-500/20 dark:bg-emerald-950/30 dark:text-emerald-200">
                                            <span class="inline-flex min-w-0 items-center gap-1.5 truncate">
                                                <flux:icon.check-badge class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                <span class="truncate font-medium">{{ $certification->name }}</span>
                                            </span>
                                            @if ($safeCredentialUrl)
                                                <a href="{{ $safeCredentialUrl }}" target="_blank" rel="noopener noreferrer"
                                                    class="shrink-0 font-mono text-[11px] underline decoration-emerald-500/50 underline-offset-2 hover:text-emerald-700 dark:hover:text-emerald-100">
                                                    {{ __('Vérifier') }}
                                                </a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <div class="mt-9 flex justify-center">
                    {{ $this->categories->links('pagination::custom') }}
                </div>
            @endif
        </div>
    </section>

    <section class="bg-[#f4faf7] py-14 dark:bg-[#06100d] sm:py-20 lg:py-24" aria-labelledby="skills-learning-title">
        <div class="relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] border border-emerald-950/10 bg-white px-6 py-10 shadow-[0_24px_70px_-42px_rgba(15,23,42,.2)] dark:border-zinc-800 dark:bg-[#0b1713] sm:px-10 sm:py-14 lg:px-14">
            <div aria-hidden="true" class="pointer-events-none absolute -right-28 top-1/2 hidden size-[34rem] -translate-y-1/2 rounded-full border border-emerald-900/10 dark:border-emerald-300/10 sm:block"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -right-4 top-1/2 hidden size-[23rem] -translate-y-1/2 rounded-full border border-emerald-700/20 dark:border-emerald-400/20 sm:block"></div>
            <div class="relative z-10 max-w-3xl">
                <h2 id="skills-learning-title" class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">
                    {{ __('Envie de') }} <span class="text-emerald-800 dark:text-emerald-400">les apprendre&nbsp;?</span>
                </h2>
                <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300 sm:text-lg sm:leading-8">{{ __('Ces technologies sont au cœur de mes formations, pas à pas et avec de la pratique.') }}</p>
                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-900 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                        {{ __('Voir les formations') }} <flux:icon.arrow-right class="size-4" />
                    </a>
                    <a href="{{ route('contact') }}" wire:navigate class="inline-flex min-h-12 items-center justify-center rounded-xl border border-zinc-200 bg-white px-5 py-3 text-sm font-semibold text-zinc-800 transition hover:-translate-y-0.5 hover:border-emerald-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-emerald-700">
                        {{ __('Me contacter') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
