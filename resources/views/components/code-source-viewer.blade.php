@props([
    'code',
    'title' => 'Code source remis',
])

<div
    x-data="submissionCodeViewer(@js(base64_encode((string) $code)))"
    class="submission-code-viewer overflow-hidden rounded-2xl border border-[#303542] bg-[#262a33] text-[#e3e6eb] shadow-sm"
>
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 bg-[#20242d] px-4 py-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl border border-[#3c4351] bg-[#292e39] text-[#00e8c6]">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16" />
                </svg>
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-[#eef0f5]">{{ $title }}</span>
                <span class="mt-0.5 flex items-center gap-2 text-[11px] text-[#99a1b2]">
                    <span class="rounded-md border border-[#424958] bg-[#2b303b] px-1.5 py-0.5 font-mono uppercase tracking-wide text-[#c74ded]" x-text="languageLabel"></span>
                    <span x-text="`${lineCount} lignes`"></span>
                    <span class="size-1 rounded-full bg-[#747d8d]"></span>
                    <span>{{ __('Lecture seule') }}</span>
                </span>
            </span>
        </div>

        <div class="flex items-center gap-1.5">
            <button type="button" @click="search()" class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#3b414e] bg-[#292e39] px-3 text-xs font-medium text-[#d5d9e2] transition-colors hover:border-[#00bfa5] hover:text-[#00e8c6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00e8c6]" aria-label="{{ __('Rechercher dans le code') }}">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
                <span class="hidden sm:inline">{{ __('Rechercher') }}</span>
            </button>
            <button type="button" @click="toggleWrap()" :aria-pressed="wrap" class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#3b414e] bg-[#292e39] px-3 text-xs font-medium text-[#d5d9e2] transition-colors hover:border-[#00bfa5] hover:text-[#00e8c6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00e8c6]" aria-label="{{ __('Activer ou désactiver le retour à la ligne') }}">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 10h12a4 4 0 1 1 0 8h-2m0 0 3-3m-3 3 3 3M4 14h5" /></svg>
                <span class="hidden sm:inline">{{ __('Retour ligne') }}</span>
            </button>
            <button type="button" @click="copy()" class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#3b414e] bg-[#292e39] px-3 text-xs font-medium text-[#d5d9e2] transition-colors hover:border-[#00bfa5] hover:text-[#00e8c6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00e8c6]" aria-live="polite">
                <svg x-show="!copied" aria-hidden="true" viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="8" width="12" height="12" rx="2"></rect><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"></path></svg>
                <svg x-cloak x-show="copied" aria-hidden="true" viewBox="0 0 24 24" class="size-4 text-[#9bf872]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"></path></svg>
                <span x-text="copied ? 'Copié' : 'Copier'"></span>
            </button>
            <button type="button" @click="toggleFullscreen()" class="grid size-9 place-items-center rounded-lg border border-[#3b414e] bg-[#292e39] text-[#d5d9e2] transition-colors hover:border-[#00bfa5] hover:text-[#00e8c6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00e8c6]" :aria-label="fullscreen ? 'Quitter le plein écran' : 'Afficher en plein écran'">
                <svg x-show="!fullscreen" aria-hidden="true" viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M3 16v3a2 2 0 0 0 2 2h3" /></svg>
                <svg x-cloak x-show="fullscreen" aria-hidden="true" viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 8H5a2 2 0 0 1-2-2V3M16 8h3a2 2 0 0 0 2-2V3M21 21v-3a2 2 0 0 0-2-2h-3M3 21v-3a2 2 0 0 1 2-2h3" /></svg>
            </button>
        </div>
    </header>

    <div class="flex items-center justify-between gap-3 border-b border-white/5 bg-[#262a33] px-4 py-2 text-[11px] text-[#98a0b0]">
        <span class="flex min-w-0 items-center gap-2 truncate font-mono"><span class="size-2 shrink-0 rounded-full bg-[#9bf872]"></span><span x-text="fileName"></span></span>
        <span class="flex shrink-0 items-center gap-4 font-mono"><span x-text="`Ln ${cursorLine}, Col ${cursorColumn}`"></span><span>{{ __('UTF-8') }}</span></span>
    </div>

    <div x-ref="shell" class="submission-code-shell relative">
        <pre x-show="!ready" :style="`height: ${editorHeight}px`" class="submission-code-fallback overflow-auto p-4 text-[13px] leading-[22px]"><code>{{ $code }}</code></pre>
        <div x-cloak x-show="ready" x-ref="editor" wire:ignore :style="`height: ${editorHeight}px`" class="submission-code-editor w-full" aria-label="{{ __('Code source en lecture seule') }}"></div>
        <div x-cloak x-show="error" class="border-t border-amber-400/20 bg-amber-300/10 px-4 py-2 text-xs text-amber-200" role="status">{{ __('L’éditeur enrichi est indisponible. Le code reste consultable ci-dessus.') }}</div>
    </div>
</div>
