<?php

use App\Livewire\NewsletterSubscribe;
use App\Mail\NewsletterConfirmation;
use App\Models\Newsletter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    RateLimiter::clear('newsletter-subscribe:'.hash('sha256', '127.0.0.1'));
});

it('sends a confirmation email and stores an inactive subscriber', function () {
    Mail::fake();

    Livewire::test(NewsletterSubscribe::class)
        ->set('email', '  New.Subscriber@Example.com  ')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('subscribed', true);

    $subscriber = Newsletter::query()->firstOrFail();

    expect($subscriber->email)->toBe('new.subscriber@example.com')
        ->and($subscriber->is_active)->toBeFalse()
        ->and($subscriber->confirmed_at)->toBeNull()
        ->and($subscriber->token_confirmation)->toHaveLength(60);

    Mail::assertSent(NewsletterConfirmation::class, fn (NewsletterConfirmation $mail): bool => $mail->subscriber->is($subscriber));
});

it('confirms an address and requires a post to unsubscribe', function () {
    $subscriber = Newsletter::create([
        'email' => 'confirmed@example.com',
        'token_confirmation' => str()->random(60),
        'source' => 'formulaire',
    ]);

    $this->get(route('newsletter.confirm', $subscriber->token_confirmation))
        ->assertRedirect(route('home'));

    expect($subscriber->fresh()->is_active)->toBeTrue()
        ->and($subscriber->fresh()->confirmed_at)->not->toBeNull();

    $this->get(route('newsletter.unsubscribe', $subscriber->token_confirmation))
        ->assertOk()
        ->assertSee('Confirmer le désabonnement');

    expect($subscriber->fresh()->is_active)->toBeTrue();

    $this->post(route('newsletter.unsubscribe.confirm', $subscriber->token_confirmation))
        ->assertRedirect(route('home'));

    expect($subscriber->fresh()->is_active)->toBeFalse();

    $this->get(route('newsletter.confirm', $subscriber->token_confirmation))
        ->assertRedirect(route('home'));

    expect($subscriber->fresh()->is_active)->toBeFalse();
});

it('requires confirmation again when a former subscriber resubscribes', function () {
    Mail::fake();

    $subscriber = Newsletter::create([
        'email' => 'former@example.com',
        'token_confirmation' => str()->random(60),
        'confirmed_at' => now()->subDay(),
        'is_active' => false,
        'source' => 'formulaire',
    ]);
    $previousToken = $subscriber->token_confirmation;

    Livewire::test(NewsletterSubscribe::class)
        ->set('email', $subscriber->email)
        ->call('submit')
        ->assertHasNoErrors();

    expect($subscriber->fresh()->is_active)->toBeFalse()
        ->and($subscriber->fresh()->confirmed_at)->toBeNull()
        ->and($subscriber->fresh()->token_confirmation)->not->toBe($previousToken)
        ->and(Newsletter::query()->count())->toBe(1);

    Mail::assertSent(NewsletterConfirmation::class);
});

it('does not send another confirmation for an active subscription', function () {
    Mail::fake();
    $subscriber = Newsletter::create([
        'email' => 'active@example.com',
        'token_confirmation' => str()->random(60),
        'confirmed_at' => now(),
        'is_active' => true,
        'source' => 'formulaire',
    ]);

    Livewire::test(NewsletterSubscribe::class)
        ->set('email', $subscriber->email)
        ->call('submit')
        ->assertHasNoErrors();

    Mail::assertNothingSent();
    expect(Newsletter::query()->count())->toBe(1);
});
