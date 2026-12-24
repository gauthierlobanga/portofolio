<x-layouts::main title="{{ __('Conditions Générales d\'Utilisation') }}">
    <div class="legal-document-hero relative flex min-h-[15rem] flex-col items-center justify-center overflow-hidden bg-white py-10 dark:bg-zinc-950 sm:py-12">
        {{-- Décoration d'arrière-plan épurée --}}
        <div class="pointer-events-none absolute inset-0 z-0 flex justify-center">
            {{-- Gradient subtil --}}
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[38rem] max-w-[90vw] -translate-x-1/2 rounded-full bg-linear-to-br from-emerald-100/40 via-transparent to-transparent blur-[72px] dark:from-emerald-900/20 dark:to-transparent">
            </div>
            {{-- Grid Pattern --}}
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]">
            </div>
        </div>

        @php $settings = app(\App\Settings\TermsSettings::class); @endphp
        <div class="relative z-10 mx-auto w-full min-w-0 max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center text-center">
                {{-- Icône Terms Moderne --}}
                <div class="relative mb-5 flex size-14 items-center justify-center rounded-md bg-emerald-50 p-3 shadow-sm ring-1 ring-emerald-900/10 dark:bg-emerald-950/40 dark:ring-emerald-400/15">
                    <svg xmlns="http://www.w3.org/2000/svg" class="relative size-7 text-emerald-600 dark:text-emerald-400" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" x2="8" y1="13" y2="13"/>
                        <line x1="16" x2="8" y1="17" y2="17"/>
                        <line x1="10" x2="8" y1="9" y2="9"/>
                    </svg>
                </div>

                <flux:badge color="emerald" class="mb-4 rounded-sm px-3 py-1 text-xs">{{ $settings->hero_badge ?: 'Règles d\'Usage' }}</flux:badge>
                
                <h1 class="site-public-hero-title text-balance font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ $settings->hero_title ?: 'Conditions d\'Utilisation' }}
                </h1>
                
                <p class="site-public-hero-subtitle mt-4 max-w-2xl text-zinc-600 dark:text-zinc-400">
                    {{ $settings->hero_subtitle ?: 'Les règles régissant l\'utilisation de notre plateforme web et nos services.' }}
                </p>
            </div>
        </div>
    </div>

    <div class="relative z-0 mx-auto w-full min-w-0 max-w-5xl px-4 pb-14 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-8">
        <div class="mx-auto min-w-0 max-w-[72ch] border border-zinc-200/80 bg-white/85 px-4 py-5 shadow-sm sm:px-7 sm:py-8 dark:border-white/[0.08] dark:bg-zinc-900/35">

            <div
                class="legal-prose fi-prose max-w-none"
                @php
                    $content = app(\App\Settings\TermsSettings::class)->content;
                @endphp
                @if (!empty($content) && isset($content['type']))
                    {!! str((new \Tiptap\Editor())->setContent($content)->getHTML())->sanitizeHtml() !!}
                @else
                    <p>{{ __('Contenu en cours de rédaction...') }}</p>
                @endif
            </div>
        </div>
    </div>
</x-layouts::main>
