@php
    $stageLabels = \App\Models\LearningRelease::STAGES;
    $pendingCount = $releases->filter(fn ($release): bool => ! in_array(
        $release->userStates->first()?->status,
        [\App\Models\LearningReleaseUserState::STATUS_DONE, \App\Models\LearningReleaseUserState::STATUS_DISMISSED],
        true,
    ))->count();

    $safeActionUrl = static function (?string $path): ?string {
        if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return null;
        }

        return filter_var($path, FILTER_VALIDATE_URL) === false ? $path : null;
    };

    $activeStepNumber = $activeState === null ? 0 : $activeState->current_step + 1;
    $activeStepCount = $activeRelease?->steps->count() ?? 0;
    $activeProgress = $activeStepCount > 0 ? min(100, (int) round(($activeStepNumber / $activeStepCount) * 100)) : 100;
@endphp

<div @if ($canDisplay) wire:poll.5m.visible="checkForNewReleases" @endif class="learning-release-guide" x-cloak>
    @if ($canDisplay)
    <button
        type="button"
        wire:click="openCenter"
        aria-label="{{ __('Ouvrir les nouveautés et guides') }}"
        aria-haspopup="true"
        aria-expanded="{{ $showCenter ? 'true' : 'false' }}"
        class="fixed bottom-20 right-5 z-[70] inline-flex min-h-12 items-center gap-2.5 rounded-full border border-emerald-700/20 bg-white px-4 py-2.5 text-sm font-semibold text-emerald-900 shadow-lg shadow-slate-950/10 transition hover:-translate-y-0.5 hover:border-emerald-600/40 hover:shadow-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-emerald-300/20 dark:bg-[#0b1914] dark:text-emerald-100 dark:shadow-black/30"
    >
        <x-lucide-sparkles class="size-4 text-emerald-600 dark:text-emerald-300" aria-hidden="true" />
        <span>{{ __('Nouveautés') }}</span>
        @if ($pendingCount > 0)
            <span class="inline-grid size-5 place-items-center rounded-full bg-emerald-600 text-[0.6875rem] font-bold text-white dark:bg-emerald-400 dark:text-emerald-950" aria-label="{{ trans_choice(':count élément à découvrir|:count éléments à découvrir', $pendingCount, ['count' => $pendingCount]) }}">
                {{ min($pendingCount, 9) }}{{ $pendingCount > 9 ? '+' : '' }}
            </span>
        @endif
    </button>

    @if ($showToast && $activeRelease)
        <section
            role="status"
            aria-live="polite"
            aria-label="{{ __('Nouvelle fonctionnalité GauDev') }}"
            class="fixed inset-x-3 bottom-36 z-[75] mx-auto w-auto max-w-lg rounded-2xl border border-emerald-700/20 bg-white p-4 shadow-2xl shadow-slate-950/20 sm:inset-x-auto sm:right-5 sm:w-[min(30rem,calc(100vw-2rem))] sm:p-5 dark:border-emerald-300/20 dark:bg-[#0b1914] dark:shadow-black/40"
        >
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <x-lucide-sparkles class="size-5" aria-hidden="true" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[0.6875rem] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300">{{ __('Nouveauté GauDev') }}</span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $stageLabels[$activeRelease->stage] ?? $activeRelease->stage }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">v{{ $activeRelease->version }}</span>
                    </div>
                    <h2 class="mt-1 font-heading text-lg font-semibold leading-snug text-slate-950 dark:text-white">{{ $activeRelease->title }}</h2>
                    <p class="mt-1 line-clamp-3 text-sm leading-5 text-slate-600 dark:text-slate-300">{{ $activeRelease->summary }}</p>
                </div>
                <button type="button" wire:click="dismiss" aria-label="{{ __('Fermer cette nouveauté') }}" class="grid size-9 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-white">
                    <x-lucide-x class="size-4" aria-hidden="true" />
                </button>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-3 dark:border-white/10">
                <button type="button" wire:click="snooze" class="inline-flex min-h-10 items-center justify-center rounded-lg px-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-slate-300 dark:hover:bg-white/10">{{ __('Plus tard') }}</button>
                <button type="button" wire:click="start('{{ $activeRelease->getKey() }}')" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400">
                    {{ $activeRelease->steps->isNotEmpty() ? __('Découvrir les étapes') : __('Découvrir') }}
                    <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                </button>
            </div>
        </section>
    @endif

    @if ($showGuide && $activeRelease)
        <section
            role="region"
            aria-label="{{ __('Guide : :title', ['title' => $activeRelease->title]) }}"
            class="fixed inset-x-3 bottom-36 z-[76] mx-auto max-h-[min(70dvh,34rem)] w-auto max-w-lg overflow-y-auto rounded-2xl border border-emerald-700/20 bg-white shadow-2xl shadow-slate-950/20 sm:inset-x-auto sm:right-5 sm:w-[min(30rem,calc(100vw-2rem))] dark:border-emerald-300/20 dark:bg-[#0b1914] dark:shadow-black/40"
        >
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-4 py-4 sm:px-5 dark:border-white/10">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[0.6875rem] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300">{{ __('Guide GauDev') }}</span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ $stageLabels[$activeRelease->stage] ?? $activeRelease->stage }}</span>
                    </div>
                    <h2 class="mt-1 font-heading text-lg font-semibold leading-snug text-slate-950 dark:text-white">{{ $activeRelease->title }}</h2>
                    @if ($activeStepCount > 0)
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('Étape :current sur :total', ['current' => min($activeStepNumber, $activeStepCount), 'total' => $activeStepCount]) }}</p>
                    @endif
                </div>
                <button type="button" wire:click="pause" aria-label="{{ __('Mettre le guide en pause') }}" class="grid size-9 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-white">
                    <x-lucide-x class="size-4" aria-hidden="true" />
                </button>
            </div>

            <div class="px-4 py-4 sm:px-5">
                @if ($activeStep)
                    <div class="mb-4 h-1 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $activeProgress }}" aria-label="{{ __('Progression du guide') }}">
                        <div class="h-full rounded-full bg-emerald-600 transition-[width] duration-300 dark:bg-emerald-400" style="width: {{ $activeProgress }}%"></div>
                    </div>
                    <h3 class="font-heading text-base font-semibold text-slate-950 dark:text-white">{{ $activeStep->title }}</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $activeStep->body }}</p>
                    @if ($activeStep->target && $targetMissing)
                        <div class="mt-3 rounded-lg border border-amber-300/70 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-950 dark:border-amber-300/20 dark:bg-amber-400/10 dark:text-amber-100" role="status" aria-live="polite">
                            {{ __('Le contrôle « :target » n’est pas présent sur cette page. Le guide est en pause pour éviter de vous montrer une mauvaise zone.', ['target' => $activeStep->target]) }}
                            <button type="button" wire:click="continueWithoutTarget" class="mt-2 inline-flex min-h-9 items-center gap-1.5 rounded-md px-2 font-semibold underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-emerald-600">{{ __('Continuer sans surlignage') }} <x-lucide-arrow-right class="size-3.5" aria-hidden="true" /></button>
                        </div>
                    @elseif ($activeStep->target)
                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs leading-5 text-emerald-900 dark:bg-emerald-400/10 dark:text-emerald-100">
                            <x-lucide-crosshair class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            {{ __('Le contrôle associé est mis en évidence sur la page. Si vous ne le voyez pas, vérifiez la section indiquée dans l’étape.') }}
                        </p>
                    @endif
                @else
                    <div class="mb-3 grid size-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <x-lucide-book-open-check class="size-5" aria-hidden="true" />
                    </div>
                    <p class="text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $activeRelease->summary }}</p>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">{{ __('Cette nouveauté ne comporte pas de parcours guidé. Vous pouvez la marquer comme découverte.') }}</p>
                @endif
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 sm:px-5 dark:border-white/10">
                @if ($activeStep)
                    <button type="button" wire:click="previousStep" @disabled($activeStepNumber <= 1) class="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-emerald-600 disabled:cursor-not-allowed disabled:opacity-40 dark:text-slate-300 dark:hover:bg-white/10">
                        <x-lucide-arrow-left class="size-4" aria-hidden="true" /> {{ __('Précédent') }}
                    </button>
                    @unless ($targetMissing)
                        <button type="button" wire:click="nextStep" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400">
                            {{ $activeStepNumber >= $activeStepCount ? __('Terminer') : __('Suivant') }}
                            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                        </button>
                    @endunless
                @else
                    <span></span>
                    <button type="button" wire:click="complete" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400">{{ __('Marquer comme découverte') }}</button>
                @endif
            </div>
        </section>
    @endif

    @if ($showCenter)
        <div class="pointer-events-none fixed inset-0 z-[80] bg-slate-950/35" aria-hidden="true"></div>
        <aside
            role="dialog"
            aria-modal="false"
            aria-labelledby="learning-release-center-title"
            class="fixed inset-x-0 bottom-0 z-[81] flex max-h-[86dvh] flex-col overflow-hidden rounded-t-2xl border border-slate-200 bg-white shadow-2xl sm:inset-y-0 sm:left-auto sm:right-0 sm:max-h-none sm:w-[min(30rem,calc(100vw-2rem))] sm:rounded-none sm:rounded-l-2xl dark:border-white/10 dark:bg-[#0b1914]"
            x-on:keydown.escape.window="$wire.closeCenter()"
        >
            <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-5 dark:border-white/10">
                <div>
                    <p class="text-[0.6875rem] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-300">{{ __('Bibliothèque GauDev') }}</p>
                    <h2 id="learning-release-center-title" class="mt-1 font-heading text-xl font-semibold text-slate-950 dark:text-white">{{ __('Nouveautés et guides') }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Les changements adaptés à votre espace, avec leur version et leur état de déploiement.') }}</p>
                </div>
                <button type="button" wire:click="closeCenter" aria-label="{{ __('Fermer les nouveautés') }}" class="grid size-10 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-slate-400 dark:hover:bg-white/10">
                    <x-lucide-x class="size-4" aria-hidden="true" />
                </button>
            </header>
            <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-4 sm:p-5">
                @forelse ($releases as $release)
                    @php
                        $releaseState = $release->userStates->first();
                        $releaseStatus = match ($releaseState?->status) {
                            \App\Models\LearningReleaseUserState::STATUS_DONE => __('Découvert'),
                            \App\Models\LearningReleaseUserState::STATUS_STARTED => __('En cours'),
                            \App\Models\LearningReleaseUserState::STATUS_DISMISSED => __('Ignoré'),
                            default => __('À découvrir'),
                        };
                        $releaseActionUrl = $safeActionUrl($release->action_url);
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900 dark:bg-emerald-400/10 dark:text-emerald-200">{{ $stageLabels[$release->stage] ?? $release->stage }}</span>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">v{{ $release->version }}</span>
                            <span class="ml-auto text-xs text-slate-500 dark:text-slate-400">{{ $releaseStatus }}</span>
                        </div>
                        <h3 class="mt-3 font-heading text-base font-semibold text-slate-950 dark:text-white">{{ $release->title }}</h3>
                        <p class="mt-1 text-sm leading-5 text-slate-600 dark:text-slate-300">{{ $release->summary }}</p>
                        @if ($releaseState?->status === \App\Models\LearningReleaseUserState::STATUS_DONE)
                            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                <span>{{ __('Cette nouveauté vous a-t-elle aidé ?') }}</span>
                                <button type="button" wire:click="recordFeedback('{{ $release->getKey() }}', 'useful')" aria-pressed="{{ $releaseState->feedback === 'useful' ? 'true' : 'false' }}" class="min-h-9 rounded-lg border border-slate-200 px-2.5 font-semibold transition hover:border-emerald-600/40 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-emerald-600 aria-pressed:border-emerald-600 aria-pressed:bg-emerald-50 aria-pressed:text-emerald-900 dark:border-white/10 dark:hover:text-emerald-200 dark:aria-pressed:bg-emerald-400/10 dark:aria-pressed:text-emerald-100">{{ __('Oui') }}</button>
                                <button type="button" wire:click="recordFeedback('{{ $release->getKey() }}', 'not_useful')" aria-pressed="{{ $releaseState->feedback === 'not_useful' ? 'true' : 'false' }}" class="min-h-9 rounded-lg border border-slate-200 px-2.5 font-semibold transition hover:border-emerald-600/40 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-emerald-600 aria-pressed:border-emerald-600 aria-pressed:bg-emerald-50 aria-pressed:text-emerald-900 dark:border-white/10 dark:hover:text-emerald-200 dark:aria-pressed:bg-emerald-400/10 dark:aria-pressed:text-emerald-100">{{ __('Pas encore') }}</button>
                            </div>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="start('{{ $release->getKey() }}')" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400">
                                {{ $release->steps->isNotEmpty() ? ($releaseState?->status === \App\Models\LearningReleaseUserState::STATUS_DONE ? __('Revoir le guide') : __('Ouvrir le guide')) : __('Lire la nouveauté') }}
                                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                            </button>
                            @if ($releaseActionUrl)
                                <a href="{{ $releaseActionUrl }}" wire:navigate class="inline-flex min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-emerald-200 dark:hover:bg-emerald-400/10">{{ __('Ouvrir la fonctionnalité') }} <x-lucide-arrow-up-right class="size-4" aria-hidden="true" /></a>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="grid min-h-52 place-items-center rounded-xl border border-dashed border-slate-300 px-6 text-center dark:border-white/15">
                        <div>
                            <span class="mx-auto grid size-11 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300"><x-lucide-check-check class="size-5" aria-hidden="true" /></span>
                            <h3 class="mt-3 font-heading font-semibold text-slate-950 dark:text-white">{{ __('Tout est à jour') }}</h3>
                            <p class="mt-1 max-w-xs text-sm leading-5 text-slate-600 dark:text-slate-300">{{ __('Les nouveautés utiles à votre espace apparaîtront ici après leur publication.') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>
            <footer class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500 dark:border-white/10 dark:text-slate-400">
                {{ __('La progression est enregistrée sur votre compte et reprend sur vos autres appareils.') }}
            </footer>
        </aside>
    @endif
    @endif
</div>
