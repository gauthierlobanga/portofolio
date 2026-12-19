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

<div class="gaudev-shared-design min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 sm:pb-16 sm:pt-10 lg:px-8">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Centre d’aide') }}</span>
            </nav>

            <div class="grid items-end gap-8 lg:grid-cols-[minmax(0,1.25fr)_minmax(18rem,0.75fr)]">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                        <flux:icon.lifebuoy class="size-3.5" aria-hidden="true" />
                        {{ __('Centre d’aide') }}
                    </span>
                    <h1 class="mt-4 text-balance text-3xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-5xl">
                        {{ __('Comment pouvons-nous') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('vous aider ?') }}</span>
                    </h1>
                    <p class="mt-3.5 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9] sm:text-base">
                        {{ __('Consultez nos guides et les réponses aux questions fréquentes, ou contactez directement notre équipe.') }}
                    </p>

                    <form action="{{ route('faq') }}" method="GET" role="search" class="mt-6 flex max-w-lg items-center gap-2 rounded-xs border border-emerald-950/[0.12] bg-[#f8fbf9] p-1 transition focus-within:border-emerald-600/60 dark:border-white/[0.12] dark:bg-[#0c1815] dark:focus-within:border-emerald-400/55">
                        <label for="help-search" class="sr-only">{{ __('Rechercher dans le centre d’aide') }}</label>
                        <flux:icon.magnifying-glass aria-hidden="true" class="ml-2.5 size-4 shrink-0 text-[#5c7d71] dark:text-[#8ea99e]" />
                        <input id="help-search" name="q" type="search" maxlength="120" autocomplete="off" enterkeyhint="search" placeholder="{{ __('Rechercher une question ou un sujet…') }}" class="!h-9 !min-h-0 min-w-0 flex-1 !border-0 !bg-transparent !px-1.5 !py-0 text-sm text-[#0b1f1a] !shadow-none !ring-0 outline-none placeholder:text-[#5c7d71] focus:!border-0 focus:!outline-none focus:!ring-0 dark:text-white dark:placeholder:text-[#8ea99e]">
                        <button type="submit" class="h-8 !min-h-0 shrink-0 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">{{ __('Rechercher') }}</button>
                    </form>
                    <p class="mt-2.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ $this->faqCount }} {{ __($this->faqCount === 1 ? 'réponse disponible' : 'réponses disponibles') }} {{ __('dans la FAQ') }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2" aria-label="{{ __('Recherches suggérées') }}">
                        <span class="text-[11px] font-semibold text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Suggestions') }}</span>
                        @foreach ([__('Inscription'), __('Paiement'), __('Mot de passe')] as $suggestedQuery)
                            <a href="{{ route('faq', ['q' => $suggestedQuery]) }}" wire:navigate class="inline-flex min-h-8 items-center border border-emerald-950/[0.08] bg-white px-2.5 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:text-emerald-300">{{ $suggestedQuery }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div>
                        <p class="text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Base FAQ') }}</p>
                        <p class="mt-0.5 font-mono text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $this->faqCount }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Canaux') }}</p>
                        <p class="mt-0.5 font-mono text-xl font-bold text-emerald-700 dark:text-emerald-400">24/7</p>
                    </div>
                    <a href="{{ route('questions.index') }}" wire:navigate class="col-span-2 inline-flex items-center justify-between rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-2 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df]">
                        <span>{{ __('Espace Questions-réponses') }}</span>
                        <flux:icon.arrow-right class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                    </a>
                </div>
            </div>
        </div>
    </section>

    <x-help-tabs active="help.center" />

    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
        <section aria-labelledby="help-topics-title">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Parcourir par sujet') }}</p>
                    <h2 id="help-topics-title" class="mt-1.5 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">{{ __('De quoi avez-vous besoin ?') }}</h2>
                </div>
                <a href="{{ route('faq') }}" wire:navigate class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                    {{ __('Toutes les questions') }}
                    <flux:icon.arrow-right class="size-3.5" />
                </a>
            </div>

            @php
                $topics = [
                    ['icon' => 'rocket-launch', 'title' => __('Démarrer'), 'description' => __('Créer un compte et trouver ses premiers repères.'), 'query' => 'compte'],
                    ['icon' => 'academic-cap', 'title' => __('Formations en ligne'), 'description' => __('Inscription, accès aux cours et suivi du parcours.'), 'query' => 'formation'],
                    ['icon' => 'map-pin', 'title' => __('Sessions en présentiel'), 'description' => __('Réservation, lieu et préparation de la session.'), 'query' => 'présentiel'],
                    ['icon' => 'clipboard-document-check', 'title' => __('Évaluations'), 'description' => __('Quiz, exercices, corrections et attestations.'), 'query' => 'évaluation'],
                    ['icon' => 'credit-card', 'title' => __('Paiements et factures'), 'description' => __('Règlements, justificatifs et remboursements.'), 'query' => 'paiement'],
                    ['icon' => 'shield-check', 'title' => __('Compte et sécurité'), 'description' => __('Connexion, mot de passe et paramètres du compte.'), 'query' => 'mot de passe'],
                ];
            @endphp

            <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($topics as $topic)
                    <a wire:key="help-topic-{{ $loop->index }}" href="{{ route('faq', ['q' => $topic['query']]) }}" wire:navigate
                        class="group rounded-sm border border-emerald-950/[0.08] bg-white p-5 transition-colors hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <span class="grid size-10 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400" aria-hidden="true">
                            <flux:icon :name="$topic['icon']" class="size-5" />
                        </span>
                        <h3 class="mt-4 text-sm font-bold text-[#0b1f1a] group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $topic['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ $topic['description'] }}</p>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                            {{ __('Explorer') }}
                            <flux:icon.arrow-right class="size-3.5 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="mt-12 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <section aria-labelledby="help-faq-title">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Réponses rapides') }}</p>
                        <h2 id="help-faq-title" class="mt-1 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Les questions qu’on nous pose souvent') }}</h2>
                    </div>
                    <a href="{{ route('faq') }}" wire:navigate class="hidden items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400 sm:inline-flex">
                        {{ __('Parcourir toutes les réponses') }}
                        <flux:icon.arrow-right class="size-3.5" />
                    </a>
                </div>
                <div class="mt-4 divide-y divide-emerald-950/[0.06] rounded-sm border border-emerald-950/[0.08] bg-white dark:divide-white/[0.06] dark:border-white/[0.08] dark:bg-[#0c1815]">
                    @forelse ($this->faqs as $faq)
                        <a wire:key="help-faq-{{ $faq->getKey() }}" href="{{ route('faq', ['q' => $faq->formatted_question]) }}" wire:navigate class="group flex items-start justify-between gap-5 p-4 transition-colors hover:bg-[#f8fbf9] dark:hover:bg-[#08120e] sm:p-5">
                            <div>
                                <h3 class="text-sm font-semibold text-[#0b1f1a] group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $faq->formatted_question }}</h3>
                                <p class="mt-1.5 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ Str::limit(strip_tags((string) $faq->localized('answer')), 145) }}</p>
                            </div>
                            <flux:icon.arrow-right class="mt-1 size-4 shrink-0 text-emerald-600 transition-transform group-hover:translate-x-0.5 dark:text-emerald-400" aria-hidden="true" />
                        </a>
                    @empty
                        <p class="p-5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Aucune réponse n’est publiée pour le moment. Vous pouvez poser votre question à notre équipe.') }}</p>
                    @endforelse
                </div>
            </section>

            <aside class="h-fit rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                <span class="grid size-10 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400" aria-hidden="true">
                    <flux:icon.question-mark-circle class="size-5" />
                </span>
                <h2 class="mt-4 text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Vous n’avez pas trouvé votre réponse ?') }}</h2>
                <p class="mt-1.5 text-xs leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Expliquez-nous votre situation et nous vous aiderons à avancer rapidement.') }}</p>
                <a href="{{ route('support') }}" wire:navigate class="mt-4 inline-flex h-10 w-full items-center justify-center rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">{{ __('Poser une question') }}</a>
                <a href="{{ route('community') }}" wire:navigate class="mt-2.5 inline-flex h-10 w-full items-center justify-center rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">{{ __('Rejoindre la communauté') }}</a>
            </aside>
        </div>
    </main>
</div>
