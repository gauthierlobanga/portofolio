@props(['sourceCount' => 0])

<details class="group mb-4 rounded-lg border border-emerald-950/[0.08] bg-[#f8fbf9] text-xs dark:border-white/[0.08] dark:bg-[#08120e]">
    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg px-3 py-2.5 text-[#4f6d63] focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-[#b8cdc4] [&::-webkit-details-marker]:hidden">
        <flux:icon.check-circle class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
        <span class="flex-1 font-medium">{{ __('Réponse reçue') }}</span>
        <span class="text-[11px]">{{ __('Détails') }}</span>
        <flux:icon.chevron-right class="size-3.5 transition-transform motion-reduce:transition-none group-open:rotate-90" aria-hidden="true" />
    </summary>
    <div class="space-y-2 border-t border-emerald-950/[0.07] px-3 py-2.5 text-[#4f6d63] dark:border-white/[0.07] dark:text-[#b8cdc4]">
        <p>{{ __('Réponse mise en forme en Markdown.') }}</p>
        @if ($sourceCount > 0)
            <p>{{ trans_choice(':count source associée|:count sources associées', $sourceCount, ['count' => $sourceCount]) }}</p>
        @endif
    </div>
</details>
