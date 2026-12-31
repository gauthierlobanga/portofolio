<?php

namespace App\Livewire\Dashboard;

use App\Actions\Community\ModerateReportedContent;
use App\Models\CampusGroup;
use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\CommunityModerationAlert;
use App\Models\CommunityModerationRule;
use App\Models\CommunityPost;
use App\Models\User;
use App\Services\WebRiskUrlReputation;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app.sidebar')]
#[Title('Gestion de la communauté')]
class CommunityManagement extends Component
{
    use WithPagination;

    #[Url(as: 'onglet', except: 'overview')]
    public string $tab = 'overview';

    public string $search = '';

    public string $postsFilter = 'all';

    #[Url(as: 'groupe', except: '')]
    public string $selectedGroupId = '';

    public ?string $editingGroupId = null;

    public string $groupName = '';

    public string $groupDescription = '';

    public string $groupStartsAt = '';

    public string $groupVisibility = CampusGroup::VISIBILITY_PUBLIC;

    public string $groupJoinPolicy = CampusGroup::JOIN_POLICY_OPEN;

    public bool $groupIsActive = true;

    public string $topicName = '';

    public string $memberFilter = 'pending';

    public string $memberSearch = '';

    public ?string $editingRuleId = null;

    public string $ruleName = '';

    public string $ruleDescription = '';

    public string $ruleType = CommunityModerationRule::TYPE_PHRASES;

    public string $ruleTerms = '';

    public string $ruleScope = CommunityModerationRule::SCOPE_ALL;

    public int $ruleThreshold = 3;

    public bool $ruleIsActive = true;

    public function mount(): void
    {
        $this->authorizeManager();
        abort_unless(in_array($this->tab, ['overview', 'posts', 'groups', 'reports', 'rules'], true), 404);
        $this->selectedGroupId = (string) (CampusGroup::query()->whereKey($this->selectedGroupId)->value('id')
            ?? CampusGroup::query()->orderByDesc('is_active')->orderBy('name')->value('id')
            ?? '');
    }

    public function updatedSearch(): void
    {
        $this->search = mb_substr(trim(strip_tags($this->search)), 0, 120);
        $this->resetPage('groupsPage');
        $this->resetPage('postsPage');
    }

    public function updatedPostsFilter(): void
    {
        if (! in_array($this->postsFilter, ['all', 'pinned', 'locked', 'reported'], true)) {
            $this->postsFilter = 'all';
        }

        $this->resetPage('postsPage');
    }

    public function updatedMemberSearch(): void
    {
        $this->memberSearch = mb_substr(trim(strip_tags($this->memberSearch)), 0, 120);
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['overview', 'posts', 'groups', 'reports', 'rules'], true), 404);
        $this->tab = $tab;
        $this->resetValidation();
    }

    public function selectGroup(string $groupId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($groupId);
        $this->selectedGroupId = (string) $group->getKey();
        $this->topicName = '';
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

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'groupName' => $validated['groupName'],
            'groupDescription' => $validated['groupDescription'] ?? null,
        ]);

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

    public function saveGroupTopic(): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($this->selectedGroupId);
        $this->topicName = trim(strip_tags($this->topicName));
        $validated = $this->validate([
            'topicName' => [
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('campus_group_topics', 'name')->where('campus_group_id', $group->getKey()),
            ],
        ]);

        $group->topics()->create([
            'name' => $validated['topicName'],
            'sort_order' => (int) $group->topics()->max('sort_order') + 1,
        ]);

        $this->topicName = '';
        Flux::toast(heading: __('Thème ajouté'), text: __('Le thème est disponible pour les publications du groupe.'), variant: 'success');
    }

    public function deleteGroupTopic(string $topicId): void
    {
        $this->authorizeManager();
        $group = CampusGroup::query()->findOrFail($this->selectedGroupId);
        $group->topics()->findOrFail($topicId)->delete();

        Flux::toast(heading: __('Thème supprimé'), text: __('Les publications existantes restent disponibles sans thème.'), variant: 'success');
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
        $report = $this->findPendingCommunityReport($reportId);
        app(ModerateReportedContent::class)->resolve($report, $moderator, $note);
        Flux::toast(heading: __('Signalement traité'), text: __('Le contenu reste visible.'), variant: 'success');
    }

    public function hideReportedContent(string $reportId, ?string $note = null): void
    {
        $moderator = $this->authorizeManager();
        $report = $this->findPendingCommunityReport($reportId);
        app(ModerateReportedContent::class)->hideContent($report, $moderator, $note);
        Flux::toast(heading: __('Contenu masqué'), text: __('Le signalement est résolu et le contenu n’est plus visible.'), variant: 'success');
    }

    public function dismissReport(string $reportId, ?string $note = null): void
    {
        $moderator = $this->authorizeManager();
        $report = $this->findPendingCommunityReport($reportId);
        app(ModerateReportedContent::class)->dismiss($report, $moderator, $note);
        Flux::toast(heading: __('Signalement écarté'), text: __('Aucune action supplémentaire ne sera prise.'), variant: 'success');
    }

    public function saveModerationRule(): void
    {
        $actor = $this->authorizeManager();
        $validated = $this->validate([
            'editingRuleId' => ['nullable', 'uuid', 'exists:community_moderation_rules,id'],
            'ruleName' => ['required', 'string', 'min:3', 'max:140'],
            'ruleDescription' => ['required', 'string', 'min:10', 'max:1000'],
            'ruleType' => ['required', Rule::in(array_keys(CommunityModerationRule::triggerTypeOptions()))],
            'ruleTerms' => ['nullable', 'string', 'max:2000', Rule::requiredIf($this->ruleType === CommunityModerationRule::TYPE_PHRASES)],
            'ruleScope' => ['required', Rule::in(array_keys(CommunityModerationRule::scopeOptions()))],
            'ruleThreshold' => ['required', 'integer', 'min:1', 'max:20'],
            'ruleIsActive' => ['required', 'boolean'],
        ]);

        $rule = filled($validated['editingRuleId'] ?? null)
            ? CommunityModerationRule::query()->findOrFail($validated['editingRuleId'])
            : new CommunityModerationRule(['created_by' => $actor->getKey()]);

        $terms = collect(preg_split('/\R/u', (string) ($validated['ruleTerms'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $term): string => trim($term))
            ->filter()
            ->unique(fn (string $term): string => mb_strtolower($term))
            ->take(20)
            ->values()
            ->all();

        if ($rule->is_system) {
            $validated['ruleType'] = $rule->trigger_type;
        }

        $rule->fill([
            'name' => trim($validated['ruleName']),
            'description' => trim($validated['ruleDescription']),
            'trigger_type' => $validated['ruleType'],
            'trigger_terms' => $validated['ruleType'] === CommunityModerationRule::TYPE_PHRASES ? $terms : [],
            'applies_to' => $validated['ruleScope'],
            'threshold' => $validated['ruleThreshold'],
            'is_active' => $validated['ruleIsActive'],
        ])->save();

        $this->resetModerationRuleForm();
        Flux::toast(heading: __('Règle enregistrée'), text: __('La charte et les contrôles automatiques sont à jour.'), variant: 'success');
    }

    public function editModerationRule(string $ruleId): void
    {
        $this->authorizeManager();
        $rule = CommunityModerationRule::query()->findOrFail($ruleId);
        $this->editingRuleId = (string) $rule->getKey();
        $this->ruleName = $rule->name;
        $this->ruleDescription = $rule->description;
        $this->ruleType = $rule->trigger_type;
        $this->ruleTerms = implode("\n", $rule->trigger_terms ?? []);
        $this->ruleScope = $rule->applies_to;
        $this->ruleThreshold = $rule->threshold;
        $this->ruleIsActive = $rule->is_active;
        $this->tab = 'rules';
        $this->resetValidation();
    }

    public function toggleModerationRule(string $ruleId): void
    {
        $this->authorizeManager();
        $rule = CommunityModerationRule::query()->findOrFail($ruleId);
        $rule->update(['is_active' => ! $rule->is_active]);
        Flux::toast(
            heading: $rule->is_active ? __('Règle activée') : __('Règle suspendue'),
            text: $rule->is_active ? __('La détection automatique applique cette règle.') : __('Cette règle reste visible dans la charte, mais ne déclenche plus d’alerte.'),
            variant: 'success',
        );
    }

    public function resetModerationRuleForm(): void
    {
        $this->editingRuleId = null;
        $this->ruleName = '';
        $this->ruleDescription = '';
        $this->ruleType = CommunityModerationRule::TYPE_PHRASES;
        $this->ruleTerms = '';
        $this->ruleScope = CommunityModerationRule::SCOPE_ALL;
        $this->ruleThreshold = 3;
        $this->ruleIsActive = true;
        $this->resetValidation();
    }

    public function resolveModerationAlert(string $alertId): void
    {
        $moderator = $this->authorizeManager();
        DB::transaction(function () use ($alertId, $moderator): void {
            $alert = $this->findPendingModerationAlertForUpdate($alertId);
            $this->closeModerationAlert($alert, $moderator, CommunityModerationAlert::STATUS_RESOLVED, __('Contenu examiné et conservé.'));
        });
        Flux::toast(heading: __('Alerte traitée'), text: __('Le contenu reste visible dans la communauté.'), variant: 'success');
    }

    public function dismissModerationAlert(string $alertId): void
    {
        $moderator = $this->authorizeManager();
        DB::transaction(function () use ($alertId, $moderator): void {
            $alert = $this->findPendingModerationAlertForUpdate($alertId);
            $this->closeModerationAlert($alert, $moderator, CommunityModerationAlert::STATUS_DISMISSED, __('Faux positif ou règle non applicable après examen.'));
        });
        Flux::toast(heading: __('Alerte écartée'), text: __('La détection est conservée dans l’historique.'), variant: 'success');
    }

    public function hideModerationAlert(string $alertId): void
    {
        $moderator = $this->authorizeManager();
        DB::transaction(function () use ($alertId, $moderator): void {
            $alert = $this->findPendingModerationAlertForUpdate($alertId);
            $content = $alert->content;

            if ($content instanceof CommunityPost || $content instanceof Comment) {
                $content->delete();
            }

            $this->closeModerationAlert($alert, $moderator, CommunityModerationAlert::STATUS_RESOLVED, __('Contenu masqué après examen du modérateur.'));
        });
        Flux::toast(heading: __('Contenu masqué'), text: __('La publication ou le commentaire a été retiré de la communauté.'), variant: 'success');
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

        $groupTopics = $selectedGroup?->topics()->get() ?? collect();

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
            ->when($this->postsFilter === 'pinned', fn (Builder $query): Builder => $query->where('is_pinned', true))
            ->when($this->postsFilter === 'locked', fn (Builder $query): Builder => $query->where('is_locked', true))
            ->when($this->postsFilter === 'reported', fn (Builder $query): Builder => $query->whereHas('reports', fn (Builder $report): Builder => $report->where('status', CommentReport::STATUS_PENDING)))
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $term = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(fn (Builder $nested): Builder => $nested
                    ->where('title', 'like', $term)
                    ->orWhere('body', 'like', $term)
                    ->orWhereHas('user', fn (Builder $author): Builder => $author->where('name', 'like', $term)));
            })
            ->latest()
            ->paginate(8, ['*'], 'postsPage');

        $reports = $this->communityReportsQuery()
            ->with(['user', 'communityPost.user', 'comment.user', 'comment.commentable'])
            ->latest()
            ->limit(30)
            ->get();

        $alerts = CommunityModerationAlert::query()
            ->pending()
            ->with(['rule', 'author', 'content'])
            ->latest()
            ->limit(30)
            ->get();

        $alerts->loadMorph('content', [
            CommunityPost::class => ['user', 'campusGroup'],
            Comment::class => ['user', 'commentable'],
        ]);

        $moderationRules = CommunityModerationRule::query()
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        $stats = [
            'members' => User::query()->where('is_active', true)->whereNotNull('email_verified_at')->count(),
            'posts' => CommunityPost::query()->whereNull('campus_group_id')->count(),
            'groups' => CampusGroup::query()->count(),
            'requests' => (int) DB::table('campus_group_members')->where('status', 'pending')->count(),
            'reports' => $this->communityReportsQuery()->count() + CommunityModerationAlert::query()->pending()->count(),
            'alerts' => CommunityModerationAlert::query()->pending()->count(),
        ];

        return view('livewire.dashboard.community-management', [
            'groups' => $groups,
            'selectedGroup' => $selectedGroup,
            'groupTopics' => $groupTopics,
            'groupMembers' => $groupMembers,
            'memberCandidates' => $memberCandidates,
            'posts' => $posts,
            'reports' => $reports,
            'alerts' => $alerts,
            'moderationRules' => $moderationRules,
            'stats' => $stats,
        ]);
    }

    private function communityReportsQuery(): Builder
    {
        $communityPostMorph = (new CommunityPost)->getMorphClass();

        return CommentReport::query()
            ->where('status', CommentReport::STATUS_PENDING)
            ->where(function (Builder $query) use ($communityPostMorph): void {
                $query->whereNotNull('community_post_id')
                    ->orWhereHas('comment', fn (Builder $commentQuery): Builder => $commentQuery->where('commentable_type', $communityPostMorph));
            });
    }

    private function findPendingCommunityReport(string $reportId): CommentReport
    {
        return $this->communityReportsQuery()->findOrFail($reportId);
    }

    private function closeModerationAlert(
        CommunityModerationAlert $alert,
        User $moderator,
        string $status,
        string $note,
    ): void {
        $alert->update([
            'status' => $status,
            'moderated_by' => $moderator->getKey(),
            'moderated_at' => now(),
            'resolution_note' => $note,
        ]);
    }

    private function findPendingModerationAlertForUpdate(string $alertId): CommunityModerationAlert
    {
        return CommunityModerationAlert::query()
            ->pending()
            ->with('content')
            ->lockForUpdate()
            ->findOrFail($alertId);
    }

    private function authorizeManager(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail() && $user->canAccessTrainerDashboard(), 403);

        return $user;
    }
}
