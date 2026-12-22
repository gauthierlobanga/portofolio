<x-layouts::main title="{{ __('Politique de Confidentialité') }}">
    <div class="legal-document-hero relative flex min-h-[15rem] flex-col items-center justify-center overflow-hidden bg-white py-10 dark:bg-zinc-950 sm:py-12">
        {{-- Décoration d'arrière-plan épurée --}}
        <div class="pointer-events-none absolute inset-0 z-0 flex justify-center">
            {{-- Gradient subtil --}}
            <div class="absolute top-[-20%] left-1/2 aspect-square w-[38rem] max-w-[90vw] -translate-x-1/2 rounded-full bg-linear-to-br from-blue-100/40 via-transparent to-transparent blur-[72px] dark:from-blue-900/20 dark:to-transparent">
            </div>
            {{-- Grid Pattern --}}
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-[size:24px_24px] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]">
            </div>
        </div>

        @php $settings = app(\App\Settings\PrivacySettings::class); @endphp
        <div class="relative z-10 mx-auto w-full min-w-0 max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center text-center">
                {{-- Icône Privacy Moderne --}}
                <div class="relative mb-5 flex size-14 items-center justify-center rounded-md bg-blue-50 p-3 shadow-sm ring-1 ring-blue-900/10 dark:bg-blue-950/40 dark:ring-blue-400/15">
                    <svg xmlns="http://www.w3.org/2000/svg" class="relative size-7 text-blue-600 dark:text-blue-400" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </div>

                <flux:badge color="blue" class="mb-4 rounded-sm px-3 py-1 text-xs">{{ $settings->hero_badge ?: 'Données Personnelles' }}</flux:badge>
                
                <h1 class="site-public-hero-title text-balance font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ $settings->hero_title ?: 'Politique de Confidentialité' }}
                </h1>
                
                <p class="site-public-hero-subtitle mt-4 max-w-2xl text-zinc-600 dark:text-zinc-400">
                    {{ $settings->hero_subtitle ?: 'Nous accordons une importance primordiale à la protection et au respect de vos données personnelles.' }}
                </p>
            </div>
        </div>
    </div>

    <div class="relative z-0 mx-auto w-full min-w-0 max-w-5xl px-4 pb-14 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-8">
        <div class="mx-auto min-w-0 max-w-[72ch] border border-zinc-200/80 bg-white/85 px-4 py-5 shadow-sm sm:px-7 sm:py-8 dark:border-white/[0.08] dark:bg-zinc-900/35">

            <div
                class="legal-prose fi-prose max-w-none"
                @php
                    $content = app(\App\Settings\PrivacySettings::class)->content;
                @endphp
                @if (!empty($content) && isset($content['type']))
                    {!! str((new \Tiptap\Editor())->setContent($content)->getHTML())->sanitizeHtml() !!}
                @else
                    <p>{{ __('Contenu en cours de rédaction...') }}</p>
                @endif
                <h2>{{ __('Mesures d’audience et suivi de la plateforme') }}</h2>
                <p>{{ __('Les pages consultées, la présence en ligne, les appareils, les systèmes, les sources de visite et le journal des actions sont mesurés uniquement après votre consentement analytique. Les événements des comptes connectés peuvent être liés au compte : route, type d’action et résultat de la requête. Le journal ne conserve pas les adresses IP, les valeurs de formulaire ni le contenu des appels Livewire. Les événements sont supprimés après 90 jours et les présences après 30 jours d’inactivité.') }}</p>
                <h2>{{ __('Assistant GauDev') }}</h2>
                <p>{{ __('Les questions adressées à l’assistant servent à rechercher des contenus publics de GauDev. Si un fournisseur d’intelligence artificielle est configuré, la question et les courts extraits publics correspondants lui sont transmis pour produire une réponse. Les questions ne sont pas enregistrées dans l’historique applicatif.') }}</p>
                <p>La recherche sémantique est déclenchée à votre demande. Votre requête est envoyée au fournisseur d’embeddings configuré pour la comparer aux contenus publics indexés. Lors de la création ou du renouvellement quotidien de l’index, les textes des articles publiés, projets et services actifs, formations publiées et compétences sont également transmis à ce fournisseur. L’index et ses vecteurs sont conservés dans le cache applicatif pendant deux jours; le texte de vos requêtes n’est pas ajouté à cet index.</p>
                <p>{{ __('Les statistiques éventuelles sur l’assistant ne conservent que la longueur de la question et le nombre de sources, après votre consentement analytique. La requête de recherche sémantique n’est pas enregistrée dans les statistiques.') }}</p>
                <p>{{ __('Les notifications de formation sont conservées dans votre espace de compte afin de vous informer du traitement de vos inscriptions. Vous pouvez les consulter et les marquer comme lues depuis la page Notifications.') }}</p>
            </div>
        </div>
    </div>
</x-layouts::main>
