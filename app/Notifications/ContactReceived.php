<?php

namespace App\Notifications;

use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

final class ContactReceived extends Notification
{
    use Queueable;

    public function __construct(public Contact $contact, public bool $ownerAlert = false) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'contact_received',
            'title' => $this->ownerAlert ? 'Nouveau message de contact' : 'Votre message a bien été reçu',
            'contact_id' => $this->contact->getKey(),
            'contact_subject' => $this->contact->sujet,
            'contact_category' => $this->contact->categorie,
            'url' => $this->ownerAlert
                ? route('filament.admin.resources.contacts.index')
                : route('contact'),
        ];
    }
}
