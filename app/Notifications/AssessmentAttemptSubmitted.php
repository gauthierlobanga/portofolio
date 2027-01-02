<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class AssessmentAttemptSubmitted extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public UserAssessmentAttempt $attempt)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'trainer', 'submissions', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->attempt->loadMissing(['user', 'assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;
        $formation = $assessment->module?->formation ?? $assessment->formation;

        $mail = (new MailMessage)
            ->subject('Nouvelle évaluation à examiner')
            ->greeting($notifiable instanceof User ? 'Bonjour '.$notifiable->name.' !' : 'Bonjour !')
            ->line($this->attempt->user->name.' a soumis « '.$assessment->title.' ».')
            ->line('Formation : '.($formation?->title ?? 'Non précisée'))
            ->line('E-mail de l’apprenant : '.$this->attempt->user->email)
            ->line('Envoyée le : '.$this->attempt->completed_at?->translatedFormat('j F Y à H:i'));

        if ($this->attempt->score !== null) {
            $mail->line('Résultat automatique : '.number_format((float) $this->attempt->score, 2, ',', ' ').' %.');
        }

        return $mail->action('Ouvrir mon espace formateur', $this->reviewUrl());
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->attempt->loadMissing(['user', 'assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;
        $formation = $assessment->module !== null ? $assessment->module->formation : $assessment->formation;
        $formationTitle = $formation !== null ? $formation->title : 'formation';

        return new WebPushMessage(
            title: 'Évaluation à examiner',
            body: $this->attempt->user->name.' a soumis « '.$assessment->title.' » ('.$formationTitle.').',
            tag: 'soumission-eval-'.$this->attempt->getKey(),
            url: $this->reviewUrl(),
            actions: [
                ['action' => 'open', 'title' => 'Examiner'],
            ],
            type: 'assessment_attempt_submitted',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->attempt->loadMissing(['user', 'assessment.module.formation', 'assessment.formation']);
        $assessment = $this->attempt->assessment;
        $formation = $assessment->module?->formation ?? $assessment->formation;

        return [
            'type' => 'assessment_attempt_submitted',
            'title' => 'Nouvelle évaluation à examiner',
            'message' => $this->attempt->user->name.' a soumis « '.$assessment->title.' » pour « '.($formation?->title ?? 'une formation').' ».',
            'attempt_id' => $this->attempt->getKey(),
            'assessment_id' => $assessment->getKey(),
            'assessment_title' => $assessment->title,
            'formation_id' => $formation?->getKey(),
            'formation_title' => $formation?->title,
            'learner_name' => $this->attempt->user->name,
            'url' => $this->reviewUrl(),
        ];
    }

    private function reviewUrl(): string
    {
        return $this->attempt->assessment->type === 'exam'
            ? route('trainer.exams.review', $this->attempt)
            : route('trainer.submissions.index');
    }
}
