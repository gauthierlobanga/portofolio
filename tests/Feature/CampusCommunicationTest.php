<?php

use App\Models\CampusJournalEntry;
use App\Models\CampusMeeting;
use App\Models\CampusProject;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function verifiedCampusLearner(): User
{
    $learner = User::factory()->create([
        'campus_status' => 'verified',
        'campus_verified_at' => now(),
        'campus_university' => 'Université GauDev',
        'campus_consent_at' => now(),
    ]);

    return User::query()->findOrFail($learner->getKey());
}

function campusTrainer(): User
{
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    return $trainer;
}

it('notifies assigned supervisors when a learner shares a Campus journal update', function (): void {
    $learner = verifiedCampusLearner();
    $supervisor = campusTrainer();
    $project = CampusProject::factory()->create([
        'user_id' => $learner->getKey(),
        'academic_supervisor_id' => $supervisor->getKey(),
    ]);

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('journalContent', 'La première version du prototype est prête.')
        ->set('journalVisibility', 'shared')
        ->call('addJournalEntry')
        ->assertHasNoErrors();

    expect(CampusJournalEntry::query()->where('campus_project_id', $project->getKey())->count())->toBe(1)
        ->and($supervisor->notifications()->count())->toBe(1)
        ->and($supervisor->notifications()->first()->data['update_type'])->toBe('journal_entry');

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('journalContent', 'Cette note reste privée pour mon suivi personnel.')
        ->set('journalVisibility', 'private')
        ->call('addJournalEntry')
        ->assertHasNoErrors();

    expect($supervisor->notifications()->count())->toBe(1);
});

it('notifies the selected trainer when a learner requests a Campus meeting', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->set('meetingTrainerId', (string) $trainer->getKey())
        ->set('meetingTopic', 'Relecture du plan de mémoire')
        ->set('meetingModality', 'online')
        ->set('meetingStartsAt', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('meetingNote', 'Je souhaite valider la structure du chapitre deux.')
        ->call('requestMeeting')
        ->assertHasNoErrors();

    expect(CampusMeeting::query()->where('student_id', $learner->getKey())->count())->toBe(1)
        ->and($trainer->notifications()->count())->toBe(1)
        ->and($trainer->notifications()->first()->data['update_type'])->toBe('meeting_requested');
});

it('notifies a learner when their trainer adds a shared Campus note', function (): void {
    $learner = verifiedCampusLearner();
    $trainer = campusTrainer();
    CampusProject::factory()->create(['user_id' => $learner->getKey()]);

    Livewire::actingAs($trainer)
        ->test('pages::trainer-campus')
        ->set('filter', 'verified')
        ->call('selectStudent', (string) $learner->getKey())
        ->set('journalContent', 'Ajoutez une courte synthèse des tests réalisés cette semaine.')
        ->call('addTrainerNote')
        ->assertHasNoErrors();

    expect($learner->notifications()->count())->toBe(1)
        ->and($learner->notifications()->first()->data['update_type'])->toBe('trainer_note')
        ->and(CampusJournalEntry::query()->where('author_id', $trainer->getKey())->count())->toBe(1);
});
