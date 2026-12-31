<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Assessment;
use App\Models\CommentReport;
use App\Models\CommunityModerationAlert;
use App\Models\CommunityPost;
use App\Models\Contact;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationQuestion;
use App\Models\FormationQuestionReply;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserProjectSubmission;
use App\Notifications\AccountCreatedForTeam;
use App\Notifications\AnnouncementPublished;
use App\Notifications\AssessmentAttemptReviewed;
use App\Notifications\AssessmentAttemptSubmitted;
use App\Notifications\CertificatePublished;
use App\Notifications\CertificateReadyForPublication;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\CommunityModerationAlertSubmitted;
use App\Notifications\CompetitionResultsPublished;
use App\Notifications\CompetitionSubmissionReceived;
use App\Notifications\ContactReceived;
use App\Notifications\ContentReportSubmitted;
use App\Notifications\FormationModulePurchaseAdminAlert;
use App\Notifications\FormationQuestionAnswered;
use App\Notifications\FormationQuestionAsked;
use App\Notifications\FormationRegistrationAdminAlert;
use App\Notifications\FormationRegistrationStatusChanged;
use App\Notifications\FormationRegistrationSubmitted;
use App\Notifications\InactiveLearnerReminder;
use App\Notifications\InPersonSessionReminder;
use App\Notifications\LearningAccessExpiring;
use App\Notifications\LearningActivityAvailable;
use App\Notifications\ProjectDeadlineReminder;
use App\Notifications\ProjectSubmissionReceived;
use App\Notifications\ProjectSubmissionReviewed;
use App\Notifications\TrainerDailySummary;
use App\Notifications\WeeklyLearningDigestNotification;
use App\Notifications\WelcomeToPlatform;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->withoutVite();
    config([
        'services.pusher_beams.instance_id' => 'gaudev-test-instance',
        'services.pusher_beams.secret_key' => 'gaudev-test-secret-0123456789abcdef0123456789',
    ]);
});

function assertExplicitWebPushPayload(array $payload, array $forbiddenValues = []): void
{
    expect($payload)->toHaveKeys(['title', 'body', 'tag', 'data', 'actions'])
        ->and($payload['title'])->toBeString()->not->toBe('')
        ->and($payload['title'])->not->toContain('Nouvelle notification')
        ->and($payload['title'])->not->toBe('Un rappel vous attend')
        ->and($payload['body'])->toBeString()->not->toBe('')
        ->and($payload['body'])->not->toBe('Ouvrez GauDev pour consulter les détails de votre parcours.')
        ->and($payload['tag'])->toBeString()->not->toBe('')
        ->and($payload['data']['url'] ?? null)->toBeString()->not->toBe('')
        ->and($payload['actions'])->toBeArray()->not->toBeEmpty();

    foreach ($payload['actions'] as $action) {
        expect($action)->toHaveKeys(['action', 'title'])
            ->and($action['action'])->toBeString()->not->toBe('')
            ->and($action['title'])->toBeString()->not->toBe('');
    }

    $combined = $payload['title'].' '.$payload['body'];

    foreach ($forbiddenValues as $forbidden) {
        expect($combined)->not->toContain((string) $forbidden);
    }
}

it('builds explicit privacy-safe WebPush payloads for every push-enabled notification', function (): void {
    $learner = User::factory()->create([
        'name' => 'Aminata Diallo',
        'email' => 'aminata.secret@example.test',
        'telephone' => '+243990001122',
    ]);
    $trainer = User::factory()->create(['name' => 'Gauthier Lobanga']);

    $formation = Formation::factory()->create([
        'title' => 'Laravel 13',
        'slug' => 'laravel-13',
        'delivery_mode' => 'in_person',
        'start_date' => now()->addDay()->toDateString(),
        'location' => 'Kinshasa Gombe',
    ]);
    $module = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Livewire Forms',
        'slug' => 'livewire-forms',
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'API REST avec Sanctum',
        'slug' => 'api-rest-sanctum',
        'description' => 'Construire une API REST sécurisée.',
        'points' => 20,
    ]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Examen Sanctum',
        'type' => 'quiz',
        'passing_score' => 70,
        'is_active' => true,
    ]);

    $pendingRegistration = FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'status' => FormationRegistration::STATUS_PENDING,
        'payment_status' => FormationRegistration::PAYMENT_PAID,
        'amount' => '149.99',
        'currency' => 'USD',
        'payment_reference' => 'REF-SECRET-7788',
        'message' => 'Message privé sensible',
    ]);
    $approvedFormation = Formation::factory()->create([
        'title' => 'Filament 5',
        'slug' => 'filament-5',
        'delivery_mode' => 'in_person',
        'start_date' => now()->addDay()->toDateString(),
        'location' => 'Kinshasa Gombe',
    ]);
    $approvedRegistration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $approvedFormation->getKey(),
        'user_id' => $learner->getKey(),
        'access_expires_at' => now()->addDays(2),
    ]);

    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $learner->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'started',
        'score' => 87.5,
        'passed' => true,
        'started_at' => now(),
    ]);
    $submission = UserProjectSubmission::query()->create([
        'user_id' => $learner->getKey(),
        'module_project_id' => $project->getKey(),
        'status' => UserProjectSubmission::STATUS_SUBMITTED,
        'grade' => 18,
        'feedback' => 'Bon travail',
        'submitted_at' => now(),
    ]);
    $certificate = FormationCertificate::query()->create([
        'formation_id' => $approvedFormation->getKey(),
        'formation_registration_id' => $approvedRegistration->getKey(),
        'user_id' => $learner->getKey(),
        'certificate_number' => 'GD-CERT-994422',
        'issued_at' => now(),
        'published_at' => now(),
    ]);
    $announcement = Announcement::query()->create([
        'title' => 'Challenge Laravel',
        'message' => 'Concours officiel',
        'type' => 'competition',
        'is_active' => true,
    ]);
    $announcementRegistration = AnnouncementRegistration::factory()->create([
        'announcement_id' => $announcement->getKey(),
        'user_id' => $learner->getKey(),
        'full_name' => $learner->name,
        'email' => $learner->email,
    ]);
    $question = FormationQuestion::factory()->create([
        'formation_module_id' => $module->getKey(),
        'user_id' => $learner->getKey(),
        'title' => 'Comment structurer une validation ?',
    ]);
    $reply = FormationQuestionReply::factory()->create([
        'formation_question_id' => $question->getKey(),
        'user_id' => $trainer->getKey(),
    ]);
    $modulePurchase = FormationModulePurchase::factory()->create([
        'formation_module_id' => $module->getKey(),
        'user_id' => $learner->getKey(),
        'amount' => '79.99',
        'currency' => 'USD',
        'payment_reference' => 'PAY-SECRET-5588',
    ]);
    $contact = Contact::factory()->create([
        'email' => 'contact.secret@example.test',
        'message' => 'CONTACT-BODY-PRIVATE',
    ]);
    $commentReport = CommentReport::query()->create([
        'user_id' => $learner->getKey(),
        'reason' => 'spam',
        'details' => 'REPORT-DETAILS-PRIVATE',
        'status' => CommentReport::STATUS_PENDING,
    ]);
    $communityPost = CommunityPost::factory()->create(['user_id' => $learner->getKey()]);
    $moderationAlert = CommunityModerationAlert::query()->create([
        'content_type' => CommunityPost::class,
        'content_id' => $communityPost->getKey(),
        'author_id' => $learner->getKey(),
        'status' => CommunityModerationAlert::STATUS_PENDING,
    ]);
    $featureAnnouncement = Announcement::factory()->create([
        'target_audience' => 'all',
        'type' => 'feature',
        'event_type' => null,
        'requires_paid_registration' => false,
        'price' => 0,
        'title' => 'Une nouvelle amélioration',
        'message' => 'Le parcours a été amélioré.',
        'action_url' => route('gallery'),
        'action_text' => 'Découvrir',
    ]);

    $cases = [
        [new AccountCreatedForTeam($learner), $trainer, [$learner->email]],
        [new AnnouncementPublished($featureAnnouncement), $trainer, []],
        [new WelcomeToPlatform, $learner, []],
        [new FormationRegistrationSubmitted($pendingRegistration), $learner, ['149.99', '149,99', 'USD', 'REF-SECRET-7788']],
        [new FormationRegistrationSubmitted($approvedRegistration), $learner, ['149.99', 'USD']],
        [new FormationRegistrationStatusChanged($pendingRegistration), $learner, ['149.99', '149,99', 'USD', 'REF-SECRET-7788']],
        [new FormationRegistrationStatusChanged($approvedRegistration), $learner, ['149.99', 'USD']],
        [new FormationRegistrationAdminAlert($pendingRegistration), $trainer, ['149.99', '149,99', 'USD', 'aminata.secret@example.test', '+243990001122', 'REF-SECRET-7788', 'Message privé sensible']],
        [new FormationQuestionAsked($question), $trainer, ['aminata.secret@example.test']],
        [new FormationQuestionAnswered($reply), $learner, []],
        [new AssessmentAttemptReviewed($attempt), $learner, ['87.5', '87,5', '87 %', '88 %']],
        [new AssessmentAttemptSubmitted($attempt), $trainer, ['87.5', '87,5', 'aminata.secret@example.test']],
        [new ProjectSubmissionReviewed($submission), $learner, ['18', '20', '/ 20']],
        [new ProjectSubmissionReceived($submission), $trainer, ['18', 'aminata.secret@example.test']],
        [new ProjectDeadlineReminder($project, Carbon::create(2026, 6, 15, 10, 30, 0), (string) $approvedRegistration->getKey()), $learner, ['20', '18']],
        [new LearningActivityAvailable('module', (string) $module->getKey(), $module->title, (string) $formation->getKey(), $formation->title, 'Nouveau module', 'Commencez Livewire Forms.', route('formations.learn', ['formation' => $formation->slug]), 'announcements'), $learner, []],
        [new InPersonSessionReminder($approvedRegistration), $learner, []],
        [new LearningAccessExpiring($approvedRegistration), $learner, []],
        [new InactiveLearnerReminder, $learner, []],
        [new CertificatePublished($certificate), $learner, ['GD-CERT-994422']],
        [new CertificateReadyForPublication($certificate), $trainer, ['GD-CERT-994422']],
        [new CommunityModerationAlertSubmitted($moderationAlert), $trainer, []],
        [new ContactReceived($contact, true), $trainer, ['contact.secret@example.test', 'CONTACT-BODY-PRIVATE']],
        [new ContentReportSubmitted($commentReport), $trainer, ['REPORT-DETAILS-PRIVATE']],
        [new FormationModulePurchaseAdminAlert($modulePurchase), $trainer, ['79.99', '79,99', 'USD', 'PAY-SECRET-5588', 'aminata.secret@example.test']],
        [new CompetitionResultsPublished($announcement), $learner, []],
        [new CompetitionSubmissionReceived($announcement, $announcementRegistration), $trainer, ['aminata.secret@example.test']],
        [new TrainerDailySummary([['title' => 'Copie', 'message' => 'À examiner']]), $trainer, []],
        [new WeeklyLearningDigestNotification(['completed_modules' => 3, 'reward_points' => 450, 'streak_days' => 5, 'next_title' => 'Tests Pest', 'next_url' => route('formations.index')]), $learner, ['450']],
    ];

    foreach ($cases as [$notification, $notifiable, $forbidden]) {
        $webPush = $notification->toWebPush($notifiable);
        $inAppPayload = $notification->toArray($notifiable);

        expect($webPush)->toBeInstanceOf(WebPushMessage::class);
        assertExplicitWebPushPayload($webPush->toArray(), $forbidden);
        expect($inAppPayload)->toHaveKeys(['title', 'message'])
            ->and($inAppPayload['title'])->toBeString()->not->toBe('')->not->toContain('Nouvelle notification')
            ->and($inAppPayload['message'])->toBeString()->not->toBe('');
    }
});

it('dispatches toWebPush metadata through PusherBeamsChannel without leaking grades', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://gaudev-test-instance.pushnotifications.pusher.com/publish_api/v1/instances/gaudev-test-instance/publishes/users' => Http::response(['publishId' => 'push-reviewed'], 202),
    ]);

    $learner = User::factory()->create();
    $formation = Formation::factory()->create(['title' => 'Laravel 13', 'slug' => 'laravel-13']);
    $module = FormationModule::factory()->create(['formation_id' => $formation->getKey(), 'slug' => 'sanctum']);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'API REST avec Sanctum',
        'slug' => 'api-rest-sanctum',
        'description' => 'Consigne',
        'points' => 20,
    ]);
    $submission = UserProjectSubmission::query()->create([
        'user_id' => $learner->getKey(),
        'module_project_id' => $project->getKey(),
        'status' => UserProjectSubmission::STATUS_SUBMITTED,
        'grade' => 17,
        'feedback' => 'Très bien',
        'submitted_at' => now(),
    ]);

    app(PusherBeamsChannel::class)->send($learner, new ProjectSubmissionReviewed($submission));

    Http::assertSent(function (Request $request) use ($project): bool {
        $web = $request['web'];

        return $web['notification']['title'] === 'Votre devoir a été corrigé'
            && str_contains($web['notification']['body'], 'API REST avec Sanctum')
            && ! str_contains($web['notification']['body'], '17')
            && ! str_contains($web['notification']['body'], '20')
            && $web['data']['tag'] === 'devoir-'.$project->getKey()
            && $web['data']['type'] === 'project_submission_reviewed'
            && $web['data']['actions'] === [['action' => 'open', 'title' => 'Voir la correction']];
    });
});

it('respects push_reminders preference on newly push-enabled notifications', function (): void {
    $learnerWithoutPush = User::factory()->create();
    $learnerWithPush = User::factory()->create([
        'preferences' => ['notification_channels' => ['learner' => ['push_reminders' => true]]],
    ]);
    $trainerWithoutPush = User::factory()->create();
    $trainerWithPush = User::factory()->create([
        'preferences' => ['notification_channels' => ['trainer' => ['push_reminders' => true]]],
    ]);

    $formation = Formation::factory()->create();
    $registration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learnerWithPush->getKey(),
    ]);
    $certificate = FormationCertificate::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_registration_id' => $registration->getKey(),
        'user_id' => $learnerWithPush->getKey(),
        'certificate_number' => 'GD-TEST-001',
        'issued_at' => now(),
        'published_at' => now(),
    ]);

    foreach ([
        new FormationRegistrationSubmitted($registration),
        new FormationRegistrationStatusChanged($registration),
        new CertificatePublished($certificate),
    ] as $notification) {
        expect($notification->via($learnerWithoutPush))->not->toContain(PusherBeamsChannel::class)
            ->and($notification->via($learnerWithPush))->toContain(PusherBeamsChannel::class);
    }

    $adminAlert = new FormationRegistrationAdminAlert($registration);
    expect($adminAlert->via($trainerWithoutPush))->not->toContain(PusherBeamsChannel::class)
        ->and($adminAlert->via($trainerWithPush))->toContain(PusherBeamsChannel::class);

    $accountCreated = new AccountCreatedForTeam($learnerWithPush);
    expect($accountCreated->via($trainerWithoutPush))->not->toContain(PusherBeamsChannel::class)
        ->and($accountCreated->via($trainerWithPush))->toContain(PusherBeamsChannel::class);

    $welcome = new WelcomeToPlatform;
    expect($welcome->via($learnerWithoutPush))->not->toContain(PusherBeamsChannel::class)
        ->and($welcome->via($learnerWithPush))->toContain(PusherBeamsChannel::class);

    $featureAnnouncement = Announcement::factory()->make([
        'type' => 'feature',
        'event_type' => null,
        'requires_paid_registration' => false,
        'price' => 0,
    ]);
    $featureNotification = new AnnouncementPublished($featureAnnouncement);
    expect($featureNotification->via($learnerWithoutPush))->not->toContain(PusherBeamsChannel::class)
        ->and($featureNotification->via($learnerWithPush))->toContain(PusherBeamsChannel::class);

    $regularAnnouncement = Announcement::factory()->make([
        'type' => 'info',
        'event_type' => null,
        'requires_paid_registration' => false,
        'price' => 0,
    ]);
    expect((new AnnouncementPublished($regularAnnouncement))->via($learnerWithPush))
        ->not->toContain(PusherBeamsChannel::class);
});

it('sends feature announcements to all active users including administrators and trainers', function (): void {
    Notification::fake();

    $learner = User::factory()->create([
        'preferences' => ['notification_channels' => ['learner' => ['push_reminders' => true]]],
    ]);
    $admin = User::factory()->create([
        'preferences' => ['notification_channels' => ['trainer' => ['push_reminders' => true]]],
    ]);
    $admin->assignRole(Role::findOrCreate('admin', 'web'));
    $trainer = User::factory()->create([
        'preferences' => ['notification_channels' => ['trainer' => ['push_reminders' => true]]],
    ]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));
    $inactiveUser = User::factory()->create();
    $inactiveUser->update(['is_active' => false]);

    $announcement = Announcement::factory()->create([
        'target_audience' => 'all',
        'type' => 'feature',
        'event_type' => null,
        'requires_paid_registration' => false,
        'price' => 0,
    ]);

    $this->artisan('app:send-active-announcement-notifications')->assertSuccessful();
    $this->artisan('app:send-active-announcement-notifications')->assertSuccessful();

    foreach ([$learner, $admin, $trainer] as $recipient) {
        Notification::assertSentToTimes($recipient, AnnouncementPublished::class, 1);
    }

    Notification::assertNotSentTo($inactiveUser, AnnouncementPublished::class);
    Notification::assertSentTo($admin, AnnouncementPublished::class, fn (AnnouncementPublished $notification): bool => in_array(PusherBeamsChannel::class, $notification->via($admin), true));
    Notification::assertSentTo($trainer, AnnouncementPublished::class, fn (AnnouncementPublished $notification): bool => in_array(PusherBeamsChannel::class, $notification->via($trainer), true));
    expect($announcement->fresh()->notifications_dispatched_at)->not->toBeNull();
});
