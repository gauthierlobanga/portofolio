<?php

use App\Models\AnnouncementRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Mes événements')] #[Layout('layouts::app.sidebar')] class extends Component
{
    use WithPagination;

    #[Url(as: 'statut', except: 'upcoming')]
    public string $filter = 'upcoming';

    public function rendering(View $view): void
    {
        $view->title(__('Mes événements'));
    }

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['upcoming', 'past', 'all'], true)) {
            $this->filter = $filter;
            $this->resetPage();
        }
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if (! in_array($this->filter, ['upcoming', 'past', 'all'], true)) {
            $this->filter = 'upcoming';
        }

        $eventRegistrations = AnnouncementRegistration::query()
            ->whereBelongsTo($user, 'user')
            ->with('announcement')
            ->whereHas('announcement', fn (Builder $query): Builder => $query->whereNotNull('event_type'));

        $eventCounts = [
            'upcoming' => (clone $eventRegistrations)
                ->whereHas('announcement', fn (Builder $query): Builder => $this->constrainUpcomingEvents($query))
                ->count(),
            'past' => (clone $eventRegistrations)
                ->whereHas('announcement', fn (Builder $query): Builder => $this->constrainPastEvents($query))
                ->count(),
            'all' => (clone $eventRegistrations)->count(),
        ];

        $registrations = clone $eventRegistrations;

        if ($this->filter === 'upcoming') {
            $registrations->whereHas('announcement', fn (Builder $query): Builder => $this->constrainUpcomingEvents($query));
        } elseif ($this->filter === 'past') {
            $registrations->whereHas('announcement', fn (Builder $query): Builder => $this->constrainPastEvents($query));
        }

        return [
            'registrations' => $registrations->latest('created_at')->paginate(9),
            'eventCounts' => $eventCounts,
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
            <span aria-current="page">{{ __('Mes événements') }}</span>
        </nav>

        <header class="flex min-w-0 flex-col justify-between gap-4 2xl:flex-row 2xl:items-end 2xl:gap-6">
            <div class="min-w-0">
                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-300">{{ __('Mentorat · ateliers · sessions live') }}</p>
                <h1 class="break-words text-2xl font-semibold tracking-tight sm:text-3xl lg:text-4xl">{{ __('Mes événements') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Retrouvez vos inscriptions, les informations d’accès et le statut de votre participation.') }}</p>
            </div>
            <a href="{{ route('community') }}" wire:navigate class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl border border-[#cfe3dc] bg-white px-4 text-center text-sm font-semibold text-emerald-900 hover:border-emerald-500 sm:w-fit dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-emerald-200">
                {{ __('Découvrir la communauté') }} <flux:icon.arrow-up-right class="size-4" />
            </a>
        </header>

        <section class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 2xl:grid-cols-3 2xl:gap-5" aria-label="{{ __('Résumé de mes événements') }}">
            @foreach ([['upcoming', __('À venir'), 'calendar-days'], ['past', __('Terminés'), 'check-circle'], ['all', __('Toutes mes inscriptions'), 'ticket']] as [$key, $label, $icon])
                <button type="button" wire:click="setFilter('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}" class="flex min-h-24 min-w-0 items-center justify-between gap-4 rounded-2xl border p-4 text-left transition-colors sm:p-5 {{ $filter === $key ? 'border-emerald-600 bg-emerald-50 dark:border-emerald-500 dark:bg-emerald-950/30' : 'border-[#cfe3dc] bg-white hover:border-emerald-400 dark:border-[#1a332c] dark:bg-[#0c1815] dark:hover:border-emerald-700' }}">
                    <span class="min-w-0">
                        <span class="block text-sm font-medium leading-5 text-[#587068] dark:text-[#a6b9b1]">{{ $label }}</span>
                        <span class="mt-1 block text-2xl font-semibold tabular-nums">{{ $eventCounts[$key] }}</span>
                    </span>
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300"><flux:icon :name="$icon" class="size-5" /></span>
                </button>
            @endforeach
        </section>

        <section class="space-y-4" aria-label="{{ __('Liste de mes événements') }}">
            @forelse ($registrations as $registration)
                @php
                    $announcement = $registration->announcement;
                    $hasConfirmedAccess = in_array($registration->payment_status, [AnnouncementRegistration::PAYMENT_FREE, AnnouncementRegistration::PAYMENT_PAID], true);
                    $paymentBadge = match ($registration->payment_status) {
                        AnnouncementRegistration::PAYMENT_FREE => [__('Inscription confirmée'), 'border-emerald-700/20 bg-emerald-100 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-200'],
                        AnnouncementRegistration::PAYMENT_PAID => [__('Paiement confirmé'), 'border-emerald-700/20 bg-emerald-100 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-200'],
                        default => [__('Paiement à confirmer'), 'border-amber-500/30 bg-amber-50 text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/40 dark:text-amber-200'],
                    };
                    $attendanceBadge = match ($registration->attendance_status) {
                        AnnouncementRegistration::ATTENDANCE_ATTENDED => [__('Présent'), 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200'],
                        AnnouncementRegistration::ATTENDANCE_ABSENT => [__('Absent'), 'bg-rose-100 text-rose-900 dark:bg-rose-950/60 dark:text-rose-200'],
                        default => [$announcement->event_starts_at?->isPast() ? __('Présence à confirmer') : __('Inscrit'), 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200'],
                    };
                    $eventTypeLabel = match ($announcement->event_type) {
                        'mentorat' => __('Mentorat'),
                        'atelier' => __('Atelier pratique'),
                        'visioconference' => __('Formation en visioconférence'),
                        'presentation' => __('Présentation'),
                        'formation_speciale' => __('Formation spéciale'),
                        default => __('Événement'),
                    };
                    $eventFormatLabel = match ($announcement->event_format) {
                        'in_person' => __('En présentiel'),
                        'online' => __('En visioconférence'),
                        'hybrid' => __('Hybride'),
                        default => __('À confirmer'),
                    };
                @endphp

                <article wire:key="announcement-registration-{{ $registration->getKey() }}" class="min-w-0 overflow-hidden rounded-2xl border border-[#cfe3dc] bg-white dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <div class="border-b border-[#e3eee9] p-4 dark:border-[#1a332c] sm:p-5 lg:p-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex max-w-full rounded-full border border-emerald-700/20 bg-emerald-50 px-3 py-1 text-xs font-semibold leading-5 text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/40 dark:text-emerald-200">{{ $eventTypeLabel }}</span>
                            <span class="inline-flex max-w-full rounded-full border px-3 py-1 text-xs font-semibold leading-5 {{ $paymentBadge[1] }}">{{ $paymentBadge[0] }}</span>
                            <span class="inline-flex max-w-full rounded-full px-3 py-1 text-xs font-semibold leading-5 {{ $attendanceBadge[1] }}">{{ $attendanceBadge[0] }}</span>
                        </div>
                        <div class="mt-4 grid min-w-0 gap-4 2xl:grid-cols-[minmax(0,1fr)_auto] 2xl:items-start">
                            <div class="min-w-0">
                                <h2 class="break-words text-lg font-semibold tracking-tight sm:text-xl lg:text-2xl">{{ $announcement->title }}</h2>
                                @if (filled($announcement->message))
                                    <p class="mt-2 max-w-3xl whitespace-pre-line break-words text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $announcement->message }}</p>
                                @endif
                            </div>
                            @if ($hasConfirmedAccess && filled($announcement->action_url))
                            <a href="{{ $announcement->action_url }}" class="inline-flex min-h-11 w-full min-w-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-center text-sm font-semibold text-white hover:bg-emerald-800 2xl:w-fit 2xl:max-w-64 dark:bg-emerald-500 dark:text-[#06100d] dark:hover:bg-emerald-400">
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
                            <p class="mt-1 break-words font-semibold">{{ $registration->amount > 0 ? Number::currency((float) $registration->amount, in: $registration->currency, locale: app()->getLocale()) : __('Gratuite') }}</p>
                        </div>
                    </div>

                    @if ($hasConfirmedAccess && filled($announcement->event_location))
                        <div class="mx-4 mb-4 break-words rounded-xl border border-[#e3eee9] bg-[#f4faf8] px-4 py-3 text-sm [overflow-wrap:anywhere] dark:border-[#1a332c] dark:bg-[#08120f] sm:mx-5 sm:mb-5 lg:mx-6 lg:mb-6">
                            <span class="font-semibold">{{ __('Lieu / accès :') }}</span> {{ $announcement->event_location }}
                        </div>
                    @elseif (! $hasConfirmedAccess)
                        <p class="mx-4 mb-4 rounded-xl border border-amber-500/20 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-400/20 dark:bg-amber-950/30 dark:text-amber-100 sm:mx-5 sm:mb-5 lg:mx-6 lg:mb-6" role="status">{{ __('Les informations d’accès seront disponibles après confirmation de votre paiement.') }}</p>
                    @elseif (! filled($announcement->action_url))
                        <p class="mx-4 mb-4 text-sm text-[#71877f] dark:text-[#8aa39c] sm:mx-5 sm:mb-5 lg:mx-6 lg:mb-6">{{ __('Les informations pratiques vous seront communiquées par e-mail.') }}</p>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[#cfe3dc] bg-white/70 px-4 py-10 text-center sm:px-5 sm:py-14 dark:border-[#1a332c] dark:bg-[#0c1815]/70">
                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.calendar-days class="size-6" /></span>
                    <h2 class="mt-4 text-lg font-semibold">{{ __('Aucun événement dans cette liste') }}</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ __('Vos inscriptions aux mentorats, ateliers et sessions spéciales apparaîtront ici.') }}</p>
                    <a href="{{ route('community') }}" wire:navigate class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#cfe3dc] px-4 text-sm font-semibold text-emerald-900 hover:border-emerald-500 dark:border-[#1a332c] dark:text-emerald-200">{{ __('Explorer les événements') }} <flux:icon.arrow-right class="size-4" /></a>
                </div>
            @endforelse
        </section>

        @if ($registrations->hasPages())
            <div class="min-w-0 overflow-x-auto">{{ $registrations->links() }}</div>
        @endif
    </main>
</flux:main>
