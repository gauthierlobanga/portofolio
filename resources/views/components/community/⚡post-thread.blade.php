<?php

use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\CommunityPost;
use App\Models\User;
use App\Notifications\CommunityMemberMentioned;
use App\Notifications\ContentReportSubmitted;
use App\Services\CommunityMentionResolver;
use App\Services\WebRiskUrlReputation;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public string $postId;

    public bool $showReplyComposer = false;

    public string $newReply = '';

    public ?string $replyingToId = null;

    public string $nestedReply = '';

    public ?string $reportingReplyId = null;

    public bool $showReportModal = false;

    public string $reportReason = 'spam';

    public string $reportDetails = '';

    public function mount(string $postId): void
    {
        $this->postId = $postId;
    }

    public function addReply(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        $post = CommunityPost::query()->findOrFail($this->postId);

        if ($post->is_locked && ! $user->canAccessTrainerDashboard()) {
            $this->addError('newReply', __('Cette discussion est verrouillée par la modération.'));

            return;
        }

        $rateKey = 'community-reply:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('newReply', __('Veuillez patienter :minutes minute(s) avant de répondre à nouveau.', ['minutes' => max(1, (int) ceil($seconds / 60))]));

            return;
        }

        $validated = $this->validate([
            'newReply' => ['required', 'string', 'min:2', 'max:5000'],
        ], [], [
            'newReply' => __('réponse'),
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['newReply' => $validated['newReply']]);

        RateLimiter::hit($rateKey, 3600);

        DB::transaction(function () use ($post, $user, $validated): void {
            $comment = $post->addComment($user, trim($validated['newReply']));
            $comment->approve();
            $post->update([
                'comments_count' => $post->approvedComments()->count(),
            ]);

            $this->notifyMentionedUsers($comment, $post, $user);
        });

        $this->reset('newReply');
        $this->showReplyComposer = false;
        $this->dispatch('community-post-updated', postId: $this->postId);
        Flux::toast(text: __('Votre réponse est visible dans la discussion.'), heading: __('Réponse publiée'), variant: 'success');
    }

    public function startReplying(string $commentId): void
    {
        $this->replyingToId = $this->replyingToId === $commentId ? null : $commentId;
        $this->reset('nestedReply');
        $this->resetValidation('nestedReply');
    }

    public function addNestedReply(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);
        abort_if($this->replyingToId === null, 404);

        $post = CommunityPost::query()->findOrFail($this->postId);

        if ($post->is_locked && ! $user->canAccessTrainerDashboard()) {
            $this->addError('nestedReply', __('Cette discussion est verrouillée par la modération.'));

            return;
        }

        $parent = Comment::query()
            ->where('commentable_type', CommunityPost::class)
            ->where('commentable_id', $post->getKey())
            ->whereNull('parent_id')
            ->where('status', Comment::STATUS_APPROVED)
            ->findOrFail($this->replyingToId);

        $validated = $this->validate([
            'nestedReply' => ['required', 'string', 'min:2', 'max:5000'],
        ], [], [
            'nestedReply' => __('réponse'),
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['nestedReply' => $validated['nestedReply']]);

        DB::transaction(function () use ($post, $user, $parent, $validated): void {
            $reply = $post->addComment($user, trim($validated['nestedReply']), $parent);
            $reply->approve();

            $this->notifyMentionedUsers($reply, $post, $user);
        });

        $this->reset('replyingToId', 'nestedReply');
        Flux::toast(text: __('Votre sous-réponse a été ajoutée au fil.'), heading: __('Réponse ajoutée'), variant: 'success');
    }

    protected function notifyMentionedUsers(Comment $comment, CommunityPost $post, User $author): void
    {
        $recipients = $comment->mentionedUsers()
            ->where('users.id', '!=', $author->getKey())
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new CommunityMemberMentioned($post, $author, 'reply'));
        }
    }

    public function toggleReplyLike(string $commentId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $comment = Comment::query()
            ->where('commentable_type', CommunityPost::class)
            ->where('commentable_id', $this->postId)
            ->where('status', Comment::STATUS_APPROVED)
            ->findOrFail($commentId);

        $comment->toggleLike($user);
    }

    public function toggleSolution(string $commentId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $post = CommunityPost::query()->findOrFail($this->postId);
        $canManage = (string) $post->user_id === (string) $user->getKey() || $user->canAccessTrainerDashboard();
        abort_unless($canManage, 403);

        $comment = Comment::query()
            ->where('commentable_type', CommunityPost::class)
            ->where('commentable_id', $post->getKey())
            ->whereNull('parent_id')
            ->where('status', Comment::STATUS_APPROVED)
            ->findOrFail($commentId);

        $isCurrentlySolution = (string) $post->solution_comment_id === (string) $comment->getKey();

        $post->update([
            'is_solved' => ! $isCurrentlySolution,
            'solution_comment_id' => $isCurrentlySolution ? null : $comment->getKey(),
        ]);

        $this->dispatch('community-post-updated', postId: $this->postId);

        Flux::toast(
            heading: $isCurrentlySolution ? __('Solution retirée') : __('Solution validée'),
            text: $isCurrentlySolution ? __('Le sujet est repassé en attente de résolution.') : __('Cette réponse est maintenant mise en avant comme solution.'),
            variant: 'success',
        );
    }

    public function deleteReply(string $commentId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $post = CommunityPost::query()->findOrFail($this->postId);
        $comment = Comment::query()
            ->where('commentable_type', CommunityPost::class)
            ->where('commentable_id', $post->getKey())
            ->findOrFail($commentId);

        $isOwner = (string) $comment->user_id === (string) $user->getKey();
        abort_unless($isOwner || $user->canAccessTrainerDashboard(), 403);

        DB::transaction(function () use ($post, $comment): void {
            if ((string) $post->solution_comment_id === (string) $comment->getKey()) {
                $post->update([
                    'is_solved' => false,
                    'solution_comment_id' => null,
                ]);
            }

            $comment->delete();

            $post->update([
                'comments_count' => $post->approvedComments()->count(),
            ]);
        });

        $this->dispatch('community-post-updated', postId: $this->postId);
        Flux::toast(text: __('La réponse a été supprimée définitivement.'), heading: __('Réponse supprimée'), variant: 'success');
    }

    public function openReportReply(string $commentId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $this->reportingReplyId = $commentId;
        $this->reportReason = 'spam';
        $this->reportDetails = '';
        $this->showReportModal = true;
        $this->resetValidation(['reportReason', 'reportDetails']);
    }

    public function cancelReportReply(): void
    {
        $this->showReportModal = false;
        $this->reportingReplyId = null;
        $this->reportDetails = '';
    }

    public function submitReportReply(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);
        abort_if($this->reportingReplyId === null, 404);

        $validated = $this->validate([
            'reportReason' => ['required', Rule::in(['spam', 'inappropriate', 'harassment', 'personal_data', 'other'])],
            'reportDetails' => ['nullable', 'string', 'max:500'],
        ]);

        $comment = Comment::query()
            ->where('commentable_type', CommunityPost::class)
            ->where('commentable_id', $this->postId)
            ->where('status', Comment::STATUS_APPROVED)
            ->findOrFail($this->reportingReplyId);

        $alreadyReported = CommentReport::query()
            ->where('comment_id', $comment->getKey())
            ->where('user_id', $user->getKey())
            ->exists();

        if ($alreadyReported) {
            $this->cancelReportReply();
            Flux::toast(text: __('Vous avez déjà signalé cette réponse.'), heading: __('Signalement déjà enregistré'), variant: 'warning');

            return;
        }

        $report = $comment->report($user, $validated['reportReason'], filled($validated['reportDetails']) ? trim($validated['reportDetails']) : null);

        $moderators = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['admin', 'super-admin', 'formateur']))
            ->get();

        if ($moderators->isNotEmpty()) {
            Notification::send($moderators, new ContentReportSubmitted($report));
        }

        $this->cancelReportReply();
        Flux::toast(heading: __('Signalement envoyé'), text: __('Notre équipe de modération va examiner cette réponse.'), variant: 'success');
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $post = CommunityPost::query()->findOrFail($this->postId);
        $currentUser = Auth::user();
        $canMarkSolution = $currentUser instanceof User
            && ((string) $post->user_id === (string) $currentUser->getKey() || $currentUser->canAccessTrainerDashboard());

        $replies = Comment::query()
            ->where('commentable_type', CommunityPost::class)
            ->where('commentable_id', $post->getKey())
            ->whereNull('parent_id')
            ->approved()
            ->with([
                'user.media',
                'mentionedUsers',
                'approvedReplies' => fn ($query) => $query->with(['user.media', 'mentionedUsers', 'likes'])->orderBy('created_at'),
                'likes',
            ])
            ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$post->solution_comment_id ?? ''])
            ->orderByDesc('likes_count')
            ->orderBy('created_at')
            ->get();

        return [
            'post' => $post,
            'replies' => $replies,
            'canMarkSolution' => $canMarkSolution,
            'mentionResolver' => app(CommunityMentionResolver::class),
        ];
    }
}; ?>

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">
            <flux:icon.chat-bubble-left-right class="size-3.5" aria-hidden="true" />
            <span>{{ trans_choice(':count réponse|:count réponses', $replies->count(), ['count' => $replies->count()]) }}</span>
        </p>

        @if ($post->is_locked)
            <span class="inline-flex items-center gap-1 rounded-xs border border-amber-500/25 bg-amber-500/10 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-400/25 dark:text-amber-300">
                <flux:icon.lock-closed class="size-3" aria-hidden="true" />
                {{ __('Discussion verrouillée') }}
            </span>
        @endif
    </div>

    @if ($replies->isNotEmpty())
        <ul class="space-y-3">
            @foreach ($replies as $reply)
                @php
                    $isSolution = (string) $post->solution_comment_id === (string) $reply->getKey();
                    $isReplyAuthor = auth()->check() && (string) auth()->id() === (string) $reply->user_id;
                    $isTrainerReply = $reply->user?->canAccessTrainerDashboard() ?? false;
                    $likedByMe = auth()->check() && $reply->likes->contains(fn ($l): bool => (string) $l->user_id === (string) auth()->id() && $l->type === 'like');
                @endphp
                <li wire:key="thread-reply-{{ $reply->getKey() }}"
                    class="rounded-sm border p-4 transition-colors {{ $isSolution ? 'border-emerald-600/35 bg-emerald-500/[0.06] dark:border-emerald-400/35 dark:bg-emerald-500/[0.08]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#08120e]' }}">
                    @if ($isSolution)
                        <div class="mb-2.5 inline-flex items-center gap-1.5 rounded-xs bg-emerald-600 px-2 py-0.5 text-[11px] font-semibold text-white dark:bg-emerald-500 dark:text-[#05120d]">
                            <flux:icon.check-badge class="size-3.5" aria-hidden="true" />
                            {{ __('Solution validée') }}
                        </div>
                    @endif

                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-user-avatar :user="$reply->user" size="size-8" shape="rounded-xs" />
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($reply->user && $reply->user->public_learning_profile)
                                        <a href="{{ route('learners.show', $reply->user) }}" wire:navigate
                                            class="truncate text-xs font-semibold text-[#0b1f1a] hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                            {{ $reply->user->name }}
                                        </a>
                                    @else
                                        <span class="truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">
                                            {{ $reply->user?->name ?? __('Membre') }}
                                        </span>
                                    @endif

                                    @if ($isTrainerReply)
                                        <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                            {{ __('Formateur') }}
                                        </span>
                                    @endif

                                    @if ((string) $post->user_id === (string) $reply->user_id)
                                        <span class="rounded-xs border border-emerald-950/[0.1] bg-white px-1.5 py-0.5 text-[10px] font-medium text-[#4f6d63] dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
                                            {{ __('Auteur') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                    {{ $reply->created_at?->diffForHumans() }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($canMarkSolution)
                                <button type="button" wire:click="toggleSolution('{{ $reply->getKey() }}')"
                                    class="inline-flex items-center gap-1 rounded-xs border px-2 py-1 text-[11px] font-semibold transition-colors {{ $isSolution ? 'border-emerald-600/35 bg-white text-emerald-800 hover:bg-rose-50 hover:text-rose-700 dark:border-emerald-400/35 dark:bg-[#0c1815] dark:text-emerald-300' : 'border-emerald-950/[0.1] bg-white text-[#345448] hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:text-emerald-300' }}">
                                    <flux:icon.check-circle class="size-3.5" aria-hidden="true" />
                                    {{ $isSolution ? __('Retirer solution') : __('Marquer solution') }}
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="mt-2.5 text-sm leading-relaxed text-[#173d31] dark:text-[#d5e7df]">
                        {!! $mentionResolver->renderHtml($reply->content, $reply->mentionedUsers) !!}
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 pt-2 text-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            @auth
                                <button type="button" wire:click="toggleReplyLike('{{ $reply->getKey() }}')"
                                    class="inline-flex items-center gap-1 rounded-xs border px-2 py-1 text-[11px] font-semibold transition-colors {{ $likedByMe ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-white text-[#4f6d63] hover:border-emerald-600/30 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9]' }}">
                                    <flux:icon.hand-thumb-up class="size-3.5" aria-hidden="true" />
                                    <span>{{ __('Utile') }}</span>
                                    @if ($reply->likes_count > 0)
                                        <span class="tabular-nums">({{ $reply->likes_count }})</span>
                                    @endif
                                </button>

                                @if (! $post->is_locked || auth()->user()->canAccessTrainerDashboard())
                                    <button type="button" wire:click="startReplying('{{ $reply->getKey() }}')"
                                        class="inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-1 text-[11px] font-medium text-[#4f6d63] transition-colors hover:border-emerald-600/30 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
                                        <flux:icon.chat-bubble-left class="size-3.5" aria-hidden="true" />
                                        {{ __('Répondre') }}
                                    </button>
                                @endif
                            @else
                                @if ($reply->likes_count > 0)
                                    <span class="inline-flex items-center gap-1 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                        <flux:icon.hand-thumb-up class="size-3.5" aria-hidden="true" />
                                        {{ $reply->likes_count }}
                                    </span>
                                @endif
                            @endauth
                        </div>

                        @auth
                            <div class="flex items-center gap-2.5 text-[11px]">
                                @if (! $isReplyAuthor)
                                    <button type="button" wire:click="openReportReply('{{ $reply->getKey() }}')"
                                        class="inline-flex items-center gap-1 text-[#5c7d71] transition-colors hover:text-amber-700 dark:text-[#8ea99e] dark:hover:text-amber-300">
                                        <flux:icon.flag class="size-3" aria-hidden="true" />
                                        {{ __('Signaler') }}
                                    </button>
                                @endif
                                @if ($isReplyAuthor || auth()->user()->canAccessTrainerDashboard())
                                    <button type="button" x-data
                                        @click="$dispatch('gaudev-confirm', {
                                            componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                            method: 'deleteReply',
                                            params: [@js((string) $reply->getKey())],
                                            kicker: @js(__('Modération du fil')),
                                            title: @js(__('Supprimer cette réponse ?')),
                                            message: @js(__('Cette action est définitive. Si cette réponse était marquée comme solution, le sujet repassera en attente de résolution.')),
                                            confirmLabel: @js(__('Supprimer')),
                                            cancelLabel: @js(__('Annuler')),
                                            variant: 'danger'
                                        })"
                                        class="inline-flex items-center gap-1 text-rose-600 transition-colors hover:underline dark:text-rose-400">
                                        <flux:icon.trash class="size-3" aria-hidden="true" />
                                        {{ __('Supprimer') }}
                                    </button>
                                @endif
                            </div>
                        @endauth
                    </div>

                    @if ($replyingToId === (string) $reply->getKey())
                        <form wire:submit="addNestedReply"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="mt-3 space-y-2 border-t border-emerald-950/[0.08] pt-3 dark:border-white/[0.08]">
                            <x-community.composer-textarea
                                wire:model="nestedReply"
                                rows="2"
                                maxlength="5000"
                                :placeholder="__('Écrire une sous-réponse… (tapez @ pour mentionner)')"
                            />
                            <div class="flex justify-end gap-2">
                                <flux:button type="button" size="xs" variant="ghost" wire:click="startReplying('{{ $reply->getKey() }}')">
                                    {{ __('Annuler') }}
                                </flux:button>
                                <flux:button type="submit" size="xs" variant="primary" wire:loading.attr="disabled" wire:target="addNestedReply">
                                    {{ __('Répondre') }}
                                </flux:button>
                            </div>
                        </form>
                    @endif

                    @if ($reply->approvedReplies->isNotEmpty())
                        <ul class="mt-3 space-y-2 border-l-2 border-emerald-600/25 pl-3.5 dark:border-emerald-400/25">
                            @foreach ($reply->approvedReplies as $nested)
                                @php
                                    $isNestedOwner = auth()->check() && (string) auth()->id() === (string) $nested->user_id;
                                @endphp
                                <li wire:key="thread-nested-{{ $nested->getKey() }}"
                                    class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#0c1815]">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <x-user-avatar :user="$nested->user" size="size-6" shape="rounded-xs" />
                                            <span class="text-xs font-semibold text-[#0b1f1a] dark:text-white">
                                                {{ $nested->user?->name ?? __('Membre') }}
                                            </span>
                                            <span class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                                · {{ $nested->created_at?->diffForHumans() }}
                                            </span>
                                        </div>
                                        @if ($isNestedOwner || (auth()->check() && auth()->user()->canAccessTrainerDashboard()))
                                            <button type="button" x-data
                                                @click="$dispatch('gaudev-confirm', {
                                                    componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                    method: 'deleteReply',
                                                    params: [@js((string) $nested->getKey())],
                                                    kicker: @js(__('Modération du fil')),
                                                    title: @js(__('Supprimer cette réponse ?')),
                                                    message: @js(__('Cette action supprimera définitivement cette sous-réponse.')),
                                                    confirmLabel: @js(__('Supprimer')),
                                                    cancelLabel: @js(__('Annuler')),
                                                    variant: 'danger'
                                                })"
                                                class="text-[11px] text-rose-600 hover:underline dark:text-rose-400">
                                                {{ __('Supprimer') }}
                                            </button>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 text-xs leading-relaxed text-[#345448] dark:text-[#b8cdc4]">
                                        {!! $mentionResolver->renderHtml($nested->content, $nested->mentionedUsers) !!}
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="rounded-sm border border-dashed border-emerald-950/[0.12] bg-[#f8fbf9] px-4 py-5 text-center text-xs text-[#4f6d63] dark:border-white/[0.12] dark:bg-[#08120e] dark:text-[#9cb2a9]">
            {{ __('Aucune réponse pour le moment. Lancez l’échange ci-dessous !') }}
        </p>
    @endif

    @auth
        @if (! $post->is_locked || auth()->user()->canAccessTrainerDashboard())
            <div x-data="{ open: @entangle('showReplyComposer').live }" class="space-y-3">
                <div x-show="!open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100">
                    <button type="button" @click="open = true"
                        class="flex w-full items-center justify-between gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-2.5 text-left text-xs font-medium text-[#4f6d63] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <span class="flex items-center gap-2">
                            <flux:icon.pencil-square class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                            <span>{{ __('Ajouter une réponse, un émoji ou mentionner un membre (@)…') }}</span>
                        </span>
                        <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                            {{ __('Répondre') }}
                        </span>
                    </button>
                </div>

                <form wire:submit="addReply" x-show="open" x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-1.5 scale-[0.99]"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 -translate-y-1.5 scale-[0.99]"
                    class="rounded-sm border border-emerald-600/25 bg-[#f8fbf9] p-4 dark:border-emerald-400/25 dark:bg-[#08120e]">
                    <div class="mb-2.5 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-[#173d31] dark:text-[#d5e7df]">
                            {{ __('Nouvelle réponse') }}
                        </span>
                        <button type="button" @click="open = false"
                            class="inline-flex items-center gap-1 rounded-xs px-1.5 py-0.5 text-[11px] text-[#5c7d71] transition-colors hover:text-[#0b1f1a] dark:text-[#8ea99e] dark:hover:text-white">
                            <flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                            {{ __('Fermer') }}
                        </button>
                    </div>

                    <x-community.composer-textarea
                        wire:model="newReply"
                        rows="3"
                        maxlength="5000"
                        :placeholder="__('Partagez une piste, un émoji ou tapez @ pour mentionner un membre…')"
                        :hint="__('Tapez @ pour suggérer un membre')"
                    />

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                            {{ __('Fermeture automatique après publication') }}
                        </span>
                        <div class="flex items-center gap-2">
                            <flux:button type="button" size="sm" variant="ghost" @click="open = false" class="rounded-xs!">
                                {{ __('Annuler') }}
                            </flux:button>
                            <flux:button type="submit" size="sm" variant="primary" icon="paper-airplane"
                                wire:loading.attr="disabled" wire:target="addReply" class="rounded-xs!">
                                {{ __('Publier la réponse') }}
                            </flux:button>
                        </div>
                    </div>
                </form>
            </div>
        @else
            <div class="flex items-center gap-2 rounded-sm border border-amber-500/25 bg-amber-500/[0.06] px-4 py-3 text-xs text-amber-800 dark:border-amber-400/25 dark:text-amber-300">
                <flux:icon.lock-closed class="size-4 shrink-0" aria-hidden="true" />
                <span>{{ __('Cette discussion est verrouillée : aucune nouvelle réponse ne peut être ajoutée.') }}</span>
            </div>
        @endif
    @else
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 text-xs dark:border-white/[0.08] dark:bg-[#08120e]">
            <span class="text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Connectez-vous pour participer à cette discussion.') }}</span>
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                {{ __('Se connecter →') }}
            </a>
        </div>
    @endauth

    <flux:modal wire:model="showReportModal" class="max-w-md rounded-sm!"
        x-on:close="$wire.cancelReportReply()">
        <form wire:submit="submitReportReply" class="space-y-4">
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                    <flux:icon.flag class="size-4" aria-hidden="true" />
                </span>
                <div>
                    <flux:heading size="md">{{ __('Signaler cette réponse') }}</flux:heading>
                    <flux:text class="mt-0.5 text-xs">{{ __('Aidez-nous à maintenir des échanges constructifs et sûrs.') }}</flux:text>
                </div>
            </div>

            <x-listbox-select
                wire:model="reportReason"
                :value="$reportReason"
                :label="__('Motif du signalement')"
                :options="[
                    'spam' => __('Spam ou publicité'),
                    'inappropriate' => __('Contenu inapproprié'),
                    'harassment' => __('Harcèlement ou manque de respect'),
                    'personal_data' => __('Exposition de données personnelles'),
                    'other' => __('Autre motif'),
                ]"
            />

            <flux:field>
                <flux:label>{{ __('Précisions (optionnel)') }}</flux:label>
                <flux:textarea wire:model="reportDetails" rows="3" maxlength="500"
                    :placeholder="__('Expliquez brièvement pourquoi ce message devrait être vérifié…')" />
                <flux:error name="reportDetails" />
            </flux:field>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button type="button" variant="ghost" wire:click="cancelReportReply" class="rounded-xs!">
                    {{ __('Annuler') }}
                </flux:button>
                <flux:button type="submit" variant="primary" class="rounded-xs!">
                    {{ __('Envoyer le signalement') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
