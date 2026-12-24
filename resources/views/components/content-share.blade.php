@props([
    'title',
    'label' => null,
])

@php
    $label ??= __('Partager cette page');
    $shareUrl = request()->url();
    $shareTitle = (string) $title;
    $mailShareUrl = 'mailto:?'.http_build_query([
        'subject' => $shareTitle,
        'body' => $shareTitle.' — '.$shareUrl,
    ], encoding_type: PHP_QUERY_RFC3986);
@endphp

<section
    class="border-t border-emerald-950/[0.05] pt-4 dark:border-white/[0.055]"
    x-data="socialShare()"
    data-share-url="{{ $shareUrl }}"
    data-share-title="{{ $shareTitle }}"
    aria-label="{{ $label }}"
>
    <div class="mb-3 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="font-sans text-sm font-semibold text-[#10231c] dark:text-white">{{ $label }}</h2>
        </div>
        <button
            type="button"
            @click="share()"
            class="inline-flex size-9 shrink-0 items-center justify-center rounded-sm border border-transparent text-[#5c746a] transition-colors hover:bg-emerald-500/[0.05] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/35 focus-visible:ring-offset-2 dark:text-[#a4b9b1] dark:hover:text-emerald-300 dark:focus-visible:ring-offset-[#0c1815]"
            aria-label="{{ __('Partager cette page') }}"
            title="{{ __('Partager cette page') }}"
        >
            <flux:icon.share class="size-4" aria-hidden="true" />
        </button>
    </div>

    <div class="flex flex-wrap items-center gap-1">
        <button type="button" @click="share('facebook')" aria-label="{{ __('Partager sur Facebook') }}" title="Facebook"
            class="grid size-9 place-items-center rounded-sm text-[#667a72] transition-colors hover:bg-[#1877F2]/[0.07] hover:text-[#1877F2] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1877F2]/50 focus-visible:ring-offset-2 dark:text-[#a4b9b1] dark:hover:bg-[#1877F2]/10 dark:focus-visible:ring-offset-[#0c1815]">
            <svg class="size-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M13.2 21v-8.2H16l.4-3.2h-3.2V7.5c0-.9.3-1.5 1.6-1.5h1.7V3.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.3H7v3.2h2.8V21h3.4Z" /></svg>
        </button>
        <button type="button" @click="share('twitter')" aria-label="{{ __('Partager sur X') }}" title="X"
            class="grid size-9 place-items-center rounded-sm text-[#667a72] transition-colors hover:bg-zinc-900/[0.06] hover:text-zinc-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-700/50 focus-visible:ring-offset-2 dark:text-[#a4b9b1] dark:hover:bg-white/[0.06] dark:hover:text-white dark:focus-visible:ring-offset-[#0c1815]">
            <svg class="size-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 15.1 5.9 22H2.8l7.3-8.4L2.3 2h6.5l4.5 6.3L18.9 2Zm-1.1 18h1.7L7.8 3.9H6L17.8 20Z" /></svg>
        </button>
        <button type="button" @click="share('linkedin')" aria-label="{{ __('Partager sur LinkedIn') }}" title="LinkedIn"
            class="grid size-9 place-items-center rounded-sm text-[#667a72] transition-colors hover:bg-[#0A66C2]/[0.07] hover:text-[#0A66C2] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0A66C2]/50 focus-visible:ring-offset-2 dark:text-[#a4b9b1] dark:hover:bg-[#0A66C2]/10 dark:focus-visible:ring-offset-[#0c1815]">
            <svg class="size-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.2 3.4a2.3 2.3 0 1 1-4.6 0 2.3 2.3 0 0 1 4.6 0ZM1 8h3.8v13H1V8Zm6.2 0h3.6v1.8h.1A4 4 0 0 1 14.5 7c4 0 4.7 2.6 4.7 6V21h-3.8v-7.1c0-1.7 0-3.8-2.3-3.8s-2.7 1.8-2.7 3.7V21H7.2V8Z" /></svg>
        </button>
        <button type="button" @click="share('whatsapp')" aria-label="{{ __('Partager sur WhatsApp') }}" title="WhatsApp"
            class="grid size-9 place-items-center rounded-sm text-[#667a72] transition-colors hover:bg-[#25D366]/[0.08] hover:text-[#159447] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#25D366]/50 focus-visible:ring-offset-2 dark:text-[#a4b9b1] dark:hover:bg-[#25D366]/10 dark:hover:text-[#45dc7d] dark:focus-visible:ring-offset-[#0c1815]">
            <svg class="size-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.1 2a9.8 9.8 0 0 0-8.4 14.8L2.4 22l5.3-1.3A9.9 9.9 0 1 0 12.1 2Zm0 17.9a8 8 0 0 1-4.1-1.1l-.3-.2-3.1.8.8-3-.2-.3a8 8 0 1 1 6.9 3.8Zm4.4-6c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.2-.6.8-.8.9-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.3.1-.5l.4-.4.2-.4c.1-.2 0-.3 0-.4-.1-.1-.5-1.3-.7-1.8-.2-.5-.4-.4-.5-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 2 0 1.1.8 2.2.9 2.4.1.2 1.6 2.5 3.8 3.4.5.2 1 .4 1.3.4.5.2 1 .1 1.4.1.4-.1 1.3-.5 1.5-1 .2-.5.2-.9.1-1-.1-.1-.2-.2-.4-.3Z" /></svg>
        </button>
        <button type="button" @click="copyLink()" :aria-label="copyFailed ? @js(__('Copie impossible')) : (copied ? @js(__('Lien copié')) : @js(__('Copier le lien')))" :title="copyFailed ? @js(__('Copie impossible')) : (copied ? @js(__('Lien copié')) : @js(__('Copier le lien')))"
            class="grid size-9 place-items-center rounded-sm text-[#667a72] transition-colors hover:bg-emerald-500/[0.05] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/35 focus-visible:ring-offset-2 dark:text-[#a4b9b1] dark:hover:bg-emerald-400/10 dark:hover:text-emerald-300 dark:focus-visible:ring-offset-[#0c1815]">
            <flux:icon.clipboard-document class="size-4" x-show="!copied && !copyFailed" aria-hidden="true" />
            <flux:icon.check class="size-4 text-emerald-600 dark:text-emerald-300" x-show="copied" x-cloak aria-hidden="true" />
            <flux:icon.exclamation-triangle class="size-4 text-amber-600 dark:text-amber-300" x-show="copyFailed" x-cloak aria-hidden="true" />
        </button>
        <a href="{{ $mailShareUrl }}" aria-label="{{ __('Partager par e-mail') }}" title="{{ __('E-mail') }}"
            class="grid size-9 place-items-center rounded-sm text-[#667a72] transition-colors hover:bg-emerald-500/[0.05] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/35 focus-visible:ring-offset-2 dark:text-[#a4b9b1] dark:hover:bg-emerald-400/10 dark:hover:text-emerald-300 dark:focus-visible:ring-offset-[#0c1815]">
            <flux:icon.envelope class="size-4" aria-hidden="true" />
        </a>
    </div>
    <p class="mt-2 min-h-4 text-xs text-[#71877e] dark:text-[#91a89f]" aria-live="polite" x-text="copyFailed ? @js(__('Impossible de copier le lien. Utilisez le bouton de partage de votre navigateur.')) : (copied ? @js(__('Lien copié dans le presse-papiers.')) : '')"></p>
</section>
