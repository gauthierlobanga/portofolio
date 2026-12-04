<?php

use App\Actions\Analytics\BuildPortfolioAnalyticsDashboard;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Analytique des formations')] #[Layout('layouts::app.sidebar')] class extends Component {
    public string $period = '30d';

    public function updatedPeriod(): void
    {
        if (! in_array($this->period, ['24h', '7d', '30d', '90d'], true)) {
            $this->period = '30d';
        }
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $viewer = auth()->user();

        abort_unless($viewer instanceof User, 403);

        $analyticsData = app(BuildPortfolioAnalyticsDashboard::class)($viewer, $this->period);
        $analyticsData['analyticsDimensions'] = [
            ['title' => 'Systèmes détectés', 'description' => 'Windows, macOS, Linux et systèmes mobiles', 'rows' => $analyticsData['platforms']],
            ['title' => 'Types d’appareil', 'description' => 'Ordinateur, mobile et tablette', 'rows' => $analyticsData['devices']],
            ['title' => 'Sources de trafic', 'description' => 'Accès direct, recherche, réseaux sociaux et autres sites', 'rows' => $analyticsData['sources']],
            ['title' => 'Réseaux sociaux', 'description' => 'Origine des visites identifiées comme sociales', 'rows' => $analyticsData['socialNetworks']],
        ];

        return $analyticsData;
    }
};
?>

<flux:main wire:poll.60s.visible class="min-h-dvh bg-[#f4faf8] px-4 py-8 text-[#10231d] dark:bg-[#050d0b] dark:text-[#edf5f2] sm:px-6 lg:px-8 lg:py-10">
        <div class="mx-auto flex w-full max-w-[1600px] flex-col gap-7">
            <header class="relative isolate overflow-hidden rounded-[1.75rem] border border-[#cfe3dc] bg-white p-6 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-8 lg:p-10">
                <div class="pointer-events-none absolute -right-16 -top-28 -z-10 size-80 rounded-full bg-emerald-300/20 blur-3xl dark:bg-emerald-500/10" aria-hidden="true"></div>
                <div class="flex flex-col justify-between gap-7 xl:flex-row xl:items-end">
                    <div class="max-w-3xl">
                        <p class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:border-emerald-900/70 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <span class="relative flex size-2" aria-hidden="true"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-500 opacity-60"></span><span class="relative inline-flex size-2 rounded-full bg-emerald-600 dark:bg-emerald-400"></span></span>
                            {{ __('Suivi en direct') }}
                        </p>
                        <h1 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Analytique des formations') }}</h1>
                        <p class="mt-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Suivi de votre espace formateur') }}</p>
                        <p class="mt-4 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $scopeDescription }} Les statistiques détaillées se mettent à jour automatiquement toutes les minutes après consentement analytique.</p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <x-responsive-select id="trainer-analytics-period" label="{{ __('Période analysée') }}" model="period" :value="$period" :options="$periodOptions" class="w-full sm:min-w-48 sm:w-auto" />
                        @if ($canViewPulse)
                            <flux:button as="a" href="{{ url('/'.trim((string) config('pulse.path', 'pulse'), '/')) }}" variant="outline" icon="chart-bar" class="h-10">
                                {{ __('Monitoring Pulse') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
                <div class="mt-6 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-[#e4eee9] pt-4 text-xs text-[#71877f] dark:border-[#203a32] dark:text-[#8ea39a]">
                    <span>Actualisé {{ $refreshedAt }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ $periodLabel }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ __('Suivi des visiteurs après consentement analytique') }}</span>
                </div>
            </header>

            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="{{ __('Indicateurs de fréquentation') }}">
                @foreach ($metrics as $metric)
                    @php
                        $tone = match ($metric['tone']) {
                            'sky' => ['icon' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300', 'value' => 'text-sky-800 dark:text-sky-300'],
                            'violet' => ['icon' => 'bg-violet-50 text-violet-700 dark:bg-violet-950/50 dark:text-violet-300', 'value' => 'text-violet-800 dark:text-violet-300'],
                            'blue' => ['icon' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300', 'value' => 'text-blue-800 dark:text-blue-300'],
                            'amber' => ['icon' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300', 'value' => 'text-amber-800 dark:text-amber-300'],
                            default => ['icon' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300', 'value' => 'text-emerald-800 dark:text-emerald-300'],
                        };
                    @endphp
                    <article class="rounded-2xl border border-[#d7e6e0] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl {{ $tone['icon'] }}" aria-hidden="true">
                                <flux:icon :name="$metric['icon']" class="size-5" />
                            </span>
                            <span class="font-mono text-[10px] uppercase tracking-wider text-[#8aa198]">{{ $period }}</span>
                        </div>
                        <p class="mt-5 text-sm font-medium text-[#587068] dark:text-[#a6b9b1]">{{ $metric['label'] }}</p>
                        <p class="mt-1 text-3xl font-semibold tracking-tight {{ $tone['value'] }}">{{ number_format($metric['value'], 0, ',', ' ') }}</p>
                        <p class="mt-2 text-xs leading-5 text-[#71877f] dark:text-[#8ea39a]">{{ $metric['detail'] }}</p>
                    </article>
                @endforeach
            </section>

            <section class="grid gap-5 2xl:grid-cols-[minmax(0,1.6fr)_minmax(320px,0.8fr)]">
                <article class="min-w-0 rounded-[1.5rem] border border-[#d7e6e0] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6 lg:p-7">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Tendance de fréquentation') }}</p>
                            <h2 class="mt-2 text-xl font-semibold tracking-tight sm:text-2xl">{{ __('Pages et actions') }}</h2>
                        </div>
                        <div class="flex items-center gap-4 text-xs text-[#587068] dark:text-[#a6b9b1]">
                            <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full bg-emerald-600"></span>{{ __('Pages vues') }}</span>
                            <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full bg-sky-500"></span>{{ __('Actions') }}</span>
                        </div>
                    </div>
                    @php
                        $activityChartData = [
                            'labels' => array_column($activityHistory, 'label'),
                            'series' => [
                                ['label' => 'Pages vues', 'data' => array_column($activityHistory, 'views'), 'color' => '#059669'],
                                ['label' => 'Actions', 'data' => array_column($activityHistory, 'actions'), 'color' => '#0ea5e9'],
                            ],
                        ];
                    @endphp
                    <div
                        class="relative mt-7 h-64 min-w-0 sm:h-72"
                        data-portfolio-activity-chart="{{ json_encode($activityChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                    >
                        <canvas wire:ignore data-portfolio-activity-canvas class="block h-full w-full" role="img" aria-label="{{ __('Évolution des pages vues et des actions selon la période sélectionnée') }}"></canvas>
                    </div>
                    @if ($activityHistory === [])
                        <p class="mt-5 rounded-xl bg-[#f4faf8] px-4 py-3 text-sm text-[#587068] dark:bg-[#091410] dark:text-[#a6b9b1]">{{ __('Aucune activité consentie sur cette période.') }}</p>
                    @endif
                </article>

                <article class="rounded-[1.5rem] border border-[#d7e6e0] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6 lg:p-7">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Présence') }}</p>
                            <h2 class="mt-2 text-xl font-semibold tracking-tight">{{ __('En ligne maintenant') }}</h2>
                        </div>
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300"><span class="size-2 rounded-full bg-emerald-500"></span>{{ number_format($metrics[0]['value'], 0, ',', ' ') }} actifs</span>
                    </div>
                    <div class="mt-5 divide-y divide-[#e8efeb] dark:divide-[#203a32]">
                        @forelse ($onlinePresence as $presence)
                            <div class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                @if ($presence->user)
                                    <x-user-avatar :user="$presence->user" size="size-9" />
                                @else
                                    <span class="flex size-9 items-center justify-center rounded-full bg-[#eaf4f0] text-emerald-800 dark:bg-[#15352b] dark:text-emerald-300"><flux:icon.globe-alt class="size-4" /></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ $presence->user?->name ?? 'Visiteur anonyme' }}</p>
                                    <p class="mt-0.5 truncate text-xs text-[#71877f] dark:text-[#8ea39a]">
                                        @if ($presence->device_type === 'not_collected')
                                            Appareil non collecté
                                        @else
                                            {{ ucfirst($presence->device_type) }} · {{ ucfirst($presence->platform) }}
                                        @endif
                                        @if ($presence->route_name)
                                            · {{ $presence->route_name }}
                                        @endif
                                    </p>
                                </div>
                                <span class="shrink-0 font-mono text-[10px] text-[#82958d]">{{ $presence->last_seen_at?->diffForHumans() }}</span>
                            </div>
                        @empty
                            <div class="rounded-xl bg-[#f4faf8] px-4 py-6 text-center text-sm text-[#71877f] dark:bg-[#091410] dark:text-[#8ea39a]">{{ __('Aucun compte actif sur les cinq dernières minutes.') }}</div>
                        @endforelse
                    </div>
                </article>
            </section>

            <section class="grid gap-5 xl:grid-cols-2">
                @foreach ($analyticsDimensions as $dimension)
                    <article class="rounded-[1.5rem] border border-[#d7e6e0] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
                        <div>
                            <h2 class="text-lg font-semibold">{{ $dimension['title'] }}</h2>
                            <p class="mt-1 text-sm text-[#71877f] dark:text-[#8ea39a]">{{ $dimension['description'] }}</p>
                        </div>
                        <div class="mt-5 space-y-4">
                            @forelse ($dimension['rows'] as $row)
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                        <span class="font-medium">{{ $row['label'] }}</span>
                                        <span class="shrink-0 text-xs text-[#71877f] dark:text-[#8ea39a]">{{ number_format($row['count'], 0, ',', ' ') }} · {{ number_format($row['percentage'], 1, ',', ' ') }} %</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-[#eaf2ee] dark:bg-[#172a24]" role="img" aria-label="{{ $row['label'] }} : {{ $row['percentage'] }} pour cent">
                                        <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ $row['percentage'] }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-xl bg-[#f4faf8] px-4 py-5 text-sm text-[#71877f] dark:bg-[#091410] dark:text-[#8ea39a]">{{ __('Aucune donnée disponible sur cette période.') }}</p>
                            @endforelse
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="grid gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(320px,0.8fr)]">
                <article class="rounded-[1.5rem] border border-[#d7e6e0] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Contenu consulté') }}</p>
                            <h2 class="mt-2 text-xl font-semibold">{{ __('Pages les plus vues') }}</h2>
                        </div>
                        <span class="text-xs text-[#71877f] dark:text-[#8ea39a]">{{ $periodLabel }}</span>
                    </div>
                    <div class="mt-5 divide-y divide-[#e8efeb] dark:divide-[#203a32]">
                        @forelse ($topPages as $page)
                            <div class="flex items-center gap-4 py-3 first:pt-0 last:pb-0">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#eaf4f0] font-mono text-xs font-semibold text-emerald-800 dark:bg-[#15352b] dark:text-emerald-300">{{ $loop->iteration }}</span>
                                <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $page['route'] }}</span>
                                <span class="shrink-0 text-right"><span class="block text-sm font-semibold">{{ number_format($page['views'], 0, ',', ' ') }}</span><span class="text-[11px] text-[#71877f] dark:text-[#8ea39a]">{{ number_format($page['visitors'], 0, ',', ' ') }} visiteurs</span></span>
                            </div>
                        @empty
                            <p class="rounded-xl bg-[#f4faf8] px-4 py-6 text-center text-sm text-[#71877f] dark:bg-[#091410] dark:text-[#8ea39a]">{{ __('Les pages apparaîtront après les premières visites consenties.') }}</p>
                        @endforelse
                    </div>
                </article>

                <article class="rounded-[1.5rem] border border-[#d7e6e0] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Parcours formation') }}</p>
                        <h2 class="mt-2 text-xl font-semibold">Conversion · {{ $periodLabel }}</h2>
                    </div>
                    <div class="mt-5 space-y-3">
                        @foreach ($funnel as $step)
                            <div class="rounded-xl border border-[#e4eee9] bg-[#fbfdfc] p-4 dark:border-[#203a32] dark:bg-[#091410]">
                                <p class="text-sm font-medium text-[#587068] dark:text-[#a6b9b1]">{{ $step['label'] }}</p>
                                <div class="mt-2 flex items-end justify-between gap-3">
                                    <p class="text-2xl font-semibold tracking-tight">{{ number_format($step['visitors'], 0, ',', ' ') }}</p>
                                    @if ($step['rate'] !== null)
                                        <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">{{ number_format($step['rate'], 1, ',', ' ') }} %</p>
                                    @else
                                        <p class="text-xs text-[#71877f] dark:text-[#8ea39a]">{{ __('Base de calcul') }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            </section>

            <section class="rounded-[1.5rem] border border-[#d7e6e0] bg-white p-5 shadow-sm dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6 lg:p-7" aria-labelledby="live-activity-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Fil d’activité') }}</p>
                        <h2 id="live-activity-heading" class="mt-2 text-xl font-semibold">{{ __('Activité récente') }}</h2>
                    </div>
                    <p class="text-xs text-[#71877f] dark:text-[#8ea39a]">{{ __('Les valeurs des formulaires, mots de passe et contenus saisis ne sont jamais enregistrés dans ce fil.') }}</p>
                </div>
                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[680px] border-separate border-spacing-y-2 text-left text-sm">
                        <thead class="text-[11px] font-semibold uppercase tracking-wider text-[#82958d] dark:text-[#81958c]">
                            <tr><th class="px-3 py-2">{{ __('Événement') }}</th><th class="px-3 py-2">{{ __('Compte') }}</th><th class="px-3 py-2">{{ __('Contexte') }}</th><th class="px-3 py-2">{{ __('Appareil') }}</th><th class="px-3 py-2 text-right">{{ __('Heure') }}</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($recentEvents->isNotEmpty()): ?>
                                <?php foreach ($recentEvents as $recentEvent): ?>
                                <?php
                                    $eventLabel = match ($recentEvent->event) {
                                        'page_view' => 'Page consultée',
                                        'user_action' => 'Action utilisateur',
                                        'formation_registration' => 'Demande de formation',
                                        'module_completed' => 'Module terminé',
                                        'search' => 'Recherche',
                                        'contact_submitted' => 'Contact envoyé',
                                        'assistant_question' => 'Question à l’assistant',
                                        default => ucfirst(str_replace('_', ' ', $recentEvent->event)),
                                    };
                                    $eventContext = $recentEvent->action_name ?: ($recentEvent->route_name ?: ($recentEvent->subject_type ?: 'Activité plateforme'));
                                ?>
                                <tr id="trainer-analytics-event-<?= e($recentEvent->getKey()) ?>" class="bg-[#f7fbf9] text-[#334b42] dark:bg-[#091410] dark:text-[#d7e5df]">
                                    <td class="rounded-l-xl px-3 py-3 font-medium"><span class="inline-flex items-center gap-2"><span class="size-2 rounded-full <?= e($recentEvent->event === 'user_action' ? 'bg-sky-500' : 'bg-emerald-600 dark:bg-emerald-400') ?>"></span><?= e($eventLabel) ?></span></td>
                                    <td class="px-3 py-3"><?= e($recentEvent->user?->name ?? 'Visiteur pseudonymisé') ?></td>
                                    <td class="max-w-72 truncate px-3 py-3 font-mono text-xs" title="<?= e($eventContext) ?>"><?= e($eventContext) ?></td>
                                    <td class="px-3 py-3 text-xs"><?= e($recentEvent->device_type ? ucfirst($recentEvent->device_type) : '—') ?><?= e($recentEvent->platform ? ' · '.ucfirst($recentEvent->platform) : '') ?></td>
                                    <td class="rounded-r-xl px-3 py-3 text-right text-xs text-[#71877f] dark:text-[#8ea39a]"><?= e($recentEvent->created_at?->format('H:i · d/m')) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="rounded-xl bg-[#f7fbf9] px-4 py-8 text-center text-sm text-[#71877f] dark:bg-[#091410] dark:text-[#8ea39a]">{{ __('Aucune activité consentie à afficher pour cette période.') }}</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <footer class="rounded-2xl border border-[#d7e6e0] bg-[#eef7f3] px-5 py-4 text-xs leading-5 text-[#587068] dark:border-[#1a332c] dark:bg-[#0a1511] dark:text-[#a6b9b1]">
                Les appareils, systèmes, sources et actions de navigation sont suivis après consentement analytique. La présence d’un compte connecté repose sur son activité de session récente; sans consentement, aucune information sur son appareil, son système ou sa provenance n’est conservée. L’adresse IP, les valeurs saisies et les paramètres de recherche ne sont pas enregistrés dans ce tableau. Les événements analytiques sont purgés après 90 jours.
            </footer>
        </div>
    </flux:main>
