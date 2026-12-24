<?php

use App\Actions\Assistant\BuildCareerRoadmap;
use App\Models\Contact;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Notifications\ContactReceived;
use App\Notifications\WeeklyLearningDigestNotification;
use App\Services\ProjectEstimatorService;
use App\ValueObjects\UserPreferences;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Nnjeim\World\Models\Country;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Country::query()->firstOrCreate(['iso2' => 'CD'], [
        'iso3' => 'COD',
        'name' => 'République démocratique du Congo',
        'phone_code' => '243',
        'region' => 'Africa',
        'subregion' => 'Middle Africa',
        'status' => 1,
    ]);
});

it('displays strategic social proof with video link, impact metric, and partner logos', function (): void {
    Testimonial::query()->create([
        'name' => 'Amina K.',
        'role' => 'CTO',
        'company' => 'KivuPay',
        'content' => 'Livraison rapide et architecture Laravel très propre.',
        'impact_metric' => '+145 % de conversions',
        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        'rating' => 5,
        'is_active' => true,
    ]);

    Livewire::test('testimonials.testimonials')
        ->assertOk()
        ->assertSee('Amina K.')
        ->assertSee('CTO · KivuPay')
        ->assertSee('+145 % de conversions')
        ->assertSee('5/5')
        ->assertSee('Voir le témoignage vidéo');
});

it('configures a client project, estimates cost, books an appointment slot, and creates a tracked commercial inquiry', function (): void {
    Notification::fake();

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $estimator = app(ProjectEstimatorService::class);
    $estimate = $estimator->estimate('elearning_platform', 'accelerated', ['payments_rdc_stripe', 'automated_tests']);

    expect($estimate['min_usd'])->toBeGreaterThan(3000)
        ->and($estimate['max_usd'])->toBeGreaterThanOrEqual($estimate['min_usd'])
        ->and($estimate['estimated_weeks'])->toBeGreaterThanOrEqual(1);

    get(route('work-with-us'))
        ->assertOk()
        ->assertSee('Travaillons ensemble');

    Livewire::test('pages::site.work-with-us')
        ->set('projectType', 'elearning_platform')
        ->set('timeline', 'standard')
        ->set('selectedOptions', ['payments_rdc_stripe', 'filament_admin'])
        ->set('fullName', 'Jean Mbuyi')
        ->set('email', 'jean@exemple.cd')
        ->set('telephone', '+243810123456')
        ->set('company', 'EdTech Congo')
        ->set('appointmentDate', now()->addDays(3)->toDateString())
        ->set('appointmentSlot', '14:00 - 16:00')
        ->set('appointmentChannel', 'visio_meet')
        ->set('description', 'Nous souhaitons lancer une académie en ligne avec paiement M-Pesa et certificats.')
        ->call('submitInquiry')
        ->assertHasNoErrors()
        ->assertSet('submitted', true);

    $contact = Contact::query()->where('email', 'jean@exemple.cd')->firstOrFail();

    expect($contact->categorie)->toBe(Contact::CATEGORIE_COMMERCIAL)
        ->and($contact->metadata['project_type'] ?? null)->toBe('elearning_platform')
        ->and($contact->metadata['appointment_channel'] ?? null)->toBe('visio_meet')
        ->and($contact->metadata['reference'] ?? '')->toStartWith('PRJ-');

    Notification::assertSentTo($admin, ContactReceived::class);
});

it('builds a contextual career roadmap and practical project plan on the assistant page', function (): void {
    $learner = User::factory()->create();
    $learner->setPreferences([
        UserPreferences::KEY_LEARNING_CAREER_GOAL => 'backend',
        UserPreferences::KEY_LEARNING_CAREER_GOAL_CONTEXT => 'Fintech RDC',
    ]);

    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Queues & Architecture API',
        'slug' => 'queues-architecture-api',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    UserModuleProgress::query()->create([
        'user_id' => $learner->getKey(),
        'formation_module_id' => $module->getKey(),
        'status' => 'completed',
        'completed_at' => now(),
        'last_accessed_at' => now(),
    ]);

    $roadmap = app(BuildCareerRoadmap::class)->execute($learner, 'backend', 'Fintech RDC');

    expect($roadmap['goal'])->toBe('backend')
        ->and($roadmap['completed_modules'])->toBe(1)
        ->and($roadmap['readiness_score'])->toBeGreaterThan(0)
        ->and($roadmap['practical_project']['title'])->toContain('Fintech RDC')
        ->and($roadmap['practical_project']['milestones'])->toHaveCount(3);

    actingAs($learner);

    Livewire::test('pages::assistant')
        ->assertOk()
        ->assertSee('Votre feuille de route personnalisée')
        ->assertSee('Fintech RDC');
});

it('renders published formation recommendations for assistant visitors', function (): void {
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    Livewire::test('pages::assistant')
        ->assertOk()
        ->assertSee($formation->title)
        ->assertSee(route('formations.show', $formation->slug), false)
        ->assertSee('Sources publiques vérifiées')
        ->assertSee('Feuille de route')
        ->assertDontSee('Quota / min')
        ->assertDontSee('Sources liées');
});

it('sends configurable weekly learning digests and serves pwa offline assets', function (): void {
    Notification::fake();

    $activeLearner = User::factory()->create([
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $activeLearner->setPreferences([
        UserPreferences::KEY_EMAIL_FREQUENCY => 'weekly',
        UserPreferences::KEY_NOTIFICATIONS => true,
    ]);

    $optedOutLearner = User::factory()->create([
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $optedOutLearner->setPreferences([
        UserPreferences::KEY_EMAIL_FREQUENCY => 'never',
        UserPreferences::KEY_NOTIFICATIONS => true,
    ]);

    $formation = Formation::factory()->create(['price' => 0]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $activeLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $optedOutLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    Artisan::call('app:send-weekly-learning-digest');

    Notification::assertSentTo($activeLearner, WeeklyLearningDigestNotification::class);
    Notification::assertNotSentTo($optedOutLearner, WeeklyLearningDigestNotification::class);

    get(route('pwa.offline'))
        ->assertOk()
        ->assertSee('Mode hors ligne');
});
