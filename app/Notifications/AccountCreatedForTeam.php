<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\PusherBeamsChannel;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Support\Notifications\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class AccountCreatedForTeam extends Notification implements ShouldQueue
{
    use Queueable;
    use RespectsNotificationPreferences;

    public function __construct(public User $newUser)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable
            ? ['mail']
            : $this->preferredChannels($notifiable, 'trainer', 'alerts', ['mail', 'database', 'broadcast', PusherBeamsChannel::class]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouveau compte créé sur '.config('app.name'))
            ->view('emails.account-created-for-team', ['newUser' => $this->newUser]);
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return new WebPushMessage(
            title: 'Nouvel utilisateur sur GauDev',
            body: $this->newUser->name.' vient de rejoindre la plateforme.',
            tag: 'nouveau-compte-'.$this->newUser->getKey(),
            url: route('dashboard'),
            actions: [
                ['action' => 'open', 'title' => 'Ouvrir le tableau de bord'],
            ],
            type: 'account_created',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'account_created',
            'title' => 'Nouveau compte créé',
            'message' => $this->newUser->name.' ('.$this->newUser->email.') vient de rejoindre la plateforme.',
            'user_id' => $this->newUser->getKey(),
            'user_name' => $this->newUser->name,
            'user_email' => $this->newUser->email,
            'url' => route('dashboard'),
        ];
    }
}
