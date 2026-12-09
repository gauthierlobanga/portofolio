<section data-home-section="testimonials" class="relative overflow-hidden bg-white px-4 py-10 sm:px-8 sm:py-14 lg:px-12 lg:py-20 dark:bg-zinc-950">
    {{-- Ambiance lumineuse de fond --}}
    <div class="pointer-events-none absolute inset-0 z-0">
        <div
            class="absolute -top-40 right-0 h-150 w-150 rounded-full bg-linear-to-br from-emerald-200/20 to-teal-100/0 blur-3xl dark:from-emerald-500/5 dark:to-transparent">
        </div>
        <div
            class="absolute -bottom-20 -left-20 h-125 w-125 rounded-full bg-linear-to-tr from-zinc-200/40 to-emerald-100/0 blur-3xl dark:from-zinc-900/50 dark:to-transparent">
        </div>
        <div
            class="absolute inset-0 bg-[linear-gradient(to_right,#8080800a_1px,transparent_1px),linear-gradient(to_bottom,#8080800a_1px,transparent_1px)] bg-size-[14px_24px] mask-[radial-gradient(ellipse_60%_50%_at_50%_0%,#000_70%,transparent_100%)]">
        </div>
    </div>

    <div class="relative z-10 mx-auto w-full max-w-7xl">
        {{-- En-tête --}}
        <div x-cloak x-data="{ shown: false }" x-intersect="shown = true"
            :class="{ 'opacity-100 translate-y-0': shown, 'opacity-0 translate-y-4': !shown }"
            class="mx-auto max-w-3xl text-center transition-all duration-400 ease-out">
            <span
                class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                {{ $this->about->testimonial_title ?? 'Témoignages' }}
            </span>
            <h2
                class="mt-4 text-3xl sm:text-4xl lg:text-5xl font-semibold tracking-tight text-zinc-900 dark:text-white">
                {{ $this->about->testimonial_subtitle ?? 'Ce que disent' }}<br />
                <span class="bg-linear-to-r from-emerald-600 to-teal-600 bg-clip-text text-transparent">{{ __('nos clients et
                    partenaires') }}</span>
            </h2>
            <div class="mt-6 h-1 w-20 rounded-full bg-linear-to-r from-emerald-500 to-teal-500 mx-auto"></div>
        </div>

        {{-- Résultats chiffrés & Logos clients --}}
        <div class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
            @foreach ($this->impactMetrics as $metric)
                <div class="rounded-2xl border border-zinc-200/80 bg-zinc-50/70 px-4 py-4 text-center dark:border-zinc-800 dark:bg-zinc-900/50">
                    <p class="text-2xl font-bold tracking-tight text-emerald-700 dark:text-emerald-400 sm:text-3xl">{{ $metric['value'] }}</p>
                    <p class="mt-1 text-xs font-medium text-zinc-600 dark:text-zinc-400">{{ $metric['label'] }}</p>
                </div>
            @endforeach
        </div>

        @php
            $partnerLogos = $this->testimonials->filter(fn ($item): bool => filled($item->company) || filled($item->companyLogoUrl()));
        @endphp
        @if ($partnerLogos->isNotEmpty())
            <div class="mt-6 flex flex-wrap items-center justify-center gap-4 rounded-2xl border border-zinc-200/70 bg-white/80 px-5 py-3.5 dark:border-zinc-800 dark:bg-zinc-900/40">
                <span class="text-xs font-semibold uppercase tracking-[0.14em] text-zinc-400 dark:text-zinc-500">{{ __('Ils nous ont fait confiance') }}</span>
                @foreach ($partnerLogos->take(6) as $partner)
                    <div class="inline-flex items-center gap-2 rounded-lg border border-zinc-200/70 bg-zinc-50 px-3 py-1.5 text-xs font-semibold text-zinc-700 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300">
                        @if ($partner->companyLogoUrl())
                            <img src="{{ $partner->companyLogoUrl() }}" alt="{{ $partner->company ?? $partner->name }}" class="h-4 w-auto object-contain" loading="lazy" />
                        @endif
                        @if (filled($partner->company))
                            <span>{{ $partner->company }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Grille des Témoignages --}}
        <div class="relative mt-10 sm:mt-12">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-3 lg:gap-6">
                @forelse($this->testimonials as $testimonial)
                    <article
                        class="group flex flex-col border border-zinc-200 dark:border-zinc-800 transition duration-300 ease-out hover:bg-emerald-50/50 dark:hover:bg-emerald-900/20 p-5 sm:p-6 rounded-sm min-w-0">
                        <header class="flex items-start justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($testimonial->photo_url)
                                    <img loading="eager" decoding="async" src="{{ $testimonial->photo_url }}"
                                        alt="{{ $testimonial->name }}" aria-hidden="true" loading="eager"
                                        class="object-cover size-10 rounded-full sm:size-12 ring-2 ring-zinc-100 dark:ring-zinc-800" />
                                @else
                                    <div
                                        class="flex items-center justify-center size-10 rounded-full bg-emerald-100 text-emerald-700 font-bold text-lg sm:size-12 dark:bg-emerald-900/40 dark:text-emerald-400">
                                        {{ strtoupper(substr($testimonial->name, 0, 2)) }}
                                    </div>
                                @endif

                                <div class="flex flex-col gap-px sm:gap-0.5">
                                    <cite
                                        class="truncate font-outfit font-medium text-zinc-900 not-italic sm:text-lg dark:text-white">
                                        {{ $testimonial->name }}
                                    </cite>
                                    <p class="text-pretty text-sm sm:text-base text-zinc-500 dark:text-zinc-400">
                                        {{ $testimonial->localized('role') }} @if ($testimonial->company)
                                            • {{ $testimonial->company }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            {{-- Guillemets animés --}}
                            <svg aria-hidden="true"
                                class="h-6 shrink-0 text-zinc-300 mix-blend-luminosity sm:h-7.5 dark:text-zinc-600"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 35 35" fill="none">
                                <path class="fill-current transition duration-500 ease-out group-hover:translate-x-4"
                                    d="M11.7982 16.9613H4.95865C5.07532 10.1508 6.41697 9.02785 10.6024 6.54868C11.0836 6.25702 11.244 5.64453 10.9524 5.1487C10.6607 4.66745 10.0482 4.50705 9.55234 4.79871C4.62318 7.71538 2.90234 9.49452 2.90234 17.982V25.8425C2.90234 28.3363 4.92947 30.3488 7.40864 30.3488H11.7836C14.3503 30.3488 16.2898 28.4092 16.2898 25.8425V21.4675C16.3044 18.9009 14.3649 16.9613 11.7982 16.9613Z" />
                                <path
                                    class="fill-current opacity-40 transition duration-500 ease-out group-hover:-translate-x-4"
                                    d="M27.5773 16.9613H20.7377C20.8544 10.1508 22.1962 9.02785 26.3816 6.54868C26.8629 6.25702 27.0233 5.64453 26.7316 5.1487C26.44 4.66745 25.8275 4.50705 25.3316 4.79871C20.4025 7.71538 18.6816 9.49452 18.6816 17.982V25.8425C18.6816 28.3363 20.7087 30.3488 23.1879 30.3488H27.5629C30.1296 30.3488 32.0691 28.4092 32.0691 25.8425V21.4675C32.0837 18.9009 30.144 16.9613 27.5773 16.9613Z" />
                            </svg>
                        </header>

                        <blockquote
                            class="text-pretty text-zinc-600 transition duration-500 ease-out will-change-transform group-hover:translate-x-0.5 mt-3 sm:mt-5 sm:text-lg dark:text-zinc-300">
                            {!! str($testimonial->localized('content'))->sanitizeHtml() !!}
                        </blockquote>

                        @if (filled($testimonial->localized('impact_metric')) || $testimonial->safeVideoUrl() || $testimonial->rating)
                            <footer class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 pt-3.5 text-xs dark:border-zinc-800">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (filled($testimonial->localized('impact_metric')))
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                            {{ $testimonial->localized('impact_metric') }}
                                        </span>
                                    @endif
                                    @if ($testimonial->rating)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                            ★ {{ $testimonial->rating }}/5
                                        </span>
                                    @endif
                                </div>
                                @if ($videoUrl = $testimonial->safeVideoUrl())
                                    <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                        <flux:icon.play-circle class="size-4" /> {{ __('Voir le témoignage vidéo') }}
                                    </a>
                                @endif
                            </footer>
                        @endif
                    </article>
                @empty
                    <div class="col-span-full flex flex-col items-center justify-center py-16 lg:py-24">
                        <div
                            class="relative flex flex-col items-center gap-6 rounded-3xl border border-dashed border-zinc-300/70 bg-zinc-50/60 px-8 py-12 text-center backdrop-blur-sm dark:border-zinc-700/60 dark:bg-zinc-900/60">
                            {{-- Icône décorative --}}
                            <div
                                class="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 shadow-sm dark:bg-emerald-900/30">
                                <svg class="h-10 w-10 text-emerald-600 dark:text-emerald-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                </svg>
                            </div>

                            <div class="space-y-2">
                                <h3 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white">
                                    {{ __('Aucun témoignage pour le moment') }}
                                </h3>
                                <p class="max-w-md text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">
                                    {{ __('Les avis et retours de nos clients seront affichés ici.
                                    Revenez bientôt pour découvrir leurs expériences.') }}
                                </p>
                            </div>

                            {{-- Bouton d’action (visible uniquement pour les admins par exemple) --}}
                            @if (Auth::check() && Auth::user()->hasRole('super_admin'))
                                <a href="{{ route('filament.admin.resources.testimonials.create') }}"
                                    class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-500/25 transition-all hover:bg-emerald-700 hover:shadow-emerald-500/40">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4" />
                                    </svg>
                                    {{ __('Ajouter un témoignage') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</section>
