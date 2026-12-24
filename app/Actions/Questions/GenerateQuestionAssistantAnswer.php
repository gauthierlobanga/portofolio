<?php

namespace App\Actions\Questions;

use App\Actions\Assistant\AnswerPortfolioQuestion;
use App\Actions\Assistant\FindPublicPortfolioContent;
use App\Models\FormationQuestion;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;

class GenerateQuestionAssistantAnswer
{
    public function __construct(
        private FindPublicPortfolioContent $findPublicContent,
        private AnswerPortfolioQuestion $answerPortfolioQuestion,
    ) {}

    /**
     * Génère et enregistre une réponse provisoire de l’Assistant GauDev
     * tant qu’aucun formateur n’a encore répondu à la question.
     */
    public function execute(FormationQuestion $question, bool $forceRefresh = false): FormationQuestion
    {
        $question->loadMissing(['module.formation']);

        if (! $forceRefresh && filled($question->ai_answer)) {
            return $question;
        }

        if ($question->hasTrainerReply()) {
            return $question;
        }

        $module = $question->module;
        $formation = $module?->formation;
        $questionBody = RichContentRenderer::make($question->body)->toText();
        $sources = $this->buildSources($question, $questionBody);

        $provider = (string) config('ai.default', 'openai');
        $apiKey = config("ai.providers.{$provider}.key");
        $answerText = null;

        if (is_string($apiKey) && trim($apiKey) !== '' && $sources !== []) {
            $contextualPrompt = trim(sprintf(
                "Contexte formation : %s / Module : %s.\nQuestion de l’apprenant : %s\n%s",
                $formation?->title ?? 'Formation GauDev',
                $module?->title ?? 'Module',
                $question->title,
                $questionBody,
            ));

            $generated = $this->answerPortfolioQuestion->execute($contextualPrompt, $sources);

            if (! Str::startsWith($generated, ['L’assistant conversationnel n’est pas', 'Le service de réponse intelligente est momentanément'])) {
                $answerText = $generated;
            }
        }

        $question->forceFill([
            'ai_answer' => $answerText ?? $this->buildStructuredGuidance($question, $sources),
            'ai_answered_at' => now(),
        ])->save();

        return $question;
    }

    /**
     * @return list<array{type: string, title: string, excerpt: string, url: string}>
     */
    private function buildSources(FormationQuestion $question, string $questionBody): array
    {
        $module = $question->module;
        $formation = $module?->formation;
        $sources = [];

        if ($module) {
            $excerpt = Str::squish(strip_tags((string) ($module->description ?: $formation?->subtitle ?: $formation?->title)));
            $sources[] = [
                'type' => 'Module en cours',
                'title' => ($formation ? $formation->title.' · ' : '').$module->title,
                'excerpt' => Str::limit($excerpt !== '' ? $excerpt : 'Ressource pédagogique du module sélectionné.', 280),
                'url' => $formation ? route('formations.show', $formation->slug) : route('formations.index'),
            ];
        }

        $publicMatches = $this->findPublicContent->execute(Str::limit($question->title.' '.$questionBody, 220))
            ->take(4)
            ->values()
            ->all();

        return array_values([...$sources, ...$publicMatches]);
    }

    /**
     * @param  list<array{type: string, title: string, excerpt: string, url: string}>  $sources
     */
    private function buildStructuredGuidance(FormationQuestion $question, array $sources): string
    {
        $moduleTitle = $question->module?->title ?? __('ce module');
        $formationTitle = $question->module?->formation?->title ?? __('votre formation');

        $lines = [
            "En attendant la validation d’un formateur sur « {$moduleTitle} » ({$formationTitle}), voici une première piste structurée :",
            '',
            '1. Vérifiez les prérequis et le déroulé du module en reprenant les exemples pas à pas dans votre espace d’apprentissage.',
            '2. Isolez le point bloquant (« '.Str::limit(Str::squish($question->title), 90).' ») et comparez votre résultat attendu avec les consignes ou tests de l’exercice.',
        ];

        $extraSources = array_slice($sources, 1, 2);

        if ($extraSources !== []) {
            $lines[] = '';
            $lines[] = 'Ressources publiques liées sur GauDev :';

            foreach ($extraSources as $source) {
                $lines[] = "• {$source['type']} — {$source['title']} : ".Str::limit($source['excerpt'], 140);
            }
        }

        $lines[] = '';
        $lines[] = 'Un formateur sera notifié et pourra compléter ou préciser cette réponse directement ci-dessous.';

        return implode("\n", $lines);
    }
}
