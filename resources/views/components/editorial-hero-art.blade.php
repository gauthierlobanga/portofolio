@props(['class' => ''])

<div {{ $attributes->class(['hidden lg:block', $class]) }} aria-hidden="true">
    <div class="rounded-sm border border-emerald-950/[0.08] bg-[#f8fbf9] p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
        <div class="flex items-center justify-between border-b border-emerald-950/[0.06] pb-3 dark:border-white/[0.06]">
            <div class="flex items-center gap-2">
                <span class="grid size-8 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                    {{ $slot }}
                </span>
                <span class="font-mono text-xs font-semibold text-[#0b1f1a] dark:text-white">{{ __('GauDev · Parcours') }}</span>
            </div>
            <span class="rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2 py-0.5 font-mono text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
                {{ __('100 % Pratique') }}
            </span>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
            <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                <p class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('01. Fondamentaux') }}</p>
                <p class="mt-1 font-semibold text-[#0b1f1a] dark:text-white">{{ __('Leçons structurées') }}</p>
            </div>
            <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                <p class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('02. Ateliers') }}</p>
                <p class="mt-1 font-semibold text-[#0b1f1a] dark:text-white">{{ __('Projets corrigés') }}</p>
            </div>
            <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                <p class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('03. Évaluations') }}</p>
                <p class="mt-1 font-semibold text-[#0b1f1a] dark:text-white">{{ __('Validation continue') }}</p>
            </div>
            <div class="rounded-xs border border-emerald-950/[0.06] bg-white p-3 dark:border-white/[0.06] dark:bg-[#08120e]">
                <p class="font-mono text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ __('04. Attestation') }}</p>
                <p class="mt-1 font-semibold text-[#0b1f1a] dark:text-white">{{ __('Certificat vérifié') }}</p>
            </div>
        </div>
    </div>
</div>
