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
    <main class="relative isolate overflow-hidden bg-[#f7faf9] text-[#0b1713] dark:bg-[#050c09] dark:text-[#edf5f0]">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[40rem] opacity-75 dark:opacity-45" aria-hidden="true" style="background-image: radial-gradient(ellipse at 50% 0%, rgba(16,185,129,.11), transparent 60%), linear-gradient(rgba(16,120,83,.04) 1px, transparent 1px), linear-gradient(90deg, rgba(16,120,83,.04) 1px, transparent 1px); background-size: auto, 48px 48px, 48px 48px;"></div>

        <section class="mx-auto max-w-6xl px-4 py-12 text-center sm:px-6 sm:py-16 lg:py-20">
            <span class="mx-auto flex size-16 items-center justify-center rounded-sm border border-emerald-600/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300" aria-hidden="true">
                <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /></svg>
            </span>
            <p class="mt-6 font-mono text-xs font-bold uppercase tracking-[0.22em] text-emerald-700 dark:text-emerald-400">{{ $eyebrow }}</p>
            <h1 class="mx-auto mt-3 max-w-5xl text-3xl font-bold leading-tight tracking-tight sm:text-5xl">{{ $confirmationTitle }}</h1>
            <p class="mx-auto mt-4 max-w-3xl text-base leading-7 text-[#586d62] dark:text-[#9aafa4] sm:text-lg">{{ $confirmationCopy }}</p>
            @if ($ticket && ! $isConfirmed)
                <p class="mx-auto mt-4 max-w-3xl rounded-sm border border-amber-500/20 bg-amber-50 p-4 text-left text-sm leading-6 text-amber-950 dark:border-amber-400/15 dark:bg-amber-950/30 dark:text-amber-100">{{ __('Votre place sera confirmée après validation du paiement. L’équipe GauDev vous enverra les informations d’accès dès que la vérification sera terminée.') }}</p>
            @endif
        </section>

        @if ($ticket && $accessExpired)
            <section class="mx-auto max-w-4xl px-4 pb-8 sm:px-6">
                <flux:callout class="w-full" variant="warning" icon="clock" :heading="__('L’accès à l’événement a expiré')">
                    <flux:callout.text>{{ __('La date ou l’échéance de la session est passée. Les liens d’accès sécurisés ne sont plus actifs. Contactez l’équipe GauDev si vous avez besoin d’aide.') }}</flux:callout.text>
                </flux:callout>
            </section>
        @endif

        @if ($ticket)
            <section class="mx-auto max-w-5xl px-4 pb-12 sm:px-6 sm:pb-16">
                <article id="billet" class="relative scroll-mt-24 overflow-hidden rounded-sm border border-emerald-950/[0.06] bg-white dark:border-white/[0.06] dark:bg-[#091511]">
                    <div class="grid lg:grid-cols-[minmax(0,1fr)_16rem]">
                        <div class="p-6 sm:p-9 lg:p-10">
                            <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ $isConfirmed ? 'Billet d’accès · '.($announcement['format'] ?? 'Événement GauDev') : 'Inscription · Paiement en attente' }}</p>
                            <h2 class="mt-3 max-w-3xl text-2xl font-bold leading-tight sm:text-3xl">{{ $announcement['title'] ?? 'Événement GauDev' }}</h2>
                            <dl class="mt-7 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                                <div><dt class="text-xs font-mono uppercase tracking-wider text-[#64796e] dark:text-[#8ca296]">{{ __('Date') }}</dt><dd class="mt-1 font-semibold">{{ $startsAt?->translatedFormat('l j F Y') ?? 'Date à confirmer' }}</dd></div>
                                <div><dt class="text-xs font-mono uppercase tracking-wider text-[#64796e] dark:text-[#8ca296]">{{ __('Heure') }}</dt><dd class="mt-1 font-semibold">{{ $startsAt?->format('H\hi') ?? 'Heure à confirmer' }}{{ $startsAt ? ', '.config('app.timezone') : '' }}</dd></div>
                                <div><dt class="text-xs font-mono uppercase tracking-wider text-[#64796e] dark:text-[#8ca296]">{{ __('Format') }}</dt><dd class="mt-1 font-semibold">{{ $announcement['format'] ?? 'Précisé par e-mail' }}</dd></div>
                                @if (filled($announcement['location'] ?? null))
                                    <div><dt class="text-xs font-mono uppercase tracking-wider text-[#64796e] dark:text-[#8ca296]">{{ __('Lieu') }}</dt><dd class="mt-1 font-semibold">{{ $announcement['location'] }}</dd></div>
                                @endif
                                <div><dt class="text-xs font-mono uppercase tracking-wider text-[#64796e] dark:text-[#8ca296]">{{ __('Participant') }}</dt><dd class="mt-1 font-semibold">{{ $participantName ?? 'Participant GauDev' }}</dd></div>
                                <div><dt class="text-xs font-mono uppercase tracking-wider text-[#64796e] dark:text-[#8ca296]">{{ __('E-mail') }}</dt><dd class="mt-1 break-all font-semibold">{{ $ticket['email'] }}</dd></div>
                            </dl>
                        </div>
                        <div class="flex flex-col items-center justify-center border-t border-dashed border-emerald-950/[0.08] bg-[#f2f7f4] p-6 text-center dark:border-white/[0.08] dark:bg-[#07110d] lg:border-l lg:border-t-0">
                            @if ($qrCodeUri)
                                <img src="{{ $qrCodeUri }}" alt="{{ __('Code QR vers l’événement GauDev') }}" width="144" height="144" class="size-36 rounded-sm border border-emerald-950/[0.08] bg-white p-2 dark:border-white/[0.08]">
                                <span class="mt-3 text-xs text-[#64796e] dark:text-[#8ca296]">{{ __('Scanner pour ouvrir l’événement') }}</span>
                            @else
                                <span class="grid size-36 place-items-center rounded-sm border border-emerald-950/[0.08] bg-white text-amber-700 dark:border-white/[0.08] dark:bg-[#091511] dark:text-amber-300"><flux:icon.clock class="size-8" /></span>
                                <span class="mt-3 text-xs text-[#64796e] dark:text-[#8ca296]">{{ __('Accès disponible jusqu’à la fin de l’événement') }}</span>
                            @endif
                            <span class="mt-5 font-mono text-xs font-semibold uppercase tracking-[0.2em] text-[#64796e] dark:text-[#8ca296]">{{ __('N° billet') }}</span>
                            <strong class="mt-2 font-mono text-lg tracking-[0.12em] text-emerald-800 dark:text-emerald-300">GAU-{{ $ticket['id'] }}</strong>
                            <p class="mt-3 max-w-48 text-xs leading-5 text-[#64796e] dark:text-[#8ca296]">{{ __('Conservez ce numéro avec l’e-mail de confirmation.') }}</p>
                        </div>
                    </div>
                </article>

                <div x-data="{ copied: false, async copyEventLink() { await navigator.clipboard.writeText(@js($eventUrl)); this.copied = true; setTimeout(() => this.copied = false, 1800) } }" class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                    @if ($calendarUrl)
                        <a href="{{ $calendarUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-12 items-center justify-center rounded-sm bg-emerald-700 px-6 font-semibold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#03130d] dark:hover:bg-emerald-400">{{ __('Ajouter à mon agenda') }} <span class="ml-2" aria-hidden="true">↗</span></a>
                    @endif
                    @if ($eventUrl && ! $accessExpired)
                        <button type="button" x-on:click="copyEventLink()" class="inline-flex min-h-12 items-center justify-center rounded-sm border border-emerald-950/[0.08] bg-white px-6 font-semibold text-[#14251d] transition hover:border-emerald-600/40 dark:border-white/[0.08] dark:bg-[#091511] dark:text-white dark:hover:border-emerald-400/40"><span x-text="copied ? 'Lien copié' : 'Copier le lien de l’événement'">{{ __('Copier le lien de l’événement') }}</span></button>
                    @endif
                </div>
                <p class="mt-5 text-center text-[#64796e] dark:text-[#8ca296]">{{ __('Un empêchement ?') }} <a href="{{ route('contact') }}" class="font-medium text-emerald-700 underline underline-offset-4 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">{{ __('Contactez-nous pour modifier ou annuler votre inscription') }}</a>.</p>
            </section>
        @endif

        <section class="border-t border-[#dce8e1] bg-[#edf5f0]/70 px-4 py-12 dark:border-[#13251d] dark:bg-[#07100b] sm:px-6 sm:py-16">
            <div class="mx-auto max-w-6xl">
                <p class="font-mono text-xs font-bold uppercase tracking-[0.22em] text-emerald-700 dark:text-emerald-400">{{ __('Et maintenant ?') }}</p>
                <h2 class="mt-3 text-3xl font-bold sm:text-4xl">{{ __('Trois choses à faire avant le jour J') }}</h2>
                <div class="mt-8 grid gap-4 md:grid-cols-3">
                @foreach ([['01', 'Vérifiez votre e-mail', 'Le message de confirmation arrive dans quelques minutes. Pensez à vérifier les courriers indésirables.'], ['02', 'Ajoutez la date à votre agenda', $isConfirmed ? 'Un rappel vous aidera à ne pas manquer le début de la session.' : 'Le lien agenda sera disponible après confirmation de votre paiement.'], ['03', 'Rejoignez-nous à l’heure', 'Les informations de connexion ou de lieu seront envoyées avant l’événement.']] as [$number, $title, $copy])
                        <article class="rounded-2xl border border-[#dce8e1] bg-white p-5 dark:border-[#13251d] dark:bg-[#0b1711] sm:p-6">
                            <p class="font-mono text-sm font-semibold tracking-[0.16em] text-emerald-700 dark:text-emerald-400">{{ $number }}</p>
                            <h3 class="mt-4 text-xl font-bold">{{ $title }}</h3>
                            <p class="mt-2 leading-6 text-[#64796e] dark:text-[#8ca296]">{{ $copy }}</p>
                        </article>
                    @endforeach
                </div>
                <a href="{{ route('home') }}" class="mt-8 inline-flex min-h-11 items-center font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Retour à GauDev') }} <span class="ml-2" aria-hidden="true">→</span></a>
            </div>
        </section>

        @if (! $ticket)
            <div class="mx-auto max-w-3xl px-4 pb-16 text-center sm:px-6">
                <p class="text-[#64796e] dark:text-[#8ca296]">{{ __('Les détails de votre inscription ne sont plus disponibles dans cette session. Consultez l’e-mail reçu ou contactez-nous si vous avez besoin d’aide.') }}</p>
                <a href="{{ route('contact') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl border border-[#cbdcd2] px-5 font-semibold hover:border-emerald-600 dark:border-[#183027]">{{ __('Contacter GauDev') }}</a>
            </div>
        @endif
    </main>
</x-layouts::announcement-registration>
