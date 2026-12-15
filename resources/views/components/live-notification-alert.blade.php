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
    class="fixed inset-x-0 z-[100] mx-auto w-[min(32rem,calc(100vw-2rem))]"
    style="top: max(0.75rem, env(safe-area-inset-top))"
    aria-live="polite"
>
    <template x-if="notification">
        <section x-transition:enter="transition-[transform,opacity] ease-out duration-300 motion-reduce:transition-none"
            x-transition:enter-start="-translate-y-3 scale-[0.98] opacity-0"
            x-transition:enter-end="translate-y-0 scale-100 opacity-100"
            x-transition:leave="transition-[transform,opacity] ease-in duration-200 motion-reduce:transition-none"
            x-transition:leave-start="translate-y-0 scale-100 opacity-100"
            x-transition:leave-end="-translate-y-2 scale-[0.98] opacity-0"
            class="mx-auto max-w-full rounded-2xl border border-emerald-900/10 bg-white/95 p-4 text-[#10231c] shadow-2xl shadow-emerald-950/15 ring-1 ring-black/5 backdrop-blur-xl dark:border-white/10 dark:bg-[#0c1815]/95 dark:text-white dark:shadow-black/30 dark:ring-white/5 sm:p-5" role="status">
            <div class="flex items-start gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                    <flux:icon.bell-alert class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-semibold" x-text="notification.title"></h2>
                    <p class="mt-1 line-clamp-3 text-sm leading-5 text-[#566b62] dark:text-[#a4b9b1]" x-text="notification.message"></p>
                    <button type="button" x-on:click="open()" class="mt-3 inline-flex min-h-9 items-center gap-2 rounded-lg bg-emerald-700 px-3 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-[#05110d]">
                        {{ __('Consulter') }}
                        <flux:icon.arrow-right class="size-4" />
                    </button>
                </div>
                <button type="button" x-on:click="dismiss()" class="grid size-8 shrink-0 place-items-center rounded-lg text-[#64776f] transition-colors hover:bg-emerald-50 hover:text-[#10231c] focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-[#91a89f] dark:hover:bg-white/5 dark:hover:text-white" aria-label="{{ __('Fermer le rappel') }}">
                    <flux:icon.x-mark class="size-4" />
                </button>
            </div>
            <div class="mt-4 h-1 overflow-hidden rounded-full bg-emerald-100 dark:bg-emerald-950/70" aria-hidden="true">
                <span class="live-notification-toast-progress block h-full rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
            </div>
        </section>
    </template>
</div>
