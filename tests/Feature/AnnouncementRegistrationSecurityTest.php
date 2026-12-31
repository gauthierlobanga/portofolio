<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

it('requires an authenticated verified account before reserving an event', function (): void {
    $announcement = Announcement::factory()->create();
    $token = Str::random(64);
    $signedUrl = URL::temporarySignedRoute(
        'announcements.register',
        now()->addMinutes(20),
        ['announcement' => $announcement, 'token' => $token],
    );

    $this->get(route('announcements.registration.start', $announcement))
        ->assertRedirect(route('login'));

    $this->get($signedUrl)
        ->assertRedirect(route('login'));
});

it('returns an existing reservation instead of creating another one', function (): void {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
    $announcement = Announcement::factory()->create();

    AnnouncementRegistration::factory()->create([
        'announcement_id' => $announcement->getKey(),
        'user_id' => $user->getKey(),
        'email' => $user->email,
    ]);

    $this->actingAs($user)
        ->get(route('announcements.registration.start', $announcement))
        ->assertRedirect(route('announcements.registration.complete'));

    expect($announcement->registrations()->count())->toBe(1);
});

it('only returns HTTPS destinations for announcement event access', function (): void {
    $announcement = Announcement::factory()->create([
        'action_url' => 'http://example.test/event',
        'event_location' => 'https://meet.example.test/event',
    ]);

    expect($announcement->eventAccessTargetUrl())->toBe('https://meet.example.test/event');

    $announcement->forceFill([
        'event_location' => 'http://meet.example.test/event',
    ])->save();

    expect($announcement->fresh()->eventAccessTargetUrl())->toBeNull();
});

it('renders the active announcement banner before Alpine initializes', function (): void {
    $announcement = Announcement::factory()->create([
        'event_starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'title' => 'Concours de développement',
    ]);

    $response = $this->get(route('home'))->assertOk();
    $dismissKey = 'gaudev-announcement-toast-v2-'.$announcement->getKey();
    $matches = [];
    $matchCount = preg_match(
        '/<section\b(?=[^>]*data-banner-key="'.preg_quote($dismissKey, '/').'")[^>]*>/',
        $response->getContent(),
        $matches,
    );
    $miniMatchCount = preg_match(
        '/<div\b(?=[^>]*class="gd-mini")(?=[^>]*x-cloak)[^>]*>/',
        $response->getContent(),
        $miniMatches,
    );
    $bootstrapMatchCount = preg_match(
        '/<script>\s*\(\(\) => \{\s*let expanded\b.*?\}\)\(\);\s*<\/script>/s',
        $response->getContent(),
    );

    expect($matchCount)->toBe(1)
        ->and($matches[0])->not->toContain('x-cloak')
        ->and($miniMatchCount)->toBe(1)
        ->and($miniMatches[0])->toContain('x-cloak')
        ->and($bootstrapMatchCount)->toBe(1)
        ->and($response->getContent())->toContain('Concours de développement');
});
