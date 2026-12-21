<?php

use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Notifications\FormationPaymentReceipt;
use App\Notifications\InactiveLearnerReminder;
use App\Notifications\InPersonSessionReminder;
use App\Notifications\LearningAccessExpiring;
use Illuminate\Support\Facades\Notification;

it('sends a receipt when a formation payment is confirmed', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $formation = Formation::factory()->create();
    $registration = FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
    ]);

    $registration->update(['payment_status' => FormationRegistration::PAYMENT_PAID]);

    Notification::assertSentTo($user, FormationPaymentReceipt::class);
});

it('renders the learner notifications page with the event announcement banner', function (): void {
    $user = User::factory()->create();
    $formation = Formation::factory()->create(['is_active' => true]);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
    ]);

    $this->actingAs($user)
        ->get(route('notifications'))
        ->assertOk();
});

it('sends next-day and inactivity reminders once for eligible learners', function (): void {
    Notification::fake();

    $this->travelTo(now()->startOfDay());

    $user = User::factory()->create([
        'last_login_at' => now()->subDays(8),
        'inactive_learning_reminded_at' => null,
    ]);
    $formation = Formation::factory()->create([
        'delivery_mode' => 'in_person',
        'start_date' => now()->addDay()->toDateString(),
        'is_active' => true,
        'price' => 0,
    ]);
    $registration = FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
        'access_expires_at' => now()->addDay()->setTime(23, 59),
    ]);

    $this->artisan('app:send-learning-lifecycle-reminders')->assertSuccessful();

    Notification::assertSentTo($user, LearningAccessExpiring::class);
    Notification::assertSentTo($user, InPersonSessionReminder::class);
    Notification::assertSentTo($user, InactiveLearnerReminder::class);

    expect($registration->fresh()->access_expiry_reminded_at)->not->toBeNull()
        ->and($registration->fresh()->in_person_session_reminded_at)->not->toBeNull()
        ->and($user->fresh()->inactive_learning_reminded_at)->not->toBeNull();

    $this->artisan('app:send-learning-lifecycle-reminders')->assertSuccessful();

    expect(Notification::sent($user, LearningAccessExpiring::class))->toHaveCount(1)
        ->and(Notification::sent($user, InPersonSessionReminder::class))->toHaveCount(1)
        ->and(Notification::sent($user, InactiveLearnerReminder::class))->toHaveCount(1);
});

it('clears the inactivity reminder marker when a learner logs in again', function (): void {
    $user = User::factory()->create(['inactive_learning_reminded_at' => now()->subDay()]);

    $user->updateLastLogin();

    expect($user->fresh()->inactive_learning_reminded_at)->toBeNull();
});
