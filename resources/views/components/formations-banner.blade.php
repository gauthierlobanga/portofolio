@props(['about' => null])

<section
    class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div
            class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]">
        </div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 sm:pb-16 sm:pt-10 lg:px-8">
        <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
            <a href="{{ route('home') }}" wire:navigate
                class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
            <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
            <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Formations') }}</span>
        </nav>

        <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
            <div class="max-w-3xl lg:col-span-7">
                <span
                    class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                    <flux:icon.academic-cap class="size-3.5" aria-hidden="true" />
                    {{ __('Catalogue de formations') }}
                </span>

                <h1
                    class="mt-4 max-w-3xl text-pretty text-3xl font-bold leading-[1.08] tracking-tight text-[#0b1f1a] dark:text-white sm:text-5xl">
                    @if (filled($about?->formation_banner_title))
                        {{ $about->formation_banner_title }}
                    @else
                        {{ __('Apprenez l’informatique,') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('pas à pas.') }}</span>
                    @endif
                </h1>

                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9] sm:text-base">
                    {{ $about?->formation_banner_subtitle ?: __('Des parcours structurés, de la théorie à la pratique, pour passer de débutant à développeur autonome avec des projets corrigés.') }}
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    <a href="#formations-list"
                        class="group inline-flex h-10 items-center gap-2 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                        {{ __('Parcourir le catalogue') }}
                        <flux:icon.arrow-right class="size-3.5 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                    </a>
                    @guest
                        <a href="{{ route('login') }}" wire:navigate
                            class="inline-flex h-10 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:text-emerald-300">
                            {{ __('Se connecter') }}
                        </a>
                    @else
                        <a href="{{ route('formations.suivi') }}" wire:navigate
                            class="inline-flex h-10 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:text-emerald-300">
                            <flux:icon.chart-bar class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ __('Mon parcours') }}
                        </a>
                    @endguest
                </div>
            </div>

            <x-editorial-hero-art class="lg:col-span-5">
                <flux:icon.code-bracket class="size-4" />
            </x-editorial-hero-art>
        </div>
    </div>
</section>
