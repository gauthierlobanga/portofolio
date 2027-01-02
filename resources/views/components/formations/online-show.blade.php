@props([
    'formation',
    'objectives',
    'skills',
    'relatedFormations',
    'instructorTrainers' => collect(),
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
    'selectedModule' => null,
    'selectedModuleSummary' => '',
    'selectedModuleAssessments' => null,
    'selectedProject' => null,
    'selectedProjectSummary' => '',
    'lockedModuleIds' => [],
    'completedModuleIds' => [],
    'canAccessSelectedModule' => false,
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
        : (filled($prerequisites) ? [(string) $prerequisites] : []);
    $audience = is_array($audience)
        ? array_filter($audience, 'is_string')
        : (filled($audience) ? [(string) $audience] : []);
    $faqs = is_array($faqs)
        ? array_filter(
            $faqs,
            fn (mixed $faq): bool => is_array($faq)
                && filled($faq['question'] ?? null)
                && filled($faq['answer'] ?? null),
        )
        : [];
    $courseHasCertificate = (bool) data_get($metadata, 'certificate_enabled', true);
    $durationLabel = data_get($metadata, 'duration_label')
        ?: (filled(data_get($metadata, 'duration_hours'))
            ? data_get($metadata, 'duration_hours').' heures'
            : __('À votre rythme'));
    $totalProjects = $modules->sum(fn ($module): int => $module->projects->count());
    $totalAssessments = $modules->sum(fn ($module): int => $module->assessments->count()) + $formation->assessments->count();
    $createdBy = $formation->user?->name ?: __('Équipe pédagogique');
    $excerpt = $formation->localizedPlainText('excerpt', 260) ?: $formation->localizedPlainText('content', 260);
    $allModuleIndices = range(1, max(1, $modules->count()));
@endphp

<div class="min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]"
    x-data="{
        activeSection: 'apercu',
        copiedCourseUrl: false,
        copyCourseLink(url) {
            if (!navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(url);
            this.copiedCourseUrl = true;
            setTimeout(() => { this.copiedCourseUrl = false; }, 2200);
        }
    }">
    {{-- Coursera-Grade Clean Forest-Emerald Hero --}}
    <section class="relative border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]"
        aria-labelledby="formation-title">
        <div aria-hidden="true"
            class="pointer-events-none absolute inset-0 opacity-35 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]">
        </div>

        <div class="relative mx-auto max-w-7xl px-4 pb-12 pt-7 sm:px-6 sm:pb-16 sm:pt-9 lg:px-8">
            <nav aria-label="{{ __('Fil d’Ariane') }}"
                class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate class="hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Formations') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ $formation->localized('title') }}</span>
            </nav>

            <div class="mt-7 grid items-start gap-8 lg:grid-cols-[minmax(0,1.55fr)_minmax(20rem,0.8fr)] lg:gap-12">
                <div class="min-w-0 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-emerald-500/[0.08] px-2.5 py-1 text-[0.7rem] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                            <flux:icon.academic-cap class="size-3.5" aria-hidden="true" />
                            {{ __('Formation en ligne') }}
                        </span>
                        @if ($formation->niveau)
                            <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 text-xs font-semibold text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                {{ $formation->niveau }}
                            </span>
                        @endif
                        @if ($courseHasCertificate)
                            <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 text-xs font-semibold text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                <flux:icon.check-badge class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                {{ __('Certificat inclus') }}
                            </span>
                        @endif
                    </div>

                    <h1 id="formation-title"
                        class="site-public-hero-title mt-4 text-balance font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                        {{ trim($titleParts[0]) }}@if (isset($titleParts[1]))
                            : <span class="text-emerald-700 dark:text-emerald-400">{{ trim($titleParts[1]) }}</span>
                        @endif
                    </h1>

                    @if (filled($formation->localized('subtitle')) || filled($excerpt))
                        <p class="site-public-hero-subtitle mt-4 max-w-2xl text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ $formation->localized('subtitle') ?: $excerpt }}
                        </p>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-[#4f6d63] dark:text-[#9cb2a9]">
                        @if ($ratedReviewCount > 0)
                            <a href="#formation-reviews"
                                class="inline-flex items-center gap-1.5 hover:text-emerald-700 dark:hover:text-emerald-300"
                                aria-label="Note moyenne {{ number_format($averageReviewRating, 1, ',', ' ') }} sur 5, {{ $ratedReviewCount }} avis">
                                <span class="inline-flex items-center gap-0.5 text-amber-500" aria-hidden="true">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <flux:icon.star class="size-3.5 {{ $s <= round($averageReviewRating) ? 'fill-current' : 'opacity-30' }}" />
                                    @endfor
                                </span>
                                <strong class="font-bold text-[#0b1f1a] dark:text-white">{{ number_format($averageReviewRating, 1, ',', ' ') }}</strong>
                                <span>({{ $ratedReviewCount }} {{ __('avis') }})</span>
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.star class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                {{ __('Nouveau programme') }}
                            </span>
                        @endif

                        <span class="inline-flex items-center gap-1.5">
                            <flux:icon.users class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                            {{ number_format($enrolledLearnerCount, 0, ',', ' ') }}
                            {{ trans_choice('apprenant inscrit|apprenants inscrits', $enrolledLearnerCount) }}
                        </span>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2.5 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                        <span class="inline-flex items-center gap-2">
                            <x-user-avatar :user="$formation->user" size="size-7" shape="rounded-xs" />
                            <span>{{ __('Créée par') }} <strong class="text-[#0b1f1a] dark:text-white">{{ $createdBy }}</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <flux:icon.globe-alt class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ data_get($metadata, 'language', 'Français') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <flux:icon.clock class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                            {{ __('Mise à jour :') }} {{ $formation->updated_at?->translatedFormat('M Y') ?? '—' }}
                        </span>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @if ($canAccessLearningContent)
                            <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                {{ __('Commencer la formation') }}
                                <flux:icon.arrow-right class="size-4" />
                            </a>
                        @elseif ($admissionRequired && !$admissionPassed)
                            @if ($admissionAssessment?->is_active)
                                <button type="button" wire:click="startAdmissionTest"
                                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                    {{ auth()->check() ? __('Passer le test d’admission') : __('Se connecter pour passer le test') }}
                                    <flux:icon.arrow-right class="size-4" />
                                </button>
                            @else
                                <span class="inline-flex h-11 items-center rounded-xs border border-amber-500/25 bg-amber-500/10 px-4 text-xs font-semibold text-amber-800 dark:text-amber-300">
                                    {{ __('Test d’admission indisponible') }}
                                </span>
                            @endif
                        @elseif ($canRegister)
                            <button type="button" wire:click="openRegistration"
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                {{ (float) ($formation->price ?? 0) > 0 ? __('S’inscrire maintenant') : __('Commencer la formation') }}
                                <flux:icon.arrow-right class="size-4" />
                            </button>
                        @elseif ($existingRegistration?->isOpen())
                            <span class="inline-flex h-11 items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-4 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                                {{ __('Demande d’inscription en cours') }}
                            </span>
                        @else
                            <span class="inline-flex h-11 items-center rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 text-xs font-semibold text-[#5c7d71] dark:border-white/[0.1] dark:bg-[#0c1815]">
                                {{ __('Inscriptions fermées') }}
                            </span>
                        @endif

                        <a href="#programme"
                            class="inline-flex h-11 items-center justify-center rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 text-sm font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:text-emerald-300">
                            {{ __('Voir le programme') }}
                        </a>
                    </div>
                </div>

                {{-- Course Enrollment Sidebar Card (Zero Heavy Shadow) --}}
                <aside class="mx-auto w-full max-w-md overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]"
                    aria-label="{{ __('Inscription à la formation') }}">
                    <div class="relative isolate grid aspect-[1.68] place-items-center overflow-hidden bg-[#06140f] text-white">
                        @if ($coverUrl)
                            <img src="{{ $coverUrl }}" alt="Illustration de la formation {{ $formation->localized('title') }}"
                                class="absolute inset-0 -z-20 size-full object-cover opacity-50">
                        @endif
                        <div aria-hidden="true"
                            class="absolute inset-0 -z-10 bg-[linear-gradient(to_right,rgba(255,255,255,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.06)_1px,transparent_1px)] bg-[size:28px_28px]">
                        </div>
                        @if (!$coverUrl)
                            <div class="absolute left-4 top-4 max-w-[78%] rounded-xs border border-white/15 bg-black/55 px-3.5 py-2.5 font-mono text-[11px] leading-5 text-emerald-100">
                                <span class="text-emerald-400">Route</span>::get(<span class="text-amber-300">'/formations'</span>, [FormationController::class, <span class="text-amber-300">'index'</span>]);
                            </div>
                        @endif
                        <a href="#programme"
                            class="group grid size-14 place-items-center rounded-xs border border-emerald-400/40 bg-emerald-500 text-[#05120d] transition-transform hover:scale-105"
                            aria-label="{{ __('Découvrir le programme de la formation') }}">
                            <flux:icon.play class="ml-0.5 size-6 fill-current" />
                        </a>
                        <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent px-4 pb-3 pt-8 text-center text-xs font-semibold">
                            {{ __('Aperçu du programme') }}
                        </span>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div class="mb-4">
                            @if ($formation->currentPrice() < (float) $formation->price)
                                <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Tarif promotionnel') }}</p>
                                <p class="text-sm text-zinc-500 line-through dark:text-zinc-400">{{ \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency ?: 'USD') }}</p>
                            @endif
                            <p class="text-2xl font-bold text-[#0b1f1a] dark:text-white">{{ $formation->currentPrice() > 0 ? \Illuminate\Support\Number::currency($formation->currentPrice(), $formation->currency ?: 'USD') : __('Gratuit') }}</p>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                                <flux:icon.academic-cap class="size-3.5" />
                                {{ $formation->delivery_mode_label }}
                            </span>
                            @if ((float) ($formation->price ?? 0) <= 0 && $modules->contains('is_paid', true))
                                <span class="rounded-xs border border-amber-500/25 bg-amber-500/10 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                                    {{ __('Options premium') }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-4 space-y-2">
                            @if ($canAccessLearningContent)
                                <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                    class="flex h-10 w-full items-center justify-center gap-2 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                    {{ __('Continuer la formation') }}
                                    <flux:icon.arrow-right class="size-4" />
                                </a>
                            @elseif ($admissionRequired && !$admissionPassed)
                                @if ($admissionAssessment?->is_active)
                                    <button type="button" wire:click="startAdmissionTest"
                                        class="flex h-10 w-full items-center justify-center rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                        {{ auth()->check() ? __('Passer le test d’admission') : __('Se connecter pour passer le test') }}
                                    </button>
                                @else
                                    <div class="rounded-xs border border-amber-500/25 bg-amber-500/10 px-4 py-2.5 text-center text-xs font-semibold text-amber-800 dark:text-amber-300">
                                        {{ __('Test d’admission indisponible') }}
                                    </div>
                                @endif
                            @elseif ($canRegister)
                                <button type="button" wire:click="openRegistration"
                                    class="h-10 w-full rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                    {{ __('S’inscrire maintenant') }}
                                </button>
                            @else
                                <div class="rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 py-2.5 text-center text-xs font-semibold text-[#5c7d71] dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#8ea99e]">
                                    {{ $existingRegistration?->isOpen() ? __('Votre demande est en cours') : __('Inscriptions fermées') }}
                                </div>
                            @endif

                            <div class="grid grid-cols-2 gap-2">
                                @auth
                                    <button type="button" wire:click="bookmark" wire:loading.attr="disabled" wire:target="bookmark"
                                        aria-pressed="{{ $isBookmarked ? 'true' : 'false' }}"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 disabled:opacity-60 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                        <flux:icon.heart class="size-3.5 {{ $isBookmarked ? 'fill-current text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}" />
                                        <span class="truncate">{{ $isBookmarked ? __('Enregistrée') : __('Favoris') }}</span>
                                    </button>
                                @else
                                    <a href="{{ route('login') }}"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                        <flux:icon.heart class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                        <span>{{ __('Favoris') }}</span>
                                    </a>
                                @endauth

                                <button type="button" x-on:click="copyCourseLink('{{ route('formations.show', $formation->slug) }}')"
                                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                    <span x-show="!copiedCourseUrl" class="inline-flex items-center gap-1.5">
                                        <flux:icon.share class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                        <span>{{ __('Partager') }}</span>
                                    </span>
                                    <span x-show="copiedCourseUrl" x-cloak class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-300">
                                        <flux:icon.check class="size-3.5" />
                                        <span>{{ __('Copié') }}</span>
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div class="mt-5 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                {{ __('Cette formation comprend') }}
                            </h2>
                            <ul class="mt-3 space-y-2 text-xs text-[#345448] dark:text-[#b8cdc4]">
                                <li class="flex items-start gap-2">
                                    <flux:icon.academic-cap class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <span>{{ $modules->count() }} module{{ $modules->count() > 1 ? 's' : '' }} de formation</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <flux:icon.code-bracket class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <span>{{ $totalProjects }} exercice{{ $totalProjects > 1 ? 's' : '' }} pratique{{ $totalProjects > 1 ? 's' : '' }} et {{ $totalAssessments }} évaluation{{ $totalAssessments > 1 ? 's' : '' }}</span>
                                </li>
                                @if ($courseHasCertificate)
                                    <li class="flex items-start gap-2">
                                        <flux:icon.trophy class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        <span>{{ __('Certificat de réussite après validation') }}</span>
                                    </li>
                                @endif
                                <li class="flex items-start gap-2">
                                    <flux:icon.device-phone-mobile class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <span>{{ __('Accessible sur ordinateur et mobile') }}</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <flux:icon.arrow-path class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    <span>{{ __('Progression enregistrée dans votre espace') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="py-10 sm:py-12">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,1.55fr)_minmax(18rem,0.7fr)] lg:gap-10 lg:px-8">
            <div class="min-w-0">
                <nav class="sticky top-0 z-10 mb-8 flex gap-1.5 overflow-x-auto rounded-sm border border-emerald-950/[0.08] bg-white p-1.5 dark:border-white/[0.08] dark:bg-[#0c1815]"
                    aria-label="{{ __('Sections de la formation') }}">
                    <a href="#apercu" @click="activeSection = 'apercu'"
                        :class="activeSection === 'apercu' ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'text-[#4f6d63] hover:text-[#0b1f1a] dark:text-[#9cb2a9] dark:hover:text-white'"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xs px-3 py-1.5 text-xs font-semibold transition-colors">
                        <flux:icon.sparkles class="size-3.5" aria-hidden="true" />
                        {{ __('Aperçu') }}
                    </a>
                    <a href="#programme" @click="activeSection = 'programme'"
                        :class="activeSection === 'programme' ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'text-[#4f6d63] hover:text-[#0b1f1a] dark:text-[#9cb2a9] dark:hover:text-white'"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xs px-3 py-1.5 text-xs font-semibold transition-colors">
                        <flux:icon.book-open class="size-3.5" aria-hidden="true" />
                        {{ __('Programme') }}
                    </a>
                    @if ($formation->user)
                        <a href="#formateur" @click="activeSection = 'formateur'"
                            :class="activeSection === 'formateur' ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'text-[#4f6d63] hover:text-[#0b1f1a] dark:text-[#9cb2a9] dark:hover:text-white'"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xs px-3 py-1.5 text-xs font-semibold transition-colors">
                            <flux:icon.user class="size-3.5" aria-hidden="true" />
                            {{ __('Formateur') }}
                        </a>
                    @endif
                    <a href="#formation-reviews" @click="activeSection = 'reviews'"
                        :class="activeSection === 'reviews' ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'text-[#4f6d63] hover:text-[#0b1f1a] dark:text-[#9cb2a9] dark:hover:text-white'"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xs px-3 py-1.5 text-xs font-semibold transition-colors">
                        <flux:icon.star class="size-3.5" aria-hidden="true" />
                        {{ __('Avis') }}
                    </a>
                    @if (count($faqs) > 0)
                        <a href="#questions" @click="activeSection = 'faq'"
                            :class="activeSection === 'faq' ? 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-[#05120d]' : 'text-[#4f6d63] hover:text-[#0b1f1a] dark:text-[#9cb2a9] dark:hover:text-white'"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xs px-3 py-1.5 text-xs font-semibold transition-colors">
                            <flux:icon.question-mark-circle class="size-3.5" aria-hidden="true" />
                            {{ __('FAQ') }}
                        </a>
                    @endif
                </nav>

                <section id="apercu" class="scroll-mt-20" aria-labelledby="outcomes-title">
                    <h2 id="outcomes-title" class="text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">
                        {{ __('Ce que vous apprendrez') }}
                    </h2>
                    <div class="mt-4 rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                        @if ($objectives->isNotEmpty())
                            <ul class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                                @foreach ($objectives as $objective)
                                    <li wire:key="online-course-objective-{{ $loop->index }}"
                                        class="flex items-start gap-2.5 text-sm leading-relaxed text-[#345448] dark:text-[#b8cdc4]">
                                        <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        <span>{{ $objective }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                {{ __('Le contenu détaillé est présenté dans le programme ci-dessous.') }}
                            </p>
                        @endif
                    </div>
                </section>

                @if ($skills->isNotEmpty())
                    <section class="mt-7" aria-labelledby="skills-title">
                        <h2 id="skills-title" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">
                            {{ __('Compétences que vous allez acquérir') }}
                        </h2>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($skills as $skill)
                                <span wire:key="online-course-skill-{{ $skill->getKey() }}"
                                    class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-1 text-xs font-medium text-[#173d31] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#d5e7df]">
                                    <flux:icon.check-circle class="size-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                    {{ $skill->localized('name') }}
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif

                <div class="mt-7 grid gap-3 sm:grid-cols-3">
                    @foreach ([['label' => __('Niveau'), 'value' => $formation->niveau ?: __('Tous niveaux'), 'icon' => 'chart-bar'], ['label' => __('Durée'), 'value' => $durationLabel, 'icon' => 'clock'], ['label' => __('Format'), 'value' => $formation->delivery_mode_label, 'icon' => 'computer-desktop']] as $fact)
                        <div wire:key="online-course-fact-{{ $fact['label'] }}"
                            class="flex items-center gap-3 rounded-sm border border-emerald-950/[0.08] bg-white p-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                                <flux:icon :name="$fact['icon']" class="size-4" aria-hidden="true" />
                            </span>
                            <span>
                                <span class="block text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $fact['label'] }}</span>
                                <strong class="mt-0.5 block text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $fact['value'] }}</strong>
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Syllabus Accordion with Expand All / Collapse All --}}
                <section id="programme" class="mt-10 scroll-mt-20" aria-labelledby="programme-title"
                    x-data="{ openModules: [1], allIndices: @js($allModuleIndices), isExpandedAll() { return this.openModules.length === this.allIndices.length; }, toggleModule(idx) { if (this.openModules.includes(idx)) { this.openModules = this.openModules.filter(i => i !== idx); } else { this.openModules.push(idx); } }, toggleAll() { this.openModules = this.isExpandedAll() ? [] : [...this.allIndices]; } }">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                                {{ __('Programme') }}
                            </p>
                            <h2 id="programme-title" class="mt-1 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">
                                {{ __('Programme de la formation') }}
                            </h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <p class="font-mono text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                {{ $modules->count() }} module{{ $modules->count() > 1 ? 's' : '' }} · {{ $totalProjects }} exercice{{ $totalProjects > 1 ? 's' : '' }} · {{ $totalAssessments }} évaluation{{ $totalAssessments > 1 ? 's' : '' }}
                            </p>
                            @if ($modules->count() > 1)
                                <button type="button" @click="toggleAll()"
                                    class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                    x-text="isExpandedAll() ? @js(__('Tout réduire')) : @js(__('Tout déplier'))">
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($selectedModule)
                        <div class="mt-5 rounded-sm border border-emerald-600/30 bg-white p-5 dark:border-emerald-400/25 dark:bg-[#0c1815] sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-emerald-950/[0.08] pb-4 dark:border-white/[0.08]">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                                        {{ __('Module sélectionné') }}
                                    </p>
                                    <h3 class="mt-1 text-lg font-bold text-[#0b1f1a] dark:text-white">
                                        {{ $selectedModule->localized('title') }}
                                    </h3>
                                </div>
                                <button type="button" wire:click="setModule(null)"
                                    class="inline-flex h-8 items-center gap-1 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-2.5 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                    <flux:icon.x-mark class="size-3.5" />
                                    {{ __('Fermer') }}
                                </button>
                            </div>

                            @if ($canAccessSelectedModule)
                                @if (filled($selectedModuleSummary))
                                    <p class="mt-4 text-sm leading-relaxed text-[#345448] dark:text-[#b8cdc4]">
                                        {{ $selectedModuleSummary }}
                                    </p>
                                @endif
                                <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                                    class="mt-4 inline-flex h-9 items-center gap-2 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                    {{ __('Ouvrir l’espace d’apprentissage') }}
                                    <flux:icon.arrow-right class="size-3.5" />
                                </a>

                                @if (is_array($selectedModule->localized('objectives')) && count($selectedModule->localized('objectives')) > 0)
                                    <div class="mt-5">
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                            {{ __('Objectifs du module') }}
                                        </h4>
                                        <ul class="mt-2.5 space-y-2">
                                            @foreach ($selectedModule->localized('objectives') as $objective)
                                                <li wire:key="selected-module-objective-{{ $loop->index }}"
                                                    class="flex items-start gap-2 text-xs leading-relaxed text-[#345448] dark:text-[#b8cdc4]">
                                                    <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    <span>{{ $objective }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if ($selectedModule->skills && $selectedModule->skills->isNotEmpty())
                                    <div class="mt-5">
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                            {{ __('Compétences travaillées') }}
                                        </h4>
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($selectedModule->skills as $moduleSkill)
                                                <span wire:key="selected-module-skill-{{ $moduleSkill->getKey() }}"
                                                    class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 text-xs font-medium text-[#173d31] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                                    <flux:icon.check-circle class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                                    {{ $moduleSkill->localized('name') }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if ($selectedModule->projects && $selectedModule->projects->isNotEmpty())
                                    <div class="mt-5 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                            {{ __('Exercices & projets') }}
                                        </h4>
                                        <div class="mt-2.5 space-y-2">
                                            @foreach ($selectedModule->projects as $project)
                                                <button type="button" wire:click="setProject('{{ $project->getKey() }}')"
                                                    wire:key="selected-module-project-{{ $project->getKey() }}"
                                                    class="flex w-full items-center justify-between gap-3 rounded-xs border px-3.5 py-2.5 text-left text-xs transition-colors {{ $selectedProject?->getKey() === $project->getKey() ? 'border-emerald-600/40 bg-emerald-500/10 text-[#0b1f1a] dark:border-emerald-400/40 dark:text-white' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#173d31] hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#d5e7df]' }}">
                                                    <span class="inline-flex items-center gap-2 font-semibold">
                                                        <flux:icon.code-bracket class="size-4 text-emerald-600 dark:text-emerald-400" />
                                                        {{ $project->localized('title') }}
                                                    </span>
                                                    <span class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Ouvrir') }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                        @if ($selectedProject)
                                            <div class="mt-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                                                <h5 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $selectedProject->localized('title') }}</h5>
                                                @if (filled($selectedProjectSummary))
                                                    <p class="mt-2 text-xs leading-relaxed text-[#345448] dark:text-[#b8cdc4]">
                                                        {{ $selectedProjectSummary }}
                                                    </p>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                @if ($selectedModuleAssessments && $selectedModuleAssessments->isNotEmpty())
                                    <div class="mt-5 border-t border-emerald-950/[0.06] pt-4 dark:border-white/[0.06]">
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">
                                            {{ __('Évaluations du module') }}
                                        </h4>
                                        <div class="mt-2.5 space-y-2">
                                            @foreach ($selectedModuleAssessments as $item)
                                                <div wire:key="selected-module-assessment-{{ $item['assessment']->getKey() }}"
                                                    class="flex flex-wrap items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3.5 py-2.5 text-xs dark:border-white/[0.08] dark:bg-[#08120e]">
                                                    <span class="font-semibold text-[#0b1f1a] dark:text-white">{{ $item['assessment']->localized('title') }}</span>
                                                    <a href="{{ route('assessments.take', $item['assessment']) }}" wire:navigate
                                                        class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                                        {{ $item['attempt'] ? __('Voir / Continuer') : __('Passer l’évaluation') }}
                                                        <flux:icon.arrow-right class="size-3.5" />
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="mt-4 rounded-xs border border-amber-500/25 bg-amber-500/10 p-4 text-xs leading-relaxed text-amber-950 dark:border-amber-400/25 dark:text-amber-200">
                                    <p class="font-semibold">{{ __('Contenu réservé aux apprenants inscrits et validés.') }}</p>
                                    @if ($existingRegistration?->isOpen() && $existingRegistration->payment_status === \App\Models\FormationRegistration::PAYMENT_PENDING)
                                        <p class="mt-1">{{ __('Votre demande est enregistrée. Votre accès sera ouvert dès que votre paiement sera confirmé.') }}</p>
                                    @else
                                        <p class="mt-1">{{ __('Inscrivez-vous ou débloquez ce module pour consulter les leçons, exercices et ressources.') }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($modules->isNotEmpty())
                        <div class="mt-5 space-y-2.5">
                            @foreach ($modules as $module)
                                @php
                                    $moduleVideos = $module->getMedia('videos');
                                    $moduleContentCount = $moduleVideos->count() + $module->projects->count() + $module->assessments->count();
                                    $moduleIsLocked = in_array($module->getKey(), $lockedModuleIds ?? [], true);
                                    $moduleIsCompleted = in_array($module->getKey(), $completedModuleIds ?? [], true);
                                @endphp
                                <article wire:key="online-course-module-{{ $module->getKey() }}"
                                    class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]">
                                    <div class="flex flex-wrap items-center justify-between gap-2 pr-3 sm:pr-4">
                                        <h3 class="min-w-0 flex-1">
                                            <button type="button" class="flex w-full items-center gap-3 p-4 text-left transition-colors hover:bg-[#f8fbf9] dark:hover:bg-[#08120e]"
                                                @click="toggleModule({{ $loop->iteration }})"
                                                :aria-expanded="openModules.includes({{ $loop->iteration }}).toString()">
                                                <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/25 bg-emerald-500/10 font-mono text-xs font-bold text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                                    {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <strong class="block text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $module->localized('title') }}</strong>
                                                    <span class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                                                        <span>{{ $moduleContentCount }} ressource{{ $moduleContentCount > 1 ? 's' : '' }}</span>
                                                        @if ($module->is_paid && (float) $module->price > 0)
                                                            · <span class="font-semibold text-amber-700 dark:text-amber-300">{{ __('Module premium') }}</span>
                                                        @endif
                                                        @if ($moduleIsLocked)
                                                            <span class="inline-flex items-center gap-1 rounded-xs border border-amber-500/25 bg-amber-500/10 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                                                                <flux:icon.lock-closed class="size-3" />
                                                                {{ __('Verrouillé') }}
                                                            </span>
                                                        @elseif ($moduleIsCompleted)
                                                            <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-1.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                                                <flux:icon.check-circle class="size-3" />
                                                                {{ __('Terminé') }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                </span>
                                                <flux:icon.chevron-down class="size-4 shrink-0 text-[#5c7d71] transition-transform duration-150 dark:text-[#8ea99e]"
                                                    ::class="openModules.includes({{ $loop->iteration }}) ? 'rotate-180 text-emerald-600 dark:text-emerald-400' : ''" />
                                            </button>
                                        </h3>
                                        <button type="button" wire:click="setModule('{{ $module->getKey() }}')"
                                            class="inline-flex h-8 shrink-0 items-center gap-1 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-2.5 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                                            {{ $moduleIsLocked ? __('Verrouillé') : __('Consulter') }}
                                        </button>
                                    </div>

                                    <div x-cloak x-show="openModules.includes({{ $loop->iteration }})" x-collapse
                                        class="border-t border-emerald-950/[0.06] dark:border-white/[0.06]">
                                        @php
                                            $showPublicModulePreview = ((float) ($formation->price ?? 0) <= 0 && ! $module->is_paid) || $canAccessLearningContent;
                                            $moduleSummary = \Illuminate\Support\Str::limit($module->localizedPlainText('description'), 220);
                                        @endphp
                                        @if (filled($module->localized('description')) && $showPublicModulePreview)
                                            <div class="border-b border-emerald-950/[0.06] bg-[#f8fbf9] px-5 py-4 dark:border-white/[0.06] dark:bg-[#08120e]">
                                                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                                                    {{ __('Présentation du module') }}
                                                </p>
                                                <p class="mt-1.5 text-xs leading-relaxed text-[#345448] dark:text-[#b8cdc4]">
                                                    {{ $moduleSummary }}
                                                </p>
                                                @if (is_array($module->localized('objectives')) && count($module->localized('objectives')) > 0)
                                                    <div class="mt-3 flex flex-wrap gap-1.5 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06]">
                                                        @foreach (array_slice($module->localized('objectives'), 0, 3) as $modObj)
                                                            <span wire:key="mod-preview-obj-{{ $module->getKey() }}-{{ $loop->index }}"
                                                                class="inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 text-[11px] text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                                                <flux:icon.check class="size-3 text-emerald-600 dark:text-emerald-400" />
                                                                {{ \Illuminate\Support\Str::limit($modObj, 48) }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @elseif (! $showPublicModulePreview)
                                            <div class="flex items-center gap-2 border-b border-emerald-950/[0.06] bg-[#f8fbf9] px-5 py-3.5 text-xs text-[#4f6d63] dark:border-white/[0.06] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                                                <flux:icon.lock-closed class="size-3.5 shrink-0 text-amber-600 dark:text-amber-400" />
                                                <span>{{ __('Contenu réservé aux apprenants inscrits.') }}</span>
                                            </div>
                                        @endif

                                        <ul class="divide-y divide-emerald-950/[0.05] dark:divide-white/[0.05]">
                                            @foreach ($moduleVideos as $video)
                                                <li wire:key="online-course-video-{{ $video->getKey() }}"
                                                    class="flex items-center gap-3 px-5 py-3 text-xs text-[#173d31] dark:text-[#d5e7df]">
                                                    <flux:icon.play class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    <span>{{ $video->name ?: __('Leçon vidéo') }}</span>
                                                    <span class="ml-auto shrink-0 font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Vidéo') }}</span>
                                                </li>
                                            @endforeach
                                            @foreach ($module->projects as $project)
                                                <li wire:key="online-course-project-{{ $project->getKey() }}"
                                                    class="flex items-center gap-3 px-5 py-3 text-xs text-[#173d31] dark:text-[#d5e7df]">
                                                    <flux:icon.code-bracket class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    <span>{{ $project->localized('title') }}</span>
                                                    <span class="ml-auto shrink-0 font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Exercice') }}</span>
                                                </li>
                                            @endforeach
                                            @foreach ($module->assessments as $assessment)
                                                <li wire:key="online-course-assessment-{{ $assessment->getKey() }}"
                                                    class="flex items-center gap-3 px-5 py-3 text-xs text-[#173d31] dark:text-[#d5e7df]">
                                                    <flux:icon.question-mark-circle class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    <span>{{ $assessment->localized('title') }}</span>
                                                    <span class="ml-auto shrink-0 font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ ucfirst($assessment->type) }}</span>
                                                </li>
                                            @endforeach
                                            @if ($moduleContentCount === 0)
                                                <li class="flex items-center gap-3 px-5 py-3 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                                                    <flux:icon.document-text class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                    <span>{{ $module->localized('title') }}</span>
                                                    <span class="ml-auto shrink-0 font-mono text-[11px]">{{ __('Module') }}</span>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 rounded-sm border border-dashed border-emerald-950/[0.14] bg-white p-5 text-xs text-[#4f6d63] dark:border-white/[0.14] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
                            {{ __('Le programme détaillé sera bientôt disponible.') }}
                        </p>
                    @endif
                </section>

                @if (count($prerequisites) > 0 || count($audience) > 0)
                    <div class="mt-8 grid gap-4 sm:grid-cols-2">
                        @if (count($prerequisites) > 0)
                            <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Prérequis') }}</h2>
                                <ul class="mt-3.5 space-y-2.5">
                                    @foreach ($prerequisites as $prerequisite)
                                        <li wire:key="online-course-prerequisite-{{ $loop->index }}"
                                            class="flex items-start gap-2 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                            <flux:icon.check class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                            <span>{{ $prerequisite }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                        @if (count($audience) > 0)
                            <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                <h2 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('À qui s’adresse cette formation ?') }}</h2>
                                <ul class="mt-3.5 space-y-2.5">
                                    @foreach ($audience as $person)
                                        <li wire:key="online-course-audience-{{ $loop->index }}"
                                            class="flex items-start gap-2 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                            <flux:icon.check class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                            <span>{{ $person }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                @endif

                @if (count($faqs) > 0)
                    <section id="questions" class="mt-10 scroll-mt-20" aria-labelledby="faq-title" x-data="{ openFaq: null }">
                        <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Questions fréquentes') }}
                        </p>
                        <h2 id="faq-title" class="mt-1 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-2xl">
                            {{ __('À propos de cette formation') }}
                        </h2>
                        <div class="mt-4 divide-y divide-emerald-950/[0.08] rounded-sm border border-emerald-950/[0.08] bg-white dark:divide-white/[0.08] dark:border-white/[0.08] dark:bg-[#0c1815]">
                            @foreach ($faqs as $faq)
                                <article wire:key="online-course-faq-{{ $loop->index }}">
                                    <h3>
                                        <button type="button"
                                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-sm font-semibold text-[#0b1f1a] transition-colors hover:text-emerald-700 dark:text-white dark:hover:text-emerald-300"
                                            @click="openFaq = openFaq === {{ $loop->iteration }} ? null : {{ $loop->iteration }}"
                                            :aria-expanded="(openFaq === {{ $loop->iteration }}).toString()"
                                            aria-controls="online-course-faq-answer-{{ $loop->index }}">
                                            <span>{{ $faq['question'] }}</span>
                                            <flux:icon.chevron-down class="size-4 shrink-0 text-[#5c7d71] transition-transform"
                                                ::class="openFaq === {{ $loop->iteration }} ? 'rotate-180 text-emerald-600' : ''" />
                                        </button>
                                    </h3>
                                    <div id="online-course-faq-answer-{{ $loop->index }}" x-cloak x-show="openFaq === {{ $loop->iteration }}" x-collapse>
                                        <p class="border-t border-emerald-950/[0.06] bg-[#f8fbf9] px-5 py-4 text-xs leading-relaxed text-[#4f6d63] dark:border-white/[0.06] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                                            {{ $faq['answer'] }}
                                        </p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="space-y-4 lg:pt-14">
                <section class="h-fit rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="details-title">
                    <h2 id="details-title" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Informations clés') }}</h2>
                    <dl class="mt-3 divide-y divide-emerald-950/[0.06] dark:divide-white/[0.06]">
                        @foreach ([
                            [__('Niveau'), $formation->niveau ?: __('Tous niveaux')],
                            [__('Durée'), $durationLabel],
                            [__('Modules'), $modules->count()],
                            [__('Langue'), data_get($metadata, 'language', 'Français')],
                            [__('Certificat'), $courseHasCertificate ? __('Inclus') : __('Non prévu')],
                            [__('Mise à jour'), $formation->updated_at?->translatedFormat('M Y') ?? '—'],
                        ] as [$label, $value])
                            <div wire:key="online-course-detail-{{ $label }}" class="flex items-center justify-between gap-4 py-2.5 text-xs">
                                <dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ $label }}</dt>
                                <dd class="text-right font-semibold text-[#0b1f1a] dark:text-white">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                @if ($formation->assessments->isNotEmpty())
                    <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="sidebar-assessments-title">
                        <h2 id="sidebar-assessments-title" class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Évaluations disponibles') }}</h2>
                        <ul class="mt-3 space-y-2.5">
                            @foreach ($formation->assessments as $formationAssessment)
                                <li wire:key="sidebar-assessment-{{ $formationAssessment->getKey() }}"
                                    class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 text-xs dark:border-white/[0.08] dark:bg-[#08120e]">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="font-semibold text-[#0b1f1a] dark:text-white">{{ $formationAssessment->localized('title') }}</span>
                                        <span class="shrink-0 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
                                            {{ strtoupper($formationAssessment->type) }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                        {{ __('Seuil :') }} {{ (int) $formationAssessment->passing_score }} %
                                        @if ($formationAssessment->duration_minutes)
                                            · {{ $formationAssessment->duration_minutes }} min
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <span class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                        <flux:icon.chat-bubble-left-right class="size-4" />
                    </span>
                    <h2 class="mt-3 text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Une question avant de vous inscrire ?') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Contactez-nous, nous vous répondrons dès que possible.') }}</p>
                    <a href="{{ route('contact') }}" wire:navigate
                        class="mt-3.5 inline-flex h-9 items-center justify-center rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                        {{ __('Me contacter') }}
                    </a>
                </section>
            </aside>
        </div>
    </section>

    @if ($formation->user && $instructorTrainers->isNotEmpty())
        <x-formateurs.featured :trainers="$instructorTrainers" />
    @elseif ($formation->user)
        <section id="formateur" class="border-t border-emerald-950/[0.08] bg-white py-12 dark:border-white/[0.08] dark:bg-[#08120e]" aria-labelledby="instructor-title">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Formateur') }}</p>
                <h2 id="instructor-title" class="mt-1 text-xl font-bold text-[#0b1f1a] dark:text-white">{{ __('Votre formateur') }}</h2>
                <x-trainer-card :user="$formation->user" class="mt-4 max-w-3xl" />
                <a href="{{ route('contact') }}" wire:navigate
                    class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                    {{ __('Contacter le formateur') }} <flux:icon.arrow-right class="size-3.5" />
                </a>
            </div>
        </section>
    @endif

    <section id="formation-reviews" class="border-t border-emerald-950/[0.08] bg-[#f4faf8] py-12 dark:border-white/[0.08] dark:bg-[#050d0b]" aria-labelledby="reviews-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('Avis') }}</p>
                    <h2 id="reviews-title" class="mt-1 text-xl font-bold text-[#0b1f1a] dark:text-white sm:text-2xl">{{ __('Avis des apprenants') }}</h2>
                </div>
                @if ($ratedReviewCount > 0)
                    <p class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-1 text-xs dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <flux:icon.star variant="solid" class="size-3.5 text-amber-500" />
                        <strong class="text-[#0b1f1a] dark:text-white">{{ number_format($averageReviewRating, 1, ',', ' ') }}</strong> / 5 · {{ $ratedReviewCount }} note{{ $ratedReviewCount > 1 ? 's' : '' }}
                    </p>
                @endif
            </div>
            <div class="mt-5">
                <livewire:comments.comments commentableType="App\Models\Formation" :commentableId="$formation->id" />
            </div>
        </div>
    </section>

    @if ($relatedFormations->isNotEmpty())
        <section class="border-t border-emerald-950/[0.08] bg-white py-12 dark:border-white/[0.08] dark:bg-[#08120e]" aria-labelledby="related-title">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">{{ __('À suivre ensuite') }}</p>
                        <h2 id="related-title" class="mt-1 text-xl font-bold text-[#0b1f1a] dark:text-white sm:text-2xl">{{ __('Formations similaires') }}</h2>
                    </div>
                    <a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        {{ __('Voir toutes les formations') }}
                        <flux:icon.arrow-right class="size-3.5" />
                    </a>
                </div>
                <div class="mt-5 grid gap-4 md:grid-cols-3">
                    @foreach ($relatedFormations as $related)
                        <a wire:key="online-related-formation-{{ $related->getKey() }}" href="{{ route('formations.show', $related) }}" wire:navigate
                            class="group flex flex-col overflow-hidden rounded-lg border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/30">
                            <div class="relative flex aspect-[16/9] w-full items-center justify-center overflow-hidden border-b border-emerald-950/[0.06] bg-[#eef5f2] dark:border-white/[0.06] dark:bg-[#0d1f19]">
                                @if ($related->large_url)
                                    <img src="{{ $related->large_url }}" alt="{{ $related->localized('title') }}" class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-[1.03]">
                                @else
                                    <x-media-placeholder-3d variant="formation" :uid="'rel-f-'.$related->getKey()" />
                                @endif
                                <span class="absolute left-3 top-3 z-20 rounded-md border border-emerald-950/[0.08] bg-white/92 px-2 py-0.5 text-[11px] font-medium text-[#0b1f1a] backdrop-blur-xs dark:border-white/15 dark:bg-[#071511]/85 dark:text-emerald-200">
                                    {{ $related->niveau ?: __('Tous niveaux') }}
                                </span>
                            </div>
                            <div class="flex flex-1 flex-col p-4">
                                <div class="flex items-center justify-between gap-2 text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">
                                    <span class="inline-flex items-center gap-1 font-medium text-emerald-700 dark:text-emerald-400">
                                        <flux:icon.computer-desktop class="size-3.5" />
                                        {{ $related->delivery_mode_label }}
                                    </span>
                                    <span class="font-mono tabular-nums">{{ $related->chaptersCount() }} ch.</span>
                                </div>
                                <h3 class="mt-2 text-sm font-semibold text-[#0b1f1a] group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">
                                    {{ $related->localized('title') }}
                                </h3>
                                <p class="mt-1.5 line-clamp-2 flex-1 text-xs leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                                    {{ $related->localizedPlainText('excerpt', 120) ?: $related->localizedPlainText('content', 120) }}
                                </p>
                                <div class="mt-4 flex items-center justify-between border-t border-emerald-950/[0.06] pt-3 text-xs dark:border-white/[0.06]">
                                    <span class="truncate text-[#5c7d71] dark:text-[#8ea99e]">{{ $related->user?->name ?: __('Équipe GauDev') }}</span>
                                    <span class="inline-flex shrink-0 items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                        {{ __('Découvrir') }}
                                        <flux:icon.arrow-right class="size-3.5" />
                                    </span>
                                </div>
                                <div class="mt-3 flex items-center justify-between gap-3 border-t border-emerald-950/[0.06] pt-3 text-xs dark:border-white/[0.06]">
                                    <span class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Accès à la formation') }}</span>
                                    <span class="font-semibold text-[#173d31] dark:text-[#d5e7df]">{{ (float) ($related->price ?? 0) > 0 ? \Illuminate\Support\Number::currency((float) $related->price, $related->currency ?: 'USD', locale: app()->getLocale()) : __('Gratuit') }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="border-t border-emerald-950/[0.08] bg-[#f4faf8] px-4 py-10 sm:px-6 sm:py-12 lg:px-8 dark:border-white/[0.08] dark:bg-[#050d0b]">
        <div class="mx-auto grid max-w-7xl gap-6 rounded-sm border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-8 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.85fr)] lg:items-center">
            <div>
                <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                    {{ __('Votre prochaine étape') }}
                </p>
                <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                    {{ __('Apprenez, pratiquez,') }} <span class="text-emerald-700 dark:text-emerald-400">{{ __('partagez votre avis.') }}</span>
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ filled($formation->localized('subtitle')) ? $formation->localized('subtitle') : __('Suivez les modules dans l’ordre, retrouvez vos repères et partagez un avis utile à la prochaine promotion.') }}
                </p>
                <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                    <span class="inline-flex items-center gap-1.5"><flux:icon.list-bullet class="size-3.5 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />{{ __('Programme structuré') }}</span>
                    <span class="inline-flex items-center gap-1.5"><flux:icon.chat-bubble-left-ellipsis class="size-3.5 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />{{ __('Avis de la communauté') }}</span>
                </div>
                <div class="mt-5 flex flex-wrap gap-2.5">
                    @if ($canAccessLearningContent)
                        <a href="{{ route('formations.learn', $formation) }}" wire:navigate
                            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                            {{ __('Commencer la formation') }}
                            <flux:icon.arrow-right class="size-3.5" />
                        </a>
                    @elseif ($admissionRequired && !$admissionPassed)
                        @if ($admissionAssessment?->is_active)
                            <button type="button" wire:click="startAdmissionTest"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                                {{ auth()->check() ? __('Passer le test d’admission') : __('Se connecter pour passer le test') }}
                                <flux:icon.arrow-right class="size-3.5" />
                            </button>
                        @endif
                    @elseif ($canRegister)
                        <button type="button" wire:click="openRegistration"
                            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                            {{ __('S’inscrire maintenant') }}
                            <flux:icon.arrow-right class="size-3.5" />
                        </button>
                    @endif
                    <a href="#formation-reviews"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                        <flux:icon.chat-bubble-left-ellipsis class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                        {{ __('Donner mon avis') }}
                    </a>
                    <a href="{{ route('formations.index', ['format' => 'online']) }}" wire:navigate
                        class="inline-flex h-10 items-center justify-center rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-4 text-xs font-semibold text-[#173d31] hover:border-emerald-600/35 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df]">
                        {{ __('Parcourir le catalogue') }}
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                <div>
                    <span class="text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Modules') }}</span>
                    <p class="mt-0.5 font-mono text-lg font-bold text-[#0b1f1a] dark:text-white">{{ $modules->count() }}</p>
                </div>
                <div>
                    <span class="text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Exercices') }}</span>
                    <p class="mt-0.5 font-mono text-lg font-bold text-[#0b1f1a] dark:text-white">{{ $totalProjects }}</p>
                </div>
                <div>
                    <span class="text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Évaluations') }}</span>
                    <p class="mt-0.5 font-mono text-lg font-bold text-[#0b1f1a] dark:text-white">{{ $totalAssessments }}</p>
                </div>
                <div>
                    <span class="text-[11px] font-medium text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Note moyenne') }}</span>
                    <p class="mt-0.5 font-mono text-lg font-bold text-emerald-700 dark:text-emerald-400">{{ $ratedReviewCount > 0 ? number_format($averageReviewRating, 1, ',', ' ') . '/5' : '—' }}</p>
                </div>
            </div>
        </div>
    </section>
</div>
