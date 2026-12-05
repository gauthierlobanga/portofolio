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
        $sources = $findContent->execute($this->answeredQuestion);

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

<main class="min-h-screen overflow-x-hidden bg-[#f4f9f6] text-[#0b1713] dark:bg-[#040907] dark:text-[#edf5f0]">
    <section class="relative isolate overflow-hidden border-b border-[#dce9e2] px-4 py-14 dark:border-emerald-950 sm:px-6 sm:py-20 lg:py-24">
        <div class="pointer-events-none absolute inset-0 -z-10 opacity-70 dark:opacity-40" aria-hidden="true" style="background-image: linear-gradient(rgba(16, 120, 83, .055) 1px, transparent 1px), linear-gradient(90deg, rgba(16, 120, 83, .055) 1px, transparent 1px); background-size: 58px 58px;"></div>
        <div class="mx-auto max-w-7xl text-center">
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700 dark:text-emerald-400">{{ __('Assistant GauDev') }}</p>
            <h1 class="mt-5 break-words text-3xl font-bold leading-tight tracking-tight sm:text-5xl lg:text-7xl">{{ __('Trouve le bon parcours') }}<span class="ml-2 inline-block h-[0.8em] w-2.5 translate-y-1 rounded-sm bg-emerald-500" aria-hidden="true"></span></h1>
            <p class="mx-auto mt-6 max-w-3xl text-base leading-7 text-[#586d62] dark:text-[#9aafa4] sm:text-xl sm:leading-8">{{ __('Pose une question sur les formations, projets, articles, services ou compétences. Les réponses s’appuient sur les contenus publics de GauDev et renvoient vers leurs sources.') }}</p>
        </div>
    </section>

    <section class="mx-auto grid w-full max-w-[90rem] grid-cols-1 gap-6 px-4 py-8 sm:px-6 sm:py-12 lg:grid-cols-[minmax(0,1.8fr)_minmax(18rem,0.9fr)] lg:gap-8 lg:px-8">
        <div class="min-w-0 space-y-6">
            <form wire:submit="ask" x-data="{ questionLength: {{ mb_strlen($question) }} }" class="min-w-0 overflow-hidden rounded-3xl border border-emerald-700/40 bg-white p-4 shadow-sm shadow-emerald-950/5 dark:border-emerald-800 dark:bg-[#0b1711] sm:p-7 lg:p-8">
                <div class="flex items-center justify-between gap-3">
                    <label for="assistant-question" class="text-lg font-semibold">{{ __('Ta question') }}</label>
                    <span class="font-mono text-sm text-[#64796e] dark:text-[#8ca296]" aria-live="polite"><span x-text="questionLength">{{ mb_strlen($question) }}</span> / 1000</span>
                </div>
                <textarea id="assistant-question" wire:model="question" x-on:input="questionLength = $event.target.value.length" x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.ask() }" rows="4" maxlength="1000" required minlength="3" placeholder="{{ __('Ex. Quel projet montre mon expérience Laravel ?') }}" class="mt-4 w-full resize-y rounded-2xl border border-[#cfdfd6] bg-[#edf5f0] px-4 py-4 text-base leading-7 text-[#14251d] outline-none transition placeholder:text-[#70847a] focus:border-emerald-600 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#183027] dark:bg-[#07110c] dark:text-white dark:placeholder:text-[#748a7e] sm:min-h-40 sm:px-5 sm:py-5"></textarea>
                @error('question')
                    <p class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror

                <div class="mt-5 flex flex-wrap items-center gap-2 sm:gap-2.5" role="group" aria-label="{{ __('Choisir les sources à rechercher') }}">
                    <span class="w-full text-sm font-medium text-[#5b7065] dark:text-[#9aafa4] sm:w-auto">{{ __('Rechercher dans') }}</span>
                    @foreach ([['all', 'Tout'], ['formations', 'Formations'], ['projets', 'Projets'], ['articles', 'Articles'], ['services', 'Services'], ['competences', 'Compétences']] as [$value, $label])
                        <button type="button" wire:click="$set('contentType', '{{ $value }}')" @class([
                            'min-h-10 max-w-full rounded-full border px-3.5 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500/20 sm:px-4',
                            'border-emerald-600/50 bg-emerald-100 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300' => $contentType === $value,
                            'border-[#dce8e1] bg-[#f3f8f5] text-[#52665b] hover:border-emerald-600/40 dark:border-[#183027] dark:bg-[#09130e] dark:text-[#9aafa4]' => $contentType !== $value,
                        ])>{{ $label }}</button>
                    @endforeach
                </div>

                <div class="mt-5 flex flex-col-reverse gap-4 border-b border-[#e0ebe5] pb-6 dark:border-[#183027] sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-[#64796e] dark:text-[#8ca296]">{{ __('Entrée pour envoyer · Maj + Entrée pour un retour à la ligne') }}</p>
                    <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-12 w-full items-center justify-center gap-3 rounded-xl bg-emerald-500 px-5 font-semibold text-[#03130d] transition hover:bg-emerald-400 disabled:cursor-wait disabled:opacity-60 sm:w-auto sm:min-w-56">
                        <span wire:loading.remove wire:target="ask">{{ __('Rechercher une réponse') }}</span>
                        <span wire:loading wire:target="ask">{{ __('Recherche…') }}</span>
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>

                <div class="flex flex-col gap-3 pt-5 sm:flex-row sm:flex-wrap sm:items-start">
                    <span class="pt-1 text-sm font-medium text-[#64796e] dark:text-[#8ca296]">{{ __('Exemples') }}</span>
                    <div class="flex min-w-0 flex-1 flex-wrap gap-2">
                        @foreach (['Quelle formation pour apprendre Laravel ?', 'Quels projets utilisent Livewire ?', 'Quelles compétences sont liées à la sécurité ?'] as $suggestion)
                            <button type="button" wire:click="$set('question', '{{ $suggestion }}')" class="min-h-10 max-w-full rounded-2xl border border-[#cfdfd6] px-3.5 py-2 text-left text-sm text-[#263b30] transition hover:border-emerald-600 hover:bg-emerald-50 dark:border-[#183027] dark:text-[#c7d6cd] dark:hover:bg-[#102219]">{{ $suggestion }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 grid gap-4 border-t border-[#e0ebe5] pt-5 text-sm leading-6 text-[#64796e] dark:border-[#183027] dark:text-[#8ca296] sm:grid-cols-2">
                    <p class="flex gap-3"><svg class="mt-1 size-5 shrink-0 text-emerald-700 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6v5.5c0 4.2 3 7.5 7.5 9.5 4.5-2 7.5-5.3 7.5-9.5V6L12 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6"/></svg><span>{{ __('La question et de courts extraits publics peuvent être transmis au fournisseur d’IA configuré. Évite d’inclure des données personnelles.') }} <a href="{{ route('privacy') }}" class="font-medium text-[#14251d] underline underline-offset-2 dark:text-white">{{ __('Voir la politique de confidentialité') }}</a>.</span></p>
                    <p class="flex gap-3"><svg class="mt-1 size-5 shrink-0 text-emerald-700 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg><span>{{ __('5 questions par minute,') }} <strong class="text-[#14251d] dark:text-white">{{ $remainingQuestions }}</strong> {{ __('restantes. Aucun historique permanent n’est conservé.') }}</span></p>
                </div>
            </form>

            @if ($answeredQuestion !== '')
                @php
                    $isUnavailableNotice = str_contains($answer, 'momentanément indisponible')
                        || str_contains($answer, 'pas encore configuré')
                        || str_contains($answer, 'pas pu générer une réponse');
                @endphp
                <article x-data="{ copied: false, async copyAnswer() { await navigator.clipboard.writeText($refs.answer.innerText); this.copied = true; setTimeout(() => this.copied = false, 1800) } }" class="min-w-0 overflow-hidden rounded-3xl border border-[#dce8e1] bg-white p-4 shadow-sm dark:border-[#13251d] dark:bg-[#0b1711] sm:p-7 lg:p-8" aria-live="polite">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-500 text-[#03130d]" aria-hidden="true"><svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Zm7 12 .9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15Z"/></svg></span>
                            <div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Assistant GauDev') }}</p><h2 class="mt-1 text-lg font-bold">{{ __('Réponse') }}</h2></div>
                        </div>
                        <span class="rounded-full border border-emerald-600/40 px-3 py-1.5 font-mono text-sm text-emerald-800 dark:border-emerald-700 dark:text-emerald-300">{{ count($sources) }} {{ count($sources) === 1 ? 'source' : 'sources' }}</span>
                    </div>
                    <p class="mt-5 break-words rounded-2xl bg-[#edf5f0] px-4 py-3 font-medium text-[#375348] dark:bg-[#09130e] dark:text-[#b0c3b8]">{{ $answeredQuestion }}</p>
                    @if ($isUnavailableNotice)
                        <div x-ref="answer" class="mt-5">
                            <flux:callout variant="warning" icon="sparkles" heading="{{ __('Synthèse IA momentanément indisponible') }}">
                                <flux:callout.text>{{ $answer }}</flux:callout.text>
                            </flux:callout>
                        </div>
                    @else
                        <div x-ref="answer" class="mt-5 whitespace-pre-line break-words text-base leading-8 text-[#263b30] dark:text-[#d4e0d9]">{{ $answer }}</div>
                    @endif
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[#e0ebe5] pt-5 dark:border-[#183027]">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" x-on:click="copyAnswer()" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#dce8e1] bg-[#f3f8f5] px-4 text-sm font-medium text-[#52665b] hover:border-emerald-600/50 dark:border-[#183027] dark:bg-[#09130e] dark:text-[#9aafa4]"><span x-text="copied ? 'Copié' : 'Copier'">{{ __('Copier') }}</span></button>
                            <button type="button" wire:click="ask" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-[#dce8e1] bg-[#f3f8f5] px-4 text-sm font-medium text-[#52665b] hover:border-emerald-600/50 dark:border-[#183027] dark:bg-[#09130e] dark:text-[#9aafa4]">{{ __('Reformuler') }}</button>
                        </div>
                        <button type="button" wire:click="$toggle('useful')" @class(['inline-flex min-h-10 items-center gap-2 rounded-xl border px-4 text-sm font-medium transition', 'border-emerald-600 bg-emerald-100 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' => $useful, 'border-[#dce8e1] bg-[#f3f8f5] text-[#52665b] hover:border-emerald-600/50 dark:border-[#183027] dark:bg-[#09130e] dark:text-[#9aafa4]' => ! $useful]) aria-pressed="{{ $useful ? 'true' : 'false' }}">{{ $useful ? 'Merci pour votre retour' : 'Utile ?' }}</button>
                    </div>
                </article>

                @if ($sources !== [])
                    <section class="rounded-3xl border border-[#dce8e1] bg-white p-5 shadow-sm dark:border-[#13251d] dark:bg-[#0b1711] sm:p-7">
                        <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ __('Parcours recommandé') }}</p>
                        <h2 class="mt-2 text-2xl font-bold">{{ __('De la découverte à la pratique') }}</h2>
                        <ol class="mt-4 divide-y divide-[#e0ebe5] dark:divide-[#183027]">
                            @foreach ($sources as $index => $source)
                                <li wire:key="assistant-path-{{ $index }}" class="flex items-center gap-4 py-4">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full border border-emerald-600 font-mono text-sm font-semibold text-emerald-700 dark:border-emerald-500 dark:text-emerald-400">{{ $index + 1 }}</span>
                                    <div class="min-w-0 flex-1"><h3 class="font-semibold">{{ $source['title'] }}</h3><p class="mt-1 text-sm text-[#64796e] dark:text-[#8ca296]">{{ $source['type'] }}</p></div>
                                    <a href="{{ $source['url'] }}" wire:navigate class="shrink-0 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Voir') }} <span aria-hidden="true">→</span></a>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            @endif
        </div>

        <aside class="h-fit min-w-0 overflow-hidden rounded-3xl border border-[#dce8e1] bg-white p-4 shadow-sm dark:border-[#13251d] dark:bg-[#0b1711] sm:p-7 lg:sticky lg:top-24">
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ __('Références') }}</p>
            <div class="mt-2 flex items-start justify-between gap-3">
                <div><h2 class="text-2xl font-bold">{{ __('Sources GauDev') }}</h2><p class="mt-2 leading-6 text-[#64796e] dark:text-[#8ca296]">{{ __('Les contenus utilisés pour cette réponse.') }}</p></div>
                @if ($sources !== [])
                    <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1.5 font-mono text-sm font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{{ count($sources) }}</span>
                @endif
            </div>
            @if ($sources === [])
                <div class="mt-5 rounded-2xl border border-dashed border-[#cfdfd6] bg-[#f3f8f5] p-5 text-sm leading-6 text-[#5b7065] dark:border-[#183027] dark:bg-[#09130e] dark:text-[#9aafa4]">
                    <p>{{ $answeredQuestion === '' ? 'Les liens vers les contenus utilisés apparaîtront ici après votre question.' : 'Aucune source de cette catégorie ne correspond. Essayez une autre catégorie ou élargissez la recherche.' }}</p>
                    <a href="{{ route('search') }}" wire:navigate class="mt-4 inline-flex font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Ouvrir la recherche complète') }} <span class="ml-2" aria-hidden="true">→</span></a>
                </div>
            @else
                <ol class="mt-5 space-y-3">
                    @foreach ($sources as $index => $source)
                        @php($sourceStyles = match ($source['type']) {
                            'Formation' => ['label' => 'text-rose-700 dark:text-rose-400', 'link' => 'text-rose-700 dark:text-rose-400'],
                            'Article' => ['label' => 'text-sky-700 dark:text-sky-400', 'link' => 'text-sky-700 dark:text-sky-400'],
                            'Service' => ['label' => 'text-amber-700 dark:text-amber-400', 'link' => 'text-amber-700 dark:text-amber-400'],
                            'Compétence' => ['label' => 'text-violet-700 dark:text-violet-400', 'link' => 'text-violet-700 dark:text-violet-400'],
                            default => ['label' => 'text-emerald-700 dark:text-emerald-400', 'link' => 'text-emerald-700 dark:text-emerald-400'],
                        })
                        <li wire:key="assistant-source-{{ $index }}" class="rounded-2xl border border-[#dce8e1] bg-[#f3f8f5] p-4 dark:border-[#183027] dark:bg-[#09130e]">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 font-mono font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{{ $index + 1 }}</span>
                                <p class="font-mono text-xs font-semibold uppercase tracking-[0.16em] {{ $sourceStyles['label'] }}">{{ $source['type'] }}</p>
                            </div>
                            <a href="{{ $source['url'] }}" wire:navigate class="mt-3 block text-lg font-bold leading-snug hover:text-emerald-700 dark:hover:text-emerald-300">{{ $source['title'] }}</a>
                            @if ($source['excerpt'] !== '')
                                <p class="mt-2 text-sm leading-6 text-[#64796e] dark:text-[#8ca296]">{{ $source['excerpt'] }}</p>
                            @endif
                            <a href="{{ $source['url'] }}" wire:navigate class="mt-3 inline-flex items-center gap-2 font-semibold hover:underline {{ $sourceStyles['link'] }}">
                                {{ __('Ouvrir la source') }}
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H18v4.5M18 6l-7.5 7.5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 13.5V18a1.5 1.5 0 0 1-1.5 1.5h-10A1.5 1.5 0 0 1 5 18V7.5A1.5 1.5 0 0 1 6.5 6H11" />
                                </svg>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
            <a href="{{ route('search') }}" wire:navigate class="mt-5 flex items-center justify-between gap-3 border-t border-[#e0ebe5] pt-5 font-semibold text-emerald-700 hover:text-emerald-900 dark:border-[#183027] dark:text-emerald-400 dark:hover:text-emerald-300">{{ __('Ouvrir la recherche complète') }} <span aria-hidden="true">→</span></a>
        </aside>
    </section>

    <section class="mx-auto w-full max-w-[90rem] px-4 pb-12 sm:px-6 lg:px-8" aria-labelledby="career-roadmap-title">
        <div class="rounded-3xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0b1711] sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#e0ebe5] pb-5 dark:border-[#183027]">
                <div>
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ __('Assistant carrière & parcours contextuel') }}</p>
                    <h2 id="career-roadmap-title" class="mt-2 text-2xl font-bold">{{ __('Votre feuille de route personnalisée') }}</h2>
                    <p class="mt-1 text-sm text-[#586d62] dark:text-[#9aafa4]">{{ __('Générée selon vos compétences, votre objectif professionnel, vos résultats aux évaluations et vos projets.') }}</p>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-emerald-500/25 bg-emerald-50/70 px-4 py-2.5 dark:bg-emerald-950/30">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-800 dark:text-emerald-300">{{ __('Préparation') }}</p>
                        <p class="text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $this->careerRoadmap['readiness_score'] }}%</p>
                    </div>
                </div>
            </div>

            <form wire:submit="updateCareerProfile" class="mt-5 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <flux:field>
                    <flux:label>{{ __('Objectif de carrière') }}</flux:label>
                    <flux:select wire:model="careerGoal">
                        <option value="full_stack">{{ __('Développeur Full-Stack') }}</option>
                        <option value="backend">{{ __('Architecte Backend & API') }}</option>
                        <option value="frontend">{{ __('Spécialiste Frontend UI') }}</option>
                        <option value="freelance">{{ __('Freelance & Produit') }}</option>
                        <option value="devops">{{ __('Tests, CI/CD & DevOps') }}</option>
                    </flux:select>
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Domaine ou priorité (optionnel)') }}</flux:label>
                    <flux:input wire:model="careerFocus" placeholder="{{ __('Ex: Fintech RDC, SaaS B2B...') }}" />
                </flux:field>
                <flux:button type="submit" variant="primary">{{ __('Actualiser mon parcours') }}</flux:button>
            </form>

            <div class="mt-6 grid gap-6 lg:grid-cols-3">
                <div class="space-y-3 rounded-2xl border border-[#dce8e1] bg-[#f4f9f6] p-5 dark:border-[#183027] dark:bg-[#07110c]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">{{ __('Diagnostic & Évolution') }}</p>
                    <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $this->careerRoadmap['goal_label'] }}</p>
                    <ul class="space-y-1.5 text-xs text-zinc-600 dark:text-zinc-400">
                        @foreach ($this->careerRoadmap['strengths'] as $strength)
                            <li class="flex items-start gap-1.5"><span class="text-emerald-600">✓</span><span>{{ $strength }}</span></li>
                        @endforeach
                        @foreach ($this->careerRoadmap['focus_areas'] as $focusArea)
                            <li class="flex items-start gap-1.5"><span class="text-amber-600">→</span><span>{{ $focusArea }}</span></li>
                        @endforeach
                    </ul>
                </div>

                <div class="space-y-3 rounded-2xl border border-[#dce8e1] bg-[#f4f9f6] p-5 dark:border-[#183027] dark:bg-[#07110c]">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">{{ __('Plan de projet pratique généré') }}</p>
                    <h3 class="font-semibold text-zinc-950 dark:text-white">{{ $this->careerRoadmap['practical_project']['title'] }}</h3>
                    <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ $this->careerRoadmap['practical_project']['objective'] }}</p>
                    <p class="font-mono text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">{{ $this->careerRoadmap['practical_project']['stack'] }}</p>
                    <ul class="space-y-1 text-xs text-zinc-700 dark:text-zinc-300">
                        @foreach ($this->careerRoadmap['practical_project']['milestones'] as $milestone)
                            <li>• {{ $milestone }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex flex-col justify-between space-y-4 rounded-2xl border border-[#dce8e1] bg-[#f4f9f6] p-5 dark:border-[#183027] dark:bg-[#07110c]">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">{{ __('Formations recommandées') }}</p>
                        <ul class="mt-3 space-y-2">
                            @forelse ($this->careerRoadmap['recommended_formations'] as $recFormation)
                                <li>
                                    <a href="{{ $recFormation['url'] }}" wire:navigate class="block rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-900 hover:border-emerald-500 dark:border-zinc-800 dark:bg-[#0b1711] dark:text-white">
                                        {{ $recFormation['title'] }}
                                    </a>
                                </li>
                            @empty
                                <li class="text-xs text-zinc-500">{{ __('Explorez notre catalogue de formations.') }}</li>
                            @endforelse
                        </ul>
                    </div>
                    <flux:button :href="$this->careerRoadmap['next_action']['url']" wire:navigate variant="primary" size="sm" class="w-full">
                        {{ $this->careerRoadmap['next_action']['label'] }}
                    </flux:button>
                </div>
            </div>
        </div>
    </section>
</main>
