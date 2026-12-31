<?php

use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('changes the displayed formation module when a learner selects it', function () {
    $formation = Formation::factory()->create([
        'price' => null,
        'is_active' => true,
        'published_at' => now(),
    ]);

    $firstModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module fondations',
        'description' => '<p>Contenu des fondations.</p><script>alert("xss")</script>',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $secondModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module pratique',
        'description' => '<p>Contenu pratique.</p>',
        'sort_order' => 2,
        'is_active' => true,
    ]);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->assertSet('activeModule', null)
        ->call('setModule', $firstModule->getKey())
        ->assertSet('activeModule', $firstModule->getKey())
        ->assertSee($firstModule->title)
        ->assertSee('Contenu des fondations')
        ->assertDontSee('<script', false)
        ->call('setModule', $secondModule->getKey())
        ->assertSet('activeModule', $secondModule->getKey())
        ->assertSee($secondModule->title);
});

it('rejects a module that belongs to another formation', function () {
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now(),
    ]);
    $otherFormation = Formation::factory()->create();
    $otherModule = FormationModule::query()->create([
        'formation_id' => $otherFormation->getKey(),
        'title' => 'Module privé',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->call('setModule', $otherModule->getKey())
        ->assertSet('activeModule', null)
        ->assertHasErrors('module');
});

it('renders formation assessments in the right sidebar after key information', function () {
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now(),
    ]);

    Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Test d’admission',
        'description' => 'Évaluation préalable à la formation.',
        'type' => 'admission',
        'duration_minutes' => 30,
        'passing_score' => 70,
        'is_active' => true,
    ]);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->assertSeeInOrder(['Informations clés', 'Évaluations disponibles', 'Test d’admission']);
});

it('does not expose unpublished formations through their public detail route', function () {
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => null,
    ]);

    $this->get(route('formations.show', $formation->slug))
        ->assertNotFound();
});

it('lists only published formations in the public catalogue', function () {
    $trainer = User::factory()->create(['name' => 'Formateur absent de la carte']);
    $publishedFormation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'title' => 'Formation publiée et visible',
        'is_active' => true,
        'published_at' => now(),
    ]);
    Formation::factory()->create([
        'title' => 'Formation brouillon privée',
        'is_active' => true,
        'published_at' => null,
    ]);

    Livewire::withoutLazyLoading()
        ->test('pages::formations.index')
        ->assertSee($publishedFormation->title)
        ->assertDontSee('Formateur absent de la carte')
        ->assertDontSee('Formation brouillon privée');
});

it('renders published formation cards in the initial catalogue response', function () {
    $formation = Formation::factory()->create([
        'title' => 'Formation visible dès le chargement',
        'is_active' => true,
        'published_at' => now(),
    ]);

    $this->get(route('formations.index'))
        ->assertOk()
        ->assertSee($formation->title);
});

it('shows the public trainer spotlight on the formation detail page instead of the catalogue index', function () {
    $trainer = User::factory()->create([
        'name' => 'Formatrice du catalogue',
        'professional_title' => 'Formatrice Laravel',
        'bio' => 'Elle accompagne les apprenants.',
        'trainer_domains' => ['Laravel'],
        'trainer_profile_public' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    $formation = Formation::factory()->create([
        'user_id' => $trainer->getKey(),
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subMinute(),
    ]);

    Livewire::withoutLazyLoading()
        ->test('pages::formations.index')
        ->assertDontSee('Formatrice du catalogue');

    Livewire::withoutLazyLoading()
        ->test('pages::formations.show', ['formation' => $formation])
        ->assertSee('Formatrice du catalogue')
        ->assertSee('Voir la fiche complète')
        ->assertSee(route('formateurs.show', $trainer), false);
});

it('hides paid module lessons until registration and payment are approved', function () {
    $formation = Formation::factory()->create([
        'price' => 125,
        'delivery_mode' => 'in_person',
        'is_active' => true,
        'published_at' => now()->subMinute(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module réservé',
        'description' => '<p>LECON_CONFIDENTIELLE_X7</p>',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $pendingPaymentUser = User::factory()->create();
    $paidLearner = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $pendingPaymentUser->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $paidLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PAID,
    ]);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->call('setModule', $module->getKey())
        ->assertDontSee('LECON_CONFIDENTIELLE_X7')
        ->assertSee('Contenu réservé aux apprenants');

    actingAs($pendingPaymentUser);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->call('setModule', $module->getKey())
        ->assertDontSee('LECON_CONFIDENTIELLE_X7')
        ->assertSee('paiement sera confirmé');

    actingAs($paidLearner);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->call('setModule', $module->getKey())
        ->assertSee('LECON_CONFIDENTIELLE_X7');
});

it('serves paid formation videos only through the authorized media route', function () {
    Storage::fake('local');

    $formation = Formation::factory()->create([
        'price' => 125,
        'is_active' => true,
        'published_at' => now()->subMinute(),
    ]);
    $mp4Signature = pack('N', 24).'ftypisom'.pack('N', 512).'isomiso2';
    $video = $formation
        ->addMedia(UploadedFile::fake()->createWithContent('lesson.mp4', $mp4Signature))
        ->toMediaCollection('videos');
    $paidLearner = User::factory()->create();

    $this->get(route('formations.media', [$formation->slug, $video->getKey()]))
        ->assertForbidden();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $paidLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PAID,
    ]);

    actingAs($paidLearner)
        ->get(route('formations.media', [$formation->slug, $video->getKey()]))
        ->assertOk()
        ->assertHeader('Content-Type', 'video/mp4')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
