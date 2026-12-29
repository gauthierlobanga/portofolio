@props(['active' => 'false'])

<div x-data="{
        elapsed: 0,
        startedAt: null,
        timer: null,
        sync(active) {
            if (active && this.timer === null) {
                this.elapsed = 0;
                this.startedAt = Date.now();
                this.timer = window.setInterval(() => {
                    this.elapsed = Math.floor((Date.now() - this.startedAt) / 1000);
                }, 1000);
            } else if (! active && this.timer !== null) {
                window.clearInterval(this.timer);
                this.timer = null;
            }
        },
        destroy() { window.clearInterval(this.timer); },
        get duration() {
            return Math.floor(this.elapsed / 60) + ':' + String(this.elapsed % 60).padStart(2, '0');
        }
    }" x-effect="sync({{ $active }})" x-show="{{ $active }}" x-cloak
    class="assistant-processing {{ $attributes->get('class') }}">
    <details open class="group rounded-xl border border-emerald-950/[0.1] bg-white dark:border-white/[0.1] dark:bg-[#0b1713]">
        <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl px-3.5 py-3 text-sm focus-visible:outline-2 focus-visible:outline-emerald-600 [&::-webkit-details-marker]:hidden">
            <span class="grid size-6 shrink-0 place-items-center text-emerald-600 dark:text-emerald-400" aria-hidden="true">
                <span class="assistant-dot-grid">
                    <span></span>
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
            </span>
            <span class="min-w-0 flex-1 font-semibold text-[#173d31] dark:text-emerald-100">{{ __('Préparation de la réponse') }}</span>
            <span class="font-mono text-xs tabular-nums text-[#5c7d71] dark:text-[#9cb2a9]" x-text="duration" aria-hidden="true"></span>
            <flux:icon.chevron-right class="size-4 text-[#5c7d71] transition-transform motion-reduce:transition-none group-open:rotate-90 dark:text-[#9cb2a9]" aria-hidden="true" />
        </summary>
        <div class="border-t border-emerald-950/[0.07] px-4 py-3 dark:border-white/[0.07]">
            <p class="sr-only" role="status">{{ __('La réponse est en cours de préparation.') }}</p>
            <ul class="space-y-2 text-xs text-[#4f6d63] dark:text-[#b8cdc4]">
                <li class="flex items-center gap-2.5"><flux:icon.check class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />{{ __('Demande envoyée') }}</li>
                <li class="flex items-center gap-2.5">
                    <span class="assistant-dot-grid shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                    {{ __('En attente de la réponse du service') }}
                </li>
            </ul>
        </div>
    </details>
</div>
