<?php

namespace App\Notifications;

use App\Models\ModuleProject;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

final class ProjectDeadlineReminder extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(
        public ModuleProject $project,
        public Carbon $deadlineAt,
        public string $registrationId,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'deadlines', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->project->loadMissing('module.formation');

        return (new MailMessage)
            ->subject('Échéance dans trois jours : '.$this->project->title)
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('La date de remise de votre exercice « '.$this->project->title.' » approche.')
            ->line('Échéance : '.$this->deadlineAt->translatedFormat('j F Y à H:i').'.')
            ->action('Ouvrir l’exercice', route('formations.projects.show', [
                'formation' => $this->project->module->formation->slug,
                'project' => $this->project->slug,
            ]));
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->project->loadMissing('module.formation');
        $formation = $this->project->module->formation;
        $projectUrl = route('formations.projects.show', [
            'formation' => $formation->slug,
            'project' => $this->project->slug,
        ]);

        return new WebPushMessage(
            title: 'Devoir à rendre le '.$this->deadlineAt->translatedFormat('j M à H:i'),
            body: $this->project->title.', formation '.$formation->title.'. Vous n’avez pas encore déposé votre travail.',
            tag: 'devoir-'.$this->project->getKey(),
            url: $projectUrl,
            actions: [
                ['action' => 'open', 'title' => 'Déposer'],
                ['action' => 'secondary', 'title' => 'Voir la consigne', 'url' => $projectUrl],
            ],
            type: 'project_deadline_reminder',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->project->loadMissing('module.formation');
        $formation = $this->project->module->formation;

        return [
            'type' => 'project_deadline_reminder',
            'title' => 'Échéance dans 3 jours : exercice « '.$this->project->title.' »',
            'message' => 'À rendre avant le '.$this->deadlineAt->translatedFormat('j M, H:i').'. Pensez à déposer votre travail à temps.',
            'project_id' => $this->project->getKey(),
            'project_title' => $this->project->title,
            'formation_id' => $formation->getKey(),
            'formation_title' => $formation->title,
            'registration_id' => $this->registrationId,
            'deadline_at' => $this->deadlineAt->toIso8601String(),
            'url' => route('formations.projects.show', ['formation' => $formation->slug, 'project' => $this->project->slug]),
        ];
    }
}
