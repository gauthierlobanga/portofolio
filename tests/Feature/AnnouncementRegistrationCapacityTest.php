<?php

use App\Livewire\Announcements\RegisterForAnnouncement;
use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Nnjeim\World\Models\Country;

it('keeps a pending payment reservation in the competition capacity until manually cleared', function (): void {
    $this->travelTo(now());
    Notification::fake();

    Country::query()->create([
        'iso2' => 'CD',
        'name' => 'Congo (The Democratic Republic of the)',
        'status' => 1,
        'phone_code' => '243',
        'iso3' => 'COD',
        'region' => 'Africa',
        'subregion' => 'Middle Africa',
    ]);

    $announcement = Announcement::factory()->create([
        'event_type' => 'competition',
        'competition_max_participants' => 1,
        'price' => 25,
    ]);

    $pendingRegistration = AnnouncementRegistration::factory()->create([
        'announcement_id' => $announcement->getKey(),
        'payment_status' => AnnouncementRegistration::PAYMENT_PENDING,
    ]);

    $user = User::factory()->create([
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
    $token = Str::random(64);

    DB::table('announcement_registration_links')->insert([
        'id' => (string) Str::uuid(),
        'announcement_id' => $announcement->getKey(),
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addMinutes(20),
        'used_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test(RegisterForAnnouncement::class, [
            'announcement' => $announcement,
            'token' => $token,
        ])
        ->set('termsAccepted', true)
        ->set('paymentReference', 'PAY-TEST-001')
        ->call('submit')
        ->assertHasErrors('registration');

    expect($announcement->registrations()->count())->toBe(1)
        ->and($announcement->registrations()->where('email', $user->email)->exists())->toBeFalse();

    $pendingRegistration->delete();

    Livewire::actingAs($user)
        ->test(RegisterForAnnouncement::class, [
            'announcement' => $announcement,
            'token' => $token,
        ])
        ->set('termsAccepted', true)
        ->set('paymentReference', 'PAY-TEST-001')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('announcements.registration.complete'));

    expect($announcement->registrations()->count())->toBe(1)
        ->and($announcement->registrations()->where('email', $user->email)->value('payment_status'))
        ->toBe(AnnouncementRegistration::PAYMENT_PENDING);
});
