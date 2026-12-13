@props(['initialNotification' => null])

<div
    x-data="liveNotificationAlert(@js([
        'urlTemplate' => route('notifications.show', ['notificationId' => 'NOTIFICATION_ID_PLACEHOLDER']),
        'genericTitle' => __('Notification à consulter'),
        'genericMessage' => __('Une notification reste à lire.'),
        'initialNotification' => $initialNotification,
    ]))"
    x-on:portfolio-notification-received.window="receive($event.detail)"
    x-on:portfolio-notification-visited.window="visited($event.detail.id)"
    x-cloak
    class="fixed bottom-4 right-4 z-[90] w-[min(24rem,calc(100vw-2rem))]"
    aria-live="polite"
>
    <template x-if="notification && ! compact">
        <section x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
            x-transition:enter-start="translate-y-2 scale-[0.98] opacity-0"
            x-transition:enter-end="translate-y-0 scale-100 opacity-100"
            x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
            x-transition:leave-start="translate-y-0 scale-100 opacity-100"
            x-transition:leave-end="translate-y-2 scale-[0.98] opacity-0"
            class="border border-emerald-900/10 bg-white p-4 text-[#10231c] shadow-xl dark:border-white/10 dark:bg-[#0c1815] dark:text-white" role="status">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                    <flux:icon.bell-alert class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-semibold" x-text="notification.title"></h2>
                    <p class="mt-1 line-clamp-3 text-sm leading-5 text-[#566b62] dark:text-[#a4b9b1]" x-text="notification.message"></p>
                    <button type="button" x-on:click="open()" class="mt-3 inline-flex min-h-9 items-center gap-2 bg-emerald-700 px-3 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-[#05110d]">
                        {{ __('Consulter') }}
                        <flux:icon.arrow-right class="size-4" />
                    </button>
                </div>
                <button type="button" x-on:click="dismiss()" class="grid size-8 shrink-0 place-items-center text-[#64776f] hover:bg-emerald-50 hover:text-[#10231c] focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-[#91a89f] dark:hover:bg-white/5 dark:hover:text-white" aria-label="{{ __('Réduire la notification') }}">
                    <flux:icon.x-mark class="size-4" />
                </button>
            </div>
        </section>
    </template>

    <template x-if="notification && compact">
        <button type="button" x-on:mouseenter="expand()" x-on:focus="expand()" x-on:click="open()" class="ml-auto flex min-h-11 items-center gap-2 border border-emerald-800/20 bg-white px-4 text-sm font-semibold text-emerald-900 shadow-lg transition-colors hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:border-emerald-300/20 dark:bg-[#0c1815] dark:text-emerald-200 dark:hover:bg-emerald-950/50" aria-label="{{ __('Ouvrir la notification en attente') }}">
            <flux:icon.bell-alert class="size-4" />
            {{ __('Notification à lire') }}
            <flux:icon.arrow-right class="size-4" />
        </button>
    </template>
</div>
