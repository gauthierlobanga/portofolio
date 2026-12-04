<?php

namespace App\Notifications\Channels;

use App\Notifications\AnnouncementEventReminder;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class TwilioChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notification instanceof AnnouncementEventReminder) {
            throw new InvalidArgumentException('Le canal Twilio est réservé aux rappels d’événement.');
        }

        $accountSid = trim((string) config('services.twilio.account_sid'));
        $authToken = trim((string) config('services.twilio.auth_token'));

        if (preg_match('/^AC[0-9a-fA-F]{32}$/', $accountSid) !== 1 || $authToken === '') {
            throw new RuntimeException('La configuration du compte Twilio est incomplète.');
        }

        $recipient = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('twilio', $notification)
            : null;

        if (! filled($recipient)) {
            throw new RuntimeException('Aucun numéro de téléphone n’est configuré pour ce rappel Twilio.');
        }

        $recipientNumber = str_starts_with($recipient, 'whatsapp:') ? substr($recipient, 9) : $recipient;

        if (preg_match('/^\+[1-9]\d{7,14}$/D', $recipientNumber) !== 1) {
            throw new RuntimeException('Le numéro de destination doit être au format international E.164.');
        }

        if ($notification->registration->reminder_channel === 'whatsapp' && ! str_starts_with($recipient, 'whatsapp:')) {
            $recipient = 'whatsapp:'.$recipient;
        }

        $payload = ['To' => $recipient, ...$notification->toTwilio()];
        $hasSender = $notification->registration->reminder_channel === 'sms'
            ? preg_match('/^\+[1-9]\d{7,14}$/D', (string) ($payload['From'] ?? '')) === 1
                || preg_match('/^MG[0-9a-f]{32}$/i', (string) ($payload['MessagingServiceSid'] ?? '')) === 1
            : preg_match('/^whatsapp:\+[1-9]\d{7,14}$/D', (string) ($payload['From'] ?? '')) === 1;
        $hasContent = $notification->registration->reminder_channel === 'sms'
            ? filled($payload['Body'] ?? null)
            : preg_match('/^HX[A-Z0-9]{32}$/i', (string) ($payload['ContentSid'] ?? '')) === 1
                && filled($payload['ContentVariables'] ?? null);

        if (! $hasSender || ! $hasContent) {
            throw new RuntimeException('La configuration du canal Twilio choisi est incomplète.');
        }

        Http::asForm()
            ->withBasicAuth($accountSid, $authToken)
            ->connectTimeout(3)
            ->timeout(15)
            ->post('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($accountSid).'/Messages.json', $payload)
            ->throw();
    }
}
