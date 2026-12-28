<?php

namespace App\Actions\Assistant;

use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\User;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

class FindPublicPortfolioContent
{
    /**
     * @return Collection<int, array{type: string, title: string, excerpt: string, url: string}>
     */
    public function execute(string $question, ?User $user = null): Collection
    {
        $learningSources = $user instanceof User
            ? collect(app(FindLearningPlatformContent::class)->execute($question, $user))
            : collect();
        $semanticSources = collect();

        $terms = collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($question), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn (string $term): string => mb_substr(trim($term), 0, 40))
            ->filter(fn (string $term): bool => mb_strlen($term) >= 2)
            ->unique()
            ->take(8)
            ->values();

        $lexicalSources = $terms->isEmpty() ? collect() : collect([
            ...$this->contentFor(
                Post::published(),
                $terms,
                ['title', 'excerpt', 'content', 'meta_keywords'],
                3,
                fn (Post $post): array => [
                    'type' => 'Article',
                    'title' => $post->title,
                    'excerpt' => $post->getPlainTextContent(280),
                    'url' => route('posts.show', $post->slug),
                ],
            ),
            ...$this->contentFor(
                Project::active(),
                $terms,
                ['title', 'excerpt', 'content', 'problematic', 'solution', 'results'],
                3,
                fn (Project $project): array => [
                    'type' => 'Projet',
                    'title' => $project->title,
                    'excerpt' => $project->getPlainTextContent(280),
                    'url' => route('projects.show', $project),
                ],
            ),
            ...$this->contentFor(
                Service::active(),
                $terms,
                ['title', 'excerpt', 'content'],
                3,
                fn (Service $service): array => [
                    'type' => 'Service',
                    'title' => $service->title,
                    'excerpt' => $service->getPlainTextContent(280),
                    'url' => route('services.show', $service),
                ],
            ),
            ...$this->contentFor(
                Formation::published(),
                $terms,
                ['title', 'subtitle', 'excerpt', 'content', 'location', 'niveau'],
                3,
                fn (Formation $formation): array => [
                    'type' => 'Formation',
                    'title' => $formation->title,
                    'excerpt' => $formation->getPlainTextContent(280),
                    'url' => route('formations.show', $formation->slug),
                ],
            ),
            ...$this->contentFor(
                Skill::query()->with('categorySkill'),
                $terms,
                ['name', 'category'],
                4,
                fn (Skill $skill): array => [
                    'type' => 'Compétence',
                    'title' => $skill->name,
                    'excerpt' => $skill->categorySkill?->name ?? $skill->category ?? 'Compétence présentée sur GauDev.',
                    'url' => route('skill', ['q' => $skill->name]),
                ],
            ),
        ]);

        if ($learningSources->isEmpty() && $lexicalSources->isEmpty()) {
            try {
                $semanticSources = app(SearchPortfolioSemantically::class)->execute($question, 10);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $learningSources
            ->concat($semanticSources)
            ->concat($lexicalSources)
            ->unique('url')
            ->take(10)
            ->values();
    }

    /**
     * @param  Collection<int, string>  $terms
     * @param  list<string>  $columns
     * @param  callable(mixed): array{type: string, title: string, excerpt: string, url: string}  $map
     * @return list<array{type: string, title: string, excerpt: string, url: string}>
     */
    private function contentFor(Builder $query, Collection $terms, array $columns, int $limit, callable $map): array
    {
        $query->where(function (Builder $matches) use ($terms, $columns): void {
            foreach ($terms as $term) {
                $matches->orWhere(function (Builder $termQuery) use ($term, $columns): void {
                    foreach ($columns as $column) {
                        SearchTerm::orWhereLike($termQuery, $column, $term);
                    }
                });
            }
        });

        return $query->limit($limit)
            ->get()
            ->map($map)
            ->all();
    }
}
