<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
@php
    $faviconUrl = \App\Support\Branding\Favicon::currentUrl();

    // Paramètres de l'application
    $appSettings = app(\App\Settings\SettingApp::class);
    $aboutSettings = app(\App\Settings\AboutSettings::class);

    // Logo de l'application (dynamique)
    $appLogo = $appSettings->logoUrl() ?: asset('images/logo-app.svg');

    // Image SEO (utilisée à la fois pour Open Graph et le schéma)
    $seoImage = $seoImage ?? $appLogo;

    // Adresses : utiliser le tableau $addresses de SettingApp
    $addresses = $appSettings->addresses ?? [];
    if (!empty($addresses) && is_array($addresses)) {
        $firstAddress = reset($addresses);
        $street = $firstAddress['address'] ?? ($firstAddress['street'] ?? '');
        $locality = $firstAddress['city'] ?? ($firstAddress['locality'] ?? 'Kinshasa');
        $region = $firstAddress['state'] ?? ($firstAddress['region'] ?? 'Kinshasa');
        $country = $firstAddress['country'] ?? 'CD';
    } else {
        // Fallback sur l'adresse de AboutSettings
        $street = $aboutSettings->address ?? 'Kinshasa Ngaliema, République Démocratique du Congo';
        $locality = 'Kinshasa';
        $region = 'Kinshasa';
        $country = 'CD';
    }

    // Construction du schéma Person par défaut
    if (!isset($schema)) {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $appSettings->name ?? config('app.name', 'Gauthier Lobanga'),
            'jobTitle' => 'Développeur Web',
            'url' => url('/'),
            'image' => $appLogo,
            'description' =>
                'GauDev présente les projets et formations de Gauthier Lobanga, développeur web passionné par les applications performantes et les expériences utilisateur de qualité.',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $street,
                'addressLocality' => $locality,
                'addressRegion' => $region,
                'addressCountry' => $country,
            ],
            'sameAs' => array_values(
                array_filter([
                    $appSettings->facebook_url ?? null,
                    $appSettings->x_url ?? null,
                    $appSettings->linkedin_url ?? null,
                    $appSettings->youtube_url ?? null,
                    'https://github.com/gauthierlobanga',
                ]),
            ),
        ];
    }

    $routeName = request()->route()?->getName();
    $breadcrumbConfig = match ($routeName) {
        'formations.index' => ['current' => __('Formations')],
        'formations.show' => ['section' => ['name' => __('Formations'), 'url' => route('formations.index')]],
        'concours.index' => ['current' => __('Concours')],
        'concours.show' => ['section' => ['name' => __('Concours'), 'url' => route('concours.index')]],
        'posts.index' => ['current' => __('Blog')],
        'posts.show' => ['section' => ['name' => __('Blog'), 'url' => route('posts.index')]],
        'projects.index' => ['current' => __('Projets')],
        'projects.show' => ['section' => ['name' => __('Projets'), 'url' => route('projects.index')]],
        'services.index' => ['current' => __('Services')],
        'services.show' => ['section' => ['name' => __('Services'), 'url' => route('services.index')]],
        'faq' => ['current' => __('FAQ')],
        'learners.index' => ['current' => __('Apprenants')],
        'learners.show' => ['section' => ['name' => __('Apprenants'), 'url' => route('learners.index')]],
        'work-with-us' => ['current' => __('Travaillons ensemble')],
        'premium.index' => ['current' => __('Premium')],
        'assistant' => ['current' => __('Assistant carrière')],
        default => null,
    };

    $breadcrumbSchema = null;

    if ($breadcrumbConfig !== null) {
        $pageUrl = filled($seoUrl ?? null) ? $seoUrl : request()->url();
        $currentBreadcrumbName = $breadcrumbConfig['current'] ?? ($title ?? config('app.name', 'GauDev'));
        $breadcrumbItems = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => __('Accueil'),
                'item' => route('home'),
            ],
        ];

        if (isset($breadcrumbConfig['section'])) {
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => count($breadcrumbItems) + 1,
                'name' => $breadcrumbConfig['section']['name'],
                'item' => $breadcrumbConfig['section']['url'],
            ];
        }

        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => count($breadcrumbItems) + 1,
            'name' => $currentBreadcrumbName,
            'item' => $pageUrl,
        ];

        $breadcrumbSchema = [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => $breadcrumbItems,
        ];
    }

    $schemaData = is_string($schema) ? json_decode($schema, true) : $schema;
    $schemaGraph = is_array($schemaData) ? [$schemaData] : [];

    if ($routeName === 'home') {
        $homeUrl = route('home');
        $brandIconUrl = asset('pwa-512.png');
        $schemaGraph[] = [
            '@type' => 'WebSite',
            '@id' => $homeUrl . '#website',
            'name' => 'GauDev Plateforme',
            'alternateName' => ['GauDev'],
            'url' => $homeUrl,
            'description' => 'GauDev, le site de Gauthier Lobanga, développeur web full-stack spécialisé en Laravel, Livewire et Filament.',
            'publisher' => ['@id' => $homeUrl . '#organization'],
        ];
        $schemaGraph[] = [
            '@type' => 'Organization',
            '@id' => $homeUrl . '#organization',
            'name' => 'GauDev',
            'alternateName' => 'GauDev par Gauthier Lobanga',
            'url' => $homeUrl,
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $brandIconUrl,
                'contentUrl' => $brandIconUrl,
                'width' => 512,
                'height' => 512,
            ],
        ];
    }

    if ($breadcrumbSchema !== null) {
        $schemaGraph[] = $breadcrumbSchema;
    }

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => array_map(static function (array $schemaNode): array {
            unset($schemaNode['@context']);

            return $schemaNode;
        }, $schemaGraph),
    ];
@endphp

<x-seo :title="$title ?? null" :description="$seoDescription ?? null" :image="$seoImage" :url="$seoUrl ?? null" :type="$seoType ?? 'website'" :keywords="$seoKeywords ?? null"
    :robots="$robots ?? null">
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</x-seo>

@include('feed::links')

@php
    $cookieConsent = json_decode((string) request()->cookie('cookie_consent'), true);
    $analyticsConsent = is_array($cookieConsent) && ($cookieConsent['analytics'] ?? false) === true;
@endphp
<meta name="google-analytics-measurement-id" content="{{ config('services.google_analytics.measurement_id') }}">
<meta name="google-analytics-consent" content="{{ $analyticsConsent ? 'granted' : 'denied' }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="portfolio-analytics-route" content="{{ request()->route()?->getName() ?? '' }}">
<meta name="portfolio-analytics-endpoint" content="{{ route('analytics.page-performance') }}">

{{-- Favicon --}}
<link id="favicon-ico" rel="icon" type="image/x-icon"
    href="{{ \App\Support\Branding\Favicon::centralIcoUrl() }}">
<link id="favicon-16-png" rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
<link id="favicon-32-png" rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
<link id="favicon-48-png" rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
<link id="favicon-png" rel="icon" type="image/png" sizes="192x192" href="{{ asset('pwa-192.png') }}">
<link id="favicon-svg" rel="icon" type="image/svg+xml" sizes="any" href="{{ $faviconUrl }}"
    data-favicon-href="{{ $faviconUrl }}">
<link id="apple-touch-icon" rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
<style>
    /* removed overflow-x: hidden to allow position: sticky to work */
    .glass-panel {
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
    }

    [x-cloak] {
        display: none !important;
    }

    .no-transition,
    .no-transition * {
        transition: none !important;
    }

    /* Livewire View Transition styles for `content` group and types forward/backward */
    ::view-transition-old(content) {
        animation: 300ms ease-out both slide-out-left;
    }

    ::view-transition-new(content) {
        animation: 300ms ease-in both slide-in-right;
    }

    html:active-view-transition-type(forward) {
        &::view-transition-old(content) {
            animation: 300ms ease-out both slide-out-left;
        }

        &::view-transition-new(content) {
            animation: 300ms ease-in both slide-in-right;
        }
    }

    html:active-view-transition-type(backward) {
        &::view-transition-old(content) {
            animation: 300ms ease-out both slide-out-right;
        }

        &::view-transition-new(content) {
            animation: 300ms ease-in both slide-in-left;
        }
    }

    @keyframes slide-out-left {
        from {
            transform: translateX(0);
            opacity: 1;
        }

        to {
            transform: translateX(-100%);
            opacity: 0;
        }
    }

    @keyframes slide-in-right {
        from {
            transform: translateX(100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slide-out-right {
        from {
            transform: translateX(0);
            opacity: 1;
        }

        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }

    @keyframes slide-in-left {
        from {
            transform: translateX(-100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
</style>

@fonts
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link
    href="https://fonts.googleapis.com/css2?family=Albert+Sans:ital,wght@0,100..900;1,100..900&family=Outfit:wght@100..900&display=optional"
    rel="stylesheet">
@if (request()->routeIs('questions.index', 'work-with-us'))
    @filamentStyles
@endif
@vite(['resources/css/app.css', 'resources/js/app.js'])
@if (request()->routeIs('questions.index', 'work-with-us'))
    @vite('resources/css/filament-components.css')
@endif
@fluxAppearance
@livewireStyles
@stack('styles')

<style>
    /* Disable page scroll when `.no-scroll` is applied */
    .no-scroll,
    .no-scroll body {
        overflow: hidden !important;
        height: 100% !important;
        width: 100% !important;
        position: static !important;
    }
</style>

<script>
    (function() {
        const KEY = 'preserveScrollY';

        // Only act when the clicked actionable element (anchor/button) itself
        // has the data-preserve-scroll attribute. This avoids capturing clicks
        // inside sections that happen to carry the attribute on a parent.
        document.addEventListener('click', function(e) {
            // Find the actionable element the user actually clicked (anchor or button)
            const actionable = e.target.closest('a[href], button[type="button"], [role="button"]');
            if (!actionable) return;

            if (!actionable.hasAttribute('data-preserve-scroll')) return;

            // If this is a programmatic click triggered by the view-transition flow,
            // allow the default action to proceed (do nothing).
            if (actionable.dataset.vtPending === '1') {
                delete actionable.dataset.vtPending;
                return;
            }

            // Only handle same-origin links (external links should behave normally)
            if (actionable.tagName.toLowerCase() === 'a') {
                const href = actionable.getAttribute('href') || '';
                if (/^\w+:\/\//.test(href)) {
                    try {
                        const url = new URL(href, location.href);
                        if (url.origin !== location.origin) return; // external
                    } catch (err) {
                        // if URL parse fails, allow default
                    }
                }
            }

            e.preventDefault();

            const href = actionable.getAttribute('href');
            try {
                sessionStorage.setItem(KEY, String(window.scrollY || window.pageYOffset || 0));
            } catch (err) {
                // ignore storage errors
            }

            // lock scrolling visually while transitioning
            document.documentElement.classList.add('no-scroll');

            const navigate = () => {
                try {
                    // Mark as pending so our handler ignores the programmatic click
                    actionable.dataset.vtPending = '1';
                    // Trigger the native click event so Livewire's wire:navigate handlers
                    // (if present) will receive it and perform their client-side navigation.
                    // Using a timeout lets the dataset flag set before the event fires.
                    setTimeout(() => actionable.click(), 0);
                } catch (err) {
                    // Fallback to full navigation
                    if (href) window.location.href = href;
                }
            };

            if (typeof document.startViewTransition === 'function') {
                try {
                    document.startViewTransition(() => {
                        navigate();
                    });
                } catch (err) {
                    navigate();
                }
            } else {
                navigate();
            }
        }, true);

        // On page load, restore scroll position if present and remove the lock
        window.addEventListener('DOMContentLoaded', function() {
            try {
                const v = sessionStorage.getItem(KEY);
                if (v !== null) {
                    const y = parseInt(v, 10) || 0;
                    // Use setTimeout to wait for layout to stabilize if needed
                    setTimeout(() => {
                        window.scrollTo({
                            top: y,
                            left: 0,
                            behavior: 'auto'
                        });
                        window.dispatchEvent(new Event('scroll'));
                        try {
                            sessionStorage.removeItem(KEY);
                        } catch (e) {}
                    }, 5);
                }
            } catch (err) {
                // ignore
            }

            // Ensure lock is removed after load
            document.documentElement.classList.remove('no-scroll');
        });
    })();
</script>
