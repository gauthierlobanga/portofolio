<x-filament-panels::page>
    @php
        $metricTones = [
            'emerald' => [
                'border' => 'border-emerald-200/70 dark:border-emerald-900/50',
                'icon' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300',
            ],
            'sky' => [
                'border' => 'border-sky-200/70 dark:border-sky-900/50',
                'icon' => 'bg-sky-100 text-sky-800 dark:bg-sky-400/10 dark:text-sky-300',
            ],
            'violet' => [
                'border' => 'border-violet-200/70 dark:border-violet-900/50',
                'icon' => 'bg-violet-100 text-violet-800 dark:bg-violet-400/10 dark:text-violet-300',
            ],
            'blue' => [
                'border' => 'border-blue-200/70 dark:border-blue-900/50',
                'icon' => 'bg-blue-100 text-blue-800 dark:bg-blue-400/10 dark:text-blue-300',
            ],
            'amber' => [
                'border' => 'border-amber-200/70 dark:border-amber-900/50',
                'icon' => 'bg-amber-100 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300',
            ],
        ];
        $eventLabels = [
            'page_view' => 'Page consultée',
            'user_action' => 'Action utilisateur',
            'formation_registration' => 'Demande de formation',
            'module_completed' => 'Module terminé',
            'search' => 'Recherche',
            'contact_submitted' => 'Contact envoyé',
            'assistant_question' => 'Question à l’assistant',
        ];
        $eventIcons = [
            'page_view' => 'heroicon-o-eye',
            'user_action' => 'heroicon-o-bolt',
            'formation_registration' => 'heroicon-o-academic-cap',
            'module_completed' => 'heroicon-o-check-circle',
            'search' => 'heroicon-o-magnifying-glass',
            'contact_submitted' => 'heroicon-o-envelope',
            'assistant_question' => 'heroicon-o-chat-bubble-left-right',
        ];
        $eventTones = [
            'page_view' =>
                'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-400/10 dark:text-sky-300 dark:ring-sky-400/20',
            'user_action' =>
                'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-400/10 dark:text-amber-300 dark:ring-amber-400/20',
            'formation_registration' =>
                'bg-violet-50 text-violet-700 ring-violet-200 dark:bg-violet-400/10 dark:text-violet-300 dark:ring-violet-400/20',
            'module_completed' =>
                'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/20',
            'search' =>
                'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-400/10 dark:text-blue-300 dark:ring-blue-400/20',
            'contact_submitted' =>
                'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-400/10 dark:text-rose-300 dark:ring-rose-400/20',
            'assistant_question' =>
                'bg-indigo-50 text-indigo-700 ring-indigo-200 dark:bg-indigo-400/10 dark:text-indigo-300 dark:ring-indigo-400/20',
        ];
        $analyticsSections = [
            [
                'key' => 'platforms',
                'title' => 'Systèmes d’exploitation',
                'description' => 'Plateforme détectée dans le navigateur',
                'items' => $platforms,
                'color' => 'bg-sky-500',
                'icon' => 'heroicon-o-globe-alt',
                'iconTone' => 'bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300',
            ],
            [
                'key' => 'devices',
                'title' => 'Types d’appareil',
                'description' => 'Mobile, tablette, ordinateur et robots',
                'items' => $devices,
                'color' => 'bg-violet-500',
                'icon' => 'heroicon-o-computer-desktop',
                'iconTone' => 'bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300',
            ],
            [
                'key' => 'social',
                'title' => 'Réseaux sociaux',
                'description' => 'Visites référées par réseau',
                'items' => $socialNetworks,
                'color' => 'bg-amber-500',
                'icon' => 'heroicon-o-share',
                'iconTone' => 'bg-amber-50 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300',
            ],
        ];
        $activityChartData = [
            'labels' => array_column($activityHistory, 'label'),
            'series' => [
                ['label' => 'Pages vues', 'data' => array_column($activityHistory, 'views'), 'color' => '#10b981'],
                [
                    'label' => 'Actions suivies',
                    'data' => array_column($activityHistory, 'actions'),
                    'color' => '#8b5cf6',
                ],
            ],
        ];
        $topPagesChartData = [
            'type' => 'bar',
            'labels' => array_column($topPages, 'route'),
            'series' => [
                [
                    'label' => 'Pages vues',
                    'data' => array_column($topPages, 'views'),
                    'visitors' => array_column($topPages, 'visitors'),
                    'percentages' => array_column($topPages, 'percentage'),
                    'color' => '#3b82f6',
                ],
            ],
        ];
        $sourceChartData = [
            'type' => 'bar',
            'labels' => array_column($sources, 'label'),
            'series' => [
                [
                    'label' => 'Pages vues',
                    'data' => array_column($sources, 'count'),
                    'visitors' => array_column($sources, 'visitors'),
                    'percentages' => array_column($sources, 'percentage'),
                    'color' => '#10b981',
                ],
            ],
        ];
        $browserPalette = [
            'chrome' => '#4285f4',
            'edge' => '#0078d4',
            'firefox' => '#ff7139',
            'safari' => '#0fb5ee',
            'opera' => '#ff1b2d',
            'other' => '#64748b',
        ];
        $browserColors = array_map(
            fn(array $browser): string => $browserPalette[$browser['key']] ?? $browserPalette['other'],
            $browsers,
        );
        $browserChartData = [
            'type' => 'bar',
            'orientation' => 'vertical',
            'labels' => array_column($browsers, 'label'),
            'series' => [
                [
                    'label' => 'Visites',
                    'data' => array_column($browsers, 'count'),
                    'percentages' => array_column($browsers, 'percentage'),
                    'colors' => $browserColors,
                    'valueLabels' => array_map(
                        fn(array $browser): string => number_format($browser['count'], 0, ',', ' '),
                        $browsers,
                    ),
                ],
            ],
        ];
        $browserPieChartData = [
            'type' => 'doughnut',
            'labels' => array_column($browsers, 'label'),
            'series' => [
                [
                    'label' => 'Visites',
                    'data' => array_column($browsers, 'count'),
                    'percentages' => array_column($browsers, 'percentage'),
                    'colors' => $browserColors,
                    'totalValue' => array_sum(array_column($browsers, 'count')),
                ],
            ],
        ];
        $measuredDevices = array_values(
            array_filter($performance['devices'], fn(array $device): bool => $device['load_ms'] !== null),
        );
        $realtimeChartData = [
            'labels' => array_column($realtimeHistory, 'label'),
            'series' => [
                ['label' => __('Visiteurs'), 'data' => array_column($realtimeHistory, 'visitors'), 'color' => '#10b981'],
                ['label' => __('Pages vues'), 'data' => array_column($realtimeHistory, 'views'), 'color' => '#3b82f6'],
            ],
        ];
        $visitorCohortChartData = [
            'type' => 'doughnut',
            'labels' => [__('Nouveaux'), __('Déjà observés')],
            'series' => [[
                'label' => 'Visiteurs',
                'data' => [$visitorCohorts['new'], $visitorCohorts['returning']],
                'percentages' => [$visitorCohorts['new_percentage'], $visitorCohorts['returning_percentage']],
                'colors' => ['#10b981', '#8b5cf6'],
                'totalValue' => $visitorCohorts['total'],
            ]],
        ];
        $conversionChartData = [
            'type' => 'doughnut',
            'labels' => [__('Visiteurs avec action clé'), __('Visiteurs sans action clé')],
            'series' => [[
                'label' => __('Visiteurs'),
                'data' => [$conversionSummary['converted_visitors'], $conversionSummary['other_visitors']],
                'percentages' => [$conversionSummary['rate'], max(0, 100 - $conversionSummary['rate'])],
                'colors' => ['#10b981', '#dce7e1'],
                'totalValue' => $conversionSummary['converted_visitors'],
            ]],
        ];
        $keyEventSourceChartData = [
            'type' => 'bar',
            'labels' => array_column($keyEventSources, 'label'),
            'series' => [[
                'label' => __('Événements clés'),
                'data' => array_column($keyEventSources, 'events'),
                'visitors' => array_column($keyEventSources, 'visitors'),
                'percentages' => array_column($keyEventSources, 'percentage'),
                'color' => '#0f9f6e',
            ]],
        ];
        $performanceChartData = [
            'type' => 'bar',
            'orientation' => 'vertical',
            'unit' => 'ms',
            'labels' => array_column($measuredDevices, 'label'),
            'series' => [
                [
                    'label' => 'Chargement complet p75',
                    'data' => array_column($measuredDevices, 'load_ms'),
                    'valueLabels' => array_map(
                        fn(array $device): string => number_format((int) $device['load_ms'], 0, ',', ' ') . ' ms',
                        $measuredDevices,
                    ),
                    'color' => '#0f9f6e',
                ],
            ],
        ];
        $searchConsoleTabs = [
            'queries' => __('Requêtes'),
            'pages' => __('Pages'),
            'countries' => __('Pays'),
            'devices' => __('Appareils'),
            'appearance' => __('Apparence dans la recherche'),
            'days' => __('Jours'),
        ];
        $searchConsoleRows = $searchConsoleDimension === 'days'
            ? $searchConsole['daily']
            : ($searchConsole['dimensions'][$searchConsoleDimension] ?? []);
    @endphp

    <div class="min-w-0 w-full max-w-full overflow-x-clip space-y-6 transition-opacity duration-200"
        data-portfolio-analytics-page data-preserve-scroll
        @if ($autoRefresh) wire:poll.30s.visible="refreshIfEnabled" @endif wire:loading.class="opacity-65"
        wire:target="period,eventFilter,eventSearch,refreshNow">
        <section
            class="grid min-w-0 gap-5 rounded-xl border border-emerald-100/80 bg-gradient-to-br from-white via-white to-emerald-50/60 p-5 dark:border-emerald-900/40 dark:from-gray-900 dark:via-gray-900 dark:to-emerald-950/20 sm:p-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span
                        class="grid size-8 place-items-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <x-filament::icon icon="heroicon-o-signal" class="size-4" aria-hidden="true" />
                    </span>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                        Suivi en direct · {{ $periodLabel }}</p>
                </div>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-600 dark:text-gray-300">{{ $scopeDescription }}
                    Appareils et provenance sont mesurés avec consentement analytique. Actualisation automatique toutes
                    les 30 secondes.</p>
            </div>
            <div class="grid min-w-0 items-center gap-2 sm:grid-cols-[minmax(13rem,auto)_auto] sm:justify-end">
                <x-listbox-select id="analytics-period" aria-label="{{ __('Période d’analyse') }}"
                    wire:model.live="period" :options="$periodOptions" class="w-full sm:w-52" />
                <span wire:loading wire:target="period" role="status"
                    class="inline-flex items-center gap-2 text-xs font-medium text-emerald-700 dark:text-emerald-300 sm:col-span-2 sm:justify-self-end">
                    <svg aria-hidden="true" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor"
                            stroke-width="3" />
                        <path class="opacity-80" fill="currentColor" d="M12 3a9 9 0 0 1 9 9h-3a6 6 0 0 0-6-6V3Z" />
                    </svg>
                    {{ __('Actualisation…') }}
                </span>
                <button type="button" wire:click="refreshNow" wire:loading.attr="disabled" wire:target="refreshNow"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-gray-200/70 bg-white/80 px-3.5 py-2 text-sm font-semibold text-gray-700 transition-colors hover:border-emerald-300 hover:bg-white hover:text-emerald-800 disabled:cursor-wait disabled:opacity-60 dark:border-gray-700/70 dark:bg-gray-950/60 dark:text-gray-200 dark:hover:border-emerald-700 dark:hover:bg-gray-950 dark:hover:text-emerald-300">
                    <x-filament::icon icon="heroicon-o-arrow-path" class="size-4" aria-hidden="true" />
                    {{ __('Actualiser') }}
                </button>
                <button type="button" wire:click="toggleAutoRefresh"
                    aria-pressed="{{ $autoRefresh ? 'true' : 'false' }}"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-gray-200/70 bg-white/80 px-3.5 py-2 text-sm font-semibold text-gray-700 transition-colors hover:border-emerald-300 hover:bg-white hover:text-emerald-800 dark:border-gray-700/70 dark:bg-gray-950/60 dark:text-gray-200 dark:hover:border-emerald-700 dark:hover:bg-gray-950 dark:hover:text-emerald-300">
                    <x-filament::icon :icon="$autoRefresh ? 'heroicon-o-pause' : 'heroicon-o-play'" class="size-4" aria-hidden="true" />
                    {{ $autoRefresh ? __('Mettre en pause') : __('Reprendre') }}
                </button>
                @if ($canViewPulse)
                    <a href="{{ url('/' . trim((string) config('pulse.path', 'pulse'), '/')) }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-gray-200/70 bg-white/80 px-3.5 py-2 text-sm font-semibold text-gray-700 transition-colors hover:border-emerald-300 hover:bg-white hover:text-emerald-800 dark:border-gray-700/70 dark:bg-gray-950/60 dark:text-gray-200 dark:hover:border-emerald-700 dark:hover:bg-gray-950 dark:hover:text-emerald-300">
                        <x-filament::icon icon="heroicon-o-cpu-chip" class="size-4" />
                        {{ __('Laravel Pulse') }}
                    </a>
                @endif
            </div>
        </section>

        <section
            class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900"
            aria-labelledby="search-console-heading">
            <header class="flex min-w-0 flex-wrap items-start justify-between gap-4 border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="search-console-heading" class="text-base font-semibold text-gray-950 dark:text-white">
                            {{ __('Performances Google Search Console') }}
                        </h2>
                        @if ($searchConsole['status'] === 'connected')
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                {{ __('Connecté') }}
                            </span>
                        @elseif ($searchConsole['status'] === 'error')
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 dark:bg-amber-400/10 dark:text-amber-300">
                                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="size-3.5" aria-hidden="true" />
                                {{ __('Connexion à vérifier') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-[11px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                <x-filament::icon icon="heroicon-o-link" class="size-3.5" aria-hidden="true" />
                                {{ __('À connecter') }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 max-w-3xl text-xs leading-5 text-gray-500 dark:text-gray-400">
                        {{ __('Clics, impressions, CTR et position moyenne observés dans la recherche Google.') }}
                        @if ($searchConsole['siteUrl'])
                            <span class="mt-1 block break-all font-mono text-[11px]">{{ $searchConsole['siteUrl'] }}</span>
                        @endif
                    </p>
                </div>
                <p class="shrink-0 text-xs tabular-nums text-gray-500 dark:text-gray-400">
                    {{ $searchConsole['rangeLabel'] }}
                </p>
            </header>

            @if ($searchConsole['status'] !== 'connected')
                <div role="status" class="flex min-w-0 items-start gap-3 p-5 sm:p-6">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $searchConsole['status'] === 'error' ? 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-400/10 dark:text-blue-300' }}">
                        <x-filament::icon :icon="$searchConsole['status'] === 'error' ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-information-circle'" class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $searchConsole['status'] === 'error' ? __('Les données Search Console ne sont pas disponibles') : __('Connectez votre propriété Search Console') }}
                        </h3>
                        <p class="mt-1 max-w-3xl text-xs leading-5 text-gray-600 dark:text-gray-300">
                            {{ $searchConsole['errorMessage'] ?? __('Ajoutez GOOGLE_SEARCH_CONSOLE_SITE_URL, GOOGLE_SEARCH_CONSOLE_CLIENT_EMAIL et GOOGLE_SEARCH_CONSOLE_PRIVATE_KEY à l’environnement du serveur. Activez Search Console API et donnez au compte de service un accès à la propriété.') }}
                        </p>
                    </div>
                </div>
            @else
                <div class="grid min-w-0 grid-cols-1 gap-px bg-gray-100 dark:bg-gray-800 sm:grid-cols-2 2xl:grid-cols-4">
                    @php
                        $searchConsoleMetrics = [
                            ['key' => 'clicks', 'label' => __('Clics totaux'), 'value' => number_format($searchConsole['metrics']['clicks'], 0, ',', ' '), 'color' => 'bg-blue-500 text-white'],
                            ['key' => 'impressions', 'label' => __('Impressions totales'), 'value' => number_format($searchConsole['metrics']['impressions'], 0, ',', ' '), 'color' => 'bg-violet-600 text-white'],
                            ['key' => 'ctr', 'label' => __('CTR moyen'), 'value' => number_format($searchConsole['metrics']['ctr'], 1, ',', ' ') . ' %', 'color' => 'bg-teal-600 text-white'],
                            ['key' => 'position', 'label' => __('Position moyenne'), 'value' => number_format($searchConsole['metrics']['position'], 1, ',', ' '), 'color' => 'bg-orange-500 text-gray-950'],
                        ];
                    @endphp
                    @foreach ($searchConsoleMetrics as $metric)
                        <article wire:key="search-console-metric-{{ $metric['key'] }}" class="min-w-0 {{ $metric['color'] }} px-4 py-3.5 sm:px-5">
                            <p class="truncate text-xs font-medium opacity-90">{{ $metric['label'] }}</p>
                            <p class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight">{{ $metric['value'] }}</p>
                        </article>
                    @endforeach
                </div>

                @if ($searchConsole['daily'] !== [])
                    <div class="min-w-0 p-4 sm:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Évolution quotidienne') }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $searchConsole['periodLabel'] }}</p>
                        </div>
                        <div class="relative mt-3 h-64 min-w-0 sm:h-72"
                            data-portfolio-activity-chart="{{ json_encode($searchConsole['chart'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-activity-canvas class="block h-full w-full" role="img" tabindex="0"
                                aria-label="{{ __('Évolution par jour des clics, impressions, du taux de clics et de la position moyenne dans Google.') }}"></canvas>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2" aria-label="{{ __('Légende du graphique Search Console') }}">
                            @foreach ($searchConsole['chart']['series'] as $series)
                                <span wire:key="search-console-legend-{{ $loop->index }}" class="inline-flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                                    <span class="size-2.5 rounded-full" style="background-color: {{ $series['color'] }}" aria-hidden="true"></span>
                                    {{ $series['label'] }}
                                </span>
                            @endforeach
                        </div>
                        <div class="portfolio-analytics-visually-hidden">
                            <table>
                                <caption>{{ __('Données accessibles du graphique Google Search Console par jour') }}</caption>
                                <thead><tr><th>{{ __('Jour') }}</th><th>{{ __('Clics') }}</th><th>{{ __('Impressions') }}</th><th>{{ __('CTR') }}</th><th>{{ __('Position moyenne') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($searchConsole['daily'] as $day)
                                        <tr><th>{{ $day['date'] }}</th><td>{{ $day['clicks'] }}</td><td>{{ $day['impressions'] }}</td><td>{{ number_format($day['ctr'], 1, ',', ' ') }} %</td><td>{{ number_format($day['position'], 1, ',', ' ') }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <p role="status" class="px-5 py-7 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Aucune performance Google n’a été remontée pour cette période.') }}
                    </p>
                @endif

                <div class="border-t border-gray-100 dark:border-gray-800">
                    <div role="tablist" aria-label="{{ __('Détails des performances de recherche') }}" class="flex min-w-0 gap-1 overflow-x-auto px-3 pt-2 sm:px-5">
                        @foreach ($searchConsoleTabs as $key => $label)
                            <button type="button" role="tab" wire:key="search-console-tab-{{ $key }}"
                                wire:click="selectSearchConsoleDimension('{{ $key }}')"
                                aria-selected="{{ $searchConsoleDimension === $key ? 'true' : 'false' }}"
                                class="min-h-10 shrink-0 border-b-2 px-3 text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ $searchConsoleDimension === $key ? 'border-emerald-600 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300' : 'border-transparent text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <div role="tabpanel" class="min-w-0 overflow-x-auto">
                        @if ($searchConsoleRows !== [])
                            <table class="w-full min-w-[42rem] text-left text-xs">
                                <thead class="border-y border-gray-100 bg-gray-50/70 text-gray-500 dark:border-gray-800 dark:bg-gray-950/40 dark:text-gray-400">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 font-medium sm:px-6">{{ $searchConsoleDimension === 'days' ? __('Jour') : ($searchConsoleDimension === 'queries' ? __('Requête') : ($searchConsoleDimension === 'pages' ? __('Page') : ($searchConsoleDimension === 'countries' ? __('Pays') : ($searchConsoleDimension === 'devices' ? __('Appareil') : __('Apparence'))))) }}</th>
                                        <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Clics') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Impressions') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('CTR') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right font-medium sm:px-6">{{ __('Position') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach ($searchConsoleRows as $row)
                                        <tr wire:key="search-console-row-{{ $searchConsoleDimension }}-{{ $loop->index }}" class="text-gray-700 dark:text-gray-200">
                                            <th scope="row" class="max-w-[22rem] break-words px-4 py-3 font-medium sm:px-6">{{ $row['label'] }}</th>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['clicks'], 0, ',', ' ') }}</td>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['impressions'], 0, ',', ' ') }}</td>
                                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['ctr'], 1, ',', ' ') }} %</td>
                                            <td class="px-4 py-3 text-right tabular-nums sm:px-6">{{ number_format($row['position'], 1, ',', ' ') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p role="status" class="px-5 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Aucune donnée disponible dans cette catégorie pour la période choisie.') }}
                            </p>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        <section
            class="relative min-w-0 overflow-x-clip rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900"
            aria-labelledby="analytics-online-heading">
            <header
                class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                <div>
                    <h2 id="analytics-online-heading" class="text-sm font-semibold text-gray-950 dark:text-white">
                        {{ __('Présence en ligne') }}</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Activité reçue au cours des cinq dernières minutes') }}</p>
                </div>
                <span
                    class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <x-filament::icon icon="heroicon-o-users" class="size-4" aria-hidden="true" />
                    {{ number_format($metrics[0]['value'] ?? 0, 0, ',', ' ') }} actif(s)
                </span>
            </header>
            <div class="flex min-h-20 flex-wrap items-center gap-3.5 p-4 sm:p-5">
                @forelse ($onlinePresence as $presence)
                    @php
                        $displayName =
                            $presence->user?->name ?:
                            trim(
                                implode(' ', array_filter([$presence->user?->first_name, $presence->user?->last_name])),
                            );
                        $displayName = $displayName !== '' ? $displayName : __('Visiteur avec consentement');
                        $presenceBrowser = match ($presence->browser) {
                            'chrome' => 'Chrome',
                            'edge' => 'Microsoft Edge',
                            'firefox' => 'Mozilla Firefox',
                            'safari' => 'Safari',
                            'opera' => 'Opera',
                            default => 'Autre navigateur',
                        };
                        $presenceDevice = match ($presence->device_type) {
                            'desktop' => __('Ordinateur'),
                            'tablet' => __('Tablette'),
                            'mobile' => __('Mobile'),
                            'bot' => __('Robot'),
                            default => __('Appareil inconnu'),
                        };
                        $tooltipId = 'analytics-presence-tooltip-' . Str::slug($presence->visitor_id);
                    @endphp
                    <div wire:key="analytics-presence-{{ $presence->visitor_id }}" class="group relative"
                        x-data="{
                            tooltipPosition: { left: '12px', top: '12px' },
                            positionTooltip() {
                                const trigger = this.$refs.trigger;
                                const tooltip = this.$refs.tooltip;
                        
                                if (!trigger || !tooltip) {
                                    return;
                                }
                        
                                const triggerRect = trigger.getBoundingClientRect();
                                const tooltipRect = tooltip.getBoundingClientRect();
                                const gutter = 12;
                                const maxLeft = Math.max(gutter, window.innerWidth - tooltipRect.width - gutter);
                                const left = Math.min(
                                    Math.max(gutter, triggerRect.left + triggerRect.width / 2 - tooltipRect.width / 2),
                                    maxLeft,
                                );
                                const belowTop = triggerRect.bottom + gutter;
                                const maxTop = Math.max(gutter, window.innerHeight - tooltipRect.height - gutter);
                                const top = belowTop <= maxTop ? belowTop : Math.max(gutter, triggerRect.top - tooltipRect.height - gutter);
                        
                                this.tooltipPosition = { left: `${left}px`, top: `${top}px` };
                            },
                        }" x-on:mouseenter="positionTooltip()" x-on:focusin="positionTooltip()"
                        x-on:resize.window="if ($el.matches(':hover') || $el.contains(document.activeElement)) positionTooltip()"
                        x-on:scroll.window.passive="if ($el.matches(':hover') || $el.contains(document.activeElement)) positionTooltip()">
                        <button type="button"
                            aria-label="{{ __('Détails de présence : :name', ['name' => $displayName]) }}"
                            aria-describedby="{{ $tooltipId }}" x-ref="trigger"
                            class="flex size-12 items-center justify-center rounded-full outline-none ring-2 ring-white transition-transform hover:-translate-y-0.5 focus-visible:ring-emerald-500 dark:ring-gray-900">
                            @if ($presence->user)
                                <x-user-avatar :user="$presence->user" size="size-11" shape="rounded-full" />
                            @else
                                <span
                                    class="grid size-11 place-items-center rounded-full border border-gray-200 bg-gray-100 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    <x-filament::icon icon="heroicon-o-user" class="size-5" aria-hidden="true" />
                                </span>
                            @endif
                            <span
                                class="absolute bottom-0.5 right-0.5 size-2.5 rounded-full border-2 border-white bg-emerald-500 dark:border-gray-900"
                                aria-hidden="true"></span>
                        </button>
                        <div id="{{ $tooltipId }}" x-ref="tooltip" x-bind:style="tooltipPosition" role="tooltip"
                            class="pointer-events-none invisible fixed z-50 w-64 max-w-[calc(100vw-1.5rem)] rounded-lg border border-gray-200 bg-white p-3 text-left opacity-0 shadow-xl transition duration-150 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 dark:border-gray-700 dark:bg-gray-950 motion-reduce:transition-none">
                            <p class="truncate text-xs font-semibold text-gray-950 dark:text-white">{{ $displayName }}
                            </p>
                            <p class="mt-1 text-[11px] leading-5 text-gray-600 dark:text-gray-300">
                                {{ $presenceBrowser }} · {{ $presenceDevice }} · {{ ucfirst($presence->platform) }}
                            </p>
                            <p class="mt-1 truncate text-[11px] text-gray-500 dark:text-gray-400">
                                {{ $presence->route_name ?: __('Page non mesurée') }}
                            </p>
                            <p class="mt-1 text-[11px] tabular-nums text-emerald-700 dark:text-emerald-300">
                                {{ $presence->last_seen_at?->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                @empty
                    <p
                        class="col-span-full rounded-lg border border-dashed border-gray-200/70 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        {{ __('Aucun visiteur actif pour le moment.') }}</p>
                @endforelse
            </div>
            <div class="border-t border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-200">
                            {{ __('Pages actives maintenant') }}</h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Pages ouvertes par les visiteurs présents dans la fenêtre de cinq minutes.') }}</p>
                    </div>
                    <span class="text-xs tabular-nums text-gray-500 dark:text-gray-400">
                        {{ number_format(array_sum(array_column($activePages, 'visitors')), 0, ',', ' ') }}
                        {{ __('présence(s) sur ces pages') }}
                    </span>
                </div>
                @if ($activePages !== [])
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Pages actives') }}">
                        @foreach ($activePages as $activePage)
                            <li wire:key="analytics-active-page-{{ $loop->index }}-{{ Str::slug($activePage['route']) }}"
                                class="flex min-w-0 items-center justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2.5 dark:bg-gray-950/60">
                                <span class="truncate text-xs font-medium text-gray-700 dark:text-gray-200">
                                    {{ $activePage['route'] }}</span>
                                <span
                                    class="shrink-0 rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-semibold tabular-nums text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300">
                                    {{ number_format($activePage['visitors'], 0, ',', ' ') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p
                        class="mt-3 rounded-lg border border-dashed border-gray-200 px-3 py-3 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        {{ __('Aucune page ne remonte pour le moment.') }}</p>
                @endif
            </div>
        </section>

        <section class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.8fr)]"
            aria-label="{{ __('Activité des 30 dernières minutes') }}">
            <article
                class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6">
                <header class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="relative flex size-2.5" aria-hidden="true">
                                <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-50 motion-reduce:animate-none"></span>
                                <span class="relative inline-flex size-2.5 rounded-full bg-emerald-500"></span>
                            </span>
                            <h2 class="text-sm font-semibold text-gray-950 dark:text-white">
                                {{ __('Activité en temps réel') }}</h2>
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Visiteurs et pages vues au cours des 30 dernières minutes') }}</p>
                    </div>
                    <span class="text-xs tabular-nums text-gray-500 dark:text-gray-400">
                        {{ __('Actualisé à') }} {{ now()->translatedFormat('H:i:s') }}
                    </span>
                </header>
                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-3.5 dark:border-emerald-900/40 dark:bg-emerald-950/20">
                        <p class="text-xs text-gray-600 dark:text-gray-300">{{ __('Visiteurs actifs · 30 min') }}</p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">
                            {{ number_format($activeVisitorsLast30Minutes, 0, ',', ' ') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200/70 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-gray-950/50">
                        <p class="text-xs text-gray-600 dark:text-gray-300">{{ __('Comptes connectés') }}</p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">
                            {{ number_format($activeAccountsLast30Minutes, 0, ',', ' ') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200/70 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-gray-950/50">
                        <p class="text-xs text-gray-600 dark:text-gray-300">{{ __('Pages vues · 30 min') }}</p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">
                            {{ number_format($pageViewsLast30Minutes, 0, ',', ' ') }}</p>
                    </div>
                </div>
                <div class="mt-5 rounded-lg border border-gray-100 bg-gray-50/60 p-3 dark:border-gray-800 dark:bg-gray-950/40 sm:p-4">
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-300">
                        {{ __('Visiteurs ayant consulté une page, par minute') }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-gray-500 dark:text-gray-400">
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>{{ __('Visiteurs') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-blue-500" aria-hidden="true"></span>{{ __('Pages vues') }}</span>
                        <span class="sm:ml-auto">{{ $realtimeHistory[0]['label'] ?? '—' }} – {{ __('Maintenant') }}</span>
                    </div>
                    <div class="relative mt-2 h-52 min-w-0 sm:h-60"
                        data-portfolio-activity-chart="{{ json_encode($realtimeChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                        <canvas wire:ignore data-portfolio-activity-canvas class="block h-full w-full" role="img"
                            aria-label="{{ __('Graphique interactif des visiteurs distincts et pages vues par minute, sur les 30 dernières minutes.') }}"></canvas>
                    </div>
                    <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                        {{ __('Survolez ou touchez un point pour comparer les valeurs de la minute.') }}</p>
                    <div class="portfolio-analytics-visually-hidden">
                        <table>
                        <caption>{{ __('Visiteurs et pages vues par minute sur les 30 dernières minutes') }}</caption>
                        <thead><tr><th>{{ __('Heure') }}</th><th>{{ __('Visiteurs') }}</th><th>{{ __('Pages vues') }}</th></tr></thead>
                        <tbody>
                            @foreach ($realtimeHistory as $minutePoint)
                                <tr><th>{{ $minutePoint['label'] }}</th><td>{{ $minutePoint['visitors'] }}</td><td>{{ $minutePoint['views'] }}</td></tr>
                            @endforeach
                        </tbody>
                        </table>
                    </div>
                </div>
            </article>

            <article class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900">
                <header class="border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                    <h2 class="text-sm font-semibold text-gray-950 dark:text-white">
                        {{ __('Pages et écrans · 30 min') }}</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Visiteurs distincts et pages vues observés récemment') }}</p>
                </header>
                @if ($realtimePages !== [])
                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($realtimePages as $realtimePage)
                            <div wire:key="analytics-realtime-page-{{ $loop->index }}-{{ Str::slug($realtimePage['route']) }}"
                                class="flex min-w-0 items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-100">
                                        {{ $realtimePage['route'] }}</p>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        {{ number_format($realtimePage['visitors'], 0, ',', ' ') }} {{ __('visiteur(s)') }}</p>
                                </div>
                                <span class="shrink-0 text-sm font-semibold tabular-nums text-gray-900 dark:text-white">
                                    {{ number_format($realtimePage['views'], 0, ',', ' ') }}
                                    <span class="font-normal text-gray-500 dark:text-gray-400">{{ __('vues') }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p role="status" class="px-5 py-8 text-center text-sm text-gray-500 dark:text-gray-400 sm:px-6">
                        {{ __('Aucune page vue consentie au cours des 30 dernières minutes.') }}</p>
                @endif
            </article>
        </section>

        <section class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6"
            aria-label="{{ __('Indicateurs d’audience') }}">
            @foreach ($metrics as $metric)
                @php
                    $tone = $metricTones[$metric['tone']] ?? $metricTones['emerald'];
                @endphp
                <article wire:key="portfolio-analytics-metric-{{ Str::slug($metric['label']) }}"
                    class="relative min-w-0 overflow-hidden rounded-xl border {{ $tone['border'] }} bg-white p-5 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $metric['label'] }}</p>
                            <p
                                class="mt-3 text-3xl font-bold tracking-tight tabular-nums text-gray-950 dark:text-white">
                                {{ number_format($metric['value'], 0, ',', ' ') }}</p>
                        </div>
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $tone['icon'] }}">
                            <x-filament::icon :icon="'heroicon-o-'.$metric['icon']" class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ $metric['detail'] }}</p>
                    @if (isset($metric['comparison']))
                        @php
                            $comparison = $metric['comparison'];
                            $comparisonTone = match ($comparison['direction']) {
                                'up' => 'text-emerald-700 dark:text-emerald-300',
                                'down' => 'text-rose-700 dark:text-rose-300',
                                'new' => 'text-blue-700 dark:text-blue-300',
                                default => 'text-gray-500 dark:text-gray-400',
                            };
                        @endphp
                        <p
                            class="mt-2 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[11px] {{ $comparisonTone }}">
                            <span class="font-semibold">{{ $comparison['label'] }}</span>
                            <span class="text-gray-500 dark:text-gray-400">
                                {{ __('vs') }} {{ number_format($comparison['previous'], 0, ',', ' ') }}
                                {{ __('sur la période équivalente') }} · {{ $comparisonPeriodLabel }}
                            </span>
                        </p>
                    @endif
                </article>
            @endforeach
        </section>

        <section class="grid min-w-0 gap-5 xl:grid-cols-2" aria-label="{{ __('Nouveaux visiteurs et couverture des mesures') }}">
            <article class="min-w-0 rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6">
                <header class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ __('Nouveaux visiteurs et visiteurs déjà observés') }}</h2>
                        <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                            {{ __('Classification basée sur une première page vue connue dans la fenêtre de conservation de 90 jours.') }}</p>
                    </div>
                    <x-filament::icon icon="heroicon-o-user-group" class="size-5 shrink-0 text-violet-600 dark:text-violet-300" aria-hidden="true" />
                </header>
                @if ($visitorCohorts['total'] > 0)
                    <div class="mt-4 grid min-w-0 items-center gap-4 sm:grid-cols-[minmax(0,12rem)_minmax(0,1fr)] sm:gap-5">
                        <div class="relative mx-auto h-48 w-full max-w-48 min-w-0"
                            data-portfolio-bar-chart="{{ json_encode($visitorCohortChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full" role="img"
                                aria-label="{{ __('Graphique en anneau des nouveaux visiteurs et des visiteurs déjà observés.') }}"></canvas>
                        </div>
                        <div class="grid min-w-0 gap-3">
                            <div class="rounded-lg border border-emerald-200/70 bg-emerald-50/60 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/20">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex min-w-0 items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-200">
                                        <span class="size-2.5 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                        <span class="truncate">{{ __('Nouveaux · première visite observée') }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-emerald-800 dark:text-emerald-300">
                                        {{ number_format($visitorCohorts['new_percentage'], 1, ',', ' ') }} %
                                    </span>
                                </div>
                                <p class="mt-2 pl-[18px] text-xl font-semibold tabular-nums text-gray-950 dark:text-white">
                                    {{ number_format($visitorCohorts['new'], 0, ',', ' ') }}
                                </p>
                            </div>
                            <div class="rounded-lg border border-violet-200/70 bg-violet-50/60 p-3 dark:border-violet-900/50 dark:bg-violet-950/20">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex min-w-0 items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-200">
                                        <span class="size-2.5 shrink-0 rounded-full bg-violet-500" aria-hidden="true"></span>
                                        <span class="truncate">{{ __('Déjà observés avant la période') }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-violet-800 dark:text-violet-300">
                                        {{ number_format($visitorCohorts['returning_percentage'], 1, ',', ' ') }} %
                                    </span>
                                </div>
                                <p class="mt-2 pl-[18px] text-xl font-semibold tabular-nums text-gray-950 dark:text-white">
                                    {{ number_format($visitorCohorts['returning'], 0, ',', ' ') }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="portfolio-analytics-visually-hidden">
                        <table>
                        <caption>{{ __('Répartition des visiteurs par première visite observée') }}</caption>
                        <thead><tr><th>{{ __('Catégorie') }}</th><th>{{ __('Visiteurs') }}</th><th>{{ __('Part') }}</th></tr></thead>
                        <tbody>
                            <tr><th>{{ __('Nouveaux') }}</th><td>{{ $visitorCohorts['new'] }}</td><td>{{ number_format($visitorCohorts['new_percentage'], 1, ',', ' ') }} %</td></tr>
                            <tr><th>{{ __('Déjà observés') }}</th><td>{{ $visitorCohorts['returning'] }}</td><td>{{ number_format($visitorCohorts['returning_percentage'], 1, ',', ' ') }} %</td></tr>
                        </tbody>
                        </table>
                    </div>
                @else
                    <p role="status" class="mt-5 rounded-lg border border-dashed border-gray-200 px-4 py-5 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        {{ __('Les cohortes apparaîtront après des pages vues consenties.') }}</p>
                @endif
            </article>

            <article class="min-w-0 rounded-xl border border-gray-200/70 bg-gray-50/60 p-5 dark:border-gray-800/70 dark:bg-gray-950/30 sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-sky-100 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300">
                        <x-filament::icon icon="heroicon-o-information-circle" class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Mesures non collectées') }}</h2>
                        <p class="mt-1 text-xs leading-5 text-gray-600 dark:text-gray-300">
                            {{ __('La durée moyenne d’engagement, le taux de rebond, les villes et les audiences ne sont pas calculés. GauDev ne conserve pas les adresses IP et ne demande pas la géolocalisation.') }}</p>
                        <p class="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">
                            {{ __('Ces indicateurs n’apparaîtront qu’après la définition d’une mesure fiable et respectueuse du consentement.') }}</p>
                    </div>
                </div>
            </article>
        </section>

        <section
            class="min-w-0 rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6"
            aria-labelledby="analytics-activity-heading">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="analytics-activity-heading" class="text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('Audience et activité') }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Pages consultées et actions reçues pendant
                        {{ strtolower($periodLabel) }}.</p>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-gray-600 dark:text-gray-300">
                    <span class="inline-flex items-center gap-2 text-emerald-700 dark:text-emerald-300">
                        <x-filament::icon icon="heroicon-o-eye" class="size-4" aria-hidden="true" />
                        <span>{{ __('Pages vues') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-2 text-violet-700 dark:text-violet-300">
                        <x-filament::icon icon="heroicon-o-bolt" class="size-4" aria-hidden="true" />
                        <span>{{ __('Actions suivies') }}</span>
                    </span>
                </div>
            </div>
            <div class="relative mt-6 h-64 min-w-0 sm:h-72"
                data-portfolio-activity-chart="{{ json_encode($activityChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                <canvas wire:ignore data-portfolio-activity-canvas class="block h-full w-full" role="img"
                    aria-label="{{ __('Évolution des pages consultées et des actions suivies pendant la période sélectionnée') }}"></canvas>
            </div>
        </section>

        <section class="grid min-w-0 gap-5 xl:grid-cols-3" aria-label="{{ __('Profil des visiteurs') }}">
            @foreach ($analyticsSections as $section)
                <article
                    class="min-w-0 rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900">
                    <header class="flex min-h-14 items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $section['iconTone'] }}">
                            <x-filament::icon :icon="$section['icon']" class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $section['title'] }}
                            </h2>
                            <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                {{ $section['description'] }}</p>
                        </div>
                    </header>
                    <div class="mt-4 space-y-4">
                        @forelse ($section['items'] as $item)
                            @php
                                $itemKey = mb_strtolower((string) $item['label']);
                                $itemIcon = match ($itemKey) {
                                    'windows' => 'windows',
                                    'macos', 'ios' => 'si-apple',
                                    'android' => 'si-android',
                                    'linux' => 'si-linux',
                                    'chromeos' => 'heroicon-o-globe-alt',
                                    'ordinateur' => 'heroicon-o-computer-desktop',
                                    'mobile' => 'heroicon-o-device-phone-mobile',
                                    'tablette' => 'heroicon-o-device-tablet',
                                    'robots' => 'heroicon-o-cpu-chip',
                                    'navigation interne' => 'heroicon-o-arrow-path-rounded-square',
                                    'accès direct' => 'heroicon-o-cursor-arrow-rays',
                                    'moteurs de recherche' => 'heroicon-o-magnifying-glass',
                                    'sites référents' => 'heroicon-o-link',
                                    'réseaux sociaux' => 'heroicon-o-share',
                                    'facebook' => 'si-facebook',
                                    'instagram' => 'si-instagram',
                                    'linkedin' => 'linkedin',
                                    'x' => 'si-x',
                                    'youtube' => 'si-youtube',
                                    'tiktok' => 'si-tiktok',
                                    'discord' => 'si-discord',
                                    'reddit' => 'si-reddit',
                                    'pinterest' => 'si-pinterest',
                                    'whatsapp' => 'si-whatsapp',
                                    'threads' => 'si-threads',
                                    default => 'heroicon-o-globe-alt',
                                };
                                $itemIconTone = match ($itemIcon) {
                                    'windows' => 'text-sky-600 dark:text-sky-400',
                                    'si-apple',
                                    'si-x',
                                    'si-tiktok',
                                    'si-threads',
                                    'linkedin'
                                        => 'text-gray-900 dark:text-white',
                                    'si-android', 'si-whatsapp' => 'text-emerald-600 dark:text-emerald-400',
                                    'si-linux', 'si-reddit' => 'text-amber-600 dark:text-amber-400',
                                    'si-facebook' => 'text-blue-600',
                                    'si-instagram' => 'text-pink-600',
                                    'si-youtube', 'si-pinterest' => 'text-red-600',
                                    'si-discord' => 'text-indigo-600',
                                    'heroicon-o-share' => 'text-violet-600 dark:text-violet-400',
                                    'heroicon-o-magnifying-glass' => 'text-blue-600 dark:text-blue-400',
                                    'heroicon-o-link' => 'text-amber-600 dark:text-amber-400',
                                    default => 'text-gray-600 dark:text-gray-300',
                                };
                            @endphp
                            <div class="group">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="grid size-8 shrink-0 place-items-center rounded-lg border border-gray-200/70 bg-gray-50 text-gray-600 dark:border-gray-700 dark:bg-gray-950/70 dark:text-gray-300"
                                        aria-hidden="true">
                                        @if ($itemIcon === 'windows')
                                            <svg class="size-4 {{ $itemIconTone }}" viewBox="0 0 24 24"
                                                fill="currentColor" aria-hidden="true">
                                                <path
                                                    d="M3 5.5 10.5 4.4v7.1H3V5.5Zm8.5-1.3L21 2.8v8.7h-9.5V4.2ZM3 12.5h7.5v7.1L3 18.5v-6Zm8.5 0H21v8.7l-9.5-1.4v-7.3Z" />
                                            </svg>
                                        @elseif ($itemIcon === 'linkedin')
                                            <svg class="size-4 {{ $itemIconTone }}" viewBox="0 0 24 24"
                                                fill="currentColor" aria-hidden="true">
                                                <path
                                                    d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z" />
                                            </svg>
                                        @elseif (str_starts_with($itemIcon, 'si-'))
                                            <x-dynamic-component :component="$itemIcon"
                                                class="size-4 {{ $itemIconTone }}" />
                                        @else
                                            <x-filament::icon :icon="$itemIcon" class="size-4 {{ $itemIconTone }}" />
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-100">
                                            {{ $item['label'] }}</p>
                                        <p class="mt-0.5 text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
                                            {{ number_format($item['visitors'], 0, ',', ' ') }}
                                            {{ $item['visitors'] === 1 ? __('visiteur') : __('visiteurs') }}</p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-full bg-gray-100 px-2 py-1 text-[11px] font-semibold tabular-nums text-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ number_format($item['percentage'], 1, ',', ' ') }}
                                        %
                                    </span>
                                </div>
                                <div class="ml-10 mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800"
                                    role="progressbar"
                                    aria-label="{{ __('Part de :label', ['label' => $item['label']]) }}"
                                    aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percentage'] }}"
                                    data-analytics-progress="{{ max(0, min(100, $item['percentage'])) }}">
                                    <div data-analytics-progress-fill
                                        class="h-full rounded-full {{ $section['color'] }} transition-[width] duration-1000 ease-out motion-reduce:transition-none"
                                        style="width: 0%"></div>
                                </div>
                            </div>
                        @empty
                            <div role="status"
                                class="flex min-h-36 flex-col items-center justify-center rounded-lg border border-dashed border-gray-200/70 bg-gray-50/70 px-4 py-5 text-center dark:border-gray-700 dark:bg-gray-950/40">
                                <span
                                    class="grid size-10 place-items-center rounded-lg bg-white text-gray-500 dark:bg-gray-900 dark:text-gray-300">
                                    <x-filament::icon :icon="$section['icon']" class="size-5" aria-hidden="true" />
                                </span>
                                <p class="mt-3 text-xs font-semibold text-gray-800 dark:text-gray-100">
                                    {{ $section['key'] === 'social' ? __('Aucune source sociale détectée') : __('Aucune donnée sur cette période') }}
                                </p>
                                <p class="mt-1 max-w-56 text-[11px] leading-5 text-gray-500 dark:text-gray-400">
                                    {{ $section['key'] === 'social' ? __('Les visites sociales sont mesurées après consentement analytique. GauDev reconnaît aussi utm_source et les navigateurs intégrés qui masquent le référent.') : __('Les premières visites consenties alimenteront cette répartition.') }}
                                </p>
                            </div>
                        @endforelse
                    </div>
                </article>
            @endforeach
        </section>

        <section class="grid min-w-0 gap-5 xl:grid-cols-2" aria-label="{{ __('Navigateurs et performance') }}">
            <article
                class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900">
                <header class="border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                    <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Navigateurs utilisés') }}
                    </h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Répartition des visites consenties par navigateur') }}</p>
                </header>
                @if ($browsers !== [])
                    <div class="grid min-w-0 gap-4 p-4 sm:p-5 lg:grid-cols-2">
                        <div class="min-w-0">
                            <p class="mb-2 text-xs font-medium text-gray-600 dark:text-gray-300">
                                {{ __('Visites par navigateur') }}</p>
                            <div class="relative h-56 min-w-0"
                                data-portfolio-bar-chart="{{ json_encode($browserChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                                <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full"
                                    role="img" tabindex="0"
                                    aria-label="{{ __('Graphique en barres verticales des visites par navigateur, avec les nombres dans les infobulles.') }}"></canvas>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <p class="mb-2 text-xs font-medium text-gray-600 dark:text-gray-300">
                                {{ __('Part de chaque navigateur') }}</p>
                            <div class="relative mx-auto h-56 min-w-0 max-w-sm"
                                data-portfolio-bar-chart="{{ json_encode($browserPieChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                                <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full"
                                    role="img" tabindex="0"
                                    aria-label="{{ __('Graphique en anneau interactif de la répartition en pourcentage des navigateurs.') }}"></canvas>
                            </div>
                        </div>
                        <ul class="grid min-w-0 gap-x-4 gap-y-2 border-t border-gray-100 pt-4 sm:grid-cols-2 dark:border-gray-800 lg:col-span-2"
                            aria-label="{{ __('Détail des navigateurs') }}">
                            @foreach ($browsers as $browser)
                                @php
                                    $browserIcon = match ($browser['key']) {
                                        'chrome' => 'si-googlechrome',
                                        'firefox' => 'si-firefox',
                                        'safari' => 'si-safari',
                                        'opera' => 'si-opera',
                                        default => null,
                                    };
                                    $browserTone = $browserPalette[$browser['key']] ?? $browserPalette['other'];
                                @endphp
                                <li class="flex min-w-0 items-center gap-2.5 text-xs">
                                    <span
                                        class="grid size-8 shrink-0 place-items-center rounded-md bg-gray-50 dark:bg-gray-950/60"
                                        style="color: {{ $browserTone }}" aria-hidden="true">
                                        @if ($browser['key'] === 'edge')
                                            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor">
                                                <path
                                                    d="M21.86 17.86q.14 0 .25.12q.1.13.1.25t-.11.33l-.32.46l-.43.53l-.44.5q-.21.25-.38.42l-.22.23q-.58.53-1.34 1.04t-1.6.91q-.86.4-1.74.64t-1.67.24q-.9 0-1.69-.28q-.8-.28-1.48-.78T9.57 21.3q-.53-.66-.92-1.44q-.38-.77-.58-1.6t-.2-1.67q0-1 .32-1.96q.33-.97.87-1.8q.14.95.55 1.77t1.02 1.5q.6.68 1.38 1.21q.78.54 1.64.9t1.77.56q.92.2 1.8.2q1.12 0 2.18-.24q1.06-.23 2.06-.72l.2-.1zm-15.5-1.27q0 1.1.27 2.15q.27 1.06.78 2.03q.51.96 1.24 1.77q.74.82 1.66 1.4q-1.47-.2-2.8-.74q-1.33-.55-2.48-1.37q-1.15-.83-2.08-1.9q-.92-1.07-1.58-2.33T.36 14.94Q0 13.54 0 12.06q0-.81.32-1.49q.31-.68.83-1.23q.53-.55 1.2-.96q.66-.4 1.35-.66q.74-.27 1.5-.39q.78-.12 1.55-.12q.7 0 1.42.1q.72.12 1.4.35t1.32.57q.63.35 1.16.83q-.35 0-.7.07q-.33.07-.65.23q-.63.28-1.2.74t-1.05 1.04t-.87 1.26q-.38.67-.65 1.39q-.27.71-.42 1.44q-.15.72-.15 1.38M11.96.06q1.7 0 3.33.39q1.63.38 3.07 1.15q1.43.77 2.62 1.93q1.18 1.16 1.98 2.7q.49.94.76 1.96q.28 1 .28 2.08q0 .89-.23 1.7q-.24.8-.69 1.48t-1.1 1.22q-.64.53-1.45.88q-.54.24-1.11.36q-.58.13-1.16.13q-.42 0-.97-.03q-.54-.03-1.1-.12q-.55-.1-1.05-.28q-.5-.19-.84-.5q-.12-.09-.23-.24q-.1-.16-.1-.33q0-.15.16-.35t.35-.5q.2-.28.36-.68t.16-.95q0-1.06-.4-1.96q-.4-.91-1.06-1.64q-.66-.74-1.52-1.28q-.86-.55-1.79-.89q-.84-.3-1.72-.44q-.87-.14-1.76-.14q-1.55 0-3.06.45T.94 7.55q.71-1.74 1.81-3.13q1.1-1.38 2.52-2.35Q6.68 1.1 8.37.58q1.7-.52 3.58-.52Z" />
                                            </svg>
                                        @elseif ($browserIcon)
                                            <x-dynamic-component :component="$browserIcon" class="size-5" />
                                        @else
                                            <x-filament::icon icon="heroicon-o-globe-alt" class="size-5" />
                                        @endif
                                    </span>
                                    <span
                                        class="min-w-0 flex-1 truncate font-medium text-gray-800 dark:text-gray-100">{{ $browser['label'] }}</span>
                                    <span
                                        class="shrink-0 tabular-nums text-gray-600 dark:text-gray-300">{{ number_format($browser['count'], 0, ',', ' ') }}
                                        · {{ number_format($browser['percentage'], 1, ',', ' ') }} %</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Les navigateurs apparaîtront après des visites consenties.') }}</p>
                @endif
            </article>

            <article
                class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900">
                <header class="border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                    <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Performance réelle') }}
                    </h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Mesures réelles p75 séparées par type d’appareil') }}</p>
                </header>
                @if ($measuredDevices !== [])
                    <div class="p-4 sm:p-5">
                        <div class="relative h-52 min-w-0"
                            data-portfolio-bar-chart="{{ json_encode($performanceChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full" role="img"
                                tabindex="0"
                                aria-label="{{ __('Durée p75 du chargement complet sur ordinateur, tablette et mobile.') }}"></canvas>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            @foreach ($measuredDevices as $device)
                                @php
                                    $lcpState = match (true) {
                                        $device['lcp_ms'] === null => __('En attente'),
                                        $device['lcp_ms'] <= 2500 => __('Bon'),
                                        $device['lcp_ms'] <= 4000 => __('À améliorer'),
                                        default => __('À corriger'),
                                    };
                                    $clsState = match (true) {
                                        $device['cls'] === null => __('En attente'),
                                        $device['cls'] <= 0.1 => __('Bon'),
                                        $device['cls'] <= 0.25 => __('À améliorer'),
                                        default => __('À corriger'),
                                    };
                                @endphp
                                <div class="min-w-0 border-l-2 border-emerald-500 pl-3">
                                    <p class="text-xs font-semibold text-gray-900 dark:text-white">
                                        {{ $device['label'] }} <span class="font-normal text-gray-500">·
                                            n={{ $device['samples'] }}</span></p>
                                    <p class="mt-1 text-[11px] leading-5 text-gray-600 dark:text-gray-300">
                                        {{ __('LCP p75') }}:
                                        {{ $device['lcp_ms'] !== null ? number_format($device['lcp_ms'] / 1000, 2, ',', ' ') . ' s' : '—' }}
                                        · {{ $lcpState }}</p>
                                    <p class="text-[11px] leading-5 text-gray-600 dark:text-gray-300">
                                        {{ __('CLS p75') }}:
                                        {{ $device['cls'] !== null ? number_format($device['cls'], 3, ',', ' ') : '—' }}
                                        · {{ $clsState }}</p>
                                    <p class="text-[11px] leading-5 text-gray-500 dark:text-gray-400">
                                        {{ __('Durée maximale observée p75') }}:
                                        {{ $device['interaction_ms'] !== null ? number_format($device['interaction_ms'], 0, ',', ' ') . ' ms' : '—' }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                        <p class="mt-3 text-[11px] leading-5 text-gray-500 dark:text-gray-400">
                            {{ __('n est le nombre de chargements complets confirmés. Un échantillon faible rend le p75 sensible à chaque visite. LCP et CLS suivent les repères Web Vitals. La durée maximale observée est un indicateur interne, pas l’INP officiel.') }}
                        </p>
                    </div>
                @else
                    <p class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Aucune mesure réelle pour le moment. Les visites consenties alimenteront ces graphiques.') }}
                    </p>
                @endif
            </article>
        </section>

        <section class="grid min-w-0 gap-5 xl:grid-cols-3" aria-label="{{ __('SEO et recommandations') }}">
            <article
                class="min-w-0 rounded-xl border border-blue-200/70 bg-blue-50/40 p-5 dark:border-blue-900/40 dark:bg-blue-950/20">
                <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Signaux SEO des pages publiques') }}
                </h2>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                    {{ __('Mesure les pages publiques. Les routes privées ou de compte, volontairement en noindex, sont exclues de ce score. Ce n’est pas un audit HTTP ni de robots.txt.') }}
                </p>
                @if ($performance['seo']['samples'] > 0)
                    <p class="mt-4 text-3xl font-bold tabular-nums text-gray-950 dark:text-white">
                        {{ number_format((float) $performance['seo']['score'], 1, ',', ' ') }} <span
                            class="text-sm font-medium text-gray-500">/ 6</span></p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Moyenne sur :count pages mesurées', ['count' => $performance['seo']['samples']]) }}</p>
                    <ul class="mt-4 space-y-3">
                        @foreach ($performance['seo']['signals'] as $signal)
                            <li>
                                <div class="mb-1 flex items-center justify-between gap-2 text-[11px]">
                                    <span
                                        class="font-medium text-gray-700 dark:text-gray-200">{{ $signal['label'] }}</span>
                                    <span
                                        class="tabular-nums text-gray-500 dark:text-gray-400">{{ number_format($signal['rate'], 1, ',', ' ') }}
                                        %</span>
                                </div>
                                <div class="h-1.5 overflow-hidden bg-white dark:bg-gray-900" role="progressbar"
                                    aria-label="{{ __('Présence :signal', ['signal' => $signal['label']]) }}"
                                    aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $signal['rate'] }}"
                                    data-analytics-progress="{{ max(0, min(100, $signal['rate'])) }}">
                                    <div data-analytics-progress-fill
                                        class="h-full bg-blue-500 transition-[width] duration-700 motion-reduce:transition-none"
                                        style="width: 0%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-5 border-l-2 border-blue-500 pl-3 text-xs leading-5 text-gray-600 dark:text-gray-300">
                        {{ __('Les prochaines visites publiques consenties afficheront le titre, la description, le canonique, le H1 et Open Graph. Les mesures existantes seront renouvelées avec ce nouveau périmètre.') }}
                    </p>
                @endif
            </article>

            <article
                class="min-w-0 rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 xl:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ __('Insights intelligents') }}</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Repères calculés à partir des mesures de cette période') }}</p>
                    </div>
                    <x-filament::icon icon="heroicon-o-sparkles"
                        class="size-5 shrink-0 text-emerald-600 dark:text-emerald-300" aria-hidden="true" />
                </div>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($insights as $insight)
                        @php
                            $insightTone = match ($insight['tone']) {
                                'rose' => 'border-rose-200 bg-rose-50/70 dark:border-rose-900/50 dark:bg-rose-950/20',
                                'amber'
                                    => 'border-amber-200 bg-amber-50/70 dark:border-amber-900/50 dark:bg-amber-950/20',
                                'sky' => 'border-sky-200 bg-sky-50/70 dark:border-sky-900/50 dark:bg-sky-950/20',
                                default
                                    => 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-900/50 dark:bg-emerald-950/20',
                            };
                        @endphp
                        <li class="min-w-0 border p-4 {{ $insightTone }}">
                            <h3 class="text-xs font-semibold text-gray-900 dark:text-white">{{ $insight['title'] }}
                            </h3>
                            <p class="mt-1 text-xs leading-5 text-gray-600 dark:text-gray-300">
                                {{ $insight['detail'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </article>
        </section>

        <section
            class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900"
            aria-labelledby="analytics-failed-heading">
            <header
                class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                <div>
                    <h2 id="analytics-failed-heading" class="text-sm font-semibold text-gray-950 dark:text-white">
                        {{ __('Événements HTTP en échec') }}</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __(':count réponse(s) avec un code HTTP 400 ou supérieur sur :period.', ['count' => number_format($failedEventCount, 0, ',', ' '), 'period' => strtolower($periodLabel)]) }}
                    </p>
                </div>
                <a href="#analytics-events-heading"
                    class="inline-flex min-h-9 items-center gap-2 text-xs font-semibold text-emerald-700 underline-offset-4 hover:underline dark:text-emerald-300">
                    <x-filament::icon icon="heroicon-o-clock" class="size-4" aria-hidden="true" />
                    {{ __('Ouvrir le journal') }}
                </a>
            </header>
            <div
                class="grid gap-3 border-b border-gray-100/80 bg-gray-50/50 p-4 dark:border-gray-800/70 dark:bg-gray-950/30 sm:grid-cols-[minmax(12rem,1fr)_auto] sm:items-end sm:px-6">
                <label class="block min-w-0">
                    <span
                        class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Rechercher dans les échecs') }}</span>
                    <input type="search" maxlength="80" wire:model.live.debounce.350ms="failedEventSearch"
                        placeholder="{{ __('Route, méthode ou code…') }}"
                        class="min-h-11 w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        aria-label="{{ __('Rechercher dans les événements HTTP en échec') }}" />
                </label>
                <p class="text-xs text-gray-500 dark:text-gray-400 sm:pb-3" role="status" aria-live="polite">
                    {{ number_format($failedEventResultCount, 0, ',', ' ') }} {{ __('résultat(s)') }}
                    @if ($failedEventSearch !== '')
                        {{ __('pour') }} « {{ $failedEventSearch }} »
                    @endif
                    @if ($failedEventResultCount > 12)
                        · {{ __('12 plus récents affichés') }}
                    @endif
                </p>
            </div>
            @if ($failedEvents->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead
                            class="bg-gray-50/80 text-[11px] uppercase tracking-wide text-gray-500 dark:bg-gray-950/50 dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-3 font-semibold">{{ __('Résultat') }}</th>
                                <th class="px-5 py-3 font-semibold">{{ __('Route / méthode') }}</th>
                                <th class="px-5 py-3 font-semibold">{{ __('Cause probable') }}</th>
                                <th class="px-5 py-3 text-right font-semibold">{{ __('Heure') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($failedEvents as $failedEvent)
                                <tr class="transition-colors hover:bg-gray-50/70 dark:hover:bg-gray-800/30">
                                    <td class="px-5 py-3.5">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-rose-700 ring-1 ring-inset ring-rose-200 dark:bg-rose-400/10 dark:text-rose-300 dark:ring-rose-400/20">
                                            <x-filament::icon icon="heroicon-o-exclamation-circle" class="size-3.5"
                                                aria-hidden="true" />
                                            HTTP {{ $failedEvent->status_code }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span
                                            class="block max-w-64 truncate font-medium text-gray-800 dark:text-gray-200">{{ $failedEvent->route_name ?: __('Route inconnue') }}</span>
                                        <span
                                            class="mt-1 block text-xs text-gray-400">{{ $failedEvent->http_method ?: '—' }}
                                            · {{ $eventLabels[$failedEvent->event] ?? __('Interaction') }}</span>
                                    </td>
                                    <td
                                        class="max-w-sm px-5 py-3.5 text-xs leading-5 text-gray-600 dark:text-gray-300">
                                        {{ $failedEvent->failure_cause }}</td>
                                    <td
                                        class="whitespace-nowrap px-5 py-3.5 text-right text-xs tabular-nums text-gray-500 dark:text-gray-400">
                                        {{ $failedEvent->created_at?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p
                    class="border-t border-gray-100 px-5 py-3 text-xs leading-5 text-gray-500 dark:border-gray-800 dark:text-gray-400">
                    {{ __('La cause est une piste fondée sur le code HTTP. Consultez les journaux Laravel pour le diagnostic exact; aucune exception brute n’est enregistrée ici.') }}
                </p>
            @else
                <div role="status" class="flex min-h-32 flex-col items-center justify-center px-6 py-8 text-center">
                    <x-filament::icon icon="heroicon-o-check-circle"
                        class="size-6 text-emerald-600 dark:text-emerald-300" aria-hidden="true" />
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ $failedEventSearch !== '' ? __('Aucun échec ne correspond à cette recherche.') : __('Aucun échec HTTP sur cette période.') }}
                    </p>
                </div>
            @endif
        </section>

        {{-- Pages consultées, sources et conversions --}}
        <section class="grid w-full min-w-0 max-w-full grid-cols-1 gap-5 xl:grid-cols-2"
            data-portfolio-analytics-breakdown aria-label="{{ __('Pages consultées, sources et conversions') }}">
            <article
                class="min-w-0 w-full max-w-full overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900">
                <header
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span
                            class="grid size-10 place-items-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-400/10 dark:text-blue-300">
                            <x-filament::icon icon="heroicon-o-globe-alt" class="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-950 dark:text-white">
                                {{ __('Pages les plus consultées') }}</h2>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Classement par visites consenties') }}</p>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        <x-filament::icon icon="heroicon-o-bars-3-bottom-left" class="size-4" aria-hidden="true" />
                        {{ count($topPages) }} / 10
                    </span>
                </header>
                @if ($topPages !== [])
                    <div class="p-4 sm:px-5 sm:py-3">
                        <div class="relative w-full min-w-0 max-w-full overflow-hidden"
                            style="height: {{ max(190, min(320, count($topPages) * 28 + 38)) }}px"
                            data-portfolio-bar-chart="{{ json_encode($topPagesChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas
                                class="block h-full w-full outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-gray-900"
                                role="img" tabindex="0"
                                aria-label="{{ __('Graphique horizontal des pages les plus consultées. Les infobulles donnent le nombre de visiteurs uniques et la part des vues.') }}"></canvas>
                        </div>
                        <div class="portfolio-analytics-visually-hidden">
                            <table>
                            <caption>{{ __('Données accessibles du graphique des pages les plus consultées') }}
                            </caption>
                            <thead>
                                <tr>
                                    <th>{{ __('Page') }}</th>
                                    <th>{{ __('Pages vues') }}</th>
                                    <th>{{ __('Visiteurs uniques') }}</th>
                                    <th>{{ __('Part des vues') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topPages as $topPage)
                                    <tr>
                                        <th>{{ $topPage['route'] }}</th>
                                        <td>{{ $topPage['views'] }}</td>
                                        <td>{{ $topPage['visitors'] }}</td>
                                        <td>{{ number_format($topPage['percentage'], 1, ',', ' ') }} %</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div role="status"
                        class="flex min-h-56 flex-col items-center justify-center px-6 py-8 text-center">
                        <span
                            class="grid size-12 place-items-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-400/10 dark:text-blue-300">
                            <x-filament::icon icon="heroicon-o-document-magnifying-glass" class="size-6"
                                aria-hidden="true" />
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('Aucune page mesurée pour cette période') }}</h3>
                        <p class="mt-1 max-w-sm text-xs leading-5 text-gray-500 dark:text-gray-400">
                            {{ __('Les pages apparaîtront ici après une visite enregistrée avec le consentement analytique.') }}
                        </p>
                    </div>
                @endif
            </article>

            <article
                class="min-w-0 w-full max-w-full overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900">
                <header
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span
                            class="grid size-10 place-items-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                            <x-filament::icon icon="heroicon-o-arrow-trending-up" class="size-5"
                                aria-hidden="true" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-gray-950 dark:text-white">
                                {{ __('Sources de trafic') }}</h2>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Origine des visites consenties') }}</p>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        <x-filament::icon icon="heroicon-o-bars-3-bottom-left" class="size-4" aria-hidden="true" />
                        {{ count($sources) }} / 10
                    </span>
                </header>
                @if ($sources !== [])
                    <div class="p-4 sm:px-5 sm:py-3">
                        <div class="relative w-full min-w-0 max-w-full overflow-hidden"
                            style="height: {{ max(190, min(320, count($sources) * 28 + 38)) }}px"
                            data-portfolio-bar-chart="{{ json_encode($sourceChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas
                                class="block h-full w-full outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-gray-900"
                                role="img" tabindex="0"
                                aria-label="{{ __('Graphique horizontal des sources de trafic. Les infobulles indiquent les visites, les visiteurs uniques et leur part.') }}"></canvas>
                        </div>
                        <div class="portfolio-analytics-visually-hidden">
                            <table>
                            <caption>{{ __('Données accessibles du graphique des sources de trafic') }}</caption>
                            <thead>
                                <tr>
                                    <th>{{ __('Source') }}</th>
                                    <th>{{ __('Pages vues') }}</th>
                                    <th>{{ __('Visiteurs uniques') }}</th>
                                    <th>{{ __('Part des vues') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sources as $source)
                                    <tr>
                                        <th>{{ $source['label'] }}</th>
                                        <td>{{ $source['count'] }}</td>
                                        <td>{{ $source['visitors'] }}</td>
                                        <td>{{ number_format($source['percentage'], 1, ',', ' ') }} %</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div role="status"
                        class="flex min-h-56 flex-col items-center justify-center px-6 py-8 text-center">
                        <span
                            class="grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                            <x-filament::icon icon="heroicon-o-arrow-trending-up" class="size-6"
                                aria-hidden="true" />
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('Aucune source détectée pour cette période') }}</h3>
                        <p class="mt-1 max-w-sm text-xs leading-5 text-gray-500 dark:text-gray-400">
                            {{ __('Les sources apparaîtront après une visite enregistrée avec le consentement analytique.') }}
                        </p>
                    </div>
                @endif
                <div class="border-t border-gray-100/80 px-4 py-4 dark:border-gray-800/70 sm:px-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-xs font-semibold text-gray-800 dark:text-gray-100">{{ __('Source / medium estimés') }}</h3>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                {{ __('Canal et réseau détectés; les hôtes référents ne sont pas regroupés ici.') }}</p>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ __('Consentement requis') }}</span>
                    </div>
                    @if ($sourceMediums !== [])
                        <ul class="mt-3 divide-y divide-gray-100 dark:divide-gray-800" aria-label="{{ __('Visites par source / medium estimés') }}">
                            @foreach ($sourceMediums as $sourceMedium)
                                <li wire:key="analytics-source-medium-{{ $loop->index }}-{{ Str::slug($sourceMedium['label']) }}"
                                    class="flex min-w-0 items-center justify-between gap-3 py-2.5">
                                    <span class="min-w-0 truncate text-xs font-medium text-gray-700 dark:text-gray-200"
                                        title="{{ $sourceMedium['label'] }}">{{ $sourceMedium['label'] }}</span>
                                    <span class="shrink-0 text-right text-xs tabular-nums text-gray-600 dark:text-gray-300">
                                        {{ number_format($sourceMedium['views'], 0, ',', ' ') }}
                                        <span class="text-gray-400">· {{ number_format($sourceMedium['visitors'], 0, ',', ' ') }} {{ __('visiteurs') }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p role="status" class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Aucune provenance n’est disponible pour cette période.') }}</p>
                    @endif
                </div>
            </article>

            <article
                class="min-w-0 w-full max-w-full overflow-hidden rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ __('Parcours des formations') }}</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Passage de la consultation à l’apprentissage') }}</p>
                    </div>
                    <x-filament::icon icon="heroicon-o-academic-cap"
                        class="size-5 text-emerald-600 dark:text-emerald-300" />
                </div>
                <div class="mt-5 space-y-4">
                    @foreach ($funnel as $step)
                        <div class="rounded-lg bg-gray-50 p-3.5 dark:bg-gray-950/60">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ $step['label'] }}
                                </p>
                                <p class="text-sm font-bold tabular-nums text-gray-950 dark:text-white">
                                    {{ number_format($step['visitors'], 0, ',', ' ') }}</p>
                            </div>
                            @if ($step['rate'] !== null)
                                <div class="mt-2 flex items-center gap-3">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800"
                                        role="progressbar"
                                        aria-label="{{ __('Taux de conversion :step', ['step' => $step['label']]) }}"
                                        aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $step['rate'] }}"
                                        data-analytics-progress="{{ max(0, min(100, $step['rate'])) }}">
                                        <div data-analytics-progress-fill
                                            class="h-full rounded-full bg-emerald-500 transition-[width] duration-1000 ease-out motion-reduce:transition-none"
                                            style="width: 0%"></div>
                                    </div>
                                    <span
                                        class="w-12 text-right text-[11px] font-semibold tabular-nums text-emerald-700 dark:text-emerald-300">{{ number_format($step['rate'], 1, ',', ' ') }}%</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6"
                aria-labelledby="analytics-event-breakdown-heading">
                <header class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="analytics-event-breakdown-heading" class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ __('Événements par nom') }}</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Volume mesuré et visiteurs distincts sur la période') }}</p>
                    </div>
                    <x-filament::icon icon="heroicon-o-chart-bar" class="size-5 shrink-0 text-amber-600 dark:text-amber-300" aria-hidden="true" />
                </header>
                @if ($eventBreakdown !== [])
                    <ul class="mt-4 divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($eventBreakdown as $eventSummary)
                            <li wire:key="analytics-event-summary-{{ $eventSummary['key'] }}"
                                class="flex min-w-0 items-center justify-between gap-3 py-3">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $eventSummary['is_key_event'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' }}">
                                        <x-filament::icon :icon="$eventSummary['is_key_event'] ? 'heroicon-o-star' : 'heroicon-o-bolt'" class="size-4" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-gray-800 dark:text-gray-100">{{ $eventSummary['label'] }}</p>
                                        @if ($eventSummary['is_key_event'])
                                            <p class="mt-0.5 text-[10px] font-medium text-emerald-700 dark:text-emerald-300">{{ __('Événement clé') }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($eventSummary['count'], 0, ',', ' ') }}</p>
                                    <p class="text-[10px] tabular-nums text-gray-500 dark:text-gray-400">{{ number_format($eventSummary['visitors'], 0, ',', ' ') }} {{ __('visiteurs') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p role="status" class="mt-5 rounded-lg border border-dashed border-gray-200 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        {{ __('Aucun événement mesuré pour cette période.') }}</p>
                @endif
            </article>

            <article class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6"
                aria-labelledby="analytics-conversion-summary-heading">
                <header class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 id="analytics-conversion-summary-heading" class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ __('Taux de visiteurs avec action clé') }}</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Part des visiteurs ayant contacté, demandé une formation ou terminé un module') }}</p>
                    </div>
                    <x-filament::icon icon="heroicon-o-arrow-trending-up" class="size-5 shrink-0 text-emerald-600 dark:text-emerald-300" aria-hidden="true" />
                </header>
                @if ($conversionSummary['total_visitors'] > 0)
                    <div class="mt-5 grid grid-cols-1 items-center gap-4 sm:grid-cols-[minmax(0,9rem)_minmax(0,1fr)] sm:gap-6">
                        <div class="relative mx-auto aspect-square w-full max-w-36 min-w-0"
                            data-portfolio-bar-chart="{{ json_encode($conversionChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                            <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full" role="img" tabindex="0"
                                aria-label="{{ __('Anneau indiquant les visiteurs ayant réalisé une action clé et les autres visiteurs.') }}"></canvas>
                        </div>
                        <dl class="min-w-0 space-y-4">
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Visiteurs avec action clé') }}</dt>
                                <dd class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">
                                    {{ number_format($conversionSummary['rate'], 1, ',', ' ') }}<span class="ml-1 text-sm font-medium text-gray-500">%</span>
                                </dd>
                            </div>
                            <div class="flex flex-wrap gap-x-4 gap-y-2 text-xs text-gray-600 dark:text-gray-300">
                                <span>{{ number_format($conversionSummary['converted_visitors'], 0, ',', ' ') }} {{ __('convertis') }}</span>
                                <span>{{ number_format($conversionSummary['total_visitors'], 0, ',', ' ') }} {{ __('visiteurs uniques') }}</span>
                            </div>
                        </dl>
                    </div>
                    <div class="portfolio-analytics-visually-hidden">
                        <table>
                        <caption>{{ __('Résumé du taux de visiteurs ayant réalisé une action clé') }}</caption>
                        <thead><tr><th>{{ __('Groupe') }}</th><th>{{ __('Visiteurs') }}</th><th>{{ __('Pourcentage') }}</th></tr></thead>
                        <tbody>
                            <tr><th>{{ __('Avec action clé') }}</th><td>{{ $conversionSummary['converted_visitors'] }}</td><td>{{ number_format($conversionSummary['rate'], 1, ',', ' ') }} %</td></tr>
                            <tr><th>{{ __('Sans action clé') }}</th><td>{{ $conversionSummary['other_visitors'] }}</td><td>{{ number_format(max(0, 100 - $conversionSummary['rate']), 1, ',', ' ') }} %</td></tr>
                        </tbody>
                        </table>
                    </div>
                @else
                    <p role="status" class="mt-5 flex min-h-36 items-center justify-center text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Aucun visiteur avec page consultée sur cette période.') }}</p>
                @endif
            </article>

            <article class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6"
                aria-labelledby="analytics-key-event-sources-heading">
                <header class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h2 id="analytics-key-event-sources-heading" class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ __('Actions clés par source') }}</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Canaux ayant amené une inscription, un contact ou une progression') }}</p>
                    </div>
                    <x-filament::icon icon="heroicon-o-cursor-arrow-rays" class="size-5 shrink-0 text-violet-600 dark:text-violet-300" aria-hidden="true" />
                </header>
                @if ($keyEventSources !== [])
                    <div class="mt-4 relative w-full min-w-0 max-w-full overflow-hidden"
                        style="height: {{ max(150, min(230, count($keyEventSources) * 30 + 30)) }}px"
                        data-portfolio-bar-chart="{{ json_encode($keyEventSourceChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                        <canvas wire:ignore data-portfolio-chart-canvas class="block h-full w-full" role="img" tabindex="0"
                            aria-label="{{ __('Graphique horizontal des événements clés par source, avec le nombre de visiteurs uniques et la part du total.') }}"></canvas>
                    </div>
                    <div class="portfolio-analytics-visually-hidden">
                        <table>
                        <caption>{{ __('Données accessibles des événements clés par source') }}</caption>
                        <thead><tr><th>{{ __('Source') }}</th><th>{{ __('Événements clés') }}</th><th>{{ __('Visiteurs uniques') }}</th><th>{{ __('Part') }}</th></tr></thead>
                        <tbody>
                            @foreach ($keyEventSources as $source)
                                <tr><th>{{ $source['label'] }}</th><td>{{ $source['events'] }}</td><td>{{ $source['visitors'] }}</td><td>{{ number_format($source['percentage'], 1, ',', ' ') }} %</td></tr>
                            @endforeach
                        </tbody>
                        </table>
                    </div>
                @else
                    <p role="status" class="mt-5 flex min-h-36 items-center justify-center text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Aucune action clé avec source mesurée sur cette période.') }}</p>
                @endif
            </article>
        </section>
        {{-- Pages consultées, sources et conversions --}}

        <section
            class="min-w-0 overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900"
            aria-labelledby="analytics-events-heading">
            <header
                class="flex flex-wrap items-end justify-between gap-3 border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                <div>
                    <h2 id="analytics-events-heading" class="text-sm font-semibold text-gray-950 dark:text-white">
                        {{ __('Journal des actions et visites') }}</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Les formulaires, actions HTTP et appels Livewire sont enregistrés sans leur contenu.') }}
                    </p>
                </div>
            </header>
            <div
                class="grid gap-3 border-b border-gray-100/80 bg-gray-50/50 p-4 dark:border-gray-800/70 dark:bg-gray-950/30 sm:grid-cols-[minmax(12rem,1fr)_minmax(12rem,0.7fr)_auto] sm:items-end sm:px-6">
                <label class="block min-w-0">
                    <span
                        class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Rechercher dans le journal') }}</span>
                    <input type="search" maxlength="80" wire:model.live.debounce.350ms="eventSearch"
                        placeholder="{{ __('Type, route ou action…') }}"
                        class="min-h-11 w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        aria-label="{{ __('Rechercher dans les événements') }}" />
                </label>
                <label class="block min-w-0">
                    <span
                        class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Type d’événement') }}</span>
                    <x-listbox-select id="analytics-event-filter"
                        aria-label="{{ __('Filtrer par type d’événement') }}" wire:model.live="eventFilter"
                        :options="$eventFilterOptions" class="w-full" />
                </label>
                <button type="button" wire:click="exportEvents" wire:loading.attr="disabled"
                    wire:target="exportEvents"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500">
                    <x-filament::icon icon="heroicon-o-arrow-down-tray" class="size-4" aria-hidden="true" />
                    {{ __('Exporter CSV') }}
                    <span wire:loading wire:target="exportEvents" role="status"
                        class="sr-only">{{ __('Préparation…') }}</span>
                </button>
                <p class="text-xs text-gray-500 dark:text-gray-400 sm:col-span-3" role="status" aria-live="polite">
                    {{ number_format($recentEvents->count(), 0, ',', ' ') }}
                    {{ __('événement(s) affiché(s) sur') }}
                    {{ number_format($recentEventCount, 0, ',', ' ') }}.
                    @if ($recentEventCount > 120)
                        {{ __('Affichage limité aux 120 résultats les plus récents.') }}
                    @endif
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-left text-sm">
                    <thead
                        class="bg-gray-50/80 text-[11px] uppercase tracking-wide text-gray-500 dark:bg-gray-950/50 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3 font-semibold">{{ __('Événement') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Page / action') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Visiteur') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Appareil') }}</th>
                            <th class="px-5 py-3 font-semibold">{{ __('Résultat') }}</th>
                            <th class="px-5 py-3 text-right font-semibold">{{ __('Heure') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <?php if ($recentEvents->isNotEmpty()): ?>
                        <?php foreach ($recentEvents as $recentEvent): ?>
                        <?php
                        $eventLabel = $recentEvent->event === 'user_action' && $recentEvent->action_name ? $recentEvent->action_name : $eventLabels[$recentEvent->event] ?? 'Activité';
                        $eventIcon = $eventIcons[$recentEvent->event] ?? 'heroicon-o-bolt';
                        $eventTone = $eventTones[$recentEvent->event] ?? 'bg-gray-100 text-gray-700 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700';
                        $routeLabel = $recentEvent->route_name ?: ($recentEvent->subject_type ?: 'Interaction');
                        $routeMeta = collect([$recentEvent->http_method ?: 'GET', $recentEvent->subject_type, $recentEvent->social_network ? ucfirst($recentEvent->social_network) : null])
                            ->filter()
                            ->implode(' · ');
                        $statusIsError = $recentEvent->status_code !== null && $recentEvent->status_code >= 400;
                        $deviceLabel = match ($recentEvent->device_type) {
                            'desktop' => __('Ordinateur'),
                            'mobile' => __('Mobile'),
                            'tablet' => __('Tablette'),
                            'bot' => __('Robot'),
                            default => __('Non mesuré'),
                        };
                        $deviceIcon = match ($recentEvent->device_type) {
                            'mobile' => 'heroicon-o-device-phone-mobile',
                            'tablet' => 'heroicon-o-device-tablet',
                            'bot' => 'heroicon-o-cpu-chip',
                            default => 'heroicon-o-computer-desktop',
                        };
                        $platformLabel = in_array($recentEvent->platform, [null, 'not_collected'], true) ? __('Système non mesuré') : ucfirst($recentEvent->platform);
                        $statusTone = $recentEvent->status_code === null ? 'bg-gray-50 text-gray-600 ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700' : ($statusIsError ? 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-400/10 dark:text-rose-300 dark:ring-rose-400/20' : 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/20');
                        ?>
                        <tr id="analytics-event-<?= e($recentEvent->getKey()) ?>"
                            class="hover:bg-gray-50/70 dark:hover:bg-gray-800/30">
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= e($eventTone) ?>">
                                    <x-filament::icon :icon="$eventIcon" class="size-3.5" aria-hidden="true" />
                                    <span><?= e($eventLabel) ?></span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5"><span
                                    class="font-medium text-gray-800 dark:text-gray-200"><?= e($routeLabel) ?></span><span
                                    class="mt-1 block text-xs text-gray-400"><?= e($routeMeta) ?></span></td>
                            <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                <?= e($recentEvent->user?->name ?: ($recentEvent->account_hash ? 'Compte · ' . substr($recentEvent->account_hash, 0, 8) : 'Visiteur')) ?>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                <span class="inline-flex items-center gap-1.5">
                                    <x-filament::icon :icon="$deviceIcon"
                                        class="size-3.5 text-gray-500 dark:text-gray-400" aria-hidden="true" />
                                    <span><?= e($deviceLabel) ?></span>
                                </span>
                                <span class="mt-1 flex items-center gap-1.5 text-gray-400">
                                    <x-filament::icon icon="heroicon-o-globe-alt" class="size-3.5"
                                        aria-hidden="true" />
                                    <span><?= e($platformLabel) ?></span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <?php if ($recentEvent->status_code !== null) { ?>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset <?= e($statusTone) ?>">
                                    <x-filament::icon :icon="$statusIsError ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle'" class="size-3.5" aria-hidden="true" />
                                    <span><?= e(($statusIsError ? __('Erreur') : __('Réussi')) . ' · ' . $recentEvent->status_code) ?></span>
                                </span>
                                <?php } else { ?>
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium ring-1 ring-inset <?= e($statusTone) ?>">
                                    <x-filament::icon icon="heroicon-o-check-circle" class="size-3.5"
                                        aria-hidden="true" />
                                    <span><?= e(__('Événement enregistré')) ?></span>
                                </span>
                                <?php } ?>
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs tabular-nums text-gray-500 dark:text-gray-400">
                                <flux:tooltip content="{{ $recentEvent->created_at?->format('d/m/Y H:i:s') }}"
                                    position="top">
                                    <span><?= e($recentEvent->created_at?->diffForHumans()) ?></span>
                                </flux:tooltip>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="6"
                                class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                {{ $eventSearch !== '' || $eventFilter !== 'all' ? __('Aucun événement ne correspond à ces filtres.') : __('Aucune donnée disponible. Les statistiques apparaîtront après les visites avec consentement analytique ou les actions d’un membre connecté.') }}
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            @if ($hasMoreRecentEvents)
                <div class="border-t border-gray-100 px-4 py-3 text-center dark:border-gray-800">
                    <button type="button" wire:click="loadMoreEvents" wire:loading.attr="disabled"
                        wire:target="loadMoreEvents"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:border-emerald-300 hover:text-emerald-800 disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:border-emerald-700 dark:hover:text-emerald-300">
                        <x-filament::icon icon="heroicon-o-chevron-down" class="size-4" aria-hidden="true" />
                        {{ __('Afficher 24 événements de plus') }}
                    </button>
                </div>
            @endif
        </section>

        <x-filament::callout icon="heroicon-o-shield-check" color="info">
            <x-slot name="heading">Confidentialité des mesures</x-slot>
            <x-slot name="description">
                Présence, pages, appareils, sources et journal d’actions sont mesurés uniquement après consentement
                analytique. Les comptes sont liés au journal ; aucune adresse IP, valeur de formulaire ou contenu
                Livewire n’est conservé. Les durées d’engagement, taux de rebond, villes et audiences ne sont donc pas
                présentés tant qu’ils ne sont pas mesurés avec une méthode fiable et consentie.
            </x-slot>
            <x-slot name="footer">
                <div
                    class="flex flex-col gap-1 text-xs leading-5 text-gray-500 dark:text-gray-400 sm:flex-row sm:items-center sm:justify-between">
                    <span>Mis à jour {{ $refreshedAt }}</span>
                    <span>Conservation des données : 90 jours</span>
                </div>
            </x-slot>
        </x-filament::callout>
    </div>
</x-filament-panels::page>
