<?php

use App\Actions\Subscriptions\ActivateUserSubscription;
use App\Models\PlanAbonnement;
use App\Models\User;
use App\Models\UserSubscription;
use App\Notifications\SubscriptionStatusChangedNotification;
use Database\Seeders\PlanAbonnementSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Number;
use Livewire\Livewire;

use function Pest\Laravel\get;

it('offers a semestrial Premium pass and grants six months of access', function (): void {
    Notification::fake();

    $this->seed(PlanAbonnementSeeder::class);

    $plan = PlanAbonnement::query()
        ->where('slug', 'premium-semestriel')
        ->firstOrFail();

    expect($plan->billing_cycle)->toBe(PlanAbonnement::CYCLE_SEMIANNUAL)
        ->and($plan->durationDays())->toBe(180)
        ->and($plan->cycleLabel())->toBe('6 mois')
        ->and((float) $plan->price)->toBe(174.0);

    get(route('premium.index'))
        ->assertOk()
        ->assertSee('Pass Premium Semestriel')
        ->assertSee(Number::currency((float) $plan->price, $plan->currency));

    Livewire::test('pages::premium')
        ->set('billingCycle', PlanAbonnement::CYCLE_SEMIANNUAL)
        ->assertSee('Pass Premium Semestriel')
        ->assertDontSee('Pass Premium Mensuel');

    $user = User::factory()->create();
    $subscription = UserSubscription::query()->create([
        'user_id' => $user->getKey(),
        'plan_abonnement_id' => $plan->getKey(),
        'status' => UserSubscription::STATUS_PENDING,
        'payment_method' => UserSubscription::METHOD_MOBILE_MONEY,
        'payment_provider' => 'mpesa',
        'payment_reference' => 'SEMESTER-PAYMENT-001',
        'amount' => $plan->price,
        'currency' => $plan->currency,
    ]);

    $activeSubscription = app(ActivateUserSubscription::class)($subscription, UserSubscription::STATUS_ACTIVE);

    expect($activeSubscription->starts_at->diffInDays($activeSubscription->ends_at))->toBe(180.0);

    Notification::assertSentTo($user, SubscriptionStatusChangedNotification::class);
});
