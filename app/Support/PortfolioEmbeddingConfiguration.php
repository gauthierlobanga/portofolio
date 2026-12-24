<?php

namespace App\Support;

use Laravel\Ai\Enums\Lab;

final class PortfolioEmbeddingConfiguration
{
    private const SUPPORTED_PROVIDERS = [
        Lab::Azure,
        Lab::Cohere,
        Lab::Gemini,
        Lab::Jina,
        Lab::Mistral,
        Lab::OpenAI,
        Lab::VoyageAI,
    ];

    /**
     * @return array{provider: Lab, model: ?string}|null
     */
    public function resolve(): ?array
    {
        $providerNames = array_unique([
            config('ai.default_for_embeddings'),
            config('ai.default'),
        ]);

        foreach ($providerNames as $providerName) {
            if (! is_string($providerName)) {
                continue;
            }

            $provider = Lab::tryFrom($providerName);

            if (! ($provider instanceof Lab) || ! in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
                continue;
            }

            $apiKey = config("ai.providers.{$providerName}.key");

            if (! is_string($apiKey) || trim($apiKey) === '') {
                continue;
            }

            $model = config("ai.providers.{$providerName}.models.embeddings.default");

            return [
                'provider' => $provider,
                'model' => is_string($model) && trim($model) !== '' ? trim($model) : null,
            ];
        }

        return null;
    }
}
