@props([
    'title',
    'label' => null,
    'url' => null,
    'bordered' => true,
    'websiteUrl' => null,
    'showEmail' => true,
])

@php
    $label ??= __('Partager cette page');
    $shareUrl = filled($url) ? (string) $url : request()->url();
    $shareTitle = (string) $title;
    $mailShareUrl = 'mailto:?'.http_build_query([
        'subject' => $shareTitle,
        'body' => $shareTitle.' — '.$shareUrl,
    ], encoding_type: PHP_QUERY_RFC3986);
@endphp

<section
    @class([
        'border-t border-emerald-950/[0.05] pt-4 dark:border-white/[0.055]' => $bordered,
    ])
    x-data="socialShare()"
    data-share-url="{{ $shareUrl }}"
    data-share-title="{{ $shareTitle }}"
    aria-label="{{ $label }}"
>
    <div class="mb-2 flex items-center justify-between gap-3">
        <h2 class="min-w-0 font-sans text-sm font-semibold text-[#10231c] dark:text-white">{{ $label }}</h2>
        <button
            type="button"
            @click="share()"
            class="inline-flex size-9 shrink-0 items-center justify-center rounded-sm text-[#5c746a] transition-colors hover:bg-emerald-500/[0.05] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/40 focus-visible:ring-offset-2 motion-reduce:transition-none dark:text-[#a4b9b1] dark:hover:text-emerald-300 dark:focus-visible:ring-offset-[#0c1815]"
            aria-label="{{ __('Partager cette page') }}"
            title="{{ __('Partager cette page') }}"
        >
            <flux:icon.share class="size-4" aria-hidden="true" />
        </button>
    </div>

    <div
        class="inline-flex max-w-full flex-wrap divide-x divide-emerald-900/10 border border-emerald-900/15 bg-emerald-50/70 dark:divide-white/10 dark:border-white/10 dark:bg-zinc-800/50"
        role="group"
        aria-label="{{ __('Options de partage') }}"
    >
        <button
            type="button"
            @click="share('facebook')"
            aria-label="{{ __('Partager sur Facebook') }}"
            title="Facebook"
            class="inline-grid size-11 shrink-0 place-items-center text-[#52695f] transition-colors hover:bg-emerald-100/80 hover:text-[#1877F2] focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#1877F2]/55 motion-reduce:transition-none dark:text-zinc-300 dark:hover:bg-zinc-700/50"
        >
            <svg class="size-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z" />
            </svg>
        </button>

        <button
            type="button"
            @click="share('twitter')"
            aria-label="{{ __('Partager sur X') }}"
            title="X"
            class="inline-grid size-11 shrink-0 place-items-center text-[#52695f] transition-colors hover:bg-emerald-100/80 hover:text-zinc-950 focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-zinc-700/50 motion-reduce:transition-none dark:text-zinc-300 dark:hover:bg-zinc-700/50 dark:hover:text-white"
        >
            <svg class="size-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M14.234 10.162 22.977 0h-2.072l-7.591 8.824L7.251 0H.258l9.168 13.343L.258 24H2.33l8.016-9.318L16.749 24h6.993zm-2.837 3.299-.929-1.329L3.076 1.56h3.182l5.965 8.532.929 1.329 7.754 11.09h-3.182z" />
            </svg>
        </button>

        <button
            type="button"
            @click="share('linkedin')"
            aria-label="{{ __('Partager sur LinkedIn') }}"
            title="LinkedIn"
            class="inline-grid size-11 shrink-0 place-items-center text-[#52695f] transition-colors hover:bg-emerald-100/80 hover:text-[#0A66C2] focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0A66C2]/55 motion-reduce:transition-none dark:text-zinc-300 dark:hover:bg-zinc-700/50"
        >
            <svg class="size-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z" />
            </svg>
        </button>

        <button
            type="button"
            @click="share('whatsapp')"
            aria-label="{{ __('Partager sur WhatsApp') }}"
            title="WhatsApp"
            class="inline-grid size-11 shrink-0 place-items-center text-[#52695f] transition-colors hover:bg-emerald-100/80 hover:text-[#159447] focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#25D366]/55 motion-reduce:transition-none dark:text-zinc-300 dark:hover:bg-zinc-700/50 dark:hover:text-[#45dc7d]"
        >
            <svg class="size-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12.1 2a9.8 9.8 0 0 0-8.4 14.8L2.4 22l5.3-1.3A9.9 9.9 0 1 0 12.1 2Zm0 17.9a8 8 0 0 1-4.1-1.1l-.3-.2-3.1.8.8-3-.2-.3a8 8 0 1 1 6.9 3.8Zm4.4-6c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.2-.6.8-.8.9-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.3.1-.5l.4-.4.2-.4c.1-.2 0-.3 0-.4-.1-.1-.5-1.3-.7-1.8-.2-.5-.4-.4-.5-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 2 0 1.1.8 2.2.9 2.4.1.2 1.6 2.5 3.8 3.4.5.2 1 .4 1.3.4.5.2 1 .1 1.4.1.4-.1 1.3-.5 1.5-1 .2-.5.2-.9.1-1-.1-.1-.2-.2-.4-.3Z" />
            </svg>
        </button>

        <button
            type="button"
            @click="copyLink()"
            :aria-label="copyFailed ? @js(__('Copie impossible')) : (copied ? @js(__('Lien copié')) : @js(__('Copier le lien')))"
            :title="copyFailed ? @js(__('Copie impossible')) : (copied ? @js(__('Lien copié')) : @js(__('Copier le lien')))"
            class="inline-grid size-11 shrink-0 place-items-center text-[#52695f] transition-colors hover:bg-emerald-100/80 hover:text-emerald-800 focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-700/50 motion-reduce:transition-none dark:text-zinc-300 dark:hover:bg-zinc-700/50 dark:hover:text-emerald-300"
        >
            <flux:icon.clipboard-document class="size-5" x-show="!copied && !copyFailed" aria-hidden="true" />
            <flux:icon.check class="size-5 text-emerald-700 dark:text-emerald-300" x-show="copied" x-cloak aria-hidden="true" />
            <flux:icon.exclamation-triangle class="size-5 text-amber-600 dark:text-amber-300" x-show="copyFailed" x-cloak aria-hidden="true" />
        </button>

        @if (filled($websiteUrl))
            <a
                href="{{ $websiteUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="{{ __('Visiter le site web de :name', ['name' => $shareTitle]) }}"
                title="{{ __('Visiter le site web de :name', ['name' => $shareTitle]) }}"
                class="inline-grid size-11 shrink-0 place-items-center text-[#52695f] transition-colors hover:bg-emerald-100/80 hover:text-emerald-800 focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-700/50 motion-reduce:transition-none dark:text-zinc-300 dark:hover:bg-zinc-700/50 dark:hover:text-emerald-300"
            >
                <flux:icon.globe-alt class="size-5" aria-hidden="true" />
            </a>
        @elseif ($showEmail)
            <a
                href="{{ $mailShareUrl }}"
                aria-label="{{ __('Partager par e-mail') }}"
                title="{{ __('E-mail') }}"
                class="inline-grid size-11 shrink-0 place-items-center text-[#52695f] transition-colors hover:bg-emerald-100/80 hover:text-emerald-800 focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-700/50 motion-reduce:transition-none dark:text-zinc-300 dark:hover:bg-zinc-700/50 dark:hover:text-emerald-300"
            >
                <flux:icon.envelope class="size-5" aria-hidden="true" />
            </a>
        @endif
    </div>

    <p
        class="min-h-4 pt-1 text-xs text-[#71877e] dark:text-[#91a89f]"
        aria-live="polite"
        x-text="copyFailed ? @js(__('Impossible de copier le lien. Utilisez le bouton de partage de votre navigateur.')) : (copied ? @js(__('Lien copié dans le presse-papiers.')) : '')"
    ></p>
</section>
