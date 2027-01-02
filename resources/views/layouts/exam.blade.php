<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="site-theme min-h-dvh bg-[#f4faf8] text-[#0b1f1a] antialiased dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    <header class="border-b border-emerald-950/10 bg-white dark:border-white/10 dark:bg-[#0c1815]">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <span class="inline-flex items-center gap-2 font-semibold">
                <flux:icon.shield-check class="size-5 text-emerald-700 dark:text-emerald-300" />
                GauDev · {{ __('Session d’examen') }}
            </span>
            <x-theme-toggle />
        </div>
    </header>
    <main id="main-content" tabindex="-1">{{ $slot }}</main>
    @fluxScripts
    @livewireScriptConfig
</body>
</html>
