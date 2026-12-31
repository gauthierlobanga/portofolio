<?php

use App\Models\CampusGroup;
use App\Models\CampusJournalEntry;
use App\Models\CampusMeeting;
use App\Models\CampusPrivacyRequest;
use App\Models\CampusProject;
use App\Models\User;
use App\Notifications\CampusUpdateNotification;
use App\Services\CampusService;
use App\Services\WebRiskUrlReputation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Validation\Rule;

new #[Title('Suivi Campus | Formateur')] #[Layout('layouts::app.sidebar')] class extends Component {
    use WithFileUploads, WithPagination;

    #[Url]
    public string $filter = 'pending';

    #[Url]
    public string $search = '';

    public string $selectedStudentId = '';

    public string $rejectionReason = '';

    public string $projectPhase = 'proposal';

    public string $projectStatus = 'active';

    public string $defenseAt = '';

    public string $similarityPercent = '';

    public string $journalContent = '';

    public string $meetingId = '';

    public string $meetingStartsAt = '';

    public string $meetingStatus = 'confirmed';

    public string $meetingUrl = '';

    public string $meetingNote = '';

    public string $privacyRequestId = '';

    public string $privacyStatus = 'completed';

    public ?string $editingGroupId = null;

    public string $groupName = '';

    public string $groupDescription = '';

    public string $groupStartsAt = '';

    public bool $groupIsActive = true;

    public string $groupVisibility = CampusGroup::VISIBILITY_PUBLIC;

    public string $groupJoinPolicy = CampusGroup::JOIN_POLICY_OPEN;

    public mixed $groupAvatar = null;

    public mixed $groupCover = null;

    public bool $clearGroupAvatar = false;

    public bool $clearGroupCover = false;

    public string $groupSearch = '';

    public string $groupStatusFilter = 'all';

    public string $groupVisibilityFilter = 'all';

    public string $groupJoinPolicyFilter = 'all';

    public string $groupCoverPosition = CampusGroup::COVER_POSITION_CENTER;

    public bool $showVerificationModal = false;

    public bool $saved = false;

    public function mount(): void
    {
        $this->authorizeTrainer();
        $firstStudent = $this->studentsQuery()->first();

        if ($firstStudent instanceof User) {
            $this->selectStudent((string) $firstStudent->getKey());
        }
    }

    public function updatedFilter(): void
    {
        abort_unless(in_array($this->filter, ['pending', 'verified', 'rejected', 'all'], true), 404);
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedGroupSearch(): void
    {
        $this->groupSearch = mb_substr(trim(strip_tags($this->groupSearch)), 0, 120);
        $this->resetPage('groupsPage');
    }

    public function updatedGroupStatusFilter(): void
    {
        abort_unless(in_array($this->groupStatusFilter, ['all', 'active', 'paused'], true), 404);
        $this->resetPage('groupsPage');
    }

    public function updatedGroupVisibilityFilter(): void
    {
        abort_unless(in_array($this->groupVisibilityFilter, ['all', ...array_keys(CampusGroup::visibilityOptions())], true), 404);
        $this->resetPage('groupsPage');
    }

    public function updatedGroupJoinPolicyFilter(): void
    {
        abort_unless(in_array($this->groupJoinPolicyFilter, ['all', ...array_keys(CampusGroup::joinPolicyOptions())], true), 404);
        $this->resetPage('groupsPage');
    }

    public function clearGroupFilters(): void
    {
        $this->groupSearch = '';
        $this->groupStatusFilter = 'all';
        $this->groupVisibilityFilter = 'all';
        $this->groupJoinPolicyFilter = 'all';
        $this->resetPage('groupsPage');
    }

    public function dismissSavedMessage(): void
    {
        $this->saved = false;
    }

    public function selectStudent(string $studentId): void
    {
        $this->authorizeTrainer();
        $student = $this->studentsQuery()->findOrFail($studentId);
        $this->selectedStudentId = (string) $student->getKey();
        $this->rejectionReason = (string) ($student->campus_rejection_reason ?? '');

        $project = $student->campusProject;
        $this->projectPhase = (string) ($project?->phase ?? 'proposal');
        $this->projectStatus = (string) ($project?->status ?? 'active');
        $this->defenseAt = $project?->defense_at?->format('Y-m-d\TH:i') ?? '';
        $this->similarityPercent = (string) ($project?->similarity_percent ?? '');

        if ($student->isCampusVerified()) {
            app(CampusService::class)->logAccess($student, auth()->user(), 'trainer_viewed_profile');
        }
    }

    public function downloadProof()
    {
        $student = $this->selectedStudent();
        $path = (string) ($student->campus_verification_proof_path ?? '');
        abort_unless($student->campus_status === 'pending' && str_starts_with($path, 'campus-verification/' . $student->getKey() . '/'), 404);

        app(CampusService::class)->logAccess($student, auth()->user(), 'verification_proof_downloaded');

        return Storage::disk('local')->download($path, 'justificatif-campus-' . $student->getKey() . '.' . pathinfo($path, PATHINFO_EXTENSION));
    }

    public function reviewVerification(string $decision): void
    {
        $actor = $this->authorizeTrainer();
        $student = $this->selectedStudent();
        $proofPath = $student->campus_verification_proof_path;
        abort_unless($student->campus_status === 'pending', 409);
        abort_unless(in_array($decision, ['approve', 'reject'], true), 404);

        if ($decision === 'reject') {
            $validated = $this->validate(['rejectionReason' => ['required', 'string', 'min:8', 'max:1000']]);
            $student
                ->forceFill([
                    'campus_status' => 'rejected',
                    'campus_rejection_reason' => trim($validated['rejectionReason']),
                    'campus_verified_at' => null,
                    'campus_verified_by' => null,
                    'campus_verification_proof_path' => null,
                ])
                ->save();
        } else {
            $student
                ->forceFill([
                    'campus_status' => 'verified',
                    'campus_rejection_reason' => null,
                    'campus_verified_at' => now(),
                    'campus_verified_by' => $actor->getKey(),
                    'campus_verification_proof_path' => null,
                ])
                ->save();
        }

        if (filled($proofPath)) {
            Storage::disk('local')->delete((string) $proofPath);
        }

        app(CampusService::class)->logAccess($student, $actor, 'verification_' . $decision);
        $this->saved = true;
        $this->showVerificationModal = false;
    }

    public function openVerificationConfirmation(): void
    {
        $this->authorizeTrainer();
        abort_unless($this->selectedStudent()->campus_status === 'pending', 409);
        $this->showVerificationModal = true;
    }

    public function saveProjectProgress(): void
    {
        $actor = $this->authorizeTrainer();
        $student = $this->selectedStudent();
        abort_unless($student->isCampusVerified(), 403);
        $validated = $this->validate([
            'projectPhase' => ['required', 'in:proposal,research,development,writing,defense'],
            'projectStatus' => ['required', 'in:active,submitted,completed,paused'],
            'defenseAt' => ['nullable', 'date'],
            'similarityPercent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $project = $student->campusProject()->firstOrCreate(['user_id' => $student->getKey()], ['milestones' => app(CampusService::class)->defaultMilestones()]);
        $project
            ->forceFill([
                'phase' => $validated['projectPhase'],
                'status' => $validated['projectStatus'],
                'defense_at' => $validated['defenseAt'] ?: null,
                'similarity_percent' => $validated['similarityPercent'] !== '' ? $validated['similarityPercent'] : null,
            ])
            ->save();
        app(CampusService::class)->logAccess($student, $actor, 'project_progress_updated', ['phase' => $project->phase, 'status' => $project->status]);
        $student->notify(new CampusUpdateNotification('Votre projet Campus a été mis à jour', $actor->name . ' a actualisé le suivi de votre projet de fin d’études.', route('dashboard.campus'), 'project_progress'));
        $this->saved = true;
    }

    public function addTrainerNote(): void
    {
        $actor = $this->authorizeTrainer();
        $student = $this->selectedStudent();
        $validated = $this->validate(['journalContent' => ['required', 'string', 'min:3', 'max:5000']]);
        $project = $student->campusProject()->first();

        CampusJournalEntry::query()->create([
            'student_id' => $student->getKey(),
            'author_id' => $actor->getKey(),
            'campus_project_id' => $project?->getKey(),
            'content' => trim($validated['journalContent']),
            'visibility' => 'shared',
        ]);

        app(CampusService::class)->logAccess($student, $actor, 'trainer_note_added');
        $student->notify(new CampusUpdateNotification('Votre encadrant vous a laissé une note', $actor->name . ' a ajouté un commentaire à votre suivi Campus.', route('dashboard.campus'), 'trainer_note'));
        $this->journalContent = '';
        $this->saved = true;
    }

    public function updateMeeting(): void
    {
        $actor = $this->authorizeTrainer();
        $student = $this->selectedStudent();
        abort_unless($student->isCampusVerified(), 403);
        $validated = $this->validate([
            'meetingId' => ['required', 'uuid', 'exists:campus_meetings,id'],
            'meetingStatus' => ['required', 'in:confirmed,completed,cancelled'],
            'meetingStartsAt' => ['nullable', 'date'],
            'meetingUrl' => ['nullable', 'url:http,https', 'max:2048'],
            'meetingNote' => ['nullable', 'string', 'max:2000'],
        ]);

        $meeting = $student->campusMeetings()->whereKey($validated['meetingId'])->where('trainer_id', $actor->getKey())->firstOrFail();

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'meetingUrl' => $validated['meetingUrl'] ?? null,
            'meetingNote' => $validated['meetingNote'] ?? null,
        ]);
        if ($validated['meetingStatus'] === 'confirmed') {
            abort_unless(filled($validated['meetingStartsAt']) && now()->parse($validated['meetingStartsAt'])->isFuture(), 422, __('Choisissez une date future pour confirmer le rendez-vous.'));
        }
        abort_unless($meeting->status !== 'cancelled', 409);
        if ($validated['meetingStatus'] === 'completed') {
            abort_unless($meeting->starts_at !== null && $meeting->starts_at->isPast(), 409, __('Un rendez-vous ne peut être terminé qu’après son horaire prévu.'));
        }
        if ($validated['meetingStatus'] === 'cancelled') {
            abort_unless($meeting->starts_at === null || $meeting->starts_at->isFuture(), 409, __('Un rendez-vous passé ne peut plus être annulé.'));
        }
        $meeting
            ->forceFill([
                'status' => $validated['meetingStatus'],
                'starts_at' => $validated['meetingStartsAt'] ?: $meeting->starts_at,
                'meeting_url' => filled($validated['meetingUrl'] ?? null) ? trim($validated['meetingUrl']) : null,
                'trainer_note' => filled($validated['meetingNote'] ?? null) ? trim($validated['meetingNote']) : null,
                'cancelled_at' => $validated['meetingStatus'] === 'cancelled' ? now() : null,
            ])
            ->save();
        app(CampusService::class)->logAccess($student, $actor, 'meeting_updated', ['meeting_id' => $meeting->getKey()]);
        $statusLabel = match ($meeting->status) {
            'confirmed' => 'confirmé',
            'completed' => 'terminé',
            default => 'annulé',
        };
        $meetingDetails = $meeting->starts_at ? ' prévu le ' . $meeting->starts_at->translatedFormat('j F à H:i') : '';
        $student->notify(new CampusUpdateNotification('Mise à jour de votre rendez-vous Campus', $actor->name . ' a ' . $statusLabel . ' le rendez-vous « ' . $meeting->topic . ' »' . $meetingDetails . '.', route('dashboard.campus'), 'meeting_updated'));
        $this->saved = true;
    }

    public function selectMeeting(string $meetingId): void
    {
        $actor = $this->authorizeTrainer();
        $meeting = $this->selectedStudent()->campusMeetings()->whereKey($meetingId)->where('trainer_id', $actor->getKey())->firstOrFail();

        $this->meetingId = (string) $meeting->getKey();
        $this->meetingStartsAt = $meeting->starts_at?->format('Y-m-d\\TH:i') ?? '';
        $this->meetingStatus = $meeting->status;
        $this->meetingUrl = (string) ($meeting->meeting_url ?? '');
        $this->meetingNote = (string) ($meeting->trainer_note ?? '');
    }

    public function resolvePrivacyRequest(): void
    {
        $actor = $this->authorizeTrainer();
        $validated = $this->validate([
            'privacyRequestId' => ['required', 'uuid', 'exists:campus_privacy_requests,id'],
            'privacyStatus' => ['required', 'in:completed,rejected'],
        ]);
        $request = CampusPrivacyRequest::query()->whereKey($validated['privacyRequestId'])->where('status', 'pending')->firstOrFail();
        $student = $request->user;

        if ($request->request_type === 'deletion' && $validated['privacyStatus'] === 'completed') {
            $this->eraseCampusData($student);
        }

        $request
            ->forceFill([
                'status' => $validated['privacyStatus'],
                'resolved_by' => $actor->getKey(),
                'resolved_at' => now(),
            ])
            ->save();
        if ($request->request_type !== 'deletion' || $validated['privacyStatus'] !== 'completed') {
            app(CampusService::class)->logAccess($student, $actor, 'privacy_request_resolved', ['type' => $request->request_type]);
        }
        $this->saved = true;
    }

    public function startNewGroup(): void
    {
        $this->authorizeTrainer();
        $this->resetValidation();
        $this->editingGroupId = null;
        $this->groupName = '';
        $this->groupDescription = '';
        $this->groupStartsAt = '';
        $this->groupIsActive = true;
        $this->groupVisibility = CampusGroup::VISIBILITY_PUBLIC;
        $this->groupJoinPolicy = CampusGroup::JOIN_POLICY_OPEN;
        $this->groupCoverPosition = CampusGroup::COVER_POSITION_CENTER;
        $this->groupAvatar = null;
        $this->groupCover = null;
        $this->clearGroupAvatar = false;
        $this->clearGroupCover = false;
    }

    public function editGroup(string $groupId): void
    {
        $this->authorizeTrainer();
        $group = CampusGroup::query()->findOrFail($groupId);
        $this->resetValidation();
        $this->editingGroupId = (string) $group->getKey();
        $this->groupName = $group->name;
        $this->groupDescription = (string) ($group->description ?? '');
        $this->groupStartsAt = $group->starts_at?->format('Y-m-d\\TH:i') ?? '';
        $this->groupIsActive = $group->is_active;
        $this->groupVisibility = $group->visibility;
        $this->groupJoinPolicy = $group->join_policy;
        $this->groupCoverPosition = (string) $group->cover_position;
        $this->groupAvatar = null;
        $this->groupCover = null;
        $this->clearGroupAvatar = false;
        $this->clearGroupCover = false;
    }

    public function updatedGroupAvatar(): void
    {
        $this->clearGroupAvatar = false;
    }

    public function updatedGroupCover(): void
    {
        $this->clearGroupCover = false;
        $this->resetValidation('groupCover');
    }

    public function removeGroupAvatar(): void
    {
        $this->authorizeTrainer();
        $this->groupAvatar = null;
        $this->clearGroupAvatar = true;
    }

    public function removeGroupCover(): void
    {
        $this->authorizeTrainer();
        $this->groupCover = null;
        $this->clearGroupCover = true;
    }

    public function saveGroup(): void
    {
        $actor = $this->authorizeTrainer();
        $validated = $this->validate([
            'editingGroupId' => ['nullable', 'uuid', 'exists:campus_groups,id'],
            'groupName' => ['required', 'string', 'max:140'],
            'groupDescription' => ['nullable', 'string', 'max:1000'],
            'groupStartsAt' => ['nullable', 'date'],
            'groupIsActive' => ['required', 'boolean'],
            'groupVisibility' => ['required', Rule::in(array_keys(CampusGroup::visibilityOptions()))],
            'groupJoinPolicy' => ['required', Rule::in(array_keys(CampusGroup::joinPolicyOptions()))],
            'groupCoverPosition' => ['required', Rule::in(array_keys(CampusGroup::coverPositionOptions()))],
            'groupAvatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=1600,max_height=1600'],
            'groupCover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=800,min_height=450,max_width=4096,max_height=2304'],
        ], [
            'groupCover.dimensions' => __('validation.custom.groupCover.dimensions'),
        ]);

        $group = filled($validated['editingGroupId'] ?? null) ? CampusGroup::query()->findOrFail($validated['editingGroupId']) : new CampusGroup(['created_by' => $actor->getKey()]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'groupName' => $validated['groupName'],
            'groupDescription' => $validated['groupDescription'] ?? null,
        ]);
        $oldAvatarPath = $group->avatar_path;
        $oldCoverPath = $group->cover_path;
        $group
            ->fill([
                'name' => trim($validated['groupName']),
                'description' => trim((string) ($validated['groupDescription'] ?? '')) ?: null,
                'starts_at' => $validated['groupStartsAt'] ?: null,
                'is_active' => $validated['groupIsActive'],
                'visibility' => $validated['groupVisibility'],
                'join_policy' => $validated['groupJoinPolicy'],
                'cover_position' => $validated['groupCoverPosition'],
            ])
            ->save();

        $avatarPath = $this->groupAvatar?->store('campus/groups/' . $group->getKey(), 'local') ?? $oldAvatarPath;
        $coverPath = $this->groupCover?->store('campus/groups/' . $group->getKey(), 'local') ?? $oldCoverPath;
        $group
            ->forceFill([
                'avatar_path' => $this->clearGroupAvatar ? null : $avatarPath,
                'cover_path' => $this->clearGroupCover ? null : $coverPath,
            ])
            ->save();

        if (($this->clearGroupAvatar || $this->groupAvatar) && filled($oldAvatarPath)) {
            Storage::disk('public')->delete($oldAvatarPath);
            Storage::disk('local')->delete($oldAvatarPath);
        }

        if (($this->clearGroupCover || $this->groupCover) && filled($oldCoverPath)) {
            Storage::disk('public')->delete($oldCoverPath);
            Storage::disk('local')->delete($oldCoverPath);
        }

        $this->startNewGroup();
        $this->saved = true;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $this->authorizeTrainer();
        $students = $this->studentsQuery()->paginate(12);
        $student = blank($this->selectedStudentId) ? null : $this->studentsQuery()->find($this->selectedStudentId);
        $groups = $this->groupsQuery()->paginate(8, ['*'], 'groupsPage');
        $groupCounts = [
            'total' => CampusGroup::query()->count(),
            'active' => CampusGroup::query()->where('is_active', true)->count(),
            'paused' => CampusGroup::query()->where('is_active', false)->count(),
        ];
        $editingGroup = blank($this->editingGroupId)
            ? null
            : CampusGroup::query()->find($this->editingGroupId);

        if (!$student instanceof User) {
            return [
                'students' => $students,
                'student' => null,
                'project' => null,
                'journal' => collect(),
                'meetings' => collect(),
                'privacyRequests' => CampusPrivacyRequest::query()->with('user')->where('status', 'pending')->latest()->limit(20)->get(),
                'groups' => $groups,
                'groupCounts' => $groupCounts,
                'editingGroup' => $editingGroup,
                'counts' => [
                    'pending' => User::query()->where('campus_status', 'pending')->count(),
                    'verified' => User::query()->where('campus_status', 'verified')->count(),
                    'rejected' => User::query()->where('campus_status', 'rejected')->count(),
                ],
            ];
        }

        $project = $student
            ->campusProject()
            ->with(['academicSupervisor', 'technicalSupervisor'])
            ->first();
        $journal = $student->campusJournalEntries()->where(fn($query) => $query->where('visibility', 'shared')->orWhere('author_id', $student->getKey()))->with('author')->latest()->limit(20)->get();
        $meetings = $student->campusMeetings()->with('trainer')->latest('starts_at')->limit(10)->get();
        $privacyRequests = CampusPrivacyRequest::query()->with('user')->where('status', 'pending')->latest()->limit(20)->get();
        return [
            'students' => $students,
            'student' => $student,
            'project' => $project,
            'journal' => $journal,
            'meetings' => $meetings,
            'privacyRequests' => $privacyRequests,
            'groups' => $groups,
            'groupCounts' => $groupCounts,
            'editingGroup' => $editingGroup,
            'counts' => [
                'pending' => User::query()->where('campus_status', 'pending')->count(),
                'verified' => User::query()->where('campus_status', 'verified')->count(),
                'rejected' => User::query()->where('campus_status', 'rejected')->count(),
            ],
        ];
    }

    private function groupsQuery(): Builder
    {
        return CampusGroup::query()
            ->withCount(['activeMembers', 'pendingMembers'])
            ->when(trim($this->groupSearch) !== '', function (Builder $query): void {
                $term = '%'.addcslashes(trim($this->groupSearch), '%_\\').'%';
                $query->where(fn (Builder $nested): Builder => $nested
                    ->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term));
            })
            ->when($this->groupStatusFilter !== 'all', fn (Builder $query): Builder => $query
                ->where('is_active', $this->groupStatusFilter === 'active'))
            ->when($this->groupVisibilityFilter !== 'all', fn (Builder $query): Builder => $query
                ->where('visibility', $this->groupVisibilityFilter))
            ->when($this->groupJoinPolicyFilter !== 'all', fn (Builder $query): Builder => $query
                ->where('join_policy', $this->groupJoinPolicyFilter))
            ->orderByDesc('is_active')
            ->orderBy('name');
    }

    private function studentsQuery()
    {
        return User::query()
            ->whereNotNull('campus_status')
            ->where('campus_status', '!=', 'not_requested')
            ->when($this->filter !== 'all', fn($query) => $query->where('campus_status', $this->filter))
            ->when(trim($this->search) !== '', function ($query): void {
                $term = '%' . addcslashes(trim($this->search), '%_\\') . '%';
                $query->where(function ($nested) use ($term): void {
                    $nested->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('campus_university', 'like', $term)->orWhere('campus_program', 'like', $term);
                });
            })
            ->with('campusProject')
            ->orderByRaw("CASE campus_status WHEN 'pending' THEN 0 WHEN 'verified' THEN 1 WHEN 'rejected' THEN 2 ELSE 3 END")
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    private function selectedStudent(): User
    {
        $userId = $this->selectedStudentId;
        if (blank($userId)) {
            $userId = (string) ($this->studentsQuery()->value('id') ?? '');
            $this->selectedStudentId = $userId;
        }

        return $this->studentsQuery()->findOrFail($userId);
    }

    private function authorizeTrainer(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail() && $user->canAccessTrainerDashboard(), 403);

        return $user;
    }

    private function eraseCampusData(User $student): void
    {
        $proof = $student->campus_verification_proof_path;
        DB::transaction(function () use ($student): void {
            $student->campusGroups()->detach();
            $student->campusAccessLogs()->delete();
            $student->campusJournalEntries()->delete();
            $student->campusMeetings()->delete();
            $student->campusProject()->delete();
            $student->campusPrivacyRequests()->where('request_type', '!=', 'deletion')->delete();
            $student
                ->forceFill([
                    'campus_university' => null,
                    'campus_faculty' => null,
                    'campus_program' => null,
                    'campus_promotion' => null,
                    'campus_email' => null,
                    'campus_semester_goal' => null,
                    'campus_consent_at' => null,
                    'campus_verified_at' => null,
                    'campus_verified_by' => null,
                    'campus_verification_proof_path' => null,
                    'campus_rejection_reason' => null,
                    'campus_show_in_directory' => false,
                    'campus_share_progress' => false,
                    'campus_status' => 'not_requested',
                ])
                ->save();
        });

        if (filled($proof)) {
            Storage::disk('local')->delete($proof);
        }
    }
};
?>

<flux:main data-no-global-animations
    class="competition-interface min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-7 sm:py-6 lg:px-10">
    @php
        $phaseOptions = [
            'proposal' => __('Proposition'),
            'research' => __('Recherche'),
            'development' => __('Réalisation'),
            'writing' => __('Rédaction'),
            'defense' => __('Soutenance'),
        ];
        $projectStatusOptions = [
            'active' => __('En cours'),
            'submitted' => __('Déposé'),
            'completed' => __('Terminé'),
            'paused' => __('En pause'),
        ];
        $meetingStatusOptions = [
            'confirmed' => __('Confirmer'),
            'completed' => __('Terminé'),
            'cancelled' => __('Annuler'),
        ];
        $privacyResolutionOptions = [
            'completed' => __('Traiter'),
            'rejected' => __('Refuser'),
        ];
    @endphp
    <div class="mx-auto w-full min-w-0 max-w-7xl space-y-6">
        <header class="flex flex-col justify-between gap-4 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:flex-row sm:items-end sm:p-6">
            <div class="min-w-0">
                <p
                    class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 text-[11px] font-semibold uppercase tracking-[.14em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                    <flux:icon.academic-cap class="size-3.5" />
                    {{ __('Suivi pédagogique') }}
                </p>
                <h1
                    class="mt-3 flex items-center gap-3 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                        <flux:icon.building-library class="size-5" />
                    </span>
                    {{ __('Espace Campus') }}
                </h1>
                <p class="mt-1.5 text-sm text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Vérifiez les profils, suivez les TFC et coordonnez les rendez-vous et les demandes de confidentialité.') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('dashboard.community.manage')" wire:navigate icon="user-group" variant="outline"
                    class="w-full rounded-xs sm:w-auto">
                    {{ __('Communauté') }}
                </flux:button>
                <flux:button :href="route('dashboard.campus')" wire:navigate icon="academic-cap" variant="primary"
                    class="w-full rounded-xs sm:w-auto">
                    {{ __('Voir l’espace apprenant') }}
                </flux:button>
            </div>
        </header>

        @if ($saved)
            <flux:callout variant="success" color="emerald" icon="check-circle"
                :heading="__('Les modifications ont été enregistrées.')" role="status">
                <x-slot name="controls">
                    <flux:button type="button" variant="ghost" size="sm" icon="x-mark" class="shrink-0"
                        :aria-label="__('Fermer le message')" title="{{ __('Fermer le message') }}"
                        wire:click="dismissSavedMessage" />
                </x-slot>
            </flux:callout>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card :label="__('À vérifier')" :value="(string) $counts['pending']" :badge="$counts['pending'] > 0 ? __('Prioritaire') : __('À jour')" icon="clock" tone="amber"
                :series="[0, 2, 1, 3, max(1, $counts['pending'])]" />
            <x-stat-card :label="__('Vérifiés')" :value="(string) $counts['verified']" :badge="__('Étudiants actifs')" icon="check-badge" tone="emerald"
                :series="[1, 3, 4, 6, max(2, $counts['verified'])]" />
            <x-stat-card :label="__('À corriger')" :value="(string) $counts['rejected']" :badge="__('Dossiers renvoyés')" icon="exclamation-triangle"
                tone="rose" :series="[0, 1, 1, 2, max(1, $counts['rejected'])]" />
            <x-stat-card :label="__('Confidentialité')" :value="(string) $privacyRequests->count()" :badge="__('En attente')" icon="shield-check" tone="blue"
                :series="[0, 1, 0, 2, max(1, $privacyRequests->count())]" />
        </section>

        <div class="grid min-w-0 gap-6 xl:grid-cols-[minmax(25.5rem,.92fr)_minmax(0,1.32fr)]">
            <aside
                class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5">
                <div class="flex flex-wrap items-center gap-1.5 sm:flex-nowrap">
                    @foreach ([
        'pending' => ['label' => __('À vérifier'), 'icon' => 'clock'],
        'verified' => ['label' => __('Vérifiés'), 'icon' => 'check-badge'],
        'rejected' => ['label' => __('À corriger'), 'icon' => 'exclamation-triangle'],
        'all' => ['label' => __('Tous'), 'icon' => 'users'],
    ] as $key => $filterMeta)
                        <button type="button" wire:click="$set('filter', '{{ $key }}')"
                            @class([
                                'inline-flex shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-xs border px-2.5 py-1.5 text-xs font-semibold transition',
                                'border-emerald-600/40 bg-emerald-500/15 text-emerald-800 dark:border-emerald-400/45 dark:bg-emerald-500/15 dark:text-emerald-300' =>
                                    $filter === $key,
                                'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#566b62] hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#a4b9b1]' =>
                                    $filter !== $key,
                            ])>
                            <flux:icon :name="$filterMeta['icon']" class="size-3.5 shrink-0" />
                            <span>{{ $filterMeta['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="mt-4">
                    <flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass"
                        :placeholder="__('Nom, établissement ou formation')" />
                </div>

                <div class="mt-4 space-y-2">
                    @forelse ($students as $campusStudent)
                        <button type="button" wire:key="campus-student-{{ $campusStudent->id }}"
                            wire:click="selectStudent('{{ $campusStudent->id }}')" @class([
                                'w-full min-w-0 rounded-sm border p-3.5 text-left transition-colors',
                                'border-emerald-600/50 bg-emerald-500/[0.08] dark:border-emerald-400/50' =>
                                    (string) $campusStudent->id === $selectedStudentId,
                                'border-emerald-950/[0.08] bg-[#f8fbf9] hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e]' =>
                                    (string) $campusStudent->id !== $selectedStudentId,
                            ])>
                            <div class="flex items-center justify-between gap-2">
                                <span class="min-w-0 truncate text-sm font-semibold">{{ $campusStudent->name }}</span>
                                <flux:badge size="sm"
                                    :color="$campusStudent->campus_status === 'verified' ? 'emerald' : ($campusStudent->campus_status === 'rejected' ? 'rose' : 'amber')">
                                    {{ User::campusStatuses()[$campusStudent->campus_status] ?? $campusStudent->campus_status }}
                                </flux:badge>
                            </div>
                            <p class="mt-1 truncate text-xs text-[#64776f] dark:text-[#91a89f]">
                                {{ $campusStudent->campus_university }} · {{ $campusStudent->campus_program }}</p>
                        </button>
                    @empty
                        <flux:callout variant="secondary" icon="user-group"
                            :heading="__('Aucun profil Campus dans cette liste.')" />
                    @endforelse
                </div>
                <div class="mt-4">{{ $students->links() }}</div>
            </aside>

            <div class="min-w-0 space-y-6">
                @if (!$student)
                    <flux:callout variant="secondary" icon="academic-cap"
                        :heading="__('Sélectionnez un profil Campus')">
                        <flux:callout.text>
                            {{ __('Aucun profil étudiant ne correspond à ces filtres ou aucun dossier n’est sélectionné.') }}
                        </flux:callout.text>
                    </flux:callout>
                @else
                    @if ($student->campus_status === 'pending')
                        <section
                            class="min-w-0 rounded-sm border border-amber-500/30 bg-white p-5 dark:border-amber-400/25 dark:bg-[#0c1815] sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex min-w-0 items-start gap-3.5">
                                    <span
                                        class="grid size-10 shrink-0 place-items-center rounded-xs border border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                        <flux:icon.shield-check class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[.14em] text-amber-700 dark:text-amber-300">
                                            <flux:icon.lock-closed class="size-3.5" />
                                            {{ __('Justificatif privé') }}
                                        </p>
                                        <h2
                                            class="mt-1.5 text-xl font-bold tracking-tight text-[#12251d] dark:text-white sm:text-2xl">
                                            {{ __('Vérification de :name', ['name' => $student->name]) }}</h2>
                                        <p
                                            class="mt-1.5 max-w-2xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">
                                            {{ __('Le document est conservé dans le stockage privé et sera supprimé après décision.') }}
                                        </p>
                                    </div>
                                </div>
                                <flux:button wire:click="downloadProof" variant="outline" icon="arrow-down-tray"
                                    class="w-full sm:w-auto">
                                    {{ __('Ouvrir le justificatif') }}
                                </flux:button>
                            </div>
                            <dl class="mt-6 grid gap-3 sm:grid-cols-2">
                                @foreach ([['label' => __('Université'), 'value' => $student->campus_university, 'icon' => 'building-library'], ['label' => __('Faculté'), 'value' => $student->campus_faculty, 'icon' => 'academic-cap'], ['label' => __('Formation'), 'value' => $student->campus_program, 'icon' => 'book-open'], ['label' => __('Promotion'), 'value' => $student->campus_promotion, 'icon' => 'user-group'], ['label' => __('Adresse Campus'), 'value' => $student->campus_email, 'icon' => 'envelope'], ['label' => __('Objectif'), 'value' => $student->campus_semester_goal, 'icon' => 'flag']] as $detailIndex => $campusDetail)
                                    <div wire:key="campus-profile-detail-{{ $detailIndex }}"
                                        @class([
                                            'group min-w-0 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 transition-colors dark:border-white/[0.08] dark:bg-[#08120e]',
                                            'sm:col-span-2' => $campusDetail['label'] === __('Objectif'),
                                        ])>
                                        <dt
                                            class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[.1em] text-[#5c7d71] dark:text-[#8ea99e]">
                                            <span
                                                class="grid size-6 shrink-0 place-items-center rounded-xs border border-emerald-950/[0.08] bg-white text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-emerald-300">
                                                <flux:icon :name="$campusDetail['icon']" class="size-3.5" />
                                            </span>
                                            {{ $campusDetail['label'] }}
                                        </dt>
                                        <dd
                                            class="mt-2 break-words whitespace-pre-line text-sm font-semibold leading-6 text-[#17352a] dark:text-[#e7f2ed] sm:text-[15px]">
                                            @if ($campusDetail['label'] === __('Adresse Campus') && filled($campusDetail['value']))
                                                <a href="mailto:{{ $campusDetail['value'] }}"
                                                    class="underline decoration-emerald-600/30 underline-offset-4 hover:text-emerald-800 dark:hover:text-emerald-200">{{ $campusDetail['value'] }}</a>
                                            @else
                                                {{ $campusDetail['value'] ?: '—' }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                            <div class="mt-5 flex flex-wrap gap-3">
                                <flux:button type="button" wire:click="openVerificationConfirmation" variant="primary"
                                    icon="check-circle" class="w-full sm:w-auto">
                                    {{ __('Vérifier le profil') }}
                                </flux:button>
                                <flux:button wire:click="reviewVerification('reject')" variant="danger" icon="x-circle"
                                    class="w-full sm:w-auto">
                                    {{ __('Demander une correction') }}
                                </flux:button>
                            </div>
                            @if ($errors->has('rejectionReason'))
                                <div
                                    class="mt-4 space-y-3 rounded-xl border border-rose-500/25 bg-rose-50/50 p-4 dark:bg-rose-950/20">
                                    <flux:field>
                                        <flux:label>{{ __('Motif du rejet') }}</flux:label>
                                        <flux:textarea wire:model="rejectionReason" rows="3" />
                                        <flux:error name="rejectionReason" />
                                    </flux:field>
                                    <flux:button wire:click="reviewVerification('reject')" variant="danger"
                                        size="sm">{{ __('Confirmer le rejet') }}</flux:button>
                                </div>
                            @endif
                        </section>
                    @endif

                    <flux:modal wire:model="showVerificationModal" variant="floating" class="w-full max-w-lg">
                        <div class="space-y-4">
                            <div class="flex items-start gap-3">
                                <span
                                    class="grid size-11 shrink-0 place-items-center bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                    <flux:icon.shield-check class="size-5" />
                                </span>
                                <div>
                                    <p
                                        class="font-mono text-xs uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">
                                        {{ __('Validation Campus') }}</p>
                                    <flux:heading size="lg" class="mt-1">
                                        {{ __('Vérifier le profil de :name ?', ['name' => $student->name]) }}
                                    </flux:heading>
                                    <flux:text class="mt-2">
                                        {{ __('Le profil sera validé et le justificatif privé sera supprimé définitivement.') }}
                                    </flux:text>
                                </div>
                            </div>
                            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <flux:button type="button" variant="ghost"
                                    wire:click="$set('showVerificationModal', false)">{{ __('Annuler') }}
                                </flux:button>
                                <flux:button type="button" variant="primary" icon="check-circle"
                                    wire:click="reviewVerification('approve')">{{ __('Confirmer la vérification') }}
                                </flux:button>
                            </div>
                        </div>
                    </flux:modal>

                    <section
                        class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p
                                    class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">
                                    {{ __('TFC et soutenance') }}</p>
                                <h2 class="mt-1.5 break-words text-xl font-bold sm:text-2xl">
                                    {{ $project?->title ?? __('Projet non renseigné') }}</h2>
                            </div>
                            <flux:badge color="emerald">{{ $project?->progressPercentage() ?? 0 }}%</flux:badge>
                        </div>

                        @if ($student->isCampusVerified())
                            <form wire:submit="saveProjectProgress" novalidate
                                class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2">
                                <x-listbox-select wire:model="projectPhase" :label="__('Phase')" :options="$phaseOptions" />
                                <x-listbox-select wire:model="projectStatus" :label="__('État du dossier')" :options="$projectStatusOptions" />
                                <x-date-picker wire:model="defenseAt" mode="datetime" :label="__('Date de soutenance')" />
                                <flux:field class="min-w-0">
                                    <flux:label>{{ __('Similarité (%)') }}</flux:label>
                                    <flux:input type="number" min="0" max="100" step="0.01"
                                        wire:model="similarityPercent" />
                                    <flux:error name="similarityPercent" />
                                </flux:field>
                                <div class="sm:col-span-2">
                                    <flux:button type="submit" variant="primary" class="w-full sm:w-auto">
                                        {{ __('Enregistrer le suivi') }}</flux:button>
                                </div>
                            </form>
                        @else
                            <flux:callout class="mt-4" variant="warning" icon="lock-closed"
                                :heading="__('Dossier en attente de vérification')">
                                <flux:callout.text>
                                    {{ __('Le suivi du projet s’ouvre après validation du statut Campus.') }}
                                </flux:callout.text>
                            </flux:callout>
                        @endif
                    </section>

                    <section
                        class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <h2 class="text-lg font-bold">{{ __('Journal partagé') }}</h2>
                        <form wire:submit="addTrainerNote" novalidate class="mt-4 flex flex-col gap-3">
                            <flux:field>
                                <flux:textarea wire:model="journalContent" rows="3" maxlength="5000"
                                    :placeholder="__('Ajouter un retour visible par l’étudiant…')" />
                                <flux:error name="journalContent" />
                            </flux:field>
                            <flux:button type="submit" variant="outline" icon="chat-bubble-left-right"
                                class="w-full rounded-xs sm:w-fit">{{ __('Ajouter une note') }}</flux:button>
                        </form>
                        <div class="mt-5 space-y-2.5">
                            @forelse ($journal as $entry)
                                <article class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <div class="flex min-w-0 flex-wrap items-center justify-between gap-3">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-user-avatar :user="$entry->author" size="size-10" shape="rounded-full"
                                                :alt="$entry->author?->name ?? __('Utilisateur inconnu')" />
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-semibold text-[#17352a] dark:text-[#e7f2ed]">
                                                    {{ $entry->author?->name ?? __('Utilisateur inconnu') }}</p>
                                                <p class="text-xs text-[#64776f] dark:text-[#91a89f]">
                                                    {{ __('Note partagée') }}</p>
                                            </div>
                                        </div>
                                        <time
                                            class="shrink-0 text-xs text-[#64776f] dark:text-[#91a89f]">{{ $entry->created_at->translatedFormat('d/m/Y · H:i') }}</time>
                                    </div>
                                    <p class="mt-3 whitespace-pre-line text-sm leading-6">{{ $entry->content }}</p>
                                </article>
                            @empty
                                <flux:callout variant="secondary" icon="document-text"
                                    :heading="__('Aucune note partagée pour le moment.')" />
                            @endforelse
                        </div>
                    </section>

                    <section
                        class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <h2 class="text-lg font-bold">{{ __('Rendez-vous') }}</h2>
                        <div class="mt-4 space-y-3">
                            @forelse ($meetings as $meeting)
                                <article wire:key="campus-meeting-{{ $meeting->id }}"
                                    class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <form wire:submit="updateMeeting" novalidate
                                        class="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(16rem,.9fr)]">
                                        <input type="hidden" wire:model="meetingId" value="{{ $meeting->id }}" />

                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="font-semibold">{{ $meeting->topic }}</p>
                                                <flux:badge size="sm"
                                                    :color="$meeting->status === 'confirmed' || $meeting->status === 'completed' ? 'emerald' : ($meeting->status === 'cancelled' ? 'rose' : 'amber')">
                                                    {{ __('campus.meeting_status.' . $meeting->status) }}
                                                </flux:badge>
                                            </div>
                                            <p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">
                                                {{ $meeting->starts_at?->translatedFormat('d/m/Y · H:i') }} ·
                                                {{ __('campus.modality.' . $meeting->modality) }}</p>
                                            <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">
                                                {{ __('Demande de :name', ['name' => $student->name]) }}</p>
                                            @if ($meeting->student_note)
                                                <p class="mt-2 text-sm">{{ $meeting->student_note }}</p>
                                            @endif
                                        </div>

                                        <div class="grid min-w-0 gap-2.5">
                                            <x-date-picker wire:model="meetingStartsAt" mode="datetime"
                                                :label="__('Date et heure')" />
                                            <x-listbox-select wire:model="meetingStatus" :label="__('Statut')"
                                                :options="$meetingStatusOptions" />
                                            <flux:field>
                                                <flux:input wire:model="meetingUrl" type="url"
                                                    :placeholder="__('Lien de la réunion')" />
                                                <flux:error name="meetingUrl" />
                                            </flux:field>
                                            <flux:field>
                                                <flux:input wire:model="meetingNote"
                                                    :placeholder="__('Note pour l’étudiant')" />
                                                <flux:error name="meetingNote" />
                                            </flux:field>
                                        </div>

                                        <div
                                            class="col-span-full flex min-w-0 flex-col gap-2 border-t border-[#d7e4dd]/70 pt-3 dark:border-white/10 sm:flex-row sm:flex-wrap sm:items-center">
                                            <x-campus-meeting-calendar-links :meeting="$meeting" />
                                            <div class="flex flex-col gap-2 sm:flex-row">
                                                <flux:button type="button"
                                                    wire:click="selectMeeting('{{ $meeting->id }}')"
                                                    variant="outline" size="sm" class="w-full sm:w-auto">
                                                    {{ __('Sélectionner') }}</flux:button>
                                                <flux:button type="submit" variant="primary" size="sm"
                                                    class="w-full sm:w-auto">{{ __('Enregistrer ce rendez-vous') }}
                                                </flux:button>
                                            </div>
                                        </div>
                                    </form>
                                </article>
                            @empty
                                <flux:callout variant="secondary" icon="calendar-days"
                                    :heading="__('Aucun rendez-vous demandé.')" />
                            @endforelse
                        </div>
                    </section>

                    <section
                        class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        <h2 class="text-lg font-bold">{{ __('Confidentialité') }}</h2>
                        <div class="mt-4 min-w-0">
                            <h3 class="text-sm font-semibold">{{ __('Demandes à traiter') }}</h3>
                            <div class="mt-3 space-y-2.5">
                                @forelse ($privacyRequests as $request)
                                    <article class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                        <p class="font-semibold">
                                            {{ __('campus.privacy_request.' . $request->request_type) }} ·
                                            {{ $request->user?->name }}</p>
                                        <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">
                                            {{ $request->created_at->translatedFormat('d/m/Y · H:i') }}</p>
                                        <div class="mt-3 flex gap-2">
                                            <flux:button type="button"
                                                wire:click="$set('privacyRequestId', '{{ $request->id }}')"
                                                variant="outline" size="sm">{{ __('Choisir') }}</flux:button>
                                        </div>
                                    </article>
                                @empty
                                    <flux:callout variant="secondary" icon="shield-check"
                                        :heading="__('Aucune demande en attente.')" />
                                @endforelse
                            </div>
                            @if ($privacyRequestId)
                                <div
                                    class="mt-3 space-y-3 rounded-xl border border-emerald-500/25 bg-[#f8fbf9] p-4 dark:bg-[#08120f]">
                                    <x-listbox-select wire:model="privacyStatus" :label="__('Décision')"
                                        :options="$privacyResolutionOptions" />
                                    <flux:button type="button" x-data
                                        @click="$dispatch('gaudev-confirm', {
                                                componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                method: 'resolvePrivacyRequest',
                                                kicker: @js(__('Traitement RGPD')),
                                                title: @js(__('Confirmer cette décision ?')),
                                                message: @js(__('Confirmer le traitement de cette demande ?')),
                                                confirmLabel: @js(__('Confirmer')),
                                                variant: 'primary',
                                                icon: 'shield-check',
                                            })"
                                        variant="primary" size="sm">
                                        {{ __('Confirmer') }}
                                    </flux:button>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        </div>

        <section
            class="min-w-0 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="font-mono text-[11px] uppercase tracking-[.14em] text-emerald-700 dark:text-emerald-300">
                        {{ __('Communauté Campus') }}</p>
                    <h2 class="mt-1 text-lg font-bold">{{ __('Groupes Campus') }}</h2>
                    <p class="mt-1 max-w-2xl text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ __('Gérez les groupes, prévisualisez leurs images et gardez les espaces actifs en tête.') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('État des groupes') }}">
                    <flux:badge color="emerald" icon="user-group">{{ $groupCounts['total'] }} {{ __('groupes') }}</flux:badge>
                    <flux:badge color="green" icon="check-circle">{{ $groupCounts['active'] }} {{ __('actifs') }}</flux:badge>
                    @if ($groupCounts['paused'] > 0)
                        <flux:badge color="zinc" icon="pause">{{ $groupCounts['paused'] }} {{ __('en pause') }}</flux:badge>
                    @endif
                </div>
            </div>
            <div class="mt-5 grid min-w-0 max-w-full grid-cols-1 gap-6 xl:grid-cols-[minmax(18rem,.72fr)_minmax(0,1.28fr)]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-sm font-semibold">{{ __('Créer et modifier les groupes') }}</h3>
                        @if ($editingGroupId)
                            <flux:button type="button" variant="ghost" size="sm" icon="plus"
                                wire:click="startNewGroup">{{ __('Nouveau groupe') }}</flux:button>
                        @endif
                    </div>
                    <form wire:submit="saveGroup" novalidate
                        class="mt-3 space-y-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <p class="text-sm font-semibold">
                            {{ $editingGroupId ? __('Modifier le groupe') : __('Créer un groupe') }}</p>
                        <flux:field>
                            <flux:label>{{ __('Nom du groupe') }}</flux:label>
                            <flux:input wire:model.live.debounce.500ms="groupName" required maxlength="140"
                                :placeholder="__('Ex. Communauté Laravel')" />
                            <flux:error name="groupName" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('Description') }}</flux:label>
                            <flux:textarea wire:model.live.debounce.500ms="groupDescription" rows="2"
                                :placeholder="__('Description')" />
                            <flux:error name="groupDescription" />
                        </flux:field>
                        <flux:field>
                            <x-date-picker wire:model="groupStartsAt" mode="datetime" :label="__('Prochaine rencontre (facultatif)')" />
                            <flux:error name="groupStartsAt" />
                        </flux:field>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <flux:field>
                                <flux:label>{{ __('Visibilité') }}</flux:label>
                                <x-listbox-select wire:model="groupVisibility" :options="\App\Models\CampusGroup::visibilityOptions()" />
                                <flux:error name="groupVisibility" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('Règle d’adhésion') }}</flux:label>
                                <x-listbox-select wire:model="groupJoinPolicy" :options="\App\Models\CampusGroup::joinPolicyOptions()" />
                                <flux:error name="groupJoinPolicy" />
                            </flux:field>
                        </div>
                        <p class="text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">
                            {{ __('Un groupe privé est masqué aux autres étudiants. Vous pouvez gérer ses membres depuis la page de gestion de la communauté.') }}
                        </p>
                        <section aria-label="{{ __('Prévisualisation du groupe') }}" class="overflow-hidden border border-[#d7e4dd] bg-white dark:border-white/10 dark:bg-[#0c1815]">
                            <div
                                x-data="{ uploadProgress: 0 }"
                                x-on:livewire-upload-start="uploadProgress = 0"
                                x-on:livewire-upload-progress="uploadProgress = $event.detail.progress"
                                x-on:livewire-upload-finish="uploadProgress = 100"
                                x-on:livewire-upload-cancel="uploadProgress = 0"
                                x-on:livewire-upload-error="uploadProgress = 0"
                                class="group/cover relative aspect-video min-h-28 overflow-hidden border-b border-[#d7e4dd] bg-[linear-gradient(135deg,#e8f3ee,#dcefe6_55%,#edf4f0)] dark:border-white/10 dark:bg-[linear-gradient(135deg,#10251d,#123629_55%,#0c2220)] sm:min-h-36">
                                @if ($groupCover)
                                    <img src="{{ $groupCover->temporaryUrl() }}" alt="{{ __('Aperçu de la couverture du groupe') }}" class="absolute inset-0 size-full object-contain {{ CampusGroup::coverPositionClassFor($groupCoverPosition) }}" />
                                @elseif ($editingGroup?->coverUrl() && !$clearGroupCover)
                                    <img src="{{ $editingGroup->coverUrl() }}" alt="{{ __('Couverture actuelle du groupe') }}" class="absolute inset-0 size-full object-contain {{ $editingGroup->coverPositionClass() }}" />
                                @else
                                    <div aria-hidden="true" class="absolute inset-0 opacity-70 [background-image:linear-gradient(to_right,rgba(20,90,65,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(20,90,65,.08)_1px,transparent_1px)] [background-size:28px_28px] dark:opacity-40"></div>
                                    <div aria-hidden="true" class="absolute -right-12 -top-20 size-52 rounded-full border border-emerald-700/10 dark:border-emerald-300/10"></div>
                                    <div class="absolute inset-0 flex items-center justify-center text-emerald-800/45 dark:text-emerald-200/40">
                                        <flux:icon.photo class="size-8" aria-hidden="true" />
                                    </div>
                                @endif

                                <label for="group-cover-upload" aria-label="{{ $groupCover || ($editingGroup?->coverUrl() && !$clearGroupCover) ? __('Modifier la couverture') : __('Ajouter une couverture') }}"
                                    class="absolute right-3 top-3 inline-flex min-h-10 cursor-pointer items-center gap-2 border border-white/25 bg-[#07140f]/75 px-3 text-xs font-semibold text-white shadow-sm backdrop-blur transition-colors hover:bg-[#07140f]/90 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-white">
                                    <flux:icon.camera class="size-4 shrink-0" aria-hidden="true" />
                                    <span class="hidden sm:inline">{{ $groupCover || ($editingGroup?->coverUrl() && !$clearGroupCover) ? __('Modifier la couverture') : __('Ajouter une couverture') }}</span>
                                </label>
                                <input id="group-cover-upload" type="file" wire:model="groupCover" wire:loading.attr="disabled" wire:target="groupCover" accept="image/jpeg,image/png,image/webp" class="sr-only" />

                                <div wire:loading.flex wire:target="groupCover" class="absolute inset-0 z-10 flex-col items-center justify-center gap-3 bg-[#07140f]/75 px-4 text-center text-sm font-medium text-white backdrop-blur-sm">
                                    <p role="status" aria-live="polite" aria-atomic="true" class="inline-flex items-center gap-2">
                                        <flux:icon.arrow-path class="size-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                                        {{ __('Chargement de la couverture…') }}
                                        <span aria-hidden="true" class="font-mono text-xs tabular-nums" x-text="`${Math.round(uploadProgress)}%`"></span>
                                    </p>
                                    <div role="progressbar" aria-label="{{ __('Progression du chargement de la couverture') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="Math.round(uploadProgress)" class="h-1.5 w-full max-w-sm overflow-hidden rounded-full bg-white/25">
                                        <span class="block h-full rounded-full bg-emerald-300 transition-[width] duration-200 motion-reduce:transition-none" x-bind:style="`width: ${uploadProgress}%`"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="relative -mt-9 flex flex-wrap items-end gap-3 px-4 pb-4 sm:-mt-11 sm:gap-4 sm:px-5 sm:pb-5">
                                <div
                                    x-data="{ uploadProgress: 0 }"
                                    x-on:livewire-upload-start="uploadProgress = 0"
                                    x-on:livewire-upload-progress="uploadProgress = $event.detail.progress"
                                    x-on:livewire-upload-finish="uploadProgress = 100"
                                    x-on:livewire-upload-cancel="uploadProgress = 0"
                                    x-on:livewire-upload-error="uploadProgress = 0"
                                    class="relative shrink-0">
                                    @if ($groupAvatar)
                                        <img src="{{ $groupAvatar->temporaryUrl() }}" alt="{{ __('Aperçu de l’avatar du groupe') }}" class="size-[4.5rem] rounded-full border-4 border-white/90 object-cover shadow-sm dark:border-[#0c1815]/90 sm:size-24" />
                                    @elseif ($editingGroup?->avatarUrl() && !$clearGroupAvatar)
                                        <img src="{{ $editingGroup->avatarUrl() }}" alt="{{ __('Avatar actuel du groupe') }}" class="size-[4.5rem] rounded-full border-4 border-white/90 object-cover shadow-sm dark:border-[#0c1815]/90 sm:size-24" />
                                    @else
                                        <span class="grid size-[4.5rem] place-items-center rounded-full border-4 border-white/90 bg-white text-xl font-semibold text-emerald-800 shadow-sm dark:border-[#0c1815]/90 dark:bg-[#0c1815] dark:text-emerald-200 sm:size-24 sm:text-2xl" aria-label="{{ __('Avatar du groupe') }}">
                                            {{ mb_strtoupper(mb_substr(trim($groupName) ?: 'G', 0, 1)) }}
                                        </span>
                                    @endif
                                    <label for="group-avatar-upload" class="absolute bottom-0 right-0 z-10 grid size-10 cursor-pointer place-items-center rounded-full border border-white bg-emerald-700 text-white shadow-sm transition-colors hover:bg-emerald-800 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-emerald-600 dark:border-[#0c1815]" aria-label="{{ $groupAvatar || ($editingGroup?->avatarUrl() && !$clearGroupAvatar) ? __('Modifier l’avatar du groupe') : __('Ajouter un avatar au groupe') }}">
                                        <flux:icon.camera class="size-4" aria-hidden="true" />
                                    </label>
                                    <input id="group-avatar-upload" type="file" wire:model="groupAvatar" wire:loading.attr="disabled" wire:target="groupAvatar" accept="image/jpeg,image/png,image/webp" class="sr-only" />
                                    <div wire:loading.flex wire:target="groupAvatar" class="absolute inset-0 z-20 flex-col items-center justify-center gap-1 rounded-full bg-[#07140f]/75 text-white backdrop-blur-[1px]">
                                        <flux:icon.arrow-path class="size-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                                        <span aria-hidden="true" class="font-mono text-[10px] font-semibold tabular-nums" x-text="`${Math.round(uploadProgress)}%`"></span>
                                        <div role="progressbar" aria-label="{{ __('Progression du chargement de l’avatar') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="Math.round(uploadProgress)" class="h-1 w-10 overflow-hidden rounded-full bg-white/30">
                                            <span class="block h-full rounded-full bg-emerald-300 transition-[width] duration-200 motion-reduce:transition-none" x-bind:style="`width: ${uploadProgress}%`"></span>
                                        </div>
                                        <span class="sr-only" role="status">{{ __('Chargement de l’avatar…') }}</span>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1 pb-1">
                                    <h3 class="break-words text-base font-semibold tracking-tight {{ filled(trim($groupName)) ? 'text-[#10231c] dark:text-white' : 'text-[#64776f] dark:text-[#91a89f]' }}">{{ filled(trim($groupName)) ? trim($groupName) : __('Nom du groupe') }}</h3>
                                    <p class="mt-0.5 line-clamp-2 text-sm {{ filled(trim($groupDescription)) ? 'text-[#566b62] dark:text-[#a4b9b1]' : 'text-[#64776f] dark:text-[#91a89f]' }}">{{ filled(trim($groupDescription)) ? trim($groupDescription) : __('La description du groupe apparaîtra ici.') }}</p>
                                </div>
                            </div>
                        </section>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="min-w-0 space-y-1.5">
                                <flux:error name="groupAvatar" />
                                @if ($clearGroupAvatar && $editingGroup?->avatarUrl())
                                    <flux:button type="button" variant="ghost" size="sm" wire:click="$set('clearGroupAvatar', false)">{{ __('Conserver l’avatar actuel') }}</flux:button>
                                @elseif ($editingGroup?->avatarUrl() && !$groupAvatar)
                                    <flux:button type="button" variant="ghost" size="sm" wire:click="removeGroupAvatar">{{ __('Retirer l’avatar') }}</flux:button>
                                @else
                                    <p class="text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Avatar carré · JPG, PNG ou WebP · 2 Mo maximum') }}</p>
                                @endif
                            </div>
                            <div class="min-w-0 space-y-1.5">
                                <flux:error name="groupCover" />
                                <p class="text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Bannière paysage · 800 × 450 px minimum · 1200 × 675 px recommandé · 4096 × 2304 px maximum · ratio conseillé 16:9 · JPG, PNG ou WebP · 5 Mo maximum') }}</p>
                                <flux:select wire:model.live="groupCoverPosition" :label="__('Alignement de la couverture')">
                                    @foreach (CampusGroup::coverPositionOptions() as $value => $label)
                                        <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <p class="text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('L’image reste affichée en entier ; ce réglage ajuste son alignement si son ratio diffère de la bannière.') }}</p>
                                @if ($clearGroupCover && $editingGroup?->coverUrl())
                                    <flux:button type="button" variant="ghost" size="sm" wire:click="$set('clearGroupCover', false)">{{ __('Conserver la couverture actuelle') }}</flux:button>
                                @elseif ($editingGroup?->coverUrl() && !$groupCover)
                                    <flux:button type="button" variant="ghost" size="sm" wire:click="removeGroupCover">{{ __('Retirer la couverture') }}</flux:button>
                                @endif
                            </div>
                        </div>
                        <flux:checkbox wire:model="groupIsActive" :label="__('Groupe actif')" />
                        <p class="-mt-2 text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Les règles de visibilité et d’adhésion déterminent qui peut rejoindre le groupe.') }}</p>
                        <flux:error name="groupIsActive" />
                        <div class="flex flex-wrap gap-2">
                            <flux:button type="submit" variant="outline" icon="check" size="sm"
                                class="h-9 min-h-9 rounded-sm border border-emerald-700/20 bg-emerald-700/[0.06] px-3 text-[0.8125rem] font-semibold text-emerald-900 transition-colors hover:border-emerald-700/35 hover:bg-emerald-700/[0.1] dark:border-emerald-300/20 dark:bg-emerald-300/[0.07] dark:text-emerald-200 dark:hover:bg-emerald-300/[0.12]"
                                wire:loading.attr="disabled" wire:target="saveGroup,groupAvatar,groupCover">
                                <span wire:loading.remove
                                    wire:target="saveGroup">{{ $editingGroupId ? __('Enregistrer les modifications') : __('Créer le groupe') }}</span>
                                <span wire:loading wire:target="saveGroup">{{ __('Enregistrement…') }}</span>
                            </flux:button>
                            @if ($editingGroupId)
                                <flux:button type="button" variant="ghost" size="sm"
                                    wire:click="startNewGroup">{{ __('Annuler') }}</flux:button>
                            @endif
                        </div>
                    </form>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <h3 class="font-semibold">{{ __('Groupes existants') }}</h3>
                            <p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Les compteurs incluent tous les groupes, même ceux des autres pages.') }}</p>
                        </div>
                        @if ($groups->total() > 0)
                            <span class="text-xs tabular-nums text-[#64776f] dark:text-[#91a89f]">{{ $groups->total() }} {{ __('résultats') }}</span>
                        @endif
                    </div>
                    <div class="mt-3 grid min-w-0 grid-cols-1 gap-2 sm:grid-cols-2">
                        <flux:input wire:model.live.debounce.300ms="groupSearch" type="search" icon="magnifying-glass"
                            :label="__('Rechercher')" :placeholder="__('Nom ou description')" />
                        <flux:select wire:model.live="groupStatusFilter" :label="__('État')">
                            <flux:select.option value="all">{{ __('Tous les états') }}</flux:select.option>
                            <flux:select.option value="active">{{ __('Actifs') }}</flux:select.option>
                            <flux:select.option value="paused">{{ __('En pause') }}</flux:select.option>
                        </flux:select>
                        <flux:select wire:model.live="groupVisibilityFilter" :label="__('Visibilité')">
                            <flux:select.option value="all">{{ __('Toutes') }}</flux:select.option>
                            @foreach (CampusGroup::visibilityOptions() as $value => $label)
                                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="groupJoinPolicyFilter" :label="__('Adhésion')">
                            <flux:select.option value="all">{{ __('Toutes') }}</flux:select.option>
                            @foreach (CampusGroup::joinPolicyOptions() as $value => $label)
                                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="mt-3 grid min-w-0 max-w-full grid-cols-1 gap-4 sm:grid-cols-2">
                        @forelse ($groups as $group)
                            <article wire:key="trainer-campus-group-{{ $group->id }}"
                                class="w-full min-w-0 max-w-full overflow-hidden border border-[#d7e4dd] bg-white transition-colors hover:border-emerald-700/25 dark:border-white/10 dark:bg-[#0c1815] dark:hover:border-emerald-300/20">
                                <div class="relative aspect-video overflow-hidden border-b border-[#d7e4dd] bg-[#e8f3ee] dark:border-white/10 dark:bg-[#10251d]">
                                    @if ($group->coverUrl())
                                        <img src="{{ $group->coverUrl() }}"
                                            alt="{{ __('Couverture du groupe :name', ['name' => $group->name]) }}"
                                            class="absolute inset-0 size-full object-contain {{ $group->coverPositionClass() }}" />
                                    @else
                                        <div aria-hidden="true" class="absolute inset-0 bg-[linear-gradient(135deg,#e8f3ee,#dcefe6_55%,#edf4f0)] dark:bg-[linear-gradient(135deg,#10251d,#123629_55%,#0c2220)]"></div>
                                        <div aria-hidden="true" class="absolute inset-0 opacity-70 [background-image:linear-gradient(to_right,rgba(20,90,65,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(20,90,65,.08)_1px,transparent_1px)] [background-size:28px_28px] dark:opacity-40"></div>
                                        <div aria-hidden="true" class="absolute -right-10 -top-16 size-44 rounded-full border border-emerald-700/10 dark:border-emerald-300/10"></div>
                                        <span class="absolute inset-0 flex items-center justify-center text-emerald-800/35 dark:text-emerald-200/30">
                                            <flux:icon.user-group class="size-7" />
                                        </span>
                                    @endif
                                    <div class="absolute inset-x-0 bottom-0 flex flex-wrap items-center justify-end gap-1.5 bg-gradient-to-t from-[#07140f]/85 to-transparent px-2.5 pb-2.5 pt-7">
                                        <span class="inline-flex items-center border border-white/15 bg-[#07140f]/70 px-2 py-1 text-[11px] font-medium leading-none text-white backdrop-blur-sm">
                                            <span class="mr-1.5 size-1.5 rounded-full {{ $group->is_active ? 'bg-emerald-400' : 'bg-zinc-400' }}"></span>
                                            {{ $group->is_active ? __('Actif') : __('En pause') }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 border border-white/15 bg-[#07140f]/70 px-2 py-1 text-[11px] font-medium leading-none text-white backdrop-blur-sm">
                                            <flux:icon.user-group class="size-3" />
                                            {{ $group->active_members_count }} {{ __('membres') }}
                                        </span>
                                        @if ($group->pending_members_count > 0)
                                            <span class="inline-flex items-center gap-1 border border-amber-100/20 bg-amber-950/70 px-2 py-1 text-[11px] font-medium leading-none text-amber-100 backdrop-blur-sm">
                                                <flux:icon.clock class="size-3" />
                                                {{ $group->pending_members_count }} {{ __('demandes') }}
                                            </span>
                                        @endif
                                        <span class="inline-flex items-center gap-1 border border-white/15 bg-[#07140f]/70 px-2 py-1 text-[11px] font-medium leading-none text-white backdrop-blur-sm">
                                            @if ($group->visibility === \App\Models\CampusGroup::VISIBILITY_PRIVATE)
                                                <flux:icon.lock-closed class="size-3" />
                                                {{ __('Privé') }}
                                            @else
                                                <flux:icon.globe-alt class="size-3" />
                                                {{ __('Public') }}
                                            @endif
                                        </span>
                                        <span class="inline-flex items-center gap-1 border border-white/15 bg-[#07140f]/70 px-2 py-1 text-[11px] font-medium leading-none text-white backdrop-blur-sm">
                                            <flux:icon :name="$group->join_policy === CampusGroup::JOIN_POLICY_APPROVAL ? 'shield-check' : 'user-plus'" class="size-3" />
                                            {{ $group->join_policy === CampusGroup::JOIN_POLICY_APPROVAL ? __('Sur demande') : __('Accès direct') }}
                                        </span>
                                    </div>
                                </div>
                                <div class="p-4 sm:p-4">
                                    <div class="relative z-10 -mt-9 flex items-end justify-between gap-3">
                                        @if ($group->avatarUrl())
                                            <img src="{{ $group->avatarUrl() }}"
                                                alt="{{ __('Avatar du groupe :name', ['name' => $group->name]) }}"
                                                class="relative z-10 size-16 shrink-0 rounded-full border-4 border-white object-cover shadow-sm dark:border-[#0c1815]" />
                                        @else
                                            <span
                                                class="relative z-10 grid size-16 shrink-0 place-items-center rounded-full border-4 border-white bg-white text-lg font-semibold text-emerald-800 shadow-sm dark:border-[#0c1815] dark:bg-[#0c1815] dark:text-emerald-200">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-3 flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h4 class="break-words text-base font-semibold tracking-tight text-[#10231c] dark:text-white">{{ $group->name }}</h4>
                                            @if ($group->starts_at)
                                                <p class="mt-1 flex items-center gap-1.5 text-xs text-[#64776f] dark:text-[#91a89f]">
                                                    <flux:icon.calendar-days class="size-3.5 shrink-0" />
                                                    {{ $group->starts_at->translatedFormat('d F Y · H:i') }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($group->description)
                                        <p
                                            class="mt-1 line-clamp-3 text-sm leading-5 text-[#566b62] dark:text-[#a4b9b1]">
                                            {{ $group->description }}</p>
                                    @endif
                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[#d7e4dd] pt-3 dark:border-white/10">
                                        <flux:button :href="route('dashboard.community.manage', ['groupe' => $group->getKey(), 'onglet' => 'groups'])"
                                            variant="ghost" size="sm" icon="user-group">
                                            {{ $group->pending_members_count > 0 ? __('Gérer :count demandes', ['count' => $group->pending_members_count]) : __('Gérer les membres') }}
                                        </flux:button>
                                        <flux:button type="button" wire:click="editGroup('{{ $group->id }}')"
                                            variant="outline" size="sm" icon="pencil-square"
                                            aria-label="{{ __('Modifier :name', ['name' => $group->name]) }}">
                                            {{ __('Modifier') }}</flux:button>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <flux:callout class="sm:col-span-2" variant="secondary" icon="user-group"
                                :heading="$groupCounts['total'] === 0 ? __('Aucun groupe Campus pour le moment.') : __('Aucun groupe ne correspond à ces filtres.')">
                                <flux:callout.text>
                                    {{ $groupCounts['total'] === 0 ? __('Créez un groupe pour le faire apparaître dans l’espace apprenant.') : __('Modifiez la recherche ou réinitialisez les filtres pour retrouver un groupe.') }}
                                </flux:callout.text>
                                @if ($groupCounts['total'] > 0)
                                    <flux:button type="button" class="mt-3" variant="outline" size="sm" wire:click="clearGroupFilters">
                                        {{ __('Réinitialiser les filtres') }}
                                    </flux:button>
                                @endif
                            </flux:callout>
                        @endforelse
                    </div>
                    <div class="mt-4">{{ $groups->links() }}</div>
                </div>
            </div>
        </section>
    </div>
</flux:main>
