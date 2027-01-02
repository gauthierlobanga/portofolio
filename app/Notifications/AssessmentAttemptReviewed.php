<?php

namespace App\Notifications;

use App\Models\UserAssessmentAttempt;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class AssessmentAttemptReviewed extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public UserAssessmentAttempt $attempt)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'evaluations', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->attempt->loadMissing(['assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;
        $feedback = trim(html_entity_decode(strip_tags((string) $this->attempt->feedback)));
        $automatedFeedback = $this->attempt->automated_feedback;
        $mail = (new MailMessage)
            ->subject('Votre évaluation a été corrigée')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Votre évaluation « '.$assessment->title.' » est maintenant corrigée.')
            ->line('Résultat : '.number_format((float) $this->attempt->score, 2, ',', ' ').' %.')
            ->line($this->attempt->passed ? 'Évaluation réussie.' : 'Le seuil de réussite n’est pas encore atteint.');

        if (filled($automatedFeedback['message'] ?? null)) {
            $mail->line('Conseil pédagogique : '.Str::limit((string) $automatedFeedback['message'], 500));
            $mail->line('Prochaine étape : '.Str::limit((string) ($automatedFeedback['next_step'] ?? ''), 350));
        }

        if (filled($feedback)) {
            $mail->line('Commentaire du formateur : '.Str::limit($feedback, 500));
        }

        return $mail->action('Voir le résultat et le retour', route('dashboard.assessments.result', ['assessment' => $assessment, 'resultAttempt' => $this->attempt]));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->attempt->loadMissing(['assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;

        return new WebPushMessage(
            title: 'Votre évaluation a été corrigée',
            body: $assessment->title.'. Ouvrez GauDev pour voir la note et les commentaires.',
            tag: 'evaluation-'.$assessment->getKey(),
            url: route('dashboard.assessments.result', ['assessment' => $assessment, 'resultAttempt' => $this->attempt]),
            actions: [
                ['action' => 'open', 'title' => 'Voir la correction'],
            ],
            type: 'assessment_attempt_reviewed',
        );
    }

    public function toArray(object $notifiable): array
    {
        $this->attempt->loadMissing(['assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;
        $formation = $assessment->module?->formation ?? $assessment->formation;

        return [
            'type' => 'assessment_attempt_reviewed',
            'title' => 'Votre évaluation a été corrigée',
            'message' => '« '.$assessment->title.' » est disponible avec le retour du formateur.',
            'attempt_id' => $this->attempt->getKey(),
            'assessment_id' => $assessment->getKey(),
            'assessment_title' => $assessment->title,
            'formation_id' => $formation?->getKey(),
            'formation_title' => $formation?->title,
            'score' => $this->attempt->score,
            'passed' => $this->attempt->passed,
            'feedback' => $this->attempt->feedback,
            'automated_feedback' => $this->attempt->automated_feedback,
            'url' => route('dashboard.assessments.result', ['assessment' => $assessment, 'resultAttempt' => $this->attempt]),
        ];
    }
}
