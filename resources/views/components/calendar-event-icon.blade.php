@blaze(fold: true, safe: ['event', 'size'])

@props([
    'event' => 'event',
    'size' => 'size-4',
])

<flux:icon.academic-cap x-show="{{ $event }}.type === 'mentorat'" class="{{ $size }} shrink-0" x-bind:class="{{ $event }}.textClass" aria-hidden="true" />
<flux:icon.wrench-screwdriver x-show="{{ $event }}.type === 'atelier'" class="{{ $size }} shrink-0" x-bind:class="{{ $event }}.textClass" aria-hidden="true" />
<flux:icon.video-camera x-show="{{ $event }}.type === 'visioconference'" class="{{ $size }} shrink-0" x-bind:class="{{ $event }}.textClass" aria-hidden="true" />
<flux:icon.presentation-chart-line x-show="{{ $event }}.type === 'presentation'" class="{{ $size }} shrink-0" x-bind:class="{{ $event }}.textClass" aria-hidden="true" />
<flux:icon.book-open x-show="{{ $event }}.type === 'formation'" class="{{ $size }} shrink-0" x-bind:class="{{ $event }}.textClass" aria-hidden="true" />
<flux:icon.calendar-days x-show="!['mentorat', 'atelier', 'visioconference', 'presentation', 'formation'].includes({{ $event }}.type)" class="{{ $size }} shrink-0" x-bind:class="{{ $event }}.textClass" aria-hidden="true" />
