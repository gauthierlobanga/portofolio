@props(['summary' => null])

<section class="relative isolate overflow-hidden border-b border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#08120e]">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute inset-0 opacity-45 [background-image:linear-gradient(to_right,rgba(16,185,129,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(16,185,129,0.06)_1px,transparent_1px)] [background-size:40px_40px] [mask-image:linear-gradient(to_bottom,black,transparent_88%)] dark:opacity-30"></div>
        <div class="absolute -right-32 top-1/2 size-[32rem] -translate-y-1/2 rounded-full border border-emerald-600/[0.08] dark:border-emerald-300/[0.08]"></div>
        <div class="absolute -right-10 top-1/2 size-[20rem] -translate-y-1/2 rounded-full border border-emerald-600/[0.12] dark:border-emerald-400/[0.12]"></div>
        <div class="absolute -left-24 -top-24 size-72 rounded-full bg-emerald-400/[0.08] blur-3xl dark:bg-emerald-500/[0.06]"></div>
    </div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 pb-12 pt-8 sm:px-6 sm:pb-16 sm:pt-10 lg:px-8">
        <nav aria-label="{{ __('Fil d’Ariane') }}" class="mb-8 flex items-center gap-2 text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">
            <a href="{{ route('home') }}" wire:navigate class="transition-colors hover:text-emerald-700 dark:hover:text-emerald-300">{{ __('Accueil') }}</a>
            <flux:icon.chevron-right class="size-3.5 opacity-60" aria-hidden="true" />
            <span aria-current="page" class="font-semibold text-[#0b1f1a] dark:text-white">{{ __('Compétences') }}</span>
        </nav>

        <div class="grid items-end gap-8 lg:grid-cols-12">
            <div class="min-w-0 lg:col-span-8">
                <p class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                    <flux:icon.cpu-chip class="size-3.5 shrink-0" aria-hidden="true" />
                    {{ __('Compétences & Stack') }}
                </p>
                <h1 class="mt-4 text-balance text-3xl font-bold leading-[1.08] tracking-tight text-[#0b1f1a] sm:text-5xl lg:text-6xl dark:text-white">
                    {{ __('Une stack moderne,') }}
                    <span class="block text-emerald-700 dark:text-emerald-400">{{ __('maîtrisée de bout en bout.') }}</span>
                </h1>
                <p class="mt-4 max-w-2xl text-sm leading-7 text-[#4f6d63] sm:text-base dark:text-[#9cb2a9]">
                    {{ __('Du serveur à l’interface, voici les technologies que j’utilise au quotidien et que j’enseigne dans mes formations.') }}
                </p>
            </div>

            @if (is_array($summary))
                <div class="grid grid-cols-2 gap-2.5 rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 lg:col-span-4 dark:border-white/[0.08] dark:bg-[#0c1815]">
                    <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Technologies') }}</p>
                        <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ str_pad((string) ($summary['skills'] ?? 0), 2, '0', STR_PAD_LEFT) }}</p>
                    </div>
                    <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Domaines') }}</p>
                        <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ str_pad((string) ($summary['domains'] ?? 0), 2, '0', STR_PAD_LEFT) }}</p>
                    </div>
                    <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Projets liés') }}</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-[#0b1f1a] dark:text-white">{{ $summary['projects'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Niveau moyen') }}</p>
                        <p class="mt-1 font-mono text-xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $summary['average_level'] ?? 0 }}%</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
