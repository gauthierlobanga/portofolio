<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="site-theme min-h-dvh bg-[#f4faf8] text-[#14231c] antialiased dark:bg-[#06100d] dark:text-zinc-100">
    <header class="mx-auto flex w-full max-w-[90rem] items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-10">
        <a href="{{ route('home') }}" aria-label="{{ config('app.name') }} · {{ __('Accueil') }}" wire:navigate
            class="inline-flex items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
            <x-app-logo variant="navbar" intro="none" class="max-w-40 sm:max-w-48" />
        </a>
        <div class="flex items-center gap-2">
            <x-language-switcher />
            <flux:tooltip content="{{ __('Changer le thème') }}">
                <button type="button" x-data x-on:click="$flux.dark = !$flux.dark"
                    aria-label="{{ __('Changer le thème') }}"
                    class="grid size-10 place-items-center rounded-sm border border-[#d7e5dc] bg-white text-[#40594d] dark:border-white/[0.09] dark:bg-[#0c1913] dark:text-zinc-200">
                    <flux:icon.sun x-show="$flux.dark" class="size-4" aria-hidden="true" />
                    <flux:icon.moon x-show="!$flux.dark" class="size-4" aria-hidden="true" />
                </button>
            </flux:tooltip>
        </div>
    </header>

    <main
        class="mx-auto grid min-h-[calc(100dvh-5rem)] w-full max-w-[90rem] gap-4 px-4 pb-8 sm:px-6 lg:grid-cols-2 lg:gap-6 lg:px-10">
        <aside
            class="relative hidden flex-col justify-between overflow-hidden rounded-sm border border-[#d7e5dc] bg-[#eaf5ef] p-8 lg:flex xl:p-12 dark:border-white/[0.08] dark:bg-[#0c1913]">
            <div aria-hidden="true"
                class="pointer-events-none absolute -right-24 -top-24 size-[28rem] rounded-full border border-emerald-700/[0.09] dark:border-emerald-300/[0.08]">
            </div>
            <div
                class="relative inline-flex w-fit items-center gap-2 rounded-sm border border-emerald-700/15 bg-white/70 px-3 py-2 text-xs font-semibold text-emerald-900 dark:border-emerald-300/15 dark:bg-white/[0.04] dark:text-emerald-200">
                <flux:icon.sparkles class="size-4" aria-hidden="true" />
                {{ __('Communauté d’apprentissage GauDev') }}
            </div>

            @php
                [$message, $author] = str(Illuminate\Foundation\Inspiring::quotes()->random())->explode('-');
            @endphp

            <figure
                class="relative z-10 mt-auto max-w-xl border-l-2 border-emerald-600/50 pl-5 dark:border-emerald-400/50">
                <blockquote class="font-heading text-2xl font-medium leading-snug text-[#14231c] dark:text-white">
                    &ldquo;{{ trim($message) }}&rdquo;</blockquote>
                <figcaption class="mt-3 text-sm font-semibold text-emerald-800 dark:text-emerald-300">
                    {{ trim($author) }}</figcaption>
                <div class="mt-8 text-xs text-[#718178] dark:text-zinc-500">
                    @include('pages.auth._company-footer')
                </div>
            </figure>
        </aside>

        <section
            class="flex min-w-0 items-center justify-center rounded-sm border border-[#d7e5dc] bg-white p-5 shadow-sm shadow-emerald-950/[0.03] sm:p-8 lg:p-10 dark:border-white/[0.08] dark:bg-[#0c1913]">
            <div class="w-full max-w-md">
                {{ $slot }}
            </div>
        </section>
    </main>

    @persist('toast')
        <flux:toast.group position="top center">
            <flux:toast class="w-[min(84vw,40rem)]! max-w-[min(84vw,40rem)]! rounded-none!" />
        </flux:toast.group>
    @endpersist

    @fluxScripts
    @livewireScriptConfig
</body>

</html>
