<?php

namespace App\Notifications;

use App\Models\AnnouncementRegistration;
use App\Notifications\Channels\TwilioChannel;
use App\Services\AnnouncementEventAccessLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

final class AnnouncementEventReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900, 1800];

    public function __construct(public AnnouncementRegistration $registration)
    {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if (! $this->registration->reminders_opt_in) {
            return [];
        }

        return match ($this->registration->reminder_channel) {
            'sms', 'whatsapp' => [TwilioChannel::class],
            'email', null => ['mail'],
            default => [],
        };
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $this->registration->loadMissing('announcement');
        $announcement = $this->registration->announcement;
        $message = (new MailMessage)
            ->subject('Rappel : '.$announcement->title.' a lieu demain')
            ->greeting('Bonjour '.$this->registration->full_name.' !')
            ->line('Votre événement « '.$announcement->title.' » a lieu demain.');

        if ($announcement->event_starts_at !== null) {
            $message->line('Date et heure : '.$announcement->event_starts_at->timezone('Africa/Kinshasa')->translatedFormat('l j F Y à H:i').' (heure de Kinshasa).');
        }

        $eventLocation = (string) ($announcement->localized('event_location') ?? '');
        if (filled($eventLocation) && filter_var($eventLocation, FILTER_VALIDATE_URL) === false) {
            $message->line('Lieu ou plateforme : '.$eventLocation);
        }

        $eventAccessUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $this->registration);
        if ($eventAccessUrl !== null) {
            $message->action($announcement->action_text ?: 'Accéder à l’événement', $eventAccessUrl);
        }

        return $message
            ->line('Vous recevez ce rappel parce que vous avez choisi de recevoir les rappels par e-mail lors de votre inscription.')
            ->salutation('L’équipe '.config('app.name'));
    }

    /**
     * Get the Twilio message request fields for the selected channel.
     *
     * @return array<string, string>
     *
     * @throws JsonException
     */
    public function toTwilio(): array
    {
        $this->registration->loadMissing('announcement');
        $announcement = $this->registration->announcement;
        $date = $announcement->event_starts_at?->timezone('Africa/Kinshasa')
            ->translatedFormat('l j F Y à H:i') ?? 'demain';
        $rawLocation = (string) ($announcement->localized('event_location') ?? '');
        $location = filled($rawLocation)
            ? Str::squish($rawLocation)
            : 'Lieu communiqué avec les informations de l’événement';
        if (filter_var($location, FILTER_VALIDATE_URL) !== false) {
            $location = 'Lien de session sécurisé GauDev';
        }
        $eventUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $this->registration)
            ?? route('dashboard.events');

        if ($this->registration->reminder_channel === 'sms') {
            $messageFields = [
                'Body' => 'Rappel '.config('app.name').': « '.Str::limit($announcement->title, 80).' » demain '.$date.' (heure de Kinshasa). '.$location.'. Infos : '.$eventUrl,
            ];

            if (filled(config('services.twilio.sms_messaging_service_sid'))) {
                $messageFields['MessagingServiceSid'] = (string) config('services.twilio.sms_messaging_service_sid');
            } else {
                $messageFields['From'] = (string) config('services.twilio.sms_from');
            }

            return $messageFields;
        }

        if ($this->registration->reminder_channel === 'whatsapp') {
            $from = (string) config('services.twilio.whatsapp_from');
            $from = str_starts_with($from, 'whatsapp:') ? $from : 'whatsapp:'.$from;

            return [
                'From' => $from,
                'ContentSid' => (string) config('services.twilio.whatsapp_content_sid'),
                'ContentVariables' => json_encode([
                    '1' => Str::squish($this->registration->full_name),
                    '2' => Str::squish($announcement->title),
                    '3' => Str::squish($date),
                    '4' => $location,
                    '5' => $eventUrl,
                ], JSON_THROW_ON_ERROR),
            ];
        }

        throw new RuntimeException('Aucun canal Twilio ne correspond à cette inscription.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->registration->loadMissing('announcement');
        $announcement = $this->registration->announcement;

        return [
            'type' => 'announcement_event_reminder',
            'title' => 'Votre événement a lieu demain',
            'message' => '« '.$announcement->title.' » a lieu demain.',
            'announcement_id' => $announcement->getKey(),
            'registration_id' => $this->registration->getKey(),
            'event_starts_at' => $announcement->event_starts_at?->toIso8601String(),
        ];
    }
}
