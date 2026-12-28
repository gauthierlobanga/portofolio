<?php

namespace App\Actions\Assistant;

use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\Models\UserProjectSubmission;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class FindLearningPlatformContent
{
    private const STOP_WORDS = [
        'a', 'à', 'au', 'aux', 'avec', 'ce', 'ces', 'comment', 'dans', 'de', 'des', 'du',
        'elle', 'elles', 'en', 'est', 'et', 'faire', 'il', 'ils', 'je', 'la', 'le', 'les',
        'ma', 'mais', 'me', 'mes', 'mon', 'où', 'par', 'pas', 'pour', 'que', 'quel', 'quelle',
        'quels', 'quelles', 'qui', 'sur', 'un', 'une', 'vous', 'votre', 'vos', 'comment',
    ];

    /**
     * Search published course material and the authenticated user's own progress.
     * A trainer can only search formations they own; administrators can search all published formations.
     *
     * @return list<array{type: string, title: string, excerpt: string, url: string}>
     */
    public function execute(string $question, User $user): array
    {
        $terms = $this->terms($question);
        $isAdministrator = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $isTrainer = $user->hasAnyRole(['trainer', 'formateur']);
        $isLearningIntent = preg_match('/\b(reprendre|continuer|progression|avancer|terminer|où suis-je|où en suis-je|mon parcours)\b/ui', $question) === 1;

        $modules = FormationModule::query()
            ->where('is_active', true)
            ->whereHas('formation', fn (Builder $formations): Builder => $formations
                ->where('is_active', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now()))
            ->when($terms !== [] && ! $isLearningIntent, fn (Builder $query): Builder => $query->where(function (Builder $matches) use ($terms): void {
                foreach ($terms as $term) {
                    $matches->orWhere(function (Builder $match) use ($term): void {
                        $this->orWhereLikeAny($match, ['title', 'description'], $term);
                        $match
                            ->orWhereHas('chapters', fn (Builder $chapters): Builder => $this->orWhereLikeAny($chapters, ['title', 'description'], $term))
                            ->orWhereHas('chapters.lessons', fn (Builder $lessons): Builder => $this->orWhereLikeAny($lessons, ['title', 'summary', 'content'], $term))
                            ->orWhereHas('projects', fn (Builder $projects): Builder => $this->orWhereLikeAny($projects, ['title', 'description'], $term))
                            ->orWhereHas('assessments', fn (Builder $assessments): Builder => $this->orWhereLikeAny($assessments, ['title', 'description'], $term));
                    });
                }
            }))
            ->with(['formation', 'chapters.lessons', 'projects', 'assessments'])
            ->orderBy('sort_order')
            ->limit(80)
            ->get()
            ->filter(function (FormationModule $module) use ($user, $isAdministrator, $isTrainer): bool {
                $formation = $module->formation;

                if ($isAdministrator) {
                    return true;
                }

                if ($isTrainer && (string) $formation->user_id === (string) $user->getKey()) {
                    return true;
                }

                return $formation->canAccessModuleContent($module, $user)
                    && $module->prerequisitesSatisfiedFor((string) $user->getKey());
            })
            ->values();

        if ($modules->isEmpty()) {
            return [];
        }

        $moduleIds = $modules->modelKeys();
        $projectIds = $modules->flatMap(fn (FormationModule $module): array => $module->projects->modelKeys())->unique()->values()->all();
        $assessmentIds = $modules->flatMap(fn (FormationModule $module): array => $module->assessments->modelKeys())->unique()->values()->all();
        $progress = UserModuleProgress::query()
            ->where('user_id', $user->getKey())
            ->whereIn('formation_module_id', $moduleIds)
            ->get(['formation_module_id', 'status', 'last_accessed_at'])
            ->keyBy('formation_module_id');
        $attempts = UserAssessmentAttempt::query()
            ->where('user_id', $user->getKey())
            ->whereIn('assessment_id', $assessmentIds)
            ->latest('updated_at')
            ->get(['assessment_id', 'status'])
            ->unique('assessment_id')
            ->keyBy('assessment_id');
        $submissions = UserProjectSubmission::query()
            ->where('user_id', $user->getKey())
            ->whereIn('module_project_id', $projectIds)
            ->latest('updated_at')
            ->get(['module_project_id', 'status'])
            ->unique('module_project_id')
            ->keyBy('module_project_id');

        /** @var Collection<int, array{type: string, title: string, excerpt: string, url: string, score: int}> $documents */
        $documents = collect();

        foreach ($modules as $module) {
            $formation = $module->formation;
            $progressState = $progress->get($module->getKey())?->status;
            $moduleDetails = trim($module->localized('description'));

            if (! $isTrainer && $progressState !== null) {
                $moduleDetails = trim($moduleDetails.' État personnel : '.($progressState === 'completed' ? 'module terminé.' : 'module en cours.'));
            }

            $this->pushDocument(
                $documents,
                'Module',
                $module->localized('title'),
                $moduleDetails !== '' ? $moduleDetails : $formation->localized('title'),
                route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]),
                $question,
                $terms,
                $isLearningIntent && $progressState !== null ? 5 : 0,
            );

            foreach ($module->chapters as $chapter) {
                $this->pushDocument(
                    $documents,
                    'Chapitre',
                    $chapter->title,
                    trim((string) $chapter->description.' · '.$module->localized('title').' · '.$formation->localized('title')),
                    route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]),
                    $question,
                    $terms,
                    0,
                );

                foreach ($chapter->lessons->where('is_published', true) as $lesson) {
                    $this->pushDocument(
                        $documents,
                        'Leçon',
                        $lesson->title,
                        trim(strip_tags($lesson->summary.' '.$lesson->content)),
                        route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug]),
                        $question,
                        $terms,
                        0,
                    );
                }
            }

            foreach ($module->projects as $project) {
                $submissionStatus = $submissions->get($project->getKey())?->status;
                $statusText = $isTrainer
                    ? ''
                    : ($submissionStatus === null
                        ? 'État personnel : ce projet n’a pas encore été remis.'
                        : 'État personnel : projet '.match ($submissionStatus) {
                            UserProjectSubmission::STATUS_SUBMITTED => 'remis, en attente de correction.',
                            UserProjectSubmission::STATUS_GRADED => 'corrigé.',
                            UserProjectSubmission::STATUS_REJECTED => 'à reprendre.',
                            default => 'en cours de préparation.',
                        });

                $this->pushDocument(
                    $documents,
                    'Projet de module',
                    $project->localized('title'),
                    trim($project->localized('description').' '.$statusText),
                    route('formations.projects.show', ['formation' => $formation->slug, 'project' => $project->slug]),
                    $question,
                    $terms,
                    $isLearningIntent && $submissionStatus === null ? 4 : 0,
                );
            }

            foreach ($module->assessments->where('is_active', true) as $assessment) {
                $attemptStatus = $attempts->get($assessment->getKey())?->status;
                $statusText = $isTrainer || $attemptStatus === null
                    ? ''
                    : 'État personnel : évaluation '.match ($attemptStatus) {
                        'started' => 'démarrée, à terminer.',
                        'graded' => 'terminée.',
                        default => 'disponible.',
                    };

                $this->pushDocument(
                    $documents,
                    'Évaluation de module',
                    $assessment->localized('title'),
                    trim($assessment->localized('description').' '.$statusText),
                    route('assessments.take', $assessment),
                    $question,
                    $terms,
                    $isLearningIntent && $attemptStatus === 'started' ? 4 : 0,
                );
            }
        }

        $questions = FormationQuestion::query()
            ->whereIn('formation_module_id', $moduleIds)
            ->where('is_hidden', false)
            ->when($terms !== [], fn (Builder $query): Builder => $query->where(function (Builder $matches) use ($terms): void {
                foreach ($terms as $term) {
                    $matches->orWhere(function (Builder $match) use ($term): void {
                        $this->orWhereLikeAny($match, ['title', 'body', 'ai_answer'], $term);
                        $match->orWhereHas('replies', fn (Builder $replies): Builder => SearchTerm::orWhereLike($replies, 'body', $term));
                    });
                }
            }))
            ->with(['replies'])
            ->latest()
            ->limit(30)
            ->get();

        foreach ($questions as $questionEntry) {
            $questionText = collect([$questionEntry->body, $questionEntry->ai_answer, ...$questionEntry->replies->pluck('body')->all()])
                ->filter(fn (mixed $text): bool => is_string($text) && trim($text) !== '')
                ->implode(' ');

            $this->pushDocument(
                $documents,
                'Question-réponse',
                $questionEntry->title,
                $questionText,
                route('questions.index'),
                $question,
                $terms,
                0,
            );
        }

        return array_values($documents
            ->filter(fn (array $document): bool => $document['score'] > 0)
            ->sortByDesc('score')
            ->unique('url')
            ->take(7)
            ->map(fn (array $document): array => [
                'type' => $document['type'],
                'title' => $document['title'],
                'excerpt' => Str::limit(Str::squish($document['excerpt']), 320),
                'url' => $document['url'],
            ])
            ->values()
            ->all());
    }

    /**
     * @param  Collection<int, array{type: string, title: string, excerpt: string, url: string, score: int}>  $documents
     * @param  list<string>  $terms
     */
    private function pushDocument(
        Collection $documents,
        string $type,
        string $title,
        string $excerpt,
        string $url,
        string $question,
        array $terms,
        int $bonus,
    ): void {
        $haystack = mb_strtolower(Str::ascii($title.' '.$excerpt));
        $score = $bonus;

        foreach ($terms as $term) {
            if (str_contains($haystack, $term)) {
                $score += str_contains(mb_strtolower(Str::ascii($title)), $term) ? 3 : 1;
            }
        }

        if (str_contains($haystack, mb_strtolower(Str::ascii($question)))) {
            $score += 2;
        }

        if ($score > 0) {
            $documents->push([
                'type' => $type,
                'title' => Str::limit(strip_tags($title), 180),
                'excerpt' => strip_tags($excerpt),
                'url' => $url,
                'score' => $score,
            ]);
        }
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     * @return Builder<TModel>
     */
    private function orWhereLikeAny(Builder $query, array $columns, string $term): Builder
    {
        return $query->where(function (Builder $matches) use ($columns, $term): void {
            foreach ($columns as $column) {
                SearchTerm::orWhereLike($matches, $column, $term);
            }
        });
    }

    /** @return list<string> */
    private function terms(string $question): array
    {
        return array_values(collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(Str::ascii($question)), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $term): string => mb_substr(trim($term), 0, 40))
            ->filter(fn (string $term): bool => mb_strlen($term) >= 2 && ! in_array($term, self::STOP_WORDS, true))
            ->unique()
            ->take(8)
            ->values()
            ->all());
    }
}
