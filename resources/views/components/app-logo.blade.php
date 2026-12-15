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
    $logoSize = $variant === 'footer' ? 'h-10 w-auto max-w-full' : 'h-11 w-auto max-w-full';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 sm:gap-3']) }}>
    @if ($animated)
        <x-brand.animated-logo :variant="$variant" :label="$appName" :intro="$intro"
            class="{{ $logoSize }}" />
    @elseif (filled($lightLogoUrl) || filled($darkLogoUrl))
        @if ($lightLogoUrl !== $darkLogoUrl)
            <img src="{{ $lightLogoUrl ?? $darkLogoUrl }}" alt="{{ $appName }}"
                class="{{ $logoSize }} object-contain dark:hidden" />
            <img src="{{ $darkLogoUrl ?? $lightLogoUrl }}" alt="{{ $appName }}"
                class="{{ $logoSize }} hidden object-contain dark:block" />
        @else
            <img src="{{ $lightLogoUrl ?? $darkLogoUrl }}" alt="{{ $appName }}" class="{{ $logoSize }} object-contain" />
        @endif
    @else
        <x-brand.animated-logo :variant="$variant" :label="$appName" intro="none" class="{{ $logoSize }}" />
    @endif
</div>
