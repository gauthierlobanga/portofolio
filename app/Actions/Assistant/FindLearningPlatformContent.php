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
            ->with(['formation', 'chapters.lessons', 'projects', 'assessments.formation', 'assessments.module.formation'])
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
            $hasLearningAccess = $formation->canAccessLearningContent($user);
            $hasModuleAccess = $hasLearningAccess
                && $formation->canAccessModuleContent($module, $user)
                && $module->prerequisitesSatisfiedFor((string) $user->getKey());
            $formationPublicUrl = route('formations.show', $formation->slug);
            $moduleLearningUrl = $hasModuleAccess
                ? route('formations.learn', ['formation' => $formation->slug, 'module' => $module->slug])
                : $formationPublicUrl;
            $enrollmentNotice = ! $hasLearningAccess
                ? ($isAdministrator || $isTrainer
                    ? ' Accès apprenant non inscrit (aperçu gestion/formateur) : ouvrir la fiche formation.'
                    : ' État personnel : inscription requise à cette formation pour accéder au contenu.')
                : (! $hasModuleAccess ? ' État personnel : prérequis du module non encore validés.' : '');

            $progressState = $progress->get($module->getKey())?->status;
            $moduleDetails = trim($module->localized('description'));

            if (! $isTrainer && $progressState !== null) {
                $moduleDetails = trim($moduleDetails.' État personnel : '.($progressState === 'completed' ? 'module terminé.' : 'module en cours.'));
            }

            $moduleDetails = trim($moduleDetails.$enrollmentNotice);

            $this->pushDocument(
                $documents,
                $hasModuleAccess ? 'Module' : 'Formation (inscription requise)',
                $module->localized('title'),
                $moduleDetails !== '' ? $moduleDetails : $formation->localized('title'),
                $moduleLearningUrl,
                $question,
                $terms,
                $isLearningIntent && $progressState !== null ? 5 : 0,
            );

            foreach ($module->chapters as $chapter) {
                $this->pushDocument(
                    $documents,
                    $hasModuleAccess ? 'Chapitre' : 'Formation (aperçu)',
                    $chapter->title,
                    trim((string) $chapter->description.' · '.$module->localized('title').' · '.$formation->localized('title').$enrollmentNotice),
                    $moduleLearningUrl,
                    $question,
                    $terms,
                    0,
                );

                foreach ($chapter->lessons->where('is_published', true) as $lesson) {
                    $this->pushDocument(
                        $documents,
                        $hasModuleAccess ? 'Leçon' : 'Formation (aperçu)',
                        $lesson->title,
                        trim(strip_tags($lesson->summary.' '.$lesson->content).$enrollmentNotice),
                        $moduleLearningUrl,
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

                $projectUrl = $hasModuleAccess
                    ? route('formations.projects.show', ['formation' => $formation->slug, 'project' => $project->slug])
                    : $formationPublicUrl;

                $this->pushDocument(
                    $documents,
                    $hasModuleAccess ? 'Projet de module' : 'Projet (inscription requise)',
                    $project->localized('title'),
                    trim($project->localized('description').' '.$statusText.$enrollmentNotice),
                    $projectUrl,
                    $question,
                    $terms,
                    $isLearningIntent && $hasModuleAccess && $submissionStatus === null ? 4 : 0,
                );
            }

            foreach ($module->assessments->where('is_active', true) as $assessment) {
                $attemptStatus = $attempts->get($assessment->getKey())?->status;
                $availability = $assessment->availabilityState();
                $canTakeAssessment = $hasModuleAccess
                    && $user->hasVerifiedEmail()
                    && $availability === 'available'
                    && (! $assessment->requiresRegisteredParticipants() || $assessment->hasActiveParticipant($user))
                    && $assessment->questions()->exists();

                if ($canTakeAssessment) {
                    $usedAttempts = UserAssessmentAttempt::query()
                        ->where('user_id', $user->getKey())
                        ->where('assessment_id', $assessment->getKey())
                        ->whereNull('competition_announcement_id')
                        ->count();
                    $maxAttempts = min(2, max(1, (int) $assessment->attempts_limit));

                    if ($usedAttempts >= $maxAttempts && $attemptStatus !== 'started') {
                        $canTakeAssessment = false;
                    }
                }

                $assessmentNote = match (true) {
                    ! $hasLearningAccess => $enrollmentNotice,
                    ! $hasModuleAccess => ' Prérequis du module à valider avant d’ouvrir l’évaluation.',
                    $availability === 'upcoming' => ' Évaluation pas encore ouverte.',
                    $availability === 'closed' => ' Évaluation clôturée.',
                    $availability === 'unscheduled' => ' Évaluation en attente de planification.',
                    $assessment->requiresRegisteredParticipants() && ! $assessment->hasActiveParticipant($user) => ' Réservée aux apprenants inscrits à la formation.',
                    ! $canTakeAssessment => ' Tentatives épuisées ou évaluation non disponible directement.',
                    default => '',
                };

                $statusText = $isTrainer || $attemptStatus === null
                    ? ''
                    : 'État personnel : évaluation '.match ($attemptStatus) {
                        'started' => 'démarrée, à terminer.',
                        'graded' => 'terminée.',
                        default => 'disponible.',
                    };

                $assessmentUrl = $canTakeAssessment
                    ? route('assessments.take', $assessment)
                    : $moduleLearningUrl;

                $this->pushDocument(
                    $documents,
                    $canTakeAssessment ? 'Évaluation de module' : 'Évaluation (fiche formation)',
                    $assessment->localized('title'),
                    trim($assessment->localized('description').' '.$statusText.$assessmentNote),
                    $assessmentUrl,
                    $question,
                    $terms,
                    $isLearningIntent && $canTakeAssessment && $attemptStatus === 'started' ? 4 : 0,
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
