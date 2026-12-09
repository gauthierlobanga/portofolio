<?php

use App\Actions\Assistant\AnswerPortfolioQuestion;
use App\Actions\Assistant\FindPublicPortfolioContent;
use App\Models\Announcement;
use App\Models\RewardCatalogItem;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use App\Models\UserModuleProgress;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public bool $isOpen = false;

    public bool $isNewUserOnboarding = false;

    public bool $showGuidesPopover = false;

    public bool $showRealtimeCard = true;

    public string $quickQuestion = '';

    public string $quickAnswer = '';

    /** @var list<array{type: string, title: string, excerpt: string, url: string}> */
    public array $quickSources = [];

    public function mount(): void
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return;
        }

        $dismissed = $user->getPreference('floating_coach_dismissed', null);

        if ($dismissed === null) {
            $this->isNewUserOnboarding = true;
            $this->isOpen = true;
        }
    }

    public function toggleCoach(): void
    {
        $this->isOpen = !$this->isOpen;

        if (!$this->isOpen) {
            $this->markCoachDismissed();
        }
    }

    public function closeCoach(): void
    {
        $this->isOpen = false;
        $this->markCoachDismissed();
    }

    public function updatedIsOpen(bool $value): void
    {
        if (!$value) {
            $this->markCoachDismissed();
        }
    }

    private function markCoachDismissed(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $user->setPreferences(['floating_coach_dismissed' => true]);
        }
    }

    public function resetQuickChat(): void
    {
        $this->reset('quickQuestion', 'quickAnswer', 'quickSources');
        $this->resetValidation();
        $this->showGuidesPopover = false;
    }

    public function toggleGuidesPopover(): void
    {
        $this->showGuidesPopover = !$this->showGuidesPopover;
    }

    public function dismissRealtimeCard(): void
    {
        $this->showRealtimeCard = false;
    }

    public function askQuick(FindPublicPortfolioContent $findContent, AnswerPortfolioQuestion $answerQuestion): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $validated = $this->validate([
            'quickQuestion' => ['required', 'string', 'min:3', 'max:400'],
        ]);

        $rateKey = 'floating-coach:' . $user->getKey();
        if (RateLimiter::tooManyAttempts($rateKey, 8)) {
            $this->addError('quickQuestion', __('Patientez quelques secondes avant votre prochaine question.'));

            return;
        }

        RateLimiter::hit($rateKey, 60);
        $sources = $findContent->execute(trim($validated['quickQuestion']))->take(3);
        $this->quickSources = $sources->all();
        $this->quickAnswer = $answerQuestion->execute(trim($validated['quickQuestion']), $this->quickSources);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function coachInsights(): array
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            return [
                'paused_tasks' => [],
                'pending_tasks' => [],
                'guides' => [],
                'points_balance' => 0,
            ];
        }

        $pausedTasks = [];
        $pendingTasks = [];

        $lastProgress = UserModuleProgress::query()->where('user_id', $user->getKey())->where('status', '!=', 'completed')->with('module.formation')->latest('last_accessed_at')->first();

        if ($lastProgress?->module?->formation) {
            $pausedTasks[] = [
                'title' => __('Reprendre : :title', ['title' => $lastProgress->module->localized('title')]),
                'subtitle' => $lastProgress->module->formation->localized('title'),
                'url' => route('formations.learn', [
                    'formation' => $lastProgress->module->formation->slug,
                    'module' => $lastProgress->module->slug,
                ]),
                'cta' => __('Continuer'),
            ];
        }

        $startedAttempt = UserAssessmentAttempt::query()->where('user_id', $user->getKey())->where('status', 'started')->with('assessment')->latest('started_at')->first();

        if ($startedAttempt?->assessment) {
            $pausedTasks[] = [
                'title' => __('Terminer : :title', ['title' => $startedAttempt->assessment->localized('title')]),
                'subtitle' => __('Évaluation démarrée non soumise'),
                'url' => route('assessments.take', $startedAttempt->assessment),
                'cta' => __('Finaliser'),
            ];
        }

        $unreadNotifications = $user->unreadNotifications()->count();
        if ($unreadNotifications > 0 && $user->canAccessLearningWorkspace()) {
            $pendingTasks[] = [
                'title' => trans_choice(':count notification non lue|:count notifications non lues', $unreadNotifications, ['count' => $unreadNotifications]),
                'url' => route('notifications'),
                'icon' => 'bell-alert',
            ];
        }

        $pointsBalance = (int) ($user->getAttributes()['reward_points_balance'] ?? 0);
        $cheapestReward = RewardCatalogItem::query()->available()->orderBy('points_cost')->first();
        if ($cheapestReward && $pointsBalance >= $cheapestReward->points_cost) {
            $pendingTasks[] = [
                'title' => __('Débloquer une récompense (:pts pts disponibles)', ['pts' => $pointsBalance]),
                'url' => route('dashboard.rewards'),
                'icon' => 'gift',
            ];
        }

        $upcomingEventsCount = Announcement::query()
            ->active()
            ->whereNotNull('event_type')
            ->where(function ($query): void {
                $query->where('event_starts_at', '>=', now())->orWhere('event_ends_at', '>=', now());
            })
            ->count();

        if ($upcomingEventsCount > 0) {
            $pendingTasks[] = [
                'title' => trans_choice(':count événement à venir à consulter|:count événements à venir à consulter', $upcomingEventsCount, ['count' => $upcomingEventsCount]),
                'url' => route('dashboard.events'),
                'icon' => 'calendar-days',
            ];
        }

        if ($user->formationRegistrations()->count() === 0 && !$user->hasActivePremiumSubscription()) {
            $pendingTasks[] = [
                'title' => __('Découvrir nos formations & le Pass Premium'),
                'url' => route('formations.index'),
                'icon' => 'academic-cap',
            ];
        }

        $guides = [['label' => __('Formations'), 'url' => route('formations.index'), 'icon' => 'academic-cap'], ['label' => __('Communauté'), 'url' => route('community'), 'icon' => 'users'], ['label' => __('Rewards'), 'url' => route('dashboard.rewards'), 'icon' => 'trophy'], ['label' => __('Premium'), 'url' => route('premium.index'), 'icon' => 'sparkles'], ['label' => __('Assistant Carrière'), 'url' => route('assistant'), 'icon' => 'cpu-chip'], ['label' => __('Galerie'), 'url' => route('gallery'), 'icon' => 'photo']];

        return [
            'paused_tasks' => $pausedTasks,
            'pending_tasks' => $pendingTasks,
            'guides' => $guides,
            'points_balance' => $pointsBalance,
        ];
    }
}; ?>

<div data-no-global-animations>
    @auth
        <div class="pointer-events-none fixed right-0 top-1/2 z-40 -translate-y-1/2 print:hidden">
            @if (!$isOpen)
                <button type="button" wire:click="toggleCoach" aria-haspopup="dialog"
                    aria-label="{{ __('Ouvrir Assistant GauDev') }}"
                    class="group pointer-events-auto relative flex items-center rounded-l-2xl border border-r-0 border-emerald-500/40 bg-white/95 p-1.5 text-xs font-semibold text-emerald-950 shadow-lg ring-1 ring-emerald-500/15 backdrop-blur-md transition-all duration-300 ease-out hover:border-emerald-500 hover:bg-linear-to-l hover:from-emerald-50 hover:to-white hover:pl-2.5 hover:pr-2.5 hover:shadow-emerald-500/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none dark:border-emerald-500/35 dark:bg-[#0c1815]/95 dark:text-emerald-100 dark:hover:border-emerald-400/70 dark:hover:from-[#122921] dark:hover:to-[#0c1815]">
                    <span
                        class="relative grid size-9 shrink-0 place-items-center rounded-xl bg-linear-to-br from-emerald-500 via-teal-500 to-cyan-500 text-white shadow-sm ring-1 ring-white/25 transition-transform duration-300 ease-out group-hover:scale-105 group-hover:rotate-6 motion-reduce:transition-none">
                        <svg class="size-5 transition-transform duration-300 group-hover:scale-110" viewBox="0 0 24 24"
                            fill="none" aria-hidden="true">
                            <path d="M12 2.75L14.2 8.8L20.25 11L14.2 13.2L12 19.25L9.8 13.2L3.75 11L9.8 8.8L12 2.75Z"
                                fill="currentColor" opacity="0.95" />
                            <path
                                d="M18.75 15.5L19.55 17.7L21.75 18.5L19.55 19.3L18.75 21.5L17.95 19.3L15.75 18.5L17.95 17.7L18.75 15.5Z"
                                fill="currentColor" opacity="0.85" />
                        </svg>
                        <span
                            class="absolute -right-1 -top-1 grid size-4 place-items-center rounded-full bg-emerald-600 text-white ring-2 ring-white dark:bg-emerald-400 dark:text-[#06100d] dark:ring-[#0c1815]"
                            aria-label="{{ __('Assistant disponible') }}">
                            <flux:icon.check class="size-2.5" />
                        </span>
                    </span>
                    <span
                        class="max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity,padding] duration-300 ease-out group-hover:max-w-44 group-hover:pl-2.5 group-hover:opacity-100 group-focus-visible:max-w-44 group-focus-visible:pl-2.5 group-focus-visible:opacity-100 motion-reduce:transition-none">
                        <span
                            class="inline-block translate-x-2 tracking-tight transition-transform duration-300 ease-out group-hover:translate-x-0 group-focus-visible:translate-x-0 motion-reduce:transition-none">
                            {{ __('Assistant GauDev') }}
                        </span>
                    </span>
                </button>
            @endif
        </div>

        <flux:modal wire:model="isOpen" name="floating-assistant-gaudev" flyout :closable="false" @close="closeCoach"
            style="width: min(35rem, calc(100vw - 3rem)); max-width: min(35rem, calc(100vw - 3rem)); min-width: 0;"
            class="h-[calc(100dvh-0.5rem)]! max-w-none! rounded-lg! border! border-[#dce7e2]! bg-white! p-0! shadow-2xl! dark:border-[#1a332c]! dark:bg-[#0c1815]!">
            <aside aria-label="{{ __('Assistant GauDev intelligent') }}"
                class="flex h-full min-h-0 flex-col bg-white text-zinc-900 dark:bg-[#0c1815] dark:text-zinc-100">
                {{-- Top Minimal Bar (Notification Flyout & Mockup Style) --}}
                <header
                    class="flex shrink-0 items-center justify-between gap-2 border-b border-[#e3eee9] px-5 py-3.5 dark:border-[#1a332c] sm:px-6">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <flux:tooltip content="{{ __('Guides & Sections GauDev') }}">
                            <button type="button" wire:click="toggleGuidesPopover"
                                aria-label="{{ __('Afficher ou masquer les guides') }}"
                                class="grid size-8 shrink-0 place-items-center rounded-xl text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white">
                                <flux:icon.bars-3 class="size-4" />
                            </button>
                        </flux:tooltip>
                        <span
                            class="grid size-7 shrink-0 place-items-center rounded-lg bg-linear-to-br from-emerald-500 via-teal-500 to-cyan-500 text-white shadow-xs">
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 2.75L14.2 8.8L20.25 11L14.2 13.2L12 19.25L9.8 13.2L3.75 11L9.8 8.8L12 2.75Z"
                                    fill="currentColor" />
                            </svg>
                        </span>
                        <span class="truncate text-sm font-semibold tracking-tight text-[#10251d] dark:text-[#e8f2ef]">
                            {{ __('Assistant GauDev') }}
                        </span>
                    </div>

                    <div class="flex shrink-0 items-center gap-0.5">
                        <flux:tooltip content="{{ __('Nouvelle conversation') }}">
                            <button type="button" wire:click="resetQuickChat"
                                aria-label="{{ __('Nouvelle conversation') }}"
                                class="grid size-8 place-items-center rounded-xl text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white">
                                <flux:icon.plus class="size-4" />
                            </button>
                        </flux:tooltip>
                        <flux:tooltip content="{{ __('Ouvrir en grand écran') }}">
                            <a href="{{ route('assistant') }}" wire:navigate
                                aria-label="{{ __('Ouvrir l’assistant complet') }}"
                                class="grid size-8 place-items-center rounded-xl text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white">
                                <flux:icon.arrows-pointing-out class="size-4" />
                            </a>
                        </flux:tooltip>
                        <flux:tooltip content="{{ __('Réduire l’assistant à droite') }}">
                            <button type="button" wire:click="closeCoach"
                                aria-label="{{ __('Réduire l’assistant à droite') }}"
                                class="grid size-8 place-items-center rounded-xl text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white">
                                <flux:icon.x-mark class="size-4" />
                            </button>
                        </flux:tooltip>
                    </div>
                </header>

                {{-- Middle Scrollable Body --}}
                <div class="relative flex-1 space-y-4 overflow-y-auto px-4 py-4 text-[13px] leading-relaxed">
                    {{-- Welcome & Creator Narrative --}}
                    <div class="space-y-2 text-zinc-800 dark:text-zinc-200">
                        <p class="font-medium text-zinc-950 dark:text-white">
                            {{ $isNewUserOnboarding
                                ? __('Bienvenue sur GauDev, :name !', ['name' => auth()->user()->name])
                                : __('Bonjour :name, votre copilote GauDev est actif.', ['name' => auth()->user()->name]) }}
                        </p>
                        <p class="text-[12.5px] leading-5 text-zinc-600 dark:text-zinc-300">
                            {!! __(
                                'Plateforme fondée par <strong>Gauthier Lobanga</strong> pour apprendre Laravel, Livewire & React, pratiquer sur des projets réels, interagir en communauté et débloquer des récompenses.',
                            ) !!}
                        </p>
                    </div>

                    {{-- Mockup Style Accordion Card ("Que va-t-il se passer ?" / Action summary + Dual Pill Buttons) --}}
                    @if ($this->coachInsights['paused_tasks'] !== [])
                        @php $primaryPaused = $this->coachInsights['paused_tasks'][0]; @endphp
                        <div class="space-y-2.5">
                            <div
                                class="rounded-2xl border border-zinc-200/80 bg-zinc-50/90 p-3.5 dark:border-zinc-800 dark:bg-zinc-900/70">
                                <p class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">
                                    {{ __('Activité en pause détectée') }}
                                </p>
                                <div class="mt-1 flex items-center justify-between gap-2">
                                    <p class="min-w-0 truncate text-[13px] font-semibold text-zinc-900 dark:text-white">
                                        {{ $primaryPaused['title'] }}
                                    </p>
                                    <flux:icon.chevron-down class="size-4 shrink-0 text-zinc-400" />
                                </div>
                                <p class="mt-0.5 truncate text-[11px] text-zinc-500 dark:text-zinc-400">
                                    {{ $primaryPaused['subtitle'] }}
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" wire:click="toggleGuidesPopover"
                                    class="inline-flex min-h-9 items-center justify-center rounded-full border border-zinc-200 bg-white px-3 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                    {{ __('Guides') }}
                                </button>
                                <a href="{{ $primaryPaused['url'] }}" wire:navigate
                                    class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-full bg-zinc-900 px-3 text-xs font-semibold text-white transition hover:bg-zinc-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    <flux:icon.check-circle class="size-3.5" />
                                    {{ $primaryPaused['cta'] }}
                                </a>
                            </div>
                        </div>
                    @endif

                    {{-- Expandable Guides Grid (triggered via top menu / Guides / + button) --}}
                    @if ($showGuidesPopover || $this->coachInsights['paused_tasks'] === [])
                        <div
                            class="rounded-2xl border border-zinc-200/80 bg-zinc-50/80 p-3 dark:border-zinc-800 dark:bg-zinc-900/60">
                            <p
                                class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                {{ __('Explorer la plateforme') }}
                            </p>
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach ($this->coachInsights['guides'] as $guide)
                                    <a href="{{ $guide['url'] }}" wire:navigate
                                        class="flex items-center gap-2 rounded-xl border border-zinc-200/80 bg-white px-2.5 py-2 text-xs font-medium text-zinc-700 transition hover:border-emerald-500 hover:text-emerald-700 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:text-emerald-300">
                                        <flux:icon :name="$guide['icon']"
                                            class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        <span class="truncate">{{ $guide['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- User & AI Conversation Thread --}}
                    @if ($quickAnswer !== '')
                        <div class="space-y-2.5">
                            @if ($quickQuestion !== '')
                                <div
                                    class="ml-auto max-w-[85%] rounded-2xl rounded-br-sm bg-zinc-900 px-3.5 py-2 text-xs text-white dark:bg-emerald-500 dark:text-zinc-950">
                                    {{ $quickQuestion }}
                                </div>
                            @endif
                            <div
                                class="rounded-2xl border border-emerald-500/20 bg-emerald-50/50 p-3 text-xs leading-5 text-zinc-800 dark:bg-emerald-950/30 dark:text-zinc-200">
                                {{ \Illuminate\Support\Str::limit($quickAnswer, 320) }}
                            </div>
                        </div>
                    @endif

                    {{-- Mockup Style Real-Time Notification & Action Card --}}
                    @if ($showRealtimeCard && $this->coachInsights['pending_tasks'] !== [])
                        @php $topPending = $this->coachInsights['pending_tasks'][0]; @endphp
                        <div
                            class="relative rounded-2xl border border-zinc-200/90 bg-white p-3.5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/90">
                            <button type="button" wire:click="dismissRealtimeCard"
                                aria-label="{{ __('Masquer cette suggestion') }}"
                                class="absolute right-2.5 top-2.5 rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200">
                                <flux:icon.x-mark class="size-3.5" />
                            </button>
                            <div class="flex items-start gap-3 pr-5">
                                <span
                                    class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-800 dark:bg-zinc-800 dark:text-emerald-300">
                                    <flux:icon :name="$topPending['icon']" class="size-4" />
                                </span>
                                <div class="min-w-0 space-y-2">
                                    <div>
                                        <p class="text-xs font-semibold text-zinc-950 dark:text-white">
                                            {{ __('Suivi en temps réel') }}
                                        </p>
                                        <p class="mt-0.5 text-[11.5px] leading-4 text-zinc-600 dark:text-zinc-300">
                                            {{ $topPending['title'] }}
                                        </p>
                                    </div>
                                    <a href="{{ $topPending['url'] }}" wire:navigate
                                        class="inline-flex min-h-8 items-center rounded-full bg-zinc-950 px-3.5 py-1 text-xs font-semibold text-white transition hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                                        {{ __('Consulter') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Bottom Floating Pill Composer (Mockup Style) --}}
                <div class="shrink-0 px-3 pb-2.5 pt-1">
                    <form wire:submit="askQuick"
                        class="rounded-[24px] border border-zinc-200/90 bg-white px-3.5 pb-2.5 pt-3 shadow-[0_6px_24px_rgba(0,0,0,0.06)] focus-within:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:focus-within:border-emerald-500">
                        <label for="floating-coach-q" class="sr-only">{{ __('Posez votre question à GauDev') }}</label>
                        <input id="floating-coach-q" type="text" wire:model="quickQuestion"
                            placeholder="{{ __('Continuez la conversation...') }}"
                            class="w-full border-0 bg-transparent p-0 text-[13px] text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-0 dark:text-white dark:placeholder:text-zinc-500" />
                        <flux:error name="quickQuestion" />

                        <div class="mt-2.5 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1">
                                <flux:tooltip content="{{ __('Ouvrir les raccourcis') }}">
                                    <button type="button" wire:click="toggleGuidesPopover"
                                        aria-label="{{ __('Ouvrir les raccourcis') }}"
                                        class="grid size-7 place-items-center rounded-full text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white">
                                        <flux:icon.plus class="size-4" />
                                    </button>
                                </flux:tooltip>
                                <flux:tooltip content="{{ __('Conseils & Feuille de route IA') }}">
                                    <a href="{{ route('assistant') }}" wire:navigate
                                        aria-label="{{ __('Conseils & Feuille de route IA') }}"
                                        class="grid size-7 place-items-center rounded-full text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white">
                                        <flux:icon.shield-check class="size-4" />
                                    </a>
                                </flux:tooltip>
                            </div>

                            <button type="submit" wire:loading.attr="disabled" wire:target="askQuick"
                                aria-label="{{ __('Envoyer la question') }}"
                                class="grid size-7 place-items-center rounded-full bg-zinc-900 text-white transition hover:bg-emerald-600 disabled:opacity-50 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                <flux:icon.arrow-up class="size-3.5" />
                            </button>
                        </div>
                    </form>
                    <p class="mt-1.5 text-center text-[10.5px] text-zinc-400 dark:text-zinc-500">
                        {{ __('L’IA peut faire des erreurs · Temps réel GauDev') }}
                    </p>
                </div>
            </aside>
        </flux:modal>
    @endauth
</div>
