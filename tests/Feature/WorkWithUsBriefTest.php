<?php

use App\Models\Contact;
use App\Support\AssistantMarkdown;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('rejects a brief containing only whitespace and control characters', function (): void {
    Livewire::test('pages::site.work-with-us')
        ->set('fullName', 'Amina Diallo')
        ->set('email', 'amina@example.com')
        ->set('description', str_repeat(" \u{00A0}\x01", 10))
        ->call('requestInquiryConfirmation')
        ->assertHasErrors(['description' => 'required'])
        ->assertSet('confirmingInquiry', false);
});

it('rejects a brief exceeding the server limit', function (): void {
    Livewire::test('pages::site.work-with-us')
        ->set('fullName', 'Amina Diallo')
        ->set('email', 'amina@example.com')
        ->set('description', str_repeat('a', 4001))
        ->call('requestInquiryConfirmation')
        ->assertHasErrors(['description' => 'max']);
});

it('strips executable markup and unsafe links from brief previews', function (): void {
    $html = AssistantMarkdown::toHtml('<script>alert(1)</script> [Lien](javascript:alert(1)) **Projet**');

    expect($html)
        ->not->toContain('<script', 'href="javascript:')
        ->toContain('<strong>Projet</strong>');
});

it('renders rich brief previews with safe formatting and enforces the length limit', function (): void {
    Livewire::test('pages::site.work-with-us')
        ->call('renderBriefEditor', "### Objectif\n\n**Projet** [Lien](javascript:alert(1))")
        ->assertReturned(fn (string $html): bool => str_contains($html, '<strong>Projet</strong>')
            && ! str_contains($html, 'href="javascript:'));

    Livewire::test('pages::site.work-with-us')
        ->call('renderBriefEditor', str_repeat('a', 4001))
        ->assertStatus(422);
});

it('confirms a submitted inquiry and closes the confirmation through a server action', function (): void {
    Notification::fake();

    $page = Livewire::test('pages::site.work-with-us')
        ->set('fullName', 'Amina Diallo')
        ->set('email', 'amina@example.com')
        ->set('appointmentDate', now()->addDay()->toDateString())
        ->set('description', 'Une plateforme de formation avec des cours interactifs.')
        ->call('submitInquiry')
        ->assertHasNoErrors()
        ->assertSet('submitted', true)
        ->assertSet('showSubmissionConfirmation', true)
        ->assertDispatched('work-with-us-submitted');

    $this->assertDatabaseHas('contacts', ['email' => 'amina@example.com', 'categorie' => Contact::CATEGORIE_COMMERCIAL]);

    $page->call('closeSubmissionConfirmation')
        ->assertSet('showSubmissionConfirmation', false)
        ->assertSet('submitted', false);
});
