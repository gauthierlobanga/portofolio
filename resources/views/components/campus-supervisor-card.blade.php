@props([
    'user' => null,
    'label',
])

<article class="flex min-w-0 items-center gap-3 rounded-2xl border border-emerald-950/[0.06] bg-[#eaf5ef] p-3.5 dark:border-white/[0.06] dark:bg-[#10211b]">
    @if ($user)
        <x-user-avatar :user="$user" size="size-11" shape="rounded-full" :alt="$user->name" />
    @else
        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-emerald-700 ring-1 ring-emerald-950/10 dark:bg-[#0b1713] dark:text-emerald-300 dark:ring-white/10">
            <flux:icon.user class="size-5" aria-hidden="true" />
        </span>
    @endif

    <div class="min-w-0 flex-1">
        <p class="text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-[#64776f] dark:text-[#91a89f]">{{ $label }}</p>
        <p class="mt-1 truncate text-sm font-semibold text-[#17352a] dark:text-[#e7f2ed]">{{ $user?->name ?? __('À définir') }}</p>
        @if (filled($user?->professional_title))
            <p class="mt-0.5 truncate text-xs text-[#64776f] dark:text-[#91a89f]">{{ $user->professional_title }}</p>
        @endif
    </div>
</article>
