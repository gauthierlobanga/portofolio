<?php

use App\Models\Formation;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Communauté')] #[Layout('layouts::main')] class extends Component
{
    #[Computed]
    public function formations(): Collection
    {
        return Formation::query()
            ->published()
            ->latest('published_at')
            ->limit(4)
            ->get(['id', 'title', 'slug', 'subtitle', 'delivery_mode']);
    }

    public function rendering(View $view): void
    {
        $view->title('Communauté');
        $view->layoutData([
            'seoDescription' => 'Échangez avec les apprenants et les formateurs GauDev dans les espaces de discussion de vos formations.',
            'seoType' => 'website',
        ]);
    }
};
?>

<div class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-[#050b08] dark:text-[#e8f2ef]">
    <section class="relative isolate overflow-hidden border-b border-zinc-200 bg-white dark:border-[#1d2a25] dark:bg-[#050b08]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-50 [background-image:linear-gradient(to_right,rgba(116,145,133,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(116,145,133,.08)_1px,transparent_1px)] [background-size:48px_48px]"></div>
            <div class="absolute -right-48 top-2 hidden size-[42rem] rounded-full border border-emerald-500/15 lg:block"></div>
            <div class="absolute -right-16 top-36 hidden size-[27rem] rounded-full border border-emerald-500/30 lg:block"></div>
        </div>
        <div class="relative mx-auto max-w-7xl px-5 pb-14 pt-10 sm:px-8 sm:pb-20 sm:pt-14 lg:px-12">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-12 flex items-center gap-3 text-sm text-zinc-500 dark:text-[#8ea39a]">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a><span aria-hidden="true">/</span><span aria-current="page" class="text-zinc-900 dark:text-[#e8f2ef]">{{ __('Communauté') }}</span>
            </nav>
            <div class="max-w-4xl">
                <p class="inline-flex items-center gap-3 font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400"><span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Communauté') }}</p>
                <h1 class="mt-5 max-w-4xl text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-zinc-950 dark:text-white sm:text-6xl">{{ __('Apprenez, partagez,') }}<br class="hidden sm:block"> <span class="text-emerald-600 dark:text-emerald-400">{{ __('progressez ensemble.') }}</span></h1>
                <p class="mt-6 max-w-3xl text-base leading-8 text-zinc-600 dark:text-[#9aada5] sm:text-lg">{{ __('Posez vos questions dans l’espace de votre formation, partagez vos avancées et échangez avec les formateurs et les autres apprenants.') }}</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    @auth
                        <a href="{{ route('questions.index') }}" wire:navigate class="inline-flex items-center justify-center gap-3 rounded-xl bg-emerald-600 px-6 py-4 font-semibold text-white transition hover:bg-emerald-700"><span aria-hidden="true">✎</span>{{ __('Ouvrir mes discussions') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-3 rounded-xl bg-emerald-600 px-6 py-4 font-semibold text-white transition hover:bg-emerald-700"><span aria-hidden="true">✎</span>{{ __('Se connecter pour participer') }}</a>
                    @endauth
                    <a href="#regles" class="inline-flex items-center justify-center rounded-xl border border-zinc-200 bg-zinc-50 px-6 py-4 font-semibold text-zinc-700 transition hover:border-emerald-500 hover:text-emerald-700 dark:border-[#23332c] dark:bg-[#0c1712] dark:text-[#d3e1da] dark:hover:text-emerald-300">{{ __('Règles de la communauté') }}</a>
                </div>
            </div>
        </div>
    </section>

    <nav aria-label="{{ __('Pages d’aide') }}" class="border-b border-zinc-200 dark:border-[#1d2a25]">
        <div class="mx-auto flex max-w-7xl gap-2 overflow-x-auto px-5 sm:px-8 lg:px-12">
            @foreach ([['help.center', 'Centre d’aide'], ['faq', 'FAQ'], ['support', 'Support'], ['community', 'Communauté']] as [$routeName, $label])
                <a href="{{ route($routeName) }}" wire:navigate @if ($routeName === 'community') aria-current="page" @endif class="shrink-0 border-b-2 px-4 py-4 text-sm font-semibold transition {{ $routeName === 'community' ? 'border-emerald-500 text-zinc-950 dark:text-white' : 'border-transparent text-zinc-500 hover:text-emerald-700 dark:text-[#8ea39a] dark:hover:text-emerald-300' }}">{{ $label }}</a>
            @endforeach
        </div>
    </nav>

    <main class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-8">
                <section class="rounded-3xl border border-zinc-200 bg-white p-6 sm:p-8 dark:border-[#1d2a25] dark:bg-[#0b1511]">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div>
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Espaces de formation') }}</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight">{{ __('Des échanges liés à votre parcours') }}</h2>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Les discussions sont accessibles aux personnes inscrites à la formation concernée et à ses formateurs.') }}</p>
                        </div>
                        <a href="{{ route('formations.index') }}" wire:navigate class="shrink-0 text-sm font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Voir les formations →') }}</a>
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        @forelse ($this->formations as $formation)
                            <a wire:key="community-formation-{{ $formation->getKey() }}" href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="group flex items-start gap-4 rounded-2xl border border-zinc-200 p-4 transition hover:border-emerald-500/60 hover:bg-emerald-50/40 dark:border-[#23332c] dark:hover:border-emerald-500/40 dark:hover:bg-emerald-950/20">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-50 font-mono text-lg text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">↗</span>
                                <span class="min-w-0"><span class="block font-semibold text-zinc-900 group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $formation->title }}</span><span class="mt-1 block text-sm text-zinc-600 dark:text-[#91a69d]">{{ $formation->delivery_mode_label }}{{ filled($formation->subtitle) ? ' · '.$formation->subtitle : '' }}</span></span>
                            </a>
                        @empty
                            <div class="rounded-2xl border border-dashed border-zinc-300 p-5 text-sm text-zinc-600 dark:border-[#31443b] dark:text-[#91a69d] sm:col-span-2">{{ __('Aucune formation publiée pour le moment. Revenez bientôt découvrir les prochains espaces d’échange.') }}</div>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-3xl border border-emerald-800/20 bg-emerald-50 p-6 sm:p-8 dark:border-emerald-500/20 dark:bg-[#0c1913]">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Questions-réponses') }}</p>
                            <h2 class="mt-2 text-2xl font-semibold tracking-tight">Une question sur un module&nbsp;?</h2>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Retrouvez vos échanges, demandez une précision et marquez une réponse comme solution lorsque votre question est résolue.') }}</p>
                        </div>
                        @auth
                            <a href="{{ route('questions.index') }}" wire:navigate class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 font-semibold text-white transition hover:bg-emerald-700">{{ __('Accéder aux échanges →') }}</a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 font-semibold text-white transition hover:bg-emerald-700">{{ __('Se connecter →') }}</a>
                        @endauth
                    </div>
                </section>
            </div>

            <aside class="space-y-5">
                <section id="regles" class="scroll-mt-24 rounded-3xl border border-zinc-200 bg-white p-6 dark:border-[#1d2a25] dark:bg-[#0b1511]">
                    <h2 class="text-xl font-semibold">{{ __('Règles de la communauté') }}</h2>
                    <ol class="mt-5 space-y-5">
                        @foreach ([['Cherchez avant de poster', 'Une question similaire a peut-être déjà une réponse.'], ['Donnez du contexte', 'Précisez le module, votre code et ce que vous avez essayé.'], ['Restez bienveillant', 'Chacun apprend à son rythme.'], ['Protégez vos données', 'Ne partagez jamais de mots de passe ni de clés.']] as [$title, $description])
                            <li class="flex gap-3"><span class="grid size-8 shrink-0 place-items-center rounded-full border border-emerald-700/30 bg-emerald-50 font-mono text-sm font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-950/50 dark:text-emerald-300">{{ $loop->iteration }}</span><div><h3 class="font-semibold">{{ $title }}</h3><p class="mt-1 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ $description }}</p></div></li>
                        @endforeach
                    </ol>
                </section>

                <section class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-[#1d2a25] dark:bg-[#0b1511]">
                    <span class="grid size-11 place-items-center rounded-xl bg-emerald-50 text-xl text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300" aria-hidden="true">?</span>
                    <h2 class="mt-4 text-lg font-semibold">Besoin d’une réponse officielle&nbsp;?</h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Pour un souci de compte, d’accès ou de paiement, écrivez au support.') }}</p>
                    <a href="{{ route('support') }}" wire:navigate class="mt-4 inline-flex font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Contacter le support →') }}</a>
                </section>

                <a href="{{ route('learners.index') }}" wire:navigate class="block rounded-3xl border border-zinc-200 bg-white p-6 transition hover:border-emerald-500/50 dark:border-[#1d2a25] dark:bg-[#0b1511] dark:hover:border-emerald-500/40">
                    <h2 class="font-semibold">{{ __('Découvrir les apprenants') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-[#91a69d]">{{ __('Parcourez les profils que les membres ont choisi de rendre publics.') }}</p>
                    <span class="mt-4 inline-flex font-semibold text-emerald-700 dark:text-emerald-400">{{ __('Voir les profils →') }}</span>
                </a>
            </aside>
        </div>
    </main>
</div>
