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
