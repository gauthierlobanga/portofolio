@props(['class' => ''])

<div {{ $attributes->class(['relative hidden min-h-[20rem] items-center justify-center lg:flex', $class]) }} aria-hidden="true">
    <div class="absolute right-2 top-1/2 size-[25rem] -translate-y-1/2 rounded-full border-[3.5rem] border-emerald-500/[0.08] bg-emerald-400/[0.025]"></div>
    <div class="absolute right-10 top-1/2 size-[18rem] -translate-y-1/2 rounded-full border border-emerald-700/15 dark:border-emerald-200/15"></div>
    <div class="absolute right-[6.25rem] top-1/2 grid size-20 -translate-y-1/2 place-items-center rounded-2xl border border-emerald-700/15 bg-white/70 text-emerald-700 shadow-lg shadow-emerald-950/10 backdrop-blur dark:border-emerald-200/15 dark:bg-zinc-900/70 dark:text-emerald-300">
        {{ $slot }}
    </div>
</div>
