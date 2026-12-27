<?php

namespace App\Notifications;

use App\Models\Formation;
use App\Models\FormationCertificate;
use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CertificateReadyForPublication extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationCertificate $certificate)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'trainer', 'alerts', ['mail', 'database', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->certificate->loadMissing(['user', 'formation']);
        $formation = $this->certificate->formation;
        $user = $this->certificate->user;
        $formationTitle = $formation instanceof Formation ? $formation->title : 'une formation';
        $learnerName = $user instanceof User ? $user->name : 'Un apprenant';

        return new WebPushMessage(
            title: 'Certificat prêt à publier',
            body: $learnerName.' a terminé « '.$formationTitle.' ».',
            tag: 'certificat-pret-'.$this->certificate->getKey(),
            url: route('filament.admin.resources.formation-registrations.index'),
            actions: [
                ['action' => 'open', 'title' => 'Publier'],
            ],
            type: 'certificate_ready_for_publication',
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Un certificat attend votre publication')
            ->greeting('Un apprenant a terminé sa formation.')
            ->line('Apprenant : '.$this->certificate->user->name.' ('.$this->certificate->user->email.')')
            ->line('Formation : '.$this->certificate->formation->title)
            ->action('Gérer les inscriptions et certificats', route('filament.admin.resources.formation-registrations.index'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'certificate_ready_for_publication',
            'title' => 'Certificat prêt à publier',
            'message' => $this->certificate->user->name.' a terminé « '.$this->certificate->formation->title.' ». Publiez son certificat depuis la gestion des inscriptions.',
            'certificate_id' => $this->certificate->getKey(),
            'formation_id' => $this->certificate->formation_id,
            'formation_title' => $this->certificate->formation->title,
            'learner_name' => $this->certificate->user->name,
            'url' => route('filament.admin.resources.formation-registrations.index'),
        ];
    }
}
