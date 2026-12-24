@props([
    'user' => null,
    'size' => 'size-10',
    'shape' => 'rounded-full',
    'alt' => null,
])

@php
    $avatarUrl = $user?->hasMedia('avatar')
        ? $user->getFirstMediaUrl('avatar', 'thumb')
        : null;
    $accessibleLabel = $alt ?? ($user?->name ? 'Portrait de '.$user->name : 'Profil utilisateur');
@endphp

@if (filled($avatarUrl))
    <img
        src="{{ $avatarUrl }}"
        alt="{{ $accessibleLabel }}"
        loading="lazy"
        decoding="async"
        {{ $attributes->class([$size, 'shrink-0', $shape, 'object-cover']) }}
    >
@else
    <span
        role="img"
        aria-label="{{ $accessibleLabel }}"
        {{ $attributes->class([
            'grid', $size, 'shrink-0', 'place-items-center', $shape, 'border', 'border-emerald-200',
            'bg-emerald-50', 'font-semibold', 'text-emerald-800', 'dark:border-emerald-900/60',
            'dark:bg-emerald-950/30', 'dark:text-emerald-300',
        ]) }}
    >
        {{ $user?->initials() ?: '?' }}
    </span>
@endif
