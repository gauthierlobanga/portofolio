<?php

namespace App\Services;

use App\Models\User;
use App\Support\RuntimeIntegrationSettings;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class PusherBeamsService
{
    private const int AUTH_TOKEN_LIFETIME_SECONDS = 86400;

    public function __construct(private RuntimeIntegrationSettings $integrationSettings) {}

    /** @return array{enabled: bool, instance_id: ?string} */
    public function publicConfiguration(): array
    {
        $credentials = $this->credentials();

        return [
            'enabled' => $credentials !== null,
            'instance_id' => $credentials['instance_id'] ?? null,
        ];
    }

    public function isConfigured(): bool
    {
        return $this->credentials() !== null;
    }

    /** @return array{token: string} */
    public function tokenForUser(User $user): array
    {
        $credentials = $this->credentialsOrFail();
        $userId = (string) $user->getAuthIdentifier();

        if ($userId === '' || mb_strlen($userId) > 164) {
            throw new RuntimeException('L’identifiant utilisateur ne peut pas être signé par Beams.');
        }

        return [
            'token' => JWT::encode([
                'iss' => "https://{$credentials['instance_id']}.pushnotifications.pusher.com",
                'sub' => $userId,
                'exp' => time() + self::AUTH_TOKEN_LIFETIME_SECONDS,
            ], $credentials['secret_key'], 'HS256'),
        ];
    }

    /** @param array<string, mixed> $metadata */
    public function publishToUser(User $user, string $title, string $body, ?string $url, array $metadata = []): void
    {
        $credentials = $this->credentialsOrFail();
        $userId = (string) $user->getAuthIdentifier();

        if ($userId === '' || mb_strlen($userId) > 164) {
            throw new RuntimeException('L’identifiant utilisateur ne peut pas être publié auprès de Beams.');
        }

        $applicationName = trim((string) config('app.name', 'GauDev')) ?: 'GauDev';
        $notificationTitle = Str::limit(Str::squish(strip_tags($title)), 100, '');
        $notificationBody = Str::limit(Str::squish(strip_tags($body)), 240, '');
        $deepLink = $this->safeDeepLink($url);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken($credentials['secret_key'])
                ->timeout(10)
                ->post("https://{$credentials['instance_id']}.pushnotifications.pusher.com/publish_api/v1/instances/{$credentials['instance_id']}/publishes/users", [
                    'users' => [$userId],
                    'web' => [
                        'time_to_live' => self::AUTH_TOKEN_LIFETIME_SECONDS,
                        'notification' => [
                            'title' => Str::limit($applicationName.' · '.$notificationTitle, 120, ''),
                            'body' => $notificationBody,
                            'icon' => asset('pwa-192.png'),
                            'deep_link' => $deepLink,
                            'hide_notification_if_site_has_focus' => true,
                        ],
                        'data' => array_filter([
                            'type' => is_string($metadata['type'] ?? null) ? $metadata['type'] : null,
                            'url' => $deepLink,
                        ]),
                    ],
                ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('Le service de notification push est momentanément indisponible.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Pusher Beams a refusé la publication du rappel push (HTTP '.$response->status().').');
        }
    }

    /** @return array{instance_id: string, secret_key: string}|null */
    private function credentials(): ?array
    {
        $storedCredentials = $this->integrationSettings->storedCredentials();
        $instanceId = trim((string) (data_get($storedCredentials, 'pusher_beams.instance_id') ?: config('services.pusher_beams.instance_id')));
        $secretKey = trim((string) (data_get($storedCredentials, 'pusher_beams.secret_key') ?: config('services.pusher_beams.secret_key')));

        if ($instanceId === ''
            || preg_match('/^[a-z0-9-]{1,128}$/i', $instanceId) !== 1
            || mb_strlen($secretKey) < 32) {
            return null;
        }

        return [
            'instance_id' => $instanceId,
            'secret_key' => $secretKey,
        ];
    }

    /** @return array{instance_id: string, secret_key: string} */
    private function credentialsOrFail(): array
    {
        return $this->credentials() ?? throw new RuntimeException('Pusher Beams n’est pas configuré.');
    }

    private function safeDeepLink(?string $candidate): string
    {
        $fallback = route('notifications');

        if (! is_string($candidate) || trim($candidate) === '') {
            return $fallback;
        }

        $candidate = trim($candidate);

        if (str_starts_with($candidate, '/')
            && ! str_starts_with($candidate, '//')
            && ! str_contains($candidate, '\\')
            && ! preg_match('/[\x00-\x1F]/', $candidate)) {
            return url($candidate);
        }

        $parts = parse_url($candidate);
        $applicationHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;

        return in_array($scheme, ['http', 'https'], true)
            && is_string($host)
            && is_string($applicationHost)
            && hash_equals(strtolower($applicationHost), strtolower($host))
            ? $candidate
            : $fallback;
    }
}
