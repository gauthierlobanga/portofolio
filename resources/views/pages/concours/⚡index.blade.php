<?php

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Concours de programmation | GauDev')] #[Layout('layouts::main')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'format', except: 'all')]
    public string $format = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFormat(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->format = 'all';
        $this->resetPage();
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        if (! in_array($this->format, ['all', ...array_keys(Announcement::competitionFormats())], true)) {
            $this->format = 'all';
        }

        $competitions = Announcement::query()
            ->where('event_type', 'competition')
            ->where('target_audience', 'all')
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->when($this->format !== 'all', fn (Builder $query): Builder => $query->where('competition_format', $this->format))
            ->when(filled(trim($this->search)), function (Builder $query): Builder {
                $search = trim($this->search);

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('message', 'like', '%'.$search.'%')
                        ->orWhere('competition_rules', 'like', '%'.$search.'%');
                });
            })
            ->withCount('registrations')
            ->orderByRaw('CASE WHEN event_starts_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('event_starts_at')
            ->latest('created_at')
            ->paginate(9);

        return [
            'competitions' => $competitions,
            'formats' => Announcement::competitionFormats(),
            'seoDescription' => __('Participez aux concours de programmation, défis de code et hackathons de la communauté GauDev.'),
        ];
    }
};
?>

<div class="min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    <section class="relative overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-40 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]"></div>
            <div class="absolute -right-24 -top-36 size-[28rem] rounded-full border border-emerald-500/[0.08] dark:border-emerald-300/[0.08]"></div>
            <div class="absolute -right-12 -top-24 size-80 rounded-full border border-emerald-500/[0.08] dark:border-emerald-300/[0.08]"></div>
        </div>
        <div class="relative mx-auto grid w-full max-w-7xl gap-8 px-4 py-9 sm:px-6 sm:py-12 lg:grid-cols-12 lg:items-center lg:px-8 lg:py-14">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e] lg:col-span-12">
                <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Concours') }}</span>
            </nav>
            <div class="min-w-0 lg:col-span-7">
                <p class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <flux:icon.trophy class="size-3.5" aria-hidden="true" />
                    {{ __('Challenges & hackathons') }}
                </p>
                <h1 class="mt-4 max-w-3xl text-balance text-3xl font-bold tracking-tight sm:text-4xl lg:text-[2.65rem] lg:leading-[1.12]">
                    {{ __('Progressez par le défi.') }}
                    <span class="text-emerald-700 dark:text-emerald-400">{{ __('Construisez la suite.') }}</span>
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9] sm:text-base">
                    {{ __('Rejoignez des défis de code, des ligues et des hackathons conçus pour vous faire pratiquer. Consultez le format, le calendrier et les critères avant de vous lancer.') }}
                </p>
                <div class="mt-6 flex flex-wrap items-center gap-2.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-2 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" />
                        {{ __('Règles et critères consultables') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-2 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <flux:icon.ticket class="size-4 text-emerald-600 dark:text-emerald-400" />
                        {{ __('Formats gratuits et payants') }}
                    </span>
                </div>
                <div class="mt-6 flex flex-wrap gap-2.5">
                    <a href="#liste-concours" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#08120e]">
                        <flux:icon.bolt class="size-4" aria-hidden="true" />
                        {{ __('Explorer les défis') }}
                    </a>
                    <a href="{{ route('concours.leaderboard') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 py-2 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <flux:icon.chart-bar class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                        {{ __('Voir le classement') }}
                    </a>
                </div>
            </div>

            <div class="relative overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-5 lg:col-span-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Espace compétition') }}</p>
                        <h2 class="mt-1 text-lg font-semibold tracking-tight">{{ __('Un terrain pour progresser') }}</h2>
                    </div>
                    <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                        <flux:icon.code-bracket-square class="size-5" aria-hidden="true" />
                    </span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <div class="rounded-xs border border-emerald-950/[0.08] bg-white p-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <p class="text-[0.68rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Défis trouvés') }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($competitions->total()) }}</p>
                    </div>
                    <div class="rounded-xs border border-emerald-950/[0.08] bg-white p-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <p class="text-[0.68rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Formats') }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums">{{ count($formats) }}</p>
                    </div>
                </div>
                <div class="mt-3 flex items-start gap-2.5 border-t border-emerald-950/[0.08] pt-3 text-xs leading-5 text-[#4f6d63] dark:border-white/[0.08] dark:text-[#9cb2a9]">
                    <flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                    <p>{{ __('Chaque fiche détaille les règles, les dates et les modalités de participation pour vous aider à choisir en toute clarté.') }}</p>
                </div>
            </div>
        </div>
    </section>

    <main id="liste-concours" class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <section aria-labelledby="competitions-title">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('À vous de jouer') }}</p>
                <h2 id="competitions-title" class="mt-1 text-2xl font-bold tracking-tight sm:text-[1.75rem]">{{ __('Les concours GauDev') }}</h2>
                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Trouvez le bon format, comparez les dates et préparez votre prochaine réalisation.') }}</p>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                <flux:icon.squares-2x2 class="size-3.5" aria-hidden="true" />
                {{ trans_choice(':count concours|:count concours', $competitions->total(), ['count' => $competitions->total()]) }}
            </span>
        </div>
        <div class="mt-5 rounded-sm border border-emerald-950/[0.08] bg-white p-3.5 sm:p-4 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-label="{{ __('Recherche et filtres des concours') }}">
            <div class="grid gap-3">
                <label class="sr-only" for="contest-search">{{ __('Rechercher un concours') }}</label>
                <div class="relative min-w-0">
                    <flux:icon.magnifying-glass class="pointer-events-none absolute left-3.5 top-1/2 z-10 size-4 -translate-y-1/2 text-[#789087]" aria-hidden="true" />
                    <input id="contest-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Rechercher un titre, un sujet ou un règlement…') }}"
                        class="h-10 w-full rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] py-2 pl-10 pr-3 text-sm text-[#0b1f1a] outline-none transition-colors placeholder:text-[#789087] focus:border-emerald-600/60 focus:ring-2 focus:ring-emerald-500/15 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-white dark:placeholder:text-[#8ea99e] dark:focus:border-emerald-400/60" />
                </div>
            </div>
            <div class="mt-3.5 flex flex-wrap items-center gap-1.5 border-t border-emerald-950/[0.06] pt-3.5 dark:border-white/[0.06]" role="group" aria-label="{{ __('Filtrer par format') }}">
                <span class="mr-1 inline-flex items-center gap-1.5 text-[0.68rem] font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                    <flux:icon.funnel class="size-3.5" aria-hidden="true" />
                    {{ __('Format') }}
                </span>
                <button type="button" wire:click="$set('format', 'all')" aria-pressed="{{ $format === 'all' ? 'true' : 'false' }}"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-xs border px-2.5 py-1 text-xs font-semibold transition-colors {{ $format === 'all' ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                    <flux:icon.squares-2x2 class="size-3.5" aria-hidden="true" />
                    {{ __('Tous') }}
                </button>
                @foreach ($formats as $formatKey => $formatLabel)
                    <button type="button" wire:key="contest-format-{{ $formatKey }}" wire:click="$set('format', '{{ $formatKey }}')" aria-pressed="{{ $format === $formatKey ? 'true' : 'false' }}"
                        class="inline-flex min-h-8 items-center gap-1.5 rounded-xs border px-2.5 py-1 text-xs font-semibold transition-colors {{ $format === $formatKey ? 'border-emerald-600/35 bg-emerald-600 text-white dark:border-emerald-400/35 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#3d5c50] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]' }}">
                        {{ $formatLabel }}
                    </button>
                @endforeach
                @if (filled($search) || $format !== 'all')
                    <button type="button" wire:click="clearFilters" class="ml-auto inline-flex min-h-8 items-center gap-1.5 rounded-xs px-2.5 py-1 text-xs font-semibold text-[#5c7d71] transition-colors hover:bg-emerald-500/[0.07] hover:text-emerald-800 dark:text-[#9cb2a9] dark:hover:text-emerald-300">
                        <flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                        {{ __('Effacer') }}
                    </button>
                @endif
            </div>
        </div>

        @if ($competitions->isNotEmpty())
            <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($competitions as $competition)
                    @php
                        $eventHasStarted = $competition->event_starts_at?->isPast() ?? false;
                        $eventHasEnded = $eventHasStarted && $competition->eventAccessIsExpired();
                        $registrationHasClosed = $competition->competition_registration_deadline?->isPast() ?? false;
                        $capacity = (int) ($competition->competition_max_participants ?? 0);
                        $participants = (int) $competition->registrations_count;
                        $capacityReached = $capacity > 0 && $participants >= $capacity;
                        $statusLabel = $eventHasEnded
                            ? __('Concours terminé')
                            : ($capacityReached ? __('Complet') : ($registrationHasClosed ? __('Inscriptions closes') : ($eventHasStarted ? __('Épreuve en cours') : __('Inscriptions ouvertes'))));
                        $statusIcon = $eventHasEnded ? 'check-circle' : ($capacityReached ? 'users' : ($registrationHasClosed ? 'lock-closed' : ($eventHasStarted ? 'bolt' : 'clock')));
                        $formatIcon = [
                            'weekly_league' => 'trophy',
                            'code_challenge' => 'code-bracket',
                            'ctf' => 'shield-check',
                            'hackathon' => 'bolt',
                            'project' => 'rocket-launch',
                        ][$competition->competition_format] ?? 'sparkles';
                        $occupancy = $capacity > 0 ? min(100, (int) round(($participants / $capacity) * 100)) : 0;
                    @endphp
                    <article wire:key="competition-{{ $competition->getKey() }}" class="flex min-w-0 flex-col overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white transition-colors hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/30">
                        <div aria-hidden="true" class="flex h-1 w-full bg-emerald-100 dark:bg-emerald-950/60">
                            <span class="h-full bg-emerald-500 dark:bg-emerald-400" style="width: {{ $occupancy }}%"></span>
                        </div>
                        <div class="flex flex-1 flex-col p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex min-h-7 items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2 py-1 text-[0.68rem] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <flux:icon :name="$formatIcon" class="size-3.5" aria-hidden="true" />
                                {{ $formats[$competition->competition_format] ?? __('Concours') }}
                            </span>
                            @if (! $competition->isPaidEvent())
                                <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/20 px-2 py-1 text-[0.68rem] font-semibold text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                                    <flux:icon.ticket class="size-3.5" aria-hidden="true" />
                                    {{ __('Gratuit') }}
                                </span>
                            @elseif ((float) ($competition->price ?? 0) > 0)
                                <span class="rounded-xs border border-emerald-950/[0.08] px-2 py-1 text-[0.68rem] font-semibold text-[#4f6d63] dark:border-white/[0.08] dark:text-[#9cb2a9]">{{ \Illuminate\Support\Number::currency((float) $competition->price, $competition->currency ?: 'USD') }}</span>
                            @else
                                <span class="rounded-xs border border-amber-600/20 px-2 py-1 text-[0.68rem] font-semibold text-amber-700 dark:border-amber-400/20 dark:text-amber-300">{{ __('Paiement requis') }}</span>
                            @endif
                        </div>

                        <p class="mt-3 inline-flex w-fit items-center gap-1.5 text-[0.68rem] font-semibold {{ $eventHasEnded ? 'text-[#5c7d71] dark:text-[#8ea99e]' : (($registrationHasClosed || $capacityReached) ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300') }}">
                            <flux:icon :name="$statusIcon" class="size-3.5" aria-hidden="true" />
                            {{ $statusLabel }}
                        </p>

                        <h3 class="mt-1.5 text-lg font-semibold leading-snug tracking-tight">
                            <a href="{{ route('concours.show', $competition) }}" wire:navigate class="rounded-xs outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">{{ $competition->title }}</a>
                        </h3>
                        <p class="mt-2 line-clamp-3 min-h-[4.5rem] flex-1 whitespace-pre-line text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $competition->message }}</p>

                        <dl class="mt-4 grid gap-2.5 border-t border-emerald-950/[0.06] pt-3.5 text-xs dark:border-white/[0.06]">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="inline-flex shrink-0 items-center gap-1.5 text-[#5c7d71] dark:text-[#8ea99e]"><flux:icon.calendar-days class="size-3.5" aria-hidden="true" />{{ __('Début') }}</dt>
                                <dd class="text-right font-medium text-[#173d31] dark:text-[#d5e7df]">{{ $competition->event_starts_at?->translatedFormat('d M Y · H:i') ?? __('Date à confirmer') }}</dd>
                            </div>
                            @if ($competition->competition_registration_deadline !== null)
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="inline-flex shrink-0 items-center gap-1.5 text-[#5c7d71] dark:text-[#8ea99e]"><flux:icon.clock class="size-3.5" aria-hidden="true" />{{ __('Clôture') }}</dt>
                                    <dd class="text-right font-medium text-[#173d31] dark:text-[#d5e7df]">{{ $competition->competition_registration_deadline->translatedFormat('d M Y · H:i') }}</dd>
                                </div>
                            @endif
                            <div class="flex items-start justify-between gap-3">
                                <dt class="inline-flex shrink-0 items-center gap-1.5 text-[#5c7d71] dark:text-[#8ea99e]"><flux:icon.users class="size-3.5" aria-hidden="true" />{{ __('Participants') }}</dt>
                                <dd class="text-right font-medium text-[#173d31] dark:text-[#d5e7df]">{{ number_format($participants) }}{{ $capacity > 0 ? ' / '.number_format($capacity) : '' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-3.5 dark:border-white/[0.06]">
                            @if (filled($competition->competition_prize))
                                <span class="inline-flex min-w-0 items-center gap-1.5 text-xs font-medium text-[#3d5c50] dark:text-[#b3c8bf]">
                                    <flux:icon.gift class="size-4 shrink-0 text-amber-600 dark:text-amber-400" aria-hidden="true" />
                                    <span class="line-clamp-1">{{ $competition->competition_prize }}</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                                    <flux:icon.scale class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                    {{ __('Défi ouvert à tous') }}
                                </span>
                            @endif
                        </div>
                        @if ($capacity > 0)
                            <p class="mt-2 text-[0.68rem] text-[#5c7d71] dark:text-[#8ea99e]">
                                {{ trans_choice(':count place restante|:count places restantes', max(0, $capacity - $participants), ['count' => max(0, $capacity - $participants)]) }}
                            </p>
                        @endif
                        <a href="{{ route('concours.show', $competition) }}" wire:navigate class="mt-4 inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-xs border border-emerald-600/25 bg-emerald-500/[0.07] px-3 py-2 text-xs font-semibold text-emerald-800 transition-colors hover:border-emerald-600/45 hover:bg-emerald-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:border-emerald-400/25 dark:bg-emerald-400/[0.08] dark:text-emerald-300 dark:hover:border-emerald-400/45 dark:hover:bg-emerald-500 dark:hover:text-[#05120d]">
                            {{ __('Consulter le défi') }}
                            <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                        </a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-6 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]">{{ $competitions->links() }}</div>
        @else
            <div class="mt-5 rounded-sm border border-dashed border-emerald-950/15 bg-white px-5 py-12 text-center dark:border-white/15 dark:bg-[#0c1815] sm:px-8">
                <span class="mx-auto grid size-12 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                    <flux:icon.trophy class="size-5" aria-hidden="true" />
                </span>
                <h3 class="mt-4 text-lg font-semibold tracking-tight">
                    {{ filled($search) || $format !== 'all' ? __('Aucun concours ne correspond à votre recherche') : __('Aucun concours ouvert pour le moment') }}
                </h3>
                <p class="mx-auto mt-1.5 max-w-xl text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ filled($search) || $format !== 'all' ? __('Modifiez les filtres ou relancez une recherche avec d’autres termes.') : __('Les prochains défis seront publiés ici dès que leur organisation sera confirmée.') }}
                </p>
                @if (filled($search) || $format !== 'all')
                    <button type="button" wire:click="clearFilters" class="mt-4 inline-flex min-h-9 items-center gap-1.5 rounded-xs px-3 text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-500/[0.08] dark:text-emerald-300">
                        <flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                        {{ __('Réinitialiser la recherche') }}
                    </button>
                @endif
            </div>
        @endif
        </section>
    </main>
</div>
