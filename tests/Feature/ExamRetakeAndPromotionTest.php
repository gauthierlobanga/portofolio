<?php

use App\Actions\Assessments\ExamRetakeAccess;
use App\Models\Assessment;
use App\Models\ExamRetakePurchase;
use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\PaymentCoupon;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Notifications\AssessmentAttemptReviewed;
use App\Notifications\AssessmentAttemptSubmitted;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Services\ProjectEstimatorService;
use App\Settings\ProjectEstimateSettings;
use Livewire\Livewire;

it('uses the promotional formation price only during its validity period', function (): void {
    $formation = Formation::factory()->create([
        'price' => 100, 'promotional_price' => 60,
        'promotion_starts_at' => now()->subDay(), 'promotion_ends_at' => now()->addDay(),
    ]);

    expect($formation->fresh()->currentPrice())->toBe(60.0);
    $formation->update(['promotion_ends_at' => now()->subSecond()]);
    expect($formation->fresh()->currentPrice())->toBe(100.0);
    $formation->update(['promotion_ends_at' => null, 'promotional_price' => 150]);
    expect($formation->fresh()->currentPrice())->toBe(100.0);
});

it('requires acceptance before starting a private exam and waits for grading before a retry', function (): void {
    $user = User::factory()->create(['is_active' => true, 'email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'price' => 0, 'is_active' => true, 'published_at' => now()->subDay(),
        'delivery_mode' => 'online', 'requires_admission_test' => false,
    ]);
    FormationRegistration::factory()->approved()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $assessment = Assessment::factory()->create([
        'formation_id' => $formation->id, 'title' => 'Examen final', 'type' => 'exam', 'is_active' => true,
    ]);
    $assessment->questions()->create(['question_text' => 'Question', 'type' => 'text', 'points' => 1]);

    $this->actingAs($user);
    Livewire::test('pages::assessments.exam', ['assessment' => $assessment])
        ->call('startExam')->assertForbidden();
    $this->get(route('assessments.take', $assessment))->assertRedirect(route('assessments.exams.show', $assessment));
    Livewire::test('pages::assessments.exam', ['assessment' => $assessment])
        ->set('acceptedRules', true)->call('startExam')->assertRedirect(route('assessments.take', $assessment));

    $attempt = UserAssessmentAttempt::query()->where('user_id', $user->id)->where('assessment_id', $assessment->id)->sole();
    $attempt->update(['status' => 'completed']);
    Livewire::test('pages::assessments.exam', ['assessment' => $assessment])
        ->set('acceptedRules', true)->call('startExam')->assertForbidden();
    expect(UserAssessmentAttempt::query()->where('assessment_id', $assessment->id)->count())->toBe(1);
});

it('grants exactly one retake after two failures and a valid full discount', function (): void {
    $user = User::factory()->create(['is_active' => true, 'email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'price' => 0, 'is_active' => true, 'published_at' => now()->subDay(),
        'delivery_mode' => 'online', 'requires_admission_test' => false,
    ]);
    FormationRegistration::factory()->approved()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $assessment = Assessment::factory()->create([
        'formation_id' => $formation->id, 'title' => 'Examen final', 'type' => 'exam',
        'is_active' => true, 'retake_price' => 20, 'retake_currency' => 'USD',
    ]);
    $assessment->questions()->create(['question_text' => 'Question', 'type' => 'text', 'points' => 1]);
    $access = app(ExamRetakeAccess::class);

    expect($access->eligible($assessment, $user))->toBeFalse();
    for ($i = 0; $i < 2; $i++) {
        UserAssessmentAttempt::query()->create([
            'user_id' => $user->id, 'assessment_id' => $assessment->id,
            'status' => 'graded', 'passed' => false, 'score' => 0, 'started_at' => now()->subDays(2 - $i),
        ]);
    }
    expect($access->eligible($assessment, $user))->toBeTrue();
    PaymentCoupon::query()->create([
        'code' => 'REPRISE100', 'name' => 'Reprise', 'discount_type' => 'percent',
        'discount_value' => 100, 'applies_to' => 'formation', 'is_active' => true,
    ]);
    $this->actingAs($user)->post(route('assessments.retake.checkout', $assessment), [
        'method' => 'manual', 'reference' => 'PROMO', 'coupon' => 'REPRISE100',
    ])->assertRedirect(route('assessments.exams.show', $assessment));

    $purchase = ExamRetakePurchase::query()->sole();
    expect($purchase->status)->toBe('paid')->and((float) $purchase->amount)->toBe(0.0);
    $this->post(route('assessments.retake.start', $assessment), ['accepted_rules' => 1])->assertRedirect(route('assessments.take', $assessment));
    expect($purchase->fresh()->attempt_id)->not->toBeNull()
        ->and($access->eligible($assessment, $user))->toBeFalse();
    $this->post(route('assessments.retake.start', $assessment), ['accepted_rules' => 1])->assertForbidden();

    $this->get(route('assessments.take', $assessment))
        ->assertOk()
        ->assertSee('Session d’examen')
        ->assertSee('Règles de la session privée');
    $this->post(route('assessments.finish-on-leave', $purchase->fresh()->attempt_id))->assertNoContent();
    expect($purchase->fresh()->attempt->status)->toBe('graded');
});

it('routes exam push notifications to the correct learner and trainer screens', function (): void {
    $learner = User::factory()->create(['preferences' => ['notification_channels' => ['learner' => ['push_reminders' => true]]]]);
    $trainer = User::factory()->create(['preferences' => ['notification_channels' => ['trainer' => ['push_reminders' => true]]]]);
    $assessment = Assessment::factory()->create(['title' => 'Examen', 'type' => 'exam']);
    $attempt = UserAssessmentAttempt::query()->create([
        'user_id' => $learner->id, 'assessment_id' => $assessment->id, 'status' => 'graded',
    ]);
    $reviewed = new AssessmentAttemptReviewed($attempt);
    $submitted = new AssessmentAttemptSubmitted($attempt);
    expect($reviewed->via($learner))->toContain(PusherBeamsChannel::class)
        ->and($submitted->via($trainer))->toContain(PusherBeamsChannel::class)
        ->and($reviewed->toWebPush($learner)->toArray()['data']['url'])->toBe(route('dashboard.assessments.result', ['assessment' => $assessment, 'resultAttempt' => $attempt]))
        ->and($submitted->toWebPush($trainer)->toArray()['data']['url'])->toBe(route('trainer.exams.review', $attempt));
});

it('releases a reserved coupon only once when a pending retake is rejected', function (): void {
    $user = User::factory()->create();
    $assessment = Assessment::factory()->create(['title' => 'Examen', 'type' => 'exam']);
    $coupon = PaymentCoupon::query()->create([
        'code' => 'REPRISE', 'name' => 'Reprise', 'discount_type' => 'percent',
        'discount_value' => 10, 'applies_to' => 'formation', 'is_active' => true, 'used_count' => 1,
    ]);
    $purchase = ExamRetakePurchase::query()->create([
        'user_id' => $user->id, 'assessment_id' => $assessment->id, 'coupon_id' => $coupon->id,
        'amount' => 18, 'discount_amount' => 2, 'currency' => 'USD', 'status' => 'pending',
    ]);

    $purchase->cancelPending('rejected');
    $purchase->cancelPending('rejected');
    expect($purchase->fresh()->status)->toBe('rejected')->and($coupon->fresh()->used_count)->toBe(0);
});

it('applies the configured project estimate promotion server side', function (): void {
    $settings = app(ProjectEstimateSettings::class);
    $settings->promotion_percent = 20;
    $settings->save();
    $estimate = app(ProjectEstimatorService::class)->estimate('web_saas', 'standard');
    expect($estimate['original_min_usd'])->toBe(2500)
        ->and($estimate['min_usd'])->toBe(2000)
        ->and($estimate['max_usd'])->toBe(4400)
        ->and($estimate['promotion_percent'])->toBe(20);
});
