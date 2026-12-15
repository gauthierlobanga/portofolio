<?php

use App\Actions\Projects\MovePinnedProject;
use App\Actions\Projects\ToggleProjectPin;
use App\Models\FavoriteCollection;
use App\Models\FavoriteCollectionItem;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Models\UserModuleProgress;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Mes favoris')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $contentType = 'all';

    #[Url(as: 'collection', except: 'all')]
    public string $collectionFilter = 'all';

    #[Url(as: 'sort', except: 'recent')]
    public string $sortOrder = 'recent';

    public string $viewMode = 'grid';

    public string $newCollectionName = '';

    public bool $showCollectionModal = false;

    public bool $showRemoveModal = false;

    public ?array $pendingRemoval = null;

    public ?array $lastRemovedFavorite = null;

    public string $feedbackMessage = '';

    /** @return array<string, mixed> */
    public function with(): array
    {
        /** @var User $user */
        $user = auth()->user();

        $collections = $user->favoriteCollections()
            ->withCount('items')
            ->with('items:id,favorite_collection_id,favoritable_type,favoritable_id')
            ->orderBy('name')
            ->get();

        $collectionAssignments = [];

        foreach ($collections as $collection) {
            foreach ($collection->items as $collectionItem) {
                $collectionAssignments[$collectionItem->favoritable_type.':'.$collectionItem->favoritable_id] = (string) $collection->getKey();
            }
        }

        $formations = $user->favoriteFormations()
            ->published()
            ->with(['category', 'media'])
            ->withCount(['modules as active_modules_count' => fn (Builder $modules): Builder => $modules->where('is_active', true)])
            ->get();

        $formationIds = $formations->pluck('id')->all();
        $completedModulesByFormation = collect();

        if ($formationIds !== []) {
            $completedModulesByFormation = FormationModule::query()
                ->whereIn('formation_id', $formationIds)
                ->where('is_active', true)
                ->withCount(['userProgress as completed_for_user_count' => fn (Builder $progress): Builder => $progress
                    ->where('user_id', $user->getKey())
                    ->where('status', 'completed')])
                ->get(['id', 'formation_id'])
                ->groupBy('formation_id')
                ->map(fn ($modules): int => $modules->sum('completed_for_user_count'));
        }

        $formationItems = $formations->map(function (Formation $formation) use ($collectionAssignments, $completedModulesByFormation): array {
            $totalModules = (int) ($formation->active_modules_count ?? 0);
            $completedModules = (int) $completedModulesByFormation->get((string) $formation->getKey(), 0);

            return [
                'id' => (string) $formation->getKey(),
                'type' => 'formation',
                'title' => $formation->localized('title'),
                'description' => $formation->localizedPlainText('excerpt', 150) ?: $formation->localizedPlainText('content', 150) ?: ($formation->localized('subtitle') ?? __('Retrouvez cette formation dans votre espace apprenant.')),
                'image' => $formation->cover_url,
                'url' => route('formations.show', $formation),
                'category' => $formation->category?->name ?? $formation->category?->title ?? 'Formation',
                'date' => $formation->pivot?->created_at,
                'meta' => $formation->duration ?: $formation->niveau ?: 'Parcours de formation',
                'progress' => $totalModules > 0 ? min(100, (int) round(($completedModules / $totalModules) * 100)) : null,
                'collection_id' => $collectionAssignments[$formation->getMorphClass().':'.$formation->getKey()] ?? '',
            ];
        });

        $posts = $user->bookmarkedPosts()
            ->published()
            ->with(['categories', 'media'])
            ->get();

        $postItems = $posts->map(function (Post $post) use ($collectionAssignments): array {
            return [
                'id' => (string) $post->getKey(),
                'type' => 'article',
                'title' => $post->localized('title'),
                'description' => $post->localizedPlainText('excerpt', 150) ?: $post->localizedPlainText('content', 150),
                'image' => $post->getFeaturedImageUrl('card'),
                'url' => route('posts.show', $post),
                'category' => $post->categories->first()?->nom ?? 'Article',
                'date' => $post->pivot?->created_at,
                'meta' => $post->reading_time.' min de lecture',
                'progress' => null,
                'collection_id' => $collectionAssignments[$post->getMorphClass().':'.$post->getKey()] ?? '',
            ];
        });

        $pinnedProjectPositions = $user->pinnedProjects()
            ->get(['projects.id'])
            ->mapWithKeys(fn (Project $project, int $index): array => [(string) $project->getKey() => $index + 1]);
        $projects = $user->starredProjects()
            ->active()
            ->with('media')
            ->withCount('stars')
            ->get();
        $projectItems = $projects->map(function (Project $project) use ($collectionAssignments, $pinnedProjectPositions): array {
            return [
                'id' => (string) $project->getKey(),
                'type' => 'project',
                'title' => $project->localized('title'),
                'description' => $project->localizedPlainText('excerpt', 150) ?: $project->localizedPlainText('content', 150),
                'image' => $project->getFirstMediaUrl('cover', 'card') ?: null,
                'url' => route('projects.show', $project),
                'category' => match ($project->status) {
                    'completed' => 'Terminé',
                    'planned' => 'Planifié',
                    default => 'En cours',
                },
                'date' => $project->pivot?->created_at,
                'meta' => number_format((int) $project->stars_count).' étoiles',
                'progress' => null,
                'stars' => (int) $project->stars_count,
                'is_pinned' => $pinnedProjectPositions->has((string) $project->getKey()),
                'pin_position' => $pinnedProjectPositions->get((string) $project->getKey(), 999),
                'collection_id' => $collectionAssignments[$project->getMorphClass().':'.$project->getKey()] ?? '',
            ];
        });

        $allFavorites = $formationItems->concat($postItems)->concat($projectItems)->values();
        $filteredFavorites = $allFavorites
            ->filter(function (array $favorite): bool {
                $matchesType = $this->contentType === 'all' || $favorite['type'] === $this->contentType;
                $matchesCollection = match ($this->collectionFilter) {
                    'uncategorized' => $favorite['collection_id'] === '',
                    'all' => true,
                    default => $favorite['collection_id'] === $this->collectionFilter,
                };
                $searchableText = Str::lower(implode(' ', [$favorite['title'], $favorite['description'], $favorite['category']]));
                $matchesSearch = trim($this->search) === '' || Str::contains($searchableText, Str::lower(trim($this->search)));

                return $matchesType && $matchesCollection && $matchesSearch;
            });

        $pinnedFavorites = $filteredFavorites->where('is_pinned', true)->sortBy('pin_position');
        $unpinnedFavorites = $filteredFavorites->where('is_pinned', false);
        $unpinnedFavorites = match ($this->sortOrder) {
            'title' => $unpinnedFavorites->sortBy(fn (array $favorite): string => Str::lower($favorite['title'])),
            'progress' => $unpinnedFavorites->sortByDesc(fn (array $favorite): int => $favorite['progress'] ?? -1),
            default => $unpinnedFavorites->sortByDesc(fn (array $favorite): int => $favorite['date']?->getTimestamp() ?? 0),
        };
        $filteredFavorites = $pinnedFavorites->concat($unpinnedFavorites);

        $perPage = 12;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $favorites = new LengthAwarePaginator(
            $filteredFavorites->forPage($currentPage, $perPage)->values(),
            $filteredFavorites->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()],
        );

        return [
            'favorites' => $favorites,
            'collections' => $collections,
            'favoriteStats' => [
                'total' => $allFavorites->count(),
                'formations' => $formationItems->count(),
                'articles' => $postItems->count(),
                'projects' => $projectItems->count(),
                'collections' => $collections->count(),
                'pinned_projects' => $pinnedProjectPositions->count(),
                'uncategorized' => $allFavorites->where('collection_id', '')->count(),
            ],
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('dashboard-search-updated')]
    public function syncDashboardSearch(string $search): void
    {
        $this->search = mb_substr(Str::squish(strip_tags($search)), 0, 120);
        $this->resetPage();
    }

    public function updatedContentType(): void
    {
        $this->resetPage();
    }

    public function updatedCollectionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSortOrder(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'contentType', 'collectionFilter', 'sortOrder']);
        $this->resetPage();
        $this->dispatch('dashboard-search-cleared');
    }

    public function createCollection(): void
    {
        /** @var User $user */
        $user = auth()->user();
        $validated = $this->validate([
            'newCollectionName' => [
                'required',
                'string',
                'max:60',
                Rule::unique('favorite_collections', 'name')->where('user_id', $user->getKey()),
            ],
        ], [
            'newCollectionName.required' => 'Donnez un nom à votre collection.',
            'newCollectionName.max' => 'Le nom ne peut pas dépasser 60 caractères.',
            'newCollectionName.unique' => 'Vous avez déjà une collection avec ce nom.',
        ]);

        $user->favoriteCollections()->create(['name' => trim($validated['newCollectionName'])]);
        $this->newCollectionName = '';
        $this->showCollectionModal = false;
        $this->feedbackMessage = 'Votre collection a été créée.';
    }

    public function deleteCollection(string $collectionId): void
    {
        /** @var User $user */
        $user = auth()->user();
        $user->favoriteCollections()->whereKey($collectionId)->firstOrFail()->delete();

        if ($this->collectionFilter === $collectionId) {
            $this->collectionFilter = 'all';
            $this->resetPage();
        }

        $this->feedbackMessage = 'Collection supprimée. Vos favoris sont conservés.';
    }

    public function assignFavoriteToCollection(string $type, string $itemId, string $collectionId): void
    {
        /** @var User $user */
        $user = auth()->user();
        $favorite = $this->findBookmarkedItem($user, $type, $itemId);
        $morphType = $favorite->getMorphClass();

        DB::transaction(function () use ($user, $favorite, $morphType, $itemId, $collectionId): void {
            FavoriteCollectionItem::query()
                ->where('favoritable_type', $morphType)
                ->where('favoritable_id', $itemId)
                ->whereHas('collection', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
                ->delete();

            if ($collectionId === '') {
                return;
            }

            $collection = $user->favoriteCollections()->whereKey($collectionId)->firstOrFail();
            $collection->items()->create([
                'favoritable_type' => $morphType,
                'favoritable_id' => $favorite->getKey(),
            ]);
        });

        $this->feedbackMessage = $collectionId === '' ? 'Favori retiré de la collection.' : 'Favori ajouté à la collection.';
    }

    public function confirmFavoriteRemoval(string $type, string $itemId): void
    {
        $this->pendingRemoval = ['type' => $type, 'id' => $itemId];
        $this->showRemoveModal = true;
    }

    public function removeFavorite(): void
    {
        if ($this->pendingRemoval === null) {
            return;
        }

        /** @var User $user */
        $user = auth()->user();
        $favorite = $this->findBookmarkedItem($user, $this->pendingRemoval['type'], $this->pendingRemoval['id']);
        $morphType = $favorite->getMorphClass();
        $pinPosition = $this->pendingRemoval['type'] === 'project'
            ? $user->pinnedProjects()->whereKey($favorite->getKey())->value('project_pins.position')
            : null;
        $collectionItem = FavoriteCollectionItem::query()
            ->where('favoritable_type', $morphType)
            ->where('favoritable_id', $favorite->getKey())
            ->whereHas('collection', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
            ->first();

        DB::transaction(function () use ($user, $favorite, $morphType): void {
            $this->favoriteRelation($user, $this->pendingRemoval['type'])->detach($favorite->getKey());

            if ($this->pendingRemoval['type'] === 'project') {
                $user->pinnedProjects()->detach($favorite->getKey());
            }

            FavoriteCollectionItem::query()
                ->where('favoritable_type', $morphType)
                ->where('favoritable_id', $favorite->getKey())
                ->whereHas('collection', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
                ->delete();
        });

        $this->lastRemovedFavorite = [
            'type' => $this->pendingRemoval['type'],
            'id' => (string) $favorite->getKey(),
            'collection_id' => $collectionItem ? (string) $collectionItem->favorite_collection_id : null,
            'pin_position' => $pinPosition === null ? null : (int) $pinPosition,
        ];
        $this->pendingRemoval = null;
        $this->showRemoveModal = false;
        $this->feedbackMessage = 'Favori supprimé.';
        $this->resetPage();
    }

    public function toggleProjectPin(string $projectId, ToggleProjectPin $toggleProjectPin): void
    {
        /** @var User $user */
        $user = auth()->user();
        $project = $user->starredProjects()->active()->whereKey($projectId)->firstOrFail();
        $isPinned = $toggleProjectPin($project, $user);
        $this->feedbackMessage = $isPinned ? 'Projet épinglé sur votre profil.' : 'Projet désépinglé.';
        Flux::toast(
            heading: $this->feedbackMessage,
            text: $isPinned ? 'Ce projet est maintenant mis en avant sur votre profil.' : 'Ce projet a été retiré de vos projets épinglés.',
            variant: 'success',
        );
    }

    public function movePinnedProject(string $projectId, string $direction, MovePinnedProject $movePinnedProject): void
    {
        /** @var User $user */
        $user = auth()->user();
        $project = $user->pinnedProjects()->active()->whereKey($projectId)->firstOrFail();

        if ($movePinnedProject($user, $project, $direction)) {
            $this->feedbackMessage = $direction === 'up'
                ? 'Projet déplacé plus haut sur votre profil.'
                : 'Projet déplacé plus bas sur votre profil.';
        }
    }

    public function undoRemoveFavorite(): void
    {
        if ($this->lastRemovedFavorite === null) {
            return;
        }

        /** @var User $user */
        $user = auth()->user();
        $type = $this->lastRemovedFavorite['type'];
        $favorite = $this->favoriteModelClass($type)::query()->find($this->lastRemovedFavorite['id']);

        if ($favorite) {
            $this->favoriteRelation($user, $type)->syncWithoutDetaching([$favorite->getKey()]);

            if ($type === 'project' && ($this->lastRemovedFavorite['pin_position'] ?? null) !== null
                && $user->pinnedProjects()->count() < ToggleProjectPin::MAX_PINS) {
                $user->pinnedProjects()->syncWithoutDetaching([
                    $favorite->getKey() => ['position' => $this->lastRemovedFavorite['pin_position']],
                ]);
            }

            $collectionId = $this->lastRemovedFavorite['collection_id'];
            if ($collectionId && $user->favoriteCollections()->whereKey($collectionId)->exists()) {
                FavoriteCollectionItem::query()->firstOrCreate([
                    'favorite_collection_id' => $collectionId,
                    'favoritable_type' => $favorite->getMorphClass(),
                    'favoritable_id' => $favorite->getKey(),
                ]);
            }
        }

        $this->lastRemovedFavorite = null;
        $this->feedbackMessage = $favorite ? 'Favori restauré.' : 'Ce contenu n’est plus disponible.';
    }

    /** @return class-string<Model> */
    private function favoriteModelClass(string $type): string
    {
        return match ($type) {
            'formation' => Formation::class,
            'article' => Post::class,
            'project' => Project::class,
            default => abort(404),
        };
    }

    private function favoriteRelation(User $user, string $type): BelongsToMany
    {
        return match ($type) {
            'formation' => $user->favoriteFormations(),
            'article' => $user->bookmarkedPosts(),
            'project' => $user->starredProjects(),
            default => abort(404),
        };
    }

    private function findBookmarkedItem(User $user, string $type, string $itemId): Model
    {
        return $this->favoriteRelation($user, $type)->whereKey($itemId)->firstOrFail();
    }
}; ?>

<flux:main data-no-global-animations class="gaudev-shared-design min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 lg:px-8">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
    <header class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
        <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                    <flux:icon.heart class="size-3.5" /> {{ __('Votre bibliothèque') }}
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">{{ __('Mes favoris') }}</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Retrouvez, organisez par collections et reprenez rapidement vos formations, articles et projets étoilés.') }}</p>
            </div>
            <flux:button variant="primary" icon="plus" wire:click="$set('showCollectionModal', true)" class="rounded-xs">{{ __('Créer une collection') }}</flux:button>
        </div>
    </header>

    @if ($feedbackMessage !== '')
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-sm border border-emerald-600/25 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-950 dark:border-emerald-400/25 dark:text-emerald-100" role="status">
            <span class="inline-flex items-center gap-2"><flux:icon.check-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" /> {{ $feedbackMessage }}</span>
            <div class="flex items-center gap-2">
                @if ($lastRemovedFavorite !== null)
                    <flux:button variant="ghost" size="sm" wire:click="undoRemoveFavorite" class="!font-semibold !text-emerald-800 underline underline-offset-4 dark:!text-emerald-300">{{ __('Annuler') }}</flux:button>
                @endif
                <button type="button" wire:click="$set('feedbackMessage', '')" class="grid size-7 place-items-center rounded-xs text-emerald-800 hover:bg-emerald-500/15 dark:text-emerald-200" aria-label="{{ __('Fermer le message') }}"><flux:icon.x-mark class="size-4" /></button>
            </div>
        </div>
    @endif

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" aria-label="{{ __('Résumé de vos favoris') }}">
        @foreach ([['label' => 'Favoris enregistrés', 'value' => $favoriteStats['total'], 'icon' => 'heart'], ['label' => 'Formations', 'value' => $favoriteStats['formations'], 'icon' => 'academic-cap'], ['label' => 'Articles', 'value' => $favoriteStats['articles'], 'icon' => 'document-text'], ['label' => 'Projets étoilés', 'value' => $favoriteStats['projects'], 'icon' => 'star'], ['label' => 'Collections', 'value' => $favoriteStats['collections'], 'icon' => 'folder']] as $stat)
            <article class="rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <div class="flex items-center justify-between gap-2">
                    <span class="grid size-8 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon :name="$stat['icon']" class="size-4" /></span>
                    <span class="font-mono text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $stat['value'] }}</span>
                </div>
                <p class="mt-2.5 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ $stat['label'] }}</p>
            </article>
        @endforeach
    </section>

    <section aria-labelledby="favorite-collections-title">
        <div class="mb-3 flex items-end justify-between gap-3">
            <div><h2 id="favorite-collections-title" class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Vos collections') }}</h2><p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Organisez vos contenus par objectif.') }}</p></div>
            <span class="font-mono text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $favoriteStats['collections'] }} collection(s)</span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <button type="button" wire:click="$set('collectionFilter', 'all')" class="flex min-h-18 items-center gap-3 rounded-sm border px-4 py-3 text-left transition-colors {{ $collectionFilter === 'all' ? 'border-emerald-600 bg-emerald-500/10 dark:border-emerald-400' : 'border-emerald-950/[0.08] bg-white hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815]' }}">
                <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.bookmark class="size-4" /></span>
                <span class="min-w-0 flex-1"><span class="block truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ __('Tous les favoris') }}</span><span class="mt-0.5 block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $favoriteStats['total'] }} contenu(s)</span></span>
            </button>
            <button type="button" wire:click="$set('collectionFilter', 'uncategorized')" class="flex min-h-18 items-center gap-3 rounded-sm border px-4 py-3 text-left transition-colors {{ $collectionFilter === 'uncategorized' ? 'border-emerald-600 bg-emerald-500/10 dark:border-emerald-400' : 'border-emerald-950/[0.08] bg-white hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815]' }}">
                <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]"><flux:icon.inbox class="size-4" /></span>
                <span class="min-w-0 flex-1"><span class="block truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ __('À classer') }}</span><span class="mt-0.5 block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $favoriteStats['uncategorized'] }} contenu(s)</span></span>
            </button>
            @foreach ($collections as $collection)
                <div wire:key="favorite-collection-{{ $collection->getKey() }}" class="flex min-h-18 items-center gap-2 rounded-sm border px-4 py-3 {{ $collectionFilter === (string) $collection->getKey() ? 'border-emerald-600 bg-emerald-500/10 dark:border-emerald-400' : 'border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]' }}">
                    <button type="button" wire:click="$set('collectionFilter', '{{ $collection->getKey() }}')" class="flex min-w-0 flex-1 items-center gap-3 text-left"><span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.folder class="size-4" /></span><span class="min-w-0"><span class="block truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $collection->name }}</span><span class="mt-0.5 block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $collection->items_count }} contenu(s)</span></span></button>
                    <flux:button
                        type="button"
                        variant="ghost"
                        size="sm"
                        icon="trash"
                        x-data
                        @click="$dispatch('gaudev-confirm', {
                            componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                            method: 'deleteCollection',
                            params: [@js((string) $collection->getKey())],
                            kicker: @js(__('Collection')),
                            title: @js(__('Supprimer « :name » ?', ['name' => $collection->name])),
                            message: @js(__('Supprimer cette collection ? Vos favoris resteront enregistrés.')),
                            confirmLabel: @js(__('Supprimer la collection')),
                            variant: 'danger',
                            icon: 'trash',
                        })"
                        aria-label="Supprimer {{ $collection->name }}"
                        class="!size-8 !shrink-0 !rounded-xs !p-0 !text-[#5c7d71] hover:!bg-rose-500/10 hover:!text-rose-700 dark:hover:!text-rose-300"
                    />
                </div>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="saved-content-title">
        <div class="flex flex-col gap-3 border-b border-emerald-950/[0.08] pb-4 dark:border-white/[0.08] lg:flex-row lg:items-center lg:justify-between">
            <div><h2 id="saved-content-title" class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Contenus enregistrés') }}</h2><p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $favorites->total() }} résultat(s) dans votre sélection</p></div>
            <div class="flex min-w-0 flex-wrap items-center gap-2.5">
                <div class="w-full sm:w-56">
                    <flux:input wire:model.live.debounce.250ms="search" size="sm" icon="magnifying-glass" placeholder="{{ __('Filtrer par titre…') }}" />
                </div>
                <x-responsive-select id="favorites-sort" aria-label="{{ __('Trier les favoris') }}" model="sortOrder" :value="$sortOrder" :options="['recent' => 'Ajout récent', 'title' => 'Titre A à Z', 'progress' => 'Progression']" class="sm:w-44" />
                <div class="inline-flex h-9 items-center gap-1 rounded-xs border border-emerald-950/[0.1] bg-white p-1 dark:border-white/[0.1] dark:bg-[#0c1815]" aria-label="{{ __('Mode d’affichage') }}">
                    <button type="button" wire:click="$set('viewMode', 'grid')" aria-label="{{ __('Affichage en grille') }}" aria-pressed="{{ $viewMode === 'grid' ? 'true' : 'false' }}" class="grid size-7 place-items-center rounded-xs {{ $viewMode === 'grid' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'text-[#5c7d71] dark:text-[#8ea99e]' }}"><flux:icon.squares-2x2 class="size-4" /></button>
                    <button type="button" wire:click="$set('viewMode', 'list')" aria-label="{{ __('Affichage en liste') }}" aria-pressed="{{ $viewMode === 'list' ? 'true' : 'false' }}" class="grid size-7 place-items-center rounded-xs {{ $viewMode === 'list' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'text-[#5c7d71] dark:text-[#8ea99e]' }}"><flux:icon.bars-3 class="size-4" /></button>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 py-4">
            <div class="flex flex-wrap gap-1.5" aria-label="{{ __('Filtrer par type') }}">
                @foreach ([['all', 'Tout', 'bookmark'], ['formation', 'Formations', 'academic-cap'], ['article', 'Articles', 'document-text'], ['project', 'Projets', 'star']] as [$filter, $label, $icon])
                    <button type="button" wire:click="$set('contentType', '{{ $filter }}')" aria-pressed="{{ $contentType === $filter ? 'true' : 'false' }}" class="inline-flex h-8 items-center gap-1.5 rounded-xs border px-3 text-xs font-semibold transition-colors {{ $contentType === $filter ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.1] bg-white text-[#345448] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#b8cdc4]' }}"><flux:icon :name="$icon" class="size-3.5" />{{ $label }}</button>
                @endforeach
            </div>
            @if ($search !== '' || $contentType !== 'all' || $collectionFilter !== 'all' || $sortOrder !== 'recent')
                <flux:button variant="ghost" size="sm" icon="x-mark" wire:click="clearFilters" class="!text-xs !font-semibold !text-emerald-700 dark:!text-emerald-400">{{ __('Effacer les filtres') }}</flux:button>
            @endif
        </div>

        @if ($favorites->isEmpty())
            <div class="rounded-sm border border-dashed border-emerald-950/[0.15] bg-white px-6 py-14 text-center dark:border-white/[0.15] dark:bg-[#0c1815]">
                <span class="mx-auto grid size-12 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"><flux:icon.heart class="size-6" /></span>
                <h3 class="mt-4 text-base font-bold text-[#0b1f1a] dark:text-white">{{ $favoriteStats['total'] === 0 ? 'Votre liste est encore vide' : 'Aucun favori ne correspond' }}</h3>
                <p class="mx-auto mt-1.5 max-w-md text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $favoriteStats['total'] === 0 ? 'Enregistrez une formation, un article ou étoilez un projet pour le retrouver ici.' : 'Essayez une autre recherche ou réinitialisez les filtres de votre bibliothèque.' }}</p>
                @if ($favoriteStats['total'] === 0)
                    <div class="mx-auto mt-5 flex max-w-2xl flex-wrap justify-center gap-2">
                        <flux:button variant="primary" href="{{ route('formations.index') }}" wire:navigate class="rounded-xs">{{ __('Explorer les formations') }} <flux:icon.arrow-right class="size-3.5" /></flux:button>
                        <flux:button variant="outline" href="{{ route('posts.index') }}" wire:navigate class="rounded-xs">{{ __('Lire le blog') }}</flux:button>
                        <flux:button variant="outline" href="{{ route('projects.index') }}" wire:navigate class="rounded-xs">{{ __('Voir les projets') }}</flux:button>
                    </div>
                @else
                    <flux:button variant="ghost" wire:click="clearFilters" class="mt-4 !text-xs !font-semibold !text-emerald-700 dark:!text-emerald-400">{{ __('Réinitialiser les filtres') }}</flux:button>
                @endif
            </div>
        @else
            <div wire:key="favorites-collection-{{ $viewMode }}"
                x-init="window.autoAnimate && window.autoAnimate($el, { duration: 220, easing: 'ease-out' })"
                wire:loading.class="opacity-70 transition-opacity duration-200"
                wire:target="viewMode,contentType,collectionFilter,sortOrder"
                class="grid gap-4 transition-all duration-200 {{ $viewMode === 'grid' ? 'sm:grid-cols-2 xl:grid-cols-3' : 'grid-cols-1' }}">
                @foreach ($favorites as $favorite)
                    <article wire:key="favorite-{{ $favorite['type'] }}-{{ $favorite['id'] }}" class="group flex min-w-0 flex-col overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815] {{ $viewMode === 'list' ? 'sm:flex-row' : '' }}">
                        <a href="{{ $favorite['url'] }}" wire:navigate class="relative block aspect-[16/9] shrink-0 overflow-hidden bg-[#f8fbf9] dark:bg-[#08120e] {{ $viewMode === 'list' ? 'sm:aspect-auto sm:w-64' : '' }}">
                            @if ($favorite['image'])
                                <img src="{{ $favorite['image'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover" />
                            @else
                                <span class="grid size-full min-h-36 place-items-center text-emerald-700 dark:text-emerald-400"><flux:icon :name="$favorite['type'] === 'formation' ? 'academic-cap' : 'document-text'" class="size-9" /></span>
                            @endif
                            <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.1] bg-white/95 px-2 py-0.5 text-[11px] font-semibold text-[#0b1f1a] dark:border-white/[0.1] dark:bg-[#0c1815]/95 dark:text-white"><flux:icon :name="match ($favorite['type']) { 'formation' => 'academic-cap', 'project' => 'star', default => 'document-text' }" class="size-3 text-emerald-600 dark:text-emerald-400" />{{ match ($favorite['type']) { 'formation' => 'Formation', 'project' => 'Projet étoilé', default => 'Article' } }}</span>
                            <span class="absolute right-3 top-3 rounded-xs bg-[#06140f]/80 px-2 py-0.5 text-[10px] font-medium text-white">{{ $favorite['category'] }}</span>
                        </a>
                        <div class="flex min-w-0 flex-1 flex-col p-4">
                            <div class="flex items-start justify-between gap-3"><a href="{{ $favorite['url'] }}" wire:navigate class="line-clamp-2 text-sm font-bold leading-5 text-[#0b1f1a] hover:text-emerald-700 dark:text-white dark:hover:text-emerald-300">{{ $favorite['title'] }}</a><flux:button variant="ghost" size="sm" :icon="$favorite['type'] === 'project' ? 'star' : 'heart'" wire:click="confirmFavoriteRemoval('{{ $favorite['type'] }}', '{{ $favorite['id'] }}')" aria-label="{{ $favorite['type'] === 'project' ? 'Retirer l’étoile de' : 'Retirer' }} {{ $favorite['title'] }} des favoris" class="!size-8 !shrink-0 !rounded-xs !p-0 {{ $favorite['type'] === 'project' ? '!text-amber-600 hover:!bg-amber-500/10 dark:!text-amber-300' : '!text-rose-600 hover:!bg-rose-500/10 dark:!text-rose-300' }}" /></div>
                            @if ($favorite['type'] === 'project')
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#5c7d71] dark:text-[#8ea99e]"><span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-300"><flux:icon.star class="size-3.5 fill-current" />{{ number_format($favorite['stars']) }} étoiles</span><div class="flex items-center gap-1.5"><button type="button" wire:click="toggleProjectPin('{{ $favorite['id'] }}')" aria-pressed="{{ $favorite['is_pinned'] ? 'true' : 'false' }}" class="inline-flex h-7 items-center gap-1 rounded-xs border px-2 font-semibold {{ $favorite['is_pinned'] ? 'border-emerald-600/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-emerald-950/[0.1] text-[#5c7d71] hover:border-emerald-600/35 dark:border-white/[0.1] dark:text-[#8ea99e]' }}"><flux:icon.bookmark class="size-3" />{{ $favorite['is_pinned'] ? 'Épinglé' : 'Épingler' }}</button>@if ($favorite['is_pinned'])<button type="button" wire:click="movePinnedProject('{{ $favorite['id'] }}', 'up')" @disabled($favorite['pin_position'] <= 1) aria-label="Monter {{ $favorite['title'] }} dans les projets épinglés" class="grid size-7 place-items-center rounded-xs border border-emerald-950/[0.1] text-[#5c7d71] hover:border-emerald-600/35 disabled:opacity-40 dark:border-white/[0.1] dark:text-[#8ea99e]"><flux:icon.arrow-up class="size-3.5" /></button><button type="button" wire:click="movePinnedProject('{{ $favorite['id'] }}', 'down')" @disabled($favorite['pin_position'] >= $favoriteStats['pinned_projects']) aria-label="Descendre {{ $favorite['title'] }} dans les projets épinglés" class="grid size-7 place-items-center rounded-xs border border-emerald-950/[0.1] text-[#5c7d71] hover:border-emerald-600/35 disabled:opacity-40 dark:border-white/[0.1] dark:text-[#8ea99e]"><flux:icon.arrow-down class="size-3.5" /></button>@endif</div></div>
                                @error('projectPin')<p class="text-xs font-medium text-rose-600 dark:text-rose-400" role="alert">{{ $message }}</p>@enderror
                            @endif
                            <p class="mt-1.5 line-clamp-2 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $favorite['description'] }}</p>
                            @if ($favorite['progress'] !== null)
                                <div class="mt-3"><div class="flex items-center justify-between gap-2 text-[11px]"><span class="font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Votre progression') }}</span><span class="font-mono font-semibold text-emerald-700 dark:text-emerald-400">{{ $favorite['progress'] }}%</span></div><div class="mt-1.5 h-1.5 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]" role="progressbar" aria-label="Progression de {{ $favorite['title'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $favorite['progress'] }}"><span class="block h-full rounded-xs bg-emerald-600 dark:bg-emerald-400" style="width: {{ $favorite['progress'] }}%"></span></div></div>
                            @endif
                            <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-3.5 text-xs">
                                <span class="inline-flex items-center gap-1 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]"><flux:icon.clock class="size-3.5" />{{ $favorite['meta'] }}@if ($favorite['date']) · {{ $favorite['date']->diffForHumans() }}@endif</span>
                                <a href="{{ $favorite['url'] }}" wire:navigate class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Consulter') }} <flux:icon.arrow-up-right class="size-3.5" /></a>
                            </div>
                            @if ($collections->isNotEmpty())
                                <div class="mt-3 flex min-w-0 items-center gap-2 border-t border-emerald-950/[0.06] pt-3 text-xs font-medium text-[#5c7d71] dark:border-white/[0.06] dark:text-[#8ea99e]"><flux:icon.folder class="size-4 shrink-0" /><x-responsive-select id="favorite-collection-{{ $favorite['type'] }}-{{ $favorite['id'] }}" aria-label="Collection pour {{ $favorite['title'] }}" :value="$favorite['collection_id']" :options="['' => 'À classer'] + $collections->mapWithKeys(fn ($collection) => [(string) $collection->getKey() => $collection->name])->all()" action="assignFavoriteToCollection" :arguments="[$favorite['type'], (string) $favorite['id']]" searchable class="min-w-0 flex-1 [&>button]:min-h-9 [&>button]:rounded-xs [&>button]:px-2.5 [&>button]:py-1.5" /></div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($favorites->hasPages())
                <div class="pt-4">{{ $favorites->links() }}</div>
            @endif
        @endif
    </section>

    <flux:modal name="create-favorite-collection" wire:model="showCollectionModal" class="max-w-md">
        <form wire:submit="createCollection" class="space-y-4">
            <div><p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Organisation') }}</p><flux:heading size="lg" class="mt-1">{{ __('Nouvelle collection') }}</flux:heading><flux:text class="mt-1.5">{{ __('Créez un espace pour retrouver plus vite vos contenus enregistrés.') }}</flux:text></div>
            <flux:input wire:model="newCollectionName" label="{{ __('Nom de la collection') }}" placeholder="{{ __('Ex. À apprendre ensuite') }}" maxlength="60" autocomplete="off" />
            <div class="flex justify-end gap-2"><flux:button type="button" variant="ghost" wire:click="$set('showCollectionModal', false)" class="rounded-xs">{{ __('Annuler') }}</flux:button><flux:button type="submit" variant="primary" icon="plus" class="rounded-xs">{{ __('Créer') }}</flux:button></div>
        </form>
    </flux:modal>

    <flux:modal name="remove-favorite-confirmation" wire:model="showRemoveModal" class="max-w-md">
        <div class="space-y-4"><div><p class="text-[11px] font-bold uppercase tracking-[0.14em] text-rose-700 dark:text-rose-400">{{ __('Retirer de votre bibliothèque') }}</p><flux:heading size="lg" class="mt-1">{{ __('Supprimer ce favori ?') }}</flux:heading><flux:text class="mt-1.5">{{ __('Le contenu restera accessible dans le catalogue. Vous pourrez l’ajouter de nouveau plus tard.') }}</flux:text></div><div class="flex justify-end gap-2"><flux:button variant="ghost" wire:click="$set('showRemoveModal', false)" class="rounded-xs">{{ __('Garder') }}</flux:button><flux:button variant="danger" icon="trash" wire:click="removeFavorite" class="rounded-xs">{{ __('Retirer le favori') }}</flux:button></div></div>
    </flux:modal>
    </div>
</flux:main>
