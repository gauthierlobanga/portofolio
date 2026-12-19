    <section id="services" data-home-section="services" class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white py-16 sm:py-20 dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <div class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:44px_44px] [mask-image:linear-gradient(to_bottom,black,transparent_88%)] dark:opacity-30"></div>
            <div class="absolute -right-28 -top-24 size-[28rem] rounded-full bg-emerald-400/[0.08] blur-3xl dark:bg-emerald-500/[0.06]"></div>
        </div>
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-10 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
                <div class="min-w-0 flex-1" x-data="cspState" x-intersect="shown = true">
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Services & Expertise') }}</p>
                    <h2 class="mt-2.5 text-balance text-3xl sm:text-4xl font-bold tracking-tight text-[#10231c] dark:text-white transition-all duration-300 delay-100 ease-out"
                        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'">
                        {{ $this->about->service_title ?: __('Des solutions durables pour chaque besoin') }}
                    </h2>
                    <p class="mt-3 max-w-3xl text-base leading-7 text-[#566b62] dark:text-[#a4b9b1] transition-all duration-300 delay-200 ease-out"
                        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'">
                        {{ $this->about->service_subtitle ?: __('À travers notre approche 4B (Bonne cuisson, Bonne alimentation, Bonne planification familiale pour la Bonne santé), nous développons des solutions durables.') }}
                    </p>
                </div>
                <a href="{{ route('services.index') }}" wire:navigate class="inline-flex h-10 w-fit shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xs border border-emerald-950/[0.12] bg-white px-4 text-sm font-semibold text-emerald-800 transition-colors hover:border-emerald-600/40 hover:bg-emerald-50/70 sm:ml-auto dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-emerald-300 dark:hover:border-emerald-400/40 dark:hover:bg-emerald-400/10">
                    <span>{{ __('Voir tous nos services') }}</span>
                    <flux:icon.arrow-right class="size-4 shrink-0" aria-hidden="true" />
                </a>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->services as $service)
                    <a href="{{ $service->url }}" wire:navigate
                        class="group relative flex h-full flex-col rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] transition-colors hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/35">
                        <div class="flex flex-1 flex-col gap-3 p-5 sm:p-6">
                            <div class="flex h-14 w-14 items-center justify-center rounded-xs border border-emerald-600/20 bg-white p-2 text-emerald-700 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300">
                                @if ($service->hasMedia('service_icon'))
                                    <img loading="eager" decoding="async"
                                        src="{{ $service->getFirstMediaUrl('service_icon') }}"
                                        alt="{{ $service->localized('title') }}" class="size-10 object-contain" />
                                @else
                                    <flux:icon.wrench-screwdriver class="size-6" aria-hidden="true" />
                                @endif
                            </div>
                            <h3 class="mt-1 text-lg font-semibold text-[#10231c] transition-colors group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">
                                {{ $service->localized('title') }}
                            </h3>
                            <p class="flex-1 text-sm leading-6 text-[#566b62] dark:text-[#91a89f]">
                                {{ $service->short_excerpt }}
                            </p>
                        </div>

                        <div class="flex h-10 items-center justify-between border-t border-emerald-950/[0.08] px-5 text-xs font-semibold text-emerald-700 transition-colors group-hover:bg-emerald-500/10 dark:border-white/[0.08] dark:text-emerald-300">
                            <span>{{ __('En savoir plus') }}</span>
                            <flux:icon.arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
