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
        'chrome' => 'Chrome',
        'desktop' => 'Ordinateur',
        'direct' => 'Accès direct',
        'edge' => 'Microsoft Edge',
        'firefox' => 'Firefox',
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
        'opera' => 'Opera',
        'pinterest' => 'Pinterest',
        'reddit' => 'Reddit',
        'referral' => 'Sites référents',
        'search' => 'Moteurs de recherche',
        'safari' => 'Safari',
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

    /** @var array<string, string> */
    private const KEY_EVENT_LABELS = [
        'contact_submitted' => 'Contacts envoyés',
        'formation_registration' => 'Demandes de formation',
        'module_completed' => 'Modules terminés',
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
        string $failedEventSearch = '',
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
        $failedEventSearch = mb_substr(trim($failedEventSearch), 0, 80);
        $eventLimit = max(24, min($eventLimit, 120));
        $filteredRecentEvents = $this->filterEvents(clone $events, $eventFilter, $eventSearch);
        $recentEventCount = (clone $filteredRecentEvents)->count();

        $pageViews = (clone $events)->where('event', 'page_view');
        $performance = $this->performanceSummary(clone $events);
        $failedEventCount = (clone $events)->where('status_code', '>=', 400)->count();
        $filteredFailedEventQuery = $this->failedEventsQuery(clone $events, $failedEventSearch);
        $filteredFailedEventCount = (clone $filteredFailedEventQuery)->count();
        $filteredFailedEvents = $this->failedEvents($filteredFailedEventQuery);
        $presenceWindow = PortfolioAnalyticsPresence::query()
            ->where('last_seen_at', '>=', $now->subMinutes(5));
        $realtimePresenceWindow = PortfolioAnalyticsPresence::query()
            ->where('last_seen_at', '>=', $now->subMinutes(30));

        if (! $isGlobalViewer) {
            $viewerScope['learner_ids'] === []
                ? $presenceWindow->whereRaw('1 = 0')
                : $presenceWindow->whereIn('user_id', $viewerScope['learner_ids']);
            $viewerScope['learner_ids'] === []
                ? $realtimePresenceWindow->whereRaw('1 = 0')
                : $realtimePresenceWindow->whereIn('user_id', $viewerScope['learner_ids']);
        }

        $onlineVisitors = (clone $presenceWindow)->count();
        $activeVisitorsLast30Minutes = (clone $realtimePresenceWindow)->count();
        $activeAccountsLast30Minutes = (clone $realtimePresenceWindow)->whereNotNull('user_id')->distinct()->count('user_id');
        $pageViewCount = (clone $pageViews)->count();
        $uniqueVisitors = (clone $events)->distinct()->count('visitor_id');
        $eventCount = (clone $events)->count();
        $userActionCount = (clone $events)->where('event', 'user_action')->count();
        $periodPageVisitorCount = (clone $pageViews)->distinct()->count('visitor_id');
        $previouslySeenPageVisitorCount = PortfolioAnalyticsEvent::query()
            ->where('event', 'page_view')
            ->where('created_at', '>=', $now->subDays(90))
            ->where('created_at', '<', $periodStart)
            ->whereIn('visitor_id', (clone $pageViews)->select('visitor_id')->distinct())
            ->distinct()
            ->count('visitor_id');
        $newPageVisitorCount = max(0, $periodPageVisitorCount - $previouslySeenPageVisitorCount);
        $previousPageViewCount = (clone $previousEvents)->where('event', 'page_view')->count();
        $previousUniqueVisitors = (clone $previousEvents)->distinct()->count('visitor_id');
        $previousEventCount = (clone $previousEvents)->count();
        $realtimePageViews = (clone $pageViews)->where('created_at', '>=', $now->subMinutes(30));
        $pageViewsLast30Minutes = (clone $realtimePageViews)->count();
        $eventBreakdown = $this->eventBreakdown(clone $events);
        $keyEventCount = (clone $events)
            ->whereIn('event', array_keys(self::KEY_EVENT_LABELS))
            ->count();
        $convertedVisitorCount = (clone $events)
            ->whereIn('event', array_keys(self::KEY_EVENT_LABELS))
            ->whereIn('visitor_id', (clone $pageViews)->select('visitor_id')->distinct())
            ->distinct()
            ->count('visitor_id');
        $conversionSummary = [
            'total_visitors' => $periodPageVisitorCount,
            'converted_visitors' => $convertedVisitorCount,
            'other_visitors' => max(0, $periodPageVisitorCount - $convertedVisitorCount),
            'rate' => $periodPageVisitorCount > 0
                ? round($convertedVisitorCount / $periodPageVisitorCount * 100, 1)
                : 0.0,
        ];
        $keyEventSources = $this->keyEventSources(clone $events, $keyEventCount);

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
                    'detail' => 'comptes connectés + visiteurs consentis · 5 min',
                    'tone' => 'emerald',
                    'icon' => 'users',
                ],
                [
                    'label' => 'Visiteurs pseudonymisés',
                    'value' => $uniqueVisitors,
                    'detail' => 'sur '.mb_strtolower(self::PERIOD_LABELS[$period]).' · consentement analytique',
                    'tone' => 'violet',
                    'icon' => 'finger-print',
                    'comparison' => $this->comparison($uniqueVisitors, $previousUniqueVisitors),
                ],
                [
                    'label' => 'Nouveaux visiteurs',
                    'value' => $newPageVisitorCount,
                    'detail' => 'première page vue observée · '.$period,
                    'tone' => 'sky',
                    'icon' => 'user-plus',
                ],
                [
                    'label' => 'Pages consultées',
                    'value' => $pageViewCount,
                    'detail' => 'sur '.mb_strtolower(self::PERIOD_LABELS[$period]).' · '.$this->plural($pageViewCount, 'vue'),
                    'tone' => 'blue',
                    'icon' => 'eye',
                    'comparison' => $this->comparison($pageViewCount, $previousPageViewCount),
                ],
                [
                    'label' => 'Événements mesurés',
                    'value' => $eventCount,
                    'detail' => $userActionCount.' actions · '.$keyEventCount.' événements clés',
                    'tone' => 'amber',
                    'icon' => 'bolt',
                    'comparison' => $this->comparison($eventCount, $previousEventCount),
                ],
                [
                    'label' => 'Événements clés',
                    'value' => $keyEventCount,
                    'detail' => 'contacts · inscriptions · modules terminés',
                    'tone' => 'violet',
                    'icon' => 'star',
                ],
            ],
            'visitorCohorts' => [
                'new' => $newPageVisitorCount,
                'returning' => $previouslySeenPageVisitorCount,
                'total' => $periodPageVisitorCount,
                'new_percentage' => $periodPageVisitorCount > 0
                    ? round($newPageVisitorCount / $periodPageVisitorCount * 100, 1)
                    : 0.0,
                'returning_percentage' => $periodPageVisitorCount > 0
                    ? round($previouslySeenPageVisitorCount / $periodPageVisitorCount * 100, 1)
                    : 0.0,
            ],
            'activeVisitorsLast30Minutes' => $activeVisitorsLast30Minutes,
            'activeAccountsLast30Minutes' => $activeAccountsLast30Minutes,
            'pageViewsLast30Minutes' => $pageViewsLast30Minutes,
            'realtimeHistory' => $this->realtimeHistory(
                clone $realtimePageViews,
                $now->subMinutes(29)->startOfMinute(),
                $now,
            ),
            'realtimePages' => $this->topPages(clone $realtimePageViews, $pageViewsLast30Minutes),
            'activityHistory' => $this->activityHistory(clone $events, $period, $periodStart, $now),
            'platforms' => $this->breakdown(clone $pageViews, 'platform'),
            'devices' => $this->breakdown(clone $pageViews, 'device_type'),
            'browsers' => $this->breakdown(clone $pageViews, 'browser'),
            'sources' => $this->breakdown(clone $pageViews, 'traffic_source'),
            'sourceMediums' => $this->sourceMediums(clone $pageViews, $pageViewCount),
            'eventBreakdown' => $eventBreakdown,
            'conversionSummary' => $conversionSummary,
            'keyEventSources' => $keyEventSources,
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
            'failedEventCount' => $failedEventCount,
            'failedEventSearch' => $failedEventSearch,
            'failedEventResultCount' => $filteredFailedEventCount,
            'failedEvents' => $filteredFailedEvents,
            'performance' => $performance,
            'insights' => $this->insights($performance, $failedEventCount),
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
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return array{
     *     samples: int,
     *     devices: list<array{key: string, label: string, samples: int, load_ms: ?int, fcp_ms: ?int, lcp_ms: ?int, interaction_ms: ?int, cls: ?float}>,
     *     seo: array{score: ?float, samples: int, signals: list<array{key: string, label: string, rate: float}>}
     * }
     */
    private function performanceSummary(Builder $events): array
    {
        $measurements = [
            'desktop' => $this->emptyDevicePerformanceMeasurements(),
            'tablet' => $this->emptyDevicePerformanceMeasurements(),
            'mobile' => $this->emptyDevicePerformanceMeasurements(),
        ];
        $seoSignalCounts = [
            'seo_title' => 0,
            'seo_description' => 0,
            'seo_canonical' => 0,
            'seo_h1' => 0,
            'seo_open_graph' => 0,
            'seo_indexable' => 0,
        ];
        $seoLabels = [
            'seo_title' => 'Titre',
            'seo_description' => 'Description',
            'seo_canonical' => 'URL canonique',
            'seo_h1' => 'Un titre H1',
            'seo_open_graph' => 'Open Graph',
            'seo_indexable' => 'Meta robots sans noindex',
        ];
        $seoSampleCount = 0;
        $seoScoreTotal = 0;
        $sampleCount = 0;

        $events->where('event', 'page_performance')
            ->latest('created_at')
            ->limit(5000)
            ->get(['device_type', 'metadata'])
            ->each(function (PortfolioAnalyticsEvent $event) use (&$measurements, &$sampleCount, &$seoSignalCounts, &$seoSampleCount, &$seoScoreTotal): void {
                $metadata = $event->getAttribute('metadata');

                if (! is_array($metadata)) {
                    return;
                }

                $deviceType = in_array($event->device_type, ['desktop', 'tablet', 'mobile'], true)
                    ? $event->device_type
                    : null;

                if ($deviceType !== null) {
                    $sampleCount++;
                    foreach (['load_ms', 'fcp_ms', 'lcp_ms', 'interaction_ms'] as $metric) {
                        if (is_numeric($metadata[$metric] ?? null)) {
                            $measurements[$deviceType][$metric][] = (int) $metadata[$metric];
                        }
                    }

                    if (is_numeric($metadata['cls_milli'] ?? null)) {
                        $measurements[$deviceType]['cls_milli'][] = (int) $metadata['cls_milli'];
                    }
                }

                if (($metadata['seo_scope'] ?? null) === 'public' && is_numeric($metadata['seo_score'] ?? null)) {
                    $seoSampleCount++;
                    $seoScoreTotal += (int) $metadata['seo_score'];
                    foreach (array_keys($seoSignalCounts) as $signal) {
                        $seoSignalCounts[$signal] += (int) (($metadata[$signal] ?? 0) === 1 || ($metadata[$signal] ?? null) === '1');
                    }
                }
            });

        $deviceLabels = [
            'desktop' => 'Ordinateur',
            'tablet' => 'Tablette',
            'mobile' => 'Mobile',
        ];
        $devices = [];

        foreach ($deviceLabels as $key => $label) {
            $loadMeasurements = $measurements[$key]['load_ms'];
            $clsP75 = $this->percentile($measurements[$key]['cls_milli']);
            $devices[] = [
                'key' => $key,
                'label' => $label,
                'samples' => count($loadMeasurements),
                'load_ms' => $this->percentile($loadMeasurements),
                'fcp_ms' => $this->percentile($measurements[$key]['fcp_ms']),
                'lcp_ms' => $this->percentile($measurements[$key]['lcp_ms']),
                'interaction_ms' => $this->percentile($measurements[$key]['interaction_ms']),
                'cls' => $clsP75 !== null
                    ? round($clsP75 / 1000, 3)
                    : null,
            ];
        }

        return [
            'samples' => $sampleCount,
            'devices' => $devices,
            'seo' => [
                'score' => $seoSampleCount > 0 ? round($seoScoreTotal / $seoSampleCount, 1) : null,
                'samples' => $seoSampleCount,
                'signals' => array_map(fn (string $key, int $count): array => [
                    'key' => $key,
                    'label' => $seoLabels[$key],
                    'rate' => $seoSampleCount > 0 ? round($count / $seoSampleCount * 100, 1) : 0.0,
                ], array_keys($seoSignalCounts), array_values($seoSignalCounts)),
            ],
        ];
    }

    /**
     * @return array{load_ms: list<int>, fcp_ms: list<int>, lcp_ms: list<int>, interaction_ms: list<int>, cls_milli: list<int>}
     */
    private function emptyDevicePerformanceMeasurements(): array
    {
        return [
            'load_ms' => [],
            'fcp_ms' => [],
            'lcp_ms' => [],
            'interaction_ms' => [],
            'cls_milli' => [],
        ];
    }

    /** @param  list<int>  $values */
    private function percentile(array $values): ?int
    {
        if ($values === []) {
            return null;
        }

        sort($values);
        $index = max(0, (int) ceil(count($values) * 0.75) - 1);

        return $values[$index];
    }

    /**
     * @param  array{samples: int, devices: list<array{key: string, label: string, samples: int, load_ms: ?int, fcp_ms: ?int, lcp_ms: ?int, interaction_ms: ?int, cls: ?float}>, seo: array{score: ?float, samples: int, signals: list<array{key: string, label: string, rate: float}>}}  $performance
     * @return list<array{title: string, detail: string, tone: string}>
     */
    private function insights(array $performance, int $failedEventCount): array
    {
        $insights = [];

        if ($failedEventCount > 0) {
            $insights[] = [
                'title' => $failedEventCount.' événement(s) HTTP en échec',
                'detail' => 'Ouvrez le tableau des échecs et comparez les codes et horaires avec les journaux Laravel.',
                'tone' => 'rose',
            ];
        }

        $mobile = collect($performance['devices'])->firstWhere('key', 'mobile');
        $desktop = collect($performance['devices'])->firstWhere('key', 'desktop');

        if (($mobile['lcp_ms'] ?? null) !== null && ($desktop['lcp_ms'] ?? null) !== null) {
            $mobileLcp = (int) $mobile['lcp_ms'];
            $desktopLcp = max(1, (int) $desktop['lcp_ms']);
            $difference = round(($mobileLcp - $desktopLcp) / $desktopLcp * 100);

            if ($difference >= 25) {
                $insights[] = [
                    'title' => 'Le chargement mobile est plus lent',
                    'detail' => 'Le LCP p75 mobile dépasse celui du desktop de '.$difference.' %. Priorisez les médias et scripts chargés sur mobile.',
                    'tone' => 'amber',
                ];
            }
        }

        if (($performance['seo']['score'] ?? null) !== null) {
            $insights[] = [
                'title' => 'Signaux SEO techniques mesurés',
                'detail' => number_format((float) $performance['seo']['score'], 1, ',', ' ').' sur 6 signaux présents en moyenne sur '.$performance['seo']['samples'].' page(s).',
                'tone' => 'sky',
            ];
        }

        if ($insights === []) {
            $insights[] = [
                'title' => 'Les premières mesures arrivent après consentement',
                'detail' => 'Les tendances de vitesse et les signaux SEO s’afficheront quand des visites analytiques auront été mesurées.',
                'tone' => 'emerald',
            ];
        }

        return array_slice($insights, 0, 4);
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return Builder<PortfolioAnalyticsEvent>
     */
    private function failedEventsQuery(Builder $events, string $search): Builder
    {
        $query = $events->where('status_code', '>=', 400);

        if ($search !== '') {
            $query->where(function (Builder $failure) use ($search): void {
                $failure->where('route_name', 'like', '%'.$search.'%')
                    ->orWhere('http_method', 'like', '%'.$search.'%');

                if (is_numeric($search)) {
                    $failure->orWhere('status_code', (int) $search);
                }
            });
        }

        return $query;
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $query
     * @return Collection<int, PortfolioAnalyticsEvent>
     */
    private function failedEvents(Builder $query): Collection
    {
        return $query
            ->latest('created_at')
            ->limit(12)
            ->get(['id', 'event', 'route_name', 'http_method', 'status_code', 'created_at'])
            ->map(function (PortfolioAnalyticsEvent $event): PortfolioAnalyticsEvent {
                $event->setAttribute('failure_cause', $this->failureCause((int) $event->status_code));

                return $event;
            });
    }

    private function failureCause(int $statusCode): string
    {
        return match (true) {
            $statusCode === 401 || $statusCode === 403 => 'Accès refusé ou session expirée.',
            $statusCode === 404 => 'Page ou ressource introuvable.',
            $statusCode === 419 => 'Session ou jeton CSRF expiré.',
            $statusCode === 422 => 'Données envoyées non valides.',
            $statusCode === 429 => 'Limite de requêtes atteinte.',
            $statusCode >= 500 => 'Erreur serveur HTTP. Vérifier les journaux Laravel à cet horaire.',
            default => 'Réponse HTTP en échec; vérifier le code et les journaux associés.',
        };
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
        $driver = $this->databaseDriver($events);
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
            $views = $count instanceof PortfolioAnalyticsEvent ? (int) $count->getAttribute('page_views') : 0;
            $actions = $count instanceof PortfolioAnalyticsEvent ? (int) $count->getAttribute('user_actions') : 0;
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
     * @return list<array{key: string, label: string, count: int, visitors: int, percentage: float}>
     */
    private function breakdown(Builder $query, string $column): array
    {
        if (! in_array($column, ['platform', 'device_type', 'browser', 'traffic_source', 'social_network'], true)) {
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

        return array_values($rows
            ->map(function (PortfolioAnalyticsEvent $row) use ($total): array {
                $dimension = (string) $row->getAttribute('dimension');
                $aggregate = (int) $row->getAttribute('aggregate');

                return [
                    'key' => $dimension,
                    'label' => self::DIMENSION_LABELS[$dimension] ?? ucfirst($dimension),
                    'count' => $aggregate,
                    'visitors' => (int) $row->getAttribute('visitors'),
                    'percentage' => $total > 0 ? round($aggregate / $total * 100, 1) : 0.0,
                ];
            })
            ->all());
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
     * @param  Builder<PortfolioAnalyticsEvent>  $pageViews
     * @return list<array{label: string, source: string, medium: string, views: int, visitors: int, percentage: float}>
     */
    private function sourceMediums(Builder $pageViews, int $totalPageViews): array
    {
        $rows = $pageViews
            ->select(['traffic_source', 'social_network'])
            ->selectRaw('COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('traffic_source', 'social_network')
            ->orderByDesc('views')
            ->limit(8)
            ->get();

        return array_values($rows
            ->map(function (PortfolioAnalyticsEvent $row) use ($totalPageViews): array {
                $trafficSource = trim((string) $row->traffic_source) ?: 'other';
                $socialNetwork = trim((string) $row->social_network);
                $sourceKey = $socialNetwork !== '' ? $socialNetwork : $trafficSource;
                $source = self::DIMENSION_LABELS[$sourceKey] ?? ucfirst(str_replace('_', ' ', $sourceKey));
                $medium = match ($trafficSource) {
                    'direct' => '(none)',
                    'search' => 'organic',
                    'social' => 'social',
                    'referral' => 'referral',
                    'internal' => 'internal',
                    default => 'other',
                };
                $views = (int) $row->getAttribute('views');

                return [
                    'label' => $source.' / '.$medium,
                    'source' => $source,
                    'medium' => $medium,
                    'views' => $views,
                    'visitors' => (int) $row->getAttribute('visitors'),
                    'percentage' => $totalPageViews > 0 ? round($views / $totalPageViews * 100, 1) : 0.0,
                ];
            })
            ->all());
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return list<array{label: string, events: int, visitors: int, percentage: float}>
     */
    private function keyEventSources(Builder $events, int $totalKeyEvents): array
    {
        $rows = $events
            ->whereIn('event', array_keys(self::KEY_EVENT_LABELS))
            ->select(['traffic_source', 'social_network'])
            ->selectRaw('COUNT(*) as aggregate, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('traffic_source', 'social_network')
            ->orderByDesc('aggregate')
            ->limit(6)
            ->get();

        return array_values($rows
            ->map(function (PortfolioAnalyticsEvent $row) use ($totalKeyEvents): array {
                $trafficSource = trim((string) $row->traffic_source) ?: 'other';
                $socialNetwork = trim((string) $row->social_network);
                $sourceKey = $socialNetwork !== '' ? $socialNetwork : $trafficSource;
                $sourceLabel = self::DIMENSION_LABELS[$sourceKey] ?? ucfirst(str_replace('_', ' ', $sourceKey));
                $eventCount = (int) $row->getAttribute('aggregate');

                return [
                    'label' => $sourceLabel,
                    'events' => $eventCount,
                    'visitors' => (int) $row->getAttribute('visitors'),
                    'percentage' => $totalKeyEvents > 0 ? round($eventCount / $totalKeyEvents * 100, 1) : 0.0,
                ];
            })
            ->all());
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return list<array{key: string, label: string, count: int, visitors: int, is_key_event: bool}>
     */
    private function eventBreakdown(Builder $events): array
    {
        $labels = [
            ...self::EVENT_LABELS,
            'page_performance' => 'Mesure de performance',
        ];
        $rows = $events
            ->select('event')
            ->selectRaw('COUNT(*) as aggregate, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('event')
            ->orderByDesc('aggregate')
            ->limit(8)
            ->get();

        return array_values($rows
            ->map(function (PortfolioAnalyticsEvent $row) use ($labels): array {
                $event = (string) $row->event;

                return [
                    'key' => $event,
                    'label' => $labels[$event] ?? ucfirst(str_replace('_', ' ', $event)),
                    'count' => (int) $row->getAttribute('aggregate'),
                    'visitors' => (int) $row->getAttribute('visitors'),
                    'is_key_event' => array_key_exists($event, self::KEY_EVENT_LABELS),
                ];
            })
            ->all());
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $pageViews
     * @return list<array{label: string, visitors: int, views: int, title: string}>
     */
    private function realtimeHistory(Builder $pageViews, CarbonImmutable $start, CarbonImmutable $now): array
    {
        $driver = $this->databaseDriver($pageViews);
        $bucketExpression = match ($driver) {
            'sqlite' => "strftime('%Y-%m-%d %H:%M:00', created_at)",
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM-DD HH24:MI:00')",
            default => "DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:00')",
        };
        $counts = $pageViews
            ->whereBetween('created_at', [$start, $now])
            ->selectRaw("{$bucketExpression} as activity_bucket")
            ->selectRaw('COUNT(*) as page_views, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('activity_bucket')
            ->get()
            ->keyBy('activity_bucket');
        $history = [];
        $minute = $start->startOfMinute();
        $lastMinute = $now->startOfMinute();

        while ($minute->lessThanOrEqualTo($lastMinute)) {
            $key = $minute->format('Y-m-d H:i:00');
            $count = $counts->get($key);
            $visitors = $count instanceof PortfolioAnalyticsEvent ? (int) $count->getAttribute('visitors') : 0;
            $views = $count instanceof PortfolioAnalyticsEvent ? (int) $count->getAttribute('page_views') : 0;

            $history[] = [
                'label' => $minute->format('H:i'),
                'visitors' => $visitors,
                'views' => $views,
                'title' => $minute->translatedFormat('d M Y · H:i').': '.$visitors.' visiteur(s) · '.$views.' vue(s)',
            ];
            $minute = $minute->addMinute();
        }

        return $history;
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     */
    private function databaseDriver(Builder $events): string
    {
        $connectionName = $events->getModel()->getConnectionName() ?? (string) config('database.default');

        return (string) config("database.connections.{$connectionName}.driver", 'mysql');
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
