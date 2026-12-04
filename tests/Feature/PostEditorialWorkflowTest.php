<?php

use App\Models\Post;
use App\Models\PostRevision;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

it('preserves a public article version and moves content edits into review', function (): void {
    $post = Post::factory()->published()->create([
        'title' => 'Version publique',
        'content' => 'Contenu validé auparavant.',
    ]);

    $post->update([
        'title' => 'Nouvelle version',
        'content' => 'Contenu proposé pour validation.',
    ]);
    $post->refresh();

    $revision = PostRevision::query()->where('post_id', $post->getKey())->firstOrFail();

    expect($post->status)->toBe(Post::STATUS_DRAFT)
        ->and($post->workflow_status)->toBe(Post::WORKFLOW_IN_REVIEW)
        ->and($post->published_at)->toBeNull()
        ->and($revision->title)->toBe('Version publique')
        ->and($revision->status)->toBe(Post::STATUS_PUBLISHED)
        ->and(Post::published()->whereKey($post->getKey())->exists())->toBeFalse();
});

it('requires editorial approval before publishing or scheduling an article', function (): void {
    $post = Post::factory()->draft()->create();
    $post->status = Post::STATUS_PUBLISHED;

    expect(fn () => $post->save())->toThrow(ValidationException::class);
});

it('protects editorial approval state from mass assignment', function (): void {
    $post = Post::factory()->draft()->create();

    expect(fn () => $post->update(['workflow_status' => Post::WORKFLOW_APPROVED]))
        ->toThrow(MassAssignmentException::class);

    expect($post->refresh()->workflow_status)->toBe(Post::WORKFLOW_DRAFT);
});

it('supports review, requested changes, approval, and publication transitions', function (): void {
    $post = Post::factory()->draft()->create();

    $post->submitForReview();
    expect($post->workflow_status)->toBe(Post::WORKFLOW_IN_REVIEW)
        ->and($post->review_requested_at)->not->toBeNull();

    $post->requestChanges('Ajoutez une source au deuxième paragraphe.');
    expect($post->workflow_status)->toBe(Post::WORKFLOW_CHANGES_REQUESTED)
        ->and($post->review_notes)->toBe('Ajoutez une source au deuxième paragraphe.');

    $post->submitForReview();
    $post->approveReview();
    $post->publish();

    expect($post->workflow_status)->toBe(Post::WORKFLOW_APPROVED)
        ->and($post->status)->toBe(Post::STATUS_PUBLISHED)
        ->and($post->published_at)->not->toBeNull();
});

it('serves temporary signed previews without exposing drafts to public routes', function (): void {
    $post = Post::factory()->draft()->create([
        'title' => 'Aperçu confidentiel',
    ]);
    $signedUrl = URL::temporarySignedRoute('posts.preview', now()->addMinutes(5), ['post' => $post->slug]);

    $this->get($signedUrl)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertSee('Aperçu éditorial privé')
        ->assertSee('Aperçu confidentiel');

    $this->get(route('posts.preview', $post->slug))->assertForbidden();
    $this->get(route('posts.show', $post->slug))->assertNotFound();
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
