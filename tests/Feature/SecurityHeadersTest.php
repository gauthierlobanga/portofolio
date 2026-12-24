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
            ->and($response->headers->get('Content-Security-Policy-Report-Only'))
            ->toContain('report-uri https://security.example.test/csp')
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
