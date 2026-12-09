@props([
    'formation',
    'objectives',
    'skills',
    'relatedFormations',
    'canRegister',
    'admissionRequired' => false,
    'admissionPassed' => true,
    'admissionAssessment' => null,
    'canAccessLearningContent',
    'existingRegistration',
    'approvedReviewCount',
    'ratedReviewCount',
    'averageReviewRating',
    'enrolledLearnerCount',
    'isBookmarked',
])

@php
    $metadata = is_array($formation->meta) ? $formation->meta : [];
    $titleParts = explode(':', $formation->localized('title'), 2);
    $modules = $formation->modules;
    $coverUrl = $formation->getFirstMediaUrl('cover', 'large');
    $prerequisites = data_get($metadata, 'prerequisites', data_get($metadata, 'prerequis', []));
    $audience = data_get($metadata, 'target_audience', data_get($metadata, 'audience', []));
    $faqs = data_get($metadata, 'faq', []);

    $prerequisites = is_array($prerequisites)
        ? array_filter($prerequisites, 'is_string')
        : (filled($prerequisites)
            ? [(string) $prerequisites]
            : []);
    $audience = is_array($audience)
        ? array_filter($audience, 'is_string')
        : (filled($audience)
            ? [(string) $audience]
            : []);
    $faqs = is_array($faqs)
        ? array_filter(
            $faqs,
            fn(mixed $faq): bool => is_array($faq) &&
                filled($faq['question'] ?? null) &&
                filled($faq['answer'] ?? null),
        )
        : [];
    $courseHasCertificate = (bool) data_get($metadata, 'certificate_enabled', true);
    $durationLabel =
        data_get($metadata, 'duration_label') ?:
        (filled(data_get($metadata, 'duration_hours'))
            ? data_get($metadata, 'duration_hours') . ' heures'
            : 'À votre rythme');
    $totalProjects = $modules->sum(fn($module): int => $module->projects->count());
    $totalAssessments =
        $modules->sum(fn($module): int => $module->assessments->count()) + $formation->assessments->count();
    $createdBy = $formation->user?->name ?: __('Équipe pédagogique');
    $excerpt = $formation->localizedPlainText('excerpt', 260) ?: $formation->localizedPlainText('content', 260);
@endphp

<div class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
    <section
        class="relative isolate overflow-hidden border-b border-emerald-950/10 bg-emerald-50/70 dark:border-zinc-800 dark:bg-[#07110d]"
        aria-labelledby="formation-title">
        <div aria-hidden="true"
            class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_right,rgba(20,83,45,0.055)_1px,transparent_1px),linear-gradient(to_bottom,rgba(20,83,45,0.055)_1px,transparent_1px)] bg-size-[44px_44px] dark:bg-[linear-gradient(to_right,rgba(148,163,184,0.07)_1px,transparent_1px),linear-gradient(to_bottom,rgba(148,163,184,0.07)_1px,transparent_1px)]">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-36 top-20 -z-10 size-136 rounded-full border border-emerald-800/10 dark:border-emerald-300/10">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-16 top-40 -z-10 size-80 rounded-full border border-emerald-700/20 dark:border-emerald-400/20">
        </div>

        <div class="mx-auto max-w-7xl px-5 pb-16 pt-8 sm:px-8 sm:pb-20 sm:pt-10 lg:px-12 lg:pb-24">
            <nav aria-label="{{ __('Fil d’Ariane') }}"
                class="flex flex-wrap items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                <a href="{{ route('home') }}" wire:navigate
                    class="hover:text-emerald-800 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate
                    class="hover:text-emerald-800 dark:hover:text-emerald-300">{{ __('Formations') }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="text-zinc-800 dark:text-zinc-200">{{ $formation->localized('title') }}</span>
            </nav>

            <div class="mt-9 grid items-center gap-10 lg:grid-cols-[minmax(0,1.55fr)_minmax(19rem,0.78fr)] lg:gap-14">
                <div class="max-w-3xl">
                    <div class="flex flex-wrap gap-2">
                        <span
                            class="rounded-full border border-emerald-700/40 px-3.5 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-500/50 dark:text-emerald-300">{{ __('Formation') }}</span>
                        @if ($formation->niveau)
                            <span
                                class="rounded-full border border-zinc-300/80 bg-white/60 px-3.5 py-1.5 text-xs font-semibold text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900/60 dark:text-zinc-300">{{ $formation->niveau }}</span>
                        @endif
                        @if ($courseHasCertificate)
                            <span
                                class="rounded-full border border-zinc-300/80 bg-white/60 px-3.5 py-1.5 text-xs font-semibold text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900/60 dark:text-zinc-300">{{ __('Certificat
                                                                                                inclus') }}</span>
                        @endif
                    </div>

                    <h1 id="formation-title"
                        class="mt-6 text-4xl font-bold leading-[1.08] tracking-tight text-zinc-950 dark:text-white sm:text-5xl lg:text-6xl">
                        {{ trim($titleParts[0]) }}@if (isset($titleParts[1]))
                            : <span class="text-emerald-700 dark:text-emerald-400">{{ trim($titleParts[1]) }}</span>
                        @endif
                    </h1>
                    @if (filled($formation->localized('subtitle')) || filled($excerpt))
                        <p class="mt-5 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300 sm:text-lg">
                            {{ $formation->localized('subtitle') ?: $excerpt }}</p>
                    @endif

                    <div
                        class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-zinc-600 dark:text-zinc-400">
                        @if ($ratedReviewCount > 0)
                            <a href="#formation-reviews"
                                class="inline-flex items-center gap-2 hover:text-emerald-800 dark:hover:text-emerald-300"
                                aria-label="Note moyenne {{ number_format($averageReviewRating, 1, ',', ' ') }} sur 5, {{ $ratedReviewCount }} avis">
                                <span class="tracking-wide text-emerald-600 dark:text-emerald-400"
                                    aria-hidden="true">★★★★★</span>
                                <strong
                                    class="text-zinc-900 dark:text-zinc-100">{{ number_format($averageReviewRating, 1, ',', ' ') }}</strong>
                                <span>{{ $ratedReviewCount }} avis</span>
                            </a>
                        @else
                            <span class="inline-flex items-center gap-2"><span
                                    class="tracking-wide text-emerald-600 dark:text-emerald-400"
                                    aria-hidden="true">★★★★★</span><span>{{ __('Pas encore d’avis') }}</span></span>
                        @endif
                        <span class="inline-flex items-center gap-2">
                            <flux:icon.users class="size-4 text-emerald-700 dark:text-emerald-400" />
                            {{ number_format($enrolledLearnerCount, 0, ',', ' ') }}
                            apprenant{{ $enrolledLearnerCount > 1 ? 's' : '' }}
                            inscrit{{ $enrolledLearnerCount > 1 ? 's' : '' }}
                        </span>
                    </div>

                    <div
                        class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-3 text-sm text-zinc-600 dark:text-zinc-400">
                        <span class="inline-flex items-center gap-2">
                            <x-user-avatar :user="$formation->user" size="size-8" shape="rounded-lg" />
                            <span>{{ __('Créée par') }} <strong
                                    class="text-emerald-800 dark:text-emerald-300">{{ $createdBy }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-2"><flux:icon.globe-alt
                                class="size-4" />{{ data_get($metadata, 'language', 'Français') }}</span>
                        <span class="inline-flex items-center gap-2">
                            <flux:icon.clock class="size-4" />Mise à jour :
                            {{ $formation->updated_at?->translatedFormat('M Y') ?? '—' }}
                        </span>
                    </div>

                    <div class="mt-8 flex flex-wrap gap-3">
                        @if ($canAccessLearningContent)
                            <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                class="inline-flex min-h-12 items-center justify-center gap-3 rounded-xl bg-emerald-700 px-5 font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ __('Commencer
                                                                                                la formation') }}
                                <span
                                    class="grid size-7 place-items-center rounded-full bg-zinc-950/10"><flux:icon.arrow-right
                                        class="size-4" /></span></a>
                        @elseif ($admissionRequired && !$admissionPassed)
                            @if ($admissionAssessment?->is_active)
                                <button type="button" wire:click="startAdmissionTest"
                                    class="inline-flex min-h-12 items-center justify-center gap-3 rounded-xl bg-emerald-700 px-5 font-semibold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ auth()->check() ? 'Passer le test d’admission' : 'Se connecter pour passer le test' }}
                                    <span
                                        class="grid size-7 place-items-center rounded-full bg-zinc-950/10"><flux:icon.arrow-right
                                            class="size-4" /></span></button>
                            @else
                                <span
                                    class="inline-flex min-h-12 items-center rounded-xl border border-amber-700/20 bg-amber-50 px-5 font-semibold text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/30 dark:text-amber-200">{{ __('Test d’admission indisponible') }}</span>
                            @endif
                        @elseif ($canRegister)
                            <button type="button" wire:click="openRegistration"
                                class="inline-flex min-h-12 items-center justify-center gap-3 rounded-xl bg-emerald-700 px-5 font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ (float) ($formation->price ?? 0) > 0 ? 'S’inscrire maintenant' : 'Commencer la formation' }}
                                <span
                                    class="grid size-7 place-items-center rounded-full bg-zinc-950/10"><flux:icon.arrow-right
                                        class="size-4" /></span></button>
                        @elseif ($existingRegistration?->isOpen())
                            <span
                                class="inline-flex min-h-12 items-center rounded-xl border border-emerald-700/30 bg-emerald-50 px-5 font-semibold text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-950/30 dark:text-emerald-200">{{ __('Demande
                                                                                                d’inscription en cours') }}</span>
                        @else
                            <span
                                class="inline-flex min-h-12 items-center rounded-xl border border-zinc-300 px-5 font-semibold text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">{{ __('Inscriptions
                                                                                                fermées') }}</span>
                        @endif
                        <a href="#programme"
                            class="inline-flex min-h-12 items-center justify-center rounded-xl border border-zinc-300 bg-white/40 px-5 font-semibold text-zinc-800 transition hover:border-emerald-600 hover:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-900/50 dark:text-zinc-100 dark:hover:border-emerald-500 dark:hover:text-emerald-300">{{ __('Voir
                                                                                    le programme') }}</a>
                    </div>
                </div>

                <aside
                    class="mx-auto w-full max-w-md overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-xl shadow-emerald-950/5 dark:border-zinc-800 dark:bg-zinc-900 dark:shadow-black/20"
                    aria-label="{{ __('Inscription à la formation') }}">
                    <div
                        class="relative isolate grid aspect-[1.62] place-items-center overflow-hidden bg-zinc-950 text-white">
                        @if ($coverUrl)
                            <img src="{{ $coverUrl }}" alt="Illustration de la formation {{ $formation->localized('title') }}"
                                class="absolute inset-0 -z-20 size-full object-cover opacity-45">
                        @endif
                        <div aria-hidden="true"
                            class="absolute inset-0 -z-10 bg-[linear-gradient(to_right,rgba(255,255,255,0.075)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.075)_1px,transparent_1px)] bg-size-[30px_30px]">
                        </div>
                        <div aria-hidden="true"
                            class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_80%_15%,rgba(16,185,129,0.24),transparent_55%)]">
                        </div>
                        @if (!$coverUrl)
                            <div
                                class="absolute left-5 top-5 max-w-[75%] rounded-xl border border-white/15 bg-zinc-950/60 px-4 py-3 font-mono text-xs leading-5 text-zinc-300">
                                <span class="text-emerald-400">{{ __('Route') }}</span>::get(<span
                                    class="text-amber-300">{{ __('\'/formations\'') }}</span>,<br><span
                                    class="pl-5">[FormationController::class, 'index']</span>);
                            </div>
                        @endif
                        <a href="#programme"
                            class="group grid size-16 place-items-center rounded-full bg-emerald-500 text-zinc-950 ring-10 ring-emerald-500/15 transition hover:scale-105 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-300"
                            aria-label="{{ __('Découvrir le programme de la formation') }}">
                            <flux:icon.play class="ml-1 size-6 fill-current" />
                        </a>
                        <span
                            class="absolute bottom-0 inset-x-0 bg-linear-to-t from-zinc-950/80 to-transparent px-5 pb-4 pt-10 text-center text-sm font-semibold">{{ __('Aperçu
                                                                                    du programme') }}</span>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div class="flex items-baseline gap-2"><strong
                                class="text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">{{ (float) ($formation->price ?? 0) > 0 ? \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency ?: 'EUR') : __('Gratuit') }}</strong>
                            @if ((float) ($formation->price ?? 0) <= 0 && $modules->contains('is_paid', true))
                                <span
                                    class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('options premium
                                                                                                            disponibles') }}</span>
                            @endif
                        </div>
                        @if ($canAccessLearningContent)
                            <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                class="mt-5 flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ __('Continuer
                                                                                                la formation') }}</a>
                        @elseif ($admissionRequired && !$admissionPassed)
                            @if ($admissionAssessment?->is_active)
                                <button type="button" wire:click="startAdmissionTest"
                                    class="mt-5 flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ auth()->check() ? 'Passer le test d’admission' : 'Se connecter pour passer le test' }}</button>
                            @else
                                <div
                                    class="mt-5 rounded-xl border border-amber-700/20 bg-amber-50 px-4 py-3 text-center text-sm font-semibold text-amber-900 dark:border-amber-400/20 dark:bg-amber-950/30 dark:text-amber-200">
                                    {{ __('Test d’admission indisponible') }}</div>
                            @endif
                        @elseif ($canRegister)
                            <button type="button" wire:click="openRegistration"
                                class="mt-5 min-h-12 w-full rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ __('S’inscrire
                                                                                                maintenant') }}</button>
                        @else
                            <div
                                class="mt-5 rounded-xl border border-zinc-200 px-4 py-3 text-center text-sm font-semibold text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                                {{ $existingRegistration?->isOpen() ? 'Votre demande est en cours' : 'Inscriptions fermées' }}
                            </div>
                        @endif

                        @auth
                            <button type="button" wire:click="bookmark" wire:loading.attr="disabled"
                                wire:target="bookmark"
                                class="mt-2 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-zinc-200 px-4 text-sm font-semibold text-zinc-700 transition hover:border-emerald-600 hover:text-emerald-800 disabled:opacity-60 dark:border-zinc-700 dark:text-zinc-200 dark:hover:border-emerald-500 dark:hover:text-emerald-300"
                                aria-pressed="{{ $isBookmarked ? 'true' : 'false' }}">
                                <flux:icon.heart
                                    class="size-4 {{ $isBookmarked ? 'fill-current text-emerald-700 dark:text-emerald-400' : '' }}" />
                                {{ $isBookmarked ? 'Ajoutée aux favoris' : 'Ajouter aux favoris' }}
                            </button>
                        @else
                            <a href="{{ route('login') }}"
                                class="mt-2 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-zinc-200 px-4 text-sm font-semibold text-zinc-700 transition hover:border-emerald-600 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-200 dark:hover:border-emerald-500 dark:hover:text-emerald-300">
                                <flux:icon.heart class="size-4" />{{ __('Ajouter aux favoris') }}
                            </a>
                        @endauth

                        <div class="mt-5 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                            <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('Cette formation comprend') }}
                            </h2>
                            <ul class="mt-3 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-300">
                                <li class="flex items-start gap-2.5"><flux:icon.academic-cap
                                        class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ $modules->count() }}
                                    module{{ $modules->count() > 1 ? 's' : '' }} de formation</li>
                                <li class="flex items-start gap-2.5"><flux:icon.code-bracket
                                        class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ $totalProjects }}
                                    exercice{{ $totalProjects > 1 ? 's' : '' }}
                                    pratique{{ $totalProjects > 1 ? 's' : '' }} et {{ $totalAssessments }}
                                    évaluation{{ $totalAssessments > 1 ? 's' : '' }}</li>
                                @if ($courseHasCertificate)
                                    <li class="flex items-start gap-2.5">
                                        <flux:icon.trophy
                                            class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                        {{ __('Certificat de réussite après validation') }}
                                    </li>
                                @endif
                                <li class="flex items-start gap-2.5"><flux:icon.device-phone-mobile
                                        class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ __('Accessible
                                                                                                                    sur ordinateur et mobile') }}
                                </li>
                                <li class="flex items-start gap-2.5"><flux:icon.arrow-path
                                        class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ __('Progression
                                                                                                                    enregistrée dans votre espace') }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="bg-zinc-50 py-12 dark:bg-zinc-950 sm:py-16">
        <div
            class="mx-auto grid max-w-7xl gap-10 px-5 sm:px-8 lg:grid-cols-[minmax(0,1.55fr)_minmax(18rem,0.7fr)] lg:gap-12 lg:px-12">
            <div class="min-w-0">
                <nav class="sticky top-0 z-20 -mx-5 mb-9 flex gap-1 overflow-x-auto border-b border-zinc-200 bg-zinc-50/95 px-5 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95 sm:mx-0 sm:px-0"
                    aria-label="{{ __('Sections de la formation') }}">
                    <a href="#apercu"
                        class="shrink-0 border-b-2 border-emerald-600 px-3 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-400 dark:text-emerald-300">{{ __('Aperçu') }}</a>
                    <a href="#programme"
                        class="shrink-0 border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-zinc-600 hover:text-emerald-800 dark:text-zinc-400 dark:hover:text-emerald-300">{{ __('Programme') }}</a>
                    @if ($formation->user)
                        <a href="#formateur"
                            class="shrink-0 border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-zinc-600 hover:text-emerald-800 dark:text-zinc-400 dark:hover:text-emerald-300">{{ __('Formateur') }}</a>
                    @endif
                    <a href="#formation-reviews"
                        class="shrink-0 border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-zinc-600 hover:text-emerald-800 dark:text-zinc-400 dark:hover:text-emerald-300">{{ __('Avis') }}</a>
                    @if (count($faqs) > 0)
                        <a href="#questions"
                            class="shrink-0 border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-zinc-600 hover:text-emerald-800 dark:text-zinc-400 dark:hover:text-emerald-300">{{ __('FAQ') }}</a>
                    @endif
                </nav>

                <section id="apercu" class="scroll-mt-20" aria-labelledby="outcomes-title">
                    <h2 id="outcomes-title"
                        class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                        {{ __('Ce que vous
                                                                        apprendrez') }}</h2>
                    <div
                        class="mt-5 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-7">
                        @if ($objectives->isNotEmpty())
                            <ul class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                                @foreach ($objectives as $objective)
                                    <li wire:key="online-course-objective-{{ $loop->index }}"
                                        class="flex items-start gap-3 text-sm leading-6 text-zinc-700 dark:text-zinc-300">
                                        <flux:icon.check
                                            class="mt-1 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                        {{ $objective }}
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                {{ __('Le contenu détaillé est
                                                                                                présenté dans le programme ci-dessous.') }}
                            </p>
                        @endif
                    </div>
                </section>

                @if ($skills->isNotEmpty())
                    <section class="mt-8" aria-labelledby="skills-title">
                        <h2 id="skills-title" class="text-base font-semibold text-zinc-900 dark:text-white">
                            {{ __('Compétences que vous allez acquérir') }}</h2>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($skills as $skill)
                                <span wire:key="online-course-skill-{{ $skill->getKey() }}"
                                    class="rounded-full border border-zinc-200 bg-white px-3 py-1.5 font-mono text-xs font-medium text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">{{ $skill->localized('name') }}</span>
                            @endforeach
                        </div>
                    </section>
                @endif

                <div class="mt-8 grid gap-3 sm:grid-cols-3">
                    @foreach ([['label' => 'Niveau', 'value' => $formation->niveau ?: 'Tous niveaux', 'icon' => 'chart'], ['label' => 'Durée', 'value' => $durationLabel, 'icon' => 'clock'], ['label' => 'Format', 'value' => $formation->delivery_mode_label, 'icon' => 'screen']] as $fact)
                        <div wire:key="online-course-fact-{{ $fact['label'] }}"
                            class="flex items-center gap-3 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                            <span
                                class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300">
                                @if ($fact['icon'] === 'chart')
                                    <flux:icon.chart-bar class="size-5" />
                                @elseif ($fact['icon'] === 'clock')
                                <flux:icon.clock class="size-5" />@else<flux:icon.computer-desktop
                                        class="size-5" />
                                @endif
                            </span>
                            <span><span
                                    class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $fact['label'] }}</span><strong
                                    class="mt-1 block text-sm text-zinc-900 dark:text-white">{{ $fact['value'] }}</strong></span>
                        </div>
                    @endforeach
                </div>

                <section id="programme" class="mt-14 scroll-mt-24" aria-labelledby="programme-title"
                    x-data="{ openModule: 1 }">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p
                                class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                                {{ __('Programme') }}</p>
                            <h2 id="programme-title"
                                class="mt-2 text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                                {{ __('Programme de la formation') }}</h2>
                        </div>
                        <p class="font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ $modules->count() }}
                            module{{ $modules->count() > 1 ? 's' : '' }} · {{ $totalProjects }}
                            exercice{{ $totalProjects > 1 ? 's' : '' }} · {{ $totalAssessments }}
                            évaluation{{ $totalAssessments > 1 ? 's' : '' }}</p>
                    </div>
                    @if ($modules->isNotEmpty())
                        <div class="mt-6 space-y-3">
                            @foreach ($modules as $module)
                                @php
                                    $moduleVideos = $module->getMedia('videos');
                                    $moduleContentCount =
                                        $moduleVideos->count() +
                                        $module->projects->count() +
                                        $module->assessments->count();
                                @endphp
                                <article wire:key="online-course-module-{{ $module->getKey() }}"
                                    class="overflow-hidden rounded border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                                    <h3><button type="button"
                                            class="flex w-full items-center gap-3 p-4 text-left sm:p-5"
                                            @click="openModule = openModule === {{ $loop->iteration }} ? 0 : {{ $loop->iteration }}"
                                            :aria-expanded="openModule === {{ $loop->iteration }}"><span
                                                class="grid size-10 shrink-0 place-items-center rounded-xl border border-emerald-700/25 bg-emerald-100 font-mono text-xs font-bold text-emerald-800 dark:border-emerald-500/25 dark:bg-emerald-950/60 dark:text-emerald-300">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span
                                                class="min-w-0 flex-1"><strong
                                                    class="block font-semibold text-zinc-950 dark:text-white">{{ $module->localized('title') }}</strong><span
                                                    class="mt-1 block text-sm text-zinc-500 dark:text-zinc-400">{{ $moduleContentCount }}
                                                    ressource{{ $moduleContentCount > 1 ? 's' : '' }}</span></span><flux:icon.chevron-down
                                                class="size-5 shrink-0 text-zinc-500 transition" /></button></h3>
                                    <div x-cloak x-show="openModule === {{ $loop->iteration }}" x-collapse
                                        class="border-t border-zinc-200 dark:border-zinc-800">
                                        @if (filled($module->localized('description')))
                                            <p
                                                class="border-b border-zinc-100 bg-zinc-50 px-5 py-4 text-sm leading-6 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950/50 dark:text-zinc-400">
                                                {{ strip_tags((string) $module->localized('description')) }}</p>
                                        @endif
                                        <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                            @forelse ($moduleVideos as $video)
                                                <li wire:key="online-course-video-{{ $video->getKey() }}"
                                                    class="flex items-center gap-3 px-5 py-3.5 text-sm text-zinc-700 dark:text-zinc-300">
                                                    <flux:icon.play
                                                        class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                                    {{ $video->name ?: __('Leçon vidéo') }}<span
                                                        class="ml-auto shrink-0 font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ __('Vidéo') }}</span>
                                            </li>@empty
                                            @endforelse
                                            @foreach ($module->projects as $project)
                                                <li wire:key="online-course-project-{{ $project->getKey() }}"
                                                    class="flex items-center gap-3 px-5 py-3.5 text-sm text-zinc-700 dark:text-zinc-300">
                                                    <flux:icon.code-bracket
                                                        class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ $project->localized('title') }}<span
                                                        class="ml-auto shrink-0 font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ __('Exercice') }}</span>
                                                </li>
                                            @endforeach
                                            @foreach ($module->assessments as $assessment)
                                                <li wire:key="online-course-assessment-{{ $assessment->getKey() }}"
                                                    class="flex items-center gap-3 px-5 py-3.5 text-sm text-zinc-700 dark:text-zinc-300">
                                                    <flux:icon.question-mark-circle
                                                    class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ $assessment->localized('title') }}<span
                                                        class="ml-auto shrink-0 font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ ucfirst($assessment->type) }}</span>
                                                </li>
                                            @endforeach
                                            @if ($moduleContentCount === 0)
                                                <li
                                                    class="flex items-center gap-3 px-5 py-3.5 text-sm text-zinc-600 dark:text-zinc-400">
                                                    <flux:icon.document-text
                                                        class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />{{ $module->localized('title') }}<span
                                                        class="ml-auto shrink-0 font-mono text-xs">{{ __('Module') }}</span>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p
                            class="mt-5 rounded-2xl border border-dashed border-zinc-300 p-6 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                            {{ __('Le programme détaillé sera bientôt disponible.') }}</p>
                    @endif
                </section>

                @if (count($prerequisites) > 0 || count($audience) > 0)
                    <div class="mt-10 grid gap-4 sm:grid-cols-2">
                        @if (count($prerequisites) > 0)
                            <section
                                class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                                <h2 class="font-semibold text-zinc-950 dark:text-white">{{ __('Prérequis') }}</h2>
                                <ul class="mt-4 space-y-3">
                                    @foreach ($prerequisites as $prerequisite)
                                        <li wire:key="online-course-prerequisite-{{ $loop->index }}"
                                            class="flex items-start gap-2.5 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                            <flux:icon.check
                                                class="mt-1 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                            {{ $prerequisite }}
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                        @if (count($audience) > 0)
                            <section
                                class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                                <h2 class="font-semibold text-zinc-950 dark:text-white">
                                    {{ __('À qui s’adresse cette formation
                                                                                                            ?') }}
                                </h2>
                                <ul class="mt-4 space-y-3">
                                    @foreach ($audience as $person)
                                        <li wire:key="online-course-audience-{{ $loop->index }}"
                                            class="flex items-start gap-2.5 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                            <flux:icon.check
                                                class="mt-1 size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                                            {{ $person }}
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                @endif

                @if (count($faqs) > 0)
                    <section id="questions" class="mt-12 scroll-mt-24" aria-labelledby="faq-title"
                        x-data="{ openFaq: null }">
                        <p
                            class="inline-flex items-center gap-3 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                            <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400"
                                aria-hidden="true"></span>{{ __('Questions fréquentes') }}
                        </p>
                        <h2 id="faq-title"
                            class="mt-3 text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                            {{ __('À propos de cette formation') }}</h2>
                        <p class="mt-3 max-w-2xl text-sm leading-7 text-zinc-600 dark:text-zinc-400 sm:text-base">
                            {{ __('Consultez les réponses aux questions les plus fréquentes sur ce parcours.') }}</p>
                        <div
                            class="mt-8 divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
                            @foreach ($faqs as $faq)
                                <article wire:key="online-course-faq-{{ $loop->index }}" class="py-1">
                                    <h3><button type="button"
                                            class="group flex w-full items-center justify-between gap-5 py-5 text-left font-semibold text-zinc-900 transition-colors hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-inset dark:text-white dark:hover:text-emerald-300"
                                            @click="openFaq = openFaq === {{ $loop->iteration }} ? null : {{ $loop->iteration }}"
                                            :aria-expanded="openFaq === {{ $loop->iteration }}"
                                            aria-controls="online-course-faq-answer-{{ $loop->index }}"><span>{{ $faq['question'] }}</span><span
                                                class="grid size-9 shrink-0 place-items-center rounded-full border border-zinc-200 text-emerald-700 transition-transform dark:border-zinc-700 dark:text-emerald-300"
                                                :class="openFaq === {{ $loop->iteration }} ? 'rotate-180' : ''"
                                                aria-hidden="true">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m6 9 6 6 6-6" />
                                                </svg>
                                            </span></button>
                                    </h3>
                                    <div id="online-course-faq-answer-{{ $loop->index }}" x-cloak
                                        x-show="openFaq === {{ $loop->iteration }}" x-collapse>
                                        <p
                                            class="max-w-3xl pb-5 pr-2 text-sm leading-7 text-zinc-600 dark:text-zinc-400 sm:pr-12 sm:text-base">
                                            {{ $faq['answer'] }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="space-y-4 lg:pt-16">
                <section
                    class="h-fit rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900"
                    aria-labelledby="details-title">
                    <h2 id="details-title" class="font-semibold text-zinc-950 dark:text-white">
                        {{ __('Détails de la formation') }}
                    </h2>
                    <dl class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach ([['Niveau', $formation->niveau ?: 'Tous niveaux'], ['Durée', $durationLabel], ['Modules', $modules->count()], ['Langue', data_get($metadata, 'language', 'Français')], ['Certificat', $courseHasCertificate ? 'Inclus' : 'Non prévu'], ['Mise à jour', $formation->updated_at?->translatedFormat('M Y') ?? '—']] as [$label, $value])
                            <div wire:key="online-course-detail-{{ $label }}"
                                class="flex items-center justify-between gap-4 py-3 text-sm">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                                <dd class="text-right font-semibold text-zinc-900 dark:text-zinc-100">
                                    {{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
                <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <span
                        class="grid size-10 place-items-center rounded-xl border border-emerald-700/20 bg-emerald-100 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.chat-bubble-left-right
                            class="size-5" /></span>
                    <h2 class="mt-4 font-semibold text-zinc-950 dark:text-white">
                        {{ __('Une question avant de vous inscrire ?') }}
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                        {{ __('Contactez-nous, nous vous
                                                                        répondrons dès que possible.') }}
                    </p>
                    <a href="{{ route('contact') }}" wire:navigate
                        class="mt-4 inline-flex min-h-10 items-center justify-center rounded-xl border border-zinc-200 px-4 text-sm font-semibold text-zinc-800 hover:border-emerald-600 hover:text-emerald-800 dark:border-zinc-700 dark:text-zinc-200 dark:hover:border-emerald-500 dark:hover:text-emerald-300">{{ __('Me
                                                                        contacter') }}</a>
                </section>
            </aside>
        </div>
    </section>

    @if ($formation->user)
        <section id="formateur"
            class="border-t border-zinc-200 bg-white py-14 dark:border-zinc-800 dark:bg-zinc-950 sm:py-16"
            aria-labelledby="instructor-title">
            <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                    {{ __('Formateur') }}</p>
                <h2 id="instructor-title" class="mt-2 text-2xl font-bold text-zinc-950 dark:text-white">
                    {{ __('Votre
                                                            formateur') }}</h2>
                <x-trainer-card :user="$formation->user" class="mt-5 max-w-3xl" />
                <a href="{{ route('contact') }}" wire:navigate
                    class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Contacter le formateur') }}
                    <flux:icon.arrow-right class="size-4" />
                </a>
            </div>
        </section>
    @endif

    <section id="formation-reviews"
        class="border-t border-zinc-200 bg-zinc-50 py-14 dark:border-zinc-800 dark:bg-zinc-950 sm:py-16"
        aria-labelledby="reviews-title">
        <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                        {{ __('Avis') }}</p>
                    <h2 id="reviews-title" class="mt-2 text-2xl font-bold text-zinc-950 dark:text-white">
                        {{ __('Avis des
                                                                        apprenants') }}</h2>
                </div>
                @if ($ratedReviewCount > 0)
                    <p class="text-sm text-zinc-600 dark:text-zinc-400"><strong
                            class="text-zinc-950 dark:text-white">{{ number_format($averageReviewRating, 1, ',', ' ') }}</strong>
                        / 5 · {{ $ratedReviewCount }} note{{ $ratedReviewCount > 1 ? 's' : '' }}</p>
                @endif
            </div>
            <div class="mt-6 max-w-4xl">
                <livewire:comments.comments commentableType="App\Models\Formation" :commentableId="$formation->id" />
            </div>
        </div>
    </section>

    @if ($relatedFormations->isNotEmpty())
        <section
            class="border-t border-zinc-200 bg-emerald-50/50 py-14 dark:border-zinc-800 dark:bg-emerald-950/10 sm:py-16"
            aria-labelledby="related-title">
            <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p
                            class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                            {{ __('À suivre ensuite') }}</p>
                        <h2 id="related-title"
                            class="mt-2 text-2xl font-bold text-zinc-950 dark:text-white sm:text-3xl">
                            {{ __('Formations
                                                                                    similaires') }}
                        </h2>
                    </div><a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate
                        class="text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">{{ __('Voir
                                                                        toutes les formations →') }}</a>
                </div>
                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    @foreach ($relatedFormations as $related)
                        <a wire:key="online-related-formation-{{ $related->getKey() }}"
                            href="{{ route('formations.show', $related) }}" wire:navigate
                            class="group overflow-hidden rounded-2xl border border-zinc-200 bg-white transition hover:border-emerald-600/50 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-emerald-500/50">
                            <div
                                class="relative flex aspect-[1.8] items-center justify-center overflow-hidden bg-emerald-50 dark:bg-emerald-950/50">
                                @if ($related->getFirstMediaUrl('cover', 'card'))
                                    <img src="{{ $related->getFirstMediaUrl('cover', 'card') }}" alt=""
                                    class="size-full object-cover transition duration-300 group-hover:scale-105">@else<span
                                        class="font-mono text-4xl font-bold text-emerald-800 dark:text-emerald-300">&lt;/&gt;</span>
                                @endif
                            </div>
                            <div class="p-5"><span
                                    class="text-xs font-semibold text-emerald-800 dark:text-emerald-300">{{ $related->niveau ?: 'Formation' }}</span>
                                <h3
                                    class="mt-2 font-semibold text-zinc-950 group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                                    {{ $related->localized('title') }}</h3>
                                <p class="mt-2 line-clamp-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                    {{ $related->localizedPlainText('excerpt', 120) ?: $related->localizedPlainText('content', 120) }}</p>
                                <span class="mt-4 flex items-center justify-between text-sm"><span
                                        class="font-mono text-zinc-500 dark:text-zinc-400">{{ $related->chaptersCount() }}
                                        chapitre{{ $related->chaptersCount() > 1 ? 's' : '' }}</span><span
                                        class="font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Découvrir
                                                                                                                        →') }}</span></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="px-5 py-12 dark:bg-zinc-950 sm:px-8 sm:py-16 lg:px-12">
        <div
            class="relative isolate mx-auto max-w-7xl overflow-hidden rounded-3xl border border-zinc-200 bg-white p-7 dark:border-zinc-800 dark:bg-zinc-900 sm:p-10 lg:p-12">
            <div aria-hidden="true"
                class="absolute -right-14 -top-28 size-80 rounded-full border border-emerald-700/10 dark:border-emerald-400/10">
            </div>
            <div aria-hidden="true"
                class="absolute -right-1 -top-14 size-52 rounded-full border border-emerald-700/20 dark:border-emerald-400/20">
            </div>
            <div class="relative max-w-3xl">
                <h2 class="text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">{{ __('Prêt à') }} <span
                        class="text-emerald-700 dark:text-emerald-400">{{ __('commencer ?') }}</span></h2>
                <p class="mt-3 leading-7 text-zinc-600 dark:text-zinc-400">
                    {{ filled($formation->localized('subtitle')) ? $formation->localized('subtitle') : __('Retrouvez le programme et commencez à votre rythme.') }}
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    @if ($canAccessLearningContent)
                        <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ __('Commencer
                                                                                    la formation') }}</a>
                    @elseif ($admissionRequired && !$admissionPassed)
                        @if ($admissionAssessment?->is_active)
                            <button type="button" wire:click="startAdmissionTest"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ auth()->check() ? 'Passer le test d’admission' : 'Se connecter pour passer le test' }}</button>
                        @endif
                    @elseif ($canRegister)
                        <button type="button" wire:click="openRegistration"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 font-semibold text-white hover:bg-emerald-800 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">{{ __('S’inscrire
                                                                                    maintenant') }}</button>
                    @endif
                    <a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-zinc-300 px-5 font-semibold text-zinc-800 hover:border-emerald-600 dark:border-zinc-700 dark:text-zinc-100 dark:hover:border-emerald-500">{{ __('Parcourir
                                                                        le catalogue') }}</a>
                </div>
            </div>
        </div>
    </section>
</div>
