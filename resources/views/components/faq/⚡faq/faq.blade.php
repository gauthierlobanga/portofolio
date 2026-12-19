<section class="relative overflow-hidden border-t border-zinc-200 bg-zinc-50 px-6 py-20 dark:border-zinc-800 dark:bg-zinc-950 sm:py-24 lg:px-8">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="absolute -left-32 top-20 h-72 w-72 rounded-full bg-emerald-400/10 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-20 h-80 w-80 rounded-full bg-teal-400/10 blur-3xl"></div>
    </div>

    <div class="relative mx-auto grid max-w-6xl gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:items-start lg:gap-16">
        <div>
            <flux:badge class="border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                {{ $badge }}
            </flux:badge>
            <h2 class="mt-5 text-3xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-4xl">
                {{ $heading }}
            </h2>
            <p class="mt-4 max-w-md text-base leading-7 text-zinc-600 dark:text-zinc-400">
                {{ $description }}
            </p>

            <div class="mt-8 max-w-md" role="search" aria-label="{{ __('Rechercher dans les réponses') }}">
                <x-public-search-field id="faq-widget-search" :label="__('Rechercher une réponse')"
                    :placeholder="__('Ex. inscription, tarifs, projet…')" target="search" />
            </div>

            <a
                href="{{ route('faq') }}"
                wire:navigate
                class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 transition hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300"
            >
                {{ __('Parcourir toutes les réponses') }}
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                </svg>
            </a>
        </div>

        <div>
            <div class="mb-5 flex items-center justify-between gap-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400" aria-live="polite" wire:loading.class="opacity-50" wire:target="search">
                    {{ $this->faqs->count() }} {{ $this->faqs->count() > 1 ? 'réponses affichées' : 'réponse affichée' }}
                </p>
            </div>

            <div x-data="{ open: null }" class="divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800" wire:loading.class="opacity-60" wire:target="search">
                @forelse ($this->faqs as $faq)
                    <article
                        wire:key="contact-faq-{{ $faq->id }}"
                        class="py-1"
                    >
                        <h3>
                            <button
                                type="button"
                                class="group flex w-full items-center justify-between gap-5 py-5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-inset"
                                @click="open = open === '{{ $faq->id }}' ? null : '{{ $faq->id }}'"
                                :aria-expanded="open === '{{ $faq->id }}' ? 'true' : 'false'"
                                aria-controls="contact-faq-answer-{{ $faq->id }}"
                            >
                                <span class="text-sm font-semibold leading-6 text-zinc-900 transition-colors group-hover:text-emerald-800 dark:text-white dark:group-hover:text-emerald-300 sm:text-base">
                                    {{ $faq->formatted_question }}
                                </span>
                                <span
                                    class="grid size-9 shrink-0 place-items-center rounded-full border border-zinc-200 text-emerald-700 transition-transform duration-300 dark:border-zinc-700 dark:text-emerald-300"
                                    :class="open === '{{ $faq->id }}' ? 'rotate-180' : ''"
                                    aria-hidden="true"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                    </svg>
                                </span>
                            </button>
                        </h3>

                        <div
                            id="contact-faq-answer-{{ $faq->id }}"
                            x-cloak
                            x-show="open === '{{ $faq->id }}'"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2"
                            class="pb-5 pr-2 sm:pr-12"
                        >
                            <div class="prose prose-zinc max-w-3xl break-words text-sm leading-7 prose-a:font-semibold prose-a:text-emerald-700 prose-a:underline prose-a:decoration-emerald-500/40 prose-a:underline-offset-4 hover:prose-a:decoration-emerald-600 dark:prose-invert dark:prose-a:text-emerald-300">
                                {!! $faq->formatted_answer !!}
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-zinc-300 px-6 py-12 text-center dark:border-zinc-700">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Aucune réponse trouvée') }}</h3>
                        <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                            {{ __('Essayez un autre mot-clé ou consultez toutes les questions fréquentes.') }}
                        </p>
                        <a
                            href="{{ route('faq') }}"
                            wire:navigate
                            class="mt-5 inline-flex items-center rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            {{ __('Ouvrir la FAQ') }}
                        </a>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</section>
