<?php

namespace App\Notifications;

use App\Models\FormationModulePurchase;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class FormationModulePurchaseSubmitted extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationModulePurchase $purchase)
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
            ->subject('Votre demande d’accès au module a bien été reçue')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('Votre référence de paiement pour le module « '.$this->purchase->module->title.' » est en cours de vérification.')
            ->line('L’accès sera activé après confirmation par notre équipe.')
            ->action('Retourner à la formation', route('formations.show', ['formation' => $this->purchase->module->formation->slug]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'formation_module_purchase_submitted',
            'purchase_id' => $this->purchase->getKey(),
            'module_id' => $this->purchase->formation_module_id,
            'module_title' => $this->purchase->module->title,
            'formation_id' => $this->purchase->module->formation_id,
            'formation_title' => $this->purchase->module->formation->title,
            'status' => $this->purchase->status,
        ];
    }
}
