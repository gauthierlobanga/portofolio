@if ($announcement)
    @php
        $dismissKey = 'gaudev-announcement-' . $announcement->getKey();
        $eventLabel = \App\Models\Announcement::eventTypes()[$announcement->event_type] ?? 'Événement spécial';
        $eventFormat = \App\Models\Announcement::eventFormats()[$announcement->event_format] ?? null;
        $registrationIsConfirmed =
            $registration !== null &&
            in_array(
                $registration->payment_status,
                [
                    \App\Models\AnnouncementRegistration::PAYMENT_FREE,
                    \App\Models\AnnouncementRegistration::PAYMENT_PAID,
                ],
                true,
            );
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
    @endphp

    <section aria-label="{{ __('Annonce d’événement') }}" data-banner-key="{{ $dismissKey }}" x-cloak
        x-data="announcementBanner(@js($dismissKey), @js($eventStartsAt?->toIso8601String()), @js($eventEndsAt?->toIso8601String()))" x-show="visible" x-transition.opacity.duration.200ms @class([
            'announcement-banner relative isolate mx-auto my-3 w-[calc(100%-1rem)] min-w-0 max-w-[88rem] overflow-hidden rounded-xl border sm:my-4 sm:w-[calc(100%-2rem)]',
            'announcement-banner--paid' => $announcement->requires_paid_registration,
        ])>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-16 -top-24 size-64 rounded-full border border-emerald-500/10 dark:border-emerald-300/10">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-4 -top-12 size-40 rounded-full border border-emerald-500/10 dark:border-emerald-300/10">
        </div>

        <div
            class="relative z-10 flex min-w-0 flex-col gap-3 p-3 min-[400px]:p-4 lg:flex-row lg:items-center lg:justify-between lg:gap-6 lg:px-6 lg:py-4">
            <div class="min-w-0 flex-1">
                <div class="flex min-w-0 flex-wrap items-center gap-2">
                    <span
                        class="announcement-banner__eyebrow inline-flex max-w-full items-center gap-2 rounded-full px-2.5 py-1 text-[0.6875rem] font-semibold uppercase tracking-[0.1em] sm:tracking-[0.13em]">
                        <flux:icon.megaphone class="size-3.5 shrink-0" aria-hidden="true" />
                        {{ $eventLabel }}
                    </span>
                    @if ($eventStartsAt)
                        <span
                            class="announcement-banner__date inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium">
                            <flux:icon.calendar-days variant="mini" class="size-3.5" />
                            {{ $eventStartsAt->translatedFormat('D j M · H:i') }}
                            @if ($eventEndsAt)
                                <span aria-hidden="true">–</span>
                                {{ $eventEndsAt->translatedFormat('H:i') }}
                            @endif
                        </span>
                        <span x-cloak x-show="state !== 'expired' && state !== 'unavailable'"
                            x-transition.opacity.duration.200ms role="timer" aria-live="off"
                            class="announcement-banner__countdown inline-flex max-w-full items-center gap-1.5 rounded-full border border-emerald-200/80 bg-emerald-50/80 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-800/70 dark:bg-emerald-950/45 dark:text-emerald-300">
                            <flux:icon.clock class="size-3.5 shrink-0" aria-hidden="true" />
                            <span x-text="label"></span>
                            <span x-show="remaining" aria-hidden="true">·</span>
                            <span x-show="remaining" class="whitespace-nowrap tabular-nums" x-text="remaining"></span>
                        </span>
                    @endif
                    @if ($announcement->requires_paid_registration)
                        <span
                            class="announcement-banner__paid inline-flex max-w-full flex-wrap items-center gap-1.5 break-words rounded-full border px-2.5 py-1 text-xs font-semibold">
                            <flux:icon.ticket variant="mini" class="size-3.5" />
                            Inscription ·
                            {{ (float) $announcement->price > 0 ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency) : __('Gratuite') }}
                        </span>
                    @endif
                </div>

                <h2 class="announcement-banner__title mt-2 text-base font-semibold leading-snug sm:text-lg">
                    {{ $announcement->localized('title') }}
                </h2>
                <p
                    class="announcement-banner__message mt-1 max-w-3xl text-sm leading-5 sm:text-[0.9375rem] sm:leading-6">
                    {{ $announcement->localized('message') }}
                </p>
                @if ($announcement->requires_paid_registration)
                    <p
                        class="announcement-banner__booking-note mt-2 inline-flex max-w-full flex-wrap items-center gap-2 break-words text-xs font-semibold sm:text-sm">
                        @if ($registrationIsConfirmed)
                            <flux:icon.check-circle variant="mini" class="size-4" />
                            Accès confirmé · le lien reste disponible dans vos notifications
                        @else
                            <flux:icon.lock-closed variant="mini" class="size-4" />
                            {{ $eventHasStarted
                                ? 'Événement commencé · l’accès est réservé aux participants inscrits'
                                : ((float) $announcement->price > 0
                                    ? 'Inscription requise · accès après vérification du paiement'
                                    : 'Inscription requise · confirmation immédiate par e-mail') }}
                        @endif
                    </p>
                @endif
                @if ($eventAccessExpired)
                    <flux:callout class="mt-3 w-full" variant="warning" icon="clock" :heading="__('Accès à l’événement expiré')">
                        <flux:callout.text>{{ __('La période ou l’échéance est passée. Les inscriptions et liens de session ne sont plus actifs.') }}</flux:callout.text>
                    </flux:callout>
                @endif

                @if (
                    $eventFormat ||
                        (filled($displayEventLocation) && (!$announcement->isPaidEvent() || $registrationIsConfirmed)))
                    <div
                        class="announcement-banner__metadata mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[0.8125rem] font-medium">
                        @if ($eventFormat)
                            <span class="inline-flex items-center gap-2">
                                <flux:icon.video-camera variant="mini" class="size-4" />
                                {{ $eventFormat }}
                            </span>
                        @endif
                        @if (filled($displayEventLocation) && (!$announcement->isPaidEvent() || $registrationIsConfirmed))
                            <span class="inline-flex items-center gap-2">
                                <flux:icon.map-pin variant="mini" class="size-4" />
                                <span class="wrap-break-word">{{ $displayEventLocation }}</span>
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex w-full min-w-0 shrink-0 items-center justify-end gap-2 sm:w-auto lg:pl-4">
                @if ($eventUrl)
                    <a href="{{ $eventUrl }}"
                        class="inline-flex min-h-10 min-w-0 flex-1 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-center text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400 sm:flex-none sm:px-4">
                        <span
                            class="min-w-0 whitespace-normal break-words">{{ $announcement->localized('action_text') ?: ($registrationIsConfirmed ? 'Accéder à l’événement' : ($announcement->requires_paid_registration ? 'Réserver ma place' : 'Voir les détails')) }}</span>
                        <flux:icon.arrow-up-right variant="mini" class="size-4 shrink-0" />
                    </a>
                @endif
                <button type="button" aria-label="{{ __('Masquer cette annonce') }}" x-on:click="dismiss()"
                    class="announcement-banner__dismiss inline-flex size-10 shrink-0 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                    <flux:icon.x-mark class="size-4" />
                </button>
            </div>
        </div>
    </section>
@endif
