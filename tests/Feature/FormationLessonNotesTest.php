<?php

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserModuleNote;
use Livewire\Livewire;

it('saves a personal note for each module and restores it when returning', function (): void {
    $formation = Formation::factory()->create(['price' => null]);
    $learner = User::factory()->create();
    $firstModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Première leçon',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $secondModule = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Deuxième leçon',
        'sort_order' => 2,
        'is_active' => true,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);

    $this->actingAs($learner);

    $learningPage = Livewire::test('pages::formations.learn', ['formation' => $formation])
        ->assertSee('Aperçu')
        ->assertSee('Notes')
        ->assertSee('Ressources')
        ->assertSee('Discussion')
        ->set('lessonNote', 'Revoir les routes nommées')
        ->call('saveLessonNote')
        ->assertSet('lessonNoteSaved', true);

    $this->assertDatabaseHas('user_module_notes', [
        'user_id' => $learner->getKey(),
        'formation_module_id' => $firstModule->getKey(),
        'content' => 'Revoir les routes nommées',
    ]);

    $learningPage
        ->call('selectModule', $secondModule->getKey())
        ->assertSet('lessonNote', '')
        ->set('lessonNote', 'Construire le contrôleur')
        ->call('saveLessonNote')
        ->call('selectModule', $firstModule->getKey())
        ->assertSet('lessonNote', 'Revoir les routes nommées');

    expect(UserModuleNote::query()->where('user_id', $learner->getKey())->count())->toBe(2);
});

it('keeps lesson notes private and rejects notes over the allowed length', function (): void {
    $formation = Formation::factory()->create(['price' => null]);
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Leçon privée',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    $learner = User::factory()->create();
    $otherLearner = User::factory()->create();

    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $otherLearner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    UserModuleNote::query()->create([
        'user_id' => $learner->getKey(),
        'formation_module_id' => $module->getKey(),
        'content' => 'Note personnelle confidentielle',
    ]);

    Livewire::actingAs($otherLearner)
        ->test('pages::formations.learn', ['formation' => $formation])
        ->assertSet('lessonNote', '')
        ->set('lessonNote', str_repeat('x', 10001))
        ->call('saveLessonNote')
        ->assertHasErrors('lessonNote');

    $this->assertDatabaseHas('user_module_notes', [
        'user_id' => $learner->getKey(),
        'formation_module_id' => $module->getKey(),
        'content' => 'Note personnelle confidentielle',
    ]);
});
