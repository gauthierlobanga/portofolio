@props([
    'active' => 'help.center',
])

@php
    $tabs = [
        ['route' => 'help.center', 'label' => __('Centre d’aide'), 'icon' => 'lifebuoy'],
        ['route' => 'faq', 'label' => __('FAQ'), 'icon' => 'question-mark-circle'],
        ['route' => 'support', 'label' => __('Support'), 'icon' => 'chat-bubble-left-right'],
        ['route' => 'community', 'label' => __('Communauté'), 'icon' => 'user-group'],
    ];
    $user = auth()->user();

    if ($user instanceof \App\Models\User && ($user->canAccessLearnerDashboard() || $user->canAccessTrainerDashboard())) {
        $tabs[] = ['route' => 'learning.guide', 'label' => __('Guide d’utilisation'), 'icon' => 'book-open'];
    }
@endphp

<nav aria-label="{{ __('Pages d’aide') }}" class="border-b border-emerald-950/[0.08] bg-white/80 dark:border-white/[0.08] dark:bg-[#050d0b]">
    <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 sm:px-6 lg:px-8">
        @foreach ($tabs as $tab)
            @php $isActive = $active === $tab['route']; @endphp
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                @if ($isActive) aria-current="page" @endif
                @class([
                    'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-3.5 py-3.5 text-sm font-medium transition',
                    'border-emerald-600 text-zinc-950 dark:border-emerald-400 dark:text-white' => $isActive,
                    'border-transparent text-zinc-500 hover:border-emerald-600/30 hover:text-emerald-700 dark:text-[#8ea39a] dark:hover:border-emerald-400/30 dark:hover:text-emerald-300' => ! $isActive,
                ])
            >
                <flux:icon
                    :name="$tab['icon']"
                    @class([
                        'size-4 shrink-0',
                        'text-emerald-600 dark:text-emerald-400' => $isActive,
                        'text-zinc-400 dark:text-[#758d83]' => ! $isActive,
                    ])
                    aria-hidden="true"
                />
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
