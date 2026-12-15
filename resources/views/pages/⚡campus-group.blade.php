<?php

use App\Models\CampusGroup;
use App\Models\CampusGroupConversation;
use App\Models\CampusGroupInvitation;
use App\Models\CampusGroupUpdate;
use App\Models\CommunityPost;
use App\Models\CommunityModerationRule;
use App\Models\User;
use App\Notifications\CommunityMemberMentioned;
use App\Notifications\CampusUpdateNotification;
use App\Services\CommunityMentionResolver;
use App\Services\WebRiskUrlReputation;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url as UrlAttribute;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Groupe Campus')] #[Layout('layouts::app.sidebar')] class extends Component {
    use WithFileUploads;

    #[Locked]
    public string $groupId;

    #[UrlAttribute(as: 'onglet', except: 'posts')]
    public string $tab = 'posts';

    public string $postTitle = '';

    public string $postBody = '';

    public string $postCategory = CommunityPost::CATEGORY_DISCUSSION;

    /** @var array<int, string> */
    public array $postMentionedUserIds = [];

    public string $updateTitle = '';

    public string $updateBody = '';

    public string $eventStartsAt = '';

    public string $eventEndsAt = '';

    public string $eventFormat = 'online';

    public string $eventLocation = '';

    public bool $inviteAllMembers = false;

    public ?TemporaryUploadedFile $eventCover = null;

    public ?string $invitationUrl = null;

    public function mount(CampusGroup $group): void
    {
        $this->groupId = (string) $group->getKey();
        $this->authorizeGroupView();
        $this->setTab($this->tab);
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['posts', 'announcements', 'events', 'members', 'messages'], true), 404);

        if ($tab === 'messages') {
            abort_unless($this->group()->hasActiveMember($this->currentUser()), 403);
        }

        $this->tab = $tab;
    }

    public function joinGroup(): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->visibility === CampusGroup::VISIBILITY_PUBLIC && $group->is_active, 403);
        abort_unless($user->isCampusVerified(), 403, __('Votre statut Campus doit être vérifié pour rejoindre un groupe public.'));

        $membership = $group->members()->whereKey($user->getKey())->first();
        if ($membership && $membership->pivot->status !== 'rejected') {
            return;
        }

        $status = $group->join_policy === CampusGroup::JOIN_POLICY_APPROVAL ? 'pending' : 'active';
        $pivot = ['status' => $status, 'joined_at' => $status === 'active' ? now() : null];

        if ($membership) {
            $group->members()->updateExistingPivot($user->getKey(), $pivot);
        } else {
            $group->members()->attach($user->getKey(), $pivot);
        }

        Flux::toast(heading: $status === 'active' ? __('Groupe rejoint') : __('Demande envoyée'), text: $status === 'active' ? __('Vous avez maintenant accès au groupe.') : __('Un responsable doit approuver votre demande.'), variant: 'success');
    }

    public function leaveGroup(): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless((string) $group->created_by !== (string) $user->getKey(), 403, __('Le créateur doit transférer la gestion avant de quitter le groupe.'));
        abort_unless($group->hasActiveMember($user), 404);
        $group->members()->detach($user->getKey());
        Flux::toast(heading: __('Groupe quitté'), text: __('Vous pourrez le rejoindre à nouveau si les accès sont ouverts.'), variant: 'success');
    }

    public function addGroupMention(string $userId): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->canManage($user) || $group->hasActiveMember($user), 403);

        if ($userId === 'all') {
            return;
        }

        $mentionedUser = User::query()
            ->whereKey($userId)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->firstOrFail();

        abort_unless(
            $group->hasActiveMember($mentionedUser) || (string) $group->created_by === (string) $mentionedUser->getKey(),
            404,
        );

        $mentionedId = (string) $mentionedUser->getKey();
        if (! in_array($mentionedId, $this->postMentionedUserIds, true)) {
            $this->postMentionedUserIds[] = $mentionedId;
        }
    }

    public function createInvitationLink(): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->canManage($user) || ($group->is_active && $group->visibility === CampusGroup::VISIBILITY_PUBLIC && $group->hasActiveMember($user)), 403);

        $token = Str::random(64);
        $expiresAt = now()->addDays(7);
        CampusGroupInvitation::query()->create([
            'campus_group_id' => $group->getKey(),
            'created_by' => $user->getKey(),
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
            'max_uses' => 25,
        ]);

        $this->invitationUrl = URL::temporarySignedRoute('campus.group-invitations.show', $expiresAt, ['token' => $token]);

        Flux::toast(heading: __('Lien prêt à partager'), text: __('Ce lien expire dans sept jours et accepte jusqu’à 25 adhésions.'), variant: 'success');
    }

    public function publishPost(): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->canManage($user) || $group->hasActiveMember($user), 403);
        $rateLimitKey = 'campus-group-post:'.$group->getKey().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 6)) {
            $this->addError('postBody', __('Vous avez atteint la limite de publications. Réessayez dans une heure.'));

            return;
        }

        $validated = $this->validate([
            'postTitle' => ['required', 'string', 'min:3', 'max:180'],
            'postBody' => ['required', 'string', 'min:3', 'max:10000'],
            'postCategory' => ['required', Rule::in(array_keys(CommunityPost::categories()))],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'postTitle' => $validated['postTitle'],
            'postBody' => $validated['postBody'],
        ]);

        $post = $group->posts()->create([
            'user_id' => $user->getKey(),
            'category' => $validated['postCategory'],
            'title' => trim($validated['postTitle']),
            'body' => trim($validated['postBody']),
        ]);
        RateLimiter::hit($rateLimitKey, 3600);

        $mentionedUsers = app(CommunityMentionResolver::class)
            ->resolveUsers($post->body, $this->postMentionedUserIds)
            ->filter(fn (User $member): bool => $group->hasActiveMember($member) || (string) $group->created_by === (string) $member->getKey())
            ->values();
        $post->mentionedUsers()->sync($mentionedUsers->pluck('id')->all());

        $mentionsAllMembers = preg_match('/(?:^|\s)@all(?=$|\s|[.,;:!?])/iu', $post->body) === 1;
        $mentionedIds = $mentionedUsers->pluck('id')->map(fn ($id): string => (string) $id)->all();

        if ($mentionsAllMembers) {
            $this->notifyGroupMembers(
                $group,
                $user,
                __(':name a mentionné tous les membres de :group', ['name' => $user->name, 'group' => $group->name]),
                $post->title,
                'group_mention_all',
                'posts',
                ['post_id' => (string) $post->getKey()],
            );
        } else {
            $this->notifyGroupMembers(
                $group,
                $user,
                __('Nouvelle publication dans :group', ['group' => $group->name]),
                $post->title,
                'group_post',
                'posts',
                ['post_id' => (string) $post->getKey()],
                $mentionedIds,
            );

            $directMentions = $mentionedUsers->reject(fn (User $member): bool => (string) $member->getKey() === (string) $user->getKey());
            if ($directMentions->isNotEmpty()) {
                Notification::send($directMentions, new CommunityMemberMentioned($post, $user));
            }
        }

        $this->reset('postTitle', 'postBody', 'postMentionedUserIds');
        Flux::toast(heading: __('Publication partagée'), text: __('Votre message est maintenant visible dans le groupe.'), variant: 'success');
    }

    public function saveAnnouncement(): void
    {
        $this->saveGroupUpdate(CampusGroupUpdate::TYPE_ANNOUNCEMENT);
    }

    public function saveEvent(): void
    {
        $this->saveGroupUpdate(CampusGroupUpdate::TYPE_EVENT);
    }

    public function togglePostPin(string $postId): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->canManage($user), 403);
        $post = $group->posts()->findOrFail($postId);
        $post->update(['is_pinned' => !$post->is_pinned]);
    }

    public function deletePost(string $postId): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        $post = $group->posts()->findOrFail($postId);
        abort_unless($group->canManage($user) || (string) $post->user_id === (string) $user->getKey(), 403);
        $post->delete();
        Flux::toast(heading: __('Publication supprimée'), text: __('Elle a été retirée du fil du groupe.'), variant: 'success');
    }

    public function deleteUpdate(string $updateId): void
    {
        $group = $this->group();
        abort_unless($group->canManage($this->currentUser()), 403);
        $update = $group->updates()->findOrFail($updateId);
        if ($update->cover_path) {
            Storage::disk('local')->delete($update->cover_path);
            Storage::disk('public')->delete($update->cover_path);
        }
        $update->delete();
        Flux::toast(heading: __('Contenu supprimé'), text: __('L’annonce ou l’événement a été retiré du groupe.'), variant: 'success');
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $group = $this->group()->loadCount(['activeMembers', 'pendingMembers', 'posts', 'updates']);
        $user = $this->currentUser();
        $isManager = $group->canManage($user);
        $isMember = $group->hasActiveMember($user);

        $posts = $group
            ->posts()
            ->with(['user.media'])
            ->withCount(['comments as approved_comments_count' => fn(Builder $query): Builder => $query->where('status', 'approved')])
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(8, ['*'], 'groupPosts');

        $updates = $group
            ->updates()
            ->where('is_active', true)
            ->where('type', $this->tab === 'events' ? CampusGroupUpdate::TYPE_EVENT : CampusGroupUpdate::TYPE_ANNOUNCEMENT)
            ->with('author.media')
            ->when($this->tab === 'events', fn(Builder $query): Builder => $query->orderByRaw('event_starts_at IS NULL')->orderBy('event_starts_at'))
            ->latest()
            ->paginate(8, ['*'], 'groupUpdates');

        $members = $group->activeMembers()->with('media')->orderBy('users.name')->limit(24)->get();

        return [
            'group' => $group,
            'posts' => $posts,
            'updates' => $updates,
            'members' => $members,
            'isManager' => $isManager,
            'isMember' => $isMember,
            'canInvite' => $isManager || ($group->is_active && $group->visibility === CampusGroup::VISIBILITY_PUBLIC && $isMember),
            'postCategories' => CommunityPost::categories(),
            'eventFormats' => ['online' => __('En ligne'), 'in_person' => __('En présentiel'), 'hybrid' => __('Hybride')],
        ];
    }

    private function saveGroupUpdate(string $type): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->canManage($user), 403);
        $rateLimitKey = 'campus-group-update:'.$group->getKey().':'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 8)) {
            $this->addError('updateTitle', __('Vous avez atteint la limite de publications pour ce groupe. Réessayez plus tard.'));

            return;
        }

        $isEvent = $type === CampusGroupUpdate::TYPE_EVENT;
        $validated = $this->validate([
            'updateTitle' => ['required', 'string', 'min:3', 'max:180'],
            'updateBody' => ['required', 'string', 'min:3', 'max:5000'],
            'eventStartsAt' => [$isEvent ? 'required' : 'nullable', 'date', ...$isEvent ? ['after_or_equal:now'] : []],
            'eventEndsAt' => ['nullable', 'date', 'after:eventStartsAt'],
            'eventFormat' => [$isEvent ? 'required' : 'nullable', Rule::in(['online', 'in_person', 'hybrid'])],
            'eventLocation' => ['nullable', 'string', 'max:255'],
            'eventCover' => [$isEvent ? 'nullable' : 'prohibited', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'inviteAllMembers' => ['boolean'],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'updateTitle' => $validated['updateTitle'],
            'updateBody' => $validated['updateBody'],
            'eventLocation' => $validated['eventLocation'] ?? null,
        ]);

        $coverPath = $isEvent && $this->eventCover ? $this->eventCover->store('campus/groups/' . $group->getKey() . '/events', 'local') : null;

        $update = $group->updates()->create([
            'author_id' => $user->getKey(),
            'type' => $type,
            'title' => trim($validated['updateTitle']),
            'body' => trim($validated['updateBody']),
            'cover_path' => $coverPath,
            'event_starts_at' => $isEvent ? $validated['eventStartsAt'] : null,
            'event_ends_at' => $isEvent ? ($validated['eventEndsAt'] ?: null) : null,
            'event_format' => $isEvent ? $validated['eventFormat'] : null,
            'event_location' => $isEvent ? (trim((string) ($validated['eventLocation'] ?? '')) ?: null) : null,
            'invite_all_members' => $isEvent && (bool) $validated['inviteAllMembers'],
        ]);
        RateLimiter::hit($rateLimitKey, 3600);

        $updateType = $isEvent ? 'group_event' : 'group_announcement';
        $this->notifyGroupMembers(
            $group,
            $user,
            $isEvent
                ? __('Nouvel événement dans :group', ['group' => $group->name])
                : __('Nouvelle annonce dans :group', ['group' => $group->name]),
            $update->title,
            $updateType,
            $isEvent ? 'events' : 'announcements',
            ['update_id' => (string) $update->getKey()],
        );

        $this->reset('updateTitle', 'updateBody', 'eventStartsAt', 'eventEndsAt', 'eventLocation', 'eventCover', 'inviteAllMembers');
        $this->eventFormat = 'online';
        $this->tab = $isEvent ? 'events' : 'announcements';
        Flux::toast(heading: $isEvent ? __('Événement publié') : __('Annonce publiée'), text: __('Les membres actifs ont reçu une notification et le contenu est visible dans le groupe.'), variant: 'success');
    }

    private function group(): CampusGroup
    {
        $group = CampusGroup::query()->findOrFail($this->groupId);
        $user = $this->currentUser();
        abort_unless($group->canBeViewedBy($user), 403);

        return $group;
    }

    /** @return Collection<int, CampusGroupConversation> */
    #[Computed]
    public function groupConversations(): Collection
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->hasActiveMember($user), 403);

        return CampusGroupConversation::query()
            ->where('campus_group_id', $group->getKey())
            ->where(function (Builder $query) use ($user): void {
                $query->where('participant_one_id', $user->getKey())
                    ->orWhere('participant_two_id', $user->getKey());
            })
            ->where(function (Builder $participantsQuery) use ($group, $user): void {
                $participantsQuery
                    ->where(function (Builder $query) use ($group, $user): void {
                        $query->where('participant_one_id', $user->getKey())
                            ->whereHas('participantTwo', fn (Builder $participantQuery): Builder => $participantQuery
                                ->where('users.is_active', true)
                                ->whereNotNull('users.email_verified_at')
                                ->whereHas('campusGroups', fn (Builder $groupsQuery): Builder => $groupsQuery
                                    ->whereKey($group->getKey())
                                    ->where('campus_group_members.status', 'active')));
                    })
                    ->orWhere(function (Builder $query) use ($group, $user): void {
                        $query->where('participant_two_id', $user->getKey())
                            ->whereHas('participantOne', fn (Builder $participantQuery): Builder => $participantQuery
                                ->where('users.is_active', true)
                                ->whereNotNull('users.email_verified_at')
                                ->whereHas('campusGroups', fn (Builder $groupsQuery): Builder => $groupsQuery
                                    ->whereKey($group->getKey())
                                    ->where('campus_group_members.status', 'active')));
                    });
            })
            ->with([
                'participantOne.media',
                'participantTwo.media',
                'latestMessage.sender',
            ])
            ->withCount(['messages as unread_messages_count' => fn (Builder $query): Builder => $query
                ->where('sender_id', '!=', $user->getKey())
                ->whereNull('read_at')])
            ->orderByDesc('last_message_at')
            ->limit(50)
            ->get();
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

    /** @param array<string, string> $context
     *  @param array<int, string> $excludeUserIds
     */
    private function notifyGroupMembers(
        CampusGroup $group,
        User $author,
        string $title,
        string $message,
        string $updateType,
        string $tab,
        array $context = [],
        array $excludeUserIds = [],
    ): void {
        $recipients = $group->activeMembers()
            ->where('users.id', '!=', $author->getKey())
            ->when($excludeUserIds !== [], fn ($query) => $query->whereNotIn('users.id', $excludeUserIds))
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new CampusUpdateNotification(
            title: $title,
            message: $message,
            url: route('dashboard.community.groups.show', ['group' => $group->getKey(), 'onglet' => $tab]),
            updateType: $updateType,
            context: ['group_id' => (string) $group->getKey(), ...$context],
        ));
    }

    private function authorizeGroupView(): void
    {
        $this->group();
    }

    private function currentUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        return $user;
    }
};
?>

<flux:main
    x-data
    x-on:portfolio-notification-received.window="$wire.$refresh()"
    class="min-h-dvh min-w-0 bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-10">
    <div class="mx-auto w-full max-w-7xl space-y-5">
        <section class="overflow-hidden border border-[#d7e4dd] bg-white dark:border-white/10 dark:bg-[#0c1815]">
            <div class="relative">
                @if ($group->coverUrl())
                    <img src="{{ $group->coverUrl() }}"
                        alt="{{ __('Couverture du groupe :name', ['name' => $group->name]) }}"
                        class="h-44 w-full object-cover sm:h-64 lg:h-72" />
                @else
                    <div class="h-44 bg-linear-to-br from-emerald-700 via-teal-600 to-cyan-800 sm:h-64 lg:h-72"></div>
                @endif
                <div class="absolute inset-0 bg-linear-to-t from-black/60 via-black/10 to-transparent"></div>
                @if ($isManager)
                    <a href="{{ route('dashboard.community.manage', ['groupe' => $group->id, 'onglet' => 'groups']) }}"
                        wire:navigate
                        class="absolute right-4 top-4 inline-flex min-h-10 items-center gap-2 border border-white/25 bg-black/50 px-3 text-sm font-semibold text-white backdrop-blur-sm">
                        <flux:icon.adjustments-horizontal class="size-4" />{{ __('Gérer le groupe') }}
                    </a>
                @endif
                <div class="absolute inset-x-0 bottom-0 flex flex-wrap items-end justify-between gap-4 p-4 sm:p-7">
                    <div class="flex min-w-0 items-end gap-3 sm:gap-4">
                        @if ($group->avatarUrl())
                            <img src="{{ $group->avatarUrl() }}"
                                alt="{{ __('Avatar du groupe :name', ['name' => $group->name]) }}"
                                class="size-16 shrink-0 border-2 border-white object-cover sm:size-20" />
                        @else
                            <span
                                class="grid size-16 shrink-0 place-items-center border-2 border-white bg-emerald-100 text-2xl font-bold text-emerald-800 sm:size-20 sm:text-3xl">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0 text-white">
                            <div class="flex flex-wrap gap-2">
                                <flux:badge
                                    :color="$group->visibility === \App\Models\CampusGroup::VISIBILITY_PUBLIC ? 'emerald' : 'zinc'"
                                    icon="{{ $group->visibility === \App\Models\CampusGroup::VISIBILITY_PUBLIC ? 'globe-alt' : 'lock-closed' }}">
                                    {{ $group->visibility === \App\Models\CampusGroup::VISIBILITY_PUBLIC ? __('Groupe public') : __('Groupe privé') }}
                                </flux:badge>
                                @if ($group->join_policy === \App\Models\CampusGroup::JOIN_POLICY_APPROVAL)
                                    <flux:badge color="amber" icon="shield-check">{{ __('Sur demande') }}</flux:badge>
                                @endif
                            </div>
                            <h1 class="mt-2 wrap-break-word text-xl font-bold sm:text-3xl">{{ $group->name }}</h1>
                            <p class="mt-1 text-sm text-white/80">{{ number_format($group->active_members_count) }}
                                {{ __('membres') }}</p>
                        </div>
                    </div>
                    <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                        @if ($canInvite)
                            <flux:button type="button" wire:click="createInvitationLink" variant="primary"
                                icon="user-plus" wire:loading.attr="disabled" wire:target="createInvitationLink">
                                {{ __('Inviter') }}</flux:button>
                        @endif
                        @if (!$isMember && !$isManager && $group->visibility === \App\Models\CampusGroup::VISIBILITY_PUBLIC && $group->is_active)
                            @if (auth()->user()->isCampusVerified())
                                <flux:button type="button" wire:click="joinGroup" variant="outline"
                                    class="border-white/60 bg-black/30 text-white hover:bg-black/50">
                                    {{ $group->join_policy === \App\Models\CampusGroup::JOIN_POLICY_APPROVAL ? __('Demander à rejoindre') : __('Rejoindre') }}
                                </flux:button>
                            @else
                                <flux:button :href="route('dashboard.campus', ['tab' => 'groups'])" variant="outline"
                                    class="border-white/60 bg-black/30 text-white hover:bg-black/50">
                                    {{ __('Vérifier mon profil Campus') }}</flux:button>
                            @endif
                        @elseif ($isMember && (string) $group->created_by !== (string) auth()->id())
                            <flux:button type="button" wire:click="leaveGroup"
                                wire:confirm="{{ __('Quitter ce groupe ?') }}" variant="outline"
                                class="border-white/60 bg-black/30 text-white hover:bg-black/50">{{ __('Quitter') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            </div>

            <div
                class="grid gap-3 border-t border-[#d7e4dd] p-4 dark:border-white/10 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:px-7">
                <p class="min-w-0 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">
                    {{ $group->description ?: __('Un espace pour apprendre, partager et avancer ensemble.') }}</p>
                <div class="grid grid-cols-3 gap-2 text-center sm:min-w-72">
                    <div class="border border-[#d7e4dd] px-2 py-2 dark:border-white/10">
                        <p class="text-lg font-bold tabular-nums">{{ number_format($group->posts_count) }}</p>
                        <p class="text-[11px] text-[#64776f] dark:text-[#91a89f]">{{ __('posts') }}</p>
                    </div>
                    <div class="border border-[#d7e4dd] px-2 py-2 dark:border-white/10">
                        <p class="text-lg font-bold tabular-nums">{{ number_format($group->updates_count) }}</p>
                        <p class="text-[11px] text-[#64776f] dark:text-[#91a89f]">{{ __('annonces') }}</p>
                    </div>
                    <div class="border border-[#d7e4dd] px-2 py-2 dark:border-white/10">
                        <p class="text-lg font-bold tabular-nums">{{ number_format($group->active_members_count) }}</p>
                        <p class="text-[11px] text-[#64776f] dark:text-[#91a89f]">{{ __('membres') }}</p>
                    </div>
                </div>
            </div>
        </section>

        @if ($invitationUrl)
            <flux:callout variant="success" icon="link" :heading="__('Votre lien d’invitation est prêt')">
                <flux:callout.text>
                    {{ __('Envoyez ce lien à une personne déjà inscrite ou à quelqu’un qui découvrira GauDev. Il expire après sept jours ou 25 adhésions.') }}
                </flux:callout.text>
                <div class="mt-3 flex min-w-0 flex-col gap-2 sm:flex-row" x-data="{ copied: false }">
                    <input readonly value="{{ $invitationUrl }}"
                        class="min-w-0 flex-1 border border-emerald-700/20 bg-white px-3 py-2 text-xs text-[#345448] dark:border-white/10 dark:bg-[#08120f] dark:text-[#d3e5dd]"
                        aria-label="{{ __('Lien d’invitation') }}" />
                    <flux:button type="button" variant="outline" icon="clipboard"
                        x-on:click="navigator.clipboard.writeText($el.parentElement.querySelector('input').value).then(() => copied = true)">
                        {{ __('Copier le lien') }}</flux:button>
                </div>
            </flux:callout>
        @endif

        @if (!$group->is_active)
            <flux:callout variant="warning" icon="pause-circle"
                :heading="__('Les nouvelles adhésions sont suspendues.')">
                <flux:callout.text>
                    {{ __('Le groupe reste accessible à ses membres et responsables. Les personnes invitées ne peuvent pas le rejoindre pour le moment.') }}
                </flux:callout.text>
            </flux:callout>
        @endif

        <nav class="flex min-w-0 gap-1 overflow-x-auto border-b border-[#d7e4dd] dark:border-white/10"
            aria-label="{{ __('Sections du groupe') }}">
            @php($groupTabs = ['posts' => ['label' => __('Publications'), 'icon' => 'chat-bubble-left-right'], 'announcements' => ['label' => __('Annonces'), 'icon' => 'megaphone'], 'events' => ['label' => __('Événements'), 'icon' => 'calendar-days'], 'members' => ['label' => __('Membres'), 'icon' => 'users']])
            @if ($isMember)
                @php($groupTabs['messages'] = ['label' => __('Messages'), 'icon' => 'chat-bubble-left-right'])
            @endif
            @foreach ($groupTabs as $key => $meta)
                <button type="button" wire:click="setTab('{{ $key }}')" @class([
                    'inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3 text-sm font-semibold',
                    'border-emerald-600 text-emerald-800 dark:text-emerald-300' =>
                        $tab === $key,
                    'border-transparent text-[#64776f] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:text-white' =>
                        $tab !== $key,
                ])>
                    <flux:icon :name="$meta['icon']" class="size-4" />{{ $meta['label'] }}
                </button>
            @endforeach
        </nav>

        @if ($tab === 'posts')
            <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <section class="min-w-0 space-y-4">
                    @if ($isMember || $isManager)
                        <form wire:submit="publishPost"
                            class="border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815] sm:p-5">
                            <div class="flex items-center gap-3"><x-user-avatar :user="auth()->user()" size="size-10"
                                    shape="rounded-full" :alt="auth()->user()->name" />
                                <div>
                                    <h2 class="font-semibold">{{ __('Exprimez-vous dans le groupe') }}</h2>
                                    <p class="text-xs text-[#64776f] dark:text-[#91a89f]">
                                        {{ __('Partagez une question, une ressource ou un projet avec les membres.') }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                                <flux:input wire:model="postTitle" :label="__('Titre')" maxlength="180"
                                    :placeholder="__('Quel sujet souhaitez-vous partager ?')" />
                                <flux:select wire:model="postCategory" :label="__('Type de publication')">
                                    @foreach ($postCategories as $value => $label)
                                        <flux:select.option :value="$value">{{ $label }}
                                        </flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>
                            @if ($this->activeModerationRules->isNotEmpty())
                                <flux:callout class="mt-3" variant="secondary" icon="shield-check" :heading="__('Règles de publication du groupe')">
                                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                                        @foreach ($this->activeModerationRules as $rule)
                                            <li><strong>{{ $rule->name }} :</strong> {{ $rule->description }}</li>
                                        @endforeach
                                    </ul>
                                    <flux:callout.text class="mt-2">{{ __('Un signalement automatique est transmis aux responsables pour examen. Le contenu reste visible jusqu’à une décision de modération.') }}</flux:callout.text>
                                </flux:callout>
                            @endif
                            <x-community.composer-textarea
                                wire:model="postBody"
                                :mention-group-id="$group->getKey()"
                                :label="__('Votre message')"
                                rows="4"
                                maxlength="10000"
                                class="mt-3"
                                :placeholder="__('Partagez une question, une ressource ou tapez @ pour mentionner un membre du groupe…')"
                                :hint="__('Les suggestions sont limitées aux membres de ce groupe.')"
                                x-on:member-mentioned="$wire.addGroupMention($event.detail.member.id)"
                            />
                            <div class="mt-3 flex justify-end">
                                <flux:button type="submit" variant="primary" icon="paper-airplane"
                                    wire:loading.attr="disabled" wire:target="publishPost">
                                    {{ __('Publier dans le groupe') }}</flux:button>
                            </div>
                        </form>
                    @elseif ($group->visibility === \App\Models\CampusGroup::VISIBILITY_PUBLIC)
                        <flux:callout variant="secondary" icon="lock-closed"
                            :heading="__('Rejoignez le groupe pour publier.')">
                            <flux:callout.text>{{ __('Les publications sont réservées aux membres actifs.') }}
                            </flux:callout.text>
                        </flux:callout>
                    @endif

                    @forelse ($posts as $post)
                        <article wire:key="campus-group-post-{{ $post->id }}"
                            class="min-w-0 border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815] sm:p-5">
                            <header class="flex min-w-0 items-start gap-3">
                                <x-user-avatar :user="$post->user" size="size-10" shape="rounded-full"
                                    :alt="$post->user?->name ?? __('Membre')" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="wrap-break-word font-semibold">{{ $post->title }}</h3>
                                        @if ($post->is_pinned)
                                            <flux:badge color="amber" size="sm" icon="bookmark">
                                                {{ __('Épinglée') }}
                                            </flux:badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">
                                        {{ $post->user?->name ?? __('Membre') }} ·
                                        {{ $post->created_at?->diffForHumans() }}</p>
                                </div>
                                @if ($isManager || (string) $post->user_id === (string) auth()->id())
                                    <flux:dropdown>
                                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal"
                                            aria-label="{{ __('Actions de publication') }}" />
                                        <flux:menu>
                                            @if ($isManager)
                                                <flux:menu.item wire:click="togglePostPin('{{ $post->id }}')"
                                                    icon="bookmark">
                                                    {{ $post->is_pinned ? __('Désépingler') : __('Épingler') }}
                                                </flux:menu.item>
                                            @endif
                                            <flux:menu.item wire:click="deletePost('{{ $post->id }}')"
                                                wire:confirm="{{ __('Supprimer cette publication ?') }}"
                                                icon="trash" variant="danger">{{ __('Supprimer') }}
                                            </flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                @endif
                            </header>
                            <p
                                class="mt-4 whitespace-pre-line wrap-break-word text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">
                                {{ $post->body }}</p>
                            <div class="mt-4 border-t border-[#e4eee9] pt-3 dark:border-white/10">
                                <flux:badge size="sm" color="zinc">
                                    {{ $postCategories[$post->category] ?? __('Discussion') }}</flux:badge><span
                                    class="ml-2 text-xs text-[#64776f] dark:text-[#91a89f]">{{ $post->approved_comments_count }}
                                    {{ __('réponses') }}</span>
                            </div>
                            @if ($isMember || $isManager)
                                <div class="mt-4">
                                    <livewire:comments.comments commentableType="App\Models\CommunityPost"
                                        :commentableId="$post->id" :key="'campus-group-comments-' . $post->id" />
                                </div>
                            @endif
                        </article>
                    @empty
                        <flux:callout variant="secondary" icon="chat-bubble-left-right"
                            :heading="__('Le fil du groupe est encore vide.')">
                            <flux:callout.text>
                                {{ __('Lancez la discussion en partageant une idée, une question ou une avancée.') }}
                            </flux:callout.text>
                        </flux:callout>
                    @endforelse
                    <div>{{ $posts->links() }}</div>
                </section>

                <aside class="space-y-4">
                    @if ($isManager)
                        <section class="border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815]">
                            <p
                                class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">
                                {{ __('Animation du groupe') }}</p>
                            <h2 class="mt-2 text-lg font-semibold">{{ __('Publier une annonce') }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">
                                {{ __('Partagez une information importante avec tous les membres.') }}</p>
                            <form wire:submit="saveAnnouncement" class="mt-4 space-y-3">
                                <flux:input wire:model="updateTitle" :label="__('Titre de l’annonce')"
                                    maxlength="180" />
                                <flux:textarea wire:model="updateBody" :label="__('Détails')" rows="3"
                                    maxlength="5000" />
                                <flux:button type="submit" variant="outline" icon="megaphone" class="w-full">
                                    {{ __('Publier l’annonce') }}</flux:button>
                            </form>
                        </section>
                        <section class="border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815]">
                            <h2 class="text-lg font-semibold">{{ __('Créer un événement') }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">
                                {{ __('Programmez un atelier, une rencontre ou une session en ligne.') }}</p>
                            <form wire:submit="saveEvent" class="mt-4 space-y-3">
                                <flux:input wire:model="updateTitle" :label="__('Nom de l’événement')"
                                    maxlength="180" />
                                <flux:input wire:model="eventStartsAt" type="datetime-local"
                                    :label="__('Date et heure de début')" />
                                <flux:input wire:model="eventEndsAt" type="datetime-local"
                                    :label="__('Date et heure de fin')" />
                                <flux:select wire:model="eventFormat" :label="__('Format')">
                                    @foreach ($eventFormats as $value => $label)
                                        <flux:select.option :value="$value">{{ $label }}
                                        </flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:input wire:model="eventLocation" :label="__('Lieu ou lien de visioconférence')"
                                    maxlength="255" />
                                <flux:textarea wire:model="updateBody" :label="__('Détails de l’événement')"
                                    rows="3" maxlength="5000" />
                                <label class="block text-sm font-medium">{{ __('Image de couverture') }}<input
                                        wire:model="eventCover" type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="mt-2 block w-full text-sm file:mr-3 file:border file:border-[#d7e4dd] file:bg-[#f8fbf9] file:px-3 file:py-2 dark:file:border-white/10 dark:file:bg-[#08120f]" /></label>
                                @error('eventCover')
                                    <p class="text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                @enderror
                                <flux:checkbox wire:model="inviteAllMembers"
                                    :label="__('Notifier tous les membres actifs du groupe')" />
                                <flux:button type="submit" variant="primary" icon="calendar-days" class="w-full">
                                    {{ __('Créer l’événement') }}</flux:button>
                            </form>
                        </section>
                    @endif
                    <section class="border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815]">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-semibold">{{ __('Membres actifs') }}</h2><button type="button"
                                wire:click="setTab('members')"
                                class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Voir tous') }}</button>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($members->take(12) as $member)
                                <span wire:key="group-member-avatar-{{ $member->id }}"
                                    title="{{ $member->name }}"><x-user-avatar :user="$member" size="size-10"
                                        shape="rounded-full" :alt="$member->name" /></span>
                            @endforeach
                            @if ($members->isEmpty())
                                <p class="text-sm text-[#64776f] dark:text-[#91a89f]">
                                    {{ __('Aucun membre actif pour le moment.') }}</p>
                            @endif
                        </div>
                    </section>
                </aside>
            </div>
        @elseif ($tab === 'messages')
            <section class="min-w-0 border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815] sm:p-6">
                <header class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Échanges privés') }}</p>
                        <h2 class="mt-1 text-2xl font-bold">{{ __('Vos conversations') }}</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Chaque fil est accessible uniquement aux deux membres concernés, tant qu’ils restent membres actifs du groupe.') }}</p>
                    </div>
                    <flux:button type="button" wire:click="setTab('members')" variant="primary" icon="user-plus">{{ __('Contacter un membre') }}</flux:button>
                </header>
                <div class="mt-5 divide-y divide-[#e4eee9] dark:divide-white/10">
                    @forelse ($this->groupConversations as $conversation)
                        @php($conversationMember = $conversation->otherParticipant(auth()->user()))
                        @if ($conversationMember)
                            <a wire:key="campus-group-conversation-{{ $conversation->getKey() }}"
                                href="{{ route('dashboard.community.groups.messages.show', ['group' => $group->getKey(), 'member' => $conversationMember->getKey()]) }}"
                                wire:navigate
                                class="flex min-w-0 items-center gap-3 py-4 transition-colors hover:bg-emerald-50/70 dark:hover:bg-white/[.03]">
                                <x-user-avatar :user="$conversationMember" size="size-11" shape="rounded-full" :alt="$conversationMember->name" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="truncate font-semibold">{{ $conversationMember->name }}</h3>
                                        @if ($conversation->unread_messages_count > 0)
                                            <flux:badge color="emerald" size="sm">{{ $conversation->unread_messages_count }} {{ __('non lu(s)') }}</flux:badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 truncate text-sm text-[#64776f] dark:text-[#91a89f]">{{ $conversation->latestMessage?->body ?? __('Conversation ouverte') }}</p>
                                </div>
                                <div class="hidden shrink-0 text-right sm:block">
                                    <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ $conversation->last_message_at?->diffForHumans() }}</p>
                                    <flux:icon.chevron-right class="ml-auto mt-2 size-4 text-emerald-700 dark:text-emerald-300" />
                                </div>
                            </a>
                        @endif
                    @empty
                        <flux:callout class="mt-5" variant="secondary" icon="chat-bubble-left-right" :heading="__('Aucune conversation pour le moment.')">
                            <flux:callout.text>{{ __('Ouvrez l’onglet Membres et choisissez la personne que vous souhaitez contacter en privé.') }}</flux:callout.text>
                        </flux:callout>
                    @endforelse
                </div>
            </section>
        @elseif (in_array($tab, ['announcements', 'events'], true))
            <section class="space-y-4">
                <header class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p
                            class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">
                            {{ $tab === 'events' ? __('Agenda du groupe') : __('Actualités du groupe') }}</p>
                        <h2 class="mt-1 text-2xl font-bold">
                            {{ $tab === 'events' ? __('Événements') : __('Annonces') }}</h2>
                    </div>
                    @if ($isManager)
                        <flux:button type="button" wire:click="setTab('posts')" variant="primary"
                            :icon="$tab === 'events' ? 'calendar-days' : 'megaphone'">
                            {{ $tab === 'events' ? __('Créer un événement') : __('Créer une annonce') }}</flux:button>
                    @endif
                </header>
                @forelse ($updates as $update)
                    <article wire:key="campus-group-update-{{ $update->id }}"
                        class="grid min-w-0 overflow-hidden border border-[#d7e4dd] bg-white dark:border-white/10 dark:bg-[#0c1815] sm:grid-cols-[14rem_minmax(0,1fr)]">
                        @if ($update->coverUrl())
                            <img src="{{ $update->coverUrl() }}"
                                alt="{{ __('Illustration :title', ['title' => $update->title]) }}"
                            class="h-44 w-full object-cover sm:h-full" />@else<div
                                class="grid min-h-28 place-items-center bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-300">
                                <flux:icon
                                    :name="$update->type === \App\Models\CampusGroupUpdate::TYPE_EVENT ? 'calendar-days' : 'megaphone'"
                                    class="size-9" />
                            </div>
                        @endif
                        <div class="min-w-0 p-4 sm:p-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <flux:badge
                                    :color="$update->type === \App\Models\CampusGroupUpdate::TYPE_EVENT ? 'blue' : 'emerald'">
                                    {{ $update->type === \App\Models\CampusGroupUpdate::TYPE_EVENT ? __('Événement') : __('Annonce') }}
                                </flux:badge>
                                @if ($isManager)
                                    <flux:button type="button" wire:click="deleteUpdate('{{ $update->id }}')"
                                        wire:confirm="{{ __('Retirer ce contenu du groupe ?') }}" variant="ghost"
                                        color="red" size="sm" icon="trash">{{ __('Retirer') }}
                                    </flux:button>
                                @endif
                            </div>
                            <h3 class="mt-3 break-words text-xl font-bold">{{ $update->title }}</h3>
                            @if ($update->type === \App\Models\CampusGroupUpdate::TYPE_EVENT)
                                <div
                                    class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm font-semibold text-emerald-800 dark:text-emerald-300">
                                    <span>{{ $update->event_starts_at?->translatedFormat('l d F Y · H:i') }}</span>
                                    @if ($update->event_ends_at)
                                        <span>{{ __('jusqu’à :date', ['date' => $update->event_ends_at->translatedFormat('H:i')]) }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-[#64776f] dark:text-[#91a89f]">
                                    {{ $eventFormats[$update->event_format] ?? __('Format à confirmer') }}@if ($update->event_location)
                                        · {{ $update->event_location }}
                                    @endif
                                </p>
                            @endif
                            <p
                                class="mt-3 whitespace-pre-line break-words text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">
                                {{ $update->body }}</p>
                            <p class="mt-4 text-xs text-[#64776f] dark:text-[#91a89f]">
                                {{ __('Publié par :name · :date', ['name' => $update->author?->name ?? __('Responsable du groupe'), 'date' => $update->created_at?->translatedFormat('d M Y · H:i')]) }}
                            </p>
                        </div>
                    </article>
                @empty
                    <flux:callout variant="secondary" :icon="$tab === 'events' ? 'calendar-days' : 'megaphone'"
                        :heading="$tab === 'events' ? __('Aucun événement programmé pour le moment.') : __(
                            'Aucune annonce publiée pour le moment.')">
                        <flux:callout.text>
                            {{ $isManager ? __('Vous pouvez ajouter les premières informations depuis le fil du groupe.') : __('Les nouvelles publications apparaîtront ici.') }}
                        </flux:callout.text>
                    </flux:callout>
                @endforelse
                <div>{{ $updates->links() }}</div>
            </section>
        @else
            <section class="border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815] sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p
                            class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">
                            {{ __('Réseau Campus') }}</p>
                        <h2 class="mt-1 text-2xl font-bold">{{ __('Membres du groupe') }}</h2>
                    </div>
                    <flux:badge color="emerald" icon="users">{{ number_format($group->active_members_count) }}
                        {{ __('actifs') }}</flux:badge>
                </div>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($members as $member)
                        <article wire:key="campus-group-member-card-{{ $member->id }}"
                            class="flex min-w-0 items-center gap-3 border border-[#d7e4dd] bg-[#f8fbf9] p-3 dark:border-white/10 dark:bg-[#08120f]">
                            <x-user-avatar :user="$member" size="size-11" shape="rounded-full" :alt="$member->name" />
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate font-semibold">{{ $member->name }}</h3>
                                <p class="truncate text-xs text-[#64776f] dark:text-[#91a89f]">
                                    {{ $member->professional_title ?: ($member->campus_university ?: __('Membre GauDev')) }}
                                </p>
                            </div>
                            @if ($isMember && (string) $member->getKey() !== (string) auth()->id())
                                <flux:button :href="route('dashboard.community.groups.messages.show', ['group' => $group->getKey(), 'member' => $member->getKey()])" wire:navigate variant="outline" size="sm" icon="chat-bubble-left-right" aria-label="{{ __('Écrire à :name', ['name' => $member->name]) }}">
                                    {{ __('Message') }}
                                </flux:button>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-[#64776f] dark:text-[#91a89f]">
                            {{ __('Aucun membre actif pour le moment.') }}</p>
                    @endforelse
                </div>
                @if ($group->pending_members_count > 0 && $isManager)
                    <flux:callout class="mt-5" variant="warning" icon="clock"
                        :heading="__(' :count demande(s) attend(ent) votre validation.', ['count' => $group->pending_members_count])">
                        <flux:callout.text>
                            {{ __('Les demandes et la gestion complète des membres sont disponibles dans le centre de gestion communautaire.') }}
                        </flux:callout.text>
                        <flux:button
                            :href="route('dashboard.community.manage', ['groupe' => $group->id, 'onglet' => 'groups'])"
                            variant="outline" size="sm" class="mt-2">{{ __('Gérer les membres') }}
                        </flux:button>
                    </flux:callout>
                @endif
            </section>
        @endif
    </div>
</flux:main>
