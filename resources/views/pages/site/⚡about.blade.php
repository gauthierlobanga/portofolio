<?php

use App\Concerns\Traits\HasImageUrl;
use App\Settings\AboutSettings;
use App\Settings\SettingApp;
use App\Support\ExternalUrl;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component {
    use HasImageUrl;

    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }

    // Nouvelle propriété calculée pour les paramètres généraux
    #[Computed]
    public function settings(): SettingApp
    {
        return app(SettingApp::class);
    }

    public function safeSocialUrl(?string $url): ?string
    {
        return ExternalUrl::forHttp($url);
    }

    public function rendering(View $view): void
    {
        $title = $this->about->hero_title ?: 'À propos de Gauthier Lobanga';
        $description = $this->about->hero_subtitle ?: 'Découvrez le parcours, l’approche et les compétences de Gauthier Lobanga, développeur web full-stack.';
        $image = $this->about->hero_image_url ? $this->imageUrl($this->about->hero_image_url) : asset('images/gaudev-hero.png');

        $view->title($title);
        $view->layoutData([
            'seoDescription' => $description,
            'seoImage' => $image,
            'seoType' => 'profile',
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'AboutPage',
                'name' => $title,
                'description' => $description,
                'url' => route('about'),
                'mainEntity' => [
                    '@type' => 'Person',
                    'name' => $this->about->auteur_about ?: 'Gauthier Lobanga',
                    'url' => route('home'),
                    'image' => $image,
                ],
            ],
        ]);
    }
};
?>

<div>
    @php
        $aboutName = $this->about->auteur_about ?: $this->settings->name ?: 'Gauthier Lobanga';
        $aboutPhoto = $this->about->imageUrl($this->about->about_image_url);
        $aboutTechnologies = collect($this->about->about_technologies ?? [])->filter(
            fn($technology): bool => is_array($technology) &&
                (filled($technology['logo_file'] ?? null) || filled($technology['logo_url'] ?? null)),
        );
        $careerTimeline = collect($this->about->career_timeline ?? [])->filter(
            fn($step): bool => is_array($step) &&
                filled($step['title'] ?? null) &&
                filled($step['description'] ?? null),
        );
        $aboutPrinciples = collect($this->about->about_principles ?? [])->filter(
            fn($principle): bool => is_array($principle) &&
                filled($principle['title'] ?? null) &&
                filled($principle['description'] ?? null),
        );
        $aboutSocialLinks = collect([
            ['label' => 'GitHub', 'href' => $this->safeSocialUrl($this->settings->github_url), 'icon' => 'github'],
            [
                'label' => 'Facebook',
                'href' => $this->safeSocialUrl($this->settings->facebook_url),
                'icon' => 'facebook',
            ],
            [
                'label' => 'Instagram',
                'href' => $this->safeSocialUrl($this->settings->instagram_url),
                'icon' => 'instagram',
            ],
            ['label' => 'X', 'href' => $this->safeSocialUrl($this->settings->x_url), 'icon' => 'x'],
            [
                'label' => 'LinkedIn',
                'href' => $this->safeSocialUrl($this->settings->linkedin_url),
                'icon' => 'linkedin',
            ],
            ['label' => 'YouTube', 'href' => $this->safeSocialUrl($this->settings->youtube_url), 'icon' => 'youtube'],
            [
                'label' => 'Stack Overflow',
                'href' => $this->safeSocialUrl($this->settings->stackoverflow_url),
                'icon' => 'stackoverflow',
            ],
            [
                'label' => 'E-mail',
                'href' => filter_var($this->settings->email, FILTER_VALIDATE_EMAIL)
                    ? 'mailto:' . $this->settings->email
                    : null,
                'icon' => 'email',
            ],
        ])
            ->filter(fn(array $social): bool => filled($social['href']))
            ->values();
    @endphp

    <section
        class="site-editorial-hero relative isolate overflow-hidden border-b border-emerald-950/10 bg-[#f4faf7] dark:border-zinc-800 dark:bg-[#06100d]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div
                class="absolute inset-0 opacity-60 [background-image:linear-gradient(rgba(15,23,42,.045)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.045)_1px,transparent_1px)] [background-size:56px_56px] dark:opacity-30 dark:[background-image:linear-gradient(rgba(148,163,184,.08)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.08)_1px,transparent_1px)]">
            </div>
            <div
                class="absolute -right-40 top-1/2 size-[36rem] -translate-y-1/2 rounded-full border border-emerald-900/10 dark:border-emerald-300/10">
            </div>
            <div
                class="absolute -right-12 top-1/2 size-[23rem] -translate-y-1/2 rounded-full border border-emerald-700/20 dark:border-emerald-400/20">
            </div>
        </div>

        <div class="relative mx-auto max-w-7xl px-5 pb-16 pt-8 sm:px-8 sm:pb-20 sm:pt-10 lg:px-10 lg:pb-24">
            <nav aria-label="{{ __('Fil d’Ariane') }}"
                class="mb-12 flex items-center gap-3 text-sm text-slate-600 dark:text-slate-400">
                <a href="{{ route('home') }}" wire:navigate
                    class="hover:text-emerald-800 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page" class="font-medium text-slate-900 dark:text-slate-100">{{ __('À propos') }}</span>
            </nav>

            <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-14">
                <div class="max-w-3xl lg:col-span-8">
                    <p class="site-eyebrow mb-5">{{ __('À propos') }}</p>
                    <h1
                        class="max-w-4xl text-pretty text-4xl font-bold leading-[1.08] tracking-tight text-slate-950 sm:text-5xl lg:text-6xl xl:text-7xl dark:text-white">
                        {{ __('Développeur full-stack, formateur et bâtisseur de') }} <span
                            class="text-emerald-800 dark:text-emerald-400">{{ __('produits web.') }}</span>
                    </h1>
                    <p
                        class="mt-6 max-w-3xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">
                        {{ $this->about->hero_subtitle ?: 'Je conçois des applications web solides avec Laravel, la TALL stack, React et Inertia.js, et je partage mon expérience à travers des formations pratiques.' }}
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('contact') }}" wire:navigate class="site-button-primary">{{ __('Me contacter') }}
                            <flux:icon.arrow-right class="size-4" /></a>
                        <a href="{{ route('projects.index') }}" wire:navigate class="site-button-secondary">{{ __('Voir mes projets') }}</a>
                    </div>

                    @if ($aboutSocialLinks->isNotEmpty() || $aboutTechnologies->isNotEmpty())
                        <div
                            class="mt-7 flex w-full flex-wrap items-center gap-x-5 gap-y-3 rounded-md border border-slate-200/70 bg-white/45 p-3 shadow-none sm:p-4 dark:border-white/10 dark:bg-white/[0.025]">
                            @if ($aboutSocialLinks->isNotEmpty())
                                <div class="flex min-w-0 flex-col gap-2">
                                    <span class="font-mono text-[10px] font-semibold uppercase tracking-[.16em] text-slate-500 dark:text-slate-400">{{ __('Réseaux') }}</span>
                                    <x-social-links-horizontal :links="$aboutSocialLinks" list-class="gap-1.5" />
                                </div>
                            @endif

                            @if ($aboutTechnologies->isNotEmpty())
                                @if ($aboutSocialLinks->isNotEmpty())
                                    <div class="hidden h-12 border-l border-slate-200 dark:border-slate-700 sm:block"></div>
                                @endif
                                <div class="flex min-w-0 flex-col gap-2">
                                    <span class="font-mono text-[10px] font-semibold uppercase tracking-[.16em] text-slate-500 dark:text-slate-400">{{ __('Technologies') }}</span>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1" aria-label="{{ __('Technologies principales') }}">
                                        @foreach ($aboutTechnologies as $technology)
                                            @php
                                                $technologyLogo =
                                                    $this->about->imageUrl($technology['logo_file'] ?? null) ?:
                                                    $technology['logo_url'] ?? null;
                                            @endphp
                                            @if (filled($technologyLogo))
                                                <flux:tooltip content="{{ $technology['name'] ?? 'Technologie' }}">
                                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-medium text-slate-600 dark:text-slate-300">
                                                        <img src="{{ $technologyLogo }}"
                                                            alt="{{ filled($technology['name'] ?? null) ? 'Logo ' . $technology['name'] : 'Logo de technologie' }}"
                                                            loading="lazy" decoding="async" class="size-6 object-contain" />
                                                        @if (filled($technology['name'] ?? null))
                                                            <span>{{ $technology['name'] }}</span>
                                                        @endif
                                                    </span>
                                                </flux:tooltip>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <aside
                    class="relative z-10 mx-auto w-full max-w-[22rem] overflow-hidden rounded-2xl border border-slate-200/60 bg-white shadow-[0_20px_50px_-42px_rgba(15,23,42,.3)] lg:col-span-4 lg:mx-0 lg:justify-self-end dark:border-white/10 dark:bg-[#0b1713] dark:shadow-black/30"
                    aria-label="Profil professionnel de {{ $aboutName }}">
                    <figure class="overflow-hidden bg-[#e2eee8] dark:bg-[#10251c]">
                        @if (filled($aboutPhoto))
                            <img src="{{ $aboutPhoto }}" alt="Portrait de {{ $aboutName }}" loading="eager"
                                decoding="async" class="block h-auto w-full object-contain object-center" />
                        @else
                            <div
                                class="grid min-h-80 w-full place-items-center bg-[radial-gradient(circle_at_70%_25%,rgba(16,185,129,.2),transparent_34%),linear-gradient(145deg,#eaf4ef,#d6e8df)] text-6xl font-bold text-emerald-950 dark:bg-[radial-gradient(circle_at_70%_25%,rgba(16,185,129,.18),transparent_34%),linear-gradient(145deg,#10251c,#08140f)] dark:text-white">
                                <span>{{ __('G') }}<span class="text-emerald-700 dark:text-emerald-400">.</span></span>
                            </div>
                        @endif
                    </figure>

                </aside>
            </div>
        </div>
    </section>

    @if ($careerTimeline->isNotEmpty())
        <section
            class="relative isolate overflow-hidden border-b border-slate-200 bg-white py-16 sm:py-20 lg:py-24 dark:border-slate-800 dark:bg-[#07110d]"
            aria-labelledby="career-heading">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                <div
                    class="absolute inset-0 opacity-35 [background-image:linear-gradient(rgba(15,23,42,.035)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.035)_1px,transparent_1px)] [background-size:56px_56px] dark:opacity-20 dark:[background-image:linear-gradient(rgba(148,163,184,.07)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.07)_1px,transparent_1px)]">
                </div>
                <div class="absolute -right-48 top-8 size-[38rem] bg-[radial-gradient(circle,rgba(16,185,129,.09),transparent_68%)] dark:bg-[radial-gradient(circle,rgba(16,185,129,.12),transparent_68%)]"></div>
                <div class="absolute right-10 top-14 size-28 opacity-30 [background-image:radial-gradient(rgba(5,120,87,.45)_1px,transparent_1px)] [background-size:14px_14px] dark:opacity-25 dark:[background-image:radial-gradient(rgba(52,211,153,.45)_1px,transparent_1px)]"></div>
                <div class="absolute -right-64 top-20 size-[38rem] rounded-full border border-emerald-800/10 dark:border-emerald-300/10"></div>
                <div class="absolute -right-36 top-48 size-[22rem] rounded-full border border-emerald-700/15 dark:border-emerald-300/15"></div>
            </div>
            <div class="relative z-10 mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                <p class="site-eyebrow mb-4">{{ __('Parcours') }}</p>
                <h2 id="career-heading"
                    class="max-w-4xl text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl lg:text-5xl dark:text-white">
                    {{ $this->about->career_section_title ?: 'Les étapes qui m’ont mené ici' }}</h2>

                <div
                    class="relative mt-10 space-y-5 sm:before:absolute sm:before:bottom-10 sm:before:left-[8.75rem] sm:before:top-5 sm:before:z-0 sm:before:border-l-2 sm:before:border-slate-200 dark:sm:before:border-slate-800">
                    @foreach ($careerTimeline as $step)
                        <article
                            class="relative grid gap-3 sm:grid-cols-[7rem_1.5rem_minmax(0,1fr)] sm:items-start sm:gap-4">
                            <p
                                class="font-mono text-sm font-medium text-emerald-800 sm:pt-5 sm:text-right dark:text-emerald-400">
                                {{ $step['year'] ?? '' }}</p>
                            <div aria-hidden="true" class="hidden justify-center pt-6 sm:flex"><span
                                    class="relative z-10 size-3.5 rounded-full border-[3px] border-emerald-700 bg-white dark:border-emerald-400 dark:bg-[#07110d]"></span>
                            </div>
                            <div
                                class="rounded-2xl border border-slate-200 bg-[#fbfdfc] p-5 sm:p-7 dark:border-slate-800 dark:bg-[#0c1913]">
                                <h3
                                    class="text-lg font-semibold tracking-tight text-slate-950 sm:text-xl dark:text-white">
                                    {{ $step['title'] }}</h3>
                                <p
                                    class="mt-2 text-sm leading-6 text-slate-600 sm:text-base sm:leading-7 dark:text-slate-300">
                                    {{ $step['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($aboutPrinciples->isNotEmpty())
        <section
            class="relative isolate overflow-hidden border-b border-emerald-950/10 bg-[#edf6f2] py-16 sm:py-20 lg:py-24 dark:border-slate-800 dark:bg-[#0a1711]"
            aria-labelledby="principles-heading">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                <div
                    class="absolute inset-0 opacity-25 [background-image:linear-gradient(rgba(15,23,42,.03)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.03)_1px,transparent_1px)] [background-size:56px_56px] dark:opacity-20 dark:[background-image:linear-gradient(rgba(148,163,184,.06)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.06)_1px,transparent_1px)]">
                </div>
                <div class="absolute -left-44 top-1/4 size-[34rem] bg-[radial-gradient(circle,rgba(16,185,129,.08),transparent_68%)] dark:bg-[radial-gradient(circle,rgba(16,185,129,.11),transparent_68%)]"></div>
                <div class="absolute bottom-12 left-10 size-24 opacity-25 [background-image:radial-gradient(rgba(5,120,87,.45)_1px,transparent_1px)] [background-size:14px_14px] dark:opacity-25 dark:[background-image:radial-gradient(rgba(52,211,153,.45)_1px,transparent_1px)]"></div>
                <div class="absolute -left-56 top-1/4 size-[32rem] rounded-full border border-emerald-800/10 dark:border-emerald-300/10"></div>
                <div class="absolute -left-28 top-[34%] size-[18rem] rounded-full border border-emerald-700/15 dark:border-emerald-300/15"></div>
            </div>
            <div class="relative z-10 mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                <p class="site-eyebrow mb-4">{{ __('Ma façon de travailler') }}</p>
                <h2 id="principles-heading"
                    class="max-w-4xl text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl lg:text-5xl dark:text-white">
                    {{ $this->about->principles_section_title ?: 'Trois principes que je garde en tête' }}</h2>

                <div class="mt-9 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($aboutPrinciples as $principle)
                        <article
                            class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7 dark:border-slate-800 dark:bg-[#0d1b15]">
                            <div class="mb-5 grid size-12 place-items-center rounded-xl border border-emerald-800/20 bg-emerald-700/10 text-emerald-800 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-300"
                                aria-hidden="true">
                                @if ($loop->iteration === 1)
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m8 8-4 4 4 4m8-8 4 4-4 4m-5 4 2-12" />
                                    </svg>
                                @elseif ($loop->iteration === 2)
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m2 9 10-5 10 5-10 5L2 9Z" />
                                        <path d="M6 11v5c3.5 3 8.5 3 12 0v-5" />
                                    </svg>
                                @else
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m13 2-3 8h6l-5 12 2-9H7l6-11Z" />
                                    </svg>
                                @endif
                            </div>
                            <h3 class="text-lg font-semibold tracking-tight text-slate-950 sm:text-xl dark:text-white">
                                {{ $principle['title'] }}</h3>
                            <p
                                class="mt-3 text-sm leading-6 text-slate-600 sm:text-base sm:leading-7 dark:text-slate-300">
                                {{ $principle['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Ancienne variante conservée hors rendu pendant la migration du contenu. --}}
    <section class="hidden relative isolate overflow-hidden bg-slate-950 dark:bg-zinc-950">
        @php
            $heroImage = $this->imageUrl($this->about->hero_image_url) ?: $this->imageUrl('images/gaudev-hero.png');
        @endphp

        {{-- Image de fond visible uniquement sur mobile/tablette --}}
        <img x-ref="bgImage" src="{{ $heroImage }}" alt="{{ __('Portrait de Gauthier Lobanga') }}"
            class="absolute inset-0 h-full w-full object-cover lg:hidden" />

        {{-- Overlay sombre incontournable pour garantir la lisibilité du texte (qui est blanc) par-dessus l'image --}}
        <div class="absolute inset-0 bg-slate-900/75 dark:bg-zinc-950/80 lg:hidden pointer-events-none"></div>

        <div class="relative mx-auto flex max-w-[90rem] flex-col lg:min-h-[62svh] lg:flex-row">
            {{-- Colonne texte (toujours à gauche sur desktop) --}}
            <div
                class="relative z-10 order-1 flex w-full items-center justify-center px-5 py-14 sm:px-8 sm:py-16 lg:w-[54%] lg:justify-start lg:px-14 lg:py-16">
                <div class="mx-auto w-full max-w-2xl text-center lg:mx-0 lg:text-left">
                    <p
                        class="mb-5 inline-flex items-center gap-2 rounded-full border border-emerald-300/20 bg-white/5 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-emerald-200">
                        <flux:icon.user class="size-3.5 shrink-0 text-emerald-300" aria-hidden="true" />
                        {{ __('Profil professionnel') }}
                    </p>
                    <h1 x-ref="title"
                        class="text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-white sm:text-5xl lg:text-[3.35rem]">
                        {{ $this->about->hero_title ?: 'À propos de moi' }}
                    </h1>

                    <div x-ref="author" class="mt-6 flex flex-row items-center justify-center lg:justify-start gap-4">
                        <div class="h-px w-12 sm:w-16 bg-emerald-500/80"></div>
                        <p class="text-lg font-semibold tracking-tight text-emerald-300 sm:text-xl">
                            {{ $this->about->auteur_about ?: 'Gauthier Lobanga' }}
                        </p>
                        <div class="h-px w-12 sm:w-16 bg-emerald-500/80 lg:hidden"></div>
                    </div>

                    <p x-ref="subtitle"
                        class="mx-auto mt-5 max-w-xl text-base leading-7 text-slate-300 sm:text-lg lg:mx-0">
                        {{ $this->about->hero_subtitle ?: 'Développeur web passionné, spécialisé TALL stack, React, Inertia.js et Filament.' }}
                    </p>

                    <div x-ref="buttons"
                        class="mt-8 flex flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center lg:justify-start">
                        <a href="{{ route('projects.index') }}" wire:navigate
                            class="group relative inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-emerald-600 px-5 font-semibold text-white transition-colors hover:bg-emerald-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 sm:w-auto">
                            <span class="flex items-center gap-2">
                                {{ __('Découvrir mes projets') }}
                                <svg class="size-5 transition-transform group-hover:translate-x-1" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                </svg>
                            </span>
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate
                            class="group relative inline-flex min-h-12 w-full items-center justify-center rounded-xl border border-white/20 bg-white/5 px-5 font-semibold text-white transition-colors hover:border-emerald-300/50 hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 sm:w-auto">
                            <span class="flex items-center gap-2">
                                {{ __('Me contacter') }}
                            </span>
                        </a>
                    </div>

                    {{-- Liens sociaux horizontaux – label + flèche vers le bas (animation conservée) --}}
                    @if ($aboutSocialLinks->isNotEmpty())
                        <div wire:cloak x-data="{}" class="mt-12">
                            <div x-data="{}" x-init="$nextTick(() => {
                                const socialHeader = $refs.socialHeader;
                                const socialLinks = socialHeader?.querySelectorAll('[data-social-link]');
                                if (!socialHeader || !socialLinks?.length) return;

                                const timeline = gsap.timeline({
                                    scrollTrigger: {
                                        trigger: socialHeader,
                                        start: 'top bottom-=150px',
                                    },
                                });
                                timeline.fromTo(socialLinks, { autoAlpha: 0, y: 20 }, {
                                    autoAlpha: 1,
                                    y: 0,
                                    duration: 0.6,
                                    ease: 'circ.out',
                                    stagger: 0.08,
                                });
                            })">
                                <x-social-links-horizontal :links="$aboutSocialLinks" appearance="dark"
                                    x-ref="socialHeader" list-class="justify-center gap-3 sm:gap-4 lg:justify-start" />
                            </div>
                        </div>
                    @endif
                    <div x-ref="decoLine"
                        class="mt-12 h-0.5 w-0 bg-linear-to-r from-emerald-500 to-transparent mx-auto lg:mx-0">
                    </div>
                </div>
            </div>

            {{-- Colonne image (uniquement visible sur desktop) --}}
            <div
                class="relative hidden w-full items-center justify-center px-8 py-10 lg:order-2 lg:flex lg:w-[46%] lg:justify-end lg:px-14">
                <div class="absolute inset-x-10 bottom-10 top-10 rounded-[2rem] bg-emerald-400/10 blur-3xl"></div>
                <img loading="eager" decoding="async" src="{{ $heroImage }}" alt="{{ __('Portrait de Gauthier Lobanga') }}"
                    class="relative z-10 max-h-[54vh] w-auto rounded-3xl border border-white/10 object-contain shadow-2xl shadow-black/30" />
            </div>
        </div>
    </section>

    {{-- ========== À PROPOS ========== --}}
    @php
        $aboutBlocks = $this->about->aboutBlocks();
        $aboutSectionImage = $aboutBlocks[0]['image_url'] ?? $this->about->about_image_url ?? null;
    @endphp
    <section id="about"
        class="site-editorial-hero relative isolate overflow-hidden border-y border-emerald-950/10 bg-[#edf6f1] py-16 dark:border-zinc-800 dark:bg-[#08120f] sm:py-24">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div
                class="absolute inset-0 opacity-40 [background-image:linear-gradient(rgba(15,23,42,.035)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.035)_1px,transparent_1px)] [background-size:56px_56px] dark:opacity-25 dark:[background-image:linear-gradient(rgba(148,163,184,.07)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.07)_1px,transparent_1px)]">
            </div>
            <div class="absolute -right-32 top-16 size-[28rem] rounded-full border border-emerald-700/10 dark:border-emerald-300/10"></div>
        </div>

        <div x-data="aboutQuoteReveal" class="relative mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
            <div class="mb-10 max-w-3xl sm:mb-14">
                <p class="site-eyebrow mb-4">{{ __('Mon approche') }}</p>
                <h2 class="text-pretty text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl lg:text-5xl dark:text-white">
                    {{ __('Créer, transmettre') }} <span class="text-emerald-800 dark:text-emerald-400">{{ __('et faire évoluer.') }}</span>
                </h2>
            </div>

            <div class="grid items-stretch gap-6 lg:grid-cols-12 lg:gap-8">
                <div x-cloak x-data="cspState" x-intersect="shown = true"
                    class="rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_24px_70px_-48px_rgba(15,23,42,.45)] transition duration-700 sm:p-9 lg:col-span-7 lg:p-10 dark:border-slate-700 dark:bg-[#0b1713]"
                    :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">
                    <div class="mb-7 flex items-center gap-3.5">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl border border-emerald-800/15 bg-emerald-800/10 text-emerald-800 dark:border-emerald-300/20 dark:bg-emerald-300/10 dark:text-emerald-300">
                            <flux:icon.identification class="size-6" />
                        </span>
                        <span class="min-w-0 text-sm font-semibold leading-snug tracking-tight text-slate-800 sm:text-base dark:text-slate-100">
                            À propos de {{ $aboutName }}
                        </span>
                    </div>

                    <div class="space-y-7">
                        @forelse ($aboutBlocks as $block)
                            <article @class([
                                'border-t border-slate-200 pt-6 first:border-t-0 first:pt-0 dark:border-slate-700' => !$loop->first,
                            ])>
                                @if (!empty($block['title']))
                                    <h3 class="text-xl font-semibold tracking-tight text-slate-950 sm:text-2xl dark:text-white">{{ $block['title'] }}</h3>
                                @endif
                                @if (!empty($block['description']))
                                    <div class="prose prose-slate mt-3 max-w-none text-[0.98rem] leading-8 prose-p:my-3 prose-ul:my-3 prose-ol:my-3 prose-li:my-1.5 dark:prose-invert">
                                        @if (is_array($block['description']) && isset($block['description']['type']))
                                            {!! str(new \Tiptap\Editor()->setContent($block['description'])->getHTML())->sanitizeHtml() !!}
                                        @elseif (is_string($block['description']))
                                            {!! str($block['description'])->sanitizeHtml() !!}
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @empty
                            <p class="text-base leading-8 text-slate-600 dark:text-slate-300">
                                {{ $this->about->hero_subtitle ?: 'Je conçois des applications web solides et je partage mon expérience à travers des formations pratiques.' }}
                            </p>
                        @endforelse
                    </div>
                </div>

                <div x-cloak x-data="{ shown: false }" x-intersect="shown = true"
                    class="relative lg:col-span-5" :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'">
                    <div class="absolute -inset-3 rounded-[2rem] border border-emerald-700/15 dark:border-emerald-300/15"></div>
                    <figure class="relative flex h-full min-h-80 items-center justify-center overflow-hidden rounded-3xl border border-slate-200 bg-white p-3 shadow-[0_24px_70px_-48px_rgba(15,23,42,.45)] sm:p-4 dark:border-slate-700 dark:bg-[#0b1713]">
                        @if ($aboutSectionImage)
                            <img loading="lazy" decoding="async"
                                src="{{ $this->imageUrl($aboutSectionImage) }}"
                                alt="Portrait de {{ $aboutName }}" class="block max-h-[42rem] w-full object-contain object-center" />
                        @else
                            <div class="grid min-h-72 w-full place-items-center rounded-2xl bg-emerald-50 text-7xl font-bold text-emerald-900 dark:bg-emerald-950 dark:text-emerald-300">
                                {{ __('G') }}<span class="text-emerald-700 dark:text-emerald-400">.</span>
                            </div>
                        @endif
                        <figcaption class="sr-only">{{ $aboutName }}, développeur Web Full-Stack et formateur</figcaption>
                    </figure>
                </div>
            </div>
        </div>

        <div class="relative mt-14 sm:mt-20">
            <livewire:stats.stats />
        </div>
    </section>
</div>
