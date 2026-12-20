<?php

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

    $this->assertAuthenticated();
});

test('registration displays clear French validation messages', function () {
    $response = $this->withSession(['locale' => 'fr'])->post(route('register.store'), []);

    $response->assertInvalid([
        'name' => 'Le champ nom est obligatoire.',
        'email' => 'Le champ adresse e-mail est obligatoire.',
        'password' => 'Le champ mot de passe est obligatoire.',
    ]);
});
