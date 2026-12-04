<?php

namespace App\Notifications;

use App\Models\FormationModulePurchase;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class FormationModulePurchaseStatusChanged extends Notification implements ShouldQueue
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
        $status = FormationModulePurchase::statusOptions()[$this->purchase->status];
        $message = (new MailMessage)
            ->subject('Mise à jour de votre demande de module')
            ->greeting('Bonjour '.$notifiable->name.' !')
            ->line('La demande d’accès au module « '.$this->purchase->module->title.' » est maintenant : '.$status.'.');

        if ($this->purchase->status === FormationModulePurchase::STATUS_PAID) {
            $message->line('Le contenu du module est maintenant disponible dans votre espace de formation.');
        }

        return $message->action('Ouvrir la formation', route('formations.show', ['formation' => $this->purchase->module->formation->slug]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'formation_module_purchase_status_changed',
            'purchase_id' => $this->purchase->getKey(),
            'module_id' => $this->purchase->formation_module_id,
            'module_title' => $this->purchase->module->title,
            'formation_id' => $this->purchase->module->formation_id,
            'formation_title' => $this->purchase->module->formation->title,
            'status' => $this->purchase->status,
        ];
    }
}
