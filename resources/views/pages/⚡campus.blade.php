<?php

use App\Models\CampusGroup;
use App\Models\CampusJournalEntry;
use App\Models\CampusMeeting;
use App\Models\CampusPrivacyRequest;
use App\Models\CampusProject;
use App\Models\User;
use App\Notifications\CampusUpdateNotification;
use App\Services\CampusService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

new #[Title('Espace Campus')] #[Layout('layouts::app.sidebar')] class extends Component {
    use WithFileUploads;

    #[Url]
    public string $tab = 'home';

    public string $university = '';

    public string $faculty = '';

    public string $program = '';

    public string $promotion = '';

    public string $campusEmail = '';

    public string $semesterGoal = '';

    public bool $consent = false;

    public bool $showInDirectory = false;

    public bool $shareProgress = false;

    public bool $verificationSaved = false;

    public ?TemporaryUploadedFile $verificationProof = null;

    public string $projectTitle = '';

    public string $projectAbstract = '';

    public string $academicSupervisorId = '';

    public string $technicalSupervisorId = '';

    public string $journalContent = '';

    public string $journalVisibility = 'shared';

    public string $meetingTrainerId = '';

    public string $meetingTopic = '';

    public string $meetingModality = 'online';

    public string $meetingStartsAt = '';

    public string $meetingNote = '';

    public bool $projectSaved = false;

    public bool $journalSaved = false;

    public bool $meetingSaved = false;

    public bool $privacyRequestSaved = false;

    public function mount(): void
    {
        $user = $this->authorizedUser();
        $this->university = (string) ($user->campus_university ?? '');
        $this->faculty = (string) ($user->campus_faculty ?? '');
        $this->program = (string) ($user->campus_program ?? '');
        $this->promotion = (string) ($user->campus_promotion ?? '');
        $this->campusEmail = (string) ($user->campus_email ?? '');
        $this->semesterGoal = (string) ($user->campus_semester_goal ?? '');
        $this->consent = $user->campus_consent_at !== null;
        $this->showInDirectory = (bool) $user->campus_show_in_directory;
        $this->shareProgress = (bool) $user->campus_share_progress;

        $project = $user->campusProject;
        if ($project instanceof CampusProject) {
            $this->projectTitle = (string) ($project->title ?? '');
            $this->projectAbstract = (string) ($project->abstract ?? '');
            $this->academicSupervisorId = (string) ($project->academic_supervisor_id ?? '');
            $this->technicalSupervisorId = (string) ($project->technical_supervisor_id ?? '');
        }
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['home', 'project', 'meetings', 'groups', 'privacy'], true), 404);
        $this->tab = $tab;
    }

    public function saveVerification(): void
    {
        $user = $this->authorizedUser();
        $requiresProof = blank($user->campus_verification_proof_path);
        $validated = $this->validate([
            'university' => ['required', 'string', 'max:180'],
            'faculty' => ['required', 'string', 'max:180'],
            'program' => ['required', 'string', 'max:180'],
            'promotion' => ['required', 'string', 'max:80'],
            'campusEmail' => ['nullable', 'email:rfc', 'max:255'],
            'semesterGoal' => ['nullable', 'string', 'max:1000'],
            'verificationProof' => [$requiresProof ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => __('Veuillez confirmer l’utilisation de ces informations pour vérifier votre statut Campus.'),
            'verificationProof.required' => __('Ajoutez un justificatif de scolarité pour envoyer votre demande.'),
        ]);

        $identity = [
            'campus_university' => Str::squish($validated['university']),
            'campus_faculty' => Str::squish($validated['faculty']),
            'campus_program' => Str::squish($validated['program']),
            'campus_promotion' => Str::squish($validated['promotion']),
            'campus_email' => filled($validated['campusEmail'] ?? null) ? Str::lower(trim($validated['campusEmail'])) : null,
        ];
        $identityChanged = collect($identity)->contains(fn (mixed $value, string $key): bool => (string) ($user->{$key} ?? '') !== (string) ($value ?? ''));
        $proofChanged = $this->verificationProof instanceof TemporaryUploadedFile;
        $proofPath = $user->campus_verification_proof_path;

        if ($proofChanged) {
            $proofPath = $this->verificationProof->storeAs(
                'campus-verification/'.$user->getKey(),
                Str::uuid().'.'.$this->verificationProof->getClientOriginalExtension(),
                'local',
            );
        }

        if ($proofChanged && filled($user->campus_verification_proof_path)) {
            Storage::disk('local')->delete($user->campus_verification_proof_path);
        }

        $status = $user->campus_status;
        if ($identityChanged || $proofChanged || ! in_array($status, ['pending', 'verified'], true)) {
            $status = 'pending';
        }

        $user->forceFill([
            ...$identity,
            'campus_semester_goal' => Str::squish((string) ($validated['semesterGoal'] ?? '')),
            'campus_verification_proof_path' => $proofPath,
            'campus_status' => $status,
            'campus_consent_at' => now(),
            'campus_verified_at' => $status === 'verified' ? $user->campus_verified_at : null,
            'campus_verified_by' => $status === 'verified' ? $user->campus_verified_by : null,
            'campus_rejection_reason' => null,
        ])->save();

        $this->verificationProof = null;
        $this->verificationSaved = true;
        $this->resetValidation();
    }

    public function saveProject(): void
    {
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'projectTitle' => ['required', 'string', 'max:180'],
            'projectAbstract' => ['nullable', 'string', 'max:5000'],
            'academicSupervisorId' => ['nullable', 'uuid', 'exists:users,id'],
            'technicalSupervisorId' => ['nullable', 'uuid', 'exists:users,id'],
        ]);
        $academicSupervisor = $this->trainerById($validated['academicSupervisorId'] ?? null);
        $technicalSupervisor = $this->trainerById($validated['technicalSupervisorId'] ?? null);
        $project = app(CampusService::class)->projectFor($user);

        $project->forceFill([
            'title' => Str::squish($validated['projectTitle']),
            'abstract' => trim((string) ($validated['projectAbstract'] ?? '')) ?: null,
            'academic_supervisor_id' => $academicSupervisor?->getKey(),
            'technical_supervisor_id' => $technicalSupervisor?->getKey(),
        ])->save();

        $this->projectSaved = true;
    }

    public function toggleMilestone(int $index): void
    {
        $user = $this->verifiedCampusUser();
        $project = $user->campusProject()->firstOrFail();
        $milestones = $project->milestones ?? app(CampusService::class)->defaultMilestones();
        abort_unless(isset($milestones[$index]), 404);

        $milestones[$index]['completed'] = ! (bool) ($milestones[$index]['completed'] ?? false);
        $project->forceFill(['milestones' => array_values($milestones)])->save();
    }

    public function addJournalEntry(): void
    {
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'journalContent' => ['required', 'string', 'min:3', 'max:5000'],
            'journalVisibility' => ['required', 'in:shared,private'],
        ]);

        $project = $user->campusProject()->with(['academicSupervisor', 'technicalSupervisor'])->first();
        CampusJournalEntry::query()->create([
            'student_id' => $user->getKey(),
            'author_id' => $user->getKey(),
            'campus_project_id' => $project?->getKey(),
            'content' => trim($validated['journalContent']),
            'visibility' => $validated['journalVisibility'],
        ]);

        if ($validated['journalVisibility'] === 'shared') {
            collect([$project?->academicSupervisor, $project?->technicalSupervisor])
                ->filter(fn (?User $supervisor): bool => $supervisor instanceof User && $supervisor->isNot($user))
                ->unique(fn (User $supervisor): string => (string) $supervisor->getKey())
                ->each(fn (User $supervisor) => $supervisor->notify(new CampusUpdateNotification(
                    'Nouvelle note de suivi Campus',
                    $user->name.' a partagé une nouvelle note dans son journal Campus.',
                    route('trainer.campus'),
                    'journal_entry',
                )));
        }

        $this->journalContent = '';
        $this->journalSaved = true;
    }

    public function requestMeeting(): void
    {
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'meetingTrainerId' => ['required', 'uuid', 'exists:users,id'],
            'meetingTopic' => ['required', 'string', 'max:180'],
            'meetingModality' => ['required', 'in:online,in_person,hybrid'],
            'meetingStartsAt' => ['required', 'date', 'after:now'],
            'meetingNote' => ['nullable', 'string', 'max:2000'],
        ]);
        $trainer = $this->trainerById($validated['meetingTrainerId']);
        abort_unless($trainer instanceof User, 422);

        CampusMeeting::query()->create([
            'student_id' => $user->getKey(),
            'trainer_id' => $trainer->getKey(),
            'campus_project_id' => $user->campusProject()->value('id'),
            'topic' => Str::squish($validated['meetingTopic']),
            'modality' => $validated['meetingModality'],
            'requested_at' => now(),
            'starts_at' => $validated['meetingStartsAt'],
            'status' => 'requested',
            'student_note' => trim((string) ($validated['meetingNote'] ?? '')) ?: null,
        ]);

        $trainer->notify(new CampusUpdateNotification(
            'Nouvelle demande de rendez-vous Campus',
            $user->name.' demande un rendez-vous « '.Str::squish($validated['meetingTopic']).' » le '.now()->parse($validated['meetingStartsAt'])->translatedFormat('j F à H:i').'.',
            route('trainer.campus'),
            'meeting_requested',
        ));

        $this->meetingSaved = true;
        $this->meetingTopic = '';
        $this->meetingNote = '';
    }

    public function cancelMeeting(string $meetingId): void
    {
        $user = $this->verifiedCampusUser();
        $meeting = $user->campusMeetings()->whereKey($meetingId)->firstOrFail();
        abort_unless(in_array($meeting->status, ['requested', 'confirmed'], true) && ($meeting->starts_at === null || $meeting->starts_at->isFuture()), 403);
        $meeting->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
    }

    public function joinGroup(string $groupId): void
    {
        $user = $this->verifiedCampusUser();
        $group = CampusGroup::query()->where('is_active', true)->findOrFail($groupId);
        $group->members()->syncWithoutDetaching([
            $user->getKey() => ['status' => 'active', 'joined_at' => now()],
        ]);
    }

    public function leaveGroup(string $groupId): void
    {
        $user = $this->verifiedCampusUser();
        $user->campusGroups()->detach($groupId);
    }

    public function savePrivacyOptions(): void
    {
        $user = $this->verifiedCampusUser();
        $validated = $this->validate([
            'showInDirectory' => ['boolean'],
            'shareProgress' => ['boolean'],
        ]);

        $user->forceFill([
            'campus_show_in_directory' => (bool) $validated['showInDirectory'],
            'campus_share_progress' => (bool) $validated['shareProgress'],
        ])->save();

        $this->privacyRequestSaved = true;
    }

    public function requestDeletion(): void
    {
        $user = $this->authorizedUser();
        $pendingRequestExists = $user->campusPrivacyRequests()
            ->where('request_type', 'deletion')
            ->where('status', 'pending')
            ->exists();

        if (! $pendingRequestExists) {
            CampusPrivacyRequest::query()->create([
                'user_id' => $user->getKey(),
                'request_type' => 'deletion',
                'status' => 'pending',
                'message' => __('Demande de suppression des données Campus.'),
            ]);
        }

        $this->privacyRequestSaved = true;
    }

    public function downloadCampusData(): mixed
    {
        $user = $this->authorizedUser();
        $project = $user->campusProject()->first();
        $journal = $user->campusJournalEntries()->latest()->get(['content', 'visibility', 'created_at']);
        $meetings = $user->campusMeetings()->latest()->get(['topic', 'modality', 'starts_at', 'status', 'created_at']);

        CampusPrivacyRequest::query()->create([
            'user_id' => $user->getKey(),
            'request_type' => 'export',
            'status' => 'completed',
            'resolved_at' => now(),
        ]);

        return response()->streamDownload(function () use ($user, $project, $journal, $meetings): void {
            echo json_encode([
                'profile' => [
                    'university' => $user->campus_university,
                    'faculty' => $user->campus_faculty,
                    'program' => $user->campus_program,
                    'promotion' => $user->campus_promotion,
                    'campus_email' => $user->campus_email,
                    'semester_goal' => $user->campus_semester_goal,
                    'status' => $user->campus_status,
                    'consent_at' => $user->campus_consent_at?->toIso8601String(),
                ],
                'project' => $project,
                'journal' => $journal,
                'meetings' => $meetings,
                'exported_at' => now()->toIso8601String(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }, 'campus-data-'.now()->format('Ymd-His').'.json', ['Content-Type' => 'application/json']);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = $this->authorizedUser();
        $project = $user->campusProject()->with(['academicSupervisor', 'technicalSupervisor'])->first();
        $trainers = User::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['super_admin', 'admin', 'Manager', 'trainer', 'formateur']))
                    ->orWhereHas('permissions', fn ($permissions) => $permissions->where('name', 'view_trainer_dashboard'));
            })
            ->orderBy('first_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name', 'name', 'professional_title']);
        $meetings = $user->campusMeetings()->with('trainer')->latest('starts_at')->limit(8)->get();
        $groups = CampusGroup::query()->where('is_active', true)->withCount('members')->latest()->limit(30)->get();
        $joinedGroupIds = $user->campusGroups()->pluck('campus_groups.id')->all();
        $journalEntries = $user->campusJournalEntries()
            ->where(fn ($query) => $query->where('visibility', 'shared')->orWhere('author_id', $user->getKey()))
            ->with('author')
            ->latest()
            ->limit(12)
            ->get();
        $privacyRequests = $user->campusPrivacyRequests()->latest()->limit(5)->get();
        $accessHistory = $user->campusAccessLogs()->with('actor')->latest()->limit(10)->get();

        return [
            'user' => $user,
            'campusProject' => $project,
            'campusStatusLabel' => User::campusStatuses()[$user->campus_status ?? 'not_requested'] ?? __('Aucune demande'),
            'campusIsVerified' => $user->isCampusVerified(),
            'trainers' => $trainers,
            'meetings' => $meetings,
            'campusGroups' => $groups,
            'joinedGroupIds' => $joinedGroupIds,
            'journalEntries' => $journalEntries,
            'privacyRequests' => $privacyRequests,
            'accessHistory' => $accessHistory,
            'pendingMeetingCount' => $meetings->where('status', 'requested')->count(),
            'activeMeetingCount' => $meetings->where('status', 'confirmed')->count(),
        ];
    }

    private function authorizedUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);

        return $user;
    }

    private function verifiedCampusUser(): User
    {
        $user = $this->authorizedUser();
        abort_unless($user->isCampusVerified(), 403, __('Votre statut Campus doit être vérifié pour accéder à cette fonction.'));

        return $user;
    }

    private function trainerById(?string $trainerId): ?User
    {
        if (blank($trainerId)) {
            return null;
        }

        $trainer = User::query()->where('is_active', true)->findOrFail($trainerId);
        abort_unless($trainer->canAccessTrainerDashboard(), 422, __('Choisissez un formateur actif.'));

        return $trainer;
    }
};
?>

<flux:main data-no-global-animations class="competition-interface min-h-dvh bg-[#f4faf8] dark:bg-[#050d0b] px-4 py-6 text-[#10231c] dark:text-[#e8f2ef] sm:px-7 lg:px-10">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="rounded-3xl border border-emerald-600/20 dark:border-emerald-300/15 bg-white dark:bg-[#0c1815] p-6 sm:p-9">
            <div class="flex flex-wrap items-start justify-between gap-5">
                <div class="max-w-3xl">
                    <p class="font-mono text-xs uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Campus GauDev') }}</p>
                    <h1 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Votre parcours étudiant, au même endroit') }}</h1>
                    <p class="mt-3 leading-7 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Suivez votre projet de fin d’études, échangez avec vos encadrants et rejoignez la communauté Campus.') }}</p>
                </div>
                <span class="rounded-full border px-4 py-2 text-sm font-semibold {{ $campusIsVerified ? 'border-emerald-600/30 dark:border-emerald-400/30 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300' : 'border-amber-600/30 dark:border-amber-400/30 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200' }}">{{ $campusStatusLabel }}</span>
            </div>
        </header>

        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Navigation Campus') }}">
            @foreach (['home' => __('Accueil'), 'project' => __('Suivi TFC'), 'meetings' => __('Soutien et rendez-vous'), 'groups' => __('Groupes'), 'privacy' => __('Confidentialité')] as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')" @class(['rounded-full border px-4 py-2 text-sm font-semibold transition', 'border-emerald-600/35 dark:border-emerald-400/40 bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' => $tab === $key, 'border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] text-[#566b62] dark:text-[#a4b9b1] hover:border-emerald-600/30 dark:border-emerald-300/30' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </nav>

        @if ($tab === 'home')
            <div class="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(18rem,.8fr)]">
                <section class="space-y-6">
                    <article class="rounded-3xl border border-emerald-600/20 dark:border-emerald-300/15 bg-white dark:bg-[#0c1815] p-6 sm:p-8">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div><p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Projet de fin d’études') }}</p><h2 class="mt-2 text-2xl font-bold">{{ $campusProject?->title ?: __('Votre TFC commence ici') }}</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $campusProject?->abstract ?: __('Ajoutez votre sujet, vos encadrants et avancez étape par étape.') }}</p></div>
                            @if ($campusProject)
                                <div class="min-w-36 text-right"><strong class="text-2xl text-emerald-800 dark:text-emerald-300">{{ $campusProject->progressPercentage() }}%</strong><p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('avancement') }}</p></div>
                            @endif
                        </div>
                        @if ($campusProject)
                            <div class="mt-5 h-2 rounded-full bg-emerald-50 dark:bg-[#15251f]"><div class="h-2 rounded-full bg-emerald-400" style="width: {{ $campusProject->progressPercentage() }}%"></div></div>
                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><p class="text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Encadrant académique') }}</p><p class="mt-2 font-semibold">{{ $campusProject->academicSupervisor?->name ?? __('À définir') }}</p></div>
                                <div class="rounded-2xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><p class="text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Encadrant technique') }}</p><p class="mt-2 font-semibold">{{ $campusProject->technicalSupervisor?->name ?? __('À définir') }}</p></div>
                            </div>
                            <div class="mt-5 space-y-2">
                                @foreach ($campusProject->milestones ?? [] as $index => $milestone)
                                    <button type="button" wire:click="toggleMilestone({{ $index }})" class="flex w-full items-center gap-3 rounded-xl border border-[#e4eee9] dark:border-white/5 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-left text-sm hover:border-emerald-600/30 dark:border-emerald-300/30"><span class="flex size-5 items-center justify-center rounded-full border {{ ($milestone['completed'] ?? false) ? 'border-emerald-400 bg-emerald-400 text-[#04120c]' : 'border-[#597068] text-transparent' }}">✓</span><span class="{{ ($milestone['completed'] ?? false) ? 'text-[#64776f] dark:text-[#91a89f] line-through' : '' }}">{{ $milestone['label'] }}</span></button>
                                @endforeach
                            </div>
                            @if ($campusProject->defense_at)
                                <p class="mt-4 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Soutenance prévue le') }} <strong class="text-white">{{ $campusProject->defense_at->translatedFormat('d F Y · H:i') }}</strong></p>
                            @endif
                        @else
                            <button type="button" wire:click="setTab('project')" class="mt-5 rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Créer mon suivi TFC') }}</button>
                        @endif
                    </article>

                    <article class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6">
                        <div class="flex items-center justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Prochain rendez-vous') }}</p><h2 class="mt-2 text-xl font-bold">{{ $meetings->where('status', 'confirmed')->first()?->topic ?? __('Aucun rendez-vous confirmé') }}</h2></div><button type="button" wire:click="setTab('meetings')" class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Voir le calendrier →') }}</button></div>
                        @if ($meetings->where('status', 'confirmed')->first())
                            <p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $meetings->where('status', 'confirmed')->first()->starts_at?->translatedFormat('d F · H:i') }} · {{ $meetings->where('status', 'confirmed')->first()->trainer?->name }}</p>
                        @else
                            <p class="mt-2 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Vous avez :count demande(s) en attente.', ['count' => $pendingMeetingCount]) }}</p>
                        @endif
                    </article>
                </section>

                <aside class="space-y-6">
                    <article class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6">
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Mon profil Campus') }}</p>
                        <h2 class="mt-3 text-xl font-bold">{{ $user->campus_university ?: __('Profil à compléter') }}</h2>
                        <p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ collect([$user->campus_faculty, $user->campus_program, $user->campus_promotion])->filter()->join(' · ') }}</p>
                        <p class="mt-4 rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $user->campus_semester_goal ?: __('Ajoutez votre objectif de semestre pour le retrouver ici.') }}</p>
                        <button type="button" wire:click="setTab('privacy')" class="mt-4 text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Gérer mes informations →') }}</button>
                    </article>
                    <article class="rounded-3xl border border-emerald-600/20 dark:border-emerald-300/15 bg-white dark:bg-[#0c1815] p-6">
                        <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('À découvrir') }}</p>
                        <h2 class="mt-2 text-xl font-bold">{{ __('Les concours de la saison') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Participez aux défis, consultez le classement et suivez les résultats publiés.') }}</p>
                        <a href="{{ route('concours.index') }}" wire:navigate class="mt-4 inline-flex rounded-xl bg-emerald-700 dark:bg-emerald-500 px-4 py-2.5 font-semibold text-white dark:text-[#032016]">{{ __('Voir les concours') }}</a>
                    </article>
                </aside>
            </div>
        @endif

        @if ($tab === 'project')
            @if ($campusIsVerified)
                <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,.7fr)]">
                    <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8">
                        <h2 class="text-2xl font-bold">{{ __('Suivi de votre TFC') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Définissez le sujet et les encadrants. Cochez les étapes au fil de votre travail.') }}</p>
                        @if ($projectSaved)<p role="status" class="mt-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 p-3 text-sm text-emerald-800 dark:text-emerald-200">{{ __('Votre dossier a été enregistré.') }}</p>@endif
                        <form wire:submit="saveProject" class="mt-5 space-y-4">
                            <label class="block text-sm font-semibold">{{ __('Titre du projet') }}<input wire:model="projectTitle" maxlength="180" required class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white" /></label>
                            @error('projectTitle')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                            <label class="block text-sm font-semibold">{{ __('Résumé') }}<textarea wire:model="projectAbstract" rows="4" maxlength="5000" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white"></textarea></label>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="block text-sm font-semibold">{{ __('Encadrant académique') }}<select wire:model="academicSupervisorId" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white"><option value="">{{ __('À définir') }}</option>@foreach ($trainers as $trainer)<option value="{{ $trainer->id }}">{{ $trainer->name }}</option>@endforeach</select></label>
                                <label class="block text-sm font-semibold">{{ __('Encadrant technique') }}<select wire:model="technicalSupervisorId" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white"><option value="">{{ __('À définir') }}</option>@foreach ($trainers as $trainer)<option value="{{ $trainer->id }}">{{ $trainer->name }}</option>@endforeach</select></label>
                            </div>
                            <button class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Enregistrer le dossier') }}</button>
                        </form>
                        @if ($campusProject)
                            <div class="mt-7 border-t border-[#d7e4dd] dark:border-white/10 pt-6">
                                <h3 class="font-bold">{{ __('Journal de suivi') }}</h3>
                                <form wire:submit="addJournalEntry" class="mt-3 space-y-3">
                                    <textarea wire:model="journalContent" rows="3" maxlength="5000" placeholder="{{ __('Notez une avancée, une question ou un blocage…') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white"></textarea>
                                    <div class="flex flex-wrap items-center gap-3"><select wire:model="journalVisibility" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-3 py-2 text-sm"><option value="shared">{{ __('Visible par mes encadrants') }}</option><option value="private">{{ __('Privé') }}</option></select><button class="rounded-lg border border-emerald-600/30 dark:border-emerald-400/30 px-4 py-2 text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Ajouter au journal') }}</button></div>
                                </form>
                                @error('journalContent')<p class="mt-2 text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                                @if ($journalSaved)<p role="status" class="mt-2 text-sm text-emerald-800 dark:text-emerald-300">{{ __('Note ajoutée au journal.') }}</p>@endif
                                <div class="mt-4 space-y-3">@forelse ($journalEntries as $entry)<div wire:key="campus-journal-{{ $entry->id }}" class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><div class="flex justify-between gap-3 text-xs text-[#64776f] dark:text-[#91a89f]"><span>{{ $entry->visibility === 'private' ? __('Privé') : __('Partagé') }}</span><time>{{ $entry->created_at->translatedFormat('d/m/Y · H:i') }}</time></div><p class="mt-2 whitespace-pre-line text-sm">{{ $entry->content }}</p></div>@empty<p class="mt-4 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Votre journal est encore vide.') }}</p>@endforelse</div>
                            </div>
                        @endif
                    </section>
                    <aside class="space-y-5">
                        <article class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h3 class="font-bold">{{ __('Phases du projet') }}</h3><div class="mt-4 space-y-3">@foreach (['proposal' => 'Proposition', 'research' => 'Recherche', 'development' => 'Réalisation', 'writing' => 'Rédaction', 'defense' => 'Soutenance'] as $phase => $label)<div class="flex items-center gap-3 rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] px-4 py-3"><span class="size-2 rounded-full {{ ($campusProject?->phase ?? 'proposal') === $phase ? 'bg-emerald-400' : 'bg-zinc-200 dark:bg-[#334840]' }}"></span><span class="text-sm">{{ __($label) }}</span></div>@endforeach</div></article>
                        <article class="rounded-3xl border border-sky-600/20 dark:border-sky-300/15 bg-white dark:bg-[#0c1815] p-6"><h3 class="font-bold">{{ __('Intégrité académique') }}</h3><p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Citez vos sources, expliquez vos choix et gardez une trace de votre travail. Le taux de similarité est un signal de vérification, pas une décision automatique.') }}</p>@if ($campusProject?->similarity_percent !== null)<p class="mt-4 font-mono text-sm text-emerald-800 dark:text-emerald-300">{{ __('Similarité') }} · {{ $campusProject->similarity_percent }}%</p>@endif</article>
                    </aside>
                </div>
            @else
                <div class="rounded-3xl border border-amber-600/20 dark:border-amber-300/20 bg-white dark:bg-[#0c1815] p-8"><h2 class="text-2xl font-bold">{{ __('La vérification Campus est requise') }}</h2><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Complétez votre demande dans l’onglet Accueil. Les outils de suivi seront ouverts après validation.') }}</p><button type="button" wire:click="setTab('home')" class="mt-5 rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Compléter ma demande') }}</button></div>
            @endif
        @endif

        @if ($tab === 'meetings')
            <div class="grid gap-6 xl:grid-cols-[minmax(0,.8fr)_minmax(0,1.2fr)]">
                @if ($campusIsVerified)
                    <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8">
                        <h2 class="text-2xl font-bold">{{ __('Demander un rendez-vous') }}</h2><p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Choisissez un formateur, un créneau et un mode de rencontre. La demande sera confirmée par l’équipe.') }}</p>
                        @if ($meetingSaved)<p role="status" class="mt-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 p-3 text-sm text-emerald-800 dark:text-emerald-200">{{ __('Votre demande de rendez-vous est envoyée.') }}</p>@endif
                        <form wire:submit="requestMeeting" class="mt-5 space-y-4">
                            <label class="block text-sm font-semibold">{{ __('Formateur') }}<select wire:model="meetingTrainerId" required class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white"><option value="">{{ __('Choisir') }}</option>@foreach ($trainers as $trainer)<option value="{{ $trainer->id }}">{{ $trainer->name }}{{ $trainer->professional_title ? ' · '.$trainer->professional_title : '' }}</option>@endforeach</select></label>
                            <label class="block text-sm font-semibold">{{ __('Motif') }}<input wire:model="meetingTopic" maxlength="180" required class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white" /></label>
                            <div class="grid gap-4 sm:grid-cols-2"><label class="block text-sm font-semibold">{{ __('Mode') }}<select wire:model="meetingModality" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-3 py-3 text-[#10231c] dark:text-white"><option value="online">{{ __('En ligne') }}</option><option value="in_person">{{ __('En présentiel') }}</option><option value="hybrid">{{ __('Hybride') }}</option></select></label><label class="block text-sm font-semibold">{{ __('Date et heure') }}<input type="datetime-local" wire:model="meetingStartsAt" required class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-3 py-3 text-[#10231c] dark:text-white" /></label></div>
                            <label class="block text-sm font-semibold">{{ __('Message (facultatif)') }}<textarea wire:model="meetingNote" rows="3" maxlength="2000" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white"></textarea></label>
                            @error('meetingTrainerId')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror @error('meetingStartsAt')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                            <button class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Envoyer la demande') }}</button>
                        </form>
                    </section>
                @else
                    <section class="rounded-3xl border border-amber-600/20 dark:border-amber-300/20 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Accès après vérification') }}</h2><p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Validez votre profil Campus pour demander un rendez-vous.') }}</p></section>
                @endif
                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8"><h2 class="text-2xl font-bold">{{ __('Mes rendez-vous') }}</h2><div class="mt-5 space-y-3">@forelse ($meetings as $meeting)<article wire:key="campus-meeting-{{ $meeting->id }}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><div><div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold">{{ $meeting->topic }}</h3><span class="rounded-full bg-emerald-100 dark:bg-[#1b3129] px-2.5 py-1 text-xs">{{ __('campus.meeting_status.'.$meeting->status) }}</span></div><p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $meeting->starts_at?->translatedFormat('d F Y · H:i') ?? __('Date à définir') }} · {{ $meeting->trainer?->name ?? __('Formateur à confirmer') }}</p><p class="mt-1 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Mode') }}: {{ __('campus.modality.'.$meeting->modality) }}</p>@if ($meeting->meeting_url)<a class="mt-2 inline-block text-sm text-emerald-800 dark:text-emerald-300 underline" href="{{ $meeting->meeting_url }}" target="_blank" rel="noopener">{{ __('Rejoindre la séance') }}</a>@endif</div>@if (in_array($meeting->status, ['requested', 'confirmed'], true) && ($meeting->starts_at === null || $meeting->starts_at->isFuture()))<button type="button" wire:click="cancelMeeting('{{ $meeting->id }}')" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 px-3 py-2 text-sm">{{ __('Annuler') }}</button>@endif</article>@empty<p class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Vous n’avez encore aucun rendez-vous.') }}</p>@endforelse</div></section>
            </div>
        @endif

        @if ($tab === 'groups')
            <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8">
                <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Communauté Campus') }}</p><h2 class="mt-2 text-2xl font-bold">{{ __('Apprendre et construire ensemble') }}</h2></div><p class="max-w-xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Rejoignez des groupes de travail et des séances d’entraide proposés par les formateurs.') }}</p></div>
                @if (! $campusIsVerified)<p class="mt-5 rounded-xl border border-amber-600/20 dark:border-amber-300/20 p-4 text-sm text-amber-900 dark:text-amber-100">{{ __('La validation de votre statut est nécessaire pour rejoindre les groupes.') }}</p>@endif
                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">@forelse ($campusGroups as $group)<article wire:key="campus-group-{{ $group->id }}" class="rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-5"><div class="flex items-start justify-between gap-3"><h3 class="font-bold">{{ $group->name }}</h3><span class="rounded-full bg-[#eaf5ef] dark:bg-[#10211b] px-2.5 py-1 text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ $group->members_count }} {{ __('membres') }}</span></div><p class="mt-3 min-h-12 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ $group->description ?: __('Groupe d’entraide Campus.') }}</p>@if ($group->starts_at)<p class="mt-3 text-xs text-[#64776f] dark:text-[#91a89f]">{{ $group->starts_at->translatedFormat('d F Y · H:i') }}</p>@endif @if (in_array($group->id, $joinedGroupIds, true))<button type="button" wire:click="leaveGroup('{{ $group->id }}')" class="mt-5 rounded-lg border border-[#d7e4dd] dark:border-white/10 px-4 py-2 text-sm">{{ __('Quitter le groupe') }}</button>@elseif ($campusIsVerified)<button type="button" wire:click="joinGroup('{{ $group->id }}')" class="mt-5 rounded-lg bg-emerald-700 dark:bg-emerald-500 px-4 py-2 text-sm font-bold text-white dark:text-[#032016]">{{ __('Rejoindre') }}</button>@endif</article>@empty<p class="text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Aucun groupe n’est ouvert pour le moment.') }}</p>@endforelse</div>
            </section>
        @endif

        @if ($tab === 'privacy')
            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,.7fr)]">
                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6 sm:p-8">
                    <p class="font-mono text-xs uppercase tracking-[0.16em] text-[#64776f] dark:text-[#91a89f]">{{ __('Confidentialité') }}</p><h2 class="mt-2 text-2xl font-bold">{{ __('Vous gardez le contrôle de vos données') }}</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Votre établissement et vos justificatifs sont réservés à l’équipe de vérification. Les informations de votre dossier ne sont pas publiées sur votre profil public.') }}</p>
                    @if ($campusIsVerified)<form wire:submit="savePrivacyOptions" class="mt-6 space-y-3"><label class="flex items-start gap-3 rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><input type="checkbox" wire:model="showInDirectory" class="mt-1 accent-emerald-400"><span><strong>{{ __('Apparaître dans l’annuaire étudiant') }}</strong><span class="mt-1 block text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Votre nom et votre établissement peuvent être vus par les autres membres Campus.') }}</span></span></label><label class="flex items-start gap-3 rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><input type="checkbox" wire:model="shareProgress" class="mt-1 accent-emerald-400"><span><strong>{{ __('Partager ma progression TFC') }}</strong><span class="mt-1 block text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Les membres autorisés de Campus voient votre phase et votre avancement.') }}</span></span></label><button class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Enregistrer mes choix') }}</button></form>@if ($privacyRequestSaved)<p role="status" class="mt-3 text-sm text-emerald-800 dark:text-emerald-300">{{ __('Vos préférences ont été enregistrées.') }}</p>@endif @endif
                    <div class="mt-8 border-t border-[#d7e4dd] dark:border-white/10 pt-6"><h3 class="font-bold">{{ __('Historique des accès') }}</h3><div class="mt-3 space-y-2">@forelse ($accessHistory as $access)<div wire:key="campus-access-{{ $access->id }}" class="flex flex-wrap justify-between gap-2 rounded-lg bg-[#eaf5ef] dark:bg-[#10211b] px-4 py-3 text-sm"><span>{{ $access->actor?->name ?? __('Équipe GauDev') }} · {{ __('campus.access_action.'.$access->action) }}</span><time class="text-[#64776f] dark:text-[#91a89f]">{{ $access->created_at->translatedFormat('d/m/Y · H:i') }}</time></div>@empty<p class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucun accès de l’équipe n’a été enregistré.') }}</p>@endforelse</div></div>
                    <div class="mt-8 border-t border-[#d7e4dd] dark:border-white/10 pt-6"><h3 class="font-bold">{{ __('Demandes liées à mes données') }}</h3><div class="mt-3 space-y-2">@forelse ($privacyRequests as $request)<div wire:key="campus-privacy-{{ $request->id }}" class="flex justify-between gap-3 rounded-lg bg-[#eaf5ef] dark:bg-[#10211b] px-4 py-3 text-sm"><span>{{ __('campus.privacy_request.'.$request->request_type) }}</span><span class="text-[#566b62] dark:text-[#a4b9b1]">{{ __('campus.request_status.'.$request->status) }}</span></div>@empty<p class="text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune demande en cours.') }}</p>@endforelse</div></div>
                </section>
                <aside class="space-y-5"><article class="rounded-3xl border border-sky-600/20 dark:border-sky-300/15 bg-white dark:bg-[#0c1815] p-6"><h3 class="font-bold">{{ __('Télécharger mes données') }}</h3><p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Récupérez une copie JSON de votre profil Campus, de votre journal et de vos rendez-vous.') }}</p><button type="button" wire:click="downloadCampusData" class="mt-4 rounded-xl border border-emerald-600/25 dark:border-emerald-300/25 px-4 py-2.5 text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Télécharger l’export') }}</button></article><article class="rounded-3xl border border-rose-600/20 dark:border-rose-300/15 bg-white dark:bg-[#0c1815] p-6"><h3 class="font-bold">{{ __('Quitter Campus') }}</h3><p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Vous pouvez demander la suppression des données Campus. L’équipe vous contactera avant le traitement des éléments qui doivent être conservés pour le suivi des récompenses ou des obligations de service.') }}</p><button type="button" wire:click="requestDeletion" wire:confirm="{{ __('Envoyer une demande de suppression des données Campus ?') }}" class="mt-4 rounded-xl border border-rose-600/25 dark:border-rose-300/25 px-4 py-2.5 text-sm font-semibold text-rose-800 dark:text-rose-200">{{ __('Demander la suppression') }}</button>@if ($privacyRequestSaved)<p role="status" class="mt-3 text-sm text-emerald-800 dark:text-emerald-300">{{ __('Votre demande est enregistrée.') }}</p>@endif</article><article class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h3 class="font-bold">{{ __('Conservation') }}</h3><p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Les informations de vérification restent accessibles uniquement aux personnes chargées du Campus. Les journaux d’accès et demandes de suppression sont conservés dans votre historique.') }}</p></article></aside>
            </div>
        @endif

        @if (! $campusIsVerified)
            <section id="verification" class="rounded-3xl border border-amber-600/20 dark:border-amber-300/20 bg-white dark:bg-[#0c1815] p-6 sm:p-8">
                <div class="grid gap-8 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,.65fr)]">
                    <div><p class="font-mono text-xs uppercase tracking-[0.16em] text-amber-800 dark:text-amber-200">{{ __('Vérification étudiant') }}</p><h2 class="mt-2 text-2xl font-bold">{{ __('Activez votre accès Campus') }}</h2><p class="mt-2 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Renseignez votre établissement et joignez une attestation, une carte étudiante ou un certificat de scolarité. Les justificatifs sont stockés en privé et supprimés après vérification.') }}</p>
                        @if ($verificationSaved)<p role="status" class="mt-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 p-3 text-sm text-emerald-800 dark:text-emerald-200">{{ __('Votre demande Campus a été enregistrée. Le statut sera actualisé après vérification.') }}</p>@endif
                        @if ($user->campus_rejection_reason)<p class="mt-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 p-3 text-sm text-rose-900 dark:text-rose-100">{{ __('À corriger') }} · {{ $user->campus_rejection_reason }}</p>@endif
                        <form wire:submit="saveVerification" class="mt-5 space-y-4"><div class="grid gap-4 sm:grid-cols-2"><label class="block text-sm font-semibold sm:col-span-2">{{ __('Établissement') }}<input wire:model="university" maxlength="180" required class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white" /></label><label class="block text-sm font-semibold">{{ __('Faculté') }}<input wire:model="faculty" maxlength="180" required class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white" /></label><label class="block text-sm font-semibold">{{ __('Filière / programme') }}<input wire:model="program" maxlength="180" required class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white" /></label><label class="block text-sm font-semibold">{{ __('Promotion / année académique') }}<input wire:model="promotion" maxlength="80" required placeholder="L2 · 2026–2027" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white" /></label><label class="block text-sm font-semibold">{{ __('E-mail étudiant (facultatif)') }}<input type="email" wire:model="campusEmail" maxlength="255" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white" /></label><label class="block text-sm font-semibold sm:col-span-2">{{ __('Objectif du semestre (facultatif)') }}<textarea wire:model="semesterGoal" rows="2" maxlength="1000" class="mt-2 w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] px-4 py-3 text-[#10231c] dark:text-white"></textarea></label></div>
                            <label class="block text-sm font-semibold">{{ __('Justificatif de scolarité (PDF, JPG ou PNG · 5 Mo maximum)') }}<input type="file" wire:model="verificationProof" accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3 text-sm" />@if ($user->campus_verification_proof_path)<span class="mt-1 block text-xs font-normal text-[#64776f] dark:text-[#91a89f]">{{ __('Un justificatif est déjà enregistré. Vous pouvez le remplacer.') }}</span>@endif</label>
                            @error('verificationProof')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                            <label class="flex items-start gap-3 rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4 text-sm leading-6"><input type="checkbox" wire:model="consent" class="mt-1 accent-emerald-400"><span>{{ __('J’accepte l’utilisation de ces informations et du justificatif uniquement pour vérifier mon statut et gérer mon accès Campus.') }}<span class="mt-1 block text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Aucun relevé de notes ni document d’identité n’est demandé. Le justificatif sera supprimé après vérification.') }}</span></span></label>@error('consent')<p class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                            <button wire:loading.attr="disabled" class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-5 py-3 font-bold text-white dark:text-[#032016]">{{ __('Envoyer ma demande de vérification') }}</button>
                        </form>
                    </div>
                    <aside class="self-start rounded-2xl bg-[#eaf5ef] dark:bg-[#10211b] p-5"><h3 class="font-bold">{{ __('Ce que débloque Campus') }}</h3><ul class="mt-4 space-y-3 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]"><li>✓ {{ __('Suivi du TFC et jalons') }}</li><li>✓ {{ __('Rendez-vous avec les formateurs') }}</li><li>✓ {{ __('Groupes de travail étudiants') }}</li><li>✓ {{ __('Journal et échanges avec les encadrants') }}</li></ul></aside>
                </div>
            </section>
        @endif
    </div>
</flux:main>
