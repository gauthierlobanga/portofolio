<section id="stats-cta" aria-labelledby="stats-cta-heading"
    class="relative isolate overflow-hidden border-y border-emerald-950/10 bg-[#f3f9f6] py-20 dark:border-white/8 dark:bg-[#06100d] sm:py-24 lg:py-28">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div
            class="absolute inset-0 opacity-40 [background-image:linear-gradient(rgba(15,23,42,.035)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.035)_1px,transparent_1px)] [background-size:64px_64px] dark:opacity-25 dark:[background-image:linear-gradient(rgba(148,163,184,.055)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.055)_1px,transparent_1px)]">
        </div>
        <div class="absolute -right-40 -top-48 size-[34rem] rounded-full bg-emerald-400/10 blur-3xl dark:bg-emerald-400/8"></div>
        <div class="absolute -left-48 bottom-0 size-[30rem] rounded-full bg-teal-400/8 blur-3xl dark:bg-teal-400/6"></div>
        <div class="absolute -right-52 top-10 size-[38rem] rounded-full border border-emerald-900/8 dark:border-emerald-200/8"></div>
        <div class="absolute -right-20 top-36 size-[22rem] rounded-full border border-emerald-800/10 dark:border-emerald-200/10"></div>
    </div>

    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <header
            class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-end lg:gap-12">
            <div class="max-w-4xl">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-emerald-800/10 bg-white/75 px-3.5 py-2 text-[0.7rem] font-bold uppercase tracking-[0.18em] text-emerald-800 shadow-sm shadow-emerald-950/[0.03] backdrop-blur dark:border-emerald-300/15 dark:bg-white/[0.04] dark:text-emerald-300">
                    <flux:icon.chart-bar class="size-4" aria-hidden="true" />
                    {{ __('Quelques chiffres') }}
                </span>

                <h2 id="stats-cta-heading"
                    class="mt-6 max-w-4xl text-balance text-3xl font-semibold leading-tight tracking-[-0.04em] text-slate-950 sm:text-4xl md:text-5xl lg:text-[3.5rem] dark:text-white">
                    {{ $this->about->impactHeading() ?: __('Une plateforme pour apprendre en construisant') }}
                </h2>

                <p class="mt-5 max-w-3xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">
                    {{ $this->about->impactSubtitle() ?: __('Des formations structurées, des projets concrets et un accompagnement pédagogique réunis dans un même espace.') }}
                </p>
            </div>

            <div class="hidden border-l border-emerald-950/10 pl-6 text-sm leading-6 text-slate-600 lg:block dark:border-white/10 dark:text-slate-400">
                <span class="mb-2 flex items-center gap-2 font-semibold text-slate-900 dark:text-slate-100">
                    <span class="size-2 rounded-full bg-emerald-500 shadow-[0_0_0_4px_rgba(16,185,129,.12)]"></span>
                    {{ __('L’apprentissage GauDev') }}
                </span>
                {{ __('Apprendre, pratiquer et faire évoluer ses compétences à son rythme.') }}
            </div>
        </header>

        @php
            $stats = collect($this->about->getImpactStats())
                ->map(function ($stat) {
                    return array_merge(
                        [
                            'value' => $stat['value'] ?? '',
                            'label' => $stat['label'] ?? '',
                            'icon' => $stat['icon'] ?? 'M12 14l9-5-9-5-9 5 9 5z',
                            'description' => $stat['description'] ?? '',
                            'image_url' => null,
                        ],
                        $stat,
                    );
                })
                ->values();
        @endphp

        <div class="mt-10 grid gap-4 sm:grid-cols-2 sm:gap-5 xl:mt-14 xl:grid-cols-4">
            @foreach ($stats as $index => $stat)
                @php
                    $isFeatured = $index === 0;
                    $statImage = $this->about->imageUrl($stat['image_url'] ?? null);
                @endphp

                <article x-cloak x-data="animatedStat(@js((string) $stat['value']))" x-intersect.once="shown = true"
                    class="group relative isolate flex min-h-64 flex-col overflow-hidden rounded-sm border border-emerald-950/10 bg-white/85 p-5 text-slate-950 shadow-sm shadow-emerald-950/[0.04] transition duration-300 ease-out hover:-translate-y-1 hover:border-emerald-700/25 hover:shadow-xl hover:shadow-emerald-950/[0.08] motion-reduce:transition-none motion-reduce:hover:transform-none dark:border-white/10 dark:bg-[#0b1713] dark:text-white dark:hover:border-emerald-300/20 dark:hover:shadow-black/20 sm:p-6 {{ $isFeatured ? 'border-emerald-700/30 shadow-emerald-950/10 hover:shadow-emerald-950/15' : '' }}"
                    style="transition-delay: {{ min($index, 3) * 70 }}ms">
                    @if ($isFeatured)
                        <div aria-hidden="true"
                            class="pointer-events-none absolute inset-0 z-0 bg-linear-to-br from-emerald-100 via-emerald-50 to-white dark:from-emerald-900 dark:via-[#0a382b] dark:to-[#061e18]">
                        </div>
                    @endif
                    <div aria-hidden="true"
                        class="pointer-events-none absolute -right-16 -top-20 z-0 size-48 rounded-full border {{ $isFeatured ? 'border-emerald-900/10 dark:border-emerald-200/10' : 'border-emerald-800/6 dark:border-emerald-200/8' }}">
                    </div>
                    <div aria-hidden="true"
                        class="pointer-events-none absolute -right-8 -top-12 z-0 size-28 rounded-full border {{ $isFeatured ? 'border-emerald-900/10 dark:border-emerald-200/10' : 'border-emerald-800/8 dark:border-emerald-200/8' }}">
                    </div>

                    <div class="relative z-10 flex items-start justify-between gap-4">
                        <span
                            class="grid size-12 shrink-0 place-items-center rounded-sm ring-1 {{ $isFeatured ? 'bg-white/75 text-emerald-800 ring-emerald-900/10 dark:bg-white/10 dark:text-emerald-200 dark:ring-emerald-200/10' : 'bg-emerald-700/[0.07] text-emerald-800 ring-emerald-800/10 dark:bg-emerald-300/10 dark:text-emerald-300 dark:ring-emerald-200/10' }}">
                            @if ($statImage)
                                <img src="{{ $statImage }}" alt="" class="size-full object-contain" loading="lazy">
                            @else
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $stat['icon'] }}" />
                                </svg>
                            @endif
                        </span>
                        <span class="font-mono text-[0.68rem] font-semibold tracking-[0.16em] {{ $isFeatured ? 'text-emerald-800/60 dark:text-emerald-50/60' : 'text-slate-400 dark:text-slate-500' }}">
                            {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>

                    <div class="relative z-10 mt-8">
                        <p class="text-4xl font-semibold leading-none tracking-[-0.05em] sm:text-5xl {{ $isFeatured ? 'text-emerald-950 dark:text-white' : 'text-slate-950 dark:text-white' }}"
                            x-text="shown ? formatValue(count) : targetRaw"></p>
                        <h3 class="mt-3 text-sm font-semibold leading-6 {{ $isFeatured ? 'text-emerald-950 dark:text-emerald-50' : 'text-slate-800 dark:text-slate-100' }}">
                            {{ $stat['label'] }}
                        </h3>
                    </div>

                    @if (filled($stat['description']))
                        <p class="relative z-10 mt-2 text-sm leading-6 {{ $isFeatured ? 'text-emerald-900/80 dark:text-emerald-50/75' : 'text-slate-600 dark:text-slate-400' }}">
                            {{ $stat['description'] }}
                        </p>
                    @endif
                </article>
            @endforeach
        </div>

        @php
            $ctaUrl = trim((string) $this->about->impactHighlightCtaUrl());
            $safeExternalCtaUrl = \App\Support\ExternalUrl::forHttp($ctaUrl);
            $isExternalCta = $safeExternalCtaUrl !== null;
            $ctaHref = route('contact');

            if ($isExternalCta) {
                $ctaHref = $safeExternalCtaUrl;
            } elseif (str_starts_with($ctaUrl, '/') && ! str_starts_with($ctaUrl, '//')) {
                $ctaHref = url($ctaUrl);
            } elseif ($ctaUrl !== '' && \Illuminate\Support\Facades\Route::has($ctaUrl)) {
                $ctaHref = route($ctaUrl);
            }
        @endphp

        <div class="mt-12 sm:mt-16">
            <div class="relative isolate grid overflow-hidden rounded-sm border border-emerald-950/10 bg-white text-slate-950 shadow-xl shadow-emerald-950/[0.06] dark:border-emerald-300/10 dark:bg-[#071b15] dark:text-white dark:shadow-black/20 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,.65fr)]">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                    <div class="absolute -right-20 -top-44 size-[28rem] rounded-full border border-emerald-200/10"></div>
                    <div class="absolute -right-2 -top-24 size-[18rem] rounded-full border border-emerald-200/10"></div>
                    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_15%_0%,rgba(16,185,129,.08),transparent_45%)] dark:bg-[radial-gradient(ellipse_at_15%_0%,rgba(16,185,129,.18),transparent_45%)]"></div>
                </div>

                <div class="relative p-6 sm:p-9 lg:p-11">
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-800/10 bg-emerald-50 px-3 py-1.5 text-xs font-semibold tracking-wide text-emerald-800 dark:border-emerald-200/15 dark:bg-emerald-200/[0.08] dark:text-emerald-100">
                        <flux:icon.sparkles class="size-4" aria-hidden="true" />
                        {{ __('Et maintenant ?') }}
                    </span>
                    <h3 class="mt-5 max-w-2xl text-balance text-2xl font-semibold leading-tight tracking-tight sm:text-3xl">
                        {{ $this->about->impactHighlightHeading() ?: __('Une idée à apprendre, construire ou faire grandir ?') }}
                    </h3>

                    <div class="mt-4 max-w-2xl text-sm leading-7 text-slate-600 sm:text-base sm:leading-8 dark:text-emerald-50/75">
                        @php
                            $highlightText = $this->about->impactHighlightText();
                        @endphp
                        @if ($highlightText)
                            @if (is_array($highlightText) && isset($highlightText['type']))
                                {!! str((new \Tiptap\Editor())->setContent($highlightText)->getHTML())->sanitizeHtml() !!}
                            @elseif (is_string($highlightText))
                                {!! str($highlightText)->sanitizeHtml() !!}
                            @endif
                        @else
                            <p>{{ __('Parlons de vos objectifs : développement d’application, montée en compétences ou accompagnement pédagogique.') }}</p>
                        @endif
                    </div>
                </div>

                <div class="relative flex flex-col justify-center gap-5 border-t border-emerald-950/10 bg-emerald-50/70 p-6 sm:p-9 dark:border-emerald-100/10 dark:bg-white/[0.035] lg:border-l lg:border-t-0 lg:p-10">
                    <div class="flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 ring-1 ring-emerald-800/10 dark:bg-emerald-300/10 dark:text-emerald-200 dark:ring-emerald-200/15">
                            <flux:icon.chat-bubble-left-right class="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Un premier échange, simplement') }}</p>
                            <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-emerald-50/65">
                                {{ $this->about->impactSubtitle() ?: __('Décrivez votre besoin et nous définirons ensemble la prochaine étape.') }}
                            </p>
                        </div>
                    </div>

                    <a href="{{ $ctaHref }}"
                        @if ($isExternalCta) target="_blank" rel="noopener noreferrer" @else wire:navigate @endif
                        class="group inline-flex min-h-12 w-full items-center justify-between gap-4 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-950/10 transition duration-200 hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-emerald-600 motion-reduce:transition-none dark:bg-emerald-400 dark:text-emerald-950 dark:hover:bg-emerald-300 dark:focus-visible:outline-emerald-200 sm:w-fit sm:min-w-64">
                        <span>{{ $this->about->impactHighlightCtaLabel() ?: __('Parlons de votre projet') }}</span>
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-emerald-950/10 transition-transform duration-200 group-hover:translate-x-0.5 motion-reduce:transition-none">
                            <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
