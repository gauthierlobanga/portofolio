<?php

use App\Actions\Formations\CompleteFormationModule;
use App\Actions\Formations\RegisterForFormation;
use App\Actions\Subscriptions\ActivateUserSubscription;
use App\Exceptions\Formations\FormationRegistrationException;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\PaymentCoupon;
use App\Models\PlanAbonnement;
use App\Models\RewardCatalogItem;
use App\Models\RewardTransaction;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use App\Models\UserSubscription;
use App\Notifications\RewardPointsEarnedNotification;
use App\Notifications\SubscriptionStatusChangedNotification;
use App\Services\RewardService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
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

it('allows subscribing with a mobile money reference and coupon, and unlocks all formations when active', function (): void {
    Notification::fake();

    $plan = PlanAbonnement::query()->create([
        'name' => 'Pass Mensuel Pro',
        'slug' => 'pass-mensuel-pro',
        'billing_cycle' => PlanAbonnement::CYCLE_MONTHLY,
        'price' => 40.00,
        'currency' => 'USD',
        'features' => ['Accès total'],
        'is_featured' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $coupon = PaymentCoupon::query()->create([
        'code' => 'RDC25',
        'name' => 'Remise 25 %',
        'discount_type' => PaymentCoupon::TYPE_PERCENT,
        'discount_value' => 25,
        'applies_to' => PaymentCoupon::TARGET_SUBSCRIPTION,
        'max_uses' => 5,
        'used_count' => 0,
        'is_active' => true,
    ]);

    $paidFormation = Formation::factory()->create([
        'title' => 'Architecture Laravel Avancée',
        'price' => 199.00,
        'currency' => 'EUR',
        'delivery_mode' => 'online',
        'status' => 'planned',
        'registration_deadline' => null,
        'requires_admission_test' => false,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $paidModule = FormationModule::query()->create([
        'formation_id' => $paidFormation->getKey(),
        'title' => 'Module Premium CQRS',
        'slug' => 'module-premium-cqrs',
        'sort_order' => 1,
        'is_active' => true,
        'is_paid' => true,
        'price' => 49.00,
    ]);

    $user = User::factory()->create();

    get(route('premium.index'))
        ->assertOk()
        ->assertSee('Pass Mensuel Pro');

    actingAs($user);

    Livewire::test('pages::premium')
        ->call('openCheckout', $plan->getKey())
        ->set('paymentMethod', UserSubscription::METHOD_MOBILE_MONEY)
        ->set('paymentProvider', 'mpesa')
        ->set('phoneNumber', '+243810000111')
        ->set('paymentReference', 'MP261205.1200.ABC12')
        ->set('couponCode', 'rdc25')
        ->set('termsAccepted', true)
        ->call('submitSubscription')
        ->assertHasNoErrors();

    $subscription = UserSubscription::query()->where('user_id', $user->getKey())->firstOrFail();

    expect($subscription->status)->toBe(UserSubscription::STATUS_PENDING)
        ->and((float) $subscription->discount_amount)->toBe(10.0)
        ->and((float) $subscription->amount)->toBe(30.0)
        ->and($subscription->payment_provider)->toBe('mpesa')
        ->and($coupon->fresh()->used_count)->toBe(1);

    // Before activation, paid formation is locked
    expect($user->fresh()->hasActivePremiumSubscription())->toBeFalse()
        ->and($paidFormation->canAccessLearningContent($user->fresh()))->toBeFalse();

    // Activate subscription -> unlocks paid formation & paid module without per-course paywall
    app(ActivateUserSubscription::class)($subscription, UserSubscription::STATUS_ACTIVE);

    $user->refresh();

    expect($user->hasActivePremiumSubscription())->toBeTrue()
        ->and($user->canAccessLearningWorkspace())->toBeTrue()
        ->and($paidFormation->canAccessLearningContent($user))->toBeTrue()
        ->and($paidFormation->canAccessModuleContent($paidModule, $user))->toBeTrue();

    Notification::assertSentTo($user, SubscriptionStatusChangedNotification::class);

    get(route('formations.learn', $paidFormation->slug))
        ->assertOk()
        ->assertSee('Module Premium CQRS');

    $admissionFormation = Formation::factory()->create([
        'price' => 80,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    $admissionTest = Assessment::factory()->create([
        'formation_id' => $admissionFormation->getKey(),
        'formation_module_id' => null,
        'type' => 'admission',
        'title' => 'Test d’admission Premium',
        'passing_score' => 60,
        'duration_minutes' => 20,
        'is_active' => true,
    ]);
    $admissionFormation->forceFill([
        'requires_admission_test' => true,
        'admission_assessment_id' => $admissionTest->getKey(),
    ])->save();

    expect($admissionFormation->canAccessLearningContent($user))->toBeTrue()
        ->and(fn () => app(RegisterForFormation::class)(
            $paidFormation,
            $user,
            'Inscription via Premium',
            true,
        ))->toThrow(FormationRegistrationException::class, 'Premium')
        ->and(FormationRegistration::query()->where('user_id', $user->getKey())->exists())->toBeFalse();

    get(route('formations.registration', $admissionFormation->slug))
        ->assertRedirect(route('formations.learn', $admissionFormation->slug));
});

it('restricts learner invoice access to the owner and administrators', function (): void {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $trainer = User::factory()->create(['email_verified_at' => now()]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));
    $administrator = User::factory()->create(['email_verified_at' => now()]);
    $administrator->assignRole(Role::findOrCreate('admin', 'web'));
    $formation = Formation::factory()->create();
    $registration = FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $owner->getKey(),
    ]);

    actingAs($trainer)
        ->get(route('payments.invoice', ['type' => 'formation', 'id' => $registration->getKey()]))
        ->assertForbidden();

    actingAs($administrator)
        ->get(route('payments.invoice', ['type' => 'formation', 'id' => $registration->getKey()]))
        ->assertOk();
});

it('fulfills a verified Stripe checkout webhook idempotently', function (): void {
    config(['services.stripe.webhook_secret' => 'whsec_test']);

    $owner = User::factory()->create();
    $formation = Formation::factory()->create();
    $registration = FormationRegistration::factory()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $owner->getKey(),
        'status' => FormationRegistration::STATUS_PENDING,
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
        'payment_method' => 'stripe',
        'payment_provider' => 'stripe',
        'payment_reference' => 'cs_test_webhook',
        'amount' => 100,
        'currency' => 'USD',
    ]);
    $payload = json_encode([
        'id' => 'evt_test_checkout',
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_webhook',
                'payment_status' => 'paid',
                'amount_total' => 10000,
                'currency' => 'usd',
            ],
        ],
    ], JSON_THROW_ON_ERROR);
    $timestamp = now()->timestamp;
    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');
    $server = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ];

    $this->call('POST', route('payments.stripe.webhook'), [], [], [], $server, $payload)
        ->assertOk()
        ->assertJson(['received' => true, 'processed' => true]);

    $approvedAt = $registration->fresh()->approved_at;

    $this->call('POST', route('payments.stripe.webhook'), [], [], [], $server, $payload)
        ->assertOk()
        ->assertJson(['received' => true, 'processed' => true]);

    expect($registration->fresh()->payment_status)->toBe(FormationRegistration::PAYMENT_PAID)
        ->and($registration->fresh()->status)->toBe(FormationRegistration::STATUS_APPROVED)
        ->and($registration->fresh()->approved_at->equalTo($approvedAt))->toBeTrue();
});

it('fulfills verified Stripe subscription and module checkout sessions', function (): void {
    config(['services.stripe.webhook_secret' => 'whsec_test']);

    $owner = User::factory()->create();
    $plan = PlanAbonnement::query()->create([
        'name' => 'Webhook Premium',
        'slug' => 'webhook-premium',
        'billing_cycle' => PlanAbonnement::CYCLE_MONTHLY,
        'price' => 100,
        'currency' => 'USD',
        'features' => ['Accès complet'],
        'is_featured' => false,
        'is_active' => true,
        'sort_order' => 0,
    ]);
    $subscription = UserSubscription::query()->create([
        'user_id' => $owner->getKey(),
        'plan_abonnement_id' => $plan->getKey(),
        'status' => UserSubscription::STATUS_PENDING,
        'payment_method' => UserSubscription::METHOD_STRIPE,
        'payment_provider' => 'stripe',
        'stripe_session_id' => 'cs_test_subscription',
        'amount' => 100,
        'currency' => 'USD',
    ]);
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now()->subDay(),
        'price' => 0,
    ]);
    $module = FormationModule::factory()->for($formation)->create([
        'is_active' => true,
        'is_paid' => true,
        'price' => 100,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $owner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    $modulePurchase = FormationModulePurchase::factory()->create([
        'formation_module_id' => $module->getKey(),
        'user_id' => $owner->getKey(),
        'status' => FormationModulePurchase::STATUS_PENDING,
        'payment_method' => 'stripe',
        'payment_provider' => 'stripe',
        'payment_reference' => 'cs_test_module',
        'amount' => 100,
        'currency' => 'USD',
    ]);
    $sendWebhook = function (string $sessionId): void {
        $payload = json_encode([
            'id' => 'evt_'.$sessionId,
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => $sessionId,
                    'payment_status' => 'paid',
                    'amount_total' => 10000,
                    'currency' => 'usd',
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $timestamp = now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

        $this->call('POST', route('payments.stripe.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $payload)
            ->assertOk()
            ->assertJson(['received' => true, 'processed' => true]);
    };

    $sendWebhook('cs_test_subscription');
    $sendWebhook('cs_test_module');

    expect($subscription->fresh()->status)->toBe(UserSubscription::STATUS_ACTIVE)
        ->and($modulePurchase->fresh()->status)->toBe(FormationModulePurchase::STATUS_PAID);
});

it('rejects an unsigned Stripe webhook without changing payment state', function (): void {
    config(['services.stripe.webhook_secret' => 'whsec_test']);

    $registration = FormationRegistration::factory()->create([
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
        'payment_method' => 'stripe',
        'payment_provider' => 'stripe',
        'payment_reference' => 'cs_test_unsigned',
        'amount' => 100,
        'currency' => 'USD',
    ]);

    $this->call('POST', route('payments.stripe.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => 't='.now()->timestamp.',v1=invalid',
    ], '{"type":"checkout.session.completed"}')->assertForbidden();

    expect($registration->fresh()->payment_status)->toBe(FormationRegistration::PAYMENT_PENDING);
});

it('supports unified billing, coupon application, invoice access control, and stripe callback verification', function (): void {
    $plan = PlanAbonnement::query()->create([
        'name' => 'Pass Annuel',
        'slug' => 'pass-annuel-test',
        'billing_cycle' => PlanAbonnement::CYCLE_YEARLY,
        'price' => 240.00,
        'currency' => 'USD',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $paidFormation = Formation::factory()->create([
        'price' => 100.00,
        'currency' => 'USD',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $registration = FormationRegistration::factory()->create([
        'formation_id' => $paidFormation->getKey(),
        'user_id' => $owner->getKey(),
        'status' => FormationRegistration::STATUS_PENDING,
        'payment_status' => FormationRegistration::PAYMENT_PENDING,
        'amount' => 100.00,
        'currency' => 'USD',
    ]);

    $coupon = PaymentCoupon::query()->create([
        'code' => 'SAVE30',
        'name' => 'Promo -30 USD',
        'discount_type' => PaymentCoupon::TYPE_FIXED,
        'discount_value' => 30.00,
        'currency' => 'USD',
        'applies_to' => PaymentCoupon::TARGET_FORMATION,
        'max_uses' => 2,
        'used_count' => 0,
        'is_active' => true,
    ]);

    actingAs($owner);

    get(route('dashboard.billing'))
        ->assertOk()
        ->assertSee($paidFormation->title);

    Livewire::test('pages::billing')
        ->call('openPaymentModal', 'formation', $registration->getKey())
        ->set('paymentMethod', 'mobile_money')
        ->set('paymentProvider', 'airtel_money')
        ->set('paymentReference', 'AIRTEL-998877')
        ->set('couponCode', 'SAVE30')
        ->call('submitUnifiedPayment')
        ->assertHasNoErrors();

    $registration->refresh();
    expect((float) $registration->discount_amount)->toBe(30.0)
        ->and((float) $registration->amount)->toBe(70.0)
        ->and($registration->payment_provider)->toBe('airtel_money')
        ->and($registration->payment_reference)->toBe('AIRTEL-998877');

    // Invoice accessible by owner, forbidden to other user
    get(route('payments.invoice', ['type' => 'formation', 'id' => $registration->getKey()]))
        ->assertOk()
        ->assertSee($registration->invoice_number)
        ->assertSee('AIRTEL-998877');

    actingAs($otherUser)
        ->get(route('payments.invoice', ['type' => 'formation', 'id' => $registration->getKey()]))
        ->assertForbidden();

    // Stripe Checkout session verification via signed success URL
    config()->set('services.stripe.secret', 'sk_test_fake');

    $stripeSub = UserSubscription::query()->create([
        'user_id' => $owner->getKey(),
        'plan_abonnement_id' => $plan->getKey(),
        'status' => UserSubscription::STATUS_PENDING,
        'payment_method' => UserSubscription::METHOD_STRIPE,
        'payment_provider' => 'stripe',
        'stripe_session_id' => 'cs_test_12345',
        'payment_reference' => 'cs_test_12345',
        'amount' => 240.00,
        'currency' => 'USD',
    ]);

    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions/cs_test_12345' => Http::response([
            'id' => 'cs_test_12345',
            'payment_status' => 'paid',
            'amount_total' => 24000,
            'currency' => 'usd',
        ], 200),
    ]);

    $signedUrl = URL::temporarySignedRoute('payments.stripe.success', now()->addHour(), [
        'type' => 'subscription',
        'record' => $stripeSub->getKey(),
    ]).'&session_id=cs_test_12345';

    actingAs($owner)
        ->get($signedUrl)
        ->assertRedirect(route('premium.index'));

    expect($stripeSub->fresh()->status)->toBe(UserSubscription::STATUS_ACTIVE)
        ->and($owner->fresh()->hasActivePremiumSubscription())->toBeTrue();
});

it('does not confirm a Stripe return when its amount differs from the stored payment', function (): void {
    config(['services.stripe.secret' => 'sk_test_fake']);

    $owner = User::factory()->create();
    $plan = PlanAbonnement::query()->create([
        'name' => 'Stripe mismatch plan',
        'slug' => 'stripe-mismatch-plan',
        'billing_cycle' => PlanAbonnement::CYCLE_MONTHLY,
        'price' => 240,
        'currency' => 'USD',
        'features' => ['Accès complet'],
        'is_featured' => false,
        'is_active' => true,
        'sort_order' => 0,
    ]);
    $subscription = UserSubscription::query()->create([
        'user_id' => $owner->getKey(),
        'plan_abonnement_id' => $plan->getKey(),
        'status' => UserSubscription::STATUS_PENDING,
        'payment_method' => UserSubscription::METHOD_STRIPE,
        'payment_provider' => 'stripe',
        'stripe_session_id' => 'cs_test_mismatch',
        'amount' => 240,
        'currency' => 'USD',
    ]);

    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions/cs_test_mismatch' => Http::response([
            'id' => 'cs_test_mismatch',
            'payment_status' => 'paid',
            'amount_total' => 10000,
            'currency' => 'usd',
        ], 200),
    ]);

    $signedUrl = URL::temporarySignedRoute('payments.stripe.success', now()->addHour(), [
        'type' => 'subscription',
        'record' => $subscription->getKey(),
    ]).'&session_id=cs_test_mismatch';

    $this->actingAs($owner)
        ->get($signedUrl)
        ->assertRedirect(route('dashboard.billing'))
        ->assertSessionHas('payment_error');

    expect($subscription->fresh()->status)->toBe(UserSubscription::STATUS_PENDING);
});

it('awards points idempotently on learning progress and redeems rewards for courses, modules, pdfs, coupons, and premium days', function (): void {
    Notification::fake();
    Storage::fake('local');

    $plan = PlanAbonnement::query()->create([
        'name' => 'Pass Mensuel',
        'slug' => 'pass-mensuel-rewards',
        'billing_cycle' => PlanAbonnement::CYCLE_MONTHLY,
        'price' => 25.00,
        'currency' => 'USD',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $freeFormation = Formation::factory()->create([
        'price' => 0,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $module = FormationModule::query()->create([
        'formation_id' => $freeFormation->getKey(),
        'title' => 'Fondamentaux Laravel',
        'slug' => 'fondamentaux-laravel',
        'sort_order' => 1,
        'is_active' => true,
        'is_paid' => false,
    ]);

    $assessment = Assessment::query()->create([
        'formation_id' => $freeFormation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Quiz Module 1',
        'type' => 'quiz',
        'passing_score' => 50,
        'is_active' => true,
    ]);

    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Laravel est écrit en PHP ?',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 10,
    ]);

    $correctOption = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'Oui',
        'is_correct' => true,
    ]);

    $learner = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $freeFormation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $learner->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'completed',
        'started_at' => now()->subMinutes(5),
        'completed_at' => now(),
        'passed' => false,
    ]);

    UserAssessmentAnswer::query()->create([
        'user_assessment_attempt_id' => $attempt->getKey(),
        'assessment_question_id' => $question->getKey(),
        'answer_text' => (string) $correctOption->getKey(),
        'is_correct' => true,
        'points_awarded' => 10,
    ]);

    // Triggers UserAssessmentAttemptObserver (+150 pts + 15 daily streak) AND CompleteFormationModule (+100 pts)
    $attempt->recalculateScore();

    $learner->refresh();
    $balance = (int) ($learner->getAttributes()['reward_points_balance'] ?? 0);

    expect($balance)->toBe(265)
        ->and((int) ($learner->getAttributes()['learning_streak_days'] ?? 0))->toBe(1);

    Notification::assertSentTo($learner, RewardPointsEarnedNotification::class);

    // Re-running CompleteFormationModule sync does not double-award points (idempotent)
    app(CompleteFormationModule::class)->sync($learner, $module);
    expect((int) ($learner->fresh()->getAttributes()['reward_points_balance'] ?? 0))->toBe(265);

    // Grant extra lifetime points so user hits Silver (>=500) and can test all redemption types
    $rewardService = app(RewardService::class);
    $rewardService->awardPoints(
        $learner,
        1000,
        RewardTransaction::ACTION_ADMIN_ADJUSTMENT,
        'Bonus fidélité test',
        idempotencyKey: 'admin-bonus-'.$learner->getKey(),
    );

    $learner->refresh();
    expect($learner->getAttributes()['reward_tier'] ?? null)->toBe('silver')
        ->and((int) ($learner->getAttributes()['reward_points_balance'] ?? 0))->toBe(1265);

    // Target paid formation, paid module, PDF resource, coupon, and subscription days
    $targetFormation = Formation::factory()->create([
        'price' => 150.00,
        'status' => 'planned',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $pdfFile = UploadedFile::fake()->createWithContent(
        'guide-architecture.pdf',
        "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF",
    );
    $pdfMedia = $targetFormation->addMedia($pdfFile)->toMediaCollection('documents');

    $targetPaidModule = FormationModule::query()->create([
        'formation_id' => $freeFormation->getKey(),
        'title' => 'Module Avancé Cache',
        'slug' => 'module-avance-cache',
        'sort_order' => 2,
        'is_active' => true,
        'is_paid' => true,
        'price' => 35.00,
    ]);

    $pdfReward = RewardCatalogItem::query()->create([
        'title' => 'PDF Guide Architecture',
        'slug' => 'pdf-guide-architecture',
        'reward_type' => RewardCatalogItem::TYPE_PDF_RESOURCE,
        'points_cost' => 100,
        'formation_id' => $targetFormation->getKey(),
        'media_id' => (int) $pdfMedia->getKey(),
        'is_active' => true,
    ]);

    $couponReward = RewardCatalogItem::query()->create([
        'title' => 'Coupon -20 %',
        'slug' => 'coupon-20-test',
        'reward_type' => RewardCatalogItem::TYPE_DISCOUNT_COUPON,
        'points_cost' => 150,
        'discount_percent' => 20,
        'is_active' => true,
    ]);

    $moduleReward = RewardCatalogItem::query()->create([
        'title' => 'Module Cache Débloqué',
        'slug' => 'module-cache-debloque',
        'reward_type' => RewardCatalogItem::TYPE_MODULE_ACCESS,
        'points_cost' => 200,
        'formation_module_id' => $targetPaidModule->getKey(),
        'is_active' => true,
    ]);

    $formationReward = RewardCatalogItem::query()->create([
        'title' => 'Formation Gratuite Reward',
        'slug' => 'formation-gratuite-reward',
        'reward_type' => RewardCatalogItem::TYPE_FORMATION_ACCESS,
        'points_cost' => 400,
        'formation_id' => $targetFormation->getKey(),
        'is_active' => true,
    ]);

    $premiumDaysReward = RewardCatalogItem::query()->create([
        'title' => '7 jours Premium offerts',
        'slug' => '7-jours-premium-offerts',
        'reward_type' => RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS,
        'points_cost' => 300,
        'subscription_days' => 7,
        'is_active' => true,
    ]);

    actingAs($learner);

    // 1. Redeem PDF first -> grants PDF download without owning the course
    get(route('formations.media', [$targetFormation->slug, $pdfMedia->getKey()]))->assertForbidden();

    Livewire::test('pages::rewards')
        ->assertOk()
        ->call('redeem', $pdfReward->getKey())
        ->call('redeem', $couponReward->getKey())
        ->call('redeem', $moduleReward->getKey());

    get(route('formations.media', [$targetFormation->slug, $pdfMedia->getKey()]))->assertOk();

    expect(PaymentCoupon::query()->where('user_id', $learner->getKey())->exists())->toBeTrue()
        ->and(FormationModulePurchase::query()
            ->where('user_id', $learner->getKey())
            ->where('formation_module_id', $targetPaidModule->getKey())
            ->where('status', FormationModulePurchase::STATUS_PAID)
            ->exists())->toBeTrue();

    // 2. Redeem formation & 7 premium days
    $rewardService->redeem($learner->fresh(), $formationReward);
    $rewardService->redeem($learner->fresh(), $premiumDaysReward);

    $learner->refresh();

    // 1265 - (100 + 150 + 200 + 400 + 300) = 115 pts remaining
    expect((int) ($learner->getAttributes()['reward_points_balance'] ?? 0))->toBe(115)
        ->and($targetFormation->canAccessLearningContent($learner))->toBeTrue()
        ->and($learner->hasActivePremiumSubscription())->toBeTrue();

    // 3. Cannot redeem item above balance (115 < 400)
    expect(fn () => $rewardService->redeem($learner, $formationReward))
        ->toThrow(ValidationException::class);
});
