<?php

use App\Models\CampusGroup;
use App\Support\SearchTerm;
use App\Models\CampusGroupConversation;
use App\Models\CampusGroupInvitation;
use App\Models\CampusGroupUpdate;
use App\Models\CampusGroupMessage;
use App\Models\CampusGroupResource;
use App\Models\CampusGroupActivityLog;
use App\Models\CommunityPost;
use App\Models\CommunityModerationRule;
use App\Models\User;
use App\Notifications\CommunityMemberMentioned;
use App\Notifications\CampusUpdateNotification;
use App\Services\CommunityMentionResolver;
use App\Services\WebRiskUrlReputation;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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

    public ?string $postTopicId = null;

    /** @var array<int, string> */
    public array $postMentionedUserIds = [];

    public string $updateTitle = '';

    public string $updateBody = '';

    public string $eventStartsAt = '';

    public string $eventEndsAt = '';

    public string $eventFormat = 'online';

    public string $eventLocation = '';

    public bool $inviteAllMembers = false;

    public string $resourceTitle = '';

    public string $resourceDescription = '';

    public string $resourceUrl = '';

    public ?TemporaryUploadedFile $eventCover = null;

    public ?string $invitationUrl = null;

    public bool $showInviteMembersModal = false;

    public string $inviteSearch = '';

    /** @var array<int, string> */
    public array $selectedInviteeIds = [];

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
        abort_unless($group->is_active && ($group->canManage($user) || ($group->visibility === CampusGroup::VISIBILITY_PUBLIC && $group->hasActiveMember($user))), 403);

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
        $this->showInviteMembersModal = false;

        Flux::toast(heading: __('Lien prêt à partager'), text: __('Ce lien expire dans sept jours et accepte jusqu’à 25 adhésions.'), variant: 'success');
    }

    public function openInviteModal(): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->is_active && ($group->canManage($user) || ($group->visibility === CampusGroup::VISIBILITY_PUBLIC && $group->hasActiveMember($user))), 403);

        $this->resetValidation();
        $this->inviteSearch = '';
        $this->selectedInviteeIds = [];
        $this->showInviteMembersModal = true;
    }

    public function toggleInvitee(string $inviteeId): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->is_active && ($group->canManage($user) || ($group->visibility === CampusGroup::VISIBILITY_PUBLIC && $group->hasActiveMember($user))), 403);
        abort_unless($this->eligibleInviteesQuery($group, $user)->whereKey($inviteeId)->exists(), 404);

        $inviteeId = (string) $inviteeId;
        $selectedIds = array_values(array_unique(array_map('strval', $this->selectedInviteeIds)));

        if (in_array($inviteeId, $selectedIds, true)) {
            $this->selectedInviteeIds = array_values(array_diff($selectedIds, [$inviteeId]));

            return;
        }

        if (count($selectedIds) >= 10) {
            $this->addError('selectedInviteeIds', __('Vous pouvez inviter jusqu’à dix personnes à la fois.'));

            return;
        }

        $this->resetValidation('selectedInviteeIds');
        $this->selectedInviteeIds = [...$selectedIds, $inviteeId];
    }

    public function sendGroupInvitations(): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->is_active && ($group->canManage($user) || ($group->visibility === CampusGroup::VISIBILITY_PUBLIC && $group->hasActiveMember($user))), 403);

        $validated = $this->validate([
            'selectedInviteeIds' => ['required', 'array', 'min:1', 'max:10'],
            'selectedInviteeIds.*' => ['required', 'uuid', 'distinct'],
        ]);

        $rateLimitKey = 'campus-group-invitations:'.$group->getKey().':'.$user->getKey();
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $this->addError('selectedInviteeIds', __('Vous avez atteint la limite d’invitations. Réessayez dans une heure.'));

            return;
        }

        $expiresAt = now()->addDays(7);
        $selectedIds = array_map('strval', $validated['selectedInviteeIds']);
        $createdInvitations = DB::transaction(function () use ($group, $user, $selectedIds, $expiresAt): ?array {
            $lockedGroup = CampusGroup::query()->lockForUpdate()->findOrFail($group->getKey());
            abort_unless(
                $lockedGroup->is_active && ($lockedGroup->canManage($user) || ($lockedGroup->visibility === CampusGroup::VISIBILITY_PUBLIC && $lockedGroup->hasActiveMember($user))),
                403,
            );

            $invitees = $this->eligibleInviteesQuery($lockedGroup, $user)
                ->whereKey($selectedIds)
                ->orderBy('users.id')
                ->lockForUpdate()
                ->get();

            if ($invitees->count() !== count($selectedIds)) {
                return null;
            }

            $invitations = [];

            foreach ($invitees as $invitee) {
                $token = Str::random(64);
                $invitation = $lockedGroup->invitations()->create([
                    'created_by' => $user->getKey(),
                    'invited_user_id' => $invitee->getKey(),
                    'token_hash' => hash('sha256', $token),
                    'expires_at' => $expiresAt,
                    'max_uses' => 1,
                ]);

                $invitations[] = [
                    'invitee' => $invitee,
                    'invitation' => $invitation,
                    'url' => URL::temporarySignedRoute('campus.group-invitations.show', $expiresAt, ['token' => $token]),
                ];
            }

            return $invitations;
        });

        if ($createdInvitations === null) {
            $this->addError('selectedInviteeIds', __('La sélection a changé. Actualisez-la avant d’envoyer les invitations.'));

            return;
        }

        foreach ($createdInvitations as $createdInvitation) {
            /** @var User $invitee */
            $invitee = $createdInvitation['invitee'];
            /** @var CampusGroupInvitation $invitation */
            $invitation = $createdInvitation['invitation'];

            $invitee->notify(new CampusUpdateNotification(
                __('Invitation au groupe :group', ['group' => $group->name]),
                __(':name vous invite à rejoindre le groupe :group.', ['name' => $user->name, 'group' => $group->name]),
                $createdInvitation['url'],
                'group_invitation',
                ['group_id' => (string) $group->getKey(), 'invitation_id' => (string) $invitation->getKey()],
            ));
        }

        RateLimiter::hit($rateLimitKey, 3600);
        $invitedCount = count($createdInvitations);
        $this->selectedInviteeIds = [];
        $this->showInviteMembersModal = false;

        Flux::toast(
            heading: __('Invitations envoyées'),
            text: __(':count membre(s) recevra/recevront une invitation personnelle valable sept jours.', ['count' => $invitedCount]),
            variant: 'success',
        );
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
            'postTopicId' => [
                'nullable',
                'uuid',
                Rule::exists('campus_group_topics', 'id')->where('campus_group_id', $group->getKey()),
            ],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'postTitle' => $validated['postTitle'],
            'postBody' => $validated['postBody'],
        ]);

        $post = $group->posts()->create([
            'user_id' => $user->getKey(),
            'campus_group_topic_id' => $validated['postTopicId'],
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

        $this->reset('postTitle', 'postBody', 'postTopicId', 'postMentionedUserIds');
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

    public function createGroupResource(): void
    {
        $group = $this->group();
        $user = $this->currentUser();
        abort_unless($group->canManage($user), 403);
        $validated = $this->validate([
            'resourceTitle' => ['required', 'string', 'min:3', 'max:180'],
            'resourceDescription' => ['nullable', 'string', 'max:2000'],
            'resourceUrl' => ['nullable', 'url', 'max:255'],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'resourceTitle' => $validated['resourceTitle'],
            'resourceDescription' => $validated['resourceDescription'] ?? null,
            'resourceUrl' => $validated['resourceUrl'] ?? null,
        ], omitQueryAndFragment: true);

        $resource = $group->resources()->create([
            'author_id' => $user->getKey(),
            'title' => Str::squish($validated['resourceTitle']),
            'description' => filled($validated['resourceDescription'] ?? null)
                ? trim($validated['resourceDescription'])
                : null,
            'resource_url' => filled($validated['resourceUrl'] ?? null)
                ? $validated['resourceUrl']
                : null,
        ]);
        CampusGroupActivityLog::query()->create([
            'campus_group_id' => $group->getKey(),
            'actor_id' => $user->getKey(),
            'action' => 'resource_created',
            'subject_type' => CampusGroupResource::class,
            'subject_id' => $resource->getKey(),
        ]);

        $this->reset('resourceTitle', 'resourceDescription', 'resourceUrl');
        Flux::toast(heading: __('Ressource ajoutée'), text: __('Elle est maintenant disponible aux membres du groupe.'), variant: 'success');
    }

    public function toggleGroupResourcePin(string $resourceId): void
    {
        $group = $this->group();
        abort_unless($group->canManage($this->currentUser()), 403);
        $resource = $group->resources()->findOrFail($resourceId);
        $resource->forceFill(['is_pinned' => ! $resource->is_pinned])->save();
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
            ->with(['user.media', 'topic'])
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

        $groupTopics = $group->topics()->get();
        $members = $group->activeMembers()->with('media')->orderBy('users.name')->limit(24)->get();
        $groupResources = $group->resources()
            ->with('author')
            ->orderByDesc('is_pinned')
            ->latest()
            ->limit(12)
            ->get();
        $groupActivityLogs = $group->activityLogs()
            ->with('actor')
            ->latest()
            ->limit(12)
            ->get();
        $announcementsCount = $group->updates()
            ->where('is_active', true)
            ->where('type', CampusGroupUpdate::TYPE_ANNOUNCEMENT)
            ->count();
        $eventsCount = $group->updates()
            ->where('is_active', true)
            ->where('type', CampusGroupUpdate::TYPE_EVENT)
            ->count();
        $sentMessagesCount = CampusGroupMessage::query()
            ->where('sender_id', $user->getKey())
            ->whereNull('deleted_for_everyone_at')
            ->whereHas('conversation', function (Builder $conversationQuery) use ($group): void {
                $conversationQuery->where('campus_group_id', $group->getKey());
            })
            ->count();
        $canInvite = $group->is_active && ($isManager || ($group->visibility === CampusGroup::VISIBILITY_PUBLIC && $isMember));
        $inviteCandidates = collect();

        if ($canInvite && $this->showInviteMembersModal) {
            $search = SearchTerm::normalize(strip_tags($this->inviteSearch), 80);
            $selectedIds = array_values(array_unique(array_map('strval', $this->selectedInviteeIds)));
            $inviteCandidates = $this->eligibleInviteesQuery($group, $user)
                ->when($search !== '', fn (Builder $query): Builder => SearchTerm::whereLike($query, ['users.name', 'professional_title', 'campus_university'], $search, maxLength: 80))
                ->when($selectedIds !== [], fn (Builder $query): Builder => $query->whereNotIn('users.id', $selectedIds))
                ->orderBy('users.name')
                ->limit(12)
                ->get();
            $selectedInvitees = $selectedIds === []
                ? collect()
                : $this->eligibleInviteesQuery($group, $user)->whereKey($selectedIds)->orderBy('users.name')->get();
        } else {
            $selectedInvitees = collect();
        }

        return [
            'group' => $group,
            'groupTopics' => $groupTopics,
            'posts' => $posts,
            'updates' => $updates,
            'members' => $members,
            'groupResources' => $groupResources,
            'groupActivityLogs' => $groupActivityLogs,
            'announcementsCount' => $announcementsCount,
            'eventsCount' => $eventsCount,
            'sentMessagesCount' => $sentMessagesCount,
            'isManager' => $isManager,
            'isMember' => $isMember,
            'canInvite' => $canInvite,
            'inviteCandidates' => $inviteCandidates,
            'selectedInvitees' => $selectedInvitees,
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

    private function eligibleInviteesQuery(CampusGroup $group, User $currentUser): Builder
    {
        $activeInvitations = $group->invitations()
            ->select('invited_user_id')
            ->whereNotNull('invited_user_id')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->whereColumn('uses_count', '<', 'max_uses');

        return User::query()
            ->with('media')
            ->where('users.is_active', true)
            ->whereNotNull('users.email_verified_at')
            ->where('users.campus_status', 'verified')
            ->whereNotNull('users.campus_verified_at')
            ->where('users.campus_show_in_directory', true)
            ->where('users.id', '!=', $currentUser->getKey())
            ->whereNotIn('users.id', $group->members()->select('users.id'))
            ->whereNotIn('users.id', $activeInvitations);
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
    class="min-h-dvh min-w-0 bg-[#f8fbf9] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-10">
    <div class="mx-auto w-full max-w-6xl space-y-5">
        <section class="overflow-hidden rounded-[1.75rem] border border-[#d7e4dd] bg-white dark:border-white/10 dark:bg-[#0c1815]">
            <div @class([
                'relative isolate aspect-video min-h-32 overflow-hidden bg-[#eaf4ef] dark:bg-[#08120e] sm:aspect-[16/7] lg:aspect-[16/5]',
                'bg-linear-to-br from-[#e8f7ef] via-[#d8f2e8] to-[#d7f1ee] dark:from-[#06382d] dark:via-[#07584f] dark:to-[#0a3045]' => blank($group->cover_path),
            ])>
                @if ($group->coverUrl())
                    <img src="{{ $group->coverUrl() }}"
                        alt="{{ __('Couverture du groupe :name', ['name' => $group->name]) }}"
                        class="absolute inset-0 size-full object-contain {{ $group->coverPositionClass() }}" />
                @else
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                        <span class="absolute -right-12 -top-32 size-80 rounded-full border border-emerald-950/10 bg-white/25 blur-3xl dark:border-white/10 dark:bg-emerald-200/10"></span>
                        <span class="absolute -bottom-40 left-[28%] size-96 rounded-full border border-emerald-950/10 bg-teal-300/20 blur-3xl dark:border-white/10 dark:bg-cyan-200/10"></span>
                    </div>
                @endif
                @if ($isManager)
                    <a href="{{ route('dashboard.community.manage', ['groupe' => $group->id, 'onglet' => 'groups']) }}"
                        wire:navigate
                        class="absolute right-3 top-3 inline-flex min-h-11 items-center gap-2 rounded-full border border-emerald-900/10 bg-white/90 px-4 text-sm font-semibold text-[#173b2e] shadow-sm backdrop-blur-md transition hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-white/15 dark:bg-[#04110e]/85 dark:text-white dark:hover:bg-[#04110e] sm:right-5 sm:top-5">
                        <flux:icon.adjustments-horizontal class="size-4" />{{ __('Gérer') }}
                    </a>
                @endif
            </div>

            <div class="grid gap-5 border-t border-[#d7e4dd] p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center dark:border-white/10">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="relative z-10 -mt-10 grid size-20 shrink-0 place-items-center overflow-hidden rounded-full border-4 border-white shadow-md dark:border-[#0c1815] sm:-mt-14 sm:size-28">
                        @if ($group->avatarUrl())
                            <img src="{{ $group->avatarUrl() }}"
                                alt="{{ __('Avatar du groupe :name', ['name' => $group->name]) }}"
                                class="size-full rounded-full object-cover" />
                        @else
                            <span class="grid size-full place-items-center rounded-full bg-emerald-100 text-3xl font-bold text-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                        @endif
                    </span>
                    <div class="min-w-0 pt-1">
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-emerald-700/15 bg-emerald-50 px-3 text-xs font-semibold text-emerald-900 dark:border-emerald-300/15 dark:bg-emerald-400/10 dark:text-emerald-100">
                                <flux:icon :name="$group->visibility === CampusGroup::VISIBILITY_PUBLIC ? 'globe-alt' : 'lock-closed'" class="size-3.5" />
                                {{ $group->visibility === CampusGroup::VISIBILITY_PUBLIC ? __('Groupe public') : __('Groupe privé') }}
                            </span>
                            @if ($group->join_policy === CampusGroup::JOIN_POLICY_APPROVAL)
                                <span class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-amber-500/20 bg-amber-50 px-3 text-xs font-semibold text-amber-950 dark:border-amber-300/20 dark:bg-amber-300/10 dark:text-amber-100">
                                    <flux:icon.shield-check class="size-3.5" />{{ __('Sur demande') }}
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 break-words text-balance text-xl font-bold tracking-tight text-[#10231c] sm:text-3xl dark:text-white">{{ $group->name }}</h1>
                        <p class="mt-1 text-sm font-medium text-[#4f6b5f] dark:text-[#b4d0c4]">{{ number_format($group->active_members_count) }} {{ __('membres') }}</p>
                    </div>
                </div>
                <div class="flex w-full flex-wrap gap-2 lg:w-auto lg:justify-end">
                        @if ($canInvite)
                            <flux:button type="button" wire:click="openInviteModal" variant="primary"
                                icon="user-plus" wire:loading.attr="disabled" wire:target="openInviteModal">
                                {{ __('Inviter') }}</flux:button>
                        @endif
                        @if (!$isMember && !$isManager && $group->visibility === \App\Models\CampusGroup::VISIBILITY_PUBLIC && $group->is_active)
                            @if (auth()->user()->isCampusVerified())
                                <flux:button type="button" wire:click="joinGroup" variant="outline"
                                    class="border-emerald-900/15 bg-white/90 text-[#173b2e] shadow-sm hover:bg-white dark:border-white/20 dark:bg-[#04110e]/70 dark:text-white dark:hover:bg-[#04110e]/90">
                                    {{ $group->join_policy === \App\Models\CampusGroup::JOIN_POLICY_APPROVAL ? __('Demander à rejoindre') : __('Rejoindre') }}
                                </flux:button>
                            @else
                                <flux:button :href="route('dashboard.campus', ['tab' => 'groups'])" variant="outline"
                                    class="border-emerald-900/15 bg-white/90 text-[#173b2e] shadow-sm hover:bg-white dark:border-white/20 dark:bg-[#04110e]/70 dark:text-white dark:hover:bg-[#04110e]/90">
                                    {{ __('Vérifier mon profil Campus') }}</flux:button>
                            @endif
                        @elseif ($isMember && (string) $group->created_by !== (string) auth()->id())
                            <flux:button type="button" wire:click="leaveGroup"
                                wire:confirm="{{ __('Quitter ce groupe ?') }}" variant="outline"
                                class="border-emerald-900/15 bg-white/90 text-[#173b2e] shadow-sm hover:bg-white dark:border-white/20 dark:bg-[#04110e]/70 dark:text-white dark:hover:bg-[#04110e]/90">{{ __('Quitter') }}
                            </flux:button>
                        @endif
                </div>
            </div>

            <div
                class="grid gap-3 border-t border-[#d7e4dd] p-4 dark:border-white/10 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:px-7">
                <p class="min-w-0 whitespace-pre-line text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">
                    {{ $group->description ?: __('Un espace pour apprendre, partager et avancer ensemble.') }}</p>
                <div class="grid grid-cols-3 gap-2 text-center sm:min-w-72">
                    <div class="rounded-xl border border-[#d7e4dd] px-2 py-2 dark:border-white/10">
                        <p class="text-lg font-bold tabular-nums">{{ number_format($group->posts_count) }}</p>
                        <p class="text-[11px] text-[#64776f] dark:text-[#91a89f]">{{ __('posts') }}</p>
                    </div>
                    <div class="rounded-xl border border-[#d7e4dd] px-2 py-2 dark:border-white/10">
                        <p class="text-lg font-bold tabular-nums">{{ number_format($announcementsCount) }}</p>
                        <p class="text-[11px] text-[#64776f] dark:text-[#91a89f]">{{ __('annonces') }}</p>
                    </div>
                    <div class="rounded-xl border border-[#d7e4dd] px-2 py-2 dark:border-white/10">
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

        @if ($isManager && $group->active_members_count === 0)
            <section class="flex flex-col gap-4 rounded-2xl border border-[#d7e4dd] bg-white p-5 dark:border-white/10 dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="max-w-2xl">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">{{ __('Démarrage du groupe') }}</p>
                    <h2 class="mt-1 text-xl font-semibold">{{ __('Donnez le premier élan') }}</h2>
                    <p class="mt-1 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Invitez quelques apprenants pour lancer les échanges et faire vivre ce groupe.') }}</p>
                </div>
                @if ($canInvite)
                    <flux:button type="button" wire:click="openInviteModal" variant="primary" icon="user-plus" wire:loading.attr="disabled" wire:target="openInviteModal">
                        {{ __('Inviter des apprenants') }}
                    </flux:button>
                @else
                    <flux:button :href="route('dashboard.community.manage', ['groupe' => $group->id, 'onglet' => 'groups'])" variant="outline" icon="adjustments-horizontal">
                        {{ __('Gérer le groupe') }}
                    </flux:button>
                @endif
            </section>
        @endif

        <nav class="flex min-w-0 gap-1 overflow-x-auto border-b border-[#d7e4dd] dark:border-white/10"
            aria-label="{{ __('Sections du groupe') }}">
            @php($groupTabs = ['posts' => ['label' => __('Publications'), 'icon' => 'chat-bubble-left-right'], 'announcements' => ['label' => __('Annonces'), 'icon' => 'megaphone'], 'events' => ['label' => __('Événements'), 'icon' => 'calendar-days'], 'members' => ['label' => __('Membres'), 'icon' => 'users']])
            @if ($isMember)
                @php($groupTabs['messages'] = ['label' => __('Messages'), 'icon' => 'chat-bubble-left-right'])
            @endif
            @foreach ($groupTabs as $key => $meta)
                <button type="button" wire:click="setTab('{{ $key }}')"
                    aria-current="{{ $tab === $key ? 'page' : 'false' }}" @class([
                    'inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:focus-visible:outline-emerald-300',
                    'border-emerald-600 text-emerald-800 dark:text-emerald-300' =>
                        $tab === $key,
                    'border-transparent text-[#64776f] hover:text-[#10231c] dark:text-[#91a89f] dark:hover:text-white' =>
                        $tab !== $key,
                ])>
                    <flux:icon :name="$meta['icon']" class="size-4" />
                    <span>{{ $meta['label'] }}</span>
                    @php($tabCount = match ($key) {
                        'posts' => $group->posts_count,
                        'announcements' => $announcementsCount,
                        'events' => $eventsCount,
                        'members' => $group->active_members_count,
                        'messages' => $sentMessagesCount,
                        default => 0,
                    })
                    <span data-tab-count="{{ $key }}"
                        aria-label="{{ __(':count élément(s)', ['count' => $tabCount]) }}"
                        @class([
                            'inline-grid min-w-5 h-5 place-items-center rounded-full px-1.5 text-[10px] font-bold tabular-nums',
                            'bg-emerald-600 text-white shadow-sm dark:bg-emerald-400 dark:text-[#062118]' => $tab === $key,
                            'bg-[#edf3ef] text-[#5c7167] dark:bg-white/[0.08] dark:text-[#b2c5bc]' => $tab !== $key,
                        ])>{{ number_format($tabCount) }}</span>
                </button>
            @endforeach
        </nav>

        @if ($tab === 'posts')
            <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <section class="min-w-0 space-y-4">
                    @if ($isMember || $isManager)
                        <form id="group-post-composer" wire:submit="publishPost"
                            class="rounded-2xl border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815] sm:p-5">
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
                            @if ($groupTopics->isNotEmpty())
                                <fieldset class="mt-4">
                                    <legend class="text-sm font-semibold">{{ __('Thème de la publication') }} <span class="font-normal text-[#64776f] dark:text-[#91a89f]">({{ __('facultatif') }})</span></legend>
                                    <div class="mt-2 flex flex-wrap gap-2" role="group" aria-label="{{ __('Choisir un thème pour la publication') }}">
                                        <button type="button" wire:click="$set('postTopicId', null)" aria-pressed="{{ $postTopicId === null ? 'true' : 'false' }}"
                                            @class([
                                                'inline-flex min-h-10 items-center rounded-full border px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:focus-visible:outline-emerald-300',
                                                'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#062118]' => $postTopicId === null,
                                                'border-[#d7e4dd] bg-white text-[#345448] hover:border-emerald-700 dark:border-white/10 dark:bg-[#08120f] dark:text-[#b8cdc4]' => $postTopicId !== null,
                                            ])>{{ __('Sans thème') }}</button>
                                        @foreach ($groupTopics as $topic)
                                            <button type="button" wire:key="group-topic-choice-{{ $topic->getKey() }}"
                                                wire:click="$set('postTopicId', '{{ $topic->getKey() }}')"
                                                aria-pressed="{{ $postTopicId === (string) $topic->getKey() ? 'true' : 'false' }}"
                                                @class([
                                                    'inline-flex min-h-10 items-center rounded-full border px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:focus-visible:outline-emerald-300',
                                                    'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#062118]' => $postTopicId === (string) $topic->getKey(),
                                                    'border-[#d7e4dd] bg-white text-[#345448] hover:border-emerald-700 dark:border-white/10 dark:bg-[#08120f] dark:text-[#b8cdc4]' => $postTopicId !== (string) $topic->getKey(),
                                                ])>{{ $topic->name }}</button>
                                        @endforeach
                                    </div>
                                    <flux:error name="postTopicId" />
                                </fieldset>
                            @endif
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
                                    <span wire:loading.remove wire:target="publishPost">{{ __('Publier dans le groupe') }}</span>
                                    <span wire:loading wire:target="publishPost" role="status">{{ __('Publication…') }}</span>
                                </flux:button>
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
                            class="min-w-0 rounded-2xl border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815] sm:p-5">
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
                                @if ($post->topic)
                                    <flux:badge class="ml-2" size="sm" color="emerald" icon="tag">{{ $post->topic->name }}</flux:badge>
                                @endif
                            </div>
                            @if ($isMember || $isManager)
                                <div class="mt-4">
                                    <livewire:comments.comments commentableType="App\Models\CommunityPost"
                                        :commentableId="$post->id" :key="'campus-group-comments-' . $post->id" />
                                </div>
                            @endif
                        </article>
                    @empty
                        <section class="grid min-h-64 place-items-center border border-dashed border-[#cbded4] bg-white/70 px-5 py-10 text-center dark:border-white/15 dark:bg-[#0c1815]/70">
                            <div class="max-w-md">
                                <span class="mx-auto grid size-12 place-items-center rounded-full bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200">
                                    <flux:icon.chat-bubble-left-right class="size-6" aria-hidden="true" />
                                </span>
                                <h3 class="mt-4 text-lg font-semibold">{{ __('Le fil du groupe est encore vide.') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">
                                    {{ __('Lancez la discussion en partageant une idée, une question ou une avancée.') }}
                                </p>
                                @if ($isMember || $isManager)
                                    <a href="#group-post-composer" class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-sm bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:focus-visible:outline-emerald-300">
                                        <flux:icon.paper-airplane class="size-4" aria-hidden="true" />
                                        {{ __('Publier la première contribution') }}
                                    </a>
                                @endif
                            </div>
                        </section>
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
                                <flux:input wire:model="eventCover" type="file" accept="image/jpeg,image/png,image/webp"
                                    :label="__('Image de couverture · 4 Mo maximum')" />
                                <flux:error name="eventCover" />
                                <div wire:loading wire:target="eventCover" role="status" class="text-xs text-[#64776f] dark:text-[#91a89f]">
                                    {{ __('Chargement de l’image…') }}
                                </div>
                                @if ($eventCover)
                                    <img src="{{ $eventCover->temporaryUrl() }}" alt="{{ __('Aperçu de la couverture de l’événement') }}"
                                        class="aspect-[16/5] w-full border border-[#d7e4dd] object-cover dark:border-white/10" />
                                @endif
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
                            class="h-44 w-full bg-white object-contain dark:bg-[#0c1815] sm:h-full" />@else<div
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

    <flux:modal wire:model="showInviteMembersModal" variant="floating" class="w-full max-w-2xl">
        <div class="space-y-5">
            <header class="flex items-start gap-3 border-b border-[#e5eee9] pb-4 dark:border-white/10">
                <span class="grid size-10 shrink-0 place-items-center border border-emerald-600/20 bg-emerald-50 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <flux:icon.user-plus class="size-5" />
                </span>
                <div class="min-w-0">
                    <flux:heading size="lg">{{ __('Inviter des membres') }}</flux:heading>
                    <p class="mt-1 text-sm leading-5 text-[#64776f] dark:text-[#a4b9b1]">
                        {{ __('Recherchez des membres Campus vérifiés qui ont choisi d’apparaître dans l’annuaire. Chaque invitation est personnelle, valable sept jours et utilisable une seule fois.') }}
                    </p>
                </div>
            </header>

            <flux:input wire:model.live.debounce.250ms="inviteSearch" icon="magnifying-glass"
                :placeholder="__('Rechercher un membre, une spécialité ou une université…')"
                :label="__('Rechercher')" autocomplete="off" />

            @if ($selectedInvitees->isNotEmpty())
                <section class="space-y-2" aria-label="{{ __('Personnes sélectionnées') }}">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm font-semibold text-[#10231c] dark:text-white">{{ __('Sélection') }}</h3>
                        <flux:badge color="emerald">{{ count($selectedInviteeIds) }} / 10</flux:badge>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($selectedInvitees as $invitee)
                            <button type="button" wire:click="toggleInvitee('{{ $invitee->getKey() }}')"
                                class="inline-flex max-w-full items-center gap-2 border border-emerald-600/20 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-900 transition hover:border-emerald-600/40 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200"
                                aria-label="{{ __('Retirer :name de la sélection', ['name' => $invitee->name]) }}">
                                <x-user-avatar :user="$invitee" size="size-6" shape="rounded-full" :alt="$invitee->name" />
                                <span class="max-w-48 truncate">{{ $invitee->name }}</span>
                                <flux:icon.x-mark class="size-3.5" />
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="max-h-[min(48dvh,26rem)] space-y-2 overflow-y-auto overscroll-contain pr-1">
                @forelse ($inviteCandidates as $invitee)
                    <button type="button" wire:click="toggleInvitee('{{ $invitee->getKey() }}')"
                        class="flex w-full min-w-0 items-center gap-3 border border-[#d7e4dd] bg-white p-3 text-left transition hover:border-emerald-600/40 hover:bg-[#f4faf8] focus-visible:outline-2 focus-visible:outline-emerald-600 dark:border-white/10 dark:bg-[#08120f] dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/5"
                        aria-pressed="false">
                        <x-user-avatar :user="$invitee" size="size-11" shape="rounded-full" :alt="$invitee->name" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-[#10231c] dark:text-white">{{ $invitee->name }}</span>
                            <span class="mt-0.5 block truncate text-xs text-[#64776f] dark:text-[#91a89f]">
                                {{ $invitee->professional_title ?: __('Membre Campus vérifié') }}
                                @if ($invitee->campus_university)
                                    · {{ $invitee->campus_university }}
                                @endif
                            </span>
                        </span>
                        <span class="grid size-6 shrink-0 place-items-center border border-[#cbdad3] text-[#64776f] dark:border-white/15 dark:text-[#a4b9b1]">
                            <flux:icon.plus class="size-4" />
                        </span>
                    </button>
                @empty
                    <flux:callout variant="secondary" icon="user-group" :heading="__('Aucun membre trouvé')">
                        <flux:callout.text>{{ __('Essayez un autre nom, une spécialité ou une université. Les profils non visibles dans l’annuaire ne sont pas affichés.') }}</flux:callout.text>
                    </flux:callout>
                @endforelse
            </div>

            @error('selectedInviteeIds')
                <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
            @enderror

            <footer class="flex flex-col-reverse gap-2 border-t border-[#e5eee9] pt-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                <flux:button type="button" wire:click="createInvitationLink" variant="ghost" icon="link"
                    wire:loading.attr="disabled" wire:target="createInvitationLink">
                    {{ __('Créer un lien partageable') }}
                </flux:button>
                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <flux:button type="button" wire:click="$set('showInviteMembersModal', false)" variant="outline">
                        {{ __('Annuler') }}
                    </flux:button>
                    <flux:button type="button" wire:click="sendGroupInvitations" variant="primary" icon="paper-airplane"
                        :disabled="count($selectedInviteeIds) === 0" wire:loading.attr="disabled" wire:target="sendGroupInvitations">
                        {{ __('Envoyer les invitations') }}
                    </flux:button>
                </div>
            </footer>
        </div>
    </flux:modal>
</flux:main>
