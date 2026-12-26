@props([
    'links' => [],
    'appearance' => 'light',
    'labelSuffix' => null,
    'listClass' => '',
])

@php
    $platformLabels = [
        'github' => 'GitHub',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'x' => 'X',
        'twitter' => 'X',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'stackoverflow' => 'Stack Overflow',
        'email' => 'E-mail',
        'website' => __('Site web'),
    ];
    $platformIcons = [
        'github' => 'si-github',
        'facebook' => 'si-facebook',
        'instagram' => 'si-instagram',
        'x' => 'si-x',
        'twitter' => 'si-x',
        'youtube' => 'si-youtube',
        'stackoverflow' => 'si-stackoverflow',
    ];
    $platformTones = [
        'github' => 'hover:text-[#181717] dark:hover:text-white',
        'facebook' => 'hover:text-[#1877F2]',
        'instagram' => 'hover:text-[#E4405F]',
        'x' => 'hover:text-black dark:hover:text-white',
        'twitter' => 'hover:text-black dark:hover:text-white',
        'linkedin' => 'hover:text-[#0A66C2]',
        'youtube' => 'hover:text-[#FF0000]',
        'stackoverflow' => 'hover:text-[#F48024]',
        'email' => 'hover:text-rose-500',
        'website' => 'hover:text-emerald-600 dark:hover:text-emerald-300',
    ];
@endphp

<nav {{ $attributes->merge(['aria-label' => __('Réseaux sociaux')]) }}>
    <ul @class(['flex flex-wrap items-center gap-3', $listClass])>
        @foreach ($links as $key => $link)
            @php
                $platform = is_array($link) ? (string) ($link['icon'] ?? $key) : (string) $key;
                $href = is_array($link) ? ($link['href'] ?? null) : $link;
                $label = is_array($link)
                    ? ($link['label'] ?? $platformLabels[$platform] ?? ucfirst($platform))
                    : ($platformLabels[$platform] ?? ucfirst($platform));
                $simpleIcon = $platformIcons[$platform] ?? null;
                $isEmail = $platform === 'email' || (is_string($href) && str_starts_with($href, 'mailto:'));
                $ariaLabel = filled($labelSuffix) ? $label . ' — ' . $labelSuffix : $label;
                $tone = $appearance === 'dark' && in_array($platform, ['x', 'twitter'], true)
                    ? 'hover:text-white'
                    : ($platformTones[$platform] ?? 'hover:text-emerald-600 dark:hover:text-emerald-300');
            @endphp

            @if (is_string($href) && filled($href))
                <li data-social-link class="group relative flex flex-col items-center">
                    <a href="{{ $href }}"
                        @if (!$isEmail) target="_blank" rel="noopener noreferrer" @endif
                        aria-label="{{ $ariaLabel }}"
                        @class([
                            'flex size-10 items-center justify-center rounded-md border border-transparent transition-all duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 motion-reduce:transition-none',
                            'text-white/70 hover:border-white/20 hover:bg-white/10 focus-visible:ring-emerald-300' => $appearance === 'dark',
                            'text-zinc-600 dark:text-zinc-300' => $appearance === 'transparent',
                            'text-zinc-600 hover:border-zinc-300 hover:bg-white dark:text-zinc-300 dark:hover:border-zinc-700 dark:hover:bg-zinc-800/50' => ! in_array($appearance, ['dark', 'transparent'], true),
                            $tone,
                        ])>
                        @if ($platform === 'linkedin')
                            <svg class="size-5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z" />
                            </svg>
                        @elseif ($simpleIcon)
                            @svg($simpleIcon, 'size-5 shrink-0')
                        @elseif ($isEmail)
                            <flux:icon.envelope class="size-5 shrink-0" aria-hidden="true" />
                        @else
                            <flux:icon.globe-alt class="size-5 shrink-0" aria-hidden="true" />
                        @endif
                    </a>

                    <span aria-hidden="true"
                        class="pointer-events-none absolute top-full z-20 mt-1 flex translate-y-1 flex-col items-center whitespace-nowrap opacity-0 transition-all duration-300 group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:translate-y-0 group-focus-within:opacity-100 motion-reduce:transition-none">
                        <svg class="size-3 {{ $appearance === 'dark' ? 'text-emerald-300/70' : 'text-zinc-400 dark:text-zinc-500' }} rotate-180"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                        <span
                            @class([
                                'mt-0.5 rounded-md px-2 py-1 text-xs font-medium shadow-sm',
                                'bg-zinc-900 text-white' => $appearance === 'dark',
                                'bg-white text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200' => $appearance !== 'dark',
                            ])>
                            {{ $label }}
                        </span>
                    </span>
                </li>
            @endif
        @endforeach
    </ul>
</nav>
