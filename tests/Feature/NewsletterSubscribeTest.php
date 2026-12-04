<?php

use App\Livewire\NewsletterSubscribe;
use App\Mail\NewsletterConfirmation;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('subscribes a new email through the newsletter sidebar component', function () {
    Mail::fake();

    Livewire::test(NewsletterSubscribe::class)
        ->set('email', 'abonne@example.com')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Si cette adresse peut être inscrite, un courriel de confirmation vous sera envoyé.');

    $this->assertDatabaseHas('newsletters', [
        'email' => 'abonne@example.com',
        'source' => 'formulaire',
    ]);

    Mail::assertSent(NewsletterConfirmation::class, fn (NewsletterConfirmation $mail): bool => $mail->subscriber->email === 'abonne@example.com');
});

it('validates the newsletter email address before subscribing', function () {
    Livewire::test(NewsletterSubscribe::class)
        ->set('email', '')
        ->call('submit')
        ->assertHasErrors(['email']);
});
