<?php

use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component {
    #[Locked]
    public string $trainerId;

    public function mount(User $user): void
    {
        $trainer = User::query()
            ->publicTrainer()
            ->whereKey($user->getKey())
            ->firstOrFail(['id']);

        $this->trainerId = (string) $trainer->getKey();
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function trainer(): array
    {
        $trainer = User::query()
            ->publicTrainer()
            ->select([
                'id',
                'name',
                'first_name',
                'last_name',
                'professional_title',
                'bio',
                'social_links',
                'trainer_domains',
                'trainer_skills',
                'created_at',
            ])
            ->with('media')
            ->whereKey($this->trainerId)
            ->firstOrFail();

        return [
            'id' => (string) $trainer->getKey(),
            ...$trainer->publicTrainerProfileData(),
            'created_year' => $trainer->created_at?->year,
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    #[Computed]
    public function formations(): Collection
    {
        return Formation::query()
            ->published()
            ->where('user_id', $this->trainerId)
            ->with(['category', 'media'])
            ->withCount([
                'modules as active_modules_count' => static fn ($query) => $query->where('is_active', true),
                'registrations as approved_registrations_count' => static fn ($query) => $query->where('status', FormationRegistration::STATUS_APPROVED),
            ])
            ->orderByDesc('views_count')
            ->orderByDesc('published_at')
            ->get()
            ->map(static function (Formation $formation): array {
                $price = (float) ($formation->price ?? 0);
                $currency = filled($formation->currency) ? strtoupper((string) $formation->currency) : 'USD';

                return [
                    'id' => (string) $formation->getKey(),
                    'title' => (string) $formation->title,
                    'slug' => (string) $formation->slug,
                    'url' => route('formations.show', $formation->slug),
                    'excerpt' => $formation->getPlainTextExcerpt(130),
                    'cover_url' => $formation->getFirstMediaUrl('cover') ?: $formation->large_url ?: $formation->cover_url,
                    'category_name' => $formation->category?->name,
                    'category_color' => $formation->category?->color ?? '#10b981',
                    'niveau' => $formation->niveau,
                    'delivery_mode' => $formation->delivery_mode ?: 'online',
                    'duration' => $formation->duration,
                    'modules_count' => (int) $formation->active_modules_count,
                    'learners_count' => (int) $formation->approved_registrations_count,
                    'views_count' => (int) ($formation->views_count ?? 0),
                    'is_free' => $price <= 0,
                    'price_label' => $price > 0
                        ? number_format($price, 0, ',', ' ').' '.$currency
                        : __('Gratuit'),
                ];
            });
    }

    /** @return Collection<int, array<string, mixed>> */
    #[Computed]
    public function articles(): Collection
    {
        return Post::query()
            ->published()
            ->where('user_id', $this->trainerId)
            ->with(['categories', 'media'])
            ->latest('published_at')
            ->limit(6)
            ->get()
            ->map(static fn (Post $post): array => [
                'id' => (string) $post->getKey(),
                'title' => (string) $post->title,
                'url' => route('posts.show', $post->slug),
                'excerpt' => $post->getPlainTextContent(120),
                'image_url' => $post->getFirstMediaUrl('featured') ?: $post->getFeaturedImageUrl('card'),
                'category_name' => $post->categories->first()?->nom,
                'published_label' => $post->published_at?->translatedFormat('d M Y'),
            ]);
    }

    #[Computed]
    public function articlesCount(): int
    {
        return Post::query()
            ->published()
            ->where('user_id', $this->trainerId)
            ->count();
    }

    public function rendering(View $view): void
    {
        $trainer = $this->trainer;
        $profileUrl = route('formateurs.show', $trainer['id']);
        $person = [
            '@type' => 'Person',
            'name' => $trainer['name'],
            'url' => $profileUrl,
            'jobTitle' => $trainer['title'],
            'sameAs' => array_values($trainer['social_links']),
        ];

        if ($trainer['photo'] !== null) {
            $person['image'] = $trainer['photo'];
        }

        $view->title(__('Profil de :name', ['name' => $trainer['name']]));
        $view->layoutData([
            'seoDescription' => filled($trainer['bio'])
                ? $trainer['bio']
                : __('Découvrez les formations, domaines d’expertise et compétences de :name sur GauDev.', ['name' => $trainer['name']]),
            'seoType' => 'profile',
            'seoUrl' => $profileUrl,
            'seoImage' => $trainer['photo'],
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'ProfilePage',
                'mainEntity' => $person,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $trainer = $this->trainer;
        $formations = $this->formations;
        $derivedCategories = $formations
            ->pluck('category_name')
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->values()
            ->all();

        $modes = $formations->pluck('delivery_mode')->filter()->unique()->values()->all();
        $levels = $formations->pluck('niveau')->filter()->unique()->values()->all();

        return [
            'trainer' => $trainer,
            'formations' => $formations,
            'articles' => $this->articles,
            'articlesCount' => $this->articlesCount,
            'derivedCategories' => $derivedCategories,
            'modes' => $modes,
            'levels' => $levels,
            'totalModules' => (int) $formations->sum('modules_count'),
            'totalLearners' => (int) $formations->sum('learners_count'),
            'totalViews' => (int) $formations->sum('views_count'),
        ];
    }
};
?>

<main class="relative isolate overflow-hidden bg-[#f4faf8] px-4 py-8 text-[#17201c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 sm:py-12 lg:px-8">
    <div aria-hidden="true"
        class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(760px_circle_at_12%_0%,rgb(16_185_129/.1),transparent_65%),radial-gradient(640px_circle_at_90%_20%,rgb(20_184_166/.07),transparent_65%)] dark:bg-[radial-gradient(760px_circle_at_12%_0%,rgb(16_185_129/.14),transparent_65%),radial-gradient(640px_circle_at_90%_20%,rgb(20_184_166/.1),transparent_65%)]">
    </div>

    <div class="mx-auto max-w-6xl space-y-8">
        {{-- Back navigation --}}
        <div>
            <a href="{{ route('formateurs.index') }}" wire:navigate
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-2 text-sm font-medium text-[#4a6258] transition-colors hover:bg-emerald-700/[0.06] hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:text-[#a8bfb6] dark:hover:bg-white/[0.05] dark:hover:text-white dark:focus-visible:outline-emerald-300">
                <flux:icon.arrow-left class="size-4 shrink-0" aria-hidden="true" />
                {{ __('Tous les formateurs') }}
            </a>
        </div>

        {{-- Hero Banner Card (Google / Coursera style + user mockup) --}}
        <article class="overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-white dark:border-white/[0.09] dark:bg-[#0b1814]">
            {{-- Cover subtle banner --}}
            <div aria-hidden="true"
                class="relative h-32 w-full overflow-hidden border-b border-emerald-950/[0.06] bg-gradient-to-br from-[#eef4f1] via-[#f5f9f7] to-[#e8f0ed] dark:border-white/[0.06] dark:from-[#0e1f1a] dark:via-[#0c1a16] dark:to-[#10241e] sm:h-40">
                <div class="absolute inset-0 bg-[radial-gradient(520px_circle_at_12%_120%,rgb(16_185_129/.08),transparent_65%),radial-gradient(480px_circle_at_88%_-10%,rgb(20_184_166/.07),transparent_65%)] dark:bg-[radial-gradient(520px_circle_at_12%_120%,rgb(16_185_129/.1),transparent_65%),radial-gradient(480px_circle_at_88%_-10%,rgb(20_184_166/.08),transparent_65%)]"></div>
                <div class="absolute inset-0 opacity-40 dark:opacity-25"
                    style="background-image: linear-gradient(to right, rgba(16, 185, 129, 0.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(16, 185, 129, 0.06) 1px, transparent 1px); background-size: 32px 32px;">
                </div>
            </div>

            <div class="px-5 pb-7 sm:px-8 sm:pb-8">
                {{-- Overlapping portrait + name + actions --}}
                <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:gap-6">
                        <div class="relative -mt-14 w-fit shrink-0 sm:-mt-20">
                            @if ($trainer['photo'])
                                <img src="{{ $trainer['photo'] }}"
                                    alt="{{ __('Portrait de :name', ['name' => $trainer['name']]) }}"
                                    class="size-28 rounded-xl border-4 border-white bg-white object-cover dark:border-[#0b1814] dark:bg-[#0b1814] sm:size-36">
                            @else
                                <span aria-hidden="true"
                                    class="grid size-28 place-items-center rounded-xl border-4 border-white bg-emerald-100 text-4xl font-bold text-emerald-800 dark:border-[#0b1814] dark:bg-emerald-950 dark:text-emerald-200 sm:size-36 sm:text-5xl">
                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($trainer['name'], 0, 1)) }}
                                </span>
                            @endif
                            <span title="{{ __('Formateur vérifié GauDev') }}"
                                class="absolute -right-1 -bottom-1 grid size-7 place-items-center rounded-full bg-emerald-600 text-white ring-3 ring-white dark:bg-emerald-400 dark:text-[#06110e] dark:ring-[#0b1814]">
                                <flux:icon.check-badge class="size-4" aria-hidden="true" />
                            </span>
                        </div>

                        <div class="min-w-0 pb-1">
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-950/[0.08] bg-[#f4faf7] px-2 py-0.5 text-[11px] font-medium text-emerald-900 dark:border-white/10 dark:bg-white/[0.04] dark:text-emerald-200">
                                <flux:icon.check-badge class="size-3.5 text-emerald-600 dark:text-emerald-300" aria-hidden="true" />
                                {{ __('Formateur vérifié GauDev') }}
                            </span>
                            <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-4xl">
                                {{ $trainer['name'] }}
                            </h1>
                            @if (filled($trainer['title']))
                                <p class="mt-1 text-base font-medium text-emerald-800 dark:text-emerald-300">
                                    {{ $trainer['title'] }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="shrink-0 pb-1 sm:text-right">
                        <x-content-share
                            :title="$trainer['name']"
                            :label="__('Partager ce profil')"
                            :url="route('formateurs.show', $trainer['id'])"
                            :bordered="false"
                        />
                    </div>
                </div>

                {{-- Real KPI Metrics Bar (Google-style clean icons) --}}
                <dl class="mt-7 grid grid-cols-2 gap-3 border-t border-emerald-950/[0.07] pt-6 dark:border-white/[0.08] sm:grid-cols-4">
                    <div class="flex items-center gap-3.5 rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-4 py-3.5 dark:border-white/[0.07] dark:bg-white/[0.02]">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-white text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.academic-cap class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">
                                {{ __('Formations publiées') }}
                            </dt>
                            <dd class="mt-0.5 text-xl font-semibold tabular-nums text-[#0b1f1a] dark:text-white">{{ $formations->count() }}</dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3.5 rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-4 py-3.5 dark:border-white/[0.07] dark:bg-white/[0.02]">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-white text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.book-open class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">
                                {{ __('Modules de cours') }}
                            </dt>
                            <dd class="mt-0.5 text-xl font-semibold tabular-nums text-[#0b1f1a] dark:text-white">{{ $totalModules }}</dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3.5 rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-4 py-3.5 dark:border-white/[0.07] dark:bg-white/[0.02]">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-white text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            <flux:icon.document-text class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">
                                {{ __('Articles publiés') }}
                            </dt>
                            <dd class="mt-0.5 text-xl font-semibold tabular-nums text-[#0b1f1a] dark:text-white">{{ $articlesCount }}</dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3.5 rounded-lg border border-emerald-950/[0.06] bg-[#f8fbfa] px-4 py-3.5 dark:border-white/[0.07] dark:bg-white/[0.02]">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg border border-emerald-950/[0.06] bg-white text-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-emerald-300" aria-hidden="true">
                            @if ($totalLearners > 0)
                                <flux:icon.users class="size-5" />
                            @else
                                <flux:icon.eye class="size-5" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            <dt class="truncate text-[11px] font-medium text-[#52645c] dark:text-[#9cb5ab]">
                                {{ $totalLearners > 0 ? __('Apprenants inscrits') : __('Consultations') }}
                            </dt>
                            <dd class="mt-0.5 text-xl font-semibold tabular-nums text-[#0b1f1a] dark:text-white">
                                {{ number_format($totalLearners > 0 ? $totalLearners : $totalViews, 0, ',', ' ') }}
                            </dd>
                        </div>
                    </div>
                </dl>
            </div>
        </article>

        {{-- 3-Column Bento Overview (À propos, Domaines & Compétences, En bref) --}}
        <div class="grid gap-5 lg:grid-cols-3">
            {{-- À propos --}}
            <section aria-labelledby="trainer-presentation-title"
                class="flex flex-col rounded-xl border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.09] dark:bg-[#0b1814]">
                <h2 id="trainer-presentation-title" class="flex items-center gap-2 text-lg font-semibold text-[#0b1f1a] dark:text-white">
                    <flux:icon.user-circle class="size-5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                    {{ __('À propos') }}
                </h2>
                @if (filled($trainer['bio']))
                    <p class="mt-3 whitespace-pre-line text-sm leading-7 text-[#455951] dark:text-[#c1d5cd]">
                        {{ $trainer['bio'] }}
                    </p>
                @else
                    <p class="mt-3 text-sm leading-6 text-[#60756c] dark:text-[#9db5ab]">
                        {{ __('Ce formateur partage son expertise terrain à travers ses parcours et ressources sur GauDev.') }}
                    </p>
                @endif

                @if ($trainer['social_links'] !== [])
                    <div class="mt-4 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.07]">
                        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-[#52645c] dark:text-[#9cb5ab]">
                            {{ __('Retrouvez :name', ['name' => $trainer['name']]) }}
                        </p>
                        <x-formateurs.social-links :links="$trainer['social_links']" :name="$trainer['name']" />
                    </div>
                @endif

                @if ($formations->isNotEmpty())
                    <a href="#formations-formateur"
                        class="mt-auto inline-flex items-center gap-1.5 pt-5 text-sm font-medium text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300">
                        <span>{{ __('Explorer ses formations') }}</span>
                        <flux:icon.arrow-down class="size-3.5 shrink-0" aria-hidden="true" />
                    </a>
                @endif
            </section>

            {{-- Domaines & Compétences --}}
            <section aria-labelledby="trainer-skills-title"
                class="flex flex-col rounded-xl border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.09] dark:bg-[#0b1814]">
                <h2 id="trainer-skills-title" class="flex items-center gap-2 text-lg font-semibold text-[#0b1f1a] dark:text-white">
                    <flux:icon.sparkles class="size-5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                    {{ __('Compétences & domaines') }}
                </h2>

                @if ($trainer['domains'] !== [])
                    <div class="mt-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#52645c] dark:text-[#9cb5ab]">
                            {{ __('Domaines d’expertise') }}
                        </p>
                        <ul class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($trainer['domains'] as $domain)
                                <li wire:key="trainer-domain-{{ $loop->index }}"
                                    class="rounded-lg border border-emerald-700/15 bg-emerald-700/[0.06] px-2.5 py-1 text-xs font-medium text-emerald-900 dark:border-emerald-300/20 dark:bg-emerald-300/[0.08] dark:text-emerald-200">
                                    {{ $domain }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($derivedCategories !== [])
                    <div class="mt-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#52645c] dark:text-[#9cb5ab]">
                            {{ __('Catégories enseignées') }}
                        </p>
                        <ul class="mt-2 flex flex-wrap gap-1.5">
                            @foreach (array_slice($derivedCategories, 0, 6) as $cat)
                                <li wire:key="trainer-derived-cat-{{ $loop->index }}"
                                    class="rounded-lg border border-emerald-700/15 bg-emerald-700/[0.06] px-2.5 py-1 text-xs font-medium text-emerald-900 dark:border-emerald-300/20 dark:bg-emerald-300/[0.08] dark:text-emerald-200">
                                    {{ $cat }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($trainer['skills'] !== [])
                    <div class="mt-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#52645c] dark:text-[#9cb5ab]">
                            {{ __('Compétences') }}
                        </p>
                        <ul class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($trainer['skills'] as $skill)
                                <li wire:key="trainer-skill-{{ $loop->index }}"
                                    class="rounded-lg border border-[#dce6e0] bg-[#f8fbfa] px-2.5 py-1 text-xs font-medium text-[#364941] dark:border-white/10 dark:bg-white/[0.04] dark:text-[#cbe0d8]">
                                    {{ $skill }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($trainer['domains'] === [] && $derivedCategories === [] && $trainer['skills'] === [])
                    <p class="mt-3 text-sm text-[#60756c] dark:text-[#9db5ab]">
                        {{ __('Les domaines et compétences seront affichés ici dès leur publication.') }}
                    </p>
                @endif
            </section>

            {{-- En bref / Pédagogie --}}
            <section aria-labelledby="trainer-highlights-title"
                class="flex flex-col rounded-xl border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.09] dark:bg-[#0b1814]">
                <h2 id="trainer-highlights-title" class="flex items-center gap-2 text-lg font-semibold text-[#0b1f1a] dark:text-white">
                    <flux:icon.academic-cap class="size-5 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                    {{ __('En bref') }}
                </h2>

                <dl class="mt-4 space-y-3.5 text-sm">
                    @if ($modes !== [])
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wider text-[#52645c] dark:text-[#9cb5ab]">{{ __('Formats proposés') }}</dt>
                            <dd class="mt-1.5 flex flex-wrap gap-1.5">
                                @foreach ($modes as $mode)
                                    <span class="inline-flex items-center gap-1 rounded-full border border-emerald-700/15 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-900 dark:border-emerald-300/20 dark:bg-emerald-950/60 dark:text-emerald-200">
                                        {{ $mode === 'in_person' ? __('Présentiel') : ($mode === 'hybrid' ? __('Hybride') : __('En ligne')) }}
                                    </span>
                                @endforeach
                            </dd>
                        </div>
                    @endif

                    @if ($levels !== [])
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wider text-[#52645c] dark:text-[#9cb5ab]">{{ __('Niveaux couverts') }}</dt>
                            <dd class="mt-1 text-[#2d4038] dark:text-[#d0e2db]">
                                {{ implode(' · ', array_slice($levels, 0, 3)) }}
                            </dd>
                        </div>
                    @endif

                    @if ($trainer['created_year'])
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wider text-[#52645c] dark:text-[#9cb5ab]">{{ __('Sur GauDev depuis') }}</dt>
                            <dd class="mt-0.5 font-semibold text-[#0b1f1a] dark:text-white">{{ $trainer['created_year'] }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($articlesCount > 0)
                    <a href="#articles-formateur"
                        class="mt-auto inline-flex items-center gap-1.5 pt-5 text-sm font-medium text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300">
                        <span>{{ __('Lire ses articles (:count)', ['count' => $articlesCount]) }}</span>
                        <flux:icon.arrow-down class="size-3.5 shrink-0" aria-hidden="true" />
                    </a>
                @endif
            </section>
        </div>

        {{-- Formations publiées (filterable + expandable Coursera catalog) --}}
        <section id="formations-formateur" aria-labelledby="trainer-formations-title"
            class="scroll-mt-24 rounded-xl border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.09] dark:bg-[#0b1814] sm:p-8"
            x-data="{
                modeFilter: 'all',
                categoryFilter: 'all',
                showAll: false,
                visibleLimit: 6,
                matches(el) {
                    const okMode = this.modeFilter === 'all' || el.dataset.mode === this.modeFilter;
                    const okCat = this.categoryFilter === 'all' || el.dataset.category === this.categoryFilter;
                    return okMode && okCat;
                },
                filteredItems() {
                    if (!this.$refs.courses) return [];
                    return [...this.$refs.courses.querySelectorAll('[data-course-card]')].filter((el) => this.matches(el));
                },
                shouldShow(el, index) {
                    if (!this.matches(el)) return false;
                    if (this.showAll || this.modeFilter !== 'all' || this.categoryFilter !== 'all') return true;
                    return index < this.visibleLimit;
                },
            }">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">
                        {{ __('Catalogue du formateur') }}
                    </p>
                    <h2 id="trainer-formations-title" class="mt-1.5 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                        {{ __('Formations publiées') }}
                        <span class="ml-1 text-lg font-medium text-[#52645c] dark:text-[#9cb5ab]">({{ $formations->count() }})</span>
                    </h2>
                </div>

                @if (count($modes) > 1)
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Filtrer par format') }}">
                        <button type="button" @click="modeFilter = 'all'"
                            class="min-h-9 rounded-full border px-3.5 text-xs font-semibold transition-colors"
                            :class="modeFilter === 'all' ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#06110e]' : 'border-[#dce6e0] text-[#4d635a] hover:border-emerald-600/40 dark:border-white/15 dark:text-[#b8cdc4]'">
                            {{ __('Toutes') }}
                        </button>
                        @if (in_array('online', $modes, true))
                            <button type="button" @click="modeFilter = 'online'"
                                class="min-h-9 rounded-full border px-3.5 text-xs font-semibold transition-colors"
                                :class="modeFilter === 'online' ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#06110e]' : 'border-[#dce6e0] text-[#4d635a] hover:border-emerald-600/40 dark:border-white/15 dark:text-[#b8cdc4]'">
                                {{ __('En ligne') }}
                            </button>
                        @endif
                        @if (in_array('in_person', $modes, true))
                            <button type="button" @click="modeFilter = 'in_person'"
                                class="min-h-9 rounded-full border px-3.5 text-xs font-semibold transition-colors"
                                :class="modeFilter === 'in_person' ? 'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-400 dark:bg-emerald-400 dark:text-[#06110e]' : 'border-[#dce6e0] text-[#4d635a] hover:border-emerald-600/40 dark:border-white/15 dark:text-[#b8cdc4]'">
                                {{ __('Présentiel') }}
                            </button>
                        @endif
                    </div>
                @endif
            </div>

            @if (count($derivedCategories) > 1)
                <div class="mt-4 flex gap-1.5 overflow-x-auto pb-1" role="group" aria-label="{{ __('Filtrer par catégorie') }}">
                    <button type="button" @click="categoryFilter = 'all'"
                        class="min-h-8 shrink-0 rounded-lg border px-3 text-xs font-medium transition-colors"
                        :class="categoryFilter === 'all' ? 'border-emerald-700/40 bg-emerald-700/[0.08] font-semibold text-emerald-900 dark:border-emerald-300/40 dark:bg-emerald-300/15 dark:text-emerald-200' : 'border-[#e4ece8] text-[#52645c] hover:text-[#17201c] dark:border-white/10 dark:text-[#a8bfb6]'">
                        {{ __('Toutes les catégories') }}
                    </button>
                    @foreach ($derivedCategories as $cat)
                        <button type="button" @click="categoryFilter = @js($cat)"
                            class="min-h-8 shrink-0 rounded-lg border px-3 text-xs font-medium transition-colors"
                            :class="categoryFilter === @js($cat) ? 'border-emerald-700/40 bg-emerald-700/[0.08] font-semibold text-emerald-900 dark:border-emerald-300/40 dark:bg-emerald-300/15 dark:text-emerald-200' : 'border-[#e4ece8] text-[#52645c] hover:text-[#17201c] dark:border-white/10 dark:text-[#a8bfb6]'">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            @endif

            @if ($formations->isNotEmpty())
                <div x-ref="courses" class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($formations as $formation)
                        <article wire:key="trainer-formation-{{ $formation['id'] }}"
                            data-course-card
                            data-mode="{{ $formation['delivery_mode'] }}"
                            data-category="{{ $formation['category_name'] ?? '' }}"
                            x-show="shouldShow($el, {{ $loop->index }})"
                            @if ($loop->index >= 6) x-cloak @endif
                            class="group flex flex-col overflow-hidden rounded-lg border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/30 dark:border-white/[0.08] dark:bg-[#081310] dark:hover:border-emerald-400/30">
                            <a href="{{ $formation['url'] }}" wire:navigate class="relative block aspect-[16/9] w-full overflow-hidden bg-[#eef5f2] dark:bg-[#0d1f19]">
                                @if ($formation['cover_url'])
                                    <img src="{{ $formation['cover_url'] }}"
                                        alt="{{ $formation['title'] }}"
                                        loading="lazy" decoding="async"
                                        class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-[1.03]">
                                @else
                                    <x-media-placeholder-3d variant="formation" :uid="'tr-f-'.$formation['id']" :label="$formation['category_name'] ?? __('Formation')" />
                                @endif
                                <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-medium {{ $formation['delivery_mode'] === 'in_person' ? 'bg-amber-50/95 text-amber-900 dark:bg-amber-950/90 dark:text-amber-200' : 'bg-white/95 text-[#0b1f1a] dark:bg-[#071511]/90 dark:text-emerald-200' }}">
                                    @if ($formation['delivery_mode'] === 'in_person')
                                        <flux:icon.map-pin class="size-3" aria-hidden="true" />
                                        {{ __('Présentiel') }}
                                    @else
                                        <flux:icon.globe-alt class="size-3" aria-hidden="true" />
                                        {{ __('En ligne') }}
                                    @endif
                                </span>
                            </a>

                            <div class="flex flex-1 flex-col p-4 sm:p-5">
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-medium">
                                    @if ($formation['category_name'])
                                        <span class="rounded-md bg-emerald-700/[0.07] px-2 py-0.5 text-emerald-900 dark:bg-emerald-300/10 dark:text-emerald-200">
                                            {{ $formation['category_name'] }}
                                        </span>
                                    @endif
                                    @if ($formation['niveau'])
                                        <span class="rounded-md border border-emerald-950/[0.08] px-2 py-0.5 text-[#52645c] dark:border-white/10 dark:text-[#b8cdc4]">
                                            {{ $formation['niveau'] }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="mt-2.5 line-clamp-2 text-[15px] font-semibold leading-6 text-[#0b1f1a] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                                    <a href="{{ $formation['url'] }}" wire:navigate class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                        {{ $formation['title'] }}
                                    </a>
                                </h3>

                                @if (filled($formation['excerpt']))
                                    <p class="mt-1.5 line-clamp-2 text-xs leading-5 text-[#52645c] dark:text-[#a8bfb6]">
                                        {{ $formation['excerpt'] }}
                                    </p>
                                @endif

                                <div class="mt-auto flex items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-3.5 text-xs dark:border-white/[0.07]">
                                    <span class="inline-flex items-center gap-1.5 font-medium text-[#52645c] dark:text-[#a8bfb6]">
                                        <flux:icon.book-open class="size-3.5 opacity-75" aria-hidden="true" />
                                        {{ $formation['modules_count'] }} {{ trans_choice('module|modules', $formation['modules_count']) }}
                                    </span>
                                    <div class="inline-flex items-center gap-2">
                                        <span class="font-semibold {{ $formation['is_free'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-[#0b1f1a] dark:text-white' }}">
                                            {{ $formation['price_label'] }}
                                        </span>
                                        <flux:icon.arrow-right class="size-3.5 text-[#7a9288] transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-emerald-700 dark:group-hover:text-emerald-300" aria-hidden="true" />
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($formations->count() > 6)
                    <div class="mt-8 flex justify-center" x-show="modeFilter === 'all' && categoryFilter === 'all'">
                        <button type="button" @click="showAll = !showAll"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-emerald-700/25 bg-emerald-700/[0.06] px-6 text-sm font-semibold text-emerald-900 transition-colors hover:bg-emerald-700/12 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-emerald-300/25 dark:bg-emerald-300/[0.08] dark:text-emerald-200 dark:hover:bg-emerald-300/15 dark:focus-visible:outline-emerald-300">
                            <span x-text="showAll ? @js(__('Réduire la liste')) : @js(__('Afficher toutes les formations (:count)', ['count' => $formations->count()]))">
                                {{ __('Afficher toutes les formations (:count)', ['count' => $formations->count()]) }}
                            </span>
                        </button>
                    </div>
                @endif
            @else
                <div class="mt-6 rounded-2xl border border-dashed border-[#cbd9d1] bg-[#f8fbfa] px-5 py-10 text-center dark:border-white/15 dark:bg-white/[0.02]">
                    <p class="text-sm font-medium text-[#52645c] dark:text-[#b8cdc4]">
                        {{ __('Aucune formation publiée pour le moment.') }}
                    </p>
                </div>
            @endif
        </section>

        {{-- Articles & ressources publiés --}}
        @if ($articles->isNotEmpty())
            <section id="articles-formateur" aria-labelledby="trainer-articles-title"
                class="scroll-mt-24 rounded-xl border border-emerald-950/[0.08] bg-white p-6 dark:border-white/[0.09] dark:bg-[#0b1814] sm:p-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800 dark:text-emerald-300">
                            {{ __('Partage de connaissances') }}
                        </p>
                        <h2 id="trainer-articles-title" class="mt-1.5 text-2xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                            {{ __('Articles récents') }}
                            <span class="ml-1 text-lg font-medium text-[#52645c] dark:text-[#9cb5ab]">({{ $articlesCount }})</span>
                        </h2>
                    </div>
                    <a href="{{ route('posts.index') }}" wire:navigate
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300">
                        <span>{{ __('Voir le blog') }}</span>
                        <flux:icon.arrow-right class="size-3.5 shrink-0" aria-hidden="true" />
                    </a>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles as $article)
                        <article wire:key="trainer-article-{{ $article['id'] }}"
                            class="group flex flex-col overflow-hidden rounded-lg border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/30 dark:border-white/[0.08] dark:bg-[#081310] dark:hover:border-emerald-400/30">
                            <a href="{{ $article['url'] }}" wire:navigate class="block aspect-[16/9] w-full overflow-hidden bg-[#f2f7f5] dark:bg-[#0d1d17]">
                                @if ($article['image_url'])
                                    <img src="{{ $article['image_url'] }}" alt="{{ $article['title'] }}"
                                        loading="lazy" decoding="async"
                                        class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-[1.03]">
                                @else
                                    <x-media-placeholder-3d variant="article" :uid="'tr-a-'.$article['id']" />
                                @endif
                            </a>
                            <div class="flex flex-1 flex-col p-4 sm:p-5">
                                <div class="flex items-center justify-between gap-2 text-[11px] text-[#52645c] dark:text-[#9cb5ab]">
                                    <span class="truncate rounded-md bg-emerald-700/[0.07] px-2 py-0.5 font-medium text-emerald-900 dark:bg-emerald-300/10 dark:text-emerald-200">
                                        {{ $article['category_name'] ?? __('Article') }}
                                    </span>
                                    @if ($article['published_label'])
                                        <span class="inline-flex shrink-0 items-center gap-1">
                                            <flux:icon.calendar class="size-3 opacity-75" aria-hidden="true" />
                                            {{ $article['published_label'] }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="mt-2.5 line-clamp-2 text-[15px] font-semibold leading-6 text-[#0b1f1a] transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300">
                                    <a href="{{ $article['url'] }}" wire:navigate>{{ $article['title'] }}</a>
                                </h3>
                                @if (filled($article['excerpt']))
                                    <p class="mt-1.5 line-clamp-2 text-xs leading-5 text-[#52645c] dark:text-[#a8bfb6]">
                                        {{ $article['excerpt'] }}
                                    </p>
                                @endif
                                <div class="mt-auto flex items-center justify-between border-t border-emerald-950/[0.06] pt-3.5 text-xs font-medium text-emerald-800 dark:border-white/[0.07] dark:text-emerald-300">
                                    <a href="{{ $article['url'] }}" wire:navigate class="hover:underline underline-offset-4">
                                        {{ __('Lire l’article') }}
                                    </a>
                                    <flux:icon.arrow-right class="size-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</main>
