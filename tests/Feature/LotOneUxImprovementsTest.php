<?php

use App\Actions\Assistant\AnswerPortfolioQuestion;
use App\Ai\Agents\PortfolioAssistantAgent;
use App\Models\Contact;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\ModuleProject;
use App\Models\PortfolioAnalyticsEvent;
use App\Models\Role;
use App\Models\Service;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserProjectSubmission;
use Illuminate\Http\Client\ConnectionException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('clears support ticket lookup inputs after checking a ticket reference', function (): void {
    $contact = Contact::query()->create([
        'nom' => 'Kabasele',
        'prenom' => 'Paul',
        'email' => 'support-user@example.com',
        'sujet' => 'Accès formation',
        'message' => 'Je souhaite vérifier le statut de mon ticket.',
        'status' => Contact::STATUS_LU,
    ]);

    Livewire::test('pages::site.contact', ['support' => true])
        ->set('ticketNumber', '#'.$contact->getKey())
        ->set('ticketEmail', 'support-user@example.com')
        ->call('lookupTicket')
        ->assertSet('ticketNumber', '')
        ->assertSet('ticketEmail', '')
        ->assertSet('ticketLookupSucceeded', true)
        ->assertSee('En cours d’examen');
});

it('sanitizes skill logo urls to http and https schemes and renders safe logos on skills index', function (): void {
    $safeSkill = Skill::query()->create([
        'name' => 'Laravel Framework',
        'level' => 95,
        'logo_url' => 'HTTPS://cdn.simpleicons.org/laravel/FF2D20',
    ]);

    $unsafeSkill = Skill::query()->create([
        'name' => 'Script Injected Skill',
        'level' => 10,
        'logo_url' => 'javascript:alert(1)',
    ]);

    expect($safeSkill->icon)->toBe('HTTPS://cdn.simpleicons.org/laravel/FF2D20')
        ->and($unsafeSkill->icon)->toBeNull();

    Livewire::test('pages::skills.index')
        ->assertSee('HTTPS://cdn.simpleicons.org/laravel/FF2D20', false)
        ->assertDontSee('javascript:alert(1)', false);
});

it('displays dynamic expertises on services index and detail pages', function (): void {
    $service = Service::query()->create([
        'title' => 'Audit Architecture Cloud',
        'slug' => 'audit-architecture-cloud',
        'excerpt' => 'Accompagnement technique sur mesure.',
        'content' => 'Contenu détaillé de la prestation.',
        'is_active' => true,
        'sort_order' => 1,
        'expertises' => [
            ['label' => 'Architecture Laravel', 'icon' => 'server-stack'],
            ['label' => 'Performance SQL', 'icon' => 'circle-stack'],
        ],
    ]);

    $this->get(route('services.index'))
        ->assertOk()
        ->assertSee('Architecture Laravel')
        ->assertSee('Performance SQL');

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertSee('Architecture Laravel')
        ->assertSee('Performance SQL');
});

it('renders visitor-friendly notices when assistant connection fails', function (): void {
    config()->set('ai.default', 'openai');
    config()->set('ai.providers.openai.key', 'test-key');

    Service::query()->create([
        'title' => 'Développement Laravel GauDev',
        'slug' => 'developpement-laravel-gaudev',
        'excerpt' => 'Services Laravel et Livewire par GauDev.',
        'content' => 'Accompagnement technique GauDev.',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $this->mock(PortfolioAssistantAgent::class, function ($mock): void {
        $mock->shouldReceive('prompt')->andThrow(new ConnectionException('Connection refused'));
    });

    $answer = app(AnswerPortfolioQuestion::class)->execute(
        'Quels services propose GauDev ?',
        [['type' => 'service', 'title' => 'Développement Laravel GauDev', 'url' => '/services/developpement-laravel-gaudev', 'excerpt' => 'Services Laravel']]
    );

    expect($answer)
        ->toContain('J’ai repéré 1 ressource(s) GauDev pertinentes :')
        ->toContain('- **Développement Laravel GauDev** (service)')
        ->toContain('espace **Formations**')
        ->not->toContain('Ouvrez les liens affichés ci-dessous')
        ->not->toContain('openai')
        ->not->toContain('127.0.0.1');

    Livewire::test('pages::assistant')
        ->set('question', 'Quels services propose GauDev ?')
        ->call('ask')
        ->assertSee('Synthèse IA momentanément indisponible')
        ->assertSee('momentanément indisponible');
});

it('renders trainer dashboard charts and portfolio analytics table cleanly', function (): void {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole([
        Role::findOrCreate('super_admin', 'web'),
        Role::findOrCreate('formateur', 'web'),
    ]);

    Formation::factory()->create([
        'user_id' => $admin->getKey(),
        'title' => 'Masterclass Livewire 4',
        'is_active' => true,
    ]);

    PortfolioAnalyticsEvent::factory()->create([
        'event' => 'page_view',
        'metadata' => ['path' => '/services'],
        'created_at' => now()->subHour(),
    ]);

    expect($admin->canAccessTrainerDashboard())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('trainer-dashboard-placeholder-1', false);

    $this->actingAs($admin)
        ->get(route('trainer.portfolio-analytics'))
        ->assertOk()
        ->assertSee('data-no-global-animations', false)
        ->assertSee('data-flux-table', false)
        ->assertSee('Événement')
        ->assertSee('Contexte');
});

it('renders the correction charts with yearly outcome and quarterly activity breakdowns', function (): void {
    $trainer = User::factory()->create(['is_active' => true]);
    $trainer->assignRole([
        Role::findOrCreate('super_admin', 'web'),
        Role::findOrCreate('formateur', 'web'),
    ]);
    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'is_active' => true,
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Analyse de données',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $project = ModuleProject::query()->create([
        'formation_module_id' => $module->getKey(),
        'title' => 'Rapport de synthèse',
        'points' => 100,
    ]);
    UserProjectSubmission::query()->create([
        'user_id' => User::factory()->create()->getKey(),
        'module_project_id' => $project->getKey(),
        'submission_url' => 'https://github.com/example/rapport',
        'status' => UserProjectSubmission::STATUS_GRADED,
        'grade' => '82',
        'feedback' => 'Analyse claire et structurée.',
        'submitted_at' => now()->subDay(),
        'graded_at' => now(),
    ]);

    $this->actingAs($trainer)
        ->get('/trainer/submissions')
        ->assertOk()
        ->assertSee('data-correction-chart-page', false)
        ->assertSee('data-portfolio-bar-chart', false)
        ->assertSee('Répartition annuelle')
        ->assertSee('Notes publiées')
        ->assertSee('Part de l’activité par trimestre')
        ->assertSee('T1 · janvier à mars');
});

it('updates settings navigation links cleanly for enrolled learners', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create(['price' => 0]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee(route('dashboard.favorites', absolute: false), false)
        ->assertSee(route('dashboard.events', absolute: false), false)
        ->assertSee(route('notifications', absolute: false), false);
});
