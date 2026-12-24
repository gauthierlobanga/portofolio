@php
    $settings = app(\App\Settings\SettingApp::class);
    $lightLogoUrl = $settings->navbarLogoLightUrl();
    $darkLogoUrl = $settings->navbarLogoDarkUrl();
@endphp

@if ($lightLogoUrl !== $darkLogoUrl)
    <img src="{{ $lightLogoUrl ?? $darkLogoUrl ?? asset('images/logo-app.svg') }}" alt="{{ $settings->name ?: config('app.name') }}" {{ $attributes->merge(['class' => 'h-16 w-auto object-contain dark:hidden']) }} />
    <img src="{{ $darkLogoUrl ?? $lightLogoUrl ?? asset('images/logo-app.svg') }}" alt="{{ $settings->name ?: config('app.name') }}" {{ $attributes->merge(['class' => 'hidden h-16 w-auto object-contain dark:block']) }} />
@else
    <img src="{{ $lightLogoUrl ?? asset('images/logo-app.svg') }}" alt="{{ $settings->name ?: config('app.name') }}" {{ $attributes->merge(['class' => 'h-16 w-auto object-contain']) }} />
@endif
