<?php

use App\Actions\Assistant\AnswerPortfolioQuestion;
use App\Actions\Assistant\BuildCareerRoadmap;
use App\Actions\Assistant\FindPublicPortfolioContent;
use App\Actions\Analytics\TrackPortfolioEvent;
use App\Models\User;
use App\ValueObjects\UserPreferences;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    private const GUEST_QUESTIONS_PER_MINUTE = 5;

    private const USER_QUESTIONS_PER_MINUTE = 5;

    private const IP_QUESTIONS_PER_MINUTE_FOR_USERS = 20;

    #[Validate('required|string|min:3|max:1000')]
    public string $question = '';

    public string $contentType = 'all';

    public string $answeredQuestion = '';

    public string $answer = '';

    public bool $useful = false;

    /** @var list<array{type: string, title: string, excerpt: string, url: string}> */
    #[Locked]
    public array $sourceCards = [];

    public string $careerGoal = UserPreferences::DEFAULT_LEARNING_CAREER_GOAL;

    public string $careerFocus = '';

    public function mount(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $savedGoal = $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL);
            if (is_string($savedGoal) && in_array($savedGoal, UserPreferences::AVAILABLE_LEARNING_CAREER_GOALS, true)) {
                $this->careerGoal = $savedGoal;
            }
            $this->careerFocus = (string) $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL_CONTEXT, '');
        }
    }

    public function updateCareerProfile(): void
    {
        $validated = $this->validate([
            'careerGoal' => ['required', 'string', 'in:'.implode(',', UserPreferences::AVAILABLE_LEARNING_CAREER_GOALS)],
            'careerFocus' => ['nullable', 'string', 'max:180'],
        ]);

        $user = Auth::user();
        if ($user instanceof User) {
            $user->setPreferences([
                UserPreferences::KEY_LEARNING_CAREER_GOAL => $validated['careerGoal'],
                UserPreferences::KEY_LEARNING_CAREER_GOAL_CONTEXT => trim((string) ($validated['careerFocus'] ?? '')),
            ]);
        }

        unset($this->careerRoadmap);
    }

    /**
     * @return array<string, mixed>
     */
    #[Computed]
    public function careerRoadmap(): array
    {
        $user = Auth::user();

        return app(BuildCareerRoadmap::class)->execute(
            $user instanceof User ? $user : null,
            $this->careerGoal,
            $this->careerFocus,
        );
    }

    public function ask(
        FindPublicPortfolioContent $findContent,
        AnswerPortfolioQuestion $answerQuestion,
        TrackPortfolioEvent $trackPortfolioEvent,
    ): void {
        $validated = $this->validate();

        foreach ($this->assistantRateLimits() as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $this->addError('question', 'Tu as atteint la limite de questions. Réessaie dans une minute.');

                return;
            }
        }

        foreach ($this->assistantRateLimits() as $key => $limit) {
            RateLimiter::hit($key, 60);
        }

        $this->answeredQuestion = trim($validated['question']);
        $user = Auth::user();
        $sources = $findContent->execute($this->answeredQuestion, $user instanceof User ? $user : null);

        $selectedType = [
            'formations' => 'Formation',
            'projets' => 'Projet',
            'articles' => 'Article',
            'services' => 'Service',
            'competences' => 'Compétence',
        ][$this->contentType] ?? null;

        if ($selectedType !== null) {
            $sources = $sources->where('type', $selectedType)->values();
        }

        $this->sourceCards = $sources->all();
        $this->answer = $answerQuestion->execute($this->answeredQuestion, $sources->all());
        $this->useful = false;
        $trackPortfolioEvent('assistant_question', null, [
            'question_length' => mb_strlen($this->answeredQuestion),
            'source_count' => $sources->count(),
        ]);
    }

    public function with(): array
    {
        $remainingQuestions = [];

        foreach ($this->assistantRateLimits() as $key => $limit) {
            $remainingQuestions[] = RateLimiter::remaining($key, $limit);
        }

        return [
            'sources' => $this->sourceCards,
            'remainingQuestions' => min($remainingQuestions),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function assistantRateLimits(): array
    {
        $ipKey = 'portfolio-assistant:ip:'.hash('sha256', request()->ip() ?? 'unknown');
        $user = Auth::user();

        if (! $user instanceof User) {
            return [$ipKey => self::GUEST_QUESTIONS_PER_MINUTE];
        }

        $userKey = 'portfolio-assistant:user:'.hash('sha256', (string) $user->getAuthIdentifier());

        return [
            $ipKey => self::IP_QUESTIONS_PER_MINUTE_FOR_USERS,
            $userKey => self::USER_QUESTIONS_PER_MINUTE,
        ];
    }
};
?>

<main class="min-h-screen overflow-x-hidden bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    {{-- ==================== HERO ==================== --}}
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <div class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_88%)] dark:opacity-30"></div>
            <div class="absolute left-1/2 top-0 size-[34rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-emerald-950/[0.025] blur-3xl dark:bg-white/[0.02]"></div>
        </div>

        <div class="mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 sm:pb-16 sm:pt-10 lg:px-8">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Assistant GauDev') }}</span>
            </nav>

            <div class="grid items-center gap-8 lg:grid-cols-12">
                <div class="min-w-0 lg:col-span-8">
                    <span class="inline-flex items-center gap-2 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        {{ __('Assistant GauDev · Copilote IA') }}
                    </span>
                    <h1 class="site-public-hero-title mt-4 text-balance font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                        {{ __('Trouve le bon parcours') }}
                        <span class="text-emerald-700 dark:text-emerald-400">{{ __('instantanément.') }}</span>
                    </h1>
                    <p class="site-public-hero-subtitle mt-4 max-w-2xl text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ __('Pose une question sur les formations, projets, articles, services ou compétences. Les réponses s’appuient sur les contenus publics de GauDev et renvoient vers leurs sources.') }}
                    </p>

                    <div class="mt-6 flex flex-col gap-4 border-t border-emerald-950/[0.08] pt-5 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.08]">
                        <div class="flex items-start gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-500/10 text-emerald-700 ring-1 ring-emerald-700/10 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-300/15">
                                <flux:icon.shield-check class="size-5" aria-hidden="true" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Sources publiques vérifiées') }}</p>
                                <p class="mt-0.5 text-xs leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Des réponses reliées aux contenus publiés sur GauDev.') }}</p>
                            </div>
                        </div>

                        <a href="#career-roadmap-title" class="group inline-flex min-h-12 items-center justify-between gap-5 rounded-xl border border-emerald-700/15 bg-emerald-600 px-4 py-2.5 text-white shadow-sm shadow-emerald-950/10 transition hover:-translate-y-0.5 hover:bg-emerald-700 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:border-emerald-300/15 dark:bg-emerald-500 dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#08120e]">
                            <span class="text-sm font-semibold">{{ __('Feuille de route') }}</span>
                            <flux:icon.arrow-up-right class="size-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5" aria-hidden="true" />
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <div class="relative mx-auto w-full max-w-[30rem]" data-hero-svg-motion x-data="heroSvgMotion">
                        <div aria-hidden="true" class="pointer-events-none absolute inset-8 rounded-full bg-emerald-950/[0.025] blur-3xl dark:bg-white/[0.02]"></div>
                        <svg data-hero-svg class="relative block h-auto w-full overflow-visible" viewBox="0 0 640 420" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <linearGradient id="assistant-hero-panel" x1="140" y1="48" x2="470" y2="370" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#FFFFFF" />
                                    <stop offset="1" stop-color="#E9F8F1" />
                                </linearGradient>
                                <linearGradient id="assistant-hero-message" x1="250" y1="112" x2="464" y2="164" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#059669" />
                                    <stop offset="1" stop-color="#10B981" />
                                </linearGradient>
                                <linearGradient id="assistant-hero-orbit" x1="68" y1="72" x2="586" y2="356" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#34D399" />
                                    <stop offset="1" stop-color="#059669" />
                                </linearGradient>
                                <filter id="assistant-hero-shadow" x="48" y="12" width="552" height="414" filterUnits="userSpaceOnUse">
                                    <feGaussianBlur in="SourceAlpha" stdDeviation="12" />
                                    <feOffset dy="14" />
                                    <feColorMatrix values="0 0 0 0 0.02 0 0 0 0 0.15 0 0 0 0 0.1 0 0 0 0.16 0" />
                                    <feBlend in2="SourceGraphic" result="shape" />
                                </filter>
                            </defs>

                            <circle data-hero-orbit cx="322" cy="210" r="187" stroke="url(#assistant-hero-orbit)" stroke-opacity=".25" stroke-dasharray="3 12" />
                            <circle cx="322" cy="210" r="213" stroke="#94A3B8" stroke-opacity=".05" />

                            <g data-hero-core filter="url(#assistant-hero-shadow)">
                                <rect x="107" y="42" width="408" height="326" rx="24" fill="url(#assistant-hero-panel)" stroke="#A7F3D0" stroke-width="2" />
                                <path d="M131 42h360a24 24 0 0 1 24 24v36H107V66a24 24 0 0 1 24-24Z" fill="#F0FBF6" />
                                <path d="M107 102h408" stroke="#D8EEE3" />
                                <rect x="128" y="64" width="34" height="34" rx="11" fill="#059669" />
                                <path d="m145 72 2.8 7.1 7.2 2.9-7.2 2.8-2.8 7.2-2.9-7.2-7.1-2.8 7.1-2.9L145 72Z" fill="#ECFDF5" />
                                <rect x="174" y="69" width="82" height="7" rx="3.5" fill="#14532D" fill-opacity=".8" />
                                <rect x="174" y="83" width="54" height="5" rx="2.5" fill="#64748B" fill-opacity=".35" />
                                <circle cx="469" cy="81" r="3" fill="#10B981" />
                                <circle cx="484" cy="81" r="3" fill="#A7F3D0" />

                                <rect x="269" y="120" width="216" height="48" rx="15" fill="url(#assistant-hero-message)" />
                                <rect x="289" y="137" width="143" height="5" rx="2.5" fill="#ECFDF5" fill-opacity=".92" />
                                <rect x="289" y="148" width="104" height="4" rx="2" fill="#D1FAE5" fill-opacity=".78" />

                                <rect x="130" y="184" width="300" height="106" rx="16" fill="#FFFFFF" stroke="#DDEDE4" />
                                <circle cx="153" cy="207" r="10" fill="#D1FAE5" />
                                <path d="m153 201 1.7 4.3 4.3 1.7-4.3 1.7L153 213l-1.7-4.3-4.3-1.7 4.3-1.7L153 201Z" fill="#059669" />
                                <rect x="171" y="204" width="114" height="6" rx="3" fill="#0F3D2D" fill-opacity=".72" />
                                <rect x="148" y="229" width="250" height="5" rx="2.5" fill="#64748B" fill-opacity=".3" />
                                <rect x="148" y="242" width="221" height="5" rx="2.5" fill="#64748B" fill-opacity=".22" />
                                <rect x="148" y="255" width="179" height="5" rx="2.5" fill="#64748B" fill-opacity=".22" />
                                <rect x="148" y="273" width="92" height="7" rx="3.5" fill="#10B981" fill-opacity=".3" />

                                <rect x="130" y="307" width="260" height="38" rx="12" fill="#F8FCFA" stroke="#DDEDE4" />
                                <rect x="149" y="323" width="137" height="5" rx="2.5" fill="#64748B" fill-opacity=".28" />
                                <circle cx="366" cy="326" r="13" fill="#059669" />
                                <path d="m362 326 3 3 5-6" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />

                                <g data-hero-float>
                                    <rect x="419" y="218" width="145" height="90" rx="16" fill="#FFFFFF" stroke="#D1FAE5" stroke-width="2" />
                                    <circle cx="439" cy="240" r="8" fill="#D1FAE5" />
                                    <path d="m439 235 1.4 3.6 3.6 1.4-3.6 1.4-1.4 3.6-1.4-3.6-3.6-1.4 3.6-1.4 1.4-3.6Z" fill="#059669" />
                                    <rect x="454" y="237" width="81" height="5" rx="2.5" fill="#14532D" fill-opacity=".72" />
                                    <rect x="434" y="259" width="110" height="5" rx="2.5" fill="#64748B" fill-opacity=".28" />
                                    <rect x="434" y="272" width="82" height="5" rx="2.5" fill="#64748B" fill-opacity=".2" />
                                    <rect x="434" y="287" width="57" height="6" rx="3" fill="#10B981" fill-opacity=".42" />
                                </g>
                            </g>

                            <circle data-hero-node cx="87" cy="140" r="5" fill="#10B981" />
                            <circle data-hero-node cx="548" cy="144" r="4" fill="#34D399" />
                            <circle data-hero-node cx="82" cy="278" r="4" fill="#A7F3D0" />
                            <circle data-hero-node cx="578" cy="327" r="5" fill="#059669" fill-opacity=".72" />
                            <path data-hero-trace d="m67 174 8 8m-8 0 8-8M569 193l8 8m-8 0 8-8" stroke="#059669" stroke-opacity=".55" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== WORKBENCH ==================== --}}
    <section class="mx-auto grid w-full max-w-7xl grid-cols-1 gap-6 px-4 py-8 sm:px-6 sm:py-12 lg:grid-cols-[minmax(0,1fr)_21rem] lg:gap-8 lg:px-8">
        <div class="min-w-0 space-y-6" x-data="{
            pending: false,
            async submitQuestion() {
                if (this.pending) return;
                this.pending = true;
                try {
                    await $wire.ask();
                } finally {
                    this.pending = false;
                }
            }
        }">
            {{-- Composer --}}
            <form x-on:submit.prevent="if (questionLength >= 3) submitQuestion()"
                x-data="{
                    questionLength: {{ mb_strlen($question) }},
                    selectedType: @js($contentType),
                    typeLabels: {
                        all: @js(__('Rechercher une réponse')),
                        formations: @js(__('Chercher · Formations')),
                        projets: @js(__('Chercher · Projets')),
                        articles: @js(__('Chercher · Articles')),
                        services: @js(__('Chercher · Services')),
                        competences: @js(__('Chercher · Compétences')),
                    },
                    get buttonLabel() {
                        return this.typeLabels[this.selectedType] || this.typeLabels.all;
                    }
                }"
                x-init="
                    $watch('$wire.contentType', val => selectedType = val);
                    $watch('$wire.question', val => questionLength = typeof val === 'string' ? val.length : 0);
                "
                class="min-w-0 overflow-hidden rounded-2xl border border-emerald-950/[0.09] bg-white shadow-xs dark:border-white/[0.09] dark:bg-[#0c1815]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-950/[0.07] bg-[#f8fbf9]/80 px-5 py-3.5 dark:border-white/[0.07] dark:bg-[#08120e]/80">
                    <label for="assistant-question" class="inline-flex items-center gap-2 text-sm font-bold text-[#0b1f1a] dark:text-white">
                        <flux:icon.sparkles class="size-4 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                        {{ __('Ta question') }}
                    </label>
                    <span class="rounded-full border border-emerald-950/[0.08] bg-white px-2.5 py-0.5 font-mono text-[11px] tabular-nums text-[#5c7d71] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#8ea99e]" aria-live="polite"><span x-text="questionLength">{{ mb_strlen($question) }}</span> / 1000</span>
                </div>

                <div class="p-5 sm:p-6">
                    <textarea id="assistant-question" wire:model="question" x-on:input="questionLength = $event.target.value.length" x-on:keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); $el.form.requestSubmit() }" rows="4" maxlength="1000" required minlength="3" placeholder="{{ __('Ex. Quel projet montre mon expérience Laravel ?') }}"
                        class="w-full resize-y rounded-xl border border-emerald-950/[0.11] bg-[#f8fbf9] px-4 py-3.5 text-sm leading-7 text-[#0b1f1a] outline-none transition placeholder:text-[#7c948b] focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 sm:min-h-36 sm:text-[0.95rem] dark:border-white/[0.12] dark:bg-[#08120e] dark:text-white dark:placeholder:text-[#789288] dark:focus:border-emerald-400 dark:focus:bg-[#0b1713]"></textarea>
                    @error('question')
                        <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">
                            <flux:icon.exclamation-circle class="size-4 shrink-0" aria-hidden="true" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror

                    {{-- Périmètre de recherche (instantané côté client) --}}
                    <div class="mt-4 flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Choisir les sources à rechercher') }}">
                        <span class="mr-1 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Sources') }}</span>
                        @foreach ([
                            ['all', __('Tout'), 'squares-2x2'],
                            ['formations', __('Formations'), 'academic-cap'],
                            ['projets', __('Projets'), 'rectangle-stack'],
                            ['articles', __('Articles'), 'document-text'],
                            ['services', __('Services'), 'wrench-screwdriver'],
                            ['competences', __('Compétences'), 'cpu-chip'],
                        ] as [$value, $label, $iconName])
                            <button type="button"
                                x-on:click="selectedType = '{{ $value }}'; $wire.set('contentType', '{{ $value }}', false)"
                                x-bind:aria-pressed="selectedType === '{{ $value }}'"
                                x-bind:class="selectedType === '{{ $value }}'
                                    ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#04120c]'
                                    : 'border-emerald-950/[0.09] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/35 hover:bg-emerald-50/60 hover:text-emerald-800 dark:border-white/[0.09] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/10 dark:hover:text-emerald-300'"
                                class="inline-flex h-8 items-center gap-1.5 rounded-full border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                                <flux:icon :name="$iconName" class="size-3.5 shrink-0" aria-hidden="true" />
                                <span>{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-5 flex flex-col-reverse gap-3 border-t border-emerald-950/[0.07] pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.07]">
                        <p class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                            <kbd class="rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-1.5 py-0.5 font-mono text-[10px] dark:border-white/[0.1] dark:bg-[#08120e]">Entrée</kbd>
                            {{ __('pour envoyer') }} ·
                            <kbd class="rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-1.5 py-0.5 font-mono text-[10px] dark:border-white/[0.1] dark:bg-[#08120e]">Maj + Entrée</kbd>
                            {{ __('nouvelle ligne') }}
                        </p>
                        <button type="submit"
                            x-bind:disabled="pending || questionLength < 3"
                            class="group inline-flex h-10 w-full shrink-0 flex-row flex-nowrap items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-emerald-600 via-emerald-600 to-teal-600 px-5 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:from-emerald-700 hover:to-teal-700 hover:shadow-sm disabled:cursor-not-allowed disabled:opacity-55 sm:w-auto dark:from-emerald-500 dark:to-teal-500 dark:text-[#04120c] dark:hover:from-emerald-400 dark:hover:to-teal-400">
                            <span x-show="!pending" class="inline-flex flex-row flex-nowrap items-center gap-2 whitespace-nowrap">
                                <span x-text="buttonLabel">{{ __('Rechercher une réponse') }}</span>
                                <flux:icon.arrow-right class="size-4 shrink-0 transition-transform duration-150 group-hover:translate-x-0.5" aria-hidden="true" />
                            </span>
                            <span x-show="pending" x-cloak class="inline-flex flex-row flex-nowrap items-center gap-2 whitespace-nowrap">
                                <span class="assistant-dot-grid shrink-0" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
                                <span>{{ __('Analyse…') }}</span>
                            </span>
                        </button>
                    </div>

                    {{-- Exemples rapides --}}
                    <div class="mt-5 border-t border-emerald-950/[0.07] pt-4 dark:border-white/[0.07]">
                        <p class="mb-2.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Suggestions rapides') }}</p>
                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach ([
                                ['Quelle formation pour apprendre Laravel ?', 'academic-cap'],
                                ['Quels projets utilisent Livewire ?', 'rectangle-stack'],
                                ['Quelles compétences sont liées à la sécurité ?', 'shield-check'],
                            ] as [$suggestion, $suggestionIcon])
                                <button type="button"
                                    x-on:click="questionLength = {{ mb_strlen($suggestion) }}; $wire.set('question', @js($suggestion), false); document.getElementById('assistant-question')?.focus()"
                                    class="group flex items-start gap-2.5 rounded-xl border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 text-left text-xs font-medium leading-5 text-[#173d31] transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/70 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/[0.08]">
                                    <flux:icon :name="$suggestionIcon" class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                    <span>{{ $suggestion }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 border-t border-emerald-950/[0.07] pt-4 text-xs leading-5 text-[#5c7d71] sm:grid-cols-2 dark:border-white/[0.07] dark:text-[#8ea99e]">
                        <p class="flex items-start gap-2.5">
                            <flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                            <span>{{ __('La question et de courts extraits publics peuvent être transmis au fournisseur d’IA configuré. Évite d’inclure des données personnelles.') }} <a href="{{ route('privacy') }}" class="font-semibold text-[#0b1f1a] underline underline-offset-2 dark:text-white">{{ __('Voir la politique de confidentialité') }}</a>.</span>
                        </p>
                        <p class="flex items-start gap-2.5">
                            <flux:icon.clock class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                            <span>{{ __('5 questions par minute,') }} <strong class="font-mono text-[#0b1f1a] dark:text-white">{{ $remainingQuestions }}</strong> {{ __('restantes. Aucun historique permanent n’est conservé.') }}</span>
                        </p>
                    </div>
                </div>
            </form>

            <x-assistant.processing-status active="pending" />

            @if ($answeredQuestion !== '')
                @php
                    $isUnavailableNotice = \App\Support\AssistantMarkdown::isUnavailableNotice($answer);
                @endphp
                <article wire:loading.remove wire:target="ask"
                    x-data="{
                        copied: false,
                        feedbackDown: false,
                        selectionToolbar: { visible: false, text: '', top: 0, left: 0 },
                        async copyAnswer() {
                            const text = this.$refs.answer ? this.$refs.answer.innerText : '';
                            if (!text) return;
                            await navigator.clipboard.writeText(text);
                            this.copied = true;
                            setTimeout(() => this.copied = false, 2000);
                        },
                        handleSelection() {
                            const sel = window.getSelection();
                            const text = sel ? sel.toString().trim() : '';
                            if (!text || text.length < 4 || !this.$refs.answer?.contains(sel.anchorNode)) {
                                this.selectionToolbar.visible = false;
                                return;
                            }
                            const rect = sel.getRangeAt(0).getBoundingClientRect();
                            const hostRect = this.$root.getBoundingClientRect();
                            this.selectionToolbar = {
                                visible: true,
                                text: text.slice(0, 320),
                                top: Math.max(12, rect.bottom - hostRect.top + 8),
                                left: Math.min(Math.max(12, rect.left - hostRect.left), Math.max(12, hostRect.width - 250)),
                            };
                        },
                        quoteSelection() {
                            const snippet = this.selectionToolbar.text;
                            this.selectionToolbar.visible = false;
                            window.getSelection()?.removeAllRanges();
                            const val = `> « ${snippet} »\n\n`;
                            $wire.set('question', val);
                            const el = document.getElementById('assistant-question');
                            if (el) { el.focus(); el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
                        },
                        followUpSelection() {
                            const snippet = this.selectionToolbar.text;
                            this.selectionToolbar.visible = false;
                            window.getSelection()?.removeAllRanges();
                            const val = `Explique plus en détail : « ${snippet} »`;
                            $wire.set('question', val);
                            const el = document.getElementById('assistant-question');
                            if (el) { el.focus(); el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
                        }
                    }"
                    x-on:dblclick="handleSelection()"
                    class="relative min-w-0 overflow-hidden rounded-xl border border-emerald-950/[0.09] bg-white shadow-xs dark:border-white/[0.09] dark:bg-[#0c1815]" aria-live="polite">
                    {{-- Popover flottant uniquement au double-clic sur le texte (Citer / Question annexe) --}}
                    <div x-ref="selectionPopover"
                        x-show="selectionToolbar.visible" x-cloak
                        x-transition.opacity.duration.120ms
                        x-on:mousedown.window="if (selectionToolbar.visible && !$refs.selectionPopover?.contains($event.target)) { selectionToolbar.visible = false; }"
                        x-on:keydown.escape.window="selectionToolbar.visible = false"
                        x-bind:style="{ top: selectionToolbar.top + 'px', left: selectionToolbar.left + 'px' }"
                        class="absolute z-30 flex items-center gap-1 rounded-xl border border-emerald-950/[0.14] bg-[#0b1713] p-1 text-white shadow-xl dark:border-white/[0.18] dark:bg-[#10221c]">
                        <button type="button" x-on:click="quoteSelection()" class="inline-flex h-7 items-center rounded-lg px-2.5 text-xs font-medium text-emerald-100 transition-colors hover:bg-white/[0.1]">{{ __('Citer') }}</button>
                        <span class="h-4 w-px bg-white/15" aria-hidden="true"></span>
                        <button type="button" x-on:click="followUpSelection()" class="inline-flex h-7 items-center rounded-lg px-2.5 text-xs font-medium text-white transition-colors hover:bg-emerald-500/25">{{ __('Question annexe') }}</button>
                    </div>
                    {{-- Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.07] bg-[#f8fbf9]/70 px-5 py-3.5 sm:px-7 dark:border-white/[0.07] dark:bg-[#08120e]/70">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-xs dark:from-emerald-500 dark:to-teal-500 dark:text-[#04120c]" aria-hidden="true">
                                <flux:icon.sparkles class="size-4.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Assistant GauDev') }}</p>
                                <h2 class="text-sm font-bold text-[#0b1f1a] sm:text-base dark:text-white">{{ __('Réponse structurée') }}</h2>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/20 bg-emerald-500/[0.07] px-3 py-1 font-mono text-[11px] font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                                <flux:icon.book-open class="size-3.5 opacity-80" aria-hidden="true" />
                                {{ count($sources) }} {{ count($sources) === 1 ? 'source' : 'sources' }}
                            </span>
                        </div>
                    </div>

                    <div class="px-5 py-5 sm:px-7 sm:py-6">
                        {{-- Question posée --}}
                        <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-950/[0.07] bg-[#f4faf8] px-4 py-3 text-sm text-[#173d31] dark:border-white/[0.07] dark:bg-[#08120e] dark:text-[#cfe3db]">
                            <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-emerald-600/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300" aria-hidden="true">
                                <flux:icon.chat-bubble-left class="size-3.5" />
                            </span>
                            <p class="min-w-0 flex-1 break-words font-medium leading-6">{{ $answeredQuestion }}</p>
                        </div>

                        @if (! $isUnavailableNotice)
                            <x-assistant.response-details :source-count="count($sources)" />
                        @endif

                        {{-- Corps Markdown ou alerte indisponible --}}
                        @if ($isUnavailableNotice)
                            <div x-ref="answer" class="rounded-xl border border-amber-500/25 bg-amber-50/75 p-4 sm:p-5 dark:border-amber-400/25 dark:bg-amber-950/25">
                                <div class="flex items-start gap-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-amber-500/15 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300" aria-hidden="true">
                                        <flux:icon.exclamation-triangle class="size-4.5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-amber-950 dark:text-amber-100">{{ __('Synthèse IA momentanément indisponible') }}</p>
                                        <x-assistant.response-body :content="$answer" :sources="$sources" :link-citations="true" compact class="mt-1.5 text-amber-950/90 dark:text-amber-100/90" />
                                        <button type="button" x-on:click="submitQuestion()" x-bind:disabled="pending" class="mt-3 inline-flex h-8 items-center gap-1.5 rounded-lg bg-amber-500 px-3 text-xs font-semibold text-amber-950 transition hover:bg-amber-400">
                                            <flux:icon.arrow-path class="size-3.5" aria-hidden="true" />
                                            {{ __('Réessayer maintenant') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div x-ref="answer">
                                <x-assistant.response-body :content="$answer" :sources="$sources" :link-citations="true" />
                            </div>
                        @endif

                        {{-- Actions --}}
                        <div class="mt-6 flex flex-wrap items-center justify-between gap-2.5 border-t border-emerald-950/[0.07] pt-4 dark:border-white/[0.07]">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" x-on:click="copyAnswer()" class="inline-flex h-8.5 items-center gap-1.5 rounded-lg border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/60 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-300">
                                    <span x-show="!copied"><flux:icon.clipboard-document class="size-3.5" aria-hidden="true" /></span>
                                    <span x-cloak x-show="copied"><flux:icon.check class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" /></span>
                                    <span x-text="copied ? '{{ __('Copié') }}' : '{{ __('Copier') }}'">{{ __('Copier') }}</span>
                                </button>
                                <button type="button" x-on:click="submitQuestion()" x-bind:disabled="pending" class="inline-flex h-8.5 items-center gap-1.5 rounded-lg border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/60 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-300">
                                    <flux:icon.arrow-path class="size-3.5" aria-hidden="true" />
                                    {{ __('Reformuler') }}
                                </button>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" wire:click="$toggle('useful'); feedbackDown = false" @class([
                                    'inline-flex h-8.5 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition-colors',
                                    'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' => $useful,
                                    'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/35 hover:bg-emerald-50/60 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-300' => ! $useful,
                                ]) aria-pressed="{{ $useful ? 'true' : 'false' }}">
                                    <flux:icon.hand-thumb-up class="size-3.5" aria-hidden="true" />
                                    {{ $useful ? __('Merci pour votre retour') : __('Utile ?') }}
                                </button>
                                <button type="button" x-on:click="feedbackDown = !feedbackDown"
                                    x-bind:class="feedbackDown ? 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:border-rose-400/35 dark:text-rose-300' : 'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#345448] hover:border-rose-500/35 hover:bg-rose-500/[0.06] hover:text-rose-700 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:border-rose-400/35 dark:hover:bg-rose-500/10 dark:hover:text-rose-300'"
                                    aria-label="{{ __('Réponse à améliorer') }}"
                                    class="grid size-8.5 place-items-center rounded-lg border transition-colors">
                                    <flux:icon.hand-thumb-down class="size-3.5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>
                </article>

                @if ($sources !== [])
                    <section class="rounded-sm border border-emerald-950/[0.09] bg-white p-5 sm:p-6 dark:border-white/[0.09] dark:bg-[#0c1815]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">{{ __('Parcours recommandé') }}</p>
                        <h2 class="mt-1 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('De la découverte à la pratique') }}</h2>
                        <ol class="mt-4 divide-y divide-emerald-950/[0.07] dark:divide-white/[0.07]">
                            @foreach ($sources as $index => $source)
                                <li wire:key="assistant-path-{{ $index }}" class="flex items-center gap-3.5 py-3.5">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/[0.08] font-mono text-xs font-bold tabular-nums text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">{{ $index + 1 }}</span>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="truncate text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $source['title'] }}</h3>
                                        <p class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $source['type'] }}</p>
                                    </div>
                                    <a href="{{ $source['url'] }}" wire:navigate class="inline-flex h-8 shrink-0 items-center gap-1 rounded-xs border border-emerald-950/[0.09] bg-[#f8fbf9] px-2.5 text-xs font-semibold text-emerald-800 transition-colors hover:border-emerald-600/35 dark:border-white/[0.09] dark:bg-[#08120e] dark:text-emerald-300">
                                        <span>{{ __('Voir') }}</span>
                                        <flux:icon.arrow-right class="size-3" aria-hidden="true" />
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            @endif
        </div>

        {{-- Sidebar Sources --}}
        <aside class="h-fit min-w-0 overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-white lg:sticky lg:top-24 dark:border-white/[0.09] dark:bg-[#0c1815]">
            <div class="flex items-start justify-between gap-3 border-b border-emerald-950/[0.07] bg-[#f8fbf9] px-5 py-4 dark:border-white/[0.07] dark:bg-[#08120e]">
                <div>
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Références') }}</p>
                    <h2 class="mt-0.5 text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Sources GauDev') }}</h2>
                    <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Les contenus utilisés pour cette réponse.') }}</p>
                </div>
                @if ($sources !== [])
                    <span class="shrink-0 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2 py-0.5 font-mono text-xs font-bold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ count($sources) }}</span>
                @endif
            </div>

            <div class="p-4 sm:p-5">
                @if ($sources === [])
                    <div class="rounded-xs border border-dashed border-emerald-950/[0.15] bg-[#f8fbf9] p-4 text-xs leading-6 text-[#4f6d63] dark:border-white/[0.15] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                        <flux:icon.book-open class="mb-2 size-5 text-emerald-700/70 dark:text-emerald-400/70" aria-hidden="true" />
                        <p>{{ $answeredQuestion === '' ? 'Les liens vers les contenus utilisés apparaîtront ici après votre question.' : 'Aucune source de cette catégorie ne correspond. Essayez une autre catégorie ou élargissez la recherche.' }}</p>
                        <a href="{{ route('search') }}" wire:navigate class="mt-3 inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            <span>{{ __('Ouvrir la recherche complète') }}</span>
                            <flux:icon.arrow-right class="size-3" aria-hidden="true" />
                        </a>
                    </div>
                @else
                    <ol class="space-y-2.5">
                        @foreach ($sources as $index => $source)
                            @php
                                $sourceStyles = match ($source['type']) {
                                    'Formation' => ['label' => 'text-rose-700 dark:text-rose-400', 'border' => 'border-rose-600/20 bg-rose-500/[0.06]'],
                                    'Article' => ['label' => 'text-sky-700 dark:text-sky-400', 'border' => 'border-sky-600/20 bg-sky-500/[0.06]'],
                                    'Service' => ['label' => 'text-amber-700 dark:text-amber-400', 'border' => 'border-amber-600/20 bg-amber-500/[0.06]'],
                                    'Compétence' => ['label' => 'text-violet-700 dark:text-violet-400', 'border' => 'border-violet-600/20 bg-violet-500/[0.06]'],
                                    default => ['label' => 'text-emerald-700 dark:text-emerald-400', 'border' => 'border-emerald-600/20 bg-emerald-500/[0.06]'],
                                };
                            @endphp
                            <li id="assistant-source-{{ $index + 1 }}" wire:key="assistant-source-{{ $index }}" class="scroll-mt-24 rounded-lg border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                                <div class="flex items-center gap-2">
                                    <span class="grid size-6 shrink-0 place-items-center rounded-xs border font-mono text-[11px] font-bold tabular-nums {{ $sourceStyles['border'] }} {{ $sourceStyles['label'] }}">{{ $index + 1 }}</span>
                                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] {{ $sourceStyles['label'] }}">{{ $source['type'] }}</p>
                                </div>
                                <a href="{{ $source['url'] }}" wire:navigate class="mt-2 block text-sm font-bold leading-snug text-[#0b1f1a] hover:text-emerald-700 dark:text-white dark:hover:text-emerald-300">{{ $source['title'] }}</a>
                                @if ($source['excerpt'] !== '')
                                    <p class="mt-1.5 line-clamp-2 text-xs leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ $source['excerpt'] }}</p>
                                @endif
                                <a href="{{ $source['url'] }}" wire:navigate class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold hover:underline {{ $sourceStyles['label'] }}">
                                    <span>{{ __('Ouvrir la source') }}</span>
                                    <flux:icon.arrow-up-right class="size-3.5" aria-hidden="true" />
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
                <div class="mt-4 space-y-2 border-t border-emerald-950/[0.07] pt-4 dark:border-white/[0.07]">
                    <a href="{{ route('search') }}" wire:navigate class="flex items-center justify-between gap-2 text-xs font-semibold text-emerald-700 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-300">
                        <span>{{ __('Ouvrir la recherche complète') }}</span>
                        <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                    </a>
                    <a href="{{ route('gallery') }}" wire:navigate class="flex items-center justify-between gap-2 text-xs font-medium text-[#4f6d63] hover:text-emerald-800 dark:text-[#9cb2a9] dark:hover:text-emerald-300">
                        <span>{{ __('Explorer la galerie GauDev') }}</span>
                        <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                    </a>
                </div>
            </div>
        </aside>
    </section>

    {{-- ==================== FEUILLE DE ROUTE CARRIÈRE (COCKPIT) ==================== --}}
    @php
        $roadmap = $this->careerRoadmap;
        $readinessScore = max(0, min(100, (int) ($roadmap['readiness_score'] ?? 0)));
        $ringCircumference = 238.76; // 2 * pi * 38
        $ringOffset = round($ringCircumference * (1 - ($readinessScore / 100)), 2);
        $readinessTier = match (true) {
            $readinessScore >= 80 => __('Prêt pour mission'),
            $readinessScore >= 50 => __('En progression'),
            $readinessScore >= 20 => __('Bases en cours'),
            default => __('Lancement'),
        };
        $stackTokens = collect(preg_split('/\s*[·,|]\s*/u', (string) ($roadmap['practical_project']['stack'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $t): string => trim($t))
            ->filter()
            ->values();
    @endphp
    <section class="mx-auto w-full max-w-7xl px-4 pb-16 sm:px-6 lg:px-8" aria-labelledby="career-roadmap-title">
        <div class="relative overflow-hidden rounded-3xl border border-emerald-950/[0.09] bg-white shadow-sm shadow-emerald-950/[0.04] dark:border-white/[0.09] dark:bg-[#091310]">
            {{-- Subtle ambient architectural backdrop --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -right-24 -top-24 size-80 rounded-full bg-emerald-400/[0.09] blur-3xl dark:bg-emerald-500/[0.08]"></div>
                <div class="absolute -left-24 bottom-0 size-72 rounded-full bg-cyan-400/[0.06] blur-3xl dark:bg-teal-500/[0.06]"></div>
                <div class="absolute inset-0 opacity-35 [background-image:linear-gradient(to_right,rgba(16,185,129,0.05)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.05)_1px,transparent_1px)] [background-size:36px_36px] [mask-image:linear-gradient(to_bottom,black,transparent_60%)] dark:opacity-20"></div>
            </div>

            {{-- Header with Radial Readiness Gauge --}}
            <div class="relative flex flex-col gap-5 border-b border-emerald-950/[0.07] px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:gap-6 sm:px-8 sm:py-7 dark:border-white/[0.08]">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-500/[0.07] px-3 py-1 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.sparkles class="size-3" aria-hidden="true" />
                        {{ __('Assistant carrière & parcours contextuel') }}
                    </span>
                    <h2 id="career-roadmap-title" class="mt-3 text-balance bg-gradient-to-r from-[#0b1f1a] via-emerald-700 to-teal-600 bg-clip-text text-2xl font-bold tracking-tight text-transparent sm:text-3xl dark:from-white dark:via-emerald-300 dark:to-cyan-300">
                        {{ __('Votre feuille de route personnalisée') }}
                    </h2>
                    <p class="mt-1.5 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                        {{ __('Générée selon vos compétences, votre objectif professionnel, vos résultats aux évaluations et vos projets.') }}
                    </p>
                </div>

                {{-- Radial Readiness Ring --}}
                <div class="flex shrink-0 items-center gap-4 self-start rounded-2xl border border-emerald-950/[0.08] bg-[#f8fbf9]/90 p-3.5 pr-5 backdrop-blur-sm sm:self-center dark:border-white/[0.09] dark:bg-white/[0.03]">
                    <div class="relative size-[5.25rem]" role="img" aria-label="{{ __('Score de préparation : :score%', ['score' => $readinessScore]) }}">
                        <svg class="size-full -rotate-90" viewBox="0 0 92 92" aria-hidden="true">
                            <defs>
                                <linearGradient id="roadmap-readiness-grad" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0%" stop-color="#10b981" />
                                    <stop offset="55%" stop-color="#14b8a6" />
                                    <stop offset="100%" stop-color="#06b6d4" />
                                </linearGradient>
                            </defs>
                            <circle cx="46" cy="46" r="38" fill="none" stroke="currentColor" class="text-emerald-950/[0.08] dark:text-white/[0.1]" stroke-width="7" />
                            <circle cx="46" cy="46" r="38" fill="none" stroke="url(#roadmap-readiness-grad)" stroke-width="7" stroke-linecap="round"
                                stroke-dasharray="{{ $ringCircumference }}" stroke-dashoffset="{{ $ringOffset }}"
                                class="transition-all duration-700 ease-[cubic-bezier(0.22,1,0.36,1)]" />
                        </svg>
                        <div class="absolute inset-0 grid place-items-center">
                            <span class="font-mono text-lg font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $readinessScore }}%</span>
                        </div>
                    </div>
                    <div>
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Préparation') }}</p>
                        <p class="mt-0.5 text-sm font-bold text-[#0b1f1a] dark:text-white">{{ $readinessTier }}</p>
                        <p class="mt-0.5 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ count($roadmap['recommended_formations']) }} {{ __('formations ciblées') }}</p>
                    </div>
                </div>
            </div>

            <div class="relative p-4 sm:p-8">
                {{-- Profile Calibrator Bar --}}
                <form wire:submit="updateCareerProfile" class="grid grid-cols-1 gap-3.5 rounded-2xl border border-emerald-950/[0.08] bg-[#f6faf8]/80 p-3.5 sm:p-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end dark:border-white/[0.08] dark:bg-white/[0.025]">
                    <x-listbox-select
                        wire:model="careerGoal"
                        :label="__('Objectif de carrière')"
                        :options="[
                            'full_stack' => __('Développeur Full-Stack'),
                            'backend' => __('Architecte Backend & API'),
                            'frontend' => __('Spécialiste Frontend UI'),
                            'freelance' => __('Freelance & Produit'),
                            'devops' => __('Tests, CI/CD & DevOps'),
                        ]"
                    />
                    <flux:field>
                        <flux:label>{{ __('Domaine ou priorité (optionnel)') }}</flux:label>
                        <flux:input wire:model="careerFocus" placeholder="{{ __('Ex: Fintech RDC, SaaS B2B...') }}" />
                    </flux:field>
                    <button type="submit" wire:loading.attr="disabled" wire:target="updateCareerProfile"
                        class="inline-flex h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-75 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                        <span wire:loading.class="hidden" wire:target="updateCareerProfile" class="inline-flex items-center gap-2 whitespace-nowrap">
                            <flux:icon.arrow-path class="size-4 shrink-0" aria-hidden="true" />
                            <span>{{ __('Actualiser mon parcours') }}</span>
                        </span>
                        <span wire:loading.class="inline-flex" wire:loading.class.remove="hidden" wire:target="updateCareerProfile" class="hidden items-center gap-2 whitespace-nowrap">
                            <span class="assistant-dot-grid" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
                            <span>{{ __('Actualisation…') }}</span>
                        </span>
                    </button>
                </form>

                {{-- 3-Column Bento Trajectory Cockpit --}}
                <div class="mt-6 grid gap-5 lg:grid-cols-12">
                    {{-- Column 1: Diagnostic & Évolution --}}
                    <article class="flex flex-col rounded-2xl border border-emerald-950/[0.08] bg-[#f8fbf9]/75 p-5 sm:p-6 lg:col-span-4 dark:border-white/[0.08] dark:bg-white/[0.02]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Diagnostic & Évolution') }}</span>
                            <span class="grid size-8 place-items-center rounded-xl bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true">
                                <flux:icon.chart-bar class="size-4" />
                            </span>
                        </div>
                        <h3 class="mt-3 text-base font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ $roadmap['goal_label'] }}</h3>

                        <div class="mt-4 space-y-4">
                            <div>
                                <p class="mb-2 font-mono text-[9.5px] font-semibold uppercase tracking-[0.14em] text-emerald-700/80 dark:text-emerald-300/80">{{ __('Acquis & atouts') }}</p>
                                <ul class="space-y-2 text-xs leading-5 text-[#2c4e41] dark:text-[#cfe3db]">
                                    @foreach ($roadmap['strengths'] as $strength)
                                        <li class="flex items-start gap-2.5 rounded-xl border border-emerald-600/15 bg-white px-3 py-2 dark:border-emerald-400/15 dark:bg-emerald-400/[0.05]">
                                            <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                            <span>{{ $strength }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div>
                                <p class="mb-2 font-mono text-[9.5px] font-semibold uppercase tracking-[0.14em] text-amber-700/90 dark:text-amber-300/90">{{ __('Prochains leviers') }}</p>
                                <ul class="space-y-2 text-xs leading-5 text-[#4f6d63] dark:text-[#b2c7be]">
                                    @foreach ($roadmap['focus_areas'] as $focusArea)
                                        <li class="flex items-start gap-2.5 px-1">
                                            <flux:icon.arrow-right-circle class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" aria-hidden="true" />
                                            <span>{{ $focusArea }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </article>

                    {{-- Column 2: Blueprint du projet pratique (Timeline verticale) --}}
                    <article class="flex flex-col rounded-2xl border border-emerald-600/20 bg-gradient-to-b from-emerald-50/55 via-white to-white p-5 sm:p-6 lg:col-span-4 dark:border-emerald-400/20 dark:from-emerald-950/30 dark:via-[#0b1713] dark:to-[#0b1713]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Plan de projet pratique généré') }}</span>
                            <span class="grid size-8 place-items-center rounded-xl bg-teal-500/12 text-teal-700 dark:bg-teal-400/15 dark:text-teal-300" aria-hidden="true">
                                <flux:icon.cpu-chip class="size-4" />
                            </span>
                        </div>
                        <h3 class="mt-3 text-base font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ $roadmap['practical_project']['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $roadmap['practical_project']['objective'] }}</p>

                        @if ($stackTokens->isNotEmpty())
                            <div class="mt-3.5 flex flex-wrap gap-1.5">
                                @foreach ($stackTokens as $token)
                                    <span class="rounded-full border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-0.5 font-mono text-[10.5px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">{{ $token }}</span>
                                @endforeach
                            </div>
                        @endif

                        {{-- Connected Vertical Timeline --}}
                        <ol class="relative mt-5 space-y-3.5 pl-6 before:absolute before:bottom-2 before:left-[0.55rem] before:top-2 before:w-px before:bg-gradient-to-b before:from-emerald-500/60 before:via-teal-500/35 before:to-transparent">
                            @foreach ($roadmap['practical_project']['milestones'] as $mIdx => $milestone)
                                <li class="relative text-xs leading-5 text-[#2d4c40] dark:text-[#cfe3db]">
                                    <span class="absolute -left-6 top-0.5 grid size-[1.15rem] place-items-center rounded-full border border-emerald-600/35 bg-white font-mono text-[9px] font-bold text-emerald-700 dark:border-emerald-400/35 dark:bg-[#0b1713] dark:text-emerald-300">{{ $mIdx + 1 }}</span>
                                    <span>{{ $milestone }}</span>
                                </li>
                            @endforeach
                        </ol>

                        <button type="button"
                            x-on:click="
                                const prompt = @js('Aide-moi à planifier le projet : '.$roadmap['practical_project']['title'].' ('.$roadmap['practical_project']['stack'].')');
                                $wire.set('question', prompt);
                                const el = document.getElementById('assistant-question');
                                if (el) { el.focus(); el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
                            "
                            class="mt-5 inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-600/25 bg-white px-3 text-xs font-semibold text-emerald-800 transition hover:border-emerald-600/45 hover:bg-emerald-50/70 dark:border-emerald-400/25 dark:bg-white/[0.04] dark:text-emerald-200 dark:hover:bg-emerald-400/12">
                            <flux:icon.sparkles class="size-3.5" aria-hidden="true" />
                            <span>{{ __('Planifier ce projet avec l’IA') }}</span>
                        </button>
                    </article>

                    {{-- Column 3: Formations recommandées & Prochaine action --}}
                    <article class="flex flex-col justify-between gap-5 rounded-2xl border border-emerald-950/[0.08] bg-[#f8fbf9]/75 p-5 sm:p-6 lg:col-span-4 dark:border-white/[0.08] dark:bg-white/[0.02]">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Formations recommandées') }}</span>
                                <span class="grid size-8 place-items-center rounded-xl bg-sky-500/10 text-sky-700 dark:bg-sky-400/15 dark:text-sky-300" aria-hidden="true">
                                    <flux:icon.academic-cap class="size-4" />
                                </span>
                            </div>

                            <ol class="mt-4 space-y-2.5">
                                @forelse ($roadmap['recommended_formations'] as $fIdx => $recFormation)
                                    <li>
                                        <a href="{{ $recFormation['url'] }}" wire:navigate
                                            class="group flex items-center gap-3 rounded-xl border border-emerald-950/[0.08] bg-white p-3 text-xs transition-all hover:-translate-y-0.5 hover:border-emerald-600/35 hover:shadow-xs dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/35 dark:hover:bg-white/[0.05]">
                                            <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-emerald-500/10 font-mono text-[11px] font-bold tabular-nums text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300">{{ $fIdx + 1 }}</span>
                                            <span class="min-w-0 flex-1 truncate font-semibold text-[#0b1f1a] group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-200">{{ $recFormation['title'] }}</span>
                                            <flux:icon.arrow-right class="size-3.5 shrink-0 text-[#7c948b] transition-transform group-hover:translate-x-0.5 group-hover:text-emerald-600 dark:group-hover:text-emerald-300" aria-hidden="true" />
                                        </a>
                                    </li>
                                @empty
                                    <li class="rounded-xl border border-dashed border-emerald-950/[0.14] px-3 py-4 text-center text-xs text-[#5c7d71] dark:border-white/[0.14] dark:text-[#8ea99e]">
                                        {{ __('Explorez notre catalogue de formations.') }}
                                    </li>
                                @endforelse
                            </ol>
                        </div>

                        <div class="rounded-2xl border border-emerald-600/20 bg-emerald-700 p-4 text-white shadow-sm dark:border-emerald-400/20 dark:bg-emerald-500 dark:text-[#04120c]">
                            <p class="font-mono text-[9.5px] font-semibold uppercase tracking-[0.14em] opacity-80">{{ __('Prochaine action recommandée') }}</p>
                            <a href="{{ $roadmap['next_action']['url'] }}" wire:navigate
                                class="mt-2 inline-flex w-full items-center justify-between gap-3 text-sm font-semibold leading-5 transition hover:opacity-90">
                                <span class="min-w-0 break-words">{{ $roadmap['next_action']['label'] }}</span>
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-white/15 dark:bg-black/15" aria-hidden="true">
                                    <flux:icon.arrow-right class="size-4" />
                                </span>
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>
</main>
