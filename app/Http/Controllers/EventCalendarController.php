<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\User;
use App\Services\AnnouncementEventAccessLink;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class EventCalendarController extends Controller
{
    public function __invoke(Announcement $announcement): Response
    {
        abort_unless($announcement->event_type !== null && $announcement->event_starts_at !== null, 404);

        $user = auth()->user();
        $isTrainerOwner = $user !== null
            && $user->canAccessTrainerDashboard()
            && ($user->hasAnyRole(['super_admin', 'admin', 'Manager'])
                || (string) $announcement->created_by === (string) $user->getKey()
                || (string) $announcement->formation?->user_id === (string) $user->getKey());

        if ($announcement->eventAccessIsExpired() && ! $isTrainerOwner) {
            $message = ! $announcement->is_active
                ? __('L’organisateur a clôturé cet événement. Les liens de session et les accès participants sont désactivés.')
                : __('La période ou l’échéance de cet événement est passée. Les liens de session et les accès participants ont expiré.');

            return response()->view('pages.announcements.event-access-unavailable', ['message' => $message], 410);
        }

        $registration = null;

        if ($user instanceof User) {
            $registration = $announcement->registrationFor($user);
        }

        $hasConfirmedEventRegistration = $registration !== null && in_array($registration->payment_status, [
            AnnouncementRegistration::PAYMENT_FREE,
            AnnouncementRegistration::PAYMENT_PAID,
        ], true);

        if ($announcement->isPaidEvent() && ! $isTrainerOwner) {
            abort_unless($user instanceof User, 403, __('Connectez-vous avec le compte utilisé pour l’inscription.'));

            $registration ??= $announcement->registrationFor($user);

            abort_unless($registration !== null && in_array($registration->payment_status, [
                AnnouncementRegistration::PAYMENT_FREE,
                AnnouncementRegistration::PAYMENT_PAID,
            ], true), 403, __('Le calendrier sera disponible après confirmation de l’inscription.'));
        }

        if ($announcement->target_audience !== 'all' && ! $isTrainerOwner) {
            abort_unless($user instanceof User
                && ($announcement->isVisibleTo($user)
                    || ($announcement->target_audience === 'buyers' && $hasConfirmedEventRegistration)), 404);
        }

        $start = CarbonImmutable::instance($announcement->event_starts_at)->utc();
        $end = $announcement->event_ends_at
            ? CarbonImmutable::instance($announcement->event_ends_at)->utc()
            : $start->addHours(2);
        $accessUrl = app(AnnouncementEventAccessLink::class)->make($announcement, $registration);
        $rawLocation = (string) ($announcement->localized('event_location') ?? '');
        $locationIsUrl = filter_var($rawLocation, FILTER_VALIDATE_URL) !== false;
        $calendarLocation = $locationIsUrl && $accessUrl !== null ? $accessUrl : $rawLocation;

        $escape = static fn (string $text): string => str_replace(
            ['\\', "\r\n", "\n", "\r", ',', ';'],
            ['\\\\', '\\n', '\\n', '\\n', '\\,', '\\;'],
            $text,
        );

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//GauDev//Agenda Formations//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$announcement->getKey().'@gaudev',
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.$escape((string) $announcement->localized('title')),
            'DESCRIPTION:'.$escape(strip_tags((string) ($announcement->localized('message') ?? ''))),
            'LOCATION:'.$escape($calendarLocation ?: __('En ligne')),
            'URL:'.$escape($accessUrl ?? route('dashboard.events')),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $filename = Str::slug((string) $announcement->localized('title') ?: 'evenement-gaudev').'.ics';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
