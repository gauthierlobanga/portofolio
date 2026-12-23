<?php

namespace App\Http\Middleware;

use App\Support\RuntimeIntegrationSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyRuntimeIntegrationSettings
{
    public function __construct(private RuntimeIntegrationSettings $settings) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->settings->apply();
        $broadcast = $this->settings->publicBroadcastConfiguration();
        $echoConfiguration = $broadcast['enabled'] ? [
            'broadcaster' => $broadcast['driver'],
            'key' => $broadcast['key'],
            'cluster' => $broadcast['cluster'],
            'wsPort' => $broadcast['port'],
            'wssPort' => $broadcast['port'],
            'authEndpoint' => '/broadcasting/auth',
            'disableStats' => true,
            'forceTLS' => $broadcast['scheme'] === 'https',
            'enabledTransports' => ['ws', 'wss'],
        ] : null;

        if ($echoConfiguration !== null && filled($broadcast['host'])) {
            $echoConfiguration['wsHost'] = $broadcast['host'];
        } elseif ($echoConfiguration !== null && $broadcast['driver'] === 'reverb') {
            $echoConfiguration['wsHost'] = $request->getHost();
        }

        config([
            'filament.broadcasting.echo' => $echoConfiguration,
        ]);

        return $next($request);
    }
}
