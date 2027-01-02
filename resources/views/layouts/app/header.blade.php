<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="site-theme app-shell min-h-screen bg-white dark:bg-zinc-900"
    @auth data-authenticated-user-id="{{ auth()->id() }}"
        data-pusher-beams-instance-id="{{ config('services.pusher_beams.instance_id') }}"
        data-push-enabled="{{ data_get((array) auth()->user()->getPreference('notification_channels', []), (auth()->user()->canAccessTrainerDashboard() ? 'trainer' : 'learner').'.push_reminders', false) ? 'true' : 'false' }}"
        data-instance-id="{{ config('services.pusher_beams.instance_id') }}"
        data-user-id="{{ auth()->id() }}"
        data-auth-url="{{ route('notifications.push.beams-auth') }}" @endauth>
    <a class="skip-link" href="#main-content">{{ __('Passer au contenu principal') }}</a>
    <flux:header container
        class="site-header border-b border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 [&>div]:max-w-[90rem] [&>div]:px-4 sm:[&>div]:px-5 lg:[&>div]:px-6">
        <flux:sidebar.toggle variant="ghost" class="lg:hidden mr-4 hover:bg-emerald-50! dark:hover:bg-emerald-900/20!"
            icon="bars-3" inset="left" />
        <a href="{{ route('home') }}" wire:navigate @if (request()->routeIs('home')) aria-current="page" @endif
            class="hidden lg:inline-flex shrink-0 group items-center gap-3 py-1.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50
          focus-visible:ring-offset-2 dark:focus-visible:ring-offset-zinc-900">
            <x-app-logo :animated="true" intro="none" class="max-lg:max-w-28" />
        </a>

        <flux:navbar class="-mb-px max-lg:hidden lg:ml-4 xl:ml-8 max-xl:gap-0">
            <flux:navbar.item :href="route('services.index')" :current="request()->routeIs('services.*')"
                aria-label="{{ __('Services') }}" title="{{ __('Services') }}"
                icon="briefcase" wire:navigate
                class="max-xl:!px-2 !text-zinc-600 hover:!bg-emerald-50 hover:!text-emerald-600 dark:!text-zinc-400 dark:hover:!bg-emerald-900/20 dark:hover:!text-emerald-400 !transition !duration-200 !rounded-lg">
                <span class="max-xl:hidden">{{ __('Services') }}</span>
            </flux:navbar.item>
            <flux:navbar.item :href="route('projects.index')" :current="request()->routeIs('projects.*')"
                aria-label="{{ __('Projets') }}" title="{{ __('Projets') }}"
                icon="rectangle-stack" wire:navigate
                class="max-xl:!px-2 !text-zinc-600 hover:!bg-emerald-50 hover:!text-emerald-600 dark:!text-zinc-400 dark:hover:!bg-emerald-900/20 dark:hover:!text-emerald-400 !transition !duration-200 !rounded-lg">
                <span class="max-xl:hidden">{{ __('Projets') }}</span>
            </flux:navbar.item>
            <flux:navbar.item :href="route('formations.index')" :current="request()->routeIs('formations.index')"
                aria-label="{{ __('Formations') }}" title="{{ __('Formations') }}"
                icon="academic-cap" wire:navigate
                class="max-xl:!px-2 !text-zinc-600 hover:!bg-emerald-50 hover:!text-emerald-600 dark:!text-zinc-400 dark:hover:!bg-emerald-900/20 dark:hover:!text-emerald-400 !transition !duration-200 !rounded-lg">
                <span class="max-xl:hidden">{{ __('Formations') }}</span>
            </flux:navbar.item>
            <flux:navbar.item :href="route('concours.index')" :current="request()->routeIs('concours.*')"
                aria-label="{{ __('Concours') }}" title="{{ __('Concours') }}" icon="trophy"
                wire:navigate
                class="max-xl:!px-2 !text-zinc-600 hover:!bg-emerald-50 hover:!text-emerald-600 dark:!text-zinc-400 dark:hover:!bg-emerald-900/20 dark:hover:!text-emerald-400 !transition !duration-200 !rounded-lg">
                <span class="max-xl:hidden">{{ __('Concours') }}</span>
            </flux:navbar.item>
            <a href="{{ route('premium.index') }}" wire:navigate
                @if (request()->routeIs('premium.*')) aria-current="page" @endif
                aria-label="{{ __('Premium') }}" title="{{ __('Premium') }}"
                class="group relative mx-1 inline-flex h-8 shrink-0 items-center gap-1.5 overflow-hidden rounded-full border border-emerald-500/30 bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-500 px-3.5 max-xl:mx-0 max-xl:px-2 text-sm font-semibold leading-none whitespace-nowrap text-white shadow-sm shadow-emerald-600/25 transition-all duration-300 hover:-translate-y-px hover:shadow-md hover:shadow-emerald-500/35 hover:brightness-105 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-emerald-400/40 dark:from-emerald-500/25 dark:via-teal-500/20 dark:to-amber-500/20 dark:text-emerald-100 dark:shadow-[0_0_18px_-4px_rgba(16,185,129,0.45)] dark:hover:border-amber-300/60 dark:hover:from-emerald-500/35 dark:hover:via-teal-500/30 dark:hover:to-amber-500/25 dark:hover:text-white dark:hover:shadow-[0_0_22px_-3px_rgba(251,191,36,0.35)] dark:focus-visible:ring-offset-zinc-900 @if (request()->routeIs('premium.*')) ring-2 ring-amber-400/75 ring-offset-2 ring-offset-white dark:ring-amber-300/70 dark:ring-offset-[#0b1713] @endif">
                <span aria-hidden="true"
                    class="pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/25 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full motion-reduce:hidden"></span>
                <flux:icon.sparkles variant="mini"
                    class="relative size-4 shrink-0 text-amber-300 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-12 motion-reduce:transition-none" />
                <span class="relative max-xl:hidden">{{ __('Premium') }}</span>
            </a>
            <flux:navbar.item :href="route('posts.index')" :current="request()->routeIs('posts.index')"
                aria-label="{{ __('Blog') }}" title="{{ __('Blog') }}" icon="newspaper"
                wire:navigate
                class="max-xl:!px-2 text-zinc-600! hover:!bg-emerald-50 hover:!text-emerald-600 dark:!text-zinc-400 dark:hover:!bg-emerald-900/20 dark:hover:!text-emerald-400 !transition !duration-200 !rounded-lg">
                <span class="max-xl:hidden">{{ __('Blog') }}</span>
            </flux:navbar.item>
            <flux:navbar.item :href="route('help.center')"
                :current="request()->routeIs('help.center', 'faq', 'support', 'community')" icon="question-mark-circle"
                aria-label="{{ __('Aide') }}" title="{{ __('Aide') }}"
                wire:navigate
                class="max-xl:!px-2 !text-zinc-600 hover:!bg-emerald-50 hover:!text-emerald-600 dark:!text-zinc-400 dark:hover:!bg-emerald-900/20 dark:hover:!text-emerald-400 !transition !duration-200 !rounded-lg">
                <span class="max-xl:hidden">{{ __('Aide') }}</span>
            </flux:navbar.item>
        </flux:navbar>

        <flux:spacer />

        <flux:navbar class="me-0 gap-2 sm:gap-3">
            <div class="flex items-center gap-1.5 sm:gap-3">
                <a href="{{ route('search') }}" wire:navigate aria-label="{{ __('Rechercher sur le site') }}"
                    class="inline-flex size-10 items-center justify-center rounded-xl text-zinc-500 transition hover:bg-emerald-50 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:text-zinc-400 dark:hover:bg-emerald-950/50 dark:hover:text-emerald-300">
                    <flux:icon.magnifying-glass class="size-5" />
                </a>
                <div class="hidden xl:inline-flex">
                    <x-language-switcher />
                </div>
                <x-theme-toggle size="compact" variant="subtle" />
                <div class="relative hidden xl:block group/github" x-ref="header_introducing">
                    <a href="https://github.com/gauthierlobanga" target="_blank" rel="noopener noreferrer"
                        class="transition duration-300 delay-75 peer text-gray-600 dark:text-gray-400 opacity-80 group-hover/github:opacity-100 group-hover/github:text-gray-900 dark:group-hover/github:text-white motion-reduce:transition-none">
                        <div class="gsap-fadein">
                            <svg fill="currentColor" viewBox="0 0 24 24" class="h-6 w-6">
                                <path
                                    d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z" />
                            </svg>
                        </div>
                    </a>
                </div>
            </div>
            <flux:separator vertical variant="subtle" class="my-4 hidden xl:block" />
            @auth
                <x-desktop-user-menu />
            @else
                <a href="{{ route('login') }}" wire:navigate aria-label="{{ __('Se connecter') }}"
                    class="inline-flex xl:hidden size-10 items-center justify-center rounded-xl text-zinc-500 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-zinc-400 dark:hover:bg-emerald-950/50 dark:hover:text-emerald-300">
                    <flux:icon.user-circle class="size-5" />
                </a>
                <a href="{{ route('login') }}" wire:navigate
                    class="group hidden xl:inline-flex items-center gap-2 rounded border border-emerald-600 px-4 py-2 text-sm font-semibold text-emerald-600 transition-all duration-300
          hover:bg-emerald-50 hover:shadow
          dark:border-emerald-400 dark:text-emerald-400 dark:hover:bg-emerald-900/20">
                    <svg class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    {{ __('Se connecter') }}
                </a>
            @endauth
        </flux:navbar>
    </flux:header>
    <flux:sidebar collapsible="mobile" breakpoint="1024" persist="false"
        class="site-mobile-sidebar z-50! lg:hidden h-dvh max-h-dvh !overflow-hidden border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.header>
            <a href="{{ route('home') }}" wire:navigate
                class="group inline-flex items-center gap-3 rounded-lg py-1.5 transition duration-300 ease-out
                  hover:-translate-x-1 focus:outline-none">
                <x-app-logo :animated="true" intro="none" />
            </a>
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
            <flux:sidebar.group :heading="__('Navigation')">
                @php
                    $links = [
                        [
                            'route' => 'search',
                            'pattern' => 'search',
                            'label' => __('Recherche'),
                            'icon' => 'magnifying-glass',
                        ],
                        [
                            'route' => 'services.index',
                            'pattern' => 'services.*',
                            'label' => __('Services'),
                            'icon' => 'briefcase',
                        ],
                        [
                            'route' => 'projects.index',
                            'pattern' => 'projects.*',
                            'label' => __('Projets'),
                            'icon' => 'rectangle-stack',
                        ],
                        [
                            'route' => 'skill',
                            'pattern' => 'skill',
                            'label' => __('Compétences'),
                            'icon' => 'light-bulb',
                        ],
                        [
                            'route' => 'formations.index',
                            'pattern' => 'formations.*',
                            'label' => __('Formations'),
                            'icon' => 'academic-cap',
                        ],
                        [
                            'route' => 'concours.index',
                            'pattern' => 'concours.*',
                            'label' => __('Concours'),
                            'icon' => 'trophy',
                        ],
                        [
                            'route' => 'premium.index',
                            'pattern' => 'premium.*',
                            'label' => __('Premium'),
                            'icon' => 'sparkles',
                            'badge' => __('Pass'),
                        ],
                        [
                            'route' => 'posts.index',
                            'pattern' => 'posts.*',
                            'label' => __('Articles'),
                            'icon' => 'newspaper',
                        ],
                        [
                            'route' => 'assistant',
                            'pattern' => 'assistant',
                            'label' => __('Assistant'),
                            'icon' => 'chat-bubble-left-right',
                        ],
                        ['route' => 'gallery', 'pattern' => 'gallery', 'label' => __('Galerie'), 'icon' => 'photo'],
                        [
                            'route' => 'about',
                            'pattern' => 'about',
                            'label' => __('À propos'),
                            'icon' => 'information-circle',
                        ],
                        [
                            'route' => 'help.center',
                            'pattern' => 'help.center',
                            'label' => __('Centre d’aide'),
                            'icon' => 'lifebuoy',
                        ],
                        [
                            'route' => 'faq',
                            'pattern' => 'faq',
                            'label' => __('Questions fréquentes'),
                            'icon' => 'question-mark-circle',
                        ],
                        [
                            'route' => 'support',
                            'pattern' => 'support',
                            'label' => __('Support'),
                            'icon' => 'chat-bubble-left-right',
                        ],
                        [
                            'route' => 'community',
                            'pattern' => 'community',
                            'label' => __('Communauté'),
                            'icon' => 'user-group',
                        ],
                        [
                            'route' => 'work-with-us',
                            'pattern' => 'work-with-us',
                            'label' => __('Travaillons ensemble'),
                            'icon' => 'user-group',
                        ],
                        ['route' => 'contact', 'pattern' => 'contact', 'label' => __('Contact'), 'icon' => 'envelope'],
                    ];
                @endphp

                @foreach ($links as $link)
                    <flux:sidebar.item href="{{ route($link['route']) }}" :icon="$link['icon']"
                        :badge="$link['badge'] ?? null" badge:color="emerald"
                        :current="request()->routeIs($link['pattern'])" :accent="false" wire:navigate
                        class="!text-zinc-600 hover:!bg-emerald-50 hover:!text-emerald-700 dark:!text-zinc-300 dark:hover:!bg-emerald-900/20 dark:hover:!text-emerald-300 data-current:!bg-emerald-50 data-current:!text-emerald-700 dark:data-current:!bg-emerald-900/20 dark:data-current:!text-emerald-300 !transition-colors !duration-200 !rounded-lg">
                        {{ $link['label'] }}
                    </flux:sidebar.item>
                @endforeach
            </flux:sidebar.group>
        </flux:sidebar.nav>

        <flux:sidebar.nav
            class="shrink-0 border-t border-zinc-200 pt-3 pb-[calc(0.5rem+env(safe-area-inset-bottom))] dark:border-zinc-700">
            <flux:sidebar.group class="grid">
                @if ($settings->filament_language_switcher_enabled)
                    <div
                        class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200/70 bg-white/70 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-950/50 mb-2">
                        <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400">{{ __('Langue') }}</span>
                        <x-language-switcher />
                    </div>
                @endif
                @auth
                    <x-desktop-user-menu :show-name="true" />
                @else
                    <div class="flex flex-col gap-3">
                        {{-- Sélecteur de thème --}}
                        <flux:radio.group x-data variant="segmented" :accent="false" x-model="$flux.appearance"
                            class="border! border-emerald-200! rounded! bg-transparent! shadow-none!
               dark:border-emerald-800! dark:bg-transparent!
               [&>ui-radio]:text-zinc-500! [&>ui-radio]:hover:bg-emerald-50! [&>ui-radio]:hover:text-emerald-600!
               dark:[&>ui-radio]:text-zinc-400! dark:[&>ui-radio]:hover:bg-emerald-900/20! dark:[&>ui-radio]:hover:text-emerald-400!
               [&>ui-radio]:data-checked:bg-transparent! [&>ui-radio]:data-checked:text-emerald-600! dark:[&>ui-radio]:data-checked:text-emerald-400!
               [&>ui-radio]:data-checked:border-emerald-600! dark:[&>ui-radio]:data-checked:border-emerald-400!
               gap-0! p-0!">
                            <flux:radio value="light" icon="sun" class="border-0! shadow-none!" />
                            <flux:radio value="dark" icon="moon" class="border-0! shadow-none!" />
                            <flux:radio value="system" icon="computer-desktop" class="border-0! shadow-none!" />
                        </flux:radio.group>

                        <flux:sidebar.item href="{{ route('login') }}" icon="arrow-right-start-on-rectangle"
                            :accent="false"
                            class="text-zinc-600! hover:bg-emerald-50! hover:text-emerald-600! dark:text-zinc-400! dark:hover:bg-emerald-900/20! dark:hover:text-emerald-400! transition! duration-200! rounded-lg!">
                            {{ __('Se connecter') }}
                        </flux:sidebar.item>
                    </div>
                @endauth
            </flux:sidebar.group>
        </flux:sidebar.nav>
    </flux:sidebar>

    {{ $slot }}

    <livewire:footer.footer />

    <livewire:cookie-consent />
    @auth
        @if ($settings->canShowFloatingAssistantTo(auth()->user()))
            <livewire:assistant.floating-coach />
        @endif
    @endauth
    <livewire:scroll-to-top />

    @persist('toast')
        <flux:toast.group position="top center">
            <flux:toast class="w-[min(84vw,40rem)]! max-w-[min(84vw,40rem)]! rounded-none!" />
        </flux:toast.group>
    @endpersist

    @persist('gaudev-confirm-modal')
        <x-confirm-modal />
    @endpersist

    <x-pwa-status />

    @if (request()->routeIs('work-with-us'))
        @filamentScripts
    @endif
    @fluxScripts
    @livewireScriptConfig

    <script>
        // Désactiver les transitions lors du changement de thème pour éviter les effets de "flash" blanc
        document.addEventListener('DOMContentLoaded', () => {
            let isTransitioning = false;
            const observer = new MutationObserver((mutations) => {
                for (let mutation of mutations) {
                    if (mutation.attributeName === 'class' && !isTransitioning) {
                        const oldDark = mutation.oldValue ? mutation.oldValue.includes('dark') : false;
                        const newDark = document.documentElement.classList.contains('dark');

                        // Si la classe 'dark' a été ajoutée ou retirée
                        if (oldDark !== newDark) {
                            isTransitioning = true;
                            document.documentElement.classList.add('no-transition');

                            // Attendre un peu que le navigateur applique les nouvelles couleurs sans animation
                            setTimeout(() => {
                                document.documentElement.classList.remove('no-transition');
                                // Petite pause pour éviter de re-déclencher
                                setTimeout(() => {
                                    isTransitioning = false;
                                }, 10);
                            }, 50);
                        }
                    }
                }
            });
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
                attributeOldValue: true
            });
        });
    </script>
    @stack('scripts')
</body>

</html>
