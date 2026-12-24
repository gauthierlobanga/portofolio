<?php

use App\Livewire\Community\CampusGroupConversation;
use App\Models\CampusGroup;
use App\Models\CampusGroupMessage;
use App\Models\CampusMessageState;
use App\Models\User;
use Livewire\Livewire;

it('finds older private messages and restores recent history when the search is cleared', function (): void {
    $currentUser = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $currentUser->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($currentUser, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $component = Livewire::actingAs($currentUser)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient]);

    $conversation = $component->instance()->conversation;
    $referenceTime = now();
    $conversation->messages()->create([
        'sender_id' => $recipient->getKey(),
        'body' => 'Notes de l’ancien atelier Laravel.',
    ])->forceFill(['created_at' => $referenceTime->copy()->subMinutes(10)])->save();

    for ($index = 1; $index <= 100; $index++) {
        $conversation->messages()->create([
            'sender_id' => $currentUser->getKey(),
            'body' => 'Message récent '.$index,
        ])->forceFill(['created_at' => $referenceTime->copy()->subSeconds(100 - $index)])->save();
    }

    $component
        ->set('messageSearch', 'atelier')
        ->assertSee('Notes de l’ancien atelier Laravel.')
        ->assertDontSee('Message récent 100')
        ->set('messageSearch', 'message introuvable')
        ->assertSee('Aucun message trouvé')
        ->set('messageSearch', '')
        ->assertSee('Message récent 100')
        ->assertDontSee('Notes de l’ancien atelier Laravel.');
});

it('renders a Flux confirmation action for deleting a private message', function (): void {
    $currentUser = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $currentUser->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($currentUser, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $component = Livewire::actingAs($currentUser)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient]);
    $component->instance()->conversation->messages()->create([
        'sender_id' => $currentUser->getKey(),
        'body' => 'Message à supprimer après confirmation.',
    ]);

    $component
        ->call('refreshMessages')
        ->assertSee('gaudev-confirm')
        ->assertSee('Supprimer ce message ?')
        ->assertDontSee('wire:confirm');
});

it('shows blue double checks when the recipient reads a private message', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $senderView = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient]);
    $message = $senderView->instance()->conversation->messages()->create([
        'sender_id' => $sender->getKey(),
        'body' => 'Message à lire.',
    ]);

    $senderView
        ->call('refreshMessages')
        ->assertSee('text-emerald-100')
        ->assertSee('Envoyé');

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->assertHasNoErrors();

    expect($message->fresh()->read_at)->not->toBeNull();

    Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->assertSee('text-sky-300')
        ->assertSee('✓✓')
        ->assertSee('Lu');
});

it('creates a poll and lets the recipient change a single-choice vote', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $creatorView = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->set('pollQuestion', 'Quel créneau vous convient ?')
        ->set('pollOptions', ['Matin', 'Après-midi'])
        ->call('createPollMessage')
        ->assertHasNoErrors()
        ->assertSee('Sondage')
        ->assertSee('Quel créneau vous convient ?');

    $poll = $creatorView->instance()->conversation->messages()
        ->where('type', CampusGroupMessage::TYPE_POLL)
        ->firstOrFail();

    expect($poll->poll_options)->toBe(['Matin', 'Après-midi']);

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('togglePollVote', (string) $poll->getKey(), 8)
        ->assertStatus(422);

    $recipientView = Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('togglePollVote', (string) $poll->getKey(), 0)
        ->call('togglePollVote', (string) $poll->getKey(), 1);

    expect($poll->pollVotes()->where('user_id', $recipient->getKey())->pluck('option_index')->all())
        ->toBe([1]);
});

it('allows a participant to select and remove several poll options', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $creatorView = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->set('pollQuestion', 'Quels sujets réviser ?')
        ->set('pollOptions', ['PHP', 'Laravel', 'SQL'])
        ->set('pollAllowsMultiple', true)
        ->call('createPollMessage')
        ->assertHasNoErrors();
    $poll = $creatorView->instance()->conversation->messages()
        ->where('type', CampusGroupMessage::TYPE_POLL)
        ->firstOrFail();

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('togglePollVote', (string) $poll->getKey(), 0)
        ->call('togglePollVote', (string) $poll->getKey(), 1)
        ->call('togglePollVote', (string) $poll->getKey(), 1)
        ->assertHasNoErrors();

    expect($poll->pollVotes()->where('user_id', $recipient->getKey())->pluck('option_index')->all())
        ->toBe([0]);
});

it('rejects duplicate poll options after trimming and ignoring case', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $component = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->set('pollQuestion', 'Quel créneau ?')
        ->set('pollOptions', ['Matin', ' matin '])
        ->call('createPollMessage')
        ->assertHasErrors('pollOptions')
        ->assertSee('Chaque option du sondage doit être différente.');

    expect($component->instance()->conversation->messages()->count())->toBe(0);
});

it('allows only the poll creator to close a poll and prevents voting after closure', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $creatorView = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->set('pollQuestion', 'Quel créneau ?')
        ->set('pollOptions', ['Matin', 'Après-midi'])
        ->call('createPollMessage')
        ->assertHasNoErrors();
    $poll = $creatorView->instance()->conversation->messages()
        ->where('type', CampusGroupMessage::TYPE_POLL)
        ->firstOrFail();

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('closePoll', (string) $poll->getKey())
        ->assertForbidden();

    Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->call('closePoll', (string) $poll->getKey())
        ->assertHasNoErrors();

    expect($poll->fresh()->isPollClosed())->toBeTrue();

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('togglePollVote', (string) $poll->getKey(), 0)
        ->assertStatus(410);
});

it('uses a compact mobile header, search row and composer', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe mobile',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->assertSeeHtml('basis-full')
        ->assertSeeHtml('sm:hidden');
});

it('supports tactile message selection, pinning and bulk export', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe tactique',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $component = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient]);
    $conversation = $component->instance()->conversation;
    $first = $conversation->messages()->create([
        'sender_id' => $sender->getKey(),
        'body' => 'Premier message à sélectionner.',
    ]);
    $second = $conversation->messages()->create([
        'sender_id' => $sender->getKey(),
        'body' => 'Second message à sélectionner.',
    ]);

    $component
        ->call('enterSelectionMode', (string) $first->getKey())
        ->assertSet('selectionMode', true)
        ->call('toggleSelectedMessage', (string) $second->getKey())
        ->call('pinSelectedMessages')
        ->assertSet('selectionMode', true);

    expect(CampusMessageState::query()
        ->where('user_id', $sender->getKey())
        ->whereIn('campus_group_message_id', [$first->getKey(), $second->getKey()])
        ->whereNotNull('pinned_at')
        ->count())->toBe(2);

    $component
        ->call('exportSelectedMessages')
        ->assertSet('selectionMode', false)
        ->assertSet('selectedMessageIds', []);
});

it('closes a poll automatically when its optional deadline passes', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);
    $currentTime = now();
    $deadline = $currentTime->copy()->addHour()->startOfMinute();
    $this->travelTo($currentTime);

    $creatorView = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->set('pollQuestion', 'Quel créneau ?')
        ->set('pollOptions', ['Matin', 'Après-midi'])
        ->set('pollClosesAt', $deadline->format('Y-m-d\TH:i'))
        ->call('createPollMessage')
        ->assertHasNoErrors();
    $poll = $creatorView->instance()->conversation->messages()
        ->where('type', CampusGroupMessage::TYPE_POLL)
        ->firstOrFail();

    $this->travelTo($deadline->copy()->addMinute());

    expect($poll->fresh()->isPollClosed())->toBeTrue();

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('togglePollVote', (string) $poll->getKey(), 0)
        ->assertStatus(410);
});

it('creates an event and lets participants update or clear their RSVP', function (): void {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    $group = CampusGroup::factory()->create([
        'created_by' => $sender->getKey(),
        'name' => 'Groupe de révision',
    ]);

    $group->members()->attach($sender, ['status' => 'active', 'joined_at' => now()]);
    $group->members()->attach($recipient, ['status' => 'active', 'joined_at' => now()]);

    $creatorView = Livewire::actingAs($sender)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $recipient])
        ->set('eventTitle', 'Révision collaborative')
        ->set('eventDescription', 'Préparons le prochain atelier.')
        ->set('eventStartsAt', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('eventFormat', 'hybrid')
        ->set('eventLocation', 'Salle A ou lien de visioconférence')
        ->call('createEventMessage')
        ->assertHasNoErrors()
        ->assertSee('Événement')
        ->assertSee('Qui participe ?')
        ->assertSee('Peut-être');
    $event = $creatorView->instance()->conversation->messages()
        ->where('type', CampusGroupMessage::TYPE_EVENT)
        ->firstOrFail();

    expect($event->event_format)->toBe('hybrid')
        ->and($event->event_location)->toBe('Salle A ou lien de visioconférence');

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('respondToEvent', (string) $event->getKey(), 'perhaps')
        ->assertHasErrors('eventResponse');

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('respondToEvent', (string) $event->getKey(), 'yes')
        ->call('respondToEvent', (string) $event->getKey(), 'maybe')
        ->assertHasNoErrors();

    expect($event->eventResponses()->where('user_id', $recipient->getKey())->value('response'))
        ->toBe('maybe');

    Livewire::actingAs($recipient)
        ->test(CampusGroupConversation::class, ['group' => $group, 'member' => $sender])
        ->call('respondToEvent', (string) $event->getKey(), 'maybe')
        ->assertHasNoErrors();

    expect($event->eventResponses()->where('user_id', $recipient->getKey())->exists())->toBeFalse();
});
