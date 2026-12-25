<?php

use App\Http\Controllers\Auth\SocialiteController;
use App\Models\User;
use App\Services\SocialiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

it('requires the GauDev two factor challenge after social login when it is enabled', function (): void {
    config([
        'socialite.providers.google.enabled' => true,
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
    ]);
    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-subject-123',
        'email' => 'learner@example.com',
        'email_verified' => true,
    ]));

    $user = User::factory()->withTwoFactor()->create([
        'email' => 'learner@example.com',
        'is_active' => true,
    ]);
    $user->socialAccounts()->create([
        'provider' => 'google',
        'provider_id' => 'google-subject-123',
    ]);

    $request = Request::create(route('socialite.callback', ['provider' => 'google']));
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();

    $response = app(SocialiteController::class)->callback($request, 'google', app(SocialiteService::class));

    expect($response->getTargetUrl())->toBe(route('two-factor.login'))
        ->and($request->session()->get('login.id'))->toBe($user->getKey())
        ->and($request->session()->get('login.remember'))->toBeFalse();

    $this->assertGuest();
    $this->withSession(['login.id' => $user->getKey()])
        ->get(route('two-factor.login'))
        ->assertOk();
});

it('logs in social users directly when GauDev two factor is not enabled', function (): void {
    config([
        'socialite.providers.google.enabled' => true,
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
    ]);

    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-subject-456',
        'email' => 'learner@example.com',
        'email_verified' => true,
    ]));

    $user = User::factory()->create([
        'email' => 'learner@example.com',
        'is_active' => true,
    ]);
    $user->socialAccounts()->create([
        'provider' => 'google',
        'provider_id' => 'google-subject-456',
    ]);

    $request = Request::create(route('socialite.callback', ['provider' => 'google']));
    $request->setLaravelSession(app('session')->driver());
    $request->session()->start();

    $response = app(SocialiteController::class)->callback($request, 'google', app(SocialiteService::class));

    expect($response->getTargetUrl())->toBe(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('shows the passkey enrollment proposal after a new social account is created', function (): void {
    config([
        'socialite.providers.google.enabled' => true,
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
    ]);

    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-new-subject-789',
        'name' => 'New Learner',
        'email' => 'new-learner@example.com',
        'email_verified' => true,
    ]));

    $request = Request::create(route('socialite.callback', ['provider' => 'google']));
    $request->setLaravelSession(Session::driver());
    $request->session()->start();

    $response = app(SocialiteController::class)->callback($request, 'google', app(SocialiteService::class));
    $user = User::query()->where('email', 'new-learner@example.com')->firstOrFail();

    expect($response->getTargetUrl())->toBe(route('dashboard'))
        ->and($request->session()->get('passkey-enrollment-prompt-user-id'))->toBe($user->getKey())
        ->and($request->session()->has('auth.password_confirmed_at'))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('hides provider connection details when a social provider cannot be reached', function (): void {
    config([
        'socialite.providers.google.enabled' => true,
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
    ]);

    Socialite::shouldReceive('driver')
        ->once()
        ->with('google')
        ->andThrow(new RuntimeException('cURL error 7: Could not connect to googleapis.com'));

    $request = Request::create(route('socialite.callback', ['provider' => 'google']));
    $request->setLaravelSession(Session::driver());
    $request->session()->start();

    $response = app(SocialiteController::class)->callback($request, 'google', app(SocialiteService::class));
    $errorMessage = implode(' ', $response->getSession()->get('errors')->get('social'));

    expect($response->getTargetUrl())->toBe(route('login'))
        ->and($errorMessage)->toContain('connexion')
        ->and($errorMessage)->toContain('temporairement indisponible')
        ->and($errorMessage)->not->toContain('cURL error 7')
        ->and($errorMessage)->not->toContain('googleapis.com');
});

it('explains how social sign-in users can set a local password before securing their account', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $user->socialAccounts()->create([
        'provider' => 'google',
        'provider_id' => 'google-subject-123',
    ]);

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee('Sécurisez votre compte GauDev')
        ->assertSee('lien à usage unique')
        ->assertSee('Recevoir le lien sécurisé et me déconnecter')
        ->assertDontSee('Confirmer avec Google');
});

it('sends a password setup link to the verified email and signs the user out only after success', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $user->socialAccounts()->create([
        'provider' => 'google',
        'provider_id' => 'google-subject-123',
    ]);

    Password::shouldReceive('sendResetLink')
        ->once()
        ->with(['email' => $user->email])
        ->andReturn(Password::RESET_LINK_SENT);

    $response = $this->actingAs($user)
        ->post(route('socialite.password-setup'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('status');
    $this->assertGuest();
});

it('keeps the social user signed in when password setup email delivery fails', function (): void {
    $user = User::factory()->create(['is_active' => true]);
    $user->socialAccounts()->create([
        'provider' => 'google',
        'provider_id' => 'google-subject-123',
    ]);

    Password::shouldReceive('sendResetLink')
        ->once()
        ->with(['email' => $user->email])
        ->andThrow(new RuntimeException('SMTP authentication failed.'));

    $response = $this->actingAs($user)
        ->from(route('password.confirm'))
        ->post(route('socialite.password-setup'));

    $response->assertRedirect(route('password.confirm'));
    $response->assertSessionHasErrors('password_setup');
    $this->assertAuthenticatedAs($user);
});

it('does not expose password setup to users without a linked social account', function (): void {
    $user = User::factory()->create(['is_active' => true]);

    $this->actingAs($user)
        ->post(route('socialite.password-setup'))
        ->assertNotFound();
});
