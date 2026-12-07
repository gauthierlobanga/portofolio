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
@endphp

<div class="min-h-screen bg-[#f4faf7] dark:bg-[#06100d]">
    <section class="site-editorial-hero relative isolate overflow-hidden border-b border-emerald-950/10 dark:border-zinc-800">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-60 [background-image:linear-gradient(rgba(15,23,42,.045)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.045)_1px,transparent_1px)] [background-size:56px_56px] dark:opacity-30 dark:[background-image:linear-gradient(rgba(148,163,184,.08)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.08)_1px,transparent_1px)]"></div>
            <div class="absolute -right-44 top-1/2 size-[38rem] -translate-y-1/2 rounded-full border border-emerald-900/10 dark:border-emerald-300/10"></div>
            <div class="absolute -right-12 top-1/2 size-[24rem] -translate-y-1/2 rounded-full border border-emerald-700/20 dark:border-emerald-400/20"></div>
        </div>
        <div class="relative z-10 mx-auto max-w-7xl px-5 pb-16 pt-8 sm:px-8 sm:pb-20 sm:pt-10 lg:px-10 lg:pb-24">
            <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-12 flex items-center gap-3 text-sm text-slate-600 dark:text-slate-400">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-emerald-800 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="font-medium text-slate-900 dark:text-slate-100">{{ __('Services') }}</span>
            </nav>
            <div class="max-w-4xl">
                <p class="site-eyebrow mb-5">{{ __('Services') }}</p>
                <h1 class="max-w-4xl text-pretty text-4xl font-bold leading-[1.08] tracking-tight text-slate-950 sm:text-5xl lg:text-7xl dark:text-white">
                    @if ($serviceHeroAccentOffset === false)
                        {{ $serviceHeroTitle }}
                    @else
                        {{ mb_substr($serviceHeroTitle, 0, $serviceHeroAccentOffset) }}<span class="text-emerald-800 dark:text-emerald-400">{{ mb_substr($serviceHeroTitle, $serviceHeroAccentOffset) }}</span>
                    @endif
                </h1>
                <p class="mt-6 max-w-3xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">{{ $serviceHeroDescription }}</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('contact') }}" wire:navigate class="site-button-primary">{{ __('Demander un devis') }} <flux:icon.arrow-right class="size-4" /></a>
                    <a href="{{ route('projects.index') }}" wire:navigate class="site-button-secondary">{{ __('Voir les projets') }}</a>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-10 lg:py-20" aria-label="{{ __('Services proposés') }}">
        <div class="space-y-5">
            @forelse ($this->services as $service)
                @php
                    $serviceVisualUrl = $service->getFirstMediaUrl('image') ?: $service->getFirstMediaUrl('service_icon');
                    $expertisesList = collect(is_array($service->expertises) ? $service->expertises : [])
                        ->filter(fn (mixed $item): bool => is_array($item) && filled($item['label'] ?? null))
                        ->values();
                @endphp
                <article wire:key="service-{{ $service->getKey() }}" class="grid overflow-hidden rounded-2xl border border-slate-200/60 bg-white p-5 transition-colors hover:border-emerald-300/70 sm:p-7 lg:grid-cols-2 lg:items-center lg:gap-8 lg:p-9 dark:border-slate-800/70 dark:bg-[#0b1713] dark:hover:border-emerald-800/70">
                    <div class="min-w-0">
                        <div class="mb-5 flex items-center">
                            @if ($serviceVisualUrl !== '')
                                <img loading="lazy" decoding="async" src="{{ $serviceVisualUrl }}" alt="{{ $service->localized('title') }}" class="h-16 w-auto max-w-28 object-contain sm:h-20" />
                            @else
                                <span class="inline-flex items-center text-emerald-800 dark:text-emerald-300">
                                    <flux:icon.code-bracket class="size-10" />
                                </span>
                            @endif
                        </div>
                        <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl dark:text-white">{{ $service->localized('title') }}</h2>
                        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600 dark:text-slate-300">{{ $service->short_excerpt }}</p>
                        <a href="{{ $service->url }}" wire:navigate class="mt-6 inline-flex items-center gap-2 font-semibold text-emerald-800 hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300">
                            {{ __('En savoir plus') }} <flux:icon.arrow-right class="size-4" />
                        </a>
                    </div>
                    <div class="mt-7 rounded-xl border border-slate-200/60 bg-[#edf5f1] p-5 sm:p-6 lg:mt-0 dark:border-slate-800/70 dark:bg-[#0e211a]">
                        <div class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                            <flux:icon.cpu-chip class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" />
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.14em]">{{ __('Expertises mobilisées') }}</p>
                        </div>
                        @if ($expertisesList->isNotEmpty())
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($expertisesList as $expertise)
                                    <span class="site-tech-chip inline-flex items-center gap-1.5">
                                        @switch($expertise['icon'] ?? 'code-bracket')
                                            @case('cpu-chip')
                                                <flux:icon.cpu-chip class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                                @break
                                            @case('shield-check')
                                                <flux:icon.shield-check class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                                @break
                                            @case('server-stack')
                                                <flux:icon.server-stack class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                                @break
                                            @case('sparkles')
                                                <flux:icon.sparkles class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                                @break
                                            @case('device-phone-mobile')
                                                <flux:icon.device-phone-mobile class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                                @break
                                            @case('rocket-launch')
                                                <flux:icon.rocket-launch class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                                @break
                                            @case('wrench-screwdriver')
                                                <flux:icon.wrench-screwdriver class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                                @break
                                            @default
                                                <flux:icon.code-bracket class="size-3.5 text-emerald-700 dark:text-emerald-400" />
                                        @endswitch
                                        <span>{{ $expertise['label'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @elseif ($service->tags->isNotEmpty())
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($service->tags->take(6) as $tag)
                                    <span class="site-tech-chip">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-4 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Une approche adaptée à vos besoins, avec un accompagnement clair à chaque étape.') }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center dark:border-slate-700 dark:bg-[#0b1713]">
                    <h2 class="text-xl font-semibold text-slate-950 dark:text-white">{{ __('Les services seront bientôt disponibles') }}</h2>
                    <p class="mt-2 text-slate-600 dark:text-slate-300">{{ __('Contactez-moi pour discuter de votre besoin.') }}</p>
                    <a href="{{ route('contact') }}" wire:navigate class="site-button-primary mt-6">{{ __('Me contacter') }}</a>
                </div>
            @endforelse
        </div>
    </section>
</div>
