<x-layouts::main :title="{{ __('\'Analytique GauDev\'') }}">
    <main class="min-h-screen bg-zinc-50 px-5 py-12 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 sm:px-8 lg:py-16">
        <section class="mx-auto max-w-6xl">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Pilotage · 30 derniers jours') }}</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Analytique GauDev') }}</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Suivi agrégé du parcours de visite, des recherches, des inscriptions et des prises de contact. Les événements sont collectés uniquement après consentement analytique.') }}</p>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 dark:border-emerald-900 dark:bg-emerald-950/40">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">{{ __('Visiteurs pseudonymisés') }}</p>
                    <p class="mt-1 text-3xl font-bold text-emerald-950 dark:text-emerald-100">{{ number_format($uniqueVisitors, 0, ',', ' ') }}</p>
                </div>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($cards as $event => $card)
                    <article class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-sm font-semibold text-zinc-600 dark:text-zinc-400">{{ $card['label'] }}</p>
                        <p class="mt-4 text-4xl font-bold tracking-tight">{{ number_format($card['events'], 0, ',', ' ') }}</p>
                        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-500">{{ number_format($card['visitors'], 0, ',', ' ') }} visiteur{{ $card['visitors'] === 1 ? '' : 's' }} distinct{{ $card['visitors'] === 1 ? '' : 's' }}</p>
                    </article>
                @endforeach
            </div>

            <section class="mt-10" aria-labelledby="conversion-funnel-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Conversion · 30 derniers jours') }}</p>
                        <h2 id="conversion-funnel-heading" class="mt-2 text-2xl font-bold tracking-tight">{{ __('Parcours formation') }}</h2>
                    </div>
                    <p class="max-w-xl text-xs leading-5 text-zinc-500 dark:text-zinc-500">{{ __('Les étapes sont rapprochées à l’aide du cookie analytique consenti du même navigateur.') }}</p>
                </div>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    @foreach ($funnel as $step)
                        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                            <p class="text-sm font-semibold text-zinc-600 dark:text-zinc-400">{{ $step['label'] }}</p>
                            <div class="mt-4 flex items-end justify-between gap-4">
                                <p class="text-3xl font-bold tracking-tight">{{ number_format($step['visitors'], 0, ',', ' ') }}</p>
                                @if ($step['rate'] !== null)
                                    <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-300">{{ number_format($step['rate'], 1, ',', ' ') }} %</p>
                                @else
                                    <p class="text-xs text-zinc-500 dark:text-zinc-500">{{ __('Base de calcul') }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
            <p class="mt-6 text-xs leading-5 text-zinc-500 dark:text-zinc-500">{{ __('Aucune adresse IP, identité de compte, question ou expression de recherche n’est enregistrée dans ces statistiques. Les événements sont supprimés après 90 jours.') }}</p>
        </section>
    </main>
</x-layouts::main>
