@props(['stats' => [], 'about' => null])

<section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-[#f4faf8] dark:border-white/[0.08] dark:bg-[#050d0b]">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute inset-0 opacity-[0.04] [background-image:linear-gradient(rgba(16,185,129,.45)_1px,transparent_1px),linear-gradient(90deg,rgba(16,185,129,.45)_1px,transparent_1px)] [background-size:40px_40px] dark:opacity-[0.08]"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16 lg:px-8 lg:py-20">
        <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
            <div class="max-w-3xl lg:col-span-7">
                <p class="mb-4 inline-flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">
                    <flux:icon.book-open class="size-4" />
                    {{ filled($about?->blog_hero_badge) ? $about->blog_hero_badge : __('Blog & Actualités') }}
                </p>

                <h1 class="max-w-3xl text-pretty text-3xl font-bold leading-[1.1] tracking-tight text-[#10231c] sm:text-4xl lg:text-[3.25rem] dark:text-white">
                    @if (filled($about?->blog_banner_title))
                        {{ $about->blog_banner_title }}
                    @else
                        {{ __('Ressources utiles') }}
                    @endif
                </h1>

                <p class="mt-4 max-w-2xl text-base leading-7 text-[#566b62] sm:text-lg sm:leading-8 dark:text-[#a4b9b1]">
                    {{ $about?->blog_banner_subtitle ?: __('Des billets et des guides pour appuyer vos projets de développement et d’agriculture durable.') }}
                </p>

                @if (count($stats) > 0)
                    <div class="mt-7 grid max-w-xl grid-cols-3 gap-3 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]">
                        @foreach ($stats as $label => $value)
                            <div class="rounded-xs border border-emerald-950/[0.08] bg-white px-3.5 py-2.5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                <p class="text-xl font-bold tabular-nums tracking-tight text-[#10231c] dark:text-white">{{ number_format((int) $value, 0, ',', ' ') }}</p>
                                <p class="mt-0.5 text-xs font-medium text-[#64776f] dark:text-[#91a89f]">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-7 flex flex-wrap gap-2.5">
                    <a href="#scroll-to-reference" class="inline-flex min-h-10 items-center gap-2 rounded-xs bg-emerald-700 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                        {{ __('Explorer les articles') }}
                        <flux:icon.arrow-down class="size-3.5" aria-hidden="true" />
                    </a>
                    <a href="#blog-newsletter-section" class="inline-flex min-h-10 items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-white px-4 text-xs font-semibold text-[#10231c] transition-colors hover:border-emerald-600/40 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-zinc-100 dark:hover:text-emerald-300">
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
