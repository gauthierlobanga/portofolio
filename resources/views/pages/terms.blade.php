<x-layouts::main title="{{ __('Conditions Générales d\'Utilisation') }}">
    <div class="relative flex min-h-[22rem] flex-col items-center justify-center overflow-hidden bg-white py-14 dark:bg-zinc-950 sm:py-16">
        {{-- Décoration d'arrière-plan épurée --}}
        <div class="pointer-events-none absolute inset-0 z-0 flex justify-center">
            {{-- Gradient subtil --}}
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[800px] -translate-x-1/2 rounded-full bg-linear-to-br from-emerald-100/40 via-transparent to-transparent blur-[100px] dark:from-emerald-900/20 dark:to-transparent">
            </div>
            {{-- Grid Pattern --}}
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]">
            </div>
        </div>

        @php $settings = app(\App\Settings\TermsSettings::class); @endphp
        <div class="relative z-10 mx-auto max-w-5xl px-6 lg:px-8">
            <div class="flex flex-col items-center text-center">
                {{-- Icône Terms Moderne --}}
                <div class="relative mb-8 flex h-24 w-24 items-center justify-center rounded-3xl bg-linear-to-b from-emerald-50 to-white p-4 shadow-xl shadow-emerald-900/5 ring-1 ring-emerald-900/10 transition-transform duration-500 hover:scale-105 dark:from-emerald-900/20 dark:to-zinc-900 dark:shadow-emerald-900/20 dark:ring-emerald-500/20">
                    <div class="absolute inset-0 rounded-3xl bg-emerald-500/10 blur-xl dark:bg-emerald-500/20"></div>
                    <svg xmlns="http://www.w3.org/2000/svg" class="relative h-12 w-12 text-emerald-600 dark:text-emerald-400 drop-shadow-sm transition-transform duration-500 hover:rotate-12" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" x2="8" y1="13" y2="13"/>
                        <line x1="16" x2="8" y1="17" y2="17"/>
                        <line x1="10" x2="8" y1="9" y2="9"/>
                    </svg>
                </div>

                <flux:badge color="emerald" class="mb-6 rounded-full px-4 py-1.5 text-sm shadow-sm">{{ $settings->hero_badge ?: 'Règles d\'Usage' }}</flux:badge>
                
                <h1 class="text-balance text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">
                    {{ $settings->hero_title ?: 'Conditions d\'Utilisation' }}
                </h1>
                
                <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-400 sm:text-lg">
                    {{ $settings->hero_subtitle ?: 'Les règles régissant l\'utilisation de notre plateforme web et nos services.' }}
                </p>
            </div>
        </div>
    </div>

    <div class="relative z-0 mx-auto max-w-4xl px-6 pb-24 pt-8 lg:px-8">
        <div class="mx-auto max-w-3xl">

            <div
                class="fi-prose max-w-none"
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
