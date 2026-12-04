<?php

namespace App\Notifications;

use App\Models\FormationCertificate;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CertificatePublished extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationCertificate $certificate)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'learner', 'announcements', ['mail', 'database', 'broadcast']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre certificat de réussite est disponible')
            ->greeting('Félicitations '.$notifiable->name.' !')
            ->line('Votre certificat pour « '.$this->certificate->formation->title.' » est disponible après validation de vos résultats.')
            ->action('Consulter mon certificat', route('formations.certificates.show', $this->certificate->certificate_number));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'certificate_published',
            'title' => 'Votre certificat est disponible',
            'message' => 'Votre réussite à « '.$this->certificate->formation->title.' » a été validée. Votre certificat est prêt.',
            'certificate_id' => $this->certificate->getKey(),
            'certificate_number' => $this->certificate->certificate_number,
            'formation_id' => $this->certificate->formation_id,
            'formation_title' => $this->certificate->formation->title,
            'url' => route('formations.certificates.show', $this->certificate->certificate_number),
        ];
    }
}
