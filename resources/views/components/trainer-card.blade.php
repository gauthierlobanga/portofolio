@props([
    'user' => null,
    'badge' => 'Formateur de la formation',
    'compact' => false,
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
        $iconLabels = [
            'github' => 'GitHub',
            'linkedin' => 'LinkedIn',
            'x' => 'X',
            'twitter' => 'X',
            'youtube' => 'YouTube',
            'website' => __('Site web'),
        ];
    @endphp

    <section
        {{ $attributes->class([
            'rounded-2xl border border-zinc-200/80 bg-white dark:border-zinc-800 dark:bg-zinc-900/70',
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
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @foreach ($socialLinks as $platform => $url)
                            @php
                                $simpleIcon = match ($platform) {
                                    'github' => 'si-github',
                                    'x', 'twitter' => 'si-x',
                                    'youtube' => 'si-youtube',
                                    default => null,
                                };
                            @endphp
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                aria-label="{{ ($iconLabels[$platform] ?? ucfirst($platform)) . ' — ' . $user->name }}"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-medium text-zinc-700 transition hover:border-emerald-500 hover:bg-emerald-50 hover:text-emerald-800 dark:border-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-200 dark:hover:border-emerald-500 dark:hover:text-emerald-300">
                                @if ($simpleIcon)
                                    @svg($simpleIcon, 'size-3.5 shrink-0')
                                @else
                                    <flux:icon.globe-alt class="size-3.5 shrink-0" />
                                @endif
                                <span>{{ $iconLabels[$platform] ?? ucfirst($platform) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
