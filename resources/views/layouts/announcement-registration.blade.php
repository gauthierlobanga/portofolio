<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
    <title>{{ $title ?? 'Réserver une place' }} · {{ config('app.name') }}</title>
</head>

<body class="announcement-registration no-animate min-h-dvh bg-[#f6faf8] font-sans text-[#14251d] dark:bg-[#050b09] dark:text-zinc-100">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-emerald-400 focus:px-4 focus:py-3 focus:font-semibold focus:text-black">
        {{ __('Aller au contenu') }}
    </a>

    <header class="relative z-10 border-b border-[#dce8e2] bg-white/90 dark:border-white/[0.08] dark:bg-[#050b09]/90">
        <div class="mx-auto flex min-h-[4.5rem] w-full max-w-[90rem] items-center justify-between gap-4 px-4 sm:min-h-20 sm:px-6 lg:px-10">
            <a href="{{ route('home') }}" aria-label="{{ config('app.name') }} · Accueil" class="inline-flex min-w-0 items-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                <x-app-logo class="max-w-36 sm:max-w-48" />
            </a>

            <nav aria-label="{{ __('Navigation de l’événement') }}" class="hidden items-center gap-6 text-sm font-semibold text-[#50655b] sm:flex">
                <x-language-switcher />

                @if (request()->routeIs('announcements.registration.complete'))
                    <a href="{{ session('announcement-registration-ticket.announcement.url') ?: route('home') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-600 px-5 font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Voir l’événement') }}</a>
                @else
                    <a href="#programme" class="hover:text-[#10251d] focus-visible:text-[#10251d] dark:text-zinc-400 dark:hover:text-white dark:focus-visible:text-white">{{ __('L’événement') }}</a>
                    <a href="#reservation" class="hover:text-[#10251d] focus-visible:text-[#10251d] dark:text-zinc-400 dark:hover:text-white dark:focus-visible:text-white">{{ __('Inscription') }}</a>
                    <flux:tooltip content="{{ __('Changer le thème') }}">
                        <button type="button" x-cloak x-data x-on:click="$flux.dark = !$flux.dark"
                            x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
                            class="inline-flex size-11 items-center justify-center rounded-xl border border-[#d7e3dc] bg-white text-[#40594d] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/10 dark:bg-[#0c1815] dark:text-zinc-200 dark:focus-visible:ring-emerald-400">
                            <flux:icon.sun x-show="!$flux.dark" class="size-5" />
                            <flux:icon.moon x-show="$flux.dark" class="size-5" />
                        </button>
                    </flux:tooltip>
                    <a href="#reservation" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-600 px-5 font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Réserver ma place') }}</a>
                @endif
            </nav>

            <div class="flex shrink-0 items-center gap-2 sm:hidden">
                <x-language-switcher />

                @if (request()->routeIs('announcements.registration.complete'))
                    <a href="{{ session('announcement-registration-ticket.announcement.url') ?: route('home') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-600 px-3.5 text-sm font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Voir l’événement') }}</a>
                @else
                    <flux:tooltip content="{{ __('Changer le thème') }}">
                        <button type="button" x-cloak x-data x-on:click="$flux.dark = !$flux.dark"
                            x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
                            class="inline-flex size-10 items-center justify-center rounded-lg border border-[#d7e3dc] bg-white text-[#40594d] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/10 dark:bg-[#0c1815] dark:text-zinc-200 dark:focus-visible:ring-emerald-400">
                            <flux:icon.sun x-show="!$flux.dark" class="size-4.5" />
                            <flux:icon.moon x-show="$flux.dark" class="size-4.5" />
                        </button>
                    </flux:tooltip>
                    <a href="#reservation" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-600 px-3.5 text-sm font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#042016] dark:hover:bg-emerald-400">{{ __('Réserver') }}</a>
                @endif
            </div>
        </div>
    </header>

    <div id="contenu">{{ $slot }}</div>

    <footer class="border-t border-[#dce8e2] dark:border-white/[0.08]">
        <div class="mx-auto flex w-full max-w-[90rem] flex-col gap-3 px-4 py-6 text-sm text-[#61746a] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-10 dark:text-zinc-500">
            <span>{{ config('app.name') }} · {{ __('Événement spécial') }}</span>
            <span>{{ __('Inscription protégée · Paiement vérifié avant l’accès') }}</span>
        </div>
    </footer>

    @fluxScripts
    @livewireScripts
</body>

</html>
