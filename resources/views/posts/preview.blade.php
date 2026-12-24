<x-layouts::main :title="'Aperçu — '.$post->localized('title')">
    <main class="min-h-screen bg-zinc-50 px-5 py-10 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 sm:px-8 sm:py-16">
        <article class="mx-auto max-w-4xl overflow-hidden rounded-3xl border border-amber-300 bg-white shadow-xl shadow-zinc-950/5 dark:border-amber-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-200 bg-amber-50 px-6 py-4 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100">
                <span class="font-semibold">{{ __('Aperçu éditorial privé') }}</span>
                <span>{{ __('Ce lien expire automatiquement et n’est pas indexé.') }}</span>
            </div>

            <div class="p-6 sm:p-10 lg:p-14">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $post->user?->name }} · {{ ($post->published_at ?? $post->created_at)->translatedFormat('j F Y') }}</p>
                <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-5xl">{{ $post->localized('title') }}</h1>

                @if ($post->getFirstMediaUrl('featured'))
                    <img src="{{ $post->getFirstMediaUrl('featured') }}" alt="Illustration de l’article {{ $post->localized('title') }}" class="mt-8 max-h-[28rem] w-full rounded-2xl object-cover">
                @endif

                <div class="prose prose-zinc mt-8 max-w-none dark:prose-invert">
                    {!! $post->renderLocalizedRichContent('content') !!}
                </div>
            </div>
        </article>
    </main>
</x-layouts::main>
