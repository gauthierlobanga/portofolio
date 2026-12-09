<?php

use App\Models\CampusGroup;
use App\Models\CampusJournalEntry;
use App\Models\CampusMeeting;
use App\Models\CampusPrivacyRequest;
use App\Models\CampusProject;
use App\Models\User;
use App\Notifications\CampusUpdateNotification;
use App\Services\CampusService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Suivi Campus | Formateur')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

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

    public string $groupName = '';

    public string $groupDescription = '';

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
        abort_unless($student->campus_status === 'pending' && str_starts_with($path, 'campus-verification/'.$student->getKey().'/'), 404);

        app(CampusService::class)->logAccess($student, auth()->user(), 'verification_proof_downloaded');

        return Storage::disk('local')->download($path, 'justificatif-campus-'.$student->getKey().'.'.pathinfo($path, PATHINFO_EXTENSION));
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
            $student->forceFill([
                'campus_status' => 'rejected',
                'campus_rejection_reason' => trim($validated['rejectionReason']),
                'campus_verified_at' => null,
                'campus_verified_by' => null,
                'campus_verification_proof_path' => null,
            ])->save();
        } else {
            $student->forceFill([
                'campus_status' => 'verified',
                'campus_rejection_reason' => null,
                'campus_verified_at' => now(),
                'campus_verified_by' => $actor->getKey(),
                'campus_verification_proof_path' => null,
            ])->save();
        }

        if (filled($proofPath)) {
            Storage::disk('local')->delete((string) $proofPath);
        }

        app(CampusService::class)->logAccess($student, $actor, 'verification_'.$decision);
        $this->saved = true;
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
        $project = $student->campusProject()->firstOrCreate(
            ['user_id' => $student->getKey()],
            ['milestones' => app(CampusService::class)->defaultMilestones()],
        );
        $project->forceFill([
            'phase' => $validated['projectPhase'],
            'status' => $validated['projectStatus'],
            'defense_at' => $validated['defenseAt'] ?: null,
            'similarity_percent' => $validated['similarityPercent'] !== '' ? $validated['similarityPercent'] : null,
        ])->save();
        app(CampusService::class)->logAccess($student, $actor, 'project_progress_updated', ['phase' => $project->phase, 'status' => $project->status]);
        $student->notify(new CampusUpdateNotification(
            'Votre projet Campus a été mis à jour',
            $actor->name.' a actualisé le suivi de votre projet de fin d’études.',
            route('dashboard.campus'),
            'project_progress',
        ));
        $this->saved = true;
    }

    public function addTrainerNote(): void
    {
        $actor = $this->authorizeTrainer();
        $student = $this->selectedStudent();
        abort_unless($student->isCampusVerified(), 403);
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
        $student->notify(new CampusUpdateNotification(
            'Votre encadrant vous a laissé une note',
            $actor->name.' a ajouté un commentaire à votre suivi Campus.',
            route('dashboard.campus'),
            'trainer_note',
        ));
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
        $meeting->forceFill([
            'status' => $validated['meetingStatus'],
            'starts_at' => $validated['meetingStartsAt'] ?: $meeting->starts_at,
            'meeting_url' => filled($validated['meetingUrl'] ?? null) ? trim($validated['meetingUrl']) : null,
            'trainer_note' => filled($validated['meetingNote'] ?? null) ? trim($validated['meetingNote']) : null,
            'cancelled_at' => $validated['meetingStatus'] === 'cancelled' ? now() : null,
        ])->save();
        app(CampusService::class)->logAccess($student, $actor, 'meeting_updated', ['meeting_id' => $meeting->getKey()]);
        $statusLabel = match ($meeting->status) {
            'confirmed' => 'confirmé',
            'completed' => 'terminé',
            default => 'annulé',
        };
        $meetingDetails = $meeting->starts_at
            ? ' prévu le '.$meeting->starts_at->translatedFormat('j F à H:i')
            : '';
        $student->notify(new CampusUpdateNotification(
            'Mise à jour de votre rendez-vous Campus',
            $actor->name.' a '.$statusLabel.' le rendez-vous « '.$meeting->topic.' »'.$meetingDetails.'.',
            route('dashboard.campus'),
            'meeting_updated',
        ));
        $this->saved = true;
    }

    public function selectMeeting(string $meetingId): void
    {
        $actor = $this->authorizeTrainer();
        $meeting = $this->selectedStudent()->campusMeetings()
            ->whereKey($meetingId)
            ->where('trainer_id', $actor->getKey())
            ->firstOrFail();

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

        $request->forceFill([
            'status' => $validated['privacyStatus'],
            'resolved_by' => $actor->getKey(),
            'resolved_at' => now(),
        ])->save();
        if ($request->request_type !== 'deletion' || $validated['privacyStatus'] !== 'completed') {
            app(CampusService::class)->logAccess($student, $actor, 'privacy_request_resolved', ['type' => $request->request_type]);
        }
        $this->saved = true;
    }

    public function createGroup(): void
    {
        $actor = $this->authorizeTrainer();
        $validated = $this->validate([
            'groupName' => ['required', 'string', 'max:140'],
            'groupDescription' => ['nullable', 'string', 'max:1000'],
        ]);
        CampusGroup::query()->create([
            'created_by' => $actor->getKey(),
            'name' => trim($validated['groupName']),
            'description' => trim((string) ($validated['groupDescription'] ?? '')) ?: null,
            'is_active' => true,
        ]);
        $this->groupName = '';
        $this->groupDescription = '';
        $this->saved = true;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $this->authorizeTrainer();
        $students = $this->studentsQuery()->paginate(12);
        $student = blank($this->selectedStudentId) ? null : $this->studentsQuery()->find($this->selectedStudentId);

        if (! $student instanceof User) {
            return [
                'students' => $students,
                'student' => null,
                'project' => null,
                'journal' => collect(),
                'meetings' => collect(),
                'privacyRequests' => CampusPrivacyRequest::query()->with('user')->where('status', 'pending')->latest()->limit(20)->get(),
                'groups' => CampusGroup::query()->withCount('members')->latest()->limit(20)->get(),
                'counts' => [
                    'pending' => User::query()->where('campus_status', 'pending')->count(),
                    'verified' => User::query()->where('campus_status', 'verified')->count(),
                    'rejected' => User::query()->where('campus_status', 'rejected')->count(),
                ],
            ];
        }

        $project = $student->campusProject()->with(['academicSupervisor', 'technicalSupervisor'])->first();
        $journal = $student->campusJournalEntries()
            ->where(fn ($query) => $query->where('visibility', 'shared')->orWhere('author_id', $student->getKey()))
            ->with('author')
            ->latest()
            ->limit(20)
            ->get();
        $meetings = $student->campusMeetings()->with('trainer')->latest('starts_at')->limit(10)->get();
        $privacyRequests = CampusPrivacyRequest::query()->with('user')->where('status', 'pending')->latest()->limit(20)->get();
        $groups = CampusGroup::query()->withCount('members')->latest()->limit(20)->get();

        return [
            'students' => $students,
            'student' => $student,
            'project' => $project,
            'journal' => $journal,
            'meetings' => $meetings,
            'privacyRequests' => $privacyRequests,
            'groups' => $groups,
            'counts' => [
                'pending' => User::query()->where('campus_status', 'pending')->count(),
                'verified' => User::query()->where('campus_status', 'verified')->count(),
                'rejected' => User::query()->where('campus_status', 'rejected')->count(),
            ],
        ];
    }

    private function studentsQuery()
    {
        return User::query()
            ->whereNotNull('campus_status')
            ->where('campus_status', '!=', 'not_requested')
            ->when($this->filter !== 'all', fn ($query) => $query->where('campus_status', $this->filter))
            ->when(trim($this->search) !== '', function ($query): void {
                $term = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(function ($nested) use ($term): void {
                    $nested->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('campus_university', 'like', $term)
                        ->orWhere('campus_program', 'like', $term);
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
            $student->forceFill([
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
            ])->save();
        });

        if (filled($proof)) {
            Storage::disk('local')->delete($proof);
        }
    }
};
?>

<flux:main data-no-global-animations class="competition-interface min-h-dvh bg-[#f4faf8] dark:bg-[#050d0b] px-4 py-6 text-[#10231c] dark:text-[#e8f2ef] sm:px-7 lg:px-10">
    <div class="mx-auto max-w-[1600px] space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-5"><div><p class="font-mono text-xs uppercase tracking-[.18em] text-emerald-700 dark:text-emerald-400">{{ __('Suivi pédagogique') }}</p><h1 class="mt-2 text-3xl font-black sm:text-4xl">{{ __('Espace Campus') }}</h1><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Vérifiez les profils, suivez les TFC et coordonnez les rendez-vous et les demandes de confidentialité.') }}</p></div><a href="{{ route('dashboard.campus') }}" wire:navigate class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-4 py-2.5 text-sm font-semibold">{{ __('Voir l’espace apprenant') }}</a></header>

        @if ($saved)<p role="status" class="rounded-xl border border-emerald-600/20 dark:border-emerald-400/20 bg-emerald-50 dark:bg-emerald-950/30 p-4 text-emerald-800 dark:text-emerald-200">{{ __('Les modifications ont été enregistrées.') }}</p>@endif

        <div class="grid gap-4 sm:grid-cols-3">@foreach (['pending' => __('À vérifier'), 'verified' => __('Vérifiés'), 'rejected' => __('À corriger')] as $key => $label)<div class="rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-5"><p class="text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $label }}</p><p class="mt-2 text-3xl font-black">{{ $counts[$key] }}</p></div>@endforeach</div>

        <div class="grid gap-6 xl:grid-cols-[minmax(19rem,.7fr)_minmax(0,1.5fr)]">
            <aside class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-5">
                <div class="flex flex-wrap gap-2">@foreach (['pending' => __('À vérifier'), 'verified' => __('Vérifiés'), 'rejected' => __('À corriger'), 'all' => __('Tous')] as $key => $label)<button wire:click="$set('filter', '{{ $key }}')" @class(['rounded-full border px-3 py-1.5 text-xs font-semibold', 'border-emerald-600/35 dark:border-emerald-400/40 bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' => $filter === $key, 'border-[#d7e4dd] dark:border-white/10 text-[#566b62] dark:text-[#a4b9b1]' => $filter !== $key])>{{ $label }}</button>@endforeach</div>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Nom, établissement ou formation') }}" class="mt-4 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-sm text-[#10231c] dark:text-white" />
                <div class="mt-4 space-y-2">@forelse ($students as $campusStudent)<button type="button" wire:key="campus-student-{{ $campusStudent->id }}" wire:click="selectStudent('{{ $campusStudent->id }}')" @class(['w-full rounded-2xl border p-4 text-left transition', 'border-emerald-600/40 dark:border-emerald-400/50 bg-emerald-50 dark:bg-emerald-950/30' => (string) $campusStudent->id === $selectedStudentId, 'border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#091410] hover:border-emerald-600/30 dark:border-emerald-300/30' => (string) $campusStudent->id !== $selectedStudentId])><div class="flex items-center justify-between gap-3"><span class="font-semibold">{{ $campusStudent->name }}</span><span class="rounded-full bg-emerald-100 dark:bg-[#14261f] px-2 py-1 text-xs">{{ User::campusStatuses()[$campusStudent->campus_status] ?? $campusStudent->campus_status }}</span></div><p class="mt-1 truncate text-sm text-[#64776f] dark:text-[#91a89f]">{{ $campusStudent->campus_university }} · {{ $campusStudent->campus_program }}</p></button>@empty<p class="rounded-xl bg-[#f8fbf9] dark:bg-[#091410] p-4 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucun profil Campus dans cette liste.') }}</p>@endforelse</div>
                <div class="mt-4">{{ $students->links() }}</div>
            </aside>

            <div class="space-y-6">
                @if (! $student)
                    <div class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-8 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Aucun profil étudiant ne correspond à ces filtres.') }}</div>
                @else
                @if ($student->campus_status === 'pending')
                    <section class="rounded-3xl border border-amber-600/20 dark:border-amber-300/20 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-wide text-amber-800 dark:text-amber-200">{{ __('Justificatif privé') }}</p><h2 class="mt-2 text-2xl font-bold">{{ __('Vérification de :name', ['name' => $student->name]) }}</h2><p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Le document est conservé dans le stockage privé et sera supprimé après décision.') }}</p></div><button wire:click="downloadProof" class="rounded-xl border border-amber-600/30 dark:border-amber-200/30 px-4 py-2.5 font-semibold text-amber-900 dark:text-amber-100">{{ __('Ouvrir le justificatif') }}</button></div><dl class="mt-6 grid gap-3 sm:grid-cols-2">@foreach (['Université' => $student->campus_university, 'Faculté' => $student->campus_faculty, 'Formation' => $student->campus_program, 'Promotion' => $student->campus_promotion, 'Adresse Campus' => $student->campus_email, 'Objectif' => $student->campus_semester_goal] as $label => $value)<div class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><dt class="text-xs uppercase text-[#64776f] dark:text-[#91a89f]">{{ __($label) }}</dt><dd class="mt-1 whitespace-pre-line font-semibold">{{ $value ?: '—' }}</dd></div>@endforeach</dl><div class="mt-5 flex flex-wrap gap-3"><button wire:click="reviewVerification('approve')" wire:confirm="{{ __('Confirmer la vérification et supprimer le justificatif ?') }}" class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Vérifier le profil') }}</button><button wire:click="reviewVerification('reject')" class="rounded-xl border border-rose-600/30 dark:border-rose-300/30 px-5 py-3 font-semibold text-rose-800 dark:text-rose-200">{{ __('Demander une correction') }}</button></div>@if ($errors->has('rejectionReason'))<div class="mt-4"><label class="block text-sm font-semibold">{{ __('Motif du rejet') }}<textarea wire:model="rejectionReason" rows="3" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3 text-[#10231c] dark:text-white"></textarea></label><p class="mt-2 text-sm text-rose-700 dark:text-rose-300">{{ $errors->first('rejectionReason') }}</p><button wire:click="reviewVerification('reject')" class="mt-3 rounded-xl bg-rose-700 dark:bg-rose-500 px-4 py-2 font-semibold text-white">{{ __('Confirmer le rejet') }}</button></div>@endif</section>
                @endif

                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><div class="flex flex-wrap items-center justify-between gap-3"><div><p class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('TFC et soutenance') }}</p><h2 class="mt-2 text-2xl font-bold">{{ $project?->title ?? __('Projet non renseigné') }}</h2></div><span class="rounded-full bg-emerald-100 dark:bg-[#14261f] px-3 py-1.5 text-sm">{{ $project?->progressPercentage() ?? 0 }}%</span></div>@if ($student->isCampusVerified())<form wire:submit="saveProjectProgress" class="mt-5 grid gap-4 sm:grid-cols-2"><label class="text-sm font-semibold">{{ __('Phase') }}<select wire:model="projectPhase" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"><option value="proposal">{{ __('Proposition') }}</option><option value="research">{{ __('Recherche') }}</option><option value="development">{{ __('Réalisation') }}</option><option value="writing">{{ __('Rédaction') }}</option><option value="defense">{{ __('Soutenance') }}</option></select></label><label class="text-sm font-semibold">{{ __('État du dossier') }}<select wire:model="projectStatus" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"><option value="active">{{ __('En cours') }}</option><option value="submitted">{{ __('Déposé') }}</option><option value="completed">{{ __('Terminé') }}</option><option value="paused">{{ __('En pause') }}</option></select></label><label class="text-sm font-semibold">{{ __('Date de soutenance') }}<input type="datetime-local" wire:model="defenseAt" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3" /></label><label class="text-sm font-semibold">{{ __('Similarité (%)') }}<input type="number" min="0" max="100" step="0.01" wire:model="similarityPercent" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3" /></label><button class="w-fit rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Enregistrer le suivi') }}</button></form>@else<p class="mt-4 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Le suivi du projet s’ouvre après validation du statut Campus.') }}</p>@endif</section>

                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Journal partagé') }}</h2><form wire:submit="addTrainerNote" class="mt-4 flex flex-col gap-3"><textarea wire:model="journalContent" rows="3" maxlength="5000" placeholder="{{ __('Ajouter un retour visible par l’étudiant…') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3 text-[#10231c] dark:text-white"></textarea><button class="w-fit rounded-xl border border-emerald-600/30 dark:border-emerald-300/30 px-4 py-2 font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Ajouter une note') }}</button></form><div class="mt-5 space-y-3">@forelse ($journal as $entry)<article class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><div class="flex justify-between gap-3 text-xs text-[#64776f] dark:text-[#91a89f]"><span>{{ $entry->author?->name }}</span><time>{{ $entry->created_at->translatedFormat('d/m/Y · H:i') }}</time></div><p class="mt-2 whitespace-pre-line text-sm">{{ $entry->content }}</p></article>@empty<p class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune note partagée.') }}</p>@endforelse</div></section>

                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Rendez-vous') }}</h2><div class="mt-4 space-y-3">@forelse ($meetings as $meeting)<article wire:key="campus-meeting-{{ $meeting->id }}" class="grid gap-4 rounded-2xl bg-[#eaf5ef] dark:bg-[#10211b] p-4 lg:grid-cols-[minmax(0,1fr)_minmax(16rem,.8fr)]"><div><p class="font-semibold">{{ $meeting->topic }}</p><p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $meeting->starts_at?->translatedFormat('d/m/Y · H:i') }} · {{ $meeting->modality }}</p><p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Statut') }} : {{ $meeting->status }} · {{ __('Demande de') }} {{ $student->name }}</p>@if ($meeting->student_note)<p class="mt-2 text-sm">{{ $meeting->student_note }}</p>@endif</div><form wire:submit="updateMeeting" class="grid gap-2"><input type="hidden" wire:model="meetingId" value="{{ $meeting->id }}" /><label class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ __('Date et heure') }}<input type="datetime-local" wire:model="meetingStartsAt" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2 text-sm" /></label><select wire:model="meetingStatus" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2 text-sm"><option value="confirmed">{{ __('Confirmer') }}</option><option value="completed">{{ __('Terminé') }}</option><option value="cancelled">{{ __('Annuler') }}</option></select><input wire:model="meetingUrl" type="url" placeholder="{{ __('Lien de la réunion') }}" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2 text-sm" /><input wire:model="meetingNote" placeholder="{{ __('Note pour l’étudiant') }}" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2 text-sm" /><button type="button" wire:click="selectMeeting('{{ $meeting->id }}')" class="rounded-lg bg-emerald-700 dark:bg-emerald-500 px-3 py-2 text-sm font-bold text-white dark:text-[#032016]">{{ __('Sélectionner') }}</button><button class="rounded-lg border border-[#d7e4dd] dark:border-white/10 px-3 py-2 text-sm">{{ __('Enregistrer ce rendez-vous') }}</button></form></article>@empty<p class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucun rendez-vous demandé.') }}</p>@endforelse</div></section>

                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Confidentialité et groupes') }}</h2><div class="mt-4 grid gap-5 lg:grid-cols-2"><div><h3 class="font-semibold">{{ __('Demandes à traiter') }}</h3><div class="mt-3 space-y-3">@forelse ($privacyRequests as $request)<article class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><p class="font-semibold">{{ $request->request_type }} · {{ $request->user?->name }}</p><p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ $request->created_at->translatedFormat('d/m/Y · H:i') }}</p><div class="mt-3 flex gap-2"><button wire:click="$set('privacyRequestId', '{{ $request->id }}')" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 px-3 py-2 text-sm">{{ __('Choisir') }}</button></div></article>@empty<p class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune demande en attente.') }}</p>@endforelse</div>@if ($privacyRequestId)<div class="mt-3 flex gap-2"><select wire:model="privacyStatus" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2"><option value="completed">{{ __('Traiter') }}</option><option value="rejected">{{ __('Refuser') }}</option></select><button wire:click="resolvePrivacyRequest" wire:confirm="{{ __('Confirmer le traitement de cette demande ?') }}" class="rounded-lg bg-emerald-700 dark:bg-emerald-500 px-3 py-2 text-sm font-bold text-white dark:text-[#032016]">{{ __('Confirmer') }}</button></div>@endif</div><div><h3 class="font-semibold">{{ __('Groupes Campus') }}</h3><form wire:submit="createGroup" class="mt-3 space-y-2"><input wire:model="groupName" required maxlength="140" placeholder="{{ __('Nom du groupe') }}" class="w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3" /><textarea wire:model="groupDescription" rows="2" placeholder="{{ __('Description') }}" class="w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"></textarea><button class="rounded-lg border border-emerald-600/30 dark:border-emerald-300/30 px-3 py-2 text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Créer un groupe') }}</button></form><div class="mt-3 space-y-2">@foreach ($groups as $group)<div class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-3"><div class="flex justify-between gap-3"><span class="font-semibold">{{ $group->name }}</span><span class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ $group->members_count }} {{ __('membres') }}</span></div><p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $group->description }}</p></div>@endforeach</div></div></div></section>
                @endif
            </div>
        </div>
    </div>
</flux:main>
