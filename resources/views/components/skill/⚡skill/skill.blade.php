<section
    data-home-section="skills"
    class="relative isolate overflow-hidden bg-[#f4f9f6] py-16 dark:bg-[#070e0b] sm:py-20 lg:py-24"
>
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute -right-36 -top-32 size-[30rem] rounded-full border border-emerald-900/5 dark:border-emerald-100/5"></div>
        <div class="absolute -right-12 -top-8 size-[18rem] rounded-full border border-emerald-700/10 dark:border-emerald-300/10"></div>
        <div class="absolute -bottom-36 -left-32 size-[30rem] rounded-full bg-emerald-400/10 blur-3xl dark:bg-emerald-500/5"></div>
    </div>

    <div class="mx-auto max-w-[88rem] px-4 sm:px-6 lg:px-8">
        <div class="mb-10 flex flex-col gap-6 sm:mb-12 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-800/10 bg-white/80 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.17em] text-emerald-800 shadow-sm dark:border-emerald-300/15 dark:bg-white/5 dark:text-emerald-300">
                    <flux:icon.cpu-chip class="size-4" />
                    {{ $this->about->skill_badge ?: 'Expertise' }}
                </span>
                <h2 class="mt-5 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-4xl lg:text-5xl">
                    {{ $this->about->skill_title ?: 'Compétences' }}
                </h2>
                <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-400 sm:text-lg">
                    {{ $this->about->skill_subtitle ?: 'Technologies et outils que je maîtrise au quotidien.' }}
                </p>
            </div>

            <div class="flex items-center gap-3 text-sm text-zinc-600 dark:text-zinc-400">
                <span class="flex size-10 items-center justify-center rounded-xl border border-emerald-900/10 bg-white text-emerald-700 shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-emerald-300">
                    <flux:icon.squares-2x2 class="size-5" />
                </span>
                <span>
                    <strong class="block text-base font-semibold text-zinc-950 dark:text-white">{{ $this->categories->count() }}</strong>
                    {{ __('domaines d’expertise') }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->categories as $categoryId => $skills)
                @php
                    $category = $skills->first()->categorySkill;
                    $color = $category?->color ?: '#10b981';
                @endphp
                <article class="group relative overflow-hidden rounded-2xl border border-emerald-950/10 bg-white/90 p-5 shadow-[0_12px_40px_-30px_rgba(16,80,54,0.34)] transition duration-300 hover:-translate-y-1 hover:border-emerald-700/20 hover:shadow-[0_24px_55px_-34px_rgba(16,80,54,0.45)] dark:border-white/10 dark:bg-[#0d1712] sm:p-6">
                    <div aria-hidden="true" class="absolute inset-x-0 top-0 h-1 opacity-80" style="background: {{ $color }}"></div>

                    <div class="flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-3.5">
                            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl text-white shadow-sm" style="background-color: {{ $color }}">
                                @if ($category?->icon)
                                    @svg('heroicon-o-' . $category->icon, 'size-5')
                                @else
                                    <flux:icon.bolt class="size-5" />
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-semibold text-zinc-950 dark:text-white">
                                    {{ $category?->name ?? 'Autres compétences' }}
                                </h3>
                                <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $skills->count() }} {{ \Illuminate\Support\Str::plural('compétence', $skills->count()) }}
                                </p>
                            </div>
                        </div>
                        <flux:icon.tag class="mt-1 size-4 shrink-0" style="color: {{ $color }}" aria-hidden="true" />
                    </div>

                    <ul class="mt-6 space-y-4">
                        @foreach ($skills as $skill)
                            @php
                                $level = min(100, max(0, (int) $skill->level));
                            @endphp
                            <li>
                                <div class="mb-2 flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-medium text-zinc-700 dark:text-zinc-200">
                                        {{ $skill->localized('name') }}
                                    </span>
                                    <span class="shrink-0 font-mono text-xs tabular-nums text-zinc-500 dark:text-zinc-400">
                                        {{ $level }}%
                                    </span>
                                </div>
                                <div
                                    class="h-1.5 overflow-hidden rounded-full bg-emerald-950/5 dark:bg-white/10"
                                    role="meter"
                                    aria-label="{{ __('Niveau :skill', ['skill' => $skill->localized('name')]) }}"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="{{ $level }}"
                                >
                                    <div class="h-full rounded-full transition-[width] duration-700 ease-out" style="width: {{ $level }}%; background: {{ $color }}"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>

        <div class="mt-9 flex justify-center sm:mt-11">
            <a
                href="{{ route('skill') }}"
                wire:navigate
                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400"
            >
                {{ __('Voir toutes mes compétences') }}
                <flux:icon.arrow-right class="size-4" />
            </a>
        </div>
    </div>
</section>
