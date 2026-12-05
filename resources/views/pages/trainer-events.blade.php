<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Formation;
use App\Models\User;
use App\Services\CalendarEventPresenter;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Calendrier & événements formateur')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public bool $showEventModal = false;

    public bool $showPreferencesModal = false;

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
            'defaultView' => ['required', 'in:month,week,agenda'],
            'weekStartsOn' => ['required', 'integer', 'in:0,1'],
            'dayStartHour' => ['required', 'integer', 'min:6', 'max:12'],
            'dayEndHour' => ['required', 'integer', 'gt:dayStartHour', 'max:23'],
            'accentColor' => ['required', 'in:emerald,sky,amber,violet'],
            'showFormationMilestones' => ['boolean'],
            'defaultMeetingUrl' => ['nullable', 'url:http,https', 'max:255'],
        ]);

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

    public function createEvent(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessTrainerDashboard(), 403);

        $validated = $this->validate([
            'eventTitle' => ['required', 'string', 'max:180'],
            'eventMessage' => ['required', 'string', 'max:1000'],
            'eventType' => ['required', 'in:mentorat,atelier,visioconference,presentation,formation_speciale'],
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

        Announcement::query()->create([
            'target_audience' => 'buyers',
            'type' => 'feature',
            'event_type' => $validated['eventType'],
            'event_format' => $validated['eventFormat'],
            'formation_id' => $validated['eventFormationId'] ?: null,
            'event_location' => filled($validated['eventLocation']) ? trim($validated['eventLocation']) : ($this->defaultMeetingUrl ?: null),
            'event_starts_at' => $validated['eventStartsAt'],
            'event_ends_at' => $validated['eventEndsAt'] ?: null,
            'title' => trim($validated['eventTitle']),
            'message' => trim($validated['eventMessage']),
            'is_active' => true,
        ]);

        $this->reset('eventTitle', 'eventMessage', 'eventFormationId', 'eventStartsAt', 'eventEndsAt');
        $this->showEventModal = false;

        Flux::toast(
            heading: __('Événement publié'),
            text: __('L’événement est désormais visible sur votre calendrier et celui des apprenants.'),
            variant: 'success',
        );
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
                    $query->whereIn('formation_id', $formationIds);
                }
            })
            ->findOrFail($registrationId);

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

        $events = Announcement::query()
            ->whereNotNull('event_type')
            ->whereNotNull('event_starts_at')
            ->when(! $isAdmin, fn (Builder $q): Builder => $q->where(fn (Builder $sub): Builder => $sub->whereIn('formation_id', $formationIds)->orWhereNull('formation_id')))
            ->with(['formation:id,title', 'registrations' => fn ($r) => $r->latest()->limit(15)])
            ->orderBy('event_starts_at')
            ->get();

        $presenter = app(CalendarEventPresenter::class);
        $calendarSettings = $user->resolvedCalendarSettings();

        $calendarEvents = $events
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
            ->whereIn('announcement_id', $events->pluck('id'))
            ->with(['announcement:id,title,event_starts_at', 'user.media'])
            ->latest()
            ->limit(10)
            ->get();

        return [
            'formations' => $formations,
            'events' => $events,
            'calendarEvents' => $calendarEvents,
            'calendarSettings' => $calendarSettings,
            'recentRegistrations' => $recentRegistrations,
        ];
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
            <div class="flex flex-wrap gap-2">
                <flux:button type="button" variant="outline" icon="adjustments-horizontal" wire:click="$set('showPreferencesModal', true)">
                    {{ __('Personnaliser l’agenda') }}
                </flux:button>
                <flux:button type="button" variant="primary" icon="plus" wire:click="$set('showEventModal', true)">
                    {{ __('Nouvel événement') }}
                </flux:button>
            </div>
        </header>

        <x-google-calendar-board :events="$calendarEvents" :calendar-settings="$calendarSettings" />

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
                            <flux:button size="xs" variant="outline" wire:click="markAttendance('{{ $reg->getKey() }}', 'attended')">{{ __('Présent') }}</flux:button>
                            <flux:button size="xs" variant="ghost" wire:click="markAttendance('{{ $reg->getKey() }}', 'absent')">{{ __('Absent') }}</flux:button>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucune inscription récente aux événements.') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Modale création événement --}}
    <flux:modal wire:model="showEventModal" variant="floating" class="w-full max-w-2xl">
        <form wire:submit="createEvent" class="space-y-4">
            <flux:heading size="lg">{{ __('Planifier un nouvel événement') }}</flux:heading>
            <flux:input wire:model="eventTitle" :label="__('Titre')" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>{{ __('Catégorie') }}</flux:label>
                    <select wire:model="eventType" class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                        @foreach (\App\Models\Announcement::eventTypes() as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Format') }}</flux:label>
                    <select wire:model="eventFormat" class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                        @foreach (\App\Models\Announcement::eventFormats() as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </flux:field>
            </div>
            <flux:field>
                <flux:label>{{ __('Formation associée (optionnel)') }}</flux:label>
                <select wire:model="eventFormationId" class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <option value="">{{ __('Ouvert à toute la communauté') }}</option>
                    @foreach ($formations as $f)
                        <option value="{{ $f->getKey() }}">{{ $f->title }}</option>
                    @endforeach
                </select>
            </flux:field>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="eventStartsAt" type="datetime-local" :label="__('Début')" required />
                <flux:input wire:model="eventEndsAt" type="datetime-local" :label="__('Fin')" />
            </div>
            <flux:input wire:model="eventLocation" :label="__('Lieu ou lien visio')" placeholder="https://meet..." />
            <flux:textarea wire:model="eventMessage" rows="3" :label="__('Description')" required />
            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showEventModal', false)">{{ __('Annuler') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Publier l’événement') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modale personnalisation calendrier formateur --}}
    <flux:modal wire:model="showPreferencesModal" variant="floating" class="w-full max-w-xl">
        <form wire:submit="savePreferences" class="space-y-4">
            <flux:heading size="lg">{{ __('Personnaliser mon calendrier formateur') }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>{{ __('Vue par défaut') }}</flux:label>
                    <select wire:model="defaultView" class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                        <option value="month">{{ __('Mois') }}</option>
                        <option value="week">{{ __('Semaine') }}</option>
                        <option value="agenda">{{ __('Agenda') }}</option>
                    </select>
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Premier jour de la semaine') }}</flux:label>
                    <select wire:model="weekStartsOn" class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                        <option value="1">{{ __('Lundi') }}</option>
                        <option value="0">{{ __('Dimanche') }}</option>
                    </select>
                </flux:field>
                <flux:input wire:model="dayStartHour" type="number" min="6" max="12" :label="__('Heure de début (grille semaine)')" />
                <flux:input wire:model="dayEndHour" type="number" min="12" max="23" :label="__('Heure de fin (grille semaine)')" />
            </div>
            <flux:field>
                <flux:label>{{ __('Couleur d’accent du calendrier') }}</flux:label>
                <select wire:model="accentColor" class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <option value="emerald">{{ __('Émeraude GauDev') }}</option>
                    <option value="sky">{{ __('Bleu ciel') }}</option>
                    <option value="amber">{{ __('Ambre') }}</option>
                    <option value="violet">{{ __('Violet') }}</option>
                </select>
            </flux:field>
            <flux:input wire:model="defaultMeetingUrl" type="url" :label="__('Lien visio par défaut')" placeholder="https://meet.google.com/..." />
            <flux:checkbox wire:model="showFormationMilestones" :label="__('Afficher automatiquement les dates de mes formations sur l’agenda')" />
            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showPreferencesModal', false)">{{ __('Fermer') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Enregistrer les préférences') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</flux:main>
