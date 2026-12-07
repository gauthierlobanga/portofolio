<?php

use App\Models\Faq;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    #[Computed]
    public function faqs(): Collection
    {
        return Faq::query()
            ->with('localizedContentTranslations')
            ->active()
            ->ordered()
            ->limit(4)
            ->get();
    }

    #[Computed]
    public function faqCount(): int
    {
        return Faq::query()->active()->count();
    }

    public function rendering(View $view): void
    {
        $view->title(__('Centre d’aide'));
        $view->layoutData([
            'seoDescription' => __('Trouvez un guide, une réponse ou le bon canal pour obtenir de l’aide sur les formations GauDev.'),
            'seoType' => 'website',
        ]);
    }
};
?>

<div class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-[#050b08] dark:text-[#e8f2ef]">
    <section class="relative isolate overflow-hidden border-b border-zinc-200 bg-white dark:border-[#1d2a25] dark:bg-[#050b08]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-50 [background-image:linear-gradient(to_right,rgba(116,145,133,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(116,145,133,.08)_1px,transparent_1px)] [background-size:48px_48px]"></div>
            <div class="absolute -right-48 top-0 hidden size-[42rem] rounded-full border border-emerald-500/15 lg:block"></div>
            <div class="absolute -right-16 top-32 hidden size-[27rem] rounded-full border border-emerald-500/30 lg:block"></div>
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_18%_35%,rgba(16,185,129,.12),transparent_48%)]"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-5 pb-14 pt-10 sm:px-8 sm:pb-20 sm:pt-14 lg:px-12">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-12 flex items-center gap-3 text-sm text-zinc-500 dark:text-[#8ea39a]">
                <a href="{{ route('home') }}" wire:navigate class="transition hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="text-zinc-900 dark:text-[#e8f2ef]">{{ __('Centre d’aide') }}</span>
            </nav>

            <div class="max-w-3xl">
                <p class="inline-flex items-center gap-3 font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">
                    <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    {{ __('Centre d’aide') }}
                </p>
                <h1 class="mt-5 text-balance text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-6xl">
                    {{ __('Comment pouvons-nous') }} <span class="text-emerald-600 dark:text-emerald-400">{{ __('vous aider ?') }}</span>
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-8 text-zinc-600 dark:text-[#9aada5] sm:text-lg">
                    {{ __('Consultez nos guides et les réponses aux questions fréquentes, ou contactez notre équipe si vous avez besoin d’aide.') }}
                </p>

                <form action="{{ route('faq') }}" method="GET" role="search" class="mt-8 flex max-w-2xl items-center gap-3 rounded-2xl border border-zinc-200 bg-zinc-50 p-2 shadow-sm dark:border-[#23332c] dark:bg-[#0c1712]">
                    <label for="help-search" class="sr-only">{{ __('Rechercher dans le centre d’aide') }}</label>
                    <svg aria-hidden="true" class="ml-3 size-5 shrink-0 text-zinc-400 dark:text-[#8ea39a]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-4-4"/></svg>
                    <input id="help-search" name="q" type="search" placeholder="{{ __('Rechercher une question ou un sujet…') }}" class="h-12 min-w-0 flex-1 bg-transparent text-sm text-zinc-900 outline-none placeholder:text-zinc-400 dark:text-white dark:placeholder:text-[#73867e] sm:text-base">
                    <button type="submit" class="shrink-0 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500">{{ __('Rechercher') }}</button>
                </form>
                <p class="mt-3 text-xs text-zinc-500 dark:text-[#71877d]">{{ $this->faqCount }} {{ __($this->faqCount === 1 ? 'réponse disponible' : 'réponses disponibles') }} {{ __('dans la FAQ') }}</p>
            </div>
        </div>
    </section>

    <nav aria-label="{{ __('Pages d’aide') }}" class="border-b border-zinc-200 dark:border-[#1d2a25]">
        <div class="mx-auto flex max-w-7xl gap-2 overflow-x-auto px-5 sm:px-8 lg:px-12">
            @foreach ([['help.center', 'Centre d’aide'], ['faq', 'FAQ'], ['support', 'Support'], ['community', 'Communauté']] as [$routeName, $label])
                <a href="{{ route($routeName) }}" wire:navigate @if ($routeName === 'help.center') aria-current="page" @endif class="shrink-0 border-b-2 px-4 py-4 text-sm font-semibold transition {{ $routeName === 'help.center' ? 'border-emerald-500 text-zinc-950 dark:text-white' : 'border-transparent text-zinc-500 hover:text-emerald-700 dark:text-[#8ea39a] dark:hover:text-emerald-300' }}">{{ $label }}</a>
            @endforeach
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
        <section aria-labelledby="help-topics-title">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Parcourir par sujet') }}</p>
                    <h2 id="help-topics-title" class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('De quoi avez-vous besoin ?') }}</h2>
                </div>
                <a href="{{ route('faq') }}" wire:navigate class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300">{{ __('Toutes les questions') }} <span aria-hidden="true">→</span></a>
            </div>

            @php
                $topics = [
                    ['icon' => '↗', 'title' => __('Démarrer'), 'description' => __('Créer un compte et trouver ses premiers repères.'), 'query' => 'compte'],
                    ['icon' => '▤', 'title' => __('Formations en ligne'), 'description' => __('Inscription, accès aux cours et suivi du parcours.'), 'query' => 'formation'],
                    ['icon' => '⌖', 'title' => __('Sessions en présentiel'), 'description' => __('Réservation, lieu et préparation de la session.'), 'query' => 'présentiel'],
                    ['icon' => '✓', 'title' => __('Évaluations'), 'description' => __('Quiz, exercices, corrections et attestations.'), 'query' => 'évaluation'],
                    ['icon' => '€', 'title' => __('Paiements et factures'), 'description' => __('Règlements, justificatifs et remboursements.'), 'query' => 'paiement'],
                    ['icon' => '◉', 'title' => __('Compte et sécurité'), 'description' => __('Connexion, mot de passe et paramètres du compte.'), 'query' => 'mot de passe'],
                ];
            @endphp

            <div class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($topics as $topic)
                    <a href="{{ route('faq', ['q' => $topic['query']]) }}" wire:navigate class="group rounded-2xl border border-zinc-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-emerald-500/60 hover:shadow-lg hover:shadow-emerald-950/5 dark:border-[#1d2a25] dark:bg-[#0b1511] dark:hover:border-emerald-500/50 dark:hover:shadow-emerald-950/20">
                        <span class="grid size-11 place-items-center rounded-xl border border-emerald-700/20 bg-emerald-50 font-mono text-lg font-semibold text-emerald-700 dark:border-emerald-500/25 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">{{ $topic['icon'] }}</span>
                        <h3 class="mt-5 text-lg font-semibold text-zinc-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $topic['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ $topic['description'] }}</p>
                        <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 dark:text-emerald-400">{{ __('Explorer') }} <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">→</span></span>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="mt-16 grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <section aria-labelledby="help-faq-title">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Réponses rapides') }}</p>
                        <h2 id="help-faq-title" class="mt-2 text-2xl font-semibold tracking-tight">{{ __('Les questions qu’on nous pose souvent') }}</h2>
                    </div>
                    <a href="{{ route('faq') }}" wire:navigate class="hidden text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400 sm:inline">{{ __('Parcourir toutes les réponses →') }}</a>
                </div>
                <div class="mt-5 divide-y divide-zinc-200 rounded-2xl border border-zinc-200 bg-white dark:divide-[#1d2a25] dark:border-[#1d2a25] dark:bg-[#0b1511]">
                    @forelse ($this->faqs as $faq)
                        <a wire:key="help-faq-{{ $faq->getKey() }}" href="{{ route('faq', ['q' => $faq->formatted_question]) }}" wire:navigate class="group flex items-start justify-between gap-5 p-5 transition hover:bg-emerald-50/50 dark:hover:bg-emerald-950/20">
                            <div>
                                <h3 class="font-semibold text-zinc-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $faq->formatted_question }}</h3>
                                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ Str::limit(strip_tags((string) $faq->localized('answer')), 145) }}</p>
                            </div>
                            <span class="mt-1 shrink-0 text-emerald-700 transition-transform group-hover:translate-x-1 dark:text-emerald-400" aria-hidden="true">→</span>
                        </a>
                    @empty
                        <p class="p-5 text-sm text-zinc-600 dark:text-[#91a69d]">{{ __('Aucune réponse n’est publiée pour le moment. Vous pouvez poser votre question à notre équipe.') }}</p>
                    @endforelse
                </div>
            </section>

            <aside class="h-fit rounded-2xl border border-emerald-800/20 bg-emerald-50 p-6 dark:border-emerald-500/20 dark:bg-[#0c1913]">
                <span class="grid size-11 place-items-center rounded-xl bg-emerald-100 text-xl text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300" aria-hidden="true">?</span>
                <h2 class="mt-5 text-lg font-semibold">{{ __('Vous n’avez pas trouvé votre réponse ?') }}</h2>
                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Expliquez-nous votre situation et nous vous aiderons à avancer.') }}</p>
                <a href="{{ route('support') }}" wire:navigate class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Poser une question') }}</a>
                <a href="{{ route('community') }}" wire:navigate class="mt-4 inline-flex w-full items-center justify-center rounded-xl border border-zinc-300 px-4 py-3 text-sm font-semibold text-zinc-700 transition hover:border-emerald-500 hover:text-emerald-700 dark:border-[#31443b] dark:text-[#d3e1da] dark:hover:text-emerald-300">{{ __('Rejoindre la communauté') }}</a>
            </aside>
        </div>
    </main>
</div>
