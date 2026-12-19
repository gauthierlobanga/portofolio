<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="site-theme min-h-dvh bg-[#f4faf8] text-[#14231c] antialiased dark:bg-[#06100d] dark:text-zinc-100">
    <header class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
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

    <main class="mx-auto flex min-h-[calc(100dvh-5rem)] w-full max-w-7xl items-center justify-center px-4 pb-8 sm:px-6">
        <section
            class="w-full max-w-xl rounded-sm border border-[#d7e5dc] bg-white p-5 shadow-sm shadow-emerald-950/[0.03] sm:p-8 dark:border-white/[0.08] dark:bg-[#0c1913]">
            <div class="flex flex-col gap-6">
                {{ $slot }}
            </div>
            <footer
                class="mt-6 border-t border-[#e4ece7] pt-4 text-center text-xs text-[#718178] dark:border-white/[0.08] dark:text-zinc-500">
                @include('pages.auth._company-footer')
            </footer>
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
