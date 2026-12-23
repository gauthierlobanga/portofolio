<?php

namespace App\Actions\Analytics;

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationRegistration;
use App\Models\PortfolioAnalyticsEvent;
use App\Models\PortfolioAnalyticsPresence;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuildPortfolioAnalyticsDashboard
{
    /** @var array<string, string> */
    private const PERIOD_LABELS = [
        '24h' => '24 dernières heures',
        '7d' => '7 derniers jours',
        '30d' => '30 derniers jours',
        '90d' => '90 derniers jours',
    ];

    /** @var array<string, string> */
    private const DIMENSION_LABELS = [
        'android' => 'Android',
        'bot' => 'Robots',
        'chromeos' => 'ChromeOS',
        'desktop' => 'Ordinateur',
        'direct' => 'Accès direct',
        'discord' => 'Discord',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'internal' => 'Navigation interne',
        'ios' => 'iOS',
        'linkedin' => 'LinkedIn',
        'linux' => 'Linux',
        'macos' => 'macOS',
        'mobile' => 'Mobile',
        'other' => 'Autres',
        'pinterest' => 'Pinterest',
        'reddit' => 'Reddit',
        'referral' => 'Sites référents',
        'search' => 'Moteurs de recherche',
        'social' => 'Réseaux sociaux',
        'tablet' => 'Tablette',
        'threads' => 'Threads',
        'tiktok' => 'TikTok',
        'unknown' => 'Inconnu',
        'whatsapp' => 'WhatsApp',
        'windows' => 'Windows',
        'x' => 'X',
        'youtube' => 'YouTube',
    ];

    /** @var array<string, string> */
    private const EVENT_LABELS = [
        'all' => 'Tous les événements',
        'assistant_question' => 'Questions à l’assistant',
        'contact_submitted' => 'Contacts envoyés',
        'formation_registration' => 'Demandes de formation',
        'module_completed' => 'Modules terminés',
        'page_view' => 'Pages consultées',
        'search' => 'Recherches',
        'user_action' => 'Actions utilisateur',
    ];

    /**
     * @return array<string, mixed>
     */
    public function __invoke(
        User $viewer,
        string $period = '30d',
        string $eventFilter = 'all',
        string $eventSearch = '',
        int $eventLimit = 24,
    ): array {
        if (! array_key_exists($period, self::PERIOD_LABELS)) {
            $period = '30d';
        }

        $now = CarbonImmutable::now();
        $periodStart = $this->periodStart($period, $now);
        $previousPeriodStart = $periodStart->subSeconds(max(1, (int) $periodStart->diffInSeconds($now)));
        $comparisonPeriodLabel = $period === '24h'
            ? $previousPeriodStart->translatedFormat('d M Y · H:i').' – '.$periodStart->translatedFormat('d M Y · H:i')
            : $previousPeriodStart->translatedFormat('d M Y').' – '.$periodStart->translatedFormat('d M Y');
        $viewerScope = $this->viewerScope($viewer);
        $isGlobalViewer = $viewerScope['is_global'];
        $events = $this->eventsQuery($viewerScope, $periodStart, $now);
        $previousEvents = $this->eventsQuery($viewerScope, $previousPeriodStart, $periodStart, includeEnd: false);
        $eventFilter = array_key_exists($eventFilter, self::EVENT_LABELS) ? $eventFilter : 'all';
        $eventSearch = mb_substr(trim($eventSearch), 0, 80);
        $eventLimit = max(24, min($eventLimit, 120));
        $filteredRecentEvents = $this->filterEvents(clone $events, $eventFilter, $eventSearch);
        $recentEventCount = (clone $filteredRecentEvents)->count();

        $pageViews = (clone $events)->where('event', 'page_view');
        $presenceWindow = PortfolioAnalyticsPresence::query()
            ->where('last_seen_at', '>=', $now->subMinutes(5));

        if (! $isGlobalViewer) {
            $viewerScope['learner_ids'] === []
                ? $presenceWindow->whereRaw('1 = 0')
                : $presenceWindow->whereIn('user_id', $viewerScope['learner_ids']);
        }

        $onlineVisitors = (clone $presenceWindow)->count();
        $onlineAccounts = (clone $presenceWindow)->whereNotNull('user_id')->distinct()->count('user_id');
        $pageViewCount = (clone $pageViews)->count();
        $uniqueVisitors = (clone $events)->distinct()->count('visitor_id');
        $userActionCount = (clone $events)->where('event', 'user_action')->count();
        $previousPageViewCount = (clone $previousEvents)->where('event', 'page_view')->count();
        $previousUniqueVisitors = (clone $previousEvents)->distinct()->count('visitor_id');
        $previousUserActionCount = (clone $previousEvents)->where('event', 'user_action')->count();

        $formationPageEvents = (clone $events)
            ->select(['visitor_id', 'created_at'])
            ->where('event', 'page_view')
            ->where('subject_type', 'Formation')
            ->toBase();
        $registrationEvents = (clone $events)
            ->select(['visitor_id', 'created_at'])
            ->where('event', 'formation_registration')
            ->toBase();
        $moduleCompletionEvents = (clone $events)
            ->select(['visitor_id', 'created_at'])
            ->where('event', 'module_completed')
            ->toBase();

        $formationVisitors = (clone $formationPageEvents)->distinct()->count('visitor_id');
        $registeredVisitors = DB::query()
            ->fromSub($formationPageEvents, 'formation_pages')
            ->joinSub($registrationEvents, 'registration_events', function (JoinClause $join): void {
                $join->on('registration_events.visitor_id', '=', 'formation_pages.visitor_id')
                    ->whereColumn('registration_events.created_at', '>=', 'formation_pages.created_at');
            })
            ->distinct()
            ->count('registration_events.visitor_id');
        $completedVisitors = DB::query()
            ->fromSub($registrationEvents, 'registration_events')
            ->joinSub($moduleCompletionEvents, 'completion_events', function (JoinClause $join): void {
                $join->on('completion_events.visitor_id', '=', 'registration_events.visitor_id')
                    ->whereColumn('completion_events.created_at', '>=', 'registration_events.created_at');
            })
            ->distinct()
            ->count('completion_events.visitor_id');

        return [
            'period' => $period,
            'periodLabel' => self::PERIOD_LABELS[$period],
            'periodOptions' => self::PERIOD_LABELS,
            'comparisonPeriodLabel' => $comparisonPeriodLabel,
            'refreshedAt' => $now->translatedFormat('d M Y · H:i'),
            'isGlobalViewer' => $isGlobalViewer,
            'scopeDescription' => $isGlobalViewer
                ? 'Vue globale des parcours et de la fréquentation consentie de GauDev.'
                : 'Données limitées à vos formations et aux apprenants inscrits à celles-ci.',
            'canViewPulse' => $viewer->hasRole('super_admin'),
            'metrics' => [
                [
                    'label' => 'Visiteurs actifs',
                    'value' => $onlineVisitors,
                    'detail' => 'sessions authentifiées + visiteurs consentis · 5 min',
                    'tone' => 'emerald',
                    'icon' => 'users',
                ],
                [
                    'label' => 'Comptes en ligne',
                    'value' => $onlineAccounts,
                    'detail' => 'comptes authentifiés actifs · 5 min',
                    'tone' => 'sky',
                    'icon' => 'user-group',
                ],
                [
                    'label' => 'Visiteurs pseudonymisés',
                    'value' => $uniqueVisitors,
                    'detail' => 'sur '.$period.' · consentement analytique',
                    'tone' => 'violet',
                    'icon' => 'finger-print',
                    'comparison' => $this->comparison($uniqueVisitors, $previousUniqueVisitors),
                ],
                [
                    'label' => 'Pages consultées',
                    'value' => $pageViewCount,
                    'detail' => 'sur '.$period.' · '.$this->plural($pageViewCount, 'vue'),
                    'tone' => 'blue',
                    'icon' => 'eye',
                    'comparison' => $this->comparison($pageViewCount, $previousPageViewCount),
                ],
                [
                    'label' => 'Actions suivies',
                    'value' => $userActionCount,
                    'detail' => 'actions des membres et visiteurs consentis',
                    'tone' => 'amber',
                    'icon' => 'bolt',
                    'comparison' => $this->comparison($userActionCount, $previousUserActionCount),
                ],
            ],
            'activityHistory' => $this->activityHistory(clone $events, $period, $periodStart, $now),
            'platforms' => $this->breakdown(clone $pageViews, 'platform'),
            'devices' => $this->breakdown(clone $pageViews, 'device_type'),
            'sources' => $this->breakdown(clone $pageViews, 'traffic_source'),
            'socialNetworks' => $this->breakdown(
                (clone $pageViews)->where('traffic_source', 'social'),
                'social_network',
            ),
            'topPages' => $this->topPages(clone $pageViews, $pageViewCount),
            'activePages' => $this->activePages(clone $presenceWindow),
            'eventFilter' => $eventFilter,
            'eventFilterOptions' => self::EVENT_LABELS,
            'eventSearch' => $eventSearch,
            'recentEventCount' => $recentEventCount,
            'hasMoreRecentEvents' => $recentEventCount > $eventLimit && $eventLimit < 120,
            'recentEvents' => $this->recentEvents($filteredRecentEvents, $eventLimit),
            'onlinePresence' => (clone $presenceWindow)
                ->with('user.media')
                ->latest('last_seen_at')
                ->limit(12)
                ->get(),
            'funnel' => [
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
            ],
        ];
    }

    public function exportCsv(
        User $viewer,
        string $period = '30d',
        string $eventFilter = 'all',
        string $eventSearch = '',
    ): StreamedResponse {
        if (! array_key_exists($period, self::PERIOD_LABELS)) {
            $period = '30d';
        }

        $now = CarbonImmutable::now();
        $viewerScope = $this->viewerScope($viewer);
        $events = $this->filterEvents(
            $this->eventsQuery($viewerScope, $this->periodStart($period, $now), $now),
            $eventFilter,
            $eventSearch,
        )->select([
            'created_at',
            'event',
            'route_name',
            'device_type',
            'platform',
            'traffic_source',
            'social_network',
            'http_method',
            'status_code',
        ])->orderBy('created_at')->orderBy('id');

        return response()->streamDownload(function () use ($events): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                return;
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'date_utc',
                'event',
                'route',
                'device',
                'platform',
                'source',
                'social_network',
                'http_method',
                'status_code',
            ]);

            foreach ($events->cursor() as $event) {
                fputcsv($stream, [
                    CarbonImmutable::parse((string) $event->getRawOriginal('created_at'))->utc()->toIso8601String(),
                    $this->safeCsvCell($event->event),
                    $this->safeCsvCell($event->route_name),
                    $this->safeCsvCell($event->device_type),
                    $this->safeCsvCell($event->platform),
                    $this->safeCsvCell($event->traffic_source),
                    $this->safeCsvCell($event->social_network),
                    $this->safeCsvCell($event->http_method),
                    $event->status_code,
                ]);
            }

            fclose($stream);
        }, 'gaudev-analytics-'.$period.'-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function periodStart(string $period, CarbonImmutable $now): CarbonImmutable
    {
        return match ($period) {
            '24h' => $now->subDay(),
            '7d' => $now->subDays(7)->startOfDay(),
            '90d' => $now->subDays(89)->startOfDay(),
            default => $now->subDays(29)->startOfDay(),
        };
    }

    /**
     * @return array{is_global: bool, formation_ids: list<string>, module_ids: list<string>, learner_ids: list<string>}
     */
    private function viewerScope(User $viewer): array
    {
        $isGlobal = $viewer->hasAnyRole(['super_admin', 'admin', 'Manager']);

        if ($isGlobal) {
            return [
                'is_global' => true,
                'formation_ids' => [],
                'module_ids' => [],
                'learner_ids' => [],
            ];
        }

        $formationIds = Formation::query()
            ->where('user_id', $viewer->getKey())
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->all();

        return [
            'is_global' => false,
            'formation_ids' => array_values($formationIds),
            'module_ids' => array_values(FormationModule::query()
                ->whereIn('formation_id', $formationIds)
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all()),
            'learner_ids' => array_values(FormationRegistration::query()
                ->whereIn('formation_id', $formationIds)
                ->withActiveAccess()
                ->distinct()
                ->pluck('user_id')
                ->map(fn ($id): string => (string) $id)
                ->all()),
        ];
    }

    /**
     * @param  array{is_global: bool, formation_ids: list<string>, module_ids: list<string>, learner_ids: list<string>}  $viewerScope
     * @return Builder<PortfolioAnalyticsEvent>
     */
    private function eventsQuery(
        array $viewerScope,
        CarbonImmutable $start,
        CarbonImmutable $end,
        bool $includeEnd = true,
    ): Builder {
        $events = PortfolioAnalyticsEvent::query()
            ->where('created_at', '>=', $start);

        $includeEnd
            ? $events->where('created_at', '<=', $end)
            : $events->where('created_at', '<', $end);

        if (! $viewerScope['is_global']) {
            $this->scopeEventsToTrainer($events, $viewerScope['formation_ids'], $viewerScope['module_ids']);
        }

        return $events;
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return Builder<PortfolioAnalyticsEvent>
     */
    private function filterEvents(Builder $events, string $eventFilter, string $eventSearch): Builder
    {
        $eventFilter = array_key_exists($eventFilter, self::EVENT_LABELS) ? $eventFilter : 'all';
        $eventSearch = mb_substr(trim($eventSearch), 0, 80);

        if ($eventFilter !== 'all') {
            $events->where('event', $eventFilter);
        } else {
            $events->whereIn('event', array_keys(array_filter(
                self::EVENT_LABELS,
                fn (string $key): bool => $key !== 'all',
                ARRAY_FILTER_USE_KEY,
            )));
        }

        if ($eventSearch !== '') {
            $pattern = '%'.mb_strtolower($eventSearch).'%';
            $events->where(function (Builder $search) use ($pattern): void {
                foreach (['event', 'route_name', 'subject_type', 'action_name'] as $column) {
                    $search->orWhereRaw('LOWER('.$column.') LIKE ?', [$pattern]);
                }
            });
        }

        return $events;
    }

    /** @return array{direction: 'up'|'down'|'stable'|'new', label: string, previous: int, percentage: ?float} */
    private function comparison(int $current, int $previous): array
    {
        if ($previous === 0) {
            return [
                'direction' => $current === 0 ? 'stable' : 'new',
                'label' => $current === 0 ? 'Stable' : 'Nouvelle activité',
                'previous' => 0,
                'percentage' => null,
            ];
        }

        $change = round(($current - $previous) / $previous * 100, 1);

        return [
            'direction' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'stable'),
            'label' => ($change > 0 ? '+' : '').number_format($change, 1, ',', ' ').' %',
            'previous' => $previous,
            'percentage' => $change,
        ];
    }

    /**
     * @param  Builder<PortfolioAnalyticsPresence>  $presence
     * @return list<array{route: string, visitors: int}>
     */
    private function activePages(Builder $presence): array
    {
        return array_values($presence
            ->whereNotNull('route_name')
            ->select('route_name')
            ->selectRaw('COUNT(*) as visitors')
            ->groupBy('route_name')
            ->orderByDesc('visitors')
            ->limit(8)
            ->get()
            ->map(fn (PortfolioAnalyticsPresence $page): array => [
                'route' => (string) $page->getAttribute('route_name'),
                'visitors' => (int) $page->getAttribute('visitors'),
            ])
            ->all());
    }

    private function safeCsvCell(?string $value): string
    {
        $value = trim((string) $value);

        return preg_match('/^[=+@\-\t\r]/u', $value) === 1 ? "'".$value : $value;
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $query
     * @param  list<string>  $formationIds
     * @param  list<string>  $moduleIds
     * @return Builder<PortfolioAnalyticsEvent>
     */
    private function scopeEventsToTrainer(Builder $query, array $formationIds, array $moduleIds): Builder
    {
        return $query->where(function (Builder $scope) use ($formationIds, $moduleIds): void {
            $scope->whereRaw('1 = 0');

            if ($formationIds !== []) {
                $scope->orWhere(fn (Builder $formationEvents): Builder => $formationEvents
                    ->where('subject_type', 'Formation')
                    ->whereIn('subject_id', $formationIds));
            }

            if ($moduleIds !== []) {
                $scope->orWhere(fn (Builder $moduleEvents): Builder => $moduleEvents
                    ->where('subject_type', 'FormationModule')
                    ->whereIn('subject_id', $moduleIds));
            }

        });
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return list<array{label: string, views: int, actions: int, title: string}>
     */
    private function activityHistory(Builder $events, string $period, CarbonImmutable $periodStart, CarbonImmutable $now): array
    {
        $isHourly = $period === '24h';
        $format = $isHourly ? '%Y-%m-%d %H:00:00' : '%Y-%m-%d';
        $driver = $events->getConnection()->getDriverName();
        $bucketExpression = match ($driver) {
            'sqlite' => "strftime('{$format}', created_at)",
            'pgsql' => $isHourly
                ? "TO_CHAR(created_at, 'YYYY-MM-DD HH24:00:00')"
                : "TO_CHAR(created_at, 'YYYY-MM-DD')",
            default => "DATE_FORMAT(created_at, '{$format}')",
        };

        $counts = $events
            ->whereIn('event', ['page_view', 'user_action'])
            ->selectRaw("{$bucketExpression} as activity_bucket")
            ->selectRaw("SUM(CASE WHEN event = 'page_view' THEN 1 ELSE 0 END) as page_views")
            ->selectRaw("SUM(CASE WHEN event = 'user_action' THEN 1 ELSE 0 END) as user_actions")
            ->groupBy('activity_bucket')
            ->get()
            ->keyBy('activity_bucket');

        $buckets = [];
        $bucket = $isHourly ? $periodStart->startOfHour() : $periodStart->startOfDay();
        $lastBucket = $isHourly ? $now->startOfHour() : $now->startOfDay();

        while ($bucket->lessThanOrEqualTo($lastBucket)) {
            $key = $bucket->format($isHourly ? 'Y-m-d H:00:00' : 'Y-m-d');
            $count = $counts->get($key);
            $views = (int) ($count?->page_views ?? 0);
            $actions = (int) ($count?->user_actions ?? 0);
            $buckets[] = [
                'label' => $isHourly ? $bucket->format('H\\h') : $bucket->translatedFormat('d M'),
                'views' => $views,
                'actions' => $actions,
                'title' => $bucket->translatedFormat('d M Y').': '.$views.' vues · '.$actions.' actions',
            ];
            $bucket = $isHourly ? $bucket->addHour() : $bucket->addDay();
        }

        return $buckets;
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $query
     * @return list<array{label: string, count: int, visitors: int, percentage: float}>
     */
    private function breakdown(Builder $query, string $column): array
    {
        if (! in_array($column, ['platform', 'device_type', 'traffic_source', 'social_network'], true)) {
            return [];
        }

        $dimensionQuery = (clone $query)->whereNotNull($column);
        $total = (int) (clone $dimensionQuery)->count();
        $rows = $dimensionQuery
            ->select($column.' as dimension')
            ->selectRaw('COUNT(*) as aggregate, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy($column)
            ->orderByDesc('aggregate')
            ->limit(10)
            ->get();

        return $rows
            ->map(fn (object $row): array => [
                'label' => self::DIMENSION_LABELS[$row->dimension] ?? ucfirst((string) $row->dimension),
                'count' => (int) $row->aggregate,
                'visitors' => (int) $row->visitors,
                'percentage' => $total > 0 ? round((int) $row->aggregate / $total * 100, 1) : 0.0,
            ])
            ->all();
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $pageViews
     * @return list<array{route: string, views: int, visitors: int, percentage: float}>
     */
    private function topPages(Builder $pageViews, int $totalPageViews): array
    {
        return array_values($pageViews
            ->whereNotNull('route_name')
            ->select('route_name')
            ->selectRaw('COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('route_name')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn (object $event): array => [
                'route' => (string) $event->route_name,
                'views' => (int) $event->getAttribute('views'),
                'visitors' => (int) $event->getAttribute('visitors'),
                'percentage' => $totalPageViews > 0
                    ? round((int) $event->getAttribute('views') / $totalPageViews * 100, 1)
                    : 0.0,
            ])
            ->all());
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return Collection<int, PortfolioAnalyticsEvent>
     */
    private function recentEvents(Builder $events, int $limit): Collection
    {
        return $events
            ->with('user:id,name,first_name,last_name')
            ->latest('created_at')
            ->limit($limit)
            ->get([
                'id',
                'user_id',
                'event',
                'route_name',
                'subject_type',
                'subject_id',
                'platform',
                'device_type',
                'traffic_source',
                'social_network',
                'http_method',
                'status_code',
                'account_hash',
                'action_name',
                'created_at',
            ]);
    }

    private function plural(int $count, string $word): string
    {
        return $count === 1 ? $word : $word.'s';
    }
}
