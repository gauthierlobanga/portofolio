@php
    $items = $this->testimonialItems;
@endphp

<section id="home-testimonials" data-home-section="testimonials"
    class="testimonial-ambient relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-gradient-to-b from-slate-50 via-[#f4faf7] to-white text-slate-900 dark:border-white/[0.08] dark:from-[#06110d] dark:via-[#071510] dark:to-[#050d0a] dark:text-slate-100">
    <style>
        @keyframes testimonial-progress-fill {
            from { transform: scaleX(0); }
            to { transform: scaleX(1); }
        }
        .testimonial-progress-bar {
            transform-origin: left center;
            animation: testimonial-progress-fill 8s linear forwards;
        }
        @media (prefers-reduced-motion: reduce) {
            .testimonial-progress-bar {
                animation: none;
                transform: scaleX(0);
            }
        }
    </style>

    <div aria-hidden="true"
        class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(680px_circle_at_15%_20%,rgb(16_185_129/.1),transparent_65%),radial-gradient(620px_circle_at_88%_80%,rgb(20_184_166/.08),transparent_65%)] dark:bg-[radial-gradient(680px_circle_at_15%_20%,rgb(16_185_129/.14),transparent_65%),radial-gradient(620px_circle_at_88%_80%,rgb(20_184_166/.1),transparent_65%)]">
    </div>

    <div x-data="testimonialsCarousel(@js($items), @js([
        'pause' => __('Pause'),
        'resume' => __('Reprendre'),
        'selected' => __('Témoignage sélectionné'),
    ]))"
        @mouseenter="hovered = true; clearAutoplay()"
        @mouseleave="hovered = false; scheduleAutoplay()"
        @focusin="hasFocus = true; clearAutoplay()"
        @focusout="handleFocusOut($event)"
        @keydown.left.prevent="prev(true)"
        @keydown.right.prevent="next(true)"
        class="relative z-10 mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">

        <header class="max-w-2xl">
            <p class="inline-flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-800 dark:text-emerald-300">
                <span aria-hidden="true" class="h-px w-7 bg-emerald-600 dark:bg-emerald-400"></span>
                {{ $this->about->testimonial_title ?? __('Témoignages') }}
            </p>
            <h2 class="mt-3 text-balance text-3xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-4xl lg:text-[2.65rem] lg:leading-[1.12]">
                {{ $this->about->testimonial_subtitle ?? __('Ce que disent') }}
                <span class="bg-gradient-to-r from-emerald-700 to-teal-600 bg-clip-text text-transparent dark:from-emerald-300 dark:to-teal-300">
                    {{ __('nos clients et partenaires') }}
                </span>
            </h2>
        </header>

        @if ($items === [])
            <div class="mt-10 flex flex-col items-center gap-4 rounded-3xl border border-dashed border-emerald-950/20 bg-white/80 px-6 py-12 text-center dark:border-white/15 dark:bg-white/[0.03] sm:px-8">
                <div class="flex size-14 items-center justify-center rounded-full bg-emerald-700/10 text-emerald-800 dark:bg-emerald-300/10 dark:text-emerald-200">
                    <flux:icon.chat-bubble-left-right class="size-7" aria-hidden="true" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-lg font-semibold text-[#0f1a17] dark:text-white">
                        {{ __('Aucun témoignage pour le moment') }}
                    </h3>
                    <p class="max-w-md text-sm leading-relaxed text-[#465b52] dark:text-[#b6c8c0]">
                        {{ __('Les avis et retours de nos clients seront affichés ici. Revenez bientôt pour découvrir leurs expériences.') }}
                    </p>
                </div>

                @if (Auth::check() && Auth::user()->hasRole('super_admin'))
                    <flux:button :href="route('filament.admin.resources.testimonials.create')" variant="primary" color="emerald" icon="plus" size="sm">
                        {{ __('Ajouter un témoignage') }}
                    </flux:button>
                @endif
            </div>
        @else
            @php($current = $items[0])

            <p class="sr-only" role="status" aria-live="polite" aria-atomic="true" x-text="statusMessage"></p>

            <div class="mt-10 @if (count($items) > 1) grid grid-cols-1 gap-6 lg:grid-cols-12 @endif">
                {{-- Spotlight Quote Card --}}
                <figure @class([
                    'group relative flex min-w-0 flex-col justify-between gap-8 overflow-hidden rounded-2xl border border-emerald-950/[0.08] bg-white p-6 text-[#0f1a17] sm:min-h-[420px] sm:p-9 lg:p-11 dark:border-white/[0.09] dark:bg-[#0b1c16] dark:text-white',
                    'lg:col-span-7' => count($items) > 1,
                    'lg:col-span-12' => count($items) === 1,
                ])
                    data-testimonial-entry
                    aria-labelledby="home-testimonial-name">

                    {{-- Subtle ambient glow --}}
                    <div aria-hidden="true"
                        class="pointer-events-none absolute -top-24 -right-24 size-64 rounded-full bg-emerald-400/10 blur-3xl dark:bg-emerald-400/15">
                    </div>

                    {{-- Decorative typographic quote mark --}}
                    <span aria-hidden="true"
                        class="pointer-events-none absolute top-4 right-7 select-none font-serif text-[7.5rem] leading-none text-emerald-700/[0.07] dark:text-emerald-300/[0.09] sm:text-[9rem]">
                        &ldquo;
                    </span>

                    <div class="relative z-10 flex min-w-0 flex-col gap-7">
                        {{-- Top metadata row: category badge + star rating --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 pr-10" data-testimonial-animated>
                            <span data-testimonial-type x-cloak x-show="Boolean(current.type)"
                                x-text="current.type ?? ''"
                                class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-emerald-700/20 bg-emerald-50 px-3.5 py-1 text-xs font-semibold tracking-wide text-emerald-900 dark:border-emerald-300/25 dark:bg-emerald-400/10 dark:text-emerald-200">
                                {{ $current['type'] ?? '' }}
                            </span>

                            <div x-cloak x-show="current.rating !== null"
                                class="inline-flex items-center gap-2 rounded-full border border-amber-600/20 bg-amber-50/90 px-3 py-1 dark:border-amber-300/25 dark:bg-amber-300/10">
                                <span class="flex items-center gap-0.5 text-amber-500 dark:text-amber-300" aria-hidden="true">
                                    @for ($star = 0; $star < 5; $star++)
                                        <svg class="size-3.5 fill-current" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                    @endfor
                                </span>
                                <span x-text="current.rating !== null ? `${Number.isInteger(current.rating) ? current.rating : current.rating.toLocaleString('fr-FR', { maximumFractionDigits: 1 })}/5` : ''"
                                    class="text-xs font-bold tabular-nums text-amber-950 dark:text-amber-200">
                                    @if ($current['rating'] !== null)
                                        {{ floor($current['rating']) === $current['rating'] ? (int) $current['rating'] : number_format($current['rating'], 1, ',', ' ') }}/5
                                    @endif
                                </span>
                            </div>
                        </div>

                        <blockquote id="home-testimonial-quote" aria-live="off" data-testimonial-animated
                            class="min-w-0 border-l-0 pl-0 text-pretty text-xl font-medium leading-relaxed tracking-[-0.015em] text-[#0f1a17] not-italic sm:text-2xl lg:text-[1.75rem] lg:leading-[1.45] dark:text-white/95">
                            <div x-ref="quote" data-testimonial-quote x-html="current.quote" class="break-words">
                                {!! $current['quote'] !!}
                            </div>
                        </blockquote>
                    </div>

                    <figcaption class="relative z-10 flex min-w-0 flex-col gap-4 border-t border-emerald-950/10 pt-6 dark:border-white/10"
                        data-testimonial-animated>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-3.5">
                                <span
                                    class="relative grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-emerald-50 text-sm font-semibold text-emerald-900 dark:border-white/10 dark:bg-emerald-400/10 dark:text-emerald-200">
                                    <span aria-hidden="true" x-text="current.initials">{{ $current['initials'] }}</span>
                                    <img x-cloak x-show="current.photoUrl" :src="current.photoUrl" :alt="current.name"
                                        x-on:error="current.photoUrl = null; $el.remove()"
                                        @if (filled($current['photoUrl'])) src="{{ $current['photoUrl'] }}" @endif
                                        alt="{{ $current['name'] }}"
                                        width="48" height="48" loading="lazy" decoding="async"
                                        class="absolute inset-0 size-full object-cover">
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <b id="home-testimonial-name" data-testimonial-name x-text="current.name"
                                            class="block break-words text-base font-bold text-[#0b1f1a] dark:text-white">
                                            {{ $current['name'] }}
                                        </b>
                                        <span title="{{ __('Avis vérifié') }}"
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-600/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-800 dark:bg-emerald-300/15 dark:text-emerald-200">
                                            <flux:icon.check-badge class="size-3" aria-hidden="true" />
                                            {{ __('Vérifié') }}
                                        </span>
                                    </div>
                                    <span data-testimonial-role x-text="roleAndCompany()"
                                        class="mt-0.5 block break-words text-sm text-[#4a6258] dark:text-[#b4dac9]">
                                        {{ collect([$current['role'], $current['company']])->filter()->implode(' · ') }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span x-cloak x-show="current.impactMetric"
                                    x-text="current.impactMetric"
                                    class="inline-flex min-h-8 items-center rounded-lg border border-emerald-700/20 bg-emerald-700/10 px-2.5 text-xs font-semibold text-emerald-950 dark:border-emerald-200/20 dark:bg-emerald-200/10 dark:text-emerald-100">
                                    {{ $current['impactMetric'] }}
                                </span>
                                <a data-testimonial-video x-cloak x-show="Boolean(current.videoUrl)"
                                    :href="current.videoUrl"
                                    href="{{ $current['videoUrl'] ?? '#' }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-emerald-700/25 bg-emerald-700/[0.08] px-3.5 text-xs font-semibold text-emerald-900 transition-colors hover:bg-emerald-700/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800 dark:border-emerald-300/25 dark:bg-emerald-300/10 dark:text-emerald-200 dark:hover:bg-emerald-300/20 dark:focus-visible:outline-emerald-200">
                                    <flux:icon.play-circle class="size-4" aria-hidden="true" />
                                    {{ __('Voir le témoignage vidéo') }}
                                </a>
                            </div>
                        </div>
                    </figcaption>

                    {{-- Real-time autoplay progress bar at bottom edge --}}
                    @if (count($items) > 1)
                        <div aria-hidden="true" class="absolute inset-x-0 bottom-0 h-1 bg-emerald-950/[0.06] dark:bg-white/[0.06]">
                            <div :key="progressKey"
                                class="h-full bg-gradient-to-r from-emerald-500 to-teal-300"
                                :class="isAutoplayRunning ? 'testimonial-progress-bar' : 'scale-x-0'">
                            </div>
                        </div>
                    @endif
                </figure>

                {{-- Selector Panel --}}
                @if (count($items) > 1)
                    <aside class="flex min-w-0 flex-col gap-3 lg:col-span-5">
                        <nav aria-label="{{ __('Choisir un témoignage') }}">
                            <ul class="flex flex-col gap-2">
                                @foreach ($items as $index => $item)
                                    <li data-testimonial-entry data-testimonial-item>
                                        <button type="button"
                                            @click="select({{ $index }}, true)"
                                            :aria-pressed="index === {{ $index }}"
                                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                            aria-controls="home-testimonial-quote"
                                            @class([
                                                'relative flex min-h-16 w-full min-w-0 items-center gap-3.5 overflow-hidden rounded-xl border px-3.5 py-2.5 text-left text-sm transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800 dark:focus-visible:outline-emerald-200 sm:px-4',
                                                'border-emerald-950/10 bg-white dark:border-white/12 dark:bg-[#0e221b]' => $index === 0,
                                                'border-transparent bg-transparent hover:border-emerald-950/[0.07] hover:bg-white/60 dark:hover:border-white/[0.08] dark:hover:bg-white/[0.03]' => $index !== 0,
                                            ])
                                            :class="index === {{ $index }}
                                                ? 'border-emerald-950/10 bg-white dark:border-white/12 dark:bg-[#0e221b]'
                                                : 'border-transparent bg-transparent hover:border-emerald-950/[0.07] hover:bg-white/60 dark:hover:border-white/[0.08] dark:hover:bg-white/[0.03]'">
                                            <span
                                                class="relative grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl font-bold transition-colors"
                                                :class="index === {{ $index }}
                                                    ? 'bg-emerald-600/15 text-emerald-900 dark:bg-emerald-300/20 dark:text-emerald-100'
                                                    : 'bg-emerald-700/[0.08] text-emerald-900/80 dark:bg-white/[0.07] dark:text-emerald-100/80'">
                                                <span aria-hidden="true">{{ $item['initials'] }}</span>
                                                @if (filled($item['photoUrl']))
                                                    <img src="{{ $item['photoUrl'] }}" alt="" width="44" height="44"
                                                        loading="lazy" decoding="async" x-on:error="$el.remove()"
                                                        class="absolute inset-0 size-full rounded-xl object-cover">
                                                @endif
                                            </span>

                                            <span class="min-w-0 flex-1">
                                                <b class="block truncate text-sm font-semibold text-[#0b1f1a] dark:text-white">
                                                    {{ $item['name'] }}
                                                </b>
                                                <span class="mt-0.5 block truncate text-xs text-[#4a6258] dark:text-[#a8c5b8]">
                                                    {{ $item['type'] ?: ($item['role'] ?: __('Témoignage client')) }}
                                                </span>
                                            </span>

                                            @if ($item['rating'] !== null)
                                                <span class="shrink-0 text-[11px] font-semibold tabular-nums text-amber-600 dark:text-amber-300" aria-hidden="true">
                                                    ★ {{ floor($item['rating']) === $item['rating'] ? (int) $item['rating'] : number_format($item['rating'], 1, ',', ' ') }}
                                                </span>
                                            @endif
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    </aside>
                @endif
            </div>
        @endif
    </div>
</section>
