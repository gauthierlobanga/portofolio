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
        'contact' => 'Contact',
        'gallery' => 'Galerie',
        'search' => 'Recherche',
        'assistant' => 'Assistant GauDev',
        default => null,
    };

    // Specific page titles take precedence over route defaults.
    $pageName = filled($title) ? $title : $routeTitle;
    $pageTitle = filled($pageName) ? $pageName . ' - ' . $appName : $appName;

    // Description processing
    $defaultDescription = 'GauDev, le site de Gauthier Lobanga, développeur web full-stack spécialisé en Laravel, Livewire, Filament et applications modernes.';
    $pageDescription = filled($description) ? strip_tags($description) : $defaultDescription;
    $pageDescription = Str::limit($pageDescription, 160);

    // Image processing
    try {
        $defaultImage = app(\App\Settings\SettingApp::class)->navbarLogoUrl() ?: asset('images/logo-app.svg');
    } catch (\Throwable) {
        $defaultImage = asset('images/logo-app.svg');
    }
    $pageImage = filled($image) ? $image : $defaultImage;

    // URL processing
    $pageUrl = filled($url) ? $url : request()->url();
@endphp

<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">
@if($keywords)
<meta name="keywords" content="{{ is_array($keywords) ? implode(', ', $keywords) : $keywords }}">
@endif
<link rel="canonical" href="{{ $pageUrl }}">

{{-- Advanced SEO & Crawling --}}
<meta name="robots" content="{{ $robots ?? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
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
<meta property="og:site_name" content="{{ $appName }}">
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
