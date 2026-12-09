<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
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
            && ($user->hasAnyRole(['super_admin', 'admin', 'Manager']) || (string) $announcement->formation?->user_id === (string) $user->getKey());

        abort_unless($announcement->is_active || $isTrainerOwner, 404);

        if ($announcement->isPaidEvent() && ! $isTrainerOwner) {
            $registration = $user?->announcementRegistrations()
                ->where('announcement_id', $announcement->getKey())
                ->first();

            abort_unless($registration?->isPaid(), 403, __('Le calendrier sera disponible après confirmation du paiement.'));
        }

        $start = CarbonImmutable::instance($announcement->event_starts_at)->utc();
        $end = $announcement->event_ends_at
            ? CarbonImmutable::instance($announcement->event_ends_at)->utc()
            : $start->addHours(2);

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
            'LOCATION:'.$escape((string) ($announcement->localized('event_location') ?? __('En ligne'))),
            'URL:'.$escape(route('dashboard.events')),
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
