<?php

namespace App\Actions\Analytics;

use App\Models\PortfolioAnalyticsEvent;
use App\Models\PortfolioAnalyticsPresence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Throwable;

class TrackPortfolioEvent
{
    /** @var array<string, array<int, string>> */
    private const ALLOWED_METADATA = [
        'page_view' => ['route_name'],
        'search' => ['query_length', 'result_count'],
        'formation_registration' => ['status'],
        'module_completed' => ['module_number'],
        'assistant_question' => ['question_length', 'source_count'],
        'contact_submitted' => [],
        'user_action' => ['route_name', 'http_method', 'status_code', 'action_name'],
        'page_performance' => [
            'route_name',
            'load_ms',
            'fcp_ms',
            'lcp_ms',
            'interaction_ms',
            'cls_milli',
            'seo_scope',
            'seo_score',
            'seo_title',
            'seo_description',
            'seo_canonical',
            'seo_h1',
            'seo_open_graph',
            'seo_indexable',
        ],
    ];

    public function __construct(private ResolvePortfolioAnalyticsContext $resolveContext) {}

    /** @param array<string, mixed> $metadata */
    public function __invoke(string $event, ?Model $subject = null, array $metadata = []): ?PortfolioAnalyticsEvent
    {
        $request = request();
        $hasAnalyticsConsent = $this->hasAnalyticsConsent($request);
        if (! array_key_exists($event, self::ALLOWED_METADATA) || ! $hasAnalyticsConsent) {
            return null;
        }

        $visitorIdentifier = $this->visitorIdentifier($request, createIfMissing: true);
        $context = ($this->resolveContext)($request);
        $safeMetadata = $this->sanitizeMetadata($event, $metadata);
        $visitorHash = $this->visitorHash($visitorIdentifier);

        if ($visitorHash === null) {
            return null;
        }

        try {
            $trackedEvent = PortfolioAnalyticsEvent::query()->create([
                'visitor_id' => $visitorHash,
                'user_id' => $request->user() ? (string) $request->user()->getAuthIdentifier() : null,
                'event' => $event,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject ? (string) $subject->getKey() : null,
                'metadata' => $safeMetadata,
                'platform' => $context['platform'],
                'device_type' => $context['device_type'],
                'browser' => $context['browser'],
                'traffic_source' => $context['traffic_source'],
                'social_network' => $context['social_network'],
                'referrer_host' => $context['referrer_host'],
                'route_name' => $safeMetadata['route_name'] ?? $context['route_name'],
                'http_method' => $safeMetadata['http_method'] ?? $request->method(),
                'status_code' => is_numeric($metadata['status_code'] ?? null)
                    ? max(100, min((int) $metadata['status_code'], 599))
                    : null,
                'account_hash' => $context['account_hash'],
                'action_name' => $safeMetadata['action_name'] ?? null,
                'created_at' => now(),
            ]);

            return $trackedEvent;
        } catch (Throwable) {
            return null;
        }
    }

    public function touchPresence(Request $request): void
    {
        if (! $this->hasAnalyticsConsent($request)) {
            return;
        }

        try {
            $context = ($this->resolveContext)($request);
            $visitorIdentifier = $this->visitorIdentifier($request, createIfMissing: true);
            $visitorHash = $this->visitorHash($visitorIdentifier);

            if ($visitorHash === null) {
                return;
            }

            $user = $request->user();
            $this->storePresence(
                $visitorHash,
                $context,
                $user ? (string) $user->getAuthIdentifier() : null,
            );
        } catch (Throwable) {
            // Presence tracking must not interrupt the requested page.
        }
    }

    private function hasAnalyticsConsent(Request $request): bool
    {
        $rawConsent = $request->cookie('cookie_consent');
        $consents = is_string($rawConsent) ? json_decode($rawConsent, true) : null;

        return is_array($consents) && ($consents['analytics'] ?? false) === true;
    }

    private function visitorIdentifier(Request $request, bool $createIfMissing): ?string
    {
        $visitorIdentifier = $request->cookie('portfolio_analytics_id');

        if (is_string($visitorIdentifier) && Str::isUuid($visitorIdentifier)) {
            return $visitorIdentifier;
        }

        if (! $createIfMissing) {
            return null;
        }

        $visitorIdentifier = (string) Str::uuid();

        Cookie::queue(cookie(
            'portfolio_analytics_id',
            $visitorIdentifier,
            60 * 24 * 30,
            '/',
            config('session.domain'),
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $visitorIdentifier;
    }

    private function visitorHash(?string $visitorIdentifier): ?string
    {
        if ($visitorIdentifier === null) {
            return null;
        }

        return hash_hmac('sha256', $visitorIdentifier, (string) config('app.key'));
    }

    /**
     * @param  array{
     *     platform: string,
     *     device_type: string,
     *     browser: string,
     *     traffic_source: string,
     *     social_network: ?string,
     *     referrer_host: ?string,
     *     route_name: ?string,
     *     account_hash: ?string
     * }  $context
     */
    private function storePresence(string $visitorHash, array $context, ?string $userId): void
    {
        $timestamp = now();

        PortfolioAnalyticsPresence::query()->upsert([
            [
                'visitor_id' => $visitorHash,
                'user_id' => $userId,
                'account_hash' => $context['account_hash'],
                'platform' => $context['platform'],
                'device_type' => $context['device_type'],
                'browser' => $context['browser'],
                'traffic_source' => $context['traffic_source'],
                'social_network' => $context['social_network'],
                'referrer_host' => $context['referrer_host'],
                'route_name' => $context['route_name'],
                'last_seen_at' => $timestamp,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ], ['visitor_id'], [
            'user_id',
            'account_hash',
            'platform',
            'device_type',
            'browser',
            'traffic_source',
            'social_network',
            'referrer_host',
            'route_name',
            'last_seen_at',
            'updated_at',
        ]);
    }

    /** @param array<string, mixed> $metadata
     * @return array<string, int|string>
     */
    private function sanitizeMetadata(string $event, array $metadata): array
    {
        $safeMetadata = [];

        foreach (self::ALLOWED_METADATA[$event] as $key) {
            $value = $metadata[$key] ?? null;

            if (in_array($key, [
                'query_length',
                'result_count',
                'module_number',
                'question_length',
                'source_count',
                'status_code',
                'load_ms',
                'fcp_ms',
                'lcp_ms',
                'interaction_ms',
                'cls_milli',
                'seo_score',
                'seo_title',
                'seo_description',
                'seo_canonical',
                'seo_h1',
                'seo_open_graph',
                'seo_indexable',
            ], true)) {
                if (is_numeric($value)) {
                    $maximum = match ($key) {
                        'status_code' => 599,
                        'seo_score' => 6,
                        'seo_title', 'seo_description', 'seo_canonical', 'seo_h1', 'seo_open_graph', 'seo_indexable' => 1,
                        default => 120000,
                    };
                    $minimum = $key === 'status_code' ? 100 : 0;
                    $safeMetadata[$key] = max($minimum, min((int) $value, $maximum));
                }

                continue;
            }

            if ($key === 'route_name' && is_string($value) && preg_match('/^[a-z0-9._-]{1,80}$/i', $value) === 1) {
                $safeMetadata[$key] = $value;
            }

            if ($key === 'seo_scope' && in_array($value, ['public', 'private'], true)) {
                $safeMetadata[$key] = $value;
            }

            if ($key === 'status' && is_string($value) && preg_match('/^[a-z_]{1,40}$/', $value) === 1) {
                $safeMetadata[$key] = $value;
            }

            if ($key === 'http_method' && is_string($value) && in_array(strtoupper($value), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], true)) {
                $safeMetadata[$key] = strtoupper($value);
            }

            if ($key === 'action_name' && is_string($value) && preg_match('/^[A-Za-z][A-Za-z0-9_.:-]{0,79}$/', $value) === 1) {
                $safeMetadata[$key] = $value;
            }
        }

        return $safeMetadata;
    }
}
