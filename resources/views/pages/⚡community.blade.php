<?php

use App\Models\CommentReport;
use App\Models\CommunityModerationRule;
use App\Models\CommunityPost;
use App\Models\CommunityPostPollVote;
use App\Models\CommunityPostReaction;
use App\Models\Formation;
use App\Models\User;
use App\Notifications\CommunityMemberMentioned;
use App\Notifications\CommunityPostPublished;
use App\Notifications\ContentReportSubmitted;
use App\Services\CommunityMentionResolver;
use App\Support\SearchTerm;
use App\Services\WebRiskUrlReputation;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Communauté')] #[Layout('layouts::main')] class extends Component
{
    use WithPagination;

    #[Url(as: 'categorie', except: 'all')]
    public string $categoryFilter = 'all';

    #[Url(as: 'statut', except: 'all')]
    public string $statusFilter = 'all';

    #[Url(as: 'tag', except: '')]
    public string $tagFilter = '';

    #[Url(as: 'tri', except: 'recent')]
    public string $sort = 'recent';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'sujet')]
    public ?string $expandedPostId = null;

    public bool $showComposer = false;

    public ?string $editingPostId = null;

    public string $postCategory = CommunityPost::CATEGORY_DISCUSSION;

    public string $postTitle = '';

    public string $postBody = '';

    public string $postFormationId = '';

    public string $postTags = '';

    public string $postResourceUrl = '';

    public bool $includePoll = false;

    public string $pollQuestion = '';

    /** @var array<int, string> */
    public array $pollOptions = ['', ''];

    /** @var array<int, string> */
    public array $taggedMemberIds = [];

    public bool $mentionAllMembers = false;

    public bool $showPostReportModal = false;

    public ?string $reportingPostId = null;

    public string $postReportReason = 'spam';

    public string $postReportDetails = '';

    public function mount(): void
    {
        $this->search = SearchTerm::normalize($this->search);

        if (filled($this->expandedPostId)) {
            $post = $this->publicCommunityPosts()->find($this->expandedPostId);

            if ($post !== null) {
                $this->recordPostView($post);
            } else {
                $this->expandedPostId = null;
            }
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    #[On('community-post-updated')]
    public function handlePostUpdated(): void
    {
        unset($this->communityMetrics, $this->topContributors);
    }

    public function setCategoryFilter(string $category): void
    {
        $valid = array_merge(['all'], array_keys(CommunityPost::categories()));
        $this->categoryFilter = in_array($category, $valid, true) ? $category : 'all';
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        $valid = Auth::check() ? ['all', 'unsolved', 'unanswered', 'solved', 'saved'] : ['all', 'unsolved', 'unanswered', 'solved'];
        $this->statusFilter = in_array($status, $valid, true) ? $status : 'all';
        $this->resetPage();
    }

    public function setTagFilter(string $tag): void
    {
        $clean = trim($tag);
        $this->tagFilter = $this->tagFilter === $clean ? '' : $clean;
        $this->resetPage();
    }

    public function setSort(string $sort): void
    {
        $this->sort = in_array($sort, ['recent', 'popular', 'discussed', 'unanswered'], true) ? $sort : 'recent';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->categoryFilter = 'all';
        $this->statusFilter = 'all';
        $this->tagFilter = '';
        $this->sort = 'recent';
        $this->search = '';
        $this->resetPage();
    }

    public function openComposer(): void
    {
        $this->resetComposerFields();
        $this->showComposer = true;
    }

    public function startEditing(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $post = $this->publicCommunityPosts()->findOrFail($postId);
        $isOwner = (string) $post->user_id === (string) $user->getKey();
        abort_unless($isOwner || $user->canAccessTrainerDashboard(), 403);

        $this->editingPostId = (string) $post->getKey();
        $this->postCategory = (string) $post->category;
        $this->postTitle = (string) $post->title;
        $this->postBody = (string) $post->body;
        $this->postFormationId = (string) ($post->formation_id ?? '');
        $this->postTags = is_array($post->tags) ? implode(', ', $post->tags) : '';
        $this->postResourceUrl = (string) ($post->resource_url ?? '');
        $this->includePoll = $post->hasPoll();
        $this->pollQuestion = (string) ($post->poll_question ?? '');
        $this->pollOptions = is_array($post->poll_options) && count($post->poll_options) >= 2
            ? array_values(array_map('strval', $post->poll_options))
            : ['', ''];
        $this->taggedMemberIds = $post->mentionedUsers()->pluck('users.id')->map(fn ($id): string => (string) $id)->all();
        $this->mentionAllMembers = $this->containsAllMention($post->body);

        $this->resetValidation();
        $this->showComposer = true;
    }

    public function addTaggedMember(string $userId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        if ($userId === 'all') {
            $this->mentionAllMembers = true;

            return;
        }

        if (! in_array($userId, $this->taggedMemberIds, true) && User::query()->whereKey($userId)->where('is_active', true)->whereNotNull('email_verified_at')->exists()) {
            $this->taggedMemberIds[] = $userId;
        }
    }

    public function removeTaggedMember(string $userId): void
    {
        if ($userId === 'all') {
            $this->mentionAllMembers = false;
            $this->postBody = (string) preg_replace('/(^|\\s)@all(?=$|\\s|[.,;:!?])/iu', '$1', $this->postBody);

            return;
        }

        $member = User::query()->find($userId);
        if ($member instanceof User) {
            $mentionPattern = '/(^|\\s)@'.preg_quote($member->name, '/').'(?=$|\\s|[.,;:!?])/iu';
            $this->postBody = (string) preg_replace($mentionPattern, '$1', $this->postBody);
        }

        $this->taggedMemberIds = array_values(array_filter(
            $this->taggedMemberIds,
            fn (string $id): bool => $id !== $userId,
        ));
    }

    #[Computed]
    public function taggedMembers(): Collection
    {
        if ($this->taggedMemberIds === []) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $this->taggedMemberIds)
            ->where('is_active', true)
            ->get(['id', 'name', 'professional_title']);
    }

    public function cancelComposer(): void
    {
        $this->showComposer = false;
        $this->resetComposerFields();
        $this->resetValidation();
    }

    public function addPollOption(): void
    {
        if (count($this->pollOptions) < 4) {
            $this->pollOptions[] = '';
        }
    }

    public function removePollOption(int $index): void
    {
        if (count($this->pollOptions) <= 2) {
            return;
        }

        unset($this->pollOptions[$index]);
        $this->pollOptions = array_values($this->pollOptions);
    }

    public function toggleComments(string $postId): void
    {
        if ($this->expandedPostId === $postId) {
            $this->expandedPostId = null;

            return;
        }

        $post = $this->publicCommunityPosts()->findOrFail($postId);
        $this->recordPostView($post);
        $this->expandedPostId = (string) $post->getKey();
    }

    public function createPost(): void
    {
        $this->savePost();
    }

    public function savePost(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        if ($this->editingPostId === null) {
            $rateKey = 'community-post:'.$user->getKey();
            if (RateLimiter::tooManyAttempts($rateKey, 6)) {
                $seconds = RateLimiter::availableIn($rateKey);
                $this->addError('postTitle', __('Veuillez patienter :minutes minute(s) avant de publier à nouveau.', ['minutes' => max(1, (int) ceil($seconds / 60))]));

                return;
            }
        }

        $rules = [
            'postCategory' => ['required', Rule::in(array_keys(CommunityPost::categories()))],
            'postTitle' => ['required', 'string', 'min:4', 'max:180'],
            'postBody' => ['required', 'string', 'min:10', 'max:5000'],
            'postFormationId' => ['nullable', 'uuid', 'exists:formations,id'],
            'postTags' => ['nullable', 'string', 'max:120'],
            'postResourceUrl' => [
                'nullable',
                'url',
                'max:500',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    $scheme = strtolower((string) parse_url((string) $value, PHP_URL_SCHEME));

                    if (! in_array($scheme, ['http', 'https'], true)) {
                        $fail(__('Le lien doit utiliser une adresse HTTP ou HTTPS.'));
                    }
                },
            ],
        ];

        if ($this->includePoll) {
            $rules['pollQuestion'] = ['required', 'string', 'min:5', 'max:180'];
            $rules['pollOptions'] = ['required', 'array', 'min:2', 'max:4'];
            $rules['pollOptions.*'] = ['required', 'string', 'min:1', 'max:80'];
        }

        $validated = $this->validate($rules, [], [
            'postTitle' => __('titre'),
            'postBody' => __('message'),
            'postCategory' => __('catégorie'),
            'postResourceUrl' => __('lien ressource'),
            'pollQuestion' => __('question du sondage'),
            'pollOptions.*' => __('option du sondage'),
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'postTitle' => $validated['postTitle'],
            'postBody' => $validated['postBody'],
            'postResourceUrl' => $validated['postResourceUrl'] ?? null,
        ]);

        $tags = collect(preg_split('/[,;]+/', (string) ($validated['postTags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $tag): string => Str::limit(trim($tag), 24, ''))
            ->filter()
            ->unique()
            ->take(5)
            ->values()
            ->all();

        $pollOptions = $this->includePoll
            ? collect($validated['pollOptions'] ?? [])
                ->map(fn (string $opt): string => Str::squish($opt))
                ->filter()
                ->values()
                ->take(4)
                ->all()
            : null;

        $payload = [
            'formation_id' => filled($validated['postFormationId']) ? $validated['postFormationId'] : null,
            'category' => $validated['postCategory'],
            'title' => Str::squish($validated['postTitle']),
            'body' => trim($validated['postBody']),
            'tags' => $tags !== [] ? $tags : null,
            'resource_url' => filled($validated['postResourceUrl']) ? trim($validated['postResourceUrl']) : null,
            'poll_question' => $this->includePoll ? Str::squish($validated['pollQuestion']) : null,
            'poll_options' => $this->includePoll && is_array($pollOptions) && count($pollOptions) >= 2 ? $pollOptions : null,
        ];

        if ($this->editingPostId !== null) {
            $post = $this->publicCommunityPosts()->findOrFail($this->editingPostId);
            $isOwner = (string) $post->user_id === (string) $user->getKey();
            abort_unless($isOwner || $user->canAccessTrainerDashboard(), 403);

            $previousBody = (string) $post->body;
            $previouslyMentionedAll = $this->containsAllMention($previousBody);
            $mentionsAll = $this->containsAllMention($payload['body']);
            $newAllMention = $mentionsAll && ! $previouslyMentionedAll;

            if ($newAllMention && RateLimiter::tooManyAttempts('community-mention-all:'.$user->getKey(), 1)) {
                $this->addError('postBody', __('Vous pouvez mentionner toute la communauté une fois toutes les 15 minutes.'));

                return;
            }

            $previouslyMentionedIds = $post->mentionedUsers()->pluck('users.id')->map(fn ($id): string => (string) $id)->all();
            $post->update($payload);
            $mentionedUsers = $post->syncMentions($this->taggedMemberIds);
            $newlyMentioned = $mentionedUsers->filter(fn (User $member): bool => (string) $member->getKey() !== (string) $user->getKey() && ! in_array((string) $member->getKey(), $previouslyMentionedIds, true));

            if ($newAllMention) {
                $this->notifyAllCommunityMembers($post, $user);
                RateLimiter::hit('community-mention-all:'.$user->getKey(), 900);
            } elseif ($newlyMentioned->isNotEmpty()) {
                Notification::send($newlyMentioned, new CommunityMemberMentioned($post, $user, 'post'));
            }

            $this->expandedPostId = (string) $post->getKey();
            $toastTitle = __('Publication mise à jour');
            $toastText = __('Vos modifications ont bien été enregistrées.');
        } else {
            $mentionsAll = $this->containsAllMention($payload['body']);

            if ($mentionsAll && RateLimiter::tooManyAttempts('community-mention-all:'.$user->getKey(), 1)) {
                $this->addError('postBody', __('Vous pouvez mentionner toute la communauté une fois toutes les 15 minutes.'));

                return;
            }

            RateLimiter::hit('community-post:'.$user->getKey(), 3600);
            $post = CommunityPost::query()->create([
                'user_id' => $user->getKey(),
                ...$payload,
            ]);

            $mentionedUsers = $post->syncMentions($this->taggedMemberIds);
            $recipients = $mentionedUsers->filter(fn (User $member): bool => (string) $member->getKey() !== (string) $user->getKey());

            if ($mentionsAll) {
                $this->notifyAllCommunityMembers($post, $user);
                RateLimiter::hit('community-mention-all:'.$user->getKey(), 900);
            } else {
                $this->notifyCommunityMembersAboutPost(
                    $post,
                    $user,
                    $recipients->pluck('id')->map(fn ($id): string => (string) $id)->all(),
                );

                if ($recipients->isNotEmpty()) {
                    Notification::send($recipients, new CommunityMemberMentioned($post, $user, 'post'));
                }
            }

            $this->expandedPostId = (string) $post->getKey();
            $this->resetPage();
            $toastTitle = __('Publication partagée');
            $toastText = __('Votre message est visible dans le fil de la communauté.');
        }

        $this->showComposer = false;
        $this->resetComposerFields();
        unset($this->communityMetrics, $this->trendingTags, $this->topContributors, $this->taggedMembers);

        Flux::toast(heading: $toastTitle, text: $toastText, variant: 'success');
    }

    public function toggleReaction(string $postId, string $emoji): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);
        abort_unless(in_array($emoji, CommunityPost::REACTION_EMOJIS, true), 422);

        $post = $this->publicCommunityPosts()->findOrFail($postId);

        DB::transaction(function () use ($post, $user, $emoji): void {
            $existingReactions = CommunityPostReaction::query()
                ->where('community_post_id', $post->getKey())
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->get();

            $sameEmoji = $existingReactions->firstWhere('emoji', $emoji);

            if ($existingReactions->isNotEmpty()) {
                $primary = $existingReactions->first();
                $existingReactions->slice(1)->each->delete();

                if ($sameEmoji !== null) {
                    $primary->delete();

                    return;
                }

                $primary->update(['emoji' => $emoji]);

                return;
            }

            CommunityPostReaction::query()->create([
                'community_post_id' => $post->getKey(),
                'user_id' => $user->getKey(),
                'emoji' => $emoji,
            ]);
        });
    }

    public function toggleLike(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        DB::transaction(function () use ($postId, $user): void {
            $post = $this->publicCommunityPosts()->lockForUpdate()->findOrFail($postId);
            $alreadyLiked = $post->likes()->where('users.id', $user->getKey())->exists();

            if ($alreadyLiked) {
                $post->likes()->detach($user->getKey());
                if ($post->likes_count > 0) {
                    $post->decrement('likes_count', 1);
                }
            } else {
                $post->likes()->attach($user->getKey());
                $post->increment('likes_count', 1);
            }
        });

        unset($this->topContributors);
    }

    public function toggleBookmark(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $post = $this->publicCommunityPosts()->findOrFail($postId);
        $alreadySaved = $post->bookmarks()->where('users.id', $user->getKey())->exists();

        if ($alreadySaved) {
            $post->bookmarks()->detach($user->getKey());
            Flux::toast(text: __('La publication a été retirée de vos favoris.'), heading: __('Retiré des favoris'), variant: 'success');
        } else {
            $post->bookmarks()->attach($user->getKey());
            Flux::toast(text: __('Retrouvez cette publication à tout moment dans votre onglet Favoris.'), heading: __('Enregistré dans vos favoris'), variant: 'success');
        }
    }

    public function votePoll(string $postId, int $optionIndex): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        $post = $this->publicCommunityPosts()->findOrFail($postId);
        abort_unless($post->hasPoll(), 404);

        $options = $post->poll_options ?? [];
        abort_unless(array_key_exists($optionIndex, $options), 422);

        CommunityPostPollVote::query()->updateOrCreate(
            [
                'community_post_id' => $post->getKey(),
                'user_id' => $user->getKey(),
            ],
            [
                'option_index' => $optionIndex,
            ],
        );

        Flux::toast(text: __('Votre choix a été pris en compte dans le sondage.'), heading: __('Vote enregistré'), variant: 'success');
    }

    public function togglePin(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $post = $this->publicCommunityPosts()->findOrFail($postId);
        $post->update(['is_pinned' => ! $post->is_pinned]);

        Flux::toast(
            text: $post->is_pinned ? __('Elle restera affichée en tête du fil.') : __('Elle reprend sa place chronologique.'),
            heading: $post->is_pinned ? __('Publication épinglée') : __('Publication désépinglée'),
            variant: 'success',
        );
    }

    public function toggleLock(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $post = $this->publicCommunityPosts()->findOrFail($postId);
        $post->update(['is_locked' => ! $post->is_locked]);

        Flux::toast(
            text: $post->is_locked ? __('Les membres ne peuvent plus ajouter de nouvelles réponses.') : __('Les membres peuvent de nouveau répondre.'),
            heading: $post->is_locked ? __('Discussion verrouillée') : __('Discussion déverrouillée'),
            variant: 'success',
        );
    }

    public function deletePost(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $post = $this->publicCommunityPosts()->findOrFail($postId);
        $isOwner = (string) $post->user_id === (string) $user->getKey();
        $isModerator = $user->canAccessTrainerDashboard();

        abort_unless($isOwner || $isModerator, 403);

        $post->delete();
        if ($this->expandedPostId === $postId) {
            $this->expandedPostId = null;
        }
        if ($this->editingPostId === $postId) {
            $this->cancelComposer();
        }

        unset($this->communityMetrics, $this->trendingTags, $this->topContributors);
        Flux::toast(text: __('La publication a bien été retirée du fil communautaire.'), heading: __('Publication supprimée'), variant: 'success');
    }

    public function openReportPost(string $postId): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $this->reportingPostId = $postId;
        $this->postReportReason = 'spam';
        $this->postReportDetails = '';
        $this->showPostReportModal = true;
        $this->resetValidation(['postReportReason', 'postReportDetails']);
    }

    public function cancelReportPost(): void
    {
        $this->showPostReportModal = false;
        $this->reportingPostId = null;
        $this->postReportDetails = '';
    }

    public function submitPostReport(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);
        abort_if($this->reportingPostId === null, 404);

        $validated = $this->validate([
            'postReportReason' => ['required', Rule::in(['spam', 'inappropriate', 'harassment', 'personal_data', 'other'])],
            'postReportDetails' => ['nullable', 'string', 'max:500'],
        ]);

        $post = $this->publicCommunityPosts()->findOrFail($this->reportingPostId);

        $alreadyReported = CommentReport::query()
            ->where('community_post_id', $post->getKey())
            ->where('user_id', $user->getKey())
            ->exists();

        if ($alreadyReported) {
            $this->cancelReportPost();
            Flux::toast(text: __('Vous avez déjà signalé cette publication.'), heading: __('Signalement déjà enregistré'), variant: 'warning');

            return;
        }

        $report = CommentReport::query()->create([
            'community_post_id' => $post->getKey(),
            'user_id' => $user->getKey(),
            'reason' => $validated['postReportReason'],
            'details' => filled($validated['postReportDetails']) ? trim($validated['postReportDetails']) : null,
            'status' => CommentReport::STATUS_PENDING,
        ]);

        $moderators = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['admin', 'super-admin', 'formateur']))
            ->get();

        if ($moderators->isNotEmpty()) {
            Notification::send($moderators, new ContentReportSubmitted($report));
        }

        $this->cancelReportPost();
        Flux::toast(heading: __('Signalement envoyé'), text: __('Nos modérateurs vont examiner cette publication.'), variant: 'success');
    }

    protected function recordPostView(CommunityPost $post): void
    {
        $sessionKey = 'viewed_community_posts';
        $viewed = session()->get($sessionKey, []);

        if (! in_array((string) $post->getKey(), $viewed, true)) {
            $post->increment('views_count');
            $viewed[] = (string) $post->getKey();
            session()->put($sessionKey, array_slice($viewed, -50));
        }
    }

    protected function resetComposerFields(): void
    {
        $this->editingPostId = null;
        $this->postCategory = CommunityPost::CATEGORY_DISCUSSION;
        $this->postTitle = '';
        $this->postBody = '';
        $this->postFormationId = '';
        $this->postTags = '';
        $this->postResourceUrl = '';
        $this->includePoll = false;
        $this->pollQuestion = '';
        $this->pollOptions = ['', ''];
        $this->taggedMemberIds = [];
        $this->mentionAllMembers = false;
    }

    private function containsAllMention(string $text): bool
    {
        return preg_match('/(?:^|\\s)@all(?=$|\\s|[.,;:!?])/iu', $text) === 1;
    }

    private function notifyAllCommunityMembers(CommunityPost $post, User $author): void
    {
        User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where('id', '!=', $author->getKey())
            ->orderBy('id')
            ->chunkById(500, function ($recipients) use ($post, $author): void {
                if ($recipients->isNotEmpty()) {
                    Notification::send($recipients, new CommunityMemberMentioned($post, $author, 'all'));
                }
            });
    }

    /** @param array<int, string> $excludedUserIds */
    private function notifyCommunityMembersAboutPost(CommunityPost $post, User $author, array $excludedUserIds = []): void
    {
        User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where('id', '!=', $author->getKey())
            ->when($excludedUserIds !== [], fn (Builder $query): Builder => $query->whereNotIn('id', $excludedUserIds))
            ->orderBy('id')
            ->chunkById(500, function ($recipients) use ($post, $author): void {
                if ($recipients->isNotEmpty()) {
                    Notification::send($recipients, new CommunityPostPublished($post, $author));
                }
            });
    }

    /** @return array{total: int, solved: int, resolution_rate: int, contributors: int, unanswered: int} */
    private function publicCommunityPosts(): Builder
    {
        return CommunityPost::query()->whereNull('campus_group_id');
    }

    #[Computed]
    public function communityMetrics(): array
    {
        $total = $this->publicCommunityPosts()->count();
        $solved = $this->publicCommunityPosts()->solved()->count();
        $helpOrDiscussionTotal = $this->publicCommunityPosts()
            ->whereIn('category', [CommunityPost::CATEGORY_HELP, CommunityPost::CATEGORY_DISCUSSION])
            ->count();
        $solvedForRate = $this->publicCommunityPosts()
            ->whereIn('category', [CommunityPost::CATEGORY_HELP, CommunityPost::CATEGORY_DISCUSSION])
            ->where('is_solved', true)
            ->count();

        $resolutionRate = $helpOrDiscussionTotal > 0
            ? (int) round(($solvedForRate / $helpOrDiscussionTotal) * 100)
            : 0;

        $contributors = $this->publicCommunityPosts()->distinct('user_id')->count('user_id');
        $unanswered = $this->publicCommunityPosts()
            ->where('is_solved', false)
            ->whereDoesntHave('comments', fn (Builder $q): Builder => $q->where('status', 'approved'))
            ->count();

        return [
            'total' => $total,
            'solved' => $solved,
            'resolution_rate' => $resolutionRate,
            'contributors' => $contributors,
            'unanswered' => $unanswered,
        ];
    }

    /** @return Collection<string, int> */
    #[Computed]
    public function trendingTags(): Collection
    {
        return $this->publicCommunityPosts()
            ->whereNotNull('tags')
            ->latest()
            ->limit(60)
            ->pluck('tags')
            ->flatten(1)
            ->filter(fn (mixed $tag): bool => is_string($tag) && trim($tag) !== '')
            ->map(fn (string $tag): string => trim($tag))
            ->countBy()
            ->sortDesc()
            ->take(10);
    }

    #[Computed]
    public function formations(): Collection
    {
        return Formation::query()
            ->published()
            ->latest('published_at')
            ->limit(8)
            ->get(['id', 'title', 'slug', 'subtitle', 'delivery_mode']);
    }

    /** @return array<string, string> */
    #[Computed]
    public function formationSelectOptions(): array
    {
        return ['' => __('Discussion générale')]
            + $this->formations->mapWithKeys(fn (Formation $f): array => [
                (string) $f->getKey() => $f->localized('title'),
            ])->all();
    }

    /** @return Collection<int, CommunityModerationRule> */
    #[Computed]
    public function activeModerationRules(): Collection
    {
        return CommunityModerationRule::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'description']);
    }

    /** @return Collection<int, User> */
    #[Computed]
    public function topContributors(): Collection
    {
        $contributors = User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->with('media')
            ->withCount([
                'communityPosts as posts_count' => fn (Builder $q): Builder => $q->whereNull('campus_group_id'),
                'communityPosts as solved_posts_count' => fn (Builder $q): Builder => $q->whereNull('campus_group_id')->where('is_solved', true),
            ])
            ->withSum(['communityPosts as received_likes_sum' => fn (Builder $q): Builder => $q->whereNull('campus_group_id')], 'likes_count')
            ->orderByDesc('posts_count')
            ->orderByDesc('received_likes_sum')
            ->limit(6)
            ->get();

        return $contributors->filter(fn (User $u): bool => (int) ($u->posts_count ?? 0) > 0 || $u->public_learning_profile)->take(5)->values();
    }

    public function updatedSearch(string $value): void
    {
        $this->search = SearchTerm::normalize($value);
        $this->resetPage();
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $search = SearchTerm::normalize($this->search);
        $currentUserId = Auth::id();

        $postsQuery = $this->publicCommunityPosts()
            ->with(['user.media', 'formation:id,title,slug', 'pollVotes', 'mentionedUsers.media', 'reactions'])
            ->withCount([
                'comments as approved_comments_count' => fn (Builder $query): Builder => $query->where('status', 'approved'),
            ])
            ->when($currentUserId, fn (Builder $q): Builder => $q
                ->withExists([
                    'likes as liked_by_current_user' => fn (Builder $l): Builder => $l->where('users.id', $currentUserId),
                    'bookmarks as bookmarked_by_current_user' => fn (Builder $b): Builder => $b->where('users.id', $currentUserId),
                ]))
            ->when($this->categoryFilter !== 'all', fn (Builder $q): Builder => $q->where('category', $this->categoryFilter))
            ->when($this->statusFilter === 'solved', fn (Builder $q): Builder => $q->where('is_solved', true))
            ->when($this->statusFilter === 'unsolved', fn (Builder $q): Builder => $q->where('is_solved', false))
            ->when($this->statusFilter === 'unanswered', fn (Builder $q): Builder => $q->whereDoesntHave('comments', fn (Builder $comments): Builder => $comments->where('status', 'approved')))
            ->when($this->statusFilter === 'saved' && $currentUserId, fn (Builder $q): Builder => $q->whereHas('bookmarks', fn (Builder $b): Builder => $b->where('users.id', $currentUserId)))
            ->when($this->tagFilter !== '', fn (Builder $q): Builder => $q->whereJsonContains('tags', $this->tagFilter))
            ->when($search !== '', fn (Builder $q): Builder => SearchTerm::whereLike($q, ['title', 'body'], $search))
            ->orderByDesc('is_pinned');

        match ($this->sort) {
            'popular' => $postsQuery->orderByDesc('likes_count')->latest(),
            'discussed' => $postsQuery->orderByDesc('approved_comments_count')->latest(),
            'unanswered' => $postsQuery
                ->orderBy('approved_comments_count')
                ->latest(),
            default => $postsQuery->latest(),
        };

        $categoryCounts = $this->publicCommunityPosts()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $savedCount = $currentUserId
            ? $this->publicCommunityPosts()->whereHas('bookmarks', fn (Builder $b): Builder => $b->where('users.id', $currentUserId))->count()
            : 0;

        return [
            'posts' => $postsQuery->paginate(8),
            'categoryCounts' => $categoryCounts,
            'totalPostsCount' => (int) $categoryCounts->sum(),
            'savedCount' => $savedCount,
            'mentionResolver' => app(CommunityMentionResolver::class),
        ];
    }

    public function rendering(View $view): void
    {
        $view->title(__('Communauté'));
        $view->layoutData([
            'seoDescription' => __('Échangez avec les apprenants et les formateurs GauDev : résolvez vos blocages techniques, partagez vos projets, votez et sauvegardez les meilleures ressources.'),
            'seoType' => 'website',
        ]);
    }
};
?>

<div class="min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]"
    x-data="{
        copiedPostId: null,
        copyPostLink(url, postId) {
            if (!navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(url);
            this.copiedPostId = postId;
            setTimeout(() => { if (this.copiedPostId === postId) { this.copiedPostId = null; } }, 2000);
        }
    }">
    {{-- Community hero --}}
    @php
        $metrics = $this->communityMetrics;
    @endphp
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-[#f0f8f4] dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-40 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]"></div>
            <div class="absolute -right-24 -top-40 size-[32rem] rounded-full bg-emerald-400/10 blur-3xl dark:bg-emerald-500/10"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-6 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Communauté') }}</span>
            </nav>

            <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                <div class="min-w-0 lg:col-span-7">
                    <span class="inline-flex items-center gap-1.5 border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.sparkles class="size-3.5" aria-hidden="true" />
                        {{ __('Communauté GauDev') }}
                    </span>

                    <h1 class="mt-4 max-w-3xl text-balance text-3xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-4xl lg:text-5xl lg:leading-[1.08]">
                        {{ __('Apprenez, partagez et') }}
                        <span class="text-emerald-700 dark:text-emerald-400">{{ __('avancez ensemble.') }}</span>
                    </h1>

                    <p class="mt-4 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9] sm:text-base sm:leading-7">
                        {{ __('Posez vos questions, trouvez de l’entraide, partagez vos projets et gardez les meilleures ressources à portée de main.') }}
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        @auth
                            <flux:button type="button" variant="primary" icon="pencil-square" wire:click="openComposer" class="min-h-11 rounded-xs!">
                                {{ __('Nouvelle publication') }}
                            </flux:button>
                            <a href="{{ route('questions.index') }}" wire:navigate
                                class="inline-flex min-h-11 items-center justify-center gap-2 border border-emerald-950/[0.1] bg-white px-3.5 py-2 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                <flux:icon.chat-bubble-left-right class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                {{ __('Mes Q&R modules') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                                class="inline-flex min-h-11 items-center justify-center gap-2 bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                <flux:icon.arrow-right-end-on-rectangle class="size-4" aria-hidden="true" />
                                {{ __('Se connecter pour participer') }}
                            </a>
                        @endauth
                        <a href="#regles"
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 border border-emerald-950/[0.08] bg-white px-3.5 py-2 text-xs font-semibold text-[#3d5c50] transition-colors hover:border-emerald-600/30 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#9cb2a9] dark:hover:text-emerald-300">
                            <flux:icon.shield-check class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                            {{ __('Charte') }}
                        </a>
                    </div>
                </div>

                <div class="relative min-h-[14rem] overflow-hidden border border-emerald-400/20 bg-gradient-to-br from-[#0b2c22] via-[#0d4534] to-[#08734d] p-4 text-white shadow-xl shadow-emerald-950/10 sm:min-h-[19rem] sm:p-6 lg:col-span-5 lg:min-h-[22rem] lg:p-7">
                    <div aria-hidden="true" class="absolute -right-12 -top-16 size-64 rounded-full border border-white/10"></div>
                    <div aria-hidden="true" class="absolute -bottom-28 -left-8 size-72 rounded-full border border-white/10"></div>
                    <div class="relative flex h-full flex-col justify-between gap-8">
                        <div class="flex items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-emerald-100/80">
                                <span class="size-2 rounded-full bg-emerald-300 shadow-[0_0_0_5px_rgba(110,231,183,0.12)]"></span>
                                {{ __('Le savoir circule') }}
                            </span>
                            <flux:icon.user-group class="size-5 text-emerald-100/80" aria-hidden="true" />
                        </div>

                        <div class="space-y-3">
                            <div class="max-w-sm border border-white/15 bg-[#071a15]/75 p-4 backdrop-blur-sm">
                                <div class="flex items-start gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center bg-emerald-400/15 text-emerald-200">
                                        <flux:icon.chat-bubble-left-right class="size-4" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold">{{ __('Une question, une idée ?') }}</p>
                                        <p class="mt-1 text-xs leading-5 text-emerald-50/70">{{ __('La communauté vous aide à transformer un blocage en prochaine étape.') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="ml-auto grid max-w-sm grid-cols-3 gap-2">
                                @foreach ([['lifebuoy', __('Entraide')], ['rocket-launch', __('Projets')], ['book-open', __('Ressources')]] as [$icon, $label])
                                    <div class="border border-white/10 bg-white/[0.08] px-2 py-2.5 text-center backdrop-blur-sm">
                                        <flux:icon :name="$icon" class="mx-auto size-4 text-emerald-200" aria-hidden="true" />
                                        <span class="mt-1 block text-[10px] font-medium text-emerald-50/85">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <p class="text-xs text-emerald-50/65">{{ __('Un espace pour apprendre les uns des autres.') }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-2.5 sm:mt-9 sm:grid-cols-4 sm:gap-3">
                <div class="border border-emerald-950/[0.08] bg-white/85 p-3.5 dark:border-white/[0.08] dark:bg-[#0c1815]/90 sm:p-4">
                    <div class="flex items-center gap-1.5 text-[0.65rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e] sm:text-[0.7rem]">
                        <flux:icon.chat-bubble-bottom-center-text class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <span>{{ __('Sujets actifs') }}</span>
                    </div>
                    <p class="mt-1.5 text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white sm:text-2xl">{{ number_format($metrics['total']) }}</p>
                    <p class="mt-0.5 text-[10px] text-[#5c7d71] dark:text-[#8ea99e] sm:text-[11px]">{{ __('Discussions, projets et entraide') }}</p>
                </div>

                <div class="border border-emerald-950/[0.08] bg-white/85 p-3.5 dark:border-white/[0.08] dark:bg-[#0c1815]/90 sm:p-4">
                    <div class="flex items-center gap-1.5 text-[0.65rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e] sm:text-[0.7rem]">
                        <flux:icon.check-badge class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <span>{{ __('Résolution') }}</span>
                    </div>
                    <p class="mt-1.5 text-xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400 sm:text-2xl">{{ $metrics['resolution_rate'] }}%</p>
                    <p class="mt-0.5 text-[10px] text-[#5c7d71] dark:text-[#8ea99e] sm:text-[11px]">{{ trans_choice(':count solution validée|:count solutions validées', $metrics['solved'], ['count' => $metrics['solved']]) }}</p>
                </div>

                <div class="border border-emerald-950/[0.08] bg-white/85 p-3.5 dark:border-white/[0.08] dark:bg-[#0c1815]/90 sm:p-4">
                    <div class="flex items-center gap-1.5 text-[0.65rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e] sm:text-[0.7rem]">
                        <flux:icon.users class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        <span>{{ __('Contributeurs') }}</span>
                    </div>
                    <p class="mt-1.5 text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white sm:text-2xl">{{ number_format($metrics['contributors']) }}</p>
                    <p class="mt-0.5 text-[10px] text-[#5c7d71] dark:text-[#8ea99e] sm:text-[11px]">{{ __('Membres impliqués') }}</p>
                </div>

                <button type="button" wire:click="setSort('unanswered')"
                    class="border border-amber-600/15 bg-amber-50/80 p-3.5 text-left transition-colors hover:border-amber-600/35 dark:border-amber-400/15 dark:bg-amber-400/[0.06] dark:hover:border-amber-400/35 sm:p-4">
                    <div class="flex items-center gap-1.5 text-[0.65rem] font-semibold uppercase tracking-wider text-[#76521a] dark:text-amber-200 sm:text-[0.7rem]">
                        <flux:icon.lifebuoy class="size-3.5 text-amber-600 dark:text-amber-300" aria-hidden="true" />
                        <span>{{ __('À aider') }}</span>
                    </div>
                    <p class="mt-1.5 text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white sm:text-2xl">{{ number_format($metrics['unanswered']) }}</p>
                    <p class="mt-0.5 text-[10px] font-medium text-emerald-700 dark:text-emerald-300 sm:text-[11px]">{{ __('Voir les sujets sans réponse') }} <span aria-hidden="true">→</span></p>
                </button>
            </div>
        </div>
    </section>

    <x-help-tabs active="community" />

    <nav aria-label="{{ __('Sections de la communauté') }}" class="border-b border-emerald-950/[0.08] bg-white/80 dark:border-white/[0.08] dark:bg-[#050d0b]">
        <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 sm:px-6 lg:px-8">
            <a href="#publications" aria-current="page" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-emerald-600 px-3 text-sm font-semibold text-[#0b1f1a] dark:border-emerald-400 dark:text-white">
                <flux:icon.chat-bubble-left-right class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                {{ __('Discussions') }}
            </a>
            <a href="#balises" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-transparent px-3 text-sm font-medium text-[#5c7d71] transition-colors hover:border-emerald-600/30 hover:text-emerald-800 dark:text-[#8ea99e] dark:hover:border-emerald-400/30 dark:hover:text-emerald-300">
                <flux:icon.hashtag class="size-4" aria-hidden="true" />
                {{ __('Balises') }}
            </a>
            <a href="#regles" class="inline-flex min-h-12 shrink-0 items-center gap-2 border-b-2 border-transparent px-3 text-sm font-medium text-[#5c7d71] transition-colors hover:border-emerald-600/30 hover:text-emerald-800 dark:text-[#8ea99e] dark:hover:border-emerald-400/30 dark:hover:text-emerald-300">
                <flux:icon.question-mark-circle class="size-4" aria-hidden="true" />
                {{ __('Aide') }}
            </a>
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-4 py-7 sm:px-6 sm:py-9 lg:px-8">
        <div class="mb-6">
        {{-- Interactive Create / Edit Post Composer --}}
                @auth
                    @if ($showComposer)
                        <form wire:submit="savePost"
                            class="rounded-sm border border-emerald-600/30 bg-white p-5 sm:p-6 dark:border-emerald-400/25 dark:bg-[#0c1815]">
                            <div class="flex items-center justify-between gap-3 border-b border-emerald-950/[0.08] pb-4 dark:border-white/[0.08]">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid size-8 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                        <flux:icon.pencil-square class="size-4" />
                                    </span>
                                    <h2 class="text-base font-semibold text-[#0b1f1a] dark:text-white">
                                        {{ $editingPostId ? __('Modifier la publication') : __('Nouvelle publication communautaire') }}
                                    </h2>
                                </div>
                                <flux:button type="button" size="xs" variant="ghost" icon="x-mark" wire:click="cancelComposer" />
                            </div>

                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <x-listbox-select
                                    wire:model="postCategory"
                                    :value="$postCategory"
                                    :label="__('Catégorie')"
                                    :options="\App\Models\CommunityPost::categories()"
                                />

                                <x-listbox-select
                                    wire:model="postFormationId"
                                    :value="$postFormationId"
                                    :label="__('Formation liée (optionnel)')"
                                    :options="$this->formationSelectOptions"
                                />
                            </div>

                            @if ($this->activeModerationRules->isNotEmpty())
                                <flux:callout class="mt-4" variant="secondary" icon="shield-check" :heading="__('Charte de la communauté')">
                                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                                        @foreach ($this->activeModerationRules as $rule)
                                            <li><strong>{{ $rule->name }} :</strong> {{ $rule->description }}</li>
                                        @endforeach
                                    </ul>
                                    <flux:callout.text class="mt-2">{{ __('Les contrôles automatiques peuvent signaler un contenu pour examen humain. Une alerte ne masque pas automatiquement votre publication.') }}</flux:callout.text>
                                </flux:callout>
                            @endif

                            <div class="mt-4 space-y-4">
                                <flux:input wire:model="postTitle" :label="__('Titre')" maxlength="180" required
                                    :placeholder="__('Ex : Architecture propre pour les webhooks Stripe sous Laravel 13…')" />

                                <x-community.composer-textarea
                                    wire:model="postBody"
                                    rows="4"
                                    maxlength="5000"
                                    required
                                    :label="__('Contenu')"
                                    :placeholder="__('Décrivez votre question, votre projet ou tapez @ pour mentionner un membre…')"
                                    :hint="__('Tapez @ pour suggérer un membre')"
                                    @member-mentioned="$wire.addTaggedMember($event.detail.member.id)"
                                />

                                {{-- Taguer d'autres membres --}}
                                <div x-data="{
                                        memberQuery: '',
                                        memberResults: [],
                                        openLookup: false,
                                        timer: null,
                                        searchUrl: @js(route('community.mentions.search')),
                                        lookup() {
                                            clearTimeout(this.timer);
                                            this.timer = setTimeout(async () => {
                                                const res = await fetch(`${this.searchUrl}?q=${encodeURIComponent(this.memberQuery)}`, {
                                                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                                    credentials: 'same-origin',
                                                });
                                                if (res.ok) {
                                                    const data = await res.json();
                                                    this.memberResults = Array.isArray(data.members) ? data.members : [];
                                                    this.openLookup = this.memberResults.length > 0;
                                                }
                                            }, 140);
                                        }
                                    }"
                                    @click.outside="openLookup = false"
                                    class="relative rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#173d31] dark:text-[#d5e7df]">
                                            <flux:icon.user-plus class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                            {{ __('Taguer des membres (notifications directes)') }}
                                        </span>
                                        <div class="relative w-full sm:w-64">
                                            <input type="text" x-model="memberQuery" @focus="lookup()" @input="lookup()"
                                                placeholder="{{ __('Rechercher un membre à taguer…') }}"
                                                class="w-full rounded-xs border border-emerald-950/[0.1] bg-white px-2.5 py-1.5 text-xs text-[#0b1f1a] placeholder-[#5c7d71] focus:border-emerald-600/50 focus:outline-none dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-white dark:placeholder-[#8ea99e]" />

                                            <div x-show="openLookup" x-cloak
                                                x-transition:enter="transition ease-out duration-150"
                                                x-transition:enter-start="opacity-0 -translate-y-1"
                                                x-transition:enter-end="opacity-100 translate-y-0"
                                                class="absolute left-0 right-0 top-full z-40 mt-1 max-h-48 overflow-y-auto rounded-sm border border-emerald-600/25 bg-white dark:border-emerald-400/25 dark:bg-[#0c1815]">
                                                <template x-for="member in memberResults" :key="'tag-' + member.id">
                                                    <button type="button"
                                                        @click="$wire.addTaggedMember(member.id); memberQuery = ''; openLookup = false"
                                                        class="flex w-full items-center gap-2 border-b border-emerald-950/[0.05] px-3 py-2 text-left text-xs transition-colors last:border-b-0 hover:bg-emerald-500/[0.08] dark:border-white/[0.05]">
                                                        <span class="font-semibold text-[#0b1f1a] dark:text-white" x-text="member.name"></span>
                                                        <span class="truncate text-[11px] text-[#5c7d71] dark:text-[#8ea99e]" x-text="member.title"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    @if ($this->taggedMembers->isNotEmpty())
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($this->taggedMembers as $taggedMember)
                                                <span wire:key="tagged-member-chip-{{ $taggedMember->getKey() }}"
                                                    class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                                    <span>{{ '@'.$taggedMember->name }}</span>
                                                    <button type="button" wire:click="removeTaggedMember('{{ $taggedMember->getKey() }}')"
                                                        class="hover:text-rose-600 dark:hover:text-rose-400" title="{{ __('Retirer') }}">
                                                        <flux:icon.x-mark class="size-3" />
                                                    </button>
                                                </span>
                                            @endforeach
                                            @if ($mentionAllMembers)
                                                <span class="inline-flex items-center gap-1 rounded-xs border border-sky-600/25 bg-sky-500/10 px-2 py-0.5 text-xs font-medium text-sky-800 dark:border-sky-400/25 dark:text-sky-300">
                                                    <span>{{ __('@all · Toute la communauté') }}</span>
                                                    <button type="button" wire:click="removeTaggedMember('all')" class="hover:text-rose-600 dark:hover:text-rose-400" title="{{ __('Retirer') }}">
                                                        <flux:icon.x-mark class="size-3" />
                                                    </button>
                                                </span>
                                            @endif
                                        </div>
                                    @elseif ($mentionAllMembers)
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            <span class="inline-flex items-center gap-1 rounded-xs border border-sky-600/25 bg-sky-500/10 px-2 py-0.5 text-xs font-medium text-sky-800 dark:border-sky-400/25 dark:text-sky-300">
                                                <span>{{ __('@all · Toute la communauté') }}</span>
                                                <button type="button" wire:click="removeTaggedMember('all')" class="hover:text-rose-600 dark:hover:text-rose-400" title="{{ __('Retirer') }}">
                                                    <flux:icon.x-mark class="size-3" />
                                                </button>
                                            </span>
                                        </div>
                                    @endif
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <flux:input wire:model="postTags" :label="__('Tags (séparés par des virgules)')" maxlength="120"
                                        placeholder="Laravel, Livewire, Architecture" />

                                    <flux:input wire:model="postResourceUrl" type="url" :label="__('Lien démo / GitHub / ressource (optionnel)')"
                                        maxlength="500" placeholder="https://github.com/..." />
                                </div>

                                {{-- Optional Interactive Poll Builder --}}
                                <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <div class="flex items-center justify-between gap-3">
                                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-[#173d31] dark:text-[#d5e7df]">
                                            <flux:checkbox wire:model.live="includePoll" />
                                            <flux:icon.chart-bar class="size-4 text-emerald-600 dark:text-emerald-400" />
                                            <span>{{ __('Joindre un sondage interactif') }}</span>
                                        </label>
                                        @if ($includePoll && count($pollOptions) < 4)
                                            <button type="button" wire:click="addPollOption"
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                                                <flux:icon.plus class="size-3.5" /> {{ __('Ajouter un choix') }}
                                            </button>
                                        @endif
                                    </div>

                                    @if ($includePoll)
                                        <div class="mt-3 space-y-2.5 border-t border-emerald-950/[0.08] pt-3 dark:border-white/[0.08]">
                                            <flux:input wire:model="pollQuestion" :label="__('Question du sondage')" maxlength="180"
                                                :placeholder="__('Ex : Quel outil privilégiez-vous pour vos déploiements ?')" />
                                            <div class="grid gap-2 sm:grid-cols-2">
                                                @foreach ($pollOptions as $idx => $opt)
                                                    <div wire:key="composer-poll-opt-{{ $idx }}" class="flex items-end gap-1.5">
                                                        <div class="min-w-0 flex-1">
                                                            <flux:input wire:model="pollOptions.{{ $idx }}"
                                                                :label="__('Choix :n', ['n' => $idx + 1])" maxlength="80"
                                                                :placeholder="__('Option :n', ['n' => $idx + 1])" />
                                                        </div>
                                                        @if (count($pollOptions) > 2)
                                                            <flux:button type="button" size="sm" variant="ghost" icon="trash"
                                                                wire:click="removePollOption({{ $idx }})" class="mb-0.5 shrink-0" />
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-5 flex flex-wrap justify-end gap-2">
                                <flux:button type="button" variant="ghost" wire:click="cancelComposer" class="rounded-xs!">
                                    {{ __('Annuler') }}
                                </flux:button>
                                <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="savePost" class="rounded-xs!">
                                    {{ $editingPostId ? __('Enregistrer les modifications') : __('Publier') }}
                                </flux:button>
                            </div>
                        </form>
                    @endif
                @endauth
        </div>

        <div class="grid grid-cols-1 items-start gap-4 sm:gap-5 xl:grid-cols-[15rem_minmax(0,1fr)] 2xl:grid-cols-[15rem_minmax(0,1fr)_20rem] 2xl:gap-6">
            {{-- Filters, like the Q&A reference layout --}}
            <aside class="min-w-0 self-start" aria-label="{{ __('Filtres du fil communautaire') }}">
                {{-- Modern Filter & Discovery Bar --}}
                <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-4 sm:p-5 dark:border-white/[0.08] dark:bg-[#0c1815]"
                    aria-label="{{ __('Filtres du fil communautaire') }}">
                    <div class="mb-4 flex items-center justify-between gap-2 border-b border-emerald-950/[0.08] pb-3 dark:border-white/[0.08]">
                        <h2 class="text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Filtrer') }}</h2>
                        @if ($tagFilter !== '' || $categoryFilter !== 'all' || $statusFilter !== 'all' || trim($search) !== '')
                            <button type="button" wire:click="resetFilters" class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                                {{ __('Effacer') }}
                            </button>
                        @endif
                    </div>
                    <div class="flex flex-col gap-4">
                        <div class="space-y-2">
                            <h3 class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Catégories') }}</h3>
                            <div class="flex flex-col items-stretch gap-1.5" role="group" aria-label="{{ __('Catégories') }}">
                                <button type="button" aria-pressed="{{ $categoryFilter === 'all' ? 'true' : 'false' }}"
                                    wire:click="setCategoryFilter('all')"
                                    class="flex min-h-10 w-full items-center justify-between gap-1.5 px-2.5 py-1.5 text-left text-sm font-semibold transition-colors {{ $categoryFilter === 'all' ? 'bg-emerald-500/10 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'text-[#3d5c50] hover:bg-emerald-500/[0.06] dark:text-[#9cb2a9] dark:hover:bg-white/[0.04]' }}">
                                    <flux:icon.squares-2x2 class="size-3.5" />
                                    {{ __('Tout') }}
                                    <span class="rounded-xs bg-black/10 px-1.5 py-0.5 text-[10px] tabular-nums dark:bg-white/15">{{ $totalPostsCount }}</span>
                                </button>

                                @php
                                    $catIcons = [
                                        \App\Models\CommunityPost::CATEGORY_DISCUSSION => 'chat-bubble-left-right',
                                        \App\Models\CommunityPost::CATEGORY_SHOWCASE => 'rocket-launch',
                                        \App\Models\CommunityPost::CATEGORY_HELP => 'lifebuoy',
                                        \App\Models\CommunityPost::CATEGORY_RESOURCE => 'book-open',
                                    ];
                                @endphp
                                @foreach (\App\Models\CommunityPost::categories() as $catKey => $catLabel)
                                    @php
                                        $iconName = $catIcons[$catKey] ?? 'tag';
                                    @endphp
                                    <button type="button" aria-pressed="{{ $categoryFilter === $catKey ? 'true' : 'false' }}"
                                        wire:click="setCategoryFilter('{{ $catKey }}')"
                                        class="flex min-h-10 w-full items-center justify-between gap-1.5 px-2.5 py-1.5 text-left text-sm font-medium transition-colors {{ $categoryFilter === $catKey ? 'bg-emerald-500/10 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300' : 'text-[#3d5c50] hover:bg-emerald-500/[0.06] dark:text-[#9cb2a9] dark:hover:bg-white/[0.04]' }}">
                                        <flux:icon :name="$iconName" class="size-3.5" />
                                        {{ $catLabel }}
                                        <span class="rounded-xs bg-black/10 px-1.5 py-0.5 text-[10px] tabular-nums dark:bg-white/15">{{ (int) ($categoryCounts[$catKey] ?? 0) }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06]">
                            <div class="flex flex-col items-stretch gap-1.5" role="group" aria-label="{{ __('Filtrer par statut') }}">
                                <span class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                    {{ __('Réponses') }}
                                </span>

                                <button type="button" wire:click="setStatusFilter('all')" aria-pressed="{{ $statusFilter === 'all' ? 'true' : 'false' }}"
                                    class="flex min-h-10 w-full items-center gap-2 whitespace-nowrap rounded-xs border px-2.5 text-sm font-semibold transition-colors {{ $statusFilter === 'all' ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                    <flux:icon.bars-3-bottom-left class="size-3.5" aria-hidden="true" />
                                    {{ __('Tous statuts') }}
                                </button>

                                <button type="button" wire:click="setStatusFilter('unsolved')" aria-pressed="{{ $statusFilter === 'unsolved' ? 'true' : 'false' }}"
                                    class="flex min-h-10 w-full items-center gap-2 whitespace-nowrap rounded-xs border px-2.5 text-sm font-semibold transition-colors {{ $statusFilter === 'unsolved' ? 'border-amber-600/35 bg-amber-500/10 text-amber-800 dark:border-amber-400/35 dark:text-amber-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-amber-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                    <flux:icon.clock class="size-3.5" aria-hidden="true" />
                                    {{ __('Non résolus') }}
                                </button>

                                <button type="button" wire:click="setStatusFilter('solved')" aria-pressed="{{ $statusFilter === 'solved' ? 'true' : 'false' }}"
                                    class="flex min-h-10 w-full items-center gap-2 whitespace-nowrap rounded-xs border px-2.5 text-sm font-semibold transition-colors {{ $statusFilter === 'solved' ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                    <flux:icon.check-badge class="size-3.5" aria-hidden="true" />
                                    {{ __('Résolus') }}
                                </button>

                                @auth
                                    <button type="button" wire:click="setStatusFilter('saved')" aria-pressed="{{ $statusFilter === 'saved' ? 'true' : 'false' }}"
                                        class="flex min-h-10 w-full items-center gap-2 whitespace-nowrap rounded-xs border px-2.5 text-sm font-semibold transition-colors {{ $statusFilter === 'saved' ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                        <flux:icon.bookmark class="size-3.5" aria-hidden="true" />
                                        {{ __('Favoris') }}
                                        <span class="rounded-xs bg-black/5 px-1.5 py-0.5 text-[10px] tabular-nums dark:bg-white/10">{{ $savedCount }}</span>
                                    </button>
                                @endauth
                            </div>

                            <div class="mt-4 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]" role="group" aria-label="{{ __('Filtrer par commentaires') }}">
                                <span class="mb-2 block text-[11px] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Commentaires') }}</span>
                                <button type="button" wire:click="setStatusFilter('unanswered')" aria-pressed="{{ $statusFilter === 'unanswered' ? 'true' : 'false' }}"
                                    class="flex min-h-10 w-full items-center gap-2 px-2.5 text-left text-sm font-medium transition-colors {{ $statusFilter === 'unanswered' ? 'bg-sky-500/10 text-sky-800 dark:bg-sky-400/10 dark:text-sky-300' : 'text-[#345448] hover:bg-sky-500/[0.06] dark:text-[#b8cdc4] dark:hover:bg-white/[0.04]' }}">
                                    <flux:icon.chat-bubble-left class="size-4 shrink-0" aria-hidden="true" />
                                    {{ __('Aucun commentaire') }}
                                </button>
                            </div>

                            @if ($tagFilter !== '' || $categoryFilter !== 'all' || $statusFilter !== 'all' || trim($search) !== '')
                                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                    <span class="font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                                        {{ trans_choice(':count résultat|:count résultats', $posts->total(), ['count' => $posts->total()]) }}
                                    </span>
                                    @if ($tagFilter !== '')
                                        <button type="button" wire:click="setTagFilter('{{ $tagFilter }}')"
                                            class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/30 bg-emerald-500/10 px-2 py-0.5 font-mono text-[11px] font-semibold text-emerald-800 dark:border-emerald-400/30 dark:text-emerald-300">
                                            #{{ $tagFilter }}
                                            <flux:icon.x-mark class="size-3" />
                                        </button>
                                    @endif
                                    <button type="button" wire:click="resetFilters"
                                        class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                                        <flux:icon.x-mark class="size-3.5" />
                                        {{ __('Réinitialiser') }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            </aside>

            <div class="min-w-0 space-y-5">
                <div class="grid min-w-0 gap-4 border-b border-emerald-950/[0.08] pb-4 dark:border-white/[0.08] md:grid-cols-[minmax(0,1fr)_14rem] md:items-end">
                    <div class="min-w-0" role="search" aria-label="{{ __('Rechercher dans la communauté') }}">
                        <x-public-search-field id="community-search" :label="__('Rechercher dans la communauté')"
                            :placeholder="__('Rechercher dans la communauté…')" target="search,sort" />
                    </div>
                    <div class="min-w-0">
                        <x-listbox-select
                            wire:model.live="sort"
                            :value="$sort"
                            :label="__('Trier par')"
                            :options="[
                                'recent' => __('Plus récents'),
                                'popular' => __('Plus appréciés'),
                                'discussed' => __('Plus commentés'),
                                'unanswered' => __('Sans réponse d’abord'),
                            ]"
                        />
                    </div>
                </div>

                <div class="flex min-w-0 flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                    <div class="min-w-0">
                        <h2 id="publications" class="text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Discussions de la communauté') }}</h2>
                        <p class="mt-0.5 text-sm text-[#5c7d71] dark:text-[#8ea99e]">
                            {{ trans_choice(':count publication|:count publications', $posts->total(), ['count' => number_format($posts->total(), 0, ',', ' ')]) }}
                        </p>
                    </div>
                </div>

                {{-- Feed List --}}
                <section class="space-y-4" aria-label="{{ __('Publications de la communauté') }}">
                    @forelse ($posts as $post)
                        @php
                            $catLabel = \App\Models\CommunityPost::categories()[$post->category] ?? ucfirst($post->category);
                            $isTrainerAuthor = $post->user?->canAccessTrainerDashboard() ?? false;
                            $isOwner = auth()->check() && (string) $post->user_id === (string) auth()->id();
                            $canModerate = auth()->check() && auth()->user()->canAccessTrainerDashboard();
                            $safeUrl = $post->safeResourceUrl();
                            $isExpanded = $expandedPostId === (string) $post->getKey();
                            $totalPollVotes = $post->hasPoll() ? $post->pollVotes->count() : 0;
                            $userPollVote = auth()->check() && $post->hasPoll()
                                ? $post->pollVotes->firstWhere('user_id', auth()->id())?->option_index
                                : null;
                        @endphp

                        <article wire:key="community-post-{{ $post->getKey() }}"
                            class="rounded-sm border p-5 transition-colors sm:p-6 {{ $post->is_pinned ? 'border-emerald-600/35 bg-white dark:border-emerald-400/30 dark:bg-[#0c1815]' : 'border-emerald-950/[0.08] bg-white hover:border-emerald-600/25 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/25' }}">
                            <div class="grid gap-4 border-b border-emerald-950/[0.07] pb-4 dark:border-white/[0.07] xl:grid-cols-[minmax(0,1fr)_13rem] xl:gap-5">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 text-[11px] font-medium text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                            {{ $catLabel }}
                                        </span>
                                        <span @class([
                                            'inline-flex items-center gap-1 border px-2 py-0.5 text-[11px] font-semibold tabular-nums',
                                            'border-emerald-600/35 bg-emerald-500/[0.08] text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' => $post->is_solved,
                                            'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#345448] dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4]' => ! $post->is_solved,
                                        ])>
                                            <flux:icon.chat-bubble-oval-left-ellipsis class="size-3.5" aria-hidden="true" />
                                            {{ trans_choice(':count réponse|:count réponses', (int) $post->approved_comments_count, ['count' => (int) $post->approved_comments_count]) }}
                                        </span>
                                        @if ($post->is_solved)
                                            <span class="inline-flex items-center gap-1 border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                                <flux:icon.check-badge class="size-3.5" aria-hidden="true" /> {{ __('Résolu') }}
                                            </span>
                                        @endif
                                        @if ($post->is_pinned)
                                            <span class="inline-flex items-center gap-1 border border-amber-500/25 bg-amber-500/10 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-400/25 dark:text-amber-300">
                                                <flux:icon.bookmark-square class="size-3" aria-hidden="true" /> {{ __('Épinglé') }}
                                            </span>
                                        @endif
                                        @if ($post->is_locked)
                                            <span class="inline-flex items-center gap-1 border border-zinc-500/25 bg-zinc-500/10 px-2 py-0.5 text-[11px] font-semibold text-zinc-700 dark:text-zinc-300">
                                                <flux:icon.lock-closed class="size-3" aria-hidden="true" /> {{ __('Verrouillé') }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="mt-2 text-base font-semibold tracking-tight text-[#0b1f1a] dark:text-white sm:text-lg">
                                        <button type="button" wire:click="toggleComments('{{ $post->getKey() }}')"
                                            class="text-left transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">
                                            {{ $post->title }}
                                        </button>
                                    </h3>

                                    <div class="mt-1.5 line-clamp-3 text-sm leading-relaxed text-[#345448] dark:text-[#b8cdc4]">
                                        {!! $mentionResolver->renderHtml($post->body, $post->mentionedUsers) !!}
                                    </div>
                                </div>

                                <div class="flex min-w-0 items-center gap-3 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06] xl:items-start xl:border-l xl:border-t-0 xl:pl-4 xl:pt-1">
                                    <x-user-avatar :user="$post->user" size="size-9" shape="rounded-xs" />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($post->user && $post->user->public_learning_profile)
                                                <a href="{{ route('learners.show', $post->user) }}" wire:navigate
                                                    class="truncate text-sm font-semibold text-[#0b1f1a] hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                                    {{ $post->user->name }}
                                                </a>
                                            @else
                                                <span class="truncate text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $post->user?->name ?? __('Membre') }}</span>
                                            @endif
                                            @if ($isTrainerAuthor)
                                                <span class="border border-emerald-600/20 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ __('Formateur') }}</span>
                                            @endif
                                        </div>
                                        @if (filled($post->user?->professional_title))
                                            <p class="mt-0.5 truncate text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $post->user->professional_title }}</p>
                                        @endif
                                        <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                            <span>{{ $post->created_at?->diffForHumans() }}</span>
                                            @if ($post->views_count > 0)
                                                <span aria-hidden="true">·</span>
                                                <span class="inline-flex items-center gap-1 tabular-nums"><flux:icon.eye class="size-3" aria-hidden="true" />{{ $post->views_count }}</span>
                                            @endif
                                        </p>
                                        @if ($post->formation)
                                            <a href="{{ route('formations.show', $post->formation->slug) }}" wire:navigate
                                                class="mt-1 block truncate text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400">
                                                {{ $post->formation->localized('title') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if ($post->mentionedUsers->isNotEmpty() || preg_match('/(?:^|\\s)@all(?=$|\\s|[.,;:!?])/iu', $post->body) === 1)
                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Membres tagués :') }}</span>
                                    @if (preg_match('/(?:^|\\s)@all(?=$|\\s|[.,;:!?])/iu', $post->body) === 1)
                                        <span class="inline-flex items-center rounded-xs border border-sky-600/20 bg-sky-500/[0.08] px-2 py-0.5 text-[11px] font-medium text-sky-800 dark:border-sky-400/20 dark:text-sky-300">{{ __('@all · Toute la communauté') }}</span>
                                    @endif
                                    @foreach ($post->mentionedUsers as $mentioned)
                                        @if ($mentioned->public_learning_profile)
                                            <a href="{{ route('learners.show', $mentioned) }}" wire:navigate
                                                class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2 py-0.5 text-[11px] font-medium text-emerald-800 transition-colors hover:border-emerald-600/40 dark:border-emerald-400/20 dark:text-emerald-300">
                                                {{ '@'.$mentioned->name }}
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2 py-0.5 text-[11px] font-medium text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                                {{ '@'.$mentioned->name }}
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($safeUrl)
                                <a href="{{ $safeUrl }}" target="_blank" rel="noopener noreferrer"
                                    class="mt-3 flex items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-2.5 text-xs transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                                    <span class="flex min-w-0 items-center gap-2 font-medium text-[#173d31] dark:text-[#d5e7df]">
                                        <flux:icon.link class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        <span class="truncate">{{ $safeUrl }}</span>
                                    </span>
                                    <span class="inline-flex shrink-0 items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                        {{ __('Ouvrir') }} <flux:icon.arrow-up-right class="size-3.5" />
                                    </span>
                                </a>
                            @endif

                            {{-- Interactive Embedded Poll --}}
                            @if ($post->hasPoll())
                                <div class="mt-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="flex items-center gap-1.5 text-xs font-semibold text-[#0b1f1a] dark:text-white">
                                            <flux:icon.chart-bar class="size-4 text-emerald-600 dark:text-emerald-400" />
                                            <span>{{ $post->poll_question }}</span>
                                        </p>
                                        <span class="text-[11px] tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">
                                            {{ trans_choice(':count vote|:count votes', $totalPollVotes, ['count' => $totalPollVotes]) }}
                                        </span>
                                    </div>

                                    <div class="mt-3 space-y-2">
                                        @foreach ($post->poll_options as $optIdx => $optLabel)
                                            @php
                                                $optVotes = $post->pollVotes->where('option_index', (int) $optIdx)->count();
                                                $optPct = $totalPollVotes > 0 ? (int) round(($optVotes / $totalPollVotes) * 100) : 0;
                                                $isMyChoice = $userPollVote !== null && (int) $userPollVote === (int) $optIdx;
                                            @endphp
                                            @auth
                                                <button type="button" wire:click="votePoll('{{ $post->getKey() }}', {{ (int) $optIdx }})"
                                                    class="relative block w-full overflow-hidden rounded-xs border px-3 py-2 text-left text-xs transition-colors {{ $isMyChoice ? 'border-emerald-600/40 bg-white dark:border-emerald-400/40 dark:bg-[#0c1815]' : 'border-emerald-950/[0.08] bg-white hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815]' }}">
                                                    <span aria-hidden="true" class="absolute inset-y-0 left-0 bg-emerald-500/15 transition-all duration-300 dark:bg-emerald-400/15"
                                                        style="width: {{ $optPct }}%"></span>
                                                    <span class="relative flex items-center justify-between gap-2">
                                                        <span class="flex items-center gap-1.5 font-medium {{ $isMyChoice ? 'text-emerald-800 dark:text-emerald-300' : 'text-[#173d31] dark:text-[#d5e7df]' }}">
                                                            @if ($isMyChoice)
                                                                <flux:icon.check-circle class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                            @endif
                                                            {{ $optLabel }}
                                                        </span>
                                                        <span class="font-semibold tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">{{ $optPct }}%</span>
                                                    </span>
                                                </button>
                                            @else
                                                <div class="relative overflow-hidden rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-2 text-xs dark:border-white/[0.08] dark:bg-[#0c1815]">
                                                    <span aria-hidden="true" class="absolute inset-y-0 left-0 bg-emerald-500/10" style="width: {{ $optPct }}%"></span>
                                                    <span class="relative flex items-center justify-between gap-2">
                                                        <span class="font-medium text-[#173d31] dark:text-[#d5e7df]">{{ $optLabel }}</span>
                                                        <span class="font-semibold tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">{{ $optPct }}%</span>
                                                    </span>
                                                </div>
                                            @endauth
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Clickable Tag Filter Pills --}}
                            @if (is_array($post->tags) && $post->tags !== [])
                                <div class="mt-3.5 flex flex-wrap gap-1.5">
                                    @foreach ($post->tags as $tag)
                                        <button type="button" wire:click="setTagFilter('{{ $tag }}')"
                                            class="rounded-xs border px-2 py-0.5 font-mono text-[11px] transition-colors {{ $tagFilter === $tag ? 'border-emerald-600/35 bg-emerald-500/10 font-semibold text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/30 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                            #{{ $tag }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Interactive Emoji Reactions --}}
                            @php
                                $groupedReactions = $post->reactions->groupBy('emoji');
                                $myReactionEmoji = auth()->check()
                                    ? $post->reactions->firstWhere('user_id', auth()->id())?->emoji
                                    : null;
                            @endphp
                            {{-- Action Bar --}}
                            <div class="mt-4 flex flex-col gap-3 border-t border-emerald-950/[0.06] pt-3.5 dark:border-white/[0.06] sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-2">
                                    @auth
                                        <button type="button" wire:click="toggleLike('{{ $post->getKey() }}')"
                                            class="inline-flex min-h-8 items-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $post->liked_by_current_user ? 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:border-rose-400/35 dark:text-rose-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]' }}">
                                            <flux:icon.heart class="size-3.5 {{ $post->liked_by_current_user ? 'fill-current' : '' }}" />
                                            <span class="tabular-nums">{{ $post->likes_count }}</span>
                                        </button>
                                    @else
                                        <span class="inline-flex min-h-8 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-xs text-[#5c7d71] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#8ea99e]">
                                            <flux:icon.heart class="size-3.5" /> {{ $post->likes_count }}
                                        </span>
                                    @endauth

                                    <button type="button" wire:click="toggleComments('{{ $post->getKey() }}')"
                                        class="inline-flex min-h-8 items-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $isExpanded ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]' }}">
                                        <flux:icon.chat-bubble-oval-left-ellipsis class="size-3.5" />
                                        <span>{{ trans_choice(':count réponse|:count réponses', (int) $post->approved_comments_count, ['count' => (int) $post->approved_comments_count]) }}</span>
                                    </button>

                                    @auth
                                        <button type="button" wire:click="toggleBookmark('{{ $post->getKey() }}')"
                                            class="inline-flex min-h-8 items-center gap-1 rounded-xs border px-2.5 text-xs font-medium transition-colors {{ $post->bookmarked_by_current_user ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}"
                                            title="{{ __('Enregistrer') }}">
                                            <flux:icon.bookmark class="size-3.5 {{ $post->bookmarked_by_current_user ? 'fill-current' : '' }}" />
                                            <span class="hidden sm:inline">{{ $post->bookmarked_by_current_user ? __('Enregistré') : __('Enregistrer') }}</span>
                                        </button>
                                    @endauth

                                    <button type="button"
                                        x-on:click="copyPostLink('{{ route('community', ['sujet' => $post->getKey()]) }}', '{{ $post->getKey() }}')"
                                        class="inline-flex min-h-8 items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-xs font-medium text-[#4f6d63] transition-colors hover:border-emerald-600/30 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                                        <span x-show="copiedPostId !== '{{ $post->getKey() }}'" class="inline-flex items-center gap-1">
                                            <flux:icon.share class="size-3.5" />
                                            <span class="hidden sm:inline">{{ __('Partager') }}</span>
                                        </span>
                                        <span x-show="copiedPostId === '{{ $post->getKey() }}'" x-cloak class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-300">
                                            <flux:icon.check class="size-3.5" />
                                            {{ __('Copié') }}
                                        </span>
                                    </button>

                                    @if ($groupedReactions->isNotEmpty() || auth()->check())
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach ($groupedReactions as $emoji => $emojiRows)
                                                @php
                                                    $reactedByMe = auth()->check() && $emojiRows->contains('user_id', auth()->id());
                                                @endphp
                                                @auth
                                                    <button type="button" wire:click="toggleReaction('{{ $post->getKey() }}', '{{ $emoji }}')"
                                                        class="inline-flex h-8 items-center gap-1 rounded-xs border px-2 text-xs transition-colors {{ $reactedByMe ? 'border-emerald-600/35 bg-emerald-500/12 font-semibold text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]' }}">
                                                        <span>{{ $emoji }}</span>
                                                        <span class="text-[11px] tabular-nums">{{ $emojiRows->count() }}</span>
                                                    </button>
                                                @else
                                                    <span class="inline-flex h-8 items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 text-xs text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                                                        <span>{{ $emoji }}</span>
                                                        <span class="text-[11px] tabular-nums">{{ $emojiRows->count() }}</span>
                                                    </span>
                                                @endauth
                                            @endforeach

                                            @auth
                                                <div x-data="{ openReact: false }" @click.outside="openReact = false" class="relative">
                                                    <button type="button" @click="openReact = !openReact"
                                                        title="{{ $myReactionEmoji ? __('Changer de réaction') : __('Réagir avec un émoji') }}"
                                                        class="inline-flex h-8 items-center gap-1 rounded-xs border border-dashed border-emerald-950/[0.14] bg-[#f8fbf9] px-2 text-xs text-[#4f6d63] transition-colors hover:border-emerald-600/35 hover:text-emerald-700 dark:border-white/[0.14] dark:bg-[#08120e] dark:text-[#9cb2a9] dark:hover:text-emerald-300">
                                                        <flux:icon.face-smile class="size-3.5" aria-hidden="true" />
                                                        <span>+</span>
                                                    </button>

                                                    <div x-show="openReact" x-cloak
                                                        x-transition:enter="transition ease-out duration-150"
                                                        x-transition:enter-start="opacity-0 scale-95"
                                                        x-transition:enter-end="opacity-100 scale-100"
                                                        class="absolute bottom-full left-0 z-30 mb-1.5 flex items-center gap-1 rounded-sm border border-emerald-950/[0.12] bg-white p-1.5 dark:border-white/[0.12] dark:bg-[#0c1815]">
                                                        @foreach (\App\Models\CommunityPost::REACTION_EMOJIS as $reactionEmoji)
                                                            <button type="button"
                                                                wire:click="toggleReaction('{{ $post->getKey() }}', '{{ $reactionEmoji }}')"
                                                                @click="openReact = false"
                                                                class="grid size-7 place-items-center rounded-xs text-base transition-transform hover:scale-115 hover:bg-emerald-500/12 {{ $myReactionEmoji === $reactionEmoji ? 'bg-emerald-500/15 ring-1 ring-emerald-600/35 dark:ring-emerald-400/35' : '' }}">
                                                                {{ $reactionEmoji }}
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endauth
                                        </div>
                                    @endif
                                </div>

                                @auth
                                    <div class="flex flex-wrap items-center gap-2.5 text-xs sm:justify-end">
                                        @if ($isOwner || $canModerate)
                                            <button type="button" wire:click="startEditing('{{ $post->getKey() }}')"
                                                class="font-medium text-[#4f6d63] hover:text-emerald-700 dark:text-[#9cb2a9] dark:hover:text-emerald-300">
                                                {{ __('Modifier') }}
                                            </button>
                                        @endif
                                        @if ($canModerate)
                                            <button type="button" wire:click="togglePin('{{ $post->getKey() }}')"
                                                class="font-medium text-[#4f6d63] hover:text-emerald-700 dark:text-[#9cb2a9] dark:hover:text-emerald-300">
                                                {{ $post->is_pinned ? __('Désépingler') : __('Épingler') }}
                                            </button>
                                            <button type="button" wire:click="toggleLock('{{ $post->getKey() }}')"
                                                class="font-medium text-[#4f6d63] hover:text-amber-700 dark:text-[#9cb2a9] dark:hover:text-amber-300">
                                                {{ $post->is_locked ? __('Déverrouiller') : __('Verrouiller') }}
                                            </button>
                                        @endif
                                        @if (! $isOwner)
                                            <button type="button" wire:click="openReportPost('{{ $post->getKey() }}')"
                                                class="font-medium text-[#5c7d71] hover:text-amber-700 dark:text-[#8ea99e] dark:hover:text-amber-300">
                                                {{ __('Signaler') }}
                                            </button>
                                        @endif
                                        @if ($isOwner || $canModerate)
                                            <button type="button" x-data
                                                @click="$dispatch('gaudev-confirm', {
                                                    componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                    method: 'deletePost',
                                                    params: [@js((string) $post->getKey())],
                                                    kicker: @js(__('Publication communautaire')),
                                                    title: @js(__('Supprimer cette publication ?')),
                                                    message: @js(__('Cette publication et son fil de discussion associé seront retirés du fil public.')),
                                                    confirmLabel: @js(__('Supprimer')),
                                                    cancelLabel: @js(__('Annuler')),
                                                    variant: 'danger'
                                                })"
                                                class="font-medium text-rose-600 hover:underline dark:text-rose-400">
                                                {{ __('Supprimer') }}
                                            </button>
                                        @endif
                                    </div>
                                @endauth
                            </div>

                            @if ($isExpanded)
                                <div class="mt-4 border-t border-emerald-950/[0.08] pt-4 dark:border-white/[0.08]">
                                    <livewire:community.post-thread :post-id="$post->getKey()" :key="'community-thread-'.$post->getKey()" />
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="rounded-sm border border-dashed border-emerald-950/[0.14] bg-white px-6 py-12 text-center dark:border-white/[0.14] dark:bg-[#0c1815]">
                            <div class="mx-auto grid size-11 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400">
                                <flux:icon.chat-bubble-left-right class="size-5" />
                            </div>
                            <h2 class="mt-3 text-base font-semibold text-[#0b1f1a] dark:text-white">
                                {{ __('Aucune publication ne correspond à ces critères') }}
                            </h2>
                            <p class="mt-1 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                                {{ __('Lancez une nouvelle discussion ou réinitialisez vos filtres pour explorer tout le fil.') }}
                            </p>
                            @if ($tagFilter !== '' || $categoryFilter !== 'all' || $statusFilter !== 'all' || trim($search) !== '')
                                <flux:button type="button" size="sm" variant="outline" wire:click="resetFilters" class="mt-4 rounded-xs!">
                                    {{ __('Afficher toutes les publications') }}
                                </flux:button>
                            @endif
                        </div>
                    @endforelse
                </section>

                @if ($posts->hasPages())
                    <div>{{ $posts->links() }}</div>
                @endif

                {{-- Espaces de formation --}}
                <section class="w-full min-w-0 max-w-full rounded-sm border border-emerald-950/[0.08] bg-white p-4 sm:p-6 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Espaces de formation') }}</p>
                            <h2 class="mt-0.5 text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Des échanges liés à votre parcours') }}</h2>
                            <p class="mt-1 max-w-2xl text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Chaque formation dispose de son propre espace Q&R modéré par les formateurs.') }}</p>
                        </div>
                        <a href="{{ route('formations.index') }}" wire:navigate class="shrink-0 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Voir les formations →') }}</a>
                    </div>

                    <div class="mt-4 grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                        @forelse ($this->formations->take(6) as $formation)
                            <a wire:key="community-formation-{{ $formation->getKey() }}" href="{{ route('formations.show', $formation->slug) }}" wire:navigate
                                class="group flex w-full min-w-0 items-start gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 transition-colors hover:border-emerald-600/35 sm:p-3.5 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400">
                                    <flux:icon.academic-cap class="size-4" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block line-clamp-2 break-words text-sm font-semibold text-[#0b1f1a] group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">
                                        {{ $formation->localized('title') }}
                                    </span>
                                    <span class="mt-0.5 block line-clamp-2 break-words text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                                        {{ $formation->delivery_mode_label }}{{ filled($formation->localized('subtitle')) ? ' · '.$formation->localized('subtitle') : '' }}
                                    </span>
                                </span>
                            </a>
                        @empty
                            <div class="rounded-sm border border-dashed border-emerald-950/[0.14] p-5 text-xs text-[#4f6d63] dark:border-white/[0.14] dark:text-[#9cb2a9] sm:col-span-2">
                                {{ __('Aucune formation publiée pour le moment.') }}
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- Sidebar: Top Contributors, Trending Tags, Rules & Support --}}
            <aside class="space-y-5 xl:col-span-2 xl:grid xl:grid-cols-2 xl:items-start xl:gap-5 xl:space-y-0 2xl:col-span-1 2xl:block 2xl:space-y-5">
                @if ($this->topContributors->isNotEmpty())
                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <flux:icon.trophy class="size-4 text-amber-600 dark:text-amber-400" />
                                <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Top contributeurs') }}</h2>
                            </div>
                            <a href="{{ route('learners.index') }}" wire:navigate class="text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                {{ __('Tous') }}
                            </a>
                        </div>

                        <ul class="mt-4 space-y-2.5">
                            @foreach ($this->topContributors as $contributor)
                                @php
                                    $postsCount = (int) ($contributor->posts_count ?? 0);
                                    $likesSum = (int) ($contributor->received_likes_sum ?? 0);
                                @endphp
                                <li wire:key="community-contributor-{{ $contributor->getKey() }}"
                                    class="flex items-center justify-between gap-2.5 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] px-3 py-2 dark:border-white/[0.06] dark:bg-[#08120e]">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <x-user-avatar :user="$contributor" size="size-8" shape="rounded-xs" />
                                        <div class="min-w-0">
                                            @if ($contributor->public_learning_profile)
                                                <a href="{{ route('learners.show', $contributor) }}" wire:navigate
                                                    class="block truncate text-xs font-semibold text-[#0b1f1a] hover:text-emerald-700 hover:underline dark:text-white dark:hover:text-emerald-300">
                                                    {{ $contributor->name }}
                                                </a>
                                            @else
                                                <p class="truncate text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $contributor->name }}</p>
                                            @endif
                                            <p class="truncate text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                                {{ trans_choice(':count sujet|:count sujets', $postsCount, ['count' => $postsCount]) }} · {{ $likesSum }} ♥
                                            </p>
                                        </div>
                                    </div>
                                    @if ($contributor->canAccessTrainerDashboard())
                                        <flux:icon.check-badge class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" title="{{ __('Formateur vérifié') }}" />
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <div id="balises" class="scroll-mt-24">
                @if ($this->trendingTags->isNotEmpty())
                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <div class="flex items-center gap-2">
                            <flux:icon.hashtag class="size-4 text-emerald-600 dark:text-emerald-400" />
                            <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Sujets populaires') }}</h2>
                        </div>
                        <div class="mt-3.5 flex flex-wrap gap-1.5">
                            @foreach ($this->trendingTags as $tagName => $tagCount)
                                <button type="button" wire:click="setTagFilter('{{ $tagName }}')"
                                    class="inline-flex items-center gap-1 rounded-xs border px-2 py-1 font-mono text-[11px] transition-colors {{ $tagFilter === $tagName ? 'border-emerald-600/35 bg-emerald-500/10 font-semibold text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]' }}">
                                    <span>#{{ $tagName }}</span>
                                    <span class="text-[10px] opacity-65">{{ $tagCount }}</span>
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif
                </div>

            </aside>
        </div>

        <div class="mt-5 grid grid-cols-1 items-stretch gap-5 lg:grid-cols-2">
            <section class="flex h-full flex-col rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <span class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400">
                    <flux:icon.lifebuoy class="size-4" />
                </span>
                <h2 class="mt-3 text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Besoin d’une réponse officielle ?') }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Pour un souci de compte, d’accès ou de paiement, écrivez au support.') }}</p>
                <a href="{{ route('support') }}" wire:navigate class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                    {{ __('Contacter le support →') }}
                </a>
            </section>

            <section id="regles" class="scroll-mt-24 h-full rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <div class="flex items-center gap-2">
                    <flux:icon.shield-check class="size-4 text-emerald-600 dark:text-emerald-400" />
                    <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Charte de la communauté') }}</h2>
                </div>
                <ol class="mt-4 space-y-3.5">
                    @foreach ([
                        [__('Cherchez avant de poster'), __('Une question similaire dispose peut-être déjà d’une solution validée.')],
                        [__('Donnez du contexte'), __('Précisez la formation, votre code et ce que vous avez essayé.')],
                        [__('Validez les solutions'), __('Marquez la réponse qui vous a aidé pour orienter les prochains apprenants.')],
                        [__('Protégez vos données'), __('Ne partagez jamais de mots de passe ni de clés API.')],
                    ] as [$title, $description])
                        <li class="flex gap-2.5">
                            <span class="grid size-6 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/[0.08] font-mono text-xs font-semibold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                {{ $loop->iteration }}
                            </span>
                            <div>
                                <h3 class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $title }}</h3>
                                <p class="mt-0.5 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">{{ $description }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </main>

    {{-- Report Community Post Modal --}}
    <flux:modal wire:model="showPostReportModal" class="max-w-md rounded-sm!" x-on:close="$wire.cancelReportPost()">
        <form wire:submit="submitPostReport" class="space-y-4">
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                    <flux:icon.flag class="size-4" />
                </span>
                <div>
                    <flux:heading size="md">{{ __('Signaler cette publication') }}</flux:heading>
                    <flux:text class="mt-0.5 text-xs">{{ __('Le signalement sera transmis aux modérateurs pour examen.') }}</flux:text>
                </div>
            </div>

            <x-listbox-select
                wire:model="postReportReason"
                :value="$postReportReason"
                :label="__('Motif')"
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
                <flux:textarea wire:model="postReportDetails" rows="3" maxlength="500"
                    :placeholder="__('Expliquez brièvement le problème constaté…')" />
                <flux:error name="postReportDetails" />
            </flux:field>

            <div class="flex justify-end gap-2 pt-2">
                <flux:button type="button" variant="ghost" wire:click="cancelReportPost" class="rounded-xs!">
                    {{ __('Annuler') }}
                </flux:button>
                <flux:button type="submit" variant="primary" class="rounded-xs!">
                    {{ __('Envoyer le signalement') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
