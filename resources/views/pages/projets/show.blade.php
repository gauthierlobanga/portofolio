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
        $view->title($this->project->localized('title'));

        $imageUrl = $this->project->getFirstMediaUrl('cover') ?: asset('images/logo-app.svg');
        $description = $this->project->localizedPlainText('excerpt') ?: $this->project->localizedPlainText('content');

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
        return $this->project->getMedia('gallery')->map(
            fn ($media) => [
                'url' => $media->getUrl(),
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'title' => $media->getCustomProperty('title') ?: $media->name,
                'description' => $media->getCustomProperty('description') ?: '',
                'alt' => $media->getCustomProperty('alt') ?: $this->project->localized('title').' – '.($media->name ?: 'Galerie'),
            ],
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

                    <h1 class="mt-4 text-balance text-3xl font-bold leading-[1.08] tracking-tight text-[#0b1f1a] sm:text-4xl lg:text-[2.85rem] dark:text-white">
                        {{ $project->localized('title') }}
                    </h1>

                    <div class="mt-4 max-w-2xl">
                        @if ($project->localized('excerpt'))
                            <div class="fi-prose text-sm leading-7 text-[#4f6d63] sm:text-base dark:text-[#a4b9b1]">{!! $project->renderLocalizedRichContent('excerpt') !!}</div>
                        @else
                            <p class="text-sm leading-7 text-[#4f6d63] sm:text-base dark:text-[#a4b9b1]">{{ __('Une réalisation pensée pour transformer un besoin concret en une solution utile, fiable et pérenne.') }}</p>
                        @endif
                    </div>

                    {{-- Méta rapide --}}
                    @if ($project->start_date || $project->end_date || $durationLabel)
                        <div class="mt-6 flex flex-wrap items-center gap-3 text-xs">
                            @if ($project->start_date)
                                <div class="inline-flex items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-2 dark:border-white/[0.08] dark:bg-[#0c1815]">
                                    <flux:icon.calendar-days class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                                    <span>
                                        <span class="block text-[10px] uppercase tracking-wider text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Début') }}</span>
                                        <span class="font-semibold text-[#0b1f1a] dark:text-white">{{ $project->start_date->translatedFormat('M Y') }}</span>
                                    </span>
                                </div>
                            @endif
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
                        <div class="flex h-9 items-center justify-between border-b border-emerald-950/[0.08] bg-white px-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                            <div class="flex items-center gap-1.5" aria-hidden="true">
                                <span class="size-2 rounded-full bg-emerald-500/60"></span>
                                <span class="size-2 rounded-full bg-amber-500/45"></span>
                                <span class="size-2 rounded-full bg-zinc-400/35"></span>
                            </div>
                            <span class="truncate font-mono text-[10px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $project->slug }}</span>
                        </div>
                        <div class="relative aspect-[16/10] w-full overflow-hidden">
                            @if ($coverUrl)
                                <img src="{{ $coverUrl }}" alt="{{ $project->localized('title') }}" loading="eager" fetchpriority="high" class="h-full w-full object-contain p-3">
                            @else
                                <div class="relative flex h-full w-full flex-col items-center justify-center gap-3 overflow-hidden bg-gradient-to-br from-[#eef7f3] via-[#f8fbf9] to-[#e4f2ec] p-6 text-center dark:from-[#0a1914] dark:via-[#08120e] dark:to-[#0f241c]">
                                    <div aria-hidden="true" class="absolute inset-0 opacity-65 [background-image:linear-gradient(to_right,rgba(16,185,129,0.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.08)_1px,transparent_1px)] [background-size:24px_24px]"></div>
                                    <span class="relative grid size-14 place-items-center rounded-xs border border-emerald-600/20 bg-white text-emerald-700 dark:border-emerald-400/20 dark:bg-[#0c1815] dark:text-emerald-300">
                                        <flux:icon.rectangle-stack class="size-7" aria-hidden="true" />
                                    </span>
                                    <p class="relative font-mono text-xs font-medium uppercase tracking-[0.14em] text-[#4f6d63] dark:text-[#9cb2a9]">{{ __('Étude de cas technique') }}</p>
                                </div>
                            @endif
                        </div>
                        @if ($project->tags->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 border-t border-emerald-950/[0.08] bg-white px-3.5 py-2.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                                @foreach ($project->tags->take(5) as $tag)
                                    <span class="inline-flex items-center rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2 py-0.5 font-mono text-[10px] font-medium text-[#3d5c50] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4]">
                                        {{ $tag->name }}
                                    </span>
                                @endforeach
                                @if ($project->tags->count() > 5)
                                    <span class="inline-flex items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-1.5 py-0.5 font-mono text-[10px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">+{{ $project->tags->count() - 5 }}</span>
                                @endif
                            </div>
                        @endif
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
                <article class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:p-8 lg:p-10 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="mb-6 flex items-center justify-between gap-3 border-b border-emerald-950/[0.07] pb-4 dark:border-white/[0.07]">
                        <p class="inline-flex items-center gap-2 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                            <flux:icon.document-text class="size-4 shrink-0" aria-hidden="true" />
                            {{ __('Présentation & Architecture') }}
                        </p>
                        <span class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Dossier complet') }}</span>
                    </div>
                    <div class="fi-prose max-w-[74ch] overflow-hidden prose-headings:tracking-tight prose-a:text-emerald-700 dark:prose-a:text-emerald-400" wire:ignore>
                        {!! $project->renderLocalizedRichContent('content') !!}
                    </div>
                </article>

                {{-- Étude de cas (01 / 02 / 03) --}}
                @if ($this->caseStudySections !== [])
                    <section id="etude-de-cas" class="scroll-mt-24 space-y-5" aria-labelledby="project-case-study-title">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Étude de cas') }}</p>
                                <h2 id="project-case-study-title" class="mt-1 text-2xl font-bold tracking-tight text-[#0b1f1a] sm:text-3xl dark:text-white">{{ __('Du besoin à l’impact') }}</h2>
                            </div>
                            <span class="font-mono text-xs tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">01 — 0{{ count($this->caseStudySections) }}</span>
                        </div>

                        <div class="grid gap-4 lg:grid-cols-3">
                            @foreach ($this->caseStudySections as $section)
                                <article wire:key="project-case-study-{{ $section['field'] }}"
                                    class="group relative flex min-w-0 flex-col rounded-sm border border-emerald-950/[0.08] bg-white p-5 transition-colors hover:border-emerald-600/35 sm:p-6 dark:border-white/[0.08] dark:bg-[#0c1815] dark:hover:border-emerald-400/35">
                                    <div class="flex items-center justify-between gap-2 border-b border-emerald-950/[0.06] pb-3.5 dark:border-white/[0.06]">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="grid size-7 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.08] font-mono text-xs font-bold tabular-nums text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ $section['number'] }}</span>
                                            <span class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ $section['label'] }}</span>
                                        </span>
                                        <flux:icon :name="match ($section['field']) { 'problematic' => 'exclamation-circle', 'solution' => 'cpu-chip', default => 'chart-bar' }" class="size-4 text-emerald-700/70 dark:text-emerald-400/70" aria-hidden="true" />
                                    </div>
                                    <h3 class="mt-4 text-lg font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ $section['title'] }}</h3>
                                    <div class="fi-prose mt-2.5 max-w-none flex-1 text-sm leading-6 text-[#4f6d63] dark:text-[#a4b9b1]">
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
                    @php
                        $galleryJson = json_encode(
                            $this->galleryImages->values()->toArray(),
                            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
                        );
                    @endphp

                    <section id="galerie" class="scroll-mt-24 rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:p-7 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <div class="mb-5 flex items-center justify-between gap-3 border-b border-emerald-950/[0.07] pb-3.5 dark:border-white/[0.07]">
                            <div>
                                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Captures & Aperçus') }}</p>
                                <h2 class="mt-0.5 text-xl font-bold tracking-tight text-[#0b1f1a] dark:text-white">{{ __('Galerie') }}</h2>
                            </div>
                            <span class="rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 py-1 font-mono text-xs font-semibold tabular-nums text-[#4f6d63] dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#9cb2a9]">
                                {{ $this->galleryImages->count() }} {{ $this->galleryImages->count() > 1 ? __('médias') : __('média') }}
                            </span>
                        </div>

                        <div x-data="{
                            images: {{ $galleryJson }},
                            lightboxOpen: false,
                            activeIndex: 0,
                            get activeImage() { return this.images[this.activeIndex]; },
                            open(index) {
                                this.activeIndex = index;
                                this.lightboxOpen = true;
                                document.body.style.overflow = 'hidden';
                            },
                            close() {
                                this.lightboxOpen = false;
                                document.body.style.overflow = '';
                            },
                            prev() { this.activeIndex = (this.activeIndex - 1 + this.images.length) % this.images.length; },
                            next() { this.activeIndex = (this.activeIndex + 1) % this.images.length; },
                        }" @keydown.escape.window="close()"
                            @keydown.arrow-left.window="lightboxOpen && prev()"
                            @keydown.arrow-right.window="lightboxOpen && next()">

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($this->galleryImages as $index => $image)
                                    <button type="button" @click="open({{ $index }})"
                                        class="group relative aspect-[4/3] cursor-zoom-in overflow-hidden rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] transition-colors hover:border-emerald-600/40 dark:border-white/[0.08] dark:bg-[#08120e] dark:hover:border-emerald-400/40">
                                        <img loading="lazy" decoding="async" src="{{ $image['thumb'] }}"
                                            alt="{{ $image['alt'] }}"
                                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                        <div class="absolute inset-0 bg-gradient-to-t from-zinc-950/70 via-zinc-950/10 to-transparent opacity-0 transition-opacity duration-200 group-hover:opacity-100"></div>
                                        <div class="absolute inset-x-0 bottom-0 flex items-center justify-between gap-2 p-2.5 opacity-0 transition-opacity duration-200 group-hover:opacity-100">
                                            <span class="truncate text-xs font-medium text-white">{{ $image['title'] ?: __('Agrandir') }}</span>
                                            <span class="grid size-6 shrink-0 place-items-center rounded-xs bg-emerald-500 text-[#04120c]">
                                                <flux:icon.magnifying-glass-plus class="size-3.5" aria-hidden="true" />
                                            </span>
                                        </div>
                                        <span class="absolute right-2 top-2 rounded-xs bg-zinc-950/65 px-1.5 py-0.5 font-mono text-[10px] text-white/90">{{ $index + 1 }}/{{ $this->galleryImages->count() }}</span>
                                    </button>
                                @endforeach
                            </div>

                            {{-- Lightbox --}}
                            <template x-teleport="body">
                                <div x-show="lightboxOpen" x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                    class="fixed inset-0 z-200 flex flex-col bg-zinc-950/95 backdrop-blur-sm" wire:cloak>
                                    <div class="flex shrink-0 items-center justify-between border-b border-white/10 px-4 py-3 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span class="rounded-xs bg-emerald-500/20 px-2.5 py-1 font-mono text-xs font-semibold text-emerald-300">
                                                {{ __('Galerie') }} <span x-text="activeIndex + 1"></span>/<span x-text="images.length"></span>
                                            </span>
                                            <p class="hidden max-w-xs truncate text-sm font-medium text-white sm:block" x-text="activeImage?.title || ''"></p>
                                        </div>
                                        <button type="button" @click="close()"
                                            class="grid size-9 place-items-center rounded-xs border border-white/15 bg-white/5 text-white transition hover:bg-white/15"
                                            aria-label="{{ __('Fermer') }}">
                                            <flux:icon.x-mark class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>

                                    <div class="relative flex flex-1 items-center justify-center overflow-hidden px-14 py-4 sm:px-20">
                                        <button type="button" @click="prev()"
                                            class="absolute left-3 z-10 grid size-10 place-items-center rounded-xs border border-white/15 bg-white/5 text-white transition hover:border-emerald-400/50 hover:bg-emerald-500/20 sm:left-5"
                                            aria-label="{{ __('Image précédente') }}">
                                            <flux:icon.chevron-left class="size-5" aria-hidden="true" />
                                        </button>

                                        <div class="flex max-h-full max-w-5xl flex-col items-center gap-4">
                                            <img :src="activeImage?.url" :alt="activeImage?.alt || ''"
                                                class="max-h-[60vh] w-auto max-w-full rounded-xs object-contain sm:max-h-[66vh]">
                                            <div class="w-full max-w-2xl text-center" x-show="activeImage?.title || activeImage?.description">
                                                <p class="text-sm font-semibold text-white" x-text="activeImage?.title"></p>
                                                <p class="mt-1 text-xs leading-relaxed text-zinc-400" x-text="activeImage?.description" x-show="activeImage?.description"></p>
                                            </div>
                                        </div>

                                        <button type="button" @click="next()"
                                            class="absolute right-3 z-10 grid size-10 place-items-center rounded-xs border border-white/15 bg-white/5 text-white transition hover:border-emerald-400/50 hover:bg-emerald-500/20 sm:right-5"
                                            aria-label="{{ __('Image suivante') }}">
                                            <flux:icon.chevron-right class="size-5" aria-hidden="true" />
                                        </button>
                                    </div>

                                    <div class="shrink-0 border-t border-white/10 bg-zinc-900/70 px-4 py-3">
                                        <div class="flex items-center justify-center gap-2 overflow-x-auto pb-1">
                                            <template x-for="(img, i) in images" :key="i">
                                                <button type="button" @click="activeIndex = i"
                                                    :class="activeIndex === i ? 'opacity-100 ring-2 ring-emerald-400' : 'opacity-45 hover:opacity-80'"
                                                    class="relative h-12 w-16 shrink-0 overflow-hidden rounded-xs transition">
                                                    <img :src="img.thumb" :alt="img.alt || ''" class="h-full w-full object-cover">
                                                </button>
                                            </template>
                                        </div>
                                        <p class="mt-2 text-center text-[11px] text-zinc-400">{{ __('← → pour naviguer ·') }} <kbd class="rounded-xs bg-zinc-800 px-1.5 py-0.5 font-mono text-zinc-300">Esc</kbd> {{ __('pour fermer') }}</p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>
                @endif

                {{-- Documents PDF (corrigé : aligné dans la colonne principale) --}}
                @if ($documentMedia->isNotEmpty())
                    <section id="documents" class="scroll-mt-24 rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:p-7 dark:border-white/[0.08] dark:bg-[#0c1815]">
                        <div class="mb-5 flex items-center justify-between gap-3 border-b border-emerald-950/[0.07] pb-3.5 dark:border-white/[0.07]">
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
                <section class="overflow-hidden rounded-sm border border-emerald-950/[0.09] bg-white dark:border-white/[0.09] dark:bg-[#0c1815]">
                    <div class="border-b border-emerald-950/[0.07] bg-[#f8fbf9] px-5 py-4 dark:border-white/[0.07] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">{{ __('Repères du projet') }}</p>
                        <h2 class="mt-0.5 text-base font-bold text-[#0b1f1a] dark:text-white">{{ __('Informations clés') }}</h2>
                    </div>

                    <dl class="divide-y divide-emerald-950/[0.06] px-5 text-sm dark:divide-white/[0.06]">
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
                        <div class="border-t border-emerald-950/[0.07] px-5 py-4 dark:border-white/[0.07]">
                            <h3 class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Technologies & thèmes') }}</h3>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($project->tags as $tag)
                                    <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2 py-0.5 font-mono text-[11px] font-medium text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($this->caseStudySections !== [] || $this->galleryImages->isNotEmpty() || $documentMedia->isNotEmpty())
                        <nav aria-label="{{ __('Sommaire du projet') }}" class="border-t border-emerald-950/[0.07] px-5 py-4 dark:border-white/[0.07]">
                            <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Accès rapide') }}</p>
                            <ul class="mt-2.5 space-y-1 text-xs font-medium">
                                @if ($this->caseStudySections !== [])
                                    <li><a href="#etude-de-cas" class="flex items-center justify-between rounded-xs px-2 py-1.5 text-[#345448] transition-colors hover:bg-emerald-500/[0.07] hover:text-emerald-800 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Étude de cas') }}</span><flux:icon.arrow-down class="size-3" /></a></li>
                                @endif
                                @if ($this->galleryImages->isNotEmpty())
                                    <li><a href="#galerie" class="flex items-center justify-between rounded-xs px-2 py-1.5 text-[#345448] transition-colors hover:bg-emerald-500/[0.07] hover:text-emerald-800 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Galerie') }}</span><flux:icon.arrow-down class="size-3" /></a></li>
                                @endif
                                @if ($documentMedia->isNotEmpty())
                                    <li><a href="#documents" class="flex items-center justify-between rounded-xs px-2 py-1.5 text-[#345448] transition-colors hover:bg-emerald-500/[0.07] hover:text-emerald-800 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Documents PDF') }}</span><flux:icon.arrow-down class="size-3" /></a></li>
                                @endif
                                <li><a href="#avis-projet" class="flex items-center justify-between rounded-xs px-2 py-1.5 text-[#345448] transition-colors hover:bg-emerald-500/[0.07] hover:text-emerald-800 dark:text-[#b8cdc4] dark:hover:text-emerald-300"><span>{{ __('Avis & retours') }}</span><flux:icon.arrow-down class="size-3" /></a></li>
                            </ul>
                        </nav>
                    @endif
                </section>

                {{-- CTA projet similaire --}}
                <section class="relative overflow-hidden rounded-sm border border-emerald-500/25 bg-gradient-to-br from-[#081f18] via-[#0b2a20] to-[#061812] p-5 text-white">
                    <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-12 size-36 rounded-full bg-emerald-400/20 blur-2xl"></div>
                    <p class="relative font-mono text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-300">{{ __('Besoin similaire ?') }}</p>
                    <h3 class="relative mt-2 text-base font-bold leading-snug">{{ __('Concevons votre prochaine architecture.') }}</h3>
                    <p class="relative mt-1.5 text-xs leading-5 text-emerald-100/75">{{ __('Estimez le scope et le budget de votre projet en quelques minutes.') }}</p>
                    <div class="relative mt-4 flex flex-col gap-2">
                        <a href="{{ route('work-with-us') }}" wire:navigate class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xs bg-emerald-500 px-3 text-xs font-semibold text-[#04120c] transition-colors hover:bg-emerald-400">
                            <span>{{ __('Configurer un projet') }}</span>
                            <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xs border border-white/20 bg-white/[0.06] px-3 text-xs font-semibold text-white transition-colors hover:bg-white/[0.12]">
                            <span>{{ __('Me contacter') }}</span>
                        </a>
                    </div>
                </section>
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
