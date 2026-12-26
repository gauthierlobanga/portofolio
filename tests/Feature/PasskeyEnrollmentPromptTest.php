<?php

use App\Livewire\PasskeyEnrollmentPrompt;
use App\Models\User;
use Livewire\Livewire;

it('shows an enrollment proposal only to the account that just registered', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user);
    session()->put('passkey-enrollment-prompt-user-id', $user->getKey());

    Livewire::test(PasskeyEnrollmentPrompt::class)
        ->assertSee('Connectez-vous sans mot de passe')
        ->call('beginEnrollment')
        ->assertSet('showEnrollmentForm', true)
        ->assertSee('Ajouter une clé d’accès')
        ->call('continueWithoutPasskey')
        ->assertSee('Pas de souci')
        ->assertDontSee('Connectez-vous sans mot de passe');

    expect(session()->has('passkey-enrollment-prompt-user-id'))->toBeFalse();

    $this->actingAs($otherUser);
    session()->put('passkey-enrollment-prompt-user-id', $user->getKey());

    Livewire::test(PasskeyEnrollmentPrompt::class)
        ->assertDontSee('Connectez-vous sans mot de passe');
});

it('starts passkey enrollment in the onboarding prompt', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);
    session()->put('passkey-enrollment-prompt-user-id', $user->getKey());

    Livewire::test(PasskeyEnrollmentPrompt::class)
        ->call('beginEnrollment')
        ->assertSet('showEnrollmentForm', true);

    expect(session()->get('passkey-enrollment-prompt-user-id'))->toBe($user->getKey());
});
