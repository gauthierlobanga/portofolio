@php
    $statusCode = trim($__env->yieldContent('code', '500'));
    $statusTitle = trim($__env->yieldContent('title', __('Erreur')));
    $statusMessage = trim($__env->yieldContent('message', __('Une erreur est survenue')));
    $statusDescription = trim(
        $__env->yieldContent('description', __('La requête n’a pas pu être traitée correctement.')),
    );
    try {
        $appSettings = app(\App\Settings\SettingApp::class);
        $appName = $appSettings->name;
    } catch (\Throwable) {
        $appName = null;
    }
    $appName = $appName ?: config('app.name', 'GauDev');
    $homeUrl = url('/');
    $refreshUrl = request()->fullUrl();
    $previousUrl = url()->previous();
    $canGoBack = $previousUrl
        && $previousUrl !== $refreshUrl
        && parse_url($previousUrl, PHP_URL_HOST) === request()->getHost();
    $supportEmail = 'gauthierlobanga914@gmail.com';

    // --- Dynamic settings from Spatie (with graceful fallback) ---
    $errorPageConfig = [];
    $svgCode = '';
    try {
        $errorSettings = app(\App\Settings\ErrorPagesSettings::class);
        $errorPageConfig = $errorSettings->pages[$statusCode] ?? [];
        $svgCode = $errorPageConfig['svg_code'] ?? '';
        $safeSvgCode = $svgCode !== '' ? str($svgCode)->sanitizeHtml()->toString() : '';
    } catch (\Throwable) {
        $errorPageConfig = [];
        $safeSvgCode = '';
    }

    // Use settings values when available, otherwise keep blade section values
    if (!empty($errorPageConfig['message'])) {
        $statusMessage = $errorPageConfig['message'];
    }
    if (!empty($errorPageConfig['description'])) {
        $statusDescription = $errorPageConfig['description'];
    }

    $defaultLabels = [
        '401' => __('Accès sécurisé'),
        '402' => __('Paiement à finaliser'),
        '403' => __('Autorisation requise'),
        '404' => __('Chemin introuvable'),
        '419' => __('Session expirée'),
        '429' => __('Rythme limité'),
        '500' => __('Incident serveur'),
        '503' => __('Maintenance active'),
    ];
    $statusLabel = !empty($errorPageConfig['title'])
        ? $errorPageConfig['title']
        : ($defaultLabels[$statusCode] ?? __('État inattendu'));

    $defaultNextSteps = match ($statusCode) {
        '401' => [
            __('Retournez à l’accueil pour relancer la connexion.'),
            __('Vérifiez le compte utilisé si cette page est privée.'),
            __('Contactez le support si l’accès devrait déjà être ouvert.'),
        ],
        '402' => [
            __('Finalisez le paiement ou vérifiez votre abonnement.'),
            __('Revenez ensuite sur cette page pour continuer.'),
            __('Le support peut vous aider si le paiement est déjà passé.'),
        ],
        '403' => [
            __('Revenez à une zone autorisée de votre espace.'),
            __('Demandez une autorisation si votre rôle a changé.'),
            __('Gardez ce lien sous la main pour le support.'),
        ],
        '404' => [
            __('Vérifiez l’adresse ou le lien utilisé.'),
            __('Retournez à l’accueil pour reprendre votre navigation.'),
            __('Si le lien vient d’un message, il a peut-être expiré.'),
        ],
        '419' => [
            __('Actualisez la page pour obtenir une nouvelle session.'),
            __('Renvoyez le formulaire si votre action n’a pas été enregistrée.'),
            __('Reconnectez-vous si l’erreur revient.'),
        ],
        '429' => [
            __('Patientez un court instant avant de réessayer.'),
            __('Évitez de relancer plusieurs actions en même temps.'),
            __('Le support peut vérifier un blocage inhabituel.'),
        ],
        '500' => [
            __('Réessayez dans quelques instants.'),
            __('Votre demande n’a pas besoin d’être répétée plusieurs fois.'),
            __('Contactez le support si l’erreur persiste.'),
        ],
        '503' => [
            __('Le service revient dès la fin de l’intervention.'),
            __('Actualisez la page dans quelques minutes.'),
            __('Le support peut confirmer l’état de la plateforme.'),
        ],
        default => [
            __('Retournez à l’accueil et réessayez.'),
            __('Actualisez la page si le problème est temporaire.'),
            __('Contactez le support si le blocage persiste.'),
        ],
    };
    $nextSteps = !empty($errorPageConfig['next_steps'])
        ? $errorPageConfig['next_steps']
        : $defaultNextSteps;

    $primaryLabel = $statusCode === '419' ? __('Actualiser') : __('Accueil');
    $primaryUrl = $statusCode === '419' ? $refreshUrl : $homeUrl;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#f4faf8" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#050d0b" media="(prefers-color-scheme: dark)">
    <title>{{ $statusMessage }} · {{ $appName }}</title>
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('pwa-192.png') }}">
    <link rel="alternate icon" type="image/svg+xml" href="{{ \App\Support\Branding\Favicon::currentUrl() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:ital,wght@0,100..900;1,100..900&family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>

<body class="min-h-dvh bg-[#f4faf8] font-sans text-[#0b1a16] antialiased selection:bg-emerald-200 selection:text-emerald-950 dark:bg-[#050d0b] dark:text-[#e8f2ef] dark:selection:bg-emerald-800 dark:selection:text-white">
    <main class="flex min-h-dvh items-center justify-center px-4 py-6 sm:px-6 sm:py-10">
        <section class="grid w-full max-w-5xl overflow-hidden rounded-2xl border border-[#d5e5de] bg-white shadow-sm shadow-emerald-950/[0.05] dark:border-[#1b332b] dark:bg-[#0b1511] dark:shadow-black/20 md:grid-cols-[minmax(15rem,0.8fr)_minmax(0,1.2fr)]" aria-labelledby="error-title">
            <aside class="flex min-h-48 flex-col justify-between gap-8 border-b border-[#e3eee8] bg-[#f7fbf9] p-6 dark:border-[#1b332b] dark:bg-[#0d1b16] sm:p-8 md:min-h-[34rem] md:border-b-0 md:border-r lg:p-10">
                <a href="{{ $homeUrl }}" aria-label="{{ $appName }} · {{ __('Accueil') }}" class="inline-flex w-fit rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-4 dark:focus-visible:ring-offset-[#0d1b16]">
                    <x-brand.animated-logo variant="navbar" :label="$appName" intro="none" class="h-9 w-auto max-w-48 object-contain sm:h-10" />
                </a>

                <div class="flex items-center gap-5">
                    @if (str_contains(strtolower($safeSvgCode), '<svg'))
                        <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl border border-[#d5e5de] bg-white text-emerald-800 dark:border-[#28473a] dark:bg-[#101f19] dark:text-emerald-300 [&_svg]:h-12 [&_svg]:w-12">
                            {!! $safeSvgCode !!}
                        </div>
                    @else
                        <span aria-hidden="true" class="font-heading text-5xl font-semibold leading-none tracking-tight text-emerald-800 dark:text-emerald-300 sm:text-6xl">{{ $statusCode }}</span>
                    @endif
                    <div class="min-w-0">
                        <span class="inline-flex min-h-8 items-center rounded-full border border-emerald-700/15 bg-emerald-700/5 px-3 text-xs font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">{{ $statusLabel }}</span>
                        <p class="mt-2 text-sm text-[#587068] dark:text-[#a6b9b1]">{{ __('État de la requête') }} · HTTP {{ $statusCode }}</p>
                    </div>
                </div>
            </aside>

            <div class="flex min-w-0 flex-col p-6 sm:p-8 lg:p-10">
                <div class="flex-1">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ $appName }}</p>
                    <h1 id="error-title" class="mt-3 font-heading text-2xl font-semibold leading-tight tracking-tight text-[#10231b] dark:text-[#edf5f1] sm:text-3xl">{{ $statusMessage }}</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1] sm:text-base">{{ $statusDescription }}</p>

                    @if (count($nextSteps) > 0)
                        <div class="mt-7">
                            <h2 class="text-sm font-semibold text-[#10231b] dark:text-[#edf5f1]">{{ __('Que faire ensuite') }}</h2>
                            <ul class="mt-3 space-y-3">
                                @foreach ($nextSteps as $step)
                                    <li class="flex items-start gap-3 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">
                                        <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                        <span>{{ $step }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ $primaryUrl }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#05110d] dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#0b1511] sm:w-auto">
                            {{ $primaryLabel }}
                        </a>
                        <a href="{{ $canGoBack ? $previousUrl : $homeUrl }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-[#cfe1d8] px-5 py-2.5 text-sm font-semibold text-[#274d3c] transition-colors hover:bg-[#f4faf7] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-[#29483d] dark:text-[#c2d9cf] dark:hover:bg-[#12221b] dark:focus-visible:ring-offset-[#0b1511] sm:w-auto">
                            {{ __('Retour') }}
                        </a>
                    </div>
                </div>

                <footer class="mt-8 border-t border-[#e3eee8] pt-5 dark:border-[#1b332b]">
                    <a href="mailto:{{ $supportEmail }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-[#587068] underline decoration-[#a7c6b7] underline-offset-4 transition-colors hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#a6b9b1] dark:hover:text-emerald-300">
                        <flux:icon.envelope class="size-4" />
                        {{ __('Contacter le support') }}
                    </a>
                </footer>
            </div>
        </section>
    </main>
</body>

</html>
