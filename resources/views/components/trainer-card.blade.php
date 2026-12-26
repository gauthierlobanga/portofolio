@props([
    'user' => null,
    'badge' => 'Formateur de la formation',
    'compact' => false,
    'transparent' => false,
])

@if ($user)
    @php
        $roleTitle = filled($user->professional_title)
            ? $user->professional_title
            : ($user->canAccessTrainerDashboard()
                ? __('Formateur & Architecte Web')
                : __('Intervenant'));
        $bio = filled($user->bio) ? trim($user->bio) : null;
        $socialLinks = method_exists($user, 'safeSocialLinks') ? $user->safeSocialLinks() : [];
    @endphp

    <section
        {{ $attributes->class([
            'rounded-2xl border border-zinc-200/80 dark:border-zinc-800',
            'bg-white dark:bg-zinc-900/70' => ! $transparent,
            $compact ? 'p-4' : 'p-5 sm:p-6',
        ]) }}
        aria-label="{{ __('Formateur de la formation') }}">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <x-user-avatar :user="$user" :size="$compact ? 'size-12' : 'size-16'" shape="rounded-2xl" class="ring-1 ring-emerald-500/20" />

            <div class="min-w-0 flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-950/50 dark:text-emerald-300">
                        <flux:icon.check-badge class="size-3.5 shrink-0" />
                        {{ __($badge) }}
                    </span>
                </div>

                <div>
                    <h3 class="truncate text-base font-semibold text-zinc-950 dark:text-white sm:text-lg">
                        {{ $user->name }}</h3>
                    <p class="text-sm font-medium text-emerald-700 dark:text-emerald-400">{{ $roleTitle }}</p>
                </div>

                @if ($bio)
                    <p class="text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $bio }}</p>
                @endif

                @if ($socialLinks !== [])
                    <x-social-links-horizontal :links="$socialLinks" :label-suffix="$user->name"
                        :appearance="$transparent ? 'transparent' : 'light'" class="pt-1" />
                @endif
            </div>
        </div>
    </section>
@endif
