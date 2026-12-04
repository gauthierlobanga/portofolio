<?php

it('keeps the content security policy on production responses', function () {
    $originalEnvironment = app()->environment();
    $originalDebug = config('app.debug');

    app()->instance('env', 'production');
    config(['app.debug' => false]);

    try {
        $this->withServerVariables(['HTTP_HOST' => 'portfolio.example'])
            ->get('/')
            ->assertHeader('Content-Security-Policy');
    } finally {
        app()->instance('env', $originalEnvironment);
        config(['app.debug' => $originalDebug]);
    }
});
