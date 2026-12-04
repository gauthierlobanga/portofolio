<x-filament-panels::page>
    @php
        $metricTones = [
            'emerald' => ['border' => 'border-emerald-200 dark:border-emerald-900/70', 'icon' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300'],
            'sky' => ['border' => 'border-sky-200 dark:border-sky-900/70', 'icon' => 'bg-sky-100 text-sky-800 dark:bg-sky-400/10 dark:text-sky-300'],
            'violet' => ['border' => 'border-violet-200 dark:border-violet-900/70', 'icon' => 'bg-violet-100 text-violet-800 dark:bg-violet-400/10 dark:text-violet-300'],
            'blue' => ['border' => 'border-blue-200 dark:border-blue-900/70', 'icon' => 'bg-blue-100 text-blue-800 dark:bg-blue-400/10 dark:text-blue-300'],
            'amber' => ['border' => 'border-amber-200 dark:border-amber-900/70', 'icon' => 'bg-amber-100 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300'],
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
        $analyticsSections = [
            ['title' => 'Systèmes d’exploitation', 'description' => 'Plateforme détectée dans le navigateur', 'items' => $platforms, 'color' => 'bg-sky-500'],
            ['title' => 'Types d’appareil', 'description' => 'Mobile, tablette, ordinateur et robots', 'items' => $devices, 'color' => 'bg-violet-500'],
            ['title' => 'Sources de trafic', 'description' => 'Origine des visites sur la période', 'items' => $sources, 'color' => 'bg-emerald-500'],
            ['title' => 'Réseaux sociaux', 'description' => 'Visites référées par réseau', 'items' => $socialNetworks, 'color' => 'bg-amber-500'],
        ];
        $activityChartData = [
            'labels' => array_column($activityHistory, 'label'),
            'series' => [
                ['label' => 'Pages vues', 'data' => array_column($activityHistory, 'views'), 'color' => '#10b981'],
                ['label' => 'Actions suivies', 'data' => array_column($activityHistory, 'actions'), 'color' => '#8b5cf6'],
            ],
        ];
    @endphp

    <div
        class="space-y-6 transition-opacity duration-200"
        data-preserve-scroll
        wire:poll.30s.visible
        wire:loading.class="opacity-65"
        wire:target="period"
    >
        <section class="flex flex-col justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:flex-row sm:items-center sm:p-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="relative flex size-2.5">
                        <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-70"></span>
                        <span class="relative inline-flex size-2.5 rounded-full bg-emerald-500"></span>
                    </span>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">Suivi en direct · {{ $periodLabel }}</p>
                </div>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-gray-600 dark:text-gray-300">{{ $scopeDescription }} Appareils et provenance sont mesurés avec consentement analytique. Actualisation automatique toutes les 30 secondes.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-responsive-select
                    id="analytics-period"
                    aria-label="{{ __('Période d’analyse') }}"
                    model="period"
                    :value="$period"
                    :options="$periodOptions"
                    class="w-full sm:w-48 [&>button]:min-h-10 [&>button]:rounded-xl [&>button]:border-gray-200 [&>button]:bg-gray-50 [&>button]:px-3.5 [&>button]:py-2 [&>button]:shadow-none [&>button]:hover:bg-white [&>button]:hover:shadow-none [&>button]:focus-visible:ring-2 dark:[&>button]:border-gray-700 dark:[&>button]:bg-gray-950/60"
                />
                <span wire:loading wire:target="period" role="status" class="inline-flex items-center gap-2 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                    <svg aria-hidden="true" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-80" fill="currentColor" d="M12 3a9 9 0 0 1 9 9h-3a6 6 0 0 0-6-6V3Z" />
                    </svg>
                    {{ __('Actualisation…') }}
                </span>
                @if ($canViewPulse)
                    <a href="{{ url('/'.trim((string) config('pulse.path', 'pulse'), '/')) }}" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-semibold text-gray-700 transition hover:border-emerald-300 hover:text-emerald-800 dark:border-gray-700 dark:text-gray-200 dark:hover:border-emerald-700 dark:hover:text-emerald-300">
                        <x-filament::icon icon="heroicon-o-cpu-chip" class="size-4" />
                        {{ __('Laravel Pulse') }}
                    </a>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900" aria-labelledby="analytics-online-heading">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                <div>
                    <h2 id="analytics-online-heading" class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Présence en ligne') }}</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Activité reçue au cours des cinq dernières minutes') }}</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <span class="size-2 rounded-full bg-emerald-500"></span>
                    {{ number_format($metrics[0]['value'] ?? 0, 0, ',', ' ') }} actif(s)
                </span>
            </header>
            <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3 sm:p-5">
                @forelse ($onlinePresence as $presence)
                    @php
                        $displayName = $presence->user?->name
                            ?: trim(implode(' ', array_filter([$presence->user?->first_name, $presence->user?->last_name])));
                    @endphp
                    <article wire:key="analytics-presence-{{ $presence->visitor_id }}" class="flex min-w-0 items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-gray-950/50">
                        @if ($presence->user)
                            <x-user-avatar :user="$presence->user" size="size-10" shape="rounded-xl" />
                        @else
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-gray-500 shadow-sm dark:bg-gray-900 dark:text-gray-300">
                                <x-filament::icon icon="{{ in_array($presence->device_type, ['mobile', 'tablet'], true) ? 'heroicon-o-device-phone-mobile' : 'heroicon-o-computer-desktop' }}" class="size-5" />
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ $displayName !== '' ? $displayName : 'Visiteur avec consentement' }}</p>
                            <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                {{ $presence->device_type === 'not_collected' ? 'Appareil non mesuré' : ucfirst($presence->device_type) }}
                                · {{ $presence->platform === 'not_collected' ? 'système non mesuré' : ucfirst($presence->platform) }}
                                @if ($presence->route_name)
                                    · {{ $presence->route_name }}
                                @endif
                            </p>
                        </div>
                        <span class="shrink-0 text-[11px] tabular-nums text-gray-400" title="{{ $presence->last_seen_at?->format('d/m/Y H:i:s') }}">{{ $presence->last_seen_at?->locale('fr')->diffForHumans() }}</span>
                    </article>
                @empty
                    <p class="col-span-full rounded-xl border border-dashed border-gray-200 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">{{ __('Aucun visiteur actif pour le moment.') }}</p>
                @endforelse
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="{{ __('Indicateurs d’audience') }}">
            @foreach ($metrics as $metric)
                @php($tone = $metricTones[$metric['tone']] ?? $metricTones['emerald'])
                <article wire:key="portfolio-analytics-metric-{{ Str::slug($metric['label']) }}" class="relative overflow-hidden rounded-2xl border {{ $tone['border'] }} bg-white p-5 shadow-sm dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $metric['label'] }}</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight tabular-nums text-gray-950 dark:text-white">{{ number_format($metric['value'], 0, ',', ' ') }}</p>
                        </div>
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone['icon'] }}">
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
                </article>
            @endforeach
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6" aria-labelledby="analytics-activity-heading">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="analytics-activity-heading" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Audience et activité') }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Pages consultées et actions reçues pendant {{ strtolower($periodLabel) }}.</p>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-gray-600 dark:text-gray-300">
                    <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full bg-emerald-500"></span>{{ __('Pages vues') }}</span>
                    <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full bg-violet-500"></span>{{ __('Actions suivies') }}</span>
                </div>
            </div>
            <div
                class="relative mt-6 h-64 min-w-0 sm:h-72"
                data-portfolio-activity-chart="{{ json_encode($activityChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
            >
                <canvas wire:ignore data-portfolio-activity-canvas class="block h-full w-full" role="img" aria-label="{{ __('Évolution des pages consultées et des actions suivies pendant la période sélectionnée') }}"></canvas>
            </div>
        </section>

        <section class="grid gap-5 xl:grid-cols-4" aria-label="{{ __('Profil et provenance des visiteurs') }}">
            @foreach ($analyticsSections as $section)
                <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="min-h-14">
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $section['title'] }}</h2>
                        <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ $section['description'] }}</p>
                    </div>
                    <div class="mt-4 space-y-4">
                        @forelse ($section['items'] as $item)
                            <div>
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <span class="truncate font-medium text-gray-700 dark:text-gray-200">{{ $item['label'] }}</span>
                                    <span class="shrink-0 tabular-nums text-gray-500 dark:text-gray-400">{{ number_format($item['visitors'], 0, ',', ' ') }} · {{ $item['percentage'] }}%</span>
                                </div>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                    <div class="h-full rounded-full {{ $section['color'] }}" style="width: {{ max(2, min(100, $item['percentage'])) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-gray-200 px-3 py-5 text-center text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">{{ __('Les premières visites consenties apparaîtront ici.') }}</div>
                        @endforelse
                    </div>
                </article>
            @endforeach
        </section>

        <section class="grid gap-5 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
            <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <header class="flex items-end justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Pages les plus consultées') }}</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Classement par visites consenties') }}</p>
                    </div>
                    <span class="text-xs font-medium text-gray-400">{{ count($topPages) }} pages</span>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50/80 text-[11px] uppercase tracking-wide text-gray-500 dark:bg-gray-950/50 dark:text-gray-400">
                            <tr><th class="px-5 py-3 font-semibold">{{ __('Route') }}</th><th class="px-5 py-3 text-right font-semibold">{{ __('Vues') }}</th><th class="px-5 py-3 text-right font-semibold">{{ __('Visiteurs') }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($topPages as $page)
                                <tr wire:key="analytics-page-{{ $page['route'] }}" class="hover:bg-gray-50/70 dark:hover:bg-gray-800/30">
                                    <td class="px-5 py-3.5"><span class="font-medium text-gray-800 dark:text-gray-200">{{ $page['route'] }}</span></td>
                                    <td class="px-5 py-3.5 text-right font-semibold tabular-nums">{{ number_format($page['views'], 0, ',', ' ') }}</td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-gray-500 dark:text-gray-400">{{ number_format($page['visitors'], 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Aucune page mesurée sur cette période.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Parcours des formations') }}</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Passage de la consultation à l’apprentissage') }}</p>
                    </div>
                    <x-filament::icon icon="heroicon-o-academic-cap" class="size-5 text-emerald-600 dark:text-emerald-300" />
                </div>
                <div class="mt-5 space-y-4">
                    @foreach ($funnel as $step)
                        <div class="rounded-xl bg-gray-50 p-3.5 dark:bg-gray-950/60">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ $step['label'] }}</p>
                                <p class="text-sm font-bold tabular-nums text-gray-950 dark:text-white">{{ number_format($step['visitors'], 0, ',', ' ') }}</p>
                            </div>
                            @if ($step['rate'] !== null)
                                <div class="mt-2 flex items-center gap-3">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800"><div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $step['rate']) }}%"></div></div>
                                    <span class="w-12 text-right text-[11px] font-semibold tabular-nums text-emerald-700 dark:text-emerald-300">{{ number_format($step['rate'], 1, ',', ' ') }}%</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900" aria-labelledby="analytics-events-heading">
            <header class="flex flex-wrap items-end justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                <div>
                    <h2 id="analytics-events-heading" class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Journal des actions et visites') }}</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Les formulaires, actions HTTP et appels Livewire sont enregistrés sans leur contenu.') }}</p>
                </div>
                <span class="text-xs font-medium text-gray-400">{{ __('24 événements récents') }}</span>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-left text-sm">
                    <thead class="bg-gray-50/80 text-[11px] uppercase tracking-wide text-gray-500 dark:bg-gray-950/50 dark:text-gray-400">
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
                                $eventLabel = $recentEvent->event === 'user_action' && $recentEvent->action_name
                                    ? $recentEvent->action_name
                                    : ($eventLabels[$recentEvent->event] ?? 'Activité');
                                $routeLabel = $recentEvent->route_name ?: ($recentEvent->subject_type ?: 'Interaction');
                                $statusIsError = $recentEvent->status_code !== null && $recentEvent->status_code >= 400;
                            ?>
                            <tr id="analytics-event-<?= e($recentEvent->getKey()) ?>" class="hover:bg-gray-50/70 dark:hover:bg-gray-800/30">
                                <td class="px-5 py-3.5"><span class="inline-flex rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-200"><?= e($eventLabel) ?></span></td>
                                <td class="px-5 py-3.5"><span class="font-medium text-gray-800 dark:text-gray-200"><?= e($routeLabel) ?></span><span class="mt-1 block text-xs text-gray-400"><?= e($recentEvent->http_method ?: 'GET') ?><?= e($recentEvent->subject_type ? ' · '.$recentEvent->subject_type : '') ?></span></td>
                                <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300"><?= e($recentEvent->user?->name ?: ($recentEvent->account_hash ? 'Compte · '.substr($recentEvent->account_hash, 0, 8) : 'Visiteur')) ?></td>
                                <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300"><?= e(in_array($recentEvent->device_type, [null, 'not_collected'], true) ? 'Non mesuré' : ucfirst($recentEvent->device_type)) ?><span class="mt-1 block text-gray-400"><?= e(in_array($recentEvent->platform, [null, 'not_collected'], true) ? 'Non mesuré' : ucfirst($recentEvent->platform)) ?></span></td>
                                <td class="px-5 py-3.5">
                                    <?php if ($recentEvent->status_code): ?>
                                        <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold <?= e($statusIsError ? 'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300') ?>"><?= e($recentEvent->status_code) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400"><?= e($recentEvent->social_network ? ucfirst($recentEvent->social_network) : '—') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3.5 text-right text-xs tabular-nums text-gray-500 dark:text-gray-400" title="<?= e($recentEvent->created_at?->format('d/m/Y H:i:s')) ?>"><?= e($recentEvent->created_at?->locale('fr')->diffForHumans()) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Aucune donnée disponible. Les statistiques apparaîtront après les visites avec consentement analytique ou les actions d’un membre connecté.') }}</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="flex flex-col gap-2 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-xs leading-5 text-gray-500 dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-400 sm:flex-row sm:items-start sm:justify-between">
            <p>Présence, pages, appareils, sources et journal d’actions sont mesurés uniquement après consentement analytique. Les comptes sont liés au journal ; aucune adresse IP, valeur de formulaire ou contenu Livewire n’est conservé.</p>
            <p class="shrink-0">Mis à jour {{ $refreshedAt }} · Conservation 90 jours</p>
        </footer>
    </div>
</x-filament-panels::page>
