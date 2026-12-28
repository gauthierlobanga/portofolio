<?php

namespace App\Notifications;

use App\Models\Assessment;
use App\Models\ModuleProject;
use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

final class ModuleProjectSubmissionReminder extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(
        public ModuleProject $project,
        public Assessment $assessment,
        public string $trainerName,
        public ?string $trainerMessage = null,
        public bool $automatic = false,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'deadlines', ['database', 'mail', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->project->loadMissing('module.formation');
        $formation = $this->project->module->formation;
        $projectUrl = $this->projectUrl();
        $recipientName = $notifiable instanceof User ? $notifiable->name : __('apprenant');
        $message = (new MailMessage)
            ->subject('Votre projet de module reste à remettre')
            ->greeting('Bonjour '.$recipientName.' !')
            ->line($this->trainerName.' vous rappelle de déposer le projet « '.$this->project->title.' » après l’évaluation « '.$this->assessment->title.' » du module « '.$this->project->module->title.' » dans la formation « '.$formation->title.' ».');

        if (filled($this->trainerMessage)) {
            $message->line('Message de votre formateur :')
                ->line($this->trainerMessage);
        }

        return $message
            ->line('Vous pouvez reprendre votre parcours, ouvrir la remise de projet et suivre son statut après l’envoi.')
            ->action('Continuer et remettre le projet', $projectUrl);
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->project->loadMissing('module.formation');
        $formation = $this->project->module->formation;
        $projectUrl = $this->projectUrl();

        return new WebPushMessage(
            title: 'Projet de module à remettre',
            body: 'Votre formateur vous rappelle de déposer « '.$this->project->title.' » après l’évaluation du module « '.$this->project->module->title.' ».',
            tag: 'module-project-reminder-'.$this->project->getKey().'-'.($notifiable instanceof User ? $notifiable->getKey() : 'learner'),
            url: $projectUrl,
            actions: [
                ['action' => 'open', 'title' => 'Déposer le projet'],
                ['action' => 'continue', 'title' => 'Continuer', 'url' => $projectUrl],
            ],
            data: [
                'project_id' => $this->project->getKey(),
                'formation_id' => $formation->getKey(),
            ],
            type: 'module_project_submission_reminder',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $this->project->loadMissing('module.formation');
        $formation = $this->project->module->formation;
        $trainerMessage = trim((string) $this->trainerMessage);
        $message = $this->trainerName.' vous rappelle de déposer « '.$this->project->title.' » après l’évaluation « '.$this->assessment->title.' » du module « '.$this->project->module->title.' ». Reprenez votre parcours et suivez le statut de votre remise.';

        if ($trainerMessage !== '') {
            $message .= ' Message du formateur : '.$trainerMessage;
        }

        return [
            'type' => 'module_project_submission_reminder',
            'title' => 'Projet de module à remettre',
            'message' => Str::squish($message),
            'project_id' => $this->project->getKey(),
            'project_title' => $this->project->title,
            'module_title' => $this->project->module->title,
            'assessment_title' => $this->assessment->title,
            'formation_id' => $formation->getKey(),
            'formation_title' => $formation->title,
            'trainer_name' => $this->trainerName,
            'trainer_message' => $trainerMessage,
            'automatic' => $this->automatic,
            'url' => $this->projectUrl(),
        ];
    }

    private function projectUrl(): string
    {
        $this->project->loadMissing('module.formation');

        return route('formations.projects.show', [
            'formation' => $this->project->module->formation->slug,
            'project' => $this->project->slug,
        ]);
    }
}
