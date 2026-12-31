@props(['size' => 'default', 'variant' => 'outlined'])

@php
    $sizeClasses = $size === 'compact' ? 'size-9' : 'size-10';
    $variantClasses = $variant === 'subtle'
        ? 'rounded-xl text-zinc-500 hover:bg-emerald-50 hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-zinc-400 dark:hover:bg-emerald-900/20 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400'
        : 'rounded-sm border border-[#d7e5dc] bg-white text-[#40594d] transition hover:border-emerald-600/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.09] dark:bg-[#0c1913] dark:text-zinc-200 dark:hover:border-emerald-400/40 dark:focus-visible:ring-emerald-400';
@endphp

<flux:tooltip content="{{ __('Changer le thème') }}">
    <button
        type="button"
        x-data
        x-on:click="$flux.dark = !$flux.dark"
        x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
        x-bind:aria-pressed="$flux.dark ? 'true' : 'false'"
        aria-label="{{ __('Changer le thème') }}"
        class="inline-flex {{ $sizeClasses }} items-center justify-center {{ $variantClasses }}"
    >
        <flux:icon.sun x-show="! $flux.dark" class="size-4.5 dark:hidden" aria-hidden="true" />
        <flux:icon.moon x-show="$flux.dark" class="hidden size-4.5 dark:block" aria-hidden="true" />
    </button>
</flux:tooltip>
