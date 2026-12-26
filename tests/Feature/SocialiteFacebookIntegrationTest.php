<?php

use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Middleware\ApplyRuntimeIntegrationSettings;
use App\Models\User;
use App\Services\SocialiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function configureFacebookSocialite(): void
{
    config([
        'socialite.providers.facebook.enabled' => true,
        'services.facebook.client_id' => 'facebook-client-id',
        'services.facebook.client_secret' => 'facebook-client-secret',
        'services.facebook.redirect' => 'http://localhost/auth/facebook/callback',
    ]);
}

it('shows Facebook sign-in on the login and registration pages when configured', function (): void {
    configureFacebookSocialite();
    $this->withoutMiddleware(ApplyRuntimeIntegrationSettings::class);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Continuer avec Facebook');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Continuer avec Facebook');
});

it('redirects configured Facebook sign-in to the Facebook OAuth dialog', function (): void {
    configureFacebookSocialite();
    $this->withoutMiddleware(ApplyRuntimeIntegrationSettings::class);

    $response = $this->get(route('socialite.redirect', ['provider' => 'facebook']));

    $response->assertRedirect();
    expect(parse_url($response->headers->get('Location'), PHP_URL_HOST))->toBe('www.facebook.com');
});

it('allows a Facebook-linked user to reauthenticate with the linked provider', function (): void {
    configureFacebookSocialite();
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
    $user->socialAccounts()->create([
        'provider' => 'facebook',
        'provider_id' => 'facebook-subject-reauth',
    ]);
    $this->withoutMiddleware(ApplyRuntimeIntegrationSettings::class);

    $this->actingAs($user)
        ->get(route('socialite.reauth.redirect', ['provider' => 'facebook']))
        ->assertRedirect();
});

it('creates and authenticates a user from a Facebook account with an email address', function (): void {
    configureFacebookSocialite();
    Socialite::fake('facebook', SocialiteUser::fake([
        'id' => 'facebook-subject-123',
        'name' => 'Facebook Learner',
        'email' => 'facebook-learner@example.com',
    ]));

    $request = Request::create(route('socialite.callback', ['provider' => 'facebook']));
    $request->setLaravelSession(Session::driver());
    $request->session()->start();

    $response = app(SocialiteController::class)->callback($request, 'facebook', app(SocialiteService::class));
    $user = User::query()->where('email', 'facebook-learner@example.com')->firstOrFail();

    expect($response->getTargetUrl())->toBe(route('dashboard'));
    $this->assertDatabaseHas('social_accounts', [
        'user_id' => $user->getKey(),
        'provider' => 'facebook',
        'provider_id' => 'facebook-subject-123',
    ]);
    $this->assertAuthenticatedAs($user);
});

it('lets a Facebook-linked user use the existing password setup flow', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $user->socialAccounts()->create([
        'provider' => 'facebook',
        'provider_id' => 'facebook-subject-456',
    ]);
    Password::shouldReceive('sendResetLink')
        ->once()
        ->with(['email' => $user->email])
        ->andReturn(Password::RESET_LINK_SENT);

    $this->actingAs($user)
        ->post(route('socialite.password-setup'))
        ->assertRedirect(route('login'));
});
