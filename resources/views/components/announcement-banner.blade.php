@if ($announcement)
    @php
        $dismissKey = 'gaudev-announcement-toast-v2-'.$announcement->getKey();
        $eventLabel = \App\Models\Announcement::eventTypes()[$announcement->event_type] ?? 'Événement spécial';
        $eventFormat = \App\Models\Announcement::eventFormats()[$announcement->event_format] ?? null;
        $registrationIsConfirmed = $registration !== null
            && in_array($registration->payment_status, [
                \App\Models\AnnouncementRegistration::PAYMENT_FREE,
                \App\Models\AnnouncementRegistration::PAYMENT_PAID,
            ], true);
        $eventHasStarted = $announcement->event_starts_at?->isPast() ?? false;
        $eventAccessExpired = $announcement->eventAccessIsExpired();
        $eventAccessUrl = ! $eventAccessExpired
            ? app(\App\Services\AnnouncementEventAccessLink::class)->make($announcement, $registration)
            : null;
        $eventUrl = $announcement->isPaidEvent()
            ? ($registrationIsConfirmed
                ? $eventAccessUrl
                : ($announcement->acceptsRegistrations()
                    ? route('announcements.registration.start', ['announcement' => $announcement])
                    : null))
            : ($announcement->event_type !== null
                ? ($eventAccessUrl ?: ($announcement->formation
                    ? route('formations.show', ['formation' => $announcement->formation->slug])
                    : null))
                : ($announcement->action_url ?: ($announcement->formation
                    ? route('formations.show', ['formation' => $announcement->formation->slug])
                    : null)));
        $displayEventLocation = $announcement->localized('event_location');
        if (is_string($displayEventLocation) && filter_var($displayEventLocation, FILTER_VALIDATE_URL) !== false) {
            $displayEventLocation = $eventAccessUrl !== null ? __('Lien privé · via l’accès sécurisé') : null;
        }
        $eventStartsAt = $announcement->event_starts_at;
        $eventEndsAt = $announcement->event_ends_at;
        $isEventAnnouncement = $announcement->event_type !== null || $eventStartsAt !== null;
        $eventTrackingEndsAt = $announcement->eventAccessExpiresAt();
        $countdownCopy = [
            'starts' => __('Débute dans'),
            'ends' => __('Se termine dans'),
            'ongoing' => __('Événement en cours'),
            'unavailable' => __('Date à confirmer'),
        ];
    @endphp

    <section
        aria-label="{{ $isEventAnnouncement ? __('Suivi de l’événement') : __('Annonce GauDev') }}"
        data-banner-key="{{ $dismissKey }}"
        x-cloak
        x-data="announcementBanner(@js($dismissKey), @js($eventStartsAt?->toIso8601String()), @js($eventTrackingEndsAt?->toIso8601String()), @js($countdownCopy))"
        x-show="visible"
        x-bind:class="{ 'announcement-banner--ongoing': state === 'ongoing', 'announcement-banner--expired': state === 'expired', 'announcement-banner--unavailable': state === 'unavailable' }"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-3 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-3 opacity-0"
        @keydown.escape.window="dismiss()"
        @class([
            'announcement-banner relative z-20 isolate overflow-hidden rounded-b-2xl border',
            'announcement-banner--paid' => $announcement->requires_paid_registration,
        ])
    >
        <div aria-hidden="true" class="pointer-events-none absolute -right-20 -top-28 size-64 rounded-full border border-emerald-500/10 dark:border-emerald-300/10"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-8 -top-16 size-44 rounded-full border border-emerald-500/10 dark:border-emerald-300/10"></div>

        <div x-show="! expanded" class="relative flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-600 text-white dark:bg-emerald-400 dark:text-emerald-950">
                <flux:icon.megaphone class="size-5" aria-hidden="true" />
            </span>
            <div class="min-w-0 flex-1 sm:flex sm:items-center sm:gap-3">
                <p class="shrink-0 text-[0.6875rem] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300" x-text="state === 'upcoming' ? @js($isEventAnnouncement ? $eventLabel : __('Annonce')) : (state === 'ongoing' ? @js(__('En direct')) : (state === 'expired' ? @js(__('Terminé')) : @js($isEventAnnouncement ? __('Événement GauDev') : __('Annonce GauDev'))))">{{ __('Annonce GauDev') }}</p>
                <p class="truncate text-sm font-semibold text-[#14251c] dark:text-white">{{ $announcement->localized('title') }}</p>
                <p x-show="remaining" class="mt-0.5 truncate text-xs tabular-nums text-[#5e7368] sm:ml-auto sm:mt-0 dark:text-zinc-400" x-text="remaining"></p>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                <button type="button" x-on:click="toggleExpanded()" aria-label="{{ __('Afficher le suivi de l’événement') }}" aria-controls="announcement-banner-details-{{ $announcement->getKey() }}" x-bind:aria-expanded="expanded.toString()" class="grid size-10 place-items-center rounded-lg border border-emerald-950/10 bg-white/70 text-[#41594d] transition-colors hover:border-emerald-700/20 hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-zinc-200 dark:hover:bg-white/[0.08]">
                    <flux:icon.chevron-down class="size-4" aria-hidden="true" />
                </button>
                <button type="button" x-on:click="dismiss()" aria-label="{{ __('Masquer cette annonce') }}" class="announcement-banner__dismiss grid size-10 place-items-center rounded-lg border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                    <flux:icon.x-mark class="size-4" aria-hidden="true" />
                </button>
            </div>
        </div>

        <div id="announcement-banner-details-{{ $announcement->getKey() }}" x-show="expanded" x-transition.opacity.duration.150ms class="relative">
            <div class="grid gap-4 px-4 py-4 sm:px-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(17rem,0.85fr)_minmax(16rem,auto)] lg:items-center lg:gap-6 lg:px-8 lg:py-4 xl:gap-8">
                <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-600 text-white shadow-sm shadow-emerald-950/15 dark:bg-emerald-400 dark:text-emerald-950">
                        <flux:icon.megaphone class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="announcement-banner__eyebrow inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.65rem] font-bold uppercase tracking-[0.1em]">
                                {{ $eventLabel }}
                            </span>
                            @if ($eventStartsAt)
                                <span class="announcement-banner__date inline-flex max-w-full items-center gap-1 rounded-full border px-2.5 py-1 text-[0.6875rem] font-medium">
                                    <flux:icon.calendar-days variant="mini" class="size-3.5" aria-hidden="true" />
                                    {{ $eventStartsAt->translatedFormat('D j M · H:i') }}
                                </span>
                            @endif
                            @if ($announcement->requires_paid_registration)
                                <span class="announcement-banner__paid inline-flex max-w-full items-center gap-1 rounded-full border px-2.5 py-1 text-[0.6875rem] font-semibold">
                                    <flux:icon.ticket variant="mini" class="size-3.5" aria-hidden="true" />
                                    {{ __('Inscription') }} · {{ (float) $announcement->price > 0 ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency) : __('Gratuite') }}
                                </span>
                            @endif
                        </div>
                        <h2 class="announcement-banner__title mt-1.5 line-clamp-1 text-base font-bold leading-snug sm:text-lg">{{ $announcement->localized('title') }}</h2>
                        <p class="announcement-banner__message mt-1 line-clamp-2 text-sm leading-5 lg:line-clamp-1">{{ $announcement->localized('message') }}</p>

                        @if ($eventFormat || (filled($displayEventLocation) && (! $announcement->isPaidEvent() || $registrationIsConfirmed)))
                            <div class="announcement-banner__metadata mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-medium">
                                @if ($eventFormat)
                                    <span class="inline-flex items-center gap-1.5"><flux:icon.video-camera variant="mini" class="size-4" aria-hidden="true" />{{ $eventFormat }}</span>
                                @endif
                                @if (filled($displayEventLocation) && (! $announcement->isPaidEvent() || $registrationIsConfirmed))
                                    <span class="inline-flex min-w-0 items-center gap-1.5"><flux:icon.map-pin variant="mini" class="size-4 shrink-0" aria-hidden="true" /><span class="wrap-break-word">{{ $displayEventLocation }}</span></span>
                                @endif
                            </div>
                        @endif

                        @if ($announcement->requires_paid_registration)
                            <p class="announcement-banner__booking-note mt-2 flex items-start gap-1.5 text-xs font-semibold leading-5">
                                @if ($registrationIsConfirmed)
                                    <flux:icon.check-circle variant="mini" class="mt-0.5 size-4 shrink-0" />
                                    {{ __('Accès confirmé · le lien reste disponible dans vos notifications') }}
                                @else
                                    <flux:icon.lock-closed variant="mini" class="mt-0.5 size-4 shrink-0" />
                                    {{ $eventHasStarted
                                        ? __('Événement commencé · l’accès est réservé aux participants inscrits')
                                        : ((float) $announcement->price > 0
                                            ? __('Inscription requise · accès après vérification du paiement')
                                            : __('Inscription requise · confirmation immédiate par e-mail')) }}
                                @endif
                            </p>
                        @endif

                        @if ($eventAccessExpired)
                            <p class="mt-2 flex items-start gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs leading-5 text-amber-900 dark:bg-amber-400/10 dark:text-amber-200">
                                <flux:icon.clock class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                {{ __('L’échéance est passée. Les inscriptions et liens de session ne sont plus actifs.') }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="min-w-0 rounded-xl border border-emerald-950/[0.07] bg-white/55 p-3 dark:border-white/[0.08] dark:bg-black/[0.08]">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[0.6875rem] font-semibold uppercase tracking-[0.1em] text-[#597065] dark:text-zinc-400">{{ $isEventAnnouncement ? __('Suivi de l’événement') : __('Statut de l’annonce') }}</span>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 dark:text-emerald-300" role="status" aria-live="polite">
                            <span class="announcement-banner__state-dot size-2 rounded-full bg-emerald-500" :class="state === 'ongoing' ? 'announcement-banner__state-dot--live' : (state === 'expired' || state === 'unavailable' ? 'announcement-banner__state-dot--quiet' : '')"></span>
                            <span x-text="state === 'upcoming' ? @js(__('À venir')) : (state === 'ongoing' ? @js(__('En direct')) : (state === 'expired' ? @js(__('Terminé')) : @js(__('Date à confirmer'))))">{{ __('À venir') }}</span>
                        </span>
                    </div>
                    <div x-show="state !== 'unavailable'" class="announcement-banner__timeline mt-3 grid grid-cols-3 text-[0.65rem] font-medium text-[#718178] dark:text-zinc-500" role="group" aria-label="{{ __('Étapes de l’événement') }}">
                        <span class="flex flex-col items-start gap-1.5" :class="state === 'upcoming' ? 'font-bold text-emerald-800 dark:text-emerald-300' : ''">
                            <span class="announcement-banner__timeline-dot" :class="state === 'upcoming' ? 'announcement-banner__timeline-dot--active' : 'announcement-banner__timeline-dot--complete'" aria-hidden="true"></span>
                            <span>{{ __('À venir') }}</span>
                        </span>
                        <span class="flex flex-col items-center gap-1.5" :class="state === 'ongoing' ? 'font-bold text-emerald-800 dark:text-emerald-300' : ''">
                            <span class="announcement-banner__timeline-dot" :class="state === 'ongoing' ? 'announcement-banner__timeline-dot--active' : (state === 'expired' ? 'announcement-banner__timeline-dot--complete' : '')" aria-hidden="true"></span>
                            <span>{{ __('En direct') }}</span>
                        </span>
                        <span class="flex flex-col items-end gap-1.5" :class="state === 'expired' ? 'font-bold text-emerald-800 dark:text-emerald-300' : ''">
                            <span class="announcement-banner__timeline-dot" :class="state === 'expired' ? 'announcement-banner__timeline-dot--active' : ''" aria-hidden="true"></span>
                            <span>{{ __('Terminé') }}</span>
                        </span>
                    </div>
                    @if ($eventStartsAt)
                        <div x-show="state !== 'expired' && state !== 'unavailable'" class="announcement-banner__countdown mt-3 flex min-w-0 items-center gap-2 rounded-lg border border-emerald-200/70 bg-emerald-50/75 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-800/70 dark:bg-emerald-950/35 dark:text-emerald-300" role="timer" aria-live="off">
                            <flux:icon.clock class="size-4 shrink-0" aria-hidden="true" />
                            <span class="truncate" x-text="label">{{ __('Débute dans') }}</span>
                            <span x-show="remaining" aria-hidden="true">·</span>
                            <span x-show="remaining" class="ml-auto whitespace-nowrap font-mono tabular-nums" x-text="remaining"></span>
                        </div>
                    @endif
                </div>

                <div class="flex min-w-0 flex-col gap-3 border-t border-emerald-950/[0.08] pt-3 dark:border-white/[0.08] sm:flex-row sm:items-center sm:justify-between lg:flex-col lg:items-stretch lg:justify-center lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[0.6875rem] text-[#6a7e73] dark:text-zinc-500"><flux:icon.bell-alert class="size-4" aria-hidden="true" />{{ __('Suivi actualisé automatiquement') }}</span>
                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" x-on:click="toggleExpanded()" aria-label="{{ __('Réduire le suivi de l’événement') }}" aria-controls="announcement-banner-details-{{ $announcement->getKey() }}" x-bind:aria-expanded="expanded.toString()" class="announcement-banner__dismiss grid size-10 place-items-center rounded-lg border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                <flux:icon.chevron-up class="size-4" aria-hidden="true" />
                            </button>
                            <button type="button" x-on:click="dismiss()" aria-label="{{ __('Masquer cette annonce') }}" class="announcement-banner__dismiss grid size-10 place-items-center rounded-lg border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                <flux:icon.x-mark class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                    @if ($eventUrl)
                        <a href="{{ $eventUrl }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-emerald-950 dark:hover:bg-emerald-300">
                            <span class="max-w-full truncate">{{ $announcement->localized('action_text') ?: ($registrationIsConfirmed ? __('Accéder à l’événement') : ($announcement->requires_paid_registration ? __('Réserver ma place') : __('Voir les détails'))) }}</span>
                            <flux:icon.arrow-up-right variant="mini" class="size-4 shrink-0" aria-hidden="true" />
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endif
