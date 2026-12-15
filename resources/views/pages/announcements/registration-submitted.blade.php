@php
    $existingRegistrationStatus = session('announcement-registration-existing');
    $isAlreadyRegistered = is_string($existingRegistrationStatus);
    $isNewFreeRegistration = (bool) session('announcement-registration-free');
    $ticket = session('announcement-registration-ticket');
    $ticket = is_array($ticket) ? $ticket : null;
    $announcement = $ticket['announcement'] ?? [];
    $paymentStatus = $ticket['payment_status'] ?? $existingRegistrationStatus;
    $isConfirmed = in_array($paymentStatus, ['free', 'paid'], true);
    $participantName = $ticket['full_name'] ?? null;
    $firstName = is_string($participantName) ? explode(' ', trim($participantName))[0] : null;
    $eventUrl = $announcement['url'] ?? null;
    $accessExpiresAt = filled($announcement['access_expires_at'] ?? null)
        ? \Carbon\CarbonImmutable::parse($announcement['access_expires_at'])
        : null;
    $accessExpired = $accessExpiresAt?->isPast() ?? false;
    $startsAt = filled($announcement['starts_at'] ?? null)
        ? \Carbon\CarbonImmutable::parse($announcement['starts_at'])->setTimezone(config('app.timezone'))
        : null;
    $endsAt = filled($announcement['ends_at'] ?? null)
        ? \Carbon\CarbonImmutable::parse($announcement['ends_at'])->setTimezone(config('app.timezone'))
        : $startsAt?->addHours(2);
    $calendarUrl = null;
    $qrCodeUri = null;

    if ($startsAt && $isConfirmed && ! $accessExpired) {
        $calendarDetails = collect([
            $announcement['format'] ?? null,
            $announcement['location'] ?? null,
            'Informations et accès transmis par e-mail.',
            $eventUrl ? 'Accès sécurisé : '.$eventUrl : null,
        ])->filter()->implode(' · ');

        $calendarUrl = 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $announcement['title'] ?? 'Événement GauDev',
            'dates' => $startsAt->utc()->format('Ymd\THis\Z').'/'.$endsAt->utc()->format('Ymd\THis\Z'),
            'details' => $calendarDetails,
            'location' => $announcement['location'] ?? '',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    if ($ticket && $eventUrl && ! $accessExpired) {
        $qrCodeUri = (new \chillerlan\QRCode\QRCode())->render($eventUrl);
    }

    if ($isAlreadyRegistered) {
        [$eyebrow, $confirmationTitle, $confirmationCopy] = match ($existingRegistrationStatus) {
            'paid' => [
                'Place confirmée',
                'Votre place est confirmée.'.($firstName ? ' '.$firstName.' !' : ''),
                'Votre paiement a déjà été validé par l’équipe GauDev. Vous n’avez pas à refaire votre inscription.',
            ],
            'free' => [
                'Place déjà réservée',
                'Votre inscription est déjà confirmée.'.($firstName ? ' '.$firstName.' !' : ''),
                'Une place a déjà été réservée avec cette adresse e-mail.',
            ],
            default => [
                'Inscription déjà reçue',
                'Votre inscription est déjà enregistrée.',
                'Votre paiement reste en attente de vérification. L’équipe GauDev vous transmettra les informations d’accès après validation.',
            ],
        };
    } elseif ($isNewFreeRegistration) {
        $eyebrow = 'Inscription confirmée';
        $confirmationTitle = 'Votre place est réservée'.($firstName ? ', '.$firstName : '').'.';
        $confirmationCopy = 'Un e-mail de confirmation vient d’être envoyé à '.($ticket['email'] ?? 'votre adresse e-mail').'.';
    } else {
        $eyebrow = 'Demande transmise';
        $confirmationTitle = 'Votre inscription est reçue'.($firstName ? ', '.$firstName : '').'.';
        $confirmationCopy = 'Un e-mail de confirmation vient d’être envoyé à '.($ticket['email'] ?? 'votre adresse e-mail').'. Votre paiement sera vérifié par l’équipe GauDev avant l’envoi des informations d’accès.';
    }
@endphp

<x-layouts::announcement-registration :title="$isAlreadyRegistered ? 'Inscription déjà enregistrée' : 'Inscription reçue'">
    <main class="relative isolate overflow-hidden bg-[#f5f8f6] text-[#14231c] dark:bg-[#07100c] dark:text-zinc-100">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[34rem] bg-[radial-gradient(ellipse_70%_65%_at_50%_0%,rgba(16,185,129,0.10),transparent_72%)] dark:bg-[radial-gradient(ellipse_70%_65%_at_50%_0%,rgba(16,185,129,0.10),transparent_72%)]"></div>

        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-16">
            <section class="relative overflow-hidden rounded-sm border border-[#dce7e0] bg-white p-6 shadow-sm shadow-emerald-950/[0.04] dark:border-white/[0.08] dark:bg-[#0c1913] sm:p-9 lg:p-10" aria-labelledby="registration-confirmation-title">
                <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-24 size-64 rounded-full border border-emerald-600/[0.08] dark:border-emerald-300/[0.08]"></div>
                <div class="relative flex flex-col gap-6 sm:flex-row sm:items-start sm:gap-7">
                    <span class="grid size-14 shrink-0 place-items-center rounded-sm {{ $isConfirmed ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-200' }}" aria-hidden="true">
                        @if ($isConfirmed)
                            <flux:icon.check class="size-7" />
                        @else
                            <flux:icon.clock class="size-7" />
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full {{ $isConfirmed ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200' : 'bg-amber-50 text-amber-900 dark:bg-amber-400/10 dark:text-amber-200' }} px-3 py-1.5 text-xs font-semibold">
                                <flux:icon :name="$isConfirmed ? 'check-circle' : 'clock'" class="size-3.5" aria-hidden="true" />
                                {{ __($eyebrow) }}
                            </span>
                            @if ($ticket)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#f1f5f2] px-3 py-1.5 text-xs font-medium text-[#586c61] dark:bg-white/[0.06] dark:text-zinc-300">
                                    <flux:icon.ticket class="size-3.5" aria-hidden="true" />
                                    {{ __('Billet') }} GAU-{{ $ticket['id'] }}
                                </span>
                            @endif
                        </div>
        <h1 id="registration-confirmation-title" class="mt-4 max-w-4xl text-balance text-3xl font-bold leading-tight tracking-[-0.035em] text-[#14231c] dark:text-white sm:text-4xl lg:text-[2.65rem] lg:leading-[1.12]">
                            {{ $confirmationTitle }}
                        </h1>
                        <p class="mt-4 max-w-3xl text-base leading-7 text-[#566b60] dark:text-zinc-300 sm:text-lg sm:leading-8">{{ $confirmationCopy }}</p>

                        @if ($ticket && ! $isConfirmed)
                            <flux:callout class="mt-5 max-w-3xl" variant="warning" icon="banknotes" :heading="__('Paiement en cours de vérification')">
                                <flux:callout.text>{{ __('Votre place sera confirmée après validation du paiement. L’équipe GauDev vous enverra les informations d’accès dès que la vérification sera terminée.') }}</flux:callout.text>
                            </flux:callout>
                        @endif
                    </div>
                </div>
            </section>

            @if ($ticket && $accessExpired)
                <section class="mt-6">
                    <flux:callout class="w-full" variant="warning" icon="clock" :heading="__('L’accès à l’événement a expiré')">
                        <flux:callout.text>{{ __('La date ou l’échéance de la session est passée. Les liens d’accès sécurisés ne sont plus actifs. Contactez l’équipe GauDev si vous avez besoin d’aide.') }}</flux:callout.text>
                    </flux:callout>
                </section>
            @endif

            @if ($ticket)
                <section class="mt-6 grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_19rem]" aria-label="{{ __('Détails du billet') }}">
                    <article id="billet" class="overflow-hidden rounded-sm border border-[#dce7e0] bg-white shadow-sm shadow-emerald-950/[0.04] dark:border-white/[0.08] dark:bg-[#0c1913]">
                        <div class="border-b border-[#e7eee9] px-5 py-5 dark:border-white/[0.08] sm:px-7">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ $isConfirmed ? __('Billet d’accès') : __('Récapitulatif d’inscription') }}</p>
                                    <h2 class="mt-1 text-xl font-bold leading-snug text-[#14231c] dark:text-white sm:text-2xl">{{ $announcement['title'] ?? 'Événement GauDev' }}</h2>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full {{ $isConfirmed ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200' : 'bg-amber-50 text-amber-900 dark:bg-amber-400/10 dark:text-amber-200' }} px-3 py-1.5 text-xs font-semibold">
                                    <flux:icon :name="$isConfirmed ? 'check-circle' : 'clock'" class="size-3.5" aria-hidden="true" />
                                    {{ $isConfirmed ? __('Confirmé') : __('En attente') }}
                                </span>
                            </div>
                        </div>
                        <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 sm:p-7">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-[0.1em] text-[#718178] dark:text-zinc-500">{{ __('Date') }}</dt>
                                <dd class="mt-1.5 font-semibold text-[#263b30] dark:text-zinc-200">{{ $startsAt?->translatedFormat('l j F Y') ?? __('Date à confirmer') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-[0.1em] text-[#718178] dark:text-zinc-500">{{ __('Heure') }}</dt>
                                <dd class="mt-1.5 font-semibold text-[#263b30] dark:text-zinc-200">{{ $startsAt?->format('H\hi') ?? __('À confirmer') }}{{ $startsAt ? ', '.config('app.timezone') : '' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-[0.1em] text-[#718178] dark:text-zinc-500">{{ __('Format') }}</dt>
                                <dd class="mt-1.5 font-semibold text-[#263b30] dark:text-zinc-200">{{ $announcement['format'] ?? __('Précisé par e-mail') }}</dd>
                            </div>
                            @if (filled($announcement['location'] ?? null))
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-[0.1em] text-[#718178] dark:text-zinc-500">{{ __('Lieu') }}</dt>
                                    <dd class="mt-1.5 break-words font-semibold text-[#263b30] dark:text-zinc-200">{{ $announcement['location'] }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-[0.1em] text-[#718178] dark:text-zinc-500">{{ __('Participant') }}</dt>
                                <dd class="mt-1.5 font-semibold text-[#263b30] dark:text-zinc-200">{{ $participantName ?? __('Participant GauDev') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-[0.1em] text-[#718178] dark:text-zinc-500">{{ __('E-mail') }}</dt>
                                <dd class="mt-1.5 break-all font-semibold text-[#263b30] dark:text-zinc-200">{{ $ticket['email'] }}</dd>
                            </div>
                        </dl>
                    </article>

                    <aside class="flex flex-col items-center justify-center rounded-sm border border-[#dce7e0] bg-white p-5 text-center shadow-sm shadow-emerald-950/[0.04] dark:border-white/[0.08] dark:bg-[#0c1913] sm:p-6">
                        @if ($qrCodeUri)
                            <img src="{{ $qrCodeUri }}" alt="{{ __('Code QR vers l’événement GauDev') }}" width="144" height="144" class="size-36 rounded-xs border border-[#e4ebe6] bg-white p-2 dark:border-white/[0.1]">
                            <span class="mt-3 text-xs text-[#64796e] dark:text-zinc-400">{{ __('Scanner pour ouvrir l’événement') }}</span>
                        @else
                            <span class="grid size-36 place-items-center rounded-xs bg-[#f3f7f4] text-amber-700 dark:bg-white/[0.05] dark:text-amber-300"><flux:icon.clock class="size-8" aria-hidden="true" /></span>
                            <span class="mt-3 max-w-48 text-xs leading-5 text-[#64796e] dark:text-zinc-400">{{ __('Accès disponible après confirmation ou jusqu’à la fin de l’événement.') }}</span>
                        @endif
                        <span class="mt-5 text-xs font-semibold uppercase tracking-[0.12em] text-[#718178] dark:text-zinc-500">{{ __('Référence du billet') }}</span>
                        <strong class="mt-1.5 font-mono text-lg font-bold tracking-[0.1em] text-emerald-800 dark:text-emerald-300">GAU-{{ $ticket['id'] }}</strong>
                        <p class="mt-2 max-w-48 text-xs leading-5 text-[#64796e] dark:text-zinc-400">{{ __('Conservez cette référence avec l’e-mail de confirmation.') }}</p>
                    </aside>
                </section>

                <div x-data="{ copied: false, async copyEventLink() { try { await navigator.clipboard.writeText(@js($eventUrl)); this.copied = true; setTimeout(() => this.copied = false, 1800); } catch {} } }" class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    @if ($calendarUrl)
                        <a href="{{ $calendarUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xs bg-emerald-700 px-5 font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#062014] dark:hover:bg-emerald-400">
                            <flux:icon.calendar-days class="size-4" aria-hidden="true" />
                            {{ __('Ajouter à mon agenda') }}
                            <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                        </a>
                    @endif
                    @if ($eventUrl && ! $accessExpired)
                        <button type="button" x-on:click="copyEventLink()" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xs border border-[#d8e4dc] bg-white px-5 font-semibold text-[#263b30] transition hover:border-emerald-600/40 hover:bg-[#f8fbf9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-white/10 dark:bg-[#0c1913] dark:text-zinc-200 dark:hover:border-emerald-400/40 dark:hover:bg-white/[0.04]">
                            <flux:icon.clipboard-document class="size-4" aria-hidden="true" />
                            <span x-text="copied ? @js(__('Lien copié')) : @js(__('Copier le lien de l’événement'))">{{ __('Copier le lien de l’événement') }}</span>
                        </button>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xs px-5 font-semibold text-emerald-800 transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-emerald-300 dark:hover:bg-emerald-400/10">
                        <flux:icon.chat-bubble-left-right class="size-4" aria-hidden="true" />
                        {{ __('Besoin d’aide ?') }}
                    </a>
                </div>
            @endif

            <section class="mt-10 border-t border-[#dce7e0] pt-8 dark:border-white/[0.08] sm:mt-14 sm:pt-10">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Prochaines étapes') }}</p>
                        <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-[#14231c] dark:text-white">{{ __('Tout est prêt pour la suite.') }}</h2>
                    </div>
                    <a href="{{ route('home') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xs px-3 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-400/10">
                        {{ __('Retour à GauDev') }} <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-3">
                    @foreach ([['envelope', 'Vérifiez votre e-mail', 'Le message de confirmation arrive dans quelques minutes. Pensez à vérifier les courriers indésirables.'], ['calendar-days', 'Gardez la date', $isConfirmed ? 'Ajoutez la session à votre agenda pour recevoir un rappel.' : 'Le lien agenda sera disponible après confirmation de votre paiement.'], ['bolt', 'Rejoignez la session', 'Les informations de connexion ou de lieu vous seront transmises avant l’événement.']] as [$icon, $title, $copy])
                        <article class="rounded-sm border border-[#dce7e0] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1913] sm:p-6">
                            <span class="grid size-10 place-items-center rounded-xs bg-emerald-50 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200"><flux:icon :name="$icon" class="size-5" aria-hidden="true" /></span>
                            <h3 class="mt-4 font-bold text-[#192c21] dark:text-white">{{ __($title) }}</h3>
                            <p class="mt-2 text-sm leading-6 text-[#64796e] dark:text-zinc-400">{{ __($copy) }}</p>
                        </article>
                    @endforeach
                </div>
            </section>

            @if (! $ticket)
                <div class="mx-auto mt-8 max-w-3xl rounded-sm border border-[#dce7e0] bg-white p-6 text-center dark:border-white/[0.08] dark:bg-[#0c1913] sm:p-8">
                    <span class="mx-auto grid size-11 place-items-center rounded-xs bg-[#f1f5f2] text-[#586c61] dark:bg-white/[0.06] dark:text-zinc-300"><flux:icon.information-circle class="size-5" aria-hidden="true" /></span>
                    <p class="mt-4 text-sm leading-6 text-[#64796e] dark:text-zinc-400">{{ __('Les détails de votre inscription ne sont plus disponibles dans cette session. Consultez l’e-mail reçu ou contactez-nous si vous avez besoin d’aide.') }}</p>
                    <a href="{{ route('contact') }}" class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-xs border border-[#d8e4dc] px-5 font-semibold text-[#263b30] hover:border-emerald-600/40 dark:border-white/10 dark:text-zinc-200 dark:hover:border-emerald-400/40">
                        <flux:icon.chat-bubble-left-right class="size-4" aria-hidden="true" />
                        {{ __('Contacter GauDev') }}
                    </a>
                </div>
            @endif
        </div>
    </main>
</x-layouts::announcement-registration>
