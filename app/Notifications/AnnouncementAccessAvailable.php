<?php

namespace App\Notifications;

use App\Models\AnnouncementRegistration;
use Illuminate\Notifications\Notification;

final class AnnouncementAccessAvailable extends Notification
{
    public function __construct(public AnnouncementRegistration $registration) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $announcement = $this->registration->announcement;

        return [
            'type' => 'announcement_access_available',
            'title' => 'Votre accès à « '.$announcement->title.' » est prêt',
            'message' => filled($announcement->action_url)
                ? 'Votre inscription est confirmée. Retrouvez ici les informations et le lien d’accès à l’événement.'
                : 'Votre inscription est confirmée. Retrouvez ici les informations utiles pour participer à l’événement.',
            'announcement_id' => $announcement->getKey(),
            'registration_id' => $this->registration->getKey(),
            'event_date' => $announcement->event_starts_at?->timezone('Africa/Kinshasa')->translatedFormat('l j F Y à H:i'),
            'event_location' => $announcement->event_location,
            'action_url' => $announcement->action_url,
            'action_text' => $announcement->action_text ?: 'Accéder à l’événement',
            'url' => route('notifications'),
        ];
    }
}
