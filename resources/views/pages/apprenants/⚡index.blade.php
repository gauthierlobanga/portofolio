<?php

use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationRegistration;
use App\Models\Project;
use App\Models\User;
use App\Support\SearchTerm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::main')] #[Title('Communauté des apprenants')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'filtre', except: 'all')]
    public string $segment = 'all';

    #[Url(as: 'formation', except: 'all')]
    public string $formationFilter = 'all';

    #[Url(as: 'tri', except: 'recent')]
    public string $sortBy = 'recent';

    public function mount(): void
    {
        $this->search = SearchTerm::normalize($this->search);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(string $value): void
    {
        $this->search = SearchTerm::normalize($value);
    }

    public function updatingFormationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function setSegment(string $segment): void
    {
        $this->segment = in_array($segment, ['all', 'certified', 'projects', 'campus'], true) ? $segment : 'all';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->segment = 'all';
        $this->formationFilter = 'all';
        $this->sortBy = 'recent';
        $this->resetPage();
    }

    public function rendering(View $view): void
    {
        $view->layoutData([
            'seoDescription' => __('Découvrez les apprenants qui ont choisi de partager leur parcours, leurs certificats vérifiés et leurs projets sur GauDev.'),
            'seoType' => 'website',
        ]);
    }

    protected function baseLearnersQuery(): Builder
    {
        return User::query()
            ->where('public_learning_profile', true)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->whereHas('formationRegistrations', static function (Builder $query): void {
                $query->withActiveAccess()
                    ->whereHas('formation', static fn (Builder $formationQuery): Builder => $formationQuery->published());
            });
    }

    /** @return array{learners: int, certificates: int, projects: int} */
    #[Computed]
    public function communityStats(): array
    {
        $publicIds = $this->baseLearnersQuery()->pluck('id');

        $certificatesCount = $publicIds->isEmpty()
            ? 0
            : FormationCertificate::query()
                ->whereIn('user_id', $publicIds)
                ->whereNotNull('published_at')
                ->whereNull('revoked_at')
                ->count();

        $projectsCount = $publicIds->isEmpty()
            ? 0
            : Project::query()
                ->active()
                ->whereIn('id', DB::table('project_pins')->whereIn('user_id', $publicIds)->select('project_id'))
                ->count();

        return [
            'learners' => $publicIds->count(),
            'certificates' => $certificatesCount,
            'projects' => $projectsCount,
        ];
    }

    /** @return array<string, string> */
    #[Computed]
    public function formationOptions(): array
    {
        $formations = Formation::query()
            ->published()
            ->whereHas('registrations', static function (Builder $query): void {
                $query->withActiveAccess()
                    ->whereHas('user', static fn (Builder $userQuery): Builder => $userQuery
                        ->where('public_learning_profile', true)
                        ->where('is_active', true)
                        ->whereNotNull('email_verified_at'));
            })
            ->orderBy('title')
            ->get(['id', 'title']);

        return ['all' => __('Toutes les formations')]
            + $formations->mapWithKeys(static fn (Formation $formation): array => [
                (string) $formation->getKey() => $formation->localized('title'),
            ])->all();
    }

    #[Computed]
    public function learners(): LengthAwarePaginator
    {
        $activeRegistrations = static function (Builder|HasMany $query): void {
            $query->withActiveAccess()
                ->whereHas('formation', static fn (Builder $formationQuery): Builder => $formationQuery->published())
                ->with([
                    'certificate',
                    'formation:id,title,slug',
                ]);
        };

        $query = $this->baseLearnersQuery()
            ->with('media')
            ->with(['formationRegistrations' => $activeRegistrations])
            ->withCount([
                'formationRegistrations as active_formations_count' => static function (Builder $regQuery): void {
                    $regQuery->withActiveAccess()
                        ->whereHas('formation', static fn (Builder $f): Builder => $f->published());
                },
                'pinnedProjects as active_projects_count' => static function (Builder $projectQuery): void {
                    $projectQuery->active();
                },
            ])
            ->with([
                'pinnedProjects' => static function (BelongsToMany $projects): void {
                    $projects->active()->with(['media', 'skills:id,name'])->withCount('stars')->orderByPivot('position');
                },
            ]);

        if ($this->segment === 'certified') {
            $query->whereHas('formationRegistrations.certificate', static function (Builder $certQuery): void {
                $certQuery->whereNotNull('published_at')->whereNull('revoked_at');
            });
        } elseif ($this->segment === 'projects') {
            $query->whereHas('pinnedProjects', static fn (Builder $projectQuery): Builder => $projectQuery->active());
        } elseif ($this->segment === 'campus') {
            $query->where('campus_status', 'verified');
        }

        if ($this->formationFilter !== 'all') {
            $formationId = $this->formationFilter;
            $query->whereHas('formationRegistrations', static function (Builder $regQuery) use ($formationId): void {
                $regQuery->withActiveAccess()->where('formation_id', $formationId);
            });
        }

        $search = SearchTerm::normalize($this->search);
        if ($search !== '') {
            $query->where(static function (Builder $searchQuery) use ($search): void {
                SearchTerm::whereLike($searchQuery, ['name', 'professional_title', 'bio'], $search)
                    ->orWhereHas('formationRegistrations.formation', static fn (Builder $f): Builder => SearchTerm::whereLike($f, 'title', $search))
                    ->orWhereHas('pinnedProjects', static fn (Builder $p): Builder => SearchTerm::whereLike($p, 'title', $search));
            });
        }

        if ($this->sortBy === 'formations') {
            $query->orderByDesc('active_formations_count')->orderBy('name');
        } elseif ($this->sortBy === 'name') {
            $query->orderBy('name');
        } else {
            $query->orderByDesc('created_at')->orderBy('name');
        }

        return $query->paginate(12);
    }

    /** @return Collection<int, string> */
    public function learnerSkillLabels(User $learner): Collection
    {
        return $learner->pinnedProjects
            ->flatMap(static fn (Project $project): Collection => $project->skills)
            ->unique('id')
            ->take(3)
            ->map(static fn ($skill): string => (string) $skill->localized('name'))
            ->values();
    }
}; ?>

<main class="min-h-screen bg-[#f4faf8] text-zinc-900 dark:bg-[#050d0b] dark:text-zinc-100">
    {{-- Hero éditorial inspiré Coursera / Google Skills --}}
    <section class="relative overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-40 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="min-w-0 lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('formations.index') }}" wire:navigate
                            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f7fbf9] px-2.5 py-1 text-xs font-medium text-emerald-800 transition hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300">
                            <flux:icon.arrow-left class="size-3.5" /> {{ __('Formations') }}
                        </a>
                        <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                            <flux:icon.check-badge class="size-3.5" /> {{ __('Talents & Certifications vérifiées') }}
                        </span>
                    </div>

                    <h1 class="mt-5 text-balance text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-[2.85rem] lg:leading-[1.1]">
                        {{ __('Des parcours réels,') }}
                        <span class="text-emerald-700 dark:text-emerald-400">{{ __('des compétences prouvées.') }}</span>
                    </h1>

                    <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 dark:text-[#9cb2a9]">
                        {{ __('Explorez les portfolios publics de nos apprenants : formations complétées, certificats vérifiables en ligne et projets techniques épinglés.') }}
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <flux:button :href="route('profile.edit')" wire:navigate variant="primary" color="emerald" icon="user-circle" class="rounded-xs!">
                            {{ __('Activer mon profil public') }}
                        </flux:button>
                        <flux:button :href="route('formations.index')" wire:navigate variant="outline" icon="academic-cap" class="rounded-xs!">
                            {{ __('Parcourir le catalogue') }}
                        </flux:button>
                    </div>
                </div>

                {{-- Panneau Aperçu Preuve sociale & Métriques --}}
                <div class="lg:col-span-5">
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#0c1814]">
                        <div class="flex items-center justify-between border-b border-emerald-950/[0.06] pb-3.5 dark:border-white/[0.06]">
                            <div class="flex items-center gap-2">
                                <span class="grid size-8 place-items-center rounded-xs bg-emerald-600/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300">
                                    <flux:icon.sparkles class="size-4" />
                                </span>
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Annuaire certifié GauDev') }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-[#91a89f]">{{ __('Portfolios publics & preuves de compétences') }}</p>
                                </div>
                            </div>
                        </div>

                        <dl class="mt-4 grid grid-cols-3 gap-2.5">
                            <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                <dt class="flex items-center gap-1 text-[11px] font-medium text-zinc-500 dark:text-[#91a89f]">
                                    <flux:icon.user-group class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                    <span>{{ __('Apprenants') }}</span>
                                </dt>
                                <dd class="mt-1 text-xl font-bold tabular-nums text-zinc-950 dark:text-white">
                                    {{ number_format($this->communityStats['learners'], 0, ',', ' ') }}
                                </dd>
                            </div>
                            <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                <dt class="flex items-center gap-1 text-[11px] font-medium text-zinc-500 dark:text-[#91a89f]">
                                    <flux:icon.check-badge class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                    <span>{{ __('Certificats') }}</span>
                                </dt>
                                <dd class="mt-1 text-xl font-bold tabular-nums text-zinc-950 dark:text-white">
                                    {{ number_format($this->communityStats['certificates'], 0, ',', ' ') }}
                                </dd>
                            </div>
                            <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                                <dt class="flex items-center gap-1 text-[11px] font-medium text-zinc-500 dark:text-[#91a89f]">
                                    <flux:icon.bookmark class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                    <span>{{ __('Projets') }}</span>
                                </dt>
                                <dd class="mt-1 text-xl font-bold tabular-nums text-zinc-950 dark:text-white">
                                    {{ number_format($this->communityStats['projects'], 0, ',', ' ') }}
                                </dd>
                            </div>
                        </dl>

                        <ul class="mt-4 space-y-2 border-t border-emerald-950/[0.06] pt-3.5 text-xs text-zinc-600 dark:border-white/[0.06] dark:text-[#9cb2a9]">
                            <li class="flex items-center gap-2">
                                <flux:icon.check-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span>{{ __('Certificats authentifiés par identifiant unique et QR code') }}</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <flux:icon.check-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span>{{ __('Progression vérifiée module par module et projets concrets') }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Barre de recherche & filtres façon Coursera --}}
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12" aria-label="{{ __('Profils des apprenants') }}">
        <div class="mb-7 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-wrap items-center gap-1.5 sm:flex-nowrap" role="tablist" aria-label="{{ __('Filtrer les apprenants') }}">
                    @foreach ([
                        'all' => ['label' => __('Tous'), 'icon' => 'squares-2x2'],
                        'certified' => ['label' => __('Certifiés'), 'icon' => 'check-badge'],
                        'projects' => ['label' => __('Avec projets'), 'icon' => 'bookmark'],
                        'campus' => ['label' => __('Campus vérifiés'), 'icon' => 'academic-cap'],
                    ] as $key => $tabMeta)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $segment === $key ? 'true' : 'false' }}"
                            wire:click="setSegment('{{ $key }}')"
                            @class([
                                'inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xs border px-3 py-1.5 text-xs font-semibold transition',
                                'border-emerald-600/45 bg-emerald-500/15 text-emerald-800 dark:border-emerald-400/45 dark:bg-emerald-500/15 dark:text-emerald-300' => $segment === $key,
                                'border-emerald-950/[0.08] bg-[#f8fbf9] text-zinc-600 hover:border-emerald-600/35 hover:text-zinc-950 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#a6b9b1] dark:hover:border-white/20 dark:hover:text-white' => $segment !== $key,
                            ])
                        >
                            <flux:icon :name="$tabMeta['icon']" class="size-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ $tabMeta['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="grid min-w-0 gap-2.5 sm:grid-cols-[minmax(12rem,15rem)_minmax(12rem,15rem)_minmax(9.5rem,11.5rem)]">
                    <div class="min-w-0">
                        <x-public-search-field id="learners-search" :label="__('Rechercher un apprenant')"
                            :placeholder="__('Nom, compétence, projet…')"
                            target="search,formationFilter,sortBy,gotoPage,nextPage,previousPage" />
                    </div>
                    <x-listbox-select
                        wire:model.live="formationFilter"
                        :options="$this->formationOptions"
                        :placeholder="__('Toutes les formations')"
                        searchable
                        aria-label="{{ __('Filtrer par formation') }}"
                    />
                    <x-listbox-select
                        wire:model.live="sortBy"
                        :options="[
                            'recent' => __('Récents'),
                            'formations' => __('Plus actifs'),
                            'name' => __('Nom A → Z'),
                        ]"
                        aria-label="{{ __('Trier les profils') }}"
                    />
                </div>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-3 text-xs text-zinc-500 dark:border-white/[0.06] dark:text-[#91a89f]">
                <span>
                    {{ trans_choice(':count apprenant trouvé|:count apprenants trouvés', $this->learners->total(), ['count' => $this->learners->total()]) }}
                </span>

                @if ($search !== '' || $segment !== 'all' || $formationFilter !== 'all' || $sortBy !== 'recent')
                    <button type="button" wire:click="resetFilters" class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                        <flux:icon.x-mark class="size-3.5" />
                        {{ __('Réinitialiser les filtres') }}
                    </button>
                @endif
            </div>
        </div>

        @if ($this->learners->isEmpty())
            <div class="rounded-sm border border-dashed border-emerald-950/[0.12] bg-white px-6 py-16 text-center dark:border-white/[0.12] dark:bg-[#0c1815]">
                <span class="mx-auto grid size-12 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-400">
                    <flux:icon.user-group class="size-6" />
                </span>
                <h2 class="mt-4 text-lg font-semibold text-zinc-950 dark:text-white">
                    @if ($search !== '' || $segment !== 'all' || $formationFilter !== 'all')
                        {{ __('Aucun apprenant ne correspond à ces critères') }}
                    @else
                        {{ __('La communauté se construit') }}
                    @endif
                </h2>
                <p class="mx-auto mt-1.5 max-w-md text-sm leading-6 text-zinc-600 dark:text-[#91a89f]">
                    @if ($search !== '' || $segment !== 'all' || $formationFilter !== 'all')
                        {{ __('Essayez d’élargir votre recherche ou réinitialisez les filtres pour découvrir tous les profils publics.') }}
                    @else
                        {{ __('Les apprenants qui activent le partage de leur profil apparaîtront ici avec leurs formations approuvées.') }}
                    @endif
                </p>
                @if ($search !== '' || $segment !== 'all' || $formationFilter !== 'all')
                    <flux:button type="button" wire:click="resetFilters" variant="outline" size="sm" class="mt-5 rounded-xs!">
                        {{ __('Afficher tous les profils') }}
                    </flux:button>
                @endif
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($this->learners as $learner)
                    @php
                        $registrations = $learner->formationRegistrations->filter(fn ($registration) => $registration->formation);
                        $certifiedCount = $registrations
                            ->filter(fn ($registration): bool => $registration->certificate !== null && $registration->certificate->published_at !== null && $registration->certificate->revoked_at === null)
                            ->count();
                        $skillLabels = $this->learnerSkillLabels($learner);
                    @endphp
                    <article wire:key="public-learner-{{ $learner->getKey() }}"
                        class="group flex h-full flex-col overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white transition hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/35">
                        <div class="p-5 pb-4">
                            <div class="flex items-start gap-3.5">
                                <x-user-avatar :user="$learner" size="size-13" shape="rounded-xs" class="shrink-0 ring-1 ring-emerald-950/[0.06] dark:ring-white/10" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <h3 class="truncate text-base font-semibold text-zinc-950 dark:text-white">
                                            <a class="rounded-xs underline-offset-4 hover:text-emerald-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:text-emerald-300"
                                                href="{{ route('learners.show', $learner) }}" wire:navigate>{{ $learner->name }}</a>
                                        </h3>
                                        @if ($certifiedCount > 0)
                                            <span title="{{ __('Certifié GauDev') }}" class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                                                <flux:icon.check-badge class="size-3" /> {{ __('Certifié') }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 truncate text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                        {{ filled($learner->professional_title) ? $learner->professional_title : __('Apprenant GauDev') }}
                                    </p>
                                    @if ($learner->created_at)
                                        <p class="mt-0.5 text-[11px] text-zinc-500 dark:text-[#8aa39c]">
                                            {{ __('Membre depuis :date', ['date' => $learner->created_at->translatedFormat('M Y')]) }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            @if (filled($learner->bio))
                                <p class="mt-3 line-clamp-2 text-xs leading-5 text-zinc-600 dark:text-[#9cb2a9]">
                                    {{ $learner->bio }}
                                </p>
                            @endif
                        </div>

                        <div class="mx-5 grid grid-cols-3 divide-x divide-emerald-950/[0.06] rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] py-2 text-center text-xs dark:divide-white/[0.06] dark:border-white/[0.06] dark:bg-[#08120e]">
                            <div class="px-2">
                                <span class="block font-bold tabular-nums text-zinc-950 dark:text-white">{{ $registrations->count() }}</span>
                                <span class="text-[10px] text-zinc-500 dark:text-[#8aa39c]">{{ trans_choice('Formation|Formations', $registrations->count()) }}</span>
                            </div>
                            <div class="px-2">
                                <span class="block font-bold tabular-nums {{ $certifiedCount > 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-zinc-950 dark:text-white' }}">{{ $certifiedCount }}</span>
                                <span class="text-[10px] text-zinc-500 dark:text-[#8aa39c]">{{ trans_choice('Certificat|Certificats', $certifiedCount) }}</span>
                            </div>
                            <div class="px-2">
                                <span class="block font-bold tabular-nums text-zinc-950 dark:text-white">{{ $learner->pinnedProjects->count() }}</span>
                                <span class="text-[10px] text-zinc-500 dark:text-[#8aa39c]">{{ trans_choice('Projet|Projets', $learner->pinnedProjects->count()) }}</span>
                            </div>
                        </div>

                        <div class="flex-1 space-y-4 p-5 pt-4">
                            <div>
                                <h4 class="text-[10px] font-semibold uppercase tracking-[0.14em] text-zinc-500 dark:text-[#8aa39c]">{{ __('Formations suivies') }}</h4>
                                <ul class="mt-2 space-y-1.5">
                                    @foreach ($registrations->take(3) as $registration)
                                        <li wire:key="learner-{{ $learner->getKey() }}-formation-{{ $registration->getKey() }}">
                                            <a href="{{ route('formations.show', $registration->formation) }}" wire:navigate
                                                class="group/item flex items-center justify-between gap-2 text-xs font-medium text-zinc-700 hover:text-emerald-700 dark:text-zinc-200 dark:hover:text-emerald-300">
                                                <span class="flex min-w-0 items-center gap-1.5">
                                                    <flux:icon.academic-cap class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    <span class="truncate group-hover/item:underline group-hover/item:underline-offset-4">{{ $registration->formation->localized('title') }}</span>
                                                </span>
                                                @if ($registration->certificate && $registration->certificate->published_at && $registration->certificate->revoked_at === null)
                                                    <flux:icon.check-badge class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" title="{{ __('Certificat obtenu') }}" />
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                    @if ($registrations->count() > 3)
                                        <li class="pt-0.5 text-[11px] font-medium text-zinc-500 dark:text-[#8aa39c]">
                                            + {{ $registrations->count() - 3 }} {{ trans_choice('autre formation|autres formations', $registrations->count() - 3) }}
                                        </li>
                                    @endif
                                </ul>
                            </div>

                            @if ($learner->pinnedProjects->isNotEmpty())
                                <div>
                                    <h4 class="text-[10px] font-semibold uppercase tracking-[0.14em] text-zinc-500 dark:text-[#8aa39c]">{{ __('Projets épinglés') }}</h4>
                                    <ul class="mt-2 space-y-1.5">
                                        @foreach ($learner->pinnedProjects->take(2) as $project)
                                            <li wire:key="learner-{{ $learner->getKey() }}-project-{{ $project->getKey() }}">
                                                <a href="{{ route('projects.show', $project) }}" wire:navigate
                                                    class="group/item flex items-center justify-between gap-2 text-xs font-medium text-zinc-700 hover:text-emerald-700 dark:text-zinc-200 dark:hover:text-emerald-300">
                                                    <span class="flex min-w-0 items-center gap-1.5">
                                                        <flux:icon.bookmark class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                        <span class="truncate group-hover/item:underline group-hover/item:underline-offset-4">{{ $project->localized('title') }}</span>
                                                    </span>
                                                    <span class="inline-flex shrink-0 items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                                        <flux:icon.star class="size-3 fill-current" />
                                                        {{ number_format((int) $project->stars_count) }}
                                                    </span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if ($skillLabels->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5 pt-0.5">
                                    @foreach ($skillLabels as $skillLabel)
                                        <span class="rounded-xs border border-emerald-950/[0.06] bg-[#f7fbf9] px-2 py-0.5 text-[11px] font-medium text-zinc-700 dark:border-white/[0.06] dark:bg-white/[0.04] dark:text-zinc-300">
                                            {{ $skillLabel }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <a href="{{ route('learners.show', $learner) }}" wire:navigate
                            class="group/cta mt-auto flex items-center justify-between border-t border-emerald-950/[0.06] bg-[#f8fbf9]/60 px-5 py-3 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-500/[0.08] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 dark:border-white/[0.06] dark:bg-[#08120e]/70 dark:text-emerald-300 dark:hover:bg-emerald-400/10">
                            <span>{{ __('Voir le portfolio complet') }}</span>
                            <flux:icon.arrow-right class="size-3.5 transition-transform group-hover/cta:translate-x-0.5" />
                        </a>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">{{ $this->learners->links() }}</div>
        @endif
    </section>
</main>
