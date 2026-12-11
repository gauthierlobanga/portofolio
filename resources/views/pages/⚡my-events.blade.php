<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Formation;
use App\Models\User;
use App\Services\CalendarEventPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Mes événements')] #[Layout('layouts::app.sidebar')] class extends Component
{
    #[Url(as: 'statut', except: 'upcoming')]
    public string $filter = 'upcoming';

    #[Url(as: 'vue', except: 'calendar')]
    public string $displayMode = 'calendar';

    public function rendering(View $view): void
    {
        $view->title(__('Mes événements'));
    }

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['upcoming', 'past', 'all'], true)) {
            $this->filter = $filter;
        }
    }

    public function setDisplayMode(string $mode): void
    {
        if (in_array($mode, ['calendar', 'list', 'discover'], true)) {
            $this->displayMode = $mode;
        }
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        if (! in_array($this->filter, ['upcoming', 'past', 'all'], true)) {
            $this->filter = 'upcoming';
        }

        if (! in_array($this->displayMode, ['calendar', 'list', 'discover'], true)) {
            $this->displayMode = 'calendar';
        }

        $eventRegistrationsQuery = AnnouncementRegistration::query()
            ->whereBelongsTo($user, 'user')
            ->with('announcement.formation')
            ->whereHas('announcement', fn (Builder $query): Builder => $query->whereNotNull('event_type'));

        $eventCounts = [
            'upcoming' => (clone $eventRegistrationsQuery)
                ->whereHas('announcement', fn (Builder $query): Builder => $this->constrainUpcomingEvents($query))
                ->count(),
            'past' => (clone $eventRegistrationsQuery)
                ->whereHas('announcement', fn (Builder $query): Builder => $this->constrainPastEvents($query))
                ->count(),
            'all' => (clone $eventRegistrationsQuery)->count(),
        ];

        $filteredRegistrationsQuery = clone $eventRegistrationsQuery;
        if ($this->filter === 'upcoming') {
            $filteredRegistrationsQuery->whereHas('announcement', fn (Builder $query): Builder => $this->constrainUpcomingEvents($query));
        } elseif ($this->filter === 'past') {
            $filteredRegistrationsQuery->whereHas('announcement', fn (Builder $query): Builder => $this->constrainPastEvents($query));
        }

        $registrations = $filteredRegistrationsQuery->latest('created_at')->get();
        $allRegistrations = $eventRegistrationsQuery->get();

        $registeredAnnouncementIds = $allRegistrations->pluck('announcement_id')->filter()->values()->all();

        $upcomingOpenEvents = Announcement::query()
            ->where('is_active', true)
            ->where(function (Builder $audience) use ($user): void {
                $audience->where('target_audience', 'all');

                if ($user->canAccessTrainerDashboard()) {
                    $audience->orWhere('target_audience', 'vendors');
                }

                if ($user->hasActiveFormationRegistration()) {
                    $audience->orWhere('target_audience', 'buyers');
                }
            })
            ->whereNotNull('event_type')
            ->whereNotNull('event_starts_at')
            ->where('event_starts_at', '>=', now())
            ->where(fn (Builder $query): Builder => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query): Builder => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn (Builder $query): Builder => $query->whereNull('competition_registration_deadline')->orWhere('competition_registration_deadline', '>=', now()))
            ->where(fn (Builder $query): Builder => $query->whereNull('competition_submission_deadline')->orWhere('competition_submission_deadline', '>=', now()))
            ->when($registeredAnnouncementIds !== [], fn (Builder $query): Builder => $query->whereNotIn('id', $registeredAnnouncementIds))
            ->with('formation:id,title')
            ->orderBy('event_starts_at')
            ->limit(12)
            ->get();

        $enrolledFormations = Formation::query()
            ->whereHas('registrations', fn (Builder $q): Builder => $q->where('user_id', $user->getKey())->withActiveAccess())
            ->whereNotNull('start_date')
            ->get(['id', 'title', 'slug', 'subtitle', 'delivery_mode', 'location', 'start_date', 'end_date']);

        $presenter = app(CalendarEventPresenter::class);
        $calendarEvents = $allRegistrations
            ->filter(fn (AnnouncementRegistration $reg): bool => $reg->announcement !== null && $reg->announcement->event_starts_at !== null)
            ->map(fn (AnnouncementRegistration $reg): array => $presenter->fromAnnouncement($reg->announcement, $reg))
            ->concat($upcomingOpenEvents->map(fn (Announcement $ann): array => $presenter->fromAnnouncement($ann)))
            ->concat($enrolledFormations->map(fn (Formation $f): ?array => $presenter->fromFormationMilestone($f))->filter())
            ->unique('id')
            ->sortBy('dateIso')
            ->values()
            ->all();

        return [
            'registrations' => $registrations,
            'upcomingOpenEvents' => $upcomingOpenEvents,
            'eventCounts' => $eventCounts,
            'calendarEvents' => $calendarEvents,
        ];
    }

    private function constrainUpcomingEvents(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $query) use ($now): void {
            $query->where('event_starts_at', '>=', $now)
                ->orWhere('event_ends_at', '>=', $now);
        });
    }

    private function constrainPastEvents(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $query) use ($now): void {
            $query->where('event_ends_at', '<', $now)
                ->orWhere(function (Builder $query) use ($now): void {
                    $query->whereNull('event_ends_at')
                        ->where('event_starts_at', '<', $now);
                });
        });
    }
};
?>

<flux:main data-no-global-animations class="events-page-main min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-4 py-5 text-[#0b1a16] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 sm:py-7 xl:px-8 xl:py-10">
    <main class="mx-auto w-full min-w-0 max-w-[90rem] space-y-5 sm:space-y-7">
        <nav class="flex min-w-0 flex-wrap items-center gap-2 text-sm text-[#71877f] dark:text-[#8aa39c]" aria-label="{{ __('Fil d’Ariane') }}">
            <a href="{{ route('dashboard') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Tableau de bord') }}</a>
            <flux:icon.chevron-right class="size-4" />
            <span aria-current="page">{{ __('Mes événements & Agenda') }}</span>
        </nav>

        <header class="flex min-w-0 flex-col justify-between gap-4 2xl:flex-row 2xl:items-end 2xl:gap-6">
            <div class="min-w-0">
                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-300">{{ __('Mentorat · ateliers · sessions live') }}</p>
                <h1 class="break-words text-2xl font-semibold tracking-tight sm:text-3xl lg:text-4xl">{{ __('Mes événements & Calendrier') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Visualisez votre planning façon Google Agenda, exportez vos séances au format .ics et suivez vos inscriptions.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl border border-[#cfe3dc] bg-white p-1 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    @foreach ([
                        'calendar' => ['label' => __('Calendrier'), 'icon' => 'calendar-days'],
                        'list' => ['label' => __('Mes inscriptions'), 'icon' => 'ticket'],
                        'discover' => ['label' => __('À découvrir'), 'icon' => 'sparkles'],
                    ] as $modeKey => $modeMeta)
                        <button type="button" wire:click="setDisplayMode('{{ $modeKey }}')"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $displayMode === $modeKey ? 'bg-emerald-700 text-white dark:bg-emerald-500 dark:text-[#050d0b]' : 'text-[#587068] hover:text-[#0b1a16] dark:text-[#a6b9b1] dark:hover:text-white' }}">
                            <flux:icon :name="$modeMeta['icon']" class="size-3.5" />
                            <span>{{ $modeMeta['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </header>

        <section class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4" aria-label="{{ __('Résumé de mes événements') }}">
            @foreach ([['upcoming', __('À venir'), 'calendar-days'], ['past', __('Terminés'), 'check-circle'], ['all', __('Toutes mes inscriptions'), 'ticket']] as [$key, $label, $icon])
                <button type="button" wire:click="setFilter('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}" class="flex min-h-20 min-w-0 items-center justify-between gap-4 rounded-2xl border p-4 text-left transition-colors {{ $filter === $key ? 'border-emerald-600 bg-emerald-50 dark:border-emerald-500 dark:bg-emerald-950/30' : 'border-[#cfe3dc] bg-white hover:border-emerald-400 dark:border-[#1a332c] dark:bg-[#0c1815] dark:hover:border-emerald-700' }}">
                    <span class="min-w-0">
                        <span class="block text-sm font-medium leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $label }}</span>
                        <span class="mt-1 block text-2xl font-semibold tabular-nums">{{ $eventCounts[$key] }}</span>
                    </span>
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300"><flux:icon :name="$icon" class="size-5" /></span>
                </button>
            @endforeach
        </section>

        @if ($displayMode === 'calendar')
            <x-google-calendar-board :events="$calendarEvents" />
        @elseif ($displayMode === 'discover')
            <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="{{ __('Événements ouverts') }}">
                @forelse ($upcomingOpenEvents as $openEvent)
                    <article wire:key="open-event-{{ $openEvent->getKey() }}" class="flex flex-col justify-between gap-4 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                    {{ \App\Models\Announcement::eventTypes()[$openEvent->event_type] ?? __('Événement') }}
                                </span>
                                @if ($openEvent->formation)
                                    <span class="text-xs text-[#71877f] dark:text-[#8aa39c]">{{ $openEvent->formation->title }}</span>
                                @endif
                            </div>
                            <h2 class="mt-3 text-lg font-semibold">{{ $openEvent->title }}</h2>
                            <p class="mt-2 line-clamp-3 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ $openEvent->message }}</p>
                            <p class="mt-3 flex items-center gap-1.5 text-xs font-medium text-[#30443d] dark:text-[#b8c9c2]">
                                <flux:icon.calendar-days class="size-4 text-emerald-600" />
                                {{ $openEvent->event_starts_at?->translatedFormat('d M Y · H:i') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 border-t border-[#e3eee9] pt-3 dark:border-[#1a332c]">
                            <a href="{{ route('announcements.registration.start', $openEvent) }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 text-xs font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#050d0b]">
                                {{ __('S’inscrire') }} <flux:icon.arrow-right class="size-3.5" />
                            </a>
                            @unless ($openEvent->isPaidEvent())
                                <a href="{{ route('events.ics', $openEvent) }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-[#cfe3dc] px-3 text-xs font-semibold hover:border-emerald-500 dark:border-[#1a332c]">
                                    {{ __('.ics') }}
                                </a>
                            @endunless
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-[#cfe3dc] p-10 text-center text-sm text-[#587068] dark:border-[#1a332c] dark:text-[#8aa39c]">
                        {{ __('Aucun nouvel événement ouvert aux inscriptions pour le moment.') }}
                    </div>
                @endforelse
            </section>
        @else
            <section class="space-y-4" aria-label="{{ __('Liste de mes événements') }}">
                @forelse ($registrations as $registration)
                    @php
                        $announcement = $registration->announcement;
                        $hasConfirmedAccess = in_array($registration->payment_status, [\App\Models\AnnouncementRegistration::PAYMENT_FREE, \App\Models\AnnouncementRegistration::PAYMENT_PAID], true);
                        $eventAccessExpired = $announcement->eventAccessIsExpired();
                        $eventAccessUrl = $hasConfirmedAccess && ! $eventAccessExpired
                            ? app(\App\Services\AnnouncementEventAccessLink::class)->make($announcement, $registration)
                            : null;
                        $paymentBadge = match ($registration->payment_status) {
                            \App\Models\AnnouncementRegistration::PAYMENT_FREE => [__('Inscription confirmée'), 'border-emerald-700/20 bg-emerald-100 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-200'],
                            \App\Models\AnnouncementRegistration::PAYMENT_PAID => [__('Paiement confirmé'), 'border-emerald-700/20 bg-emerald-100 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-200'],
                            default => [__('Paiement à confirmer'), 'border-amber-500/30 bg-amber-50 text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/40 dark:text-amber-200'],
                        };
                        $attendanceBadge = match ($registration->attendance_status) {
                            \App\Models\AnnouncementRegistration::ATTENDANCE_ATTENDED => [__('Présent'), 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200'],
                            \App\Models\AnnouncementRegistration::ATTENDANCE_ABSENT => [__('Absent'), 'bg-rose-100 text-rose-900 dark:bg-rose-950/60 dark:text-rose-200'],
                            default => [$announcement->event_starts_at?->isPast() ? __('Présence à confirmer') : __('Inscrit'), 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200'],
                        };
                        $eventTypeLabel = \App\Models\Announcement::eventTypes()[$announcement->event_type] ?? __('Événement');
                        $eventFormatLabel = \App\Models\Announcement::eventFormats()[$announcement->event_format] ?? __('À confirmer');
                    @endphp

                    <article wire:key="announcement-registration-{{ $registration->getKey() }}" class="min-w-0 overflow-hidden rounded-2xl border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <div class="border-b border-[#e3eee9] p-4 dark:border-[#1a332c] sm:p-5 lg:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex max-w-full rounded-full border border-emerald-700/20 bg-emerald-50 px-3 py-1 text-xs font-semibold leading-5 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-200">{{ $eventTypeLabel }}</span>
                                    <span class="inline-flex max-w-full rounded-full border px-3 py-1 text-xs font-semibold leading-5 {{ $paymentBadge[1] }}">{{ $paymentBadge[0] }}</span>
                                    <span class="inline-flex max-w-full rounded-full px-3 py-1 text-xs font-semibold leading-5 {{ $attendanceBadge[1] }}">{{ $attendanceBadge[0] }}</span>
                                </div>
                                @if ($hasConfirmedAccess && $announcement->event_starts_at && ! $eventAccessExpired)
                                    <a href="{{ route('events.ics', $announcement) }}" class="inline-flex items-center gap-1 rounded-lg border border-[#cfe3dc] px-2.5 py-1 text-xs font-semibold hover:border-emerald-500 dark:border-[#1a332c]">
                                        <flux:icon.arrow-down-tray class="size-3.5" /> {{ __('Agenda .ics') }}
                                    </a>
                                @elseif ($announcement->isPaidEvent())
                                    <span class="text-xs font-medium text-amber-800 dark:text-amber-300">{{ __('Agenda après confirmation du paiement') }}</span>
                                @endif
                            </div>
                            @if ($eventAccessExpired)
                                <flux:callout class="mt-4 w-full" variant="warning" icon="clock" :heading="__('Accès à l’événement expiré')">
                                    <flux:callout.text>
                                        {{ ! $announcement->is_active
                                            ? __('L’organisateur a clôturé cet événement. Les liens de session et les accès participants sont désactivés.')
                                            : __('La période ou l’échéance est passée. Les liens de session et les accès participants ont expiré.') }}
                                    </flux:callout.text>
                                </flux:callout>
                            @endif
                            <div class="mt-4 grid min-w-0 gap-4 2xl:grid-cols-[minmax(0,1fr)_auto] 2xl:items-start">
                                <div class="min-w-0">
                                    <h2 class="break-words text-lg font-semibold tracking-tight sm:text-xl lg:text-2xl">{{ $announcement->localized('title') }}</h2>
                                    @if (filled($announcement->localized('message')))
                                        <p class="mt-2 max-w-3xl whitespace-pre-line break-words text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $announcement->localized('message') }}</p>
                                    @endif
                                </div>
                                @if ($eventAccessUrl)
                                    <a href="{{ $eventAccessUrl }}" class="inline-flex min-h-11 w-full min-w-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-center text-sm font-semibold text-white hover:bg-emerald-800 2xl:w-fit 2xl:max-w-64 dark:bg-emerald-500 dark:text-[#06100d] dark:hover:bg-emerald-400">
                                        {{ __('Accéder à l’événement') }} <flux:icon.arrow-up-right class="size-4" />
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="grid min-w-0 grid-cols-1 gap-x-6 gap-y-4 p-4 sm:grid-cols-2 sm:p-5 lg:p-6 xl:grid-cols-4">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Date') }}</p>
                                <p class="mt-1 break-words font-semibold">{{ $announcement->event_starts_at?->translatedFormat('l j F Y') ?? __('Date à confirmer') }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Horaire') }}</p>
                                <p class="mt-1 break-words font-semibold">
                                    @if ($announcement->event_starts_at)
                                        {{ $announcement->event_starts_at->format('H:i') }}@if ($announcement->event_ends_at) – {{ $announcement->event_ends_at->format('H:i') }}@endif
                                    @else
                                        {{ __('À confirmer') }}
                                    @endif
                                </p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Format') }}</p>
                                <p class="mt-1 break-words font-semibold">{{ $eventFormatLabel }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-[#71877f] dark:text-[#8aa39c]">{{ __('Participation') }}</p>
                                <p class="mt-1 break-words font-semibold">{{ $registration->amount > 0 ? \Illuminate\Support\Number::currency((float) $registration->amount, in: $registration->currency, locale: app()->getLocale()) : __('Gratuite') }}</p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#cfe3dc] bg-white/70 px-4 py-10 text-center sm:px-5 sm:py-14 dark:border-[#1a332c] dark:bg-[#0c1815]/70">
                        <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.calendar-days class="size-6" /></span>
                        <h2 class="mt-4 text-lg font-semibold">{{ __('Aucun événement dans cette liste') }}</h2>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Vos inscriptions aux mentorats, ateliers et sessions spéciales apparaîtront ici.') }}</p>
                    </div>
                @endforelse
            </section>
        @endif
    </main>
</flux:main>
