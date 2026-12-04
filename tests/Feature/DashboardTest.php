<?php

use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('authenticated users see the learning dashboard analytics and notifications', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withoutVite()
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Mon espace apprenant')
        ->assertSee('Activité d’apprentissage')
        ->assertSee('État des modules')
        ->assertSee('Notifications')
        ->assertSee(route('formations.suivi', absolute: false), false);
});

test('learner dashboard only lists the signed-in user’s accessible formations', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownFormation = Formation::factory()->create(['title' => 'Mon parcours Laravel']);
    $otherFormation = Formation::factory()->create(['title' => 'Parcours privé d’un autre apprenant']);

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $ownFormation->getKey(),
        'user_id' => $user->getKey(),
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $otherFormation->getKey(),
        'user_id' => $otherUser->getKey(),
    ]);

    $this->actingAs($user)
        ->withoutVite()
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($ownFormation->title)
        ->assertDontSee($otherFormation->title);
});
