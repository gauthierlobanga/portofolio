<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Livewire\Livewire;

it('linkifies secure http and https URLs without rendering comment markup', function () {
    $comment = new Comment([
        'content' => 'Consultez https://example.test/guide et http://example.test. <img src=x onerror=alert(1)>',
    ]);

    expect($comment->content_html)
        ->toContain('href="https://example.test/guide"')
        ->toContain('href="http://example.test"')
        ->toContain('</a>.')
        ->not->toContain('<img');
});

it('renders approved replies without exposing replies awaiting moderation', function () {
    $post = Post::factory()->published()->create();
    $user = User::factory()->create();
    $comment = Comment::query()->create([
        'commentable_type' => $post->getMorphClass(),
        'commentable_id' => $post->getKey(),
        'user_id' => $user->getKey(),
        'content' => 'Commentaire approuvé',
        'status' => Comment::STATUS_APPROVED,
    ]);

    Comment::query()->create([
        'commentable_type' => $post->getMorphClass(),
        'commentable_id' => $post->getKey(),
        'user_id' => $user->getKey(),
        'parent_id' => $comment->getKey(),
        'content' => 'Réponse approuvée',
        'status' => Comment::STATUS_APPROVED,
    ]);
    Comment::query()->create([
        'commentable_type' => $post->getMorphClass(),
        'commentable_id' => $post->getKey(),
        'user_id' => $user->getKey(),
        'parent_id' => $comment->getKey(),
        'content' => 'Réponse en attente',
        'status' => Comment::STATUS_PENDING,
    ]);

    Livewire::test('comments.comment-item', [
        'comment' => $comment,
        'commentableType' => $post->getMorphClass(),
        'commentableId' => $post->getKey(),
    ])
        ->assertSee('Réponse approuvée')
        ->assertDontSee('Réponse en attente');
});
