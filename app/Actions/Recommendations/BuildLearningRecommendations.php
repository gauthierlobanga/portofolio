<?php

namespace App\Actions\Recommendations;

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use App\ValueObjects\UserPreferences;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BuildLearningRecommendations
{
    /** @var array<string, list<string>> */
    private const CAREER_GOAL_SKILL_NAMES = [
        'full_stack' => ['Laravel', 'PHP', 'React', 'JavaScript', 'MySQL', 'REST API', 'Tailwind CSS'],
        'backend' => ['PHP', 'Laravel', 'API REST', 'MySQL', 'PostgreSQL', 'SQL', 'Redis', 'Laravel Sanctum', 'OpenAPI'],
        'frontend' => ['JavaScript', 'React', 'Vue.js', 'TypeScript', 'Tailwind CSS', 'Accessibilité web', 'Alpine.js', 'Inertia.js'],
        'freelance' => ['WordPress', 'Git', 'Laravel', 'PHP', 'JavaScript', 'Excel'],
        'devops' => ['Docker', 'GitHub Actions', 'Git', 'Redis', 'Pest', 'PHPUnit', 'SQL'],
    ];

    /**
     * @return array{
     *     formations: list<array{title: string, url: string, reason: string}>,
     *     projects: list<array{title: string, url: string, reason: string}>,
     *     articles: list<array{title: string, url: string, reason: string}>,
     *     services: list<array{title: string, url: string, reason: string}>
     * }
     */
    public function execute(User $user): array
    {
        $activeFormationIds = $user->formationRegistrations()
            ->withActiveAccess()
            ->pluck('formation_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()
            ->values();

        $excludedFormationIds = $user->formationRegistrations()
            ->whereIn('status', [FormationRegistration::STATUS_PENDING, FormationRegistration::STATUS_APPROVED, FormationRegistration::STATUS_WAITLISTED])
            ->accessNotExpired()
            ->pluck('formation_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()
            ->values();

        $skillWeights = $this->buildSkillWeights($user, $activeFormationIds);
        $interestSkills = $skillWeights === []
            ? collect()
            : Skill::query()->whereKey(array_keys($skillWeights))->get(['id', 'name']);

        $formations = Formation::published()
            ->whereNotIn('id', $excludedFormationIds)
            ->whereHas('modules', fn (Builder $modules): Builder => $modules->where('is_active', true))
            ->with(['modules' => fn ($modules) => $modules->where('is_active', true)->with('skills:id,name')])
            ->orderByDesc('views_count')
            ->latest('published_at')
            ->limit(40)
            ->get(['id', 'title', 'slug', 'views_count']);

        $projects = Project::active()
            ->whereDoesntHave('stars', fn (Builder $users): Builder => $users->whereKey($user->getKey()))
            ->with('skills:id,name')
            ->latest()
            ->limit(40)
            ->get(['id', 'title', 'slug']);

        $articles = Post::published()
            ->whereDoesntHave('bookmarkedBy', fn (Builder $users): Builder => $users->whereKey($user->getKey()))
            ->latest('published_at')
            ->limit(40)
            ->get(['id', 'title', 'slug', 'excerpt', 'content', 'meta_keywords', 'views_count']);

        $services = Service::query()
            ->active()
            ->ordered()
            ->limit(40)
            ->get(['id', 'title', 'slug', 'expertises', 'excerpt', 'content']);

        return [
            'formations' => $this->rankSkillContent(
                $formations,
                $skillWeights,
                fn (Formation $formation): Collection => $formation->modules->flatMap(fn (FormationModule $module): Collection => $module->skills)->unique('id')->values(),
                fn (Formation $formation): string => route('formations.show', $formation->slug),
                $interestSkills,
            ),
            'projects' => $this->rankSkillContent(
                $projects,
                $skillWeights,
                fn (Project $project): Collection => $project->skills,
                fn (Project $project): string => route('projects.show', $project),
                $interestSkills,
            ),
            'articles' => $this->rankArticles($articles, $interestSkills, $skillWeights),
            'services' => $this->rankServices($services, $interestSkills, $skillWeights),
        ];
    }

    /**
     * @param  Collection<int, string>  $activeFormationIds
     * @return array<string, int>
     */
    private function buildSkillWeights(User $user, Collection $activeFormationIds): array
    {
        $weights = [];
        $viewedSkillIds = $user->getPreference('learning_interest_skill_ids', []);
        $viewedSkillIds = is_array($viewedSkillIds) ? $viewedSkillIds : [];

        foreach (array_slice($viewedSkillIds, 0, 20) as $position => $skillId) {
            if (is_int($skillId) || (is_string($skillId) && ctype_digit($skillId))) {
                $this->addSkillWeight($weights, (string) $skillId, max(2, 7 - $position));
            }
        }

        $careerGoal = $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL);
        $careerGoalSkillNames = is_string($careerGoal)
            ? self::CAREER_GOAL_SKILL_NAMES[$careerGoal] ?? []
            : [];

        if ($careerGoalSkillNames !== []) {
            $careerGoalSkills = Skill::query()
                ->whereIn('name', $careerGoalSkillNames)
                ->get(['id']);

            foreach ($careerGoalSkills as $skill) {
                $this->addSkillWeight($weights, (string) $skill->getKey(), 4);
            }
        }

        $careerGoalContext = Str::ascii(Str::lower((string) $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL_CONTEXT, '')));
        $contextTerms = collect(preg_split('/[^a-z0-9+#.]+/i', $careerGoalContext) ?: [])
            ->filter(fn (string $term): bool => mb_strlen($term) >= 4)
            ->unique()
            ->take(8);

        if ($contextTerms->isNotEmpty()) {
            $contextSkills = Skill::query()
                ->where(function (Builder $query) use ($contextTerms): void {
                    foreach ($contextTerms as $term) {
                        $query->orWhere('name', 'like', '%'.$term.'%');
                    }
                })
                ->get(['id']);

            foreach ($contextSkills as $skill) {
                $this->addSkillWeight($weights, (string) $skill->getKey(), 5);
            }
        }

        if ($activeFormationIds->isNotEmpty()) {
            $progressItems = UserModuleProgress::query()
                ->where('user_id', $user->getKey())
                ->whereHas('module', fn (Builder $modules): Builder => $modules->whereIn('formation_id', $activeFormationIds)->where('is_active', true))
                ->with('module.skills:id,name')
                ->get();

            foreach ($progressItems as $progress) {
                $weight = match ($progress->status) {
                    'in_progress' => 4,
                    'completed' => 2,
                    default => 1,
                };

                foreach ($progress->module?->skills ?? collect() as $skill) {
                    $this->addSkillWeight($weights, (string) $skill->getKey(), $weight);
                }
            }

            $attempts = UserAssessmentAttempt::query()
                ->where('user_id', $user->getKey())
                ->where('status', 'graded')
                ->whereHas('assessment.module', fn (Builder $modules): Builder => $modules->whereIn('formation_id', $activeFormationIds))
                ->with('assessment.module.skills:id,name')
                ->latest()
                ->limit(20)
                ->get(['id', 'assessment_id', 'score']);

            foreach ($attempts as $attempt) {
                $score = (float) $attempt->score;
                $weight = $score < 70 ? 5 : ($score < 85 ? 3 : 1);

                foreach ($attempt->assessment?->module?->skills ?? collect() as $skill) {
                    $this->addSkillWeight($weights, (string) $skill->getKey(), $weight);
                }
            }
        }

        $starredProjects = $user->starredProjects()->with('skills:id,name')->get();

        foreach ($starredProjects->flatMap(fn (Project $project): Collection => $project->skills)->unique('id') as $skill) {
            $this->addSkillWeight($weights, (string) $skill->getKey(), 2);
        }

        return $weights;
    }

    /**
     * @param  array<string, int>  $weights
     */
    private function addSkillWeight(array &$weights, string $skillId, int $weight): void
    {
        $weights[$skillId] = min(20, ($weights[$skillId] ?? 0) + $weight);
    }

    /**
     * @param  Collection<int, Formation|Project>  $items
     * @param  array<string, int>  $weights
     * @param  callable(Formation|Project): Collection<int, Skill>  $resolveSkills
     * @param  callable(Formation|Project): string  $resolveUrl
     * @param  Collection<int, Skill>  $interestSkills
     * @return list<array{title: string, url: string, reason: string}>
     */
    private function rankSkillContent(Collection $items, array $weights, callable $resolveSkills, callable $resolveUrl, Collection $interestSkills): array
    {
        return $items
            ->map(function (Formation|Project $item) use ($weights, $resolveSkills, $resolveUrl, $interestSkills): array {
                $matchingSkills = $resolveSkills($item)
                    ->filter(fn (Skill $skill): bool => isset($weights[(string) $skill->getKey()]))
                    ->unique('id')
                    ->values();
                $score = $matchingSkills->sum(fn (Skill $skill): int => $weights[(string) $skill->getKey()] ?? 0);

                return [
                    'title' => $item->title,
                    'url' => $resolveUrl($item),
                    'reason' => $this->reasonFor($matchingSkills, $interestSkills),
                    'score' => $score,
                    'views' => $item instanceof Formation ? (int) $item->views_count : 0,
                ];
            })
            ->sort(function (array $first, array $second): int {
                return ($second['score'] <=> $first['score'])
                    ?: ($second['views'] <=> $first['views'])
                    ?: strcasecmp($first['title'], $second['title']);
            })
            ->take(3)
            ->map(fn (array $item): array => [
                'title' => $item['title'],
                'url' => $item['url'],
                'reason' => $item['reason'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Post>  $articles
     * @param  Collection<int, Skill>  $interestSkills
     * @param  array<string, int>  $weights
     * @return list<array{title: string, url: string, reason: string}>
     */
    private function rankArticles(Collection $articles, Collection $interestSkills, array $weights): array
    {
        return $articles
            ->map(function (Post $article) use ($interestSkills, $weights): array {
                $keywords = is_array($article->meta_keywords) ? implode(' ', $article->meta_keywords) : '';
                $content = Str::lower(implode(' ', [
                    $article->title,
                    $article->getPlainTextContent(600),
                    $keywords,
                ]));
                $matchingSkills = $interestSkills
                    ->filter(fn (Skill $skill): bool => mb_strlen($skill->name) >= 3 && mb_stripos($content, $skill->name) !== false)
                    ->values();
                $score = $matchingSkills->sum(fn (Skill $skill): int => $weights[(string) $skill->getKey()] ?? 0);

                return [
                    'title' => $article->title,
                    'url' => route('posts.show', $article->slug),
                    'reason' => $this->reasonFor($matchingSkills, $interestSkills),
                    'score' => $score,
                    'views' => (int) ($article->views_count ?? 0),
                ];
            })
            ->sort(function (array $first, array $second): int {
                return ($second['score'] <=> $first['score'])
                    ?: ($second['views'] <=> $first['views'])
                    ?: strcasecmp($first['title'], $second['title']);
            })
            ->take(3)
            ->map(fn (array $article): array => [
                'title' => $article['title'],
                'url' => $article['url'],
                'reason' => $article['reason'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Service>  $services
     * @param  Collection<int, Skill>  $interestSkills
     * @param  array<string, int>  $weights
     * @return list<array{title: string, url: string, reason: string}>
     */
    private function rankServices(Collection $services, Collection $interestSkills, array $weights): array
    {
        return $services
            ->map(function (Service $service) use ($interestSkills, $weights): array {
                $expertises = is_array($service->expertises)
                    ? collect($service->expertises)->flatten()->filter(fn (mixed $expertise): bool => is_string($expertise) || is_numeric($expertise))->implode(' ')
                    : '';
                $content = Str::lower(implode(' ', [
                    (string) $service->localized('title'),
                    $expertises,
                    $service->localizedPlainText('excerpt', 500),
                    $service->localizedPlainText('content', 500),
                ]));
                $matchingSkills = $interestSkills
                    ->filter(fn (Skill $skill): bool => mb_strlen($skill->name) >= 3 && mb_stripos($content, $skill->name) !== false)
                    ->values();

                return [
                    'title' => (string) $service->localized('title'),
                    'url' => route('services.show', $service),
                    'reason' => $this->reasonFor($matchingSkills, $interestSkills),
                    'score' => $matchingSkills->sum(fn (Skill $skill): int => $weights[(string) $skill->getKey()] ?? 0),
                ];
            })
            ->sort(function (array $first, array $second): int {
                return ($second['score'] <=> $first['score'])
                    ?: strcasecmp($first['title'], $second['title']);
            })
            ->take(3)
            ->map(fn (array $service): array => [
                'title' => $service['title'],
                'url' => $service['url'],
                'reason' => $service['reason'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Skill>  $matchingSkills
     * @param  Collection<int, Skill>  $interestSkills
     */
    private function reasonFor(Collection $matchingSkills, Collection $interestSkills): string
    {
        if ($matchingSkills->isNotEmpty()) {
            return __('Related to: :skills', [
                'skills' => $matchingSkills->take(2)->pluck('name')->implode(', '),
            ]);
        }

        return $interestSkills->isNotEmpty()
            ? __('Explore this to broaden your learning path.')
            : __('Recently featured on GauDev.');
    }
}
