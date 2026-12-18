<?php

namespace App\Actions\Assessments;

use App\Models\UserAssessmentAnswer;
use App\Models\UserAssessmentAttempt;
use Illuminate\Support\Str;

class BuildAssessmentFeedback
{
    /**
     * @return array{
     *     headline: string,
     *     message: string,
     *     next_step: string,
     *     formation_title: ?string,
     *     module_title: ?string,
     *     assessment_title: string,
     *     score: float,
     *     passing_score: float,
     *     correct_answers: ?int,
     *     total_questions: int,
     *     focus_areas: list<string>
     * }
     */
    public function execute(UserAssessmentAttempt $attempt): array
    {
        $attempt->loadMissing([
            'assessment.questions',
            'assessment.module.formation',
            'assessment.formation',
            'answers.question',
        ]);

        $assessment = $attempt->assessment;
        $module = $assessment->module;
        $formation = $module?->formation ?? $assessment->formation;
        $score = min(100, max(0, (float) $attempt->score));
        $passingScore = min(100, max(0, (float) $assessment->passing_score));
        $questions = $assessment->questions;
        $answers = $attempt->answers;
        $evaluatedAnswers = $answers->filter(fn (UserAssessmentAnswer $answer): bool => $answer->is_correct !== null);
        $correctAnswers = $evaluatedAnswers->where('is_correct', true)->count();
        $incorrectAnswers = $evaluatedAnswers->where('is_correct', false);
        $totalQuestions = $questions->count();
        $hasCompleteAnswerBreakdown = $totalQuestions > 0 && $evaluatedAnswers->count() === $totalQuestions;
        $assessmentTitle = (string) $assessment->localized('title');
        $formationTitle = $formation?->localized('title');
        $moduleTitle = $module?->localized('title');
        $assessmentKind = $assessment->type === 'exam' ? __('l’examen final') : __('l’évaluation du module');
        $scoreGap = max(0, round($passingScore - $score, 2));
        $focusAreas = $incorrectAnswers
            ->map(fn (UserAssessmentAnswer $answer): string => trim(strip_tags((string) $answer->question?->localized('question_text'))))
            ->filter()
            ->map(fn (string $question): string => Str::limit($question, 135))
            ->unique()
            ->take(3)
            ->values()
            ->all();

        if ($attempt->passed) {
            $headline = match (true) {
                $score >= 90 => __('Excellente maîtrise, évaluation réussie !'),
                $score >= 75 => __('Très bon travail, évaluation réussie !'),
                default => __('Félicitations, le seuil est atteint !'),
            };
            $message = __('Vous avez réussi :assessment « :title » avec :score %, au-dessus du seuil de :threshold %.', [
                'assessment' => $assessmentKind,
                'title' => $assessmentTitle,
                'score' => number_format($score, 2, ',', ' '),
                'threshold' => number_format($passingScore, 2, ',', ' '),
            ]);
            $nextStep = $assessment->type === 'exam'
                ? __('Votre résultat est enregistré. Consultez votre espace formation pour vérifier les prochaines étapes et les conditions de votre attestation.')
                : __('Votre progression est à jour. Consultez le plan du cours pour poursuivre le parcours et consolider les notions déjà acquises.');
        } else {
            $attemptsUsed = UserAssessmentAttempt::query()
                ->where('user_id', $attempt->user_id)
                ->where('assessment_id', $assessment->getKey())
                ->whereIn('status', ['completed', 'graded'])
                ->count();
            $attemptsRemaining = max(0, (int) $assessment->attempts_limit - $attemptsUsed);

            $headline = match (true) {
                $scoreGap <= 5 => __('Vous êtes tout près du seuil de réussite.'),
                $scoreGap <= 20 => __('Quelques notions sont encore à consolider.'),
                default => __('Prenez le temps de reprendre les notions clés.'),
            };
            $message = __('Le résultat de :assessment « :title » est de :score %. Le seuil de réussite est fixé à :threshold % ; il manque :gap points pour réussir.', [
                'assessment' => $assessmentKind,
                'title' => $assessmentTitle,
                'score' => number_format($score, 2, ',', ' '),
                'threshold' => number_format($passingScore, 2, ',', ' '),
                'gap' => number_format($scoreGap, 2, ',', ' '),
            ]);
            $nextStep = $attemptsRemaining > 0
                ? ($attemptsRemaining === 1
                    ? __('Il vous reste une tentative.')
                    : __('Il vous reste :count tentatives.', ['count' => $attemptsRemaining]))
                    .' '.__('Relisez les points à retravailler ci-dessous, puis reprenez l’évaluation lorsque vous serez prêt(e).')
                : __('La limite de tentatives est atteinte. Consultez le retour du formateur et demandez-lui conseil avant de poursuivre votre parcours.');
        }

        return [
            'headline' => $headline,
            'message' => $message,
            'next_step' => $nextStep,
            'formation_title' => $formationTitle,
            'module_title' => $moduleTitle,
            'assessment_title' => $assessmentTitle,
            'score' => $score,
            'passing_score' => $passingScore,
            'correct_answers' => $hasCompleteAnswerBreakdown ? $correctAnswers : null,
            'total_questions' => $totalQuestions,
            'focus_areas' => $focusAreas,
        ];
    }
}
