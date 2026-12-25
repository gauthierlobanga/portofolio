<?php

use App\Models\User;
use App\Support\LearningGuideCatalog;
use App\ValueObjects\UserPreferences;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Guide d’utilisation')] #[Layout('layouts::app.sidebar')] class extends Component
{
    public string $audience = 'all';

    public string $search = '';

    /** @var list<string> */
    public array $completedGuideKeys = [];

    public string $completionMessage = '';

    public function mount(LearningGuideCatalog $catalog): void
    {
        $user = auth()->user();
        abort_unless(
            $user instanceof User
                && $user->is_active
                && ($user->canAccessLearnerDashboard() || $user->canAccessTrainerDashboard()),
            403,
        );

        $this->audience = $catalog->defaultAudienceFor($user);
        $savedProgress = $user->getPreference(UserPreferences::KEY_LEARNING_GUIDE_PROGRESS, []);
        $savedProgress = is_array($savedProgress)
            ? array_values(array_filter($savedProgress, 'is_string'))
            : [];

        $this->completedGuideKeys = array_values(array_intersect($savedProgress, $catalog->completionKeysFor($user)));
    }

    /** @return array<string, string> */
    #[Computed]
    public function availableAudiences(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $audiences = [];

        if ($user->canAccessLearnerDashboard() && $user->canAccessTrainerDashboard()) {
            $audiences['all'] = __('Tous les guides');
        }

        if ($user->canAccessLearnerDashboard()) {
            $audiences['learner'] = __('Apprenant');
        }

        if ($user->canAccessTrainerDashboard()) {
            $audiences['trainer'] = __('Formateur');
        }

        return $audiences;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function guideCards(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $search = Str::lower(trim($this->search));

        return array_values(array_filter(
            app(LearningGuideCatalog::class)->forUser($user),
            function (array $guide) use ($search): bool {
                $matchesAudience = $this->audience === 'all'
                    || $guide['audience'] === 'shared'
                    || $guide['audience'] === $this->audience;

                if (! $matchesAudience || $search === '') {
                    return $matchesAudience;
                }

                $searchableContent = implode(' ', [
                    $guide['category'],
                    $guide['title'],
                    $guide['summary'],
                    $guide['outcome'],
                    ...$guide['steps'],
                ]);

                return str_contains(Str::lower($searchableContent), $search);
            },
        ));
    }

    /** @return array{completed: int, total: int, percentage: int} */
    #[Computed]
    public function progressSummary(): array
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $total = count(app(LearningGuideCatalog::class)->forUser($user));
        $completed = count(array_intersect(
            app(LearningGuideCatalog::class)->completionKeysFor($user),
            $this->completedGuideKeys,
        ));

        return [
            'completed' => $completed,
            'total' => $total,
            'percentage' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
        ];
    }

    public function selectAudience(string $audience, LearningGuideCatalog $catalog): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        if ($catalog->canSelectAudience($user, $audience)) {
            $this->audience = $audience;
        }
    }

    public function toggleGuideCompletion(string $completionKey, LearningGuideCatalog $catalog): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        abort_unless(in_array($completionKey, $catalog->completionKeysFor($user), true), 404);

        if (in_array($completionKey, $this->completedGuideKeys, true)) {
            $this->completedGuideKeys = array_values(array_diff($this->completedGuideKeys, [$completionKey]));
            $this->completionMessage = __('Guide retiré de vos guides parcourus.');
        } else {
            $this->completedGuideKeys[] = $completionKey;
            $this->completedGuideKeys = array_values(array_unique($this->completedGuideKeys));
            $this->completionMessage = __('Guide marqué comme parcouru.');
        }

        $user->setPreference(UserPreferences::KEY_LEARNING_GUIDE_PROGRESS, $this->completedGuideKeys);
    }
}; ?>

<flux:main data-tour="learning-guide-library" data-no-global-animations class="min-h-dvh min-w-0 bg-[#f4faf8] px-4 py-6 text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1] sm:px-6 sm:py-8 lg:px-8">
    <div class="mx-auto flex w-full max-w-7xl min-w-0 flex-col gap-6 sm:gap-8">
        <nav aria-label="{{ __('Fil d’Ariane') }}" class="flex min-w-0 flex-wrap items-center gap-2 text-xs font-medium text-[#587068] dark:text-[#91a89f] sm:text-sm">
            <a href="{{ route('dashboard') }}" wire:navigate class="min-h-10 inline-flex items-center hover:text-emerald-800 dark:hover:text-emerald-300">{{ __('Mon espace') }}</a>
            <flux:icon.chevron-right class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
            <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Guide d’utilisation') }}</span>
        </nav>

        <header class="relative isolate grid min-w-0 gap-6 overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-end">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_right,rgba(16,185,129,0.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.035)_1px,transparent_1px)] bg-[size:28px_28px]"></div>
            <div class="min-w-0">
                <span class="inline-flex min-h-8 items-center gap-2 rounded-xs border border-emerald-700/15 bg-emerald-600/10 px-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <flux:icon.book-open class="size-4" aria-hidden="true" />
                    {{ __('Guides GauDev') }}
                </span>
                <h1 class="mt-4 max-w-3xl text-balance text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-4xl">
                    {{ __('Avancez avec un guide clair, à chaque étape.') }}
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-[#587068] dark:text-[#a6b9b1] sm:text-base sm:leading-7">
                    {{ __('Des parcours courts expliquent quoi faire, où le faire et comment vérifier le résultat. Les guides suivent les évolutions des fonctionnalités GauDev.') }}
                </p>
                <a href="#guide-library" class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-xs bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#0c1815]">
                    {{ __('Parcourir les guides') }}
                    <flux:icon.arrow-down class="size-4" aria-hidden="true" />
                </a>
            </div>

            <section aria-labelledby="guide-progress-title" class="min-w-0 rounded-sm border border-[#dceae4] bg-[#f7fbf9] p-4 dark:border-[#203a32] dark:bg-[#101f1a] sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="guide-progress-title" class="text-sm font-semibold text-[#173d31] dark:text-[#eaf5f1]">{{ __('Votre progression') }}</h2>
                        <p class="mt-1 text-xs leading-5 text-[#587068] dark:text-[#9cb2a9]">{{ __('Enregistrée sur votre compte.') }}</p>
                    </div>
                    <span class="grid size-9 shrink-0 place-items-center rounded-xs bg-emerald-600/10 text-emerald-800 dark:text-emerald-300" aria-hidden="true">
                        <flux:icon.chart-bar class="size-4.5" />
                    </span>
                </div>
                <p class="mt-5 flex items-baseline gap-1.5 text-[#0b1f1a] dark:text-white">
                    <span class="text-3xl font-bold tabular-nums">{{ $this->progressSummary['completed'] }}</span>
                    <span class="text-sm text-[#587068] dark:text-[#9cb2a9]">/ {{ $this->progressSummary['total'] }} {{ __('guides parcourus') }}</span>
                </p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-[#dceae4] dark:bg-[#203a32]" role="progressbar" aria-label="{{ __('Progression des guides') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $this->progressSummary['percentage'] }}">
                    <div class="h-full rounded-full bg-emerald-600 transition-[width] duration-300 motion-reduce:transition-none dark:bg-emerald-400" style="width: {{ $this->progressSummary['percentage'] }}%"></div>
                </div>
                <p class="mt-2 text-right text-xs font-semibold tabular-nums text-emerald-800 dark:text-emerald-300">{{ $this->progressSummary['percentage'] }}%</p>
            </section>
        </header>

        <section id="guide-library" aria-labelledby="guide-library-title" class="min-w-0 scroll-mt-6">
            <div class="flex min-w-0 flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-400">{{ __('Bibliothèque pratique') }}</p>
                    <h2 id="guide-library-title" class="mt-1.5 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">{{ __('Choisissez votre prochaine étape') }}</h2>
                    <p class="mt-1 text-sm leading-6 text-[#587068] dark:text-[#9cb2a9]">{{ __('Chaque guide est versionné : une évolution importante peut recevoir ses propres étapes sans effacer vos autres progrès.') }}</p>
                </div>

                <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center">
                    @if (count($this->availableAudiences) > 1)
                        <div class="flex min-w-0 gap-1 overflow-x-auto rounded-xs border border-[#dceae4] bg-white p-1 dark:border-[#203a32] dark:bg-[#0c1815]" role="group" aria-label="{{ __('Filtrer les guides par espace') }}">
                            @foreach ($this->availableAudiences as $audienceKey => $audienceLabel)
                                <button type="button" wire:key="guide-audience-{{ $audienceKey }}" wire:click="selectAudience('{{ $audienceKey }}')" aria-pressed="{{ $audience === $audienceKey ? 'true' : 'false' }}"
                                    @class([
                                        'inline-flex min-h-10 shrink-0 items-center justify-center rounded-xs px-3 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600',
                                        'bg-emerald-700 text-white dark:bg-emerald-500 dark:text-[#04120c]' => $audience === $audienceKey,
                                        'text-[#587068] hover:bg-[#f4faf8] hover:text-[#173d31] dark:text-[#9cb2a9] dark:hover:bg-[#12251f] dark:hover:text-white' => $audience !== $audienceKey,
                                    ])>
                                    {{ $audienceLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <label class="relative block min-w-0 sm:w-64">
                        <span class="sr-only">{{ __('Rechercher un guide') }}</span>
                        <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#71877f] dark:text-[#91a89f]" aria-hidden="true" />
                        <input type="search" wire:model.live.debounce.250ms="search" maxlength="100" autocomplete="off" placeholder="{{ __('Rechercher un sujet…') }}"
                            class="min-h-11 w-full min-w-0 rounded-xs border border-[#cfe3dc] bg-white py-2 pl-9 pr-3 text-sm text-[#0b1f1a] outline-none transition placeholder:text-[#71877f] focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15 dark:border-[#29483d] dark:bg-[#0c1815] dark:text-white dark:placeholder:text-[#91a89f] dark:focus:border-emerald-400" />
                    </label>
                </div>
            </div>

            <p class="sr-only" aria-live="polite" aria-atomic="true">{{ trans_choice(':count guide trouvé|:count guides trouvés', count($this->guideCards), ['count' => count($this->guideCards)]) }}</p>

            <div wire:loading.delay wire:target="search,selectAudience" role="status" class="mt-4 text-xs font-medium text-[#587068] dark:text-[#9cb2a9]">
                {{ __('Mise à jour des guides…') }}
            </div>

            @if ($this->guideCards === [])
                <div class="mt-5 rounded-sm border border-dashed border-[#bdd8cd] bg-white px-5 py-10 text-center dark:border-[#294b3f] dark:bg-[#0c1815]">
                    <span class="mx-auto grid size-11 place-items-center rounded-xs bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300"><flux:icon.magnifying-glass class="size-5" aria-hidden="true" /></span>
                    <h3 class="mt-3 text-base font-semibold text-[#0b1f1a] dark:text-white">{{ __('Aucun guide ne correspond à cette recherche') }}</h3>
                    <p class="mt-1 text-sm text-[#587068] dark:text-[#9cb2a9]">{{ __('Essayez un autre mot-clé ou effacez votre recherche.') }}</p>
                    <button type="button" wire:click="$set('search', '')" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-xs border border-[#cfe3dc] px-3.5 text-sm font-semibold text-[#173d31] hover:bg-[#f4faf8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#29483d] dark:text-[#d5e7df] dark:hover:bg-[#12251f]">{{ __('Effacer la recherche') }}</button>
                </div>
            @else
                <div class="mt-5 grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($this->guideCards as $guide)
                        @php($isCompleted = in_array($guide['completion_key'], $completedGuideKeys, true))
                        <article wire:key="guide-card-{{ $guide['id'] }}" id="guide-{{ $guide['id'] }}" class="flex min-w-0 flex-col rounded-sm border border-[#cfe3dc] bg-white p-4 shadow-sm shadow-emerald-950/[0.025] dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-5">
                            <header class="flex min-w-0 items-start justify-between gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-700/15 bg-emerald-600/10 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true">
                                    <flux:icon :name="match ($guide['audience']) { 'learner' => 'academic-cap', 'trainer' => 'presentation-chart-bar', default => 'squares-2x2' }" class="size-5" />
                                </span>
                                <div class="flex min-w-0 flex-wrap justify-end gap-1.5">
                                    <span class="inline-flex min-h-7 items-center rounded-xs border border-[#dceae4] px-2 text-[11px] font-medium text-[#587068] dark:border-[#29483d] dark:text-[#a6b9b1]">{{ $guide['audience_label'] }}</span>
                                    <span class="inline-flex min-h-7 items-center rounded-xs bg-[#f1f6f3] px-2 text-[11px] font-medium text-[#587068] dark:bg-[#12251f] dark:text-[#a6b9b1]">{{ $guide['duration'] }}</span>
                                </div>
                            </header>
                            <p class="mt-4 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-400">{{ $guide['category'] }}</p>
                            <h3 class="mt-1.5 break-words text-base font-bold leading-6 text-[#0b1f1a] dark:text-white">{{ $guide['title'] }}</h3>
                            <p class="mt-2 min-w-0 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $guide['summary'] }}</p>

                            <details class="group mt-4 min-w-0 border-t border-[#e2eee8] pt-3 dark:border-[#1a332c]">
                                <summary class="flex min-h-10 cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-[#173d31] outline-none marker:content-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#d5e7df] [&::-webkit-details-marker]:hidden">
                                    <span>{{ __('Voir les étapes') }}</span>
                                    <flux:icon.chevron-down class="size-4 shrink-0 transition-transform group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true" />
                                </summary>
                                <ol class="mt-2 space-y-2.5 pl-5 text-sm leading-6 text-[#4f6d63] marker:font-semibold marker:text-emerald-700 dark:text-[#a6b9b1] dark:marker:text-emerald-400">
                                    @foreach ($guide['steps'] as $step)
                                        <li>{{ $step }}</li>
                                    @endforeach
                                </ol>
                                <div class="mt-3 rounded-xs border border-emerald-700/10 bg-[#f4faf7] p-3 dark:border-emerald-400/15 dark:bg-[#101f1a]">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-emerald-800 dark:text-emerald-400">{{ __('Résultat attendu') }}</p>
                                    <p class="mt-1 text-xs leading-5 text-[#4f6d63] dark:text-[#b8cdc4]">{{ $guide['outcome'] }}</p>
                                </div>
                            </details>

                            <div class="mt-auto flex min-w-0 flex-col gap-2.5 border-t border-[#e2eee8] pt-4 dark:border-[#1a332c] sm:flex-row sm:items-center sm:justify-between">
                                <a href="{{ $guide['url'] }}" wire:navigate class="inline-flex min-h-11 min-w-0 items-center justify-center gap-2 rounded-xs bg-emerald-700 px-3.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#0c1815]">
                                    <span class="truncate">{{ $guide['action'] }}</span>
                                    <flux:icon.arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                                </a>
                                <button type="button" wire:click="toggleGuideCompletion('{{ $guide['completion_key'] }}')" aria-pressed="{{ $isCompleted ? 'true' : 'false' }}" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xs border border-[#cfe3dc] px-3 text-xs font-semibold text-[#345448] transition hover:border-emerald-600/40 hover:bg-[#f4faf8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#29483d] dark:text-[#b8cdc4] dark:hover:border-emerald-400/40 dark:hover:bg-[#12251f]">
                                    <flux:icon :name="$isCompleted ? 'check-circle' : 'check'" class="size-4" aria-hidden="true" />
                                    {{ $isCompleted ? __('Parcouru') : __('Marquer parcouru') }}
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <p class="sr-only" aria-live="polite" aria-atomic="true">{{ $completionMessage }}</p>

        <aside class="flex min-w-0 flex-col gap-4 rounded-sm border border-[#dceae4] bg-[#f7fbf9] p-4 dark:border-[#203a32] dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex min-w-0 items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-xs bg-sky-600/10 text-sky-800 dark:text-sky-300" aria-hidden="true"><flux:icon.information-circle class="size-5" /></span>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-[#173d31] dark:text-white">{{ __('Une question qui dépasse le guide ?') }}</h2>
                    <p class="mt-1 text-xs leading-5 text-[#587068] dark:text-[#9cb2a9]">{{ __('Consultez les réponses fréquentes ou contactez l’équipe avec le contexte de votre besoin.') }}</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                <a href="{{ route('faq') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-xs border border-[#cfe3dc] px-3 text-xs font-semibold text-[#173d31] hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#29483d] dark:text-[#d5e7df] dark:hover:bg-[#12251f]">{{ __('FAQ') }}</a>
                <a href="{{ route('support') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center rounded-xs border border-transparent bg-[#173d31] px-3 text-xs font-semibold text-white hover:bg-[#0e2c22] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:bg-[#d5e7df] dark:text-[#0b1f1a] dark:hover:bg-white">{{ __('Contacter le support') }}</a>
            </div>
        </aside>
    </div>
</flux:main>
