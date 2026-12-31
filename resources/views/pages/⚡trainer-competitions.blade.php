<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Assessment;
use App\Models\CompetitionRewardClaim;
use App\Models\CompetitionRewardMeeting;
use App\Models\CompetitionSeason;
use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Services\CompetitionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Gestion des concours | Formateur')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $statusFilter = 'all';

    public string $selectedAnnouncementId = '';

    public string $seasonTitle = '';

    public string $seasonDescription = '';

    public string $seasonStartsAt = '';

    public string $seasonEndsAt = '';

    public string $competitionTitle = '';

    public string $competitionMessage = '';

    public string $seasonId = '';

    public string $format = 'code_challenge';

    public string $registrationDeadline = '';

    public string $competitionStartsAt = '';

    public string $competitionEndsAt = '';

    public string $assessmentId = '';

    public int $questionCount = 5;

    public int $durationMinutes = 30;

    public string $maxParticipants = '';

    public string $maxLaureates = '3';

    public string $finalistPlaces = '5';

    public string $finalistDiscount = '0';

    public string $rewardSessions = '4';

    public string $rules = '';

    public string $judgingCriteria = '';

    public string $prize = '';

    public bool $showLeaderboard = true;

    public string $claimId = '';

    public string $claimStatus = 'confirmed';

    public string $claimNote = '';

    public bool $oralVerified = false;

    public string $meetingId = '';

    public string $meetingStartsAt = '';

    public string $meetingUrl = '';

    public string $meetingStatus = 'scheduled';

    public string $meetingNotes = '';

    public bool $saved = false;

    public function mount(): void
    {
        $this->authorizeTrainer();
        $announcement = $this->manageableAnnouncements()->first();
        if ($announcement instanceof Announcement) {
            $this->selectAnnouncement((string) $announcement->getKey());
        }
        $this->seasonId = (string) ($this->seasonsQuery()->value('id') ?? '');
    }

    public function updatedStatusFilter(): void
    {
        abort_unless(in_array($this->statusFilter, ['all', 'active', 'upcoming', 'finished', 'draft'], true), 404);
    }

    public function selectAnnouncement(string $announcementId): void
    {
        $announcement = $this->manageableAnnouncements()->findOrFail($announcementId);
        $this->selectedAnnouncementId = (string) $announcement->getKey();
        $this->claimId = '';
        $this->claimNote = '';
        $this->claimStatus = 'confirmed';
        $this->oralVerified = false;
        $this->meetingId = '';
        $this->meetingStartsAt = '';
        $this->meetingUrl = '';
        $this->meetingStatus = 'scheduled';
        $this->meetingNotes = '';
        $this->resetPage('claimsPage');
    }

    public function createSeason(): void
    {
        $creator = $this->authorizeTrainer();
        $validated = $this->validate([
            'seasonTitle' => ['required', 'string', 'max:180'],
            'seasonDescription' => ['nullable', 'string', 'max:3000'],
            'seasonStartsAt' => ['nullable', 'date'],
            'seasonEndsAt' => ['nullable', 'date', 'after:seasonStartsAt'],
        ]);
        $slug = Str::slug($validated['seasonTitle']);
        $suffix = 2;
        $baseSlug = $slug;
        while (CompetitionSeason::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        $season = CompetitionSeason::query()->create([
            'title' => trim($validated['seasonTitle']),
            'slug' => $slug,
            'description' => trim((string) ($validated['seasonDescription'] ?? '')) ?: null,
            'starts_at' => $validated['seasonStartsAt'] ?: null,
            'ends_at' => $validated['seasonEndsAt'] ?: null,
            'status' => 'active',
            'created_by' => $creator->getKey(),
        ]);
        $this->seasonId = (string) $season->getKey();
        $this->seasonTitle = '';
        $this->seasonDescription = '';
        $this->saved = true;
    }

    public function createCompetition(): void
    {
        $creator = $this->authorizeTrainer();
        $validated = $this->validate([
            'competitionTitle' => ['required', 'string', 'max:255'],
            'competitionMessage' => ['required', 'string', 'max:5000'],
            'seasonId' => ['nullable', 'uuid'],
            'format' => ['required', 'in:weekly_league,code_challenge,ctf,hackathon,project'],
            'registrationDeadline' => ['nullable', 'date'],
            'competitionStartsAt' => ['required', 'date'],
            'competitionEndsAt' => ['required', 'date', 'after:competitionStartsAt'],
            'assessmentId' => ['nullable', 'uuid'],
            'questionCount' => ['required', 'integer', 'min:1', 'max:100'],
            'durationMinutes' => ['required', 'integer', 'min:1', 'max:240'],
            'maxParticipants' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'maxLaureates' => ['required', 'integer', 'min:1', 'max:3'],
            'finalistPlaces' => ['required', 'integer', 'min:1', 'max:25', 'gte:maxLaureates'],
            'finalistDiscount' => ['required', 'integer', 'min:0', 'max:100'],
            'rewardSessions' => ['required', 'integer', 'min:0', 'max:50'],
            'rules' => ['required', 'string', 'min:10', 'max:10000'],
            'judgingCriteria' => ['required', 'string', 'min:10', 'max:3000'],
            'prize' => ['nullable', 'string', 'max:2000'],
            'showLeaderboard' => ['boolean'],
        ]);

        if (filled($validated['seasonId'] ?? null)) {
            abort_unless($this->seasonsQuery()->whereKey($validated['seasonId'])->exists(), 403);
        }

        $assessment = null;
        if (filled($validated['assessmentId'] ?? null)) {
            $assessment = Assessment::query()->whereKey($validated['assessmentId'])->where('is_active', true)->firstOrFail();
            abort_unless($assessment->formation_module_id === null && $assessment->formation_id === null, 422, __('Le test de concours doit être indépendant d’une formation.'));
            abort_unless($validated['questionCount'] <= $assessment->questions()->count(), 422, __('Le nombre de questions demandé dépasse la banque disponible.'));
        }

        Announcement::query()->create([
            'target_audience' => 'all',
            'type' => 'feature',
            'event_type' => 'competition',
            'event_format' => 'online',
            'event_starts_at' => $validated['competitionStartsAt'],
            'event_ends_at' => $validated['competitionEndsAt'],
            'competition_format' => $validated['format'],
            'competition_season_id' => $validated['seasonId'] ?: null,
            'competition_assessment_id' => $assessment?->getKey(),
            'competition_rubric' => app(CompetitionService::class)->defaultRubric(),
            'competition_question_count' => (int) $validated['questionCount'],
            'competition_duration_minutes' => (int) $validated['durationMinutes'],
            'competition_max_participants' => filled($validated['maxParticipants'] ?? null) ? (int) $validated['maxParticipants'] : null,
            'competition_max_laureates' => (int) $validated['maxLaureates'],
            'competition_finalist_places' => (int) $validated['finalistPlaces'],
            'competition_finalist_discount_percent' => (int) $validated['finalistDiscount'],
            'competition_reward_sessions' => (int) $validated['rewardSessions'],
            'competition_registration_deadline' => $validated['registrationDeadline'] ?: null,
            'competition_submission_deadline' => $validated['competitionEndsAt'],
            'competition_rules' => trim($validated['rules']),
            'competition_judging_criteria' => trim($validated['judgingCriteria']),
            'competition_prize' => trim((string) ($validated['prize'] ?? '')) ?: null,
            'competition_show_leaderboard' => (bool) $validated['showLeaderboard'],
            'requires_paid_registration' => true,
            'price' => 0,
            'currency' => 'USD',
            'created_by' => $creator->getKey(),
            'title' => trim($validated['competitionTitle']),
            'message' => trim($validated['competitionMessage']),
            'starts_at' => now(),
            'ends_at' => $validated['competitionEndsAt'],
            'is_active' => true,
        ]);

        $this->competitionTitle = '';
        $this->competitionMessage = '';
        $this->rules = '';
        $this->judgingCriteria = '';
        $this->prize = '';
        $this->assessmentId = '';
        $this->saved = true;
    }

    public function selectClaim(string $claimId): void
    {
        $claim = $this->selectedAnnouncement()->rewardClaims()->whereKey($claimId)->firstOrFail();
        $this->claimId = (string) $claim->getKey();
        $this->claimStatus = $claim->status === 'requested' ? 'confirmed' : $claim->status;
        $this->claimNote = (string) ($claim->trainer_note ?? '');
        $this->oralVerified = $claim->oral_verified_at !== null;
    }

    public function selectRewardMeeting(string $meetingId): void
    {
        $meeting = $this->selectedAnnouncement()->rewardClaims()->whereHas('meetings', fn ($query) => $query->whereKey($meetingId))->firstOrFail()->meetings()->whereKey($meetingId)->firstOrFail();
        $this->meetingId = (string) $meeting->getKey();
        $this->meetingStartsAt = $meeting->starts_at?->format('Y-m-d\\TH:i') ?? '';
        $this->meetingUrl = (string) ($meeting->meeting_url ?? '');
        $this->meetingStatus = $meeting->status === 'requested' ? 'scheduled' : $meeting->status;
        $this->meetingNotes = (string) ($meeting->notes ?? '');
    }

    public function updateRewardMeeting(): void
    {
        $actor = $this->authorizeTrainer();
        $validated = $this->validate([
            'meetingId' => ['required', 'uuid'],
            'meetingStartsAt' => ['required_if:meetingStatus,scheduled', 'nullable', 'date'],
            'meetingUrl' => ['nullable', 'url:http,https', 'max:2048'],
            'meetingStatus' => ['required', 'in:scheduled,completed,cancelled'],
            'meetingNotes' => ['nullable', 'string', 'max:2000'],
        ]);
        $meeting = $this->selectedAnnouncement()->rewardClaims()
            ->whereHas('meetings', fn ($query) => $query->whereKey($validated['meetingId']))
            ->firstOrFail()->meetings()->whereKey($validated['meetingId'])->firstOrFail();
        abort_unless($meeting->claim->status === 'confirmed', 409, __('Confirmez la récompense avant de planifier les séances.'));
        if ($validated['meetingStatus'] === 'scheduled') {
            abort_unless(filled($validated['meetingStartsAt']) && now()->parse($validated['meetingStartsAt'])->isFuture(), 422, __('Choisissez une date future pour planifier la séance.'));
        }
        abort_unless($validated['meetingStatus'] !== 'completed' || ($meeting->starts_at !== null && $meeting->starts_at->isPast()), 409, __('Une séance ne peut être terminée qu’après son horaire prévu.'));
        $meeting->forceFill([
            'trainer_id' => $actor->getKey(),
            'starts_at' => $validated['meetingStartsAt'] ?: $meeting->starts_at,
            'modality' => $meeting->claim->mentoring_mode,
            'meeting_url' => trim((string) ($validated['meetingUrl'] ?? '')) ?: null,
            'status' => $validated['meetingStatus'],
            'notes' => trim((string) ($validated['meetingNotes'] ?? '')) ?: null,
        ])->save();
        $this->saved = true;
    }

    public function updateClaim(): void
    {
        $actor = $this->authorizeTrainer();
        $announcement = $this->selectedAnnouncement();
        $validated = $this->validate([
            'claimId' => ['required', 'uuid'],
            'claimStatus' => ['required', 'in:confirmed,completed,rejected'],
            'claimNote' => ['nullable', 'string', 'max:2000'],
            'oralVerified' => ['boolean'],
        ]);
        $claim = $announcement->rewardClaims()->whereKey($validated['claimId'])->firstOrFail();
        DB::transaction(function () use ($actor, $announcement, $claim, $validated): void {
            $lockedClaim = $announcement->rewardClaims()->whereKey($claim->getKey())->lockForUpdate()->firstOrFail();
            $allowedStatuses = match ($lockedClaim->status) {
                'requested' => ['confirmed', 'rejected'],
                'confirmed' => ['confirmed', 'completed'],
                default => [$lockedClaim->status],
            };
            abort_unless(in_array($validated['claimStatus'], $allowedStatuses, true), 409, __('Cette récompense ne peut plus changer vers ce statut.'));
            if (in_array($validated['claimStatus'], ['confirmed', 'completed'], true)) {
                abort_unless((bool) $validated['oralVerified'], 409, __('Vérifiez la soutenance orale avant de confirmer la récompense.'));
            }
            if ($validated['claimStatus'] === 'completed') {
                abort_unless($lockedClaim->meetings()->where('status', '!=', 'completed')->doesntExist(), 409, __('Terminez toutes les séances avant de clore la récompense.'));
            }

            $lockedClaim->forceFill([
                'status' => $validated['claimStatus'],
                'confirmed_by' => $validated['claimStatus'] === 'rejected' ? null : $actor->getKey(),
                'oral_verified_at' => (bool) $validated['oralVerified'] ? ($lockedClaim->oral_verified_at ?? now()) : null,
                'confirmed_at' => in_array($validated['claimStatus'], ['confirmed', 'completed'], true) ? ($lockedClaim->confirmed_at ?? now()) : null,
                'completed_at' => $validated['claimStatus'] === 'completed' ? now() : null,
                'trainer_note' => trim((string) ($validated['claimNote'] ?? '')) ?: null,
            ])->save();

            if (in_array($validated['claimStatus'], ['confirmed', 'completed'], true)) {
                $lockedClaim->formationRegistration()->associate($this->activateRewardFormation($lockedClaim, $announcement));
                $lockedClaim->save();
            }
        });
        $this->saved = true;
    }

    public function publishResults(): void
    {
        $announcement = $this->selectedAnnouncement();
        abort_unless($announcement->is_active && $announcement->event_ends_at?->isPast(), 409, __('La période du concours doit être terminée avant la publication.'));
        app(CompetitionService::class)->publishResults($announcement);
        $this->saved = true;
    }

    public function toggleCompetition(): void
    {
        $announcement = $this->selectedAnnouncement();
        abort_if($announcement->competition_results_published_at, 409);
        $announcement->forceFill(['is_active' => ! $announcement->is_active])->save();
        $this->saved = true;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $this->authorizeTrainer();
        $announcements = $this->manageableAnnouncements()
            ->withCount(['registrations', 'registrations as competition_submissions_count' => fn ($query) => $query->whereNotNull('competition_submission_submitted_at')])
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true)->where('event_starts_at', '<=', now())->where('event_ends_at', '>=', now()))
            ->when($this->statusFilter === 'upcoming', fn ($query) => $query->where('is_active', true)->where('event_starts_at', '>', now()))
            ->when($this->statusFilter === 'finished', fn ($query) => $query->where('event_ends_at', '<', now()))
            ->when($this->statusFilter === 'draft', fn ($query) => $query->where('is_active', false))
            ->latest('created_at')
            ->get();
        $announcement = blank($this->selectedAnnouncementId)
            ? $announcements->first()
            : ($announcements->firstWhere('id', $this->selectedAnnouncementId)
                ?? $this->manageableAnnouncements()
                    ->withCount(['registrations', 'registrations as competition_submissions_count' => fn ($query) => $query->whereNotNull('competition_submission_submitted_at')])
                    ->find($this->selectedAnnouncementId));
        $claims = $announcement instanceof Announcement
            ? $announcement->rewardClaims()->with(['user', 'formation', 'registration', 'meetings'])->latest()->paginate(10, ['*'], 'claimsPage')
            : null;

        return [
            'announcements' => $announcements,
            'announcement' => $announcement,
            'seasons' => $this->seasonsQuery()->orderByDesc('starts_at')->get(),
            'assessments' => Assessment::query()->where('is_active', true)->whereNull('formation_id')->whereNull('formation_module_id')->withCount('questions')->orderBy('title')->get(),
            'formations' => Formation::query()->where('is_active', true)->whereNotNull('published_at')->orderBy('title')->get(['id', 'title']),
            'claims' => $claims,
            'counts' => [
                'active' => $this->manageableAnnouncements()->where('is_active', true)->count(),
                'participants' => AnnouncementRegistration::query()
                    ->whereIn('announcement_id', $this->manageableAnnouncements()->select('id'))
                    ->count(),
                'submissions' => AnnouncementRegistration::query()
                    ->whereIn('announcement_id', $this->manageableAnnouncements()->select('id'))
                    ->whereNotNull('competition_submission_submitted_at')
                    ->count(),
                'claims' => $this->manageableAnnouncements()->whereHas('rewardClaims', fn ($query) => $query->whereIn('status', ['requested', 'confirmed']))->count(),
            ],
            'formats' => Announcement::competitionFormats(),
        ];
    }

    private function manageableAnnouncements()
    {
        $user = $this->authorizeTrainer();

        return Announcement::query()->where('event_type', 'competition')->when(
            ! $user->hasAnyRole(['super_admin', 'admin', 'Manager']),
            fn ($query) => $query->where('created_by', $user->getKey()),
        );
    }

    private function seasonsQuery()
    {
        $user = $this->authorizeTrainer();

        return CompetitionSeason::query()->when(
            ! $user->hasAnyRole(['super_admin', 'admin', 'Manager']),
            fn ($query) => $query->where('created_by', $user->getKey()),
        );
    }

    private function selectedAnnouncement(): Announcement
    {
        return $this->manageableAnnouncements()->findOrFail($this->selectedAnnouncementId);
    }

    private function authorizeTrainer(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail() && $user->canAccessTrainerDashboard(), 403);

        return $user;
    }

    private function activateRewardFormation(CompetitionRewardClaim $claim, Announcement $announcement): FormationRegistration
    {
        $formation = $claim->formation;
        abort_unless($formation instanceof Formation && $formation->is_active && $formation->published_at !== null, 409, __('La formation choisie n’est plus disponible.'));

        $registration = FormationRegistration::withTrashed()
            ->where('formation_id', $formation->getKey())
            ->where('user_id', $claim->user_id)
            ->first();
        $data = [
            'formation_id' => $formation->getKey(),
            'user_id' => $claim->user_id,
            'status' => FormationRegistration::STATUS_APPROVED,
            'payment_status' => FormationRegistration::PAYMENT_FREE,
            'amount' => 0,
            'currency' => 'USD',
            'payment_method' => 'competition_reward',
            'payment_provider' => 'competition',
            'payment_reference' => 'CONCOURS-'.$claim->getKey(),
            'terms_accepted_at' => now(),
            'approved_at' => now(),
            'cancelled_at' => null,
            'access_expires_at' => null,
            'message' => __('Récompense du concours : :title', ['title' => $announcement->title]),
            'registration_details' => [
                'source' => 'competition_reward',
                'claim_id' => $claim->getKey(),
                'mentoring_mode' => $claim->mentoring_mode,
                'mentoring_sessions' => (int) $announcement->competition_reward_sessions,
                'availability' => $claim->availability,
            ],
            'admin_notes' => __('Cours offert après confirmation de la récompense du concours.'),
        ];

        if ($registration instanceof FormationRegistration) {
            if ($registration->trashed()) {
                $registration->restore();
            }

            $registration->forceFill($data)->save();

            return $registration;
        }

        return FormationRegistration::query()->create($data);
    }
};
?>

<flux:main data-no-global-animations class="competition-interface min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-7 sm:py-6 lg:px-10">
    @php
        $seasonOptions = collect(['' => __('Aucune saison')])->merge($seasons->mapWithKeys(fn ($s) => [(string) $s->id => $s->title]))->all();
        $assessmentOptions = collect(['' => __('Sans QCM')])->merge($assessments->mapWithKeys(fn ($a) => [(string) $a->id => $a->title.' · '.$a->questions_count.' '.__('questions')]))->all();
        $claimStatusOptions = collect([
            'confirmed' => __('Confirmer et activer le cours'),
            'completed' => __('Récompense terminée'),
        ]);
    @endphp
    <div class="mx-auto w-full min-w-0 max-w-7xl space-y-6">
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div class="min-w-0">
                <p class="font-mono text-xs uppercase tracking-[.18em] text-emerald-700 dark:text-emerald-400">{{ __('Espace formateur / Concours') }}</p>
                <h1 class="mt-2 text-2xl font-black sm:text-4xl">{{ __('Gestion des concours') }}</h1>
                <p class="mt-2 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ __('Créez des saisons et des défis, suivez les copies, publiez les résultats et validez les récompenses.') }}</p>
            </div>
            <flux:button :href="route('concours.index')" wire:navigate icon="arrow-top-right-on-square" variant="outline" class="w-full sm:w-auto">
                {{ __('Voir la page publique') }}
            </flux:button>
        </header>

        @if ($saved)
            <flux:callout variant="success" color="emerald" icon="check-circle" :heading="__('Les modifications ont été enregistrées.')" role="status" />
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card :label="__('Concours en cours')" :value="(string) $counts['active']" :badge="__('Actifs')" icon="bolt" tone="emerald" :series="[1, 2, 2, 3, max(1, $counts['active'])]" />
            <x-stat-card :label="__('Participants')" :value="(string) $counts['participants']" :badge="__('Inscrits')" icon="users" tone="blue" :series="[1, 3, 5, 4, max(2, $counts['participants'])]" />
            <x-stat-card :label="__('Copies déposées')" :value="(string) $counts['submissions']" :badge="__('À corriger')" icon="document-check" tone="teal" :series="[0, 2, 3, 4, max(1, $counts['submissions'])]" />
            <x-stat-card :label="__('Récompenses à suivre')" :value="(string) $counts['claims']" :badge="$counts['claims'] > 0 ? __('Prioritaire') : __('À jour')" icon="trophy" tone="amber" :series="[0, 1, 1, 2, max(1, $counts['claims'])]" />
        </section>

        <div class="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(20rem,.75fr)]">
            <section class="min-w-0 space-y-5">
                <div class="flex flex-nowrap gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0">
                    @foreach ([
                        'all' => ['label' => __('Tous'), 'icon' => 'squares-2x2'],
                        'active' => ['label' => __('En cours'), 'icon' => 'bolt'],
                        'upcoming' => ['label' => __('À venir'), 'icon' => 'calendar-days'],
                        'finished' => ['label' => __('Terminés'), 'icon' => 'check-circle'],
                        'draft' => ['label' => __('Brouillons'), 'icon' => 'document-text'],
                    ] as $key => $filterMeta)
                        <button type="button" wire:click="$set('statusFilter', '{{ $key }}')"
                            @class([
                                'inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-xl border px-3.5 py-2 text-xs font-semibold transition sm:text-sm',
                                'border-emerald-600/40 bg-emerald-500/15 text-emerald-800 dark:border-emerald-400/45 dark:bg-emerald-500/15 dark:text-emerald-300' => $statusFilter === $key,
                                'border-[#d7e4dd] bg-white text-[#566b62] hover:border-emerald-500/40 dark:border-white/10 dark:bg-[#0c1815] dark:text-[#a4b9b1]' => $statusFilter !== $key,
                            ])>
                            <flux:icon :name="$filterMeta['icon']" class="size-4 shrink-0" />
                            <span>{{ $filterMeta['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="relative space-y-3">
                    <p wire:loading.flex wire:target="selectAnnouncement" role="status" aria-live="polite" aria-atomic="true"
                        class="items-center gap-2 rounded-xl border border-emerald-600/20 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-300/20 dark:bg-emerald-950/30 dark:text-emerald-100">
                        <flux:icon.arrow-path class="size-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                        {{ __('Chargement du concours…') }}
                    </p>
                    @forelse ($announcements as $item)
                        <button type="button" wire:key="competition-{{ $item->id }}" wire:click="selectAnnouncement('{{ $item->id }}')"
                            wire:loading.attr="disabled" wire:target="selectAnnouncement"
                            @disabled($announcement?->is($item))
                            aria-pressed="{{ $announcement?->is($item) ? 'true' : 'false' }}"
                            @class([
                                'flex w-full min-w-0 flex-wrap items-center justify-between gap-4 rounded-2xl border p-4 text-left transition disabled:cursor-default disabled:opacity-70 sm:p-5',
                                'border-emerald-600/40 bg-emerald-50 dark:border-emerald-400/50 dark:bg-emerald-950/30' => $announcement?->is($item),
                                'border-[#d7e4dd] bg-white hover:border-emerald-600/30 dark:border-white/10 dark:bg-[#0c1815]' => ! $announcement?->is($item),
                            ])>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold">{{ $item->title }}</p>
                                <p class="mt-1 truncate text-xs text-[#64776f] dark:text-[#91a89f] sm:text-sm">{{ $formats[$item->competition_format] ?? __('Concours') }} · {{ $item->event_starts_at?->translatedFormat('d/m/Y') }} — {{ $item->event_ends_at?->translatedFormat('d/m/Y') }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3 text-xs sm:text-sm">
                                <span class="tabular-nums text-[#566b62] dark:text-[#a4b9b1]">{{ $item->competition_submissions_count }} / {{ $item->registrations_count }} {{ __('copies') }}</span>
                                <flux:badge size="sm" :color="$item->is_active ? 'emerald' : 'zinc'">{{ $item->is_active ? __('Actif') : __('Brouillon') }}</flux:badge>
                            </div>
                        </button>
                    @empty
                        <flux:callout variant="secondary" icon="trophy" :heading="__('Aucun concours pour le moment')">
                            <flux:callout.text>{{ __('Créez une saison puis votre premier défi dans le panneau de droite.') }}</flux:callout.text>
                        </flux:callout>
                    @endforelse
                </div>
                @if ($announcement)
                    <article class="min-w-0 rounded-2xl border border-[#d7e4dd] bg-white p-5 dark:border-white/10 dark:bg-[#0c1815] sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Détail') }}</p>
                                <h2 class="mt-2 break-words text-xl font-bold sm:text-2xl">{{ $announcement->title }}</h2>
                                <p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $announcement->registrations_count ?? 0 }} {{ __('inscrits') }} · {{ $announcement->competition_submissions_count ?? 0 }} {{ __('copies déposées') }}</p>
                            </div>
                            <flux:badge :color="$announcement->competition_results_published_at || $announcement->is_active ? 'emerald' : 'zinc'">
                                {{ $announcement->competition_results_published_at ? __('Résultats publiés') : ($announcement->is_active ? __('En cours') : __('Brouillon')) }}
                            </flux:badge>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-2.5">
                            <flux:button :href="route('concours.show', $announcement)" variant="outline" size="sm" icon="eye">{{ __('Page publique') }}</flux:button>
                            <flux:button :href="route('trainer.competitions.corrections', $announcement)" variant="primary" size="sm" icon="clipboard-document-check">{{ __('Ouvrir les corrections') }}</flux:button>
                            @if (! $announcement->competition_results_published_at)
                                <flux:button wire:click="toggleCompetition" variant="outline" size="sm">{{ $announcement->is_active ? __('Désactiver') : __('Réactiver') }}</flux:button>
                                <flux:button
                                    type="button"
                                    x-data
                                    @click="$dispatch('gaudev-confirm', {
                                        componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                        method: 'publishResults',
                                        kicker: @js(__('Publication officielle')),
                                        title: @js(__('Publier les résultats ?')),
                                        message: @js(__('Publier le classement et les notes de toutes les copies ?')),
                                        note: @js(__('Le classement et les commentaires seront immédiatement rendus publics pour tous les candidats.')),
                                        confirmLabel: @js(__('Publier les résultats')),
                                        variant: 'primary',
                                        icon: 'megaphone',
                                    })"
                                    variant="outline"
                                    size="sm"
                                    icon="megaphone"
                                >
                                    {{ __('Publier les résultats') }}
                                </flux:button>
                            @endif
                        </div>

                        <h3 class="mt-7 font-bold">{{ __('Demandes de récompense') }}</h3>
                        <div class="mt-3 space-y-3">
                            @forelse ($claims ?? [] as $claim)
                                <div wire:key="claim-{{ $claim->id }}" class="rounded-xl bg-[#eaf5ef] p-4 dark:bg-[#10211b]">
                                    <div class="grid min-w-0 gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(15rem,.8fr)]">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold">{{ $claim->user?->name }} · {{ $claim->formation?->title ?? __('Formation à choisir') }}</p>
                                            <p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $claim->mentoring_mode }} · {{ $claim->requested_at?->translatedFormat('d/m/Y') }} · {{ $claim->status }}</p>
                                            <p class="mt-1 whitespace-pre-line text-sm text-[#64776f] dark:text-[#91a89f]">{{ $claim->availability }}</p>
                                        </div>
                                        <div class="flex flex-col gap-2">
                                            <flux:button wire:click="selectClaim('{{ $claim->id }}')" variant="outline" size="sm" class="w-fit">{{ __('Choisir') }}</flux:button>
                                            @if ($claimId === (string) $claim->id)
                                                @php
                                                    $claimActions = $claimStatusOptions->when($claim->status === 'requested', fn ($c) => $c->put('rejected', __('Refuser')))->all();
                                                @endphp
                                                <flux:checkbox wire:model="oralVerified" :label="__('Soutenance orale vérifiée')" />
                                                <x-listbox-select wire:model="claimStatus" :options="$claimActions" />
                                                <flux:button wire:click="updateClaim" variant="primary" size="sm">{{ __('Enregistrer') }}</flux:button>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($claim->meetings->isNotEmpty())
                                        <div class="mt-4 space-y-2 border-t border-[#d7e4dd] pt-3 dark:border-white/10">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Séances d’encadrement') }}</p>
                                            @foreach ($claim->meetings as $meeting)
                                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#f8fbf9] px-3 py-2 text-sm dark:bg-[#08120f]">
                                                    <span>{{ __('Séance :number', ['number' => $loop->iteration]) }} · {{ $meeting->status }} · {{ $meeting->starts_at?->translatedFormat('d/m/Y · H:i') ?? __('À planifier') }}</span>
                                                    <button type="button" wire:click="selectRewardMeeting('{{ $meeting->id }}')" class="font-medium text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Planifier / modifier') }}</button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <flux:callout variant="secondary" icon="inbox" :heading="__('Aucune demande de récompense reçue.')" />
                            @endforelse
                        </div>
                        @if ($claims?->hasPages())
                            <div class="mt-4">{{ $claims->links() }}</div>
                        @endif

                        @if ($meetingId)
                            <form wire:submit="updateRewardMeeting" novalidate class="mt-4 grid gap-3 rounded-xl border border-emerald-600/20 bg-[#eaf5ef] p-4 dark:border-emerald-300/20 dark:bg-[#10211b] sm:grid-cols-2">
                                <x-date-picker wire:model="meetingStartsAt" mode="datetime" :label="__('Date et heure')" />
                                <x-listbox-select wire:model="meetingStatus" :label="__('Statut de la séance')" :options="['scheduled' => __('Planifiée'), 'completed' => __('Terminée'), 'cancelled' => __('Annulée')]" />
                                <flux:field>
                                    <flux:label>{{ __('Lien de visioconférence') }}</flux:label>
                                    <flux:input type="url" wire:model="meetingUrl" />
                                    <flux:error name="meetingUrl" />
                                </flux:field>
                                <flux:field>
                                    <flux:label>{{ __('Note') }}</flux:label>
                                    <flux:input wire:model="meetingNotes" />
                                    <flux:error name="meetingNotes" />
                                </flux:field>
                                <div class="sm:col-span-2">
                                    <flux:button type="submit" variant="primary" size="sm">{{ __('Enregistrer la séance') }}</flux:button>
                                </div>
                            </form>
                        @endif
                    </article>
                @endif
            </section>

            <aside class="min-w-0 space-y-5">
                <section class="rounded-2xl border border-[#d7e4dd] bg-white p-5 dark:border-white/10 dark:bg-[#0c1815] sm:p-6">
                    <h2 class="text-xl font-bold">{{ __('Nouvelle saison') }}</h2>
                    <form wire:submit="createSeason" novalidate class="mt-4 space-y-3">
                        <flux:field>
                            <flux:input wire:model="seasonTitle" required maxlength="180" :placeholder="__('Nom de la saison')" />
                            <flux:error name="seasonTitle" />
                        </flux:field>
                        <flux:textarea wire:model="seasonDescription" rows="2" :placeholder="__('Description')" />
                        <div class="grid min-w-0 gap-3">
                            <x-date-picker wire:model="seasonStartsAt" mode="datetime" :label="__('Début')" />
                            <x-date-picker wire:model="seasonEndsAt" mode="datetime" :label="__('Fin')" />
                        </div>
                        <flux:button type="submit" variant="primary" class="w-full sm:w-auto">{{ __('Créer la saison') }}</flux:button>
                    </form>
                </section>

                <section class="rounded-2xl border border-emerald-600/20 bg-white p-5 dark:border-emerald-300/20 dark:bg-[#0c1815] sm:p-6">
                    <h2 class="text-xl font-bold">{{ __('Nouveau concours') }}</h2>
                    <form wire:submit="createCompetition" novalidate class="mt-4 space-y-3.5">
                        @if ($errors->hasAny(['competitionTitle', 'competitionMessage', 'competitionStartsAt', 'competitionEndsAt', 'rules', 'judgingCriteria']))
                            <flux:callout variant="danger" icon="x-circle" :heading="__('Vérifiez les champs du concours')">
                                <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                            </flux:callout>
                        @endif
                        <flux:field>
                            <flux:input wire:model="competitionTitle" required maxlength="255" :placeholder="__('Titre du concours')" />
                            <flux:error name="competitionTitle" />
                        </flux:field>
                        <flux:field>
                            <flux:textarea wire:model="competitionMessage" required rows="3" :placeholder="__('Présentation publique')" />
                            <flux:error name="competitionMessage" />
                        </flux:field>
                        <x-listbox-select wire:model="seasonId" :label="__('Saison')" :options="$seasonOptions" />
                        <x-listbox-select wire:model="format" :label="__('Format')" :options="$formats" />
                        <div class="grid min-w-0 gap-3.5">
                            <x-date-picker wire:model="registrationDeadline" mode="datetime" :label="__('Fin des inscriptions')" />
                            <x-date-picker wire:model="competitionStartsAt" mode="datetime" :label="__('Début')" required />
                            <x-date-picker wire:model="competitionEndsAt" mode="datetime" :label="__('Fin')" required />
                            <flux:field class="min-w-0">
                                <flux:input type="number" min="1" wire:model="maxParticipants" :label="__('Nombre de places (facultatif)')" />
                                <flux:error name="maxParticipants" />
                            </flux:field>
                        </div>
                        <x-listbox-select wire:model="assessmentId" :label="__('Épreuve chronométrée (facultatif)')" :options="$assessmentOptions" searchable />
                        <div class="grid gap-3 sm:grid-cols-2">
                            <flux:input type="number" min="1" max="100" wire:model="questionCount" :label="__('Questions tirées au sort')" />
                            <flux:input type="number" min="1" max="240" wire:model="durationMinutes" :label="__('Durée (minutes)')" />
                            <flux:input type="number" min="1" max="3" wire:model="maxLaureates" :label="__('Lauréats (max. 3)')" />
                            <flux:input type="number" min="1" max="25" wire:model="finalistPlaces" :label="__('Places finalistes')" />
                            <flux:input type="number" min="0" max="100" wire:model="finalistDiscount" :label="__('Réduction finalistes (%)')" />
                            <flux:input type="number" min="0" max="50" wire:model="rewardSessions" :label="__('Séances offertes')" />
                        </div>
                        <flux:field>
                            <flux:textarea wire:model="rules" required rows="4" :placeholder="__('Règlement du concours')" />
                            <flux:error name="rules" />
                        </flux:field>
                        <flux:field>
                            <flux:textarea wire:model="judgingCriteria" required rows="3" :placeholder="__('Critères de notation')" />
                            <flux:error name="judgingCriteria" />
                        </flux:field>
                        <flux:textarea wire:model="prize" rows="2" :placeholder="__('Récompense')" />
                        <flux:checkbox wire:model="showLeaderboard" :label="__('Afficher le classement avec pseudonymes')" />
                        <flux:button type="submit" variant="primary" class="w-full">{{ __('Créer le concours') }}</flux:button>
                    </form>
                </section>
            </aside>
        </div>
    </div>
</flux:main>
