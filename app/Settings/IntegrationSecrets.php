<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class IntegrationSecrets extends Settings
{
    public array $credentials = [];

    public static function encrypted(): array
    {
        return ['credentials'];
    }

    public static function group(): string
    {
        return 'integration_secrets';
    }
}
