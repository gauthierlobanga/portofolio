<?php

namespace Gaudev\FilamentPhoneInput;

use Illuminate\Support\ServiceProvider;

class PhoneInputServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-phone-input.php', 'filament-phone-input');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-phone-input');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-phone-input');

        $this->publishes([
            __DIR__.'/../config/filament-phone-input.php' => config_path('filament-phone-input.php'),
        ], 'filament-phone-input-config');
    }
}
