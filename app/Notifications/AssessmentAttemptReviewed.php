<?php

namespace App\Notifications;

use App\Models\UserAssessmentAttempt;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class AssessmentAttemptReviewed extends Notification
{
    use RespectsNotificationPreferences;

    public function __construct(public UserAssessmentAttempt $attempt) {}

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'evaluations', ['database', 'mail', 'broadcast']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->attempt->loadMissing(['assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;
        $feedback = trim(html_entity_decode(strip_tags((string) $this->attempt->feedback)));
        $mail = (new MailMessage)
            ->subject('Votre évaluation a été corrigée')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Votre évaluation « '.$assessment->title.' » est maintenant corrigée.')
            ->line('Résultat : '.number_format((float) $this->attempt->score, 2, ',', ' ').' %.')
            ->line($this->attempt->passed ? 'Évaluation réussie.' : 'Le seuil de réussite n’est pas encore atteint.');

        if (filled($feedback)) {
            $mail->line('Retour : '.Str::limit($feedback, 500));
        }

        return $mail->action('Voir le résultat et le retour', route('assessments.take', $assessment));
    }

    public function toArray(object $notifiable): array
    {
        $this->attempt->loadMissing(['assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;
        $formation = $assessment->module?->formation ?? $assessment->formation;

        return [
            'type' => 'assessment_attempt_reviewed',
            'attempt_id' => $this->attempt->getKey(),
            'assessment_id' => $assessment->getKey(),
            'assessment_title' => $assessment->title,
            'formation_id' => $formation?->getKey(),
            'formation_title' => $formation?->title,
            'score' => $this->attempt->score,
            'passed' => $this->attempt->passed,
            'feedback' => $this->attempt->feedback,
            'url' => route('assessments.take', $assessment),
        ];
    }
}
