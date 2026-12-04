<div data-no-global-animations class="mx-auto grid w-full max-w-6xl items-start gap-6 px-4 py-8 sm:px-6 sm:py-10 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8 lg:px-8">
    <aside class="rounded-2xl border border-zinc-200 bg-zinc-50/80 p-3 dark:border-zinc-800 dark:bg-zinc-900/70">
        <p class="px-3 pb-2 pt-2 text-xs font-semibold uppercase tracking-[0.16em] text-zinc-500 dark:text-zinc-400">{{ __('Compte') }}</p>

        <flux:navlist aria-label="{{ __('Navigation des paramètres') }}" class="grid grid-cols-2 gap-1.5 md:grid-cols-1">
            <flux:navlist.item :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate icon="user">
                {{ __('Profil') }}
            </flux:navlist.item>

            <flux:navlist.item :href="route('security.edit')" :current="request()->routeIs('security.edit')" wire:navigate icon="shield-check">
                {{ __('Sécurité') }}
            </flux:navlist.item>

            <flux:navlist.item :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')" wire:navigate icon="paint-brush">
                {{ __('Apparence') }}
            </flux:navlist.item>

            <flux:navlist.item :href="route('formations.suivi')" :current="request()->routeIs('formations.suivi')" wire:navigate icon="academic-cap" class="col-span-2 md:col-span-1">
                {{ __('Mes formations') }}
            </flux:navlist.item>
        </flux:navlist>
    </aside>

    <section class="min-w-0 overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <header class="border-b border-zinc-200 bg-zinc-50/70 px-5 py-6 dark:border-zinc-800 dark:bg-zinc-950/50 sm:px-8 sm:py-7">
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $heading ?? '' }}</h1>
            @if (isset($subheading) && $subheading)
                <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $subheading }}</p>
            @endif
        </header>

        <div class="px-5 py-6 sm:px-8 sm:py-8">
            <div class="w-full max-w-2xl">
                {{ $slot }}
            </div>
        </div>
    </section>
</div>
