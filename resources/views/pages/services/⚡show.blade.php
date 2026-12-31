{{-- resources/views/pages/services/show.blade.php --}}
<?php

use App\Models\Service;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    public Service $service;

    public function mount(Service $service): void
    {
        abort_unless($service->is_active, 404);

        $this->service = $service->loadMissing('tags');
    }

    public function hydrate(): void
    {
        $this->service->loadMissing('tags');
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $title = $this->service->meta_title ?: $this->service->localized('title');
        $view->title($title);

        $imageUrl = $this->service->getFirstMediaUrl('image') ?: asset('images/logo-app.svg');
        $description = $this->service->meta_description
            ?: $this->service->localizedPlainText('excerpt')
            ?: $this->service->localizedPlainText('content');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $this->service->localized('title'),
            'description' => $description,
            'image' => $imageUrl,
            'url' => route('services.show', $this->service->slug),
            'provider' => [
                '@type' => 'Person',
                'name' => 'Gauthier Lobanga',
                'url' => url('/'),
            ],
        ];

        $view->layoutData([
            'seoDescription' => $description,
            'seoImage' => $imageUrl,
            'seoType' => 'article',
            'schema' => $schema,
        ]);
    }

    #[Computed]
    public function relatedServices()
    {
        return Service::active()->with('media')->where('id', '!=', $this->service->id)->ordered()->limit(3)->get();
    }

    #[Computed]
    public function galleryImages()
    {
        return $this->service->getMedia('gallery')->values()->map(
            function ($media, int $index): array {
                $rawName = trim((string) ($media->name ?: pathinfo((string) $media->file_name, PATHINFO_FILENAME)));
                $cleanLabel = filled($rawName)
                    ? str($rawName)->replace(['-', '_'], ' ')->squish()->ucfirst()->toString()
                    : __('Visuel').' '.sprintf('%02d', $index + 1);
                $bytes = (int) ($media->size ?? 0);
                $sizeHuman = $bytes > 0
                    ? ($bytes >= 1048576
                        ? number_format($bytes / 1048576, 1, ',', ' ').' Mo'
                        : max(1, (int) round($bytes / 1024)).' Ko')
                    : '';

                return [
                    'index' => $index,
                    'url' => $media->getUrl(),
                    'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                    'card' => $media->hasGeneratedConversion('card') ? $media->getUrl('card') : $media->getUrl(),
                    'large' => $media->hasGeneratedConversion('large') ? $media->getUrl('large') : $media->getUrl(),
                    'name' => $cleanLabel,
                    'alt' => $this->service->localized('title').' — '.$cleanLabel,
                    'file_name' => (string) $media->file_name,
                    'size_human' => $sizeHuman,
                ];
            },
        );
    }

    #[Computed]
    public function readingTimeMinutes(): ?int
    {
        $plain = trim($this->service->localizedPlainText('content'));

        if ($plain === '') {
            return null;
        }

        $wordCount = str_word_count($plain);

        return max(1, (int) ceil($wordCount / 200));
    }

    #[Computed]
    public function pdfs()
    {
        return $this->service->getMedia('documents')->map(
            fn ($media) => [
                'url' => $media->getUrl(),
                'name' => $media->name ?? ($media->file_name ?? 'Brochure'),
                'size' => $media->size,
                'file_name' => $media->file_name,
            ],
        );
    }

    #[Computed]
    public function hasPdf()
    {
        return $this->service->getMedia('documents')->isNotEmpty();
    }
};
?>

<div class="relative min-h-screen bg-[#f7faf8] text-[#11221b] antialiased dark:bg-[#060f0c] dark:text-[#eaf3ef]">
    {{-- ==================== HERO ==================== --}}
    <section class="relative isolate overflow-hidden border-b border-[#dde7e1] bg-white/75 dark:border-white/[0.06] dark:bg-[#07110e]">
        {{-- Fine architectural grid & soft ambient wash --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(16,55,39,.035)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,55,39,.035)_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_0%,#000_35%,transparent_100%)] dark:bg-[linear-gradient(to_right,rgba(167,243,208,.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(167,243,208,.04)_1px,transparent_1px)]"></div>
            <div class="absolute -left-24 -top-28 h-[24rem] w-[36rem] rounded-full bg-emerald-400/[0.07] blur-3xl dark:bg-emerald-500/[0.09]"></div>
            <div class="absolute -right-24 bottom-0 h-[20rem] w-[28rem] rounded-full bg-teal-300/[0.05] blur-3xl dark:bg-emerald-400/[0.05]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 pb-12 pt-8 sm:px-8 sm:pb-16 sm:pt-10 lg:px-12 lg:pb-20 lg:pt-12">
            {{-- Breadcrumb --}}
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex flex-wrap items-center gap-2 text-[13px] text-[#647a70] sm:mb-10 dark:text-[#8ea59b]">
                <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true" class="text-[#b6c8be] dark:text-white/20">/</span>
                <a href="{{ route('services.index') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Services') }}</a>
                <span aria-hidden="true" class="text-[#b6c8be] dark:text-white/20">/</span>
                <span aria-current="page" class="truncate font-medium text-[#11221b] dark:text-white/90">{{ $service->localized('title') }}</span>
            </nav>

            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">
                {{-- Hero text --}}
                <div class="min-w-0 lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-full border border-emerald-900/[0.09] bg-emerald-50/75 px-3 py-1 text-[11px] font-medium tracking-[0.1em] text-emerald-900 uppercase dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                        <flux:icon.briefcase class="size-3.5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                        {{ __('Expertise & accompagnement') }}
                    </div>

                    <h1 class="site-public-hero-title mt-5 text-balance font-semibold tracking-[-0.03em] text-[#0c1c16] dark:text-white">
                        {{ $service->localized('title') }}
                    </h1>

                    <div class="mt-4 max-w-2xl">
                        @if ($service->localized('excerpt'))
                            <div class="fi-prose text-[15.5px] leading-relaxed text-[#52695f] dark:text-[#9eb5ab]">
                                {!! $service->renderLocalizedRichContent('excerpt') !!}
                            </div>
                        @else
                            <p class="site-public-hero-subtitle leading-relaxed text-[#576e64] dark:text-[#9eb5ab]">
                                {{ __('Une expertise conçue pour répondre à vos besoins avec une approche claire, durable et adaptée à votre contexte.') }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="{{ route('work-with-us') }}" wire:navigate
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-medium text-white shadow-[0_1px_2px_rgba(4,120,87,0.18),0_10px_24px_-12px_rgba(4,120,87,0.45)] transition duration-200 hover:-translate-y-0.5 hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:bg-emerald-400 dark:text-[#06140f] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#07110e]">
                            {{ __('Configurer un projet') }}
                            <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-[#d6e2db] bg-white px-5 py-2.5 text-sm font-medium text-[#183026] transition hover:border-emerald-600/35 hover:bg-[#f4f9f6] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.1] dark:bg-white/[0.03] dark:text-[#dceae4] dark:hover:border-emerald-400/35 dark:hover:bg-white/[0.06]">
                            {{ __('Parlons de votre besoin') }}
                        </a>
                        <a href="#service-details"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-medium text-[#576e64] transition hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#9eb5ab] dark:hover:text-emerald-300">
                            {{ __('Découvrir l’approche') }}
                            <flux:icon.chevron-down class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                </div>

                {{-- Hero visual frame --}}
                <figure class="min-w-0 lg:col-span-5">
                    <div class="group relative aspect-[4/3] w-full overflow-hidden rounded-2xl border border-[#dce6e0] bg-white p-3 shadow-[0_1px_2px_rgba(16,45,33,0.03),0_22px_48px_-34px_rgba(16,45,33,0.22)] dark:border-white/[0.08] dark:bg-[#0b1612] dark:shadow-none">
                        <div class="relative size-full overflow-hidden rounded-xl bg-[#eef6f2] dark:bg-[#07110e]">
                            @if ($service->hasMedia('image'))
                                <img loading="eager" fetchpriority="high" decoding="async"
                                    src="{{ $service->getFirstMediaUrl('image') }}"
                                    alt="{{ $service->localized('title') }}"
                                    class="absolute inset-0 size-full object-contain p-2 transition duration-500 ease-out group-hover:scale-[1.02]">
                            @else
                                <div aria-hidden="true" class="absolute inset-0 grid place-items-center opacity-70 [background-image:linear-gradient(to_right,rgba(16,185,129,0.07)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.07)_1px,transparent_1px)] [background-size:28px_28px]">
                                    <span class="grid size-14 place-items-center rounded-2xl border border-emerald-700/15 bg-white/85 text-emerald-700 dark:border-emerald-300/15 dark:bg-[#0c1815] dark:text-emerald-300">
                                        <flux:icon.briefcase class="size-7" />
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                </figure>
            </div>
        </div>
    </section>

    {{-- ==================== CONTENU & GALERIE ==================== --}}
    <section id="service-details" class="relative scroll-mt-24 py-12 sm:py-16 lg:py-20">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-5 sm:px-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-10 lg:px-12">
            <main class="w-full min-w-0 space-y-8">
                {{-- Contenu principal --}}
                @if (filled($service->localized('content')))
                    <article class="relative isolate overflow-hidden rounded-2xl border border-[#dce6e0] bg-white p-6 shadow-[0_1px_2px_rgba(16,45,33,0.03),0_18px_40px_-34px_rgba(16,45,33,0.18)] sm:p-8 lg:p-10 dark:border-white/[0.08] dark:bg-[#0b1612] dark:shadow-none">
                        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-px bg-linear-to-r from-emerald-500/60 via-teal-400/40 to-transparent dark:from-emerald-400/50 dark:via-teal-400/30"></div>

                        <div class="mb-7 flex flex-wrap items-end justify-between gap-4 border-b border-[#e6eee9] pb-5 dark:border-white/[0.07]">
                            <div>
                                <p class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                                    {{ __('Notre approche') }}
                                </p>
                                <h2 class="mt-1.5 text-xl font-semibold tracking-[-0.02em] text-[#0c1c16] sm:text-2xl dark:text-white">
                                    {{ __('Détails de l’accompagnement') }}
                                </h2>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($this->readingTimeMinutes)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#dce6e0] bg-[#f7faf8] px-3 py-1 text-xs font-medium text-[#52695f] dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-[#9eb5ab]">
                                        <flux:icon.clock class="size-3.5 text-emerald-700/80 dark:text-emerald-400/80" aria-hidden="true" />
                                        {{ $this->readingTimeMinutes }} min
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-900/[0.08] bg-emerald-50/75 px-3 py-1 text-xs font-medium text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                                    <flux:icon.check-circle class="size-3.5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                    {{ __('Une offre adaptée') }}
                                </span>
                            </div>
                        </div>

                        <div class="fi-prose max-w-[74ch] overflow-hidden text-[#3d564c] prose-headings:tracking-[-0.02em] prose-headings:text-[#0f221a] prose-a:font-medium prose-a:text-emerald-700 prose-a:underline-offset-4 dark:text-[#b4c9c0] dark:prose-headings:text-white dark:prose-a:text-emerald-300">
                            {!! $service->renderLocalizedRichContent('content') !!}
                        </div>
                    </article>
                @else
                    <div class="flex items-start gap-3 rounded-2xl border border-[#dce6e0] bg-white p-5 text-sm leading-relaxed text-[#52695f] dark:border-white/[0.08] dark:bg-[#0b1612] dark:text-[#9eb5ab]" role="status">
                        <flux:icon.information-circle class="mt-0.5 size-5 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                        <p>{{ __('Les modalités de cet accompagnement sont définies avec vous selon votre besoin.') }}</p>
                    </div>
                @endif

                {{-- ==================== GALERIE DE SERVICE INTERACTIVE ==================== --}}
                @if ($this->galleryImages->isNotEmpty())
                    @php
                        $galleryItems = $this->galleryImages->values();
                        $galleryCount = $galleryItems->count();
                    @endphp
                    <section id="service-gallery"
                        x-data="serviceGallery(@js($galleryItems))"
                        @keydown.window="handleKeydown($event)"
                        aria-labelledby="service-gallery-heading"
                        class="scroll-mt-24 overflow-hidden rounded-2xl border border-[#dce6e0] bg-white p-5 shadow-[0_1px_2px_rgba(16,45,33,0.03),0_18px_40px_-34px_rgba(16,45,33,0.18)] sm:p-8 dark:border-white/[0.08] dark:bg-[#0b1612] dark:shadow-none">

                        {{-- Gallery header & mode switcher --}}
                        <div class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b border-[#e6eee9] pb-5 dark:border-white/[0.07]">
                            <div>
                                <p class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                                    {{ __('Réalisations & aperçus') }}
                                </p>
                                <div class="mt-1.5 flex items-center gap-3">
                                    <h3 id="service-gallery-heading" class="text-xl font-semibold tracking-[-0.02em] text-[#0c1c16] sm:text-2xl dark:text-white">
                                        {{ __('Galerie du service') }}
                                    </h3>
                                    <span class="inline-flex items-center rounded-full border border-[#dce6e0] bg-[#f7faf8] px-2.5 py-0.5 font-mono text-[11px] font-medium tabular-nums text-[#4e665c] dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-[#9eb5ab]">
                                        {{ sprintf('%02d', $galleryCount) }}
                                    </span>
                                </div>
                            </div>

                            @if ($galleryCount > 1)
                                <div class="inline-flex items-center rounded-xl border border-[#dce6e0] bg-[#f4f8f6] p-1 dark:border-white/[0.08] dark:bg-white/[0.03]" role="group" aria-label="{{ __('Mode d’affichage de la galerie') }}">
                                    <button type="button"
                                        @click="setView('grid')"
                                        :aria-pressed="view === 'grid' ? 'true' : 'false'"
                                        :class="view === 'grid'
                                            ? 'bg-white text-[#0d2219] shadow-[0_1px_2px_rgba(16,45,33,0.08)] dark:bg-[#13261f] dark:text-white'
                                            : 'text-[#60786e] hover:text-[#173025] dark:text-[#8ea59b] dark:hover:text-white'"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                        <flux:icon.squares-2x2 class="size-3.5" aria-hidden="true" />
                                        {{ __('Grille') }}
                                    </button>
                                    <button type="button"
                                        @click="setView('spotlight')"
                                        :aria-pressed="view === 'spotlight' ? 'true' : 'false'"
                                        :class="view === 'spotlight'
                                            ? 'bg-white text-[#0d2219] shadow-[0_1px_2px_rgba(16,45,33,0.08)] dark:bg-[#13261f] dark:text-white'
                                            : 'text-[#60786e] hover:text-[#173025] dark:text-[#8ea59b] dark:hover:text-white'"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                        <flux:icon.photo class="size-3.5" aria-hidden="true" />
                                        {{ __('Focus') }}
                                    </button>
                                </div>
                            @endif
                        </div>

                        {{-- MODE 1 : GRILLE ÉDITORIALE ADAPTATIVE --}}
                        <div x-show="view === 'grid'" x-transition.opacity.duration.200ms class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 md:grid-cols-3 md:gap-4">
                            @foreach ($galleryItems as $index => $image)
                                @php
                                    $isFeaturedTile = $galleryCount >= 3 && $index === 0 && ($galleryCount % 3 === 2 || $galleryCount % 3 === 1);
                                @endphp
                                <button wire:key="service-gallery-grid-{{ $index }}"
                                    type="button"
                                    @click="openLightbox({{ $index }})"
                                    aria-label="{{ __('Agrandir') }} : {{ $image['name'] }} ({{ $index + 1 }}/{{ $galleryCount }})"
                                    @class([
                                        'group relative overflow-hidden rounded-xl border border-[#dce6e0] bg-[#f4f8f6] text-left transition duration-300 hover:border-emerald-600/35 hover:shadow-[0_14px_30px_-20px_rgba(16,45,33,0.28)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:border-white/[0.08] dark:bg-[#07110e] dark:hover:border-emerald-400/35 dark:hover:shadow-none dark:focus-visible:ring-offset-[#0b1612]',
                                        'aspect-[16/10] sm:col-span-2 md:aspect-[16/9]' => $isFeaturedTile,
                                        'aspect-[4/3]' => ! $isFeaturedTile,
                                    ])>
                                    <img loading="lazy" decoding="async"
                                        src="{{ $isFeaturedTile ? $image['large'] : $image['card'] }}"
                                        alt="{{ $image['alt'] }}"
                                        class="size-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.035]">

                                    {{-- Soft hover scrim & metadata --}}
                                    <div class="pointer-events-none absolute inset-0 bg-linear-to-t from-[#06140f]/75 via-[#06140f]/15 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100 group-focus-visible:opacity-100"></div>

                                    {{-- Subtle top index chip --}}
                                    <span class="pointer-events-none absolute left-3 top-3 inline-flex items-center rounded-full border border-white/20 bg-[#06140f]/45 px-2.5 py-0.5 font-mono text-[10px] font-medium tabular-nums text-white/90 backdrop-blur-md">
                                        {{ sprintf('%02d', $index + 1) }}
                                    </span>

                                    {{-- Bottom caption + expand trigger --}}
                                    <div class="pointer-events-none absolute inset-x-3 bottom-3 flex items-end justify-between gap-3 translate-y-1.5 opacity-0 transition-all duration-300 group-hover:translate-y-0 group-hover:opacity-100 group-focus-visible:translate-y-0 group-focus-visible:opacity-100">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium text-white sm:text-[13px]">{{ $image['name'] }}</p>
                                            @if ($image['size_human'] !== '')
                                                <p class="text-[11px] text-white/70">{{ $image['size_human'] }}</p>
                                            @endif
                                        </div>
                                        <span class="grid size-8 shrink-0 place-items-center rounded-lg border border-white/25 bg-white/15 text-white backdrop-blur-md">
                                            <flux:icon.arrows-pointing-out class="size-4" aria-hidden="true" />
                                        </span>
                                    </div>
                                </button>
                            @endforeach
                        </div>

                        {{-- MODE 2 : FOCUS / VISIONNEUSE INTÉGRÉE --}}
                        @if ($galleryCount > 1)
                            <div x-show="view === 'spotlight'" x-cloak x-transition.opacity.duration.200ms class="space-y-4">
                                <div class="relative overflow-hidden rounded-xl border border-[#dce6e0] bg-[#f4f8f6] dark:border-white/[0.08] dark:bg-[#07110e]"
                                    @touchstart.passive="onTouchStart($event)"
                                    @touchmove.passive="onTouchMove($event)"
                                    @touchend="onTouchEnd()">
                                    <div class="relative flex aspect-[16/10] w-full items-center justify-center p-2 sm:p-4">
                                        <img :src="current?.large || current?.url"
                                            :alt="current?.alt || '{{ __('Visuel de la galerie') }}'"
                                            @load="onImageLoad()"
                                            @click="openLightbox(activeIndex)"
                                            class="max-h-full max-w-full cursor-zoom-in rounded-lg object-contain transition duration-300"
                                            :class="imageLoading ? 'opacity-40 scale-[0.99]' : 'opacity-100 scale-100'">

                                        {{-- Prev / Next arrows --}}
                                        <button type="button"
                                            @click.stop="prev()"
                                            aria-label="{{ __('Image précédente') }}"
                                            class="absolute left-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full border border-white/60 bg-white/85 text-[#10231c] shadow-sm backdrop-blur-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/15 dark:bg-[#0b1612]/80 dark:text-white dark:hover:bg-[#13261f]">
                                            <flux:icon.chevron-left class="size-5" aria-hidden="true" />
                                        </button>
                                        <button type="button"
                                            @click.stop="next()"
                                            aria-label="{{ __('Image suivante') }}"
                                            class="absolute right-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full border border-white/60 bg-white/85 text-[#10231c] shadow-sm backdrop-blur-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/15 dark:bg-[#0b1612]/80 dark:text-white dark:hover:bg-[#13261f]">
                                            <flux:icon.chevron-right class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>

                                    {{-- Integrated caption bar --}}
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#e2ebe6] bg-white/90 px-4 py-3 backdrop-blur-sm dark:border-white/[0.07] dark:bg-[#0c1813]/90">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-[#11221b] dark:text-white" x-text="current?.name"></p>
                                            <p class="mt-0.5 text-xs text-[#60786e] dark:text-[#8ea59b]">
                                                <span class="font-mono tabular-nums" x-text="counterLabel"></span>
                                                <template x-if="current?.size_human">
                                                    <span> · <span x-text="current.size_human"></span></span>
                                                </template>
                                            </p>
                                        </div>
                                        <button type="button"
                                            @click="openLightbox(activeIndex)"
                                            class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-[#d6e2db] bg-white px-3 py-1.5 text-xs font-medium text-[#1a3228] transition hover:border-emerald-600/40 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.1] dark:bg-white/[0.04] dark:text-[#d6e6df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                            <flux:icon.arrows-pointing-out class="size-3.5" aria-hidden="true" />
                                            {{ __('Plein écran') }}
                                        </button>
                                    </div>
                                </div>

                                {{-- Thumbnail filmstrip --}}
                                <div class="flex gap-2.5 overflow-x-auto pb-1">
                                    @foreach ($galleryItems as $index => $image)
                                        <button wire:key="service-gallery-spot-thumb-{{ $index }}"
                                            type="button"
                                            data-gallery-thumb="{{ $index }}"
                                            @click="select({{ $index }})"
                                            :aria-current="activeIndex === {{ $index }} ? 'true' : 'false'"
                                            :class="activeIndex === {{ $index }}
                                                ? 'border-emerald-600 ring-2 ring-emerald-500/20 opacity-100 dark:border-emerald-400'
                                                : 'border-[#dce6e0] opacity-65 hover:opacity-100 dark:border-white/[0.08]'"
                                            class="relative h-16 w-24 shrink-0 overflow-hidden rounded-lg border bg-[#f4f8f6] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:bg-[#07110e]">
                                            <img loading="lazy" decoding="async"
                                                src="{{ $image['thumb'] }}"
                                                alt="{{ $image['alt'] }}"
                                                class="size-full object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Hint bar --}}
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-2 text-xs text-[#6a8177] dark:text-[#869d93]">
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.cursor-arrow-rays class="size-3.5 text-emerald-700/80 dark:text-emerald-400/80" aria-hidden="true" />
                                {{ __('Cliquez sur un visuel pour ouvrir la visionneuse interactive (zoom, diaporama, clavier).') }}
                            </span>
                            @if ($galleryCount > 1)
                                <span class="hidden items-center gap-1.5 sm:inline-flex">
                                    <kbd class="rounded border border-[#d6e2db] bg-[#f7faf8] px-1.5 py-0.5 font-mono text-[10px] dark:border-white/10 dark:bg-white/[0.04]">←</kbd>
                                    <kbd class="rounded border border-[#d6e2db] bg-[#f7faf8] px-1.5 py-0.5 font-mono text-[10px] dark:border-white/10 dark:bg-white/[0.04]">→</kbd>
                                    <kbd class="rounded border border-[#d6e2db] bg-[#f7faf8] px-1.5 py-0.5 font-mono text-[10px] dark:border-white/10 dark:bg-white/[0.04]">Espace</kbd>
                                </span>
                            @endif
                        </div>

                        {{-- ==================== LIGHTBOX PLEIN ÉCRAN AVANCÉE ==================== --}}
                        <template x-teleport="body">
                            <div x-show="lightbox"
                                x-cloak
                                role="dialog"
                                aria-modal="true"
                                aria-label="{{ __('Visionneuse de la galerie') }}"
                                x-transition:enter="transition ease-out duration-250"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition ease-in duration-180"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="fixed inset-0 z-[120] flex flex-col bg-[#050d0a]/95 text-white backdrop-blur-xl"
                                @mousemove="onDrag($event)"
                                @mouseup="endDrag()"
                                @mouseleave="endDrag()">

                                {{-- Autoplay top progress hairline --}}
                                <div class="h-0.5 w-full bg-white/[0.06]">
                                    <div class="h-full bg-emerald-400 transition-[width] duration-75 ease-linear"
                                        :style="`width: ${autoplayProgress}%`"></div>
                                </div>

                                {{-- Top toolbar --}}
                                <header class="flex items-center justify-between gap-4 border-b border-white/[0.08] px-4 py-3 sm:px-6">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-white" x-text="current?.name"></p>
                                        <p class="mt-0.5 text-xs text-white/55">
                                            <span class="font-mono tabular-nums text-emerald-300" x-text="counterLabel"></span>
                                            <template x-if="current?.size_human">
                                                <span> · <span x-text="current.size_human"></span></span>
                                            </template>
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                                        {{-- Zoom controls --}}
                                        <div class="hidden items-center gap-0.5 rounded-lg border border-white/10 bg-white/[0.05] p-0.5 sm:flex">
                                            <button type="button" @click="zoomOut()" :disabled="zoom <= 1"
                                                aria-label="{{ __('Réduire le zoom') }}"
                                                class="grid size-8 place-items-center rounded-md text-white/80 transition hover:bg-white/10 hover:text-white disabled:opacity-35">
                                                <flux:icon.minus class="size-4" aria-hidden="true" />
                                            </button>
                                            <button type="button" @click="resetZoom()"
                                                class="min-w-12 rounded-md px-1.5 py-1 font-mono text-[11px] tabular-nums text-white/85 transition hover:bg-white/10"
                                                :title="'{{ __('Réinitialiser le zoom') }}'"
                                                x-text="Math.round(zoom * 100) + '%'"></button>
                                            <button type="button" @click="zoomIn()" :disabled="zoom >= 3"
                                                aria-label="{{ __('Augmenter le zoom') }}"
                                                class="grid size-8 place-items-center rounded-md text-white/80 transition hover:bg-white/10 hover:text-white disabled:opacity-35">
                                                <flux:icon.plus class="size-4" aria-hidden="true" />
                                            </button>
                                        </div>

                                        {{-- Slideshow toggle --}}
                                        @if ($galleryCount > 1)
                                            <button type="button"
                                                @click="toggleAutoplay()"
                                                :aria-pressed="autoplay ? 'true' : 'false'"
                                                :aria-label="autoplay ? '{{ __('Mettre en pause le diaporama') }}' : '{{ __('Lancer le diaporama') }}'"
                                                :class="autoplay ? 'border-emerald-400/40 bg-emerald-400/15 text-emerald-200' : 'border-white/10 bg-white/[0.05] text-white/80 hover:bg-white/10 hover:text-white'"
                                                class="grid size-9 place-items-center rounded-lg border transition">
                                                <flux:icon.play x-show="!autoplay" class="size-4" aria-hidden="true" />
                                                <flux:icon.pause x-show="autoplay" x-cloak class="size-4" aria-hidden="true" />
                                            </button>
                                        @endif

                                        {{-- Download original --}}
                                        <a :href="current?.url"
                                            :download="current?.file_name || ''"
                                            aria-label="{{ __('Télécharger l’image originale') }}"
                                            title="{{ __('Télécharger') }}"
                                            class="grid size-9 place-items-center rounded-lg border border-white/10 bg-white/[0.05] text-white/80 transition hover:bg-white/10 hover:text-white">
                                            <flux:icon.arrow-down-tray class="size-4" aria-hidden="true" />
                                        </a>

                                        {{-- Close button --}}
                                        <button type="button"
                                            @click="closeLightbox()"
                                            aria-label="{{ __('Fermer la galerie') }}"
                                            class="grid size-9 place-items-center rounded-lg border border-white/15 bg-white/10 text-white transition hover:bg-white/20">
                                            <flux:icon.x-mark class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>
                                </header>

                                {{-- Main canvas --}}
                                <div class="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden p-4 sm:p-8"
                                    @click.self="closeLightbox()"
                                    @touchstart.passive="onTouchStart($event)"
                                    @touchmove.passive="onTouchMove($event)"
                                    @touchend="onTouchEnd()">

                                    @if ($galleryCount > 1)
                                        <button type="button"
                                            @click.stop="prev()"
                                            aria-label="{{ __('Image précédente') }}"
                                            class="absolute left-3 top-1/2 z-10 grid size-11 -translate-y-1/2 place-items-center rounded-full border border-white/15 bg-black/45 text-white/90 backdrop-blur-md transition hover:border-white/30 hover:bg-black/70 sm:left-6">
                                            <flux:icon.chevron-left class="size-5" aria-hidden="true" />
                                        </button>
                                        <button type="button"
                                            @click.stop="next()"
                                            aria-label="{{ __('Image suivante') }}"
                                            class="absolute right-3 top-1/2 z-10 grid size-11 -translate-y-1/2 place-items-center rounded-full border border-white/15 bg-black/45 text-white/90 backdrop-blur-md transition hover:border-white/30 hover:bg-black/70 sm:right-6">
                                            <flux:icon.chevron-right class="size-5" aria-hidden="true" />
                                        </button>
                                    @endif

                                    {{-- Image loading indicator --}}
                                    <div x-show="imageLoading" x-cloak class="pointer-events-none absolute inset-0 grid place-items-center">
                                        <svg class="size-7 animate-spin text-emerald-300/80" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2.5"></circle>
                                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                                        </svg>
                                    </div>

                                    <img :src="current?.large || current?.url"
                                        :alt="current?.alt || '{{ __('Image agrandie de la galerie') }}'"
                                        @load="onImageLoad()"
                                        @dblclick="toggleZoom()"
                                        @mousedown.prevent="startDrag($event)"
                                        :style="imageTransformStyle"
                                        :class="[
                                            zoom > 1 ? (isDragging ? 'cursor-grabbing' : 'cursor-grab') : 'cursor-zoom-in',
                                            imageLoading ? 'opacity-30' : 'opacity-100',
                                        ]"
                                        class="max-h-full max-w-full select-none rounded-lg object-contain shadow-2xl shadow-black/60 ring-1 ring-white/10 transition-[opacity,transform] duration-200 ease-out"
                                        draggable="false">
                                </div>

                                {{-- Bottom thumbnail filmstrip --}}
                                @if ($galleryCount > 1)
                                    <footer class="border-t border-white/[0.08] bg-black/30 px-4 py-3 backdrop-blur-md">
                                        <div class="mx-auto flex max-w-5xl items-center justify-center gap-2 overflow-x-auto pb-0.5">
                                            @foreach ($galleryItems as $index => $image)
                                                <button wire:key="service-lightbox-thumb-{{ $index }}"
                                                    type="button"
                                                    data-gallery-thumb="{{ $index }}"
                                                    @click="select({{ $index }})"
                                                    :aria-current="activeIndex === {{ $index }} ? 'true' : 'false'"
                                                    :class="activeIndex === {{ $index }}
                                                        ? 'border-emerald-400 opacity-100 scale-105'
                                                        : 'border-white/15 opacity-45 hover:opacity-85'"
                                                    class="h-12 w-18 shrink-0 overflow-hidden rounded-md border transition duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                                                    <img src="{{ $image['thumb'] }}" alt="{{ $image['alt'] }}" class="size-full object-cover">
                                                </button>
                                            @endforeach
                                        </div>
                                    </footer>
                                @endif
                            </div>
                        </template>
                    </section>
                @endif

                {{-- ==================== DOCUMENTS PDF ==================== --}}
                @if ($this->hasPdf)
                    <section x-cloak x-data="cspState()" x-intersect.once="shown = true"
                        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'"
                        class="rounded-2xl border border-[#dce6e0] bg-white p-6 transition-all duration-500 ease-out sm:p-8 dark:border-white/[0.08] dark:bg-[#0b1612]">
                        <div class="mb-5 flex items-center justify-between gap-3 border-b border-[#e6eee9] pb-4 dark:border-white/[0.07]">
                            <div class="flex items-center gap-2.5">
                                <span class="grid size-8 place-items-center rounded-lg bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true">
                                    <flux:icon.document-text class="size-4" />
                                </span>
                                <h3 class="text-lg font-semibold tracking-[-0.015em] text-[#0c1c16] dark:text-white">{{ __('Documents & ressources') }}</h3>
                            </div>
                            <span class="rounded-full border border-[#dce6e0] bg-[#f7faf8] px-2.5 py-0.5 font-mono text-[11px] font-medium text-[#52695f] dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-[#9eb5ab]">
                                {{ $this->pdfs->count() }} PDF
                            </span>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($this->pdfs as $pdfIndex => $pdf)
                                <div wire:key="service-pdf-{{ $pdfIndex }}">
                                    <x-pdf-viewer :pdfUrl="$pdf['url']" label="{{ $pdf['name'] }}" modalTitle="{{ $pdf['name'] }}"
                                        buttonClass="group flex w-full items-center gap-3 rounded-xl border border-[#e0eae4] bg-[#f8fbf9] p-3.5 text-left transition duration-200 hover:border-emerald-600/30 hover:bg-emerald-50/55 dark:border-white/[0.07] dark:bg-white/[0.02] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.06]">
                                        <template x-slot:icon>
                                            <flux:icon.eye class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                                        </template>
                                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-[#172e25] dark:text-[#e3eee9]">{{ $pdf['name'] }}</span>
                                        <span class="shrink-0 font-mono text-[11px] tabular-nums text-[#6d837a] dark:text-[#869d93]">{{ round($pdf['size'] / 1024) }} Ko</span>
                                    </x-pdf-viewer>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </main>

            {{-- ==================== SIDEBAR ==================== --}}
            <aside class="space-y-5 lg:sticky lg:top-24 lg:self-start" aria-label="{{ __('Informations clés du service') }}">
                <section class="overflow-hidden rounded-2xl border border-[#dce6e0] bg-white dark:border-white/[0.08] dark:bg-[#0b1612]">
                    <div class="flex items-center gap-3 border-b border-[#e6eee9] bg-[#f8fbf9] px-5 py-4 dark:border-white/[0.07] dark:bg-white/[0.02]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl border border-emerald-900/[0.08] bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.chart-bar class="size-4" />
                        </span>
                        <div>
                            <p class="text-[10px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">{{ __('À propos de l’offre') }}</p>
                            <h2 class="mt-0.5 text-sm font-semibold text-[#0c1c16] dark:text-white">{{ __('Informations clés') }}</h2>
                        </div>
                    </div>
                    <dl class="divide-y divide-[#eaf1ed] px-5 text-sm dark:divide-white/[0.06]">
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-[#62796f] dark:text-[#8ea59b]">{{ __('Statut') }}</dt>
                            <dd class="inline-flex items-center gap-2 font-medium text-emerald-700 dark:text-emerald-300">
                                <span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                {{ __('Disponible') }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-[#62796f] dark:text-[#8ea59b]">{{ __('Galerie') }}</dt>
                            <dd class="font-medium tabular-nums text-[#11221b] dark:text-white">{{ $this->galleryImages->count() }} {{ $this->galleryImages->count() > 1 ? __('médias') : __('média') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-[#62796f] dark:text-[#8ea59b]">{{ __('Documents') }}</dt>
                            <dd class="font-medium tabular-nums text-[#11221b] dark:text-white">{{ $this->pdfs->count() }} PDF</dd>
                        </div>
                        @if ($this->readingTimeMinutes)
                            <div class="flex items-center justify-between gap-3 py-3.5">
                                <dt class="text-[#62796f] dark:text-[#8ea59b]">{{ __('Lecture') }}</dt>
                                <dd class="font-medium tabular-nums text-[#11221b] dark:text-white">~{{ $this->readingTimeMinutes }} min</dd>
                            </div>
                        @endif
                        @if ($service->updated_at)
                            <div class="flex items-center justify-between gap-3 py-3.5">
                                <dt class="text-[#62796f] dark:text-[#8ea59b]">{{ __('Mis à jour') }}</dt>
                                <dd class="text-right font-medium text-[#11221b] dark:text-white">{{ $service->updated_at->translatedFormat('d M Y') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @php
                        $detailExpertises = collect($service->expertises ?? [])
                            ->filter(fn ($item): bool => is_array($item) && filled($item['label'] ?? null))
                            ->values();
                    @endphp
                    @if ($detailExpertises->isNotEmpty() || $service->tags->isNotEmpty())
                        <div class="border-t border-[#e6eee9] px-5 py-4 dark:border-white/[0.07]">
                            <h3 class="inline-flex items-center gap-1.5 text-[10px] font-medium tracking-[0.12em] text-[#62796f] uppercase dark:text-[#8ea59b]">
                                <flux:icon.cpu-chip class="size-3.5 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                {{ __('Expertises associées') }}
                            </h3>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @if ($detailExpertises->isNotEmpty())
                                    @foreach ($detailExpertises as $expIndex => $expertise)
                                        @php($expertiseIcon = is_string($expertise['icon'] ?? null) && preg_match('/^[a-z0-9-]+$/', $expertise['icon']) ? $expertise['icon'] : 'sparkles')
                                        <span wire:key="service-expertise-{{ $expIndex }}" class="inline-flex items-center gap-1.5 rounded-full border border-emerald-900/[0.08] bg-emerald-50/75 px-2.5 py-1 text-xs font-medium text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                                            <flux:icon :name="$expertiseIcon" class="size-3 shrink-0" aria-hidden="true" />
                                            {{ $expertise['label'] }}
                                        </span>
                                    @endforeach
                                @else
                                    @foreach ($service->tags as $tag)
                                        <span wire:key="service-tag-{{ $tag->id }}" class="rounded-full border border-emerald-900/[0.08] bg-emerald-50/75 px-2.5 py-1 text-xs font-medium text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                                            {{ filled($tag->name) ? $tag->name : \Illuminate\Support\Str::headline($tag->slug) }}
                                        </span>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    @endif
                </section>

                <section class="rounded-2xl border border-[#dce6e0] bg-white p-6 dark:border-white/[0.08] dark:bg-[#0b1612]">
                    <div class="grid size-10 place-items-center rounded-xl border border-emerald-900/[0.08] bg-emerald-50/80 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true">
                        <flux:icon.chat-bubble-left-right class="size-5" />
                    </div>
                    <h2 class="mt-4 text-base font-semibold tracking-[-0.015em] text-[#0c1c16] dark:text-white">{{ __('Parlons de votre besoin') }}</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">{{ __('Décrivons ensemble le contexte, le périmètre et la prochaine étape.') }}</p>
                    <a href="{{ route('contact') }}" wire:navigate
                        class="mt-5 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#06140f] dark:hover:bg-emerald-300 dark:focus-visible:ring-offset-[#0b1612]">
                        {{ __('Contacter GauDev') }}
                        <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </section>

                <x-content-share :title="$service->localized('title')" :label="__('Partager ce service')" />
            </aside>
        </div>
    </section>

    {{-- ==================== SERVICES SIMILAIRES ==================== --}}
    @if ($this->relatedServices->isNotEmpty())
        <section class="border-t border-[#dde7e1] bg-white/70 py-14 sm:py-16 dark:border-white/[0.06] dark:bg-[#07110e]">
            <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">
                <div class="mb-8 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">{{ __('Autres expertises') }}</p>
                        <h2 class="mt-1.5 text-2xl font-semibold tracking-[-0.025em] text-[#0c1c16] dark:text-white">{{ __('Découvrez aussi') }}</h2>
                    </div>
                    <a href="{{ route('services.index') }}" wire:navigate
                        class="group inline-flex min-h-9 items-center gap-2 rounded-xl border border-[#d6e2db] bg-white px-4 py-1.5 text-sm font-medium text-[#213a30] transition hover:border-emerald-600/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.1] dark:bg-white/[0.03] dark:text-[#c9dcd4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        {{ __('Tous les services') }}
                        <flux:icon.arrow-right class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                    @foreach ($this->relatedServices as $index => $related)
                        <a wire:key="related-service-{{ $related->id }}"
                            href="{{ route('services.show', $related) }}"
                            wire:navigate
                            class="group flex h-full flex-col overflow-hidden rounded-xl border border-[#dce6e0] bg-white transition-colors duration-200 hover:border-emerald-700/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:border-white/[0.08] dark:bg-[#0b1612] dark:hover:border-emerald-400/30 dark:focus-visible:ring-offset-[#07110e]">
                            <div class="relative aspect-video w-full overflow-hidden border-b border-[#e6eee9] bg-[#f4f8f6] dark:border-white/[0.06] dark:bg-[#07110e]">
                                @if ($related->hasMedia('image'))
                                    <img loading="lazy" decoding="async"
                                        src="{{ $related->getFirstMediaUrl('image', 'card') }}"
                                        alt="{{ $related->localized('title') }}"
                                        class="h-full w-full object-contain p-3 transition-transform duration-300 group-hover:scale-[1.03]">
                                @else
                                    <x-media-placeholder-3d variant="service" :uid="'rel-s-'.$related->getKey()" />
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col gap-2.5 p-5">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">
                                        <span aria-hidden="true" class="size-1.5 rounded-full bg-emerald-500"></span>
                                        {{ __('Expertise') }}
                                    </span>
                                    <span class="font-mono text-[11px] tabular-nums text-[#8ea59b] dark:text-[#667d73]">{{ sprintf('%02d', $index + 1) }}</span>
                                </div>
                                <h3 class="line-clamp-2 text-base font-semibold leading-snug tracking-[-0.015em] text-[#0f211a] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                                    {{ $related->localized('title') }}
                                </h3>
                                <p class="line-clamp-2 text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">
                                    {{ $related->localizedPlainText('excerpt') ?: $related->localizedPlainText('content') }}
                                </p>
                            </div>
                            <div class="flex items-center justify-between border-t border-[#e8f0ec] px-5 py-3 text-sm font-medium text-emerald-800 transition-colors group-hover:bg-emerald-50/50 dark:border-white/[0.06] dark:text-emerald-300 dark:group-hover:bg-emerald-400/[0.05]">
                                <span>{{ __('Découvrir') }}</span>
                                <flux:icon.arrow-right class="size-4 transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true" />
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ==================== AVIS CLIENTS ==================== --}}
    <section class="border-t border-[#dde7e1] bg-[#f7faf8] py-14 dark:border-white/[0.06] dark:bg-[#060f0c] lg:py-20" aria-labelledby="service-reviews-title">
        <div class="mx-auto max-w-5xl px-5 sm:px-8">
            <div class="mb-7 max-w-2xl">
                <p class="text-[11px] font-medium tracking-[0.12em] text-emerald-800 uppercase dark:text-emerald-300">{{ __('Avis clients') }}</p>
                <h2 id="service-reviews-title" class="mt-1.5 text-2xl font-semibold tracking-[-0.025em] text-[#0c1c16] dark:text-white">{{ __('Votre expérience compte') }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-[#5c7369] dark:text-[#98afa5]">{{ __('Évaluez ce service et partagez les résultats de votre accompagnement.') }}</p>
            </div>
            <livewire:comments.comments commentableType="App\Models\Service" :commentableId="$service->id" />
        </div>
    </section>
</div>
