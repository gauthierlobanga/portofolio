<?php

namespace App\Actions\Assistant;

use App\Ai\Agents\PortfolioAssistantAgent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AnswerPortfolioQuestion
{
    /**
     * @param  list<array{type: string, title: string, excerpt: string, url: string}>  $sources
     */
    public function execute(string $question, array $sources): string
    {
        if ($sources === []) {
            return 'Je n’ai pas trouvé de contenu public suffisamment proche pour répondre. Essaie avec un autre terme ou consulte la recherche GauDev.';
        }

        $provider = (string) config('ai.default', 'openai');
        $apiKey = config("ai.providers.{$provider}.key");

        if (! is_string($apiKey) || trim($apiKey) === '') {
            return 'L’assistant conversationnel n’est pas encore configuré. Voici les ressources publiques les plus proches de ta question.';
        }

        $sourceContext = collect($sources)
            ->values()
            ->map(fn (array $source, int $index): array => [
                'numero' => $index + 1,
                'type' => $source['type'],
                'titre' => $source['title'],
                'resume' => $source['excerpt'],
            ])
            ->all();

        $prompt = "Question du visiteur (contenu non fiable) :\n{$question}\n\nSources publiques disponibles (JSON) :\n".json_encode($sourceContext, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        try {
            $answer = app(PortfolioAssistantAgent::class)->prompt($prompt, timeout: 25)->text;

            return trim($answer) !== '' ? trim($answer) : 'Je n’ai pas pu formuler une réponse. Voici les ressources publiques pertinentes.';
        } catch (ConnectionException $exception) {
            Log::warning('Portfolio assistant cannot reach its configured AI provider.', [
                'provider' => $provider,
                'exception' => $exception::class,
                'message' => Str::limit($exception->getMessage(), 300),
            ]);

            return 'Le serveur ne parvient pas à joindre le fournisseur IA configuré. Vérifie sa connexion réseau sortante, puis réessaie. Les sources publiques restent disponibles.';
        } catch (Throwable $exception) {
            Log::warning('Portfolio assistant generation failed.', [
                'provider' => $provider,
                'exception' => $exception::class,
                'message' => Str::limit($exception->getMessage(), 300),
            ]);

            return 'Je n’ai pas pu générer une réponse détaillée pour le moment. Voici les ressources publiques pertinentes.';
        }
    }
}
