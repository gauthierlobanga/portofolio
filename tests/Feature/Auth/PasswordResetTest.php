<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->get(route('password.request'));

    $response = $this->withSession(['locale' => 'fr'])->post(route('password.email'), ['email' => $user->email]);

    $response->assertSessionHas('status', 'Si un compte est associé à cette adresse, un lien de réinitialisation vient d’être envoyé.');
    Notification::assertSentTo($user, ResetPassword::class);
});

test('unknown password reset email displays a clear error message', function () {
    $response = $this->withSession(['locale' => 'fr'])->post(route('password.email'), [
        'email' => 'unknown@example.com',
    ]);

    $response->assertInvalid([
        'email' => 'Aucun compte ne correspond à cette adresse e-mail.',
    ]);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->get(route('password.request'));

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertOk();

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->get(route('password.request'));

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'SecurePass2026!',
            'password_confirmation' => 'SecurePass2026!',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login', absolute: false));

        return true;
    });
});
