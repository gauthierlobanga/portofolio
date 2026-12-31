@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'url' => null,
    'type' => 'website',
    'keywords' => null,
    'robots' => null,
])

@php
    // Application global name
    try {
        $appName = app(\App\Settings\SettingApp::class)->name;
    } catch (\Throwable) {
        $appName = null;
    }
    $appName = $appName ?: config('app.name', 'GauDev');

    // Keep a useful title on routed pages that do not define one themselves.
    $routeTitle = match (request()->route()?->getName()) {
        'services.index' => 'Services',
        'services.show' => 'Service',
        'projects.index' => 'Projets',
        'projects.show' => 'Projet',
        'skill' => 'Compétences',
        'formations.index' => 'Formations',
        'formations.show' => 'Formation',
        'posts.index' => 'Articles',
        'posts.show' => 'Article',
        'learners.index' => 'Communauté des apprenants',
        'learners.show' => 'Profil apprenant',
        'formateurs.index' => 'Nos formateurs',
        'formateurs.show' => 'Profil formateur',
        'contact' => 'Contact',
        'support' => 'Contact',
        'gallery' => 'Galerie',
        'home' => 'Accueil',
        'about' => 'À propos',
        'work-with-us' => 'Travaillons ensemble',
        'help.center' => 'Centre d’aide',
        'faq' => 'Questions fréquentes',
        'community' => 'Communauté',
        'concours.index' => 'Concours',
        'concours.leaderboard' => 'Classement des concours',
        'concours.show' => 'Détail du concours',
        'premium.index' => 'Abonnement Premium',
        'legal' => 'Mentions légales',
        'privacy' => 'Politique de confidentialité',
        'terms' => 'Conditions d’utilisation',
        'cookies' => 'Politique relative aux cookies',
        'search' => 'Recherche',
        'assistant' => 'Assistant GauDev',
        default => null,
    };

    // Specific page titles take precedence over route defaults.
    $pageName = filled($title) ? $title : $routeTitle;
    $pageTitle = filled($pageName) ? $pageName . ' - ' . $appName : $appName;

    // Description processing
    $defaultDescription = 'GauDev, le site de Gauthier Lobanga, développeur web full-stack spécialisé en Laravel, Livewire, Filament et applications modernes.';
    $routeDescription = match (request()->route()?->getName()) {
        'community' => 'Échangez avec la communauté GauDev, partagez vos connaissances et retrouvez les espaces liés aux formations.',
        'formateurs.index' => 'Découvrez les formateurs GauDev, leurs domaines d’expertise, leurs compétences et leur approche pédagogique.',
        'formateurs.show' => 'Découvrez le parcours, les domaines d’expertise et les compétences de ce formateur GauDev.',
        'concours.index' => 'Découvrez les concours GauDev, leurs défis, les modalités de participation et les prochaines échéances.',
        'concours.leaderboard' => 'Consultez le classement public des concours GauDev et suivez les résultats publiés.',
        'premium.index' => 'Découvrez les avantages de l’abonnement Premium GauDev et choisissez les services adaptés à votre parcours.',
        'help.center' => 'Trouvez des réponses, des guides et de l’aide pour utiliser les services de la plateforme GauDev.',
        'work-with-us' => 'Présentez votre projet et découvrez comment collaborer avec GauDev.',
        'gallery' => 'Découvrez les réalisations, événements et moments de la communauté GauDev.',
        'legal' => 'Consultez les informations légales relatives au site et aux services GauDev.',
        'privacy' => 'Découvrez comment GauDev traite et protège les données personnelles.',
        'terms' => 'Consultez les conditions d’utilisation des services et contenus GauDev.',
        'cookies' => 'Découvrez comment GauDev utilise les cookies et comment gérer vos préférences.',
        default => $defaultDescription,
    };
    $pageDescription = filled($description) ? strip_tags($description) : $routeDescription;
    $pageDescription = Str::limit($pageDescription, 160);

    $isPrivateOrTransientRoute = request()->routeIs(
        'dashboard',
        'dashboard.*',
        'trainer.*',
        'notifications',
        'notifications.*',
        'questions.*',
        'assessments.*',
        'formations.registration',
        'formations.suivi',
        'formations.learn',
        'formations.projects.show',
        'formations.certificates.*',
        'certificates.*',
        'payments.*',
        'events.access',
        'events.ics',
        'announcements.registration.*',
        'announcements.register',
        'newsletter.confirm',
        'newsletter.preferences*',
        'newsletter.track.*',
        'newsletter.unsubscribe*',
        'campus.group-invitations.*',
        'campus.groups.*',
        'community.mentions.search',
        'concours.exam.start',
        'concours.results',
        'posts.preview',
        'search',
        'assistant',
        'pwa.offline'
    ) || request()->is(
        'login',
        'register',
        'forgot-password',
        'reset-password/*',
        'email/verify*',
        'two-factor-challenge',
        'admin/*',
        'certificats/*',
        'verification*',
        'dashboard*',
        'trainer/*',
        'notifications*',
        'paiements/*',
        'announcements/*/register/*',
        'announcements/registration/*',
        'events/*/access/*',
        'events/*/ics',
        'newsletter/confirm/*',
        'newsletter/preferences/*',
        'newsletter/track/*',
        'newsletter/unsubscribe/*',
        'search',
        'assistant',
        'offline',
        'settings*',
        'user/*',
        'passkeys/*',
        'filament/*',
        'pulse*',
        'questions-reponses'
    );
    $pageRobots = filled($robots)
        ? $robots
        : ($isPrivateOrTransientRoute
            ? 'noindex, nofollow'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1');

    // Image processing
    try {
        $defaultImage = app(\App\Settings\SettingApp::class)->navbarLogoUrl() ?: asset('images/logo-app.svg');
    } catch (\Throwable) {
        $defaultImage = asset('images/logo-app.svg');
    }
    $pageImage = filled($image) ? $image : $defaultImage;

    // URL processing
    $pageUrl = filled($url)
        ? $url
        : (request()->routeIs('support') ? route('contact') : request()->url());
@endphp

<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">
<meta name="application-name" content="{{ $appName }}">
@if($keywords)
<meta name="keywords" content="{{ is_array($keywords) ? implode(', ', $keywords) : $keywords }}">
@endif
<link rel="canonical" href="{{ $pageUrl }}">

{{-- Advanced SEO & Crawling --}}
<meta name="robots" content="{{ $pageRobots }}">
<meta name="portfolio-analytics-seo-scope" content="{{ $isPrivateOrTransientRoute ? 'private' : 'public' }}">
<meta name="author" content="{{ $appName }}">
<meta name="publisher" content="{{ $appName }}">
<meta name="theme-color" content="#0b1712">
<meta name="color-scheme" content="light dark">

{{-- Open Graph / Facebook --}}
<meta property="og:type" content="{{ $type }}">
<meta property="og:url" content="{{ $pageUrl }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:image" content="{{ $pageImage }}">
<meta property="og:image:alt" content="{{ $pageTitle }} — {{ $appName }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:site_name" content="GauDev Plateforme">
<meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">

{{-- Twitter --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:url" content="{{ $pageUrl }}">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $pageDescription }}">
<meta name="twitter:image" content="{{ $pageImage }}">
<meta name="twitter:image:alt" content="{{ $pageTitle }} — {{ $appName }}">
@php
    try {
        $twitterHandle = app(\App\Settings\SettingApp::class)->x_url;
        if ($twitterHandle) {
            $handle = '@' . basename(parse_url($twitterHandle, PHP_URL_PATH));
            echo '<meta name="twitter:site" content="' . $handle . '">' . PHP_EOL;
            echo '<meta name="twitter:creator" content="' . $handle . '">' . PHP_EOL;
        }
    } catch (\Throwable $e) {}
@endphp

{{-- On injecte n'importe quel code Schema.org JSON-LD additionnel --}}
{{ $slot ?? '' }}
