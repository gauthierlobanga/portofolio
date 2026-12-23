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
    @endphp

    @if ($autoRefresh)
        <div class="space-y-6 transition-opacity duration-200" data-preserve-scroll wire:poll.30s.visible="refreshIfEnabled"
            wire:loading.class="opacity-65" wire:target="period,eventFilter,eventSearch,refreshNow">
    @else
        <div class="space-y-6 transition-opacity duration-200" data-preserve-scroll
            wire:loading.class="opacity-65" wire:target="period,eventFilter,eventSearch,refreshNow">
    @endif
        <section
            class="grid gap-5 rounded-xl border border-emerald-100/80 bg-gradient-to-br from-white via-white to-emerald-50/60 p-5 dark:border-emerald-900/40 dark:from-gray-900 dark:via-gray-900 dark:to-emerald-950/20 sm:p-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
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
            <div class="grid items-center gap-2 sm:grid-cols-[minmax(13rem,auto)_auto] sm:justify-end">
                <x-listbox-select
                    id="analytics-period"
                    aria-label="{{ __('Période d’analyse') }}"
                    wire:model.live="period"
                    :options="$periodOptions"
                    class="w-full sm:w-52"
                />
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
                <button type="button" wire:click="toggleAutoRefresh" aria-pressed="{{ $autoRefresh ? 'true' : 'false' }}"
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
            class="overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900"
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
            <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3 sm:p-5">
                @forelse ($onlinePresence as $presence)
                    @php
                        $displayName =
                            $presence->user?->name ?:
                            trim(
                                implode(' ', array_filter([$presence->user?->first_name, $presence->user?->last_name])),
                            );
                    @endphp
                    <article wire:key="analytics-presence-{{ $presence->visitor_id }}"
                        class="flex min-w-0 items-center gap-3 rounded-lg border border-gray-100/80 bg-gray-50/70 p-3.5 dark:border-gray-800/70 dark:bg-gray-950/50">
                        @if ($presence->user)
                            <x-user-avatar :user="$presence->user" size="size-10" shape="rounded-lg" />
                        @else
                            <span
                                class="grid size-10 shrink-0 place-items-center rounded-lg bg-white text-gray-500 dark:bg-gray-900 dark:text-gray-300">
                                <x-filament::icon
                                    icon="{{ in_array($presence->device_type, ['mobile', 'tablet'], true) ? 'heroicon-o-device-phone-mobile' : 'heroicon-o-computer-desktop' }}"
                                    class="size-5" />
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                {{ $displayName !== '' ? $displayName : 'Visiteur avec consentement' }}</p>
                            <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                {{ $presence->device_type === 'not_collected' ? 'Appareil non mesuré' : ucfirst($presence->device_type) }}
                                ·
                                {{ $presence->platform === 'not_collected' ? 'système non mesuré' : ucfirst($presence->platform) }}
                                @if ($presence->route_name)
                                    · {{ $presence->route_name }}
                                @endif
                            </p>
                        </div>
                        <flux:tooltip content="{{ $presence->last_seen_at?->format('d/m/Y H:i:s') }}" position="top">
                            <span
                                class="shrink-0 text-[11px] tabular-nums text-gray-400">{{ $presence->last_seen_at?->diffForHumans() }}</span>
                        </flux:tooltip>
                    </article>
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
                                <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-semibold tabular-nums text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300">
                                    {{ number_format($activePage['visitors'], 0, ',', ' ') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 rounded-lg border border-dashed border-gray-200 px-3 py-3 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        {{ __('Aucune page ne remonte pour le moment.') }}</p>
                @endif
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="{{ __('Indicateurs d’audience') }}">
            @foreach ($metrics as $metric)
                @php
                    $tone = $metricTones[$metric['tone']] ?? $metricTones['emerald'];
                @endphp
                <article wire:key="portfolio-analytics-metric-{{ Str::slug($metric['label']) }}"
                    class="relative overflow-hidden rounded-xl border {{ $tone['border'] }} bg-white p-5 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $metric['label'] }}</p>
                            <p
                                class="mt-3 text-3xl font-bold tracking-tight tabular-nums text-gray-950 dark:text-white">
                                {{ number_format($metric['value'], 0, ',', ' ') }}</p>
                        </div>
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $tone['icon'] }}">
                            @if ($metric['tone'] === 'emerald')
                                <x-filament::icon icon="heroicon-o-bolt" class="size-5" />
                            @elseif ($metric['tone'] === 'sky')
                                <x-filament::icon icon="heroicon-o-user-circle" class="size-5" />
                            @elseif ($metric['tone'] === 'violet')
                                <x-filament::icon icon="heroicon-o-users" class="size-5" />
                            @elseif ($metric['tone'] === 'blue')
                                <x-filament::icon icon="heroicon-o-eye" class="size-5" />
                            @else
                                <x-filament::icon icon="heroicon-o-cursor-arrow-rays" class="size-5" />
                            @endif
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
                        <p class="mt-2 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[11px] {{ $comparisonTone }}">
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

        <section
            class="rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6"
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

        <section class="grid gap-5 xl:grid-cols-3" aria-label="{{ __('Profil des visiteurs') }}">
            @foreach ($analyticsSections as $section)
                <article
                    class="rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900">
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
                                    'si-apple', 'si-x', 'si-tiktok', 'si-threads', 'linkedin' => 'text-gray-900 dark:text-white',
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
                                            <svg class="size-4 {{ $itemIconTone }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 5.5 10.5 4.4v7.1H3V5.5Zm8.5-1.3L21 2.8v8.7h-9.5V4.2ZM3 12.5h7.5v7.1L3 18.5v-6Zm8.5 0H21v8.7l-9.5-1.4v-7.3Z" /></svg>
                                        @elseif ($itemIcon === 'linkedin')
                                            <svg class="size-4 {{ $itemIconTone }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z" /></svg>
                                        @elseif (str_starts_with($itemIcon, 'si-'))
                                            <x-dynamic-component :component="$itemIcon" class="size-4 {{ $itemIconTone }}" />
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

            <section class="grid gap-5 xl:grid-cols-3" aria-label="{{ __('Pages consultées, sources et conversions') }}">
                <article
                    class="overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900">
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
                            <div class="relative min-w-0"
                                style="height: {{ max(190, min(320, count($topPages) * 28 + 38)) }}px"
                                data-portfolio-bar-chart="{{ json_encode($topPagesChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                                <canvas wire:ignore data-portfolio-chart-canvas
                                    class="block h-full w-full outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-gray-900"
                                    role="img" tabindex="0"
                                    aria-label="{{ __('Graphique horizontal des pages les plus consultées. Les infobulles donnent le nombre de visiteurs uniques et la part des vues.') }}"></canvas>
                            </div>
                            <table class="sr-only">
                                <caption>{{ __('Données accessibles du graphique des pages les plus consultées') }}</caption>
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
                    class="overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900">
                    <header
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100/80 px-5 py-4 dark:border-gray-800/70 sm:px-6">
                        <div class="flex items-center gap-3">
                            <span
                                class="grid size-10 place-items-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <x-filament::icon icon="heroicon-o-arrow-trending-up" class="size-5" aria-hidden="true" />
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
                            <div class="relative min-w-0"
                                style="height: {{ max(190, min(320, count($sources) * 28 + 38)) }}px"
                                data-portfolio-bar-chart="{{ json_encode($sourceChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                                <canvas wire:ignore data-portfolio-chart-canvas
                                    class="block h-full w-full outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-gray-900"
                                    role="img" tabindex="0"
                                    aria-label="{{ __('Graphique horizontal des sources de trafic. Les infobulles indiquent les visites, les visiteurs uniques et leur part.') }}"></canvas>
                            </div>
                            <table class="sr-only">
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
                    @else
                        <div role="status"
                            class="flex min-h-56 flex-col items-center justify-center px-6 py-8 text-center">
                            <span
                                class="grid size-12 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <x-filament::icon icon="heroicon-o-arrow-trending-up" class="size-6" aria-hidden="true" />
                            </span>
                            <h3 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">
                                {{ __('Aucune source détectée pour cette période') }}</h3>
                            <p class="mt-1 max-w-sm text-xs leading-5 text-gray-500 dark:text-gray-400">
                                {{ __('Les sources apparaîtront après une visite enregistrée avec le consentement analytique.') }}
                            </p>
                        </div>
                    @endif
                </article>

                <article
                    class="rounded-xl border border-gray-200/70 bg-white p-5 dark:border-gray-800/70 dark:bg-gray-900 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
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
            </section>

            <section
                class="overflow-hidden rounded-xl border border-gray-200/70 bg-white dark:border-gray-800/70 dark:bg-gray-900"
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
                <div class="grid gap-3 border-b border-gray-100/80 bg-gray-50/50 p-4 dark:border-gray-800/70 dark:bg-gray-950/30 sm:grid-cols-[minmax(12rem,1fr)_minmax(12rem,0.7fr)_auto] sm:items-end sm:px-6">
                    <label class="block min-w-0">
                        <span class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Rechercher dans le journal') }}</span>
                        <input type="search" maxlength="80" wire:model.live.debounce.350ms="eventSearch"
                            placeholder="{{ __('Type, route ou action…') }}"
                            class="min-h-11 w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            aria-label="{{ __('Rechercher dans les événements') }}" />
                    </label>
                    <label class="block min-w-0">
                        <span class="mb-1.5 block text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Type d’événement') }}</span>
                        <x-listbox-select id="analytics-event-filter" aria-label="{{ __('Filtrer par type d’événement') }}"
                            wire:model.live="eventFilter" :options="$eventFilterOptions" class="w-full" />
                    </label>
                    <button type="button" wire:click="exportEvents" wire:loading.attr="disabled" wire:target="exportEvents"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500">
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="size-4" aria-hidden="true" />
                        {{ __('Exporter CSV') }}
                        <span wire:loading wire:target="exportEvents" role="status" class="sr-only">{{ __('Préparation…') }}</span>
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
                            $routeMeta = collect([$recentEvent->http_method ?: 'GET', $recentEvent->subject_type, $recentEvent->social_network ? ucfirst($recentEvent->social_network) : null])->filter()->implode(' · ');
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
                            $statusTone = $recentEvent->status_code === null
                                ? 'bg-gray-50 text-gray-600 ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700'
                                : ($statusIsError
                                    ? 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-400/10 dark:text-rose-300 dark:ring-rose-400/20'
                                    : 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/20');
                            ?>
                            <tr id="analytics-event-<?= e($recentEvent->getKey()) ?>"
                                class="hover:bg-gray-50/70 dark:hover:bg-gray-800/30">
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= e($eventTone) ?>">
                                        <x-filament::icon :icon="$eventIcon" class="size-3.5" aria-hidden="true" />
                                        <span><?= e($eventLabel) ?></span>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5"><span class="font-medium text-gray-800 dark:text-gray-200"><?= e($routeLabel) ?></span><span class="mt-1 block text-xs text-gray-400"><?= e($routeMeta) ?></span></td>
                                <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                    <?= e($recentEvent->user?->name ?: ($recentEvent->account_hash ? 'Compte · ' . substr($recentEvent->account_hash, 0, 8) : 'Visiteur')) ?>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-filament::icon :icon="$deviceIcon" class="size-3.5 text-gray-500 dark:text-gray-400" aria-hidden="true" />
                                        <span><?= e($deviceLabel) ?></span>
                                    </span>
                                    <span class="mt-1 flex items-center gap-1.5 text-gray-400">
                                        <x-filament::icon icon="heroicon-o-globe-alt" class="size-3.5" aria-hidden="true" />
                                        <span><?= e($platformLabel) ?></span>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <?php if ($recentEvent->status_code !== null) { ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset <?= e($statusTone) ?>">
                                            <x-filament::icon :icon="$statusIsError ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle'" class="size-3.5" aria-hidden="true" />
                                            <span><?= e(($statusIsError ? __('Erreur') : __('Réussi')).' · '.$recentEvent->status_code) ?></span>
                                        </span>
                                    <?php } else { ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium ring-1 ring-inset <?= e($statusTone) ?>">
                                            <x-filament::icon icon="heroicon-o-check-circle" class="size-3.5" aria-hidden="true" />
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
                        <button type="button" wire:click="loadMoreEvents" wire:loading.attr="disabled" wire:target="loadMoreEvents"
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
                    Livewire n’est conservé.
                </x-slot>
                <x-slot name="footer">
                    <div class="flex flex-col gap-1 text-xs leading-5 text-gray-500 dark:text-gray-400 sm:flex-row sm:items-center sm:justify-between">
                        <span>Mis à jour {{ $refreshedAt }}</span>
                        <span>Conservation des données : 90 jours</span>
                    </div>
                </x-slot>
            </x-filament::callout>
        </div>
    </x-filament-panels::page>
