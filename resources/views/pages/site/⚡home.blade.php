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
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
    public function publicCampusGroups(): EloquentCollection
    {
        return CampusGroup::query()
            ->where('visibility', CampusGroup::VISIBILITY_PUBLIC)
            ->where('is_active', true)
            ->withCount(['activeMembers', 'posts'])
            ->latest('created_at')
            ->limit(3)
            ->get();
    }

    #[Computed]
    public function stats()
    {
        return Cache::remember(
            'home_stats',
            7200,
            fn() => [
                'projects' => Project::active()->count(),
                'posts' => Post::published()->count(),
                'testimonials' => Testimonial::active()->count(),
                'services' => Service::active()->count(),
            ],
        );
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $view->title('Accueil');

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
            'seoDescription' => 'Gauthier Lobanga – Développeur Web Full‑Stack chez GauDev, spécialisé en Laravel, TALL stack (Tailwind CSS, Alpine.js, Livewire, Laravel), React et Inertia.js. Bienvenue sur GauDev.',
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

<div class="home-experience gaudev-shared-design bg-white text-zinc-700 dark:bg-zinc-950 dark:text-zinc-300">

    {{-- ========== HERO ACCUEIL UNIFIÉ – Plus de duplication, animations OK ========== --}}
    <section
        class="home-hero relative isolate overflow-hidden bg-[#f4faf7] text-slate-900 dark:bg-[#06100d] dark:text-slate-100">
        @php
            $settings = $this->settings;
            $heroTitle = filled($this->about->hero_title)
                ? trim($this->about->hero_title)
                : 'Je construis le web moderne et je vous apprends à le maîtriser';
            $heroAccent = 'je vous apprends à le maîtriser';
            $heroAccentOffset = mb_stripos($heroTitle, $heroAccent);
            $formationBrand = filled($this->about->formation_banner_brand)
                ? $this->about->formation_banner_brand
                : 'Gaudev Academy';
            $formationBrandLogo = $this->about->imageUrl($this->about->formation_banner_logo);
        @endphp

        <div aria-hidden="true"
            class="home-ambient-wash pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_14%_18%,rgba(16,185,129,.12),transparent_36%),radial-gradient(ellipse_at_84%_78%,rgba(20,184,166,.10),transparent_38%)] dark:bg-[radial-gradient(ellipse_at_14%_18%,rgba(16,185,129,.16),transparent_36%),radial-gradient(ellipse_at_84%_78%,rgba(20,184,166,.12),transparent_38%)]">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute inset-0 opacity-50 bg-[linear-gradient(rgba(15,23,42,.055)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.055)_1px,transparent_1px)] bg-size-[48px_48px] dark:opacity-25 dark:bg-[linear-gradient(rgba(148,163,184,.11)_1px,transparent_1px),linear-gradient(90deg,rgba(148,163,184,.11)_1px,transparent_1px)]">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-24 top-10 hidden aspect-square w-136 rounded-full border border-emerald-900/10 dark:border-emerald-100/10 lg:block">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-8 top-28 hidden aspect-square w-[24rem] rounded-full border border-emerald-900/10 dark:border-emerald-100/10 lg:block">
        </div>
        <div class="relative mx-auto flex max-w-8xl flex-col lg:min-h-190 lg:flex-row">
            {{-- Texte --}}
            <div
                class="flex w-full items-center justify-center px-5 py-14 sm:px-8 lg:order-1 lg:w-[50%] lg:justify-start lg:px-14 lg:py-20">
                <div class="w-full max-w-2xl">
                    <p
                        class="mb-6 inline-flex items-center gap-2.5 rounded-full border border-emerald-900/10 bg-white/85 px-4 py-2 text-sm font-semibold tracking-tight text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                        <flux:icon.code-bracket class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300"
                            aria-hidden="true" />
                        {{ $this->about->hero_badge ?: 'GauDev · Développement web & formations' }}
                    </p>
                    <h1 x-ref="title"
                        class="max-w-[12ch] text-balance text-4xl font-semibold leading-[1.04] tracking-[-0.045em] text-slate-950 sm:text-5xl lg:text-[clamp(3.5rem,5vw,5.25rem)] dark:text-white">
                        @if ($heroAccentOffset === false)
                            {{ $heroTitle }}
                        @else
                            {{ mb_substr($heroTitle, 0, $heroAccentOffset) }}<span
                                class="text-emerald-700 dark:text-emerald-400">{{ mb_substr($heroTitle, $heroAccentOffset) }}</span>
                        @endif
                    </h1>

                    <div x-ref="author" class="mt-5 flex items-center gap-3">
                        <div class="h-px w-8 bg-emerald-600 dark:bg-emerald-400"></div>
                        <p
                            class="text-sm font-semibold tracking-wide text-emerald-800 sm:text-base dark:text-emerald-300">
                            {{ $this->about->author_home ?: 'Full-Stack Web Developer' }}
                        </p>
                    </div>

                    <p x-ref="subtitle"
                        class="mt-5 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">
                        {{ $this->about->hero_subtitle }}
                    </p>

                    {{-- Boutons CTA modernes – Thème Emerald / Slate --}}
                    <div x-ref="buttons" class="mt-8 flex flex-col items-stretch gap-3 sm:flex-row sm:items-center">
                        {{-- Bouton Découvrir mes projets --}}
                        <div x-data="buttonAnimation"
                            class="rounded-xl bg-emerald-600 shadow-sm shadow-emerald-500/20 dark:bg-emerald-500">
                            <a href="{{ route('projects.index') }}" wire:navigate
                                class="group inline-flex min-h-12 w-full items-center justify-between gap-3 rounded-xl bg-emerald-700 py-1.5 pl-5 pr-1.5 font-semibold whitespace-nowrap text-white transition-colors hover:bg-emerald-800 focus:outline-none focus-visible:ring focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:bg-emerald-500 dark:hover:bg-emerald-600 dark:focus-visible:ring-offset-zinc-950">
                                <span data-text class="grow">{{ __('Découvrir mes projets') }}</span>
                                <div data-icon
                                    class="relative isolate grid size-9 shrink-0 place-items-center overflow-hidden rounded-lg bg-white text-emerald-700 dark:bg-zinc-800 dark:text-emerald-300">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.25" viewBox="0 0 28 22"
                                        fill="none">
                                        <path class="fill-current"
                                            d="M1 10H5.96046e-08V12H1V10ZM27 12C27.5523 12 28 11.5523 28 11C28 10.4477 27.5523 10 27 10V12ZM18 1V5.96046e-08H16V1H18ZM26.4207 11.7774C26.9055 12.0419 27.5129 11.8632 27.7774 11.3783C28.0419 10.8935 27.8632 10.286 27.3783 10.0216L26.4207 11.7774ZM15.9999 20.8995V21.8995H17.9999V20.8995H15.9999ZM1 12H26.8994V10H1V12ZM26.8994 12H27V10H26.8994V12ZM16 1C16 2.47241 16.7953 3.87873 17.7716 5.0769C18.7678 6.29956 20.0716 7.44977 21.3383 8.42854C22.6109 9.41186 23.8784 10.2469 24.825 10.835C25.2993 11.1295 25.6952 11.3635 25.9738 11.5245C26.1131 11.605 26.2233 11.6674 26.2993 11.71C26.3374 11.7314 26.3669 11.7478 26.3873 11.7591C26.3975 11.7647 26.4055 11.7691 26.411 11.7721C26.4138 11.7737 26.416 11.7749 26.4176 11.7758C26.4184 11.7762 26.4191 11.7765 26.4196 11.7768C26.4199 11.777 26.4201 11.7771 26.4202 11.7772C26.4205 11.7773 26.4207 11.7774 26.8995 10.8995C27.3783 10.0216 27.3784 10.0217 27.3785 10.0217C27.3785 10.0217 27.3785 10.0217 27.3785 10.0217C27.3784 10.0216 27.3781 10.0215 27.3777 10.0213C27.3769 10.0208 27.3756 10.0201 27.3736 10.019C27.3697 10.0168 27.3634 10.0134 27.3549 10.0087C27.3378 9.99926 27.3118 9.98479 27.2773 9.96547C27.2084 9.92682 27.1058 9.86878 26.9745 9.79288C26.7117 9.64102 26.3342 9.41799 25.8804 9.13606C24.9708 8.57104 23.7635 7.77501 22.5612 6.84596C21.353 5.91235 20.182 4.86894 19.322 3.81356C18.4422 2.73371 18 1.77759 18 1H16ZM26.8994 11C26.5248 10.0728 26.5245 10.0729 26.5242 10.0731C26.524 10.0731 26.5237 10.0733 26.5234 10.0734C26.5228 10.0736 26.522 10.0739 26.5211 10.0743C26.5193 10.0751 26.5169 10.076 26.5138 10.0773C26.5078 10.0797 26.4994 10.0832 26.4888 10.0876C26.4674 10.0964 26.4369 10.1091 26.3979 10.1257C26.3199 10.1587 26.2077 10.2071 26.0662 10.2703C25.7834 10.3967 25.3826 10.5825 24.903 10.824C23.9463 11.3055 22.6639 12.0142 21.3751 12.919C20.0914 13.8201 18.7665 14.94 17.7546 16.2535C16.7415 17.5685 15.9999 19.1342 15.9999 20.8995H17.9999C17.9999 19.715 18.4958 18.5685 19.3389 17.4742C20.1831 16.3784 21.333 15.3922 22.5242 14.5559C23.7103 13.7232 24.9028 13.0632 25.8022 12.6104C26.2507 12.3846 26.6233 12.2119 26.8818 12.0965C27.011 12.0388 27.1115 11.9955 27.1785 11.967C27.212 11.9528 27.2371 11.9424 27.2533 11.9357C27.2613 11.9324 27.2671 11.93 27.2706 11.9286C27.2724 11.9279 27.2735 11.9274 27.2741 11.9271C27.2744 11.927 27.2745 11.927 27.2745 11.927C27.2745 11.927 27.2744 11.927 27.2744 11.927C27.2742 11.9271 27.274 11.9272 26.8994 11Z" />
                                    </svg>
                                </div>
                            </a>
                        </div>

                        {{-- Bouton En savoir plus --}}
                        <div x-data="buttonAnimation"
                            class="rounded-xl border border-slate-300/80 bg-white/80 transition-colors hover:border-emerald-500 hover:bg-emerald-50 dark:border-white/15 dark:bg-white/5 dark:hover:border-emerald-300/50 dark:hover:bg-white/10">
                            <a href="{{ route('formations.index') }}" wire:navigate
                                class="group inline-flex min-h-12 w-full items-center justify-between gap-3 rounded-xl bg-transparent py-1.5 pl-5 pr-1.5 font-semibold whitespace-nowrap text-slate-800 transition-colors hover:text-emerald-800 focus:outline-none focus-visible:ring focus-visible:ring-emerald-500 dark:text-white dark:hover:text-emerald-200 dark:focus-visible:ring-emerald-400">
                                <span data-text class="grow">{{ __('Explorer les formations') }}</span>
                                <div data-icon
                                    class="relative isolate grid size-9 shrink-0 place-items-center overflow-hidden rounded-lg bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-white">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.25" viewBox="0 0 28 22"
                                        fill="none">
                                        <path class="fill-current"
                                            d="M1 10H5.96046e-08V12H1V10ZM27 12C27.5523 12 28 11.5523 28 11C28 10.4477 27.5523 10 27 10V12ZM18 1V5.96046e-08H16V1H18ZM26.4207 11.7774C26.9055 12.0419 27.5129 11.8632 27.7774 11.3783C28.0419 10.8935 27.8632 10.286 27.3783 10.0216L26.4207 11.7774ZM15.9999 20.8995V21.8995H17.9999V20.8995H15.9999ZM1 12H26.8994V10H1V12ZM26.8994 12H27V10H26.8994V12ZM16 1C16 2.47241 16.7953 3.87873 17.7716 5.0769C18.7678 6.29956 20.0716 7.44977 21.3383 8.42854C22.6109 9.41186 23.8784 10.2469 24.825 10.835C25.2993 11.1295 25.6952 11.3635 25.9738 11.5245C26.1131 11.605 26.2233 11.6674 26.2993 11.71C26.3374 11.7314 26.3669 11.7478 26.3873 11.7591C26.3975 11.7647 26.4055 11.7691 26.411 11.7721C26.4138 11.7737 26.416 11.7749 26.4176 11.7758C26.4184 11.7762 26.4191 11.7765 26.4196 11.7768C26.4199 11.777 26.4201 11.7771 26.4202 11.7772C26.4205 11.7773 26.4207 11.7774 26.8995 10.8995C27.3783 10.0216 27.3784 10.0217 27.3785 10.0217C27.3785 10.0217 27.3785 10.0217 27.3785 10.0217C27.3784 10.0216 27.3781 10.0215 27.3777 10.0213C27.3769 10.0208 27.3756 10.0201 27.3736 10.019C27.3697 10.0168 27.3634 10.0134 27.3549 10.0087C27.3378 9.99926 27.3118 9.98479 27.2773 9.96547C27.2084 9.92682 27.1058 9.86878 26.9745 9.79288C26.7117 9.64102 26.3342 9.41799 25.8804 9.13606C24.9708 8.57104 23.7635 7.77501 22.5612 6.84596C21.353 5.91235 20.182 4.86894 19.322 3.81356C18.4422 2.73371 18 1.77759 18 1H16ZM26.8994 11C26.5248 10.0728 26.5245 10.0729 26.5242 10.0731C26.524 10.0731 26.5237 10.0733 26.5234 10.0734C26.5228 10.0736 26.522 10.0739 26.5211 10.0743C26.5193 10.0751 26.5169 10.076 26.5138 10.0773C26.5078 10.0797 26.4994 10.0832 26.4888 10.0876C26.4674 10.0964 26.4369 10.1091 26.3979 10.1257C26.3199 10.1587 26.2077 10.2071 26.0662 10.2703C25.7834 10.3967 25.3826 10.5825 24.903 10.824C23.9463 11.3055 22.6639 12.0142 21.3751 12.919C20.0914 13.8201 18.7665 14.94 17.7546 16.2535C16.7415 17.5685 15.9999 19.1342 15.9999 20.8995H17.9999C17.9999 19.715 18.4958 18.5685 19.3389 17.4742C20.1831 16.3784 21.333 15.3922 22.5242 14.5559C23.7103 13.7232 24.9028 13.0632 25.8022 12.6104C26.2507 12.3846 26.6233 12.2119 26.8818 12.0965C27.011 12.0388 27.1115 11.9955 27.1785 11.967C27.212 11.9528 27.2371 11.9424 27.2533 11.9357C27.2613 11.9324 27.2671 11.93 27.2706 11.9286C27.2724 11.9279 27.2735 11.9274 27.2741 11.9271C27.2744 11.927 27.2745 11.927 27.2745 11.927C27.2745 11.927 27.2744 11.927 27.2744 11.927C27.2742 11.9271 27.274 11.9272 26.8994 11Z" />
                                    </svg>
                                </div>
                            </a>
                        </div>
                    </div>

                    <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-xs font-medium text-slate-600 dark:text-slate-300"
                        aria-label="{{ __('Votre parcours avec GauDev') }}">
                        <li class="inline-flex items-center gap-1.5"><flux:icon.check-circle
                                class="size-4 text-emerald-700 dark:text-emerald-400"
                                aria-hidden="true" />{{ __('Projets concrets') }}</li>
                        <li class="inline-flex items-center gap-1.5"><flux:icon.check-circle
                                class="size-4 text-emerald-700 dark:text-emerald-400"
                                aria-hidden="true" />{{ __('Parcours guidés') }}</li>
                        <li class="inline-flex items-center gap-1.5"><flux:icon.check-circle
                                class="size-4 text-emerald-700 dark:text-emerald-400"
                                aria-hidden="true" />{{ __('Retours de formateur') }}</li>
                    </ul>

                    {{-- Liens sociaux horizontaux – label + flèche vers le bas (animation conservée) --}}
                    <div wire:cloak x-data="{}" class="block">
                        <div x-data="{}" x-init="$nextTick(() => {
                            if (!$refs.socialHeader) return;
                            const tl = gsap.timeline({
                                scrollTrigger: { trigger: $refs.socialHeader, start: 'top bottom-=150px' },
                            });
                            if ($refs.social_1) tl.fromTo($refs.social_1, { autoAlpha: 0, y: -20 }, { autoAlpha: 1, y: 0, duration: 0.6, ease: 'circ.out' });
                            if ($refs.social_2) tl.fromTo($refs.social_2, { autoAlpha: 0, x: -20, y: 20 }, { autoAlpha: 1, x: 0, y: 0, duration: 0.6, ease: 'circ.out' }, '>-0.5');
                            if ($refs.social_3) tl.fromTo($refs.social_3, { autoAlpha: 0, y: 20 }, { autoAlpha: 1, y: 0, duration: 0.6, ease: 'circ.out' }, '>-0.5');
                            if ($refs.social_4) tl.fromTo($refs.social_4, { autoAlpha: 0, x: 20, y: 20 }, { autoAlpha: 1, x: 0, y: 0, duration: 0.6, ease: 'circ.out' }, '>-0.5');
                            if ($refs.social_5) tl.fromTo($refs.social_5, { autoAlpha: 0, y: 20 }, { autoAlpha: 1, y: 0, duration: 0.6, ease: 'circ.out' }, '>-0.5');
                            if ($refs.social_6) tl.fromTo($refs.social_6, { autoAlpha: 0, y: 20 }, { autoAlpha: 1, y: 0, duration: 0.6, ease: 'circ.out' }, '>-0.5');
                        })">
                            <ul x-ref="socialHeader"
                                class="flex items-center my-8 space-x-1 sm:space-x-1 justify-center lg:justify-start">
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
                class="relative order-2 flex w-full items-center justify-center px-5 pb-14 sm:px-8 lg:order-2 lg:w-[50%] lg:justify-center lg:px-10 lg:py-16">
                <div class="relative isolate mx-auto aspect-[1.04/1] w-full max-w-160">
                    <div aria-hidden="true"
                        class="absolute inset-[5%] rounded-full border border-emerald-900/10 dark:border-emerald-100/10">
                    </div>
                    <div aria-hidden="true"
                        class="absolute inset-[14%] rounded-full border border-emerald-700/10 dark:border-emerald-100/10">
                    </div>
                    <div aria-hidden="true"
                        class="absolute inset-[20%] rounded-full bg-emerald-500/10 blur-3xl dark:bg-emerald-400/10">
                    </div>

                    <div
                        class="absolute left-[2%] top-[19%] z-10 w-[88%] overflow-hidden rounded-2xl border border-emerald-950/10 bg-white shadow-[0_28px_80px_-36px_rgba(15,23,42,.28)] dark:border-white/10 dark:bg-[#0b1713] dark:shadow-[0_28px_80px_-36px_rgba(0,0,0,.8)]">
                        <div
                            class="flex h-12 items-center gap-2 border-b border-slate-200/80 bg-slate-50/90 px-4 dark:border-white/10 dark:bg-white/[0.035]">
                            <span class="size-2.5 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                            <span class="size-2.5 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                            <flux:icon.sparkles class="size-3.5 text-emerald-400" aria-hidden="true" />
                            <span
                                class="ml-3 font-mono text-xs tracking-wide text-slate-500 dark:text-slate-400">GauDev.php</span>
                        </div>
                        <div class="overflow-hidden px-4 py-5 sm:px-7 sm:py-7">
                            <pre class="overflow-hidden font-mono text-[11px] leading-[1.9] text-slate-600 sm:text-sm dark:text-slate-300"><span class="text-slate-400 dark:text-slate-500">01</span>  <span class="text-violet-700 dark:text-violet-300">&lt;?php</span>
<span class="text-slate-400 dark:text-slate-500">02</span>
<span class="text-slate-400 dark:text-slate-500">03</span>  <span class="text-emerald-700 dark:text-emerald-400">class</span> <span class="text-sky-700 dark:text-sky-300">GauDev</span> <span class="text-emerald-700 dark:text-emerald-400">extends</span> Component
<span class="text-slate-400 dark:text-slate-500">04</span>  {
<span class="text-slate-400 dark:text-slate-500">05</span>      <span class="text-emerald-700 dark:text-emerald-400">public array</span> $stack = [
<span class="text-slate-400 dark:text-slate-500">06</span>          <span class="text-amber-700 dark:text-amber-300">'Laravel'</span>, <span class="text-amber-700 dark:text-amber-300">'Livewire'</span>,
<span class="text-slate-400 dark:text-slate-500">07</span>          <span class="text-amber-700 dark:text-amber-300">'Tailwind CSS'</span>, <span class="text-amber-700 dark:text-amber-300">'Alpine.js'</span>,
<span class="text-slate-400 dark:text-slate-500">08</span>      ];
<span class="text-slate-400 dark:text-slate-500">09</span>
<span class="text-slate-400 dark:text-slate-500">10</span>      <span class="text-emerald-700 dark:text-emerald-400">public function</span> <span class="text-sky-700 dark:text-sky-300">build</span>()
<span class="text-slate-400 dark:text-slate-500">11</span>      {
<span class="text-slate-400 dark:text-slate-500">12</span>          <span class="text-violet-700 dark:text-violet-300">return</span> view(<span class="text-amber-700 dark:text-amber-300">'home'</span>);
<span class="text-slate-400 dark:text-slate-500">13</span>      }
<span class="text-slate-400 dark:text-slate-500">14</span>  }</pre>
                        </div>
                    </div>

                    <div
                        class="absolute right-0 top-[7%] z-20 flex w-[72%] items-center gap-3 rounded-2xl border border-emerald-950/10 bg-white/95 p-3 shadow-lg shadow-slate-900/10 backdrop-blur sm:p-4 dark:border-white/10 dark:bg-[#0d1a15]/95 dark:shadow-black/30">
                        <span
                            class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl border border-emerald-700/15 bg-emerald-600/10 p-1.5 text-emerald-700 dark:border-emerald-300/15 dark:bg-emerald-400/10 dark:text-emerald-300">
                            @if (filled($formationBrandLogo))
                                <img src="{{ $formationBrandLogo }}" alt=""
                                    class="max-h-full max-w-full object-contain" loading="eager" />
                            @else
                                <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                        d="m3 8 9-5 9 5-9 5-9-5Zm3.5 2.2v5.1c0 .7 2.5 2.7 5.5 2.7s5.5-2 5.5-2.7v-5.1M21 8v6" />
                                </svg>
                            @endif
                        </span>
                        <span class="min-w-0">
                            <span
                                class="block font-mono text-2xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Formation') }}</span>
                            <span
                                class="mt-1 block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $formationBrand }}</span>
                        </span>
                    </div>

                    <div
                        class="absolute bottom-[8%] right-[1%] z-20 w-[74%] rounded-2xl border border-emerald-950/10 bg-white/95 px-4 py-3 shadow-lg shadow-slate-900/10 backdrop-blur sm:px-5 sm:py-4 dark:border-white/10 dark:bg-[#0d1a15]/95 dark:shadow-black/30">
                        <p class="font-mono text-[11px] text-emerald-700 dark:text-emerald-400">$ php artisan serve</p>
                        <p class="mt-1 font-mono text-xs leading-5 text-slate-500 dark:text-slate-400">INFO&nbsp;
                            Développer, apprendre et livrer des solutions utiles.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="home-stack-strip border-y border-emerald-950/10 bg-[#eaf4ef] dark:border-white/10 dark:bg-[#0a1511]">
        <div
            class="mx-auto flex max-w-8xl flex-wrap items-center justify-center gap-x-8 gap-y-3 px-5 py-5 text-sm font-semibold text-slate-600 sm:justify-between sm:px-8 lg:px-14 dark:text-slate-300">
            <span
                class="font-mono text-2xs font-semibold uppercase tracking-[0.2em] text-slate-500 dark:text-slate-400">{{ __('Ma stack') }}</span>
            <span>{{ __('Laravel') }}</span>
            <span>{{ __('Livewire') }}</span>
            <span>{{ __('Alpine.js') }}</span>
            <span>{{ __('Tailwind CSS') }}</span>
            <span>{{ __('React') }}</span>
            <span>{{ __('Inertia.js') }}</span>
        </div>
    </div>

    {{-- ========== SERVICES ========== --}}
    @if ($this->stats['services'] > 0)
        <livewire:service.service />
    @endif

    {{-- ========== PROJECTS ========== --}}
    @if ($this->stats['projects'] > 0)
        <livewire:projects.projects />
    @endif

    {{-- ========== FORMATIONS ========== --}}
    @php $formationCount = \App\Models\Formation::where('is_active', true)->count(); @endphp
    @if ($formationCount > 0)
        <livewire:formation />
    @endif

    {{-- ========== COMMUNAUTÉ CAMPUS ========== --}}
    <section class="relative isolate overflow-hidden border-y border-emerald-950/10 bg-[#f2f8f5] py-16 sm:py-20 dark:border-white/10 dark:bg-[#08130f]">
        <div aria-hidden="true" class="pointer-events-none absolute -right-40 -top-44 size-[30rem] rounded-full border border-emerald-800/10 dark:border-emerald-100/10"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-20 -top-24 size-[22rem] rounded-full border border-emerald-700/10 dark:border-emerald-100/10"></div>
        <div class="relative mx-auto max-w-8xl px-5 sm:px-8 lg:px-14">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">{{ __('Communauté GauDev') }}</p>
                    <h2 class="mt-3 text-balance text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl dark:text-white">{{ __('Apprendre ensemble, progresser ensemble') }}</h2>
                    <p class="mt-4 max-w-xl text-base leading-7 text-slate-600 sm:text-lg dark:text-slate-300">{{ __('Rejoignez des groupes publics, échangez autour de vos projets et retrouvez les annonces et événements de votre communauté.') }}</p>
                </div>
                <a href="{{ route('community') }}" wire:navigate class="inline-flex min-h-11 w-fit items-center justify-center gap-2 rounded-xl border border-emerald-700/20 bg-white px-4 py-2 text-sm font-semibold text-emerald-800 transition-colors hover:border-emerald-700/40 hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-emerald-300/20 dark:bg-white/5 dark:text-emerald-200 dark:hover:border-emerald-300/40 dark:hover:bg-white/10">
                    {{ __('Explorer la communauté') }}
                    <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                </a>
            </div>

            @if ($this->publicCampusGroups->isNotEmpty())
                <div class="mt-9 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($this->publicCampusGroups as $group)
                        <article wire:key="home-campus-group-{{ $group->getKey() }}" class="overflow-hidden rounded-2xl border border-emerald-950/10 bg-white dark:border-white/10 dark:bg-[#0c1914]">
                            <a href="{{ route('dashboard.community.groups.show', ['group' => $group]) }}" wire:navigate class="group block focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-emerald-600">
                                <div class="relative h-36 overflow-hidden bg-linear-to-br from-emerald-800 via-emerald-700 to-teal-600 sm:h-40">
                                    @if (filled($group->cover_path))
                                        <img src="{{ $group->coverUrl() }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                                    @else
                                        <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(ellipse_at_20%_20%,rgba(255,255,255,.24),transparent_42%),linear-gradient(135deg,transparent_40%,rgba(5,46,36,.38))]"></div>
                                        <flux:icon.user-group class="absolute bottom-4 right-5 size-16 text-white/25" aria-hidden="true" />
                                    @endif
                                    <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-slate-950/55 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                                        <flux:icon.globe-alt class="size-3.5" aria-hidden="true" />
                                        {{ __('Groupe public') }}
                                    </span>
                                </div>
                                <div class="p-4 sm:p-5">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl border border-emerald-800/10 bg-emerald-50 text-emerald-800 dark:border-emerald-200/10 dark:bg-emerald-400/10 dark:text-emerald-200">
                                            @if (filled($group->avatar_path))
                                                <img src="{{ $group->avatarUrl() }}" alt="" loading="lazy" class="size-full object-cover">
                                            @else
                                                <flux:icon.user-group class="size-5" aria-hidden="true" />
                                            @endif
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                                            <flux:icon.users class="size-4" aria-hidden="true" />
                                            {{ number_format($group->active_members_count) }} {{ $group->active_members_count === 1 ? __('membre') : __('membres') }}
                                        </span>
                                    </div>
                                    <h3 class="mt-4 line-clamp-2 text-lg font-semibold leading-6 text-slate-950 group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">{{ $group->name }}</h3>
                                    <p class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-slate-600 dark:text-slate-300">{{ filled($group->description) ? $group->description : __('Un espace public pour échanger, s’entraider et avancer ensemble.') }}</p>
                                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-200/80 pt-3 text-xs text-slate-500 dark:border-white/10 dark:text-slate-400">
                                        <span class="inline-flex items-center gap-1.5"><flux:icon.chat-bubble-left-right class="size-4" aria-hidden="true" />{{ number_format($group->posts_count) }} {{ $group->posts_count === 1 ? __('discussion') : __('discussions') }}</span>
                                        <span class="inline-flex items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Découvrir') }}<flux:icon.arrow-right class="size-3.5" aria-hidden="true" /></span>
                                    </div>
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="mt-9 flex flex-col gap-4 border border-emerald-800/10 bg-white/80 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6 dark:border-white/10 dark:bg-white/[0.03]">
                    <div class="flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-700/10 text-emerald-800 dark:bg-emerald-300/10 dark:text-emerald-300"><flux:icon.user-group class="size-5" aria-hidden="true" /></span>
                        <div>
                            <h3 class="font-semibold text-slate-950 dark:text-white">{{ __('La communauté vous attend') }}</h3>
                            <p class="mt-1 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Explorez les discussions et retrouvez les groupes publics disponibles.') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('community') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400">{{ __('Ouvrir la communauté') }}<flux:icon.arrow-up-right class="size-4" aria-hidden="true" /></a>
                </div>
            @endif
        </div>
    </section>

    {{-- ========== TESTIMONIALS ========== --}}
    @if ($this->stats['testimonials'] > 0)
        <livewire:testimonials.testimonials />
    @endif

    {{-- ========== Blog ========== --}}
    @if ($this->stats['posts'] > 0)
        <livewire:blog.blog />
    @endif

    <section
        class="home-contact-cta relative isolate mx-auto my-12 w-[calc(100%-2rem)] max-w-336 overflow-hidden rounded-3xl border border-emerald-950/10 bg-white px-6 py-10 sm:my-16 sm:px-10 sm:py-14 lg:px-16 dark:border-white/10 dark:bg-[#0c1713]">
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-32 -top-32 size-112 rounded-full border border-emerald-800/10 dark:border-emerald-100/10">
        </div>
        <div aria-hidden="true"
            class="pointer-events-none absolute -right-16 -top-16 size-80 rounded-full border border-emerald-700/10 dark:border-emerald-100/10">
        </div>
        <div class="relative max-w-2xl">
            <p
                class="font-mono text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400">
                Un projet en tête&nbsp;?</p>
            <h2
                class="mt-4 text-balance text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl lg:text-5xl dark:text-white">
                {{ __('Parlons-en.') }}</h2>
            <p class="mt-4 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">
                {{ __('Décrivez votre besoin, nous trouverons ensemble la meilleure approche pour le réaliser.') }}</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('work-with-us') }}" wire:navigate
                    class="inline-flex min-h-12 items-center justify-center rounded-xl bg-emerald-700 px-5 font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400">{{ __('Travaillons ensemble') }}</a>
                <a href="{{ route('contact') }}" wire:navigate
                    class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-300 px-5 font-semibold text-slate-800 transition-colors hover:border-emerald-600 hover:bg-emerald-50 dark:border-white/15 dark:text-white dark:hover:border-emerald-400 dark:hover:bg-white/5">{{ __('Me contacter') }}</a>
                <a href="{{ route('projects.index') }}" wire:navigate
                    class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-300 px-5 font-semibold text-slate-800 transition-colors hover:border-emerald-600 hover:bg-emerald-50 dark:border-white/15 dark:text-white dark:hover:border-emerald-400 dark:hover:bg-white/5">{{ __('Découvrir mes projets') }}</a>
            </div>
        </div>
    </section>
</div>
