<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Services\CalendarEventPresenter;
use App\Services\WebRiskUrlReputation;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Calendrier & événements formateur')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    public bool $showEventModal = false;

    public bool $showPreferencesModal = false;

    public bool $showRegistrantsModal = false;

    public string $editingEventId = '';

    public string $selectedEventId = '';

    public string $conflictingEventId = '';

    public string $eventTitle = '';

    public string $eventMessage = '';

    public string $eventType = 'atelier';

    public string $eventFormat = 'online';

    public string $eventFormationId = '';

    public string $eventLocation = '';

    public string $eventStartsAt = '';

    public string $eventEndsAt = '';

    public string $defaultView = 'month';

    public int $weekStartsOn = 1;

    public int $dayStartHour = 8;

    public int $dayEndHour = 20;

    public string $accentColor = 'emerald';

    public bool $showFormationMilestones = true;

    public string $defaultMeetingUrl = '';

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $settings = $user->resolvedCalendarSettings();
        $this->defaultView = $settings['default_view'];
        $this->weekStartsOn = $settings['week_starts_on'];
        $this->dayStartHour = $settings['day_start_hour'];
        $this->dayEndHour = $settings['day_end_hour'];
        $this->accentColor = $settings['accent_color'];
        $this->showFormationMilestones = $settings['show_formation_milestones'];
        $this->defaultMeetingUrl = (string) ($settings['default_meeting_url'] ?? '');
        $this->eventLocation = $this->defaultMeetingUrl;
    }

    public function savePreferences(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $validated = $this->validate([
            'defaultView' => ['required', 'in:day,fourDay,week,month,year,planning'],
            'weekStartsOn' => ['required', 'integer', 'in:0,1'],
            'dayStartHour' => ['required', 'integer', 'min:6', 'max:12'],
            'dayEndHour' => ['required', 'integer', 'gt:dayStartHour', 'max:23'],
            'accentColor' => ['required', 'in:emerald,sky,amber,violet'],
            'showFormationMilestones' => ['boolean'],
            'defaultMeetingUrl' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['defaultMeetingUrl' => $validated['defaultMeetingUrl'] ?? null]);

        $user->forceFill([
            'trainer_calendar_settings' => [
                'default_view' => $validated['defaultView'],
                'week_starts_on' => (int) $validated['weekStartsOn'],
                'day_start_hour' => (int) $validated['dayStartHour'],
                'day_end_hour' => (int) $validated['dayEndHour'],
                'accent_color' => $validated['accentColor'],
                'show_formation_milestones' => (bool) $validated['showFormationMilestones'],
                'default_meeting_url' => filled($validated['defaultMeetingUrl'] ?? null) ? trim($validated['defaultMeetingUrl']) : null,
            ],
        ])->save();

        $this->showPreferencesModal = false;

        Flux::toast(
            heading: __('Calendrier personnalisé'),
            text: __('Vos préférences d’agenda formateur ont été enregistrées.'),
            variant: 'success',
        );
    }

    public function openCreateEventModal(): void
    {
        $this->resetValidation();
        $this->editingEventId = '';
        $this->conflictingEventId = '';
        $this->eventTitle = '';
        $this->eventMessage = '';
        $this->eventType = 'atelier';
        $this->eventFormat = 'online';
        $this->eventFormationId = '';
        $this->eventLocation = $this->defaultMeetingUrl;
        $this->eventStartsAt = '';
        $this->eventEndsAt = '';
        $this->showEventModal = true;
    }

    public function editEvent(string $eventId): void
    {
        $event = $this->manageableEventsQuery()->findOrFail($eventId);

        $this->resetValidation();
        $this->conflictingEventId = '';
        $this->editingEventId = (string) $event->getKey();
        $this->eventTitle = (string) $event->title;
        $this->eventMessage = (string) $event->message;
        $this->eventType = (string) $event->event_type;
        $this->eventFormat = (string) $event->event_format;
        $this->eventFormationId = (string) ($event->formation_id ?? '');
        $this->eventLocation = (string) ($event->event_location ?? '');
        $this->eventStartsAt = $event->event_starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->eventEndsAt = $event->event_ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->showEventModal = true;
    }

    public function createEvent(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $validated = $this->validate([
            'eventTitle' => ['required', 'string', 'max:180'],
            'eventMessage' => ['required', 'string', 'max:1000'],
            'eventType' => ['required', 'in:mentorat,atelier,visioconference,presentation,formation_speciale,competition'],
            'eventFormat' => ['required', 'in:in_person,online,hybrid'],
            'eventFormationId' => ['nullable', 'uuid'],
            'eventLocation' => ['nullable', 'string', 'max:255'],
            'eventStartsAt' => ['required', 'date'],
            'eventEndsAt' => ['nullable', 'date', 'after:eventStartsAt'],
        ]);

        if (filled($validated['eventFormationId'])) {
            $ownsFormation = $this->formationsQuery()->whereKey($validated['eventFormationId'])->exists();
            abort_unless($ownsFormation, 403);
        }

        $conflictingEvent = $this->findConflictingEvent($validated);

        if ($conflictingEvent !== null) {
            $this->conflictingEventId = (string) $conflictingEvent->getKey();
            $this->addError('eventStartsAt', __('Ce créneau chevauche déjà un autre événement.'));

            return;
        }

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'eventTitle' => $validated['eventTitle'],
            'eventMessage' => $validated['eventMessage'],
            'eventLocation' => $validated['eventLocation'] ?? $this->defaultMeetingUrl,
        ]);

        $announcementData = [
            'event_type' => $validated['eventType'],
            'event_format' => $validated['eventFormat'],
            'formation_id' => $validated['eventFormationId'] ?: null,
            'event_location' => filled($validated['eventLocation']) ? trim($validated['eventLocation']) : ($this->defaultMeetingUrl ?: null),
            'event_starts_at' => $validated['eventStartsAt'],
            'event_ends_at' => $validated['eventEndsAt'] ?: null,
            'title' => trim($validated['eventTitle']),
            'message' => trim($validated['eventMessage']),
        ];
        $isEditing = filled($this->editingEventId);

        if ($isEditing) {
            $this->manageableEventsQuery()->findOrFail($this->editingEventId)->update($announcementData);
        } else {
            Announcement::query()->create([
                ...$announcementData,
                'target_audience' => 'buyers',
                'type' => 'feature',
                'created_by' => $user->getKey(),
                'is_active' => true,
            ]);
        }

        $this->resetValidation();
        $this->editingEventId = '';
        $this->conflictingEventId = '';
        $this->eventTitle = '';
        $this->eventMessage = '';
        $this->eventType = 'atelier';
        $this->eventFormat = 'online';
        $this->eventFormationId = '';
        $this->eventLocation = $this->defaultMeetingUrl;
        $this->eventStartsAt = '';
        $this->eventEndsAt = '';
        $this->showEventModal = false;

        Flux::toast(
            heading: $isEditing ? __('Événement modifié') : __('Événement publié'),
            text: $isEditing
                ? __('Les informations de l’événement ont été mises à jour.')
                : __('L’événement est désormais visible sur votre calendrier et celui des apprenants.'),
            variant: 'success',
        );
    }

    public function openRegistrants(string $eventId): void
    {
        $this->manageableEventsQuery()->findOrFail($eventId);
        $this->selectedEventId = $eventId;
        $this->resetPage(pageName: 'eventRegistrantsPage');
        $this->resetPage(pageName: 'formationRegistrantsPage');
        $this->showRegistrantsModal = true;
    }

    public function closeRegistrants(): void
    {
        $this->showRegistrantsModal = false;
        $this->selectedEventId = '';
        $this->resetPage(pageName: 'eventRegistrantsPage');
        $this->resetPage(pageName: 'formationRegistrantsPage');
    }

    public function markAttendance(string $registrationId, string $status): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);
        abort_unless(in_array($status, [
            AnnouncementRegistration::ATTENDANCE_ATTENDED,
            AnnouncementRegistration::ATTENDANCE_ABSENT,
        ], true), 422);

        $formationIds = $this->formationsQuery()->pluck('id');
        $registration = AnnouncementRegistration::query()
            ->whereHas('announcement', function (Builder $query) use ($user, $formationIds): void {
                if (! $user->hasAnyRole(['super_admin', 'admin', 'Manager'])) {
                    $query->where(fn (Builder $events): Builder => $events
                        ->whereIn('formation_id', $formationIds)
                        ->orWhere('created_by', $user->getKey())
                        ->orWhere(fn (Builder $communityEvents): Builder => $communityEvents
                            ->whereNull('formation_id')
                            ->whereNull('created_by')));
                }
            })
            ->with('announcement')
            ->findOrFail($registrationId);

        if (! $registration->canUpdateAttendance()) {
            Flux::toast(
                heading: __('Émargement indisponible'),
                text: __('La présence pourra être enregistrée le jour de l’événement, après confirmation de l’inscription.'),
                variant: 'warning',
            );

            return;
        }

        $registration->update([
            'attendance_status' => $status,
            'attendance_marked_at' => now(),
            'attendance_marked_by' => $user->getKey(),
        ]);

        Flux::toast(
            heading: __('Présence mise à jour'),
            text: __('Le statut de présence a bien été enregistré.'),
            variant: 'success',
        );
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $formations = $this->formationsQuery()->orderBy('title')->get(['id', 'title', 'slug', 'subtitle', 'delivery_mode', 'location', 'start_date', 'end_date']);
        $formationIds = $formations->pluck('id');
        $isAdmin = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);

        $calendarAnnouncements = Announcement::query()
            ->whereNotNull('event_type')
            ->whereNotNull('event_starts_at')
            ->when(! $isAdmin, fn (Builder $q): Builder => $q->where(fn (Builder $sub): Builder => $sub->whereIn('formation_id', $formationIds)->orWhereNull('formation_id')))
            ->with('formation:id,title')
            ->orderBy('event_starts_at')
            ->get();

        $managedEvents = $this->manageableEventsQuery()
            ->withCount([
                'registrations',
                'registrations as confirmed_registrations_count' => fn (Builder $registrations): Builder => $registrations
                    ->whereIn('payment_status', [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID]),
                'registrations as attended_registrations_count' => fn (Builder $registrations): Builder => $registrations
                    ->where('attendance_status', AnnouncementRegistration::ATTENDANCE_ATTENDED),
            ])
            ->with(['formation' => fn (BelongsTo $formationQuery): BelongsTo => $formationQuery->withCount('registrations')])
            ->orderBy('event_starts_at')
            ->get();

        $presenter = app(CalendarEventPresenter::class);
        $calendarSettings = $user->resolvedCalendarSettings();

        $calendarEvents = $calendarAnnouncements
            ->map(fn (Announcement $ann): array => $presenter->fromAnnouncement($ann, includeAccessDetails: true))
            ->when(
                $calendarSettings['show_formation_milestones'],
                fn ($collection) => $collection->concat(
                    $formations->map(fn (Formation $f): ?array => $presenter->fromFormationMilestone($f))->filter(),
                ),
            )
            ->values()
            ->all();

        $recentRegistrations = AnnouncementRegistration::query()
            ->whereIn('announcement_id', $managedEvents->pluck('id'))
            ->with(['announcement:id,title,event_type,event_starts_at,event_ends_at', 'user.media'])
            ->latest()
            ->limit(10)
            ->get();

        $selectedEvent = null;
        $eventRegistrations = null;
        $formationRegistrations = null;

        if ($this->showRegistrantsModal && filled($this->selectedEventId)) {
            $selectedEvent = $this->manageableEventsQuery()
                ->with('formation:id,title')
                ->findOrFail($this->selectedEventId);

            $eventRegistrations = $selectedEvent->registrations()
                ->with(['announcement:id,event_type,event_starts_at', 'user.media'])
                ->latest()
                ->paginate(8, pageName: 'eventRegistrantsPage');

            if ($selectedEvent->formation !== null) {
                $formationRegistrations = $selectedEvent->formation->registrations()
                    ->with('user.media')
                    ->latest()
                    ->paginate(8, pageName: 'formationRegistrantsPage');
            }
        }

        return [
            'formations' => $formations,
            'managedEvents' => $managedEvents,
            'calendarEvents' => $calendarEvents,
            'calendarSettings' => $calendarSettings,
            'recentRegistrations' => $recentRegistrations,
            'selectedEvent' => $selectedEvent,
            'eventRegistrations' => $eventRegistrations,
            'formationRegistrations' => $formationRegistrations,
        ];
    }

    /** @param array<string, mixed> $validated */
    private function findConflictingEvent(array $validated): ?Announcement
    {
        $startsAt = CarbonImmutable::parse($validated['eventStartsAt']);
        $endsAt = filled($validated['eventEndsAt'])
            ? CarbonImmutable::parse($validated['eventEndsAt'])
            : $startsAt->addHours(2);

        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $query = Announcement::query()
            ->whereNotNull('event_type')
            ->whereNotNull('event_starts_at')
            ->where('event_starts_at', '<', $endsAt)
            ->where(function (Builder $overlaps) use ($startsAt): void {
                $overlaps->where('event_ends_at', '>', $startsAt)
                    ->orWhere(function (Builder $withoutEnd) use ($startsAt): void {
                        $withoutEnd->whereNull('event_ends_at')
                            ->where('event_starts_at', '>', $startsAt->subHours(2));
                    });
            })
            ->when(! $user->hasAnyRole(['super_admin', 'admin', 'Manager']), fn (Builder $events): Builder => $events->where(fn (Builder $visibleEvents): Builder => $visibleEvents
                ->whereIn('formation_id', $this->formationsQuery()->select('id'))
                ->orWhereNull('formation_id')))
            ->when(filled($this->editingEventId), fn (Builder $events): Builder => $events->where('id', '<>', $this->editingEventId));

        return $query->orderBy('event_starts_at')->first();
    }

    /** @return Builder<Announcement> */
    private function manageableEventsQuery(): Builder
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $isAdmin = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);

        return Announcement::query()
            ->whereNotNull('event_type')
            ->whereNotNull('event_starts_at')
            ->when(! $isAdmin, fn (Builder $events): Builder => $events->where(function (Builder $scope) use ($user): void {
                $scope->whereIn('formation_id', $this->formationsQuery()->select('id'))
                    ->orWhere('created_by', $user->getKey())
                    ->orWhere(fn (Builder $communityEvents): Builder => $communityEvents
                        ->whereNull('formation_id')
                        ->whereNull('created_by'));
            }));
    }

    private function formationsQuery(): Builder
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $isAdmin = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);

        return Formation::query()
            ->when(! $isAdmin, fn (Builder $query): Builder => $query->where('user_id', $user->getKey()));
    }
};
?>

<flux:main data-no-global-animations class="min-h-dvh bg-[#f4faf8] px-4 py-7 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto w-full max-w-[90rem] space-y-6">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Espace formateur') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page" class="text-[#0b1a16] dark:text-[#e8f2ef]">{{ __('Calendrier & événements') }}</span>
        </nav>

        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-300">{{ __('Agenda formateur personnalisable') }}</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Événements & Google Agenda') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Planifiez vos ateliers, mentorats et visioconférences, personnalisez votre grille horaire et suivez les présences.') }}</p>
            </div>
            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
                <flux:button type="button" variant="outline" icon="adjustments-horizontal" wire:click="$set('showPreferencesModal', true)" class="w-full justify-center sm:w-auto">
                    {{ __('Personnaliser l’agenda') }}
                </flux:button>
                <flux:button type="button" variant="primary" icon="plus" wire:click="openCreateEventModal" class="w-full justify-center sm:w-auto">
                    {{ __('Nouvel événement') }}
                </flux:button>
            </div>
        </header>

        <x-google-calendar-board :events="$calendarEvents" :calendar-settings="$calendarSettings" />

        <section class="rounded-3xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <h2 class="text-lg font-semibold">{{ __('Événements planifiés') }}</h2>
                    <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('Consultez leur échéance, les inscriptions et les apprenants concernés.') }}</p>
                </div>
                <flux:badge color="emerald">{{ trans_choice(':count événement|:count événements', $managedEvents->count(), ['count' => $managedEvents->count()]) }}</flux:badge>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($managedEvents as $event)
                    @php
                        $eventHasEnded = $event->eventAccessIsExpired();
                        $eventIsToday = $event->event_starts_at->isToday() && ! $eventHasEnded;
                    @endphp
                    <article wire:key="trainer-managed-event-{{ $event->getKey() }}" class="rounded-2xl border border-[#e3eee9] bg-[#f8fbf9] p-4 dark:border-[#1a332c] dark:bg-[#09120f] sm:p-5">
                        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold">{{ $event->title }}</h3>
                                    <flux:badge size="sm" color="zinc">{{ \App\Models\Announcement::eventTypes()[$event->event_type] ?? __('Événement') }}</flux:badge>
                                    @if ($event->formation)
                                        <flux:badge size="sm" color="emerald">{{ $event->formation->title }}</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="blue">{{ __('Communauté') }}</flux:badge>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">
                                    <flux:icon.calendar-days variant="mini" class="mr-1 inline size-4" />
                                    {{ $event->event_starts_at->translatedFormat('l j F Y · H:i') }}
                                    @if ($event->event_ends_at)
                                        · {{ __('fin à :time', ['time' => $event->event_ends_at->format('H:i')]) }}
                                    @endif
                                    @if ($event->event_location)
                                        · {{ $event->event_location }}
                                    @endif
                                </p>
                                <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $event->message }}</p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2 lg:justify-end">
                                <flux:badge color="sky">{{ trans_choice(':count réservation|:count réservations', $event->registrations_count, ['count' => $event->registrations_count]) }}</flux:badge>
                                @if ($event->formation)
                                    <flux:badge color="violet">{{ trans_choice(':count inscrit à la formation|:count inscrits à la formation', $event->formation->registrations_count, ['count' => $event->formation->registrations_count]) }}</flux:badge>
                                @endif
                                <flux:button type="button" size="sm" variant="outline" icon="users" wire:click="openRegistrants('{{ $event->getKey() }}')">
                                    {{ __('Voir les inscrits') }}
                                </flux:button>
                                <flux:button type="button" size="sm" variant="ghost" icon="pencil-square" wire:click="editEvent('{{ $event->getKey() }}')">
                                    {{ __('Modifier') }}
                                </flux:button>
                            </div>
                        </div>

                        @if ($eventHasEnded)
                            <flux:callout class="mt-4 w-full" variant="warning" icon="clock" :heading="! $event->is_active ? __('Événement clôturé') : __('Événement terminé ou échéance passée')">
                                <flux:callout.text>{{ __('Les inscriptions et liens de session sont désactivés. Vous pouvez encore consulter les inscrits et leur émargement.') }}</flux:callout.text>
                            </flux:callout>
                        @elseif ($eventIsToday)
                            <flux:callout class="mt-4 w-full" variant="success" icon="calendar-days" :heading="__('Jour J · aujourd’hui à :time', ['time' => $event->event_starts_at->format('H:i')])">
                                <flux:callout.text>{{ __('Suivi du jour : :confirmed inscription(s) confirmée(s), :attended présence(s) enregistrée(s).', ['confirmed' => $event->confirmed_registrations_count, 'attended' => $event->attended_registrations_count]) }}</flux:callout.text>
                            </flux:callout>
                        @else
                            <flux:callout class="mt-4 w-full" variant="secondary" icon="calendar" :heading="__('À venir · :date', ['date' => $event->event_starts_at->translatedFormat('l j F · H:i')])">
                                <flux:callout.text>{{ __('Les inscriptions à cet événement sont suivies dans la liste dédiée.') }}</flux:callout.text>
                            </flux:callout>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#cfe3dc] px-4 py-8 text-center dark:border-[#1a332c]">
                        <flux:icon.calendar-days class="mx-auto size-8 text-emerald-700 dark:text-emerald-300" />
                        <p class="mt-2 font-medium">{{ __('Aucun événement planifié') }}</p>
                        <p class="mt-1 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Créez votre premier événement pour le retrouver ici et suivre ses participants.') }}</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="rounded-3xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
            <h2 class="text-lg font-semibold">{{ __('Dernières inscriptions & émargement') }}</h2>
            <div class="mt-4 space-y-3">
                @forelse ($recentRegistrations as $reg)
                    <div wire:key="trainer-event-reg-{{ $reg->getKey() }}" class="flex flex-col justify-between gap-3 rounded-xl border border-[#e3eee9] bg-[#f8fbf9] p-4 dark:border-[#1a332c] dark:bg-[#09120f] sm:flex-row sm:items-center">
                        <div class="flex items-center gap-3 min-w-0">
                            <x-user-avatar :user="$reg->user" size="size-9" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $reg->full_name }}</p>
                                <p class="truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $reg->announcement?->title }} · {{ $reg->email }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <flux:badge size="sm" color="{{ $reg->attendance_status === 'attended' ? 'emerald' : ($reg->attendance_status === 'absent' ? 'rose' : 'zinc') }}">
                                {{ $reg->attendance_status === 'attended' ? __('Présent') : ($reg->attendance_status === 'absent' ? __('Absent') : __('Inscrit')) }}
                            </flux:badge>
                            @if ($reg->canUpdateAttendance())
                                <flux:button size="xs" variant="outline" wire:click="markAttendance('{{ $reg->getKey() }}', 'attended')">{{ __('Présent') }}</flux:button>
                                <flux:button size="xs" variant="ghost" wire:click="markAttendance('{{ $reg->getKey() }}', 'absent')">{{ __('Absent') }}</flux:button>
                            @else
                                <span class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ __('Émargement disponible le jour J') }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucune inscription récente aux événements.') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Modale création et édition d’événement --}}
    <flux:modal wire:model="showEventModal" variant="floating" class="w-full max-w-2xl">
        <form wire:submit="createEvent" novalidate class="space-y-4">
            <flux:heading size="lg">{{ $editingEventId ? __('Modifier l’événement') : __('Planifier un nouvel événement') }}</flux:heading>

            @if ($errors->hasAny(['eventTitle', 'eventType', 'eventFormat', 'eventFormationId', 'eventStartsAt', 'eventEndsAt', 'eventLocation', 'eventMessage']))
                <flux:callout variant="danger" icon="x-circle" :heading="__('Vérifiez les champs de l’événement')">
                    <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                </flux:callout>
            @endif

            @if ($conflictingEventId)
                <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('Un événement existe déjà sur ce créneau')">
                    <flux:callout.text>{{ __('Choisissez un autre horaire ou modifiez l’événement qui occupe déjà cette période.') }}</flux:callout.text>
                    @if ($conflictingEvent = $managedEvents->firstWhere('id', $conflictingEventId))
                        <x-slot name="actions">
                            <flux:button type="button" size="sm" variant="outline" wire:click="editEvent('{{ $conflictingEvent->getKey() }}')">
                                {{ __('Modifier :title', ['title' => $conflictingEvent->title]) }}
                            </flux:button>
                        </x-slot>
                    @endif
                </flux:callout>
            @endif

            <flux:field>
                <flux:label>{{ __('Titre') }}</flux:label>
                <flux:input wire:model="eventTitle" required />
                <flux:error name="eventTitle" />
            </flux:field>
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <flux:select wire:model="eventType" :label="__('Catégorie')">
                    @foreach (\App\Models\Announcement::eventTypes() as $k => $lbl)
                        <flux:select.option value="{{ $k }}">{{ $lbl }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="eventFormat" :label="__('Format')">
                    @foreach (\App\Models\Announcement::eventFormats() as $k => $lbl)
                        <flux:select.option value="{{ $k }}">{{ $lbl }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:select wire:model="eventFormationId" :label="__('Formation associée (optionnel)')">
                <flux:select.option value="">{{ __('Ouvert à toute la communauté') }}</flux:select.option>
                @foreach ($formations as $f)
                    <flux:select.option value="{{ $f->getKey() }}">{{ $f->title }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <x-date-picker wire:model="eventStartsAt" mode="datetime" :label="__('Début')" required />
                <x-date-picker wire:model="eventEndsAt" mode="datetime" :label="__('Fin')" />
            </div>
            <flux:field>
                <flux:label>{{ __('Lieu ou lien visio') }}</flux:label>
                <flux:input wire:model="eventLocation" placeholder="https://meet..." />
                <flux:error name="eventLocation" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Description') }}</flux:label>
                <flux:textarea wire:model="eventMessage" rows="3" required />
                <flux:error name="eventMessage" />
            </flux:field>
            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showEventModal', false)">{{ __('Annuler') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ $editingEventId ? __('Enregistrer les modifications') : __('Publier l’événement') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Inscriptions aux événements et à la formation associée --}}
    <flux:modal wire:model="showRegistrantsModal" variant="floating" class="w-full max-w-4xl">
        @if ($selectedEvent)
            <div class="space-y-6">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div>
                        <flux:heading size="lg">{{ __('Participants · :title', ['title' => $selectedEvent->title]) }}</flux:heading>
                        <p class="mt-1 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ $selectedEvent->event_starts_at->translatedFormat('l j F Y · H:i') }}</p>
                    </div>
                    <flux:button type="button" variant="ghost" icon="x-mark" wire:click="closeRegistrants">{{ __('Fermer') }}</flux:button>
                </div>

                <section class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold">{{ __('Réservations à cet événement') }}</h3>
                        @if ($eventRegistrations)
                            <flux:badge color="sky">{{ trans_choice(':count personne|:count personnes', $eventRegistrations->total(), ['count' => $eventRegistrations->total()]) }}</flux:badge>
                        @endif
                    </div>
                    @forelse ($eventRegistrations ?? [] as $registration)
                        <div wire:key="event-registrant-{{ $registration->getKey() }}" class="flex flex-col justify-between gap-3 rounded-xl border border-[#e3eee9] bg-[#f8fbf9] p-3 dark:border-[#1a332c] dark:bg-[#09120f] sm:flex-row sm:items-center">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-user-avatar :user="$registration->user" size="size-9" />
                                <div class="min-w-0">
                                    <p class="truncate font-medium">{{ $registration->full_name }}</p>
                                    <p class="truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $registration->email }}</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:badge size="sm" color="{{ $registration->payment_status === \App\Models\AnnouncementRegistration::PAYMENT_PAID ? 'emerald' : ($registration->payment_status === \App\Models\AnnouncementRegistration::PAYMENT_FREE ? 'sky' : 'amber') }}">
                                    {{ $registration->payment_status === \App\Models\AnnouncementRegistration::PAYMENT_PAID ? __('Payé') : ($registration->payment_status === \App\Models\AnnouncementRegistration::PAYMENT_FREE ? __('Gratuit') : __('En attente')) }}
                                </flux:badge>
                                <flux:badge size="sm" color="{{ $registration->attendance_status === 'attended' ? 'emerald' : ($registration->attendance_status === 'absent' ? 'rose' : 'zinc') }}">
                                    {{ $registration->attendance_status === 'attended' ? __('Présent') : ($registration->attendance_status === 'absent' ? __('Absent') : __('Inscrit')) }}
                                </flux:badge>
                                @if ($registration->canUpdateAttendance())
                                    <flux:button type="button" size="xs" variant="outline" wire:click="markAttendance('{{ $registration->getKey() }}', 'attended')">{{ __('Présent') }}</flux:button>
                                    <flux:button type="button" size="xs" variant="ghost" wire:click="markAttendance('{{ $registration->getKey() }}', 'absent')">{{ __('Absent') }}</flux:button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl bg-[#f8fbf9] px-4 py-5 text-sm text-[#71877f] dark:bg-[#09120f] dark:text-[#8aa39c]">{{ __('Aucune réservation pour cet événement.') }}</p>
                    @endforelse
                    @if ($eventRegistrations?->hasPages())
                        <flux:pagination :paginator="$eventRegistrations" />
                    @endif
                </section>

                @if ($selectedEvent->formation)
                    <section class="space-y-3 border-t border-[#e3eee9] pt-5 dark:border-[#1a332c]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="font-semibold">{{ __('Inscrits à la formation') }}</h3>
                                <p class="text-sm text-[#587068] dark:text-[#a6b9b1]">{{ $selectedEvent->formation->title }}</p>
                            </div>
                            @if ($formationRegistrations)
                                <flux:badge color="violet">{{ trans_choice(':count inscription|:count inscriptions', $formationRegistrations->total(), ['count' => $formationRegistrations->total()]) }}</flux:badge>
                            @endif
                        </div>
                        @forelse ($formationRegistrations ?? [] as $registration)
                            @php
                                $formationStatusLabel = match ($registration->status) {
                                    \App\Models\FormationRegistration::STATUS_APPROVED => __('Approuvée'),
                                    \App\Models\FormationRegistration::STATUS_WAITLISTED => __('Liste d’attente'),
                                    \App\Models\FormationRegistration::STATUS_REJECTED => __('Refusée'),
                                    \App\Models\FormationRegistration::STATUS_CANCELLED => __('Annulée'),
                                    default => __('En attente'),
                                };
                            @endphp
                            <div wire:key="formation-registrant-{{ $registration->getKey() }}" class="flex flex-col justify-between gap-3 rounded-xl border border-[#e3eee9] bg-[#f8fbf9] p-3 dark:border-[#1a332c] dark:bg-[#09120f] sm:flex-row sm:items-center">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-user-avatar :user="$registration->user" size="size-9" />
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ $registration->user?->name ?? __('Apprenant sans nom') }}</p>
                                        <p class="truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $registration->user?->email }}</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:badge size="sm" color="{{ $registration->status === \App\Models\FormationRegistration::STATUS_APPROVED ? 'emerald' : ($registration->status === \App\Models\FormationRegistration::STATUS_REJECTED || $registration->status === \App\Models\FormationRegistration::STATUS_CANCELLED ? 'rose' : 'amber') }}">{{ $formationStatusLabel }}</flux:badge>
                                    <flux:badge size="sm" color="{{ $registration->payment_status === \App\Models\FormationRegistration::PAYMENT_PAID || $registration->payment_status === \App\Models\FormationRegistration::PAYMENT_FREE ? 'sky' : 'zinc' }}">
                                        {{ $registration->payment_status === \App\Models\FormationRegistration::PAYMENT_PAID ? __('Payé') : ($registration->payment_status === \App\Models\FormationRegistration::PAYMENT_FREE ? __('Gratuit') : __('Paiement en attente')) }}
                                    </flux:badge>
                                </div>
                            </div>
                        @empty
                            <p class="rounded-xl bg-[#f8fbf9] px-4 py-5 text-sm text-[#71877f] dark:bg-[#09120f] dark:text-[#8aa39c]">{{ __('Aucune inscription à cette formation.') }}</p>
                        @endforelse
                        @if ($formationRegistrations?->hasPages())
                            <flux:pagination :paginator="$formationRegistrations" />
                        @endif
                    </section>
                @endif
            </div>
        @endif
    </flux:modal>

    {{-- Modale personnalisation calendrier formateur --}}
    <flux:modal wire:model="showPreferencesModal" variant="floating" class="w-full max-w-xl">
        <form wire:submit="savePreferences" novalidate class="space-y-4">
            <flux:heading size="lg">{{ __('Personnaliser mon calendrier formateur') }}</flux:heading>
            @if ($errors->hasAny(['defaultView', 'weekStartsOn', 'dayStartHour', 'dayEndHour', 'accentColor', 'defaultMeetingUrl']))
                <flux:callout variant="danger" icon="x-circle" :heading="__('Vérifiez les paramètres du calendrier')">
                    <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                </flux:callout>
            @endif
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <x-listbox-select
                    wire:model="defaultView"
                    :label="__('Vue par défaut')"
                    :options="[
                        'day' => __('Jour'),
                        'fourDay' => __('4 jours'),
                        'week' => __('Semaine'),
                        'month' => __('Mois'),
                        'year' => __('Année'),
                        'planning' => __('Planning'),
                    ]"
                />
                <x-listbox-select
                    wire:model="weekStartsOn"
                    :label="__('Premier jour de la semaine')"
                    :options="[
                        '1' => __('Lundi'),
                        '0' => __('Dimanche'),
                    ]"
                />
                <flux:field>
                    <flux:label>{{ __('Heure de début (grille semaine)') }}</flux:label>
                    <flux:input wire:model="dayStartHour" type="number" min="6" max="12" />
                    <flux:error name="dayStartHour" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Heure de fin (grille semaine)') }}</flux:label>
                    <flux:input wire:model="dayEndHour" type="number" min="12" max="23" />
                    <flux:error name="dayEndHour" />
                </flux:field>
            </div>
            <x-listbox-select
                wire:model="accentColor"
                :label="__('Couleur d’accent du calendrier')"
                :options="[
                    'emerald' => __('Émeraude GauDev'),
                    'sky' => __('Bleu ciel'),
                    'amber' => __('Ambre'),
                    'violet' => __('Violet'),
                ]"
            />
            <flux:field>
                <flux:label>{{ __('Lien visio par défaut') }}</flux:label>
                <flux:input wire:model="defaultMeetingUrl" type="url" placeholder="https://meet.google.com/..." />
                <flux:error name="defaultMeetingUrl" />
            </flux:field>
            <flux:checkbox wire:model="showFormationMilestones" :label="__('Afficher automatiquement les dates de mes formations sur l’agenda')" />
            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showPreferencesModal', false)">{{ __('Fermer') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Enregistrer les préférences') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</flux:main>
