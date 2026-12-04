<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public function with(): array
    {
        return [
            'unreadCount' => Auth::user()?->unreadNotifications()->count() ?? 0,
        ];
    }
};
?>

<flux:menu.item :href="route('notifications')" wire:navigate wire:poll.60s x-data x-on:portfolio-notification-received.window="$wire.$refresh()" icon="bell" aria-label="{{ __('Notifications') }}" class="group flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-zinc-700 transition-all duration-200 hover:bg-emerald-50 hover:text-emerald-700 dark:text-zinc-300 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-400">
    <span class="flex-1">{{ __('Notifications') }}</span>
    @if ($unreadCount > 0)
        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
    @endif
</flux:menu.item>
