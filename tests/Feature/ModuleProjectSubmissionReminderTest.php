<?php

use App\Actions\Formations\NotifyLearnerOfModuleProjectSubmission;
use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use App\Notifications\ModuleProjectSubmissionReminder;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use RuntimeException;

function moduleProjectReminderFixture(): array
{
    $trainer = User::factory()->create();
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'is_active' => true,
        'published_at' => now(),
        'price' => 0,
        'requires_admission_test' => false,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
    ]);
    $module = FormationModule::factory()->for($formation)->create([
        'title' => 'Module de pratique',
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Projet final du module',
        'slug' => 'projet-final-module-'.fake()->unique()->numerify('###'),
        'description' => 'Présentez votre livrable.',
        'is_mandatory' => true,
    ]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Évaluation de pratique',
        'type' => 'quiz',
        'is_active' => true,
    ]);

    return compact('trainer', 'learner', 'formation', 'module', 'project', 'assessment');
}

it('automatically reminds an eligible learner after completing an assessment', function (): void {
    Notification::fake();
    $fixture = moduleProjectReminderFixture();
    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $fixture['learner']->getKey(),
        'assessment_id' => $fixture['assessment']->getKey(),
        'status' => 'started',
        'started_at' => now()->subMinutes(10),
    ]);

    $attempt->forceFill([
        'status' => 'completed',
        'completed_at' => now(),
    ])->save();

    Notification::assertSentTo($fixture['learner'], ModuleProjectSubmissionReminder::class, function (ModuleProjectSubmissionReminder $notification) use ($fixture): bool {
        $push = $notification->toWebPush($fixture['learner'])->toArray();
        $data = $notification->toArray($fixture['learner']);

        return $notification->automatic
            && $data['project_id'] === $fixture['project']->getKey()
            && $push['title'] === 'Projet de module à remettre'
            && $push['data']['url'] === route('formations.projects.show', [
                'formation' => $fixture['formation']->slug,
                'project' => $fixture['project']->slug,
            ])
            && $push['actions'][0]['title'] === 'Déposer le projet'
            && ! str_contains($push['body'], 'points')
            && ! str_contains($push['body'], 'score');
    });
});

it('does not remind a learner who already submitted the required project', function (): void {
    Notification::fake();
    $fixture = moduleProjectReminderFixture();
    UserProjectSubmission::query()->create([
        'user_id' => $fixture['learner']->getKey(),
        'module_project_id' => $fixture['project']->getKey(),
        'status' => UserProjectSubmission::STATUS_SUBMITTED,
    ]);
    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $fixture['learner']->getKey(),
        'assessment_id' => $fixture['assessment']->getKey(),
        'status' => 'started',
        'started_at' => now()->subMinutes(10),
    ]);

    $attempt->forceFill([
        'status' => 'completed',
        'completed_at' => now(),
    ])->save();

    Notification::assertNotSentTo($fixture['learner'], ModuleProjectSubmissionReminder::class);
});

it('keeps an assessment submission successful when a project reminder cannot be queued', function (): void {
    $fixture = moduleProjectReminderFixture();
    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $fixture['learner']->getKey(),
        'assessment_id' => $fixture['assessment']->getKey(),
        'status' => 'completed',
        'started_at' => now()->subMinutes(10),
        'completed_at' => now(),
    ]);

    $dispatcher = Mockery::mock(Dispatcher::class);
    $dispatcher->shouldReceive('send')
        ->once()
        ->andThrow(new RuntimeException('Queue unavailable'));
    app()->instance(Dispatcher::class, $dispatcher);
    Log::spy();

    app(NotifyLearnerOfModuleProjectSubmission::class)($attempt);

    Log::shouldHaveReceived('warning')->once()->withArgs(
        fn (string $message, array $context): bool => $message === 'L’évaluation est enregistrée, mais le rappel du projet n’a pas pu être envoyé.'
            && $context['attempt_id'] === $attempt->getKey()
            && $context['project_id'] === $fixture['project']->getKey()
            && $context['exception'] === RuntimeException::class,
    );
});

it('lets the trainer send a personal reminder from the reviewed submissions page', function (): void {
    Notification::fake();
    $fixture = moduleProjectReminderFixture();
    $fixture['trainer']->assignRole(Role::findOrCreate('trainer', 'web'));
    UserAssessmentAttempt::query()->create([
        'user_id' => $fixture['learner']->getKey(),
        'assessment_id' => $fixture['assessment']->getKey(),
        'status' => 'completed',
        'started_at' => now()->subMinutes(10),
        'completed_at' => now(),
    ]);

    Livewire::actingAs($fixture['trainer'])
        ->test('pages::trainer-reviewed-submissions')
        ->assertSee('Projets de module à rappeler')
        ->assertSee($fixture['learner']->name)
        ->call('openProjectReminder', (string) $fixture['project']->getKey(), (string) $fixture['learner']->getKey())
        ->assertSet('showProjectReminderModal', true)
        ->set('projectReminderMessage', 'Pense à déposer ton livrable dans le module.')
        ->call('sendProjectReminder')
        ->assertSet('showProjectReminderModal', false);

    Notification::assertSentTo($fixture['learner'], ModuleProjectSubmissionReminder::class, fn (ModuleProjectSubmissionReminder $notification): bool => $notification->trainerMessage === 'Pense à déposer ton livrable dans le module.'
        && ! $notification->automatic);
});
