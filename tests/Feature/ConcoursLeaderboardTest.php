<?php

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\CompetitionSeason;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('aggregates public season scores, enforces consent, and supports filters and personal summary', function (): void {
    $season = CompetitionSeason::query()->create([
        'title' => 'Saison Printemps 2027',
        'slug' => 'saison-printemps-2027-'.Str::random(5),
        'description' => 'Ligue algorithmique et Laravel.',
        'starts_at' => now()->subDays(15),
        'ends_at' => now()->addDays(15),
        'status' => 'completed',
    ]);

    $challengeOne = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'competition_format' => 'code_challenge',
        'competition_season_id' => $season->getKey(),
        'competition_show_leaderboard' => true,
        'title' => 'Défi SQL Rapide',
        'message' => 'Optimisez vos requêtes.',
        'is_active' => true,
        'competition_results_published_at' => now()->subDays(2),
    ]);

    $challengeTwo = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'competition_format' => 'hackathon',
        'competition_season_id' => $season->getKey(),
        'competition_show_leaderboard' => true,
        'title' => 'Hackathon API',
        'message' => 'Construisez une API REST.',
        'is_active' => true,
        'competition_results_published_at' => now()->subDay(),
    ]);

    $hiddenChallenge = Announcement::query()->create([
        'target_audience' => 'all',
        'type' => 'info',
        'event_type' => 'competition',
        'competition_format' => 'project',
        'competition_season_id' => $season->getKey(),
        'title' => 'Défi confidentiel',
        'message' => 'Résultats privés.',
        'is_active' => true,
        'competition_results_published_at' => now(),
        'competition_show_leaderboard' => false,
    ]);

    $leader = User::factory()->create();
    $runnerUp = User::factory()->create();
    $privateUser = User::factory()->create();
    $hiddenBoardUser = User::factory()->create();

    foreach ([$challengeOne, $challengeTwo] as $idx => $challenge) {
        AnnouncementRegistration::factory()->paid()->create([
            'announcement_id' => $challenge->getKey(),
            'user_id' => $leader->getKey(),
            'full_name' => $leader->name,
            'email' => $leader->email,
            'competition_pseudonym' => 'AdaLovelace',
            'competition_score' => $idx === 0 ? 95 : 90,
            'competition_rank' => 1,
            'competition_public_consent' => true,
            'competition_submission_submitted_at' => now()->subDays(2),
        ]);
    }

    AnnouncementRegistration::factory()->paid()->create([
        'announcement_id' => $challengeOne->getKey(),
        'user_id' => $runnerUp->getKey(),
        'full_name' => $runnerUp->name,
        'email' => $runnerUp->email,
        'competition_pseudonym' => 'LinusTorvalds',
        'competition_score' => 88,
        'competition_rank' => 2,
        'competition_public_consent' => true,
        'competition_submission_submitted_at' => now()->subDays(2),
    ]);

    AnnouncementRegistration::factory()->paid()->create([
        'announcement_id' => $challengeTwo->getKey(),
        'user_id' => $privateUser->getKey(),
        'full_name' => $privateUser->name,
        'email' => $privateUser->email,
        'competition_pseudonym' => 'SecretGhost',
        'competition_score' => 99,
        'competition_rank' => 1,
        'competition_public_consent' => false,
        'competition_submission_submitted_at' => now()->subDay(),
    ]);

    AnnouncementRegistration::factory()->paid()->create([
        'announcement_id' => $hiddenChallenge->getKey(),
        'user_id' => $hiddenBoardUser->getKey(),
        'full_name' => $hiddenBoardUser->name,
        'email' => $hiddenBoardUser->email,
        'competition_pseudonym' => 'HiddenBoardUser',
        'competition_score' => 100,
        'competition_rank' => 1,
        'competition_public_consent' => true,
        'competition_submission_submitted_at' => now(),
    ]);

    // Public view shows consented participants ranked accurately and excludes privateUser
    get(route('concours.leaderboard', ['season' => $season->getKey()]))
        ->assertOk()
        ->assertSee('Saison Printemps 2027')
        ->assertSeeInOrder(['AdaLovelace', '185', 'LinusTorvalds', '88'])
        ->assertDontSee('SecretGhost')
        ->assertDontSee('HiddenBoardUser')
        ->assertDontSee('Défi confidentiel')
        ->assertSee('Défi SQL Rapide')
        ->assertSee('Hackathon API');

    get(route('concours.results', $hiddenChallenge))
        ->assertOk()
        ->assertDontSee('HiddenBoardUser');

    // Search & format filter & reset
    Livewire::test('pages::concours.leaderboard', ['seasonId' => $season->getKey()])
        ->set('search', 'Linus')
        ->assertSee('LinusTorvalds')
        ->assertDontSee('AdaLovelace')
        ->call('resetFilters')
        ->assertSee('AdaLovelace')
        ->set('format', 'hackathon')
        ->assertSee('AdaLovelace')
        ->assertSee('90')
        ->assertDontSee('LinusTorvalds');

    // Authenticated private user sees ONLY their own private season summary notice
    actingAs($privateUser);
    get(route('concours.leaderboard', ['season' => $season->getKey()]))
        ->assertOk()
        ->assertSee('SecretGhost')
        ->assertSee('Visible uniquement par vous');
});
