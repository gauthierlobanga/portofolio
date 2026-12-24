<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Passkeys;
use Livewire\Livewire;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);
    Features::passkeys([
        'confirmPassword' => true,
    ]);
});

test('security settings page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'));

    $response->assertOk();

    $response->assertSee('Clés d’accès');
    $response->assertSee('Aucune clé d’accès enregistrée');
    $response->assertSee('Authentification à deux facteurs');
    $response->assertSee('Activer la double authentification');
});

test('login offers passkey autofill and keeps the password form available', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-autofill="true"', false)
        ->assertSee('autocomplete="email webauthn"', false)
        ->assertSee('name="password"', false);
});

test('a passkey with a uuid can be confirmed and deleted from security settings', function () {
    $user = User::factory()->create();
    $passkey = $user->passkeys()->create([
        'name' => 'Ordinateur personnel',
        'credential_id' => 'credential-'.fake()->uuid(),
        'credential' => ['aaguid' => null],
    ]);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()]);

    $component = Livewire::test('pages::settings.security')
        ->assertSee('Ordinateur personnel')
        ->call('confirmDelete', $passkey->id)
        ->assertSet('deletingPasskeyId', $passkey->id)
        ->assertSet('showDeleteModal', true);

    $component->call('deletePasskey')
        ->assertSet('deletingPasskeyId', null)
        ->assertSet('showDeleteModal', false);

    $this->assertDatabaseMissing('passkeys', ['id' => $passkey->id]);
});

test('passkey login is denied for inactive users', function () {
    $user = User::factory()->create();
    $user->forceFill(['is_active' => false])->save();
    $passkey = $user->passkeys()->create([
        'name' => 'Ordinateur personnel',
        'credential_id' => 'credential-'.fake()->uuid(),
        'credential' => ['aaguid' => null],
    ]);

    expect(Passkeys::allowsLogin(Request::create('/'), $passkey))->toBeFalse();
});

test('security settings page requires password confirmation when enabled', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get(route('security.edit'));

    $response->assertRedirect(route('password.confirm'));
});

test('security settings page renders without two factor when feature is disabled', function () {
    config(['fortify.features' => []]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertSee('Mettre à jour le mot de passe')
        ->assertDontSee('Gérez les clés d’accès qui vous permettent de vous connecter sans mot de passe.')
        ->assertDontSee('Ajoutez une clé d’accès pour vous connecter sans mot de passe.')
        ->assertDontSee('Authentification à deux facteurs');
});

test('two factor authentication disabled when confirmation abandoned between requests', function () {
    $user = User::factory()->create();

    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
        'two_factor_confirmed_at' => null,
    ])->save();

    $this->actingAs($user);

    $component = Livewire::test('pages::settings.security');

    $component->assertSet('twoFactorEnabled', false);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
    ]);
});

test('password can be updated', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.security')
        ->set('current_password', 'password')
        ->set('password', '@125AMok8754')
        ->set('password_confirmation', '@125AMok8754')
        ->call('updatePassword');

    $response->assertHasNoErrors();

    expect(Hash::check('@125AMok8754', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.security')
        ->set('current_password', 'wrong-password')
        ->set('password', '@125AMok8754')
        ->set('password_confirmation', '@125AMok8754')
        ->call('updatePassword');

    $response->assertHasErrors(['current_password']);
});
