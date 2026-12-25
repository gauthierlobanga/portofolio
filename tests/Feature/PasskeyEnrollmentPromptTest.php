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
        ->assertSee('Ajoutez une clé d’accès à votre compte')
        ->assertSee('Configurer une clé d’accès')
        ->call('dismiss')
        ->assertDontSee('Ajoutez une clé d’accès à votre compte');

    expect(session()->has('passkey-enrollment-prompt-user-id'))->toBeFalse();

    $this->actingAs($otherUser);
    session()->put('passkey-enrollment-prompt-user-id', $user->getKey());

    Livewire::test(PasskeyEnrollmentPrompt::class)
        ->assertDontSee('Ajoutez une clé d’accès à votre compte');
});

it('opens the existing security settings when the learner chooses to configure a passkey', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);
    session()->put('passkey-enrollment-prompt-user-id', $user->getKey());

    Livewire::test(PasskeyEnrollmentPrompt::class)
        ->call('openSecuritySettings')
        ->assertRedirect(route('security.edit'));

    expect(session()->has('passkey-enrollment-prompt-user-id'))->toBeFalse();
});
