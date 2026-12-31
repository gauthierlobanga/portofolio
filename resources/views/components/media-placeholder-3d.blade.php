@props([
    'variant' => 'formation',
    'uid' => null,
    'label' => null,
])

@php
    $id = $uid ?: \Illuminate\Support\Str::random(8);
    $isArticle = $variant === 'article';
    $isService = $variant === 'service';
    $isProject = $variant === 'project';
@endphp

<div {{ $attributes->class([
    'relative flex size-full items-center justify-center overflow-hidden bg-gradient-to-br from-[#eef5f2] via-[#f6faf8] to-[#e4efe9] dark:from-[#0e201a] dark:via-[#0b1915] dark:to-[#102620]',
]) }}>
    <div aria-hidden="true"
        class="pointer-events-none absolute inset-0 bg-[radial-gradient(260px_circle_at_20%_18%,rgb(16_185_129/.12),transparent_65%),radial-gradient(240px_circle_at_85%_88%,rgb(20_184_166/.1),transparent_65%)] dark:bg-[radial-gradient(260px_circle_at_20%_18%,rgb(16_185_129/.18),transparent_65%),radial-gradient(240px_circle_at_85%_88%,rgb(20_184_166/.14),transparent_65%)]">
    </div>
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-45 dark:opacity-25"
        style="background-image: linear-gradient(to right, rgba(16, 185, 129, 0.07) 1px, transparent 1px), linear-gradient(to bottom, rgba(16, 185, 129, 0.07) 1px, transparent 1px); background-size: 24px 24px;">
    </div>

    @if ($isArticle)
        {{-- 3D Isometric Glass Document SVG --}}
        <svg class="relative z-10 h-[62%] max-h-28 w-auto transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:scale-[1.04]" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="mp3d-doc-top-{{ $id }}" x1="30" y1="20" x2="90" y2="95" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#34d399" stop-opacity="0.95" />
                    <stop offset="100%" stop-color="#059669" stop-opacity="0.9" />
                </linearGradient>
                <linearGradient id="mp3d-doc-back-{{ $id }}" x1="40" y1="20" x2="92" y2="85" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#6ee7b7" stop-opacity="0.55" />
                    <stop offset="100%" stop-color="#0f766e" stop-opacity="0.28" />
                </linearGradient>
            </defs>
            <ellipse cx="60" cy="95" rx="28" ry="7.5" fill="#064e3b" fill-opacity="0.14" />
            <rect x="42" y="23" width="44" height="58" rx="6" transform="rotate(7 64 52)" fill="url(#mp3d-doc-back-{{ $id }})" stroke="#10b981" stroke-opacity="0.28" stroke-width="0.9" />
            <rect x="33" y="24" width="46" height="60" rx="6" fill="white" fill-opacity="0.92" stroke="#10b981" stroke-opacity="0.35" stroke-width="1.2" />
            <rect x="41" y="35" width="22" height="5" rx="2.5" fill="url(#mp3d-doc-top-{{ $id }})" />
            <rect x="41" y="46" width="30" height="3.5" rx="1.75" fill="#0f766e" fill-opacity="0.28" />
            <rect x="41" y="54" width="26" height="3.5" rx="1.75" fill="#0f766e" fill-opacity="0.22" />
            <rect x="41" y="62" width="18" height="3.5" rx="1.75" fill="#0f766e" fill-opacity="0.18" />
            <rect x="41" y="72" width="12" height="4" rx="2" fill="#34d399" fill-opacity="0.45" />
            <circle cx="89" cy="29" r="3.5" fill="#34d399" fill-opacity="0.85" />
            <circle cx="24" cy="54" r="2.2" fill="#14b8a6" fill-opacity="0.6" />
        </svg>
    @elseif ($isService)
        {{-- 3D Isometric Service Nodes / Architecture SVG --}}
        <svg class="relative z-10 h-[66%] max-h-32 w-auto transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:scale-[1.04]" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="mp3d-srv-top-{{ $id }}" x1="30" y1="22" x2="92" y2="66" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#34d399" />
                    <stop offset="100%" stop-color="#059669" />
                </linearGradient>
                <linearGradient id="mp3d-srv-left-{{ $id }}" x1="30" y1="50" x2="60" y2="95" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#047857" />
                    <stop offset="100%" stop-color="#064e3b" />
                </linearGradient>
                <linearGradient id="mp3d-srv-right-{{ $id }}" x1="60" y1="50" x2="92" y2="95" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#10b981" />
                    <stop offset="100%" stop-color="#0f766e" />
                </linearGradient>
            </defs>
            <ellipse cx="60" cy="95" rx="35" ry="9" fill="#064e3b" fill-opacity="0.14" />
            {{-- Isometric connector ring --}}
            <path d="M60 32L95 52L60 72L25 52L60 32Z" stroke="#10b981" stroke-opacity="0.28" stroke-width="1.2" stroke-dasharray="4 3" fill="none" />
            {{-- Back satellite node --}}
            <path d="M25 46L37 52L25 58L13 52L25 46Z" fill="white" fill-opacity="0.9" stroke="#10b981" stroke-opacity="0.4" stroke-width="1" />
            <path d="M13 52L25 58V65L13 59V52Z" fill="#0f766e" fill-opacity="0.22" />
            <path d="M37 52L25 58V65L37 59V52Z" fill="#10b981" fill-opacity="0.18" />
            {{-- Right satellite node --}}
            <path d="M95 46L107 52L95 58L83 52L95 46Z" fill="white" fill-opacity="0.9" stroke="#10b981" stroke-opacity="0.4" stroke-width="1" />
            <path d="M83 52L95 58V65L83 59V52Z" fill="#0f766e" fill-opacity="0.22" />
            <path d="M107 52L95 58V65L107 59V52Z" fill="#10b981" fill-opacity="0.18" />
            {{-- Central 3D hexagonal prism --}}
            <path d="M60 30L82 42L60 54L38 42L60 30Z" fill="url(#mp3d-srv-top-{{ $id }})" />
            <path d="M38 42L60 54V78L38 66V42Z" fill="url(#mp3d-srv-left-{{ $id }})" />
            <path d="M82 42L60 54V78L82 66V42Z" fill="url(#mp3d-srv-right-{{ $id }})" />
            <path d="M60 33L78 42L60 51L42 42L60 33Z" stroke="white" stroke-opacity="0.45" stroke-width="0.9" fill="none" />
            <path d="M60 54V78" stroke="white" stroke-opacity="0.25" stroke-width="0.9" />
            {{-- Floating top crown node --}}
            <circle cx="60" cy="20" r="4" fill="#34d399" fill-opacity="0.88" />
            <path d="M60 24V30" stroke="#10b981" stroke-opacity="0.5" stroke-width="1.2" />
        </svg>
    @elseif ($isProject)
        {{-- 3D Isometric Stacked App / Project Window SVG --}}
        <svg class="relative z-10 h-[66%] max-h-32 w-auto transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:scale-[1.04]" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="mp3d-prj-top-{{ $id }}" x1="24" y1="26" x2="96" y2="86" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#34d399" stop-opacity="0.95" />
                    <stop offset="100%" stop-color="#059669" stop-opacity="0.9" />
                </linearGradient>
                <linearGradient id="mp3d-prj-back-{{ $id }}" x1="28" y1="22" x2="98" y2="80" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#6ee7b7" stop-opacity="0.45" />
                    <stop offset="100%" stop-color="#0f766e" stop-opacity="0.22" />
                </linearGradient>
            </defs>
            <ellipse cx="60" cy="95" rx="38" ry="8.5" fill="#064e3b" fill-opacity="0.14" />
            {{-- Back stacked UI window --}}
            <rect x="28" y="24" width="68" height="48" rx="7" transform="rotate(-4 62 48)" fill="url(#mp3d-prj-back-{{ $id }})" stroke="#10b981" stroke-opacity="0.3" stroke-width="1" />
            {{-- Front main glass app window --}}
            <rect x="22" y="32" width="76" height="52" rx="7" fill="white" fill-opacity="0.94" stroke="#10b981" stroke-opacity="0.35" stroke-width="1.2" />
            {{-- Top bar dots --}}
            <circle cx="31" cy="40" r="2" fill="#34d399" />
            <circle cx="38" cy="40" r="2" fill="#10b981" fill-opacity="0.55" />
            <circle cx="45" cy="40" r="2" fill="#0f766e" fill-opacity="0.3" />
            <line x1="22" y1="47" x2="98" y2="47" stroke="#10b981" stroke-opacity="0.18" stroke-width="1" />
            {{-- Inside layout wireframe --}}
            <rect x="29" y="54" width="22" height="22" rx="4" fill="url(#mp3d-prj-top-{{ $id }})" fill-opacity="0.85" />
            <rect x="57" y="54" width="33" height="5" rx="2.5" fill="#0f766e" fill-opacity="0.28" />
            <rect x="57" y="63" width="26" height="4" rx="2" fill="#0f766e" fill-opacity="0.18" />
            <rect x="57" y="71" width="18" height="4" rx="2" fill="#34d399" fill-opacity="0.5" />
            {{-- Floating accent badge --}}
            <circle cx="96" cy="30" r="4" fill="#34d399" fill-opacity="0.88" />
        </svg>
    @else
        {{-- 3D Isometric Layered Course Block SVG --}}
        <svg class="relative z-10 h-[66%] max-h-32 w-auto transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:scale-[1.04]" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="mp3d-top-{{ $id }}" x1="25" y1="20" x2="95" y2="60" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#34d399" />
                    <stop offset="100%" stop-color="#059669" />
                </linearGradient>
                <linearGradient id="mp3d-left-{{ $id }}" x1="20" y1="50" x2="60" y2="95" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#047857" />
                    <stop offset="100%" stop-color="#064e3b" />
                </linearGradient>
                <linearGradient id="mp3d-right-{{ $id }}" x1="60" y1="55" x2="100" y2="90" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#10b981" />
                    <stop offset="100%" stop-color="#0f766e" />
                </linearGradient>
                <linearGradient id="mp3d-layer-{{ $id }}" x1="20" y1="60" x2="100" y2="100" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#6ee7b7" stop-opacity="0.55" />
                    <stop offset="100%" stop-color="#14b8a6" stop-opacity="0.2" />
                </linearGradient>
            </defs>
            <ellipse cx="60" cy="96" rx="34" ry="10" fill="#064e3b" fill-opacity="0.16" />
            <path d="M60 66L94 82L60 98L26 82L60 66Z" fill="url(#mp3d-layer-{{ $id }})" stroke="#10b981" stroke-opacity="0.35" stroke-width="1" />
            <path d="M60 51L90 66L60 81L30 66L60 51Z" fill="white" fill-opacity="0.82" stroke="#10b981" stroke-opacity="0.4" stroke-width="1" />
            <path d="M30 66L60 81V85L30 70V66Z" fill="#0f766e" fill-opacity="0.25" />
            <path d="M90 66L60 81V85L90 70V66Z" fill="#10b981" fill-opacity="0.2" />
            <path d="M60 22L88 36L60 50L32 36L60 22Z" fill="url(#mp3d-top-{{ $id }})" />
            <path d="M32 36L60 50V68L32 54V36Z" fill="url(#mp3d-left-{{ $id }})" />
            <path d="M88 36L60 50V68L88 54V36Z" fill="url(#mp3d-right-{{ $id }})" />
            <path d="M60 24L84 36L60 48L36 36L60 24Z" stroke="white" stroke-opacity="0.45" stroke-width="0.9" fill="none" />
            <path d="M60 50V68" stroke="white" stroke-opacity="0.25" stroke-width="0.9" />
            <circle cx="94" cy="28" r="4" fill="#34d399" fill-opacity="0.85" />
            <circle cx="24" cy="48" r="2.5" fill="#14b8a6" fill-opacity="0.65" />
        </svg>
    @endif

    @if (filled($label))
        <span class="absolute top-2.5 left-2.5 z-20 max-w-[60%] truncate rounded-md border border-emerald-950/[0.08] bg-white/90 px-2 py-0.5 text-[11px] font-medium text-[#0b1f1a] backdrop-blur-xs dark:border-white/10 dark:bg-[#071511]/85 dark:text-emerald-200">
            {{ $label }}
        </span>
    @endif
</div>
