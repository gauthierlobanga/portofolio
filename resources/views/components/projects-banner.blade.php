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
                    class="site-public-hero-title max-w-4xl text-pretty font-bold tracking-tight text-slate-950 dark:text-white">
                    @if ($projectAccent)
                        {{ implode(' ', $projectWords) }} <span
                            class="text-emerald-800 dark:text-emerald-400">{{ $projectAccent }}</span>
                    @else
                        <span class="text-emerald-800 dark:text-emerald-400">{{ $projectTitle }}</span>
                    @endif
                </h1>
                <p
                    class="site-public-hero-subtitle mt-6 max-w-2xl text-slate-600 dark:text-slate-300">
                    {{ $projectSubtitle }}</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="#scroll-to-reference"
                        class="group inline-flex min-h-12 w-full items-center justify-center gap-3 rounded-xl border border-emerald-500/20 bg-emerald-700 px-5 text-sm font-semibold text-white shadow-[0_10px_24px_-16px_rgba(4,120,87,0.75)] transition duration-200 hover:-translate-y-0.5 hover:border-emerald-500/40 hover:bg-emerald-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-[#f4faf7] motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:bg-emerald-500 dark:text-[#06110d] dark:shadow-[0_10px_24px_-16px_rgba(52,211,153,0.65)] dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#06100d] sm:w-auto">
                        <span>{{ __('Parcourir les projets') }}</span>
                        <span class="grid size-7 place-items-center rounded-full bg-white/10 transition-colors group-hover:bg-white/15 dark:bg-black/10 dark:group-hover:bg-black/15">
                            <flux:icon.arrow-down class="size-4 transition-transform duration-200 group-hover:translate-y-0.5 motion-reduce:transition-none" aria-hidden="true" />
                        </span>
                    </a>
                    <a href="{{ route('contact') }}" wire:navigate
                        class="group inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-[#cfe3dc] bg-white/65 px-5 text-sm font-semibold text-[#214735] shadow-sm shadow-emerald-950/[0.03] backdrop-blur-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-700/30 hover:bg-white hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-[#f4faf7] motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-[#29483d] dark:bg-[#0d1b16]/75 dark:text-[#d5e7de] dark:hover:border-emerald-400/30 dark:hover:bg-[#12221b] dark:hover:text-emerald-300 dark:focus-visible:ring-offset-[#06100d] sm:w-auto">
                        <span>{{ __('Parler de votre projet') }}</span>
                        <flux:icon.arrow-up-right class="size-4 text-emerald-700/70 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 dark:text-emerald-300/80 motion-reduce:transition-none" aria-hidden="true" />
                    </a>
                </div>
            </div>

            <x-index-hero-visual type="projects" class="lg:col-span-5" />
        </div>
    </div>
</section>
