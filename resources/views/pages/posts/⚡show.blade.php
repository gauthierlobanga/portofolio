{{-- resources/views/pages/posts/show.blade.php --}}
<?php

use App\Models\Post;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::main')] class extends Component
{
    public Post $post;

    public $likesCount = 0;

    public $isLiked = false;

    public $bookmarksCount = 0;

    public $isBookmarked = false;

    public function mount(Post $post): void
    {
        abort_unless($post->is_published, 404);

        $this->post = $post->load(['categories', 'media', 'user.media', 'tags']);

        // Compteur de vues avec protection par session
        $sessionKey = 'viewed_post_'.$post->id;
        if (! session()->has($sessionKey)) {
            $this->post->increment('views_count');
            session()->put($sessionKey, true);
        }

        $this->likesCount = $post->likes()->count();
        $this->bookmarksCount = $post->bookmarkedBy()->count();

        if ($user = Auth::user()) {
            $this->isLiked = $post->isLikedBy($user);
            $this->isBookmarked = $post->isBookmarkedBy($user);
        }
    }

    public function hydrate(): void
    {
        $this->post->loadMissing(['categories', 'media', 'user.media', 'tags']);
    }

    #[Computed]
    public function pdfs()
    {
        return $this->post->getMedia('attachments', ['mime_type' => 'application/pdf'])->map(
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
        return $this->post->getFirstMedia('attachments', ['mime_type' => 'application/pdf']) !== null;
    }

    public function rendering(\Illuminate\View\View $view): void
    {
        $view->title($this->post->localized('title'));

        $imageUrl = $this->post->getFirstMediaUrl('featured') ?: asset('images/gauthier-lobanga.jpg');
        $description = $this->post->localizedPlainText('excerpt') ?: $this->post->localizedPlainText('content');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $this->post->localized('title'),
            'description' => $description,
            'url' => route('posts.show', $this->post->slug),
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => route('posts.show', $this->post->slug),
            ],
            'image' => [$imageUrl],
            'datePublished' => $this->post->published_at?->toIso8601String() ?? $this->post->created_at->toIso8601String(),
            'dateModified' => $this->post->updated_at->toIso8601String(),
            'author' => [[
                '@type' => 'Person',
                'name' => $this->post->user?->name ?? 'Gauthier Lobanga',
            ]],
            'publisher' => [
                '@type' => 'Person',
                'name' => 'Gauthier Lobanga',
                'logo' => ['@type' => 'ImageObject', 'url' => asset('images/gauthier-lobanga.jpg')],
            ],
        ];

        $view->layoutData([
            'seoDescription' => $description,
            'seoImage' => $imageUrl,
            'seoType' => 'article',
            'seoKeywords' => $this->post->tags->pluck('name')->toArray(),
            'schema' => $schema,
        ]);
    }

    #[Computed]
    public function previousPost()
    {
        return $this->post->getPreviousPublished();
    }

    #[Computed]
    public function nextPost()
    {
        return $this->post->getNextPublished();
    }

    #[Computed]
    public function relatedPosts()
    {
        return $this->post->getRelatedPosts(3);
    }

    #[Computed]
    public function galleryImages()
    {
        Cache::forget("post_{$this->post->id}_gallery_images");

        return $this->post->gallery_images ?? [];
    }

    #[Computed]
    public function headings()
    {
        $content = $this->post->renderLocalizedRichContent('content');
        if (empty($content)) {
            return [];
        }

        preg_match_all('/<h([1-3])[^>]*>(.*?)<\/h[1-3]>/i', $content, $matches);
        $headings = [];
        foreach ($matches[1] as $i => $level) {
            $text = strip_tags(html_entity_decode($matches[2][$i]));
            $id = 'heading-'.$i.'-'.Str::slug($text);
            $headings[] = ['id' => $id, 'text' => $text, 'level' => (int) $level];
        }

        return $headings;
    }

    public function like()
    {
        $user = Auth::user();
        if (! $user) {
            \Flux\Flux::toast(text: 'Vous devez être connecté.', variant: 'danger');

            return;
        }

        if ($this->post->isLikedBy($user)) {
            $this->post->likes()->where('user_id', $user->id)->delete();
            $this->isLiked = false;
        } else {
            $this->post->likes()->create(['user_id' => $user->id]);
            $this->isLiked = true;
        }
        $this->likesCount = $this->post->likes()->count();
    }

    public function bookmark()
    {
        $user = Auth::user();
        if (! $user) {
            \Flux\Flux::toast(text: 'Vous devez être connecté.', variant: 'danger');

            return;
        }

        if ($this->post->isBookmarkedBy($user)) {
            $this->post->bookmarkedBy()->detach($user->id);
            $this->isBookmarked = false;
        } else {
            $this->post->bookmarkedBy()->attach($user->id);
            $this->isBookmarked = true;
        }
        $this->bookmarksCount = $this->post->bookmarkedBy()->count();
    }
};
?>

<div class="gaudev-shared-design min-h-screen bg-[#f4faf8] text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef]">
    {{-- Barre de progression --}}
    <div x-data="pageProgress()" class="fixed top-0 left-0 z-50 h-0.5 w-full bg-emerald-950/[0.08] dark:bg-white/[0.08]">
        <div class="h-full bg-emerald-500 transition-all duration-150" :style="{ width: progress + '%' }"></div>
    </div>

    {{-- Fil d'Ariane --}}
    <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6 sm:py-4 lg:px-8">
        <nav aria-label="{{ __('Fil d\'Ariane') }}" class="flex items-center gap-1.5 text-xs sm:text-sm">
            <a href="{{ route('home') }}" wire:navigate
                class="flex items-center gap-1.5 rounded-xs px-2 py-1 text-[#64776f] transition-colors hover:bg-white hover:text-emerald-700 dark:text-[#91a89f] dark:hover:bg-[#0c1815] dark:hover:text-emerald-300">
                <flux:icon.home class="size-4" />
                <span>{{ __('Accueil') }}</span>
            </a>
            <flux:icon.chevron-right class="size-3.5 shrink-0 text-[#91a89f]" />
            <a href="{{ route('posts.index') }}" wire:navigate
                class="rounded-xs px-2 py-1 text-[#64776f] transition-colors hover:bg-white hover:text-emerald-700 dark:text-[#91a89f] dark:hover:bg-[#0c1815] dark:hover:text-emerald-300">
                {{ __('Blog') }}
            </a>
            <flux:icon.chevron-right class="size-3.5 shrink-0 text-[#91a89f]" />
            <span class="max-w-xs truncate rounded-xs px-2 py-1 font-medium text-[#10231c] dark:text-white"
                aria-current="page">
                {{ $post->localized('title') }}
            </span>
        </nav>
    </div>

    {{-- Hero --}}
    <section class="relative isolate overflow-hidden border-y border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute inset-0 opacity-[0.04] [background-image:linear-gradient(rgba(16,185,129,.45)_1px,transparent_1px),linear-gradient(90deg,rgba(16,185,129,.45)_1px,transparent_1px)] [background-size:40px_40px] dark:opacity-[0.08]"></div>
        </div>

        <div class="relative z-10 mx-auto grid max-w-7xl items-center gap-8 px-4 py-10 sm:px-6 sm:py-14 lg:grid-cols-12 lg:gap-12 lg:px-8">
            <div class="lg:col-span-7">
                @if ($post->categories->isNotEmpty())
                    <span
                        class="mb-4 inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-3 py-1 font-mono text-xs font-semibold uppercase tracking-[0.12em] text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                        <flux:icon.tag class="size-3.5" />
                        {{ $post->categories->first()->nom }}
                    </span>
                @endif

                <h1 class="max-w-4xl text-balance text-3xl font-bold leading-[1.1] tracking-tight text-[#10231c] sm:text-4xl lg:text-5xl dark:text-white">
                    {{ $post->localized('title') }}
                </h1>

                @php
                    $wordCount = str_word_count(strip_tags((string) $post->localizedPlainText('content')));
                    $readingMinutes = max(1, (int) ceil($wordCount / 200));
                @endphp

                <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-3 text-sm text-[#566b62] dark:text-[#a4b9b1]">
                    <time datetime="{{ $post->published_at?->format('Y-m-d') ?? $post->created_at->format('Y-m-d') }}" class="flex items-center gap-2">
                        <flux:icon.calendar-days class="size-4 text-emerald-700 dark:text-emerald-400" />
                        {{ $post->published_at?->translatedFormat('d F Y') ?? $post->created_at->translatedFormat('d F Y') }}
                    </time>
                    @if ($post->user)
                        <span class="flex items-center gap-2">
                            <x-user-avatar :user="$post->user" size="size-7" />
                            {{ $post->user->name }}
                        </span>
                    @endif
                    <span class="flex items-center gap-2">
                        <flux:icon.eye class="size-4 text-emerald-700 dark:text-emerald-400" />
                        {{ \Illuminate\Support\Number::format($post->views_count) }} {{ __('vues') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                        <flux:icon.clock class="size-3.5" /> {{ $readingMinutes }} min de lecture
                    </span>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    <a href="#article-body" class="inline-flex min-h-10 items-center gap-2 rounded-xs bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:bg-emerald-500 dark:text-[#05120d] dark:hover:bg-emerald-400">
                        {{ __('Commencer la lecture') }}
                        <flux:icon.arrow-down class="size-4" aria-hidden="true" />
                    </a>
                    <a href="{{ route('posts.index') }}" wire:navigate class="inline-flex min-h-10 items-center gap-2 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-4 text-sm font-semibold text-[#10231c] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-white/[0.08] dark:bg-[#08120f] dark:text-zinc-200 dark:hover:text-emerald-300">
                        <flux:icon.arrow-left class="size-4" aria-hidden="true" />
                        {{ __('Tous les articles') }}
                    </a>
                </div>
            </div>

            <figure class="relative mx-auto w-full max-w-2xl lg:col-span-5">
                <div class="relative aspect-[16/10] overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] dark:border-white/[0.08] dark:bg-[#08120f]">
                    @if ($post->hasMedia('featured'))
                        <img fetchpriority="high" loading="eager" decoding="async" src="{{ $post->getFirstMediaUrl('featured') }}" alt="{{ $post->localized('title') }}" class="absolute inset-0 size-full object-cover">
                    @else
                        <div class="absolute inset-0 grid place-items-center bg-[#eaf5ef] dark:bg-[#091712]">
                            <flux:icon.document-text class="size-12 text-emerald-700/50 dark:text-emerald-300/50" />
                        </div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-zinc-950/65 via-transparent to-transparent"></div>
                    <figcaption class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-4 sm:p-5">
                        <span class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-white/90">{{ __('Carnet de lecture') }}</span>
                        <span class="rounded-xs border border-white/25 bg-white/15 px-2.5 py-1 text-xs font-medium text-white backdrop-blur-sm">{{ __('Article') }}</span>
                    </figcaption>
                </div>
            </figure>
        </div>
    </section>

    {{-- Contenu principal + sidebar --}}
    <div id="article-body" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-12 lg:gap-10">

            {{-- Colonne principale --}}
            <div class="lg:col-span-8">

                {{-- Barre d'actions flottante --}}
                <div class="sticky top-16 sm:top-20 z-20 mb-6 flex flex-wrap items-center justify-between gap-2 rounded-sm border border-emerald-950/[0.08] bg-white/95 px-3 py-2 backdrop-blur-sm dark:border-white/[0.08] dark:bg-[#0c1815]/95"
                    x-data="socialShare()" data-share-url="{{ url()->current() }}"
                    data-share-title="{{ $post->localized('title') }}">
                    <div class="flex items-center gap-1 sm:gap-2">
                        <button wire:click="like"
                            class="group flex h-8 sm:h-10 items-center gap-1 sm:gap-2 px-2 sm:px-4 text-xs sm:text-sm font-medium transition-all
                                   {{ $isLiked ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400 ring-1 ring-emerald-200 dark:ring-emerald-500/30' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800' }}">
                            <svg class="h-4 w-4 sm:h-5 sm:w-5 transition-transform group-active:scale-90"
                                fill="{{ $isLiked ? 'currentColor' : 'none' }}" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                            <span>{{ $likesCount }}</span>
                        </button>
                        <div class="h-4 sm:h-5 w-px bg-zinc-200 dark:bg-zinc-700"></div>
                        <button wire:click="bookmark"
                            class="group flex h-8 sm:h-10 items-center gap-1 sm:gap-2 px-2 sm:px-4 text-xs sm:text-sm font-medium transition-all
                                   {{ $isBookmarked ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400 ring-1 ring-amber-200 dark:ring-amber-500/30' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800' }}">
                            <svg class="h-4 w-4 sm:h-5 sm:w-5 transition-transform group-active:scale-90"
                                fill="{{ $isBookmarked ? 'currentColor' : 'none' }}" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                            </svg>
                            <span>{{ $bookmarksCount }}</span>
                        </button>
                    </div>
                    <button @click="share()"
                        class="flex h-8 sm:h-10 items-center gap-1 sm:gap-2 bg-zinc-900 px-3 sm:px-5 text-xs sm:text-sm font-medium text-white transition-all hover:bg-emerald-600 dark:bg-white dark:text-zinc-900 dark:hover:bg-emerald-400">
                        <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span class="hidden sm:inline">{{ __('Partager') }}</span>
                    </button>
                </div>

                {{-- Extrait --}}
                @if ($post->localized('excerpt'))
                    <div
                        class="mb-6 sm:mb-10 fi-prose max-w-none text-slate-600 dark:text-slate-300">
                        {!! $post->renderLocalizedRichContent('excerpt') !!}
                    </div>
                @endif

                {{-- Galerie d'images --}}
                @if (count($this->galleryImages) > 0)
                    <div x-cloak x-data="cspState" x-intersect.once="shown = true"
                        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-8'"
                        class="mt-10 sm:mt-16 transition-all duration-300 ease-out">

                        <div
                            class="mb-4 sm:mb-6 flex items-center justify-between border-b border-zinc-200 pb-2 sm:pb-3 dark:border-zinc-800">
                            <h3 class="text-xl sm:text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">
                                {{ __('Galerie média') }}
                            </h3>
                            <span class="text-xs sm:text-sm text-zinc-500 dark:text-zinc-400">
                                {{ count($this->galleryImages) }}
                                {{ count($this->galleryImages) > 1 ? 'médias' : 'média' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4"
                            x-data="cspState">
                            @foreach ($this->galleryImages as $image)
                                <div @click="open = true; active = '{{ $image['large'] ?? ($image['medium'] ?? $image['url']) }}'"
                                    class="group cursor-zoom-in overflow-hidden rounded-lg border border-zinc-200/50 bg-zinc-100 transition-all duration-300 hover:border-emerald-300 active:scale-95 dark:border-zinc-700/50 dark:bg-zinc-800 dark:hover:border-emerald-700">
                                    <img src="{{ $image['medium'] ?? ($image['small'] ?? $image['url']) }}"
                                        alt="{{ $image['alt_text'] ?? $post->localized('title') }}"
                                        class="aspect-square w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        loading="eager">
                                </div>
                            @endforeach

                            {{-- Lightbox --}}
                            <template x-teleport="body">
                                <div x-show="open" x-transition:enter="transition ease-out duration-300"
                                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                    x-transition:leave="transition ease-in duration-200"
                                    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                    class="fixed inset-0 z-100 flex items-center justify-center bg-zinc-950/95 p-3 sm:p-6"
                                    @keydown.escape.window="open = false" x-cloak>
                                    <div class="absolute inset-0" @click="open = false"></div>
                                    <button @click="open = false"
                                        class="absolute top-3 right-3 sm:top-6 sm:right-6 z-10 flex h-10 w-10 sm:h-12 sm:w-12 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur-sm transition hover:bg-white/20 hover:scale-110 active:scale-95"
                                        aria-label="{{ __('Fermer la galerie') }}">
                                        <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                    <div class="relative z-0 mx-auto max-h-full max-w-7xl" x-show="open"
                                        x-transition:enter="transition ease-out duration-400 delay-100"
                                        x-transition:enter-start="opacity-0 scale-95 translate-y-8"
                                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-200"
                                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 scale-95 translate-y-4">
                                        <img :src="active"
                                            class="max-h-[80vh] sm:max-h-[85vh] max-w-[95vw] sm:max-w-full w-auto object-contain rounded-lg shadow-2xl"
                                            @click.stop="">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif

                @assets
                <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
                @endassets

                <div id="article-body" class="fi-prose w-full max-w-[72ch] scroll-mt-28 overflow-hidden" wire:ignore>
                    {!! $post->renderLocalizedRichContent('content') !!}
                </div>

                @script
                <script>
                    window.hljs?.highlightAll?.();
                </script>
                @endscript

                {{-- Navigation précédent/suivant --}}
                <div class="mt-8 sm:mt-12 grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
                    @if ($this->previousPost)
                        <a href="{{ route('posts.show', $this->previousPost) }}" wire:navigate
                            class="group flex items-center gap-4 rounded-sm border border-zinc-200 bg-white p-4 transition-transform duration-300 hover:-translate-y-1 hover:shadow dark:border-zinc-800 dark:bg-zinc-900">
                            <svg class="ml-auto h-5 w-5 text-emerald-500 transition-transform duration-300 group-hover:translate-x-1"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />
                            </svg>
                            <div class="flex flex-col text-left">
                                <span class="text-xs text-zinc-400">{{ __('Article précédent') }}</span>
                                <span
                                    class="text-sm font-semibold text-zinc-900 dark:text-white transition-transform duration-300 group-hover:translate-x-2">
                                    {{ \Illuminate\Support\Str::limit($this->previousPost->title, 80) }}
                                </span>
                            </div>
                        </a>
                    @endif
                    @if ($this->nextPost)
                        <a href="{{ route('posts.show', $this->nextPost) }}" wire:navigate
                            class="group flex items-center gap-4 rounded-sm border border-zinc-200 bg-white p-4 transition-transform duration-300 hover:-translate-y-1 hover:shadow dark:border-zinc-800 dark:bg-zinc-900">
                            <div class="flex flex-col text-left">
                                <span class="text-xs text-zinc-400">{{ __('Article suivant') }}</span>
                                <span
                                    class="text-sm font-semibold text-zinc-900 dark:text-white transition-transform duration-300 group-hover:translate-x-2">
                                    {{ \Illuminate\Support\Str::limit($this->nextPost->title, 80) }}
                                </span>
                            </div>
                            <svg class="ml-auto h-5 w-5 text-emerald-500 transition-transform duration-300 group-hover:translate-x-1"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Sidebar --}}
            <aside class="lg:col-span-4">
                <div class="sticky top-28 flex flex-col gap-5">
                    <section class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]" aria-labelledby="post-key-details">
                        <div class="border-b border-emerald-950/[0.08] px-5 py-4 dark:border-white/[0.08]">
                            <p class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-300">{{ __('Repères de lecture') }}</p>
                            <h2 id="post-key-details" class="mt-1 text-base font-semibold text-[#10231c] dark:text-white">{{ __('Informations clés') }}</h2>
                        </div>
                        <dl class="divide-y divide-emerald-950/[0.06] px-5 text-sm dark:divide-white/[0.06]">
                            <div class="flex items-center justify-between gap-3 py-3">
                                <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Publié le') }}</dt>
                                <dd class="text-right font-semibold text-[#10231c] dark:text-zinc-100">{{ ($post->published_at ?? $post->created_at)->translatedFormat('d M Y') }}</dd>
                            </div>
                            @if ($post->categories->isNotEmpty())
                                <div class="flex items-center justify-between gap-3 py-3">
                                    <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Catégorie') }}</dt>
                                    <dd class="text-right font-semibold text-[#10231c] dark:text-zinc-100">{{ $post->categories->first()->nom }}</dd>
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-3 py-3">
                                <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Consultations') }}</dt>
                                <dd class="font-semibold text-[#10231c] dark:text-zinc-100">{{ number_format($post->views_count, 0, ',', ' ') }}</dd>
                            </div>
                            @if ($post->tags->isNotEmpty())
                                <div class="flex items-center justify-between gap-3 py-3">
                                    <dt class="text-[#64776f] dark:text-[#91a89f]">{{ __('Thématiques') }}</dt>
                                    <dd class="font-semibold text-[#10231c] dark:text-zinc-100">{{ $post->tags->count() }}</dd>
                                </div>
                            @endif
                        </dl>
                    </section>

                    {{-- Carte Auteur --}}
                    @if ($post->user)
                        <div class="overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1815]">
                            <div class="flex items-center gap-4 p-5">
                                <x-user-avatar :user="$post->user" size="size-12" />
                                <div class="min-w-0">
                                    <h3 class="truncate text-lg font-semibold tracking-tight text-[#10231c] dark:text-white">
                                        {{ $post->user->name }}
                                    </h3>
                                    <p class="mt-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                        {{ __('Auteur') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Documents PDF --}}
                    @if ($this->hasPdf)
                        <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                            <h3 class="mb-3.5 flex items-center gap-2 text-sm font-semibold text-[#10231c] dark:text-white">
                                <flux:icon.document-arrow-down class="size-4 text-emerald-600 dark:text-emerald-400" />
                                {{ __('Documents joints') }}
                            </h3>
                            <div class="flex flex-col gap-2">
                                @foreach ($this->pdfs as $pdf)
                                    <a href="{{ $pdf['url'] }}" target="_blank" rel="noopener noreferrer" class="group flex items-center gap-2.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-2.5 transition-colors hover:border-emerald-500/35 hover:bg-emerald-50/40 dark:border-white/[0.08] dark:bg-[#08120f] dark:hover:border-emerald-400/30">
                                        <flux:icon.eye class="size-4 text-emerald-600 dark:text-emerald-400" />
                                        <span class="flex-1 truncate text-xs font-medium text-[#10231c] dark:text-zinc-200">{{ $pdf['name'] }}</span>
                                        <span class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ round($pdf['size'] / 1024) }} KB</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Thématiques --}}
                    @if ($post->tags && $post->tags->count() > 0)
                        <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
                            <h3 class="mb-3.5 flex items-center gap-2 font-mono text-xs font-semibold uppercase tracking-[0.14em] text-[#10231c] dark:text-white">
                                <span class="size-1.5 bg-emerald-500"></span> {{ __('Thématiques') }}
                            </h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($post->tags as $tag)
                                    <a href="{{ route('posts.index', ['tag' => $tag->slug]) }}" wire:navigate
                                        class="inline-flex items-center rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-1 text-xs font-medium text-[#566b62] transition-colors hover:border-emerald-500/35 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#08120f] dark:text-[#a4b9b1] dark:hover:text-emerald-300">
                                        {{ $tag->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Newsletter --}}
                    <livewire:newsletter-subscribe origin="post_show" />

                    {{-- Partager --}}
                    @php
                        $shareUrl = url()->current();
                        $shareTitle = urlencode($post->localized('title'));
                    @endphp
                    <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815]"
                        x-data="socialShare()" data-share-url="{{ $shareUrl }}"
                        data-share-title="{{ $shareTitle }}">
                        <h3 class="mb-4 text-center text-sm font-semibold uppercase tracking-wider text-zinc-600 dark:text-zinc-400">{{ __('Partager cet article') }}</h3>
                        <div class="flex items-center justify-center gap-3">
                            <button @click="share('facebook')" class="flex h-10 w-10 items-center justify-center border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2] dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M9 8h-3v4h3v12h5v-12h3.642l.358-4h-4v-1.667c0-.955.192-1.333 1.115-1.333h2.885v-5h-3.808c-3.596 0-5.192 1.583-5.192 4.615v3.385z"/></svg></button>
                            <button @click="share('twitter')" class="flex h-10 w-10 items-center justify-center border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-black hover:text-white hover:border-black dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></button>
                            <button @click="share('linkedin')" class="flex h-10 w-10 items-center justify-center border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-[#0A66C2] hover:text-white hover:border-[#0A66C2] dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M4.98 3.5c0 1.381-1.11 2.5-2.48 2.5s-2.48-1.119-2.48-2.5c0-1.38 1.11-2.5 2.48-2.5s2.48 1.12 2.48 2.5zm.02 4.5h-5v16h5v-16zm7.982 0h-4.968v16h4.969v-8.399c0-4.67 6.029-5.052 6.029 0v8.399h4.988v-10.131c0-7.88-8.922-7.593-11.018-3.714v-2.155z"/></svg></button>
                            <button @click="share('whatsapp')" class="flex h-10 w-10 items-center justify-center border border-zinc-200 bg-white text-zinc-600 transition-colors hover:bg-[#25D366] hover:text-white hover:border-[#25D366] dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.52 3.449C18.24 1.245 15.24 0 12.045 0 5.463 0 .104 5.334.101 11.893c-.001 2.106.549 4.16 1.595 5.975L0 24l6.335-1.652c1.747.96 3.711 1.468 5.704 1.469h.004c6.58 0 11.939-5.336 11.943-11.893.002-3.181-1.238-6.173-3.466-8.475zm-8.476 19.333c-1.785-.001-3.536-.48-5.068-1.387l-.363-.214-3.766.982.999-3.655-.235-.373c-1.004-1.591-1.532-3.428-1.531-5.335.003-5.526 4.512-10.024 10.045-10.024 2.68 0 5.197 1.042 7.089 2.932 1.892 1.889 2.935 4.398 2.933 7.07-.003 5.523-4.512 10.004-10.003 10.004zm5.518-7.502c-.302-.15-1.789-.882-2.066-.983-.277-.1-.478-.15-.68.15s-.781.983-.957 1.183c-.176.2-.352.225-.654.075-1.921-.976-3.32-2.457-4.108-4.593-.075-.205.228-.182.523-.765.1-.2.05-.375-.025-.525s-.68-1.631-.932-2.233c-.246-.587-.496-.508-.68-.517-.176-.008-.377-.01-.579-.01-.2 0-.527.075-.803.375s-1.054 1.025-1.054 2.5 1.08 2.898 1.231 3.098c.15.2 2.115 3.208 5.12 4.49 2.112.903 2.87.777 3.931.625.816-.118 2.516-1.031 2.87-2.025.352-.993.352-1.844.247-2.025-.105-.175-.377-.275-.68-.425z"/></svg></button>
                            <button @click="copyLink()" class="relative flex h-10 w-10 items-center justify-center border border-zinc-200 bg-white text-zinc-600 transition-colors hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400">
                                <svg x-show="!copied" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                                <span x-show="copied" class="text-sm font-semibold text-emerald-600">✓</span>
                            </button>
                            <a href="mailto:?subject={{ $shareTitle }}&body={{ $shareUrl }}" class="flex h-10 w-10 items-center justify-center border border-zinc-200 bg-white text-zinc-600 transition-colors hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></a>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    {{-- Articles connexes --}}
    @if (count($this->relatedPosts) > 0)
        <div class="border-t border-emerald-950/[0.08] bg-white py-10 dark:border-white/[0.08] dark:bg-[#0c1815]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="mb-6 text-xl font-bold text-[#10231c] sm:text-2xl dark:text-white">{{ __('Articles similaires') }}</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->relatedPosts as $related)
                        <a wire:navigate href="{{ route('posts.show', $related->slug) }}"
                            class="group relative flex flex-col overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] transition-colors hover:border-emerald-500/35 dark:border-white/[0.08] dark:bg-[#08120f] dark:hover:border-emerald-400/35"
                            aria-label="{{ $related->localized('title') }}">
                            <div class="relative overflow-hidden border-b border-emerald-950/[0.08] dark:border-white/[0.08]">
                                @if ($related->hasMedia('featured'))
                                    <img src="{{ $related->getFeaturedImageUrl('medium') }}" alt="{{ $related->localized('title') }}"
                                        class="aspect-video w-full object-contain transition-opacity duration-300 group-hover:opacity-95" loading="eager" />
                                @else
                                    <div class="flex aspect-video w-full items-center justify-center bg-[#f4faf8] text-emerald-700/40 dark:bg-[#0c1815]">
                                        <flux:icon.document-text class="size-10" />
                                    </div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col gap-2 p-4">
                                <p class="line-clamp-1 font-outfit font-semibold text-[#10231c] transition-colors group-hover:text-emerald-700 dark:text-white dark:group-hover:text-emerald-300">{{ $related->localized('title') }}</p>
                                <p class="line-clamp-2 text-sm text-[#566b62] dark:text-[#91a89f]">{{ $related->localizedPlainText('excerpt') ?: $related->localizedPlainText('content') }}</p>
                                <div class="mt-auto flex items-center justify-between gap-3 pt-2">
                                    <span>
                                        @if ($related->categories->isNotEmpty())
                                            <span class="inline-flex items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-white px-2 py-0.5 text-xs font-medium text-[#566b62] dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#a4b9b1]">{{ $related->categories->first()->nom }}</span>
                                        @endif
                                    </span>
                                    <time class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ $related->published_at?->translatedFormat('d F Y') ?? $related->created_at->translatedFormat('d F Y') }}</time>
                                </div>
                            </div>
                            <div class="flex h-10 items-center justify-between border-t border-emerald-950/[0.08] px-4 text-xs font-semibold text-emerald-700 transition-colors group-hover:bg-emerald-500/10 dark:border-white/[0.08] dark:text-emerald-300">
                                <span>{{ __('Lire l’article') }}</span>
                                <flux:icon.arrow-right class="size-3.5 transition-transform group-hover:translate-x-0.5" />
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Commentaires --}}
    @if (isset($post) && method_exists($post, 'comments'))
        <section class="border-t border-emerald-950/[0.08] bg-[#f4faf8] py-10 dark:border-white/[0.08] dark:bg-[#050d0b]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-xl font-bold text-[#10231c] dark:text-white">{{ __('Avis et retours') }}</h2>
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-700 dark:border-emerald-400/20 dark:text-emerald-300">
                        <flux:icon.chat-bubble-left-right class="size-3.5" />
                        {{ $post->comments_count ?? 0 }}
                    </span>
                </div>
                <livewire:comments.comments commentableType="App\Models\Post" :commentableId="$post->id" />
            </div>
        </section>
    @endif
</div>
