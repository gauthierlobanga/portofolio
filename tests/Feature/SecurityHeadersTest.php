<?php

it('keeps the content security policy in production when the referer resembles the Vite dev server', function () {
    $originalEnvironment = app()->environment();
    $originalDebug = config('app.debug');

    app()->detectEnvironment(static fn (): string => 'production');
    config(['app.debug' => true]);

    try {
        $response = $this->withServerVariables([
            'HTTP_HOST' => 'portfolio.example',
            'HTTP_REFERER' => 'http://localhost:5173/@vite/client',
        ])
            ->get('/')
            ->assertOk();

        expect($response->headers->get('Content-Security-Policy'))
            ->toContain("frame-ancestors 'self'");
    } finally {
        app()->detectEnvironment(static fn (): string => $originalEnvironment);
        config(['app.debug' => $originalDebug]);
    }
});
