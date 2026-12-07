<?php

use App\Models\CommunityPost;
use App\Models\Formation;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Communauté')] #[Layout('layouts::main')] class extends Component
{
    use WithPagination;

    #[Url(as: 'categorie', except: 'all')]
    public string $categoryFilter = 'all';

    #[Url(as: 'tri', except: 'recent')]
    public string $sort = 'recent';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public bool $showComposer = false;

    public string $postCategory = CommunityPost::CATEGORY_DISCUSSION;

    public string $postTitle = '';

    public string $postBody = '';

    public string $postFormationId = '';

    public string $postTags = '';

    public ?string $expandedPostId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setCategoryFilter(string $category): void
    {
        $valid = array_merge(['all'], array_keys(CommunityPost::categories()));
        $this->categoryFilter = in_array($category, $valid, true) ? $category : 'all';
        $this->resetPage();
    }

    public function setSort(string $sort): void
    {
        $this->sort = in_array($sort, ['recent', 'popular'], true) ? $sort : 'recent';
        $this->resetPage();
    }

    public function toggleComments(string $postId): void
    {
        $this->expandedPostId = $this->expandedPostId === $postId ? null : $postId;
    }

    public function createPost(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        $rateKey = 'community-post:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($rateKey, 6)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('postTitle', __('Veuillez patienter :minutes minute(s) avant de publier à nouveau.', ['minutes' => max(1, (int) ceil($seconds / 60))]));

            return;
        }

        $validated = $this->validate([
            'postCategory' => ['required', Rule::in(array_keys(CommunityPost::categories()))],
            'postTitle' => ['required', 'string', 'min:4', 'max:180'],
            'postBody' => ['required', 'string', 'min:10', 'max:5000'],
            'postFormationId' => ['nullable', 'uuid', 'exists:formations,id'],
            'postTags' => ['nullable', 'string', 'max:120'],
        ], [], [
            'postTitle' => __('titre'),
            'postBody' => __('message'),
            'postCategory' => __('catégorie'),
        ]);

        RateLimiter::hit($rateKey, 3600);

        $tags = collect(preg_split('/[,;]+/', (string) ($validated['postTags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $tag): string => Str::limit(trim($tag), 24, ''))
            ->filter()
            ->unique()
            ->take(5)
            ->values()
            ->all();

        $post = CommunityPost::query()->create([
            'user_id' => $user->getKey(),
            'formation_id' => filled($validated['postFormationId']) ? $validated['postFormationId'] : null,
            'category' => $validated['postCategory'],
            'title' => Str::squish($validated['postTitle']),
            'body' => trim($validated['postBody']),
            'tags' => $tags !== [] ? $tags : null,
        ]);

        $this->reset('postTitle', 'postBody', 'postFormationId', 'postTags');
        $this->postCategory = CommunityPost::CATEGORY_DISCUSSION;
        $this->showComposer = false;
        $this->expandedPostId = (string) $post->getKey();
        $this->resetPage();

        Flux::toast(heading: __('Publication partagée'), text: __('Votre message est visible dans le fil de la communauté.'), variant: 'success');
    }

    public function toggleLike(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        DB::transaction(function () use ($postId, $user): void {
            $post = CommunityPost::query()->lockForUpdate()->findOrFail($postId);
            $alreadyLiked = $post->likes()->where('users.id', $user->getKey())->exists();

            if ($alreadyLiked) {
                $post->likes()->detach($user->getKey());
                $post->decrement('likes_count', 1);
            } else {
                $post->likes()->attach($user->getKey());
                $post->increment('likes_count', 1);
            }
        });
    }

    public function togglePin(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $post = CommunityPost::query()->findOrFail($postId);
        $post->update(['is_pinned' => ! $post->is_pinned]);
    }

    public function deletePost(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $post = CommunityPost::query()->findOrFail($postId);
        $isOwner = (string) $post->user_id === (string) $user->getKey();
        $isModerator = $user->canAccessTrainerDashboard();

        abort_unless($isOwner || $isModerator, 403);

        $post->delete();
        if ($this->expandedPostId === $postId) {
            $this->expandedPostId = null;
        }

        Flux::toast(heading: __('Publication supprimée'), variant: 'success');
    }

    #[Computed]
    public function formations(): Collection
    {
        return Formation::query()
            ->published()
            ->latest('published_at')
            ->limit(6)
            ->get(['id', 'title', 'slug', 'subtitle', 'delivery_mode']);
    }

    #[Computed]
    public function featuredMembers(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where('public_learning_profile', true)
            ->with('media')
            ->latest()
            ->limit(6)
            ->get();
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $search = trim($this->search);
        $currentUserId = Auth::id();

        $postsQuery = CommunityPost::query()
            ->with(['user.media', 'formation:id,title,slug'])
            ->withCount([
                'comments as approved_comments_count' => fn (Builder $query): Builder => $query->where('status', 'approved'),
            ])
            ->when($currentUserId, fn (Builder $q): Builder => $q->withExists([
                'likes as liked_by_current_user' => fn (Builder $l): Builder => $l->where('users.id', $currentUserId),
            ]))
            ->when($this->categoryFilter !== 'all', fn (Builder $q): Builder => $q->where('category', $this->categoryFilter))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(fn (Builder $sub): Builder => $sub
                    ->where('title', 'like', $like)
                    ->orWhere('body', 'like', $like));
            })
            ->orderByDesc('is_pinned');

        if ($this->sort === 'popular') {
            $postsQuery->orderByDesc('likes_count')->latest();
        } else {
            $postsQuery->latest();
        }

        $categoryCounts = CommunityPost::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return [
            'posts' => $postsQuery->paginate(8),
            'categoryCounts' => $categoryCounts,
            'totalPostsCount' => (int) $categoryCounts->sum(),
        ];
    }

    public function rendering(View $view): void
    {
        $view->title('Communauté');
        $view->layoutData([
            'seoDescription' => 'Échangez avec les apprenants et les formateurs GauDev dans le fil communautaire, partagez vos projets et progressez ensemble.',
            'seoType' => 'website',
        ]);
    }
};
?>

<div class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-[#050b08] dark:text-[#e8f2ef]">
    <section class="relative isolate overflow-hidden border-b border-zinc-200 bg-white dark:border-[#1d2a25] dark:bg-[#050b08]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-50 [background-image:linear-gradient(to_right,rgba(116,145,133,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(116,145,133,.08)_1px,transparent_1px)] [background-size:48px_48px]"></div>
            <div class="absolute -right-48 top-2 hidden size-[42rem] rounded-full border border-emerald-500/15 lg:block"></div>
            <div class="absolute -right-16 top-36 hidden size-[27rem] rounded-full border border-emerald-500/30 lg:block"></div>
        </div>
        <div class="relative mx-auto max-w-7xl px-5 pb-14 pt-10 sm:px-8 sm:pb-20 sm:pt-14 lg:px-12">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-12 flex items-center gap-3 text-sm text-zinc-500 dark:text-[#8ea39a]">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a><span aria-hidden="true">/</span><span aria-current="page" class="text-zinc-900 dark:text-[#e8f2ef]">{{ __('Communauté') }}</span>
            </nav>
            <div class="max-w-4xl">
                <p class="inline-flex items-center gap-3 font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400"><span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Communauté') }}</p>
                <h1 class="mt-5 max-w-4xl text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-zinc-950 dark:text-white sm:text-6xl">{{ __('Apprenez, partagez,') }}<br class="hidden sm:block"> <span class="text-emerald-600 dark:text-emerald-400">{{ __('progressez ensemble.') }}</span></h1>
                <p class="mt-6 max-w-3xl text-base leading-8 text-zinc-600 dark:text-[#9aada5] sm:text-lg">{{ __('Partagez vos réalisations, lancez des discussions techniques, demandez de l’entraide et connectez-vous avec les formateurs et apprenants GauDev.') }}</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    @auth
                        <button type="button" wire:click="$toggle('showComposer')" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3.5 font-semibold text-white transition hover:bg-emerald-700">
                            <flux:icon.pencil-square class="size-5" /> {{ __('Publier dans la communauté') }}
                        </button>
                        <a href="{{ route('questions.index') }}" wire:navigate class="inline-flex items-center justify-center gap-2 rounded-xl border border-zinc-200 bg-white px-6 py-3.5 font-semibold text-zinc-800 transition hover:border-emerald-500 dark:border-[#23332c] dark:bg-[#0c1712] dark:text-[#d3e1da]">
                            <flux:icon.chat-bubble-left-right class="size-5" /> {{ __('Ouvrir mes Q&R modules') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-3 rounded-xl bg-emerald-600 px-6 py-4 font-semibold text-white transition hover:bg-emerald-700">{{ __('Se connecter pour participer') }}</a>
                    @endauth
                    <a href="#regles" class="inline-flex items-center justify-center rounded-xl border border-zinc-200 bg-zinc-50 px-6 py-3.5 font-semibold text-zinc-700 transition hover:border-emerald-500 hover:text-emerald-700 dark:border-[#23332c] dark:bg-[#0c1712] dark:text-[#d3e1da] dark:hover:text-emerald-300">{{ __('Règles') }}</a>
                </div>
            </div>
        </div>
    </section>

    <nav aria-label="{{ __('Pages d’aide') }}" class="border-b border-zinc-200 dark:border-[#1d2a25]">
        <div class="mx-auto flex max-w-7xl gap-2 overflow-x-auto px-5 sm:px-8 lg:px-12">
            @foreach ([['help.center', 'Centre d’aide'], ['faq', 'FAQ'], ['support', 'Support'], ['community', 'Communauté']] as [$routeName, $label])
                <a href="{{ route($routeName) }}" wire:navigate @if ($routeName === 'community') aria-current="page" @endif class="shrink-0 border-b-2 px-4 py-4 text-sm font-semibold transition {{ $routeName === 'community' ? 'border-emerald-500 text-zinc-950 dark:text-white' : 'border-transparent text-zinc-500 hover:text-emerald-700 dark:text-[#8ea39a] dark:hover:text-emerald-300' }}">{{ $label }}</a>
            @endforeach
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-8">
                @auth
                    @if ($showComposer)
                        <form wire:submit="createPost" class="rounded-3xl border border-emerald-500/40 bg-white p-6 shadow-sm dark:border-emerald-500/30 dark:bg-[#0b1511]">
                            <div class="flex items-center justify-between gap-3 border-b border-zinc-100 pb-4 dark:border-[#1d2a25]">
                                <h2 class="text-lg font-semibold">{{ __('Nouvelle publication communautaire') }}</h2>
                                <button type="button" wire:click="$set('showComposer', false)" class="text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white">✕</button>
                            </div>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <flux:field>
                                    <flux:label>{{ __('Catégorie') }}</flux:label>
                                    <select wire:model="postCategory" class="min-h-10 w-full rounded-xl border border-zinc-200 bg-white px-3 text-sm dark:border-[#23332c] dark:bg-[#09120e]">
                                        @foreach (\App\Models\CommunityPost::categories() as $catKey => $catLabel)
                                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                        @endforeach
                                    </select>
                                </flux:field>
                                <flux:field>
                                    <flux:label>{{ __('Formation liée (optionnel)') }}</flux:label>
                                    <select wire:model="postFormationId" class="min-h-10 w-full rounded-xl border border-zinc-200 bg-white px-3 text-sm dark:border-[#23332c] dark:bg-[#09120e]">
                                        <option value="">{{ __('Discussion générale') }}</option>
                                        @foreach ($this->formations as $f)
                                            <option value="{{ $f->getKey() }}">{{ $f->title }}</option>
                                        @endforeach
                                    </select>
                                </flux:field>
                            </div>
                            <div class="mt-4 space-y-4">
                                <flux:input wire:model="postTitle" :label="__('Titre')" maxlength="180" required :placeholder="__('Ex : Retour d’expérience sur Livewire 4 et FluxUI…')" />
                                <flux:textarea wire:model="postBody" rows="4" maxlength="5000" required :label="__('Contenu')" :placeholder="__('Partagez vos découvertes, blocages ou ressources…')" />
                                <flux:input wire:model="postTags" :label="__('Tags (séparés par des virgules)')" maxlength="120" placeholder="Laravel, Livewire, Architecture" />
                            </div>
                            <div class="mt-5 flex justify-end gap-2">
                                <flux:button type="button" variant="ghost" wire:click="$set('showComposer', false)">{{ __('Annuler') }}</flux:button>
                                <flux:button type="submit" variant="primary" icon="paper-airplane">{{ __('Publier') }}</flux:button>
                            </div>
                        </form>
                    @endif
                @endauth

                {{-- Fil communautaire interactif --}}
                <section class="rounded-3xl border border-zinc-200 bg-white p-5 sm:p-7 dark:border-[#1d2a25] dark:bg-[#0b1511]" aria-label="{{ __('Fil de discussions de la communauté') }}">
                    <div class="flex flex-col gap-4 border-b border-zinc-100 pb-5 dark:border-[#1d2a25]">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Fil communautaire') }}</p>
                                <h2 class="mt-1 text-2xl font-semibold tracking-tight">{{ __('Discussions, showcases & entraide') }}</h2>
                            </div>
                            <div class="flex items-center gap-2">
                                <select wire:model.live="sort" class="min-h-9 rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-xs font-semibold dark:border-[#23332c] dark:bg-[#09120e]">
                                    <option value="recent">{{ __('Plus récents') }}</option>
                                    <option value="popular">{{ __('Plus appréciés') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap gap-2">
                                <button type="button" wire:click="setCategoryFilter('all')"
                                    class="rounded-full border px-3 py-1 text-xs font-semibold transition {{ $categoryFilter === 'all' ? 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:border-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-zinc-200 text-zinc-600 hover:border-emerald-400 dark:border-[#23332c] dark:text-[#91a69d]' }}">
                                    {{ __('Tout') }} ({{ $totalPostsCount }})
                                </button>
                                @foreach (\App\Models\CommunityPost::categories() as $catKey => $catLabel)
                                    <button type="button" wire:click="setCategoryFilter('{{ $catKey }}')"
                                        class="rounded-full border px-3 py-1 text-xs font-semibold transition {{ $categoryFilter === $catKey ? 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:border-emerald-500 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-zinc-200 text-zinc-600 hover:border-emerald-400 dark:border-[#23332c] dark:text-[#91a69d]' }}">
                                        {{ $catLabel }} ({{ (int) ($categoryCounts[$catKey] ?? 0) }})
                                    </button>
                                @endforeach
                            </div>
                            <flux:input wire:model.live.debounce.250ms="search" icon="magnifying-glass" class="w-full sm:w-64" :placeholder="__('Rechercher un sujet…')" />
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        @forelse ($posts as $post)
                            @php
                                $catLabel = \App\Models\CommunityPost::categories()[$post->category] ?? ucfirst($post->category);
                                $isTrainerAuthor = $post->user?->canAccessTrainerDashboard() ?? false;
                            @endphp
                            <article wire:key="community-post-{{ $post->getKey() }}" class="rounded-2xl border p-5 transition {{ $post->is_pinned ? 'border-emerald-500/40 bg-emerald-50/30 dark:bg-emerald-950/15' : 'border-zinc-200 bg-zinc-50/40 dark:border-[#1d2a25] dark:bg-[#09120e]' }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <x-user-avatar :user="$post->user" size="size-10" />
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="truncate font-semibold text-zinc-950 dark:text-white">{{ $post->user?->name ?? __('Membre') }}</span>
                                                @if ($isTrainerAuthor)
                                                    <flux:badge size="sm" color="emerald">{{ __('Formateur') }}</flux:badge>
                                                @endif
                                                @if (filled($post->user?->professional_title))
                                                    <span class="text-xs text-zinc-500 dark:text-[#8ea39a]">· {{ $post->user->professional_title }}</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-zinc-500 dark:text-[#8ea39a]">
                                                {{ $post->created_at?->diffForHumans() }}
                                                @if ($post->formation)
                                                    · <a href="{{ route('formations.show', $post->formation->slug) }}" wire:navigate class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">{{ $post->formation->title }}</a>
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($post->is_pinned)
                                            <flux:badge size="sm" color="amber" icon="bookmark">{{ __('Épinglé') }}</flux:badge>
                                        @endif
                                        <flux:badge size="sm" color="zinc">{{ $catLabel }}</flux:badge>
                                    </div>
                                </div>

                                <h3 class="mt-4 text-lg font-semibold text-zinc-950 dark:text-white">{{ $post->localized('title') }}</h3>
                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-zinc-700 dark:text-[#c5d5ce]">{{ $post->body }}</p>

                                @if (is_array($post->tags) && $post->tags !== [])
                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach ($post->tags as $tag)
                                            <span class="rounded-full border border-zinc-200 bg-white px-2.5 py-0.5 font-mono text-[11px] text-zinc-600 dark:border-[#23332c] dark:bg-[#0b1511] dark:text-[#91a69d]">#{{ $tag }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200/70 pt-3 dark:border-[#1d2a25]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @auth
                                            <button type="button" wire:click="toggleLike('{{ $post->getKey() }}')"
                                                class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border px-2.5 text-xs font-semibold transition {{ $post->liked_by_current_user ? 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300' : 'border-zinc-200 bg-white text-zinc-700 hover:border-emerald-400 dark:border-[#23332c] dark:bg-[#0b1511] dark:text-[#c5d5ce]' }}">
                                                <flux:icon.heart class="size-3.5 {{ $post->liked_by_current_user ? 'fill-current' : '' }}" />
                                                <span class="tabular-nums">{{ $post->likes_count }}</span>
                                            </button>
                                        @else
                                            <span class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-zinc-200 px-2.5 text-xs text-zinc-500 dark:border-[#23332c]">
                                                <flux:icon.heart class="size-3.5" /> {{ $post->likes_count }}
                                            </span>
                                        @endauth

                                        <button type="button" wire:click="toggleComments('{{ $post->getKey() }}')"
                                            class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 text-xs font-semibold text-zinc-700 hover:border-emerald-400 dark:border-[#23332c] dark:bg-[#0b1511] dark:text-[#c5d5ce]">
                                            <flux:icon.chat-bubble-oval-left-ellipsis class="size-3.5" />
                                            <span>{{ trans_choice(':count commentaire|:count commentaires', (int) $post->approved_comments_count, ['count' => (int) $post->approved_comments_count]) }}</span>
                                        </button>
                                    </div>

                                    @auth
                                        <div class="flex items-center gap-2">
                                            @if (auth()->user()->canAccessTrainerDashboard())
                                                <button type="button" wire:click="togglePin('{{ $post->getKey() }}')" class="text-xs font-medium text-zinc-500 hover:text-emerald-700 dark:hover:text-emerald-300">
                                                    {{ $post->is_pinned ? __('Désépingler') : __('Épingler') }}
                                                </button>
                                            @endif
                                            @if ((string) $post->user_id === (string) auth()->id() || auth()->user()->canAccessTrainerDashboard())
                                                <button type="button" wire:click="deletePost('{{ $post->getKey() }}')" class="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400">
                                                    {{ __('Supprimer') }}
                                                </button>
                                            @endif
                                        </div>
                                    @endauth
                                </div>

                                @if ($expandedPostId === (string) $post->getKey())
                                    <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-[#1d2a25]">
                                        <livewire:comments.comments commentableType="App\Models\CommunityPost" :commentableId="$post->getKey()" :key="'community-comments-'.$post->getKey()" />
                                    </div>
                                @endif
                            </article>
                        @empty
                            <div class="rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-sm text-zinc-600 dark:border-[#31443b] dark:text-[#91a69d]">
                                {{ __('Aucune publication pour le moment. Soyez le premier à lancer une discussion !') }}
                            </div>
                        @endforelse
                    </div>

                    @if ($posts->hasPages())
                        <div class="mt-5">
                            {{ $posts->links() }}
                        </div>
                    @endif
                </section>

                <section class="rounded-3xl border border-zinc-200 bg-white p-6 sm:p-8 dark:border-[#1d2a25] dark:bg-[#0b1511]">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div>
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Espaces de formation') }}</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight">{{ __('Des échanges liés à votre parcours') }}</h2>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Les discussions sont accessibles aux personnes inscrites à la formation concernée et à ses formateurs.') }}</p>
                        </div>
                        <a href="{{ route('formations.index') }}" wire:navigate class="shrink-0 text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Voir les formations →') }}</a>
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        @forelse ($this->formations as $formation)
                            <a wire:key="community-formation-{{ $formation->getKey() }}" href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="group flex items-start gap-4 rounded-2xl border border-zinc-200 p-4 transition hover:border-emerald-500/60 hover:bg-emerald-50/40 dark:border-[#23332c] dark:hover:border-emerald-500/40 dark:hover:bg-emerald-950/20">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-50 font-mono text-lg text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">↗</span>
                                <span class="min-w-0"><span class="block font-semibold text-zinc-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $formation->localized('title') }}</span><span class="mt-1 block text-sm text-zinc-600 dark:text-[#91a69d]">{{ $formation->delivery_mode_label }}{{ filled($formation->localized('subtitle')) ? ' · '.$formation->localized('subtitle') : '' }}</span></span>
                            </a>
                        @empty
                            <div class="rounded-2xl border border-dashed border-zinc-300 p-5 text-sm text-zinc-600 dark:border-[#31443b] dark:text-[#91a69d] sm:col-span-2">{{ __('Aucune formation publiée pour le moment. Revenez bientôt découvrir les prochains espaces d’échange.') }}</div>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="space-y-5">
                @if ($this->featuredMembers->isNotEmpty())
                    <section class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-[#1d2a25] dark:bg-[#0b1511]">
                        <h2 class="text-lg font-semibold">{{ __('Membres en vedette') }}</h2>
                        <ul class="mt-4 space-y-3">
                            @foreach ($this->featuredMembers as $member)
                                <li wire:key="community-member-{{ $member->getKey() }}">
                                    <a href="{{ route('learners.show', $member) }}" wire:navigate class="flex items-center gap-3 rounded-xl p-2 transition hover:bg-emerald-50/60 dark:hover:bg-emerald-950/20">
                                        <x-user-avatar :user="$member" size="size-9" />
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $member->name }}</p>
                                            <p class="truncate text-xs text-zinc-500 dark:text-[#91a69d]">{{ filled($member->professional_title) ? $member->professional_title : __('Membre GauDev') }}</p>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section id="regles" class="scroll-mt-24 rounded-3xl border border-zinc-200 bg-white p-6 dark:border-[#1d2a25] dark:bg-[#0b1511]">
                    <h2 class="text-xl font-semibold">{{ __('Règles de la communauté') }}</h2>
                    <ol class="mt-5 space-y-5">
                        @foreach ([['Cherchez avant de poster', 'Une question similaire a peut-être déjà une réponse.'], ['Donnez du contexte', 'Précisez le module, votre code et ce que vous avez essayé.'], ['Restez bienveillant', 'Chacun apprend à son rythme.'], ['Protégez vos données', 'Ne partagez jamais de mots de passe ni de clés.']] as [$title, $description])
                            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full border border-emerald-700/30 bg-emerald-50 font-mono text-sm font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-950/50 dark:text-emerald-300">{{ $loop->iteration }}</span><div><h3 class="font-semibold">{{ $title }}</h3><p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ $description }}</p></div></li>
                        @endforeach
                    </ol>
                </section>

                <section class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-[#1d2a25] dark:bg-[#0b1511]">
                    <span class="grid size-11 place-items-center rounded-xl bg-emerald-50 text-xl text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">?</span>
                    <h2 class="mt-4 text-lg font-semibold">Besoin d’une réponse officielle&nbsp;?</h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Pour un souci de compte, d’accès ou de paiement, écrivez au support.') }}</p>
                    <a href="{{ route('support') }}" wire:navigate class="mt-4 inline-flex font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Contacter le support →') }}</a>
                </section>

                <a href="{{ route('learners.index') }}" wire:navigate class="block rounded-3xl border border-zinc-200 bg-white p-6 transition hover:border-emerald-500/50 dark:border-[#1d2a25] dark:bg-[#0b1511] dark:hover:border-emerald-500/40">
                    <h2 class="font-semibold">{{ __('Découvrir les apprenants') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Parcourez les profils que les membres ont choisi de rendre publics.') }}</p>
                    <span class="mt-4 inline-flex font-semibold text-emerald-700 dark:text-emerald-400">{{ __('Voir les profils →') }}</span>
                </a>
            </aside>
        </div>
    </main>
</div>
