<?php

use App\Models\User;
use App\Notifications\WelcomeToPlatform;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $this->get(route('register'));

    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'SecurePass2026!',
        'password_confirmation' => 'SecurePass2026!',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    $response->assertSessionHas('passkey-enrollment-prompt-user-id', $user->getKey())
        ->assertSessionHas('auth.password_confirmed_at');
    $this->assertAuthenticated();

    $this->get(route('passkey.registration-options'))->assertOk();
    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Connectez-vous sans mot de passe');
});

test('new users receive an email verification notification', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'verify@example.com',
        'password' => 'SecurePass2026!',
        'password_confirmation' => 'SecurePass2026!',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'verify@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
    Notification::assertSentTo($user, WelcomeToPlatform::class);
});

test('registration displays clear French validation messages', function () {
    $response = $this->withSession(['locale' => 'fr'])->post(route('register.store'), []);

    $response->assertInvalid([
        'name' => 'Le champ nom est obligatoire.',
        'email' => 'Le champ adresse e-mail est obligatoire.',
        'password' => 'Le champ mot de passe est obligatoire.',
    ]);
});
