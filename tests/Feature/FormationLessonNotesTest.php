<?php

use App\Models\Formation;
use App\Models\FormationChapter;
use App\Models\FormationLesson;
use App\Models\FormationLessonBookmark;
use App\Models\FormationLessonProgress;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserModuleNote;
use Livewire\Livewire;

it('tracks lesson position, completion and bookmarks across chapters', function (): void {
    $formation = Formation::factory()->create(['price' => null]);
    $learner = User::factory()->create();
    $module = FormationModule::query()->create([
        'formation_id' => $formation->getKey(),
        'title' => 'Module avec chapitres',
        'sort_order' => 1,
        'is_active' => true,
    ]);
    FormationRegistration::factory()->approved()->create([
        'formation_id' => $formation->getKey(),
        'user_id' => $learner->getKey(),
        'payment_status' => FormationRegistration::PAYMENT_FREE,
    ]);
    $chapter = FormationChapter::query()->create([
        'formation_id' => $formation->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Premiers concepts',
        'sort_order' => 1,
        'is_published' => true,
    ]);
    $lesson = FormationLesson::query()->create([
        'formation_chapter_id' => $chapter->getKey(),
        'formation_module_id' => $module->getKey(),
        'title' => 'Comprendre les fondamentaux',
        'slug' => 'comprendre-les-fondamentaux',
        'summary' => 'Résumé de la leçon.',
        'duration_seconds' => 300,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    Livewire::actingAs($learner)
        ->test('pages::formations.learn', ['formation' => $formation])
        ->call('selectLesson', (string) $lesson->getKey())
        ->assertSet('activeLessonId', (string) $lesson->getKey())
        ->call('updateLessonPosition', 270, 300)
        ->call('toggleLessonBookmark', 270)
        ->assertSet('lessonPositionSeconds', 270);

    expect((float) FormationLessonProgress::query()
        ->where('user_id', $learner->getKey())
        ->where('formation_lesson_id', $lesson->getKey())
        ->value('completion_percent'))->toBe(90.0)
        ->and(FormationLessonBookmark::query()
            ->where('user_id', $learner->getKey())
            ->where('formation_lesson_id', $lesson->getKey())
            ->where('position_seconds', 270)
            ->exists())->toBeTrue();
});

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
