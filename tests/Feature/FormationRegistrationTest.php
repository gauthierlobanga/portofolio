<?php

use App\Actions\Formations\ChangeFormationRegistrationStatus;
use App\Actions\Formations\RegisterForFormation;
use App\Exceptions\Formations\FormationRegistrationException;
use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\PaymentCoupon;
use App\Models\Role;
use App\Models\User;
use App\Notifications\FormationRegistrationAdminAlert;
use App\Notifications\FormationRegistrationStatusChanged;
use App\Notifications\FormationRegistrationSubmitted;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Nnjeim\World\Models\Country;

use function Pest\Laravel\actingAs;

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

it('creates a pending registration for a verified user', function () {
    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'price' => null,
        'capacity' => 20,
        'requires_registration_approval' => true,
        'registration_deadline' => now()->addWeek(),
    ]);
    $user = User::factory()->create();

    $registration = (new RegisterForFormation)($formation, $user, 'Je souhaite participer.', true);

    expect($registration->status)->toBe(FormationRegistration::STATUS_PENDING)
        ->and($registration->payment_status)->toBe(FormationRegistration::PAYMENT_FREE)
        ->and($registration->message)->toBe('Je souhaite participer.')
        ->and($registration->formation->is($formation))->toBeTrue()
        ->and($registration->user->is($user))->toBeTrue();

    $this->assertDatabaseHas('formation_registrations', [
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'status' => FormationRegistration::STATUS_PENDING,
    ]);
});

it('places a full formation registration on the waitlist and promotes it after cancellation', function () {
    Notification::fake();

    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'price' => null,
        'capacity' => 1,
        'registration_deadline' => now()->addWeek(),
    ]);
    $approvedUser = User::factory()->create();
    $waitlistedUser = User::factory()->create();

    $approved = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $approvedUser->getKey(),
    ]);
    $waitlisted = (new RegisterForFormation)($formation, $waitlistedUser, '', true);

    expect($waitlisted->status)->toBe(FormationRegistration::STATUS_WAITLISTED);

    (new ChangeFormationRegistrationStatus)($approved, FormationRegistration::STATUS_CANCELLED);

    expect($waitlisted->fresh()->status)->toBe(FormationRegistration::STATUS_APPROVED)
        ->and($waitlisted->fresh()->approved_at)->not->toBeNull();

    Notification::assertSentTo($approvedUser, FormationRegistrationStatusChanged::class);
    Notification::assertSentTo($waitlistedUser, FormationRegistrationStatusChanged::class);
});

it('submits a registration from the dedicated page and opens payment with the selected rewards code', function () {
    Notification::fake();

    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'price' => 125,
        'currency' => 'EUR',
        'capacity' => null,
        'published_at' => now()->subDay(),
        'registration_deadline' => now()->addWeek(),
    ]);
    $user = User::factory()->create();
    $coupon = PaymentCoupon::query()->create([
        'code' => 'RWD-MRRMDQ',
        'name' => 'Récompense test',
        'discount_type' => PaymentCoupon::TYPE_PERCENT,
        'discount_value' => 20,
        'currency' => 'EUR',
        'applies_to' => PaymentCoupon::TARGET_FORMATION,
        'max_uses' => 1,
        'used_count' => 0,
        'user_id' => $user->getKey(),
        'is_active' => true,
    ]);
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin', 'web'));

    actingAs($user);

    $component = Livewire::test('pages::formations.registration', ['formation' => $formation])
        ->set('registrationDetails.first_name', 'Amina')
        ->set('registrationDetails.last_name', 'Diallo')
        ->set('registrationDetails.country', 'Sénégal')
        ->set('registrationDetails.city', 'Dakar')
        ->set('registrationMessage', 'Je suis disponible le week-end.')
        ->set('couponCode', $coupon->code)
        ->set('termsAccepted', true)
        ->set('privacyAccepted', true)
        ->call('submitRegistration')
        ->assertHasNoErrors();

    $registration = FormationRegistration::query()->firstOrFail();

    $component->assertRedirect(route('dashboard.billing', [
        'checkout' => 'formation',
        'record' => $registration->getKey(),
        'coupon' => $coupon->code,
    ]));

    expect($registration->amount)->toBe('125.00')
        ->and($registration->payment_status)->toBe(FormationRegistration::PAYMENT_PENDING)
        ->and($coupon->fresh()->used_count)->toBe(0);

    Notification::assertSentTo($user, FormationRegistrationSubmitted::class);
    Notification::assertSentTo($admin, FormationRegistrationAdminAlert::class);
});

it('rejects unverified users and duplicate active registrations', function () {
    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'registration_deadline' => now()->addWeek(),
    ]);
    $unverifiedUser = User::factory()->unverified()->create();

    expect(fn () => (new RegisterForFormation)($formation, $unverifiedUser, '', true))
        ->toThrow(FormationRegistrationException::class);

    $verifiedUser = User::factory()->create();
    (new RegisterForFormation)($formation, $verifiedUser, '', true);

    expect(fn () => (new RegisterForFormation)($formation, $verifiedUser, '', true))
        ->toThrow(FormationRegistrationException::class, 'déjà inscrit');
});

it('allows a rejected applicant to submit a new registration', function () {
    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'price' => 0,
        'requires_registration_approval' => true,
        'published_at' => now()->subDay(),
        'registration_deadline' => now()->addWeek(),
    ]);
    $user = User::factory()->create();
    $previousRegistration = FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'status' => FormationRegistration::STATUS_REJECTED,
    ]);

    actingAs($user);

    Livewire::test('pages::formations.registration', ['formation' => $formation])
        ->assertSee('Finalisez votre inscription')
        ->set('registrationDetails.first_name', 'Amina')
        ->set('registrationDetails.last_name', 'Diallo')
        ->set('registrationDetails.country', 'Sénégal')
        ->set('registrationDetails.city', 'Dakar')
        ->set('termsAccepted', true)
        ->set('privacyAccepted', true)
        ->set('registrationMessage', 'Je souhaite déposer une nouvelle demande.')
        ->call('submitRegistration')
        ->assertHasNoErrors();

    expect($previousRegistration->fresh()->status)->toBe(FormationRegistration::STATUS_PENDING)
        ->and($previousRegistration->fresh()->message)->toBe('Je souhaite déposer une nouvelle demande.')
        ->and(FormationRegistration::query()->count())->toBe(1);
});

it('reveals the online access link only to an approved participant', function () {
    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'delivery_mode' => 'online',
        'price' => null,
        'online_url' => 'https://example.test/live-formation',
    ]);
    $approvedUser = User::factory()->create();
    $pendingUser = User::factory()->create();
    $unpaidUser = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $approvedUser->getKey(),
    ]);
    FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $pendingUser->getKey(),
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $unpaidUser->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
    ]);

    actingAs($approvedUser);

    Livewire::test('pages::formations.suivi')
        ->assertSee('https://example.test/live-formation');

    actingAs($pendingUser);

    Livewire::test('pages::formations.suivi')
        ->assertDontSee('https://example.test/live-formation');

    actingAs($unpaidUser);

    Livewire::test('pages::formations.suivi')
        ->assertDontSee('https://example.test/live-formation');
});

it('does not render an unsafe online access URL even for an approved participant', function () {
    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'delivery_mode' => 'online',
        'price' => null,
        'online_url' => 'javascript:alert(1)',
    ]);
    $approvedUser = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $approvedUser->getKey(),
    ]);

    actingAs($approvedUser);

    Livewire::test('pages::formations.show', ['formation' => $formation])
        ->assertDontSee('javascript:alert(1)', false)
        ->assertDontSee('Votre accès en ligne est disponible');
});

it('allows a user to register again after a previous registration was deleted', function () {
    $formation = Formation::factory()->create([
        'status' => 'planned',
        'is_active' => true,
        'registration_deadline' => now()->addWeek(),
    ]);
    $user = User::factory()->create();

    $previousRegistration = (new RegisterForFormation)($formation, $user, '', true);
    $previousRegistration->delete();

    $newRegistration = (new RegisterForFormation)($formation, $user, 'Nouvelle demande.', true);

    expect($newRegistration->getKey())->toBe($previousRegistration->getKey())
        ->and($newRegistration->trashed())->toBeFalse()
        ->and($newRegistration->message)->toBe('Nouvelle demande.');
});
