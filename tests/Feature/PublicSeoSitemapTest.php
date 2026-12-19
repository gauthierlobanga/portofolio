<?php

use App\Models\Announcement;
use App\Models\User;

it('includes public pages and excludes search and private routes from the sitemap', function () {
    $response = $this->get(route('sitemap'));

    $response->assertOk()
        ->assertSee(route('faq'), false)
        ->assertSee(route('community'), false)
        ->assertSee(route('concours.index'), false)
        ->assertSee(route('concours.leaderboard'), false)
        ->assertSee(route('premium.index'), false)
        ->assertSee(route('help.center'), false)
        ->assertSee(route('work-with-us'), false)
        ->assertSee(route('legal'), false)
        ->assertSee(route('privacy'), false)
        ->assertSee(route('terms'), false)
        ->assertSee(route('cookies'), false)
        ->assertDontSee(route('search'), false)
        ->assertDontSee(route('assistant'), false)
        ->assertDontSee(route('dashboard'), false);
});

it('publishes an absolute sitemap URL from robots.txt', function () {
    $this->get(route('robots'))
        ->assertOk()
        ->assertHeader('content-type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap: '.route('sitemap'), false);
});

it('lists only public active competitions and opt-in learner profiles', function () {
    $publicCompetition = Announcement::factory()->create([
        'event_type' => 'competition',
        'target_audience' => 'all',
        'is_active' => true,
        'starts_at' => now()->subHour(),
    ]);

    $memberOnlyCompetition = Announcement::factory()->create([
        'event_type' => 'competition',
        'target_audience' => 'registered',
        'is_active' => true,
        'starts_at' => now()->subHour(),
    ]);

    $inactiveCompetition = Announcement::factory()->create([
        'event_type' => 'competition',
        'target_audience' => 'all',
        'is_active' => false,
        'starts_at' => now()->subHour(),
    ]);

    $upcomingCompetition = Announcement::factory()->create([
        'event_type' => 'competition',
        'target_audience' => 'all',
        'is_active' => true,
        'starts_at' => now()->addDay(),
    ]);

    $publicLearner = User::factory()->create([
        'public_learning_profile' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $privateLearner = User::factory()->create([
        'public_learning_profile' => false,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $response = $this->get(route('sitemap'));

    $response->assertOk()
        ->assertSee(route('concours.show', $publicCompetition), false)
        ->assertDontSee(route('concours.show', $memberOnlyCompetition), false)
        ->assertDontSee(route('concours.show', $inactiveCompetition), false)
        ->assertDontSee(route('concours.show', $upcomingCompetition), false)
        ->assertSee(route('learners.show', $publicLearner), false)
        ->assertDontSee(route('learners.show', $privateLearner), false);
});

it('marks search pages as noindex while leaving public community pages indexable', function () {
    $this->get(route('search'))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    $this->get(route('community'))
        ->assertOk()
        ->assertSee('index, follow, max-image-preview:large', false);

    $this->get(route('support'))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('contact').'">', false);
});
