<?php

use App\Models\Faq;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    private const TOPICS = [
        'Présentiel' => ['présentiel', 'session', 'réservation', 'réserver', 'premier jour', 'annuler', 'reporter', 'lieu'],
        'Évaluations' => ['quiz', 'examen', 'corrig', 'score', 'réussir', 'attestation'],
        'Paiement' => ['paiement', 'payer', 'facture', 'rembours'],
        'Compte' => ['compte', 'mot de passe', 'connexion', 'adresse e-mail', 'e-mail'],
        'Formations en ligne' => ['formation', 'cours', 'mobile', 'inscrire', 'accéder'],
    ];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'category')]
    public string $category = 'Toutes';

    public function updatedSearch(string $value): void
    {
        $this->search = mb_substr(trim($value), 0, 120);
    }

    public function selectCategory(string $category): void
    {
        $this->category = in_array($category, ['Toutes', 'Général', ...array_keys(self::TOPICS)], true)
            ? $category
            : 'Toutes';
    }

    public function clearFilters(): void
    {
        $this->reset('search');
        $this->category = 'Toutes';
    }

    #[Computed]
    public function faqs(): Collection
    {
        $search = Str::ascii(mb_strtolower(trim($this->search)));

        return Faq::query()
            ->with('localizedContentTranslations')
            ->active()
            ->ordered()
            ->get()
            ->filter(function (Faq $faq) use ($search): bool {
                if ($this->category !== 'Toutes' && $this->categoryFor($faq) !== $this->category) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $content = Str::ascii(mb_strtolower($faq->formatted_question.' '.strip_tags((string) $faq->localized('answer'))));

                return Str::contains($content, $search);
            })
            ->values();
    }

    /** @return array<string, int> */
    #[Computed]
    public function topicCounts(): array
    {
        $counts = ['Toutes' => 0, 'Général' => 0];

        foreach (array_keys(self::TOPICS) as $topic) {
            $counts[$topic] = 0;
        }

        foreach (Faq::query()->with('localizedContentTranslations')->active()->ordered()->get(['id', 'question', 'answer']) as $faq) {
            $counts['Toutes']++;
            $counts[$this->categoryFor($faq)]++;
        }

        return $counts;
    }

    private function categoryFor(Faq $faq): string
    {
        $question = Str::ascii(mb_strtolower($faq->formatted_question));

        foreach (self::TOPICS as $topic => $keywords) {
            foreach ($keywords as $keyword) {
                if (Str::contains($question, Str::ascii($keyword))) {
                    return $topic;
                }
            }
        }

        return 'Général';
    }

    public function rendering(View $view): void
    {
        $view->title(__('Questions fréquentes'));

        $mainEntities = Faq::query()
            ->with('localizedContentTranslations')
            ->active()
            ->ordered()
            ->get()
            ->map(fn (Faq $faq): array => [
                '@type' => 'Question',
                'name' => $faq->formatted_question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => Str::squish(html_entity_decode(
                        strip_tags(str_ireplace(['</p>', '</div>', '</li>', '<br>', '<br/>', '<br />'], ' ', $faq->formatted_answer)),
                        ENT_QUOTES | ENT_HTML5,
                        'UTF-8',
                    )),
                ],
            ])
            ->filter(fn (array $entity): bool => filled($entity['acceptedAnswer']['text']))
            ->values()
            ->all();

        $view->layoutData([
            'seoDescription' => __('Retrouvez les réponses aux questions fréquentes sur les formations, les évaluations, les paiements et votre compte.'),
            'seoType' => 'website',
            'schema' => $mainEntities === [] ? null : [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $mainEntities,
            ],
        ]);
    }
};
?>

<div class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-[#050b08] dark:text-[#e8f2ef]">
    <section class="relative isolate overflow-hidden border-b border-zinc-200 bg-white dark:border-[#1d2a25] dark:bg-[#050b08]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-50 [background-image:linear-gradient(to_right,rgba(116,145,133,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(116,145,133,.08)_1px,transparent_1px)] [background-size:48px_48px]"></div>
            <div class="absolute -right-48 -top-32 hidden size-[42rem] rounded-full border border-zinc-300/50 dark:border-[#1d2a25] lg:block"></div>
            <div class="absolute -right-16 top-16 hidden size-[27rem] rounded-full border border-emerald-500/30 lg:block"></div>
        </div>
        <div class="relative mx-auto max-w-7xl px-5 pb-12 pt-10 sm:px-8 sm:pb-16 sm:pt-14 lg:px-12">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-10 flex items-center gap-3 text-sm text-zinc-500 dark:text-[#8ea39a]">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a><span aria-hidden="true">/</span><span aria-current="page" class="text-zinc-900 dark:text-[#e8f2ef]">{{ __('FAQ') }}</span>
            </nav>
            <div class="max-w-3xl">
                <p class="inline-flex items-center gap-3 font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400"><span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Foire aux questions') }}</p>
                <h1 class="mt-5 text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-zinc-950 dark:text-white sm:text-6xl">{{ __('Les réponses à') }} <span class="text-emerald-600 dark:text-emerald-400">{{ __('vos questions.') }}</span></h1>
                <p class="mt-5 max-w-2xl text-base leading-8 text-zinc-600 dark:text-[#9aada5] sm:text-lg">{{ __('Formations, évaluations, paiements, compte : trouvez rapidement des réponses claires aux questions que vous vous posez.') }}</p>
                <div class="relative mt-6 max-w-lg" role="search" aria-label="{{ __('Rechercher dans la FAQ') }}">
                    <x-public-search-field id="faq-search-input" :label="__('Rechercher dans la FAQ')"
                        :placeholder="__('Rechercher une question ou un sujet…')" target="search,selectCategory" />
                </div>
            </div>
        </div>
    </section>

    <x-help-tabs active="faq" />

    <main class="mx-auto grid max-w-7xl items-start gap-7 px-5 py-10 sm:px-8 sm:py-14 lg:grid-cols-[15rem_minmax(0,1fr)] lg:px-12">
        <aside class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-[#1d2a25] dark:bg-[#0b1511]">
            <h2 class="px-3 py-2 font-mono text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 dark:text-[#8ea39a]">{{ __('Parcourir par thème') }}</h2>
            <div class="mt-2 space-y-1">
                @foreach ($this->topicCounts as $topic => $count)
                    <button type="button" wire:click="selectCategory(@js($topic))" @if ($category === $topic) aria-current="true" @endif class="flex w-full items-center justify-between gap-3 rounded-xl px-3 py-3 text-left text-sm font-medium transition {{ $category === $topic ? 'bg-emerald-50 text-zinc-950 dark:bg-[#11251c] dark:text-white' : 'text-zinc-600 hover:bg-zinc-100 dark:text-[#9aada5] dark:hover:bg-[#111d17]' }}">
                        <span>{{ __($topic) }}</span><span class="font-mono text-xs {{ $category === $topic ? 'text-emerald-700 dark:text-emerald-400' : 'text-zinc-400 dark:text-[#71877d]' }}">{{ $count }}</span>
                    </button>
                @endforeach
            </div>

            <div class="relative isolate mt-5 overflow-hidden rounded-2xl border border-emerald-800/15 bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 p-4 dark:border-emerald-500/20 dark:from-[#0c1913] dark:via-[#0a1510] dark:to-[#0f241b]">
                <div aria-hidden="true" class="pointer-events-none absolute -right-8 -top-8 size-28 rounded-full border border-emerald-600/15 bg-emerald-400/10 blur-xl dark:border-emerald-400/15 dark:bg-emerald-500/10"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -bottom-10 -right-10 size-32 rounded-full border border-emerald-700/10 dark:border-emerald-300/10"></div>
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-35 [background-image:radial-gradient(rgba(16,185,129,0.22)_1px,transparent_1px)] [background-size:14px_14px] [mask-image:radial-gradient(circle_at_top_right,black,transparent_75%)]"></div>

                <div class="relative z-10">
                    <span class="grid size-9 place-items-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-300" aria-hidden="true">
                        <flux:icon.chat-bubble-left-right class="size-5" />
                    </span>
                    <h3 class="mt-3 font-semibold text-zinc-950 dark:text-white">{{ __('Vous avez encore une question ?') }}</h3>
                    <p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Décrivez-nous votre besoin : notre équipe vous orientera vers la bonne réponse.') }}</p>
                    <a href="{{ route('support') }}" wire:navigate class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        <span>{{ __('Poser une question') }}</span>
                        <flux:icon.arrow-right class="size-3.5" />
                    </a>
                </div>
            </div>
        </aside>

        <section class="min-w-0" aria-labelledby="faq-list-heading" wire:loading.class="opacity-60" wire:target="search,selectCategory">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ $category === 'Toutes' ? __('Base de connaissances') : __($category) }}</p>
                    <h2 id="faq-list-heading" class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $search === '' ? __('Toutes les questions') : __('Résultats de recherche') }}</h2>
                    <p class="mt-2 text-sm text-zinc-500 dark:text-[#8ea39a]">{{ $this->faqs->count() }} {{ __($this->faqs->count() === 1 ? 'réponse disponible' : 'réponses disponibles') }}</p>
                </div>
                @if ($this->faqs->isNotEmpty())
                    <button type="button" x-data @click="$dispatch('faq-close-all')" class="rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:border-emerald-500 hover:text-emerald-700 dark:border-[#23332c] dark:bg-[#0b1511] dark:text-[#c8d8d0] dark:hover:text-emerald-300">{{ __('Tout replier') }}</button>
                @endif
            </div>

            @if (filled($search) || $category !== 'Toutes')
                <div class="mb-5 flex flex-wrap items-center gap-2 border-b border-zinc-200 pb-4 text-xs dark:border-zinc-800" aria-label="{{ __('Filtres actifs') }}">
                    <span class="mr-1 font-semibold uppercase tracking-[0.12em] text-zinc-500 dark:text-[#91a89f]">{{ __('Filtres actifs') }}</span>
                    @if (filled($search))
                        <button type="button" wire:click="$set('search', '')" class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-emerald-700/20 bg-emerald-50 px-3 py-1.5 font-medium text-emerald-900 hover:border-emerald-600/45 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            <span class="truncate">{{ __('Recherche') }} · {{ $search }}</span><flux:icon.x-mark class="size-3.5 shrink-0" aria-hidden="true" />
                        </button>
                    @endif
                    @if ($category !== 'Toutes')
                        <button type="button" wire:click="selectCategory('Toutes')" class="inline-flex items-center gap-1.5 rounded-full border border-emerald-700/20 bg-emerald-50 px-3 py-1.5 font-medium text-emerald-900 hover:border-emerald-600/45 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            {{ __('Thème') }} · {{ __($category) }}<flux:icon.x-mark class="size-3.5" aria-hidden="true" />
                        </button>
                    @endif
                    <button type="button" wire:click="clearFilters" class="ml-auto inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-semibold text-[#52665b] transition hover:bg-rose-50 hover:text-rose-700 dark:text-[#a8bbb1] dark:hover:bg-rose-400/10 dark:hover:text-rose-200">
                        <flux:icon.x-mark class="size-3.5" aria-hidden="true" />{{ __('Effacer tout') }}
                    </button>
                </div>
            @endif

            <div x-data="{ open: null }" @faq-close-all.window="open = null" class="divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
                @forelse ($this->faqs as $faq)
                    <article wire:key="faq-{{ $faq->getKey() }}" class="py-1">
                        <h3>
                            <button type="button" class="group flex w-full items-center justify-between gap-5 py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-inset" @click="open = open === '{{ $faq->getKey() }}' ? null : '{{ $faq->getKey() }}'" :aria-expanded="open === '{{ $faq->getKey() }}' ? 'true' : 'false'" aria-controls="faq-answer-{{ $faq->getKey() }}">
                                <span class="font-semibold text-zinc-900 transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300 sm:text-lg">{{ $faq->formatted_question }}</span>
                                <span class="grid size-9 shrink-0 place-items-center rounded-full border border-zinc-200 text-emerald-700 transition-transform dark:border-zinc-700 dark:text-emerald-300" :class="open === '{{ $faq->getKey() }}' ? 'rotate-180' : ''" aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg></span>
                            </button>
                        </h3>
                        <div id="faq-answer-{{ $faq->getKey() }}" x-cloak x-show="open === '{{ $faq->getKey() }}'" x-transition class="pb-5 pr-2 sm:pr-12">
                            <div class="prose prose-zinc max-w-3xl break-words text-sm leading-7 prose-a:font-semibold prose-a:text-emerald-700 prose-a:underline prose-a:decoration-emerald-500/40 prose-a:underline-offset-4 hover:prose-a:decoration-emerald-600 dark:prose-invert dark:prose-a:text-emerald-300 sm:text-base">{!! $faq->formatted_answer !!}</div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-14 text-center dark:border-[#31443b] dark:bg-[#0b1511]">
                        <span class="mx-auto grid size-12 place-items-center rounded-full bg-zinc-100 text-xl text-emerald-700 dark:bg-[#14241c] dark:text-emerald-300" aria-hidden="true">?</span>
                        <h3 class="mt-4 text-lg font-semibold">{{ __('Aucune question trouvée') }}</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Aucune réponse ne correspond à cette recherche. Essayez un autre mot-clé ou posez votre question à notre équipe.') }}</p>
                        <div class="mt-5 flex flex-wrap justify-center gap-3">
                            <button type="button" wire:click="clearFilters" class="rounded-xl border border-zinc-300 px-4 py-2.5 text-sm font-semibold transition hover:border-emerald-500 dark:border-[#31443b]">{{ __('Effacer les filtres') }}</button>
                            <a href="{{ route('support') }}" wire:navigate class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Contacter le support') }}</a>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>
    </main>
</div>
