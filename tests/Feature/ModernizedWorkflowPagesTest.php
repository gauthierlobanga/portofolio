<?php

use App\Livewire\Assessments\TakeAssessment;
use App\Models\Assessment;
use App\Models\AssessmentOption;
use App\Models\AssessmentQuestion;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\RewardCatalogItem;
use App\Models\RewardRedemption;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('renders notification tabs with search and exchange filtering on the notifications page', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create(['is_active' => true]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
    ]);

    $mentionNotification = DatabaseNotification::query()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\CommunityMemberMentioned',
        'notifiable_type' => User::class,
        'notifiable_id' => $user->getKey(),
        'data' => [
            'type' => 'community_member_mentioned',
            'kind' => 'community_member_mentioned',
            'title' => 'Vous avez été mentionné dans Entraide',
            'message' => 'Gauthier vous a mentionné sur un fil.',
            'topic_title' => 'Architecture Laravel',
        ],
        'created_at' => now(),
    ]);

    DatabaseNotification::query()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\FormationEnrollmentConfirmed',
        'notifiable_type' => User::class,
        'notifiable_id' => $user->getKey(),
        'data' => [
            'kind' => 'formation_enrollment_confirmed',
            'title' => 'Inscription confirmée',
            'message' => 'Votre accès à la formation est actif.',
        ],
        'created_at' => now()->subMinute(),
    ]);

    actingAs($user);

    get(route('notifications'))
        ->assertOk()
        ->assertSeeInOrder(['Toutes', 'Non lues', 'Évaluations', 'Échanges', 'Formation', 'Système'])
        ->assertSee('Vous avez été mentionné dans Entraide');

    Livewire::test('pages::notifications')
        ->set('filter', 'exchanges')
        ->assertSee('Vous avez été mentionné dans Entraide')
        ->assertDontSee('Inscription confirmée')
        ->set('search', 'Architecture')
        ->assertSee('Vous avez été mentionné dans Entraide')
        ->call('markAsRead', $mentionNotification->getKey());

    expect($mentionNotification->fresh()->read_at)->not->toBeNull();
});

it('displays and deletes a notification detail cleanly on notification show', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create(['is_active' => true]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $user->getKey(),
    ]);

    $notification = DatabaseNotification::query()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\CommunityMemberMentioned',
        'notifiable_type' => User::class,
        'notifiable_id' => $user->getKey(),
        'data' => [
            'kind' => 'community_member_mentioned',
            'type' => 'community_member_mentioned',
            'title' => 'Nouvelle mention communauté',
            'message' => 'Un membre a cité votre réponse.',
        ],
        'created_at' => now(),
    ]);

    actingAs($user);

    get(route('notifications.show', $notification->getKey()))
        ->assertOk()
        ->assertSee('Nouvelle mention communauté')
        ->assertSee('Communauté');

    Livewire::test('pages::notification-show', ['notificationId' => $notification->getKey()])
        ->call('deleteNotification')
        ->assertRedirect(route('notifications'));

    expect(DatabaseNotification::query()->find($notification->getKey()))->toBeNull();
});

it('filters affordable rewards and redeems an item from the rewards catalog', function (): void {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'reward_points_balance' => 300,
        'reward_points_lifetime' => 300,
    ]);

    $affordableReward = RewardCatalogItem::query()->create([
        'title' => 'Bon de réduction 25%',
        'slug' => 'bon-reduction-25-'.Str::random(6),
        'description' => 'Valable sur votre prochaine inscription.',
        'reward_type' => RewardCatalogItem::TYPE_DISCOUNT_COUPON,
        'points_cost' => 150,
        'discount_percent' => 25,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    RewardCatalogItem::query()->create([
        'title' => 'Accès VIP 1000 points',
        'slug' => 'acces-vip-'.Str::random(6),
        'description' => 'Nécessite plus de points.',
        'reward_type' => RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS,
        'points_cost' => 1000,
        'subscription_days' => 30,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    actingAs($user);

    get(route('dashboard.rewards'))
        ->assertOk()
        ->assertSee('Bon de réduction 25%')
        ->assertSee('Accès VIP 1000 points');

    Livewire::test('pages::rewards')
        ->set('onlyAffordable', true)
        ->assertSee('Bon de réduction 25%')
        ->assertDontSee('Accès VIP 1000 points')
        ->call('redeem', $affordableReward->getKey());

    expect($user->fresh()->reward_points_balance)->toBe(150)
        ->and(RewardRedemption::query()->where('user_id', $user->getKey())->where('reward_catalog_item_id', $affordableReward->getKey())->exists())->toBeTrue();
});

it('renders assessment taking and result states cleanly', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'price' => null,
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $assessment = Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Évaluation finale modernisée',
        'type' => 'quiz',
        'passing_score' => 50,
        'attempts_limit' => 2,
        'is_active' => true,
    ]);
    $question = AssessmentQuestion::query()->create([
        'assessment_id' => $assessment->getKey(),
        'question_text' => 'Quelle commande exécute Pest ?',
        'type' => AssessmentQuestion::TYPE_MULTIPLE_CHOICE,
        'points' => 10,
        'sort_order' => 1,
    ]);
    $correct = AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'php artisan test',
        'is_correct' => true,
    ]);
    AssessmentOption::query()->create([
        'assessment_question_id' => $question->getKey(),
        'option_text' => 'php artisan down',
        'is_correct' => false,
    ]);

    actingAs($learner);

    $component = Livewire::test(TakeAssessment::class, ['assessment' => $assessment])
        ->assertSee('Quelle commande exécute Pest ?')
        ->assertSee('Soumettre l’évaluation')
        ->set("answers.{$question->getKey()}", $correct->getKey())
        ->call('submit');

    $attempt = UserAssessmentAttempt::query()
        ->where('assessment_id', $assessment->getKey())
        ->where('user_id', $learner->getKey())
        ->latest('started_at')
        ->firstOrFail();

    $component->assertRedirect(route('dashboard.assessments.result', [
        'assessment' => $assessment,
        'resultAttempt' => $attempt,
    ]));

    Livewire::test(TakeAssessment::class, [
        'assessment' => $assessment,
        'resultAttempt' => $attempt->fresh(),
    ])
        ->assertSet('showResults', true)
        ->assertSee('Évaluation réussie');
});

it('renders the modernized dashboard, campus, community management, blog, and home pages cleanly', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()])->refresh();
    $formation = Formation::factory()->create([
        'price' => null,
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $trainer = User::factory()->create(['email_verified_at' => now()])->refresh();
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    actingAs($learner);

    get(route('dashboard'))
        ->assertOk()
        ->assertSee('Mon espace apprenant');

    $dashboardComponent = Livewire::actingAs($learner)->test('pages::dashboard');

    expect($dashboardComponent->instance()->dashboardData['dashboardAudience'])->toBe('learner');

    Livewire::actingAs($learner)
        ->test('assistant.floating-coach')
        ->assertSee('Assistant GauDev');

    get(route('concours.index'))
        ->assertOk()
        ->assertSee('Les concours GauDev');

    get(route('concours.index', ['q' => 'yti']))
        ->assertOk()
        ->assertSee('Les concours GauDev');

    get(route('community'))
        ->assertOk()
        ->assertSee('Communauté GauDev');

    get(route('dashboard.campus'))
        ->assertOk()
        ->assertSee('Campus GauDev')
        ->assertSee('Ce que débloque Campus');

    actingAs($trainer);

    get(route('trainer.campus'))
        ->assertOk()
        ->assertSee('Espace Campus')
        ->assertSee('Communauté');

    get(route('dashboard.community.manage'))
        ->assertOk()
        ->assertSee('Gestion de la communauté');

    get(route('trainer.learners'))
        ->assertOk()
        ->assertSee('Suivi des apprenants');

    get(route('posts.index'))
        ->assertOk();

    Livewire::withoutLazyLoading()
        ->test('pages::posts.index')
        ->assertSee('Tous les articles');

    get(route('home'))
        ->assertOk()
        ->assertSee('Découvrir mes projets');
});

it('renders the modernized online formation show page with syllabus controls and evaluations sidebar', function (): void {
    $formation = Formation::factory()->create([
        'title' => 'Laravel : applications métier complètes',
        'delivery_mode' => 'online',
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
    FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Architecture modulaire',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Tests Pest avancés',
        'sort_order' => 2,
        'is_active' => true,
    ]);
    Assessment::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Contrôle des acquis',
        'type' => 'quiz',
        'passing_score' => 70,
        'is_active' => true,
    ]);

    get(route('formations.show', $formation->slug))
        ->assertOk()
        ->assertSee('Ce que vous apprendrez')
        ->assertSee('Tout déplier')
        ->assertSee('Partager')
        ->assertSeeInOrder(['Informations clés', 'Évaluations disponibles', 'Contrôle des acquis']);
});
