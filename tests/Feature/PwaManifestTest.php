<?php

it('publishes a complete installable PWA manifest and service worker', function (): void {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, 512, JSON_THROW_ON_ERROR);
    $serviceWorker = (string) file_get_contents(public_path('sw.js'));

    expect($manifest['name'])->toBe('GauDev')
        ->and($manifest['start_url'])->toBe('/dashboard')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['icons'])->not->toBeEmpty()
        ->and($manifest['shortcuts'])->toHaveCount(2)
        ->and($manifest['prefer_related_applications'])->toBeFalse();

    expect(collect($manifest['icons'])->pluck('sizes')->all())
        ->toContain('192x192')
        ->toContain('512x512');

    expect(file_exists(public_path('pwa-192.png')))->toBeTrue()
        ->and(file_exists(public_path('pwa-512.png')))->toBeTrue()
        ->and(file_exists(public_path('pwa-maskable-512.png')))->toBeTrue()
        ->and(file_exists(public_path('pwa-badge-96.png')))->toBeTrue();

    expect($serviceWorker)->toContain('SKIP_WAITING')
        ->toContain('OFFLINE_URL')
        ->toContain('/pwa-badge-96.png')
        ->toContain("importScripts('https://js.pusher.com/beams/service-worker.js')")
        ->toContain('onNotificationReceived')
        ->toContain("addEventListener('push'")
        ->toContain("addEventListener('notificationclick'")
        ->toContain("event.action === 'later'");
});

it('renders the offline page with retry support', function (): void {
    $this->get(route('pwa.offline'))
        ->assertSuccessful()
        ->assertSee('Vous êtes hors ligne pour le moment.')
        ->assertSee('Réessayer');
});

it('declares the square PNG favicon in the public page head', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<link id="favicon-png" rel="icon" type="image/png" sizes="192x192" href="'.asset('pwa-192.png').'">', false);
});
