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
        if (!in_array($this->period, ['24h', '7d', '30d', '90d'], true)) {
            $this->period = '30d';
        }
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $viewer = auth()->user();

        abort_unless($viewer instanceof User, 403);

        $analyticsData = app(BuildPortfolioAnalyticsDashboard::class)($viewer, $this->period);
        $analyticsData['analyticsDimensions'] = [['key' => 'platforms', 'title' => 'Systèmes détectés', 'description' => 'Windows, macOS, Linux et systèmes mobiles', 'rows' => $analyticsData['platforms']], ['key' => 'devices', 'title' => 'Types d’appareil', 'description' => 'Ordinateur, mobile et tablette', 'rows' => $analyticsData['devices']], ['key' => 'sources', 'title' => 'Sources de trafic', 'description' => 'Accès direct, recherche, réseaux sociaux et autres sites', 'rows' => $analyticsData['sources']], ['key' => 'social', 'title' => 'Réseaux sociaux', 'description' => 'Origine des visites identifiées comme sociales', 'rows' => $analyticsData['socialNetworks']]];

        return $analyticsData;
    }
};
?>

<flux:main data-no-global-animations wire:poll.60s.visible
    class="min-h-dvh bg-[#f4faf8] px-4 py-8 text-[#10231d] dark:bg-[#050d0b] dark:text-[#edf5f2] sm:px-6 lg:px-8 lg:py-10">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-7">
        <header
            class="relative isolate overflow-hidden rounded-[1.75rem] border border-[#cfe3dc]/70 bg-white p-6 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-8 lg:p-10">
            <div class="pointer-events-none absolute -right-16 -top-28 -z-10 size-80 rounded-full bg-emerald-300/15 blur-3xl dark:bg-emerald-500/10"
                aria-hidden="true"></div>
            <div class="flex flex-col justify-between gap-7 xl:flex-row xl:items-end">
                <div class="max-w-3xl">
                    <p
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-200/80 bg-emerald-50 px-3 py-1.5 font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:border-emerald-900/70 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <flux:icon.arrow-path
                            class="size-3.5 animate-spin text-emerald-700 dark:text-emerald-300 motion-reduce:animate-none"
                            aria-hidden="true" />
                        {{ __('Suivi en direct') }}
                    </p>
                    <h1 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">
                        {{ __('Analytique des formations') }}</h1>
                    <p
                        class="mt-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                        {{ __('Suivi de votre espace formateur') }}</p>
                    <p class="mt-4 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">
                        {{ $scopeDescription }}
                        {{ __('Les statistiques détaillées se mettent à jour automatiquement toutes les minutes après consentement analytique.') }}
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <x-listbox-select
                        id="trainer-analytics-period"
                        :label="__('Période analysée')"
                        wire:model.live="period"
                        :options="$periodOptions"
                        class="w-full sm:min-w-52 sm:w-auto"
                    />
                    @if ($canViewPulse)
                        <flux:button as="a"
                            href="{{ url('/' . trim((string) config('pulse.path', 'pulse'), '/')) }}" variant="outline"
                            icon="chart-bar" class="h-10">
                            {{ __('Monitoring Pulse') }}
                        </flux:button>
                    @endif
                </div>
            </div>
            <div
                class="mt-6 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-[#e4eee9]/80 pt-4 text-xs text-[#71877f] dark:border-[#203a32]/80 dark:text-[#8ea39a]">
                <span>Actualisé {{ $refreshedAt }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $periodLabel }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ __('Suivi des visiteurs après consentement analytique') }}</span>
            </div>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6"
            aria-label="{{ __('Indicateurs de fréquentation') }}">
            @foreach ($metrics as $metric)
                @php
                    $mappedTone = match ($metric['tone']) {
                        'sky', 'blue' => 'blue',
                        'violet' => 'purple',
                        'amber' => 'amber',
                        default => 'emerald',
                    };
                @endphp
                <x-stat-card :label="$metric['label']" :value="number_format($metric['value'], 0, ',', ' ')" :badge="$period" :icon="$metric['icon']" :tone="$mappedTone"
                    :series="[
                        0,
                        max(1, (int) round($metric['value'] * 0.4)),
                        max(1, (int) round($metric['value'] * 0.7)),
                        max(1, (int) $metric['value']),
                    ]" />
            @endforeach
        </section>

        <section class="grid gap-5 2xl:grid-cols-[minmax(0,1.6fr)_minmax(320px,0.8fr)]">
            <article
                class="min-w-0 rounded-[1.5rem] border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6 lg:p-7">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Tendance de fréquentation') }}</p>
                        <h2 class="mt-2 text-xl font-semibold tracking-tight sm:text-2xl">{{ __('Pages et actions') }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-4 text-xs text-[#587068] dark:text-[#a6b9b1]">
                        <span class="inline-flex items-center gap-2"><flux:icon.chart-bar
                                class="size-4 text-emerald-600" aria-hidden="true" />{{ __('Pages vues') }}</span>
                        <span class="inline-flex items-center gap-2">
                            <flux:icon.bolt class="size-4 text-sky-500" aria-hidden="true" />{{ __('Actions') }}
                        </span>
                    </div>
                </div>
                @php
                    $activityChartData = [
                        'labels' => array_column($activityHistory, 'label'),
                        'series' => [
                            [
                                'label' => 'Pages vues',
                                'data' => array_column($activityHistory, 'views'),
                                'color' => '#059669',
                            ],
                            [
                                'label' => 'Actions',
                                'data' => array_column($activityHistory, 'actions'),
                                'color' => '#0ea5e9',
                            ],
                        ],
                    ];
                @endphp
                <div class="relative mt-7 h-64 min-w-0 sm:h-72"
                    data-portfolio-activity-chart="{{ json_encode($activityChartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
                    <canvas wire:ignore data-portfolio-activity-canvas class="block h-full w-full" role="img"
                        aria-label="{{ __('Évolution des pages vues et des actions selon la période sélectionnée') }}"></canvas>
                </div>
                @if ($activityHistory === [])
                    <p
                        class="mt-5 rounded-xl bg-[#f4faf8] px-4 py-3 text-sm text-[#587068] dark:bg-[#091410] dark:text-[#a6b9b1]">
                        {{ __('Aucune activité consentie sur cette période.') }}</p>
                @endif
            </article>

            <article
                class="rounded-[1.5rem] border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6 lg:p-7">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Présence') }}</p>
                        <h2 class="mt-2 text-xl font-semibold tracking-tight">{{ __('En ligne maintenant') }}</h2>
                    </div>
                    <span
                        class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <flux:icon.users class="size-4" aria-hidden="true" />
                        {{ number_format($metrics[0]['value'], 0, ',', ' ') }} actifs
                    </span>
                </div>
                <div class="mt-5 divide-y divide-[#e8efeb] dark:divide-[#203a32]">
                    @forelse ($onlinePresence as $presence)
                        <div class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                            @if ($presence->user)
                                <x-user-avatar :user="$presence->user" size="size-9" />
                            @else
                                <span
                                    class="flex size-9 items-center justify-center rounded-full bg-[#eaf4f0] text-emerald-800 dark:bg-[#15352b] dark:text-emerald-300"><flux:icon.globe-alt
                                        class="size-4" /></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ $presence->user?->name ?? 'Visiteur anonyme' }}</p>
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
                            <span
                                class="shrink-0 font-mono text-[10px] text-[#82958d]">{{ $presence->last_seen_at?->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div
                            class="rounded-xl bg-[#f4faf8] px-4 py-6 text-center text-sm text-[#71877f] dark:bg-[#091410] dark:text-[#8ea39a]">
                            {{ __('Aucun compte actif sur les cinq dernières minutes.') }}</div>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="grid gap-5 xl:grid-cols-2">
            @foreach ($analyticsDimensions as $dimension)
                <article
                    class="rounded-[1.5rem] border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6">
                    <div>
                        <h2 class="text-lg font-semibold">{{ $dimension['title'] }}</h2>
                        <p class="mt-1 text-sm text-[#71877f] dark:text-[#8ea39a]">{{ $dimension['description'] }}</p>
                    </div>
                    <div class="mt-5 space-y-4">
                        @forelse ($dimension['rows'] as $row)
                            @php
                                $rowKey = mb_strtolower((string) ($row['key'] ?? ($row['label'] ?? '')));
                            @endphp
                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                    <span class="inline-flex min-w-0 items-center gap-2.5 font-medium">
                                        <span
                                            class="grid size-7 shrink-0 place-items-center rounded-lg border border-[#dce9e4]/80 bg-[#f7fbf9] text-emerald-800 dark:border-[#203a32] dark:bg-[#091410] dark:text-emerald-300"
                                            aria-hidden="true">
                                            @switch($rowKey)
                                                @case('windows')
                                                    <svg class="size-4 text-sky-600 dark:text-sky-400" viewBox="0 0 24 24"
                                                        fill="currentColor">
                                                        <path
                                                            d="M3 5.5 10.5 4.4v7.1H3V5.5Zm8.5-1.3L21 2.8v8.7h-9.5V4.2ZM3 12.5h7.5v7.1L3 18.5v-6Zm8.5 0H21v8.7l-9.5-1.4v-7.3Z" />
                                                    </svg>
                                                @break

                                                @case('macos')
                                                @case('ios')
                                                    <x-si-apple class="size-3.5 text-zinc-800 dark:text-zinc-200" />
                                                @break

                                                @case('linux')
                                                    <x-si-linux class="size-3.5 text-amber-600 dark:text-amber-400" />
                                                @break

                                                @case('android')
                                                    <x-si-android class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                                @break

                                                @case('chromeos')
                                                    <flux:icon.globe-alt class="size-4 text-blue-600 dark:text-blue-400" />
                                                @break

                                                @case('desktop')
                                                    <flux:icon.computer-desktop class="size-4" />
                                                @break

                                                @case('mobile')
                                                    <flux:icon.device-phone-mobile class="size-4" />
                                                @break

                                                @case('tablet')
                                                    <flux:icon.device-tablet class="size-4" />
                                                @break

                                                @case('direct')
                                                    <flux:icon.cursor-arrow-rays
                                                        class="size-4 text-emerald-600 dark:text-emerald-400" />
                                                @break

                                                @case('search')
                                                    <flux:icon.magnifying-glass
                                                        class="size-4 text-blue-600 dark:text-blue-400" />
                                                @break

                                                @case('social')
                                                    <flux:icon.share class="size-4 text-violet-600 dark:text-violet-400" />
                                                @break

                                                @case('referral')
                                                    <flux:icon.link class="size-4 text-amber-600 dark:text-amber-400" />
                                                @break

                                                @case('internal')
                                                    <flux:icon.arrow-path-rounded-square
                                                        class="size-4 text-teal-600 dark:text-teal-400" />
                                                @break

                                                @case('facebook')
                                                    <x-si-facebook class="size-3.5 text-blue-600" />
                                                @break

                                                @case('instagram')
                                                    <x-si-instagram class="size-3.5 text-pink-600" />
                                                @break

                                                @case('linkedin')
                                                    <svg class="size-3.5 text-sky-700 dark:text-sky-400" viewBox="0 0 24 24"
                                                        fill="currentColor">
                                                        <path
                                                            d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z" />
                                                    </svg>
                                                @break

                                                @case('x')
                                                    <x-si-x class="size-3.5 text-zinc-900 dark:text-white" />
                                                @break

                                                @case('youtube')
                                                    <x-si-youtube class="size-3.5 text-red-600" />
                                                @break

                                                @case('tiktok')
                                                    <x-si-tiktok class="size-3.5 text-zinc-900 dark:text-white" />
                                                @break

                                                @case('discord')
                                                    <x-si-discord class="size-3.5 text-indigo-600" />
                                                @break

                                                @case('reddit')
                                                    <x-si-reddit class="size-3.5 text-orange-600" />
                                                @break

                                                @case('pinterest')
                                                    <x-si-pinterest class="size-3.5 text-red-600" />
                                                @break

                                                @case('whatsapp')
                                                    <x-si-whatsapp class="size-3.5 text-emerald-600" />
                                                @break

                                                @case('threads')
                                                    <x-si-threads class="size-3.5 text-zinc-900 dark:text-white" />
                                                @break

                                                @default
                                                    <flux:icon.globe-alt class="size-4" />
                                            @endswitch
                                        </span>
                                        <span class="truncate">{{ $row['label'] }}</span>
                                    </span>
                                    <span
                                        class="shrink-0 text-xs text-[#71877f] dark:text-[#8ea39a]">{{ number_format($row['count'], 0, ',', ' ') }}
                                        · {{ number_format($row['percentage'], 1, ',', ' ') }} %</span>
                                </div>
                                <div x-data="progressReveal({{ $row['percentage'] }})" x-intersect.once="reveal()"
                                    class="h-2 overflow-hidden rounded-full bg-[#eaf2ee] dark:bg-[#172a24]"
                                    role="img"
                                    aria-label="{{ $row['label'] }} : {{ $row['percentage'] }} pour cent">
                                    <div class="h-full rounded-full bg-emerald-600 transition-[width] duration-1000 ease-out dark:bg-emerald-400 motion-reduce:transition-none"
                                        x-bind:style="{ width: animatedWidth }"></div>
                                </div>
                            </div>
                            @empty
                                <p
                                    class="rounded-xl bg-[#f4faf8] px-4 py-5 text-sm text-[#71877f] dark:bg-[#091410] dark:text-[#8ea39a]">
                                    {{ __('Aucune donnée disponible sur cette période.') }}</p>
                            @endforelse
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="grid gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(320px,0.8fr)]">
                <article
                    class="rounded-[1.5rem] border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p
                                class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                                {{ __('Contenu consulté') }}</p>
                            <h2 class="mt-2 text-xl font-semibold">{{ __('Pages les plus vues') }}</h2>
                        </div>
                        <span class="text-xs text-[#71877f] dark:text-[#8ea39a]">{{ $periodLabel }}</span>
                    </div>
                    <div class="mt-5 divide-y divide-[#e8efeb] dark:divide-[#203a32]">
                        @forelse ($topPages as $page)
                            @php
                                $routeName = (string) ($page['route'] ?? '');
                                $pageIcon = match (true) {
                                    str_contains($routeName, 'formation') => 'academic-cap',
                                    str_contains($routeName, 'project') => 'rectangle-stack',
                                    str_contains($routeName, 'service') => 'briefcase',
                                    str_contains($routeName, 'post') => 'newspaper',
                                    str_contains($routeName, 'skill') => 'cpu-chip',
                                    str_contains($routeName, 'assistant') => 'sparkles',
                                    str_contains($routeName, 'search') => 'magnifying-glass',
                                    str_contains($routeName, 'faq') || str_contains($routeName, 'help')
                                        => 'question-mark-circle',
                                    str_contains($routeName, 'contact') || str_contains($routeName, 'support')
                                        => 'envelope',
                                    str_contains($routeName, 'community') => 'user-group',
                                    str_contains($routeName, 'dashboard') => 'squares-2x2',
                                    str_contains($routeName, 'home') => 'home',
                                    default => 'document-text',
                                };
                            @endphp
                            <div x-cloak x-data="viewportReveal" x-intersect.once="reveal()"
                                x-bind:class="visible ? 'translate-y-0 opacity-100' : 'translate-y-2 opacity-0'"
                                style="transition-delay: {{ min($loop->index * 45, 315) }}ms"
                                class="flex items-center gap-4 py-3 transition-[opacity,transform] duration-500 ease-out first:pt-0 last:pb-0 motion-reduce:translate-y-0 motion-reduce:transition-none">
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-xl border border-[#dce9e4]/80 bg-[#eaf4f0] text-emerald-800 dark:border-[#203a32] dark:bg-[#15352b] dark:text-emerald-300">
                                    <flux:icon :name="$pageIcon" class="size-4.5" />
                                </span>
                                <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $page['route'] }}</span>
                                <span class="shrink-0 text-right"><span
                                        class="block text-sm font-semibold">{{ number_format($page['views'], 0, ',', ' ') }}</span><span
                                        class="text-[11px] text-[#71877f] dark:text-[#8ea39a]">{{ number_format($page['visitors'], 0, ',', ' ') }}
                                        visiteurs</span></span>
                            </div>
                        @empty
                            <p
                                class="rounded-xl bg-[#f4faf8] px-4 py-6 text-center text-sm text-[#71877f] dark:bg-[#091410] dark:text-[#8ea39a]">
                                {{ __('Les pages apparaîtront après les premières visites consenties.') }}</p>
                        @endforelse
                    </div>
                </article>

                <article
                    class="rounded-[1.5rem] border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6">
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Parcours formation') }}</p>
                        <h2 class="mt-2 text-xl font-semibold">Conversion · {{ $periodLabel }}</h2>
                    </div>
                    <div class="mt-5 space-y-3">
                        @foreach ($funnel as $step)
                            <div
                                class="rounded-xl border border-[#e4eee9]/80 bg-[#fbfdfc] p-4 dark:border-[#203a32]/80 dark:bg-[#091410]">
                                <p class="text-sm font-medium text-[#587068] dark:text-[#a6b9b1]">{{ $step['label'] }}</p>
                                <div class="mt-2 flex items-end justify-between gap-3">
                                    <p class="text-2xl font-semibold tracking-tight">
                                        {{ number_format($step['visitors'], 0, ',', ' ') }}</p>
                                    @if ($step['rate'] !== null)
                                        <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">
                                            {{ number_format($step['rate'], 1, ',', ' ') }} %</p>
                                    @else
                                        <p class="text-xs text-[#71877f] dark:text-[#8ea39a]">{{ __('Base de calcul') }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>
            </section>

            <section
                class="rounded-[1.5rem] border border-[#cfe3dc]/70 bg-white p-5 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-6 lg:p-7"
                aria-labelledby="live-activity-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Fil d’activité') }}</p>
                        <h2 id="live-activity-heading" class="mt-2 text-xl font-semibold">{{ __('Activité récente') }}
                        </h2>
                    </div>
                    <p class="text-xs text-[#71877f] dark:text-[#8ea39a]">
                        {{ __('Les valeurs des formulaires, mots de passe et contenus saisis ne sont jamais enregistrés dans ce fil.') }}
                    </p>
                </div>
                <div class="mt-5 w-full min-w-0 overflow-x-auto">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('Événement') }}</flux:table.column>
                            <flux:table.column>{{ __('Compte') }}</flux:table.column>
                            <flux:table.column>{{ __('Contexte') }}</flux:table.column>
                            <flux:table.column>{{ __('Appareil') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Heure') }}</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @forelse ($recentEvents as $recentEvent)
                                @php
                                    [$eventLabel, $eventIcon, $eventColor] = match ($recentEvent->event) {
                                        'page_view' => ['Page consultée', 'eye', 'emerald'],
                                        'user_action' => ['Action utilisateur', 'cursor-arrow-rays', 'sky'],
                                        'formation_registration' => ['Demande de formation', 'academic-cap', 'violet'],
                                        'module_completed' => ['Module terminé', 'check-circle', 'emerald'],
                                        'search' => ['Recherche', 'magnifying-glass', 'amber'],
                                        'contact_submitted' => ['Contact envoyé', 'envelope', 'blue'],
                                        'assistant_question' => ['Question à l’assistant', 'sparkles', 'purple'],
                                        default => [
                                            ucfirst(str_replace('_', ' ', $recentEvent->event)),
                                            'bolt',
                                            'zinc',
                                        ],
                                    };
                                    $eventContext =
                                        $recentEvent->action_name ?:
                                        ($recentEvent->route_name ?:
                                        ($recentEvent->subject_type ?:
                                        'Activité plateforme'));
                                @endphp
                                <flux:table.row :key="$recentEvent->getKey()"
                                    id="trainer-analytics-event-{{ $recentEvent->getKey() }}">
                                    <flux:table.cell variant="strong">
                                        <flux:badge size="sm" :color="$eventColor" :icon="$eventIcon">
                                            {{ $eventLabel }}
                                        </flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        {{ $recentEvent->user?->name ?? 'Visiteur pseudonymisé' }}
                                    </flux:table.cell>
                                    <flux:table.cell class="max-w-72 truncate font-mono text-xs">
                                        <flux:tooltip content="{{ $eventContext }}" position="top" align="start">
                                            <span class="block truncate">{{ $eventContext }}</span>
                                        </flux:tooltip>
                                    </flux:table.cell>
                                    <flux:table.cell class="text-xs">
                                        {{ $recentEvent->device_type ? ucfirst($recentEvent->device_type) : '—' }}{{ $recentEvent->platform ? ' · ' . ucfirst($recentEvent->platform) : '' }}
                                    </flux:table.cell>
                                    <flux:table.cell align="end" class="text-xs text-[#71877f] dark:text-[#8ea39a]">
                                        {{ $recentEvent->created_at?->format('H:i · d/m') }}
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5"
                                        class="py-8 text-center text-sm text-[#71877f] dark:text-[#8ea39a]">
                                        {{ __('Aucune activité consentie à afficher pour cette période.') }}
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                </div>
            </section>

            <footer
                class="rounded-2xl border border-[#cfe3dc]/70 bg-[#eef7f3] px-5 py-4 text-xs leading-5 text-[#587068] dark:border-[#1a332c]/80 dark:bg-[#0a1511] dark:text-[#a6b9b1]">
                Les appareils, systèmes, sources et actions de navigation sont suivis après consentement analytique. La
                présence d’un compte connecté repose sur son activité de session récente; sans consentement, aucune
                information sur son appareil, son système ou sa provenance n’est conservée. L’adresse IP, les valeurs
                saisies et les paramètres de recherche ne sont pas enregistrés dans ce tableau. Les événements analytiques
                sont purgés après 90 jours.
            </footer>
        </div>
    </flux:main>
