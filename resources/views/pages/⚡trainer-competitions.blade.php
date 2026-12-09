<?php

use App\Models\Announcement;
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

new #[Title('Gestion des concours | Formateur')] #[Layout('layouts::app.sidebar')] class extends Component
{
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
            'currency' => 'EUR',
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
            : $this->manageableAnnouncements()->find($this->selectedAnnouncementId);
        $claims = $announcement instanceof Announcement
            ? $announcement->rewardClaims()->with(['user', 'formation', 'registration', 'meetings'])->latest()->get()
            : collect();

        return [
            'announcements' => $announcements,
            'announcement' => $announcement,
            'seasons' => $this->seasonsQuery()->orderByDesc('starts_at')->get(),
            'assessments' => Assessment::query()->where('is_active', true)->whereNull('formation_id')->whereNull('formation_module_id')->withCount('questions')->orderBy('title')->get(),
            'formations' => Formation::query()->where('is_active', true)->whereNotNull('published_at')->orderBy('title')->get(['id', 'title']),
            'claims' => $claims,
            'counts' => [
                'active' => $this->manageableAnnouncements()->where('is_active', true)->count(),
                'participants' => $this->manageableAnnouncements()->withCount('registrations')->get()->sum('registrations_count'),
                'submissions' => $this->manageableAnnouncements()->withCount(['registrations as submissions_count' => fn ($query) => $query->whereNotNull('competition_submission_submitted_at')])->get()->sum('submissions_count'),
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
            'currency' => 'EUR',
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

<flux:main data-no-global-animations class="competition-interface min-h-dvh bg-[#f4faf8] dark:bg-[#050d0b] px-4 py-6 text-[#10231c] dark:text-[#e8f2ef] sm:px-7 lg:px-10">
    <div class="mx-auto max-w-[1600px] space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-5"><div><p class="font-mono text-xs uppercase tracking-[.18em] text-emerald-700 dark:text-emerald-400">{{ __('Espace formateur / Concours') }}</p><h1 class="mt-2 text-3xl font-black sm:text-4xl">{{ __('Gestion des concours') }}</h1><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Créez des saisons et des défis, suivez les copies, publiez les résultats et validez les récompenses.') }}</p></div><a href="{{ route('concours.index') }}" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-4 py-2.5 font-semibold">{{ __('Voir la page publique') }}</a></header>
        @if ($saved)<p role="status" class="rounded-xl border border-emerald-600/20 dark:border-emerald-400/20 bg-emerald-50 dark:bg-emerald-950/30 p-4 text-emerald-800 dark:text-emerald-200">{{ __('Les modifications ont été enregistrées.') }}</p>@endif
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach ([__('Concours en cours') => $counts['active'], __('Participants') => $counts['participants'], __('Copies déposées') => $counts['submissions'], __('Récompenses à suivre') => $counts['claims']] as $label => $value)<div class="rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-5"><p class="text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $label }}</p><p class="mt-2 text-3xl font-black">{{ $value }}</p></div>@endforeach</div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(20rem,.75fr)]">
            <section class="space-y-5">
                <div class="flex flex-wrap gap-2">@foreach (['all' => __('Tous'), 'active' => __('En cours'), 'upcoming' => __('À venir'), 'finished' => __('Terminés'), 'draft' => __('Brouillons')] as $key => $label)<button wire:click="$set('statusFilter', '{{ $key }}')" @class(['rounded-full border px-4 py-2 text-sm font-semibold', 'border-emerald-600/35 dark:border-emerald-400/40 bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' => $statusFilter === $key, 'border-[#d7e4dd] dark:border-white/10 text-[#566b62] dark:text-[#a4b9b1]' => $statusFilter !== $key])>{{ $label }}</button>@endforeach</div>
                <div class="space-y-3">@forelse ($announcements as $item)<button wire:key="competition-{{ $item->id }}" wire:click="selectAnnouncement('{{ $item->id }}')" @class(['flex w-full flex-wrap items-center justify-between gap-4 rounded-2xl border p-5 text-left transition', 'border-emerald-600/40 dark:border-emerald-400/50 bg-emerald-50 dark:bg-emerald-950/30' => $announcement?->is($item), 'border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] hover:border-emerald-600/30 dark:border-emerald-300/30' => ! $announcement?->is($item)])><div class="min-w-0"><p class="font-semibold">{{ $item->title }}</p><p class="mt-1 text-sm text-[#64776f] dark:text-[#91a89f]">{{ $formats[$item->competition_format] ?? __('Concours') }} · {{ $item->event_starts_at?->translatedFormat('d/m/Y') }} — {{ $item->event_ends_at?->translatedFormat('d/m/Y') }}</p></div><div class="flex items-center gap-3 text-sm"><span class="text-[#566b62] dark:text-[#a4b9b1]">{{ $item->competition_submissions_count }} / {{ $item->registrations_count }} {{ __('copies') }}</span><span class="rounded-full bg-emerald-100 dark:bg-[#14261f] px-3 py-1.5">{{ $item->is_active ? __('Actif') : __('Brouillon') }}</span></div></button>@empty<div class="rounded-2xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-8 text-center text-[#64776f] dark:text-[#91a89f]">{{ __('Aucun concours pour le moment. Créez une saison puis votre premier défi.') }}</div>@endforelse</div>
                @if ($announcement)
                    <article class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Détail') }}</p><h2 class="mt-2 text-2xl font-bold">{{ $announcement->title }}</h2><p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $announcement->registrations_count }} {{ __('inscrits') }} · {{ $announcement->competition_submissions_count }} {{ __('copies déposées') }}</p></div><span class="rounded-full border border-emerald-600/30 dark:border-emerald-300/30 px-3 py-1.5 text-sm text-emerald-800 dark:text-emerald-300">{{ $announcement->competition_results_published_at ? __('Résultats publiés') : ($announcement->is_active ? __('En cours') : __('Brouillon')) }}</span></div><div class="mt-5 flex flex-wrap gap-3"><a href="{{ route('concours.show', $announcement) }}" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-4 py-2.5 font-semibold">{{ __('Page publique') }}</a><a href="{{ route('trainer.competitions.corrections', $announcement) }}" class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-4 py-2.5 font-bold text-white dark:text-[#032016]">{{ __('Ouvrir les corrections') }}</a>@if (! $announcement->competition_results_published_at)<button wire:click="toggleCompetition" class="rounded-xl border border-amber-600/30 dark:border-amber-300/30 px-4 py-2.5 font-semibold text-amber-900 dark:text-amber-100">{{ $announcement->is_active ? __('Désactiver') : __('Réactiver') }}</button><button wire:click="publishResults" wire:confirm="{{ __('Publier le classement et les notes de toutes les copies ?') }}" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 px-4 py-2.5 font-semibold">{{ __('Publier les résultats') }}</button>@endif</div>
                        <h3 class="mt-7 font-bold">{{ __('Demandes de récompense') }}</h3><div class="mt-3 space-y-3">@forelse ($claims as $claim)<div wire:key="claim-{{ $claim->id }}" class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4"><div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(15rem,.8fr)]"><div><p class="font-semibold">{{ $claim->user?->name }} · {{ $claim->formation?->title ?? __('Formation à choisir') }}</p><p class="mt-1 text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $claim->mentoring_mode }} · {{ $claim->requested_at?->translatedFormat('d/m/Y') }} · {{ $claim->status }}</p><p class="mt-1 whitespace-pre-line text-sm text-[#64776f] dark:text-[#91a89f]">{{ $claim->availability }}</p></div><div class="flex items-center gap-2"><button wire:click="selectClaim('{{ $claim->id }}')" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 px-3 py-2 text-sm">{{ __('Choisir') }}</button>@if ($claimId === (string) $claim->id)<label class="flex items-center gap-2 text-xs text-[#566b62] dark:text-[#a4b9b1]"><input type="checkbox" wire:model="oralVerified" class="accent-emerald-400" />{{ __('Soutenance orale vérifiée') }}</label><select wire:model="claimStatus" class="rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2 text-sm"><option value="confirmed">{{ __('Confirmer et activer le cours') }}</option><option value="completed">{{ __('Récompense terminée') }}</option>@if ($claim->status === 'requested')<option value="rejected">{{ __('Refuser') }}</option>@endif</select><button wire:click="updateClaim" class="rounded-lg bg-emerald-700 dark:bg-emerald-500 px-3 py-2 text-sm font-bold text-white dark:text-[#032016]">{{ __('Enregistrer') }}</button>@endif</div></div>@if ($claim->meetings->isNotEmpty())<div class="mt-4 space-y-2 border-t border-[#d7e4dd] dark:border-white/10 pt-3"><p class="text-xs font-semibold uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]">{{ __('Séances d’encadrement') }}</p>@foreach ($claim->meetings as $meeting)<div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#f8fbf9] dark:bg-[#08120f] px-3 py-2 text-sm"><span>{{ __('Séance :number', ['number' => $loop->iteration]) }} · {{ $meeting->status }} · {{ $meeting->starts_at?->translatedFormat('d/m/Y · H:i') ?? __('À planifier') }}</span><button wire:click="selectRewardMeeting('{{ $meeting->id }}')" class="text-emerald-800 dark:text-emerald-300">{{ __('Planifier / modifier') }}</button></div>@endforeach</div>@endif</div>@empty<p class="rounded-xl bg-[#eaf5ef] dark:bg-[#10211b] p-4 text-sm text-[#64776f] dark:text-[#91a89f]">{{ __('Aucune demande de récompense reçue.') }}</p>@endforelse</div>
                        @if ($meetingId)<form wire:submit="updateRewardMeeting" class="mt-4 grid gap-3 rounded-xl border border-emerald-600/20 dark:border-emerald-300/20 bg-[#eaf5ef] dark:bg-[#10211b] p-4 sm:grid-cols-2"><label class="text-sm">{{ __('Date et heure') }}<input type="datetime-local" wire:model="meetingStartsAt" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-sm">{{ __('Statut de la séance') }}<select wire:model="meetingStatus" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2"><option value="scheduled">{{ __('Planifiée') }}</option><option value="completed">{{ __('Terminée') }}</option><option value="cancelled">{{ __('Annulée') }}</option></select></label><label class="text-sm">{{ __('Lien de visioconférence') }}<input type="url" wire:model="meetingUrl" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-sm">{{ __('Note') }}<input wire:model="meetingNotes" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><button class="w-fit rounded-lg bg-emerald-700 dark:bg-emerald-500 px-4 py-2 font-bold text-white dark:text-[#032016]">{{ __('Enregistrer la séance') }}</button></form>@endif
                    </article>
                @endif
            </section>

            <aside class="space-y-5">
                <section class="rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Nouvelle saison') }}</h2><form wire:submit="createSeason" class="mt-4 space-y-3"><input wire:model="seasonTitle" required maxlength="180" placeholder="{{ __('Nom de la saison') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3" /><textarea wire:model="seasonDescription" rows="2" placeholder="{{ __('Description') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"></textarea><div class="grid gap-3 sm:grid-cols-2"><label class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ __('Début') }}<input type="datetime-local" wire:model="seasonStartsAt" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ __('Fin') }}<input type="datetime-local" wire:model="seasonEndsAt" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label></div><button class="rounded-xl bg-emerald-700 dark:bg-emerald-500 px-4 py-2.5 font-bold text-white dark:text-[#032016]">{{ __('Créer la saison') }}</button></form></section>

                <section class="rounded-3xl border border-emerald-600/20 dark:border-emerald-300/20 bg-white dark:bg-[#0c1815] p-6"><h2 class="text-xl font-bold">{{ __('Nouveau concours') }}</h2><form wire:submit="createCompetition" class="mt-4 space-y-3"><input wire:model="competitionTitle" required maxlength="255" placeholder="{{ __('Titre du concours') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3" /><textarea wire:model="competitionMessage" required rows="3" placeholder="{{ __('Présentation publique') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"></textarea><label class="block text-sm">{{ __('Saison') }}<select wire:model="seasonId" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2"><option value="">{{ __('Aucune saison') }}</option>@foreach ($seasons as $season)<option value="{{ $season->id }}">{{ $season->title }}</option>@endforeach</select></label><label class="block text-sm">{{ __('Format') }}<select wire:model="format" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2">@foreach ($formats as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label><div class="grid gap-3 sm:grid-cols-2"><label class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ __('Fin des inscriptions') }}<input type="datetime-local" wire:model="registrationDeadline" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ __('Début') }}<input type="datetime-local" wire:model="competitionStartsAt" required class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ __('Fin') }}<input type="datetime-local" wire:model="competitionEndsAt" required class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-xs text-[#566b62] dark:text-[#a4b9b1]">{{ __('Nombre de places (facultatif)') }}<input type="number" min="1" wire:model="maxParticipants" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label></div><label class="block text-sm">{{ __('Épreuve chronométrée (facultatif)') }}<select wire:model="assessmentId" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2"><option value="">{{ __('Sans QCM') }}</option>@foreach ($assessments as $assessment)<option value="{{ $assessment->id }}">{{ $assessment->title }} · {{ $assessment->questions_count }} {{ __('questions') }}</option>@endforeach</select></label><div class="grid gap-3 sm:grid-cols-2"><label class="block text-sm">{{ __('Questions tirées au sort') }}<input type="number" min="1" max="100" wire:model="questionCount" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="block text-sm">{{ __('Durée (minutes)') }}<input type="number" min="1" max="240" wire:model="durationMinutes" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label></div><div class="grid gap-3 sm:grid-cols-2"><label class="text-sm">{{ __('Lauréats (max. 3)') }}<input type="number" min="1" max="3" wire:model="maxLaureates" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-sm">{{ __('Places finalistes') }}<input type="number" min="1" max="25" wire:model="finalistPlaces" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-sm">{{ __('Réduction finalistes (%)') }}<input type="number" min="0" max="100" wire:model="finalistDiscount" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label><label class="text-sm">{{ __('Séances offertes') }}<input type="number" min="0" max="50" wire:model="rewardSessions" class="mt-1 w-full rounded-lg border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-2" /></label></div><textarea wire:model="rules" required rows="4" placeholder="{{ __('Règlement du concours') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"></textarea><textarea wire:model="judgingCriteria" required rows="3" placeholder="{{ __('Critères de notation') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"></textarea><textarea wire:model="prize" rows="2" placeholder="{{ __('Récompense') }}" class="w-full rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-[#f8fbf9] dark:bg-[#08120f] p-3"></textarea><label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="showLeaderboard" class="rounded border-[#cbded5] dark:border-white/20 bg-[#f8fbf9] dark:bg-[#08120f] text-emerald-500" />{{ __('Afficher le classement avec pseudonymes') }}</label><button class="w-full rounded-xl bg-emerald-700 dark:bg-emerald-500 px-4 py-3 font-bold text-white dark:text-[#032016]">{{ __('Créer le concours') }}</button></form></section>
            </aside>
        </div>
    </div>
</flux:main>
