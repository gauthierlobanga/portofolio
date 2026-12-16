<x-layouts::main title="{{ __('Gestion des Cookies') }}">
    <div class="relative flex min-h-[22rem] flex-col items-center justify-center overflow-hidden bg-white py-14 dark:bg-zinc-950 sm:py-16">
        {{-- Décoration d'arrière-plan épurée --}}
        <div class="pointer-events-none absolute inset-0 z-0 flex justify-center">
            {{-- Gradient subtil --}}
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[800px] -translate-x-1/2 rounded-full bg-linear-to-br from-amber-100/40 via-transparent to-transparent blur-[100px] dark:from-amber-900/20 dark:to-transparent">
            </div>
            {{-- Grid Pattern --}}
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]">
            </div>
        </div>

        @php $settings = app(\App\Settings\CookieSettings::class); @endphp
        <div class="relative z-10 mx-auto max-w-5xl px-6 lg:px-8">
            <div class="flex flex-col items-center text-center">
                {{-- Icône Cookie Moderne --}}
                <div class="relative mb-8 flex h-24 w-24 items-center justify-center rounded-3xl bg-linear-to-b from-amber-50 to-white p-4 shadow shadow-amber-900/5 ring-1 ring-amber-900/10 transition-transform duration-500 hover:scale-105 dark:from-amber-900/20 dark:to-zinc-900 dark:shadow-amber-900/20 dark:ring-amber-500/20">
                    <div class="absolute inset-0 rounded-3xl bg-amber-500/10 blur-xl dark:bg-amber-500/20"></div>
                    <svg xmlns="http://www.w3.org/2000/svg" class="relative h-12 w-12 text-amber-600 dark:text-amber-400 drop-shadow-sm transition-transform duration-500 hover:rotate-12" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/>
                        <path d="M8.5 8.5v.01"/>
                        <path d="M16 15.5v.01"/>
                        <path d="M12 12v.01"/>
                        <path d="M11 17v.01"/>
                        <path d="M7 14v.01"/>
                    </svg>
                </div>

                <flux:badge color="amber" class="mb-6 rounded-full px-4 py-1.5 text-sm shadow-sm">{{ $settings->hero_badge ?: 'Confidentialité & Transparence' }}</flux:badge>

                <h1 class="text-balance text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">
                    {{ $settings->hero_title ?: 'Gestion des Cookies' }}
                </h1>

                <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-400 sm:text-lg">
                    {{ $settings->hero_subtitle ?: 'Nous valorisons votre vie privée. Découvrez comment nous utilisons les cookies pour améliorer votre expérience de navigation et sécuriser vos données.' }}
                </p>
            </div>
        </div>
    </div>

    <div class="relative z-0 mx-auto max-w-4xl px-6 pb-24 pt-8 lg:px-8">
        <div class="mx-auto max-w-3xl">

            <div
                class="fi-prose max-w-none"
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
                <button type="button" onclick="Livewire.dispatch('open-cookie-preferences')" class="mt-2 inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">{{ __('Gérer mes préférences') }}</button>
            </div>
        </div>
    </div>
</x-layouts::main>
