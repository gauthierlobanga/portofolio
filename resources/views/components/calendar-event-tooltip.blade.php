@props(['event' => 'ev'])

<flux:tooltip.content class="!border-0 !bg-transparent !p-0 !shadow-none">
    <article class="w-72 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-emerald-100 bg-white text-[#14251d] shadow-2xl shadow-slate-950/20 ring-1 ring-black/5 dark:border-emerald-900/70 dark:bg-[#0b1712] dark:text-zinc-100">
        <header class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/80 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300" x-text="{{ $event }}.typeLabel"></p>
                <h3 class="mt-1 line-clamp-2 text-sm font-semibold leading-5 text-slate-950 dark:text-white" x-text="{{ $event }}.title"></h3>
                <p x-show="{{ $event }}.formation" class="mt-1 truncate text-xs text-slate-500 dark:text-zinc-400" x-text="{{ $event }}.formation"></p>
            </div>
            <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold" x-bind:class="{{ $event }}.pillClass" x-text="{{ $event }}.typeLabel"></span>
        </header>

        <dl class="grid gap-2.5 p-3.5 text-xs text-slate-600 dark:text-zinc-300">
            <div class="flex items-start gap-2">
                <flux:icon.calendar-days class="mt-0.5 size-3.5 shrink-0 text-emerald-700 dark:text-emerald-300" />
                <span x-text="{{ $event }}.dateLabel"></span>
            </div>
            <div class="flex items-start gap-2">
                <flux:icon.clock class="mt-0.5 size-3.5 shrink-0 text-emerald-700 dark:text-emerald-300" />
                <span x-text="{{ $event }}.timeRange"></span>
            </div>
            <div x-show="{{ $event }}.location" class="flex items-start gap-2">
                <flux:icon.map-pin class="mt-0.5 size-3.5 shrink-0 text-emerald-700 dark:text-emerald-300" />
                <span class="line-clamp-2" x-text="{{ $event }}.location"></span>
            </div>
            <div x-show="{{ $event }}.statusLabel" class="flex items-start gap-2">
                <flux:icon.ticket class="mt-0.5 size-3.5 shrink-0 text-emerald-700 dark:text-emerald-300" />
                <span x-text="{{ $event }}.statusLabel"></span>
            </div>
        </dl>

        <p x-show="{{ $event }}.description" class="mx-3.5 mb-3.5 line-clamp-3 border-t border-slate-100 pt-2.5 text-xs leading-5 text-slate-500 dark:border-white/10 dark:text-zinc-400" x-text="{{ $event }}.description"></p>
        <footer class="border-t border-slate-100 bg-slate-50/70 px-3.5 py-2 text-[10px] font-medium text-slate-500 dark:border-white/10 dark:bg-white/[0.02] dark:text-zinc-500">
            {{ __('Cliquez pour ouvrir le détail') }}
        </footer>
    </article>
</flux:tooltip.content>
