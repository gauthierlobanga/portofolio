<?php

use App\Http\Middleware\ApplyRuntimeIntegrationSettings;
use App\Http\Middleware\ApplyUserPreferences;
use App\Http\Middleware\EnsureUserHasFormationRegistration;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackPortfolioPageView;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->preventRequestForgery(except: [
            'webhooks/stripe',
        ]);

        $middleware->web(append: [
            ApplyRuntimeIntegrationSettings::class,
            ApplyUserPreferences::class,
            SecurityHeaders::class,
            TrackPortfolioPageView::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsSuperAdmin::class,
            'formation.registered' => EnsureUserHasFormationRegistration::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
