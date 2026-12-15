@blaze(fold: true)

@props([
    'kbd' => null,
])

@php
$classes = Flux::classes([
    'relative py-2 px-2.5',
    'rounded-md border',
    'text-xs leading-5 font-medium',
    'border-[#dce9e4] bg-[#fbfefd] text-[#1d342b] shadow-lg shadow-emerald-950/10 backdrop-blur-sm',
    'dark:border-[#234238] dark:bg-[#10201a] dark:text-[#e5f3ed] dark:shadow-black/40',
    'p-0 overflow-visible',
]);
@endphp

<div popover="manual" {{ $attributes->class($classes) }} data-flux-tooltip-content>
    {{ $slot }}

    <?php if ($kbd): ?>
        <span class="ps-1 text-[#71877f] dark:text-[#8ea39a]">{{ $kbd }}</span>
    <?php endif; ?>
</div>
