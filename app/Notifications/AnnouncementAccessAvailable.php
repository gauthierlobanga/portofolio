<?php

namespace App\Notifications;

use App\Models\AnnouncementRegistration;
use App\Services\AnnouncementEventAccessLink;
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
        $eventAccessUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $this->registration);
        $eventLocation = $announcement->localized('event_location');

        if (is_string($eventLocation) && filter_var($eventLocation, FILTER_VALIDATE_URL) !== false) {
            $eventLocation = __('Lien privé · disponible via le bouton sécurisé');
        }

        return [
            'type' => 'announcement_access_available',
            'title' => 'Votre accès à « '.$announcement->title.' » est prêt',
            'message' => $eventAccessUrl !== null
                ? 'Votre inscription est confirmée. Retrouvez ici les informations et le lien d’accès à l’événement.'
                : 'Votre inscription est confirmée. Retrouvez ici les informations utiles pour participer à l’événement.',
            'announcement_id' => $announcement->getKey(),
            'registration_id' => $this->registration->getKey(),
            'event_date' => $announcement->event_starts_at?->timezone('Africa/Kinshasa')->translatedFormat('l j F Y à H:i'),
            'event_location' => $eventLocation,
            'action_url' => $eventAccessUrl,
            'action_text' => $announcement->action_text ?: 'Accéder à l’événement',
            'url' => route('notifications'),
        ];
    }
}
