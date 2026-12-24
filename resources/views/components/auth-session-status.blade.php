@props([
    'status',
])

@if ($status)
    <flux:callout variant="success" color="emerald" icon="check-circle" :heading="$status" {{ $attributes }} />
@endif
