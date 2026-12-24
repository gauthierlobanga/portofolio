@props([
    'value' => 0,
    'max' => 100,
    'label' => __('Progression'),
    'size' => 'size-24',
    'strokeWidth' => 8,
    'textSize' => 'text-xl',
    'backgroundClass' => 'bg-[#f0f8f5] dark:bg-[#10251d]',
    'animated' => true,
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
            'track' => 'text-emerald-100 dark:text-emerald-950/80',
            'progress' => 'text-emerald-700 dark:text-emerald-400',
            'label' => 'text-emerald-800 dark:text-emerald-300',
            'glow' => 'drop-shadow-[0_0_5px_rgba(16,185,129,0.35)]',
        ],
        'high' => [
            'track' => 'text-emerald-100 dark:text-emerald-950/70',
            'progress' => 'text-emerald-600 dark:text-emerald-400',
            'label' => 'text-emerald-800 dark:text-emerald-300',
            'glow' => '',
        ],
        'steady' => [
            'track' => 'text-sky-100 dark:text-sky-950/70',
            'progress' => 'text-sky-600 dark:text-sky-400',
            'label' => 'text-sky-800 dark:text-sky-300',
            'glow' => '',
        ],
        'starting' => [
            'track' => 'text-amber-100 dark:text-amber-950/70',
            'progress' => 'text-amber-600 dark:text-amber-400',
            'label' => 'text-amber-800 dark:text-amber-300',
            'glow' => '',
        ],
        default => [
            'track' => 'text-rose-100 dark:text-rose-950/70',
            'progress' => 'text-rose-600 dark:text-rose-400',
            'label' => 'text-rose-800 dark:text-rose-300',
            'glow' => '',
        ],
    };
@endphp

<div
    @if ($animated)
        x-data="progressReveal({{ $percentage }})"
        x-intersect.once="reveal()"
    @endif
    {{ $attributes->class(['relative grid shrink-0 place-items-center rounded-full', $backgroundClass, $size]) }}
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuemin="0"
    aria-valuemax="{{ $maxValue }}"
    aria-valuenow="{{ $currentValue }}"
    data-progress-tone="{{ $tone }}">
    <svg class="absolute inset-0 size-full -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
        <circle cx="50" cy="50" r="42" pathLength="100" fill="none" stroke="currentColor" stroke-width="{{ $strokeWidth }}" class="{{ $palette['track'] }}" />
        <circle
            cx="50"
            cy="50"
            r="42"
            pathLength="100"
            fill="none"
            stroke="currentColor"
            stroke-width="{{ $strokeWidth }}"
            stroke-linecap="round"
            stroke-dasharray="100"
            stroke-dashoffset="{{ $animated ? 100 : 100 - $percentage }}"
            @if ($animated)
                x-bind:stroke-dashoffset="visible ? {{ 100 - $percentage }} : 100"
            @endif
            class="{{ $palette['progress'] }} {{ $palette['glow'] }} transition-[stroke-dashoffset] duration-1000 ease-out motion-reduce:transition-none" />
    </svg>
    <span class="{{ $textSize }} font-bold tracking-tight {{ $palette['label'] }}">{{ $percentage }}%</span>
</div>
