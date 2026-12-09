@props([
    'label',
    'value',
    'badge' => null,
    'icon' => 'chart-bar',
    'tone' => 'emerald',
    'series' => [2, 5, 4, 7, 6, 8],
])

@php
    $palette = match ($tone) {
        'amber' => [
            'iconBg' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
            'badgeColor' => 'amber',
            'stroke' => '#f59e0b',
        ],
        'blue', 'sky' => [
            'iconBg' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
            'badgeColor' => 'blue',
            'stroke' => '#3b82f6',
        ],
        'purple', 'violet' => [
            'iconBg' => 'bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300',
            'badgeColor' => 'purple',
            'stroke' => '#8b5cf6',
        ],
        'rose', 'red' => [
            'iconBg' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
            'badgeColor' => 'rose',
            'stroke' => '#f43f5e',
        ],
        'teal', 'cyan' => [
            'iconBg' => 'bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300',
            'badgeColor' => 'teal',
            'stroke' => '#14b8a6',
        ],
        default => [
            'iconBg' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
            'badgeColor' => 'emerald',
            'stroke' => '#10b981',
        ],
    };

    $normalizedSeries = is_array($series) ? array_values($series) : [];
    if (count($normalizedSeries) < 2) {
        $normalizedSeries = [0, ...$normalizedSeries, 0];
    }

    $maxValue = max(1, max($normalizedSeries));
    $pointCount = count($normalizedSeries);
    $polylinePoints = collect($normalizedSeries)
        ->values()
        ->map(function ($pointValue, int $index) use ($pointCount, $maxValue): string {
            $x = $pointCount > 1 ? round(($index / ($pointCount - 1)) * 120, 1) : 60;
            $y = round(28 - ((float) $pointValue / $maxValue) * 22, 1);

            return "{$x},{$y}";
        })
        ->implode(' ');
@endphp

<article
    {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-[#cfe3dc]/70 bg-white p-4 dark:border-[#1a332c]/80 dark:bg-[#0c1815] sm:p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $palette['iconBg'] }}">
            <flux:icon :name="$icon" class="size-5" />
        </span>
        @if (filled($badge))
            <flux:badge size="sm" :color="$palette['badgeColor']">{{ $badge }}</flux:badge>
        @endif
    </div>
    <p class="mt-4 wrap-break-word text-sm font-medium text-[#587068] dark:text-[#a6b9b1]">{{ $label }}</p>
    <div class="mt-1 flex items-end justify-between gap-3">
        <p class="min-w-0 truncate text-3xl font-semibold tabular-nums text-[#0b1a16] dark:text-[#e8f2ef]">
            {{ $value }}</p>
        <svg x-data="progressReveal(100)" x-intersect.once="reveal()" class="h-8 w-24 shrink-0" viewBox="0 0 120 32" fill="none" aria-hidden="true">
            <polyline points="{{ $polylinePoints }}" stroke="{{ $palette['stroke'] }}" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round" pathLength="100" stroke-dasharray="100"
                x-bind:stroke-dashoffset="visible ? 0 : 100"
                class="transition-[stroke-dashoffset] duration-1000 ease-out motion-reduce:transition-none" />
        </svg>
    </div>
</article>
