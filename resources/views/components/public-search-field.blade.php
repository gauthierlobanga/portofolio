@props([
    'id' => 'public-search',
    'model' => 'search',
    'label' => __('Rechercher'),
    'placeholder' => __('Rechercher…'),
    'target' => 'search',
    'clearable' => true,
    'compact' => false,
])

<div class="group relative min-w-0 w-full">
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>

    <div @class([
        'relative flex items-center border border-[#d2e1d8] bg-white transition duration-200 focus-within:border-emerald-600/70 dark:border-[#20362d] dark:bg-[#0b1711] dark:focus-within:border-emerald-400/70',
        'min-h-10 rounded-md focus-within:ring-2 focus-within:ring-emerald-500/10 dark:focus-within:ring-emerald-400/10' => $compact,
        'min-h-12 rounded-xl focus-within:ring-4 focus-within:ring-emerald-500/10 dark:focus-within:ring-emerald-400/10' => ! $compact,
    ])>
        <svg @class([
            'pointer-events-none absolute size-4 shrink-0 text-[#71877c] transition-colors group-focus-within:text-emerald-700 dark:text-[#8ea99e] dark:group-focus-within:text-emerald-300',
            'left-3.5' => $compact,
            'left-4' => ! $compact,
        ]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path stroke-linecap="round" d="m16 16 4 4" />
        </svg>

        <input
            id="{{ $id }}"
            type="search"
            wire:model.live.debounce.300ms.preserve-scroll="{{ $model }}"
            x-ref="searchInput"
            @keydown.escape="if (($wire.{{ $model }} ?? '') !== '') { $event.stopPropagation(); $wire.set('{{ $model }}', ''); }"
            autocomplete="off"
            enterkeyhint="search"
            maxlength="120"
            placeholder="{{ $placeholder }}"
            aria-label="{{ $label }}"
            @class([
                'h-full min-w-0 w-full appearance-none border-0 bg-transparent text-sm font-medium text-[#14251d] outline-none ring-0 placeholder:font-normal placeholder:text-[#82968c] focus:border-0 focus:outline-none focus:ring-0 dark:text-[#e8f2ed] dark:placeholder:text-[#80988d]',
                'min-h-10 rounded-md py-2 pl-10' => $compact,
                'min-h-12 rounded-xl py-2.5 pl-11' => ! $compact,
                'pr-20' => $clearable,
                'pr-12' => ! $clearable,
            ])
        >

        <span wire:loading.delay wire:target="{{ $target }}" class="pointer-events-none absolute {{ $clearable ? 'right-11' : 'right-3' }} top-1/2 size-4 -translate-y-1/2 text-emerald-700 dark:text-emerald-300" aria-live="polite">
            <svg class="block size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V1a11 11 0 0 0-11 11h3Z" />
            </svg>
            <span class="sr-only">{{ __('Recherche en cours') }}</span>
        </span>

        @if ($clearable)
            <button
                type="button"
                x-cloak
                x-show="($wire.{{ $model }} ?? '') !== ''"
                @click="$wire.set('{{ $model }}', ''); $nextTick(() => document.getElementById('{{ $id }}')?.focus())"
                @class([
                    'absolute right-2 inline-flex items-center justify-center text-[#71877c] transition hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/40 dark:text-[#9cb2a9] dark:hover:bg-emerald-400/10 dark:hover:text-emerald-200',
                    'size-7 rounded-md' => $compact,
                    'size-8 rounded-lg' => ! $compact,
                ])
                aria-label="{{ __('Effacer la recherche') }}"
                title="{{ __('Effacer la recherche') }}"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
        @endif
    </div>
</div>
