<section data-home-section="testimonials" class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white py-16 sm:py-20 dark:border-white/[0.08] dark:bg-[#08120e]">
    <div class="relative z-10 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
        {{-- En-tête --}}
        <div x-cloak x-data="{ shown: false }" x-intersect="shown = true"
            :class="{ 'opacity-100 translate-y-0': shown, 'opacity-0 translate-y-4': !shown }"
            class="max-w-3xl transition-all duration-400 ease-out">
            <span
                class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                {{ $this->about->testimonial_title ?? __('Témoignages') }}
            </span>
            <h2
                class="mt-2.5 text-3xl sm:text-4xl font-bold tracking-tight text-[#10231c] dark:text-white">
                {{ $this->about->testimonial_subtitle ?? __('Ce que disent') }}
                <span class="text-emerald-700 dark:text-emerald-400">{{ __('nos clients et partenaires') }}</span>
            </h2>
        </div>

        {{-- Résultats chiffrés & Logos clients --}}
        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($this->impactMetrics as $metric)
                <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-4 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <p class="text-2xl font-bold tracking-tight text-emerald-700 dark:text-emerald-400 sm:text-3xl">{{ $metric['value'] }}</p>
                    <p class="mt-1 text-xs font-medium text-[#64776f] dark:text-[#91a89f]">{{ $metric['label'] }}</p>
                </div>
            @endforeach
        </div>

        @php
            $partnerLogos = $this->testimonials->filter(fn ($item): bool => filled($item->company) || filled($item->companyLogoUrl()));
        @endphp
        @if ($partnerLogos->isNotEmpty())
            <div class="mt-5 flex flex-wrap items-center gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 py-3 dark:border-white/[0.08] dark:bg-[#08120e]">
                <span class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">{{ __('Ils nous ont fait confiance') }}</span>
                @foreach ($partnerLogos->take(6) as $partner)
                    <div class="inline-flex items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-1 text-xs font-semibold text-[#10231c] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-300">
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
        <div class="relative mt-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($this->testimonials as $testimonial)
                    <article
                        class="group flex min-w-0 flex-col rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 transition-colors hover:border-emerald-500/30 dark:border-white/[0.08] dark:bg-[#08120e] sm:p-6">
                        <header class="flex items-start justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($testimonial->photo_url)
                                    <img loading="eager" decoding="async" src="{{ $testimonial->photo_url }}"
                                        alt="{{ $testimonial->name }}" aria-hidden="true"
                                        class="size-10 rounded-full object-cover sm:size-11" />
                                @else
                                    <div
                                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 font-bold text-emerald-700 sm:size-11 dark:text-emerald-300">
                                        {{ strtoupper(substr($testimonial->name, 0, 2)) }}
                                    </div>
                                @endif

                                <div class="flex min-w-0 flex-col">
                                    <cite
                                        class="truncate font-outfit text-base font-semibold text-[#10231c] not-italic dark:text-white">
                                        {{ $testimonial->name }}
                                    </cite>
                                    <p class="truncate text-xs text-[#64776f] dark:text-[#91a89f]">
                                        {{ $testimonial->localized('role') }} @if ($testimonial->company)
                                            · {{ $testimonial->company }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <flux:icon.chat-bubble-bottom-center-text class="size-5 shrink-0 text-emerald-600/35 dark:text-emerald-400/35" aria-hidden="true" />
                        </header>

                        <blockquote
                            class="mt-4 flex-1 text-pretty text-sm leading-6 text-[#345448] dark:text-[#b8cdc4]">
                            {!! str($testimonial->localized('content'))->sanitizeHtml() !!}
                        </blockquote>

                        @if (filled($testimonial->localized('impact_metric')) || $testimonial->safeVideoUrl() || $testimonial->rating)
                            <footer class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.08] pt-3 text-xs dark:border-white/[0.08]">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (filled($testimonial->localized('impact_metric')))
                                        <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2 py-0.5 font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                            {{ $testimonial->localized('impact_metric') }}
                                        </span>
                                    @endif
                                    @if ($testimonial->rating)
                                        <span class="inline-flex items-center gap-1 rounded-xs border border-amber-600/20 bg-amber-500/10 px-2 py-0.5 font-semibold text-amber-800 dark:border-amber-400/20 dark:text-amber-300">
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
                    <div class="col-span-full py-10">
                        <div
                            class="flex flex-col items-center gap-4 rounded-sm border border-dashed border-emerald-950/[0.15] bg-[#f8fbf9] px-8 py-12 text-center dark:border-white/[0.12] dark:bg-[#08120e]">
                            <div class="flex size-14 items-center justify-center rounded-sm bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                <flux:icon.chat-bubble-left-right class="size-7" />
                            </div>

                            <div class="space-y-1.5">
                                <h3 class="text-lg font-bold text-[#10231c] dark:text-white">
                                    {{ __('Aucun témoignage pour le moment') }}
                                </h3>
                                <p class="max-w-md text-sm leading-relaxed text-[#64776f] dark:text-[#91a89f]">
                                    {{ __('Les avis et retours de nos clients seront affichés ici. Revenez bientôt pour découvrir leurs expériences.') }}
                                </p>
                            </div>

                            @if (Auth::check() && Auth::user()->hasRole('super_admin'))
                                <flux:button :href="route('filament.admin.resources.testimonials.create')" variant="primary" color="emerald" icon="plus" size="sm">
                                    {{ __('Ajouter un témoignage') }}
                                </flux:button>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</section>
