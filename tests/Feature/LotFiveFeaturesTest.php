<?php

use App\Actions\Formations\IssueFormationCertificate;
use App\Actions\Questions\GenerateQuestionAssistantAnswer;
use App\Models\Announcement;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\CampusProject;
use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Models\FormationQuestionReply;
use App\Models\FormationRegistration;
use App\Models\Post;
use App\Models\Project;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('opens floating Assistant GauDev for new users and lets them collapse and reopen it', function (): void {
    $learner = User::factory()->create(['name' => 'Ketsia']);

    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    $module = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Routing & Livewire 4',
        'is_active' => true,
    ]);

    UserModuleProgress::query()->create([
        'user_id' => $learner->getKey(),
        'formation_module_id' => $module->getKey(),
        'status' => 'in_progress',
        'last_accessed_at' => now()->subHour(),
    ]);

    Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'atelier',
        'event_format' => 'online',
        'event_starts_at' => now()->addDays(2),
        'title' => 'Atelier Laravel Live',
        'message' => 'Session pratique hebdomadaire.',
        'is_active' => true,
    ]);

    actingAs($learner);

    get(route('dashboard'))
        ->assertOk()
        ->assertSee('Assistant GauDev')
        ->assertDontSee('aria-label="Ouvrir Assistant GauDev"', false);

    Livewire::test('assistant.floating-coach')
        ->call('openCoach')
        ->assertSet('isOpen', true)
        ->assertSet('showSidebar', false)
        ->call('closeCoach')
        ->assertSet('isOpen', false);

    Livewire::test('assistant.floating-coach')
        ->assertSet('isOpen', false)
        ->call('openCoach')
        ->assertSet('isOpen', true);
});

it('opens the floating assistant without opening its discussion sidebar', function (): void {
    actingAs(User::factory()->create());

    Livewire::test('assistant.floating-coach')
        ->assertSeeHtml('--assistant-panel-width')
        ->assertSet('showSidebar', false)
        ->set('isOpen', false)
        ->call('openCoach')
        ->assertSet('isOpen', true)
        ->assertSet('showSidebar', false)
        ->call('toggleSidebar')
        ->assertSet('showSidebar', true)
        ->assertSet('isOpen', true)
        ->call('toggleExpanded')
        ->assertSet('isExpanded', true)
        ->assertSet('isOpen', true);
});

it('renders the upgraded gallery and footer links for gallery, premium, and work with us', function (): void {
    get(route('gallery'))
        ->assertOk()
        ->assertSee('Galerie')
        ->assertDontSee('◈');

    Livewire::test('footer.footer')
        ->assertSee(route('gallery'))
        ->assertSee(route('work-with-us'))
        ->assertSee(route('premium.index'));
});

it('renders blog, project, and service show pages cleanly without blocking hero opacity-0', function (): void {
    $author = User::factory()->create();
    $author->assignRole(Role::findOrCreate('formateur', 'web'));

    $post = Post::factory()->create([
        'user_id' => $author->getKey(),
        'status' => 'published',
        'published_at' => now()->subDay(),
        'title' => 'Architecture Laravel Moderne',
    ]);

    $project = Project::factory()->create([
        'is_active' => true,
        'title' => 'Plateforme FinTech Kivu',
    ]);

    $service = Service::factory()->create([
        'is_active' => true,
        'title' => 'Audit Architecture & Cloud',
    ]);

    get(route('posts.show', $post->slug))
        ->assertOk()
        ->assertSee('Architecture Laravel Moderne')
        ->assertDontSee('x-data="cspState"');

    get(route('projects.show', $project->slug))
        ->assertOk()
        ->assertSee('Plateforme FinTech Kivu')
        ->assertDontSee('projectShowHeroReveal');

    get(route('services.show', $service->slug))
        ->assertOk()
        ->assertSee('Audit Architecture & Cloud')
        ->assertSee('Configurer un projet');
});

it('separates learner and trainer fields in Mon profil settings', function (): void {
    $learner = User::factory()->create(['public_learning_profile' => true]);

    Livewire::actingAs($learner)
        ->test('pages::settings.profile')
        ->assertSee('Espace Apprenant')
        ->assertDontSee('Profil Formateur')
        ->set('careerGoal', 'Maîtriser Pest & TDD')
        ->set('emailFrequency', 'daily')
        ->set('professionalTitle', 'Tentative non formateur')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $learner->refresh();
    expect($learner->professional_title)->toBeNull()
        ->and($learner->safeSocialLinks())->toBe([]);

    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('formateur', 'web'));

    Livewire::actingAs($trainer)
        ->test('pages::settings.profile')
        ->assertSee('Profil Formateur')
        ->set('professionalTitle', 'Architecte Laravel & Mentor')
        ->set('bio', 'Accompagnement backend & frontend.')
        ->set('linkedinUrl', 'https://linkedin.com/in/gaudev')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $trainer->refresh();
    expect($trainer->professional_title)->toBe('Architecte Laravel & Mentor')
        ->and($trainer->safeSocialLinks())->toBe(['linkedin' => 'https://linkedin.com/in/gaudev']);
});

it('displays clear admission test verdict, criteria, and safe return link for candidates', function (): void {
    $candidate = User::factory()->create(['email_verified_at' => now()]);
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('formateur', 'web'));

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'price' => 0,
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'requires_admission_test' => false,
    ]);

    $admissionTest = Assessment::factory()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => null,
        'type' => 'admission',
        'title' => 'Test d’admission Backend PHP',
        'passing_score' => 60,
        'attempts_limit' => 2,
        'duration_minutes' => 20,
        'is_active' => true,
    ]);

    $formation->forceFill([
        'requires_admission_test' => true,
        'admission_assessment_id' => $admissionTest->getKey(),
    ])->save();

    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $admissionTest->getKey(),
        'question_text' => 'Quel mot-clé déclare une interface en PHP ?',
        'type' => 'multiple_choice',
        'points' => 10,
        'sort_order' => 1,
    ]);

    $correctOption = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'interface',
        'is_correct' => true,
    ]);

    AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'implement',
        'is_correct' => false,
    ]);

    actingAs($candidate);

    Livewire::test('assessments.take-assessment', ['assessment' => $admissionTest])
        ->assertSee('Test d’admission préalable :')
        ->assertSee(route('formations.show', $formation->slug))
        ->set("answers.{$question->getKey()}", $correctOption->getKey())
        ->call('submit')
        ->assertRedirect(route('formations.registration', $formation->slug));

    Livewire::test('assessments.take-assessment', ['assessment' => $admissionTest])
        ->assertSet('showResults', true)
        ->assertSee('Décision d’admission')
        ->assertSee('Admission validée ! Votre inscription à la formation est débloquée.')
        ->assertSee('M’inscrire à la formation');

    expect(UserAssessmentAttempt::query()->where('user_id', $candidate->getKey())->first()?->passed)->toBeTrue();
});

it('automatically provides an Assistant GauDev answer in Q&R when no trainer has replied', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('formateur', 'web'));
    $learner = User::factory()->create(['email_verified_at' => now()]);

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'price' => 0,
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'requires_admission_test' => false,
    ]);

    $module = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Migrations & Eloquent',
        'is_active' => true,
        'is_paid' => false,
        'prerequisite_module_id' => null,
    ]);
    FormationRegistration::query()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'status' => 'approved',
        'payment_status' => FormationRegistration::PAYMENT_FREE,
        'approved_at' => now(),
    ]);

    actingAs($learner);

    $component = Livewire::test('pages::questions')
        ->set('questionModuleId', $module->getKey())
        ->set('questionTitle', 'Comment indexe-t-on une colonne UUID ?')
        ->set('questionData.body', 'J’hésite entre foreignUuid et index simple dans ma migration.')
        ->call('createQuestion')
        ->assertHasNoErrors();

    $question = FormationQuestion::query()->where('user_id', $learner->getKey())->firstOrFail();

    $component->call('openAssistantSheet')
        ->assertSet('showAssistantSheet', true)
        ->assertSee('Assistant GauDev · Q&R Intelligent');

    expect($question->ai_answer)->not->toBeNull()
        ->and($question->ai_answered_at)->not->toBeNull()
        ->and($question->hasTrainerReply())->toBeFalse();

    // Once a trainer replies, requesting fallback informs that a trainer already answered
    FormationQuestionReply::query()->create([
        'formation_question_id' => $question->getKey(),
        'user_id' => $trainer->getKey(),
        'body' => 'Utilisez foreignUuid()->constrained()->cascadeOnDelete().',
    ]);

    expect($question->fresh()->hasTrainerReply())->toBeTrue();

    $before = $question->ai_answer;
    app(GenerateQuestionAssistantAnswer::class)->execute($question->fresh(), true);
    expect($question->fresh()->ai_answer)->toBe($before);
});

it('modernizes pro cookie consent without the floating bottom-left button', function (): void {
    Livewire::test('cookie-consent')
        ->assertSet('showBanner', true)
        ->assertSee('Confidentialité GauDev')
        ->assertDontSee('RGPD v2.0')
        ->call('openCookiePreferences')
        ->assertSet('showPreferences', true)
        ->assertSee('Centre de préférences')
        ->set('consents.analytics', true)
        ->call('savePreferences')
        ->assertSet('showBanner', false)
        ->assertSet('showPreferences', false)
        ->assertDontSee('Gérer mes préférences de cookies');
});

it('renders full-width video stage on formation learn page and modernized VIP pass on announcement registration', function (): void {
    $trainer = User::factory()->create();
    $trainer->assignRole(Role::findOrCreate('formateur', 'web'));

    $learner = User::factory()->create(['email_verified_at' => now()]);

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'price' => 0,
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'requires_admission_test' => false,
    ]);

    $module = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Modèle relationnel avancé',
        'is_active' => true,
        'is_paid' => false,
        'prerequisite_module_id' => null,
    ]);
    Storage::fake('local');
    $mp4Signature = pack('N', 24).'ftypisom'.pack('N', 512).'isomiso2';
    $module->addMedia(UploadedFile::fake()->createWithContent('lesson.mp4', $mp4Signature))
        ->toMediaCollection('videos');

    FormationRegistration::query()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'status' => 'approved',
        'payment_status' => FormationRegistration::PAYMENT_FREE,
        'approved_at' => now(),
    ]);

    actingAs($learner)
        ->get(route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]))
        ->assertOk()
        ->assertSee('Modèle relationnel avancé')
        ->assertSee('aspect-video w-full')
        ->assertDontSee('mx-auto max-w-4xl');

    $announcement = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'atelier',
        'event_format' => 'online',
        'event_starts_at' => now()->addDays(3),
        'event_ends_at' => now()->addDays(3)->addHours(2),
        'requires_paid_registration' => true,
        'price' => 0,
        'currency' => 'USD',
        'title' => 'Masterclass Architecture Laravel',
        'message' => 'Session live interactive avec exercices.',
        'is_active' => true,
    ]);

    $redirectResponse = get(route('announcements.registration.start', $announcement));
    $redirectResponse->assertRedirect();

    get($redirectResponse->headers->get('Location'))
        ->assertOk()
        ->assertSee('Masterclass Architecture Laravel')
        ->assertSee('Aperçu du billet nominatif')
        ->assertSee('Réserver une place');
});

it('renders the official PDF-aligned certificate and evaluation transcript with public verification', function (): void {
    $trainer = User::factory()->create(['name' => 'Gauthier Formateur']);
    $trainer->assignRole(Role::findOrCreate('formateur', 'web'));

    $learner = User::factory()->create([
        'name' => 'Clarisse Mbongo',
        'email_verified_at' => now(),
    ]);

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'title' => 'Laravel de A à Z',
        'delivery_mode' => 'online',
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $module = FormationModule::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Eloquent ORM et bases de données',
        'is_active' => true,
    ]);

    $moduleAssessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Quiz Eloquent',
        'type' => 'quiz',
        'passing_score' => 70,
        'is_active' => true,
    ]);

    $exam = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => null,
        'title' => 'Examen Final Laravel',
        'type' => 'exam',
        'passing_score' => 70,
        'is_active' => true,
    ]);

    $registration = FormationRegistration::query()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'status' => FormationRegistration::STATUS_APPROVED,
        'payment_status' => FormationRegistration::PAYMENT_FREE,
        'approved_at' => now()->subDays(5),
    ]);

    UserModuleProgress::query()->create([
        'user_id' => $learner->getKey(),
        'formation_module_id' => $module->getKey(),
        'status' => 'completed',
        'completed_at' => now()->subDay(),
    ]);

    UserAssessmentAttempt::query()->create([
        'user_id' => $learner->getKey(),
        'assessment_id' => $moduleAssessment->getKey(),
        'status' => 'graded',
        'score' => 88,
        'passed' => true,
        'completed_at' => now(),
    ]);

    UserAssessmentAttempt::query()->create([
        'user_id' => $learner->getKey(),
        'assessment_id' => $exam->getKey(),
        'status' => 'graded',
        'score' => 88,
        'passed' => true,
        'completed_at' => now(),
    ]);

    $certificate = app(IssueFormationCertificate::class)($registration);

    expect($certificate)->toBeInstanceOf(FormationCertificate::class);

    get(route('formations.certificates.show', $certificate->certificate_number))
        ->assertOk()
        ->assertSee('Clarisse Mbongo')
        ->assertSee('Laravel de A à Z')
        ->assertSee('Certificat officiel')
        ->assertSee('Relevé de résultats des évaluations')
        ->assertSee('Eloquent ORM et bases de données')
        ->assertSee('Examen final')
        ->assertSee('88 %')
        ->assertDontSee('Moderne émeraude')
        ->assertDontSee('Édition sombre')
        ->assertDontSee('Compétences validées');

    get(route('certificates.verify', ['code' => $certificate->certificate_number]))
        ->assertOk()
        ->assertSee('Cette attestation est valide')
        ->assertSee('Clarisse Mbongo')
        ->assertSee($certificate->certificate_number);

    get(route('certificates.verify', ['code' => 'GDV-INCONNU-0000']))
        ->assertOk()
        ->assertSee('Aucun certificat trouvé pour ce code');
});

it('renders split obsidian auth pages and master-detail billing layout with printable receipt', function (): void {
    get(route('login'))
        ->assertOk()
        ->assertSee('Heureux de vous revoir')
        ->assertSee('href="'.route('home').'"', false);

    get(route('register'))
        ->assertOk()
        ->assertSee('Créer mon compte')
        ->assertSee('Au moins 8 caractères');

    get(route('password.request'))
        ->assertOk()
        ->assertSee('Mot de passe oublié ?');

    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'title' => 'Architecture API Laravel',
        'price' => 150.00,
        'currency' => 'USD',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $registration = FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'status' => FormationRegistration::STATUS_APPROVED,
        'payment_status' => FormationRegistration::PAYMENT_PAID,
        'payment_method' => 'mobile_money',
        'payment_provider' => 'mpesa',
        'payment_reference' => 'MP-990011',
        'invoice_number' => 'REC-2026-0042',
        'amount' => 150.00,
        'currency' => 'USD',
        'approved_at' => now(),
    ]);

    actingAs($learner)
        ->get(route('dashboard.billing'))
        ->assertOk()
        ->assertSee('Total réglé')
        ->assertSee('Reçus disponibles')
        ->assertSee('Architecture API Laravel')
        ->assertSee('Télécharger le reçu')
        ->assertSee('Une facture au nom d’une entreprise ?');

    Livewire::actingAs($learner)
        ->test('pages::billing')
        ->call('setStatusFilter', 'pending')
        ->assertSet('statusFilter', 'pending')
        ->call('setStatusFilter', 'all')
        ->assertSet('statusFilter', 'all')
        ->assertSee('REC-2026-0042');

    actingAs($learner)
        ->get(route('payments.invoice', ['type' => 'formation', 'id' => $registration->getKey()]))
        ->assertOk()
        ->assertSee('Reçu de paiement')
        ->assertSee('REC-2026-0042')
        ->assertSee('MP-990011')
        ->assertSee('Payé');
});

it('opens a requested checkout without keeping its launch parameters in the refresh URL', function (): void {
    $learner = User::factory()->create();
    $registration = FormationRegistration::factory()->create([
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
        'amount' => 75.00,
    ]);

    Livewire::withQueryParams([
        'checkout' => 'formation',
        'record' => (string) $registration->getKey(),
        'coupon' => 'RWD-MRRMDQ',
    ])
        ->actingAs($learner)
        ->test('pages::billing')
        ->assertSet('showPaymentModal', true)
        ->assertSet('checkoutTargetType', 'formation')
        ->assertSet('couponCode', 'RWD-MRRMDQ')
        ->assertSee('history.replaceState', false)
        ->assertSee('searchParams.delete', false);
});

it('renders campus Flux cards, listbox trainer picker, icon tabs, and work-with-us Flux controls', function (): void {
    $learner = User::query()->findOrFail(User::factory()->create([
        'email_verified_at' => now(),
        'campus_status' => 'verified',
        'campus_verified_at' => now(),
        'campus_university' => 'Université GauDev',
        'campus_consent_at' => now(),
    ])->getKey());

    $trainer = User::query()->findOrFail(User::factory()->create([
        'name' => 'Gauthier Lobanga',
        'is_active' => true,
        'email_verified_at' => now(),
        'professional_title' => 'Software Engineer',
    ])->getKey());
    $trainer->assignRole([
        Role::findOrCreate('formateur', 'web'),
        Role::findOrCreate('trainer', 'web'),
    ]);

    CampusProject::factory()->create([
        'user_id' => $learner->getKey(),
        'title' => 'Plateforme IA Campus',
    ]);

    $competition = Announcement::query()->create([
        'created_by' => $trainer->getKey(),
        'title' => 'Défi Laravel Architecture',
        'message' => 'Défi ouvert',
        'event_type' => 'competition',
        'competition_format' => 'code_challenge',
        'event_starts_at' => now()->addDay(),
        'event_ends_at' => now()->addDays(5),
        'is_active' => true,
        'target_audience' => 'all',
        'type' => 'info',
    ]);

    actingAs($learner)
        ->get(route('dashboard.campus'))
        ->assertOk()
        ->assertSee('Accueil')
        ->assertSee('Suivi TFC')
        ->assertSee('Soutien et rendez-vous')
        ->assertSee('Groupes')
        ->assertSee('Confidentialité')
        ->assertSee('Plateforme IA Campus')
        ->assertSee('data-flux-checkbox-group-cards', false);

    Livewire::actingAs($learner)
        ->test('pages::campus')
        ->call('setTab', 'meetings')
        ->assertSee('Demander un rendez-vous')
        ->assertSee('data-flux-radio-group-cards', false)
        ->assertSee('Gauthier Lobanga')
        ->call('setTab', 'privacy')
        ->assertSee('Préférences de confidentialité Campus')
        ->assertSee('data-flux-checkbox-group-cards', false);

    actingAs($trainer)
        ->get('/trainer/competitions')
        ->assertOk()
        ->assertSee('Défi Laravel Architecture')
        ->assertSee('Gestion des concours');

    actingAs($trainer)
        ->get(route('trainer.competitions.corrections', $competition))
        ->assertOk()
        ->assertSee('Corrections du jury')
        ->assertSee('Progression globale du jury');

    actingAs($trainer)
        ->get('/trainer/campus')
        ->assertOk()
        ->assertSee('Espace Campus')
        ->assertSee('À vérifier');

    get(route('concours.index'))
        ->assertOk()
        ->assertSee('Formats gratuits et payants');

    get(route('work-with-us'))
        ->assertOk()
        ->assertSee('data-flux-radio-group-cards', false)
        ->assertSee('data-flux-checkbox-group-cards', false);
});
