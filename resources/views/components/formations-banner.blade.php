@props(['about' => null])

<section
    class="relative isolate overflow-hidden border-b border-zinc-200 bg-slate-50 dark:border-zinc-800 dark:bg-zinc-950">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div
            class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-size-[48px_48px]">
        </div>
        <div class="absolute -right-48 -top-64 size-168 rounded-full border-[5rem] border-emerald-500/6"></div>
        <div
            class="absolute -right-20 top-1/2 hidden size-108 -translate-y-1/2 rounded-full border border-emerald-700/10 dark:border-emerald-300/10 lg:block">
        </div>
        <div
            class="absolute inset-0 bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.08),transparent_48%)] dark:bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.12),transparent_48%)]">
        </div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-5 pb-16 pt-12 sm:px-8 sm:pb-20 sm:pt-16 lg:px-12 lg:pb-24">
        <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-14 flex items-center gap-3 text-sm text-zinc-500 dark:text-zinc-400">
            <a href="{{ route('home') }}" wire:navigate
                class="transition hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page" class="font-medium text-zinc-900 dark:text-zinc-100">{{ __('Formations') }}</span>
        </nav>

        <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-8">
            <div class="max-w-3xl lg:col-span-7">
                <p
                    class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-400">
                    <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    {{ __('Formations') }}
                </p>

                <h1
                    class="mt-6 max-w-3xl text-pretty text-4xl font-bold leading-[1.08] tracking-tight text-zinc-950 dark:text-white sm:text-5xl lg:text-6xl">
                    @if (filled($about?->formation_banner_title))
                        {{ $about->formation_banner_title }}
                    @else
                        Apprenez l’informatique,<br><span class="text-emerald-700 dark:text-emerald-400">{{ __('pas à
                            pas.') }}</span>
                    @endif
                </h1>

                <p class="mt-6 max-w-2xl text-base leading-8 text-zinc-600 dark:text-zinc-300 sm:text-lg">
                    {{ $about?->formation_banner_subtitle ?: 'Des parcours structurés, de la théorie à la pratique, pour passer de débutant à développeur autonome.' }}
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a href="#formations-list"
                        class="group inline-flex min-h-12 items-center gap-3 rounded-xl bg-emerald-700 px-6 py-3 font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                        {{ __('Parcourir le catalogue') }}
                        <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('login') }}" wire:navigate
                        class="inline-flex min-h-12 items-center rounded-xl border border-zinc-200 bg-white px-6 py-3 font-semibold text-zinc-800 transition hover:border-emerald-400 hover:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:border-emerald-700 dark:hover:text-emerald-300">
                        {{ __('Se connecter') }}
                    </a>
                </div>
            </div>

            <x-editorial-hero-art class="lg:col-span-5">
                <svg class="size-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8 8-4 4 4 4m8-8 4 4-4 4m-3-13-2 18" />
                </svg>
            </x-editorial-hero-art>
        </div>
    </div>
</section>
