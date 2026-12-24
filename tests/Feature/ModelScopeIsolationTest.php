<?php

use App\Models\Newsletter;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Support\Carbon;

it('keeps scheduled posts within the filters already applied to the query', function () {
    $owner = User::factory()->create();
    $otherAuthor = User::factory()->create();
    $foreignScheduledPost = Post::factory()->draft()->create([
        'user_id' => $otherAuthor->getKey(),
        'scheduled_for' => now()->addDay(),
    ]);

    expect(Post::query()->where('user_id', $owner->getKey())->scheduled()->exists())->toBeFalse()
        ->and(Post::query()->where('user_id', $owner->getKey())->scheduled()->pluck('id'))
        ->not->toContain($foreignScheduledPost->getKey());
});

it('keeps newsletter inactive searches within the selected email filter', function () {
    $activeSubscriber = Newsletter::create([
        'email' => 'active-subscriber@example.com',
        'token_confirmation' => str()->random(60),
        'confirmed_at' => now(),
        'is_active' => true,
        'source' => 'formulaire',
    ]);
    Newsletter::create([
        'email' => 'pending-subscriber@example.com',
        'token_confirmation' => str()->random(60),
        'source' => 'formulaire',
    ]);

    expect(Newsletter::query()->whereKey($activeSubscriber->getKey())->inactifs()->exists())->toBeFalse();
});

it('keeps category search results within the selected category', function () {
    $selectedCategory = PostCategory::query()->create([
        'nom' => 'Selected category',
        'slug' => 'selected-category',
        'description' => 'No match here',
    ]);
    PostCategory::query()->create([
        'nom' => 'Other category',
        'slug' => 'other-category',
        'description' => 'needle in another category',
    ]);

    expect(PostCategory::query()->whereKey($selectedCategory->getKey())->recherche('needle')->exists())->toBeFalse();
});

it('tracks last login and preference values using the model column casts', function () {
    $user = User::factory()->create();
    $loginTime = now()->subMinutes(2);

    $user->updateLastLogin($loginTime);
    $user->setPreference('theme', 'dark');
    $freshUser = $user->fresh();

    expect($freshUser->last_login_at->timestamp)->toBe($loginTime->timestamp)
        ->and($freshUser->isOnline())->toBeTrue()
        ->and($freshUser->last_seen)->not->toBeNull()
        ->and($freshUser->preferences['theme'])->toBe('dark')
        ->and($freshUser->getPreference('theme'))->toBe('dark')
        ->and($freshUser->getPreferenceDisplay('theme'))->toBe('Dark');
});

it('does not let null login timestamps escape a constrained inactive user query', function () {
    $targetUser = User::factory()->create(['last_login_at' => now()]);
    User::factory()->create(['last_login_at' => null]);

    expect(User::query()->whereKey($targetUser->getKey())->inactiveSince(Carbon::now()->subDay())->exists())->toBeFalse();
});
