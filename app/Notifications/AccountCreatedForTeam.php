<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Concerns\RespectsNotificationPreferences;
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
            : $this->preferredChannels($notifiable, 'trainer', 'alerts', ['mail', 'database', 'broadcast']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouveau compte créé sur '.config('app.name'))
            ->view('emails.account-created-for-team', ['newUser' => $this->newUser]);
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
