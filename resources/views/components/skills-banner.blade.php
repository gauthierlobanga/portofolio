@props(['summary' => null])

<section data-mouse-follow data-hero-animation="alternance" class="mouse-follow-hero relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:48px_48px] [mask-image:radial-gradient(ellipse_at_75%_42%,black_8%,transparent_72%)] dark:opacity-30"></div>
        <div class="absolute -right-24 top-12 size-72 rounded-full border border-emerald-600/[0.08] dark:border-emerald-300/[0.08] sm:size-96"></div>
        <div class="absolute -right-8 top-24 size-52 rounded-full border border-dashed border-emerald-600/[0.12] dark:border-emerald-400/[0.12] sm:size-72"></div>
    </div>

    <div class="mouse-follow-content relative z-10 mx-auto max-w-6xl px-4 pb-12 pt-6 sm:px-6 sm:pb-16 sm:pt-8 lg:px-8">
        <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
            <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
            <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
            <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Compétences') }}</span>
        </nav>

        <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(19rem,0.85fr)] lg:gap-12">
            <div class="min-w-0">
                <p class="inline-flex items-center gap-2 font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                    <span class="h-px w-8 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    {{ __('Compétences & stack') }}
                </p>
                <h1 class="site-public-hero-title mt-4 text-balance font-bold tracking-tight text-[#0b1f1a] dark:text-white">
                    {{ __('Une stack moderne,') }}
                    <span class="block text-emerald-700 dark:text-emerald-400">{{ __('maîtrisée de bout en bout.') }}</span>
                </h1>
                <p class="site-public-hero-subtitle mt-4 max-w-2xl text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Du serveur à l’interface, les technologies que j’utilise au quotidien et que j’enseigne dans mes formations.') }}
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    <a href="#skills-domains-title" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xs bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-[#04120c] dark:hover:bg-emerald-400 dark:focus-visible:ring-offset-[#08120e] motion-reduce:transition-none">
                        {{ __('Explorer les compétences') }}
                        <flux:icon.arrow-down class="size-4" aria-hidden="true" />
                    </a>
                    <a href="{{ route('formations.index') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xs border border-emerald-950/[0.12] bg-white/80 px-4 py-2 text-sm font-semibold text-[#173d31] transition-colors hover:border-emerald-600/35 hover:bg-emerald-50 dark:border-white/[0.12] dark:bg-[#08120e]/80 dark:text-[#e8f2ed] dark:hover:border-emerald-400/35 dark:hover:bg-emerald-400/[0.07] motion-reduce:transition-none">
                        {{ __('Voir les formations') }}
                    </a>
                </div>

                @if (is_array($summary))
                    <p class="mt-5 inline-flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
                        <flux:icon.check-badge class="size-4 text-emerald-700 dark:text-emerald-400" aria-hidden="true" />
                        {{ trans_choice(':count technologie référencée|:count technologies référencées', (int) ($summary['skills'] ?? 0), ['count' => $summary['skills'] ?? 0]) }}
                    </p>
                @endif
            </div>

            <section x-data="{ stack: 'tall' }" class="min-w-0 rounded-md border border-emerald-950/[0.09] bg-white p-4 sm:p-5 dark:border-white/[0.09] dark:bg-[#0a1712]" aria-label="{{ __('Aperçu d’architecture') }}">
                <div class="grid grid-cols-2 gap-1 rounded-md bg-[#f3f8f5] p-1 dark:bg-[#06100c]" role="group" aria-label="{{ __('Choisir une architecture') }}">
                    <button type="button" @click="stack = 'tall'" :aria-pressed="stack === 'tall'" class="min-h-10 rounded-sm px-2 text-sm font-semibold text-[#5c7d71] transition-colors hover:text-[#0b1f1a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#9cb2a9] dark:hover:text-white motion-reduce:transition-none" :class="stack === 'tall' ? 'bg-white text-[#0b1f1a] shadow-sm dark:bg-[#102019] dark:text-white' : ''">TALL stack</button>
                    <button type="button" @click="stack = 'react'" :aria-pressed="stack === 'react'" class="min-h-10 rounded-sm px-2 text-sm font-semibold text-[#5c7d71] transition-colors hover:text-[#0b1f1a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#9cb2a9] dark:hover:text-white motion-reduce:transition-none" :class="stack === 'react' ? 'bg-white text-[#0b1f1a] shadow-sm dark:bg-[#102019] dark:text-white' : ''">React Starter Kit</button>
                </div>

                <ul x-show="stack === 'tall'" x-cloak class="mt-3" aria-label="{{ __('Étapes de la stack TALL') }}">
                    @foreach ([['name' => 'Tailwind CSS', 'description' => __('Le style de l’interface'), 'icon' => 'swatch'], ['name' => 'Alpine.js', 'description' => __('Les interactions côté navigateur'), 'icon' => 'cursor'], ['name' => 'Livewire', 'description' => __('Les composants dynamiques en PHP'), 'icon' => 'bolt'], ['name' => 'Laravel', 'description' => __('Le socle : routes, données et logique métier'), 'icon' => 'stack']] as $technology)
                        <li class="relative flex min-w-0 items-start gap-3.5 py-2.5">
                            @if (! $loop->last)
                                <span aria-hidden="true" class="absolute bottom-[-0.5rem] left-5 top-12 w-px bg-emerald-700/25 dark:bg-emerald-300/20"></span>
                            @endif
                            <span @class([
                                'relative z-10 grid size-10 shrink-0 place-items-center rounded-sm',
                                'bg-emerald-700 text-white dark:bg-emerald-400 dark:text-[#04120c]' => $loop->last,
                                'bg-[#eaf6f0] text-emerald-800 dark:bg-[#10251d] dark:text-emerald-300' => ! $loop->last,
                            ])>
                                @if ($technology['icon'] === 'swatch')
                                    <flux:icon.swatch class="size-5" aria-hidden="true" />
                                @elseif ($technology['icon'] === 'cursor')
                                    <flux:icon.cursor-arrow-rays class="size-5" aria-hidden="true" />
                                @elseif ($technology['icon'] === 'bolt')
                                    <flux:icon.bolt class="size-5" aria-hidden="true" />
                                @else
                                    <flux:icon.rectangle-stack class="size-5" aria-hidden="true" />
                                @endif
                            </span>
                            <span class="min-w-0 pt-0.5">
                                <span class="block text-sm font-semibold text-[#14251d] dark:text-[#e8f2ed]">{{ $technology['name'] }}</span>
                                <span class="mt-0.5 block text-xs leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ $technology['description'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>

                <ul x-show="stack === 'react'" x-cloak class="mt-3" aria-label="{{ __('Étapes du React Starter Kit') }}">
                    @foreach ([['name' => 'React', 'description' => __('Les composants de l’interface'), 'icon' => 'code'], ['name' => 'Inertia.js', 'description' => __('Le lien entre le front-end et Laravel'), 'icon' => 'arrows'], ['name' => 'Laravel', 'description' => __('Le socle : routes, données et logique métier'), 'icon' => 'stack']] as $technology)
                        <li class="relative flex min-w-0 items-start gap-3.5 py-2.5">
                            @if (! $loop->last)
                                <span aria-hidden="true" class="absolute bottom-[-0.5rem] left-5 top-12 w-px bg-emerald-700/25 dark:bg-emerald-300/20"></span>
                            @endif
                            <span @class([
                                'relative z-10 grid size-10 shrink-0 place-items-center rounded-sm',
                                'bg-emerald-700 text-white dark:bg-emerald-400 dark:text-[#04120c]' => $loop->last,
                                'bg-[#eaf6f0] text-emerald-800 dark:bg-[#10251d] dark:text-emerald-300' => ! $loop->last,
                            ])>
                                @if ($technology['icon'] === 'code')
                                    <flux:icon.code-bracket class="size-5" aria-hidden="true" />
                                @elseif ($technology['icon'] === 'arrows')
                                    <flux:icon.arrows-right-left class="size-5" aria-hidden="true" />
                                @else
                                    <flux:icon.rectangle-stack class="size-5" aria-hidden="true" />
                                @endif
                            </span>
                            <span class="min-w-0 pt-0.5">
                                <span class="block text-sm font-semibold text-[#14251d] dark:text-[#e8f2ed]">{{ $technology['name'] }}</span>
                                <span class="mt-0.5 block text-xs leading-5 text-[#5c7d71] dark:text-[#8ea99e]">{{ $technology['description'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</section>
