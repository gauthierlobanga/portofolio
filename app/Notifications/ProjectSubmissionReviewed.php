<?php

namespace App\Notifications;

use App\Models\Formation;
use App\Models\UserProjectSubmission;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class ProjectSubmissionReviewed extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public UserProjectSubmission $submission)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'evaluations', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->submission->loadMissing(['project.module.formation']);
        $project = $this->submission->project;
        $formation = $project->module->formation;
        $isGraded = $this->submission->status === UserProjectSubmission::STATUS_GRADED;
        $feedback = trim(html_entity_decode(strip_tags((string) $this->submission->feedback)));

        $mail = (new MailMessage)
            ->subject('Votre projet de formation a été corrigé')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Le formateur a examiné votre projet « '.$project->title.' ».')
            ->line($isGraded
                ? 'Résultat : '.$this->submission->grade.' / '.$project->points.' points.'
                : 'Votre projet doit être repris avant validation.');

        if (filled($feedback)) {
            $mail->line('Retour : '.Str::limit($feedback, 500));
        }

        return $mail->action('Voir le retour du formateur', $this->actionUrl($formation));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->submission->loadMissing(['project.module.formation']);
        $project = $this->submission->project;
        $formation = $project->module->formation;

        return new WebPushMessage(
            title: 'Votre devoir a été corrigé',
            body: $project->title.'. Ouvrez GauDev pour voir la note et les commentaires.',
            tag: 'devoir-'.$project->getKey(),
            url: $this->actionUrl($formation),
            actions: [
                ['action' => 'open', 'title' => 'Voir la correction'],
            ],
            type: 'project_submission_reviewed',
        );
    }

    public function toArray(object $notifiable): array
    {
        $this->submission->loadMissing(['project.module.formation']);
        $project = $this->submission->project;
        $formation = $project->module->formation;

        return [
            'type' => 'project_submission_reviewed',
            'title' => 'Votre projet a été corrigé',
            'message' => 'Le retour du formateur pour « '.$project->title.' » est disponible.',
            'submission_id' => $this->submission->getKey(),
            'project_id' => $project->getKey(),
            'project_title' => $project->title,
            'formation_id' => $formation->getKey(),
            'formation_title' => $formation->title,
            'status' => $this->submission->status,
            'grade' => $this->submission->grade,
            'points' => $project->points,
            'url' => $this->actionUrl($formation),
        ];
    }

    private function actionUrl(Formation $formation): string
    {
        $module = $this->submission->project->module;

        return route('formations.learn', [
            'formation' => $formation->slug,
            'module' => $module->slug,
        ]);
    }
}
