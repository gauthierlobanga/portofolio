<?php

use App\Mail\ContactFormSubmitted;
use App\Models\Contact;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('queues contact emails and returns the saved message without waiting for SMTP', function (): void {
    Mail::fake();
    Notification::fake();

    $admin = User::factory()->create(['email' => 'contact-admin@example.com']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    Livewire::test('pages::site.contact')
        ->set('nomComplet', 'Jean Mbuyi')
        ->set('email', 'jean@example.com')
        ->set('telephone', '')
        ->set('sujet', 'Demande de devis')
        ->set('message', 'Je souhaite échanger sur un projet web.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSee('Message reçu !')
        ->assertSee('L’envoi des notifications e-mail est en cours.');

    $contact = Contact::query()->where('email', 'jean@example.com')->firstOrFail();

    Mail::assertQueued(ContactFormSubmitted::class, fn (ContactFormSubmitted $mail): bool => $mail->contact->is($contact));
});
