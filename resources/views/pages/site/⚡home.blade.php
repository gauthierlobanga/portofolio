<?php

use App\Concerns\Traits\HasImageUrl;
use App\Models\CampusGroup;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\AboutSettings;
use App\Settings\SettingApp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component {
    use HasImageUrl;

    public array $socialLinks = [];

    #[Computed]
    public function about(): AboutSettings
    {
        return app(AboutSettings::class);
    }

    #[Computed]
    public function settings(): SettingApp
    {
        return app(SettingApp::class);
    }

    #[Computed]
    public function projects()
    {
        return Cache::remember(
            'home_projects',
            3600,
            fn() => Project::with('media')
                ->active()
                ->whereIn('status', ['ongoing', 'completed'])
                ->latest('start_date')
                ->limit(3)
                ->get(),
        );
    }

    #[Computed]
    public function posts()
    {
        return Cache::remember(
            'home_posts',
            3600,
            fn() => Post::with(['user', 'categories', 'media'])
                ->published()
                ->latest('published_at')
                ->limit(3)
                ->get(),
        );
    }

    #[Computed]
    public function testimonials()
    {
        return Cache::remember('home_testimonials', 3600, fn() => Testimonial::active()->latest()->limit(3)->get());
    }

    #[Computed]
    public function publicCampusGroups(): array
    {
        return Cache::remember('home_public_campus_groups', 300, fn (): array => CampusGroup::query()
            ->where('visibility', CampusGroup::VISIBILITY_PUBLIC)
            ->where('is_active', true)
            ->withCount(['activeMembers', 'posts'])
            ->latest('created_at')
            ->limit(6)
            ->get(['id', 'cover_path', 'cover_position', 'avatar_path', 'name', 'description'])
            ->toBase()
            ->map(fn (CampusGroup $group): array => [
                'id' => (string) $group->getKey(),
                'cover_path' => $group->cover_path,
                'cover_position_class' => CampusGroup::coverPositionClassFor((string) $group->cover_position),
                'avatar_path' => $group->avatar_path,
                'name' => $group->name,
                'description' => $group->description,
                'active_members_count' => (int) $group->active_members_count,
                'posts_count' => (int) $group->posts_count,
            ])
            ->all());
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'projects' => Project::active()->where('status', 'completed')->count(),
            'posts' => Post::published()->count(),
            'testimonials' => Testimonial::active()->count(),
            'services' => Service::active()->count(),
        ];
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $view->title('Formations web & développement full-stack');

        // Récupération des réseaux sociaux pour le schema
        $settings = $this->settings;
        $sameAs = array_filter([$settings->facebook_url, $settings->instagram_url, $settings->x_url, $settings->linkedin_url, $settings->youtube_url]);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => 'Gauthier Lobanga',
            'url' => url('/'),
            'image' => $this->about->hero_image_url ? $this->imageUrl($this->about->hero_image_url) : $this->imageUrl('images/gaudev-hero.png'),
            'description' => 'Gauthier Lobanga – Développeur Web Full‑Stack chez GauDev, spécialisé en Laravel, TALL stack (Tailwind CSS, Alpine.js, Livewire, Laravel), React et Inertia.js. Découvrez mes projets, mes formations et mon savoir‑faire.',
            'sameAs' => $sameAs,
        ];

        $view->layoutData([
            'seoDescription' => 'GauDev réunit les formations web, exercices, concours et projets de Gauthier Lobanga, développeur full-stack spécialisé en Laravel, Livewire, Filament et React.',
            'schema' => $schema,
        ]);
    }

    protected function buildSocialLinks(SettingApp $settings): array
    {
        $links = [];
        if ($settings->facebook_url) {
            $links['facebook'] = $settings->facebook_url;
        }
        if ($settings->x_url) {
            $links['x'] = $settings->x_url;
        }
        if ($settings->linkedin_url) {
            $links['linkedin'] = $settings->linkedin_url;
        }
        if ($settings->instagram_url) {
            $links['instagram'] = $settings->instagram_url;
        }
        if ($settings->youtube_url) {
            $links['youtube'] = $settings->youtube_url;
        }

        return $links;
    }

    public function boot(SettingApp $appSettings): void
    {
        $this->socialLinks = $this->buildSocialLinks($appSettings);
    }
};
?>

<div class="home-experience gaudev-shared-design bg-[#f4faf8] text-[#345448] dark:bg-[#050d0b] dark:text-[#b8cdc4]">

    {{-- ========== HERO ACCUEIL UNIFIÉ – Plus de duplication, animations OK ========== --}}
    <section
        class="home-hero relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white text-[#10231c] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#e8f2ef]">
        @php
            $settings = $this->settings;
            $heroTitle = filled($this->about->hero_title)
                ? trim($this->about->hero_title)
                : 'Je construis le web moderne et je vous apprends à le maîtriser';
            $heroAccent = 'je vous apprends à le maîtriser';
            $heroAccentOffset = mb_stripos($heroTitle, $heroAccent);
        @endphp

        <div aria-hidden="true"
            class="pointer-events-none absolute inset-0 opacity-[0.045] bg-[linear-gradient(rgba(16,185,129,.45)_1px,transparent_1px),linear-gradient(90deg,rgba(16,185,129,.45)_1px,transparent_1px)] bg-[size:40px_40px] dark:opacity-[0.08]">
        </div>
        <div
            class="relative mx-auto grid w-full max-w-7xl grid-cols-1 items-center gap-x-8 py-4 xl:grid-cols-[minmax(0,1.08fr)_minmax(0,.92fr)] xl:min-h-[46rem] xl:gap-x-10 xl:py-0">
            {{-- Texte --}}
            <div
                class="flex min-w-0 w-full items-center justify-center px-4 py-12 sm:px-8 md:justify-start md:px-3 md:py-8 lg:px-5 lg:py-16">
                <div class="w-full max-w-3xl">
                    <p
                        class="mb-5 inline-flex items-center gap-2 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-3.5 py-1.5 font-mono text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.code-bracket class="size-4 shrink-0" aria-hidden="true" />
                        {{ $this->about->hero_badge ?: 'GauDev · Développement web & formations' }}
                    </p>
                    <h1 x-ref="title"
                        class="w-full max-w-none text-pretty text-[clamp(2rem,8vw,2.5rem)] font-bold leading-[1.02] tracking-[-0.045em] text-[#14213a] sm:text-5xl md:text-[clamp(2.6rem,4vw,3.6rem)] lg:text-[clamp(3rem,4vw,4.5rem)] dark:text-[#f1f5f9]">
                        @if ($heroAccentOffset === false)
                            {{ $heroTitle }}
                        @else
                            {{ mb_substr($heroTitle, 0, $heroAccentOffset) }}<span
                                class="text-[#0f7a5f] dark:text-[#34d399]">{{ mb_substr($heroTitle, $heroAccentOffset) }}</span>
                        @endif
                    </h1>

                    <div x-ref="author" class="mt-5 flex w-full min-w-0 items-center gap-3">
                        <div class="h-px w-8 bg-emerald-600 dark:bg-emerald-400"></div>
                        <p
                            class="min-w-0 text-sm font-semibold tracking-wide text-[#4b5a70] sm:text-base dark:text-[#a3b8b0]">
                            {{ $this->about->author_home ?: 'Full-Stack Web Developer' }}
                        </p>
                    </div>

                    <p x-ref="subtitle"
                        class="mt-4 w-full max-w-none text-pretty text-base leading-7 text-[#4b5a70] sm:text-lg sm:leading-8 dark:text-[#a3b8b0]">
                        {{ $this->about->hero_subtitle }}
                    </p>

                    {{-- Boutons CTA modernes --}}
                    <div x-ref="buttons"
                        class="mt-8 flex flex-col items-stretch gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                        <div x-data="buttonAnimation">
                            <a href="{{ route('projects.index') }}" wire:navigate
                                class="group inline-flex min-h-11 w-full items-center justify-between gap-3 rounded-xs bg-emerald-700 py-1.5 pl-4 pr-1.5 text-sm font-semibold whitespace-nowrap text-white transition-colors hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 sm:w-auto dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                                <span data-text class="grow">{{ __('Découvrir mes projets') }}</span>
                                <div data-icon
                                    class="relative isolate grid size-8 shrink-0 place-items-center overflow-hidden rounded-xs bg-white/15 text-current">
                                    <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                                </div>
                            </a>
                        </div>

                        <div x-data="buttonAnimation">
                            <a href="{{ route('formations.index') }}" wire:navigate
                                class="group inline-flex min-h-11 w-full items-center justify-between gap-3 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] py-1.5 pl-4 pr-1.5 text-sm font-semibold whitespace-nowrap text-[#10231c] transition-colors hover:border-emerald-500/35 hover:text-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 sm:w-auto dark:border-white/[0.1] dark:bg-[#08120e] dark:text-white dark:hover:text-emerald-300">
                                <span data-text class="grow">{{ __('Explorer les formations') }}</span>
                                <div data-icon
                                    class="relative isolate grid size-8 shrink-0 place-items-center overflow-hidden rounded-xs bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                    <flux:icon.academic-cap class="size-4" aria-hidden="true" />
                                </div>
                            </a>
                        </div>
                    </div>

                    {{-- Liens sociaux horizontaux – label + flèche vers le bas (animation conservée) --}}
                    <div wire:cloak x-data="{}" class="block">
                        <div x-data="{}" x-init="$nextTick(() => {
                            if (!$refs.socialHeader || typeof gsap === 'undefined') return;
                            const tl = gsap.timeline();
                            if ($refs.social_1) tl.fromTo($refs.social_1, { autoAlpha: 0, y: -14 }, { autoAlpha: 1, y: 0, duration: 0.45, ease: 'circ.out' });
                            if ($refs.social_2) tl.fromTo($refs.social_2, { autoAlpha: 0, x: -12, y: 12 }, { autoAlpha: 1, x: 0, y: 0, duration: 0.45, ease: 'circ.out' }, '>-0.35');
                            if ($refs.social_3) tl.fromTo($refs.social_3, { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: 0.45, ease: 'circ.out' }, '>-0.35');
                            if ($refs.social_4) tl.fromTo($refs.social_4, { autoAlpha: 0, x: 12, y: 12 }, { autoAlpha: 1, x: 0, y: 0, duration: 0.45, ease: 'circ.out' }, '>-0.35');
                            if ($refs.social_5) tl.fromTo($refs.social_5, { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: 0.45, ease: 'circ.out' }, '>-0.35');
                            if ($refs.social_6) tl.fromTo($refs.social_6, { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: 0.45, ease: 'circ.out' }, '>-0.35');
                        })">
                            <ul x-ref="socialHeader"
                                class="my-8 flex items-center justify-center space-x-1 sm:space-x-1 md:justify-start">
                                @php
                                    $socials = [
                                        [
                                            'ref' => 'social_1',
                                            'url' => $settings->facebook_url ?? null,
                                            'label' => 'Facebook',
                                            'color' => 'hover:text-[#1877F2]',
                                            'svg' =>
                                                '<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>',
                                        ],
                                        [
                                            'ref' => 'social_2',
                                            'url' => $settings->instagram_url ?? null,
                                            'label' => 'Instagram',
                                            'color' => 'hover:text-[#E4405F]',
                                            'svg' =>
                                                '<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>',
                                        ],
                                        [
                                            'ref' => 'social_3',
                                            'url' => $settings->x_url ?? null,
                                            'label' => 'X',
                                            'color' => 'hover:text-black dark:hover:text-white',
                                            'svg' =>
                                                '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>',
                                        ],
                                        [
                                            'ref' => 'social_4',
                                            'url' => $settings->linkedin_url ?? null,
                                            'label' => 'LinkedIn',
                                            'color' => 'hover:text-[#0A66C2]',
                                            'svg' =>
                                                '<path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>',
                                        ],
                                        [
                                            'ref' => 'social_5',
                                            'url' => $settings->youtube_url ?? null,
                                            'label' => 'YouTube',
                                            'color' => 'hover:text-[#FF0000]',
                                            'svg' =>
                                                '<path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>',
                                        ],
                                        [
                                            'ref' => 'social_6',
                                            'url' => 'mailto:' . ($settings->email ?? ''),
                                            'label' => 'Email',
                                            'color' => 'hover:text-rose-500',
                                            'svg' =>
                                                '<path d="M12 12.713l-11.985-9.713h23.971l-11.986 9.713zm-5.425-1.822l-6.575-5.329v12.501l6.575-7.172zm10.85 0l6.575 7.172v-12.501l-6.575 5.329zm-1.557 1.261l-3.868 3.135-3.868-3.135-8.11 8.848h23.956l-8.11-8.848z"/>',
                                        ],
                                    ];
                                @endphp

                                @foreach ($socials as $social)
                                    @php
                                        $socialUrl = $social['url'];
                                        $socialScheme = is_string($socialUrl)
                                            ? strtolower(parse_url($socialUrl, PHP_URL_SCHEME) ?? '')
                                            : '';
                                        $isSafeSocialUrl = in_array($socialScheme, ['http', 'https'], true)
                                            ? filter_var($socialUrl, FILTER_VALIDATE_URL) !== false
                                            : $socialScheme === 'mailto' &&
                                                filter_var(substr($socialUrl, 7), FILTER_VALIDATE_EMAIL) !== false;
                                    @endphp
                                    @if ($isSafeSocialUrl)
                                        <li x-ref="{{ $social['ref'] }}"
                                            class="group relative flex flex-col items-center">
                                            <a href="{{ $social['url'] }}"
                                                @if ($socialScheme !== 'mailto') target="_blank" rel="noopener noreferrer" @endif
                                                class="flex h-10 w-10 items-center justify-center rounded-md border border-transparent text-zinc-600 transition-colors hover:border-zinc-300 hover:bg-white dark:text-zinc-300 dark:hover:border-zinc-700 dark:hover:bg-zinc-800/50 {{ $social['color'] }}"
                                                aria-label="{{ $social['label'] }}">
                                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                                    {!! $social['svg'] !!}
                                                </svg>
                                            </a>
                                            {{-- Label flottant --}}
                                            <div
                                                class="absolute top-full mt-2 flex flex-col items-center opacity-0 translate-y-1 transition-all duration-300 group-hover:opacity-100 group-hover:translate-y-0 pointer-events-none">
                                                <svg class="h-3 w-3 text-zinc-400 dark:text-zinc-500 rotate-180"
                                                    fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                    stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M19 9l-7 7-7-7" />
                                                </svg>
                                                <span
                                                    class="mt-0.5 rounded-md bg-white px-2 py-1 text-xs font-medium text-zinc-800 shadow-sm dark:bg-zinc-800 dark:text-zinc-200">
                                                    {{ $social['label'] }}
                                                </span>
                                            </div>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div x-ref="decoLine" class="mt-6 h-0.5 w-0 bg-linear-to-r from-emerald-500 to-transparent">
                    </div>
                </div>
            </div>

            <div
                class="relative flex min-w-0 w-full items-center justify-center px-5 pb-12 sm:px-8 md:px-3 md:py-8 lg:px-5 lg:py-16">
                <div
                    class="home-hero-visual-stage relative isolate mx-auto flex w-full max-w-xl items-center justify-center">
                    <x-index-hero-visual type="home" class="home-hero-art relative z-10 w-full" />
                </div>
            </div>
        </div>

        <div class="home-hero-benefits mx-auto w-full max-w-7xl px-5 pb-10 sm:px-8 sm:pb-12 lg:px-5 xl:pb-14">
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 xl:gap-4"
                aria-label="{{ __('Votre parcours avec GauDev') }}">
                <li
                    class="flex min-w-0 items-start gap-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <span
                        class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.code-bracket class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 pt-0.5">
                        <h2 class="text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ __('Projets concrets') }}</h2>
                        <p class="mt-1.5 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ __('Des réalisations à explorer, de l’interface à l’API.') }}</p>
                    </div>
                </li>
                <li
                    class="flex min-w-0 items-start gap-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e]">
                    <span
                        class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.academic-cap class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 pt-0.5">
                        <h2 class="text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ __('Parcours guidés') }}</h2>
                        <p class="mt-1.5 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ __('Une progression claire, étape par étape.') }}</p>
                    </div>
                </li>
                <li
                    class="flex min-w-0 items-start gap-4 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#08120e] sm:col-span-2 sm:w-[calc(50%_-_0.375rem)] sm:justify-self-center xl:col-span-1 xl:w-full">
                    <span
                        class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <flux:icon.chat-bubble-left-right class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 pt-0.5">
                        <h2 class="text-lg font-semibold tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ __('Retours de formateur') }}</h2>
                        <p class="mt-1.5 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">
                            {{ __('Des conseils sur votre propre code.') }}</p>
                    </div>
                </li>
            </ul>
        </div>
    </section>

    {{-- ========== SERVICES ========== --}}
    @if ($this->stats['services'] > 0)
        <livewire:service.service />
    @endif

    {{-- ========== PROJECTS ========== --}}
    @if ($this->stats['projects'] > 0)
        <livewire:projects.projects />
    @endif

    {{-- ========== FORMATIONS ========== --}}
    @php $formationCount = \App\Models\Formation::published()->count(); @endphp
    @if ($formationCount > 0)
        <livewire:formation />
    @endif

    {{-- ========== Blog ========== --}}
    @if ($this->stats['posts'] > 0)
        <livewire:blog.blog />
    @endif

    {{-- ========== COMMUNAUTÉ CAMPUS ========== --}}
    @if ($this->publicCampusGroups !== [])
    <section aria-labelledby="home-community-title" class="bg-[#fafaf8] py-16 sm:py-20 dark:bg-[#050d0b]">
        <div class="mx-auto max-w-6xl px-6 sm:px-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
                <div class="min-w-0 flex-1">
                    <p
                        class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">
                        {{ __('Communauté GauDev') }}</p>
                    <h2
                        id="home-community-title"
                        class="mt-2.5 text-balance text-3xl font-medium tracking-tight text-[#17201c] sm:text-[38px] dark:text-white">
                        {{ __('Apprendre ensemble, progresser ensemble') }}</h2>
                    <p class="mt-3 max-w-3xl text-base leading-7 text-[#5f6b65] dark:text-[#a4b9b1]">
                        {{ __('Rejoignez des groupes publics, échangez autour de vos projets et retrouvez les annonces et événements de votre communauté.') }}
                    </p>
                </div>
                <a href="{{ route('community') }}" wire:navigate
                    class="inline-flex min-h-11 w-fit shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-full border border-[#e3e7e4] bg-white px-5 text-sm font-semibold text-[#17201c] transition-colors hover:border-emerald-700/50 hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-emerald-700 motion-reduce:transition-none dark:border-white/15 dark:bg-[#0c1815] dark:text-white dark:hover:bg-emerald-950/40 dark:focus-visible:outline-emerald-300">
                    <span>{{ __('Explorer la communauté') }}</span>
                    <flux:icon.arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                </a>
            </div>

            @if ($this->publicCampusGroups !== [])
                @php
                    $communityVisuals = [
                        ['cover' => 'bg-[#e6f6ee] text-[#0b7a48]', 'avatar' => 'bg-[#0b7a48]'],
                        ['cover' => 'bg-[#e9eefc] text-[#2447b8]', 'avatar' => 'bg-[#2447b8]'],
                        ['cover' => 'bg-[#f1ebfb] text-[#6b3fb0]', 'avatar' => 'bg-[#6b3fb0]'],
                    ];
                @endphp
                <ul class="mt-10 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($this->publicCampusGroups as $group)
                        @php
                            $visual = $communityVisuals[$loop->index % count($communityVisuals)];
                        @endphp
                        <li wire:key="home-campus-group-{{ $group['id'] }}" class="flex min-w-0">
                            <a href="{{ route('dashboard.community.groups.show', ['group' => $group['id']]) }}"
                                wire:navigate
                                class="group relative isolate flex flex-1 flex-col overflow-hidden rounded-sm border border-[#e9ece9] bg-white px-6 pb-6 text-[#17201c] transition-colors duration-200 hover:border-emerald-600/40 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-[-4px] focus-visible:outline-emerald-700 motion-reduce:transition-none dark:border-white/10 dark:bg-[#0c1815] dark:text-white dark:hover:border-emerald-400/40 dark:hover:bg-[#0f1f1b] dark:focus-visible:outline-emerald-300">
                                <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 z-10 h-px bg-gradient-to-r from-transparent via-emerald-500/75 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100 group-focus-visible:opacity-100 motion-reduce:transition-none"></div>
                                <div class="-mx-6 relative z-0 aspect-video overflow-hidden {{ $visual['cover'] }}">
                                    @if (filled($group['cover_path']))
                                        <img
                                            src="{{ route('campus.groups.assets', ['group' => $group['id'], 'asset' => 'cover']) }}"
                                            alt="" loading="lazy" decoding="async"
                                            class="size-full object-contain {{ $group['cover_position_class'] }}">
                                    @else
                                        <div aria-hidden="true" class="absolute inset-0 overflow-hidden">
                                            <span
                                                class="absolute -right-8 -top-8 size-44 rounded-full border border-current opacity-25"></span>
                                            <span
                                                class="absolute right-8 top-8 size-28 rounded-full border border-dashed border-current opacity-40"></span>
                                            <span
                                                class="absolute inset-0 bg-[linear-gradient(135deg,transparent_35%,rgba(255,255,255,0.38)_100%)]"></span>
                                        </div>
                                    @endif
                                </div>

                                <div class="relative z-10 flex flex-1 flex-col items-start gap-3">
                                    <span
                                        class="relative z-10 -mt-12 grid size-[68px] shrink-0 place-items-center overflow-hidden rounded-full border-4 border-white {{ filled($group['avatar_path']) ? '' : $visual['avatar'] }} text-white dark:border-[#0c1815]">
                                        @if (filled($group['avatar_path']))
                                            <img
                                                src="{{ route('campus.groups.assets', ['group' => $group['id'], 'asset' => 'avatar']) }}"
                                                alt="" loading="lazy" decoding="async" class="size-full object-cover">
                                        @else
                                            <span aria-hidden="true">
                                                @if ($loop->index % 3 === 0)
                                                    <svg class="size-6" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.5">
                                                        <circle cx="12" cy="12" r="9" />
                                                        <path d="m15.5 8.5-2 5-5 2 2-5z" />
                                                    </svg>
                                                @elseif ($loop->index % 3 === 1)
                                                    <svg class="size-6" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.5">
                                                        <path d="m8 7-5 5 5 5M16 7l5 5-5 5" />
                                                    </svg>
                                                @else
                                                    <svg class="size-6" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.5">
                                                        <rect x="3" y="7" width="18" height="13" rx="2" />
                                                        <path d="M9 7V4h6v3" />
                                                    </svg>
                                                @endif
                                            </span>
                                        @endif
                                    </span>

                                    <span
                                        class="inline-flex items-center gap-1.5 text-xs font-medium text-[#5f6b65] dark:text-[#a4b9b1]">
                                        <flux:icon.users class="size-4" aria-hidden="true" />
                                        {{ number_format($group['active_members_count']) }}
                                        {{ $group['active_members_count'] === 1 ? __('membre') : __('membres') }}
                                    </span>
                                    <h3
                                        class="line-clamp-2 text-xl font-medium leading-7 tracking-tight text-[#17201c] transition-colors duration-200 group-hover:text-emerald-800 group-focus-visible:text-emerald-800 motion-reduce:transition-none dark:text-white dark:group-hover:text-emerald-300 dark:group-focus-visible:text-emerald-300">
                                        {{ $group['name'] }}</h3>
                                    <p
                                        class="line-clamp-2 min-h-10 text-sm leading-6 text-[#5f6b65] dark:text-[#a4b9b1]">
                                        {{ filled($group['description']) ? $group['description'] : __('Un espace public pour échanger, s’entraider et avancer ensemble.') }}
                                    </p>
                                    <div
                                        class="mt-auto flex w-full items-center justify-between gap-3 border-t border-[#e9ece9] pt-4 text-sm text-[#5f6b65] dark:border-white/10 dark:text-[#a4b9b1]">
                                        @if ($group['active_members_count'] === 0 && $group['posts_count'] === 0)
                                            <span>{{ __('Soyez parmi les premiers') }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5">
                                                <flux:icon.chat-bubble-left-right class="size-4" aria-hidden="true" />
                                                {{ number_format($group['posts_count']) }}
                                                {{ $group['posts_count'] === 1 ? __('discussion') : __('discussions') }}
                                            </span>
                                        @endif
                                        <span
                                            class="inline-flex shrink-0 items-center gap-1 font-semibold text-[#17664a] dark:text-emerald-300">{{ __('Découvrir') }}<flux:icon.arrow-right
                                                class="size-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-focus-visible:translate-x-0.5 motion-reduce:transform-none motion-reduce:transition-none" aria-hidden="true" /></span>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div
                    class="mt-8 flex flex-col gap-4 rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="flex items-start gap-3">
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-xs bg-emerald-500/12 text-emerald-800 dark:text-emerald-300"><flux:icon.user-group
                                class="size-5" aria-hidden="true" /></span>
                        <div>
                            <h3 class="font-semibold text-[#10231c] dark:text-white">
                                {{ __('La communauté vous attend') }}</h3>
                            <p class="mt-1 text-sm leading-6 text-[#566b62] dark:text-[#a4b9b1]">
                                {{ __('Explorez les discussions et retrouvez les groupes publics disponibles.') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('community') }}" wire:navigate
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xs bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">{{ __('Ouvrir la communauté') }}<flux:icon.arrow-up-right
                            class="size-4" aria-hidden="true" /></a>
                </div>
            @endif
        </div>
    </section>
    @endif

    {{-- ========== TESTIMONIALS ========== --}}
    @if ($this->stats['testimonials'] > 0)
        <livewire:testimonials.testimonials />
    @endif

    <section class="relative isolate overflow-hidden bg-white py-12 sm:py-16 dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <div
                class="absolute inset-0 opacity-40 [background-image:radial-gradient(rgba(16,185,129,0.12)_1px,transparent_1px)] [background-size:28px_28px] [mask-image:linear-gradient(to_bottom,black,transparent_90%)] dark:opacity-25">
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div
                class="home-contact-cta relative isolate overflow-hidden rounded-sm border border-emerald-500/20 bg-gradient-to-br from-[#081f18] via-[#0b2a20] to-[#061812] px-6 py-10 text-white sm:px-10 sm:py-12 lg:px-12 lg:py-14">
                {{-- Modern subtle blueprint & glow background --}}
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
                    <div
                        class="absolute inset-0 opacity-30 [background-image:linear-gradient(to_right,rgba(52,211,153,0.18)_1px,transparent_1px),linear-gradient(to_bottom,rgba(52,211,153,0.18)_1px,transparent_1px)] [background-size:36px_36px] [mask-image:radial-gradient(ellipse_at_top_right,black_10%,transparent_75%)]">
                    </div>
                    <div class="absolute -right-24 -top-24 size-80 rounded-full bg-emerald-400/20 blur-3xl"></div>
                    <div class="absolute -bottom-28 left-1/4 size-72 rounded-full bg-teal-400/15 blur-3xl"></div>
                    <div class="absolute -right-12 -bottom-16 size-64 rounded-full border border-emerald-300/15"></div>
                    <div class="absolute -right-2 -bottom-6 size-44 rounded-full border border-emerald-300/15"></div>
                </div>

                <div class="relative flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0 max-w-xl">
                        <p
                            class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-400/25 bg-emerald-400/10 px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-300">
                            <flux:icon.sparkles class="size-3.5 shrink-0" aria-hidden="true" />
                            {{ __('Un projet en tête ?') }}
                        </p>
                        <h2
                            class="mt-4 text-balance text-3xl font-bold tracking-tight text-white sm:text-4xl lg:text-[2.6rem]">
                            {{ __('Parlons-en.') }}
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-emerald-100/80 sm:text-base">
                            {{ __('Décrivez votre besoin, nous trouverons ensemble la meilleure approche pour le réaliser.') }}
                        </p>
                        <div
                            class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-emerald-200/80">
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.check-circle class="size-4 text-emerald-400" aria-hidden="true" />
                                {{ __('Réponse rapide') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <flux:icon.shield-check class="size-4 text-emerald-400" aria-hidden="true" />
                                {{ __('Accompagnement sur mesure') }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="flex shrink-0 flex-col gap-2.5 sm:flex-row sm:flex-wrap lg:flex-nowrap lg:items-center">
                        <a href="{{ route('work-with-us') }}" wire:navigate
                            class="inline-flex h-11 items-center justify-center gap-2 whitespace-nowrap rounded-xs bg-emerald-500 px-5 text-sm font-semibold text-[#04120c] transition-colors hover:bg-emerald-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-300">
                            <span>{{ __('Travaillons ensemble') }}</span>
                            <flux:icon.arrow-right class="size-4 shrink-0" aria-hidden="true" />
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate
                            class="inline-flex h-11 items-center justify-center gap-2 whitespace-nowrap rounded-xs border border-white/20 bg-white/[0.06] px-4 text-sm font-semibold text-white transition-colors hover:border-emerald-300/45 hover:bg-white/[0.12]">
                            <flux:icon.envelope class="size-4 shrink-0 text-emerald-300" aria-hidden="true" />
                            <span>{{ __('Me contacter') }}</span>
                        </a>
                        <a href="{{ route('projects.index') }}" wire:navigate
                            class="inline-flex h-11 items-center justify-center gap-1.5 whitespace-nowrap rounded-xs px-3 text-sm font-semibold text-emerald-200 transition-colors hover:bg-white/[0.06] hover:text-white">
                            <span>{{ __('Découvrir mes projets') }}</span>
                            <flux:icon.arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
