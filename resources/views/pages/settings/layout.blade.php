<div data-no-global-animations
    class="mx-auto grid w-full max-w-6xl items-start gap-6 px-4 py-8 sm:px-6 sm:py-10 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8 lg:px-8">
    <aside class="border-r border-zinc-200/70 bg-zinc-50/70 p-3 dark:border-zinc-800/70 dark:bg-zinc-900/60">
        <p class="px-3 pb-2 pt-2 text-xs font-semibold uppercase tracking-[0.16em] text-zinc-500 dark:text-zinc-400">
            {{ __('Compte') }}
        </p>

        <flux:navlist aria-label="{{ __('Navigation des paramètres') }}" class="grid grid-cols-2 gap-1.5 md:grid-cols-1">
            <flux:navlist.item :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate
                icon="user">
                {{ __('Profil') }}
            </flux:navlist.item>

            <flux:navlist.item :href="route('security.edit')" :current="request()->routeIs('security.edit')"
                wire:navigate icon="shield-check">
                {{ __('Sécurité') }}
            </flux:navlist.item>

            <flux:navlist.item :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')"
                wire:navigate icon="paint-brush">
                {{ __('Apparence') }}
            </flux:navlist.item>

            <flux:navlist.item :href="route('dashboard.favorites')" :current="request()->routeIs('dashboard.favorites')"
                wire:navigate icon="heart">
                {{ __('Mes favoris') }}
            </flux:navlist.item>

            <flux:navlist.item :href="route('dashboard.events')" :current="request()->routeIs('dashboard.events')"
                wire:navigate icon="calendar-days">
                {{ __('Mes événements') }}
            </flux:navlist.item>

            @if (auth()->user()?->canAccessLearningWorkspace())
                <flux:navlist.item :href="route('notifications')" :current="request()->routeIs('notifications')"
                    wire:navigate icon="bell" class="col-span-2 md:col-span-1">
                    {{ __('Notifications') }}
                </flux:navlist.item>
            @endif
        </flux:navlist>
    </aside>

    <section class="min-w-0 overflow-hidden bg-transparent shadow-none">
        <header class="border-b border-zinc-200/60 px-2 pb-5 pt-2 dark:border-zinc-800/60 sm:px-4">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $heading ?? '' }}</h1>
            @if (isset($subheading) && $subheading)
                <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $subheading }}</p>
            @endif
        </header>

        <div class="px-2 py-6 sm:px-4 sm:py-7">
            <div class="w-full max-w-2xl">
                {{ $slot }}
            </div>
        </div>
    </section>
</div>
