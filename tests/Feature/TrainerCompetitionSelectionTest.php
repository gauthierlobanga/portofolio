<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\CompetitionRewardClaim;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

it('keeps competition switching responsive with paginated reward claims', function (): void {
    $trainer = User::factory()->create([
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $trainer->assignRole([
        Role::findOrCreate('formateur', 'web'),
        Role::findOrCreate('trainer', 'web'),
    ]);

    $competitions = collect();

    for ($index = 1; $index <= 9; $index++) {
        $competition = Announcement::factory()->create([
            'created_by' => $trainer->getKey(),
            'title' => sprintf('Concours %02d', $index),
            'event_type' => 'competition',
            'competition_format' => 'code_challenge',
            'event_starts_at' => now()->subDay(),
            'event_ends_at' => now()->addDay(),
        ]);
        $competition->forceFill(['created_at' => now()->addSeconds($index)])->saveQuietly();
        $competitions->push($competition);
    }

    $selectedCompetition = $competitions->last();

    for ($index = 1; $index <= 11; $index++) {
        $participant = User::factory()->create([
            'name' => sprintf('Candidat %02d', $index),
        ]);
        $registration = AnnouncementRegistration::factory()->create([
            'announcement_id' => $selectedCompetition->getKey(),
            'user_id' => $participant->getKey(),
            'competition_submission_submitted_at' => $index <= 2 ? now() : null,
        ]);

        CompetitionRewardClaim::query()->create([
            'announcement_registration_id' => $registration->getKey(),
            'announcement_id' => $selectedCompetition->getKey(),
            'user_id' => $participant->getKey(),
            'mentoring_mode' => 'online',
            'availability' => 'Après-midi',
            'status' => 'requested',
            'requested_at' => now()->addSeconds($index),
        ]);
    }

    $firstPageClaimName = $selectedCompetition->rewardClaims()->latest()->firstOrFail()->user->name;
    $secondPageClaimName = $selectedCompetition->rewardClaims()->latest()->skip(10)->firstOrFail()->user->name;

    Livewire::actingAs($trainer)
        ->test('pages::trainer-competitions')
        ->call('selectAnnouncement', (string) $selectedCompetition->getKey())
        ->assertSee('Concours 09')
        ->assertSee('Concours 01')
        ->assertSee($firstPageClaimName)
        ->assertDontSee($secondPageClaimName)
        ->assertSee('11')
        ->assertSee('2')
        ->call('setPage', 2, 'claimsPage')
        ->assertSee($secondPageClaimName)
        ->assertDontSee($firstPageClaimName)
        ->call('selectAnnouncement', (string) $competitions[7]->getKey())
        ->assertSet('selectedAnnouncementId', (string) $competitions[7]->getKey())
        ->assertSet('meetingId', '')
        ->assertSee('Concours 08')
        ->assertDontSee('Candidat 01')
        ->assertSee('Concours 09');
});
