<?php

use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\Project;
use App\Models\User;
use App\Models\UserModuleProgress;
use Livewire\Livewire;

it('filters and searches public learners on the directory component', function (): void {
    $certifiedLearner = User::factory()->create([
        'name' => 'Fatou Diallo',
        'professional_title' => 'Architecte Laravel',
        'public_learning_profile' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $projectLearner = User::factory()->create([
        'name' => 'Marc Kanza',
        'professional_title' => 'Développeur Fullstack',
        'public_learning_profile' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $hiddenLearner = User::factory()->create([
        'name' => 'Profil Privé Caché',
        'public_learning_profile' => false,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $formationLaravel = Formation::factory()->create([
        'title' => 'Maîtriser Laravel Cloud',
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $formationTailwind = Formation::factory()->create([
        'title' => 'Design Systems Tailwind',
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $certRegistration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formationLaravel->getKey(),
        'user_id' => $certifiedLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    FormationCertificate::factory()->create([
        'formation_registration_id' => $certRegistration->getKey(),
        'formation_id' => $formationLaravel->getKey(),
        'user_id' => $certifiedLearner->getKey(),
        'certificate_number' => 'GD-2026-8801',
        'issued_at' => now(),
        'published_at' => now(),
    ]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formationTailwind->getKey(),
        'user_id' => $projectLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formationLaravel->getKey(),
        'user_id' => $hiddenLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $pinnedProject = Project::factory()->create([
        'title' => 'Portail E-Learning Temps Réel',
        'is_active' => true,
    ]);
    $projectLearner->pinnedProjects()->attach($pinnedProject->getKey(), ['position' => 1]);

    Livewire::withoutLazyLoading()
        ->test('pages::apprenants.index')
        ->assertOk()
        ->assertSee('Fatou Diallo')
        ->assertSee('Marc Kanza')
        ->assertDontSee('Profil Privé Caché')
        ->call('setSegment', 'certified')
        ->assertSee('Fatou Diallo')
        ->assertDontSee('Marc Kanza')
        ->call('setSegment', 'projects')
        ->assertSee('Marc Kanza')
        ->assertDontSee('Fatou Diallo')
        ->call('resetFilters')
        ->set('formationFilter', (string) $formationLaravel->getKey())
        ->assertSee('Fatou Diallo')
        ->assertDontSee('Marc Kanza')
        ->call('resetFilters')
        ->set('search', 'Architecte')
        ->assertSee('Fatou Diallo')
        ->assertDontSee('Marc Kanza')
        ->set('search', 'InexistantZZZ')
        ->assertSee('Aucun apprenant ne correspond à ces critères')
        ->call('resetFilters')
        ->set('sortBy', 'name')
        ->assertSee('Fatou Diallo')
        ->assertSee('Marc Kanza');
});

it('displays Coursera-style verified credentials, module progress, and pinned projects on public learner profiles', function (): void {
    $learner = User::factory()->create([
        'name' => 'Amina Nzinga',
        'email' => 'amina.secret@example.com',
        'professional_title' => 'Ingénieure Backend Laravel',
        'bio' => 'Passionnée par les systèmes robustes et les tests automatisés.',
        'public_learning_profile' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $formation = Formation::factory()->create([
        'title' => 'Architecture Laravel Production',
        'subtitle' => 'Des APIs fiables de bout en bout.',
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $moduleOne = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Fondations & Modèles',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Déploiement Continu',
        'sort_order' => 2,
        'is_active' => true,
    ]);

    UserModuleProgress::query()->create([
        'user_id' => $learner->getKey(),
        'formation_module_id' => $moduleOne->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    $registration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    FormationCertificate::factory()->create([
        'formation_registration_id' => $registration->getKey(),
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'certificate_number' => 'GD-2026-9902',
        'issued_at' => now(),
        'published_at' => now(),
    ]);

    $project = Project::factory()->create([
        'title' => 'Plateforme Certification GauDev',
        'is_active' => true,
    ]);
    $learner->pinnedProjects()->attach($project->getKey(), ['position' => 1]);

    $this->withoutVite()
        ->get(route('learners.show', $learner))
        ->assertOk()
        ->assertSee('Amina Nzinga')
        ->assertSee('Ingénieure Backend Laravel')
        ->assertSee('GD-2026-9902')
        ->assertSee('50%')
        ->assertSee('1 / 2 modules complétés')
        ->assertSee('Plateforme Certification GauDev')
        ->assertSee(route('formations.certificates.show', 'GD-2026-9902', absolute: false), false)
        ->assertSee(route('formations.certificates.download', 'GD-2026-9902', absolute: false), false)
        ->assertDontSee('amina.secret@example.com');
});

it('returns not found for private learner profiles', function (): void {
    $privateLearner = User::factory()->create([
        'public_learning_profile' => false,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->withoutVite()
        ->get(route('learners.show', $privateLearner))
        ->assertNotFound();
});
