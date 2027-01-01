<?php

use App\Actions\Projects\ToggleProjectPin;
use App\Actions\Projects\ToggleProjectStar;
use App\Models\Project;
use App\Models\User;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    public Project $project;

    public function mount(Project $project): void
    {
        abort_unless($project->is_active, 404);

        $this->project = $project->load(['tags', 'media']);
    }

    public function toggleStar(ToggleProjectStar $toggleProjectStar): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $isStarred = $toggleProjectStar($this->project, $user);
        Flux::toast(
            $isStarred ? 'Le projet a été ajouté à vos étoiles.' : 'Le projet a été retiré de vos étoiles.',
            heading: $isStarred ? 'Projet ajouté aux favoris' : 'Étoile retirée',
            variant: 'success',
        );
    }

    public function togglePin(ToggleProjectPin $toggleProjectPin): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $isPinned = $toggleProjectPin($this->project, $user);
        Flux::toast(
            $isPinned ? 'Ce projet est maintenant mis en avant sur votre profil.' : 'Ce projet a été retiré de vos projets épinglés.',
            heading: $isPinned ? 'Projet épinglé sur votre profil' : 'Projet désépinglé',
            variant: 'success',
        );
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $user = auth()->user();

        return [
            'starCount' => $this->project->stars()->count(),
            'isStarred' => $user instanceof User
                && $user->starredProjects()->whereKey($this->project->getKey())->exists(),
            'isPinned' => $user instanceof User
                && $user->pinnedProjects()->whereKey($this->project->getKey())->exists(),
        ];
    }

    public function hydrate(): void
    {
        $this->project->loadMissing(['tags', 'media']);
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $title = $this->project->meta_title ?: $this->project->localized('title');
        $view->title($title);

        $imageUrl = $this->project->getFirstMediaUrl('cover') ?: asset('images/logo-app.svg');
        $description = $this->project->meta_description
            ?: $this->project->localizedPlainText('excerpt')
            ?: $this->project->localizedPlainText('content');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $this->project->localized('title'),
            'description' => $description,
            'image' => [$imageUrl],
            'url' => route('projects.show', $this->project->slug),
            'dateCreated' => $this->project->start_date?->format('Y-m-d'),
            'dateModified' => $this->project->updated_at?->toIso8601String(),
        ];

        $view->layoutData([
            'seoDescription' => $description,
            'seoImage' => $imageUrl,
            'seoType' => 'article',
            'seoKeywords' => $this->project->tags->pluck('name')->toArray(),
            'schema' => $schema,
        ]);
    }

    #[Computed]
    public function galleryImages()
    {
        $projectTitle = $this->project->localized('title');

        return $this->project->getMedia('gallery')->map(
            function ($media, int $index) use ($projectTitle): array {
                $number = $index + 1;
                $fallbackDescription = __('Capture :number du projet :project', [
                    'number' => $number,
                    'project' => $projectTitle,
                ]);
                $title = trim((string) $media->getCustomProperty('title')) ?: trim((string) $media->name);
                $description = trim((string) $media->getCustomProperty('description'))
                    ?: trim((string) $media->getCustomProperty('alt'))
                    ?: $fallbackDescription;
                $optimizedUrl = $media->hasGeneratedConversion('webp')
                    ? $media->getUrl('webp')
                    : $media->getUrl();

                return [
                    'id' => (string) $media->getKey(),
                    'url' => $optimizedUrl,
                    'thumb' => $media->hasGeneratedConversion('thumb')
                        ? $media->getUrl('thumb')
                        : $optimizedUrl,
                    'title' => $title ?: __('Image :number', ['number' => $number]),
                    'description' => $description,
                    'alt' => trim((string) $media->getCustomProperty('alt')) ?: $description,
                ];
            },
        );
    }

    // ===== M├ëTHODE POUR LES PDF =====
    #[Computed]
    public function pdfs()
    {
        return $this->project->getMedia('documents')->map(
            fn ($media) => [
                'url' => $media->getUrl(),
                'name' => $media->name ?? ($media->file_name ?? 'Document'),
                'size' => $media->size,
                'file_name' => $media->file_name,
            ],
        );
    }

    #[Computed]
    public function hasPdf()
    {
        return $this->project->getMedia('documents')->isNotEmpty();
    }

    /**
     * @return list<array{field: string, number: string, label: string, title: string, content: string}>
     */
    #[Computed]
    public function caseStudySections(): array
    {
        $sections = [
            ['field' => 'problematic', 'number' => '01', 'label' => 'Le besoin', 'title' => 'Problématique'],
            ['field' => 'solution', 'number' => '02', 'label' => 'La réponse', 'title' => 'Solution'],
            ['field' => 'results', 'number' => '03', 'label' => 'L’impact', 'title' => 'Résultats'],
        ];

        return collect($sections)
            ->map(function (array $section): ?array {
                $content = $this->project->renderLocalizedRichContent($section['field']);
                $plainText = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5);
                $visibleText = preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', '', $plainText) ?? $plainText;
                $containsRichMedia = preg_match('/<(?:img|video|iframe)\b/i', $content) === 1;

                if (blank($visibleText) && ! $containsRichMedia) {
                    return null;
                }

                return [...$section, 'content' => $content];
            })
            ->filter()
            ->values()
            ->all();
    }
};
?>

<div wire:transition="content" class="min-h-screen bg-[#f4faf8] text-[#0b1f1a] dark:bg-[#050d0b] dark:text-[#eaf5f1]">
    @php
        $statusMeta = match ($project->status) {
            'completed' => ['label' => __('Terminé'), 'icon' => 'check-circle', 'class' => 'border-emerald-600/25 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/25 dark:text-emerald-300'],
            'ongoing' => ['label' => __('En cours'), 'icon' => 'arrow-path', 'class' => 'border-amber-600/25 bg-amber-500/10 text-amber-800 dark:border-amber-400/25 dark:text-amber-300'],
            default => ['label' => __('Planifié'), 'icon' => 'calendar-days', 'class' => 'border-sky-600/25 bg-sky-500/10 text-sky-800 dark:border-sky-400/25 dark:text-sky-300'],
        };
        $coverUrl = $project->getFirstMediaUrl('cover');
        $documentMedia = $project->getMedia('documents');
        $durationLabel = ($project->start_date && $project->end_date)
            ? max(1, (int) round($project->start_date->diffInMonths($project->end_date))).' '.__('mois')
            : null;
    @endphp

    {{-- ==================== HERO ÉTUDE DE CAS ==================== --}}
    <section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <div class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_88%)] dark:opacity-30"></div>
            <div class="absolute -right-32 -top-32 size-[32rem] rounded-full bg-emerald-400/[0.09] blur-3xl dark:bg-emerald-500/[0.07]"></div>
            <div class="absolute -left-24 bottom-0 size-72 rounded-full bg-teal-400/[0.06] blur-3xl dark:bg-teal-500/[0.05]"></div>
        </div>

        <div class="mx-auto max-w-7xl px-4 pb-10 pt-7 sm:px-6 sm:pb-14 sm:pt-9 lg:px-8">
            <div class="mb-7 flex flex-wrap items-center justify-between gap-3">
                <nav aria-label="{{ __('Fil d’Ariane') }}" class="flex min-w-0 items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                    <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
                    <flux:icon.chevron-right class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
                    <a href="{{ route('projects.index') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Projets') }}</a>
                    <flux:icon.chevron-right class="size-3.5 shrink-0 opacity-60" aria-hidden="true" />
                    <span aria-current="page" class="truncate font-semibold text-[#0b1f1a] dark:text-white">{{ $project->localized('title') }}</span>
                </nav>

                <a href="{{ route('projects.index') }}" wire:navigate
                    class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-xs border border-emerald-950/[0.1] bg-[#f8fbf9] px-2.5 text-xs font-semibold text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.1] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                    <flux:icon.arrow-left class="size-3.5" aria-hidden="true" />
                    <span>{{ __('Tous les projets') }}</span>
                </a>
            </div>

            <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                {{-- Colonne gauche : identité & actions --}}
                <div class="min-w-0 lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-xs border px-2.5 py-1 text-xs font-semibold {{ $statusMeta['class'] }}">
                            <flux:icon :name="$statusMeta['icon']" class="size-3.5 shrink-0" aria-hidden="true" />
                            {{ $statusMeta['label'] }}
                        </span>

                        @if ($project->is_pinned)
                            <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.06] px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                <flux:icon.sparkles class="size-3.5 shrink-0" aria-hidden="true" />
                                {{ __('Mis en avant') }}
                            </span>
                        @endif

                        @if ($project->location)
                            <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-950/[0.09] bg-[#f8fbf9] px-2.5 py-1 text-xs font-medium text-[#4f6d63] dark:border-white/[0.09] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
                                <flux:icon.map-pin class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                {{ $project->location }}
                            </span>
                        @endif
                    </div>

                    <h1 class="site-public-hero-title mt-4 text-balance font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                        {{ $project->localized('title') }}
                    </h1>

                    <div class="mt-4 max-w-2xl">
                        @if ($project->localized('excerpt'))
                            <div class="site-public-hero-subtitle fi-prose text-[#4f6d63] dark:text-[#a4b9b1]">{!! $project->renderLocalizedRichContent('excerpt') !!}</div>
                        @else
                            <p class="site-public-hero-subtitle text-[#4f6d63] dark:text-[#a4b9b1]">{{ __('Une réalisation pensée pour transformer un besoin concret en une solution utile, fiable et pérenne.') }}</p>
                        @endif
                    </div>

                    {{-- Méta rapide --}}
                    @if ($project->end_date || $durationLabel)
                        <div class="mt-6 flex flex-wrap items-center gap-3 text-xs">
                            @if ($project->end_date)
                                <div class="inline-flex items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-2 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                    <flux:icon.check-badge class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                    <span>
                                        <span class="block text-[10px] uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Livraison') }}</span>
                                        <span class="font-semibold text-[#0b1f1a] dark:text-white">{{ $project->end_date->translatedFormat('M Y') }}</span>
                                    </span>
                                </div>
                            @endif
                            @if ($durationLabel)
                                <div class="inline-flex items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-2 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                    <flux:icon.clock class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                    <span>
                                        <span class="block text-[10px] uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Durée') }}</span>
                                        <span class="font-semibold tabular-nums text-[#0b1f1a] dark:text-white">{{ $durationLabel }}</span>
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Actions principales & interaction --}}
                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        @if ($project->start_date)
                            <div class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-1.5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                <flux:icon.calendar-days class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                <span>
                                    <span class="block text-[10px] leading-tight uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Début') }}</span>
                                    <span class="block font-semibold leading-tight text-[#0b1f1a] dark:text-white">{{ $project->start_date->translatedFormat('M Y') }}</span>
                                </span>
                            </div>
                        @endif
                        @if ($project->website_url)
                            <a href="{{ $project->website_url }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex h-10 items-center gap-2 rounded-xs bg-emerald-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400">
                                <span>{{ __('Visiter le site') }}</span>
                                <flux:icon.arrow-up-right class="size-4" aria-hidden="true" />
                            </a>
                        @endif
                        @if ($project->repository_url)
                            <a href="{{ $project->repository_url }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex h-10 items-center gap-2 rounded-xs border border-emerald-950/[0.12] bg-white px-4 text-sm font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-[#d5e7df] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                <x-dynamic-component component="si-github" class="size-4 shrink-0" aria-hidden="true" />
                                <span>{{ __('Code source') }}</span>
                            </a>
                        @endif

                        <button type="button" wire:click="toggleStar" wire:loading.attr="disabled" wire:target="toggleStar" aria-pressed="{{ $isStarred ? 'true' : 'false' }}"
                            class="inline-flex h-10 items-center gap-2 rounded-xs border px-3.5 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ $isStarred ? 'border-amber-500/40 bg-amber-500/10 text-amber-800 dark:border-amber-400/35 dark:text-amber-200' : 'border-emerald-950/[0.12] bg-[#f8fbf9] text-[#345448] hover:border-amber-500/40 hover:text-amber-800 dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-amber-400/35 dark:hover:text-amber-200' }}">
                            <flux:icon.star class="size-4 {{ $isStarred ? 'fill-current text-amber-500' : '' }}" aria-hidden="true" />
                            <span>{{ $isStarred ? __('Projet étoilé') : __('Étoiler') }}</span>
                            <span class="rounded-xs bg-black/[0.06] px-1.5 py-0.5 font-mono text-xs tabular-nums dark:bg-white/[0.1]">{{ number_format($starCount) }}</span>
                        </button>

                        <button type="button" wire:click="togglePin" wire:loading.attr="disabled" wire:target="togglePin" aria-pressed="{{ $isPinned ? 'true' : 'false' }}"
                            class="inline-flex h-10 items-center gap-2 rounded-xs border px-3.5 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ $isPinned ? 'border-emerald-600/35 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/35 dark:text-emerald-300' : 'border-emerald-950/[0.12] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.12] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300' }}">
                            <flux:icon.bookmark class="size-4 {{ $isPinned ? 'fill-current' : '' }}" aria-hidden="true" />
                            <span>{{ $isPinned ? __('Épinglé sur mon profil') : __('Épingler sur mon profil') }}</span>
                        </button>
                    </div>
                    @error('projectPin')
                        <p class="mt-2.5 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Colonne droite : Aperçu média cadré --}}
                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-[#f8fbf9] dark:border-white/[0.09] dark:bg-[#0c1815]">
                        <div class="relative aspect-[16/10] w-full overflow-hidden">
                            @if ($coverUrl)
                                <img src="{{ $coverUrl }}" alt="{{ $project->localized('title') }}" loading="eager" fetchpriority="high" decoding="async" class="absolute inset-0 size-full object-contain">
                            @else
                                <div aria-hidden="true" class="absolute inset-0 grid place-items-center bg-[#eaf5ef] [background-image:linear-gradient(to_right,rgba(16,185,129,0.07)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.07)_1px,transparent_1px)] [background-size:28px_28px] dark:bg-[#0c1815]">
                                    <span class="grid size-14 place-items-center border border-emerald-600/15 bg-white/70 text-emerald-700 dark:border-emerald-400/15 dark:bg-[#08120e] dark:text-emerald-300">
                                        <flux:icon.rectangle-stack class="size-7" aria-hidden="true" />
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== CONTENU & ASIDE ==================== --}}
    <section class="relative py-10 sm:py-14 lg:py-16">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-10 lg:px-8">
            <main class="min-w-0 space-y-10">
                {{-- Contenu principal dans une carte éditoriale propre --}}
                <article class="rounded-md border border-emerald-950/[0.045] bg-white p-5 sm:p-8 lg:p-10 dark:border-white/[0.055] dark:bg-[#0c1815]">
                    <div class="mb-6 flex items-center justify-between gap-3 border-b border-emerald-950/[0.05] pb-4 dark:border-white/[0.055]">
                        <p class="inline-flex items-center gap-2 font-sans text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">
                            <flux:icon.document-text class="size-4 shrink-0" aria-hidden="true" />
                            {{ __('Présentation & Architecture') }}
                        </p>
                        <span class="font-sans text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Dossier complet') }}</span>
                    </div>
                    <div class="fi-prose max-w-[74ch] overflow-hidden prose-headings:tracking-tight prose-a:text-emerald-700 dark:prose-a:text-emerald-400" wire:ignore>
                        {!! $project->renderLocalizedRichContent('content') !!}
                    </div>
                </article>

                {{-- Étude de cas (01 / 02 / 03) --}}
                @if ($this->caseStudySections !== [])
                    <section id="etude-de-cas" class="scroll-mt-24 space-y-4" aria-labelledby="project-case-study-title">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="font-sans text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Étude de cas') }}</p>
                                <h2 id="project-case-study-title" class="mt-1 font-sans text-xl font-semibold tracking-tight text-[#10231c] sm:text-2xl dark:text-white">{{ __('Du besoin à l’impact') }}</h2>
                            </div>
                            <span class="font-sans text-xs font-medium tabular-nums text-[#71877e] dark:text-[#91a89f]">01 — 0{{ count($this->caseStudySections) }}</span>
                        </div>

                        <div class="grid gap-3.5 lg:grid-cols-3">
                            @foreach ($this->caseStudySections as $section)
                                <article wire:key="project-case-study-{{ $section['field'] }}"
                                    class="flex min-w-0 flex-col rounded-md border border-emerald-950/[0.045] bg-white p-5 transition-colors hover:border-emerald-800/15 sm:p-5 dark:border-white/[0.055] dark:bg-[#0c1815] dark:hover:border-emerald-300/15">
                                    <div class="flex items-center justify-between gap-2 border-b border-emerald-950/[0.05] pb-3 dark:border-white/[0.055]">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="grid size-7 place-items-center rounded-sm border border-emerald-700/15 bg-emerald-500/[0.045] font-sans text-xs font-semibold tabular-nums text-emerald-800 dark:border-emerald-300/15 dark:text-emerald-300">{{ $section['number'] }}</span>
                                            <span class="font-sans text-[10px] font-semibold uppercase tracking-[0.1em] text-[#71877e] dark:text-[#91a89f]">{{ $section['label'] }}</span>
                                        </span>
                                        <flux:icon :name="match ($section['field']) { 'problematic' => 'exclamation-circle', 'solution' => 'cpu-chip', default => 'chart-bar' }" class="size-4 text-emerald-700/55 dark:text-emerald-300/65" aria-hidden="true" />
                                    </div>
                                    <h3 class="mt-4 font-sans text-base font-semibold tracking-tight text-[#10231c] dark:text-white">{{ $section['title'] }}</h3>
                                    <div class="fi-prose project-case-study-prose mt-2 max-w-none flex-1 text-[#4f6d63] dark:text-[#a4b9b1]">
                                        {!! $section['content'] !!}
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @script
                    <script>
                        window.hljs?.highlightAll?.();
                    </script>
                @endscript

                {{-- Galerie --}}
                @if ($this->galleryImages->isNotEmpty())
                    <section id="galerie" class="relative isolate scroll-mt-24 overflow-hidden rounded-md border border-emerald-950/[0.07] bg-linear-to-br from-white via-white to-emerald-50/45 p-5 shadow-sm shadow-emerald-950/[0.03] sm:p-7 dark:border-white/[0.07] dark:from-[#0c1815] dark:via-[#0c1815] dark:to-emerald-950/15">
                        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-0.5 bg-linear-to-r from-emerald-600 via-teal-400 to-transparent dark:from-emerald-300 dark:via-teal-400"></div>
                        <div class="relative mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-emerald-950/[0.06] pb-4 dark:border-white/[0.06]">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 shrink-0 place-items-center border border-emerald-600/15 bg-emerald-50/80 text-emerald-800 dark:border-emerald-400/15 dark:bg-emerald-400/[0.07] dark:text-emerald-300">
                                    <flux:icon.photo class="size-5" aria-hidden="true" />
                                </span>
                                <div>
                                    <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.15em] text-emerald-700 dark:text-emerald-400">{{ __('Captures & aperçus') }}</p>
                                    <h2 class="mt-0.5 text-xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Galerie du projet') }}</h2>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-sm border border-emerald-950/[0.07] bg-white/80 px-2.5 py-1.5 font-mono text-xs font-semibold tabular-nums text-[#4f6d63] dark:border-white/[0.07] dark:bg-[#08120e]/80 dark:text-[#9cb2a9]">
                                <flux:icon.photo class="size-3.5 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                {{ $this->galleryImages->count() }} {{ $this->galleryImages->count() > 1 ? __('médias') : __('média') }}
                            </span>
                        </div>

                        <div x-data="{
                            images: @js($this->galleryImages->values()),
                            lightboxOpen: false,
                            imageLoading: false,
                            imageFailed: false,
                            activeIndex: 0,
                            previousBodyOverflow: '',
                            returnFocusTarget: null,
                            preloadedImage: null,
                            get activeImage() { return this.images[this.activeIndex] ?? null; },
                            open(index, trigger) {
                                if (!this.images[index]) return;

                                this.activeIndex = index;
                                this.imageLoading = true;
                                this.imageFailed = false;
                                this.returnFocusTarget = trigger;
                                this.previousBodyOverflow = document.body.style.overflow;
                                this.lightboxOpen = true;
                                document.body.style.overflow = 'hidden';
                                this.$nextTick(() => {
                                    this.$refs.closeButton?.focus();
                                    this.preloadNext();
                                });
                            },
                            close() {
                                if (!this.lightboxOpen) return;

                                this.lightboxOpen = false;
                                this.imageLoading = false;
                                this.imageFailed = false;
                                document.body.style.overflow = this.previousBodyOverflow;
                                const trigger = this.returnFocusTarget;
                                this.returnFocusTarget = null;
                                this.$nextTick(() => trigger?.focus());
                            },
                            setActive(index) {
                                if (this.images.length === 0) return;

                                this.activeIndex = (index + this.images.length) % this.images.length;
                                this.imageLoading = true;
                                this.imageFailed = false;
                                this.preloadNext();
                            },
                            prev() { this.setActive(this.activeIndex - 1); },
                            next() { this.setActive(this.activeIndex + 1); },
                            preloadNext() {
                                if (this.images.length < 2) return;

                                const nextImage = this.images[(this.activeIndex + 1) % this.images.length];
                                if (!nextImage?.url) return;

                                this.preloadedImage = new Image();
                                this.preloadedImage.decoding = 'async';
                                this.preloadedImage.src = nextImage.url;
                            },
                            trapFocus(event) {
                                const buttons = Array.from(this.$refs.dialog?.querySelectorAll('button:not([disabled])') ?? [])
                                    .filter((button) => button.getClientRects().length > 0);
                                if (buttons.length === 0) return;

                                const first = buttons[0];
                                const last = buttons[buttons.length - 1];
                                if (event.shiftKey && document.activeElement === first) {
                                    event.preventDefault();
                                    last.focus();
                                } else if (!event.shiftKey && document.activeElement === last) {
                                    event.preventDefault();
                                    first.focus();
                                }
                            },
                        }" @keydown.escape.window="close()"
                            @keydown.arrow-left.window="lightboxOpen && prev()"
                            @keydown.arrow-right.window="lightboxOpen && next()"
                            x-on:livewire:navigating.window="close()" @pagehide.window="close()">

                            <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-3">
                                @foreach ($this->galleryImages as $index => $image)
                                    <button type="button" @click="open({{ $index }}, $event.currentTarget)"
                                        aria-label="{{ __('Agrandir l’image') }} {{ $index + 1 }} : {{ $image['title'] }}"
                                        class="group flex min-w-0 cursor-zoom-in flex-col overflow-hidden rounded-sm border border-emerald-950/[0.07] bg-white text-left transition-colors duration-200 hover:border-emerald-700/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/35 focus-visible:ring-offset-2 dark:border-white/[0.07] dark:bg-[#0c1815] dark:hover:border-emerald-300/25 dark:focus-visible:ring-offset-[#0c1815]">
                                        <span x-data="{ imageFailed: false }" class="relative grid aspect-[4/3] w-full place-items-center overflow-hidden bg-[#f4faf7] p-2.5 sm:p-3 dark:bg-[#08120e]">
                                            <img x-show="!imageFailed" loading="lazy" decoding="async" src="{{ $image['thumb'] }}"
                                                alt="{{ $image['alt'] }}" x-on:error="imageFailed = true"
                                                class="size-full object-contain transition-transform duration-200 group-hover:scale-[1.015] motion-reduce:transition-none">
                                            <span x-cloak x-show="imageFailed" role="status" class="flex flex-col items-center gap-2 text-center text-xs text-[#536c62] dark:text-[#a4b9b0]">
                                                <flux:icon.photo class="size-6" aria-hidden="true" />
                                                {{ __('Aperçu indisponible') }}
                                            </span>
                                            <span class="absolute right-2 top-2 rounded-sm border border-white/15 bg-zinc-950/65 px-1.5 py-0.5 font-mono text-[10px] text-white/90 backdrop-blur-sm">{{ sprintf('%02d', $index + 1) }}</span>
                                            <span class="absolute bottom-2 right-2 grid size-7 place-items-center border border-white/15 bg-zinc-950/60 text-white/90 opacity-0 transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100 motion-reduce:transition-none">
                                                <flux:icon.magnifying-glass-plus class="size-3.5" aria-hidden="true" />
                                            </span>
                                        </span>
                                        <span class="flex min-h-[4.25rem] items-start justify-between gap-3 border-t border-emerald-950/[0.06] px-3 py-2.5 dark:border-white/[0.06]">
                                            <span class="min-w-0 flex-1">
                                                <span class="block line-clamp-1 text-xs font-semibold text-[#345448] dark:text-[#d2e2da]">{{ $image['title'] }}</span>
                                                <span class="mt-1 block line-clamp-2 text-[11px] leading-relaxed text-[#71877e] dark:text-[#91a89f]">{{ $image['description'] }}</span>
                                            </span>
                                            <flux:icon.arrow-up-right class="size-3.5 shrink-0 text-[#91a89f] transition-colors group-hover:text-emerald-700 dark:group-hover:text-emerald-300" aria-hidden="true" />
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            {{-- Lightbox --}}
                            <template x-teleport="body">
                                <div x-show="lightboxOpen" x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                    class="fixed inset-0 z-200 flex flex-col bg-[#f8fbf9]/[0.98] text-[#14251d] backdrop-blur-sm motion-reduce:transition-none dark:bg-zinc-950/95 dark:text-white"
                                    role="dialog" aria-modal="true" aria-label="{{ __('Galerie du projet') }}"
                                    x-ref="dialog" @keydown.tab="trapFocus($event)" @click.self="close()" x-cloak>
                                    <div class="flex shrink-0 items-center justify-between gap-3 border-b border-emerald-950/10 bg-white/80 px-4 py-3 dark:border-white/10 dark:bg-black/10 sm:px-6">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span aria-live="polite" aria-atomic="true" class="shrink-0 rounded-xs bg-emerald-600/10 px-2.5 py-1 font-mono text-xs font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300">
                                                {{ __('Galerie') }} <span x-text="activeIndex + 1"></span>/<span x-text="images.length"></span>
                                            </span>
                                            <p class="min-w-0 truncate text-sm font-semibold text-[#14251d] dark:text-white" x-text="activeImage?.title || ''"></p>
                                        </div>
                                        <button x-ref="closeButton" type="button" @click="close()"
                                            class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-950/10 bg-white text-[#345448] transition-colors hover:border-emerald-700/30 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/40 dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:bg-white/15"
                                            aria-label="{{ __('Fermer') }}">
                                            <flux:icon.x-mark class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>

                                    <div class="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden px-14 py-4 sm:px-20">
                                        <button x-show="images.length > 1" type="button" @click="prev()"
                                            class="absolute left-2 z-10 grid size-11 place-items-center rounded-xs border border-emerald-950/10 bg-white/90 text-[#345448] transition-colors hover:border-emerald-600/30 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/40 dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:border-emerald-400/50 dark:hover:bg-emerald-500/20 sm:left-5"
                                            aria-label="{{ __('Image précédente') }}">
                                            <flux:icon.chevron-left class="size-5" aria-hidden="true" />
                                        </button>

                                        <div class="relative flex min-h-[14rem] w-full max-w-5xl flex-col items-center justify-center gap-4 sm:min-h-[22rem]">
                                            <div x-show="imageLoading" role="status" class="absolute inset-0 z-10 grid place-content-center justify-items-center gap-3 bg-[#f8fbf9]/85 text-sm text-[#536c62] dark:bg-zinc-950/75 dark:text-zinc-300">
                                                <span aria-hidden="true" class="size-7 animate-spin rounded-full border-2 border-emerald-700/20 border-t-emerald-700 motion-reduce:animate-none dark:border-emerald-300/20 dark:border-t-emerald-300"></span>
                                                {{ __('Chargement de l’image…') }}
                                            </div>
                                            <div x-show="imageFailed" role="alert" class="absolute inset-0 z-10 grid place-content-center justify-items-center gap-3 bg-[#f8fbf9]/95 px-6 text-center text-sm text-[#536c62] dark:bg-zinc-950/90 dark:text-zinc-300">
                                                <flux:icon.exclamation-triangle class="size-7 text-amber-700 dark:text-amber-300" aria-hidden="true" />
                                                {{ __('Impossible de charger cette image. Réessayez ou choisissez une autre image.') }}
                                            </div>
                                            <template x-if="activeImage">
                                                <img x-show="!imageFailed" :src="activeImage.url" :alt="activeImage.alt || activeImage.description || ''"
                                                    loading="eager" decoding="async" fetchpriority="high"
                                                    @load="imageLoading = false; imageFailed = false"
                                                    x-on:error="imageLoading = false; imageFailed = true"
                                                    :class="imageLoading ? 'opacity-0' : 'opacity-100'"
                                                    class="max-h-[56vh] w-auto max-w-full rounded-xs object-contain transition-opacity duration-150 motion-reduce:transition-none sm:max-h-[62vh]">
                                            </template>
                                            <div class="w-full max-w-2xl rounded-sm border border-emerald-950/10 bg-white/90 px-4 py-3 text-center dark:border-white/10 dark:bg-white/[0.04]">
                                                <p class="text-sm font-semibold text-[#14251d] dark:text-white" x-text="activeImage?.title || ''"></p>
                                                <p class="mt-1 text-xs leading-relaxed text-[#536c62] dark:text-zinc-400" x-text="activeImage?.description || activeImage?.alt || ''"></p>
                                            </div>
                                        </div>

                                        <button x-show="images.length > 1" type="button" @click="next()"
                                            class="absolute right-2 z-10 grid size-11 place-items-center rounded-xs border border-emerald-950/10 bg-white/90 text-[#345448] transition-colors hover:border-emerald-600/30 hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/40 dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:border-emerald-400/50 dark:hover:bg-emerald-500/20 sm:right-5"
                                            aria-label="{{ __('Image suivante') }}">
                                            <flux:icon.chevron-right class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>

                                    <div class="shrink-0 border-t border-emerald-950/10 bg-white/85 px-4 py-3 dark:border-white/10 dark:bg-zinc-900/70">
                                        <div class="flex items-center justify-center gap-2 overflow-x-auto pb-1">
                                            <template x-for="(img, i) in images" :key="img.id || i">
                                                <button type="button" @click="setActive(i)"
                                                    :class="activeIndex === i ? 'opacity-100 ring-2 ring-emerald-400' : 'opacity-45 hover:opacity-80'"
                                                    :aria-current="activeIndex === i ? 'true' : null"
                                                    :aria-label="'Afficher l’image ' + (i + 1) + ' : ' + (img.title || '')"
                                                    class="relative h-12 w-16 shrink-0 overflow-hidden rounded-xs border border-emerald-950/10 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/50 dark:border-white/10">
                                                    <img :src="img.thumb" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover">
                                                </button>
                                            </template>
                                        </div>
                                        <p class="mt-2 text-center text-[11px] text-[#71877e] dark:text-zinc-400">{{ __('← → pour naviguer ·') }} <kbd class="rounded-xs border border-emerald-950/10 bg-white px-1.5 py-0.5 font-mono text-[#345448] dark:border-white/10 dark:bg-zinc-800 dark:text-zinc-300">Esc</kbd> {{ __('pour fermer') }}</p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>
                @endif

                {{-- Documents PDF (corrigé : aligné dans la colonne principale) --}}
                @if ($documentMedia->isNotEmpty())
                    <section id="documents" class="scroll-mt-24 rounded-md border border-emerald-950/[0.045] bg-white p-5 sm:p-7 dark:border-white/[0.055] dark:bg-[#0c1815]">
                        <div class="mb-5 flex items-center justify-between gap-3 border-b border-emerald-950/[0.05] pb-3.5 dark:border-white/[0.055]">
                            <div>
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Ressources') }}</p>
                                <h2 class="mt-0.5 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Documents du projet') }}</h2>
                            </div>
                            <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 font-mono text-xs font-semibold tabular-nums text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                                {{ $documentMedia->count() }} PDF
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($documentMedia as $pdf)
                                <x-pdf-viewer :pdfUrl="$pdf->getUrl()"
                                    label="{{ $pdf->name ?? ($pdf->file_name ?? 'Lire le document') }}"
                                    modalTitle="{{ $pdf->name ?? ($pdf->file_name ?? 'Document PDF') }}"
                                    buttonClass="group flex w-full items-center gap-3 rounded-xs border border-emerald-950/[0.09] bg-[#f8fbf9] p-3.5 text-left transition-colors hover:border-emerald-600/35 hover:bg-emerald-50/50 dark:border-white/[0.09] dark:bg-[#08120e] dark:hover:border-emerald-400/35 dark:hover:bg-[#10221c]">
                                    <template x-slot:icon>
                                        <span class="grid size-9 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300">
                                            <flux:icon.document-arrow-down class="size-4" aria-hidden="true" />
                                        </span>
                                    </template>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ $pdf->name ?? ($pdf->file_name ?? 'Document') }}</span>
                                        <span class="block font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ round($pdf->size / 1024) }} KB · PDF</span>
                                    </span>
                                </x-pdf-viewer>
                            @endforeach
                        </div>
                    </section>
                @endif
            </main>

            {{-- ==================== ASIDE STICKY ==================== --}}
            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start" aria-label="{{ __('Informations clés du projet') }}">
                <section class="overflow-hidden rounded-md border border-emerald-950/[0.045] bg-white dark:border-white/[0.055] dark:bg-[#0c1815]">
                    <div class="border-b border-emerald-950/[0.05] px-4 py-3.5 dark:border-white/[0.055]">
                        <p class="font-sans text-[10px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Repères du projet') }}</p>
                        <h2 class="mt-0.5 font-sans text-base font-semibold text-[#10231c] dark:text-white">{{ __('Informations clés') }}</h2>
                    </div>

                    <dl class="divide-y divide-emerald-950/[0.045] px-4 text-sm dark:divide-white/[0.05]">
                        <div class="flex items-center justify-between gap-3 py-3">
                            <dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('État') }}</dt>
                            <dd class="inline-flex items-center gap-1.5 font-semibold text-[#0b1f1a] dark:text-white">
                                <span class="size-2 rounded-full {{ $project->status === 'completed' ? 'bg-emerald-500' : ($project->status === 'ongoing' ? 'bg-amber-500' : 'bg-sky-500') }}" aria-hidden="true"></span>
                                {{ $statusMeta['label'] }}
                            </dd>
                        </div>
                        @if ($project->location)
                            <div class="flex items-center justify-between gap-3 py-3">
                                <dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Lieu') }}</dt>
                                <dd class="text-right font-semibold text-[#0b1f1a] dark:text-white">{{ $project->location }}</dd>
                            </div>
                        @endif
                        @if ($project->start_date)
                            <div class="flex items-center justify-between gap-3 py-3">
                                <dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Début') }}</dt>
                                <dd class="text-right font-mono text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $project->start_date->translatedFormat('d M Y') }}</dd>
                            </div>
                        @endif
                        @if ($project->end_date)
                            <div class="flex items-center justify-between gap-3 py-3">
                                <dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Fin') }}</dt>
                                <dd class="text-right font-mono text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ $project->end_date->translatedFormat('d M Y') }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-3 py-3">
                            <dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Galerie') }}</dt>
                            <dd class="font-mono text-xs font-semibold tabular-nums text-[#0b1f1a] dark:text-white">{{ $this->galleryImages->count() }} {{ __('médias') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3">
                            <dt class="text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Étoiles') }}</dt>
                            <dd class="inline-flex items-center gap-1 font-mono text-xs font-semibold tabular-nums text-amber-700 dark:text-amber-300">
                                <flux:icon.star variant="solid" class="size-3.5 text-amber-500" aria-hidden="true" />
                                {{ number_format($starCount) }}
                            </dd>
                        </div>
                    </dl>

                    @if ($project->tags->isNotEmpty())
                        <div class="border-t border-emerald-950/[0.05] px-4 py-3.5 dark:border-white/[0.055]">
                            <h3 class="font-sans text-[10px] font-semibold uppercase tracking-[0.12em] text-[#71877e] dark:text-[#91a89f]">{{ __('Technologies & thèmes') }}</h3>
                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                @foreach ($project->tags as $tag)
                                    <span class="rounded-sm border border-emerald-700/10 bg-emerald-500/[0.035] px-2 py-1 font-sans text-xs font-medium text-[#345448] dark:border-emerald-300/10 dark:text-[#b8cdc4]">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($this->caseStudySections !== [] || $this->galleryImages->isNotEmpty() || $documentMedia->isNotEmpty())
                        <nav aria-label="{{ __('Sommaire du projet') }}" class="border-t border-emerald-950/[0.05] px-4 py-3.5 dark:border-white/[0.055]">
                            <p class="font-sans text-[10px] font-semibold uppercase tracking-[0.12em] text-[#71877e] dark:text-[#91a89f]">{{ __('Accès rapide') }}</p>
                            <ul class="mt-2 space-y-0.5 text-[13px] font-medium">
                                @if ($this->caseStudySections !== [])
                                    <li><a href="#etude-de-cas" class="flex items-center justify-between rounded-sm px-2 py-2 text-[#345448] transition-colors hover:bg-emerald-500/[0.045] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/30 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Étude de cas') }}</span><flux:icon.arrow-down class="size-3 opacity-55" /></a></li>
                                @endif
                                @if ($this->galleryImages->isNotEmpty())
                                    <li><a href="#galerie" class="flex items-center justify-between rounded-sm px-2 py-2 text-[#345448] transition-colors hover:bg-emerald-500/[0.045] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/30 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Galerie') }}</span><flux:icon.arrow-down class="size-3 opacity-55" /></a></li>
                                @endif
                                @if ($documentMedia->isNotEmpty())
                                    <li><a href="#documents" class="flex items-center justify-between rounded-sm px-2 py-2 text-[#345448] transition-colors hover:bg-emerald-500/[0.045] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/30 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Documents PDF') }}</span><flux:icon.arrow-down class="size-3 opacity-55" /></a></li>
                                @endif
                                <li><a href="#avis-projet" class="flex items-center justify-between rounded-sm px-2 py-2 text-[#345448] transition-colors hover:bg-emerald-500/[0.045] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/30 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Avis & retours') }}</span><flux:icon.arrow-down class="size-3 opacity-55" /></a></li>
                            </ul>
                        </nav>
                    @endif
                </section>

                {{-- CTA projet similaire --}}
                <section class="rounded-md border border-emerald-800/[0.08] bg-emerald-500/[0.025] p-4 dark:border-emerald-300/[0.08] dark:bg-emerald-300/[0.035]">
                    <p class="font-sans text-[10px] font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:text-emerald-300">{{ __('Besoin similaire ?') }}</p>
                    <h3 class="mt-2 font-sans text-base font-semibold leading-snug text-[#10231c] dark:text-white">{{ __('Concevons votre prochaine architecture.') }}</h3>
                    <p class="mt-1.5 font-sans text-[13px] leading-5 text-[#5c746a] dark:text-[#a4b9b1]">{{ __('Estimez le scope et le budget de votre projet en quelques minutes.') }}</p>
                    <div class="relative mt-4 flex flex-col gap-2">
                        <a href="{{ route('work-with-us') }}" wire:navigate class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-sm bg-emerald-800 px-3 text-[13px] font-semibold text-white transition-colors hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 dark:bg-emerald-400 dark:text-[#06130e] dark:hover:bg-emerald-300">
                            <span>{{ __('Configurer un projet') }}</span>
                            <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-sm px-3 text-[13px] font-medium text-[#345448] transition-colors hover:bg-emerald-500/[0.06] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/30 dark:text-[#c5d5ce] dark:hover:text-emerald-300">
                            <span>{{ __('Me contacter') }}</span>
                        </a>
                    </div>
                </section>

                <x-content-share :title="$project->localized('title')" :label="__('Partager ce projet')" />
            </aside>
        </div>
    </section>

    {{-- ==================== AVIS & COMMENTAIRES ==================== --}}
    <section id="avis-projet" class="scroll-mt-24 border-t border-emerald-950/[0.08] bg-white py-12 sm:py-16 dark:border-white/[0.08] dark:bg-[#08120e]" aria-labelledby="project-reviews-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-7 max-w-3xl">
                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400">{{ __('Retour d’expérience') }}</p>
                <h2 id="project-reviews-title" class="mt-2 text-2xl font-bold tracking-tight text-[#0b1f1a] sm:text-3xl dark:text-white">{{ __('Votre avis sur ce projet') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Partagez votre retour et aidez les visiteurs à mieux comprendre cette réalisation.') }}</p>
            </div>
            <livewire:comments.comments commentableType="App\Models\Project" :commentableId="$project->id" />
        </div>
    </section>
</div>
