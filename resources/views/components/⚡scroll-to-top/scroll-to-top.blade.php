<div wire:cloak x-data="scrollToTop" x-show="show" x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-8 scale-90"
    x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-300"
    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
    x-transition:leave-end="opacity-0 translate-y-8 scale-90"
    class="pointer-events-none fixed bottom-[calc(1.25rem+env(safe-area-inset-bottom))] right-[calc(1rem+env(safe-area-inset-right))] z-50 sm:bottom-[calc(2rem+env(safe-area-inset-bottom))] sm:right-[calc(2rem+env(safe-area-inset-right))]">
    <button type="button" aria-label="{{ __('Remonter en haut de la page') }}" x-on:click="scrollToTop()"
        class="pointer-events-auto inline-flex min-h-12 min-w-12 touch-manipulation select-none items-center justify-center rounded-full border border-emerald-600/15 bg-white/95 shadow-lg shadow-emerald-950/10 backdrop-blur-sm transition-colors duration-200 hover:border-emerald-600/30 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-emerald-400/20 dark:bg-[#0c1815]/95 dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/10 dark:focus-visible:ring-offset-[#050d0b] sm:justify-start sm:pl-1.5 sm:pr-5">
        {{-- Icône --}}
        <span
            class="relative isolate grid size-10 shrink-0 place-items-center overflow-hidden rounded-full bg-emerald-800 text-white dark:bg-emerald-500 dark:text-[#06130e]">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
            </svg>
        </span>
        {{-- Texte (masqué sur mobile) --}}
        <span
            class="hidden pl-2 overflow-hidden whitespace-nowrap text-sm font-medium text-zinc-900 dark:text-zinc-100 sm:block"
            data-text>
            {{ __('Retour en haut') }}
        </span>
    </button>
</div>
