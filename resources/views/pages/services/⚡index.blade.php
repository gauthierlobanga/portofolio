<?php

use App\Models\Service;
use App\Settings\AboutSettings;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }

    #[Computed]
    public function services()
    {
        return Service::query()
            ->with(['media', 'tags'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function rendering(View $view): void
    {
        $view->title('Services');
        $view->layoutData([
            'seoDescription' => $this->about->service_subtitle ?: 'Des services de développement web, d’applications et de formation, conçus pour vos besoins.',
        ]);
    }
};
?>

@php
    $serviceHeroTitle = $this->about->service_title ?: 'Des services web, de l’idée à la mise en ligne.';
    $serviceHeroDescription = $this->about->service_subtitle ?: 'Back-end, interfaces, applications monopages et formation : une approche full-stack pour livrer des produits fiables, rapides et faciles à maintenir.';
    $serviceHeroAccent = 'de l’idée à la mise en ligne.';
    $serviceHeroAccentOffset = mb_stripos($serviceHeroTitle, $serviceHeroAccent);
    $servicesCollection = $this->services;
    $totalServicesCount = $servicesCollection->count();
    $totalExpertisesCount = $servicesCollection->sum(function (Service $service): int {
        $items = is_array($service->expertises)
            ? collect($service->expertises)->filter(fn (mixed $item): bool => is_array($item) && filled($item['label'] ?? null))->count()
            : 0;

        return $items > 0 ? $items : $service->tags->count();
    });
    $resolveExpertiseIcon = static fn (?string $icon): string => match ($icon) {
        'cpu-chip' => 'cpu-chip',
        'shield-check' => 'shield-check',
        'server-stack' => 'server-stack',
        'circle-stack' => 'circle-stack',
        'sparkles' => 'sparkles',
        'device-phone-mobile' => 'device-phone-mobile',
        'rocket-launch' => 'rocket-launch',
        'wrench-screwdriver' => 'wrench-screwdriver',
        'globe-alt' => 'globe-alt',
        'chart-bar' => 'chart-bar',
        'lock-closed' => 'lock-closed',
        'bolt' => 'bolt',
        default => 'code-bracket',
    };
@endphp

<div class="min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_85%)]"></div>
            <div class="absolute -right-32 top-1/2 size-[32rem] -translate-y-1/2 rounded-full border border-emerald-600/[0.08] dark:border-emerald-300/[0.08]"></div>
            <div class="absolute -right-10 top-1/2 size-[20rem] -translate-y-1/2 rounded-full border border-emerald-600/[0.12] dark:border-emerald-400/[0.12]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 sm:pb-16 sm:pt-10 lg:px-8">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
                <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Services') }}</span>
            </nav>

            <div class="grid items-end gap-8 lg:grid-cols-12">
                <div class="min-w-0 lg:col-span-8">
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.wrench-screwdriver class="size-3.5" aria-hidden="true" />
                        {{ __('Services & Ingénierie') }}
                    </span>

                    <h1 class="mt-4 text-balance text-3xl font-bold leading-[1.08] tracking-tight text-[#0b1f1a] sm:text-5xl lg:text-6xl dark:text-white">
                        @if ($serviceHeroAccentOffset === false)
                            {{ $serviceHeroTitle }}
                        @else
                            {{ mb_substr($serviceHeroTitle, 0, $serviceHeroAccentOffset) }}<span class="text-emerald-700 dark:text-emerald-400">{{ mb_substr($serviceHeroTitle, $serviceHeroAccentOffset) }}</span>
                        @endif
                    </h1>

                    <p class="mt-4 max-w-2xl text-sm leading-7 text-[#4f6d63] sm:text-base dark:text-[#9cb2a9]">{{ $serviceHeroDescription }}</p>

                    <div class="mt-7 flex flex-col gap-2.5 sm:flex-row">
                        <a href="{{ route('work-with-us') }}" wire:navigate class="inline-flex h-10 items-center justify-center gap-2 rounded-xs bg-emerald-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                            <span>{{ __('Estimer mon projet') }}</span>
                            <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                        </a>
                        <a href="{{ route('projects.index') }}" wire:navigate class="inline-flex h-10 items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.12] bg-[#f8fbf9] px-4 text-sm font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                            <flux:icon.rectangle-stack class="size-4" aria-hidden="true" />
                            <span>{{ __('Voir les projets') }}</span>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-4 lg:col-span-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Prestations') }}</p>
                        <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ str_pad((string) $totalServicesCount, 2, '0', STR_PAD_LEFT) }}</p>
                    </div>
                    <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Expertises') }}</p>
                        <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ str_pad((string) $totalExpertisesCount, 2, '0', STR_PAD_LEFT) }}</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.06] bg-white px-3 py-2.5 text-xs dark:border-white/[0.06] dark:bg-[#08120e]">
                        <span class="inline-flex items-center gap-1.5 font-medium text-[#3d5c50] dark:text-[#b8cdc4]">
                            <span class="size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            {{ __('Code propriétaire & suivi clair') }}
                        </span>
                        <a href="{{ route('contact') }}" wire:navigate class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">{{ __('Devis') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8" aria-label="{{ __('Services proposés') }}">
        @if ($servicesCollection->isNotEmpty())
            <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Offre sur mesure') }}</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-[#0b1f1a] sm:text-[1.75rem] dark:text-white">{{ __('Nos domaines d’intervention') }}</h2>
                </div>
                <span class="inline-flex w-fit items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1.5 font-mono text-xs font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <flux:icon.squares-2x2 class="size-3.5" aria-hidden="true" />
                    {{ trans_choice(':count service actif|:count services actifs', $totalServicesCount, ['count' => $totalServicesCount]) }}
                </span>
            </div>

            @php
                $featuredService = $servicesCollection->first();
                $remainingServices = $servicesCollection->slice(1)->values();
            @endphp

            {{-- Carte phare (01) --}}
            @if ($featuredService)
                @php
                    $featuredVisualUrl = $featuredService->getFirstMediaUrl('image') ?: $featuredService->getFirstMediaUrl('service_icon');
                    $featuredExpertises = collect(is_array($featuredService->expertises) ? $featuredService->expertises : [])
                        ->filter(fn (mixed $item): bool => is_array($item) && filled($item['label'] ?? null))
                        ->values();
                @endphp
                <article wire:key="service-{{ $featuredService->getKey() }}"
                    class="group relative overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-white transition-colors duration-200 hover:border-emerald-600/40 dark:border-white/[0.09] dark:bg-[#0c1815] dark:hover:border-emerald-400/40">
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-emerald-500/70 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>

                    <div class="grid lg:grid-cols-12">
                        <div class="flex min-w-0 flex-col justify-between p-6 sm:p-8 lg:col-span-7 lg:p-9">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-3.5">
                                        <div class="flex size-14 shrink-0 items-center justify-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] p-2.5 text-emerald-700 transition-colors group-hover:border-emerald-600/35 group-hover:bg-emerald-500/[0.1] dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                                            @if ($featuredVisualUrl !== '')
                                                <img loading="eager" decoding="async" src="{{ $featuredVisualUrl }}" alt="{{ $featuredService->localized('title') }}" class="size-full object-contain" />
                                            @else
                                                <flux:icon.code-bracket class="size-7" aria-hidden="true" />
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300">
                                                <flux:icon.sparkles class="size-3" aria-hidden="true" />
                                                {{ __('Service phare') }}
                                            </span>
                                            <span class="font-mono text-xs font-semibold tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">01</span>
                                        </div>
                                    </div>
                                </div>

                                <h3 class="mt-6 text-2xl font-bold leading-tight tracking-tight text-[#0b1f1a] transition-colors group-hover:text-emerald-800 sm:text-3xl dark:text-white dark:group-hover:text-emerald-300">
                                    <a href="{{ $featuredService->url }}" wire:navigate class="focus:outline-none focus-visible:underline">
                                        {{ $featuredService->localized('title') }}
                                    </a>
                                </h3>

                                <p class="mt-3.5 max-w-2xl text-sm leading-7 text-[#4f6d63] sm:text-[0.95rem] dark:text-[#9cb2a9]">
                                    {{ $featuredService->short_excerpt }}
                                </p>
                            </div>

                            <div class="mt-7 flex flex-wrap items-center gap-3 border-t border-emerald-950/[0.07] pt-5 dark:border-white/[0.07]">
                                <a href="{{ $featuredService->url }}" wire:navigate
                                    class="inline-flex h-9 items-center gap-2 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                                    <span>{{ __('En savoir plus') }}</span>
                                    <flux:icon.arrow-right class="size-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                </a>
                                <a href="{{ route('contact') }}" wire:navigate
                                    class="inline-flex h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                    <flux:icon.envelope class="size-3.5" aria-hidden="true" />
                                    <span>{{ __('Demander un devis') }}</span>
                                </a>
                            </div>
                        </div>

                        <div class="relative flex flex-col justify-between border-t border-emerald-950/[0.07] bg-[#f8fbf9] p-6 sm:p-8 lg:col-span-5 lg:border-l lg:border-t-0 dark:border-white/[0.07] dark:bg-[#08120e]">
                            <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-35 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:28px_28px]"></div>

                            <div class="relative">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <flux:icon.cpu-chip class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                        <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-[#3d5c50] dark:text-[#b8cdc4]">{{ __('Expertises mobilisées') }}</p>
                                    </div>
                                    @if ($featuredExpertises->isNotEmpty())
                                        <span class="rounded-xs border border-emerald-950/[0.08] bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold tabular-nums text-[#5c7d71] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#8ea99e]">
                                            {{ $featuredExpertises->count() }}
                                        </span>
                                    @endif
                                </div>

                                @if ($featuredExpertises->isNotEmpty())
                                    <ul class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                                        @foreach ($featuredExpertises as $expertise)
                                            <li class="flex items-center gap-2.5 rounded-xs border border-emerald-950/[0.08] bg-white px-3 py-2 text-xs font-medium text-[#173d31] transition-colors hover:border-emerald-600/30 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/30">
                                                <span class="grid size-6 shrink-0 place-items-center rounded-xs bg-emerald-500/[0.09] text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                                                    <flux:icon :name="$resolveExpertiseIcon($expertise['icon'] ?? null)" class="size-3.5" aria-hidden="true" />
                                                </span>
                                                <span class="min-w-0 truncate">{{ $expertise['label'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @elseif ($featuredService->tags->isNotEmpty())
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @foreach ($featuredService->tags->take(8) as $tag)
                                            <span class="inline-flex items-center rounded-xs border border-emerald-950/[0.08] bg-white px-2.5 py-1 text-xs font-medium text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">{{ $tag->name }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="mt-4 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Une approche adaptée à vos besoins, avec un accompagnement clair à chaque étape.') }}</p>
                                @endif
                            </div>

                            <div class="relative mt-6 flex items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-4 text-xs text-[#5c7d71] dark:border-white/[0.06] dark:text-[#8ea99e]">
                                <span class="inline-flex items-center gap-1.5">
                                    <flux:icon.check-badge class="size-4 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                                    {{ __('Livraison structurée & documentée') }}
                                </span>
                                <flux:icon.arrow-up-right class="size-4 shrink-0 text-emerald-700 transition-transform duration-200 group-hover:-translate-y-0.5 group-hover:translate-x-0.5 dark:text-emerald-400" aria-hidden="true" />
                            </div>
                        </div>
                    </div>
                </article>
            @endif

            {{-- Grille des autres services (02, 03, ...) --}}
            @if ($remainingServices->isNotEmpty())
                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 lg:gap-5">
                    @foreach ($remainingServices as $service)
                        @php
                            $serviceVisualUrl = $service->getFirstMediaUrl('image') ?: $service->getFirstMediaUrl('service_icon');
                            $expertisesList = collect(is_array($service->expertises) ? $service->expertises : [])
                                ->filter(fn (mixed $item): bool => is_array($item) && filled($item['label'] ?? null))
                                ->values();
                            $visibleExpertises = $expertisesList->take(6);
                            $hiddenExpertisesCount = max(0, $expertisesList->count() - $visibleExpertises->count());
                            $serviceIndex = str_pad((string) ($loop->iteration + 1), 2, '0', STR_PAD_LEFT);
                        @endphp
                        <article wire:key="service-{{ $service->getKey() }}"
                            class="group relative flex h-full flex-col overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-white transition-colors duration-200 hover:border-emerald-600/40 dark:border-white/[0.09] dark:bg-[#0c1815] dark:hover:border-emerald-400/40">
                            <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-emerald-500/70 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>

                            <div class="flex flex-1 flex-col p-5 sm:p-6">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex size-12 shrink-0 items-center justify-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] p-2 text-emerald-700 transition-colors group-hover:border-emerald-600/35 group-hover:bg-emerald-500/[0.1] dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                                        @if ($serviceVisualUrl !== '')
                                            <img loading="lazy" decoding="async" src="{{ $serviceVisualUrl }}" alt="{{ $service->localized('title') }}" class="size-full object-contain" />
                                        @else
                                            <flux:icon.code-bracket class="size-6" aria-hidden="true" />
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span class="rounded-xs border border-emerald-950/[0.07] bg-[#f8fbf9] px-2 py-0.5 font-mono text-[11px] font-semibold tabular-nums text-[#5c7d71] dark:border-white/[0.07] dark:bg-[#08120e] dark:text-[#8ea99e]">
                                            {{ $serviceIndex }}
                                        </span>
                                        <a href="{{ $service->url }}" wire:navigate aria-label="{{ __('Ouvrir :title', ['title' => $service->localized('title')]) }}"
                                            class="grid size-7 place-items-center rounded-xs border border-emerald-950/[0.07] text-[#5c7d71] transition-colors group-hover:border-emerald-600/30 group-hover:text-emerald-700 dark:border-white/[0.07] dark:text-[#8ea99e] dark:group-hover:border-emerald-400/30 dark:group-hover:text-emerald-300">
                                            <flux:icon.arrow-up-right class="size-3.5 transition-transform duration-200 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true" />
                                        </a>
                                    </div>
                                </div>

                                <h3 class="mt-5 text-xl font-bold tracking-tight text-[#0b1f1a] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                                    <a href="{{ $service->url }}" wire:navigate class="focus:outline-none focus-visible:underline">
                                        {{ $service->localized('title') }}
                                    </a>
                                </h3>

                                <p class="mt-2.5 flex-1 text-sm leading-6 text-[#4f6d63] line-clamp-3 dark:text-[#9cb2a9]">
                                    {{ $service->short_excerpt }}
                                </p>

                                <div class="mt-5 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3.5 dark:border-white/[0.06] dark:bg-[#08120e]">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#4f6d63] dark:text-[#9cb2a9]">
                                            <flux:icon.cpu-chip class="size-3.5 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                            {{ __('Expertises mobilisées') }}
                                        </span>
                                        @if ($expertisesList->isNotEmpty())
                                            <span class="font-mono text-[10px] font-semibold tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">{{ $expertisesList->count() }}</span>
                                        @endif
                                    </div>

                                    @if ($visibleExpertises->isNotEmpty())
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($visibleExpertises as $expertise)
                                                <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-1 text-[11px] font-medium text-[#173d31] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#d5e7df]">
                                                    <flux:icon :name="$resolveExpertiseIcon($expertise['icon'] ?? null)" class="size-3 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                                    <span>{{ $expertise['label'] }}</span>
                                                </span>
                                            @endforeach
                                            @if ($hiddenExpertisesCount > 0)
                                                <span class="inline-flex items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2 py-1 font-mono text-[11px] font-semibold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                                    +{{ $hiddenExpertisesCount }}
                                                </span>
                                            @endif
                                        </div>
                                    @elseif ($service->tags->isNotEmpty())
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($service->tags->take(5) as $tag)
                                                <span class="inline-flex items-center rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-1 text-[11px] font-medium text-[#345448] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">{{ $tag->name }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="mt-2 text-xs leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Une approche adaptée à vos besoins, avec un accompagnement clair à chaque étape.') }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-auto flex h-11 items-stretch border-t border-emerald-950/[0.07] text-xs font-semibold dark:border-white/[0.07]">
                                <a href="{{ $service->url }}" wire:navigate
                                    class="flex flex-1 items-center justify-between gap-2 px-5 text-emerald-800 transition-colors hover:bg-emerald-500/[0.06] dark:text-emerald-300 dark:hover:bg-emerald-400/[0.08]">
                                    <span>{{ __('En savoir plus') }}</span>
                                    <flux:icon.arrow-right class="size-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                </a>
                                <a href="{{ route('contact') }}" wire:navigate
                                    class="inline-flex shrink-0 items-center gap-1.5 border-l border-emerald-950/[0.07] px-4 text-[#4f6d63] transition-colors hover:bg-[#f8fbf9] hover:text-[#0b1f1a] dark:border-white/[0.07] dark:text-[#9cb2a9] dark:hover:bg-[#08120e] dark:hover:text-white">
                                    <span>{{ __('Devis') }}</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            {{-- Bandeau d’accompagnement sur mesure --}}
            <div class="mt-8 flex flex-col gap-5 rounded-sm border border-emerald-950/[0.09] bg-white p-6 sm:flex-row sm:items-center sm:justify-between sm:p-7 dark:border-white/[0.09] dark:bg-[#0c1815]">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.chat-bubble-left-right class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Un besoin précis ou un projet hybride ?') }}</h3>
                        <p class="mt-1 max-w-xl text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Décrivez vos objectifs : nous définissons ensemble l’architecture, le planning et la meilleure approche technique.') }}</p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2.5">
                    <a href="{{ route('work-with-us') }}" wire:navigate class="inline-flex h-9 items-center gap-1.5 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                        <span>{{ __('Configurateur de projet') }}</span>
                        <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                    </a>
                    <a href="{{ route('contact') }}" wire:navigate class="inline-flex h-9 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-3.5 text-xs font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#08120e] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                        <span>{{ __('Me contacter') }}</span>
                    </a>
                </div>
            </div>
        @else
            <div class="rounded-sm border border-dashed border-emerald-950/[0.18] bg-white p-10 text-center dark:border-white/[0.18] dark:bg-[#0c1815]">
                <flux:icon.wrench-screwdriver class="mx-auto mb-3 size-7 text-emerald-600/60 dark:text-emerald-400/60" aria-hidden="true" />
                <h2 class="text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Les services seront bientôt disponibles') }}</h2>
                <p class="mt-2 text-sm text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Contactez-moi pour discuter de votre besoin.') }}</p>
                <a href="{{ route('contact') }}" wire:navigate class="mt-6 inline-flex h-10 items-center gap-2 rounded-xs bg-emerald-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                    <span>{{ __('Me contacter') }}</span>
                    <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                </a>
            </div>
        @endif
    </section>
</div>
