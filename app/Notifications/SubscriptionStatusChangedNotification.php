<?php

namespace App\Notifications;

use App\Models\UserSubscription;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class SubscriptionStatusChangedNotification extends Notification
{
    public function __construct(public UserSubscription $subscription) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->subscription->loadMissing('plan');
        $planName = $this->subscription->plan?->name ?? __('GauDev Premium');

        $message = (new MailMessage)
            ->subject(__('Mise à jour de votre abonnement :plan', ['plan' => $planName]))
            ->greeting(__('Bonjour :name !', ['name' => $notifiable->name]));

        if ($this->subscription->status === UserSubscription::STATUS_ACTIVE) {
            $message
                ->line(__('Votre abonnement :plan est maintenant actif.', ['plan' => $planName]))
                ->line(__('Toutes les formations et leurs modules sont désormais débloqués sans blocage jusqu’au :date.', [
                    'date' => $this->subscription->ends_at?->translatedFormat('d F Y') ?? '—',
                ]));
        } elseif ($this->subscription->status === UserSubscription::STATUS_REJECTED) {
            $message->line(__('Votre demande de paiement pour :plan n’a pas pu être validée. Vérifiez la référence dans votre espace facturation.', ['plan' => $planName]));
        } else {
            $message->line(__('Le statut de votre abonnement :plan est maintenant : :status.', [
                'plan' => $planName,
                'status' => UserSubscription::statusOptions()[$this->subscription->status] ?? $this->subscription->status,
            ]));
        }

        return $message->action(__('Voir mon abonnement'), route('premium.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->subscription->loadMissing('plan');
        $planName = $this->subscription->plan?->name ?? __('GauDev Premium');

        return [
            'type' => 'subscription_status_changed',
            'title' => $this->subscription->status === UserSubscription::STATUS_ACTIVE
                ? __('Abonnement Premium activé')
                : __('Statut abonnement mis à jour'),
            'message' => __('Plan :plan : :status.', [
                'plan' => $planName,
                'status' => UserSubscription::statusOptions()[$this->subscription->status] ?? $this->subscription->status,
            ]),
            'subscription_id' => $this->subscription->getKey(),
            'status' => $this->subscription->status,
            'url' => route('premium.index'),
        ];
    }
}
