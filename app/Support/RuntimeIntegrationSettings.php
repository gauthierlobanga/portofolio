<?php

namespace App\Support;

use App\Settings\IntegrationSecrets;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class RuntimeIntegrationSettings
{
    /** @var array<string, array<string, string>> */
    private const AI_PROVIDER_CREDENTIALS = [
        'anthropic' => ['key' => 'ai.providers.anthropic.key'],
        'azure' => ['key' => 'ai.providers.azure.key'],
        'bedrock' => [
            'key' => 'ai.providers.bedrock.key',
            'access_key_id' => 'ai.providers.bedrock.access_key_id',
            'secret_access_key' => 'ai.providers.bedrock.secret_access_key',
            'session_token' => 'ai.providers.bedrock.session_token',
        ],
        'cohere' => ['key' => 'ai.providers.cohere.key'],
        'deepseek' => ['key' => 'ai.providers.deepseek.key'],
        'eleven' => ['key' => 'ai.providers.eleven.key'],
        'gemini' => ['key' => 'ai.providers.gemini.key'],
        'groq' => ['key' => 'ai.providers.groq.key'],
        'jina' => ['key' => 'ai.providers.jina.key'],
        'mistral' => ['key' => 'ai.providers.mistral.key'],
        'ollama' => ['key' => 'ai.providers.ollama.key'],
        'openai' => ['key' => 'ai.providers.openai.key'],
        'openai-compatible' => ['key' => 'ai.providers.openai-compatible.key'],
        'openrouter' => ['key' => 'ai.providers.openrouter.key'],
        'voyageai' => ['key' => 'ai.providers.voyageai.key'],
        'xai' => ['key' => 'ai.providers.xai.key'],
    ];

    public function apply(?IntegrationSecrets $settings = null): bool
    {
        if (! $this->shouldApplyCredentialsInCurrentProcess()) {
            return false;
        }

        if (! $this->settingsTableExists()) {
            return false;
        }

        $credentials = ($settings ?? app(IntegrationSecrets::class))->credentials;

        foreach (self::AI_PROVIDER_CREDENTIALS as $provider => $fields) {
            foreach ($fields as $field => $configPath) {
                config([$configPath => data_get($credentials, "ai.providers.{$provider}.{$field}")]);
            }
        }

        config([
            'ai.default' => data_get(
                $credentials,
                'runtime.ai.default',
                config('ai.default', 'openai'),
            ),
        ]);

        foreach ([
            'ai.providers.ollama.url' => 'runtime.ai.providers.ollama.url',
            'ai.providers.ollama.models.text.default' => 'runtime.ai.providers.ollama.models.text.default',
            'ai.providers.openrouter.models.text.default' => 'runtime.ai.providers.openrouter.models.text.default',
        ] as $configPath => $credentialPath) {
            $value = data_get($credentials, $credentialPath);

            if (is_string($value) && trim($value) !== '') {
                config([$configPath => trim($value)]);
            }
        }

        $this->applyBroadcastCredentials($credentials);
        $this->applyServiceCredentials($credentials);
        $this->applyMailCredentials($credentials);
        $this->applyAwsCredentials($credentials);
        $this->applySocialiteCredentials($credentials);
        $this->applyRedisCredentials($credentials);

        if ($this->appHasResolved('Laravel\\Ai\\AiManager')) {
            app('Laravel\\Ai\\AiManager')->forgetInstance(array_keys(self::AI_PROVIDER_CREDENTIALS));
        }

        if ($this->appHasResolved('broadcast')) {
            app('broadcast')->forgetDrivers();
        }

        if ($this->appHasResolved('mail.manager')) {
            app('mail.manager')->purge();
        }

        if ($this->appHasResolved('filesystem')) {
            app('filesystem')->forgetDisk('s3');
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function storedCredentials(): array
    {
        if (! $this->settingsTableExists()) {
            return [];
        }

        return app(IntegrationSecrets::class)->credentials;
    }

    /**
     * @return array{enabled: bool, driver: ?string, key: ?string, host: ?string, port: int, scheme: string, cluster: ?string}
     */
    public function publicBroadcastConfiguration(): array
    {
        $driver = (string) config('broadcasting.default');
        $supportedDriver = in_array($driver, ['pusher', 'reverb'], true) ? $driver : null;
        $connection = $supportedDriver ? config("broadcasting.connections.{$supportedDriver}", []) : [];
        $key = $connection['key'] ?? null;
        $cluster = $supportedDriver === 'pusher' ? ($connection['options']['cluster'] ?? null) : null;
        $enabled = is_string($key)
            && $key !== ''
            && ($supportedDriver !== 'pusher' || (is_string($cluster) && $cluster !== ''));
        $host = $connection['options']['host'] ?? null;

        if ($supportedDriver === 'pusher'
            && is_string($host)
            && preg_match('/^api-[a-z0-9-]+\.pusher\.com$/i', $host) === 1) {
            $host = null;
        }

        return [
            'enabled' => $enabled,
            'driver' => $enabled ? $supportedDriver : null,
            'key' => $enabled ? $key : null,
            'host' => is_string($host) && $host !== '' ? $host : null,
            'port' => (int) ($connection['options']['port'] ?? 443),
            'scheme' => (string) ($connection['options']['scheme'] ?? 'https'),
            'cluster' => is_string($cluster) && $cluster !== '' ? $cluster : null,
        ];
    }

    /** @param array<string, mixed> $credentials */
    public function applyBroadcastCredentials(array $credentials): void
    {
        $reverbConfigured = filled(data_get($credentials, 'reverb.app_id'))
            && filled(data_get($credentials, 'reverb.app_key'))
            && filled(data_get($credentials, 'reverb.app_secret'));
        $pusherCluster = data_get($credentials, 'runtime.broadcasting.connections.pusher.options.cluster')
            ?: config('broadcasting.connections.pusher.options.cluster');
        $pusherConfigured = filled(data_get($credentials, 'broadcasting.pusher.app_id'))
            && filled(data_get($credentials, 'broadcasting.pusher.key'))
            && filled(data_get($credentials, 'broadcasting.pusher.secret'))
            && filled($pusherCluster);
        $ablyConfigured = filled(data_get($credentials, 'broadcasting.ably.key'));
        $requestedConnection = (string) data_get(
            $credentials,
            'runtime.services.broadcast_connection',
            config('services.broadcast_connection') ?: 'log',
        );
        $connectionIsConfigured = match ($requestedConnection) {
            'reverb' => $reverbConfigured,
            'pusher' => $pusherConfigured,
            'ably' => $ablyConfigured,
            'log', 'null' => true,
            default => false,
        };

        config([
            'broadcasting.default' => $connectionIsConfigured
                ? $requestedConnection
                : 'log',
        ]);

        $reverbHost = data_get($credentials, 'runtime.broadcasting.connections.reverb.options.host');
        $reverbPort = data_get($credentials, 'runtime.broadcasting.connections.reverb.options.port');
        $reverbScheme = data_get($credentials, 'runtime.broadcasting.connections.reverb.options.scheme');
        $pusherHost = data_get($credentials, 'runtime.broadcasting.connections.pusher.options.host');
        $pusherPort = data_get($credentials, 'runtime.broadcasting.connections.pusher.options.port');

        if (filled($reverbHost)) {
            config(['broadcasting.connections.reverb.options.host' => $reverbHost]);
            config(['reverb.apps.apps.0.options.host' => $reverbHost]);
            config(['reverb.servers.reverb.hostname' => $reverbHost]);
        }

        if (is_numeric($reverbPort)) {
            config(['broadcasting.connections.reverb.options.port' => (int) $reverbPort]);
            config(['reverb.apps.apps.0.options.port' => (int) $reverbPort]);
        }

        if (in_array($reverbScheme, ['http', 'https'], true)) {
            config([
                'broadcasting.connections.reverb.options.scheme' => $reverbScheme,
                'broadcasting.connections.reverb.options.useTLS' => $reverbScheme === 'https',
                'reverb.apps.apps.0.options.scheme' => $reverbScheme,
                'reverb.apps.apps.0.options.useTLS' => $reverbScheme === 'https',
            ]);
        }

        if (filled($pusherCluster)) {
            $pusherHostIsCustom = filled($pusherHost)
                && (! is_string($pusherHost) || preg_match('/^api-[a-z0-9-]+\.pusher\.com$/i', $pusherHost) !== 1);

            config([
                'broadcasting.connections.pusher.options.cluster' => $pusherCluster,
                'broadcasting.connections.pusher.options.host' => $pusherHostIsCustom
                    ? $pusherHost
                    : "api-{$pusherCluster}.pusher.com",
                'broadcasting.connections.pusher.options.port' => is_numeric($pusherPort)
                    ? (int) $pusherPort
                    : 443,
                'broadcasting.connections.pusher.options.scheme' => 'https',
                'broadcasting.connections.pusher.options.encrypted' => true,
                'broadcasting.connections.pusher.options.useTLS' => true,
            ]);
        }

        foreach (['app_id', 'key', 'secret'] as $field) {
            $credentialField = match ($field) {
                'key' => 'app_key',
                'secret' => 'app_secret',
                default => 'app_id',
            };
            $value = data_get($credentials, "reverb.{$credentialField}");
            config(["broadcasting.connections.reverb.{$field}" => $value]);
            config(["reverb.apps.apps.0.{$field}" => $value]);
        }

        foreach (['key', 'secret', 'app_id'] as $field) {
            config(["broadcasting.connections.pusher.{$field}" => data_get($credentials, "broadcasting.pusher.{$field}")]);
        }

        config(['broadcasting.connections.ably.key' => data_get($credentials, 'broadcasting.ably.key')]);
    }

    /** @param array<string, mixed> $credentials */
    private function applyServiceCredentials(array $credentials): void
    {
        config([
            'services.web_risk.enabled' => (bool) data_get(
                $credentials,
                'runtime.web_risk.enabled',
                config('services.web_risk.enabled', false),
            ),
            'services.web_risk.runtime_api_key' => data_get($credentials, 'security.web_risk_api_key'),
            'services.google_maps.embed_api_key' => data_get($credentials, 'maps.google_maps_embed_api_key'),
        ]);

        $runtimeCredentials = [
            'services.judge0.api_key' => data_get($credentials, 'judge0.api_key'),
            'services.postmark.key' => data_get($credentials, 'mail.postmark_api_key'),
            'services.resend.key' => data_get($credentials, 'mail.resend_api_key'),
            'services.ses.key' => data_get($credentials, 'aws.access_key_id'),
            'services.ses.secret' => data_get($credentials, 'aws.secret_access_key'),
            'services.slack.notifications.bot_user_oauth_token' => data_get($credentials, 'slack.bot_user_oauth_token'),
            'services.pusher_beams.instance_id' => data_get($credentials, 'pusher_beams.instance_id'),
            'services.pusher_beams.secret_key' => data_get($credentials, 'pusher_beams.secret_key'),
            'services.twilio.account_sid' => data_get($credentials, 'twilio.account_sid'),
            'services.twilio.auth_token' => data_get($credentials, 'twilio.auth_token'),
            'services.twilio.sms_from' => data_get($credentials, 'twilio.sms_from'),
            'services.twilio.sms_messaging_service_sid' => data_get($credentials, 'twilio.sms_messaging_service_sid'),
            'services.twilio.whatsapp_from' => data_get($credentials, 'twilio.whatsapp_from'),
            'services.twilio.whatsapp_content_sid' => data_get($credentials, 'twilio.whatsapp_content_sid'),
            'world.maxmind_license_key' => data_get($credentials, 'maxmind.license_key'),
        ];

        foreach ($runtimeCredentials as $path => $value) {
            if (filled($value)) {
                config([$path => $value]);
            }
        }

        $runtimeMeasurementId = data_get($credentials, 'runtime.google_analytics.measurement_id');

        if (is_string($runtimeMeasurementId)) {
            config(['services.google_analytics.measurement_id' => trim($runtimeMeasurementId) ?: null]);
        }
    }

    /** @param array<string, mixed> $credentials */
    private function applyMailCredentials(array $credentials): void
    {
        $runtimeValues = [
            'mail.default' => data_get($credentials, 'runtime.mail.default'),
            'mail.mailers.smtp.host' => data_get($credentials, 'runtime.mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => data_get($credentials, 'runtime.mail.mailers.smtp.port'),
            'mail.mailers.smtp.scheme' => data_get($credentials, 'runtime.mail.mailers.smtp.scheme'),
            'mail.from.address' => data_get($credentials, 'runtime.mail.from.address'),
            'mail.from.name' => data_get($credentials, 'runtime.mail.from.name'),
        ];

        foreach ($runtimeValues as $path => $value) {
            if (filled($value)) {
                config([$path => $value]);
            }
        }

        $smtpCredentials = [
            'mail.mailers.smtp.username' => data_get($credentials, 'mail.smtp_username'),
            'mail.mailers.smtp.password' => data_get($credentials, 'mail.smtp_password'),
            'mail.mailers.smtp.url' => data_get($credentials, 'mail.smtp_url'),
        ];

        foreach ($smtpCredentials as $path => $value) {
            if (filled($value)) {
                config([$path => $value]);
            }
        }
    }

    /** @param array<string, mixed> $credentials */
    private function applyAwsCredentials(array $credentials): void
    {
        $accessKey = data_get($credentials, 'aws.access_key_id');
        $secretKey = data_get($credentials, 'aws.secret_access_key');
        $sessionToken = data_get($credentials, 'aws.session_token');

        config([
            'ai.providers.bedrock.access_key_id' => $accessKey,
            'ai.providers.bedrock.secret_access_key' => $secretKey,
            'ai.providers.bedrock.session_token' => $sessionToken,
            'filesystems.disks.s3.key' => $accessKey,
            'filesystems.disks.s3.secret' => $secretKey,
            'queue.connections.sqs.key' => $accessKey,
            'queue.connections.sqs.secret' => $secretKey,
            'cache.stores.dynamodb.key' => $accessKey,
            'cache.stores.dynamodb.secret' => $secretKey,
        ]);
    }

    /** @param array<string, mixed> $credentials */
    private function applySocialiteCredentials(array $credentials): void
    {
        foreach (['google', 'github', 'facebook', 'instagram', 'microsoft'] as $provider) {
            $clientId = data_get($credentials, "socialite.providers.{$provider}.client_id");
            $clientSecret = data_get($credentials, "socialite.providers.{$provider}.client_secret");
            $defaultRedirect = rtrim((string) config('app.url'), '/')."/auth/{$provider}/callback";
            $redirect = data_get($credentials, "runtime.socialite.providers.{$provider}.redirect");
            $redirect = filled($redirect) ? $redirect : $defaultRedirect;
            $hasCredentials = filled($clientId) && filled($clientSecret);
            $isEnabled = data_get($credentials, "runtime.socialite.providers.{$provider}.enabled");
            $isEnabled = $hasCredentials && ($isEnabled === null || (bool) $isEnabled);

            config([
                "socialite.providers.{$provider}.client_id" => $clientId,
                "socialite.providers.{$provider}.client_secret" => $clientSecret,
                "socialite.providers.{$provider}.redirect" => $redirect,
                "socialite.providers.{$provider}.enabled" => $isEnabled,
                "services.{$provider}.client_id" => $clientId,
                "services.{$provider}.client_secret" => $clientSecret,
                "services.{$provider}.redirect" => $redirect,
            ]);
        }
    }

    /** @param array<string, mixed> $credentials */
    private function applyRedisCredentials(array $credentials): void
    {
        $url = data_get($credentials, 'infrastructure.redis_url');
        $password = data_get($credentials, 'infrastructure.redis_password');

        config([
            'database.redis.default.url' => $url,
            'database.redis.default.password' => $password,
            'database.redis.cache.url' => $url,
            'database.redis.cache.password' => $password,
            'cache.stores.memcached.sasl.0' => data_get($credentials, 'infrastructure.memcached_username'),
            'cache.stores.memcached.sasl.1' => data_get($credentials, 'infrastructure.memcached_password'),
            'reverb.servers.reverb.scaling.server.password' => $password,
        ]);
    }

    private function appHasResolved(string $abstract): bool
    {
        return app()->resolved($abstract);
    }

    private function shouldApplyCredentialsInCurrentProcess(): bool
    {
        if (! app()->runningInConsole() || app()->environment('testing')) {
            return true;
        }

        return app()->runningConsoleCommand(
            'queue:work',
            'queue:listen',
            'reverb:start',
            'reverb:restart',
            'schedule:run',
            'schedule:work',
            'octane:start',
        );
    }

    private function settingsTableExists(): bool
    {
        try {
            return Schema::hasTable(config('settings.repositories.database.table') ?? 'settings');
        } catch (Throwable) {
            return false;
        }
    }
}
