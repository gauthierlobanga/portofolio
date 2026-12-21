<?php

use App\Actions\Community\ModerateReportedContent;
use App\Models\Comment;
use App\Models\CommentMention;
use App\Models\CommentReport;
use App\Models\CommunityPost;
use App\Models\CommunityPostReaction;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CommunityMemberMentioned;
use App\Services\CommunityMentionResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('escapes hostile community text and rejects active link schemes', function (): void {
    $resolver = app(CommunityMentionResolver::class);

    expect($resolver->renderHtml('<script>alert(1)</script>'))->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->and($resolver->renderHtml('<script>alert(1)</script>'))->not->toContain('<script>alert(1)</script>');

    $author = User::factory()->create(['email_verified_at' => now()]);

    Livewire::actingAs($author)
        ->test('pages::community')
        ->call('openComposer')
        ->set('postCategory', CommunityPost::CATEGORY_DISCUSSION)
        ->set('postTitle', 'Lien de test sécurisé')
        ->set('postBody', 'Vérification du lien actif envoyé à la communauté.')
        ->set('postResourceUrl', 'javascript:alert(1)')
        ->call('savePost')
        ->assertHasErrors('postResourceUrl');
});

it('blocks a community post when Web Risk reports a phishing link', function (): void {
    config([
        'cache.default' => 'array',
        'services.web_risk.enabled' => true,
        'services.web_risk.runtime_api_key' => 'test-web-risk-key',
    ]);
    Cache::flush();
    Http::preventStrayRequests();
    Http::fake([
        'webrisk.googleapis.com/*' => Http::response([
            'threat' => ['threatTypes' => ['SOCIAL_ENGINEERING']],
        ]),
    ]);

    $author = User::factory()->create(['email_verified_at' => now()]);

    Livewire::actingAs($author)
        ->test('pages::community')
        ->call('openComposer')
        ->set('postCategory', CommunityPost::CATEGORY_DISCUSSION)
        ->set('postTitle', 'Guide à vérifier')
        ->set('postBody', 'Consultez cette page : https://malicious.example/login')
        ->call('savePost')
        ->assertHasErrors('postBody');

    expect(CommunityPost::query()->where('title', 'Guide à vérifier')->exists())->toBeFalse();
});

it('allows creating, editing, polling, and bookmarking community posts with filters', function (): void {
    config([
        'cache.default' => 'array',
        'services.web_risk.enabled' => true,
        'services.web_risk.runtime_api_key' => 'test-web-risk-key',
    ]);
    Cache::flush();
    Http::preventStrayRequests();
    Http::fake([
        'webrisk.googleapis.com/*' => Http::response([]),
    ]);

    $author = User::factory()->create(['email_verified_at' => now()]);
    $otherMember = User::factory()->create(['email_verified_at' => now()]);

    Livewire::actingAs($author)
        ->test('pages::community')
        ->call('openComposer')
        ->set('postCategory', CommunityPost::CATEGORY_RESOURCE)
        ->set('postTitle', 'Guide complet Livewire 4 & Flux UI')
        ->set('postBody', 'Voici nos bonnes pratiques pour structurer vos composants.')
        ->set('postTags', 'Livewire, FluxUI')
        ->set('postResourceUrl', 'https://github.com/gaudev/demo-repo')
        ->set('includePoll', true)
        ->set('pollQuestion', 'Quel thème préférez-vous ?')
        ->set('pollOptions', ['Émeraude Clair', 'Émeraude Sombre'])
        ->call('savePost')
        ->assertHasNoErrors();

    $post = CommunityPost::query()->where('title', 'Guide complet Livewire 4 & Flux UI')->firstOrFail();
    expect($post->safeResourceUrl())->toBe('https://github.com/gaudev/demo-repo')
        ->and($post->hasPoll())->toBeTrue()
        ->and($post->poll_options)->toBe(['Émeraude Clair', 'Émeraude Sombre']);

    Livewire::actingAs($otherMember)
        ->test('pages::community')
        ->call('votePoll', (string) $post->getKey(), 0)
        ->call('votePoll', (string) $post->getKey(), 1)
        ->call('toggleBookmark', (string) $post->getKey())
        ->call('setStatusFilter', 'saved')
        ->assertSee('Guide complet Livewire 4 & Flux UI')
        ->call('setStatusFilter', 'solved')
        ->assertDontSee('Guide complet Livewire 4 & Flux UI')
        ->call('setStatusFilter', 'all')
        ->call('setTagFilter', 'FluxUI')
        ->assertSee('Guide complet Livewire 4 & Flux UI');

    expect($post->pollVotes()->where('user_id', $otherMember->getKey())->value('option_index'))->toBe(1);

    Livewire::actingAs($otherMember)
        ->test('pages::community')
        ->call('startEditing', (string) $post->getKey())
        ->assertForbidden();

    Livewire::actingAs($author)
        ->test('pages::community')
        ->call('startEditing', (string) $post->getKey())
        ->set('postTitle', 'Guide complet Livewire 4 mis à jour')
        ->call('savePost')
        ->assertHasNoErrors();

    expect($post->fresh()->title)->toBe('Guide complet Livewire 4 mis à jour');
});

it('supports direct community thread replies, solution marking, and thread locking', function (): void {
    $author = User::factory()->create(['email_verified_at' => now()]);
    $helper = User::factory()->create(['email_verified_at' => now()]);
    $trainer = User::factory()->create(['email_verified_at' => now()]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    $post = CommunityPost::factory()->create([
        'user_id' => $author->getKey(),
        'category' => CommunityPost::CATEGORY_HELP,
        'title' => 'Problème de pagination Livewire',
        'body' => 'Ma pagination ne se réinitialise pas lors de la recherche.',
    ]);

    Livewire::actingAs($helper)
        ->test('community.post-thread', ['postId' => (string) $post->getKey()])
        ->set('newReply', 'Ajoutez updatingSearch() avec $this->resetPage().')
        ->call('addReply')
        ->assertHasNoErrors()
        ->assertSee('Ajoutez updatingSearch() avec $this->resetPage().');

    $reply = Comment::query()
        ->where('commentable_type', CommunityPost::class)
        ->where('commentable_id', $post->getKey())
        ->firstOrFail();

    expect($reply->status)->toBe(Comment::STATUS_APPROVED)
        ->and($post->fresh()->comments_count)->toBe(1);

    Livewire::actingAs($helper)
        ->test('community.post-thread', ['postId' => (string) $post->getKey()])
        ->call('toggleSolution', (string) $reply->getKey())
        ->assertForbidden();

    Livewire::actingAs($author)
        ->test('community.post-thread', ['postId' => (string) $post->getKey()])
        ->call('toggleSolution', (string) $reply->getKey())
        ->assertHasNoErrors()
        ->assertSee('Solution validée');

    expect($post->fresh()->is_solved)->toBeTrue()
        ->and($post->fresh()->solution_comment_id)->toBe((string) $reply->getKey());

    Livewire::actingAs($trainer)
        ->test('pages::community')
        ->call('toggleLock', (string) $post->getKey())
        ->assertHasNoErrors();

    expect($post->fresh()->is_locked)->toBeTrue();

    Livewire::actingAs($helper)
        ->test('community.post-thread', ['postId' => (string) $post->getKey()])
        ->set('newReply', 'Réponse bloquée après verrouillage')
        ->call('addReply')
        ->assertHasErrors(['newReply']);
});

it('supports reporting community posts and moderating them via ModerateReportedContent', function (): void {
    $author = User::factory()->create(['email_verified_at' => now()]);
    $reporter = User::factory()->create(['email_verified_at' => now()]);
    $moderator = User::factory()->create(['email_verified_at' => now()]);
    $moderator->assignRole(Role::findOrCreate('admin', 'web'));

    $post = CommunityPost::factory()->create([
        'user_id' => $author->getKey(),
        'title' => 'Message suspect à modérer',
    ]);

    Livewire::actingAs($reporter)
        ->test('pages::community')
        ->call('openReportPost', (string) $post->getKey())
        ->set('postReportReason', 'spam')
        ->set('postReportDetails', 'Contenu promotionnel non sollicité.')
        ->call('submitPostReport')
        ->assertHasNoErrors();

    $report = CommentReport::query()->where('community_post_id', $post->getKey())->firstOrFail();
    expect($report->reported_content_type)->toBe('Publication communautaire')
        ->and($report->status)->toBe(CommentReport::STATUS_PENDING);

    app(ModerateReportedContent::class)->hideContent($report, $moderator, 'Spam confirmé');
    expect($post->fresh()->trashed())->toBeTrue();

    app(ModerateReportedContent::class)->restoreContent($report->fresh(), $moderator, 'Faux positif');
    expect($post->fresh()->trashed())->toBeFalse();
});

it('searches mentionable community members for @ autocomplete', function (): void {
    $requester = User::factory()->create([
        'name' => 'Lucas Bernard',
        'email_verified_at' => now(),
    ]);
    $trainer = User::factory()->create([
        'name' => 'Amina Kabasele',
        'professional_title' => 'Architecte Laravel',
        'public_learning_profile' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $trainer->assignRole(Role::findOrCreate('trainer', 'web'));

    $inactiveUser = User::factory()->create([
        'name' => 'Inactif Kabasele',
        'email_verified_at' => now(),
    ]);
    $inactiveUser->update(['is_active' => false]);

    User::factory()->unverified()->create([
        'name' => 'NonVerifie Kabasele',
    ]);

    $this->get(route('community.mentions.search', ['q' => 'Kabasele']))
        ->assertRedirect(route('login'));

    $this->actingAs($requester)
        ->getJson(route('community.mentions.search', ['q' => 'Kabasele']))
        ->assertOk()
        ->assertJsonCount(1, 'members')
        ->assertJsonPath('members.0.name', 'Amina Kabasele')
        ->assertJsonPath('members.0.is_trainer', true)
        ->assertJsonPath('members.0.profile_url', route('learners.show', $trainer));
});

it('supports emoji reactions, @mentions, member tagging, notifications, and auto-closing reply box', function (): void {
    Notification::fake();

    $author = User::factory()->create([
        'name' => 'Marc Kanza',
        'email_verified_at' => now(),
    ]);
    $mentionedUser = User::factory()->create([
        'name' => 'Amina Kabasele',
        'public_learning_profile' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $taggedPeer = User::factory()->create([
        'name' => 'David Ilunga',
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    Livewire::actingAs($author)
        ->test('pages::community')
        ->call('openComposer')
        ->set('postTitle', 'Retour déploiement 🚀')
        ->set('postBody', 'Merci @Amina Kabasele pour le coaching 💡!')
        ->call('addTaggedMember', (string) $taggedPeer->getKey())
        ->call('savePost')
        ->assertHasNoErrors();

    $post = CommunityPost::query()->where('title', 'Retour déploiement 🚀')->firstOrFail();

    expect($post->mentionedUsers()->pluck('users.id')->map(fn ($id): string => (string) $id)->all())
        ->toContain((string) $mentionedUser->getKey())
        ->toContain((string) $taggedPeer->getKey());

    Notification::assertSentTo($mentionedUser, CommunityMemberMentioned::class);
    Notification::assertSentTo($taggedPeer, CommunityMemberMentioned::class);

    Livewire::actingAs($mentionedUser)
        ->test('pages::community')
        ->call('toggleReaction', (string) $post->getKey(), '🚀')
        ->assertSee('🚀')
        ->assertSee('Amina Kabasele')
        ->assertSee(route('learners.show', $mentionedUser, absolute: false), false);

    expect(CommunityPostReaction::query()->where('community_post_id', $post->getKey())->where('user_id', $mentionedUser->getKey())->pluck('emoji')->all())
        ->toBe(['🚀']);

    Livewire::actingAs($mentionedUser)
        ->test('pages::community')
        ->call('toggleReaction', (string) $post->getKey(), '❤️');

    expect(CommunityPostReaction::query()->where('community_post_id', $post->getKey())->where('user_id', $mentionedUser->getKey())->pluck('emoji')->all())
        ->toBe(['❤️']);

    Livewire::actingAs($mentionedUser)
        ->test('pages::community')
        ->call('toggleReaction', (string) $post->getKey(), '❤️');

    expect(CommunityPostReaction::query()->where('community_post_id', $post->getKey())->count())->toBe(0);

    Notification::fake();

    Livewire::actingAs($mentionedUser)
        ->test('community.post-thread', ['postId' => (string) $post->getKey()])
        ->set('showReplyComposer', true)
        ->set('newReply', 'Avec plaisir @Marc Kanza 🎉')
        ->call('addReply')
        ->assertHasNoErrors()
        ->assertSet('showReplyComposer', false)
        ->assertSee('Avec plaisir');

    $reply = Comment::query()
        ->where('commentable_type', CommunityPost::class)
        ->where('commentable_id', $post->getKey())
        ->firstOrFail();

    expect(CommentMention::query()->where('comment_id', $reply->getKey())->where('user_id', $author->getKey())->exists())->toBeTrue();
    Notification::assertSentTo($author, CommunityMemberMentioned::class);
});
