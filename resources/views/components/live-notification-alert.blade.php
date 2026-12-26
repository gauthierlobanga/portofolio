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
    class="gd-toasts"
    aria-live="polite"
>
    <template x-if="notification">
        <section
            x-transition:leave="transition-[transform,opacity] ease-in duration-200 motion-reduce:transition-none"
            x-transition:leave-start="translate-y-0 scale-100 opacity-100"
            x-transition:leave-end="translate-y-2 scale-[0.97] opacity-0"
            x-on:mouseenter="pause('pointer')"
            x-on:mouseleave="resume('pointer')"
            x-on:focusin="pause('focus')"
            x-on:focusout="$nextTick(() => { if (! $el.contains(document.activeElement)) resume('focus') })"
            class="gd-toast pointer-events-auto relative grid w-full grid-cols-[36px_minmax(0,1fr)_44px] gap-3 overflow-hidden rounded-lg border border-[var(--app-card-border)] bg-[var(--app-control-background)] p-[14px_8px_16px_14px] text-[var(--app-control-text)] shadow-[0_1px_2px_rgba(11,31,24,0.05),0_14px_36px_rgba(11,31,24,0.11)]"
            role="status"
        >
            <span class="grid size-9 place-items-center rounded-lg bg-emerald-600/[0.12] text-emerald-700 dark:text-emerald-300" aria-hidden="true">
                <flux:icon.bell-alert class="size-[18px]" />
            </span>
            <div class="min-w-0">
                <p class="mb-0.5 text-[11px] text-[#5c7d71] dark:text-[#9db5ac]">{{ __('À l’instant') }}</p>
                <h2 class="text-sm font-semibold leading-5" x-text="notification.title"></h2>
                <p class="mt-0.5 text-[13px] leading-5 text-[#54675f] dark:text-[#9db5ac]" x-text="notification.message"></p>
                <button type="button" x-on:click="open()" class="mt-1 inline-flex min-h-11 items-center gap-1.5 bg-transparent p-0 text-[13px] font-semibold text-emerald-700 transition-colors hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:text-emerald-300 dark:hover:text-emerald-200">
                        {{ __('Consulter') }}
                        <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                </button>
            </div>
            <button type="button" x-on:click="dismiss()" class="-mt-2 grid size-11 shrink-0 place-items-center rounded-md text-[#64776f] transition-colors hover:bg-emerald-50 hover:text-[#10231c] focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-[#91a89f] dark:hover:bg-white/5 dark:hover:text-white" aria-label="{{ __('Fermer le rappel') }}">
                    <flux:icon.x-mark class="size-4" aria-hidden="true" />
            </button>
            <span class="live-notification-toast-progress absolute bottom-0 left-0 h-0.5 w-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true" x-bind:style="`animation-duration: ${notification.duration}ms; animation-play-state: ${pauses.length ? 'paused' : 'running'}`"></span>
        </section>
    </template>
</div>
