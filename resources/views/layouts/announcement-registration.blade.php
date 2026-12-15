<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
    <title>{{ $title ?? 'Réserver une place' }} · {{ config('app.name') }}</title>
</head>

<body class="site-theme announcement-registration no-animate min-h-dvh bg-[#f4faf8] font-sans text-[#0b1f1a] antialiased dark:bg-[#06100d] dark:text-zinc-100">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-emerald-500 focus:px-4 focus:py-3 focus:font-semibold focus:text-black">
        {{ __('Aller au contenu') }}
    </a>

    <header class="sticky top-0 z-20 border-b border-emerald-950/[0.06] bg-white/90 backdrop-blur-md dark:border-white/[0.06] dark:bg-[#07110d]/90">
        <div class="mx-auto flex h-16 w-full max-w-[90rem] items-center justify-between gap-4 px-4 sm:px-6 lg:px-10">
            <div class="flex min-w-0 items-center gap-4">
                <a href="{{ route('home') }}" aria-label="{{ config('app.name') }} · Accueil" class="inline-flex min-w-0 items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                    <x-app-logo class="max-w-36 sm:max-w-44" />
                </a>
                <span aria-hidden="true" class="hidden h-5 w-px bg-emerald-950/[0.06] dark:bg-white/[0.06] md:block"></span>
                <span class="hidden items-center gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.14em] text-[#5c7268] dark:text-zinc-400 md:inline-flex">
                    <flux:icon.shield-check class="size-4 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                    {{ __('Guichet sécurisé') }}
                </span>
            </div>

            <nav aria-label="{{ __('Navigation de l’événement') }}" class="hidden items-center gap-5 text-sm font-medium text-[#4a6258] sm:flex dark:text-zinc-300">
                <x-language-switcher />
                <flux:tooltip content="{{ __('Changer le thème') }}">
                    <button type="button" x-data aria-label="{{ __('Changer le thème') }}" x-on:click="$flux.dark = !$flux.dark"
                        x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
                        x-bind:aria-pressed="$flux.dark"
                        class="inline-flex size-10 items-center justify-center rounded-sm border border-emerald-950/[0.08] bg-white text-[#40594d] transition hover:border-emerald-600/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#0b1813] dark:text-zinc-200 dark:hover:border-emerald-400/30 dark:focus-visible:ring-emerald-400">
                        <flux:icon.sun class="size-4.5 dark:hidden" />
                        <flux:icon.moon class="hidden size-4.5 dark:block" />
                    </button>
                </flux:tooltip>

                @if (request()->routeIs('announcements.registration.complete'))
                    <a href="{{ session('announcement-registration-ticket.announcement.url') ?: route('home') }}" class="inline-flex min-h-10 items-center justify-center rounded-sm bg-emerald-700 px-4 text-xs font-semibold uppercase tracking-[0.08em] text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Voir l’événement') }}</a>
                @else
                    <a href="#programme" class="transition hover:text-[#10251d] focus-visible:text-[#10251d] dark:hover:text-white dark:focus-visible:text-white">{{ __('L’événement') }}</a>
                    <a href="#reservation" class="transition hover:text-[#10251d] focus-visible:text-[#10251d] dark:hover:text-white dark:focus-visible:text-white">{{ __('Inscription') }}</a>
                    <a href="#reservation" class="inline-flex min-h-10 items-center justify-center rounded-sm bg-emerald-700 px-4 text-xs font-semibold uppercase tracking-[0.08em] text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Réserver ma place') }}</a>
                @endif
            </nav>

            <div class="flex shrink-0 items-center gap-2 sm:hidden">
                <x-language-switcher />
                <flux:tooltip content="{{ __('Changer le thème') }}">
                    <button type="button" x-data aria-label="{{ __('Changer le thème') }}" x-on:click="$flux.dark = !$flux.dark"
                        x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
                        x-bind:aria-pressed="$flux.dark"
                        class="inline-flex size-9 items-center justify-center rounded-sm border border-emerald-950/[0.08] bg-white text-[#40594d] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#0b1813] dark:text-zinc-200">
                        <flux:icon.sun class="size-4 dark:hidden" />
                        <flux:icon.moon class="hidden size-4 dark:block" />
                    </button>
                </flux:tooltip>

                @if (request()->routeIs('announcements.registration.complete'))
                    <a href="{{ session('announcement-registration-ticket.announcement.url') ?: route('home') }}" class="inline-flex min-h-9 items-center justify-center rounded-sm bg-emerald-700 px-3 text-xs font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016]">{{ __('Voir l’événement') }}</a>
                @else
                    <a href="#reservation" class="inline-flex min-h-9 items-center justify-center rounded-sm bg-emerald-700 px-3 text-xs font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-[#042016]">{{ __('Réserver') }}</a>
                @endif
            </div>
        </div>
    </header>

    <div id="contenu">{{ $slot }}</div>

    <footer class="border-t border-emerald-950/[0.06] bg-white/60 dark:border-white/[0.06] dark:bg-[#060f0b]">
        <div class="mx-auto flex w-full max-w-[90rem] flex-col gap-2 px-4 py-5 font-mono text-xs text-[#61746a] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-10 dark:text-zinc-500">
            <span>{{ config('app.name') }} · {{ __('Événement spécial') }}</span>
            <span>{{ __('Inscription protégée · Paiement vérifié avant l’accès') }}</span>
        </div>
    </footer>

    @fluxScripts
    @livewireScriptConfig
</body>

</html>
