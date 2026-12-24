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
        $view->title($this->service->localized('title'));

        $imageUrl = $this->service->getFirstMediaUrl('image') ?: asset('images/logo-app.svg');
        $description = $this->service->localizedPlainText('excerpt') ?: $this->service->localizedPlainText('content');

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
        return $this->service->getMedia('gallery')->map(
            fn ($media) => [
                'url' => $media->getUrl(),
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
            ],
        );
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

<div class="relative min-h-screen bg-[#f4faf8] text-[#10231c] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    {{-- Decorative Backgrounds --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -top-40 left-0 h-120 w-120 rounded-full bg-emerald-500/10 blur-[120px] transform-gpu"></div>
        <div class="absolute top-80 right-0 h-100 w-100 rounded-full bg-teal-500/10 blur-[120px] transform-gpu"></div>
    </div>

    {{-- Hero éditorial du service --}}
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.05] bg-[#f8fbf9] dark:border-white/[0.055] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-55 [background-image:linear-gradient(to_right,rgba(16,185,129,0.045)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.045)_1px,transparent_1px)] [background-size:40px_40px] dark:opacity-35"></div>
        <div class="relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-8 px-4 py-10 sm:px-6 sm:py-14 lg:grid-cols-12 lg:gap-10 lg:px-8 lg:py-16">
            <div class="min-w-0 lg:col-span-7">
                <p class="mb-4 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">
                    <flux:icon.briefcase class="size-3.5" aria-hidden="true" />
                    Expertise &amp; accompagnement
                </p>
                <h1 class="site-public-hero-title text-balance font-semibold tracking-tight text-[#10231c] dark:text-white">
                    {{ $service->localized('title') }}
                </h1>
                <div class="mt-4 max-w-2xl">
                    @if ($service->localized('excerpt'))
                        <div class="fi-prose">
                            {!! $service->renderLocalizedRichContent('excerpt') !!}
                        </div>
                    @else
                        <p class="site-public-hero-subtitle text-[#4f6d63] dark:text-[#a4b9b1]">{{ __('Une expertise conçue pour répondre à vos besoins avec une approche claire, durable et adaptée à votre contexte.') }}</p>
                    @endif
                </div>
                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('work-with-us') }}" wire:navigate
                        class="group inline-flex min-h-10 items-center gap-2 rounded-sm bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 focus-visible:ring-offset-[#f8fbf9] dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#08120e]">
                        {{ __('Configurer un projet') }}
                        <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                    <a href="{{ route('contact') }}" wire:navigate
                        class="inline-flex min-h-10 items-center gap-2 rounded-sm border border-emerald-950/[0.08] bg-white px-4 py-2.5 text-sm font-semibold text-[#173d31] transition-colors hover:border-emerald-600/25 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/25 dark:hover:text-emerald-300">
                        {{ __('Parlons de votre besoin') }}
                    </a>
                    <a href="#service-details" class="inline-flex min-h-10 items-center gap-1.5 rounded-sm px-3 py-2.5 text-sm font-semibold text-[#4f6d63] transition-colors hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#a4b9b1] dark:hover:text-emerald-300">
                        {{ __('Découvrir l’approche') }}
                        <flux:icon.chevron-down class="size-4" aria-hidden="true" />
                    </a>
                </div>
            </div>

            <figure class="min-w-0 lg:col-span-5">
                <div class="relative aspect-[4/3] w-full overflow-hidden rounded-sm border border-emerald-950/[0.06] bg-[#eaf5ef] dark:border-white/[0.06] dark:bg-[#0c1815]">
                    @if ($service->hasMedia('image'))
                        <img loading="eager" fetchpriority="high" decoding="async" src="{{ $service->getFirstMediaUrl('image') }}"
                            alt="{{ $service->localized('title') }}" class="absolute inset-0 size-full object-contain">
                    @else
                        <div aria-hidden="true" class="absolute inset-0 grid place-items-center opacity-60 [background-image:linear-gradient(to_right,rgba(16,185,129,0.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.08)_1px,transparent_1px)] [background-size:28px_28px]">
                            <span class="grid size-14 place-items-center border border-emerald-700/15 bg-white/70 text-emerald-800 dark:border-emerald-300/15 dark:bg-[#0c1815] dark:text-emerald-300">
                                <flux:icon.briefcase class="size-7" />
                            </span>
                        </div>
                    @endif
                </div>
            </figure>
        </div>
    </section>

    {{-- Contenu & Galerie --}}
    <section id="service-details" class="relative scroll-mt-24 py-16 lg:py-24">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-6 lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-12 lg:px-8">
            <main class="w-full min-w-0 space-y-6">
            @if (filled($service->localized('content')))
                <article class="relative isolate overflow-hidden rounded-md border border-emerald-950/[0.08] bg-linear-to-br from-white via-white to-emerald-50/60 p-5 shadow-lg shadow-emerald-950/[0.045] sm:p-8 lg:p-10 dark:border-white/[0.08] dark:from-[#0c1815] dark:via-[#0c1815] dark:to-emerald-950/25">
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-0.5 bg-linear-to-r from-emerald-600 via-teal-400 to-emerald-100 dark:from-emerald-300 dark:via-teal-400 dark:to-emerald-950"></div>
                    <div aria-hidden="true" class="pointer-events-none absolute -right-20 -top-20 size-52 rounded-full border border-emerald-600/[0.06] bg-emerald-400/[0.025] dark:border-emerald-300/[0.07] dark:bg-emerald-300/[0.025]"></div>
                    <div class="relative mb-6 flex flex-wrap items-end justify-between gap-3 border-b border-emerald-950/[0.07] pb-4 dark:border-white/[0.07]">
                        <div>
                            <p class="inline-flex items-center gap-2 font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300"><span aria-hidden="true" class="h-px w-5 bg-emerald-600 dark:bg-emerald-300"></span>{{ __('Notre approche') }}</p>
                            <h2 class="mt-1.5 text-xl font-semibold tracking-tight text-[#10231c] dark:text-white">{{ __('Détails de l’accompagnement') }}</h2>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-sm border border-emerald-600/15 bg-emerald-50/80 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                            <flux:icon.check-circle class="size-3.5" aria-hidden="true" />
                            {{ __('Une offre adaptée') }}
                        </span>
                    </div>
                    <div class="relative fi-prose max-w-[76ch] overflow-hidden text-[#3d5c50] prose-headings:tracking-tight prose-a:font-medium prose-a:underline-offset-4 dark:text-[#b8cdc4]">
                        {!! $service->renderLocalizedRichContent('content') !!}
                    </div>
                </article>
            @else
                <div class="flex items-start gap-3 rounded-2xl border border-emerald-600/15 bg-white p-5 text-sm leading-6 text-[#4f6d63] shadow-sm shadow-emerald-950/[0.025] dark:border-emerald-400/15 dark:bg-[#0c1815] dark:text-[#a4b9b1]" role="status">
                    <flux:icon.information-circle class="mt-0.5 size-5 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                    <p>{{ __('Les modalités de cet accompagnement sont définies avec vous selon votre besoin.') }}</p>
                </div>
            @endif

            @if ($this->galleryImages->isNotEmpty())
                <div class="mt-8 rounded-2xl border border-emerald-950/[0.08] bg-white p-5 shadow-sm shadow-emerald-950/[0.025] sm:p-7 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="mb-5 flex items-end justify-between gap-3 border-b border-emerald-950/[0.07] pb-4 dark:border-white/[0.07]">
                        <div>
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Réalisations') }}</p>
                            <h3 class="mt-1 text-xl font-semibold tracking-tight text-[#10231c] dark:text-white">{{ __('Galerie') }}</h3>
                        </div>
                        <span class="rounded-full border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-1 font-mono text-xs text-[#536c62] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#a4b9b1]">{{ $this->galleryImages->count() }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4" x-data="cspState()">
                        @foreach ($this->galleryImages as $index => $image)
                            <button type="button" @click="lightbox = true; activeImage = @js($image['url'])" aria-label="{{ __('Agrandir l’image de la galerie') }} {{ $index + 1 }}"
                                class="group relative aspect-[4/3] w-full cursor-zoom-in overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-[#f8fbf9] text-left shadow-sm transition duration-300 hover:border-emerald-600/30 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/30">
                                <img loading="lazy" decoding="async" src="{{ $image['thumb'] }}" alt="{{ __('Galerie') }} {{ $index + 1 }}"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                                <div
                                    class="absolute inset-0 bg-linear-to-t from-zinc-900/60 via-zinc-900/0 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                                </div>
                                <div
                                    class="absolute bottom-4 left-4 opacity-0 transition-all duration-300 translate-y-2 group-hover:opacity-100 group-hover:translate-y-0">
                                    <span class="flex h-8 w-8 items-center justify-center bg-white/20 text-white">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" />
                                        </svg>
                                    </span>
                                </div>
                            </button>
                        @endforeach

                        {{-- Lightbox --}}
                        <template x-teleport="body">
                            <div x-show="lightbox" x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0 backdrop-blur-none"
                                x-transition:enter-end="opacity-100 backdrop-blur-xl"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100 backdrop-blur-xl"
                                x-transition:leave-end="opacity-0 backdrop-blur-none"
                                class="fixed inset-0 z-100 flex items-center justify-center bg-zinc-950/90 p-4 sm:p-6"
                                @keydown.escape.window="lightbox = false" x-cloak>
                                <div class="absolute inset-0" @click="lightbox = false"></div>
                                <button type="button" @click="lightbox = false" aria-label="{{ __('Fermer la galerie') }}"
                                    class="absolute right-6 top-6 z-10 flex h-12 w-12 items-center justify-center bg-white/10 text-white backdrop-blur-md transition hover:bg-white/20 hover:scale-110">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                                <div class="relative z-0 mx-auto max-h-full max-w-7xl" x-show="lightbox"
                                    x-transition:enter="transition ease-out duration-400 delay-100"
                                    x-transition:enter-start="opacity-0 scale-95 translate-y-8"
                                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-200"
                                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 scale-95 translate-y-4">
                                    <img :src="activeImage" alt="{{ __('Image agrandie de la galerie') }}"
                                        class="max-h-[85vh] w-auto shadow-2xl shadow-black/50 object-contain ring-1 ring-white/10"
                                        @click.stop="">
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            @endif

            {{-- Documents PDF --}}
            @if ($this->hasPdf)
                <div x-cloak x-data="cspState()" x-intersect.once="shown = true"
                    :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-8'"
                    class="mt-8 rounded-2xl border border-emerald-950/[0.08] bg-white p-5 shadow-sm shadow-emerald-950/[0.025] transition-all duration-500 delay-300 ease-out sm:p-7 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="mb-5 flex items-center justify-between gap-3 border-b border-emerald-950/[0.07] pb-3.5 dark:border-white/[0.07]">
                        <h3 class="text-lg font-semibold text-[#10231c] dark:text-white">
                            <span class="inline-flex items-center gap-2.5">
                                <svg class="h-5 w-5 text-emerald-600 dark:text-emerald-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                {{ __('Documents') }}
                            </span>
                        </h3>
                        <span class="text-sm text-[#64776f] dark:text-[#91a89f]">
                            {{ $this->pdfs->count() }} PDF
                        </span>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->pdfs as $pdf)
                            <x-pdf-viewer :pdfUrl="$pdf['url']" label="{{ $pdf['name'] }}" modalTitle="{{ $pdf['name'] }}"
                                buttonClass="group flex items-center gap-3 rounded-xl border border-emerald-950/[0.08] bg-[#f8fbf9] p-3 transition duration-200 hover:border-emerald-600/30 hover:bg-emerald-50/60 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.06]">
                                <template x-slot:icon>
                                    <svg class="h-5 w-5 text-emerald-600 dark:text-emerald-400" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </template>
                                <span
                                    class="flex-1 text-sm font-medium text-zinc-800 dark:text-zinc-200 truncate">{{ $pdf['name'] }}</span>
                                <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ round($pdf['size'] / 1024) }}
                                    KB</span>
                            </x-pdf-viewer>
                        @endforeach
                    </div>
                </div>
            @endif
            </main>

            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start" aria-label="{{ __('Informations clés du service') }}">
                <section class="overflow-hidden rounded-md border border-emerald-950/[0.08] bg-white shadow-md shadow-emerald-950/[0.035] dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex items-center gap-3 border-b border-emerald-950/[0.07] bg-linear-to-r from-emerald-50/90 via-[#f8fbf9] to-white px-5 py-4 dark:border-white/[0.07] dark:from-emerald-950/25 dark:via-[#0c1815] dark:to-[#0c1815]">
                        <span class="grid size-9 shrink-0 place-items-center border border-emerald-600/15 bg-white/80 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-300">
                            <flux:icon.chart-bar class="size-4" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('À propos de l’offre') }}</p>
                            <h2 class="mt-0.5 text-base font-semibold text-[#10231c] dark:text-white">{{ __('Informations clés') }}</h2>
                        </div>
                    </div>
                    <dl class="divide-y divide-emerald-950/[0.06] px-5 text-sm dark:divide-white/[0.06]">
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Statut') }}</dt>
                            <dd class="inline-flex items-center gap-2 font-semibold text-emerald-700 dark:text-emerald-300"><flux:icon.check-circle class="size-4" aria-hidden="true" />{{ __('Disponible') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Galerie') }}</dt>
                            <dd class="font-semibold text-[#10231c] dark:text-white">{{ $this->galleryImages->count() }} {{ __('médias') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Documents') }}</dt>
                            <dd class="font-semibold text-[#10231c] dark:text-white">{{ $this->pdfs->count() }} PDF</dd>
                        </div>
                        @if ($service->updated_at)
                            <div class="flex items-center justify-between gap-3 py-3.5">
                                <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Mis à jour') }}</dt>
                                <dd class="text-right font-semibold text-[#10231c] dark:text-white">{{ $service->updated_at->translatedFormat('d M Y') }}</dd>
                            </div>
                        @endif
                    </dl>
                    @php
                        $detailExpertises = collect($service->expertises ?? [])
                            ->filter(fn ($item): bool => is_array($item) && filled($item['label'] ?? null))
                            ->values();
                    @endphp
                    @if ($detailExpertises->isNotEmpty() || $service->tags->isNotEmpty())
                        <div class="border-t border-emerald-950/[0.07] px-5 py-4 dark:border-white/[0.07]">
                            <h3 class="inline-flex items-center gap-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#64776f] dark:text-[#91a89f]">
                                <flux:icon.cpu-chip class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Expertises associées') }}
                            </h3>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @if ($detailExpertises->isNotEmpty())
                                    @foreach ($detailExpertises as $expertise)
                                        @php($expertiseIcon = is_string($expertise['icon'] ?? null) && preg_match('/^[a-z0-9-]+$/', $expertise['icon']) ? $expertise['icon'] : 'sparkles')
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-600/15 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                                            <flux:icon :name="$expertiseIcon" class="size-3.5 shrink-0" />
                                            {{ $expertise['label'] }}
                                        </span>
                                    @endforeach
                                @else
                                    @foreach ($service->tags as $tag)
                                        <span class="rounded-full border border-emerald-600/15 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">{{ filled($tag->name) ? $tag->name : \Illuminate\Support\Str::headline($tag->slug) }}</span>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    @endif
                </section>

                <section class="relative isolate overflow-hidden rounded-md border border-emerald-600/15 bg-linear-to-br from-white via-white to-emerald-50/70 p-5 shadow-md shadow-emerald-950/[0.035] dark:border-emerald-400/15 dark:from-[#0c1815] dark:via-[#0c1815] dark:to-emerald-950/25">
                    <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 size-32 rounded-full border border-emerald-600/[0.08] dark:border-emerald-300/[0.08]"></div>
                    <div class="relative flex size-10 items-center justify-center border border-emerald-600/15 bg-emerald-50 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/[0.08] dark:text-emerald-200">
                        <flux:icon.chat-bubble-left-right class="size-5" aria-hidden="true" />
                    </div>
                    <h2 class="relative mt-3 text-base font-semibold text-[#10231c] dark:text-white">{{ __('Parlons de votre besoin') }}</h2>
                    <p class="relative mt-1 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Décrivons ensemble le contexte, le périmètre et la prochaine étape.') }}</p>
                    <a href="{{ route('contact') }}" wire:navigate class="relative mt-4 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-sm bg-linear-to-r from-emerald-700 to-teal-700 px-4 text-sm font-semibold text-white transition-colors hover:from-emerald-800 hover:to-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:from-emerald-400 dark:to-teal-400 dark:text-[#06130e] dark:hover:from-emerald-300 dark:hover:to-teal-300">
                        {{ __('Contacter GauDev') }}
                        <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </section>

                <x-content-share :title="$service->localized('title')" :label="__('Partager ce service')" />
            </aside>
        </div>
    </section>

    {{-- Services similaires --}}
    @if ($this->relatedServices->isNotEmpty())
        <div class="border-t border-emerald-950/[0.08] bg-[#f8fbf9] py-14 dark:border-white/[0.08] dark:bg-[#08120e]">
            <div class="mx-auto max-w-7xl px-6 lg:px-8">
                <div x-cloak x-data="cspState()" x-intersect.once="shown = true"
                    :class="shown ? 'opacity-100' : 'opacity-0'"
                    class="mb-8 flex flex-col items-start justify-between gap-4 transition-opacity duration-200 ease-out motion-reduce:transition-none sm:flex-row sm:items-center">
                    <div>
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Autres expertises') }}</p>
                        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[#10231c] dark:text-white">{{ __('Découvrez aussi') }}</h2>
                    </div>
                    <a href="{{ route('services.index') }}" wire:navigate
                        class="group inline-flex min-h-9 items-center gap-2 rounded-sm border border-emerald-950/[0.08] bg-transparent px-3.5 text-sm font-medium text-[#345448] transition-colors hover:border-emerald-700/20 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:text-[#b8cdc4] dark:hover:border-emerald-300/20 dark:hover:text-emerald-300">
                        {{ __('Tous les services') }}
                        <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    @foreach ($this->relatedServices as $index => $related)
                        <div x-cloak x-data="cspState()" x-intersect.once="shown = true"
                            :class="shown ? 'opacity-100' : 'opacity-0'"
                            class="transition-opacity duration-200 ease-out motion-reduce:transition-none"
                            style="transition-delay: {{ $index * 80 }}ms">
                            <a href="{{ route('services.show', $related) }}" wire:navigate
                                class="group flex h-full flex-col overflow-hidden rounded-md border border-emerald-950/[0.07] bg-white transition duration-200 hover:border-emerald-700/25 hover:bg-[#fcfefd] hover:shadow-sm hover:shadow-emerald-950/[0.04] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/35 focus-visible:ring-offset-2 dark:border-white/[0.07] dark:bg-[#0c1815] dark:hover:border-emerald-300/25 dark:hover:bg-[#0d1a16] dark:hover:shadow-emerald-950/20 dark:focus-visible:ring-offset-[#08120e]">
                                @if ($related->hasMedia('image'))
                                    <div class="relative overflow-hidden border-b border-emerald-950/[0.06] bg-[#f8fbf9] dark:border-white/[0.06] dark:bg-[#08120e]">
                                        <img loading="lazy" decoding="async"
                                            src="{{ $related->getFirstMediaUrl('image', 'card') }}"
                                            alt="{{ $related->localized('title') }}"
                                            class="aspect-video w-full object-contain">
                                    </div>
                                @endif
                                <div class="flex flex-1 flex-col gap-2 p-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="inline-flex items-center gap-1.5 font-mono text-[9px] font-semibold uppercase tracking-[0.13em] text-emerald-700 dark:text-emerald-300">
                                            <span aria-hidden="true" class="size-1.5 bg-emerald-500"></span>
                                            {{ __('Expertise') }}
                                        </span>
                                        <span class="font-mono text-[10px] tabular-nums text-[#91a89f] dark:text-[#71877e]">{{ sprintf('%02d', $index + 1) }}</span>
                                    </div>
                                    <h3 class="line-clamp-2 font-semibold leading-snug text-[#10231c] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                                        {{ $related->localized('title') }}
                                    </h3>
                                    <p class="line-clamp-2 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">
                                        {{ $related->localizedPlainText('excerpt') ?: $related->localizedPlainText('content') }}
                                    </p>
                                </div>
                                <div class="flex min-h-10 items-center border-t border-emerald-950/[0.06] bg-emerald-500/[0.025] px-4 text-sm font-semibold text-emerald-800 transition-colors group-hover:bg-emerald-500/[0.055] dark:border-white/[0.06] dark:bg-emerald-300/[0.025] dark:text-emerald-300 dark:group-hover:bg-emerald-300/[0.05]">
                                    <div class="inline-flex w-full items-center justify-between gap-3">
                                        <span>{{ __('Découvrir') }}</span>
                                        <span class="text-[#71877e] transition-colors group-hover:text-emerald-700 dark:text-[#91a89f] dark:group-hover:text-emerald-300">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3"
                                                viewBox="0 0 28 22" fill="none">
                                                <path class="fill-current"
                                                    d="M1 10H5.96046e-08V12H1V10ZM27 12C27.5523 12 28 11.5523 28 11C28 10.4477 27.5523 10 27 10V12ZM18 1V5.96046e-08H16V1H18ZM26.4207 11.7774C26.9055 12.0419 27.5129 11.8632 27.7774 11.3783C28.0419 10.8935 27.8632 10.286 27.3783 10.0216L26.4207 11.7774ZM15.9999 20.8995V21.8995H17.9999V20.8995H15.9999ZM1 12H26.8994V10H1V12ZM26.8994 12H27V10H26.8994V12ZM16 1C16 2.47241 16.7953 3.87873 17.7716 5.0769C18.7678 6.29956 20.0716 7.44977 21.3383 8.42854C22.6109 9.41186 23.8784 10.2469 24.825 10.835C25.2993 11.1295 25.6952 11.3635 25.9738 11.5245C26.1131 11.605 26.2233 11.6674 26.2993 11.71C26.3374 11.7314 26.3669 11.7478 26.3873 11.7591C26.3975 11.7647 26.4055 11.7691 26.411 11.7721C26.4138 11.7737 26.416 11.7749 26.4176 11.7758C26.4184 11.7762 26.4191 11.7765 26.4196 11.7768C26.4199 11.777 26.4201 11.7771 26.4202 11.7772C26.4205 11.7773 26.4207 11.7774 26.8995 10.8995C27.3783 10.0216 27.3784 10.0217 27.3785 10.0217C27.3785 10.0217 27.3785 10.0217 27.3785 10.0217C27.3784 10.0216 27.3781 10.0215 27.3777 10.0213C27.3769 10.0208 27.3756 10.0201 27.3736 10.019C27.3697 10.0168 27.3634 10.0134 27.3549 10.0087C27.3378 9.99926 27.3118 9.98479 27.2773 9.96547C27.2084 9.92682 27.1058 9.86878 26.9745 9.79288C26.7117 9.64102 26.3342 9.41799 25.8804 9.13606C24.9708 8.57104 23.7635 7.77501 22.5612 6.84596C21.353 5.91235 20.182 4.86894 19.322 3.81356C18.4422 2.73371 18 1.77759 18 1H16ZM26.8994 11C26.5248 10.0728 26.5245 10.0729 26.5242 10.0731C26.524 10.0731 26.5237 10.0733 26.5234 10.0734C26.5228 10.0736 26.522 10.0739 26.5211 10.0743C26.5193 10.0751 26.5169 10.076 26.5138 10.0773C26.5078 10.0797 26.4994 10.0832 26.4888 10.0876C26.4674 10.0964 26.4369 10.1091 26.3979 10.1257C26.3199 10.1587 26.2077 10.2071 26.0662 10.2703C25.7834 10.3967 25.3826 10.5825 24.903 10.824C23.9463 11.3055 22.6639 12.0142 21.3751 12.919C20.0914 13.8201 18.7665 14.94 17.7546 16.2535C16.7415 17.5685 15.9999 19.1342 15.9999 20.8995H17.9999C17.9999 19.715 18.4958 18.5685 19.3389 17.4742C20.1831 16.3784 21.333 15.3922 22.5242 14.5559C23.7103 13.7232 24.9028 13.0632 25.8022 12.6104C26.2507 12.3846 26.6233 12.2119 26.8818 12.0965C27.011 12.0388 27.1115 11.9955 27.1785 11.967C27.212 11.9528 27.2371 11.9424 27.2533 11.9357C27.2613 11.9324 27.2671 11.93 27.2706 11.9286C27.2724 11.9279 27.2735 11.9274 27.2741 11.9271C27.2744 11.927 27.2745 11.927 27.2745 11.927C27.2745 11.927 27.2744 11.927 27.2744 11.927C27.2742 11.9271 27.274 11.9272 26.8994 11Z" />
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <section class="border-t border-emerald-950/[0.08] bg-[#f8fbf9] py-14 dark:border-white/[0.08] dark:bg-[#08120e] lg:py-20" aria-labelledby="service-reviews-title">
        <div class="mx-auto max-w-5xl px-5 sm:px-8">
            <div class="mb-7 max-w-2xl">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Avis clients') }}</p>
                <h2 id="service-reviews-title" class="mt-2 text-2xl font-semibold tracking-tight text-[#10231c] dark:text-white">{{ __('Votre expérience compte') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Évaluez ce service et partagez les résultats de votre accompagnement.') }}</p>
            </div>
            <livewire:comments.comments commentableType="App\Models\Service" :commentableId="$service->id" />
        </div>
    </section>
</div>
