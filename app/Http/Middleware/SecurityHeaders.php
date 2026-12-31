<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Headers de sécurité à ajouter à toutes les réponses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // HSTS (Strict-Transport-Security) — uniquement en production avec HTTPS
        if (app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (app()->environment('local', 'testing')) {
            return $response;
        }

        // Alpine.js and Livewire currently require eval; tighten this policy after migrating to CSP-safe expressions.
        $connectSources = [
            "'self'",
            'https://api.stripe.com',
            'https://*.pushnotifications.pusher.com',
            'https://www.google-analytics.com',
            'https://*.google-analytics.com',
            'https://www.google.com',
        ];
        $pusherCluster = config('broadcasting.connections.pusher.options.cluster');

        if (is_string($pusherCluster) && preg_match('/^[a-z0-9-]+$/i', $pusherCluster) === 1) {
            $connectSources[] = "wss://ws-{$pusherCluster}.pusher.com";
            $connectSources[] = "https://sockjs-{$pusherCluster}.pusher.com";
        }

        $pusherHost = config('broadcasting.connections.pusher.options.host');

        if (is_string($pusherHost)
            && preg_match('/^(?=.{1,253}$)[a-z0-9.-]+$/i', $pusherHost) === 1
            && preg_match('/^api-[a-z0-9-]+\.pusher\.com$/i', $pusherHost) !== 1) {
            $pusherPort = filter_var(config('broadcasting.connections.pusher.options.port'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 65535],
            ]) ?: 443;

            $connectSources[] = "wss://{$pusherHost}:{$pusherPort}";
        }

        $scriptSources = 'https://js.pusher.com https://js.stripe.com https://www.googletagmanager.com https://www.google-analytics.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com';
        $styleSources = 'https://fonts.bunny.net https://fonts.googleapis.com https://cdn.jsdelivr.net';
        $csp = [
            "default-src 'self'",
            "script-src 'self' {$scriptSources}",
            "style-src 'self' {$styleSources}",
            "img-src 'self' data: https: blob:",
            "font-src 'self' data: https://fonts.bunny.net https://fonts.gstatic.com https://cdn.jsdelivr.net",
            'connect-src '.implode(' ', array_unique($connectSources)),
            "frame-src 'self' https://js.stripe.com https://hooks.stripe.com https://www.google.com https://maps.google.com",
            "frame-ancestors 'self'",
            "media-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "worker-src 'self' blob:",
        ];

        $reportOnlyCsp = implode('; ', $csp).';';
        $enforcedCsp = $csp;
        $enforcedCsp[1] = "script-src 'self' 'unsafe-inline' 'unsafe-eval' {$scriptSources}";
        $enforcedCsp[2] = "style-src 'self' 'unsafe-inline' {$styleSources}";

        $reportUri = config('app.csp_report_uri');
        if ($reportUri) {
            $policyReportOnly = $reportOnlyCsp." report-uri {$reportUri};";
            $reportTo = json_encode([
                'group' => 'csp-endpoint',
                'max_age' => 10886400,
                'endpoints' => [['url' => $reportUri]],
            ]);

            $response->headers->set('Report-To', $reportTo);
            $response->headers->set('Content-Security-Policy-Report-Only', $policyReportOnly);
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $enforcedCsp).';');

        return $response;
    }
}
