<?php

use App\Models\User;
use App\Services\PusherBeamsService;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->withoutVite();
    config([
        'services.pusher_beams.instance_id' => 'gaudev-test-instance',
        'services.pusher_beams.secret_key' => 'gaudev-test-secret-0123456789abcdef0123456789',
    ]);
});

it('returns a signed Beams token for the authenticated account', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->getJson(route('notifications.push.beams-auth', ['user_id' => $user->getKey()]))
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=0, no-store, private');

    $claims = JWT::decode($response->json('token'), new Key('gaudev-test-secret-0123456789abcdef0123456789', 'HS256'));

    expect($claims->sub)->toBe((string) $user->getAuthIdentifier());
});

it('returns 403 when a user requests a token for another account', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('notifications.push.beams-auth', ['user_id' => $otherUser->getKey()]))
        ->assertForbidden();
});

it('publishes an app-branded reminder only to its target account', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://gaudev-test-instance.pushnotifications.pusher.com/publish_api/v1/instances/gaudev-test-instance/publishes/users' => Http::response(['publishId' => 'push-test'], 202),
    ]);
    $user = User::factory()->create();

    app(PusherBeamsService::class)->publishToUser(
        $user,
        'Devoir à rendre demain',
        'API REST avec Sanctum. Déposez votre travail.',
        route('notifications'),
        [
            'type' => 'project_deadline_reminder',
            'tag' => 'devoir-27',
            'actions' => [
                ['action' => 'open', 'title' => 'Déposer'],
                ['action' => 'later', 'title' => 'Plus tard'],
            ],
        ],
    );

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://gaudev-test-instance.pushnotifications.pusher.com/publish_api/v1/instances/gaudev-test-instance/publishes/users'
        && $request->header('Authorization') === ['Bearer gaudev-test-secret-0123456789abcdef0123456789']
        && $request['users'] === [(string) $user->getAuthIdentifier()]
        && $request['web']['notification']['title'] === 'Devoir à rendre demain'
        && $request['web']['notification']['body'] === 'API REST avec Sanctum. Déposez votre travail.'
        && $request['web']['notification']['icon'] === asset('pwa-192.png')
        && ! isset($request['web']['notification']['tag'])
        && ! isset($request['web']['notification']['actions'])
        && $request['web']['data']['type'] === 'project_deadline_reminder'
        && $request['web']['data']['tag'] === 'devoir-27'
        && $request['web']['data']['renotify'] === true
        && $request['web']['data']['badge'] === asset('pwa-badge-96.png')
        && $request['web']['data']['actions'] === [
            ['action' => 'open', 'title' => 'Déposer'],
            ['action' => 'later', 'title' => 'Plus tard'],
        ]);
});
