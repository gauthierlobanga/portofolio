<?php

use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Mail\ContactReply;
use App\Models\Contact;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('sends a professional reply from the contact record and saves it after delivery', function (): void {
    Mail::fake();
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $contact = Contact::factory()->create([
        'prenom' => 'Jean',
        'nom' => 'Mbuyi',
        'email' => 'jean.mbuyi@example.com',
        'sujet' => 'Demande de devis',
        'message' => 'Bonjour, pouvez-vous étudier mon projet ?',
        'status' => Contact::STATUS_LU,
    ]);

    Livewire::actingAs($admin)
        ->test(EditContact::class, ['record' => $contact->getKey()])
        ->callAction('reply', data: [
            'subject' => 'Re : Demande de devis',
            'response' => "Bonjour Jean,\n\nJe peux vous accompagner sur ce projet.\n<script>alert('test')</script>",
        ])
        ->assertHasNoFormErrors()
        ->assertNotified();

    Mail::assertSent(ContactReply::class, fn (ContactReply $mail): bool => $mail->hasTo('jean.mbuyi@example.com')
        && $mail->subjectLine === 'Re : Demande de devis'
        && $mail->response === "Bonjour Jean,\n\nJe peux vous accompagner sur ce projet.\n<script>alert('test')</script>"
        && str_contains($mail->render(), '&lt;script&gt;')
        && ! str_contains($mail->render(), "<script>alert('test')</script>"));

    expect($contact->fresh()->status)->toBe(Contact::STATUS_REPONDU)
        ->and($contact->fresh()->reponse)->toBe("Bonjour Jean,\n\nJe peux vous accompagner sur ce projet.\n<script>alert('test')</script>")
        ->and($contact->fresh()->repondu_par)->toBe($admin->getKey())
        ->and($contact->fresh()->repondu_at)->not->toBeNull();
});

it('keeps a contact unanswered when the reply form is invalid', function (): void {
    Mail::fake();
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $contact = Contact::factory()->create(['status' => Contact::STATUS_LU]);

    Livewire::actingAs($admin)
        ->test(EditContact::class, ['record' => $contact->getKey()])
        ->callAction('reply', data: [
            'subject' => '',
            'response' => '',
        ])
        ->assertHasFormErrors([
            'subject' => 'required',
            'response' => 'required',
        ]);

    Mail::assertNotSent(ContactReply::class);

    expect($contact->fresh()->status)->toBe(Contact::STATUS_LU)
        ->and($contact->fresh()->reponse)->toBeNull()
        ->and($contact->fresh()->repondu_at)->toBeNull();
});
