@props([
    'formation',
    'availableSeats',
    'canRegister',
    'canAccessLearningContent' => false,
    'existingRegistration',
    'objectives',
    'registrationSuccessMessage',
    'isBookmarked',
    'admissionRequired' => false,
    'admissionPassed' => true,
    'admissionAssessment' => null,
    'selectedModule' => null,
    'selectedModuleSummary' => '',
    'canAccessSelectedModule' => false,
])

@php
    $metadata = is_array($formation->meta) ? $formation->meta : [];
    $learningObjectives = collect($objectives)->filter(
        fn(mixed $objective): bool => is_string($objective) && filled($objective),
    );
    if ($learningObjectives->isEmpty()) {
        $learningObjectives = collect($metadata['outcomes'] ?? ($metadata['objectives'] ?? []))->filter(
            fn(mixed $objective): bool => is_string($objective) && filled($objective),
        );
    }
    $prerequisites = $metadata['prerequisites'] ?? ($metadata['prerequis'] ?? []);
    $prerequisites = is_array($prerequisites)
        ? $prerequisites
        : (filled($prerequisites)
            ? preg_split('/\s*[·,;\n]+\s*/u', (string) $prerequisites, -1, PREG_SPLIT_NO_EMPTY)
            : []);
    $programModules = $formation->modules->where('is_active', true)->sortBy('sort_order')->values();
    $titleParts = explode(', ', $formation->localized('title'), 2);
    $occupiedSeats = $formation->registrationSeatsTaken();
    $seatProgress =
        (int) $formation->capacity > 0 ? min(100, (int) round(($occupiedSeats / (int) $formation->capacity) * 100)) : 0;
    $sessionLocation = trim((string) ($formation->localized('location') ?? ''));
    $mapsEmbedApiKey = config('services.google_maps.embed_api_key');
    $sessionMapEmbedUrl = filled($sessionLocation) && filled($mapsEmbedApiKey)
        ? 'https://www.google.com/maps/embed/v1/place?'.http_build_query([
            'key' => $mapsEmbedApiKey,
            'q' => $sessionLocation,
            'zoom' => 14,
        ], '', '&', PHP_QUERY_RFC3986)
        : null;
    $sessionMapDirectionsUrl = filled($sessionLocation)
        ? 'https://www.google.com/maps/dir/?'.http_build_query([
            'api' => 1,
            'destination' => $sessionLocation,
        ], '', '&', PHP_QUERY_RFC3986)
        : null;
@endphp

<div class="font-outfit text-zinc-900 dark:text-zinc-100">
    {{-- Hero --}}
    <section
        class="border-b border-emerald-950/[0.08] bg-[#f4faf8] px-4 pb-12 pt-8 sm:px-8 sm:pb-16 sm:pt-10 lg:px-12 dark:border-white/[0.08] dark:bg-[#050d0b]">
        <div class="mx-auto max-w-7xl">
            <nav aria-label="{{ __('Fil d’Ariane') }}"
                class="flex flex-wrap items-center gap-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                <a href="{{ route('home') }}" wire:navigate
                    class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-400">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 text-zinc-400" />
                <a href="{{ route('formations.index') }}" wire:navigate
                    class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-400">{{ __('Formations') }}</a>
                <flux:icon.chevron-right class="size-3.5 text-zinc-400" />
                <a href="{{ route('formations.index', ['format' => 'in_person']) }}" wire:navigate
                    class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-400">{{ __('En présentiel') }}</a>
                <flux:icon.chevron-right class="size-3.5 text-zinc-400" />
                <span class="truncate text-zinc-900 dark:text-zinc-100">{{ $formation->localized('title') }}</span>
            </nav>

            <div class="mt-8 grid items-start gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(20rem,0.72fr)] lg:gap-x-12 lg:gap-y-5">
                <div class="order-1 max-w-3xl lg:order-none lg:col-start-1 lg:row-start-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/30 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-500/30 dark:text-emerald-300">
                            <flux:icon.building-office-2 class="size-3.5" />
                            {{ __('Présentiel') }}
                        </span>
                        @if ($formation->niveau)
                            <span
                                class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300">
                                <flux:icon.signal class="size-3.5 text-zinc-400" />
                                {{ $formation->niveau }}
                            </span>
                        @endif
                        <span
                            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300">
                            <flux:icon.language class="size-3.5 text-zinc-400" />
                            {{ __('Français') }}
                        </span>
                    </div>

                    <h1
                        class="site-public-hero-title mt-5 font-bold tracking-tight text-zinc-950 dark:text-white">
                        {{ $titleParts[0] }}@if (isset($titleParts[1]))
                            <span class="text-emerald-700 dark:text-emerald-400">, {{ $titleParts[1] }}</span>
                        @endif
                    </h1>

                    <p class="site-public-hero-subtitle mt-4 max-w-3xl text-zinc-600 dark:text-zinc-300">
                        {{ $formation->localized('subtitle') ?: $formation->localizedPlainText('excerpt', 260) }}
                    </p>

                </div>

                {{-- Session Booking Card --}}
                <aside class="order-3 mx-auto w-full max-w-xl lg:order-none lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:mx-0" aria-label="{{ __('Réservation de la session') }}">
                    <div
                        class="overflow-hidden rounded-sm border border-emerald-950/[0.1] bg-white shadow-sm dark:border-white/[0.1] dark:bg-[#0c1815]">
                        <div class="h-1 w-full bg-gradient-to-r from-emerald-600 via-teal-400 to-emerald-300 dark:from-emerald-500 dark:via-teal-400 dark:to-cyan-300"></div>
                        <div class="p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                                    {{ __('Session présentielle') }}
                                </p>
                                <p class="mt-1 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">
                                    {{ $formation->currentPrice() > 0 ? \Illuminate\Support\Number::currency($formation->currentPrice(), $formation->currency ?: 'USD') : __('Gratuit') }}
                                </p>
                                @if ($formation->currentPrice() < (float) $formation->price)
                                    <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Tarif promotionnel') }}</p>
                                    <p class="text-sm text-zinc-500 line-through dark:text-zinc-400">{{ \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency ?: 'USD') }}</p>
                                @endif
                            </div>
                            <span class="grid size-11 shrink-0 place-items-center rounded-sm bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                <flux:icon.building-office-2 class="size-5" />
                            </span>
                        </div>

                        <div class="mt-5 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3.5 dark:border-white/[0.06] dark:bg-[#08120e]">
                            <div class="flex items-center justify-between gap-4 text-xs">
                                <span class="font-medium text-zinc-500 dark:text-zinc-400">{{ __('Places disponibles') }}</span>
                                <strong class="tabular-nums text-zinc-900 dark:text-zinc-100">
                                    {{ $availableSeats === null ? 'Inscriptions ouvertes' : ($availableSeats > 0 ? $availableSeats . ' restantes' : 'Complet') }}
                                </strong>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-xs bg-zinc-200 dark:bg-white/10">
                                <span class="block h-full rounded-xs bg-emerald-600 dark:bg-emerald-500"
                                    style="width: {{ $seatProgress }}%"></span>
                            </div>
                        </div>

                        <div class="mt-5 space-y-2.5">
                            @if ($canAccessLearningContent)
                                <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                    class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    {{ __('Accéder à la formation') }}
                                    <flux:icon.arrow-right class="size-4" />
                                </a>
                            @elseif ($canRegister)
                                <button type="button" wire:click="openRegistration"
                                    class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    <flux:icon.ticket class="size-4" />
                                    {{ __('Réserver ma place') }}
                                </button>
                            @elseif ($existingRegistration?->isOpen())
                                <div
                                    class="rounded-xs border border-emerald-600/25 bg-emerald-500/10 p-3.5 text-sm leading-6 text-emerald-950 dark:text-emerald-100">
                                    <strong>{{ __('Votre demande est déjà enregistrée.') }}</strong>
                                    <p class="mt-0.5 text-xs opacity-90">{{ __('Retrouvez son statut dans votre espace apprenant.') }}</p>
                                </div>
                                <a href="{{ route('formations.suivi') }}" wire:navigate
                                    class="inline-flex h-10 w-full items-center justify-center rounded-xs border border-emerald-950/[0.12] text-sm font-semibold text-zinc-800 transition hover:border-emerald-600 dark:border-white/[0.12] dark:text-zinc-100 dark:hover:border-emerald-500">
                                    {{ __('Voir mon espace apprenant') }}
                                </a>
                            @else
                                <button type="button" disabled
                                    class="inline-flex h-11 w-full cursor-not-allowed items-center justify-center rounded-xs bg-zinc-200 px-5 text-sm font-semibold text-zinc-500 dark:bg-white/10 dark:text-zinc-400">
                                    {{ __('Inscriptions fermées') }}
                                </button>
                            @endif

                            <div class="grid grid-cols-2 gap-2.5">
                                @auth
                                    <button type="button" wire:click="bookmark" wire:loading.attr="disabled" wire:target="bookmark"
                                        aria-pressed="{{ $isBookmarked ? 'true' : 'false' }}"
                                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] px-3 text-xs font-semibold text-zinc-700 transition hover:border-emerald-600/40 hover:text-emerald-800 disabled:opacity-60 dark:border-white/[0.1] dark:text-zinc-200 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                        <flux:icon.heart
                                            class="size-4 {{ $isBookmarked ? 'fill-current text-emerald-600 dark:text-emerald-400' : '' }}" />
                                        {{ $isBookmarked ? __('Favori') : __('Favoris') }}
                                    </button>
                                @else
                                    <a href="{{ route('login') }}"
                                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] px-3 text-xs font-semibold text-zinc-700 transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/[0.1] dark:text-zinc-200 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                        <flux:icon.heart class="size-4" />
                                        {{ __('Favoris') }}
                                    </a>
                                @endauth
                                <a href="{{ route('contact') }}" wire:navigate
                                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] px-3 text-xs font-semibold text-zinc-700 transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/[0.1] dark:text-zinc-200 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300">
                                    <flux:icon.chat-bubble-left-right class="size-4" />
                                    {{ __('Question') }}
                                </a>
                            </div>
                        </div>

                        <ul
                            class="mt-5 space-y-2.5 border-t border-emerald-950/[0.08] pt-5 text-sm text-zinc-600 dark:border-white/[0.08] dark:text-zinc-300">
                            <li class="flex items-start gap-2.5">
                                <flux:icon.check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Formateur présent pendant la session') }}
                            </li>
                            <li class="flex items-start gap-2.5">
                                <flux:icon.check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Supports et code source fournis') }}
                            </li>
                            <li class="flex items-start gap-2.5">
                                <flux:icon.check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Attestation de participation') }}
                            </li>
                            <li class="flex items-start gap-2.5">
                                <flux:icon.check class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Accès au cours en ligne après la session') }}
                            </li>
                        </ul>
                        </div>
                    </div>
                </aside>

                <div role="group" aria-label="{{ __('Informations sur la session') }}" class="order-2 grid gap-3 sm:grid-cols-2 lg:order-none lg:col-start-1 lg:row-start-2">
                    @foreach ([['label' => 'Dates', 'value' => $formation->start_date ? $formation->start_date->translatedFormat('d/m/Y') . ($formation->end_date && !$formation->end_date->isSameDay($formation->start_date) ? ' au ' . $formation->end_date->translatedFormat('d/m/Y') : '') : 'À confirmer', 'icon' => 'calendar-days'], ['label' => 'Durée', 'value' => filled(data_get($formation->meta, 'duration_hours')) ? data_get($formation->meta, 'duration_hours') . ' heures' : ($formation->start_date ? (int) $formation->start_date->diffInDays($formation->end_date ?? $formation->start_date) + 1 . ' jour' . ((int) $formation->start_date->diffInDays($formation->end_date ?? $formation->start_date) > 0 ? 's' : '') : 'À confirmer'), 'icon' => 'clock'], ['label' => 'Lieu', 'value' => $formation->localized('location') ?: 'Communiqué après inscription', 'icon' => 'map-pin'], ['label' => 'Groupe', 'value' => $formation->capacity ? $formation->capacity . ' participants max' : 'Petit groupe', 'icon' => 'users']] as $detail)
                        <div wire:key="session-fact-{{ $detail['label'] }}"
                            class="flex min-w-0 items-start gap-3 rounded-sm border border-emerald-950/[0.08] bg-white p-3.5 transition-colors hover:border-emerald-600/25 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-500/25">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                                @if ($detail['icon'] === 'calendar-days')
                                    <flux:icon.calendar-days class="size-4" />
                                @elseif ($detail['icon'] === 'clock')
                                    <flux:icon.clock class="size-4" />
                                @elseif ($detail['icon'] === 'map-pin')
                                    <flux:icon.map-pin class="size-4" />
                                @else
                                    <flux:icon.users class="size-4" />
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[11px] font-medium text-zinc-500 dark:text-zinc-400">{{ $detail['label'] }}</span>
                                <strong class="mt-0.5 block break-words text-sm leading-5 text-zinc-900 dark:text-white">{{ $detail['value'] }}</strong>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Objectives & Program --}}
    <section
        class="border-b border-emerald-950/[0.08] bg-white px-4 py-14 sm:px-8 sm:py-16 lg:px-12 dark:border-white/[0.08] dark:bg-[#050d0b]"
        aria-label="{{ __('Objectifs et programme de la formation') }}">
        <div class="mx-auto grid max-w-7xl gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(19rem,0.52fr)] lg:gap-16">
            <div>
                <section aria-labelledby="session-objectives-title"
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-6 sm:p-7 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <p
                        class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                        <flux:icon.sparkles class="size-3.5" />
                        {{ __('Objectifs') }}
                    </p>
                    <h2 id="session-objectives-title"
                        class="mt-2 text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                        {{ __('Ce que vous saurez faire') }}
                    </h2>
                    @if ($learningObjectives->isNotEmpty())
                        <ul class="mt-6 grid gap-x-8 gap-y-3.5 sm:grid-cols-2">
                            @foreach ($learningObjectives as $objective)
                                <li wire:key="session-objective-{{ $loop->index }}"
                                    class="flex items-start gap-2.5 text-sm leading-6 text-zinc-700 dark:text-zinc-300">
                                    <flux:icon.check-circle
                                        class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    {{ $objective }}
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-4 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            {{ __('Le programme détaillé et les objectifs seront précisés par le formateur avant la session.') }}
                        </p>
                    @endif
                </section>

                <section id="programme" class="mt-10 scroll-mt-24" aria-labelledby="session-program-title"
                    x-data="{
                        openModules: [1],
                        allIds: {{ $programModules->keys()->map(fn($i) => $i + 1)->values()->toJson() }},
                        toggleAll() {
                            if (this.openModules.length === this.allIds.length) {
                                this.openModules = [];
                            } else {
                                this.openModules = [...this.allIds];
                            }
                        },
                        toggle(id) {
                            if (this.openModules.includes(id)) {
                                this.openModules = this.openModules.filter(item => item !== id);
                            } else {
                                this.openModules.push(id);
                            }
                        }
                    }">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p
                                class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                                <flux:icon.queue-list class="size-3.5" />
                                {{ __('Programme') }}
                            </p>
                            <h2 id="session-program-title"
                                class="mt-1.5 text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                                {{ __('Jour par jour') }}
                            </h2>
                        </div>
                        @if ($programModules->count() > 1)
                            <button type="button" @click="toggleAll()"
                                class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:border-emerald-600/40 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-zinc-200">
                                <span x-text="openModules.length === allIds.length ? '{{ __('Tout réduire') }}' : '{{ __('Tout déplier') }}'"></span>
                            </button>
                        @endif
                    </div>

                    @if ($selectedModule)
                        <div class="mt-5 rounded-sm border border-emerald-600/30 bg-white p-5 dark:border-emerald-400/25 dark:bg-[#0c1815]">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-base font-bold text-zinc-950 dark:text-white">{{ $selectedModule->localized('title') }}</h3>
                                <button type="button" wire:click="setModule(null)"
                                    class="rounded-xs border border-emerald-950/[0.1] px-2.5 py-1 text-xs font-semibold text-zinc-700 dark:border-white/[0.1] dark:text-zinc-200">
                                    {{ __('Fermer') }}
                                </button>
                            </div>
                            @if ($canAccessSelectedModule && filled($selectedModuleSummary))
                                <p class="mt-3 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                                    {{ $selectedModuleSummary }}
                                </p>
                            @endif
                            @if ($canAccessSelectedModule)
                                <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                    class="mt-4 inline-flex h-9 items-center gap-2 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                    {{ __('Ouvrir l’espace d’apprentissage') }}
                                    <flux:icon.arrow-right class="size-3.5" />
                                </a>
                            @else
                                <div class="mt-3 rounded-xs border border-amber-500/25 bg-amber-500/10 p-3.5 text-xs leading-relaxed text-amber-950 dark:text-amber-200">
                                    <p class="font-semibold">{{ __('Contenu réservé aux apprenants inscrits et validés.') }}</p>
                                    @if ($existingRegistration?->isOpen() && $existingRegistration->payment_status === \App\Models\FormationRegistration::PAYMENT_PENDING)
                                        <p class="mt-1">{{ __('Votre accès sera ouvert dès que votre paiement sera confirmé.') }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="mt-6 space-y-2.5">
                        @forelse ($programModules as $module)
                            <article wire:key="session-program-module-{{ $module->getKey() }}"
                                class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#0c1815]">
                                <h3>
                                    <button type="button" class="flex w-full items-center gap-3.5 p-4 text-left"
                                        @click="toggle({{ $loop->iteration }})"
                                        :aria-expanded="openModules.includes({{ $loop->iteration }})">
                                        <span
                                            class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 font-mono text-xs font-bold text-emerald-800 dark:text-emerald-300">
                                            J{{ $loop->iteration }}
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <strong class="block text-sm font-semibold text-zinc-950 dark:text-white">{{ $module->localized('title') }}</strong>
                                            <span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">{{ __('Atelier pratique en présentiel') }}</span>
                                        </span>
                                        <flux:icon.chevron-down class="size-4 shrink-0 text-zinc-400 transition-transform duration-200"
                                            x-bind:class="openModules.includes({{ $loop->iteration }}) ? 'rotate-180' : ''" />
                                    </button>
                                </h3>
                                <div x-cloak x-show="openModules.includes({{ $loop->iteration }})" x-collapse
                                    class="border-t border-emerald-950/[0.08] bg-white px-4 py-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                    @php
                                        $showPublicModulePreview = ((float) ($formation->price ?? 0) <= 0 && ! $module->is_paid) || $canAccessLearningContent;
                                        $moduleSummary = \Illuminate\Support\Str::limit($module->localizedPlainText('description'), 220);
                                    @endphp
                                    @if ($showPublicModulePreview)
                                        <div class="text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                            {{ $moduleSummary }}
                                        </div>
                                    @else
                                        <div class="text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                                            {{ __('Contenu réservé aux apprenants inscrits.') }}
                                        </div>
                                    @endif
                                    @if (is_array($module->localized('objectives')) && count($module->localized('objectives')) > 0)
                                        <ul class="mt-3 space-y-2">
                                            @foreach ($module->localized('objectives') as $objective)
                                                <li wire:key="session-program-objective-{{ $module->getKey() }}-{{ $loop->index }}"
                                                    class="flex items-start gap-2.5 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                                    <flux:icon.check
                                                        class="mt-1 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    {{ $objective }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div
                                class="rounded-sm border border-dashed border-emerald-950/[0.15] px-5 py-8 text-sm leading-6 text-zinc-600 dark:border-white/[0.15] dark:text-zinc-400">
                                {{ __('Le programme est en cours de préparation. Écrivez-nous pour obtenir les informations disponibles.') }}
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="space-y-4">
                <section
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#0c1815]"
                    aria-labelledby="session-key-info-title">
                    <h2 id="session-key-info-title" class="text-base font-semibold text-zinc-950 dark:text-white">
                        {{ __('Informations clés') }}
                    </h2>
                    <dl class="mt-3 divide-y divide-emerald-950/[0.06] text-xs dark:divide-white/[0.06]">
                        <div class="flex items-center justify-between py-2">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Format') }}</dt>
                            <dd class="font-semibold text-zinc-900 dark:text-white">{{ __('En présentiel') }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Niveau') }}</dt>
                            <dd class="font-semibold text-zinc-900 dark:text-white">{{ $formation->niveau ?: __('Tous niveaux') }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Modules') }}</dt>
                            <dd class="font-semibold text-zinc-900 dark:text-white">{{ $programModules->count() }}</dd>
                        </div>
                    </dl>
                </section>

                @if ($formation->assessments->isNotEmpty())
                    <section
                        class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#0c1815]"
                        aria-labelledby="session-assessments-title">
                        <h2 id="session-assessments-title" class="text-base font-semibold text-zinc-950 dark:text-white">
                            {{ __('Évaluations disponibles') }}
                        </h2>
                        <ul class="mt-3 space-y-2">
                            @foreach ($formation->assessments as $formationAssessment)
                                <li wire:key="session-assessment-{{ $formationAssessment->getKey() }}"
                                    class="rounded-xs border border-emerald-950/[0.08] bg-white p-3 text-xs dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <span class="font-semibold text-zinc-950 dark:text-white">{{ $formationAssessment->localized('title') }}</span>
                                    <p class="mt-0.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                                        {{ __('Seuil :') }} {{ (int) $formationAssessment->passing_score }} %
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section
                    class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#0c1815]"
                    aria-labelledby="session-prerequisites-title">
                    <h2 id="session-prerequisites-title" class="text-base font-semibold text-zinc-950 dark:text-white">
                        {{ __('Prérequis') }}
                    </h2>
                    @if (count($prerequisites) > 0)
                        <ul class="mt-3.5 space-y-2.5">
                            @foreach ($prerequisites as $prerequisite)
                                <li wire:key="session-prerequisite-{{ $loop->index }}"
                                    class="flex items-start gap-2.5 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                                    <flux:icon.check
                                        class="mt-1 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    {{ $prerequisite }}
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2.5 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            {{ __('Le niveau attendu est indiqué ci-dessus. Contactez-nous pour vérifier que la session correspond à vos besoins.') }}
                        </p>
                    @endif
                </section>

                <x-trainer-card :user="$formation->user" :transparent="true" />

                <section
                    class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#0c1815]"
                    aria-label="{{ __('Carte du lieu de la session') }}">
                    @if ($sessionMapEmbedUrl)
                        <div class="h-44 border-b border-emerald-950/[0.08] bg-[#edf4ef] dark:border-white/[0.08]">
                            <iframe
                                class="block size-full border-0"
                                src="{{ $sessionMapEmbedUrl }}"
                                title="{{ __('Carte interactive du lieu de la session :address', ['address' => $sessionLocation]) }}"
                                loading="lazy"
                                allowfullscreen
                                referrerpolicy="strict-origin-when-cross-origin"></iframe>
                        </div>
                    @else
                        <div class="flex min-h-44 flex-col items-center justify-center gap-2 border-b border-emerald-950/[0.08] bg-emerald-50/70 px-5 py-6 text-center dark:border-white/[0.08] dark:bg-emerald-950/20">
                            <span class="grid size-10 place-items-center rounded-full bg-emerald-600/10 text-emerald-700 dark:text-emerald-300">
                                <flux:icon.map-pin class="size-5" aria-hidden="true" />
                            </span>
                            <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">
                                {{ filled($sessionLocation) ? __('Consultez le lieu sur la carte') : __('Le lieu sera communiqué après inscription') }}
                            </p>
                            @if ($sessionMapDirectionsUrl)
                                <a href="{{ $sessionMapDirectionsUrl }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xs border border-emerald-700/20 bg-white px-3 text-xs font-semibold text-emerald-800 transition hover:border-emerald-700/40 hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:bg-emerald-950/40 dark:focus-visible:outline-emerald-400">
                                    {{ __('Ouvrir la carte') }}
                                    <flux:icon.arrow-top-right-on-square class="size-3.5" aria-hidden="true" />
                                </a>
                            @endif
                        </div>
                    @endif
                    <div class="p-4">
                        <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Lieu de la session') }}</span>
                        <strong class="mt-0.5 block break-words text-sm text-zinc-950 dark:text-white">{{ filled($sessionLocation) ? $sessionLocation : __('Adresse communiquée après inscription') }}</strong>
                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                            @if ($sessionMapDirectionsUrl)
                                <a href="{{ $sessionMapDirectionsUrl }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex min-h-10 items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:text-emerald-400 dark:focus-visible:outline-emerald-400">
                                    {{ __('Calculer l’itinéraire') }}
                                    <flux:icon.arrow-top-right-on-square class="size-3.5" aria-hidden="true" />
                                </a>
                            @endif
                            <a href="{{ route('formations.index', ['format' => 'in_person']) }}#sessions" wire:navigate
                                class="inline-flex min-h-10 items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:text-emerald-400 dark:focus-visible:outline-emerald-400">
                                {{ __('Voir toutes les sessions') }}
                                <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </section>

    {{-- Reservation --}}
    <section id="reservation"
        class="scroll-mt-24 bg-[#f4faf8] px-4 py-14 sm:px-8 sm:py-16 lg:px-12 dark:bg-[#050d0b]"
        aria-labelledby="session-reservation-title">
        <div class="mx-auto max-w-7xl">
            <p
                class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                <flux:icon.ticket class="size-3.5" />
                {{ __('Inscription') }}
            </p>
            <div class="mt-2 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                <div>
                    <h2 id="session-reservation-title"
                        class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                        {{ __('Réservez votre place') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                        {{ __('Envoyez votre demande depuis votre compte. Nous confirmons votre place par e-mail et vous transmettons les modalités pratiques.') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-1.5 font-medium text-zinc-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300">
                        {{ $formation->niveau ?: 'Tous niveaux' }}
                    </span>
                    <span class="rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-1.5 font-medium text-zinc-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300">
                        {{ $availableSeats === null ? 'Places ouvertes' : $availableSeats . ' places restantes' }}
                    </span>
                </div>
            </div>

            @if (filled($registrationSuccessMessage))
                <div role="status"
                    class="mt-6 rounded-sm border border-emerald-600/25 bg-white p-4 text-sm leading-6 text-emerald-950 dark:bg-[#0c1815] dark:text-emerald-100">
                    {{ $registrationSuccessMessage }}
                </div>
            @endif

            <div class="mt-7 grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.8fr)]">
                <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                    <div class="flex items-center gap-3">
                        <span
                            class="grid size-8 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 font-mono text-xs font-bold text-emerald-800 dark:text-emerald-300">1</span>
                        <h3 class="text-base font-semibold text-zinc-950 dark:text-white">
                            {{ __('Choisissez votre session') }}
                        </h3>
                    </div>

                    <div
                        class="mt-4 rounded-xs border border-emerald-600/30 bg-[#f8fbf9] p-4 dark:border-emerald-500/30 dark:bg-[#08120e]">
                        <div class="flex items-start gap-3">
                            <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <span>
                                <strong class="block text-sm text-zinc-900 dark:text-white">{{ $formation->localized('title') }}</strong>
                                <span class="mt-1 block text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $formation->start_date?->translatedFormat('d/m/Y') ?? 'Date à confirmer' }}
                                    @if ($formation->end_date && !$formation->end_date->isSameDay($formation->start_date))
                                        au {{ $formation->end_date->translatedFormat('d/m/Y') }}
                                    @endif ·
                                    {{ $formation->localized('location') ?: 'Lieu communiqué après inscription' }}
                                </span>
                            </span>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center gap-3">
                        <span
                            class="grid size-8 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                            <flux:icon.user class="size-4" />
                        </span>
                        <div>
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Demande d’inscription') }}</span>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ $formation->localized('title') }}
                            </p>
                        </div>
                    </div>

                    @auth
                        @if ($admissionRequired && !$admissionPassed)
                            @if ($admissionAssessment?->is_active)
                                <button type="button" wire:click="startAdmissionTest"
                                    class="mt-6 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    {{ __('Passer le test d’admission') }}
                                    <flux:icon.arrow-right class="size-4" />
                                </button>
                            @else
                                <p
                                    class="mt-6 rounded-xs border border-amber-500/25 bg-amber-50 px-4 py-3 text-center text-sm font-semibold text-amber-900 dark:bg-amber-500/10 dark:text-amber-200">
                                    {{ __('Test d’admission indisponible pour le moment.') }}
                                </p>
                            @endif
                        @else
                            @if ($canAccessLearningContent)
                                <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                    class="mt-6 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    {{ __('Accéder à la formation') }}
                                    <flux:icon.arrow-right class="size-4" />
                                </a>
                            @else
                                <button type="button" wire:click="openRegistration"
                                    class="mt-6 inline-flex h-11 w-full items-center justify-center rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                    {{ __('Envoyer ma demande de réservation') }}
                                </button>
                                <p class="mt-2.5 text-center text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                                    {{ __('Votre adresse e-mail vérifiée sera utilisée pour vous tenir informé. Aucun paiement n’est demandé à cette étape.') }}
                                </p>
                            @endif
                        @endif
                    @else
                        @if ($admissionRequired && !$admissionPassed && $admissionAssessment?->is_active)
                            <button type="button" wire:click="startAdmissionTest"
                                class="mt-6 inline-flex h-11 w-full items-center justify-center rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                {{ __('Se connecter pour passer le test') }}
                            </button>
                        @else
                            <a href="{{ route('login') }}"
                                class="mt-6 inline-flex h-11 w-full items-center justify-center rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                                {{ __('Se connecter pour réserver') }}
                            </a>
                        @endif
                        <p class="mt-2.5 text-center text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                            {{ __('La réservation nécessite un compte avec une adresse e-mail vérifiée.') }}
                        </p>
                    @endauth
                </div>

                <aside class="space-y-4">
                    <section
                        class="rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <h3 class="text-base font-semibold text-zinc-950 dark:text-white">{{ __('Votre réservation') }}</h3>
                        <dl class="mt-4 space-y-3 border-t border-emerald-950/[0.08] pt-4 text-sm dark:border-white/[0.08]">
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Formation') }}</dt>
                                <dd class="mt-0.5 font-semibold text-zinc-900 dark:text-white">{{ $formation->localized('title') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Format') }}</dt>
                                <dd class="mt-0.5 font-semibold text-zinc-900 dark:text-white">{{ __('En présentiel') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Paiement') }}</dt>
                                <dd class="mt-0.5 font-semibold text-zinc-900 dark:text-white">
                                    {{ (float) ($formation->price ?? 0) > 0 ? __('Modalités communiquées après confirmation') : __('Gratuit') }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Lieu') }}</dt>
                                <dd class="mt-0.5 font-semibold text-zinc-900 dark:text-white">
                                    {{ $formation->localized('location') ?: __('À confirmer') }}
                                </dd>
                            </div>
                        </dl>
                        <div
                            class="mt-4 flex items-center justify-between border-t border-emerald-950/[0.08] pt-4 dark:border-white/[0.08]">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total') }}</span>
                            <strong class="text-lg font-bold text-zinc-950 dark:text-white">
                                {{ $formation->currentPrice() > 0 ? \Illuminate\Support\Number::currency($formation->currentPrice(), $formation->currency ?: 'USD') : __('Gratuit') }}
                            </strong>
                        </div>
                    </section>

                    <a href="{{ route('contact') }}" wire:navigate
                        class="flex items-center gap-3 rounded-sm border border-emerald-950/[0.08] bg-white p-4 transition-colors hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <span
                            class="grid size-10 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                            <flux:icon.chat-bubble-left-right class="size-4" />
                        </span>
                        <span>
                            <strong class="block text-sm text-zinc-900 dark:text-white">{{ __('Une question ?') }}</strong>
                            <span class="mt-0.5 block text-xs font-semibold text-emerald-700 dark:text-emerald-400">{{ __('Écrivez-nous →') }}</span>
                        </span>
                    </a>
                </aside>
            </div>
        </div>
    </section>
</div>
