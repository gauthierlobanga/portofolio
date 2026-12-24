<?php

namespace App\Actions\Assistant;

use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Support\PortfolioEmbeddingConfiguration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Ai\Embeddings;

class SearchPortfolioSemantically
{
    public function __construct(private readonly PortfolioEmbeddingConfiguration $embeddingConfiguration) {}

    public function isAvailable(): bool
    {
        $index = Cache::get(BuildPortfolioSemanticIndex::CACHE_KEY);
        $embeddingConfiguration = $this->embeddingConfiguration->resolve();

        return $embeddingConfiguration !== null
            && is_array($index)
            && ($index['provider'] ?? null) === $embeddingConfiguration['provider']->value
            && ($index['model'] ?? null) === $embeddingConfiguration['model']
            && is_array($index['documents'] ?? null)
            && collect($index['documents'])->contains(fn (mixed $document): bool => is_array($document)
                && is_string($document['embedding'] ?? null)
                && $document['embedding'] !== '');
    }

    /**
     * @return Collection<int, array{type: string, title: string, excerpt: string, url: string}>
     */
    public function execute(string $query, int $limit = 5): Collection
    {
        $query = Str::of($query)->squish()->limit(120, '')->toString();

        $index = Cache::get(BuildPortfolioSemanticIndex::CACHE_KEY);
        $embeddingConfiguration = $this->embeddingConfiguration->resolve();

        if ($query === ''
            || $embeddingConfiguration === null
            || ! is_array($index)
            || ($index['provider'] ?? null) !== $embeddingConfiguration['provider']->value
            || ($index['model'] ?? null) !== $embeddingConfiguration['model']
            || ! is_array($index['documents'] ?? null)
            || $index['documents'] === []) {
            return collect();
        }

        $response = Embeddings::for([$query])
            ->generate($embeddingConfiguration['provider'], $embeddingConfiguration['model']);
        $queryEmbedding = $response->embeddings[0] ?? [];

        if (! is_array($queryEmbedding) || $queryEmbedding === []) {
            return collect();
        }

        $terms = collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(Str::ascii($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->unique()
            ->values();

        $ranked = collect();

        foreach ($index['documents'] as $document) {
            if (! is_array($document)
                || ! is_string($document['embedding'] ?? null)
                || ! isset($document['key'], $document['type'], $document['id'], $document['title'], $document['url'])) {
                continue;
            }

            $documentEmbedding = $this->decodeEmbedding($document['embedding']);

            if ($documentEmbedding === []) {
                continue;
            }

            $similarity = $this->cosineSimilarity($queryEmbedding, $documentEmbedding);
            $lexicalScore = $this->lexicalScore($terms, Str::ascii($document['title'].' '.($document['excerpt'] ?? '')));

            $ranked->push([
                'key' => $document['key'],
                'type' => $document['type'],
                'id' => $document['id'],
                'title' => $document['title'],
                'excerpt' => $document['excerpt'] ?? '',
                'url' => $document['url'],
                'source_updated_at' => $document['source_updated_at'] ?? null,
                'score' => ($similarity * 0.8) + ($lexicalScore * 0.2),
                'semantic_score' => $similarity,
                'lexical_score' => $lexicalScore,
            ]);
        }

        $ranked = $ranked
            ->filter(fn (array $document): bool => $document['semantic_score'] >= 0.25 || $document['lexical_score'] > 0)
            ->sortByDesc('score')
            ->take(50)
            ->values();

        $currentUpdatedAt = $this->currentPublicDocuments($ranked);

        return $ranked
            ->filter(fn (array $document): bool => isset($currentUpdatedAt[$document['key']])
                && $currentUpdatedAt[$document['key']] === $document['source_updated_at'])
            ->take(max(1, min($limit, 10)))
            ->map(fn (array $document): array => [
                'type' => $this->typeLabel($document['type']),
                'title' => $document['title'],
                'excerpt' => $document['excerpt'],
                'url' => $document['url'],
            ])
            ->values();
    }

    /**
     * @param  array<int, float|int>  $first
     * @param  array<int, float|int>  $second
     */
    private function cosineSimilarity(array $first, array $second): float
    {
        if (count($first) !== count($second)) {
            return 0.0;
        }

        $dimensions = count($first);

        if ($dimensions === 0) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $firstMagnitude = 0.0;
        $secondMagnitude = 0.0;

        for ($index = 0; $index < $dimensions; $index++) {
            $firstValue = (float) $first[$index];
            $secondValue = (float) $second[$index];
            $dotProduct += $firstValue * $secondValue;
            $firstMagnitude += $firstValue * $firstValue;
            $secondMagnitude += $secondValue * $secondValue;
        }

        if ($firstMagnitude === 0.0 || $secondMagnitude === 0.0) {
            return 0.0;
        }

        return max(0.0, min(1.0, $dotProduct / (sqrt($firstMagnitude) * sqrt($secondMagnitude))));
    }

    /**
     * @return array<int, float>
     */
    private function decodeEmbedding(string $embedding): array
    {
        if ($embedding === '' || strlen($embedding) % 4 !== 0) {
            return [];
        }

        $values = unpack('g*', $embedding);

        return $values === false ? [] : array_values($values);
    }

    /**
     * @param  Collection<int, string>  $terms
     */
    private function lexicalScore(Collection $terms, string $content): float
    {
        if ($terms->isEmpty()) {
            return 0.0;
        }

        $normalizedContent = mb_strtolower($content);
        $matchedTerms = $terms->filter(fn (string $term): bool => mb_strpos($normalizedContent, $term) !== false)->count();

        return $matchedTerms / $terms->count();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $documents
     * @return array<string, ?string>
     */
    private function currentPublicDocuments(Collection $documents): array
    {
        $idsByType = $documents->groupBy('type')->map(fn (Collection $items): array => $items->pluck('id')->all());
        $updatedAtByKey = [];

        foreach ([
            'article' => Post::published(),
            'project' => Project::active(),
            'service' => Service::active(),
            'formation' => Formation::published(),
            'skill' => Skill::query(),
        ] as $type => $query) {
            $ids = $idsByType->get($type, []);

            if ($ids === []) {
                continue;
            }

            foreach ($query->whereKey($ids)->get(['id', 'updated_at']) as $model) {
                $updatedAtByKey[$type.':'.$model->getKey()] = $model->updated_at?->format('Y-m-d H:i:s.uP');
            }
        }

        return $updatedAtByKey;
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'article' => 'Article',
            'project' => 'Projet',
            'service' => 'Service',
            'formation' => 'Formation',
            'skill' => 'Compétence',
            default => 'Contenu',
        };
    }
}
