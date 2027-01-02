<?php

namespace App\Notifications;

use App\Models\Contact;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ContactReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Contact $contact, public bool $ownerAlert = false)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->ownerAlert
            ? ['database', 'broadcast', PusherBeamsChannel::class]
            : ['database'];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync', PusherBeamsChannel::class => 'deferred'];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Nouveau message de contact',
            body: 'Un nouveau message attend votre réponse dans l’administration.',
            tag: 'contact-'.$this->contact->getKey(),
            url: route('filament.admin.resources.contacts.index'),
            actions: [
                ['action' => 'open', 'title' => 'Consulter'],
            ],
            type: 'contact_received',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'contact_received',
            'title' => $this->ownerAlert ? 'Nouveau message de contact' : 'Votre message a bien été reçu',
            'message' => $this->ownerAlert
                ? 'Un nouveau message attend votre réponse dans l’administration.'
                : 'Votre message a bien été transmis à GauDev.',
            'contact_id' => $this->contact->getKey(),
            'contact_subject' => $this->contact->sujet,
            'contact_category' => $this->contact->categorie,
            'url' => $this->ownerAlert
                ? route('filament.admin.resources.contacts.index')
                : route('contact'),
        ];
    }
}
