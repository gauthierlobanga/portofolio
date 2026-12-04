<?php

namespace App\Actions\Assistant;

use App\Models\Formation;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Enums\Lab;
use RuntimeException;

class BuildPortfolioSemanticIndex
{
    public const CACHE_KEY = 'portfolio.semantic_index.v1';

    private const DIMENSIONS = 1536;

    private const MODEL = 'text-embedding-3-small';

    private const BATCH_SIZE = 100;

    public function execute(): int
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Le fournisseur OpenAI doit être configuré pour indexer la recherche sémantique.');
        }

        $documents = $this->publicDocuments();
        $indexedDocuments = [];

        foreach ($documents->chunk(self::BATCH_SIZE) as $batch) {
            $texts = $batch->map(fn (array $document): string => $document['text'])->all();
            $response = Embeddings::for($texts)
                ->dimensions(self::DIMENSIONS)
                ->generate(Lab::OpenAI, self::MODEL);

            if (count($response->embeddings) !== count($batch)) {
                throw new RuntimeException('Le fournisseur d’embeddings a retourné un nombre inattendu de vecteurs.');
            }

            foreach ($batch->values() as $index => $document) {
                $indexedDocuments[] = [
                    'key' => $document['key'],
                    'type' => $document['type'],
                    'id' => $document['id'],
                    'title' => $document['title'],
                    'excerpt' => $document['excerpt'],
                    'url' => $document['url'],
                    'source_updated_at' => $document['source_updated_at'],
                    'embedding' => $this->encodeEmbedding($response->embeddings[$index]),
                ];
            }
        }

        Cache::put(self::CACHE_KEY, [
            'model' => self::MODEL,
            'generated_at' => now()->toIso8601String(),
            'documents' => $indexedDocuments,
        ], now()->addDays(2));

        return count($indexedDocuments);
    }

    public function isConfigured(): bool
    {
        $apiKey = config('ai.providers.openai.key');

        return is_string($apiKey) && trim($apiKey) !== '';
    }

    /**
     * Store vectors as packed float32 values to keep the database cache compact.
     *
     * @param  array<int, float|int>  $embedding
     */
    private function encodeEmbedding(array $embedding): string
    {
        if ($embedding === []) {
            throw new RuntimeException('Le fournisseur d’embeddings a retourné un vecteur vide.');
        }

        $values = [];

        foreach ($embedding as $value) {
            if (! is_numeric($value) || ! is_finite((float) $value)) {
                throw new RuntimeException('Le fournisseur d’embeddings a retourné un vecteur invalide.');
            }

            $values[] = (float) $value;
        }

        return pack('g*', ...$values);
    }

    /**
     * @return Collection<int, array{
     *     key: string,
     *     type: string,
     *     id: string,
     *     title: string,
     *     excerpt: string,
     *     url: string,
     *     text: string,
     *     source_updated_at: ?string
     * }>
     */
    private function publicDocuments(): Collection
    {
        $documents = collect();

        foreach (Post::published()->limit(500)->get() as $post) {
            $documents->push($this->document(
                'article',
                $post->getKey(),
                $post->title,
                $post->getPlainTextContent(1200),
                route('posts.show', $post->slug, false),
                $post->updated_at,
            ));
        }

        foreach (Project::active()->limit(500)->get() as $project) {
            $documents->push($this->document(
                'project',
                $project->getKey(),
                $project->title,
                $project->getPlainTextContent(1200),
                route('projects.show', $project, false),
                $project->updated_at,
            ));
        }

        foreach (Service::active()->limit(500)->get() as $service) {
            $documents->push($this->document(
                'service',
                $service->getKey(),
                $service->title,
                $service->getPlainTextContent(1200),
                route('services.show', $service, false),
                $service->updated_at,
            ));
        }

        foreach (Formation::published()->limit(500)->get() as $formation) {
            $documents->push($this->document(
                'formation',
                $formation->getKey(),
                $formation->title,
                $formation->getPlainTextContent(1200),
                route('formations.show', $formation->slug, false),
                $formation->updated_at,
            ));
        }

        foreach (Skill::query()->with('categorySkill')->limit(500)->get() as $skill) {
            $category = $skill->categorySkill?->name ?? $skill->category ?? '';
            $description = trim($skill->name.'. '.$category.'. Compétence présentée sur GauDev.');

            $documents->push($this->document(
                'skill',
                $skill->getKey(),
                $skill->name,
                $description,
                route('skill', ['q' => $skill->name], false),
                $skill->updated_at,
            ));
        }

        return $documents->filter(fn (array $document): bool => trim($document['text']) !== '')
            ->values();
    }

    /**
     * @return array{
     *     key: string,
     *     type: string,
     *     id: string,
     *     title: string,
     *     excerpt: string,
     *     url: string,
     *     text: string,
     *     source_updated_at: ?string
     * }
     */
    private function document(string $type, int|string $id, string $title, string $content, string $url, ?DateTimeInterface $updatedAt): array
    {
        $plainText = Str::of($content)->squish()->limit(1200, '')->toString();

        return [
            'key' => $type.':'.$id,
            'type' => $type,
            'id' => (string) $id,
            'title' => Str::limit(strip_tags($title), 180),
            'excerpt' => Str::limit($plainText, 320),
            'url' => $url,
            'text' => Str::limit(strip_tags($title.'. '.$plainText), 1200, ''),
            'source_updated_at' => $updatedAt?->format('Y-m-d H:i:s.uP'),
        ];
    }
}
