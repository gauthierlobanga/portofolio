@props(['trainers'])

@php
    $isSpotlight = $trainers->count() === 1;
    $gridLayout = match ($trainers->count()) {
        2 => 'grid-cols-1 lg:grid-cols-2',
        default => 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3',
    };
@endphp

<section
    id="formateur"
    class="border-t border-emerald-950/[0.07] bg-[#f8fbfa] px-4 py-14 text-[#0b1f1a] dark:border-white/[0.08] dark:bg-[#07110e] dark:text-[#eaf5f1] sm:px-6 sm:py-16 lg:px-8"
    aria-labelledby="featured-trainers-heading">
    <div class="mx-auto max-w-7xl">
        <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
            <div class="min-w-0 max-w-2xl">
                <p class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:text-emerald-300">
                    <span aria-hidden="true" class="h-px w-6 bg-emerald-700/60 dark:bg-emerald-300/60"></span>
                    {{ __('Formateur de cette formation') }}
                </p>
                <h2 id="featured-trainers-heading" class="mt-2.5 text-balance text-2xl font-semibold tracking-tight sm:text-3xl">
                    {{ __('Votre formateur') }}
                </h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-[#52645c] dark:text-[#a8bfb6]">
                    {{ __('Découvrez le parcours et l’expertise du formateur qui conçoit et anime cette formation.') }}
                </p>
            </div>

            <a href="{{ route('formateurs.index') }}" wire:navigate
                class="inline-flex min-h-10 w-fit shrink-0 items-center justify-center gap-2 rounded-lg border border-emerald-950/10 bg-white px-4 text-xs font-semibold text-[#17201c] transition-colors hover:border-emerald-700/30 hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-white/12 dark:bg-[#0b1814] dark:text-[#d8eae3] dark:hover:border-emerald-300/35 dark:hover:text-white dark:focus-visible:outline-emerald-300">
                <span>{{ __('Tous les formateurs') }}</span>
                <flux:icon.arrow-right class="size-3.5" aria-hidden="true" />
            </a>
        </div>

        @if ($isSpotlight)
            @php
                $trainer = $trainers->first();
                $stats = $trainer['stats'] ?? ['formations' => 0, 'modules' => 0, 'posts' => 0, 'learners' => 0, 'views' => 0];
                $domains = $trainer['display_domains'] ?? ($trainer['domains'] ?? []);
                $previewFormations = $trainer['preview_formations'] ?? [];
            @endphp

            <article wire:key="featured-trainer-{{ $trainer['id'] }}"
                class="group relative mt-10 overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/25 dark:border-white/[0.09] dark:bg-[#0b1814] dark:hover:border-emerald-400/25">

                <div class="grid gap-8 p-6 sm:p-8 lg:grid-cols-12 lg:gap-10 lg:p-10">
                    {{-- Left column: identity + stats + social --}}
                    <div class="flex flex-col justify-between gap-6 lg:col-span-5 lg:border-r lg:border-emerald-950/[0.08] lg:pr-8 dark:lg:border-white/[0.08]">
                        <div>
                            <div class="flex flex-wrap items-center gap-4">
                                <div class="relative shrink-0">
                                    @if ($trainer['photo'])
                                        <img src="{{ $trainer['photo'] }}"
                                            alt="{{ __('Portrait de :name', ['name' => $trainer['name']]) }}"
                                            loading="lazy" decoding="async"
                                            class="size-24 rounded-xl border border-emerald-950/10 object-cover dark:border-white/10 sm:size-28">
                                    @else
                                        <span aria-hidden="true"
                                            class="grid size-24 place-items-center rounded-xl border border-emerald-700/15 bg-emerald-700/[0.06] text-3xl font-semibold text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-300/[0.06] dark:text-emerald-200 sm:size-28">
                                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($trainer['name'], 0, 1)) }}
                                        </span>
                                    @endif
                                    <span title="{{ __('Formateur vérifié GauDev') }}"
                                        class="absolute -right-1.5 -bottom-1.5 grid size-7 place-items-center rounded-full bg-emerald-600 text-white shadow-sm ring-2 ring-white dark:bg-emerald-400 dark:text-[#06110e] dark:ring-[#0b1814]">
                                        <flux:icon.check-badge class="size-4" aria-hidden="true" />
                                    </span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <span class="inline-flex items-center gap-1 rounded-md border border-emerald-950/[0.08] bg-[#f4faf7] px-2 py-0.5 text-[11px] font-medium text-emerald-900 dark:border-white/10 dark:bg-white/[0.04] dark:text-emerald-200">
                                        {{ __('Formateur vérifié') }}
                                    </span>
                                    <h3 class="mt-2 text-2xl font-semibold tracking-tight text-[#0b1f1a] dark:text-white sm:text-3xl">
                                        {{ $trainer['name'] }}
                                    </h3>
                                    @if (filled($trainer['title']))
                                        <p class="mt-1 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                                            {{ $trainer['title'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-6 grid grid-cols-3 gap-2.5">
                                <div class="rounded-lg border border-emerald-950/[0.06] bg-[#f6fbf9] px-3 py-3 text-center dark:border-white/[0.07] dark:bg-white/[0.025]">
                                    <p class="text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white sm:text-2xl">{{ $stats['formations'] }}</p>
                                    <p class="mt-0.5 text-[11px] font-medium text-[#52645c] dark:text-[#a8bfb6]">{{ trans_choice('Formation|Formations', $stats['formations']) }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-950/[0.06] bg-[#f6fbf9] px-3 py-3 text-center dark:border-white/[0.07] dark:bg-white/[0.025]">
                                    <p class="text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white sm:text-2xl">{{ $stats['modules'] }}</p>
                                    <p class="mt-0.5 text-[11px] font-medium text-[#52645c] dark:text-[#a8bfb6]">{{ trans_choice('Module|Modules', $stats['modules']) }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-950/[0.06] bg-[#f6fbf9] px-3 py-3 text-center dark:border-white/[0.07] dark:bg-white/[0.025]">
                                    <p class="text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white sm:text-2xl">{{ $stats['posts'] }}</p>
                                    <p class="mt-0.5 text-[11px] font-medium text-[#52645c] dark:text-[#a8bfb6]">{{ trans_choice('Article|Articles', $stats['posts']) }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-emerald-950/[0.08] pt-5 dark:border-white/[0.08]">
                            @if ($trainer['social_links'] !== [])
                                <x-formateurs.social-links :links="$trainer['social_links']" :name="$trainer['name']" />
                            @else
                                <span></span>
                            @endif

                            <a href="{{ $trainer['profile_url'] }}" wire:navigate
                                class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-emerald-700 px-5 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:bg-emerald-400 dark:text-[#05110d] dark:hover:bg-emerald-300 dark:focus-visible:outline-emerald-300">
                                <span>{{ __('Voir la fiche complète') }}<span class="sr-only"> {{ __('de :name', ['name' => $trainer['name']]) }}</span></span>
                                <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                            </a>
                        </div>
                    </div>

                    {{-- Right column: bio + expertise + sample published formations --}}
                    <div class="flex flex-col justify-between gap-6 lg:col-span-7">
                        @if (filled($trainer['bio']))
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-[0.14em] text-[#52645c] dark:text-[#9cb5ab]">
                                    {{ __('À propos') }}
                                </h4>
                                <p class="mt-2.5 text-sm leading-7 text-[#2d4038] dark:text-[#d0e2db] sm:text-[15px]">
                                    {{ $trainer['bio'] }}
                                </p>
                            </div>
                        @endif

                        @if ($domains !== [])
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-[0.14em] text-[#52645c] dark:text-[#9cb5ab]">
                                    {{ ($trainer['domains_are_derived'] ?? false) ? __('Catégories enseignées') : __('Domaines d’expertise') }}
                                </h4>
                                <ul class="mt-2.5 flex flex-wrap gap-2" aria-label="{{ __('Domaines d’expertise') }}">
                                    @foreach (array_slice($domains, 0, 5) as $domain)
                                        <li class="rounded-lg border border-emerald-700/15 bg-emerald-700/[0.06] px-3 py-1.5 text-xs font-medium text-emerald-900 dark:border-emerald-300/20 dark:bg-emerald-300/[0.08] dark:text-emerald-200">
                                            {{ $domain }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($previewFormations !== [])
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-[0.14em] text-[#52645c] dark:text-[#9cb5ab]">
                                        {{ __('Autres formations de ce formateur') }}
                                    </h4>
                                    <a href="{{ $trainer['profile_url'] }}#formations-formateur" wire:navigate
                                        class="text-xs font-semibold text-emerald-800 underline-offset-4 hover:underline dark:text-emerald-300">
                                        {{ __('Tout voir (:count)', ['count' => $stats['formations']]) }}
                                    </a>
                                </div>
                                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                    @foreach ($previewFormations as $course)
                                        <a href="{{ $course['url'] }}" wire:navigate
                                            class="group/course flex flex-col justify-between rounded-lg border border-emerald-950/[0.08] bg-[#f8fbfa] p-4 transition-colors duration-200 hover:border-emerald-700/35 hover:bg-emerald-50/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:border-white/[0.08] dark:bg-white/[0.02] dark:hover:border-emerald-400/30 dark:hover:bg-white/[0.04] dark:focus-visible:outline-emerald-300">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 text-[11px] text-[#5c7268] dark:text-[#9cb5ab]">
                                                    <span class="truncate font-medium">
                                                        {{ $course['category'] ?? $course['niveau'] ?? __('Formation') }}
                                                    </span>
                                                    <span class="shrink-0 rounded-md border border-emerald-950/[0.07] bg-white px-1.5 py-0.5 text-[10px] font-medium text-[#4a6258] dark:border-white/10 dark:bg-white/[0.04] dark:text-[#b4c9c0]">
                                                        {{ ($course['delivery_mode'] ?? 'online') === 'in_person' ? __('Présentiel') : __('En ligne') }}
                                                    </span>
                                                </div>

                                                <p class="mt-2.5 line-clamp-2 text-[13px] font-semibold leading-5 text-[#0b1f1a] transition-colors group-hover/course:text-emerald-800 dark:text-white dark:group-hover/course:text-emerald-300">
                                                    {{ $course['title'] }}
                                                </p>
                                            </div>

                                            <div class="mt-4 flex items-center justify-between gap-2 border-t border-emerald-950/[0.06] pt-2.5 text-[11px] text-[#52645c] dark:border-white/[0.07] dark:text-[#9fb7ad]">
                                                <span class="inline-flex items-center gap-1.5 truncate font-medium">
                                                    <flux:icon.book-open class="size-3.5 shrink-0 opacity-75" aria-hidden="true" />
                                                    {{ $course['modules_count'] }} {{ trans_choice('module|modules', $course['modules_count']) }}
                                                </span>
                                                <flux:icon.arrow-right class="size-3.5 shrink-0 transition-transform duration-200 group-hover/course:translate-x-0.5 group-hover/course:text-emerald-700 dark:group-hover/course:text-emerald-300" aria-hidden="true" />
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @else
            <div class="mt-10 grid items-stretch gap-6 {{ $gridLayout }}">
                @foreach ($trainers as $trainer)
                    @php
                        $stats = $trainer['stats'] ?? ['formations' => 0, 'modules' => 0, 'posts' => 0];
                        $domains = $trainer['display_domains'] ?? ($trainer['domains'] ?? []);
                    @endphp
                    <article wire:key="featured-trainer-{{ $trainer['id'] }}"
                        class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-emerald-950/[0.08] bg-white transition-colors duration-200 hover:border-emerald-700/30 dark:border-white/[0.09] dark:bg-[#0b1814] dark:hover:border-emerald-400/30">

                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex min-w-0 items-center gap-4">
                                <div class="relative shrink-0">
                                    @if ($trainer['photo'])
                                        <img src="{{ $trainer['photo'] }}"
                                            alt="{{ __('Portrait de :name', ['name' => $trainer['name']]) }}"
                                            loading="lazy" decoding="async"
                                            class="size-16 rounded-2xl border border-emerald-950/10 object-cover ring-2 ring-emerald-500/15 dark:border-white/10 dark:ring-emerald-400/15">
                                    @else
                                        <span aria-hidden="true"
                                            class="grid size-16 place-items-center rounded-2xl border border-emerald-700/15 bg-emerald-700/[0.08] text-xl font-semibold text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-300/[0.08] dark:text-emerald-200">
                                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($trainer['name'], 0, 1)) }}
                                        </span>
                                    @endif
                                    <span title="{{ __('Formateur vérifié') }}"
                                        class="absolute -right-1 -bottom-1 grid size-5 place-items-center rounded-full bg-emerald-600 text-white ring-2 ring-white dark:bg-emerald-400 dark:text-[#06110e] dark:ring-[#0b1814]">
                                        <flux:icon.check-badge class="size-3.5" aria-hidden="true" />
                                    </span>
                                </div>

                                <div class="min-w-0">
                                    <h3 class="truncate text-lg font-semibold tracking-tight">{{ $trainer['name'] }}</h3>
                                    @if (filled($trainer['title']))
                                        <p class="mt-0.5 line-clamp-2 text-sm font-medium text-emerald-800 dark:text-emerald-300">
                                            {{ $trainer['title'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            @if (filled($trainer['bio']))
                                <p class="mt-4 line-clamp-3 text-sm leading-6 text-[#52645c] dark:text-[#b8cdc4]">
                                    {{ $trainer['bio'] }}
                                </p>
                            @endif

                            @if ($stats['formations'] > 0 || $stats['modules'] > 0 || $stats['posts'] > 0)
                                <dl class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-[#4b6158] dark:text-[#a6beb4]">
                                    @if ($stats['formations'] > 0)
                                        <div class="inline-flex items-center gap-1">
                                            <dt class="sr-only">{{ __('Formations') }}</dt>
                                            <dd class="tabular-nums font-semibold text-[#0b1f1a] dark:text-white">{{ $stats['formations'] }}</dd>
                                            <span>{{ trans_choice('formation|formations', $stats['formations']) }}</span>
                                        </div>
                                    @endif
                                    @if ($stats['modules'] > 0)
                                        <div class="inline-flex items-center gap-1">
                                            <dt class="sr-only">{{ __('Modules') }}</dt>
                                            <dd class="tabular-nums font-semibold text-[#0b1f1a] dark:text-white">{{ $stats['modules'] }}</dd>
                                            <span>{{ trans_choice('module|modules', $stats['modules']) }}</span>
                                        </div>
                                    @endif
                                    @if ($stats['posts'] > 0)
                                        <div class="inline-flex items-center gap-1">
                                            <dt class="sr-only">{{ __('Articles') }}</dt>
                                            <dd class="tabular-nums font-semibold text-[#0b1f1a] dark:text-white">{{ $stats['posts'] }}</dd>
                                            <span>{{ trans_choice('article|articles', $stats['posts']) }}</span>
                                        </div>
                                    @endif
                                </dl>
                            @endif

                            @if ($domains !== [])
                                <ul class="mt-4 flex flex-wrap gap-1.5" aria-label="{{ __('Domaines d’expertise') }}">
                                    @foreach (array_slice($domains, 0, 3) as $domain)
                                        <li class="rounded-lg border border-emerald-700/15 bg-emerald-700/[0.05] px-2.5 py-1 text-xs font-medium text-emerald-900 dark:border-emerald-300/15 dark:bg-emerald-300/[0.07] dark:text-emerald-200">
                                            {{ $domain }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="mt-auto flex items-center justify-between gap-3 border-t border-emerald-950/[0.08] pt-4 dark:border-white/[0.08]">
                                @if ($trainer['social_links'] !== [])
                                    <x-formateurs.social-links :links="$trainer['social_links']" :name="$trainer['name']" />
                                @else
                                    <span></span>
                                @endif
                                <a href="{{ $trainer['profile_url'] }}" wire:navigate
                                    class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-emerald-800 underline-offset-4 hover:text-emerald-950 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:text-emerald-300 dark:hover:text-emerald-200 dark:focus-visible:outline-emerald-300">
                                    <span>{{ __('Voir la fiche') }}<span class="sr-only"> {{ __('de :name', ['name' => $trainer['name']]) }}</span></span>
                                    <flux:icon.arrow-right class="size-3.5 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
