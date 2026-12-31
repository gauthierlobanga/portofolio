<?php

use App\Actions\Assistant\AnswerPortfolioQuestion;
use App\Actions\Assistant\BuildPortfolioSemanticIndex;
use App\Actions\Assistant\FindPublicPortfolioContent;
use App\Actions\Assistant\SearchPortfolioSemantically;
use App\Ai\Agents\PortfolioAssistantAgent;
use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\PortfolioAnalyticsEvent;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Notifications\FormationRegistrationSubmitted;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->withoutVite();
});

it('only retrieves public content for assistant answers', function (): void {
    $publicPost = Post::factory()->published()->create([
        'title' => 'Portfolio Laravel public',
        'content' => 'Ce projet présente Laravel et une architecture de formation.',
    ]);
    $draftPost = Post::factory()->draft()->create([
        'title' => 'Portfolio Laravel confidentiel',
        'content' => 'Laravel contenu de travail interne.',
    ]);

    $sources = app(FindPublicPortfolioContent::class)->execute('Laravel');

    expect($sources->pluck('title'))->toContain($publicPost->title)
        ->not->toContain($draftPost->title);
});

it('retrieves an enrolled learner’s module and progress for assistant answers', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now(),
        'price' => 0,
        'requires_admission_test' => false,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
    ]);
    $module = FormationModule::factory()->for($formation)->create([
        'title' => 'Laravel avancé',
        'description' => 'Reprendre la leçon sur les services et les conteneurs Laravel.',
    ]);
    UserModuleProgress::query()->create([
        'user_id' => $learner->getKey(),
        'formation_module_id' => $module->getKey(),
        'status' => 'in_progress',
        'last_accessed_at' => now(),
    ]);

    config(['ai.providers.gemini.key' => 'test-key', 'ai.default' => 'gemini']);
    PortfolioAssistantAgent::fake(['Ouvre le module Laravel avancé depuis Formations, puis continue sa leçon [1].']);

    Livewire::actingAs($learner)
        ->test('assistant.floating-coach')
        ->call('askQuick', 'Comment reprendre ma formation ?')
        ->assertSet('quickQuestion', '')
        ->assertSee($module->title)
        ->assertSee('Comment reprendre ma formation ?');

    PortfolioAssistantAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains($module->title)
        && $prompt->contains('État personnel : module en cours.'));
});

it('never returns 403 learner-only assessment URLs to an unenrolled administrator', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));

    $formation = Formation::factory()->create([
        'title' => 'Formation Web Sémantique',
        'is_active' => true,
        'published_at' => now()->subDay(),
        'price' => 50,
    ]);
    $module = FormationModule::factory()->for($formation)->create([
        'title' => 'Fondements RDF et OWL',
        'is_active' => true,
    ]);
    $assessment = Assessment::factory()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Évaluation RDF et OWL',
        'type' => 'quiz',
        'is_active' => true,
    ]);

    $sources = app(FindPublicPortfolioContent::class)->execute('RDF et OWL', $admin);
    $urls = $sources->pluck('url')->all();

    expect($urls)->not->toContain(route('assessments.take', $assessment))
        ->and($urls)->toContain(route('formations.show', $formation->slug));
});

it('does not expose a formation module to an unregistered assistant user', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now(),
        'price' => 0,
        'requires_admission_test' => false,
    ]);
    $module = FormationModule::factory()->for($formation)->create([
        'title' => 'Contenu réservé',
        'description' => 'Module confidentiel réservé aux inscrits.',
    ]);

    expect(app(FindPublicPortfolioContent::class)->execute('Contenu réservé', $learner)
        ->pluck('title')->all())->not->toContain($module->title);
});

it('moves an unavailable assistant question into the conversation and clears the composer', function (): void {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => null,
    ]);
    $learner = User::factory()->create();

    $component = Livewire::actingAs($learner)
        ->test('assistant.floating-coach')
        ->call('askQuick', 'Comment reprendre ma formation ?')
        ->assertSet('assistantUnavailable', true)
        ->assertSet('quickQuestion', '')
        ->assertSee('Comment reprendre ma formation ?')
        ->assertDontSee('Posez une question sur vos formations, vos projets ou les ressources GauDev.');

    expect($component->get('messages'))->toHaveCount(2);

    $conversationId = $component->get('conversationId');

    expect($conversationId)->toBeString()
        ->and(Conversation::query()->whereKey($conversationId)->value('participant_id'))->toBe((string) $learner->getKey())
        ->and(ConversationMessage::query()->where('conversation_id', $conversationId)->where('agent', PortfolioAssistantAgent::class)->count())->toBe(2);

    Livewire::actingAs($learner)
        ->test('assistant.floating-coach')
        ->assertSet('conversationId', $conversationId)
        ->assertSee('Comment reprendre ma formation ?')
        ->assertSee('pas encore configuré');
});

it('falls back to public lexical sources when semantic retrieval is unavailable', function (): void {
    $publicPost = Post::factory()->published()->create([
        'title' => 'Laravel public sans index',
        'content' => 'Une ressource visible dans le portfolio.',
    ]);

    config(['ai.providers.openai.key' => 'test-key']);
    Cache::put(BuildPortfolioSemanticIndex::CACHE_KEY, ['documents' => [['stale' => true]]], now()->addMinute());
    Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => throw new RuntimeException('Fournisseur indisponible'));

    expect(app(FindPublicPortfolioContent::class)->execute('Laravel')->pluck('title'))
        ->toContain($publicPost->title);
});

it('answers assistant questions with citations to public source links', function (): void {
    $publicPost = Post::factory()->published()->create([
        'title' => 'Projet Laravel accessible',
        'content' => 'Une application Laravel avec un parcours de formation complet.',
    ]);
    $draftPost = Post::factory()->draft()->create([
        'title' => 'Projet Laravel en préparation',
        'content' => 'Contenu en cours de préparation.',
    ]);

    config(['ai.providers.openai.key' => 'test-key']);
    PortfolioAssistantAgent::fake(['Le portfolio présente une application Laravel [1].']);

    Livewire::test('pages::assistant')
        ->set('question', 'Quel projet utilise Laravel ?')
        ->call('ask')
        ->assertSee('La question et de courts extraits publics')
        ->assertSee('Le portfolio présente une application Laravel')
        ->assertSee('assistant-source-1', false)
        ->assertSee('[1]')
        ->assertSee($publicPost->title)
        ->assertSee(route('posts.show', $publicPost->slug), false)
        ->assertDontSee($draftPost->title);

    PortfolioAssistantAgent::assertPrompted(fn ($prompt): bool => $prompt->contains($publicPost->title)
        && ! $prompt->contains($draftPost->title));
});

it('enforces academic integrity when a learner asks about an exam or has an active assessment', function (): void {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $formation = Formation::factory()->create([
        'is_active' => true,
        'published_at' => now(),
    ]);
    $assessment = Assessment::factory()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Examen Final Laravel',
        'type' => 'exam',
    ]);
    UserAssessmentAttempt::query()->create([
        'user_id' => $learner->getKey(),
        'assessment_id' => $assessment->getKey(),
        'status' => 'started',
        'started_at' => now(),
    ]);

    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'test-key',
    ]);
    PortfolioAssistantAgent::fake(['Je ne peux pas te donner la réponse directe pendant ton examen, mais voici un indice.']);

    $response = app(AnswerPortfolioQuestion::class)->executeConversation(
        'Donne-moi la réponse exacte de la question 3 de mon examen',
        [],
        $learner,
    );

    expect($response['available'])->toBeTrue();

    PortfolioAssistantAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('ALERTE INTÉGRITÉ ACADÉMIQUE')
        && $prompt->contains('Examen Final Laravel')
        && $prompt->contains('AUCUNE réponse directe'));
});

it('answers questions with Gemini when no public source matches without inventing GauDev facts', function (): void {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'test-key',
    ]);
    PortfolioAssistantAgent::fake(['Je ne trouve pas de formation GauDev vérifiable sur ce sujet. Voici un parcours général pour apprendre Laravel.']);

    $response = app(AnswerPortfolioQuestion::class)->executeConversation(
        'Quelle formation choisir pour apprendre Laravel ?',
        [],
    );

    expect($response['answer'])->toContain('parcours général')
        ->and($response['available'])->toBeTrue();

    PortfolioAssistantAgent::assertPrompted(fn ($prompt): bool => $prompt->contains('Aucune source publique pertinente')
        && $prompt->contains('Quelle formation choisir pour apprendre Laravel'));
});

it('uses a configured AI provider when the selected default has no API key', function (): void {
    config([
        'ai.default' => 'openai',
        'ai.providers.openai.key' => null,
        'ai.providers.gemini.key' => 'configured-gemini-key',
        'ai.providers.openrouter.key' => 'configured-openrouter-key',
        'ai.providers.openrouter.models.text.default' => 'openrouter/free',
    ]);
    PortfolioAssistantAgent::fake(['Réponse OpenRouter.']);

    $response = app(AnswerPortfolioQuestion::class)->executeConversation('Question générale', []);

    expect($response['answer'])->toBe('Réponse OpenRouter.')
        ->and($response['available'])->toBeTrue();

    PortfolioAssistantAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->provider->name() === 'openrouter'
        && $prompt->model === 'openrouter/free'
        && $prompt->timeout === 15);
});

it('uses another configured provider after Gemini returns a temporary service error', function (): void {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'configured-gemini-key',
        'ai.providers.openrouter.key' => 'configured-openrouter-key',
    ]);
    $attemptedProviders = [];
    PortfolioAssistantAgent::fake(function (string $prompt, Collection $attachments, TextProvider $provider, string $model) use (&$attemptedProviders): string {
        $attemptedProviders[] = $provider->name();

        if ($provider->name() === 'gemini') {
            throw ProviderOverloadedException::forProvider('gemini', 503);
        }

        return 'Réponse OpenRouter.';
    });

    $response = app(AnswerPortfolioQuestion::class)->executeConversation('Question générale', []);

    expect($response['answer'])->toBe('Réponse OpenRouter.')
        ->and($response['available'])->toBeTrue()
        ->and($attemptedProviders)->toBe(['gemini', 'openrouter']);
});

it('uses another configured provider when the selected provider rejects its credentials', function (): void {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'invalid-gemini-key',
        'ai.providers.openrouter.key' => 'valid-openrouter-key',
    ]);

    $attemptedProviders = [];
    PortfolioAssistantAgent::fake(function (string $prompt, Collection $attachments, TextProvider $provider, string $model) use (&$attemptedProviders): string {
        $attemptedProviders[] = $provider->name();

        if ($provider->name() === 'gemini') {
            throw new RuntimeException('Unauthorized.');
        }

        return 'Réponse de secours.';
    });

    $response = app(AnswerPortfolioQuestion::class)->executeConversation('Question générale', []);

    expect($attemptedProviders)->toBe(['gemini', 'openrouter']);

    expect($response['answer'])->toBe('Réponse de secours.')
        ->and($response['available'])->toBeTrue()
        ->and($attemptedProviders)->toBe(['gemini', 'openrouter']);
});

it('limits public assistant questions by IP across browser sessions', function (): void {
    Post::factory()->published()->create([
        'title' => 'Ressource Laravel publique',
        'content' => 'Cette ressource présente Laravel.',
    ]);

    $assistant = Livewire::test('pages::assistant');

    foreach (range(1, 5) as $questionNumber) {
        $assistant
            ->set('question', 'Quel contenu présente Laravel ? '.$questionNumber)
            ->call('ask')
            ->assertHasNoErrors();
    }

    $previousSessionId = session()->getId();
    session()->regenerate(true);

    expect(session()->getId())->not->toBe($previousSessionId);

    Livewire::test('pages::assistant')
        ->set('question', 'Quelle autre ressource présente Laravel ?')
        ->call('ask')
        ->assertHasErrors('question')
        ->assertSee('Tu as atteint la limite de questions.');
});

it('prevents the browser from changing assistant source links', function (): void {
    expect(fn () => Livewire::test('pages::assistant')->set('sourceCards', [[
        'type' => 'Article',
        'title' => 'Source altérée',
        'excerpt' => '',
        'url' => 'javascript:alert(1)',
    ]]))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('uses public source cards when no AI provider key is configured', function (): void {
    config([
        'ai.default' => 'openai',
        'ai.providers.openai.key' => null,
    ]);

    $answer = app(AnswerPortfolioQuestion::class)->execute('Question', [[
        'type' => 'Projet',
        'title' => 'Projet public',
        'excerpt' => 'Résumé public.',
        'url' => route('home'),
    ]]);

    expect($answer)->toContain('pas encore configuré');
});

it('explains when no AI provider or public source is available', function (): void {
    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => null,
    ]);
    PortfolioAssistantAgent::fake()->preventStrayPrompts();

    $response = app(AnswerPortfolioQuestion::class)->executeConversation('Question sans source', []);

    expect($response['answer'])->toContain('pas encore configuré')
        ->toContain('Aucune source publique pertinente')
        ->and($response['available'])->toBeFalse();

    PortfolioAssistantAgent::assertNeverPrompted();
});

it('indexes and searches only current public portfolio content semantically', function (): void {
    $relevantPost = Post::factory()->published()->create([
        'title' => 'Laravel pour apprendre à créer une application',
        'content' => 'Un parcours qui explique les bases du framework.',
    ]);
    $unrelatedPost = Post::factory()->published()->create([
        'title' => 'Photographie de paysages',
        'content' => 'Conseils de lumière et composition.',
    ]);
    $draftPost = Post::factory()->draft()->create([
        'title' => 'Laravel roadmap confidentielle',
        'content' => 'Cette ressource ne doit pas être indexée.',
    ]);

    config(['ai.providers.openai.key' => 'test-key']);
    Cache::forget(BuildPortfolioSemanticIndex::CACHE_KEY);
    Embeddings::fake(function (EmbeddingsPrompt $prompt): array {
        return array_map(
            fn (string $input): array => str_contains($input, 'Laravel') || str_contains($input, 'développer')
                ? [1.0, 0.0]
                : [0.0, 1.0],
            $prompt->inputs,
        );
    });

    expect(app(BuildPortfolioSemanticIndex::class)->execute())->toBe(2);

    $indexedDocuments = Cache::get(BuildPortfolioSemanticIndex::CACHE_KEY)['documents'];
    $indexedTitles = collect($indexedDocuments)->pluck('title');

    expect($indexedTitles)->toContain($relevantPost->title)
        ->and($indexedTitles)->toContain($unrelatedPost->title)
        ->and($indexedTitles)->not->toContain($draftPost->title)
        ->and(is_string($indexedDocuments[0]['embedding']))->toBeTrue()
        ->and(strlen($indexedDocuments[0]['embedding']))->toBe(8)
        ->and($indexedDocuments[0])->not->toHaveKey('text');

    $results = app(SearchPortfolioSemantically::class)->execute('développer un outil web');

    expect($results->pluck('title')->all())->toBe([$relevantPost->title]);

    $relevantPost->forceFill(['status' => 'draft', 'published_at' => null])->save();

    expect(app(SearchPortfolioSemantically::class)->execute('développer un outil web'))->toBeEmpty();
});

it('indexes and searches with Gemini embeddings when OpenAI is not configured', function (): void {
    $publicPost = Post::factory()->published()->create([
        'title' => 'Formation Laravel sur GauDev',
        'content' => 'Un parcours pour apprendre le framework Laravel.',
    ]);

    config([
        'ai.default' => 'gemini',
        'ai.default_for_embeddings' => 'openai',
        'ai.providers.openai.key' => null,
        'ai.providers.gemini.key' => 'test-key',
    ]);
    Cache::forget(BuildPortfolioSemanticIndex::CACHE_KEY);
    Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_map(
        fn (string $input): array => str_contains($input, 'Laravel') ? [1.0, 0.0] : [0.0, 1.0],
        $prompt->inputs,
    ));

    expect(app(BuildPortfolioSemanticIndex::class)->execute())->toBe(1)
        ->and(Cache::get(BuildPortfolioSemanticIndex::CACHE_KEY)['provider'])->toBe('gemini')
        ->and(app(SearchPortfolioSemantically::class)->execute('Laravel')->pluck('title')->all())
        ->toBe([$publicPost->title]);
});

it('records consented page views without saving visitor ip addresses', function (): void {
    $this->get(route('home'))->assertOk();

    expect(PortfolioAnalyticsEvent::query()->where('event', 'page_view')->count())->toBe(0);

    $consent = json_encode(['necessary' => true, 'analytics' => true, 'marketing' => false], JSON_THROW_ON_ERROR);

    $this->withCookie('cookie_consent', $consent)
        ->get(route('home'))
        ->assertOk();

    $event = PortfolioAnalyticsEvent::query()->where('event', 'page_view')->sole();

    expect($event->visitor_id)->toMatch('/^[a-f0-9]{64}$/')
        ->and($event->metadata)->toBe(['route_name' => 'home'])
        ->and($event->getAttributes())->not->toHaveKey('ip_address');
});

it('attributes Facebook campaign visits when a social browser omits the referrer', function (): void {
    $consent = json_encode(['necessary' => true, 'analytics' => true, 'marketing' => false], JSON_THROW_ON_ERROR);

    $this->withCookie('cookie_consent', $consent)
        ->get(route('home').'?utm_source=facebook&utm_medium=social')
        ->assertOk();

    $event = PortfolioAnalyticsEvent::query()->where('event', 'page_view')->sole();

    expect($event->traffic_source)->toBe('social')
        ->and($event->social_network)->toBe('facebook');
});

it('attributes Facebook subdomain referrals to Facebook', function (): void {
    $consent = json_encode(['necessary' => true, 'analytics' => true, 'marketing' => false], JSON_THROW_ON_ERROR);

    $this->withCookie('cookie_consent', $consent)
        ->withServerVariables(['HTTP_REFERER' => 'https://l.facebook.com/l.php'])
        ->get(route('home'))
        ->assertOk();

    $event = PortfolioAnalyticsEvent::query()->where('event', 'page_view')->sole();

    expect($event->traffic_source)->toBe('social')
        ->and($event->social_network)->toBe('facebook')
        ->and($event->referrer_host)->toBe('l.facebook.com');
});

it('restricts portfolio analytics to active super administrators', function (): void {
    $regularUser = User::factory()->create();

    $this->actingAs($regularUser)
        ->get(route('trainer.portfolio-analytics'))
        ->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    PortfolioAnalyticsEvent::factory()->create(['event' => 'page_view']);

    $this->actingAs($admin)
        ->get(route('trainer.portfolio-analytics'))
        ->assertOk()
        ->assertSee('Analytique des formations')
        ->assertSee('Visiteurs pseudonymisés');

    $admin->forceFill(['is_active' => false])->save();

    $this->get(route('trainer.portfolio-analytics'))->assertForbidden();
});

it('shows visitor-level conversion from formation views to registrations and module completions', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $formedVisitor = hash('sha256', 'formed-visitor');
    $otherVisitor = hash('sha256', 'other-visitor');

    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => $formedVisitor,
        'event' => 'page_view',
        'subject_type' => 'Formation',
        'created_at' => now()->subDays(5),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => $otherVisitor,
        'event' => 'page_view',
        'subject_type' => 'Formation',
        'created_at' => now()->subDays(4),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => $formedVisitor,
        'event' => 'formation_registration',
        'created_at' => now()->subDays(3),
    ]);
    PortfolioAnalyticsEvent::factory()->create([
        'visitor_id' => $formedVisitor,
        'event' => 'module_completed',
        'created_at' => now()->subDays(2),
    ]);

    $this->actingAs($admin)
        ->get(route('trainer.portfolio-analytics'))
        ->assertOk()
        ->assertSee('Parcours formation')
        ->assertSee('Visiteurs des pages de formation')
        ->assertSee('Demandes après consultation')
        ->assertSee('Visiteurs ayant terminé un module')
        ->assertSee('50,0 %')
        ->assertSee('100,0 %');
});

it('authorizes the realtime notification channel only for its active owner', function (): void {
    $user = User::factory()->create();
    $channels = Broadcast::connection()->getChannels();
    $authorizeChannel = $channels->get('App.Models.User.{id}');

    expect($authorizeChannel)->toBeCallable()
        ->and($authorizeChannel($user, (string) $user->getKey()))->toBeTrue()
        ->and($authorizeChannel($user, (string) fake()->uuid()))->toBeFalse();

    $user->forceFill(['is_active' => false])->save();

    expect($authorizeChannel($user, (string) $user->getKey()))->toBeFalse();
});

it('delivers formation registration updates through the realtime channel', function (): void {
    $notification = new FormationRegistrationSubmitted(new FormationRegistration);

    expect($notification->via(User::factory()->make()))->toContain('database', 'broadcast');
});

it('lets users mark only their own notifications as read', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedNotification = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => FormationRegistrationSubmitted::class,
        'data' => ['formation_title' => 'Laravel'],
    ]);
    $foreignNotification = $otherUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => FormationRegistrationSubmitted::class,
        'data' => ['formation_title' => 'Confidentiel'],
    ]);

    Livewire::actingAs($user)
        ->test('pages::notifications')
        ->assertSee('Votre boîte de notifications')
        ->assertSee('Laravel')
        ->assertDontSee('Confidentiel')
        ->set('filter', 'unread')
        ->set('search', 'Laravel')
        ->assertSee('Laravel')
        ->call('markAsRead', (string) $ownedNotification->getKey());

    expect($ownedNotification->fresh()->read_at)->not->toBeNull();

    Livewire::actingAs($user)
        ->test('pages::notifications')
        ->set('filter', 'read')
        ->assertSee('Laravel')
        ->call('markAsUnread', (string) $ownedNotification->getKey());

    expect($ownedNotification->fresh()->read_at)->toBeNull();

    Livewire::actingAs($user)
        ->test('pages::notifications')
        ->call('markAsRead', (string) $foreignNotification->getKey())
        ->assertNotFound();

    expect($foreignNotification->fresh()->read_at)->toBeNull();
});
