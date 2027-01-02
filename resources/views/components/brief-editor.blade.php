@props(['description' => ''])

@php
    $labels = [
        'renderError' => __('Impossible de mettre à jour l’éditeur. Votre texte est conservé.'),
    ];
@endphp

<div
    x-data="briefRichEditor(@js($description), @js($labels))"
    x-on:brief-insert-prompt.window="insertPrompt($event.detail)"
    x-on:work-with-us-submitted.window="clearBrief()"
    class="brief-composer overflow-hidden rounded-2xl border border-emerald-900/15 bg-white shadow-sm focus-within:ring-2 focus-within:ring-emerald-500/20 dark:border-white/15 dark:bg-[#0b1713]"
>
    <header class="flex flex-col gap-4 border-b border-emerald-950/[0.08] bg-gradient-to-br from-[#f3faf6] to-white px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5 dark:border-white/10 dark:from-[#10221a] dark:to-[#0b1713]">
        <div class="flex min-w-0 items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-700/10 text-emerald-800 ring-1 ring-emerald-700/10 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-300/15" aria-hidden="true">
                <flux:icon.document-text class="size-5" />
            </span>
            <div class="min-w-0">
                <h3 class="text-sm font-semibold tracking-tight text-[#10251c] dark:text-[#eaf5f1]">{{ __('Votre brief de projet') }}</h3>
                <p class="mt-1 text-xs leading-5 text-[#567064] dark:text-[#a2b9ad]">{{ __('Rédigez simplement. Les outils ajoutent la mise en forme pour vous.') }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
            <span class="inline-flex min-h-9 items-center gap-2 rounded-xl border border-emerald-800/10 bg-white/75 px-3 text-xs font-semibold text-emerald-800 dark:border-white/10 dark:bg-white/[0.04] dark:text-emerald-300">
                <flux:icon.document-text class="size-4" aria-hidden="true" />
                {{ __('Éditeur riche') }}
            </span>
        </div>
    </header>

    <div class="brief-filament-editor brief-filament-rich-editor">
        {{ $this->briefRichEditorForm }}
    </div>

    <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.07] bg-[#f7faf8] px-4 py-2.5 text-xs text-[#526b60] dark:border-white/10 dark:bg-[#101e19] dark:text-[#a2b9ad] sm:px-5">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-800 dark:text-emerald-300">
                <flux:icon.sparkles class="size-3.5" />
                {{ __('Édition guidée') }}
            </span>
            <span aria-hidden="true">·</span>
            <span x-text="wordCount + ' {{ __('mots') }}'"></span>
        </div>
        <span class="font-mono tabular-nums" x-text="source.length + ' / 4 000'"></span>
    </footer>
    <p x-show="notice" x-cloak x-text="notice" role="status" class="border-t border-amber-700/10 bg-amber-50 px-4 py-2 text-xs text-amber-800 dark:border-amber-300/10 dark:bg-amber-300/5 dark:text-amber-200"></p>
</div>
