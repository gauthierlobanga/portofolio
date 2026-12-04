<x-layouts::main title="{{ __('Mentions Légales') }}">
    <div class="relative flex min-h-[22rem] flex-col items-center justify-center overflow-hidden bg-white py-14 dark:bg-zinc-950 sm:py-16">
        {{-- Décoration d'arrière-plan épurée --}}
        <div class="pointer-events-none absolute inset-0 z-0 flex justify-center">
            {{-- Gradient subtil --}}
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[800px] -translate-x-1/2 rounded-full bg-linear-to-br from-zinc-200/40 via-transparent to-transparent blur-[100px] dark:from-zinc-800/20 dark:to-transparent">
            </div>
            {{-- Grid Pattern --}}
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]">
            </div>
        </div>

        @php $settings = app(\App\Settings\LegalSettings::class); @endphp
        <div class="relative z-10 mx-auto max-w-5xl px-6 lg:px-8">
            <div class="flex flex-col items-center text-center">
                {{-- Icône Legal Moderne --}}
                <div class="relative mb-8 flex h-24 w-24 items-center justify-center rounded-3xl bg-linear-to-b from-zinc-50 to-white p-4 shadow-xl shadow-zinc-900/5 ring-1 ring-zinc-900/10 transition-transform duration-500 hover:scale-105 dark:from-zinc-900/20 dark:to-zinc-900 dark:shadow-zinc-900/20 dark:ring-zinc-500/20">
                    <div class="absolute inset-0 rounded-3xl bg-zinc-500/10 blur-xl dark:bg-zinc-500/20"></div>
                    <svg xmlns="http://www.w3.org/2000/svg" class="relative h-12 w-12 text-zinc-600 dark:text-zinc-400 drop-shadow-sm transition-transform duration-500 hover:rotate-12" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/>
                        <path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/>
                        <path d="M7 21h10"/>
                        <path d="M12 3v18"/>
                        <path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>
                    </svg>
                </div>

                <flux:badge color="zinc" class="mb-6 rounded-full px-4 py-1.5 text-sm shadow-sm">{{ $settings->hero_badge ?: 'Informations Juridiques' }}</flux:badge>
                
                <h1 class="text-balance text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">
                    {{ $settings->hero_title ?: 'Mentions Légales' }}
                </h1>
                
                <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-400 sm:text-lg">
                    {{ $settings->hero_subtitle ?: 'Transparence et conformité concernant l\'édition et l\'hébergement de la plateforme.' }}
                </p>
            </div>
        </div>
    </div>

    <div class="relative z-0 mx-auto max-w-4xl px-6 pb-24 pt-8 lg:px-8">
        <div class="mx-auto max-w-3xl">

            <div
                class="fi-prose max-w-none"
                @php
                    $content = app(\App\Settings\LegalSettings::class)->content;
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
