<?php

use App\Models\Announcement;
use App\Models\CompetitionSeason;
use App\Support\SearchTerm;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Classement de la saison | Concours GauDev')] #[Layout('layouts::main')] class extends Component
{
    #[Url(as: 'season')]
    public string $seasonId = '';

    #[Url(as: 'epreuve', except: 'all')]
    public string $announcementId = 'all';

    #[Url(as: 'format', except: 'all')]
    public string $format = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'tri', except: 'points')]
    public string $sortBy = 'points';

    public function mount(): void
    {
        $this->search = SearchTerm::normalize($this->search);

        if (blank($this->seasonId)) {
            $this->seasonId = (string) (CompetitionSeason::query()
                ->whereIn('status', ['active', 'finished'])
                ->latest('starts_at')
                ->value('id') ?? '');
        }
    }

    public function updatedSearch(string $value): void
    {
        $this->search = SearchTerm::normalize($value);
    }

    public function updatedSeasonId(): void
    {
        $this->announcementId = 'all';
        $this->format = 'all';
    }

    public function resetFilters(): void
    {
        $this->announcementId = 'all';
        $this->format = 'all';
        $this->search = '';
        $this->sortBy = 'points';
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $formats = Announcement::competitionFormats();

        if (! in_array($this->format, ['all', ...array_keys($formats)], true)) {
            $this->format = 'all';
        }

        if (! in_array($this->sortBy, ['points', 'average', 'challenges'], true)) {
            $this->sortBy = 'points';
        }

        $seasons = CompetitionSeason::query()
            ->whereIn('status', ['active', 'completed'])
            ->orderByDesc('starts_at')
            ->get();

        $season = blank($this->seasonId)
            ? $seasons->first()
            : ($seasons->firstWhere('id', $this->seasonId) ?? $seasons->first());

        $seasonChallenges = collect();
        $publishedChallenges = collect();
        $openChallenges = collect();
        $allRankedEntries = collect();
        $entries = collect();
        $mySeasonSummary = null;
        $seasonProgressPercent = null;

        if ($season instanceof CompetitionSeason) {
            if ($season->starts_at && $season->ends_at && $season->ends_at->gt($season->starts_at)) {
                $totalDuration = max(1, $season->starts_at->diffInSeconds($season->ends_at));
                $elapsed = max(0, min($totalDuration, $season->starts_at->diffInSeconds(now(), false)));
                $seasonProgressPercent = (int) round(($elapsed / $totalDuration) * 100);
            }

            $seasonChallenges = Announcement::query()
                ->where('competition_season_id', $season->getKey())
                ->where('event_type', 'competition')
                ->where('target_audience', 'all')
                ->where('is_active', true)
                ->withCount(['registrations as public_entries_count' => fn ($query) => $query
                    ->whereNotNull('competition_submission_submitted_at')
                    ->where('competition_public_consent', true)
                    ->whereNotNull('competition_score')])
                ->orderByRaw('CASE WHEN competition_results_published_at IS NOT NULL THEN 0 ELSE 1 END')
                ->orderByDesc('competition_results_published_at')
                ->orderBy('event_starts_at')
                ->get();

            $publishedChallenges = $seasonChallenges
                ->whereNotNull('competition_results_published_at')
                ->where('competition_show_leaderboard', true)
                ->values();
            $openChallenges = $seasonChallenges->whereNull('competition_results_published_at')->values();

            if ($this->announcementId !== 'all' && ! $publishedChallenges->contains('id', $this->announcementId)) {
                $this->announcementId = 'all';
            }

            $rawEntries = DB::table('announcement_registrations as registrations')
                ->join('announcements', 'announcements.id', '=', 'registrations.announcement_id')
                ->where('announcements.competition_season_id', $season->getKey())
                ->where('announcements.event_type', 'competition')
                ->whereNotNull('announcements.competition_results_published_at')
                ->where('announcements.competition_show_leaderboard', true)
                ->whereNotNull('registrations.competition_submission_submitted_at')
                ->where('registrations.competition_public_consent', true)
                ->whereNotNull('registrations.user_id')
                ->whereNotNull('registrations.competition_score')
                ->when($this->announcementId !== 'all', function ($query): void {
                    $query->where('announcements.id', $this->announcementId);
                })
                ->when($this->format !== 'all', function ($query): void {
                    $query->where('announcements.competition_format', $this->format);
                })
                ->select([
                    'registrations.user_id',
                    'registrations.competition_pseudonym',
                    'registrations.competition_score',
                    'registrations.competition_rank',
                    'registrations.competition_submission_submitted_at',
                    'announcements.id as announcement_id',
                    'announcements.title as announcement_title',
                    'announcements.competition_format',
                    'announcements.competition_results_published_at',
                ])
                ->get();

            $authUserId = Auth::id();

            $allRankedEntries = $rawEntries->groupBy('user_id')
                ->map(function (Collection $registrations, string $userId) use ($authUserId, $formats): object {
                    $ordered = $registrations->sortByDesc('competition_results_published_at')->values();
                    $scoreSum = round($registrations->sum(fn (object $item): float => (float) $item->competition_score), 2);
                    $challengeCount = $registrations->count();
                    $bestRank = $registrations
                        ->pluck('competition_rank')
                        ->filter(fn (mixed $rank): bool => $rank !== null)
                        ->map(fn (mixed $rank): int => (int) $rank)
                        ->min();
                    $podiumCount = $registrations
                        ->filter(fn (object $item): bool => $item->competition_rank !== null && (int) $item->competition_rank <= 3)
                        ->count();
                    $lastSubmittedAt = $registrations
                        ->pluck('competition_submission_submitted_at')
                        ->filter()
                        ->max();

                    $breakdown = $ordered->map(fn (object $item): array => [
                        'announcement_id' => (string) $item->announcement_id,
                        'title' => (string) $item->announcement_title,
                        'format' => $formats[$item->competition_format] ?? __('Concours'),
                        'score' => round((float) $item->competition_score, 2),
                        'rank' => $item->competition_rank !== null ? (int) $item->competition_rank : null,
                    ])->all();

                    return (object) [
                        'pseudonym' => $ordered->first()->competition_pseudonym ?: __('Candidat'),
                        'score' => $scoreSum,
                        'average_score' => $challengeCount > 0 ? round($scoreSum / $challengeCount, 2) : 0.0,
                        'challenges' => $challengeCount,
                        'best_rank' => $bestRank,
                        'podiums' => $podiumCount,
                        'last_submitted_at' => $lastSubmittedAt ? Carbon::parse($lastSubmittedAt) : null,
                        'is_current_user' => $authUserId !== null && (string) $authUserId === $userId,
                        'breakdown' => $breakdown,
                    ];
                })
                ->sort(function (object $a, object $b): int {
                    if ($b->score !== $a->score) {
                        return $b->score <=> $a->score;
                    }

                    if ($b->challenges !== $a->challenges) {
                        return $b->challenges <=> $a->challenges;
                    }

                    return ($a->best_rank ?? PHP_INT_MAX) <=> ($b->best_rank ?? PHP_INT_MAX);
                })
                ->take(100)
                ->values()
                ->map(function (object $entry, int $index): object {
                    $entry->rank = $index + 1;

                    return $entry;
                });

            $entries = $allRankedEntries;

            $searchTerm = mb_strtolower(SearchTerm::normalize($this->search));
            if ($searchTerm !== '') {
                $entries = $entries->filter(
                    fn (object $entry): bool => str_contains(mb_strtolower($entry->pseudonym), $searchTerm),
                )->values();
            }

            if ($this->sortBy === 'average') {
                $entries = $entries->sortByDesc('average_score')->values();
            } elseif ($this->sortBy === 'challenges') {
                $entries = $entries->sortByDesc('challenges')->values();
            }

            if ($authUserId !== null) {
                $myRows = DB::table('announcement_registrations as registrations')
                    ->join('announcements', 'announcements.id', '=', 'registrations.announcement_id')
                    ->where('announcements.competition_season_id', $season->getKey())
                    ->where('announcements.event_type', 'competition')
                    ->whereNotNull('announcements.competition_results_published_at')
                    ->whereNotNull('registrations.competition_submission_submitted_at')
                    ->where('registrations.user_id', $authUserId)
                    ->whereNotNull('registrations.competition_score')
                    ->select([
                        'registrations.competition_pseudonym',
                        'registrations.competition_score',
                        'registrations.competition_rank',
                        'registrations.competition_public_consent',
                    ])
                    ->get();

                if ($myRows->isNotEmpty()) {
                    $myScore = round($myRows->sum(fn (object $row): float => (float) $row->competition_score), 2);
                    $publicEntry = $allRankedEntries->firstWhere('is_current_user', true);
                    $hasPublicConsent = $myRows->contains(fn (object $row): bool => (bool) $row->competition_public_consent);

                    $mySeasonSummary = (object) [
                        'pseudonym' => $myRows->first()->competition_pseudonym ?: __('Vous'),
                        'score' => $myScore,
                        'challenges' => $myRows->count(),
                        'best_rank' => $myRows->pluck('competition_rank')->filter()->map(fn (mixed $r): int => (int) $r)->min(),
                        'public_rank' => $publicEntry?->rank,
                        'is_public' => $hasPublicConsent,
                    ];
                }
            }
        }

        $topScore = (float) ($allRankedEntries->first()?->score ?? 0);
        $averageSeasonScore = $allRankedEntries->isNotEmpty()
            ? round((float) $allRankedEntries->avg('score'), 1)
            : 0.0;

        $showPodium = $allRankedEntries->count() >= 1
            && trim($this->search) === ''
            && $this->sortBy === 'points';

        $podiumEntries = $showPodium ? $allRankedEntries->take(3) : collect();

        $availableFormats = $publishedChallenges
            ->pluck('competition_format')
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $fmt): array => [$fmt => $formats[$fmt] ?? ucfirst($fmt)])
            ->all();

        $hasActiveFilters = $this->announcementId !== 'all'
            || $this->format !== 'all'
            || trim($this->search) !== ''
            || $this->sortBy !== 'points';

        return [
            'seasons' => $seasons,
            'season' => $season,
            'seasonProgressPercent' => $seasonProgressPercent,
            'publishedChallenges' => $publishedChallenges,
            'openChallenges' => $openChallenges,
            'availableFormats' => $availableFormats,
            'allRankedCount' => $allRankedEntries->count(),
            'entries' => $entries,
            'podiumEntries' => $podiumEntries,
            'topScore' => $topScore,
            'averageSeasonScore' => $averageSeasonScore,
            'mySeasonSummary' => $mySeasonSummary,
            'hasActiveFilters' => $hasActiveFilters,
            'formats' => $formats,
        ];
    }
};
?>

<div class="competition-interface min-h-dvh bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    {{-- Architectural Header --}}
    <header class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-40 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 pb-8 pt-7 sm:px-6 sm:pb-10 sm:pt-9 lg:px-8">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <a href="{{ route('concours.index') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Concours') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Classement de la saison') }}</span>
            </nav>

            <div class="mt-6 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                <div class="min-w-0 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                            <flux:icon.trophy class="size-3.5" aria-hidden="true" />
                            {{ __('Ligue & classement officiel') }}
                        </span>
                        @if ($season)
                            <span class="inline-flex items-center gap-1.5 rounded-xs border px-2.5 py-1 text-[11px] font-semibold {{ $season->status === 'active' ? 'border-emerald-600/25 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300' : 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#4f6d63] dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#9cb2a9]' }}">
                                <flux:icon :name="$season->status === 'active' ? 'bolt' : 'check-circle'" class="size-3.5" />
                                {{ $season->status === 'active' ? __('Saison en cours') : __('Saison clôturée') }}
                            </span>
                        @endif
                    </div>

                    <h1 class="site-public-hero-title mt-3.5 max-w-4xl text-balance font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                        {{ $season?->title ?? __('Classement des concours') }}
                    </h1>
                    <p class="site-public-hero-subtitle mt-2.5 max-w-2xl text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ filled($season?->description) ? $season->description : __('Les points obtenus sur chaque concours publié de la saison s’additionnent. Seuls les participants ayant donné leur accord apparaissent publiquement.') }}
                    </p>

                    @if ($season?->starts_at || $season?->ends_at)
                        <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.calendar-days class="size-4 text-emerald-600 dark:text-emerald-400" />
                                {{ $season->starts_at?->translatedFormat('d M Y') ?? '—' }} → {{ $season->ends_at?->translatedFormat('d M Y') ?? __('En cours') }}
                            </span>
                            @if ($seasonProgressPercent !== null)
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-1.5 w-24 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]">
                                        <span class="block h-full rounded-xs bg-emerald-600 dark:bg-emerald-400" style="width: {{ $seasonProgressPercent }}%"></span>
                                    </span>
                                    <span class="font-mono text-[11px] font-semibold">{{ $seasonProgressPercent }} %</span>
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    @if ($seasons->isNotEmpty())
                        <div class="min-w-56">
                            <label for="season-selector" class="mb-1 block text-[11px] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                {{ __('Saison affichée') }}
                            </label>
                            <flux:select id="season-selector" wire:model.live="seasonId" size="sm">
                                @foreach ($seasons as $option)
                                    <flux:select.option value="{{ $option->id }}">
                                        {{ $option->title }} ({{ $option->status === 'active' ? __('En cours') : __('Terminée') }})
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                    @endif
                    <div class="sm:pt-5">
                        <a href="{{ route('concours.index') }}" wire:navigate
                            class="inline-flex h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:text-emerald-300">
                            <flux:icon.arrow-left class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ __('Tous les concours') }}
                        </a>
                    </div>
                </div>
            </div>

            {{-- Season KPIs --}}
            <div class="mt-7 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Candidats classés') }}</span>
                        <flux:icon.users class="size-4 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <p class="mt-1.5 font-mono text-2xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ number_format($allRankedCount) }}</p>
                </div>
                <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Épreuves publiées') }}</span>
                        <flux:icon.flag class="size-4 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <p class="mt-1.5 font-mono text-2xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">
                        {{ $publishedChallenges->count() }}
                        @if ($openChallenges->isNotEmpty())
                            <span class="text-xs font-normal text-[#5c7d71] dark:text-[#8ea99e]">/ {{ $publishedChallenges->count() + $openChallenges->count() }}</span>
                        @endif
                    </p>
                </div>
                <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Meilleur cumul') }}</span>
                        <flux:icon.sparkles class="size-4 text-amber-500" />
                    </div>
                    <p class="mt-1.5 font-mono text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                        {{ $topScore > 0 ? number_format($topScore, 0, ',', ' ').' pts' : '—' }}
                    </p>
                </div>
                <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Moyenne saison') }}</span>
                        <flux:icon.chart-bar class="size-4 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <p class="mt-1.5 font-mono text-2xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">
                        {{ $averageSeasonScore > 0 ? number_format($averageSeasonScore, 1, ',', ' ').' pts' : '—' }}
                    </p>
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        {{-- Personal Authenticated Summary --}}
        @if ($mySeasonSummary)
            <section aria-label="{{ __('Votre classement personnel') }}"
                class="flex flex-col justify-between gap-4 rounded-sm border border-emerald-600/30 bg-white p-5 sm:flex-row sm:items-center dark:border-emerald-400/25 dark:bg-[#0c1815]">
                <div class="flex items-start gap-3.5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 font-mono text-sm font-bold text-emerald-700 dark:text-emerald-300">
                        {{ $mySeasonSummary->public_rank ? '#'.$mySeasonSummary->public_rank : '—' }}
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-[#0b1f1a] dark:text-white">{{ __('Votre bilan cette saison : :name', ['name' => $mySeasonSummary->pseudonym]) }}</p>
                            @if (! $mySeasonSummary->is_public)
                                <span class="rounded-xs border border-amber-500/25 bg-amber-500/10 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:text-amber-300">
                                    {{ __('Visible uniquement par vous (classement public désactivé)') }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ trans_choice('1 épreuve validée|:count épreuves validées', $mySeasonSummary->challenges, ['count' => $mySeasonSummary->challenges]) }}
                            @if ($mySeasonSummary->best_rank)
                                · {{ __('Meilleur rang : #:rank', ['rank' => $mySeasonSummary->best_rank]) }}
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <span class="block text-[11px] uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Total cumulé') }}</span>
                        <strong class="font-mono text-xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                            {{ number_format($mySeasonSummary->score, 0, ',', ' ') }} pts
                        </strong>
                    </div>
                </div>
            </section>
        @endif

        {{-- Top 3 Podium Showcase --}}
        @if ($podiumEntries->isNotEmpty())
            <section aria-label="{{ __('Podium de la saison') }}" class="grid gap-4 md:grid-cols-3">
                @foreach ($podiumEntries as $podium)
                    @php
                        $podiumStyle = match ($podium->rank) {
                            1 => [
                                'badge' => __('1ʳᵉ place · Leader'),
                                'border' => 'border-amber-500/40 dark:border-amber-400/35',
                                'chip' => 'border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-300',
                                'icon' => 'trophy',
                            ],
                            2 => [
                                'badge' => __('2ᵉ place'),
                                'border' => 'border-emerald-600/30 dark:border-emerald-400/25',
                                'chip' => 'border-emerald-600/25 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300',
                                'icon' => 'sparkles',
                            ],
                            default => [
                                'badge' => __('3ᵉ place'),
                                'border' => 'border-emerald-950/[0.12] dark:border-white/[0.12]',
                                'chip' => 'border-emerald-950/[0.12] bg-[#f8fbf9] text-[#345448] dark:border-white/[0.12] dark:bg-[#08120e] dark:text-[#b8cdc4]',
                                'icon' => 'star',
                            ],
                        };
                    @endphp
                    <article wire:key="podium-rank-{{ $podium->rank }}"
                        class="flex flex-col justify-between rounded-sm border bg-white p-5 dark:bg-[#0c1815] {{ $podiumStyle['border'] }}">
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-1.5 rounded-xs border px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider {{ $podiumStyle['chip'] }}">
                                    <flux:icon :name="$podiumStyle['icon']" class="size-3.5" />
                                    {{ $podiumStyle['badge'] }}
                                </span>
                                @if ($podium->is_current_user)
                                    <span class="rounded-xs border border-emerald-600/30 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Vous') }}</span>
                                @endif
                            </div>

                            <h2 class="mt-4 truncate text-lg font-bold text-[#0b1f1a] dark:text-white">{{ $podium->pseudonym }}</h2>
                            <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                {{ $podium->challenges }} {{ $podium->challenges > 1 ? __('défis validés') : __('défi validé') }}
                                · {{ __('Moy. :avg pts', ['avg' => number_format($podium->average_score, 1, ',', ' ')]) }}
                            </p>
                        </div>

                        <div class="mt-5 flex items-end justify-between border-t border-emerald-950/[0.06] pt-3.5 dark:border-white/[0.06]">
                            <div>
                                <span class="block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Score total') }}</span>
                                <strong class="font-mono text-2xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">
                                    {{ number_format($podium->score, 0, ',', ' ') }}
                                    <span class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">pts</span>
                                </strong>
                            </div>
                            @if ($podium->podiums > 0)
                                <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-1 font-mono text-[11px] font-semibold text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                    {{ $podium->podiums }} podium{{ $podium->podiums > 1 ? 's' : '' }}
                                </span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        @endif

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(19rem,0.72fr)]">
            {{-- Main Leaderboard Column --}}
            <div class="min-w-0 space-y-4">
                {{-- Filter & Search Bar --}}
                <section aria-label="{{ __('Filtres du classement') }}"
                    class="space-y-3 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(11rem,0.75fr)_minmax(9rem,0.6fr)]">
                        <x-public-search-field id="leaderboard-search" :label="__('Rechercher un pseudonyme')"
                            :placeholder="__('Rechercher un pseudonyme…')"
                            target="search,announcementId,sortBy,format,gotoPage,nextPage,previousPage" />

                        @if ($publishedChallenges->isNotEmpty())
                            <flux:select wire:model.live="announcementId" size="sm" aria-label="{{ __('Filtrer par épreuve') }}">
                                <flux:select.option value="all">{{ __('Toutes les épreuves') }}</flux:select.option>
                                @foreach ($publishedChallenges as $challenge)
                                    <flux:select.option value="{{ $challenge->getKey() }}">{{ $challenge->title }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        @endif

                        <flux:select wire:model.live="sortBy" size="sm" aria-label="{{ __('Trier le classement') }}">
                            <flux:select.option value="points">{{ __('Total points') }}</flux:select.option>
                            <flux:select.option value="average">{{ __('Score moyen') }}</flux:select.option>
                            <flux:select.option value="challenges">{{ __('Nombre de défis') }}</flux:select.option>
                        </flux:select>
                    </div>

                    @if (count($availableFormats) > 0 || $hasActiveFilters)
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06]">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" wire:click="$set('format', 'all')"
                                    class="inline-flex h-7 items-center rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $format === 'all' ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                    {{ __('Tous formats') }}
                                </button>
                                @foreach ($availableFormats as $fmtKey => $fmtLabel)
                                    <button type="button" wire:key="leaderboard-format-{{ $fmtKey }}" wire:click="$set('format', '{{ $fmtKey }}')"
                                        class="inline-flex h-7 items-center rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $format === $fmtKey ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#4f6d63] hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                                        {{ $fmtLabel }}
                                    </button>
                                @endforeach
                            </div>

                            @if ($hasActiveFilters)
                                <button type="button" wire:click="resetFilters"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                    <flux:icon.x-mark class="size-3.5" />
                                    {{ __('Réinitialiser') }}
                                </button>
                            @endif
                        </div>
                    @endif
                </section>

                {{-- Ranking Table --}}
                <div class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="hidden grid-cols-[3.25rem_minmax(0,1fr)_5.5rem_7rem_7.5rem_2rem] gap-3 border-b border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 font-mono text-[11px] font-semibold uppercase tracking-wider text-[#5c7d71] sm:grid dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#8ea99e]">
                        <span>#</span>
                        <span>{{ __('Candidat') }}</span>
                        <span class="text-right">{{ __('Défis') }}</span>
                        <span class="text-right">{{ __('Moy. / Pic') }}</span>
                        <span class="text-right">{{ __('Points') }}</span>
                        <span class="sr-only">{{ __('Détail') }}</span>
                    </div>

                    @forelse ($entries as $entry)
                        @php
                            $relativePercent = $topScore > 0 ? min(100, (int) round(($entry->score / $topScore) * 100)) : 0;
                            $rankBadgeStyle = match ($entry->rank) {
                                1 => 'border-amber-500/40 bg-amber-500/15 text-amber-800 dark:text-amber-300',
                                2 => 'border-emerald-600/35 bg-emerald-500/15 text-emerald-800 dark:text-emerald-300',
                                3 => 'border-amber-700/30 bg-amber-700/10 text-amber-900 dark:text-amber-200',
                                default => 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#345448] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]',
                            };
                        @endphp
                        <article wire:key="season-rank-{{ $entry->rank }}-{{ md5($entry->pseudonym) }}"
                            x-data="{ open: false }"
                            class="border-b border-emerald-950/[0.06] last:border-0 dark:border-white/[0.06] {{ $entry->is_current_user ? 'bg-emerald-500/[0.04]' : '' }}">
                            <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                                class="grid w-full grid-cols-[2.75rem_minmax(0,1fr)_auto] items-center gap-3 px-4 py-3.5 text-left transition-colors hover:bg-[#f8fbf9] sm:grid-cols-[3.25rem_minmax(0,1fr)_5.5rem_7rem_7.5rem_2rem] dark:hover:bg-[#08120e]">
                                <span class="grid size-8 place-items-center rounded-xs border font-mono text-xs font-bold tabular-nums {{ $rankBadgeStyle }}">
                                    {{ $entry->rank }}
                                </span>

                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-1.5">
                                        <strong class="truncate text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $entry->pseudonym }}</strong>
                                        @if ($entry->is_current_user)
                                            <span class="rounded-xs border border-emerald-600/30 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Vous') }}</span>
                                        @endif
                                        @if ($entry->podiums > 0)
                                            <span class="rounded-xs border border-amber-500/25 bg-amber-500/10 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-amber-800 dark:text-amber-300">
                                                {{ $entry->podiums }}× podium
                                            </span>
                                        @endif
                                    </span>
                                    <span class="mt-1 flex items-center gap-2">
                                        <span class="h-1 w-24 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]">
                                            <span class="block h-full rounded-xs bg-emerald-600/80 dark:bg-emerald-400/80" style="width: {{ $relativePercent }}%"></span>
                                        </span>
                                        <span class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Participation consentie') }}</span>
                                    </span>
                                </span>

                                <span class="hidden text-right font-mono text-xs font-semibold tabular-nums text-[#345448] sm:block dark:text-[#b8cdc4]">
                                    {{ $entry->challenges }}
                                </span>

                                <span class="hidden text-right text-xs sm:block">
                                    <span class="block font-mono font-semibold tabular-nums text-[#0b1f1a] dark:text-white">{{ number_format($entry->average_score, 1, ',', ' ') }}</span>
                                    <span class="block text-[10px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $entry->best_rank ? __('Pic #:rank', ['rank' => $entry->best_rank]) : '—' }}</span>
                                </span>

                                <span class="text-right font-mono text-sm font-bold tabular-nums text-[#0b1f1a] dark:text-white">
                                    {{ number_format($entry->score, 0, ',', ' ') }}
                                    <small class="font-sans text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">pts</small>
                                </span>

                                <span class="hidden justify-end sm:flex">
                                    <flux:icon.chevron-down class="size-4 text-[#5c7d71] transition-transform duration-150 dark:text-[#8ea99e]" ::class="open ? 'rotate-180 text-emerald-600' : ''" />
                                </span>
                            </button>

                            <div x-cloak x-show="open" x-collapse class="border-t border-emerald-950/[0.06] bg-[#f8fbf9] px-4 py-3.5 dark:border-white/[0.06] dark:bg-[#08120e]">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                    {{ __('Détail des scores publiés (:count épreuve(s))', ['count' => count($entry->breakdown)]) }}
                                </p>
                                <div class="mt-2.5 grid gap-2 sm:grid-cols-2">
                                    @foreach ($entry->breakdown as $item)
                                        <div wire:key="breakdown-{{ $entry->rank }}-{{ $item['announcement_id'] }}"
                                            class="flex items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-2 text-xs dark:border-white/[0.08] dark:bg-[#0c1815]">
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-[#0b1f1a] dark:text-white">{{ $item['title'] }}</p>
                                                <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                                    {{ $item['format'] }}
                                                    @if ($item['rank'])
                                                        · {{ __('Rang #:rank', ['rank' => $item['rank']]) }}
                                                    @endif
                                                </p>
                                            </div>
                                            <span class="shrink-0 font-mono font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                                                {{ number_format($item['score'], 0, ',', ' ') }} pts
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="p-10 text-center">
                            <flux:icon.trophy class="mx-auto size-7 text-emerald-600/60 dark:text-emerald-400/60" />
                            <p class="mt-3 text-sm font-semibold text-[#0b1f1a] dark:text-white">
                                {{ $hasActiveFilters ? __('Aucun candidat ne correspond à ces filtres.') : __('Le classement sera disponible après la publication des premiers résultats de cette saison.') }}
                            </p>
                            @if ($hasActiveFilters)
                                <button type="button" wire:click="resetFilters"
                                    class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                    {{ __('Afficher tout le classement') }}
                                </button>
                            @endif
                        </div>
                    @endforelse
                </div>

                <div class="flex items-start gap-2.5 rounded-sm border border-emerald-950/[0.08] bg-white p-4 text-xs leading-5 text-[#5c7d71] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#8ea99e]">
                    <flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    <p>{{ __('Respect de la confidentialité : le tableau de saison additionne uniquement les résultats publics auxquels chaque candidat a explicitement consenti, sous son pseudonyme de compétition.') }}</p>
                </div>
            </div>

            {{-- Season Challenges Sidebar --}}
            <aside class="space-y-4">
                <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="season-challenges-title">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="season-challenges-title" class="text-sm font-bold text-[#0b1f1a] dark:text-white">
                            {{ __('Épreuves de la saison') }}
                        </h2>
                        <span class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                            {{ $publishedChallenges->count() + $openChallenges->count() }}
                        </span>
                    </div>

                    @if ($publishedChallenges->isNotEmpty())
                        <p class="mt-4 text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                            {{ __('Résultats publiés') }}
                        </p>
                        <ul class="mt-2 space-y-2">
                            @foreach ($publishedChallenges as $challenge)
                                <li wire:key="season-pub-{{ $challenge->getKey() }}"
                                    class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $challenge->title }}</p>
                                        <span class="shrink-0 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
                                            {{ $formats[$challenge->competition_format] ?? __('Concours') }}
                                        </span>
                                    </div>
                                    <div class="mt-2 flex items-center justify-between text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                        <span>{{ $challenge->public_entries_count }} {{ __('copie(s)') }}</span>
                                        <a href="{{ route('concours.results', $challenge) }}" wire:navigate
                                            class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                            {{ __('Palmarès') }}
                                            <flux:icon.arrow-up-right class="size-3" />
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($openChallenges->isNotEmpty())
                        <p class="mt-5 text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">
                            {{ __('À venir / en cours') }}
                        </p>
                        <ul class="mt-2 space-y-2">
                            @foreach ($openChallenges as $openChallenge)
                                <li wire:key="season-open-{{ $openChallenge->getKey() }}"
                                    class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <p class="text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $openChallenge->title }}</p>
                                    <div class="mt-2 flex items-center justify-between text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                        <span>{{ $openChallenge->event_starts_at?->translatedFormat('d M') ?? __('Bientôt') }}</span>
                                        <a href="{{ route('concours.show', $openChallenge) }}" wire:navigate
                                            class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                            {{ __('Participer') }}
                                            <flux:icon.arrow-right class="size-3" />
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($publishedChallenges->isEmpty() && $openChallenges->isEmpty())
                        <p class="mt-3 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                            {{ __('Aucune épreuve associée à cette saison pour le moment.') }}
                        </p>
                    @endif
                </section>
            </aside>
        </div>
    </main>
</div>
