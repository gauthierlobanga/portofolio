@props(['stats' => [], 'about' => null])

@php
    $projectTitle = $about?->project_hero_title ?: $about?->project_banner_title ?: 'Galerie de projets';
    $projectSubtitle =
        $about?->project_hero_subtitle ?:
        $about?->project_banner_subtitle ?:
        'Un aperçu des projets, des idées et du travail réalisés sur le terrain.';
    $projectBadge = $about?->project_hero_badge ?: 'Réalisations';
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

            <div class="relative mx-auto h-64 w-full max-w-xl lg:col-span-5 lg:h-80" aria-hidden="true">
                <div
                    class="absolute inset-x-4 bottom-3 top-5 rotate-[-5deg] rounded-[2rem] border border-emerald-950/10 bg-white/70 p-3 shadow-2xl shadow-emerald-950/10 backdrop-blur-sm dark:border-white/10 dark:bg-zinc-900/70 dark:shadow-black/30">
                    <div
                        class="flex h-full flex-col overflow-hidden rounded-[1.35rem] border border-slate-200/80 bg-white dark:border-zinc-700 dark:bg-zinc-950">
                        <div
                            class="flex h-9 items-center gap-1.5 border-b border-slate-200/80 px-4 dark:border-zinc-800">
                            <span class="size-2 rounded-full bg-slate-300 dark:bg-zinc-700"></span>
                            <span class="size-2 rounded-full bg-slate-300 dark:bg-zinc-700"></span>
                            <span class="size-2 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                            <span class="ml-auto h-1.5 w-16 rounded-full bg-slate-100 dark:bg-zinc-800"></span>
                        </div>
                        <div class="grid flex-1 grid-cols-[1.25fr_.75fr] gap-3 p-3 sm:p-4">
                            <div
                                class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-200 via-teal-100 to-slate-100 dark:from-emerald-950 dark:via-teal-950 dark:to-zinc-900">
                                <div
                                    class="absolute -right-7 -top-8 size-36 rounded-full border border-emerald-900/15 dark:border-emerald-200/15">
                                </div>
                                <div
                                    class="absolute -right-1 top-5 size-24 rounded-full border border-emerald-900/20 dark:border-emerald-200/20">
                                </div>
                                <div
                                    class="absolute inset-x-3 bottom-3 h-1/3 rounded-lg border border-white/70 bg-white/45 backdrop-blur-sm dark:border-white/10 dark:bg-black/20">
                                </div>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                <div
                                    class="h-[48%] rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                                    <div class="h-2 w-2/3 rounded-full bg-emerald-700/70 dark:bg-emerald-400/70"></div>
                                    <div class="mt-3 h-1.5 w-full rounded-full bg-slate-200 dark:bg-zinc-700"></div>
                                    <div class="mt-1.5 h-1.5 w-3/4 rounded-full bg-slate-200 dark:bg-zinc-700"></div>
                                </div>
                                <div
                                    class="flex flex-1 items-end rounded-xl border border-slate-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900">
                                    <div class="flex w-full items-end gap-1.5">
                                        <span class="h-6 flex-1 rounded-t bg-emerald-200 dark:bg-emerald-900"></span>
                                        <span class="h-10 flex-1 rounded-t bg-emerald-400 dark:bg-emerald-700"></span>
                                        <span class="h-8 flex-1 rounded-t bg-emerald-300 dark:bg-emerald-800"></span>
                                        <span class="h-12 flex-1 rounded-t bg-emerald-700 dark:bg-emerald-400"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div
                    class="absolute -bottom-1 right-0 flex items-center gap-3 rounded-2xl border border-emerald-900/10 bg-white px-4 py-3 shadow-xl shadow-emerald-950/10 dark:border-white/10 dark:bg-zinc-900 dark:shadow-black/30">
                    <span
                        class="grid size-9 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300"><flux:icon.rectangle-stack
                            class="size-5" /></span>
                    <span
                        class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-600 dark:text-slate-300">{{ __('Idées
                        en action') }}</span>
                </div>
            </div>
        </div>
    </div>
</section>
