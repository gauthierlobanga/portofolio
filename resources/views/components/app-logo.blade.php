@props([
    'sidebar' => false,
    'variant' => 'navbar',
    'animated' => false,
    'intro' => null,
])

@php
    $settings = app(\App\Settings\SettingApp::class);
    $lightLogoUrl = $variant === 'footer' ? $settings->footerLogoLightUrl() : $settings->navbarLogoLightUrl();
    $darkLogoUrl = $variant === 'footer' ? $settings->footerLogoDarkUrl() : $settings->navbarLogoDarkUrl();
    $appName = $settings->name ?: config('app.name');
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 sm:gap-3']) }}>
    @if ($animated)
        <x-brand.animated-logo :variant="$variant" :label="$appName" :intro="$intro"
            class="{{ $variant === 'footer' ? 'h-10 w-auto' : 'h-11 w-auto' }}" />
    @elseif ($lightLogoUrl !== $darkLogoUrl)
        <img src="{{ $lightLogoUrl ?? $darkLogoUrl ?? asset('images/logo-app.svg') }}" alt="{{ $appName }}"
            class="h-12 w-auto object-contain dark:hidden" />
        <img src="{{ $darkLogoUrl ?? $lightLogoUrl ?? asset('images/logo-app.svg') }}" alt="{{ $appName }}"
            class="hidden h-12 w-auto object-contain dark:block" />
    @else
        <img src="{{ $lightLogoUrl ?? asset('images/logo-app.svg') }}" alt="{{ $appName }}"
            class="h-12 w-auto object-contain" />
    @endif
</div>
