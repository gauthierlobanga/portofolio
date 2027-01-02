<?php

use App\Filament\Livewire\DatabaseNotifications;
use App\Jobs\RetryWebPushNotification;
use App\Models\Contact;
use App\Models\User;
use App\Notifications\AccountCreatedForTeam;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\ContactReceived;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

it('shows business notifications alongside Filament notifications for their owner', function (): void {
    $admin = User::factory()->create();
    $other = User::factory()->create();
    $admin->notify(new AccountCreatedForTeam($other));
    $other->notify(new AccountCreatedForTeam($admin));
    Filament::setCurrentPanel('admin');

    Livewire::actingAs($admin)->test(DatabaseNotifications::class)
        ->set('isOpen', true)
        ->assertSee('Nouveau compte créé');

    expect($admin->notifications()->where('data->title', 'Nouveau compte créé')->count())->toBeGreaterThan(0);
});

it('publishes push immediately and schedules a retry when the provider fails', function (): void {
    config([
        'services.pusher_beams.instance_id' => 'test-instance',
        'services.pusher_beams.secret_key' => 'test-secret-012345678901234567890123456789',
    ]);
    $user = User::factory()->create();
    $contact = Contact::query()->create([
        'nom' => 'Test', 'email' => 'test@example.com', 'sujet' => 'Demande', 'message' => 'Bonjour', 'categorie' => 'general',
    ]);
    Queue::fake();
    Http::fake(['*' => Http::response([], 503)]);

    app(PusherBeamsChannel::class)->send($user, new ContactReceived($contact, true));

    Http::assertSentCount(1);
    Queue::assertPushed(RetryWebPushNotification::class, fn (RetryWebPushNotification $job): bool => $job->userId === (string) $user->getKey());
});
