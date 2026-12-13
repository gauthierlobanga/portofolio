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

<div wire:transition="content" class="relative min-h-screen bg-white dark:bg-zinc-950">
    {{-- Decorative Backgrounds --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -top-40 right-0 h-120 w-120 rounded-full bg-emerald-500/10 blur-[120px] transform-gpu">
        </div>
        <div class="absolute -left-40 top-40 h-100 w-100 rounded-full bg-teal-500/10 blur-[120px] transform-gpu"></div>
    </div>

    {{-- Hero éditorial du projet --}}
    <section class="relative isolate min-h-[27rem] overflow-hidden border-b border-emerald-950/10 bg-[#f4faf7] sm:min-h-[29rem] lg:min-h-[30rem] dark:border-zinc-800 dark:bg-[#06100d]">
        <div aria-hidden="true" class="absolute inset-0 overflow-hidden bg-gradient-to-br from-emerald-50 via-[#f4faf7] to-emerald-100/70 dark:from-zinc-950 dark:via-slate-950 dark:to-emerald-950/80">
            @if ($project->getFirstMediaUrl('cover'))
                <img src="{{ $project->getFirstMediaUrl('cover') }}" alt="" class="absolute inset-y-0 right-0 h-full w-full object-contain object-right opacity-60 brightness-110 saturate-90 dark:opacity-35 dark:brightness-100 dark:saturate-100 sm:w-[82%] sm:opacity-70 dark:sm:opacity-55 lg:w-[68%]" loading="eager" fetchpriority="high">
            @else
                <div class="absolute -right-24 top-1/2 hidden size-[38rem] -translate-y-1/2 rounded-full border-[5rem] border-emerald-400/10 bg-emerald-300/5 lg:block"></div>
                <div class="absolute right-[8%] top-1/2 hidden size-[26rem] -translate-y-1/2 rounded-full border border-emerald-300/20 lg:block"></div>
                <div class="absolute right-[20%] top-1/2 hidden size-36 -translate-y-1/2 rounded-[2rem] border border-emerald-200/20 bg-white/5 backdrop-blur-sm lg:block"></div>
            @endif
            <div class="absolute inset-y-0 left-0 w-[82%] bg-white/35 backdrop-blur-2xl [mask-image:linear-gradient(to_right,black_0%,black_48%,transparent_100%)] dark:bg-transparent dark:backdrop-blur-none"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#f4faf7] via-[#f4faf7]/95 via-45% to-[#f4faf7]/45 lg:from-[#f4faf7] lg:via-[#f4faf7]/95 lg:via-38% lg:to-[#f4faf7]/10 dark:from-zinc-950 dark:via-zinc-950/90 dark:to-zinc-950/60 dark:lg:from-zinc-950 dark:lg:via-zinc-950/95 dark:lg:to-zinc-950/10"></div>
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_18%_45%,rgba(16,185,129,.08),transparent_48%)] dark:bg-[radial-gradient(ellipse_at_18%_45%,rgba(16,185,129,.20),transparent_48%)]"></div>
            <div class="absolute inset-0 opacity-[0.08] [background-image:linear-gradient(rgba(15,23,42,.25)_1px,transparent_1px),linear-gradient(90deg,rgba(15,23,42,.25)_1px,transparent_1px)] [background-size:56px_56px] [mask-image:linear-gradient(to_right,black,transparent_80%)] dark:opacity-[0.08] dark:[background-image:linear-gradient(rgba(255,255,255,.35)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.35)_1px,transparent_1px)]"></div>
        </div>
        <div class="relative z-10 mx-auto min-h-[27rem] max-w-7xl px-6 py-8 sm:min-h-[29rem] sm:py-10 lg:min-h-[30rem] lg:px-8">
            <div class="grid min-h-[27rem] grid-cols-1 items-center gap-7 sm:min-h-[29rem] lg:min-h-[30rem] lg:grid-cols-12 lg:gap-8">
                {{-- Contenu (Gauche) --}}
                <div class="flex max-w-3xl flex-col items-start text-left lg:col-span-7">
                    {{-- Badges --}}
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-800/15 bg-white/75 px-3 py-1.5 text-xs font-semibold text-emerald-900 shadow-sm backdrop-blur-sm dark:border-emerald-300/25 dark:bg-emerald-300/10 dark:text-emerald-100">
                            <flux:icon :name="$project->status === 'completed' ? 'check-circle' : ($project->status === 'ongoing' ? 'arrow-path' : 'calendar-days')" class="size-4 shrink-0 text-emerald-700 dark:text-emerald-300" aria-hidden="true" />
                            {{ $project->status === 'completed' ? 'Terminé' : ($project->status === 'ongoing' ? 'En cours' : 'Planifié') }}
                        </span>

                        @if ($project->location)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-zinc-300/80 bg-white/75 px-3 py-1.5 text-xs font-medium text-zinc-700 shadow-sm backdrop-blur-sm dark:border-white/15 dark:bg-white/5 dark:text-zinc-200">
                                <svg class="size-4 text-emerald-700 dark:text-emerald-200/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                {{ $project->location }}
                            </span>
                        @endif

                        @if ($project->tags->isNotEmpty())
                            @foreach ($project->tags->take(2) as $tag)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-zinc-300/80 bg-white/75 px-3 py-1.5 text-xs font-medium text-zinc-700 shadow-sm backdrop-blur-sm dark:border-white/15 dark:bg-white/5 dark:text-zinc-200">
                                    {{ $tag->name }}
                                </span>
                            @endforeach
                            @if($project->tags->count() > 2)
                                <span class="text-xs font-medium text-zinc-600 dark:text-zinc-300">+{{ $project->tags->count() - 2 }}</span>
                            @endif
                        @endif
                    </div>

                    {{-- Titre --}}
                    <h1 class="max-w-3xl text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-zinc-950 sm:text-5xl lg:text-[3.5rem] dark:text-white">
                        {{ $project->localized('title') }}
                    </h1>

                    {{-- Sous-titre --}}
                    <div class="mt-4 max-w-2xl">
                        @if ($project->localized('excerpt'))
                            <div class="fi-prose text-zinc-700 dark:text-zinc-300">{!! $project->renderLocalizedRichContent('excerpt') !!}</div>
                        @else
                            <p class="text-base leading-7 text-zinc-700 sm:text-lg dark:text-zinc-300">{{ __('Une réalisation pensée pour transformer un besoin concret en une solution utile, fiable et pérenne.') }}</p>
                        @endif
                    </div>

                    {{-- Meta (Dates) --}}
                    <div x-ref="meta" class="mt-5 flex flex-wrap items-center gap-x-7 gap-y-3 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                        @if ($project->start_date)
                            <div class="flex items-center gap-2.5">
                                    <div class="flex size-9 items-center justify-center rounded-full border border-zinc-300 bg-white/70 shadow-sm dark:border-white/15 dark:bg-white/5">
                                    <svg class="size-4 text-emerald-700 dark:text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-[11px] leading-4 text-zinc-500 dark:text-zinc-400">{{ __('Début du projet') }}</p>
                                    <p class="text-sm font-medium text-zinc-950 dark:text-white">{{ $project->start_date->translatedFormat('F Y') }}</p>
                                </div>
                            </div>
                        @endif
                        @if ($project->end_date)
                            <div class="flex items-center gap-2.5">
                                    <div class="flex size-9 items-center justify-center rounded-full border border-zinc-300 bg-white/70 shadow-sm dark:border-white/15 dark:bg-white/5">
                                    <svg class="size-4 text-emerald-700 dark:text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-[11px] leading-4 text-zinc-500 dark:text-zinc-400">{{ __('Fin du projet') }}</p>
                                    <p class="text-sm font-medium text-zinc-950 dark:text-white">{{ $project->end_date->translatedFormat('F Y') }}</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Actions --}}
                    @if ($project->website_url || $project->repository_url)
                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            @if ($project->website_url)
                                <a href="{{ $project->website_url }}" target="_blank" rel="noopener noreferrer"
                                    class="group inline-flex min-h-12 items-center gap-2 rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-950/10 transition duration-300 hover:-translate-y-0.5 hover:bg-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-[#f4faf7] dark:bg-emerald-500 dark:text-zinc-950 dark:shadow-emerald-950/30 dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-zinc-950">
                                    {{ __('Visiter le site') }}
                                    <svg class="h-4 w-4 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            @endif
                            @if ($project->repository_url)
                                <a href="{{ $project->repository_url }}" target="_blank" rel="noopener noreferrer"
                                    class="group inline-flex min-h-12 items-center gap-2 rounded-xl border border-zinc-300 bg-white/75 px-5 py-3 text-sm font-semibold text-zinc-800 shadow-sm backdrop-blur-sm transition duration-300 hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-white dark:border-white/20 dark:bg-white/5 dark:text-white dark:hover:border-white/35 dark:hover:bg-white/10">
                                    <svg class="size-4 text-emerald-800 dark:text-emerald-200" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2C6.477 2 2 6.477 2 12c0 4.418 2.865 8.166 6.839 9.489.5.092.682-.217.682-.482 0-.237-.009-.868-.014-1.703-2.782.603-3.369-1.341-3.369-1.341-.454-1.154-1.109-1.462-1.109-1.462-.908-.62.069-.608.069-.608 1.003.071 1.531 1.032 1.531 1.032.892 1.528 2.341 1.087 2.91.832.091-.647.35-1.087.636-1.337-2.22-.253-4.555-1.111-4.555-4.944 0-1.091.39-1.984 1.029-2.683-.103-.253-.446-1.27.098-2.646 0 0 .84-.269 2.75 1.025A9.564 9.564 0 0112 6.844c.85.004 1.705.116 2.504.34 1.91-1.294 2.75-1.025 2.75-1.025.545 1.376.202 2.393.1 2.646.64.699 1.028 1.592 1.028 2.683 0 3.842-2.337 4.687-4.566 4.935.359.31.679.923.679 1.861 0 1.343-.012 2.425-.012 2.754 0 .268.18.579.688.481A10.013 10.013 0 0022 12c0-5.523-4.477-10-10-10z" />
                                    </svg>
                                    {{ __('Code source') }}
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <button type="button" wire:click="toggleStar" wire:loading.attr="disabled" wire:target="toggleStar" aria-pressed="{{ $isStarred ? 'true' : 'false' }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ $isStarred ? 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-500/40 dark:bg-amber-950/30 dark:text-amber-200' : 'border-zinc-300 bg-white/75 text-zinc-800 hover:border-amber-300 hover:text-amber-900 dark:border-white/20 dark:bg-white/5 dark:text-zinc-100 dark:hover:border-amber-500/50 dark:hover:text-amber-200' }}">
                            <flux:icon.star class="size-4 {{ $isStarred ? 'fill-current' : '' }}" />
                            {{ $isStarred ? 'Projet étoilé' : 'Étoiler le projet' }}
                            <span class="rounded-full bg-black/5 px-2 py-0.5 text-xs tabular-nums dark:bg-white/10">{{ number_format($starCount) }}</span>
                        </button>
                        <button type="button" wire:click="togglePin" wire:loading.attr="disabled" wire:target="togglePin" aria-pressed="{{ $isPinned ? 'true' : 'false' }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-zinc-300 bg-white/75 px-4 py-2.5 text-sm font-semibold text-zinc-800 transition hover:border-emerald-400 dark:border-white/20 dark:bg-white/5 dark:text-zinc-100 dark:hover:border-emerald-500/50">
                            <flux:icon.bookmark class="size-4" /> {{ $isPinned ? 'Épinglé sur mon profil' : 'Épingler sur mon profil public' }}
                        </button>
                        @if ($project->is_pinned)
                            <span class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-emerald-700/20 bg-emerald-50/80 px-3 text-sm font-medium text-emerald-900 dark:border-emerald-400/20 dark:bg-emerald-950/30 dark:text-emerald-200"><flux:icon.sparkles class="size-4" /> {{ __('Mis en avant') }}</span>
                        @endif
                    </div>
                    @error('projectPin')<p class="text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="hidden lg:col-span-5 lg:block" aria-hidden="true"></div>
            </div>
        </div>
    </section>
    {{-- Contenu & Galerie --}}
    <section class="relative py-10 lg:py-20">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-6 lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-12 lg:px-8">
            <main class="min-w-0 space-y-10">
            {{-- @assets
                <link rel="stylesheet"
                    href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
                <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
            @endassets --}}

            {{-- Contenu Prose --}}
            <div class="fi-prose max-w-[76ch] overflow-hidden" wire:ignore>
                {!! $project->renderLocalizedRichContent('content') !!}
            </div>

            {{-- Étude de cas --}}
            @if ($this->caseStudySections !== [])
                <section class="mt-14 border-t border-zinc-200 pt-8 dark:border-zinc-800" aria-labelledby="project-case-study-title">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Étude de cas') }}</p>
                        <h2 id="project-case-study-title" class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">{{ __('Du besoin à l’impact') }}</h2>
                    </div>

                    <div class="mt-7 grid gap-x-8 gap-y-7 lg:grid-cols-3">
                        @foreach ($this->caseStudySections as $section)
                            <article wire:key="project-case-study-{{ $section['field'] }}" class="min-w-0 border-t border-emerald-200 pt-4 dark:border-emerald-900/70">
                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-semibold tabular-nums text-emerald-700 dark:text-emerald-300">{{ $section['number'] }}</span>
                                    <span class="h-px w-7 bg-emerald-300 dark:bg-emerald-800"></span>
                                    <span class="text-xs font-medium uppercase tracking-[0.12em] text-zinc-500 dark:text-zinc-400">{{ $section['label'] }}</span>
                                </div>
                                <h3 class="mt-3 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $section['title'] }}</h3>
                                <div class="fi-prose mt-3 max-w-none text-sm text-zinc-700 dark:text-zinc-300">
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

                <div wire:cloak x-data="{ shown: false }" x-intersect.once="shown = true"
                    :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-8'"
                    class="mt-16 transition-all duration-700 ease-out">

                    {{-- En-tête de section --}}
                    <div
                        class="mb-6 flex items-center justify-between border-b border-zinc-200 pb-3 dark:border-zinc-800">
                        <h3 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ __('Galerie') }}</h3>
                        <span class="text-sm text-zinc-500 dark:text-zinc-400">
                            {{ $this->galleryImages->count() }}
                            {{ $this->galleryImages->count() > 1 ? 'médias' : 'média' }}
                        </span>
                    </div>

                    {{-- Composant carousel gallery --}}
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

                        {{-- Grille de miniatures --}}
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4">
                            @foreach ($this->galleryImages as $index => $image)
                                <button type="button" @click="open({{ $index }})"
                                    class="group relative aspect-square cursor-zoom-in overflow-hidden border border-zinc-200/50 bg-zinc-100 transition-all duration-300 hover:border-emerald-300 hover:shadow-md hover:shadow-emerald-500/10 dark:border-zinc-700/50 dark:bg-zinc-800 dark:hover:border-emerald-600">
                                    <img loading="eager" decoding="async" src="{{ $image['thumb'] }}"
                                        alt="{{ $image['alt'] }}"
                                        class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-110">

                                    {{-- Overlay dégradé --}}
                                    <div
                                        class="absolute inset-0 bg-linear-to-t from-zinc-950/65 via-zinc-950/10 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                                    </div>

                                    {{-- Titre + zoom icon --}}
                                    <div
                                        class="absolute inset-x-0 bottom-0 flex translate-y-2 flex-col gap-1 p-3 opacity-0 transition-all duration-300 group-hover:translate-y-0 group-hover:opacity-100">
                                        @if ($image['title'])
                                            <p class="truncate text-xs font-semibold text-white drop-shadow">
                                                {{ $image['title'] }}</p>
                                        @endif
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-500/80 text-white backdrop-blur-sm">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2.5"
                                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                                </svg>
                                            </span>
                                            <span class="text-2xs font-medium text-white/80">{{ __('Agrandir') }}</span>
                                        </div>
                                    </div>

                                    {{-- Compteur --}}
                                    <span
                                        class="absolute top-2 right-2 rounded-full bg-zinc-900/50 px-2 py-0.5 text-2xs font-mono text-white/60 backdrop-blur-sm">{{ $index + 1 }}/{{ $this->galleryImages->count() }}</span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Lightbox Carousel --}}
                        <template x-teleport="body">
                            <div x-show="lightboxOpen" x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                x-transition:leave="transition ease-in duration-200"
                                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                class="fixed inset-0 z-200 flex flex-col bg-zinc-950/97 backdrop-blur-sm" wire:cloak>

                                {{-- Barre supérieure --}}
                                <div
                                    class="flex shrink-0 items-center justify-between border-b border-white/10 px-4 py-3 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-400">
                                            {{ __('Galerie —') }} <span x-text="activeIndex + 1"></span>/<span
                                                x-text="images.length"></span>
                                        </span>
                                        <p class="hidden truncate text-sm font-medium text-white sm:block max-w-xs"
                                            x-text="activeImage?.title || ''"></p>
                                    </div>
                                    <button @click="close()"
                                        class="flex h-9 w-9 items-center justify-center rounded-full border border-white/10 bg-white/5 text-white transition hover:bg-white/15 hover:border-white/20"
                                        aria-label="{{ __('Fermer') }}">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                {{-- Zone image principale --}}
                                <div
                                    class="relative flex flex-1 items-center justify-center overflow-hidden px-14 py-4 sm:px-20">

                                    {{-- Précédent --}}
                                    <button @click="prev()"
                                        class="absolute left-3 z-10 flex h-11 w-11 items-center justify-center rounded-full border border-white/10 bg-white/5 text-white transition hover:bg-emerald-500/30 hover:border-emerald-500/50 hover:scale-105 sm:left-5"
                                        aria-label="{{ __('Image précédente') }}">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 19l-7-7 7-7" />
                                        </svg>
                                    </button>

                                    {{-- Image + texte --}}
                                    <div class="flex max-h-full max-w-5xl flex-col items-center gap-5">
                                        <div class="relative overflow-hidden rounded-sm">
                                            <img :src="activeImage?.url" :alt="{{ __('activeImage?.alt || \'\'') }}"
                                                class="max-h-[58vh] w-auto max-w-full object-contain sm:max-h-[63vh]"
                                                x-transition:enter="transition ease-out duration-250"
                                                x-transition:enter-start="opacity-0 scale-97"
                                                x-transition:enter-end="opacity-100 scale-100">
                                        </div>

                                        {{-- Titre + Description --}}
                                        <div class="w-full max-w-2xl text-center"
                                            x-show="activeImage?.title || activeImage?.description"
                                            x-transition:enter="transition ease-out duration-200"
                                            x-transition:enter-start="opacity-0 translate-y-2"
                                            x-transition:enter-end="opacity-100 translate-y-0">
                                            <p class="text-base font-semibold text-white" x-text="activeImage?.title">
                                            </p>
                                            <p class="mt-1 text-sm leading-relaxed text-zinc-400"
                                                x-text="activeImage?.description" x-show="activeImage?.description">
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Suivant --}}
                                    <button @click="next()"
                                        class="absolute right-3 z-10 flex h-11 w-11 items-center justify-center rounded-full border border-white/10 bg-white/5 text-white transition hover:bg-emerald-500/30 hover:border-emerald-500/50 hover:scale-105 sm:right-5"
                                        aria-label="{{ __('Image suivante') }}">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                </div>

                                {{-- Bande de miniatures + raccourcis --}}
                                <div class="shrink-0 border-t border-white/10 bg-zinc-900/60 px-4 py-3">
                                    <div class="flex items-center justify-center gap-2 overflow-x-auto pb-1">
                                        <template x-for="(img, i) in images" :key="i">
                                            <button type="button" @click="activeIndex = i"
                                                :class="activeIndex === i ?
                                                    'opacity-100 scale-105' :
                                                    'opacity-40 hover:opacity-75'"
                                                class="relative h-14 w-14 shrink-0 overflow-hidden rounded-md transition-all duration-200">
                                                <img :src="img.thumb" :alt="{{ __('img.alt || \'\'') }}"
                                                    class="h-full w-full object-cover">
                                            </button>
                                        </template>
                                    </div>
                                    <p class="mt-2 text-center text-2xs text-zinc-600">{{ __('← → pour naviguer ·') }} <kbd
                                            class="rounded bg-zinc-800 px-1 py-0.5 font-mono text-zinc-400">{{ __('Esc') }}</kbd>
                                        {{ __('pour fermer') }}</p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            @endif
            </main>

            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start" aria-label="{{ __('Informations clés du projet') }}">
                <section class="overflow-hidden rounded-2xl border border-zinc-200/80 bg-white/90 dark:border-zinc-800 dark:bg-zinc-900/80">
                    <div class="border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Repères du projet') }}</p>
                        <h2 class="mt-1 text-base font-semibold text-zinc-950 dark:text-white">{{ __('Informations clés') }}</h2>
                    </div>
                    <dl class="divide-y divide-zinc-100 px-5 text-sm dark:divide-zinc-800">
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('État') }}</dt>
                            <dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ match ($project->status) { 'completed' => 'Terminé', 'ongoing' => 'En cours', default => 'Planifié' } }}</dd>
                        </div>
                        @if ($project->location)
                            <div class="flex items-center justify-between gap-3 py-3.5">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Lieu') }}</dt>
                                <dd class="text-right font-semibold text-zinc-900 dark:text-zinc-100">{{ $project->location }}</dd>
                            </div>
                        @endif
                        @if ($project->start_date)
                            <div class="flex items-center justify-between gap-3 py-3.5">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Début') }}</dt>
                                <dd class="text-right font-semibold text-zinc-900 dark:text-zinc-100">{{ $project->start_date->translatedFormat('d M Y') }}</dd>
                            </div>
                        @endif
                        @if ($project->end_date)
                            <div class="flex items-center justify-between gap-3 py-3.5">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Fin') }}</dt>
                                <dd class="text-right font-semibold text-zinc-900 dark:text-zinc-100">{{ $project->end_date->translatedFormat('d M Y') }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-3 py-3.5">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Galerie') }}</dt>
                            <dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $this->galleryImages->count() }} médias</dd>
                        </div>
                    </dl>
                    @if ($project->tags->isNotEmpty())
                        <div class="border-t border-zinc-100 px-5 py-4 dark:border-zinc-800">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ __('Technologies & thèmes') }}</h3>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($project->tags as $tag)
                                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>
            </aside>
        </div>
    </section>

    {{-- ==================== DOCUMENTS PDF ==================== --}}
    @if ($project->hasPdf())
        <div wire:cloak x-data="{ shown: false }" x-intersect.once="shown = true"
            :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-8'"
            class="mt-24 transition-all duration-1000 delay-300 ease-out">

            <div class="mb-8 flex items-center justify-between border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <h3 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">
                    <span class="inline-flex items-center gap-3">
                        <svg class="h-7 w-7 text-emerald-600 dark:text-emerald-400" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        {{ __('Documents du projet') }}
                    </span>
                </h3>
                <span
                    class="rounded-full bg-zinc-100 px-3 py-1 text-sm font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                    {{ $project->getMedia('documents')->count() }} PDF
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($project->getMedia('documents') as $pdf)
                    <x-pdf-viewer :pdfUrl="$pdf->getUrl()"
                        label="{{ $pdf->name ?? ($pdf->file_name ?? 'Lire le document') }}"
                        modalTitle="{{ $pdf->name ?? ($pdf->file_name ?? 'Document PDF') }}"
                        buttonClass="group flex items-center gap-3 rounded-xl border border-zinc-200/60 bg-white/50 p-4 transition-all duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:bg-emerald-50/50 hover:shadow-lg hover:shadow-emerald-500/10 dark:border-zinc-800/60 dark:bg-zinc-900/50 dark:hover:border-emerald-700 dark:hover:bg-emerald-900/20">
                        <template x-slot:icon>
                            <svg class="h-6 w-6 text-emerald-600 dark:text-emerald-400" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </template>
                        <span
                            class="flex-1 text-sm font-medium text-zinc-900 dark:text-white truncate">{{ $pdf->name ?? ($pdf->file_name ?? 'Document') }}</span>
                        <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ round($pdf->size / 1024) }}
                            KB</span>
                    </x-pdf-viewer>
                @endforeach
            </div>
        </div>
    @endif

    <section class="border-t border-zinc-200 bg-zinc-50/70 py-14 dark:border-zinc-800 dark:bg-zinc-900/30 lg:py-20" aria-labelledby="project-reviews-title">
        <div class="mx-auto max-w-5xl px-5 sm:px-8">
            <div class="mb-7 max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-300">{{ __('Retour d’expérience') }}</p>
                <h2 id="project-reviews-title" class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ __('Votre avis sur ce projet') }}</h2>
                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Partagez votre retour et aidez les visiteurs à mieux comprendre cette réalisation.') }}</p>
            </div>
            <livewire:comments.comments commentableType="App\Models\Project" :commentableId="$project->id" />
        </div>
    </section>
</div>
