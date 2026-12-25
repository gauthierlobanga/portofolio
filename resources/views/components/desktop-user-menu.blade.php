{{-- resources/views/components/desktop-user-menu.blade.php --}}
@props(['showNameOnMobile' => false])

<flux:dropdown position="bottom" align="start">
    {{-- Déclencheur --}}
    <button type="button"
        aria-label="{{ __('Ouvrir le menu du profil') }}"
        @class([
            'group flex min-w-0 items-center gap-2 rounded-xl px-2 py-1.5 transition-colors duration-200 hover:bg-emerald-50/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40 dark:hover:bg-emerald-400/[0.06] dark:focus-visible:ring-emerald-400/40',
            'w-full justify-start px-3' => $showNameOnMobile,
        ])>
        {{-- Avatar --}}
        <flux:avatar
            :src="auth()->user()->hasMedia('avatar') ? auth()->user()->getFirstMediaUrl('avatar', 'thumb') : null"
            :name="auth()->user()->name" :initials="auth()->user()->initials()" size="sm" circle
            class="ring-1 ring-emerald-900/10 transition-all duration-200 group-hover:ring-emerald-500/35 dark:ring-white/[0.08] dark:group-hover:ring-emerald-300/35" />
        @if ($showNameOnMobile)
            <span class="min-w-0 flex-1 text-left lg:hidden">
                <span class="block truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ auth()->user()->name }}</span>
            </span>
        @endif
    </button>

    {{-- Menu déroulant --}}
    <flux:menu
        class="profile-menu mt-2 w-auto min-w-55 max-w-70 overflow-hidden rounded-md border border-emerald-950/[0.08] bg-white/95 shadow-2xl shadow-emerald-950/10 backdrop-blur-xl dark:border-white/[0.07] dark:bg-[#0b1713]/95 dark:shadow-black/30">
        {{-- En‑tête utilisateur --}}
        <div class="profile-menu__header flex items-center gap-3 border-b border-emerald-950/[0.07] bg-emerald-50/50 px-4 py-4 dark:border-white/[0.06] dark:bg-[#0b1713]">
            <flux:avatar
                :src="auth()->user()->hasMedia('avatar') ? auth()->user()->getFirstMediaUrl('avatar', 'thumb') : null"
                :name="auth()->user()->name" :initials="auth()->user()->initials()" size="lg" circle
                class="ring-2 ring-emerald-950/[0.04] dark:ring-emerald-200/[0.08]" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ auth()->user()->email }}</p>
                @if (auth()->user()?->hasRole('super_admin'))
                    <span
                        class="mt-1 inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-700 dark:bg-emerald-400/[0.09] dark:text-emerald-300">
                        {{ __('Administrateur') }}
                    </span>
                @endif
            </div>
        </div>

        <div aria-hidden="true" class="mx-3 h-px bg-emerald-950/[0.07] dark:bg-white/[0.06]"></div>

        {{-- Actions --}}
        <div class="profile-menu__actions py-1.5">
            @if (auth()->user()->canAccessLearningWorkspace())
                <livewire:notification-indicator />
            @endif

            @if (auth()->user()?->is_active && auth()->user()?->canAccessTrainerDashboard())
                <flux:menu.item
                    :href="auth()->user()->hasRole('super_admin') ? route('filament.admin.pages.portfolio-analytics') : route('trainer.portfolio-analytics')"
                    icon="chart-bar"
                    class="group flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-zinc-700 transition-all duration-200 hover:bg-emerald-50 hover:text-emerald-700 dark:text-zinc-300 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-400">
                    <span class="flex-1">{{ __('Vue en direct') }}</span>
                </flux:menu.item>
            @endif

            @if (auth()->user()?->hasRole('super_admin'))
                <flux:menu.item :href="route('filament.admin.pages.admin-dashboard')" icon="shield-check"
                    class="group flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-zinc-700 transition-all duration-200 hover:bg-emerald-50 hover:text-emerald-700 dark:text-zinc-300 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-400">
                    <span class="flex-1">{{ __('Administration') }}</span>
                    <flux:icon.arrow-right
                        class="size-4 text-emerald-400 opacity-0 transition-opacity group-hover:opacity-100" />
                </flux:menu.item>
            @endif

            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate
                class="group flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-zinc-700 transition-all duration-200 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">
                <span class="flex-1">{{ __('Paramètres') }}</span>
                <flux:icon.arrow-right
                    class="size-4 text-zinc-400 opacity-0 transition-opacity group-hover:opacity-100" />
            </flux:menu.item>

            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                    class="profile-menu__logout group flex w-full items-center gap-3 px-4 py-2.5 text-sm font-medium text-zinc-700 transition-all duration-200 hover:bg-red-50 hover:text-red-600 dark:text-zinc-300 dark:hover:bg-red-400/[0.08] dark:hover:text-red-300">
                    <span class="flex-1 text-left">{{ __('Se déconnecter') }}</span>
                    <flux:icon.arrow-right
                        class="size-4 text-red-400 opacity-0 transition-opacity group-hover:opacity-100" />
                </flux:menu.item>
            </form>
        </div>

        {{-- Pied de menu discret --}}
        <div class="border-t border-emerald-950/[0.07] px-4 py-2 dark:border-white/[0.06]">
            <p class="text-center text-2xs text-zinc-400 dark:text-zinc-600">
                {{ config('app.name') }}
            </p>
        </div>
    </flux:menu>
</flux:dropdown>
