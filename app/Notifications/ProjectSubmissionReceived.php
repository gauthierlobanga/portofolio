<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\UserProjectSubmission;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class ProjectSubmissionReceived extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public UserProjectSubmission $submission)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable
            ? ['mail']
            : $this->preferredChannels($notifiable, 'trainer', 'submissions', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->submission->loadMissing(['user', 'project.module.formation']);

        $mail = (new MailMessage)
            ->subject('Nouvelle remise à corriger')
            ->greeting('Bonjour !')
            ->line($this->submission->user?->name.' a remis le projet « '.$this->submission->project?->title.' ».')
            ->line('Formation : '.$this->submission->project?->module?->formation?->title)
            ->line('E-mail de l’apprenant : '.$this->submission->user?->email)
            ->line('Envoyé le : '.$this->submission->submitted_at?->translatedFormat('j F Y à H:i'));

        if (filled($this->submission->notes)) {
            $mail->line('Note de l’apprenant : '.Str::limit(strip_tags((string) $this->submission->notes), 300));
        }

        return $mail->action('Ouvrir la correction', $this->reviewUrl($notifiable));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->submission->loadMissing(['user', 'project.module.formation']);
        $project = $this->submission->project;
        $formation = $project->module->formation;
        $learnerName = $this->submission->user->name;

        return new WebPushMessage(
            title: 'Devoir à corriger',
            body: $learnerName.' a déposé « '.$project->title.' » ('.$formation->title.').',
            tag: 'devoir-soumission-'.$this->submission->getKey(),
            url: $this->reviewUrl($notifiable),
            actions: [
                ['action' => 'open', 'title' => 'Corriger'],
            ],
            type: 'project_submission_received',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->submission->loadMissing(['user', 'project.module.formation']);
        $project = $this->submission->project;
        $formation = $project?->module?->formation;

        return [
            'type' => 'project_submission_received',
            'title' => 'Nouvelle remise à corriger',
            'message' => ($this->submission->user?->name ?? 'Un apprenant').' a remis « '.($project?->title ?? 'un projet').' » pour la formation « '.($formation?->title ?? 'une formation').' ».',
            'submission_id' => $this->submission->getKey(),
            'participant_name' => $this->submission->user?->name,
            'participant_email' => $this->submission->user?->email,
            'project_title' => $project?->title,
            'formation_title' => $formation?->title,
            'submitted_at' => $this->submission->submitted_at?->toIso8601String(),
            'url' => $this->reviewUrl($notifiable),
        ];
    }

    private function reviewUrl(object $notifiable): string
    {
        if ($notifiable instanceof User && $notifiable->hasAnyRole([
            'trainer',
            'formateur',
            'super_admin',
            'admin',
            'Manager',
        ])) {
            return route('trainer.submissions.review', [
                'submission' => $this->submission->getKey(),
            ]);
        }

        return route('filament.admin.resources.user-project-submissions.edit', [
            'record' => $this->submission->getKey(),
        ]);
    }
}
