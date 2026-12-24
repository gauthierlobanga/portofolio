<x-layouts::main title="{{ __('Gestion des Cookies') }}">
    <div class="legal-document-hero relative flex min-h-[15rem] flex-col items-center justify-center overflow-hidden bg-white py-10 dark:bg-zinc-950 sm:py-12">
        {{-- Décoration d'arrière-plan épurée --}}
        <div class="pointer-events-none absolute inset-0 z-0 flex justify-center">
            {{-- Gradient subtil --}}
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[38rem] max-w-[90vw] -translate-x-1/2 rounded-full bg-linear-to-br from-amber-100/40 via-transparent to-transparent blur-[72px] dark:from-amber-900/20 dark:to-transparent">
            </div>
            {{-- Grid Pattern --}}
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]">
            </div>
        </div>

        @php $settings = app(\App\Settings\CookieSettings::class); @endphp
        <div class="relative z-10 mx-auto w-full min-w-0 max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center text-center">
                {{-- Icône Cookie Moderne --}}
                <div class="relative mb-5 flex size-14 items-center justify-center rounded-md bg-amber-50 p-3 shadow-sm ring-1 ring-amber-900/10 dark:bg-amber-950/40 dark:ring-amber-400/15">
                    <svg xmlns="http://www.w3.org/2000/svg" class="relative size-7 text-amber-600 dark:text-amber-400" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/>
                        <path d="M8.5 8.5v.01"/>
                        <path d="M16 15.5v.01"/>
                        <path d="M12 12v.01"/>
                        <path d="M11 17v.01"/>
                        <path d="M7 14v.01"/>
                    </svg>
                </div>

                <flux:badge color="amber" class="mb-4 rounded-sm px-3 py-1 text-xs">{{ $settings->hero_badge ?: 'Confidentialité & Transparence' }}</flux:badge>

                <h1 class="site-public-hero-title text-balance font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ $settings->hero_title ?: 'Gestion des Cookies' }}
                </h1>

                <p class="site-public-hero-subtitle mt-4 max-w-2xl text-zinc-600 dark:text-zinc-400">
                    {{ $settings->hero_subtitle ?: 'Nous valorisons votre vie privée. Découvrez comment nous utilisons les cookies pour améliorer votre expérience de navigation et sécuriser vos données.' }}
                </p>
            </div>
        </div>
    </div>

    <div class="relative z-0 mx-auto w-full min-w-0 max-w-5xl px-4 pb-14 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-8">
        <div class="mx-auto min-w-0 max-w-[72ch] border border-zinc-200/80 bg-white/85 px-4 py-5 shadow-sm sm:px-7 sm:py-8 dark:border-white/[0.08] dark:bg-zinc-900/35">

            <div
                class="legal-prose fi-prose max-w-none"
                @php
                    $content = app(\App\Settings\CookieSettings::class)->content;
                @endphp
                @if (!empty($content) && isset($content['type']))
                    {!! str((new \Tiptap\Editor())->setContent($content)->getHTML())->sanitizeHtml() !!}
                @else
                    <p>{{ __('Contenu en cours de rédaction...') }}</p>
                @endif
                <h2>{{ __('Mesure d’audience facultative') }}</h2>
                <p>{{ __('Après votre accord, GauDev mesure certains usages avec un identifiant pseudonymisé conservé jusqu’à 30 jours; les événements internes sont supprimés après 90 jours. Si un identifiant de mesure GA4 est configuré, Google Analytics se charge uniquement après ce consentement et mesure les pages publiques. Cette intégration n’envoie pas l’identité du compte, les recherches, les saisies de formulaires ni les URL des espaces privés. La conservation des données dans Google Analytics dépend de la durée configurée dans la propriété GA4.') }}</p>
                <p>{{ __('Vous pouvez modifier ou retirer votre choix à tout moment depuis cette page. Les cookies nécessaires au fonctionnement du site restent actifs.') }}</p>
                <h2>{{ __('Fonctionnalités d’intelligence artificielle facultatives') }}</h2>
                <p>La recherche sémantique transmet la requête au fournisseur d’embeddings configuré pour la comparer à l’index de contenus publics. L’assistant transmet au fournisseur la question et de courts extraits publics pertinents. La création de l’index transmet également les textes des contenus publics. Ces transmissions sont indépendantes du consentement aux cookies analytiques; les requêtes ne sont pas enregistrées dans l’historique applicatif.</p>
                <button type="button" onclick="Livewire.dispatch('open-cookie-preferences')" class="mt-2 inline-flex min-h-10 max-w-full items-center justify-center rounded-sm bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 motion-reduce:transition-none">{{ __('Gérer mes préférences') }}</button>
            </div>
        </div>
    </div>
</x-layouts::main>
