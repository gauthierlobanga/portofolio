@props(['links' => [], 'name' => ''])

@php
    $platforms = [
        'github' => ['label' => 'GitHub', 'icon' => 'github'],
        'linkedin' => ['label' => 'LinkedIn', 'icon' => 'linkedin'],
        'x' => ['label' => 'X', 'icon' => 'x'],
        'website' => ['label' => __('Site web'), 'icon' => 'website'],
    ];
@endphp

<nav {{ $attributes->class('flex items-center gap-1') }}
    aria-label="{{ __('Réseaux professionnels de :name', ['name' => $name]) }}">
    @foreach ($platforms as $platform => $data)
        @if (filled($links[$platform] ?? null))
            <a href="{{ $links[$platform] }}" target="_blank" rel="noopener noreferrer"
                aria-label="{{ __(':platform de :name (ouvre un nouvel onglet)', ['platform' => $data['label'], 'name' => $name]) }}"
                class="group/social relative grid size-11 shrink-0 place-items-center rounded-sm text-[#52645c] transition-colors hover:bg-emerald-700/[0.06] hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 motion-reduce:transition-none dark:text-[#b8cdc4] dark:hover:bg-emerald-300/[0.06] dark:hover:text-emerald-200 dark:focus-visible:outline-emerald-300">
                @if ($data['icon'] === 'github')
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 1a11 11 0 0 0-3.48 21.43c.55.1.75-.24.75-.53v-2.08c-3.06.67-3.7-1.3-3.7-1.3-.5-1.27-1.22-1.61-1.22-1.61-1-.68.08-.67.08-.67 1.1.08 1.68 1.14 1.68 1.14.98 1.68 2.58 1.2 3.21.92.1-.72.38-1.2.7-1.48-2.45-.28-5.03-1.23-5.03-5.45 0-1.2.43-2.18 1.14-2.95-.12-.28-.5-1.4.11-2.91 0 0 .93-.3 3.02 1.13a10.5 10.5 0 0 1 5.5 0c2.1-1.43 3.02-1.13 3.02-1.13.61 1.51.23 2.63.11 2.91.71.77 1.14 1.75 1.14 2.95 0 4.23-2.58 5.16-5.04 5.44.4.35.75 1.02.75 2.06v3.08c0 .29.2.63.76.52A11 11 0 0 0 12 1Z" />
                    </svg>
                @elseif ($data['icon'] === 'linkedin')
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M20.45 2H3.55C2.69 2 2 2.68 2 3.52v16.96c0 .84.69 1.52 1.55 1.52h16.9c.86 0 1.55-.68 1.55-1.52V3.52c0-.84-.69-1.52-1.55-1.52ZM7.93 18.34H4.97V9.5h2.96v8.84ZM6.45 8.29a1.72 1.72 0 1 1 0-3.44 1.72 1.72 0 0 1 0 3.44Zm11.89 10.05h-2.96v-4.3c0-1.03-.02-2.36-1.44-2.36-1.44 0-1.66 1.12-1.66 2.29v4.37H9.32V9.5h2.84v1.21h.04c.39-.74 1.36-1.52 2.8-1.52 3 0 3.56 1.97 3.56 4.53v4.62Z" />
                    </svg>
                @elseif ($data['icon'] === 'x')
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M18.9 2H22l-6.78 7.75L23.2 22h-6.25l-4.9-7.4L5.57 22H2.44l7.25-8.3L1.8 2h6.4l4.43 6.77L18.9 2Zm-1.1 17.86h1.73L7.28 4.04H5.42L17.8 19.86Z" />
                    </svg>
                @else
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <circle cx="12" cy="12" r="9.5" />
                        <path d="M2.8 12h18.4M12 2.5c2.2 2.5 3.3 5.7 3.3 9.5s-1.1 7-3.3 9.5c-2.2-2.5-3.3-5.7-3.3-9.5S9.8 5 12 2.5Z" />
                    </svg>
                @endif
                <span aria-hidden="true"
                    class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 -translate-x-1/2 whitespace-nowrap border border-white/10 bg-[#10231c] px-2 py-1 text-xs text-white opacity-0 transition-opacity group-hover/social:opacity-100 group-focus-visible/social:opacity-100 motion-reduce:transition-none">
                    {{ $data['label'] }}
                </span>
            </a>
        @endif
    @endforeach
</nav>
