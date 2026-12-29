@blaze(fold: true)

@props([
    'kbd' => null,
])

@php
$classes = Flux::classes([
    'relative inline-flex items-center gap-1.5 py-1.5 px-2.5',
    'rounded-lg border',
    'text-[11.5px] leading-4 font-medium tracking-[0.005em]',
    'border-emerald-950/[0.12] bg-[#ffffff]/96 text-[#0e261f] shadow-[0_10px_28px_-10px_rgba(11,31,26,0.24)] backdrop-blur-md',
    'dark:border-emerald-400/[0.18] dark:bg-[#0d1c17]/96 dark:text-[#eaf5f1] dark:shadow-[0_12px_30px_-10px_rgba(0,0,0,0.72)]',
    'overflow-visible pointer-events-none select-none',
]);
@endphp

<div popover="manual" {{ $attributes->class($classes) }} data-flux-tooltip-content>
    <span>{{ $slot }}</span>

    <?php if ($kbd): ?>
        <kbd class="inline-flex items-center rounded border border-emerald-950/[0.1] bg-emerald-950/[0.045] px-1 py-0.5 font-mono text-[9.5px] font-semibold leading-none text-[#537066] dark:border-white/[0.12] dark:bg-white/[0.08] dark:text-[#a8c0b6]">{{ $kbd }}</kbd>
    <?php endif; ?>
</div>
