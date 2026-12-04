<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Laravel\Reverb\Application;
use Laravel\Reverb\Contracts\ApplicationProvider;
use Laravel\Reverb\Exceptions\InvalidApplication;

final class DatabaseReverbApplicationProvider implements ApplicationProvider
{
    /** @return Collection<int, Application> */
    public function all(): Collection
    {
        $application = $this->configuredApplication();

        return $application ? collect([$application]) : collect();
    }

    public function findById(string $id): Application
    {
        $application = $this->configuredApplication();

        if (! $application || ! hash_equals($application->id(), $id)) {
            throw new InvalidApplication;
        }

        return $application;
    }

    public function findByKey(string $key): Application
    {
        $application = $this->configuredApplication();

        if (! $application || ! hash_equals($application->key(), $key)) {
            throw new InvalidApplication;
        }

        return $application;
    }

    private function configuredApplication(): ?Application
    {
        $credentials = app(RuntimeIntegrationSettings::class)->storedCredentials();
        $appId = data_get($credentials, 'reverb.app_id');
        $appKey = data_get($credentials, 'reverb.app_key');
        $appSecret = data_get($credentials, 'reverb.app_secret');

        if (! is_string($appId) || $appId === '' || ! is_string($appKey) || $appKey === '' || ! is_string($appSecret) || $appSecret === '') {
            return null;
        }

        $config = config('reverb.apps.apps.0', []);

        return new Application(
            $appId,
            $appKey,
            $appSecret,
            (int) ($config['ping_interval'] ?? 60),
            (int) ($config['activity_timeout'] ?? 30),
            (array) ($config['allowed_origins'] ?? []),
            (int) ($config['max_message_size'] ?? 10_000),
            isset($config['max_connections']) ? (int) $config['max_connections'] : null,
            (string) ($config['accept_client_events_from'] ?? 'members'),
            isset($config['rate_limiting']) && is_array($config['rate_limiting']) ? $config['rate_limiting'] : null,
            (array) ($config['options'] ?? []),
            (int) ($config['max_channels_per_connection'] ?? 1000),
        );
    }
}
