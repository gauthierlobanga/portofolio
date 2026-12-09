<div
    class="flex w-full min-w-0 flex-col gap-2 rounded-xl border border-[#dce7e2] bg-white/90 p-2.5 shadow-[0_8px_30px_rgba(20,56,44,0.07)] backdrop-blur sm:gap-2.5 sm:p-3 dark:border-[#1a332c] dark:bg-[#0c1815]/95 dark:shadow-black/20"
    x-data="{ open: false }"
    x-on:click.outside="open = false"
    x-on:keydown.escape="open = false"
    wire:poll.60s="refreshNotificationCount"
    x-on:portfolio-notification-received.window="$wire.refreshNotificationCount()"
>
    <div class="flex w-full min-w-0 flex-col gap-2 sm:flex-row sm:items-center sm:gap-2.5">
        <div class="relative min-w-0 w-full flex-1 sm:w-auto">
            <flux:input
                size="sm"
                wire:model.live.debounce.350ms="search"
                wire:keydown.escape="closeResults"
                x-on:focus="open = true"
                icon="magnifying-glass"
                :placeholder="$searchPlaceholder"
                :aria-label="$searchAriaLabel"
                aria-controls="dashboard-learning-search-results"
                x-bind:aria-expanded="open && {{ $showResults ? 'true' : 'false' }}"
                autocomplete="off"
                clearable
                class="!w-full !rounded-lg"
            />
        </div>

        <div class="flex w-full shrink-0 items-center justify-end gap-2 sm:w-auto">
            <flux:tooltip content="{{ __('Changer le thème') }}">
                <button
                    type="button"
                    x-data
                    aria-label="{{ __('Changer le thème clair ou sombre') }}"
                    x-on:click="$flux.dark = !$flux.dark"
                    class="relative inline-flex size-9 shrink-0 items-center justify-center rounded-lg border border-[#cfe3dc] bg-white text-[#20362f] transition hover:border-emerald-700 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#d5e1dc] dark:hover:border-emerald-500 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400"
                >
                    <flux:icon.sun x-show="!$flux.dark" class="size-4" />
                    <flux:icon.moon x-show="$flux.dark" class="size-4" />
                </button>
            </flux:tooltip>

            <flux:tooltip content="{{ __('Notifications') }}">
            <flux:modal.trigger name="dashboard-notifications">
                <button
                    type="button"
                    aria-haspopup="dialog"
                    aria-label="Notifications{{ $unreadCount > 0 ? ', '.$unreadCount.' non lue(s)' : '' }}"
                    class="relative inline-flex size-9 shrink-0 items-center justify-center rounded-lg border border-[#cfe3dc] bg-white text-[#20362f] transition hover:border-emerald-700 hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-[#d5e1dc] dark:hover:border-emerald-500 dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400"
                >
                    <flux:icon.bell class="size-4" />
                    @if ($unreadCount > 0)
                        <span class="absolute -right-1.5 -top-1.5 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-[#f4faf8] dark:bg-emerald-400 dark:text-[#06100d] dark:ring-[#050d0b]">
                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        </span>
                    @endif
                </button>
            </flux:modal.trigger>
            </flux:tooltip>

            <flux:modal
                name="dashboard-notifications"
                flyout
                :closable="false"
                style="width: min(35rem, calc(100vw - 3rem)); max-width: min(35rem, calc(100vw - 3rem)); min-width: 0;"
                class="!h-[calc(100dvh-0.5rem)] !max-w-none !rounded-lg !border !border-[#dce7e2] !bg-white !p-0 !shadow-2xl dark:!border-[#1a332c] dark:!bg-[#0c1815]"
            >
                <div class="flex h-full min-h-0 flex-col">
                    <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#e3eee9] px-5 py-4 dark:border-[#1a332c] sm:px-7">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-[#10251d] dark:text-[#e8f2ef]">{{ __('Notifications') }}</h2>
                            <p class="mt-0.5 text-sm text-[#71877f] dark:text-[#8ea39a]">
                                {{ $unreadCount }} {{ $unreadCount === 1 ? 'non lue' : 'non lues' }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-4">
                            @if ($unreadCount > 0)
                                <button
                                    type="button"
                                    wire:click="markAllNotificationsAsRead"
                                    wire:loading.attr="disabled"
                                    wire:target="markAllNotificationsAsRead"
                                    class="text-sm font-semibold text-emerald-800 transition hover:text-emerald-950 disabled:opacity-50 dark:text-emerald-300 dark:hover:text-emerald-200"
                                >
                                    {{ __('Tout lire') }}
                                </button>
                            @endif
                            <flux:modal.close>
                                <button
                                    type="button"
                                    aria-label="{{ __('Fermer les notifications') }}"
                                    class="grid size-10 place-items-center rounded-full text-[#587068] transition hover:bg-[#f1f8f5] hover:text-[#10251d] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:text-[#a6b9b1] dark:hover:bg-[#12251f] dark:hover:text-[#e8f2ef] dark:focus-visible:ring-emerald-400"
                                >
                                    <flux:icon.x-mark class="size-5" />
                                </button>
                            </flux:modal.close>
                        </div>
                    </header>

                    <div class="min-h-0 flex-1 overflow-y-auto p-3 sm:p-4">
                        @forelse ($recentNotifications as $notification)
                            <article wire:key="dashboard-notification-{{ $notification['id'] }}" class="flex items-start gap-3 rounded-2xl px-3 py-3.5 {{ $notification['unread'] ? 'bg-emerald-50/80 dark:bg-emerald-950/25' : 'hover:bg-[#f4faf7] dark:hover:bg-[#12251f]' }} sm:gap-4 sm:px-4">
                                <span class="relative mt-0.5 grid size-11 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300">
                                    <flux:icon :name="$notification['icon']" class="size-5" />
                                    @if ($notification['unread'])
                                        <span class="absolute -right-1 -top-1 grid size-5 place-items-center rounded-full bg-white text-emerald-700 ring-2 ring-white dark:bg-[#0c1815] dark:text-emerald-300 dark:ring-[#0c1815]" aria-label="{{ __('Non lue') }}"><flux:icon.envelope class="size-3.5" /></span>
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ $notification['href'] }}" wire:navigate x-on:click="$flux.modal('dashboard-notifications').close()" class="block rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:focus-visible:ring-emerald-400">
                                        <p class="line-clamp-1 text-sm font-semibold text-[#10251d] dark:text-[#e8f2ef]">{{ $notification['title'] }}</p>
                                        <p class="mt-1 line-clamp-2 text-sm leading-6 text-[#587068] dark:text-[#a6b9b1]">{{ $notification['summary'] }}</p>
                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <flux:badge size="sm" :color="$notification['badge']['color']" :icon="$notification['badge']['icon']">{{ $notification['badge']['label'] }}</flux:badge>
                                            <time class="text-xs text-[#71877f] dark:text-[#8ea39a]">{{ $notification['createdAt'] }}</time>
                                        </div>
                                    </a>
                                    @if ($notification['unread'])
                                        <button type="button" wire:click="markNotificationAsRead('{{ $notification['id'] }}')" class="mt-2 text-xs font-semibold text-emerald-800 hover:underline dark:text-emerald-300">
                                            {{ __('Marquer comme lue') }}
                                        </button>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="grid h-full min-h-[20rem] place-items-center px-6 text-center">
                                <div>
                                    <span class="mx-auto grid size-16 place-items-center rounded-full bg-[#eef6f1] text-[#668175] dark:bg-[#12251f] dark:text-[#8ea39a]">
                                        <flux:icon.bell class="size-7" />
                                    </span>
                                    <p class="mt-4 text-base font-semibold text-[#10251d] dark:text-[#e8f2ef]">{{ __('Aucune notification') }}</p>
                                    <p class="mt-1 text-sm text-[#71877f] dark:text-[#8ea39a]">{{ __('Veuillez revenir vérifier ultérieurement.') }}</p>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <footer class="shrink-0 border-t border-[#e3eee9] p-3 dark:border-[#1a332c]">
                        <a href="{{ route('notifications') }}" wire:navigate x-on:click="$flux.modal('dashboard-notifications').close()" class="flex min-h-11 items-center justify-center gap-2 rounded-lg px-3 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-950/40">
                            {{ __('Toutes les notifications') }}
                            <flux:icon.arrow-right class="size-4" />
                        </a>
                    </footer>
                </div>
            </flux:modal>
        </div>
    </div>

    @if ($showResults)
        <div
            id="dashboard-learning-search-results"
            class="w-full min-w-0 max-h-[min(70vh,32rem)] overflow-y-auto rounded-xl border border-[#cfe3dc] bg-white p-2 shadow-lg shadow-emerald-950/10 dark:border-[#1a332c] dark:bg-[#0c1815] dark:shadow-black/30"
            x-cloak
            x-show="open"
            x-transition.opacity.duration.120ms
            role="listbox"
            aria-label="{{ __('Résultats de recherche') }}"
        >
            @if (mb_strlen($searchTerm) < 2)
                <p class="px-4 py-5 text-sm text-[#587068] dark:text-[#a6b9b1]">
                    {{ __('Saisissez au moins deux caractères pour lancer la recherche.') }}
                </p>
            @else
                <div class="flex items-center justify-between gap-3 px-4 py-2 text-xs text-[#71877f] dark:text-[#8ea39a]" aria-live="polite">
                    <span>{{ __('Résultats pour') }} <strong class="font-semibold text-[#20362f] dark:text-[#d5e1dc]">{{ $searchTerm }}</strong></span>
                    <span wire:loading wire:target="search" class="inline-flex items-center gap-1.5">
                        <flux:icon.arrow-path class="size-3.5 animate-spin" /> {{ __('Recherche…') }}
                    </span>
                </div>

                @if ($searchContext === 'notifications')
                    @if ($notifications->isNotEmpty())
                        <p class="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#71877f] dark:text-[#8ea39a]">{{ __('Notifications') }}</p>
                        @foreach ($notifications as $notification)
                            <a
                                wire:key="notification-result-{{ md5($notification['href']) }}"
                                href="{{ $notification['href'] }}"
                                wire:navigate
                                role="option"
                                aria-selected="false"
                                class="group flex items-center gap-3 rounded-lg px-3 py-3 transition hover:bg-[#f1f8f5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:bg-[#12251f] dark:focus-visible:ring-emerald-400"
                            >
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <flux:icon :name="$notification['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $notification['title'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $notification['detail'] }}</span>
                                </span>
                                <span class="flex shrink-0 flex-col items-end gap-1.5">
                                    <flux:badge size="sm" :color="$notification['badge']['color']" :icon="$notification['badge']['icon']">{{ $notification['badge']['label'] }}</flux:badge>
                                    <span class="text-[11px] text-[#71877f] dark:text-[#8ea39a]">{{ $notification['readLabel'] }}</span>
                                </span>
                            </a>
                        @endforeach
                    @else
                        <div class="px-4 py-8 text-center">
                            <span class="mx-auto grid size-11 place-items-center rounded-full bg-[#f1f8f5] text-[#587068] dark:bg-[#12251f] dark:text-[#a6b9b1]">
                                <flux:icon.bell class="size-5" />
                            </span>
                            <p class="mt-3 text-sm font-semibold text-[#20362f] dark:text-[#d5e1dc]">{{ __('Aucune notification trouvée') }}</p>
                            <p class="mt-1 text-xs text-[#71877f] dark:text-[#8ea39a]">{{ __('Essayez un autre nom, une formation ou un mot-clé.') }}</p>
                        </div>
                    @endif
                @else
                    @if ($courses->isNotEmpty())
                        <p class="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#71877f] dark:text-[#8ea39a]">{{ __('Formations') }}</p>
                        @foreach ($courses as $course)
                            <a
                                wire:key="course-result-{{ md5($course['href']) }}"
                                href="{{ $course['href'] }}"
                                wire:navigate
                                role="option"
                                aria-selected="false"
                                class="group flex items-center gap-3 rounded-lg px-3 py-3 transition hover:bg-[#f1f8f5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:bg-[#12251f] dark:focus-visible:ring-emerald-400"
                            >
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <flux:icon :name="$course['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $course['title'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $course['detail'] }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-medium text-emerald-800 dark:text-emerald-300">{{ $course['type'] }}</span>
                            </a>
                        @endforeach
                    @endif

                    @if ($modules->isNotEmpty())
                        <p class="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#71877f] dark:text-[#8ea39a]">{{ $moduleHeading }}</p>
                        @foreach ($modules as $module)
                            <a
                                wire:key="lesson-result-{{ md5($module['href']) }}"
                                href="{{ $module['href'] }}"
                                wire:navigate
                                role="option"
                                aria-selected="false"
                                class="group flex items-center gap-3 rounded-lg px-3 py-3 transition hover:bg-[#f1f8f5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:bg-[#12251f] dark:focus-visible:ring-emerald-400"
                            >
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300">
                                    <flux:icon :name="$module['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $module['title'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $module['detail'] }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-medium text-emerald-800 dark:text-emerald-300">{{ $module['type'] }}</span>
                            </a>
                        @endforeach
                    @endif

                    @if ($courses->isEmpty() && $modules->isEmpty())
                        <div class="px-4 py-8 text-center">
                            <span class="mx-auto grid size-11 place-items-center rounded-full bg-[#f1f8f5] text-[#587068] dark:bg-[#12251f] dark:text-[#a6b9b1]">
                                <flux:icon.magnifying-glass class="size-5" />
                            </span>
                            <p class="mt-3 text-sm font-semibold text-[#20362f] dark:text-[#d5e1dc]">{{ __('Aucun résultat') }}</p>
                            <p class="mt-1 text-xs text-[#71877f] dark:text-[#8ea39a]">{{ __('Essayez un autre titre ou un mot-clé.') }}</p>
                        </div>
                    @endif
                @endif
            @endif
        </div>
    @endif
</div>
