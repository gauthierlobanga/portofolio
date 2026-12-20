@props(['about' => null])

@php
    $projectTitle = $about?->project_hero_title ?: 'Des projets qui donnent vie aux idées.';
    $projectSubtitle =
        $about?->project_hero_subtitle ?:
        'Explorez les réalisations de la communauté GauDev, des interfaces web aux applications complètes.';
    $projectBadge = $about?->project_hero_badge ?: 'Projets GauDev';
    $projectWords = preg_split('/\s+/u', trim($projectTitle)) ?: [];
    $projectAccent = count($projectWords) > 1 ? array_pop($projectWords) : null;
@endphp

<section
    class="site-editorial-hero relative isolate overflow-hidden border-b border-emerald-950/10 bg-[#f4faf7] dark:border-zinc-800 dark:bg-[#06100d]">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div
            class="absolute inset-0 opacity-60 [background-image:linear-gradient(rgba(15,23,42,.045)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.045)_1px,transparent_1px)] [background-size:56px_56px] dark:opacity-30 dark:[background-image:linear-gradient(rgba(148,163,184,.08)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.08)_1px,transparent_1px)]">
        </div>
        <div
            class="absolute -right-44 top-1/2 size-[38rem] -translate-y-1/2 rounded-full border border-emerald-900/10 dark:border-emerald-300/10">
        </div>
        <div
            class="absolute -right-12 top-1/2 size-[24rem] -translate-y-1/2 rounded-full border border-emerald-700/20 dark:border-emerald-400/20">
        </div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-5 pb-14 pt-8 sm:px-8 sm:pb-20 sm:pt-10 lg:px-10 lg:pb-24">
        <nav aria-label="{{ __('Fil d’Ariane') }}"
            class="mb-10 flex items-center gap-3 text-sm text-slate-600 dark:text-slate-400 sm:mb-14">
            <a href="{{ route('home') }}" wire:navigate
                class="hover:text-emerald-800 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page" class="font-medium text-slate-900 dark:text-slate-100">{{ __('Réalisations') }}</span>
        </nav>

        <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-8">
            <div class="max-w-3xl lg:col-span-7">
                <p class="site-eyebrow mb-5">{{ $projectBadge }}</p>
                <h1
                    class="max-w-4xl text-pretty text-4xl font-bold leading-[1.08] tracking-tight text-slate-950 sm:text-5xl lg:text-6xl xl:text-7xl dark:text-white">
                    @if ($projectAccent)
                        {{ implode(' ', $projectWords) }} <span
                            class="text-emerald-800 dark:text-emerald-400">{{ $projectAccent }}</span>
                    @else
                        <span class="text-emerald-800 dark:text-emerald-400">{{ $projectTitle }}</span>
                    @endif
                </h1>
                <p
                    class="mt-6 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">
                    {{ $projectSubtitle }}</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="#scroll-to-reference" class="site-button-primary">{{ __('Parcourir les projets') }}
                        <flux:icon.arrow-down class="size-4" /></a>
                    <a href="{{ route('contact') }}" wire:navigate class="site-button-secondary">{{ __('Parler de votre
                        projet') }}</a>
                </div>
            </div>

            <x-index-hero-visual type="projects" class="lg:col-span-5" />
        </div>
    </div>
</section>
