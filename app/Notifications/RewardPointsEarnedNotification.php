<?php

namespace App\Notifications;

use App\Models\RewardTransaction;
use Illuminate\Notifications\Notification;

final class RewardPointsEarnedNotification extends Notification
{
    public function __construct(public RewardTransaction $transaction) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'reward_points_earned',
            'title' => __('+:points points GauDev Rewards', ['points' => $this->transaction->points]),
            'message' => $this->transaction->description,
            'points' => $this->transaction->points,
            'balance_after' => $this->transaction->balance_after,
            'url' => route('dashboard.rewards'),
        ];
    }
}
