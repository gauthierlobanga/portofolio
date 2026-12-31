<?php

it('keeps the content security policy in production when the referer resembles the Vite dev server', function () {
    $originalEnvironment = app()->environment();
    $originalDebug = config('app.debug');
    $originalCspReportUri = config('app.csp_report_uri');

    app()->detectEnvironment(static fn (): string => 'production');
    config(['app.debug' => true]);
    config(['app.csp_report_uri' => 'https://security.example.test/csp']);

    try {
        $response = $this->withServerVariables([
            'HTTP_HOST' => 'portfolio.example',
            'HTTP_REFERER' => 'http://localhost:5173/@vite/client',
        ])
            ->get('/')
            ->assertOk();
        $reportTo = json_decode((string) $response->headers->get('Report-To'), true);

        expect($response->headers->get('Content-Security-Policy'))
            ->toContain("frame-ancestors 'self'")
            ->toContain("'unsafe-eval'")
            ->and($response->headers->get('Content-Security-Policy-Report-Only'))
            ->toContain('report-uri https://security.example.test/csp')
            ->not->toContain("'unsafe-inline'")
            ->not->toContain("'unsafe-eval'")
            ->and($reportTo['endpoints'][0]['url'] ?? null)
            ->toBe('https://security.example.test/csp');
    } finally {
        app()->detectEnvironment(static fn (): string => $originalEnvironment);
        config([
            'app.debug' => $originalDebug,
            'app.csp_report_uri' => $originalCspReportUri,
        ]);
    }
});

it('allows the configured Pusher cluster in the production connection policy', function (): void {
    $originalEnvironment = app()->environment();
    $originalCluster = config('broadcasting.connections.pusher.options.cluster');
    $originalHost = config('broadcasting.connections.pusher.options.host');
    $originalPort = config('broadcasting.connections.pusher.options.port');

    app()->detectEnvironment(static fn (): string => 'production');
    config([
        'broadcasting.connections.pusher.options.cluster' => 'eu',
        'broadcasting.connections.pusher.options.host' => 'api-eu.pusher.com',
        'broadcasting.connections.pusher.options.port' => 443,
    ]);

    try {
        $response = $this->get('/')->assertOk();

        expect($response->headers->get('Content-Security-Policy'))
            ->toContain('wss://ws-eu.pusher.com')
            ->toContain('https://sockjs-eu.pusher.com');
    } finally {
        app()->detectEnvironment(static fn (): string => $originalEnvironment);
        config([
            'broadcasting.connections.pusher.options.cluster' => $originalCluster,
            'broadcasting.connections.pusher.options.host' => $originalHost,
            'broadcasting.connections.pusher.options.port' => $originalPort,
        ]);
    }
});

it('allows the Pusher Beams browser SDK in the production policy', function (): void {
    $originalEnvironment = app()->environment();

    app()->detectEnvironment(static fn (): string => 'production');

    try {
        $response = $this->get('/')->assertOk();

        expect($response->headers->get('Content-Security-Policy'))
            ->toContain('https://*.pushnotifications.pusher.com')
            ->toContain('https://js.pusher.com');
    } finally {
        app()->detectEnvironment(static fn (): string => $originalEnvironment);
    }
});
