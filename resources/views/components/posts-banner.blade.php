@props(['stats' => [], 'about' => null])

<section class="relative isolate overflow-hidden border-b border-emerald-950/10 bg-slate-50 dark:border-zinc-800 dark:bg-zinc-950">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -right-48 -top-64 size-[42rem] rounded-full border-[5rem] border-emerald-500/[0.06] sm:-right-36 sm:-top-72"></div>
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.09),transparent_46%)] dark:bg-[radial-gradient(ellipse_at_15%_30%,rgba(16,185,129,.12),transparent_46%)]"></div>
        <div class="absolute inset-0 opacity-[0.035] [background-image:linear-gradient(rgba(15,23,42,.45)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.45)_1px,transparent_1px)] [background-size:48px_48px] [mask-image:linear-gradient(to_right,black,transparent_80%)] dark:opacity-[0.08]"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-8 lg:py-24">
        <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-8">
            <div class="max-w-3xl lg:col-span-7">
                <p class="mb-5 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">
                    <flux:icon.book-open class="size-4" />
                    {{ filled($about?->blog_hero_badge) ? $about->blog_hero_badge : 'Blog & Actualités' }}
                </p>

                <h1 class="max-w-3xl text-pretty text-3xl font-semibold leading-[1.12] tracking-tight text-zinc-950 sm:text-4xl lg:text-[3.25rem] dark:text-white">
                    @if (filled($about?->blog_banner_title))
                        {{ $about->blog_banner_title }}
                    @else
                        Ressources utiles
                    @endif
                </h1>

                <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 sm:text-lg sm:leading-8 dark:text-zinc-300">
                    {{ $about?->blog_banner_subtitle ?: 'Des billets et des guides pour appuyer vos projets de développement et d’agriculture durable.' }}
                </p>

                @if (count($stats) > 0)
                    <div class="mt-7 flex flex-wrap gap-x-8 gap-y-4 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
                        @foreach ($stats as $label => $value)
                            <div class="border-l-2 border-emerald-400 pl-3.5">
                                <p class="text-xl font-semibold tabular-nums tracking-tight text-zinc-950 dark:text-white">{{ number_format((int) $value, 0, ',', ' ') }}</p>
                                <p class="mt-0.5 text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-7 flex flex-wrap gap-2.5">
                    <a href="#scroll-to-reference" class="inline-flex min-h-10 items-center gap-2 rounded-xs bg-emerald-700 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                        {{ __('Explorer les articles') }}
                        <flux:icon.arrow-down class="size-3.5" aria-hidden="true" />
                    </a>
                    <a href="#blog-newsletter-section" class="inline-flex min-h-10 items-center gap-2 rounded-xs border border-emerald-950/10 bg-white/80 px-4 text-xs font-semibold text-zinc-800 transition-colors hover:border-emerald-600/40 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-zinc-100 dark:hover:text-emerald-300">
                        <flux:icon.envelope class="size-3.5 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                        {{ __('Recevoir les nouveautés') }}
                    </a>
                </div>
            </div>

            <x-editorial-hero-art class="lg:col-span-5">
                <flux:icon.document-text class="size-9" />
            </x-editorial-hero-art>
        </div>
    </div>
</section>
