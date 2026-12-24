<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\Formation;
use Carbon\CarbonImmutable;

class CalendarEventPresenter
{
    /**
     * Format an announcement event for the Google Agenda interactive board.
     *
     * @return array<string, mixed>
     */
    public function fromAnnouncement(
        Announcement $announcement,
        ?AnnouncementRegistration $registration = null,
        bool $includeAccessDetails = false,
    ): array {
        $start = $announcement->event_starts_at
            ? CarbonImmutable::instance($announcement->event_starts_at)
            : CarbonImmutable::now();
        $end = $announcement->event_ends_at
            ? CarbonImmutable::instance($announcement->event_ends_at)
            : $start->addHours(2);

        $styles = $this->stylesForType((string) $announcement->event_type);
        $hasConfirmedRegistration = $registration !== null && ((float) $announcement->price > 0
            ? $registration->isPaid()
            : in_array($registration->payment_status, [
                AnnouncementRegistration::PAYMENT_FREE,
                AnnouncementRegistration::PAYMENT_PAID,
            ], true));
        $hasAccess = $includeAccessDetails
            || $hasConfirmedRegistration
            || (! $announcement->isPaidEvent() && $registration === null);
        $accessUnavailable = $announcement->eventAccessIsExpired();
        $accessUrl = $hasAccess && ! $accessUnavailable
            ? app(AnnouncementEventAccessLink::class)->make($announcement, $registration)
            : null;
        $registrationUrl = ! $accessUnavailable
            && $registration === null
            && $announcement->isPaidEvent()
            && $announcement->acceptsRegistrations()
                ? route('announcements.registration.start', $announcement)
                : null;
        $canExportCalendar = ! $accessUnavailable
            && ($hasAccess || (! $announcement->isPaidEvent() && $registration === null));
        $rawLocation = $hasAccess ? (string) ($announcement->localized('event_location') ?? '') : '';
        $locationIsUrl = filter_var($rawLocation, FILTER_VALIDATE_URL) !== false;
        $location = $locationIsUrl
            ? ($accessUrl ? __('Lien privé · ouvrir via le bouton sécurisé') : null)
            : ($rawLocation ?: null);
        $accessMessage = ! $announcement->is_active
            ? __('L’organisateur a clôturé cet événement. Les liens de session et les accès participants sont désactivés.')
            : __('La période ou l’échéance de cet événement est passée. Les liens de session et les accès participants ont expiré.');
        $calendarLocation = $accessUrl !== null && ($locationIsUrl || in_array($announcement->event_format, ['online', 'hybrid'], true))
            ? $accessUrl
            : (string) ($location ?? '');
        $calendarDetails = (string) ($announcement->message ?? '');
        if ($accessUrl !== null) {
            $calendarDetails .= "\n\n".__('Accès à la session : :url', ['url' => $accessUrl]);
        }

        return [
            'id' => 'ann-'.$announcement->getKey(),
            'announcementId' => (string) $announcement->getKey(),
            'title' => (string) $announcement->title,
            'description' => (string) ($announcement->message ?? ''),
            'type' => (string) ($announcement->event_type ?? 'evenement'),
            'typeLabel' => Announcement::eventTypes()[$announcement->event_type] ?? __('Événement'),
            'formation' => $announcement->formation?->title,
            'dateIso' => $start->toDateString(),
            'hour' => (int) $start->format('G'),
            'time' => $start->format('H:i'),
            'timeRange' => $start->format('H:i').' – '.$end->format('H:i'),
            'dateLabel' => $start->translatedFormat('l j F Y'),
            'location' => $location,
            'statusLabel' => $registration ? $this->registrationStatusLabel($registration) : null,
            'actionUrl' => $accessUrl ?? $registrationUrl,
            'actionLabel' => $accessUrl ? ($announcement->action_text ?: __('Accéder à la session')) : ($registrationUrl ? __('S’inscrire') : null),
            'accessUnavailable' => $accessUnavailable,
            'accessMessage' => $accessUnavailable ? $accessMessage : null,
            'icsUrl' => $canExportCalendar ? route('events.ics', $announcement) : null,
            'googleCalendarUrl' => $canExportCalendar ? $this->googleCalendarUrl(
                (string) $announcement->title,
                $start,
                $end,
                $calendarDetails,
                $calendarLocation,
            ) : null,
            ...$styles,
        ];
    }

    /**
     * Format a formation start/end date milestone for the calendar board.
     *
     * @return array<string, mixed>|null
     */
    public function fromFormationMilestone(Formation $formation): ?array
    {
        if (! $formation->start_date) {
            return null;
        }

        $start = CarbonImmutable::instance($formation->start_date)->setTime(9, 0);
        $end = $formation->end_date
            ? CarbonImmutable::instance($formation->end_date)->setTime(17, 0)
            : $start->addHours(3);

        $styles = $this->stylesForType('formation');

        return [
            'id' => 'form-'.$formation->getKey(),
            'announcementId' => null,
            'title' => $formation->title,
            'description' => $formation->subtitle ?? __('Session de formation'),
            'type' => 'formation',
            'typeLabel' => __('Formation'),
            'formation' => $formation->delivery_mode_label,
            'dateIso' => $start->toDateString(),
            'hour' => 9,
            'time' => '09:00',
            'timeRange' => $formation->end_date && ! $formation->end_date->isSameDay($formation->start_date)
                ? 'Du '.$start->format('d/m').' au '.$end->format('d/m')
                : '09:00 – 17:00',
            'dateLabel' => $start->translatedFormat('l j F Y'),
            'location' => $formation->location,
            'statusLabel' => __('Parcours inscrit'),
            'actionUrl' => route('formations.show', $formation),
            'actionLabel' => __('Ouvrir la formation'),
            'icsUrl' => null,
            'googleCalendarUrl' => $this->googleCalendarUrl(
                (string) $formation->title,
                $start,
                $end,
                (string) ($formation->subtitle ?? ''),
                (string) ($formation->location ?? ''),
            ),
            ...$styles,
        ];
    }

    /**
     * @return array{pillClass: string, textClass: string}
     */
    private function stylesForType(string $type): array
    {
        return match ($type) {
            'mentorat' => [
                'pillClass' => 'bg-violet-100 text-violet-900 dark:bg-violet-950/60 dark:text-violet-200',
                'textClass' => 'text-violet-700 dark:text-violet-300',
            ],
            'atelier' => [
                'pillClass' => 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-200',
                'textClass' => 'text-amber-700 dark:text-amber-300',
            ],
            'visioconference' => [
                'pillClass' => 'bg-sky-100 text-sky-900 dark:bg-sky-950/60 dark:text-sky-200',
                'textClass' => 'text-sky-700 dark:text-sky-300',
            ],
            'presentation' => [
                'pillClass' => 'bg-rose-100 text-rose-900 dark:bg-rose-950/60 dark:text-rose-200',
                'textClass' => 'text-rose-700 dark:text-rose-300',
            ],
            default => [
                'pillClass' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200',
                'textClass' => 'text-emerald-700 dark:text-emerald-300',
            ],
        };
    }

    private function registrationStatusLabel(AnnouncementRegistration $registration): string
    {
        return match ($registration->payment_status) {
            AnnouncementRegistration::PAYMENT_FREE => __('Inscription confirmée'),
            AnnouncementRegistration::PAYMENT_PAID => __('Paiement confirmé'),
            default => __('Paiement en attente'),
        };
    }

    private function googleCalendarUrl(
        string $title,
        CarbonImmutable $start,
        CarbonImmutable $end,
        string $details,
        string $location,
    ): string {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => $start->utc()->format('Ymd\THis\Z').'/'.$end->utc()->format('Ymd\THis\Z'),
            'details' => mb_strimwidth(strip_tags($details), 0, 400, '…'),
            'location' => $location,
        ]);
    }
}
