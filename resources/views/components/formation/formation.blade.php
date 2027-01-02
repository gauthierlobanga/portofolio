<section data-home-section="formations" class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white py-16 sm:py-20 dark:border-white/[0.08] dark:bg-[#08120e]">
    {{-- Modern ambient architectural background --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute inset-0 opacity-50 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:44px_44px] [mask-image:linear-gradient(to_bottom,black,transparent_88%)] dark:opacity-35"></div>
        <div class="absolute -bottom-32 -left-24 size-[34rem] rounded-full bg-emerald-400/[0.09] blur-3xl dark:bg-emerald-500/[0.07]"></div>
        <div class="absolute -right-24 top-0 size-[26rem] rounded-full bg-teal-300/[0.08] blur-3xl dark:bg-teal-500/[0.05]"></div>
    </div>

    <div x-cloak id="scroll-to-reference" aria-label="{{ __('Recherche et filtres des formations') }}"
        class="relative mx-auto max-w-7xl scroll-mt-11 px-4 sm:px-6 lg:px-8">

        {{-- En‑tête --}}
        <div class="mb-10 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
            <div class="min-w-0 flex-1">
                <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                    {{ __('Formations & Parcours') }}
                </p>
                <h2 class="mt-2.5 text-balance text-3xl font-bold tracking-tight text-[#10231c] sm:text-4xl dark:text-white">
                    {{ $this->about->formation_title ?: __('Plongez au cœur de mes formations') }}
                </h2>
                <p class="mt-3 max-w-3xl text-base leading-7 text-[#566b62] dark:text-[#a4b9b1]">
                    {{ $this->about->formation_subtitle ?: __('En présentiel ou à distance, je vous accompagne dans la maîtrise du développement web moderne.') }}
                </p>
            </div>
            @if (request()->routeIs('formations.index') === false && $this->formations->isNotEmpty())
                <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex h-10 w-fit shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xs border border-emerald-950/[0.12] bg-white px-4 text-sm font-semibold text-emerald-800 transition-colors hover:border-emerald-600/40 hover:bg-emerald-50/70 sm:ml-auto dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                    <span>{{ __('Voir toutes les formations') }}</span>
                    <flux:icon.arrow-right class="size-4 shrink-0" aria-hidden="true" />
                </a>
            @endif
        </div>

        {{-- Grille des formations --}}
        <div wire:loading.class="opacity-50 pointer-events-none"
            class="grid auto-rows-fr grid-cols-1 items-stretch gap-4 transition-opacity duration-300 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5 no-animate"
            aria-label="{{ __('Liste des formations') }}">
            @forelse ($this->formations as $formation)
                @php
                    $isOnline = $formation->delivery_mode === 'online';
                    $modulesCount = (int) ($formation->active_modules_count ?? 0);
                @endphp
                <a href="{{ route('formations.show', $formation) }}" wire:navigate
                    class="group relative flex h-full flex-col overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-[#f8fbf9] transition-colors duration-200 hover:border-emerald-600/40 hover:bg-white dark:border-white/[0.09] dark:bg-[#0c1815] dark:hover:border-emerald-400/40 dark:hover:bg-[#0f1f1b]"
                    wire:key="formation-{{ $formation->id }}" aria-label="{{ $formation->localized('title') }}">
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 z-10 h-px bg-gradient-to-r from-transparent via-emerald-500/75 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>

                    <div class="relative aspect-video w-full overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
                        @if ($formation->hasMedia('cover'))
                            <img decoding="async" src="{{ $formation->large_url }}"
                                alt="{{ $formation->localized('title') }}"
                                class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                                loading="lazy" />
                        @else
                            <div class="relative flex h-full w-full items-center justify-center overflow-hidden bg-gradient-to-br from-[#eef7f3] via-[#f8fbf9] to-[#e4f2ec] dark:from-[#0a1914] dark:via-[#08120e] dark:to-[#0f241c]">
                                <div aria-hidden="true" class="absolute inset-0 opacity-60 [background-image:linear-gradient(to_right,rgba(16,185,129,0.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.08)_1px,transparent_1px)] [background-size:24px_24px]"></div>
                                <span class="relative grid size-12 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300">
                                    <flux:icon.academic-cap class="size-6" aria-hidden="true" />
                                </span>
                            </div>
                        @endif

                        <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-xs border border-emerald-600/25 bg-white/95 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 backdrop-blur-sm dark:border-emerald-400/25 dark:bg-[#0b1713]/90 dark:text-emerald-300">
                            <flux:icon :name="$isOnline ? 'computer-desktop' : 'map-pin'" class="size-3 shrink-0" aria-hidden="true" />
                            {{ $isOnline ? __('En ligne') : __('Présentiel') }}
                        </span>

                        @if (filled($formation->niveau))
                            <span class="absolute right-3 top-3 inline-flex items-center rounded-xs border border-emerald-950/[0.1] bg-white/95 px-2 py-0.5 text-[11px] font-semibold text-[#3d5c50] backdrop-blur-sm dark:border-white/[0.12] dark:bg-[#0b1713]/90 dark:text-[#b8cdc4]">
                                {{ $formation->niveau }}
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            @if ($formation->category)
                                <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 font-medium text-[#3d5c50] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                    <span class="size-1.5 rounded-full" style="background-color: {{ $formation->category->color }}" aria-hidden="true"></span>
                                    {{ $formation->category->localized('name') }}
                                </span>
                            @endif
                            @if ($modulesCount > 0)
                                <span class="inline-flex items-center gap-1 font-mono text-[11px] font-medium tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">
                                    <flux:icon.book-open class="size-3.5 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                    {{ trans_choice(':count module|:count modules', $modulesCount, ['count' => $modulesCount]) }}
                                </span>
                            @endif
                        </div>

                        <h3 class="mt-3 line-clamp-2 font-outfit text-lg font-bold leading-snug tracking-tight text-[#0b1f1a] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                            {{ $formation->localized('title') }}
                        </h3>
                        <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ $formation->localizedPlainText('excerpt', 120) ?: $formation->localizedPlainText('content', 120) }}
                        </p>
                        @if ($formation->currentPrice() < (float) $formation->price)
                            <p class="mt-3 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                                {{ __('Promotion') }} · {{ \Illuminate\Support\Number::currency($formation->currentPrice(), $formation->currency ?: 'USD') }}
                                <span class="ml-1 text-xs font-normal text-zinc-500 line-through dark:text-zinc-400">{{ \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency ?: 'USD') }}</span>
                            </p>
                        @endif

                        @if ($formation->start_date)
                            <div class="mt-auto pt-4">
                                <div class="flex items-center gap-1.5 border-t border-emerald-950/[0.06] pt-3.5 text-xs text-[#5c7d71] dark:border-white/[0.06] dark:text-[#8ea99e]">
                                    <flux:icon.calendar-days class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                    <span>
                                        {{ $formation->start_date->translatedFormat('d M Y') }}
                                        @if ($formation->end_date)
                                            → {{ $formation->end_date->translatedFormat('d M Y') }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="mt-auto flex h-10 items-center justify-between border-t border-emerald-950/[0.07] bg-white/80 px-5 text-xs font-semibold text-emerald-800 transition-colors group-hover:bg-emerald-500/[0.08] dark:border-white/[0.07] dark:bg-[#08120e]/70 dark:text-emerald-300 dark:group-hover:bg-emerald-400/[0.1]">
                        <span>{{ __('En savoir plus') }}</span>
                        <flux:icon.arrow-right class="size-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                    </div>
                </a>
            @empty
                <div class="col-span-full py-10">
                    <div class="mx-auto max-w-7xl rounded-sm border border-dashed border-emerald-950/[0.15] bg-[#f8fbf9] px-8 py-12 text-center dark:border-white/[0.12] dark:bg-[#0c1815]">
                        <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                            <flux:icon.academic-cap class="size-7" aria-hidden="true" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0b1f1a] dark:text-white">{{ __('Aucune formation trouvée') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ __('Essayez d\'ajuster votre recherche ou vos filtres.') }}
                        </p>
                        @if ($search || $categorySlug)
                            <flux:button type="button" wire:click="clearFilters" variant="primary" color="emerald" icon="arrow-path" class="mt-6">
                                {{ __('Réinitialiser les filtres') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>
