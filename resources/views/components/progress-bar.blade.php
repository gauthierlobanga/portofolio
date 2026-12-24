@props([
    'value' => 0,
    'max' => 100,
    'label' => __('Progression'),
    'height' => 'h-2',
    'radius' => 'rounded-full',
    'trackClass' => '',
    'fillClass' => '',
    'animated' => false,
])

@php
    $maxValue = max(1, (float) $max);
    $currentValue = min($maxValue, max(0, (float) $value));
    $percentage = (int) round(($currentValue / $maxValue) * 100);
    $tone = match (true) {
        $percentage >= 100 => 'complete',
        $percentage >= 75 => 'high',
        $percentage >= 50 => 'steady',
        $percentage >= 25 => 'starting',
        default => 'early',
    };
    $palette = match ($tone) {
        'complete' => [
            'track' => 'bg-emerald-100 dark:bg-emerald-950/70',
            'fill' => 'bg-gradient-to-r from-emerald-700 via-emerald-600 to-teal-400 dark:from-emerald-500 dark:via-emerald-400 dark:to-teal-300 shadow-[0_0_14px_rgba(16,185,129,0.28)]',
        ],
        'high' => [
            'track' => 'bg-emerald-100 dark:bg-emerald-950/60',
            'fill' => 'bg-gradient-to-r from-emerald-600 to-teal-400 dark:from-emerald-500 dark:to-teal-300',
        ],
        'steady' => [
            'track' => 'bg-sky-100 dark:bg-sky-950/50',
            'fill' => 'bg-gradient-to-r from-sky-600 to-cyan-400 dark:from-sky-500 dark:to-cyan-300',
        ],
        'starting' => [
            'track' => 'bg-amber-100 dark:bg-amber-950/50',
            'fill' => 'bg-gradient-to-r from-amber-600 to-orange-400 dark:from-amber-500 dark:to-orange-300',
        ],
        default => [
            'track' => 'bg-rose-100 dark:bg-rose-950/50',
            'fill' => 'bg-gradient-to-r from-rose-600 to-orange-400 dark:from-rose-500 dark:to-orange-300',
        ],
    };
@endphp

<div
    @if ($animated)
        x-data="progressReveal({{ $percentage }})"
        x-intersect.once="reveal()"
    @endif
    {{ $attributes->class(['relative w-full overflow-hidden', $height, $radius, $palette['track'], $trackClass]) }}
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuemin="0"
    aria-valuemax="{{ $maxValue }}"
    aria-valuenow="{{ $currentValue }}"
    data-progress-tone="{{ $tone }}">
    <div
        class="h-full {{ $radius }} {{ $palette['fill'] }} {{ $fillClass }} {{ $animated ? 'transition-[width] duration-1000 ease-out motion-reduce:transition-none' : 'transition-[width] duration-500 ease-out motion-reduce:transition-none' }}"
        style="width: {{ $animated ? 0 : $percentage }}%"
        @if ($animated)
            x-bind:style="{ width: animatedWidth }"
        @endif
    ></div>
</div>
