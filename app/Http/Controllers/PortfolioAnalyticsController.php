<?php

namespace App\Http\Controllers;

use App\Models\PortfolioAnalyticsEvent;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortfolioAnalyticsController extends Controller
{
    public function __invoke(): View
    {
        $windowStart = now()->subDays(30);
        $eventsTable = (new PortfolioAnalyticsEvent)->getTable();

        $events = PortfolioAnalyticsEvent::query()
            ->where('created_at', '>=', $windowStart)
            ->selectRaw('event, COUNT(*) as event_count, COUNT(DISTINCT visitor_id) as visitor_count')
            ->groupBy('event')
            ->get()
            ->keyBy('event');

        $cards = collect([
            'page_view' => 'Pages vues',
            'search' => 'Recherches lancées',
            'formation_registration' => 'Demandes de formation',
            'module_completed' => 'Modules terminés',
            'assistant_question' => 'Questions à l’assistant',
            'contact_submitted' => 'Demandes de contact',
        ])->map(fn (string $label, string $event): array => [
            'label' => $label,
            'events' => (int) ($events->get($event)?->event_count ?? 0),
            'visitors' => (int) ($events->get($event)?->visitor_count ?? 0),
        ]);

        $uniqueVisitors = PortfolioAnalyticsEvent::query()
            ->where('created_at', '>=', $windowStart)
            ->distinct()
            ->count('visitor_id');

        $formationPageEvents = DB::table($eventsTable)
            ->select(['visitor_id', 'created_at'])
            ->where('created_at', '>=', $windowStart)
            ->where('event', 'page_view')
            ->where('subject_type', 'Formation');

        $registrationEvents = DB::table($eventsTable)
            ->select(['visitor_id', 'created_at'])
            ->where('created_at', '>=', $windowStart)
            ->where('event', 'formation_registration');

        $moduleCompletionEvents = DB::table($eventsTable)
            ->select(['visitor_id', 'created_at'])
            ->where('created_at', '>=', $windowStart)
            ->where('event', 'module_completed');

        $formationVisitors = (clone $formationPageEvents)
            ->distinct()
            ->count('visitor_id');

        $registeredVisitorsQuery = DB::query()
            ->fromSub($formationPageEvents, 'formation_pages')
            ->joinSub($registrationEvents, 'registration_events', function (JoinClause $join): void {
                $join->on('registration_events.visitor_id', '=', 'formation_pages.visitor_id')
                    ->whereColumn('registration_events.created_at', '>=', 'formation_pages.created_at');
            })
            ->select('registration_events.visitor_id')
            ->distinct();

        $registeredVisitors = DB::query()
            ->fromSub($registeredVisitorsQuery, 'registered_visitors')
            ->count();

        $completedVisitorsQuery = DB::query()
            ->fromSub($registrationEvents, 'registration_events')
            ->joinSub($moduleCompletionEvents, 'completion_events', function (JoinClause $join): void {
                $join->on('completion_events.visitor_id', '=', 'registration_events.visitor_id')
                    ->whereColumn('completion_events.created_at', '>=', 'registration_events.created_at');
            })
            ->select('completion_events.visitor_id')
            ->distinct();

        $completedVisitors = DB::query()
            ->fromSub($completedVisitorsQuery, 'completed_visitors')
            ->count();

        $funnel = [
            [
                'label' => 'Visiteurs des pages de formation',
                'visitors' => $formationVisitors,
                'rate' => null,
            ],
            [
                'label' => 'Demandes après consultation',
                'visitors' => $registeredVisitors,
                'rate' => $formationVisitors > 0 ? round($registeredVisitors / $formationVisitors * 100, 1) : 0.0,
            ],
            [
                'label' => 'Visiteurs ayant terminé un module',
                'visitors' => $completedVisitors,
                'rate' => $registeredVisitors > 0 ? round($completedVisitors / $registeredVisitors * 100, 1) : 0.0,
            ],
        ];

        return view('analytics.dashboard', [
            'cards' => $cards,
            'funnel' => $funnel,
            'uniqueVisitors' => $uniqueVisitors,
        ]);
    }
}
