@props(['sessions', 'nextSession', 'sessionTopic', 'search'])

@php
    $topics = [
        'all' => 'Toutes',
        'laravel' => 'Laravel',
        'livewire' => 'Livewire',
        'react' => 'React',
    ];
    $nextSessionSeats =
        $nextSession?->capacity === null
            ? null
            : max(0, (int) $nextSession->capacity - (int) ($nextSession->reserved_seats_count ?? 0));
    $nextSessionOccupancy =
        $nextSession && (int) $nextSession->capacity > 0
            ? min(
                100,
                (int) round(((int) ($nextSession->reserved_seats_count ?? 0) / (int) $nextSession->capacity) * 100),
            )
            : 0;
@endphp

<div class="font-outfit text-zinc-900 dark:text-zinc-100">
    <section
        class="relative isolate overflow-hidden border-b border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950">
        <div aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-[linear-gradient(to_right,rgba(20,83,45,0.045)_1px,transparent_1px),linear-gradient(to_bottom,rgba(20,83,45,0.045)_1px,transparent_1px)] bg-size-[72px_72px] dark:bg-[linear-gradient(to_right,rgba(148,163,184,0.045)_1px,transparent_1px),linear-gradient(to_bottom,rgba(148,163,184,0.045)_1px,transparent_1px)]">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-36 top-32 hidden size-148 rounded-full border border-emerald-900/10 dark:border-emerald-200/10 lg:block">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-16 top-48 hidden size-108 rounded-full border border-emerald-700/20 dark:border-emerald-400/20 lg:block">
        </div>
        <div class="relative mx-auto max-w-7xl px-5 pb-16 pt-8 sm:px-8 sm:pb-20 sm:pt-10 lg:px-12 lg:pb-24">
            <nav aria-label="{{ __('Fil d’Ariane') }}"
                class="flex flex-wrap items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                <a href="{{ route('home') }}" wire:navigate
                    class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('formations.index') }}" wire:navigate
                    class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Formations') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-zinc-800 dark:text-zinc-200">{{ __('En présentiel') }}</span>
            </nav>

            <nav class="mt-7 inline-flex rounded-2xl border border-zinc-200 bg-white/80 p-1 dark:border-zinc-800 dark:bg-zinc-900/80"
                aria-label="{{ __('Format des formations') }}">
                <a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl px-4 text-sm font-semibold text-zinc-600 transition hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white">
                    <flux:icon.computer-desktop class="size-4" /> {{ __('En ligne') }}
                </a>
                <a href="{{ route('formations.index', ['format' => 'in_person']) }}" wire:navigate aria-current="page"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                    <flux:icon.map-pin class="size-4" /> {{ __('En présentiel') }}
                </a>
            </nav>

            <div
                class="relative mt-12 grid items-center gap-10 lg:mt-16 lg:grid-cols-[minmax(0,1.08fr)_minmax(22rem,0.92fr)] lg:gap-16">
                <div class="max-w-3xl">
                    <p
                        class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                        <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        {{ __('Formations en présentiel') }}
                    </p>
                    <h1
                        class="mt-5 text-4xl font-bold leading-[1.08] tracking-tight text-zinc-950 dark:text-white sm:text-5xl lg:text-6xl">
                        {{ __('Apprenez en salle,') }}<br><span class="text-emerald-700 dark:text-emerald-400">{{ __('avec un formateur à
                            vos côtés.') }}</span>
                    </h1>
                    <p class="mt-6 max-w-2xl text-lg leading-8 text-zinc-600 dark:text-zinc-300 sm:text-xl">
                        {{ __('Des sessions pratiques en petit groupe pour maîtriser Laravel, Livewire, React et Inertia.js :
                        vous codez, vous posez vos questions, vous repartez avec un vrai projet.') }}
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="#sessions"
                            class="inline-flex min-h-13 items-center gap-3 rounded-xl bg-emerald-600 px-6 py-3 font-semibold text-white transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                            {{ __('Voir les prochaines sessions') }} <flux:icon.arrow-down class="size-4" />
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate
                            class="inline-flex min-h-13 items-center justify-center rounded-xl border border-zinc-300 px-6 py-3 font-semibold text-zinc-800 transition hover:border-emerald-600 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-100 dark:hover:border-emerald-500 dark:hover:text-emerald-300">{{ __('Nous
                            contacter') }}</a>
                    </div>
                </div>

                <div class="relative mx-auto flex min-h-88 w-full max-w-xl items-center justify-center lg:min-h-108">
                    <div aria-hidden="true"
                        class="absolute size-88 rounded-full border border-zinc-300/60 dark:border-zinc-700/60 sm:size-104">
                    </div>
                    <div aria-hidden="true"
                        class="absolute size-68 rounded-full border border-emerald-600/30 dark:border-emerald-400/30 sm:size-84">
                    </div>
                    <div aria-hidden="true"
                        class="absolute inset-0 bg-[radial-gradient(circle_at_68%_42%,rgba(16,185,129,0.12),transparent_48%)]">
                    </div>
                    @if ($nextSession)
                        <article
                            class="relative z-10 w-full max-w-lg rounded-3xl border border-zinc-200 bg-white/95 p-6 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/95 sm:p-7">
                            <span
                                class="inline-flex rounded-full border border-emerald-600/50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-500/60 dark:text-emerald-300">{{ __('Prochaine
                                session') }}</span>
                            <div class="mt-5 flex items-center gap-4">
                                <div
                                    class="grid size-20 shrink-0 overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-100 text-center dark:border-zinc-700 dark:bg-zinc-800">
                                    <span
                                        class="bg-emerald-600 py-1 text-2xs font-bold uppercase tracking-widest text-white dark:bg-emerald-500 dark:text-zinc-950">{{ $nextSession->start_date?->translatedFormat('M') ?? 'Date' }}</span>
                                    <span
                                        class="grid place-items-center text-xl font-bold text-zinc-900 dark:text-white">{{ $nextSession->start_date?->format('d') ?? '—' }}</span>
                                </div>
                                <div class="min-w-0">
                                    <h2 class="font-semibold leading-snug text-zinc-950 dark:text-white">
                                        {{ $nextSession->title }}</h2>
                                    <p class="mt-2 flex items-center gap-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                                        <flux:icon.map-pin class="size-4" />
                                        {{ $nextSession->location ?: 'Lieu communiqué après inscription' }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-6 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                                <div class="flex items-center justify-between gap-4 text-sm"><span
                                        class="text-zinc-500 dark:text-zinc-400">{{ __('Places') }}</span><strong
                                        class="text-zinc-900 dark:text-zinc-100">{{ $nextSessionSeats === null ? 'Inscriptions ouvertes' : $nextSessionSeats . ' restantes' }}</strong>
                                </div>
                                <div class="mt-3 h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800"><span
                                        class="block h-full rounded-full bg-emerald-500"
                                        style="width: {{ $nextSessionOccupancy }}%"></span></div>
                            </div>
                        </article>
                    @else
                        <article
                            class="relative z-10 w-full max-w-lg rounded-3xl border border-zinc-200 bg-white/95 p-6 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/95 sm:p-7">
                            <span
                                class="inline-flex rounded-full border border-emerald-600/50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-500/60 dark:text-emerald-300">{{ __('Prochaine
                                session') }}</span>
                            <div class="mt-5 flex items-center gap-4">
                                <div
                                    class="grid size-20 shrink-0 place-items-center rounded-2xl border border-emerald-700/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300">
                                    <flux:icon.calendar-days class="size-8" />
                                </div>
                                <div>
                                    <h2 class="font-semibold text-zinc-950 dark:text-white">{{ __('Le calendrier se prépare') }}
                                    </h2>
                                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Contactez-nous
                                        pour être informé des prochaines dates.') }}</p>
                                </div>
                            </div>
                            <div class="mt-6 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                                <div class="flex items-center gap-3 text-sm text-zinc-600 dark:text-zinc-300"><span
                                        class="grid size-10 place-items-center rounded-xl border border-emerald-600/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300">
                                        <flux:icon.users class="size-5" />
                                    </span><span><span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ __('Petit
                                            groupe') }}</span><strong class="text-zinc-900 dark:text-white">{{ __('Un accompagnement
                                            personnalisé') }}</strong></span></div>
                            </div>
                        </article>
                    @endif
                    <div
                        class="absolute -bottom-2 right-0 z-20 flex items-center gap-3 rounded-2xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-800 dark:bg-zinc-900 sm:right-2">
                        <span
                            class="grid size-11 place-items-center rounded-xl border border-emerald-600/30 bg-emerald-50 text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <flux:icon.users class="size-5" />
                        </span>
                        <span><span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ __('Petit groupe') }}</span><strong
                                class="text-sm text-zinc-900 dark:text-white">{{ __('Échanges en direct') }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900/40"
        aria-label="{{ __('Les atouts des sessions en présentiel') }}">
        <div class="mx-auto grid max-w-7xl gap-5 px-5 py-6 sm:grid-cols-2 sm:px-8 lg:grid-cols-4 lg:px-12">
            @foreach ([['icon' => 'user', 'title' => 'Formateur présent', 'detail' => 'Réponses en direct'], ['icon' => 'code', 'title' => 'Ateliers pratiques', 'detail' => 'Vous codez en séance'], ['icon' => 'users', 'title' => 'Petits groupes', 'detail' => 'Un suivi personnalisé'], ['icon' => 'trophy', 'title' => 'Projet concret', 'detail' => 'Vous repartez avec']] as $benefit)
                <div class="flex items-center gap-3.5" wire:key="classroom-benefit-{{ $benefit['title'] }}">
                    <span
                        class="grid size-12 shrink-0 place-items-center rounded-xl border border-emerald-700/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300">
                        @if ($benefit['icon'] === 'user')
                            <flux:icon.user class="size-5" />
                        @elseif ($benefit['icon'] === 'code')
                            <flux:icon.code-bracket class="size-5" />
                        @elseif ($benefit['icon'] === 'users')
                            <flux:icon.users class="size-5" />
                        @else
                            <flux:icon.trophy class="size-5" />
                        @endif
                    </span>
                    <span><strong
                            class="block text-sm font-semibold text-zinc-900 dark:text-white">{{ $benefit['title'] }}</strong><span
                            class="mt-1 block text-sm text-zinc-500 dark:text-zinc-400">{{ $benefit['detail'] }}</span></span>
                </div>
            @endforeach
        </div>
    </section>

    <section
        class="border-b border-zinc-200 bg-zinc-50 px-5 py-16 dark:border-zinc-800 dark:bg-zinc-950 sm:px-8 sm:py-20 lg:px-12"
        aria-labelledby="classroom-benefits-title">
        <div class="mx-auto max-w-7xl">
            <p
                class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Pourquoi le
                présentiel') }}
            </p>
            <h2 id="classroom-benefits-title"
                class="mt-3 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Apprendre
                ensemble, plus vite') }}</h2>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([['icon' => 'chat', 'title' => 'Des réponses immédiates', 'detail' => 'Bloqué sur une erreur ? Le formateur est à côté de vous pour débloquer la situation et expliquer.'], ['icon' => 'bolt', 'title' => 'Un rythme soutenu', 'detail' => 'Des journées structurées, sans distraction, pour avancer beaucoup plus vite qu’en autonomie.'], ['icon' => 'users', 'title' => 'Un groupe qui motive', 'detail' => 'Travaillez en binôme, comparez vos solutions et créez des liens avec les autres participants.'], ['icon' => 'check', 'title' => 'Un résultat concret', 'detail' => 'Chaque session se termine par une réalisation que vous pouvez montrer et réutiliser.']] as $item)
                    <article wire:key="classroom-reason-{{ $item['title'] }}"
                        class="min-h-64 rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900 sm:p-7">
                        <span
                            class="grid size-12 place-items-center rounded-xl border border-emerald-700/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300">
                            @if ($item['icon'] === 'chat')
                                <flux:icon.chat-bubble-left-right class="size-5" />
                            @elseif ($item['icon'] === 'bolt')
                                <flux:icon.bolt class="size-5" />
                            @elseif ($item['icon'] === 'users')
                                <flux:icon.users class="size-5" />
                            @else
                                <flux:icon.check class="size-5" />
                            @endif
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-zinc-950 dark:text-white">{{ $item['title'] }}</h3>
                        <p class="mt-3 leading-7 text-zinc-600 dark:text-zinc-400">{{ $item['detail'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="sessions"
        class="scroll-mt-24 border-b border-zinc-200 bg-emerald-50/50 px-5 py-16 dark:border-zinc-800 dark:bg-emerald-950/10 sm:px-8 sm:py-20 lg:px-12"
        aria-labelledby="classroom-sessions-title">
        <div class="mx-auto max-w-7xl">
            <p
                class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Calendrier') }}
            </p>
            <div class="mt-3 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div>
                    <h2 id="classroom-sessions-title"
                        class="text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Prochaines
                        sessions') }}</h2>
                    <p class="mt-3 max-w-2xl text-zinc-600 dark:text-zinc-400">{{ __('Choisissez une date et retrouvez le
                        programme complet de votre atelier.') }}</p>
                </div>
                <label class="relative block w-full sm:max-w-xs"><span class="sr-only">{{ __('Rechercher une
                        session') }}</span><flux:icon.magnifying-glass
                        class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" /><input
                        type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Rechercher un atelier') }}"
                        class="min-h-11 w-full rounded-xl border border-zinc-200 bg-white py-2 pl-10 pr-3 text-sm text-zinc-900 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"></label>
            </div>
            <div class="mt-6 flex flex-wrap gap-2" role="group" aria-label="{{ __('Filtrer les sessions par technologie') }}">
                @foreach ($topics as $topic => $label)
                    <button type="button" wire:click.preserve-scroll="setSessionTopic('{{ $topic }}')"
                        aria-pressed="{{ $sessionTopic === $topic ? 'true' : 'false' }}"
                        class="rounded-full border px-4 py-2.5 text-sm font-semibold transition {{ $sessionTopic === $topic ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-zinc-950' : 'border-zinc-200 bg-white text-zinc-600 hover:border-emerald-500 hover:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:text-emerald-300' }}">{{ $label }}</button>
                @endforeach
            </div>

            <div class="mt-7 space-y-4">
                @forelse ($sessions as $session)
                    @php
                        $remainingSeats =
                            $session->capacity === null
                                ? null
                                : max(0, (int) $session->capacity - (int) ($session->reserved_seats_count ?? 0));
                        $occupancy =
                            (int) $session->capacity > 0
                                ? min(
                                    100,
                                    (int) round(
                                        ((int) ($session->reserved_seats_count ?? 0) / (int) $session->capacity) * 100,
                                    ),
                                )
                                : 0;
                    @endphp
                    <article wire:key="classroom-session-{{ $session->getKey() }}"
                        class="grid gap-5 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:grid-cols-[auto_minmax(0,1fr)_minmax(8rem,0.7fr)_auto] sm:items-center sm:gap-6 sm:p-6">
                        <div
                            class="grid size-20 shrink-0 overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-50 text-center dark:border-zinc-700 dark:bg-zinc-800">
                            <span
                                class="bg-emerald-600 py-1 text-2xs font-bold uppercase tracking-widest text-white dark:bg-emerald-500 dark:text-zinc-950">{{ $session->start_date?->translatedFormat('M') ?? 'Date' }}</span><span
                                class="grid place-items-center text-2xl font-bold text-zinc-900 dark:text-white">{{ $session->start_date?->format('d') ?? '—' }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap gap-2"><span
                                    class="rounded-full border border-emerald-700/40 px-3 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-500/50 dark:text-emerald-300">{{ $session->niveau ?: 'Tous niveaux' }}</span><span
                                    class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ __('Présentiel') }}</span>
                            </div>
                            <h3 class="mt-2 text-lg font-semibold leading-snug text-zinc-950 dark:text-white">
                                {{ $session->title }}</h3>
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-zinc-500 dark:text-zinc-400">
                                <span class="inline-flex items-center gap-1.5"><flux:icon.calendar-days
                                        class="size-4" />{{ $session->start_date?->translatedFormat('d M Y') ?? 'Date à confirmer' }}
                                    @if ($session->end_date && (!$session->start_date || !$session->end_date->isSameDay($session->start_date)))
                                        – {{ $session->end_date->translatedFormat('d M Y') }}
                                    @endif
                                </span>
                                <span class="inline-flex items-center gap-1.5"><flux:icon.map-pin
                                        class="size-4" />{{ $session->location ?: 'Lieu communiqué après inscription' }}</span>
                            </div>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center justify-between gap-2"><strong
                                    class="text-lg font-bold text-zinc-950 dark:text-white">{{ (float) ($session->price ?? 0) > 0 ? \Illuminate\Support\Number::currency((float) $session->price, $session->currency ?: 'EUR', locale: 'fr') : 'Gratuit' }}</strong><span
                                    class="text-xs text-zinc-500 dark:text-zinc-400">{{ $remainingSeats === null ? 'Places ouvertes' : $remainingSeats . ' restantes' }}</span>
                            </div>
                            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800"><span
                                    class="block h-full rounded-full bg-emerald-500"
                                    style="width: {{ $occupancy }}%"></span></div>
                        </div>
                        <a href="{{ route('formations.show', ['formation' => $session->slug]) }}#reservation"
                            wire:navigate
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ __('Voir
                            la session') }} <flux:icon.arrow-right class="size-4" /></a>
                    </article>
                @empty
                    <div
                        class="rounded-2xl border border-dashed border-zinc-300 bg-white/70 px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900/60">
                        <span
                            class="mx-auto grid size-14 place-items-center rounded-2xl border border-emerald-700/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300"><flux:icon.calendar-days
                                class="size-6" /></span>
                        <h3 class="mt-4 text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Aucune session publiée
                            pour le moment') }}</h3>
                        <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            {{ __('Écrivez-nous pour être informé dès qu’une nouvelle date est disponible.') }}</p>
                        <a href="{{ route('contact') }}" wire:navigate
                            class="mt-5 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-emerald-700 px-5 font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-500 dark:text-emerald-300 dark:hover:bg-emerald-950/50">{{ __('Être
                            prévenu des prochaines dates') }} <flux:icon.arrow-right class="size-4" /></a>
                    </div>
                @endforelse
            </div>
            @if ($sessions->hasPages())
                <div class="mt-7">{{ $sessions->links() }}</div>
            @endif
            <p class="mt-6 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Vous ne trouvez pas de date qui vous convient ?') }} <a
                    href="{{ route('contact') }}" wire:navigate
                    class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Écrivez-nous') }}</a> {{ __('pour
                être prévenu de la prochaine session.') }}</p>
        </div>
    </section>

    <section
        class="border-b border-zinc-200 bg-white px-5 py-16 dark:border-zinc-800 dark:bg-zinc-950 sm:px-8 sm:py-20 lg:px-12"
        aria-labelledby="classroom-compare-title">
        <div class="mx-auto max-w-7xl">
            <p
                class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Comparer') }}
            </p>
            <h2 id="classroom-compare-title"
                class="mt-3 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('En ligne ou en
                présentiel ?') }}</h2>
            <div class="mt-8 grid gap-5 lg:grid-cols-2">
                @foreach ([['mode' => 'En ligne', 'description' => 'Pour avancer seul, à votre rythme, depuis n’importe où.', 'items' => ['Vous apprenez quand vous voulez', 'Leçons vidéo, exercices et quiz', 'Questions dans l’espace de discussion', 'Suivi de votre progression en ligne'], 'current' => false], ['mode' => 'En présentiel', 'description' => 'Pour progresser vite, avec un formateur et un groupe.', 'items' => ['Formateur présent, réponses en direct', 'Ateliers pratiques en petit groupe', 'Un calendrier fixe qui vous garde motivé', 'Échanges avec les autres participants'], 'current' => true]] as $comparison)
                    <article wire:key="format-comparison-{{ $comparison['mode'] }}"
                        class="rounded-2xl border {{ $comparison['current'] ? 'border-emerald-600/50 bg-emerald-50/30 dark:border-emerald-500/50 dark:bg-emerald-950/10' : 'border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900/60' }} p-6 sm:p-8">
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3"><span
                                    class="grid size-12 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                                    @if ($comparison['current'])
                                    <flux:icon.map-pin class="size-5" />@else<flux:icon.computer-desktop
                                            class="size-5" />
                                    @endif
                                </span>
                                <h3 class="text-xl font-semibold text-zinc-950 dark:text-white">
                                    {{ $comparison['mode'] }}</h3>
                            </div>
                            @if ($comparison['current'])
                                <span
                                    class="rounded-full border border-emerald-700/40 px-3 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-500/50 dark:text-emerald-300">{{ __('Cette
                                    page') }}</span>
                            @endif
                        </div>
                        <p class="mt-4 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            {{ $comparison['description'] }}</p>
                        <ul class="mt-5 space-y-3">
                            @foreach ($comparison['items'] as $item)
                                <li wire:key="format-item-{{ $loop->parent->index }}-{{ $loop->index }}"
                                    class="flex items-start gap-3 text-sm text-zinc-700 dark:text-zinc-300">
                                    <flux:icon.check
                                        class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ $comparison['current'] ? '#sessions' : route('formations.index', ['format' => 'online']) }}"
                            @if (!$comparison['current']) wire:navigate @endif
                            class="mt-6 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl {{ $comparison['current'] ? 'bg-emerald-600 px-5 text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950' : 'border border-zinc-300 px-5 font-semibold text-zinc-800 hover:border-emerald-600 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-200 dark:hover:text-emerald-300' }}">{{ $comparison['current'] ? 'Choisir une session' : 'Voir les formations en ligne' }}
                            <flux:icon.arrow-right class="size-4" /></a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section
        class="border-b border-zinc-200 bg-emerald-50/50 px-5 py-16 dark:border-zinc-800 dark:bg-emerald-950/10 sm:px-8 sm:py-20 lg:px-12"
        aria-labelledby="classroom-place-title">
        <div class="mx-auto grid max-w-7xl items-center gap-8 lg:grid-cols-2 lg:gap-14">
            <div>
                <p
                    class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                    <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Lieu et accès') }}
                </p>
                <h2 id="classroom-place-title"
                    class="mt-3 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Où nous
                    trouver') }}</h2>
                <div class="mt-7 space-y-3">
                    @foreach ([['icon' => 'map-pin', 'label' => 'Adresse', 'value' => $nextSession?->location ?: 'Adresse communiquée avec les prochaines dates'], ['icon' => 'clock', 'label' => 'Horaires des sessions', 'value' => 'Les horaires sont précisés sur chaque session'], ['icon' => 'phone', 'label' => 'Contact', 'value' => 'Une question avant de réserver ? Écrivez-nous.']] as $detail)
                        <div wire:key="classroom-location-{{ $detail['label'] }}"
                            class="flex items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                            <span
                                class="grid size-12 shrink-0 place-items-center rounded-xl border border-emerald-700/20 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-300">
                                @if ($detail['icon'] === 'map-pin')
                                    <flux:icon.map-pin class="size-5" />
                                @elseif ($detail['icon'] === 'clock')
                                    <flux:icon.clock class="size-5" />
                                @else
                                    <flux:icon.phone class="size-5" />
                                @endif
                            </span><span><span
                                    class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $detail['label'] }}</span><strong
                                    class="mt-1 block text-sm text-zinc-900 dark:text-white">{{ $detail['value'] }}</strong></span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div
                class="relative isolate min-h-72 overflow-hidden rounded-3xl border border-zinc-200 bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-900">
                <div aria-hidden="true"
                    class="absolute inset-0 bg-[linear-gradient(to_right,rgba(20,83,45,0.10)_1px,transparent_1px),linear-gradient(to_bottom,rgba(20,83,45,0.10)_1px,transparent_1px)] bg-size-[42px_42px] dark:bg-[linear-gradient(to_right,rgba(148,163,184,0.09)_1px,transparent_1px),linear-gradient(to_bottom,rgba(148,163,184,0.09)_1px,transparent_1px)]">
                </div>
                <div aria-hidden="true"
                    class="absolute left-[10%] top-[18%] h-14 w-32 rounded-xl border border-zinc-300/70 bg-white/50 dark:border-zinc-700 dark:bg-zinc-800/50">
                </div>
                <div aria-hidden="true"
                    class="absolute -left-8 top-[58%] h-5 w-[120%] -rotate-12 bg-white/90 dark:bg-zinc-950/80"></div>
                <div aria-hidden="true"
                    class="absolute left-[48%] -top-10 h-[130%] w-5 rotate-12 bg-white/90 dark:bg-zinc-950/80"></div>
                <span
                    class="absolute left-1/2 top-1/2 grid size-14 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-emerald-600 text-white shadow-lg shadow-emerald-950/20 dark:bg-emerald-500 dark:text-zinc-950"><flux:icon.map-pin
                        class="size-7" /></span><span
                    class="absolute bottom-4 right-4 rounded-full bg-zinc-950/85 px-3 py-1 font-mono text-[11px] text-zinc-200">{{ __('Lieu
                    de formation') }}</span>
            </div>
        </div>
    </section>

    <section class="px-5 py-16 dark:bg-zinc-950 sm:px-8 sm:py-20 lg:px-12" aria-labelledby="classroom-faq-title"
        x-data="{ open: null }">
        <div class="mx-auto max-w-4xl">
            <p
                class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>{{ __('Questions
                fréquentes') }}
            </p>
            <h2 id="classroom-faq-title"
                class="mt-3 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Avant de
                réserver') }}</h2>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-zinc-600 dark:text-zinc-400 sm:text-base">{{ __('Retrouvez les
                informations utiles pour préparer votre session, réserver votre place et choisir la formation qui vous
                convient.') }}</p>
            <div
                class="mt-8 divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
                @foreach ([['question' => 'Que dois-je prévoir pour le jour de la session ?', 'answer' => 'La page de chaque session précise le matériel nécessaire. Sauf indication contraire, prévoyez votre ordinateur portable et de quoi prendre des notes.'], ['question' => 'Quelles sont les modalités de paiement ?', 'answer' => 'Les modalités de règlement vous sont communiquées après réception de votre demande de réservation. Vous pouvez préciser votre situation dans le formulaire afin que nous vous renseignions.'], ['question' => 'Puis-je reporter ma réservation si je ne peux plus venir ?', 'answer' => 'Contactez-nous dès que possible. Nous vous indiquerons les possibilités de report selon les places disponibles pour les prochaines sessions.'], ['question' => 'Quel niveau faut-il avoir pour s’inscrire ?', 'answer' => 'Le niveau attendu est indiqué sur la page de chaque session. Consultez les prérequis de la formation ou écrivez-nous si vous souhaitez vérifier qu’elle vous correspond.']] as $faq)
                    <article wire:key="classroom-faq-{{ $loop->index }}" class="py-1">
                        <h3>
                            <button type="button"
                                class="group flex w-full items-center justify-between gap-5 py-5 text-left font-semibold text-zinc-900 transition-colors hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-inset dark:text-white dark:hover:text-emerald-300"
                                @click="open = open === {{ $loop->iteration }} ? null : {{ $loop->iteration }}"
                                :aria-expanded="open === {{ $loop->iteration }}"
                                aria-controls="classroom-faq-answer-{{ $loop->index }}">
                                <span class="text-base">{{ $faq['question'] }}</span>
                                <span
                                    class="grid size-9 shrink-0 place-items-center rounded-full border border-zinc-200 text-emerald-700 transition-transform dark:border-zinc-700 dark:text-emerald-300"
                                    :class="open === {{ $loop->iteration }} ? 'rotate-180' : ''" aria-hidden="true">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                    </svg>
                                </span>
                            </button>
                        </h3>
                        <div id="classroom-faq-answer-{{ $loop->index }}" x-cloak
                            x-show="open === {{ $loop->iteration }}" x-collapse>
                            <p
                                class="max-w-3xl pb-5 pr-2 text-sm leading-7 text-zinc-600 dark:text-zinc-400 sm:pr-12 sm:text-base">
                                {{ $faq['answer'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            <div
                class="relative isolate mt-12 overflow-hidden rounded-3xl border border-zinc-200 bg-white p-7 dark:border-zinc-800 dark:bg-zinc-900 sm:p-10 lg:p-12">
                <div aria-hidden="true"
                    class="absolute -right-16 -top-24 size-72 rounded-full border border-emerald-700/10 dark:border-emerald-400/10">
                </div>
                <div aria-hidden="true"
                    class="absolute -right-4 -top-12 size-48 rounded-full border border-emerald-700/20 dark:border-emerald-400/20">
                </div>
                <div class="relative max-w-3xl">
                    <h2 class="text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">{{ __('Réservez
                        votre') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('place.') }}</span></h2>
                    <p class="mt-4 max-w-2xl leading-7 text-zinc-600 dark:text-zinc-400">{{ __('Les groupes sont limités pour
                        garder un vrai suivi. Choisissez votre session ou posez-nous une question.') }}</p>
                    <div class="mt-7 flex flex-wrap gap-3"><a href="#sessions"
                            class="inline-flex min-h-12 items-center justify-center rounded-xl bg-emerald-600 px-5 font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950">{{ __('Voir
                            les sessions') }}</a><a href="{{ route('contact') }}" wire:navigate
                            class="inline-flex min-h-12 items-center justify-center rounded-xl border border-zinc-300 px-5 font-semibold text-zinc-800 hover:border-emerald-600 dark:border-zinc-700 dark:text-zinc-100 dark:hover:border-emerald-500">{{ __('Poser
                            une question') }}</a></div>
                </div>
            </div>
        </div>
    </section>
</div>
