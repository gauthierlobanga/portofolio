@if ($announcement)
    @php
        $dismissKey = 'gaudev-announcement-toast-v2-'.$announcement->getKey();
        $eventLabel = \App\Models\Announcement::eventTypes()[$announcement->event_type] ?? __('Événement spécial');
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
        $eventTrackingEndsAt = $announcement->eventAccessExpiresAt();
        $countdownCopy = [
            'starts' => __('Débute dans'),
            'ends' => __('Se termine dans'),
            'ongoing' => __('Événement en cours'),
            'unavailable' => __('Date à confirmer'),
        ];
        $actionLabel = $announcement->localized('action_text')
            ?: ($registrationIsConfirmed
                ? __('Accéder à l’événement')
                : ($announcement->requires_paid_registration
                    ? __('Réserver ma place')
                    : __('Voir les détails')));
    @endphp

    <div class="gd-wrap">
            <style>
                html[data-dismissed-announcement="{{ $dismissKey }}"] [data-banner-key="{{ $dismissKey }}"] {
                    display: none !important;
                }

                html[data-collapsed-announcement="{{ $dismissKey }}"] [data-announcement-expanded="{{ $dismissKey }}"] {
                    display: none !important;
                }

                html[data-collapsed-announcement="{{ $dismissKey }}"] [data-announcement-mini="{{ $dismissKey }}"] {
                    display: flex !important;
                }
            </style>
            <script>
                (() => {
                    let expanded = window.matchMedia('(min-width: 640px)').matches;

                    try {
                        const dismissKey = @js($dismissKey);
                        const savedExpansion = window.localStorage.getItem(`${dismissKey}-expanded`);

                        if (window.localStorage.getItem(dismissKey) === 'dismissed') {
                            document.documentElement.dataset.dismissedAnnouncement = dismissKey;
                        }

                        if (savedExpansion !== null) {
                            expanded = savedExpansion !== 'false';
                        }
                    } catch {}

                    if (!expanded) {
                        document.documentElement.dataset.collapsedAnnouncement = @js($dismissKey);
                    }
                })();
            </script>
        <section
            aria-label="{{ __('Suivi de l’événement') }}"
            data-banner-key="{{ $dismissKey }}"
            data-state="upcoming"
            x-data="announcementBanner(@js($dismissKey), @js($eventStartsAt?->toIso8601String()), @js($eventTrackingEndsAt?->toIso8601String()), @js($countdownCopy))"
            x-show="visible"
            x-bind:data-state="state === 'ongoing' ? 'live' : (state === 'expired' ? 'ended' : state)"
            @keydown.escape.window="dismiss()"
            class="gd-ann {{ $announcement->requires_paid_registration ? 'gd-ann--paid' : '' }}"
        >
            <div x-show="! expanded" x-cloak data-announcement-mini="{{ $dismissKey }}" class="gd-mini">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <x-lucide-megaphone class="size-5" aria-hidden="true" />
                </span>
                <strong>{{ $announcement->localized('title') }}</strong>
                <time x-show="remaining" x-text="remaining" aria-label="{{ __('Temps restant') }}"></time>
                @if ($eventUrl)
                    <a href="{{ $eventUrl }}" class="gd-cta">
                        <span class="max-w-44 truncate">{{ $actionLabel }}</span>
                        <x-lucide-arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                    </a>
                @endif
                <button type="button" x-on:click="toggleExpanded()" aria-label="{{ __('Afficher le suivi de l’événement') }}" aria-controls="announcement-banner-details-{{ $announcement->getKey() }}" x-bind:aria-expanded="expanded.toString()" class="gd-ib">
                    <x-lucide-chevron-down class="size-4" aria-hidden="true" />
                </button>
                <button type="button" x-on:click="dismiss()" aria-label="{{ __('Masquer cette annonce') }}" class="gd-ib">
                    <x-lucide-x class="size-4" aria-hidden="true" />
                </button>
            </div>

            <div id="announcement-banner-details-{{ $announcement->getKey() }}" data-announcement-expanded="{{ $dismissKey }}" x-show="expanded" x-transition.opacity.duration.150ms>
                <div class="gd-tools">
                    <button type="button" x-on:click="toggleExpanded()" aria-label="{{ __('Réduire le suivi de l’événement') }}" aria-controls="announcement-banner-details-{{ $announcement->getKey() }}" x-bind:aria-expanded="expanded.toString()" class="gd-ib">
                        <x-lucide-chevron-up class="size-4" aria-hidden="true" />
                    </button>
                    <button type="button" x-on:click="dismiss()" aria-label="{{ __('Masquer cette annonce') }}" class="gd-ib">
                        <x-lucide-x class="size-4" aria-hidden="true" />
                    </button>
                </div>

                <div @class(['gd-main', 'gd-main--no-date' => ! $eventStartsAt])>
                    @if ($eventStartsAt)
                        <div class="gd-date" aria-label="{{ $eventStartsAt->translatedFormat('l j F Y') }}">
                            <span>{{ rtrim($eventStartsAt->translatedFormat('D'), '.') }}</span>
                            <b>{{ $eventStartsAt->translatedFormat('j') }}</b>
                            <small>{{ $eventStartsAt->translatedFormat('M') }}</small>
                        </div>
                    @endif

                    <div class="min-w-0">
                        <div class="gd-kicker">
                            <x-lucide-trophy class="size-4" aria-hidden="true" />
                            <span>{{ $eventLabel }}</span>
                            @if ($announcement->requires_paid_registration)
                                <span class="gd-free">
                                    <x-lucide-ticket class="mr-1 inline size-3.5" aria-hidden="true" />
                                    {{ __('Inscription') }} · {{ (float) $announcement->price > 0 ? \Illuminate\Support\Number::currency((float) $announcement->price, $announcement->currency) : __('Gratuite') }}
                                </span>
                            @endif
                        </div>
                        <h2>{{ $announcement->localized('title') }}</h2>
                        <p class="gd-desc">{{ $announcement->localized('message') }}</p>

                        @if ($eventFormat || filled($displayEventLocation))
                            <div class="gd-meta">
                                @if ($eventStartsAt)
                                    <span><x-lucide-calendar-days class="size-4" aria-hidden="true" />{{ $eventStartsAt->translatedFormat('D j M · H:i') }} · {{ __('Kinshasa') }}</span>
                                @endif
                                @if ($eventFormat)
                                    <span><x-lucide-video class="size-4" aria-hidden="true" />{{ $eventFormat }}</span>
                                @endif
                                @if (filled($displayEventLocation) && (! $announcement->isPaidEvent() || $registrationIsConfirmed))
                                    <span class="min-w-0"><x-lucide-map-pin class="size-4 shrink-0" aria-hidden="true" /><span class="break-words">{{ $displayEventLocation }}</span></span>
                                @endif
                            </div>
                        @endif

                        @if ($announcement->requires_paid_registration)
                            <p class="gd-ann__note mt-2 flex items-start gap-1.5 text-xs font-semibold leading-5">
                                @if ($registrationIsConfirmed)
                                    <x-lucide-circle-check class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                    {{ __('Accès confirmé · le lien reste disponible dans vos notifications') }}
                                @else
                                    <x-lucide-lock-keyhole class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                    {{ $eventHasStarted
                                        ? __('Événement commencé · l’accès est réservé aux participants inscrits')
                                        : ((float) $announcement->price > 0
                                            ? __('Inscription requise · accès après vérification du paiement')
                                            : __('Inscription requise · confirmation immédiate par e-mail')) }}
                                @endif
                            </p>
                        @endif

                        @if ($eventAccessExpired)
                            <p class="gd-ann__note mt-2 flex items-start gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs leading-5 text-amber-900 dark:bg-amber-400/10 dark:text-amber-200">
                                <x-lucide-clock-3 class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                {{ __('L’échéance est passée. Les inscriptions et liens de session ne sont plus actifs.') }}
                            </p>
                        @endif
                    </div>

                    <div class="gd-time">
                        <div class="gd-state" role="status" aria-live="polite">
                            <i aria-hidden="true"></i>
                            <span x-text="state === 'upcoming' ? @js(__('À venir')) : (state === 'ongoing' ? @js(__('En direct')) : (state === 'expired' ? @js(__('Terminé')) : @js(__('Date à confirmer'))) )">{{ __('À venir') }}</span>
                        </div>
                        <div class="gd-progress" role="progressbar" aria-label="{{ __('Avancement de l’événement') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="state === 'upcoming' || state === 'unavailable' ? 0 : (state === 'ongoing' ? 50 : 100)">
                            <i x-bind:style="`width: ${state === 'upcoming' || state === 'unavailable' ? 0 : (state === 'ongoing' ? 50 : 100)}%`"></i>
                        </div>
                        <div class="mt-2 grid grid-cols-3 text-[0.6875rem] font-medium text-slate-500 dark:text-slate-400">
                            <span>{{ __('À venir') }}</span>
                            <span class="text-center">{{ __('En direct') }}</span>
                            <span class="text-right">{{ __('Terminé') }}</span>
                        </div>
                        @if ($eventStartsAt)
                            <div x-show="state !== 'expired' && state !== 'unavailable'" class="gd-count mt-3" role="timer" aria-live="off">
                                <div class="w-full">
                                    <b class="text-base!" x-text="remaining">00 h 00 min 00 s</b>
                                    <small>{{ __('Temps restant') }}</small>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="gd-actions">
                        <span class="inline-flex items-center justify-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <x-lucide-bell-ring class="size-4" aria-hidden="true" />
                            {{ __('Suivi actualisé automatiquement') }}
                        </span>
                        @if ($eventUrl)
                            <a href="{{ $eventUrl }}" class="gd-cta">
                                <span class="max-w-full truncate">{{ $actionLabel }}</span>
                                <x-lucide-arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
@endif
