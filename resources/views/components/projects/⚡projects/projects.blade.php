<section data-home-section="projects" class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-[#f4faf8] py-16 sm:py-20 dark:border-white/[0.08] dark:bg-[#050d0b]">
    {{-- Modern ambient architectural background --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute inset-0 opacity-60 [background-image:radial-gradient(rgba(16,185,129,0.14)_1px,transparent_1px)] [background-size:26px_26px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)] dark:opacity-35"></div>
        <div class="absolute -right-40 -top-40 size-[34rem] rounded-full bg-emerald-400/[0.10] blur-3xl dark:bg-emerald-500/[0.08]"></div>
        <div class="absolute -bottom-32 -left-32 size-[28rem] rounded-full bg-teal-400/[0.08] blur-3xl dark:bg-teal-500/[0.06]"></div>
        <div class="absolute -right-24 top-12 size-80 rounded-full border border-emerald-600/[0.09] dark:border-emerald-400/[0.09]"></div>
        <div class="absolute -right-10 top-24 size-56 rounded-full border border-emerald-600/[0.12] dark:border-emerald-400/[0.12]"></div>
    </div>

    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
            <div class="min-w-0 flex-1">
                <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                    {{ $this->about->project_hero_badge ?: __('Projets') }}
                </p>

                <h2 class="mt-2.5 text-balance text-3xl font-bold tracking-tight text-[#10231c] sm:text-4xl dark:text-white">
                    {{ $this->about->project_hero_title ?: __('Des projets qui parlent d’eux-mêmes') }}
                </h2>
                <p class="mt-3 max-w-3xl text-base leading-7 text-[#566b62] dark:text-[#a4b9b1]">
                    {{ $this->about->project_hero_subtitle ?: __('De la conception à la mise en ligne, chaque réalisation illustre mon expertise en développement web full‑stack.') }}
                </p>
            </div>
            @if ($this->projects->isNotEmpty())
                <a href="{{ route('projects.index') }}" wire:navigate class="inline-flex h-10 w-fit shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xs border border-emerald-950/[0.12] bg-white px-4 text-sm font-semibold text-emerald-800 transition-colors hover:border-emerald-600/40 hover:bg-emerald-50/70 sm:ml-auto dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                    <span>{{ __('Voir tous les projets') }}</span>
                    <flux:icon.arrow-right class="size-4 shrink-0" aria-hidden="true" />
                </a>
            @endif
        </div>

        <div class="grid auto-rows-fr grid-cols-1 items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5 no-animate"
            aria-label="{{ __('Liste des projets') }}">
            @forelse($this->projects as $project)
                @php
                    $visibleTags = $project->tags->take(3);
                    $hiddenTagsCount = max(0, $project->tags->count() - $visibleTags->count());
                @endphp
                <a wire:navigate href="{{ route('projects.show', $project) }}"
                    class="group relative flex h-full flex-col overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-white transition-colors duration-200 hover:border-emerald-600/40 dark:border-white/[0.09] dark:bg-[#0c1815] dark:hover:border-emerald-400/40"
                    wire:key="project-{{ $project->id }}" aria-label="{{ $project->localized('title') }}">
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 z-10 h-px bg-gradient-to-r from-transparent via-emerald-500/75 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>

                    <div class="relative aspect-video w-full overflow-hidden border-b border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#08120e]">
                        @if ($project->hasMedia('cover'))
                            <img loading="eager" decoding="async" src="{{ $project->getFirstMediaUrl('cover') }}"
                                alt="{{ $project->localized('title') }}"
                                class="h-full w-full object-contain p-2 transition-transform duration-300 group-hover:scale-[1.02]" />
                        @else
                            <div class="relative flex h-full w-full items-center justify-center overflow-hidden bg-gradient-to-br from-[#eef7f3] via-[#f8fbf9] to-[#e4f2ec] dark:from-[#0a1914] dark:via-[#08120e] dark:to-[#0f241c]">
                                <div aria-hidden="true" class="absolute inset-0 opacity-60 [background-image:linear-gradient(to_right,rgba(16,185,129,0.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.08)_1px,transparent_1px)] [background-size:24px_24px]"></div>
                                <span class="relative grid size-12 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300">
                                    <flux:icon.rectangle-stack class="size-6" aria-hidden="true" />
                                </span>
                            </div>
                        @endif

                        @if ($project->is_pinned)
                            <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-xs border border-emerald-600/25 bg-white/95 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 backdrop-blur-sm dark:border-emerald-400/25 dark:bg-[#0b1713]/90 dark:text-emerald-300">
                                <flux:icon.bookmark class="size-3 shrink-0" aria-hidden="true" />
                                {{ __('Épinglé') }}
                            </span>
                        @endif

                        <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-xs border border-emerald-600/25 bg-white/95 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 backdrop-blur-sm dark:border-emerald-400/25 dark:bg-[#0b1713]/90 dark:text-emerald-300">
                            <flux:icon.check-circle class="size-3 shrink-0" aria-hidden="true" />
                            {{ __('Terminé') }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="line-clamp-1 font-outfit text-lg font-bold tracking-tight text-[#0b1f1a] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                            {{ $project->localized('title') }}
                        </h3>

                        <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ $project->localizedPlainText('excerpt', 120) ?: $project->localizedPlainText('content', 120) }}
                        </p>

                        @if ($visibleTags->isNotEmpty())
                            <div class="mt-3.5 flex flex-wrap gap-1.5">
                                @foreach ($visibleTags as $tag)
                                    <span class="inline-flex items-center rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 font-mono text-[10px] font-medium text-[#3d5c50] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]">
                                        {{ $tag->name }}
                                    </span>
                                @endforeach
                                @if ($hiddenTagsCount > 0)
                                    <span class="inline-flex items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-1.5 py-0.5 font-mono text-[10px] font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                        +{{ $hiddenTagsCount }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        <div class="mt-auto pt-4">
                            <div class="flex items-center justify-between gap-3 border-t border-emerald-950/[0.06] pt-3.5 text-xs text-[#5c7d71] dark:border-white/[0.06] dark:text-[#8ea99e]">
                                <span class="inline-flex min-w-0 items-center gap-1.5">
                                    <flux:icon.map-pin class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                    <span class="truncate">{{ $project->location ?? 'Kasaï Central' }}</span>
                                </span>
                                @if (($project->stars_count ?? 0) > 0)
                                    <span class="inline-flex shrink-0 items-center gap-1 font-mono text-[11px] font-semibold tabular-nums text-amber-700 dark:text-amber-300">
                                        <flux:icon.star variant="solid" class="size-3.5 text-amber-500" aria-hidden="true" />
                                        {{ number_format((int) $project->stars_count, 0, ',', ' ') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-auto flex h-10 items-center justify-between border-t border-emerald-950/[0.07] bg-[#f8fbf9]/70 px-5 text-xs font-semibold text-emerald-800 transition-colors group-hover:bg-emerald-500/[0.08] dark:border-white/[0.07] dark:bg-[#08120e]/70 dark:text-emerald-300 dark:group-hover:bg-emerald-400/[0.1]">
                        <span>{{ __('Voir le projet') }}</span>
                        <flux:icon.arrow-right class="size-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                    </div>
                </a>
            @empty
                <div class="col-span-full py-10">
                    <div class="mx-auto max-w-7xl rounded-sm border border-dashed border-emerald-950/[0.15] bg-white px-8 py-12 text-center dark:border-white/[0.12] dark:bg-[#0c1815]">
                        <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                            <flux:icon.folder-open class="size-7" aria-hidden="true" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0b1f1a] dark:text-white">{{ __('Aucun projet terminé') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Revenez bientôt pour découvrir nos réalisations.') }}</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>
