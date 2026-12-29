<?php

use App\Actions\Community\ModerateReportedContent;
use App\Mail\NewsletterCampaignMail;
use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\CommentReport;
use App\Models\CommunityPost;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Models\FormationRegistration;
use App\Models\Newsletter;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSend;
use App\Models\Role;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Notifications\ContentReportSubmitted;
use App\Services\AnnouncementEventAccessLink;
use App\Services\CalendarEventPresenter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('dispatches scheduled newsletter campaigns by segment and tracks opens, clicks, and preferences', function (): void {
    Mail::fake();

    $author = User::factory()->create();

    $matchingSubscriber = Newsletter::query()->create([
        'email' => 'laravel-fan@example.com',
        'prenom' => 'Amina',
        'preferences' => ['categories' => ['formations'], 'frequence' => 'hebdomadaire'],
        'token_confirmation' => Str::random(60),
        'confirmed_at' => now(),
        'is_active' => true,
    ]);

    $otherSubscriber = Newsletter::query()->create([
        'email' => 'design-only@example.com',
        'preferences' => ['categories' => ['projets'], 'frequence' => 'mensuel'],
        'token_confirmation' => Str::random(60),
        'confirmed_at' => now(),
        'is_active' => true,
    ]);

    $campaign = NewsletterCampaign::query()->create([
        'titre' => 'Nouvelle cohorte Laravel',
        'sujet' => 'Ouverture des inscriptions',
        'contenu_html' => '<p>Découvrez <a href="https://gaudev.test/formations">nos formations</a>.</p>',
        'segments_cibles' => ['categories' => ['formations'], 'frequence' => 'hebdomadaire'],
        'status' => NewsletterCampaign::STATUS_PROGRAMME,
        'scheduled_at' => now()->subMinute(),
        'cree_par' => $author->getKey(),
    ]);

    expect($campaign->estimatedRecipientsCount())->toBe(1);

    $this->artisan('app:process-newsletter-campaigns')->assertSuccessful();

    Mail::assertSent(NewsletterCampaignMail::class, 1);
    Mail::assertSent(NewsletterCampaignMail::class, fn (NewsletterCampaignMail $mail): bool => $mail->hasTo($matchingSubscriber->email));
    Mail::assertNotSent(NewsletterCampaignMail::class, fn (NewsletterCampaignMail $mail): bool => $mail->hasTo($otherSubscriber->email));

    $campaign->refresh();
    expect($campaign->status)->toBe(NewsletterCampaign::STATUS_ENVOYE)
        ->and($campaign->total_envoyes)->toBe(1);

    $send = NewsletterSend::query()->where('campaign_id', $campaign->getKey())->firstOrFail();

    $this->get(route('newsletter.track.open', ['send' => $send]))->assertForbidden();

    $this->get(URL::signedRoute('newsletter.track.open', ['send' => $send]))->assertOk();
    $this->get(URL::signedRoute('newsletter.track.click', ['send' => $send, 'url' => 'https://gaudev.test/formations']))
        ->assertRedirect('https://gaudev.test/formations');

    $campaign->refresh();
    expect($campaign->total_ouverts)->toBe(1)
        ->and($campaign->total_clics)->toBe(1);

    $this->post(route('newsletter.preferences.update', $matchingSubscriber->token_confirmation), [
        'categories' => ['formations', 'evenements'],
        'frequence' => 'mensuel',
        'is_active' => '1',
    ])->assertRedirect();

    expect($matchingSubscriber->fresh()->preferences_frequence)->toBe('mensuel')
        ->and($matchingSubscriber->fresh()->preferences_categories)->toBe(['formations', 'evenements']);
});

it('handles Q&A reporting notifications, auto-hiding threshold, and trainer moderation', function (): void {
    Notification::fake();

    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    $author = User::factory()->create();
    $reporters = User::factory()->count(3)->create();

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    $module = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'is_active' => true,
    ]);

    foreach (collect([$author])->merge($reporters) as $learner) {
        FormationRegistration::factory()->approved()->create([
            'formation_id' => $formation->getKey(),
            'user_id' => $learner->getKey(),
            'payment_status' => FormationRegistration::PAYMENT_FREE,
        ]);
    }

    $question = FormationQuestion::query()->create([
        'formation_module_id' => $module->getKey(),
        'user_id' => $author->getKey(),
        'title' => 'Message suspect à vérifier',
        'body' => 'Contenu test pour signalement.',
    ]);

    foreach ($reporters as $reporter) {
        Livewire::actingAs($reporter)
            ->test('pages::questions')
            ->call('selectQuestion', (string) $question->getKey())
            ->call('startReport', 'question', (string) $question->getKey())
            ->set('reportReason', 'spam')
            ->set('reportDetails', 'Lien promotionnel non sollicité')
            ->call('submitReport')
            ->assertHasNoErrors();
    }

    Notification::assertSentTo($trainer, ContentReportSubmitted::class);
    expect($question->fresh()->is_hidden)->toBeTrue();

    $report = CommentReport::query()->where('formation_question_id', $question->getKey())->firstOrFail();

    Livewire::actingAs($trainer)
        ->test('pages::questions')
        ->call('moderateReport', (string) $report->getKey(), 'restore');

    expect($question->fresh()->is_hidden)->toBeFalse()
        ->and($report->fresh()->status)->toBe(CommentReport::STATUS_RESOLVED);

    app(ModerateReportedContent::class)->dismiss($report->fresh(), $trainer, 'Signalement clos');
    expect($report->fresh()->status)->toBe(CommentReport::STATUS_DISMISSED);
});

it('displays team member filters, trainer professional details, profile settings, and certificates', function (): void {
    TeamMember::query()->create([
        'name' => 'Sarah Kanku',
        'role' => 'Lead Designer',
        'bio' => 'Experte UX/UI.',
        'social_links' => [
            'github' => 'https://github.com/sarahk',
            'twitter' => 'javascript:alert(1)',
        ],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    Livewire::test('equipe.equipe')
        ->assertSee('Sarah Kanku')
        ->assertSee('https://github.com/sarahk', false)
        ->assertDontSee('javascript:alert(1)', false);

    $trainer = User::factory()->create([
        'name' => 'Gauthier Lobanga',
        'professional_title' => 'Software Engineer',
        'bio' => 'Architecte Laravel & formateur Full-Stack.',
        'social_links' => [
            'github' => 'https://github.com/gauthier',
            'x' => 'javascript:evil()',
        ],
    ]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    expect($trainer->safeSocialLinks())->toBe(['github' => 'https://github.com/gauthier']);

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('formations.show', $formation))
        ->assertOk()
        ->assertSee('Gauthier Lobanga')
        ->assertSee('Software Engineer')
        ->assertSee('Formateur de la formation')
        ->assertSee('Architecte Laravel & formateur Full-Stack.');

    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('formateur', 'web'));
    Livewire::actingAs($trainer)
        ->test('pages::settings.profile')
        ->assertSee('Profil Formateur')
        ->set('professionalTitle', 'Formateur Laravel Senior')
        ->set('bio', 'Architecte PHP 8.4 & formateur.')
        ->set('githubUrl', 'https://github.com/trainer-gaudev')
        ->set('emailFrequency', 'weekly')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $trainer->refresh();
    expect($trainer->professional_title)->toBe('Formateur Laravel Senior')
        ->and($trainer->safeSocialLinks())->toBe(['github' => 'https://github.com/trainer-gaudev']);

    $learner = User::factory()->create(['public_learning_profile' => true]);
    Livewire::actingAs($learner)
        ->test('pages::settings.profile')
        ->assertDontSee('Profil Formateur')
        ->set('careerGoal', 'Maîtriser Livewire 4')
        ->set('emailFrequency', 'weekly')
        ->set('professionalTitle', 'Ne doit pas être enregistré pour apprenant')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $learner->refresh();
    expect($learner->professional_title)->toBeNull()
        ->and($learner->safeSocialLinks())->toBe([]);

    $registration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    FormationCertificate::factory()->create([
        'formation_registration_id' => $registration->getKey(),
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'certificate_number' => 'GD-2026-0001',
        'issued_at' => now(),
        'published_at' => now(),
    ]);

    $this->get(route('learners.show', $learner))
        ->assertOk()
        ->assertSee('GD-2026-0001');
});

it('keeps the selected question while filtering its current module and switches to a question in another module', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('formateur', 'web'));

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'is_active' => true,
    ]);
    $firstModule = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'is_active' => true,
    ]);
    $secondModule = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'is_active' => true,
    ]);
    $firstQuestion = FormationQuestion::factory()->create([
        'formation_module_id' => $firstModule->getKey(),
        'user_id' => $trainer->getKey(),
    ]);
    $selectedQuestion = FormationQuestion::factory()->create([
        'formation_module_id' => $firstModule->getKey(),
        'user_id' => $trainer->getKey(),
    ]);
    $questionInSecondModule = FormationQuestion::factory()->create([
        'formation_module_id' => $secondModule->getKey(),
        'user_id' => $trainer->getKey(),
    ]);

    Livewire::actingAs($trainer)
        ->test('pages::questions')
        ->call('selectQuestion', (string) $selectedQuestion->getKey())
        ->set('moduleId', (string) $firstModule->getKey())
        ->assertSet('selectedQuestionId', (string) $selectedQuestion->getKey())
        ->set('moduleId', (string) $secondModule->getKey())
        ->assertSet('selectedQuestionId', (string) $questionInSecondModule->getKey())
        ->assertDontSee($firstQuestion->title);
});

it('allows trainers to auto-grade and finalize learner final exams', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    $learner = User::factory()->create();

    $this->actingAs($learner)->get(route('trainer.exams'))->assertForbidden();

    $formation = Formation::factory()->create(['user_id' => $trainer->getKey(), 'is_active' => true]);
    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Examen final Laravel',
        'type' => 'exam',
        'passing_score' => 50,
        'attempts_limit' => 2,
        'is_active' => true,
    ]);

    $qcm = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Quel outil formate le code Laravel ?',
        'type' => 'multiple_choice',
        'points' => 5,
        'sort_order' => 1,
    ]);
    $rightOpt = AssessmentOption::query()->create([
        'assessment_question_id' => $qcm->getKey(),
        'option_text' => 'Laravel Pint',
        'is_correct' => true,
    ]);
    AssessmentOption::query()->create([
        'assessment_question_id' => $qcm->getKey(),
        'option_text' => 'Composer',
        'is_correct' => false,
    ]);

    $textQ = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Quelle commande exécute les migrations ?',
        'type' => 'text',
        'accepted_answers' => "php artisan migrate\nartisan migrate",
        'points' => 5,
        'sort_order' => 2,
    ]);

    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $learner->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'completed',
        'started_at' => now()->subMinutes(15),
        'completed_at' => now(),
    ]);

    UserAssessmentAnswer::query()->create([
        'user_assessment_attempt_id' => $attempt->getKey(),
        'assessment_question_id' => $qcm->getKey(),
        'answer_text' => (string) $rightOpt->getKey(),
    ]);

    UserAssessmentAnswer::query()->create([
        'user_assessment_attempt_id' => $attempt->getKey(),
        'assessment_question_id' => $textQ->getKey(),
        'answer_text' => '  PHP Artisan Migrate ',
    ]);

    $this->actingAs($trainer)
        ->get(route('trainer.exams'))
        ->assertOk()
        ->assertSee('Examen final Laravel');

    Livewire::actingAs($trainer)
        ->test('pages::trainer-exams')
        ->call('autoGrade', (string) $attempt->getKey());

    $attempt->refresh();
    expect($attempt->status)->toBe('graded')
        ->and((float) $attempt->score)->toBe(100.0)
        ->and($attempt->passed)->toBeTrue();

    Livewire::actingAs($trainer)
        ->test('pages::trainer-exam-review', ['attempt' => $attempt])
        ->set('feedback', 'Excellente maîtrise !')
        ->call('saveReview')
        ->assertHasNoErrors();

    expect($attempt->fresh()->feedback)->toBe('Excellente maîtrise !');
});

it('provides a customizable Google Calendar board for trainers, learner events view, and ics export', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    $learner = User::factory()->create();
    $formation = Formation::factory()->create(['user_id' => $trainer->getKey(), 'is_active' => true]);

    Livewire::actingAs($trainer)
        ->test('pages::trainer-events')
        ->set('defaultView', 'week')
        ->set('weekStartsOn', 1)
        ->set('dayStartHour', 9)
        ->set('dayEndHour', 19)
        ->set('accentColor', 'sky')
        ->call('savePreferences')
        ->assertHasNoErrors()
        ->set('eventTitle', 'Atelier Livewire Avancé')
        ->set('eventMessage', 'Session pratique interactive')
        ->set('eventType', 'atelier')
        ->set('eventFormat', 'online')
        ->set('eventFormationId', (string) $formation->getKey())
        ->set('eventLocation', 'https://meet.example.test/atelier')
        ->set('eventStartsAt', now()->addMinutes(5)->format('Y-m-d\TH:i'))
        ->call('createEvent')
        ->assertHasNoErrors();

    expect($trainer->fresh()->resolvedCalendarSettings()['default_view'])->toBe('week');

    $announcement = Announcement::query()->where('title', 'Atelier Livewire Avancé')->firstOrFail();

    $registration = AnnouncementRegistration::query()->create([
        'announcement_id' => $announcement->getKey(),
        'user_id' => $learner->getKey(),
        'full_name' => $learner->name,
        'email' => $learner->email,
        'participant_type' => 'apprenant',
        'amount' => 0,
        'currency' => 'EUR',
        'payment_status' => AnnouncementRegistration::PAYMENT_FREE,
        'attendance_status' => AnnouncementRegistration::ATTENDANCE_REGISTERED,
        'terms_accepted_at' => now(),
    ]);

    Livewire::actingAs($trainer)
        ->test('pages::trainer-events')
        ->call('markAttendance', (string) $registration->getKey(), AnnouncementRegistration::ATTENDANCE_ATTENDED);

    expect($registration->fresh()->attendance_status)->toBe(AnnouncementRegistration::ATTENDANCE_ATTENDED);

    $this->actingAs($learner)
        ->get(route('dashboard.events'))
        ->assertOk()
        ->assertSee('googleAgendaBoard');

    $icsResponse = $this->actingAs($learner)->get(route('events.ics', $announcement));
    $icsResponse->assertOk();
    expect($icsResponse->headers->get('Content-Type'))->toContain('text/calendar')
        ->and($icsResponse->getContent())->toContain('BEGIN:VCALENDAR')
        ->and($icsResponse->getContent())->toContain('Atelier Livewire Avancé');

    $accessLink = app(AnnouncementEventAccessLink::class)->make($announcement, $registration);

    expect($accessLink)->not->toBeNull();

    $this->actingAs($learner)
        ->get((string) $accessLink)
        ->assertRedirect('https://meet.example.test/atelier');
});

it('supports community posts, likes, and trainer moderation on /communaute', function (): void {
    $member = User::factory()->create();
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    Livewire::actingAs($member)
        ->test('pages::community')
        ->set('postCategory', CommunityPost::CATEGORY_SHOWCASE)
        ->set('postTitle', 'Mon premier SAAS Laravel')
        ->set('postBody', 'Voici mon retour sur le déploiement et les tests Pest.')
        ->set('postTags', 'Laravel, Pest')
        ->call('createPost')
        ->assertHasNoErrors();

    $post = CommunityPost::query()->where('title', 'Mon premier SAAS Laravel')->firstOrFail();

    Livewire::actingAs($member)
        ->test('pages::community')
        ->call('toggleLike', (string) $post->getKey());

    expect($post->fresh()->likes_count)->toBe(1);

    Livewire::actingAs($member)
        ->test('pages::community')
        ->call('togglePin', (string) $post->getKey())
        ->assertForbidden();

    Livewire::actingAs($trainer)
        ->test('pages::community')
        ->call('togglePin', (string) $post->getKey())
        ->assertHasNoErrors();

    expect($post->fresh()->is_pinned)->toBeTrue();
});

it('withholds paid event calendar links until payment is confirmed', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $announcement = Announcement::factory()->create([
        'event_starts_at' => now()->addDays(3),
        'event_ends_at' => now()->addDays(3)->addHour(),
        'requires_paid_registration' => true,
        'price' => 25,
    ]);
    $registration = AnnouncementRegistration::factory()->create([
        'announcement_id' => $announcement->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => AnnouncementRegistration::PAYMENT_PENDING,
    ]);
    $presenter = app(CalendarEventPresenter::class);

    expect($presenter->fromAnnouncement($announcement, $registration)['icsUrl'])->toBeNull()
        ->and($presenter->fromAnnouncement($announcement, $registration)['googleCalendarUrl'])->toBeNull();

    $this->actingAs($learner)
        ->get(route('events.ics', $announcement))
        ->assertForbidden();

    $registration->update([
        'payment_status' => AnnouncementRegistration::PAYMENT_PAID,
        'paid_at' => now(),
    ]);

    $calendarEvent = $presenter->fromAnnouncement($announcement, $registration->fresh());
    expect($calendarEvent['icsUrl'])->toBe(route('events.ics', $announcement))
        ->and($calendarEvent['googleCalendarUrl'])->toContain('calendar.google.com');

    $this->actingAs($learner)
        ->get(route('events.ics', $announcement))
        ->assertOk();
});

it('hides the paid event agenda link on the registration confirmation until payment is confirmed', function (): void {
    $ticket = [
        'id' => 'TEST123456',
        'full_name' => 'Ada Lovelace',
        'email' => 'ada@example.test',
        'payment_status' => AnnouncementRegistration::PAYMENT_PENDING,
        'announcement' => [
            'title' => 'Atelier payant',
            'starts_at' => now()->addDays(3)->toIso8601String(),
            'ends_at' => now()->addDays(3)->addHour()->toIso8601String(),
            'format' => 'Atelier',
            'location' => 'En ligne',
            'url' => route('home'),
        ],
    ];

    $this->withSession(['announcement-registration-ticket' => $ticket])
        ->get(route('announcements.registration.complete'))
        ->assertOk()
        ->assertDontSee('calendar.google.com')
        ->assertDontSee('Ajouter à mon agenda')
        ->assertSee('Le lien agenda sera disponible après confirmation de votre paiement.');

    $ticket['payment_status'] = AnnouncementRegistration::PAYMENT_PAID;

    $this->withSession(['announcement-registration-ticket' => $ticket])
        ->get(route('announcements.registration.complete'))
        ->assertOk()
        ->assertSee('calendar.google.com')
        ->assertSee('Ajouter à mon agenda');
});
