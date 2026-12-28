{{-- resources/views/components/desktop-user-menu.blade.php --}}
@props([
    'showName' => false,
    'position' => 'bottom',
    'align' => 'start',
])

@php
    $user = auth()->user();
    $workspaceLabel = $user?->canAccessTrainerDashboard()
        ? __('Formateur')
        : ($user?->canAccessLearnerDashboard() ? __('Apprenant') : null);
@endphp

<flux:dropdown :position="$position" :align="$align">
    <button type="button"
        aria-label="{{ __('Ouvrir le menu du profil') }}"
        data-profile-menu-trigger
        @class([
            'group inline-flex min-w-0 items-center gap-2 rounded-xl px-2 py-1.5 text-left transition-colors duration-200 hover:bg-emerald-50/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/50 dark:hover:bg-emerald-400/[0.06] dark:focus-visible:ring-emerald-400/50',
            'w-full justify-start px-2.5 py-2' => $showName,
        ])>
        <flux:avatar
            :src="$user?->hasMedia('avatar') ? $user->getFirstMediaUrl('avatar', 'thumb') : null"
            :name="$user?->name" :initials="$user?->initials()" size="sm" circle
            class="shrink-0 ring-1 ring-emerald-900/10 transition-colors group-hover:ring-emerald-500/35 dark:ring-white/[0.08] dark:group-hover:ring-emerald-300/35" />

        @if ($showName)
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold leading-5 text-zinc-800 dark:text-zinc-100">{{ $user?->name }}</span>
                @if ($workspaceLabel)
                    <span class="mt-0.5 block truncate text-[11px] leading-4 text-zinc-500 dark:text-zinc-400">{{ __('Espace') }} {{ $workspaceLabel }}</span>
                @endif
            </span>
        @endif
        <flux:icon.chevron-down class="size-4 shrink-0 text-zinc-500 transition-colors group-hover:text-emerald-700 dark:text-zinc-400 dark:group-hover:text-emerald-300" aria-hidden="true" />
    </button>

    <flux:menu
        class="profile-menu mt-2 w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-[#d5e5de] bg-white/95 p-1 shadow-xl shadow-emerald-950/[0.08] backdrop-blur-xl dark:border-[#1a332c] dark:bg-[#0b1713]/95 dark:shadow-black/30">
        <div class="profile-menu__header flex items-center gap-3 rounded-lg border-b border-[#e3eee8] bg-[#f7fbf9] px-3.5 py-3.5 dark:border-[#1a332c] dark:bg-[#0d1b16]">
            <flux:avatar
                :src="$user?->hasMedia('avatar') ? $user->getFirstMediaUrl('avatar', 'thumb') : null"
                :name="$user?->name" :initials="$user?->initials()" size="lg" circle
                class="shrink-0 ring-1 ring-emerald-900/10 dark:ring-white/10" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-[#10231b] dark:text-[#edf5f1]">{{ $user?->name }}</p>
                <p class="truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $user?->email }}</p>
                @if ($user?->hasRole('super_admin'))
                    <span class="mt-1.5 inline-flex min-h-5 items-center rounded-full border border-emerald-700/15 bg-emerald-700/5 px-2 text-[10px] font-semibold tracking-wide text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        {{ __('Administrateur') }}
                    </span>
                @elseif ($workspaceLabel)
                    <span class="mt-1.5 inline-flex min-h-5 items-center rounded-full border border-emerald-700/15 bg-emerald-700/5 px-2 text-[10px] font-semibold tracking-wide text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        {{ $workspaceLabel }}
                    </span>
                @endif
            </div>
        </div>

        <div class="profile-menu__actions py-1">
            @if ($user?->canAccessLearningWorkspace())
                <livewire:notification-indicator />
            @endif

            @if ($user?->is_active && ($user->canAccessTrainerDashboard() || $user->canAccessLearnerDashboard()))
                <flux:menu.item :href="route('learning.tasks')" icon="queue-list" wire:navigate
                    class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-[#274d3c] transition-colors hover:bg-[#edf7f2] hover:text-emerald-800 dark:text-[#c2d9cf] dark:hover:bg-emerald-400/10 dark:hover:text-emerald-300">
                    <span class="flex-1">{{ __('Tâches à suivre') }}</span>
                    <flux:icon.arrow-right class="size-4 text-emerald-700/60 transition-transform group-hover:translate-x-0.5 dark:text-emerald-300/70" aria-hidden="true" />
                </flux:menu.item>
            @endif

            @if ($user?->is_active && $user->canAccessTrainerDashboard())
                <flux:menu.item
                    :href="$user->hasRole('super_admin') ? route('filament.admin.pages.portfolio-analytics') : route('trainer.portfolio-analytics')"
                    icon="chart-bar"
                    class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-zinc-700 transition-colors hover:bg-emerald-50 hover:text-emerald-700 dark:text-zinc-300 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-400">
                    <span class="flex-1">{{ __('Vue en direct') }}</span>
                    <flux:icon.arrow-right class="size-4 text-emerald-400 opacity-0 transition-opacity group-hover:opacity-100" aria-hidden="true" />
                </flux:menu.item>
            @endif

            @if ($user?->hasRole('super_admin'))
                <flux:menu.item :href="route('filament.admin.pages.admin-dashboard')" icon="shield-check"
                    class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-zinc-700 transition-colors hover:bg-emerald-50 hover:text-emerald-700 dark:text-zinc-300 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-400">
                    <span class="flex-1">{{ __('Administration') }}</span>
                    <flux:icon.arrow-right class="size-4 text-emerald-400 opacity-0 transition-opacity group-hover:opacity-100" aria-hidden="true" />
                </flux:menu.item>
            @endif

            <flux:menu.item :href="route('profile.edit')" icon="cog-6-tooth" wire:navigate
                class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">
                <span class="flex-1">{{ __('Paramètres du compte') }}</span>
                <flux:icon.arrow-right class="size-4 text-zinc-400 opacity-0 transition-opacity group-hover:opacity-100" aria-hidden="true" />
            </flux:menu.item>

            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                    class="profile-menu__logout group flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-zinc-700 transition-colors hover:bg-red-50 hover:text-red-600 dark:text-zinc-300 dark:hover:bg-red-400/[0.08] dark:hover:text-red-300"
                    data-test="logout-button">
                    <span class="flex-1 text-left">{{ __('Se déconnecter') }}</span>
                </flux:menu.item>
            </form>
        </div>

        <div class="border-t border-[#e3eee8] px-3 py-2 dark:border-[#1a332c]">
            <p class="text-center text-[11px] font-medium text-zinc-400 dark:text-zinc-500">{{ config('app.name') }}</p>
        </div>
    </flux:menu>
</flux:dropdown>
