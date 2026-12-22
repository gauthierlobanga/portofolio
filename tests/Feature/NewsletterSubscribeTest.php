<?php

use App\Livewire\NewsletterSubscribe;
use App\Mail\NewsletterConfirmation;
use App\Models\Post;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;

it('keeps newsletter controls inside their own component on a post page', function () {
    $post = Post::factory()->published()->create();

    $response = $this->get(route('posts.show', $post->slug));
    $response->assertOk();

    $response->assertSee('wire:name="newsletter-subscribe"', false);

    preg_match(
        '/<([a-z][a-z0-9:-]*)\b[^>]*wire:name="newsletter-subscribe"[^>]*>(.*?)<\/\1>/is',
        $response->getContent(),
        $newsletterMarkup,
    );

    expect($newsletterMarkup)->toHaveCount(3)
        ->and($newsletterMarkup[2])->toContain('<form wire:submit="submit"');
});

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

it('keeps the subscription request and shows a floating toast when smtp delivery fails', function () {
    Mail::shouldReceive('to')
        ->once()
        ->with('abonne@example.com')
        ->andThrow(new TransportException('SMTP is unavailable.'));

    Log::shouldReceive('warning')
        ->once()
        ->with('Newsletter confirmation email could not be sent.', Mockery::on(fn (array $context): bool => isset($context['newsletter_id'], $context['exception'])));

    Livewire::test(NewsletterSubscribe::class)
        ->set('email', 'abonne@example.com')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('subscribed', false)
        ->assertDispatched('toast-show');

    $this->assertDatabaseHas('newsletters', [
        'email' => 'abonne@example.com',
        'is_active' => false,
    ]);
});
