<?php

namespace App\Livewire\Dashboard;

use App\Actions\Community\ModerateReportedContent;
use App\Models\CampusGroup;
use App\Models\CommentReport;
use App\Models\CommunityPost;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app.sidebar')]
#[Title('Gestion de la communauté')]
class CommunityManagement extends Component
{
    use WithPagination;

    public string $tab = 'overview';

    public string $search = '';

    public string $selectedGroupId = '';

    public ?string $editingGroupId = null;

    public string $groupName = '';

    public string $groupDescription = '';

    public string $groupStartsAt = '';

    public string $groupVisibility = CampusGroup::VISIBILITY_PUBLIC;

    public string $groupJoinPolicy = CampusGroup::JOIN_POLICY_OPEN;

    public bool $groupIsActive = true;

    public string $memberFilter = 'pending';

    public string $memberSearch = '';

    public function mount(): void
    {
        $this->authorizeManager();
        $this->selectedGroupId = (string) (CampusGroup::query()->orderByDesc('is_active')->orderBy('name')->value('id') ?? '');
    }

    public function updatedSearch(): void
    {
        $this->search = mb_substr(trim(strip_tags($this->search)), 0, 120);
        $this->resetPage('groupsPage');
        $this->resetPage('postsPage');
    }

    public function updatedMemberSearch(): void
    {
        $this->memberSearch = mb_substr(trim(strip_tags($this->memberSearch)), 0, 120);
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['overview', 'posts', 'groups', 'reports'], true), 404);
        $this->tab = $tab;
        $this->resetValidation();
    }

    public function selectGroup(string $groupId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        $this->selectedGroupId = (string) $group->getKey();
        $this->memberFilter = 'pending';
        $this->memberSearch = '';
        $this->tab = 'groups';
    }

    public function startNewGroup(): void
    {
        $this->authorizeManager();
        $this->resetValidation();
        $this->editingGroupId = null;
        $this->groupName = '';
        $this->groupDescription = '';
        $this->groupStartsAt = '';
        $this->groupVisibility = CampusGroup::VISIBILITY_PUBLIC;
        $this->groupJoinPolicy = CampusGroup::JOIN_POLICY_OPEN;
        $this->groupIsActive = true;
        $this->tab = 'groups';
    }

    public function editGroup(string $groupId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        $this->editingGroupId = (string) $group->getKey();
        $this->selectedGroupId = (string) $group->getKey();
        $this->groupName = $group->name;
        $this->groupDescription = (string) ($group->description ?? '');
        $this->groupStartsAt = $group->starts_at?->format('Y-m-d\\TH:i') ?? '';
        $this->groupVisibility = $group->visibility;
        $this->groupJoinPolicy = $group->join_policy;
        $this->groupIsActive = $group->is_active;
        $this->tab = 'groups';
        $this->resetValidation();
    }

    public function saveGroup(): void
    {
        $actor = $this->authorizeManager();
        $validated = $this->validate([
            'editingGroupId' => ['nullable', 'uuid', 'exists:campus_groups,id'],
            'groupName' => ['required', 'string', 'min:3', 'max:140'],
            'groupDescription' => ['nullable', 'string', 'max:1000'],
            'groupStartsAt' => ['nullable', 'date'],
            'groupVisibility' => ['required', Rule::in(array_keys(CampusGroup::visibilityOptions()))],
            'groupJoinPolicy' => ['required', Rule::in(array_keys(CampusGroup::joinPolicyOptions()))],
            'groupIsActive' => ['required', 'boolean'],
        ]);

        $group = filled($validated['editingGroupId'] ?? null)
            ? CampusGroup::query()->findOrFail($validated['editingGroupId'])
            : new CampusGroup(['created_by' => $actor->getKey()]);

        $group->fill([
            'name' => trim($validated['groupName']),
            'description' => trim((string) ($validated['groupDescription'] ?? '')) ?: null,
            'starts_at' => $validated['groupStartsAt'] ?: null,
            'visibility' => $validated['groupVisibility'],
            'join_policy' => $validated['groupJoinPolicy'],
            'is_active' => $validated['groupIsActive'],
        ])->save();

        $this->selectedGroupId = (string) $group->getKey();
        $this->editingGroupId = null;
        $this->resetPage('groupsPage');
        Flux::toast(heading: __('Groupe enregistré'), text: __('Les règles et les informations du groupe sont à jour.'), variant: 'success');
    }

    public function toggleGroupActive(string $groupId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        $group->update(['is_active' => ! $group->is_active]);
        Flux::toast(
            heading: $group->is_active ? __('Groupe réouvert') : __('Groupe fermé'),
            text: $group->is_active ? __('Les membres peuvent de nouveau rejoindre ce groupe.') : __('Les nouvelles adhésions sont suspendues.'),
            variant: 'success',
        );
    }

    public function setMemberFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['pending', 'active', 'rejected'], true), 404);
        $this->memberFilter = $filter;
    }

    public function approveMember(string $groupId, string $userId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        abort_unless($group->members()->whereKey($userId)->wherePivot('status', 'pending')->exists(), 404);
        $group->members()->updateExistingPivot($userId, ['status' => 'active', 'joined_at' => now()]);
        $this->memberFilter = 'active';
        Flux::toast(heading: __('Demande approuvée'), text: __('Le membre a maintenant accès au groupe.'), variant: 'success');
    }

    public function rejectMember(string $groupId, string $userId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        abort_unless($group->members()->whereKey($userId)->wherePivot('status', 'pending')->exists(), 404);
        $group->members()->updateExistingPivot($userId, ['status' => 'rejected', 'joined_at' => null]);
        $this->memberFilter = 'rejected';
        Flux::toast(heading: __('Demande refusée'), text: __('La demande a été retirée de la file d’attente.'), variant: 'success');
    }

    public function removeMember(string $groupId, string $userId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        abort_unless($group->members()->whereKey($userId)->exists(), 404);
        $group->members()->detach($userId);
        Flux::toast(heading: __('Membre retiré'), text: __('Son adhésion au groupe a été supprimée.'), variant: 'success');
    }

    public function addMember(string $groupId, string $userId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        $member = User::query()
            ->whereKey($userId)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->where('campus_status', 'verified')
            ->firstOrFail();

        $group->members()->syncWithoutDetaching([
            $member->getKey() => ['status' => 'active', 'joined_at' => now()],
        ]);

        $this->memberSearch = '';
        $this->memberFilter = 'active';
        Flux::toast(heading: __('Membre ajouté'), text: __('Le membre vérifié a été ajouté au groupe.'), variant: 'success');
    }

    public function togglePostLock(string $postId): void
    {
        $this->authorizeManager();
        $post = CommunityPost::query()->findOrFail($postId);
        $post->update(['is_locked' => ! $post->is_locked]);
    }

    public function togglePostPin(string $postId): void
    {
        $this->authorizeManager();
        $post = CommunityPost::query()->findOrFail($postId);
        $post->update(['is_pinned' => ! $post->is_pinned]);
    }

    public function removePost(string $postId): void
    {
        $this->authorizeManager();
        CommunityPost::query()->findOrFail($postId)->delete();
        Flux::toast(heading: __('Publication masquée'), text: __('Elle n’apparaît plus dans le fil communautaire.'), variant: 'success');
    }

    public function resolveReport(string $reportId, ?string $note = null): void
    {
        $moderator = $this->authorizeManager();
        $report = CommentReport::query()
            ->whereNotNull('community_post_id')
            ->where('status', CommentReport::STATUS_PENDING)
            ->findOrFail($reportId);
        app(ModerateReportedContent::class)->resolve($report, $moderator, $note);
        Flux::toast(heading: __('Signalement traité'), text: __('La publication reste visible.'), variant: 'success');
    }

    public function hideReportedPost(string $reportId, ?string $note = null): void
    {
        $moderator = $this->authorizeManager();
        $report = CommentReport::query()
            ->whereNotNull('community_post_id')
            ->where('status', CommentReport::STATUS_PENDING)
            ->findOrFail($reportId);
        app(ModerateReportedContent::class)->hideContent($report, $moderator, $note);
        Flux::toast(heading: __('Publication masquée'), text: __('Le signalement est résolu et la publication n’est plus visible.'), variant: 'success');
    }

    public function dismissReport(string $reportId, ?string $note = null): void
    {
        $moderator = $this->authorizeManager();
        $report = CommentReport::query()
            ->whereNotNull('community_post_id')
            ->where('status', CommentReport::STATUS_PENDING)
            ->findOrFail($reportId);
        app(ModerateReportedContent::class)->dismiss($report, $moderator, $note);
        Flux::toast(heading: __('Signalement écarté'), text: __('Aucune action supplémentaire ne sera prise.'), variant: 'success');
    }

    public function render(): View
    {
        $this->authorizeManager();

        $groups = CampusGroup::query()
            ->withCount(['activeMembers', 'pendingMembers'])
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $term = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $nested): Builder => $nested
                    ->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(8, ['*'], 'groupsPage');

        $selectedGroup = filled($this->selectedGroupId)
            ? CampusGroup::query()->withCount(['activeMembers', 'pendingMembers'])->find($this->selectedGroupId)
            : null;

        $groupMembers = $selectedGroup?->members()
            ->wherePivot('status', $this->memberFilter)
            ->with('media')
            ->when(trim($this->memberSearch) !== '', function (Builder $query): void {
                $term = '%'.addcslashes(trim($this->memberSearch), '%_\\').'%';
                $query->where(fn (Builder $nested): Builder => $nested
                    ->where('users.name', 'like', $term)
                    ->orWhere('users.campus_university', 'like', $term));
            })
            ->orderBy('users.name')
            ->limit(60)
            ->get() ?? collect();

        $memberCandidates = collect();
        if ($selectedGroup && mb_strlen(trim($this->memberSearch)) >= 2) {
            $term = '%'.addcslashes(trim($this->memberSearch), '%_\\').'%';
            $memberCandidates = User::query()
                ->where('is_active', true)
                ->whereNotNull('email_verified_at')
                ->where('campus_status', 'verified')
                ->where(fn (Builder $query): Builder => $query
                    ->where('name', 'like', $term)
                    ->orWhere('campus_university', 'like', $term))
                ->whereDoesntHave('campusGroups', fn (Builder $query): Builder => $query
                    ->where('campus_groups.id', $selectedGroup->getKey())
                    ->whereIn('campus_group_members.status', ['active', 'pending']))
                ->orderBy('name')
                ->limit(6)
                ->get(['id', 'name', 'campus_university']);
        }

        $posts = CommunityPost::query()
            ->with(['user.media', 'formation:id,title,slug', 'campusGroup:id,name,visibility'])
            ->withCount(['reports as pending_reports_count' => fn (Builder $query): Builder => $query->where('status', CommentReport::STATUS_PENDING)])
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $term = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $nested): Builder => $nested
                    ->where('title', 'like', $term)
                    ->orWhere('body', 'like', $term)
                    ->orWhereHas('user', fn (Builder $author): Builder => $author->where('name', 'like', $term)));
            })
            ->latest()
            ->paginate(8, ['*'], 'postsPage');

        $reports = CommentReport::query()
            ->whereNotNull('community_post_id')
            ->where('status', CommentReport::STATUS_PENDING)
            ->with(['user', 'communityPost.user'])
            ->latest()
            ->limit(30)
            ->get();

        $stats = [
            'members' => User::query()->where('is_active', true)->whereNotNull('email_verified_at')->count(),
            'posts' => CommunityPost::query()->whereNull('campus_group_id')->count(),
            'groups' => CampusGroup::query()->count(),
            'requests' => (int) DB::table('campus_group_members')->where('status', 'pending')->count(),
            'reports' => CommentReport::query()->whereNotNull('community_post_id')->where('status', CommentReport::STATUS_PENDING)->count(),
        ];

        return view('livewire.dashboard.community-management', [
            'groups' => $groups,
            'selectedGroup' => $selectedGroup,
            'groupMembers' => $groupMembers,
            'memberCandidates' => $memberCandidates,
            'posts' => $posts,
            'reports' => $reports,
            'stats' => $stats,
        ]);
    }

    private function authorizeManager(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail() && $user->canAccessTrainerDashboard(), 403);

        return $user;
    }
}
