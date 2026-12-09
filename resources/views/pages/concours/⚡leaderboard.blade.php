<?php

use App\Models\CompetitionSeason;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Classement de la saison | Concours GauDev')] #[Layout('layouts::main')] class extends Component
{
    #[Url(as: 'season')]
    public string $seasonId = '';

    public function mount(): void
    {
        if (blank($this->seasonId)) {
            $this->seasonId = (string) (CompetitionSeason::query()->whereIn('status', ['active', 'finished'])->latest('starts_at')->value('id') ?? '');
        }
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $seasons = CompetitionSeason::query()->whereIn('status', ['active', 'finished'])->orderByDesc('starts_at')->get();
        $season = blank($this->seasonId) ? $seasons->first() : $seasons->firstWhere('id', $this->seasonId);
        $entries = collect();

        if ($season instanceof CompetitionSeason) {
            $rawEntries = DB::table('announcement_registrations as registrations')
                ->join('announcements', 'announcements.id', '=', 'registrations.announcement_id')
                ->where('announcements.competition_season_id', $season->getKey())
                ->whereNotNull('announcements.competition_results_published_at')
                ->whereNotNull('registrations.competition_submission_submitted_at')
                ->where('registrations.competition_public_consent', true)
                ->whereNotNull('registrations.user_id')
                ->whereNotNull('registrations.competition_score')
                ->select(['registrations.user_id', 'registrations.competition_pseudonym', 'registrations.competition_score'])
                ->get();

            $entries = $rawEntries->groupBy('user_id')
                ->map(fn ($registrations): object => (object) [
                    'pseudonym' => $registrations->first()->competition_pseudonym ?: __('Candidat'),
                    'score' => round($registrations->sum(fn (object $registration): float => (float) $registration->competition_score), 2),
                    'challenges' => $registrations->count(),
                ])
                ->sortByDesc('score')
                ->take(100)
                ->values()
                ->map(function (object $entry, int $index): object {
                    $entry->rank = $index + 1;

                    return $entry;
                });
        }

        return ['seasons' => $seasons, 'season' => $season, 'entries' => $entries];
    }
};
?>

<div class="competition-interface min-h-dvh bg-[#f4faf8] dark:bg-[#050d0b] text-[#10231c] dark:text-[#e8f2ef]"><header class="border-b border-[#d7e4dd] dark:border-white/10"><div class="mx-auto max-w-6xl px-5 py-8 sm:px-8"><a href="{{ route('concours.index') }}" wire:navigate class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">← {{ __('Tous les concours') }}</a><p class="mt-6 font-mono text-xs uppercase tracking-[.18em] text-emerald-700 dark:text-emerald-400">{{ __('Classement de la saison') }}</p><div class="mt-3 flex flex-wrap items-end justify-between gap-4"><div><h1 class="text-4xl font-black">{{ $season?->title ?? __('Classement') }}</h1><p class="mt-2 text-[#566b62] dark:text-[#a4b9b1]">{{ __('Les points des concours terminés s’additionnent. Seuls les participants ayant donné leur accord apparaissent.') }}</p></div><select wire:model.live="seasonId" class="rounded-xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815] px-4 py-3">@foreach ($seasons as $option)<option value="{{ $option->id }}">{{ $option->title }}</option>@endforeach</select></div></div></header>
    <main class="mx-auto max-w-6xl px-5 py-8 sm:px-8"><div class="overflow-hidden rounded-3xl border border-[#d7e4dd] dark:border-white/10 bg-white dark:bg-[#0c1815]"><div class="grid grid-cols-[3rem_minmax(0,1fr)_auto_auto] gap-3 border-b border-[#d7e4dd] dark:border-white/10 bg-[#eaf5ef] dark:bg-[#10211b] px-5 py-4 font-mono text-xs uppercase tracking-wide text-[#64776f] dark:text-[#91a89f]"><span>#</span><span>{{ __('Candidat') }}</span><span>{{ __('Défis') }}</span><span>{{ __('Points') }}</span></div>@forelse ($entries as $entry)<article wire:key="season-rank-{{ $entry->rank }}" class="grid grid-cols-[3rem_minmax(0,1fr)_auto_auto] items-center gap-3 border-b border-[#e4eee9] dark:border-white/5 px-5 py-4 last:border-0"><span class="flex size-9 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-950/60 font-mono font-bold text-emerald-800 dark:text-emerald-300">{{ $entry->rank }}</span><span class="min-w-0"><strong class="block truncate">{{ $entry->pseudonym }}</strong><small class="text-[#64776f] dark:text-[#91a89f]">{{ __('Participation anonyme') }}</small></span><span class="text-sm text-[#566b62] dark:text-[#a4b9b1]">{{ $entry->challenges }}</span><span class="font-mono font-bold">{{ number_format($entry->score, 0, ',', ' ') }} <small class="text-[#64776f] dark:text-[#91a89f]">pts</small></span></article>@empty<div class="p-8 text-center text-[#566b62] dark:text-[#a4b9b1]">{{ __('Le classement sera disponible après la publication des premiers résultats de cette saison.') }}</div>@endforelse</div><p class="mt-4 text-xs leading-5 text-[#64776f] dark:text-[#91a89f]">{{ __('Le tableau de saison additionne uniquement les résultats publics auxquels chaque candidat a consenti.') }}</p></main>
</div>
