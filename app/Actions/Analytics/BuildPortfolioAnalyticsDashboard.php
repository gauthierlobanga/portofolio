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

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $viewer, string $period = '30d'): array
    {
        if (! array_key_exists($period, self::PERIOD_LABELS)) {
            $period = '30d';
        }

        $now = CarbonImmutable::now();
        $periodStart = match ($period) {
            '24h' => $now->subDay(),
            '7d' => $now->subDays(7)->startOfDay(),
            '90d' => $now->subDays(89)->startOfDay(),
            default => $now->subDays(29)->startOfDay(),
        };
        $isGlobalViewer = $viewer->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $formationIds = [];
        $moduleIds = [];
        $learnerIds = [];

        if (! $isGlobalViewer) {
            $formationIds = Formation::query()
                ->where('user_id', $viewer->getKey())
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();
            $moduleIds = FormationModule::query()
                ->whereIn('formation_id', $formationIds)
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();
            $learnerIds = FormationRegistration::query()
                ->whereIn('formation_id', $formationIds)
                ->withActiveAccess()
                ->distinct()
                ->pluck('user_id')
                ->map(fn ($id): string => (string) $id)
                ->all();
        }

        $events = PortfolioAnalyticsEvent::query()
            ->whereBetween('created_at', [$periodStart, $now]);

        if (! $isGlobalViewer) {
            $this->scopeEventsToTrainer($events, $formationIds, $moduleIds);
        }

        $pageViews = (clone $events)->where('event', 'page_view');
        $presenceWindow = PortfolioAnalyticsPresence::query()
            ->where('last_seen_at', '>=', $now->subMinutes(5));

        if (! $isGlobalViewer) {
            $learnerIds === []
                ? $presenceWindow->whereRaw('1 = 0')
                : $presenceWindow->whereIn('user_id', $learnerIds);
        }

        $onlineVisitors = (clone $presenceWindow)->count();
        $onlineAccounts = (clone $presenceWindow)->whereNotNull('user_id')->distinct()->count('user_id');
        $pageViewCount = (clone $pageViews)->count();
        $uniqueVisitors = (clone $events)->distinct()->count('visitor_id');
        $userActionCount = (clone $events)->where('event', 'user_action')->count();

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
            'refreshedAt' => $now->locale('fr')->translatedFormat('d M Y · H:i'),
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
                ],
                [
                    'label' => 'Pages consultées',
                    'value' => $pageViewCount,
                    'detail' => 'sur '.$period.' · '.$this->plural($pageViewCount, 'vue'),
                    'tone' => 'blue',
                    'icon' => 'eye',
                ],
                [
                    'label' => 'Actions suivies',
                    'value' => $userActionCount,
                    'detail' => 'actions des membres et visiteurs consentis',
                    'tone' => 'amber',
                    'icon' => 'bolt',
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
            'topPages' => $this->topPages(clone $pageViews),
            'recentEvents' => $this->recentEvents(clone $events),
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
                'label' => $isHourly ? $bucket->format('H\\h') : $bucket->locale('fr')->translatedFormat('d M'),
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

        $rows = $query
            ->whereNotNull($column)
            ->select($column.' as dimension')
            ->selectRaw('COUNT(*) as aggregate, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy($column)
            ->orderByDesc('aggregate')
            ->limit(10)
            ->get();
        $total = (int) $rows->sum('aggregate');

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
     * @return list<array{route: string, views: int, visitors: int}>
     */
    private function topPages(Builder $pageViews): array
    {
        return $pageViews
            ->whereNotNull('route_name')
            ->select('route_name')
            ->selectRaw('COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('route_name')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn (object $event): array => [
                'route' => (string) $event->route_name,
                'views' => (int) $event->views,
                'visitors' => (int) $event->visitors,
            ])
            ->all();
    }

    /**
     * @param  Builder<PortfolioAnalyticsEvent>  $events
     * @return Collection<int, PortfolioAnalyticsEvent>
     */
    private function recentEvents(Builder $events): Collection
    {
        return $events
            ->whereIn('event', ['page_view', 'user_action', 'formation_registration', 'module_completed', 'search', 'contact_submitted', 'assistant_question'])
            ->with('user:id,name,first_name,last_name')
            ->latest('created_at')
            ->limit(24)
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
