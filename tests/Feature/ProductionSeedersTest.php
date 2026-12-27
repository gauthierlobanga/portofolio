<?php

use App\Models\Assessment;
use App\Models\Formation;
use App\Models\FormationChapter;
use App\Models\FormationLesson;
use App\Models\FormationModule;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\BlogCategorySeeder;
use Database\Seeders\FormationAdmissionTestSeeder;
use Database\Seeders\FormationAssessmentSeeder;
use Database\Seeders\FormationCategorySeeder;
use Database\Seeders\FormationCurriculumContentSeeder;
use Database\Seeders\FormationModuleSeeder;
use Database\Seeders\FormationSeeder;
use Database\Seeders\Mysql8CompleteFormationSeeder;
use Database\Seeders\PostSeeder;
use Database\Seeders\SpecializedFormationsSeeder;

it('seeds free and paid modules plus real admission tests idempotently', function (): void {
    User::factory()->create(['email' => 'gauthierlobanga914@gmail.com']);

    $this->seed([
        FormationCategorySeeder::class,
        FormationSeeder::class,
        FormationModuleSeeder::class,
        Mysql8CompleteFormationSeeder::class,
        FormationAssessmentSeeder::class,
        FormationAdmissionTestSeeder::class,
    ]);

    $laravel = Formation::query()
        ->with('modules')
        ->where('slug', 'laravel-applications-metier')
        ->firstOrFail();

    expect($laravel->modules->where('is_paid', false))->toHaveCount(2)
        ->and($laravel->modules->where('is_paid', true))->toHaveCount(3)
        ->and($laravel->modules->where('is_paid', true)->every(fn (FormationModule $module): bool => (float) $module->price > 0))->toBeTrue()
        ->and($laravel->modules->where('is_paid', false)->every(fn (FormationModule $module): bool => $module->price === null))->toBeTrue();

    $selectiveSlugs = [
        'laravel-applications-metier',
        'filament-backoffice-metier',
        'api-rest-laravel-securisee',
        'tests-pest-ci-cd-laravel',
        'cybersecurite-applications-web',
    ];

    foreach ($selectiveSlugs as $slug) {
        $formation = Formation::query()->where('slug', $slug)->firstOrFail();
        $admission = Assessment::query()->findOrFail($formation->admission_assessment_id);

        expect($formation->requires_admission_test)->toBeTrue()
            ->and($admission->type)->toBe('admission')
            ->and($admission->formation_id)->toBe($formation->getKey())
            ->and($admission->formation_module_id)->toBeNull()
            ->and($admission->is_active)->toBeTrue()
            ->and($admission->questions()->count())->toBe(10);
    }

    $beginner = Formation::query()->where('slug', 'developpement-web-fondations')->firstOrFail();
    expect($beginner->requires_admission_test)->toBeFalse()
        ->and($beginner->admission_assessment_id)->toBeNull();

    $this->seed([
        FormationModuleSeeder::class,
        FormationAdmissionTestSeeder::class,
    ]);

    expect(Assessment::query()->where('type', 'admission')->count())->toBe(5);
});

it('seeds real featured blog posts with zero fake metrics idempotently', function (): void {
    User::factory()->create(['email' => 'gauthierlobanga914@gmail.com']);

    $this->seed([
        BlogCategorySeeder::class,
        PostSeeder::class,
    ]);

    $posts = Post::query()->with(['categories', 'tags'])->get();

    expect($posts)->toHaveCount(10)
        ->and($posts->where('status', Post::STATUS_PUBLISHED))->toHaveCount(10)
        ->and($posts->where('workflow_status', Post::WORKFLOW_APPROVED))->toHaveCount(10)
        ->and($posts->where('is_pinned', true))->toHaveCount(4)
        ->and($posts->every(fn (Post $post): bool => $post->views_count === 0
            && $post->likes_count === 0
            && $post->comments_count === 0
            && $post->published_at !== null
            && $post->categories->isNotEmpty()
            && $post->tags->isNotEmpty()))->toBeTrue();

    $this->seed(PostSeeder::class);

    expect(Post::query()->count())->toBe(10);
});

it('enriches courses with detailed HTML curriculum, chapters, and lessons idempotently', function (): void {
    User::factory()->create(['email' => 'gauthierlobanga914@gmail.com']);

    $this->seed([
        FormationCategorySeeder::class,
        FormationSeeder::class,
        FormationModuleSeeder::class,
        FormationCurriculumContentSeeder::class,
    ]);

    $cicd = Formation::query()
        ->with(['modules', 'chapters.lessons'])
        ->where('slug', 'tests-pest-ci-cd-laravel')
        ->firstOrFail();

    $pipelineModule = $cicd->modules->firstWhere('slug', 'tests-pest-ci-cd-laravel-pipeline-qualite');

    expect($cicd->chapters)->toHaveCount(5)
        ->and($pipelineModule)->not->toBeNull()
        ->and($pipelineModule->description)->toContain('.github/workflows/ci.yml')
        ->and($cicd->chapters->first()->lessons->first()->is_preview)->toBeTrue()
        ->and($cicd->chapters->sum(fn (FormationChapter $chapter): int => $chapter->lessons->count()))->toBe(12);

    $word = Formation::query()
        ->with(['modules', 'chapters.lessons'])
        ->where('slug', 'word-documents-professionnels')
        ->firstOrFail();

    $firstWordDescription = $word->modules->first()->description;

    $chapterCount = FormationChapter::query()->count();
    $lessonCount = FormationLesson::query()->count();

    $this->seed(FormationCurriculumContentSeeder::class);

    expect(FormationChapter::query()->count())->toBe($chapterCount)
        ->and(FormationLesson::query()->count())->toBe($lessonCount)
        ->and($word->modules()->orderBy('sort_order')->first()->description)->toBe($firstWordDescription)
        ->and($word->modules()->orderBy('sort_order')->first()->description)->not->toContain('&lt;h2&gt;Présentation du module&lt;/h2&gt;');
});

it('seeds specialized modern formations (Protégé/OWL, Linux, DAX, SPARQL) with quizzes, exams, and admission tests idempotently', function (): void {
    User::factory()->create(['email' => 'gauthierlobanga914@gmail.com']);

    $this->seed([
        FormationCategorySeeder::class,
        FormationSeeder::class,
        FormationModuleSeeder::class,
        FormationCurriculumContentSeeder::class,
        SpecializedFormationsSeeder::class,
    ]);

    $specialized = [
        'ontologie-protege-owl' => false,
        'linux-administration-moderne' => false,
        'dax-power-bi-avance' => true,
        'sparql-web-semantique' => true,
    ];

    foreach ($specialized as $slug => $expectsAdmission) {
        $formation = Formation::query()
            ->with(['modules', 'chapters.lessons', 'assessments'])
            ->where('slug', $slug)
            ->firstOrFail();

        expect($formation->modules)->toHaveCount(4)
            ->and($formation->modules->where('is_paid', false))->toHaveCount(2)
            ->and($formation->modules->where('is_paid', true))->toHaveCount(2)
            ->and($formation->chapters)->toHaveCount(4)
            ->and($formation->assessments->where('type', 'quiz'))->toHaveCount(4)
            ->and($formation->assessments->where('type', 'exam'))->toHaveCount(1)
            ->and($formation->assessments->firstWhere('type', 'exam')->questions()->count())->toBe(20)
            ->and($formation->requires_admission_test)->toBe($expectsAdmission);

        if ($expectsAdmission) {
            $admission = Assessment::query()->findOrFail($formation->admission_assessment_id);
            expect($admission->type)->toBe('admission')
                ->and($admission->questions()->count())->toBe(10);
        }
    }

    // Verify deepened existing formations
    $algo = Formation::query()->with('modules')->where('slug', 'algorithmique-structures-donnees')->firstOrFail();
    $uml = Formation::query()->with('modules')->where('slug', 'uml-modelisation-systemes')->firstOrFail();
    $data = Formation::query()->with('modules')->where('slug', 'analyse-donnees-pratique')->firstOrFail();

    expect($algo->modules->first()->description)->toContain('Big-O')
        ->and($uml->modules->first()->description)->toContain('UML 2.5.1')
        ->and($data->modules->first()->description)->toContain('CRISP-DM');

    $this->seed(SpecializedFormationsSeeder::class);

    expect(Formation::query()->whereIn('slug', array_keys($specialized))->count())->toBe(4);
});
