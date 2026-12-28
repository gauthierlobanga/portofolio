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
        $rateLimitKey = 'portfolio-assistant:'.hash('sha256', request()->ip().'|'.session()->getId());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $this->addError('question', 'Tu as atteint la limite de questions. Réessaie dans une minute.');

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);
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
        $rateLimitKey = 'portfolio-assistant:'.hash('sha256', request()->ip().'|'.session()->getId());

        return [
            'sources' => $this->sourceCards,
            'remainingQuestions' => RateLimiter::remaining($rateLimitKey, 5),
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
        <div class="min-w-0 space-y-6">
            {{-- Composer --}}
            <form wire:submit="ask" x-data="{ questionLength: {{ mb_strlen($question) }} }" class="min-w-0 overflow-hidden rounded-sm border border-emerald-950/[0.1] bg-white dark:border-white/[0.1] dark:bg-[#0c1815]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-950/[0.07] bg-[#f8fbf9] px-5 py-3.5 dark:border-white/[0.07] dark:bg-[#08120e]">
                    <label for="assistant-question" class="inline-flex items-center gap-2 text-sm font-bold text-[#0b1f1a] dark:text-white">
                        <flux:icon.sparkles class="size-4 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                        {{ __('Ta question') }}
                    </label>
                    <span class="rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 font-mono text-[11px] tabular-nums text-[#5c7d71] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#8ea99e]" aria-live="polite"><span x-text="questionLength">{{ mb_strlen($question) }}</span> / 1000</span>
                </div>

                <div class="p-5 sm:p-6">
                    <textarea id="assistant-question" wire:model="question" x-on:input="questionLength = $event.target.value.length" x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.ask() }" rows="4" maxlength="1000" required minlength="3" placeholder="{{ __('Ex. Quel projet montre mon expérience Laravel ?') }}"
                        class="w-full resize-y rounded-xs border border-emerald-950/[0.12] bg-[#f8fbf9] px-4 py-3.5 text-sm leading-7 text-[#0b1f1a] outline-none transition placeholder:text-[#7c948b] focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/15 sm:min-h-36 sm:text-[0.95rem] dark:border-white/[0.12] dark:bg-[#08120e] dark:text-white dark:placeholder:text-[#789288] dark:focus:border-emerald-400"></textarea>
                    @error('question')
                        <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">
                            <flux:icon.exclamation-circle class="size-4 shrink-0" aria-hidden="true" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror

                    {{-- Périmètre de recherche --}}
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
                            <button type="button" wire:click="$set('contentType', '{{ $value }}')" @class([
                                'inline-flex h-8 items-center gap-1.5 rounded-xs border px-2.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500',
                                'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#04120c]' => $contentType === $value,
                                'border-emerald-950/[0.09] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.09] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300' => $contentType !== $value,
                            ])>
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
                        <button type="submit" wire:loading.attr="disabled" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 disabled:cursor-wait disabled:opacity-60 sm:w-auto dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                            <span wire:loading.remove wire:target="ask">{{ __('Rechercher une réponse') }}</span>
                            <span wire:loading wire:target="ask">{{ __('Recherche…') }}</span>
                            <flux:icon.arrow-right class="size-4 shrink-0" aria-hidden="true" />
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
                                <button type="button" wire:click="$set('question', '{{ $suggestion }}')"
                                    class="group flex items-start gap-2.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 text-left text-xs font-medium leading-5 text-[#173d31] transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/70 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:bg-[#10221c]">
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

            @if ($answeredQuestion !== '')
                @php
                    $isUnavailableNotice = str_contains($answer, 'momentanément indisponible')
                        || str_contains($answer, 'pas encore configuré')
                        || str_contains($answer, 'pas pu générer une réponse');
                @endphp
                <article x-data="{ copied: false, async copyAnswer() { await navigator.clipboard.writeText($refs.answer.innerText); this.copied = true; setTimeout(() => this.copied = false, 1800) } }" class="min-w-0 overflow-hidden rounded-sm border border-emerald-950/[0.1] bg-white p-5 sm:p-7 dark:border-white/[0.1] dark:bg-[#0c1815]" aria-live="polite">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.07] pb-4 dark:border-white/[0.07]">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/25 dark:text-emerald-300" aria-hidden="true">
                                <flux:icon.sparkles class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Assistant GauDev') }}</p>
                                <h2 class="text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Réponse') }}</h2>
                            </div>
                        </div>
                        <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 font-mono text-xs font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ count($sources) }} {{ count($sources) === 1 ? 'source' : 'sources' }}</span>
                    </div>
                    <p class="mt-4 break-words rounded-xs border border-emerald-950/[0.07] bg-[#f8fbf9] px-4 py-3 text-sm font-medium text-[#345448] dark:border-white/[0.07] dark:bg-[#08120e] dark:text-[#b8cdc4]">{{ $answeredQuestion }}</p>
                    @if ($isUnavailableNotice)
                        <div x-ref="answer" class="mt-4">
                            <flux:callout variant="warning" icon="sparkles" heading="{{ __('Synthèse IA momentanément indisponible') }}">
                                <flux:callout.text>{{ $answer }}</flux:callout.text>
                            </flux:callout>
                        </div>
                    @else
                        <div x-ref="answer" class="mt-5 whitespace-pre-line break-words text-sm leading-7 text-[#173d31] sm:text-[0.95rem] dark:text-[#d5e7df]">{{ $answer }}</div>
                    @endif
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-2.5 border-t border-emerald-950/[0.07] pt-4 dark:border-white/[0.07]">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" x-on:click="copyAnswer()" class="inline-flex h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                                <flux:icon.clipboard-document class="size-3.5" aria-hidden="true" />
                                <span x-text="copied ? 'Copié' : 'Copier'">{{ __('Copier') }}</span>
                            </button>
                            <button type="button" wire:click="ask" wire:loading.attr="disabled" class="inline-flex h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                                <flux:icon.arrow-path class="size-3.5" aria-hidden="true" />
                                {{ __('Reformuler') }}
                            </button>
                        </div>
                        <button type="button" wire:click="$toggle('useful')" @class([
                            'inline-flex h-9 items-center gap-1.5 rounded-xs border px-3 text-xs font-semibold transition-colors',
                            'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' => $useful,
                            'border-emerald-950/[0.1] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:text-emerald-300' => ! $useful,
                        ]) aria-pressed="{{ $useful ? 'true' : 'false' }}">
                            <flux:icon.hand-thumb-up class="size-3.5" aria-hidden="true" />
                            {{ $useful ? 'Merci pour votre retour' : 'Utile ?' }}
                        </button>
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
                            @php($sourceStyles = match ($source['type']) {
                                'Formation' => ['label' => 'text-rose-700 dark:text-rose-400', 'border' => 'border-rose-600/20 bg-rose-500/[0.06]'],
                                'Article' => ['label' => 'text-sky-700 dark:text-sky-400', 'border' => 'border-sky-600/20 bg-sky-500/[0.06]'],
                                'Service' => ['label' => 'text-amber-700 dark:text-amber-400', 'border' => 'border-amber-600/20 bg-amber-500/[0.06]'],
                                'Compétence' => ['label' => 'text-violet-700 dark:text-violet-400', 'border' => 'border-violet-600/20 bg-violet-500/[0.06]'],
                                default => ['label' => 'text-emerald-700 dark:text-emerald-400', 'border' => 'border-emerald-600/20 bg-emerald-500/[0.06]'],
                            })
                            <li wire:key="assistant-source-{{ $index }}" class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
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
                <a href="{{ route('search') }}" wire:navigate class="mt-4 flex items-center justify-between gap-2 border-t border-emerald-950/[0.07] pt-4 text-xs font-semibold text-emerald-700 hover:text-emerald-900 dark:border-white/[0.07] dark:text-emerald-400 dark:hover:text-emerald-300">
                    <span>{{ __('Ouvrir la recherche complète') }}</span>
                    <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                </a>
            </div>
        </aside>
    </section>

    {{-- ==================== FEUILLE DE ROUTE CARRIÈRE ==================== --}}
    <section class="mx-auto w-full max-w-7xl px-4 pb-12 sm:px-6 lg:px-8" aria-labelledby="career-roadmap-title">
        <div class="overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-white dark:border-white/[0.09] dark:bg-[#0c1815]">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-emerald-950/[0.07] bg-[#f8fbf9] px-5 py-5 sm:px-7 dark:border-white/[0.07] dark:bg-[#08120e]">
                <div class="max-w-2xl">
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">{{ __('Assistant carrière & parcours contextuel') }}</p>
                    <h2 id="career-roadmap-title" class="mt-1.5 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Votre feuille de route personnalisée') }}</h2>
                    <p class="mt-1 text-sm text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Générée selon vos compétences, votre objectif professionnel, vos résultats aux évaluations et vos projets.') }}</p>
                </div>
                <div class="flex items-center gap-3 rounded-xs border border-emerald-600/25 bg-emerald-500/[0.08] px-4 py-2.5">
                    <div>
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">{{ __('Préparation') }}</p>
                        <p class="font-mono text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $this->careerRoadmap['readiness_score'] }}%</p>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-7">
                <form wire:submit="updateCareerProfile" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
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
                    <flux:button type="submit" variant="primary" class="rounded-xs">{{ __('Actualiser mon parcours') }}</flux:button>
                </form>

                <div class="mt-6 grid gap-4 lg:grid-cols-3">
                    <div class="flex flex-col rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Diagnostic & Évolution') }}</p>
                        <p class="mt-2 text-sm font-bold text-[#0b1f1a] dark:text-white">{{ $this->careerRoadmap['goal_label'] }}</p>
                        <ul class="mt-3 space-y-2 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                            @foreach ($this->careerRoadmap['strengths'] as $strength)
                                <li class="flex items-start gap-2"><flux:icon.check-circle class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" /><span>{{ $strength }}</span></li>
                            @endforeach
                            @foreach ($this->careerRoadmap['focus_areas'] as $focusArea)
                                <li class="flex items-start gap-2"><flux:icon.arrow-right-circle class="mt-0.5 size-3.5 shrink-0 text-amber-600 dark:text-amber-400" aria-hidden="true" /><span>{{ $focusArea }}</span></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="flex flex-col rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Plan de projet pratique généré') }}</p>
                        <h3 class="mt-2 text-sm font-bold text-[#0b1f1a] dark:text-white">{{ $this->careerRoadmap['practical_project']['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-5 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $this->careerRoadmap['practical_project']['objective'] }}</p>
                        <p class="mt-3 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 font-mono text-[11px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ $this->careerRoadmap['practical_project']['stack'] }}</p>
                        <ul class="mt-3 space-y-1.5 text-xs text-[#345448] dark:text-[#b8cdc4]">
                            @foreach ($this->careerRoadmap['practical_project']['milestones'] as $milestone)
                                <li class="flex items-start gap-2"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span><span>{{ $milestone }}</span></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="flex flex-col justify-between gap-4 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e]">
                        <div>
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Formations recommandées') }}</p>
                            <ul class="mt-3 space-y-2">
                                @forelse ($this->careerRoadmap['recommended_formations'] as $recFormation)
                                    <li>
                                        <a href="{{ $recFormation['url'] }}" wire:navigate class="flex items-center justify-between gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-2 text-xs font-semibold text-[#0b1f1a] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-white dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                            <span class="truncate">{{ $recFormation['title'] }}</span>
                                            <flux:icon.arrow-right class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                        </a>
                                    </li>
                                @empty
                                    <li class="text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Explorez notre catalogue de formations.') }}</li>
                                @endforelse
                            </ul>
                        </div>
                        <flux:button :href="$this->careerRoadmap['next_action']['url']" wire:navigate variant="primary" size="sm" class="h-auto! min-h-8 w-full rounded-xs px-3 py-2 text-center leading-5 whitespace-normal!">
                            <span class="min-w-0 whitespace-normal break-words">{{ $this->careerRoadmap['next_action']['label'] }}</span>
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
