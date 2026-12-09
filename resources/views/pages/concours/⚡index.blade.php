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

<div class="concours-page min-h-dvh bg-[#f4faf8] text-[#10231c] dark:bg-[#050d0b] dark:text-[#edf7f3]">
    <section class="relative isolate overflow-hidden border-b border-[#dce9e4] dark:border-[#1a332c]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,rgba(16,185,129,0.16),transparent_48%)]"></div>
        <div class="mx-auto grid w-full max-w-7xl gap-12 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:px-10">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-50 px-3 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300">
                    <flux:icon.trophy class="size-4" />
                    {{ __('Concours communautaires') }}
                </p>
                <h1 class="mt-6 max-w-3xl text-4xl font-black tracking-tight sm:text-5xl lg:text-6xl">
                    {{ __('Apprenez en construisant. Mesurez-vous au meilleur.') }}
                </h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-[#597068] dark:text-[#a4b9b1]">
                    {{ __('Rejoignez des défis de programmation, des hackathons et des ligues. L’inscription et les règles de chaque concours sont affichées avant de participer.') }}
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-3 text-sm text-[#597068] dark:text-[#a4b9b1]">
                    <span class="inline-flex items-center gap-2 rounded-full border border-[#dce9e4] bg-white/70 px-3 py-2 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <flux:icon.check-circle class="size-4 text-emerald-600 dark:text-emerald-400" />
                        {{ __('Concours gratuits configurés par l’équipe') }}
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full border border-[#dce9e4] bg-white/70 px-3 py-2 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <flux:icon.shield-check class="size-4 text-emerald-600 dark:text-emerald-400" />
                        {{ __('Classement public sur accord uniquement') }}
                    </span>
                </div>
            </div>

            <div class="rounded-3xl border border-emerald-700/15 bg-white/80 p-6 shadow-xl shadow-emerald-950/5 dark:border-emerald-300/15 dark:bg-[#0c1815]/90 sm:p-8">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                    <flux:icon.code-bracket-square class="size-7" />
                </div>
                <h2 class="mt-5 text-xl font-bold">{{ __('Un défi, un projet, une progression') }}</h2>
                <p class="mt-3 leading-7 text-[#597068] dark:text-[#a4b9b1]">
                    {{ __('Consultez les dates et les critères, inscrivez-vous, puis partagez un lien vers votre réalisation. Les résultats restent privés tant que vous ne choisissez pas de les publier.') }}
                </p>
                <a href="#liste-concours" class="mt-6 inline-flex items-center gap-2 font-semibold text-emerald-700 transition hover:text-emerald-600 dark:text-emerald-400 dark:hover:text-emerald-300">
                    {{ __('Voir les concours') }}
                    <flux:icon.arrow-down class="size-4" />
                </a>
            </div>
        </div>
    </section>

    <section id="liste-concours" class="mx-auto w-full max-w-7xl px-5 py-12 sm:px-8 lg:px-10 lg:py-16">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">{{ __('Participez') }}</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight">{{ __('Les concours ouverts') }}</h2>
                <p class="mt-2 text-[#597068] dark:text-[#a4b9b1]">{{ __('Choisissez un défi et consultez son règlement avant de vous inscrire.') }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-[minmax(16rem,1fr)_14rem]">
                <label class="sr-only" for="contest-search">{{ __('Rechercher un concours') }}</label>
                <div class="relative">
                    <flux:icon.magnifying-glass class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-[#789087]" />
                    <input id="contest-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Titre ou sujet…') }}"
                        class="w-full rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 pl-11 text-sm outline-none transition placeholder:text-[#8da39a] focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#0c1815] dark:text-white dark:focus:border-emerald-400" />
                </div>
                <label class="sr-only" for="contest-format">{{ __('Filtrer par format') }}</label>
                <select id="contest-format" wire:model.live="format" class="rounded-xl border border-[#d4e3dd] bg-white px-4 py-3 text-sm outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#243b34] dark:bg-[#0c1815] dark:text-white">
                    <option value="all">{{ __('Tous les formats') }}</option>
                    @foreach ($formats as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($competitions->isNotEmpty())
            <div class="mt-8 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($competitions as $competition)
                    <article wire:key="competition-{{ $competition->getKey() }}" class="group flex h-full flex-col rounded-2xl border border-[#dce9e4] bg-white p-6 transition duration-200 hover:-translate-y-1 hover:border-emerald-500/50 hover:shadow-xl hover:shadow-emerald-950/5 dark:border-[#1a332c] dark:bg-[#0c1815] dark:hover:border-emerald-400/50">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <flux:icon.code-bracket class="size-4" />
                                {{ $formats[$competition->competition_format] ?? __('Concours') }}
                            </span>
                            @if ($competition->price === null || (float) $competition->price === 0.0)
                                <span class="rounded-full border border-emerald-600/20 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">{{ __('Gratuit') }}</span>
                            @else
                                <span class="rounded-full border border-[#dce9e4] px-2.5 py-1 text-xs font-semibold text-[#597068] dark:border-[#243b34] dark:text-[#a4b9b1]">{{ \Illuminate\Support\Number::currency((float) $competition->price, $competition->currency ?: 'USD') }}</span>
                            @endif
                        </div>

                        <h3 class="mt-5 text-xl font-bold leading-snug">
                            <a href="{{ route('concours.show', $competition) }}" wire:navigate class="rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">{{ $competition->title }}</a>
                        </h3>
                        <p class="mt-3 line-clamp-4 flex-1 whitespace-pre-line text-sm leading-6 text-[#597068] dark:text-[#a4b9b1]">{{ $competition->message }}</p>

                        <dl class="mt-6 grid gap-3 border-t border-[#e5efeb] pt-4 text-sm dark:border-[#1a332c]">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="inline-flex items-center gap-2 text-[#789087]"><flux:icon.calendar-days class="size-4" />{{ __('Début') }}</dt>
                                <dd class="text-right font-medium">{{ $competition->event_starts_at?->translatedFormat('d M Y · H:i') ?? __('À annoncer') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="inline-flex items-center gap-2 text-[#789087]"><flux:icon.users class="size-4" />{{ __('Participants') }}</dt>
                                <dd class="font-medium">{{ $competition->registrations_count }}</dd>
                            </div>
                        </dl>

                        <a href="{{ route('concours.show', $competition) }}" wire:navigate class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white transition hover:bg-emerald-500 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/30 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">
                            {{ __('Découvrir le concours') }}
                            <flux:icon.arrow-right class="size-4" />
                        </a>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $competitions->links() }}</div>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-[#cbded6] bg-white/60 px-6 py-14 text-center dark:border-[#29463d] dark:bg-[#0c1815]/60">
                <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                    <flux:icon.trophy class="size-7" />
                </div>
                <h3 class="mt-4 text-lg font-bold">{{ __('Aucun concours à afficher pour le moment') }}</h3>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-[#597068] dark:text-[#a4b9b1]">{{ __('Les prochaines dates et les récompenses seront publiées ici une fois leur organisation confirmée.') }}</p>
                @if (filled($search) || $format !== 'all')
                    <button type="button" wire:click="clearFilters" class="mt-5 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Effacer les filtres') }}</button>
                @endif
            </div>
        @endif
    </section>
</div>
