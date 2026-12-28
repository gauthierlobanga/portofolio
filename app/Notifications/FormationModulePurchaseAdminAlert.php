<?php

namespace App\Notifications;

use App\Models\FormationModulePurchase;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

final class FormationModulePurchaseAdminAlert extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public FormationModulePurchase $purchase)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->preferredChannels($notifiable, 'trainer', 'registrations', ['mail', 'database', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $this->purchase->loadMissing(['user', 'module.formation']);
        $module = $this->purchase->module;
        $moduleTitle = $module->title;

        return new WebPushMessage(
            title: 'Paiement de module à vérifier',
            body: 'Une nouvelle demande d’accès attend votre vérification pour « '.$moduleTitle.' ».',
            tag: 'module-achat-'.$this->purchase->getKey(),
            url: route('filament.admin.resources.formation-module-purchases.index'),
            actions: [
                ['action' => 'open', 'title' => 'Vérifier'],
            ],
            type: 'formation_module_purchase_admin_alert',
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->purchase->loadMissing(['user', 'module']);
        $moduleTitle = $this->purchase->module->title;
        $learnerName = $this->purchase->user->name;

        return (new MailMessage)
            ->subject('Un paiement de module doit être vérifié')
            ->greeting('Nouvelle demande de module premium')
            ->line($learnerName.' a transmis une référence pour « '.$moduleTitle.' ».')
            ->line('Référence : '.$this->purchase->payment_reference)
            ->line(__('Montant : :amount', ['amount' => Number::currency((float) $this->purchase->amount, $this->purchase->currency, locale: app()->getLocale())]))
            ->action('Vérifier les paiements de modules', route('filament.admin.resources.formation-module-purchases.index'));
    }

    public function toArray(object $notifiable): array
    {
        $this->purchase->loadMissing(['user', 'module.formation']);
        $module = $this->purchase->module;

        return [
            'type' => 'formation_module_purchase_admin_alert',
            'title' => 'Nouvelle commande de module',
            'message' => 'Un apprenant a acheté « '.$module->title.' ». Consultez la commande dans l’administration.',
            'purchase_id' => $this->purchase->getKey(),
            'module_id' => $this->purchase->formation_module_id,
            'module_title' => $module->title,
            'formation_title' => $module->formation->title,
            'participant_name' => $this->purchase->user->name,
            'payment_reference' => $this->purchase->payment_reference,
            'status' => $this->purchase->status,
        ];
    }
}
