<div
    class="relative w-full min-w-0"
    x-data="{
        open: false,
        activeIndex: -1,
        focusInput() {
            this.open = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        resultItems() {
            return Array.from(this.$el.querySelectorAll('[data-search-result]'));
        },
        moveActive(step) {
            const items = this.resultItems();
            if (!items.length) {
                this.activeIndex = -1;
                return;
            }
            this.open = true;
            if (this.activeIndex < 0) {
                this.activeIndex = step > 0 ? 0 : items.length - 1;
            } else {
                this.activeIndex = (this.activeIndex + step + items.length) % items.length;
            }
            items.forEach((item, index) => item.setAttribute('aria-selected', index === this.activeIndex ? 'true' : 'false'));
            items[this.activeIndex]?.scrollIntoView({ block: 'nearest' });
        },
        openActive() {
            const items = this.resultItems();
            if (this.activeIndex >= 0 && items[this.activeIndex]) {
                items[this.activeIndex].click();
                return true;
            }
            return false;
        }
    }"
    x-on:click.outside="open = false; activeIndex = -1"
    x-on:keydown.window="
        if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') {
            $event.preventDefault();
            focusInput();
        }
    "
    x-on:keydown.escape="open = false; activeIndex = -1; $refs.searchInput?.blur()"
    wire:poll.60s="refreshNotificationCount"
    x-on:portfolio-notification-received.window="$wire.refreshNotificationCount()"
>
    <div class="flex w-full min-w-0 items-center gap-2 sm:gap-3">
        <div class="relative min-w-0 flex-1">
        {{-- Barre de recherche intelligente --}}
        <div
            class="group relative flex w-full min-w-0 items-center gap-2.5 rounded-xl border border-[#cfe3dc] bg-white px-3.5 py-1.5 shadow-[0_2px_10px_rgba(16,42,33,0.04)] transition duration-150 focus-within:border-emerald-600 focus-within:ring-2 focus-within:ring-emerald-500/15 dark:border-[#1b362e] dark:bg-[#0b1814] dark:shadow-black/20 dark:focus-within:border-emerald-400 dark:focus-within:ring-emerald-400/15"
        >
            <span class="flex size-5 shrink-0 items-center justify-center text-[#5c766b] transition group-focus-within:text-emerald-700 dark:text-[#7e9c91] dark:group-focus-within:text-emerald-300">
                <flux:icon.magnifying-glass class="size-4.5" wire:loading.remove wire:target="search,scope,applyQuickQuery" />
                <flux:icon.arrow-path class="size-4.5 animate-spin text-emerald-600 dark:text-emerald-400" wire:loading wire:target="search,scope,applyQuickQuery" />
            </span>

            <input
                x-ref="searchInput"
                type="search"
                wire:model.live.debounce.300ms="search"
                x-on:focus="open = true"
                x-on:input="open = true; activeIndex = -1"
                x-on:keydown.arrow-down.prevent="moveActive(1)"
                x-on:keydown.arrow-up.prevent="moveActive(-1)"
                x-on:keydown.enter="if (openActive()) { $event.preventDefault(); }"
                placeholder="{{ $searchPlaceholder }}"
                aria-label="{{ $searchAriaLabel }}"
                aria-controls="dashboard-learning-search-results"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                autocomplete="off"
                class="min-w-0 flex-1 appearance-none border-0 bg-transparent py-1.5 text-sm text-[#10251d] placeholder:text-[#6f877d] focus:outline-none focus:ring-0 dark:text-[#e8f2ef] dark:placeholder:text-[#7b988d] [&::-webkit-search-cancel-button]:hidden"
            />

            <div class="flex shrink-0 items-center gap-1.5">
                @if ($searchTerm !== '')
                    <button
                        type="button"
                        wire:click="clearSearch"
                        x-on:click="activeIndex = -1; $refs.searchInput?.focus()"
                        aria-label="{{ __('Effacer la recherche') }}"
                        class="inline-flex size-6 items-center justify-center rounded-md text-[#627a71] transition hover:bg-[#edf6f2] hover:text-[#10251d] dark:text-[#8ea39a] dark:hover:bg-[#142a23] dark:hover:text-[#e8f2ef]"
                    >
                        <flux:icon.x-mark class="size-4" />
                    </button>
                @elseif ($searchContext !== 'favorites')
                    <span class="hidden select-none items-center gap-1 rounded-md border border-[#d6e7df] bg-[#f4faf7] px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-[#587068] sm:inline-flex dark:border-[#1f3c33] dark:bg-[#10221c] dark:text-[#88a399]">
                        Ctrl K
                    </span>
                @endif
            </div>
        </div>

    @if ($showResults)
        <div
            id="dashboard-learning-search-results"
            class="absolute left-0 right-0 top-[calc(100%+0.5rem)] z-50 w-full min-w-0 max-h-[min(70vh,32rem)] overflow-y-auto rounded-xl border border-[#cfe3dc] bg-white p-2 shadow-lg shadow-emerald-950/10 dark:border-[#1a332c] dark:bg-[#0c1815] dark:shadow-black/30"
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
                                data-search-result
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
                    @if ($navigationMatches->isNotEmpty())
                        <p class="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#71877f] dark:text-[#8ea39a]">{{ __('Pages de votre espace') }}</p>
                        @foreach ($navigationMatches as $navigationMatch)
                            <a
                                data-search-result
                                wire:key="navigation-result-{{ md5($navigationMatch['href']) }}"
                                href="{{ $navigationMatch['href'] }}"
                                wire:navigate
                                role="option"
                                aria-selected="false"
                                class="group flex items-center gap-3 rounded-lg px-3 py-3 transition hover:bg-[#f1f8f5] aria-selected:bg-[#f1f8f5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:bg-[#12251f] dark:aria-selected:bg-[#12251f] dark:focus-visible:ring-emerald-400"
                            >
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#eaf5f1] text-emerald-800 dark:bg-[#12251f] dark:text-emerald-300">
                                    <flux:icon :name="$navigationMatch['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $navigationMatch['title'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $navigationMatch['detail'] }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-medium text-[#71877f] dark:text-[#8ea39a]">{{ $navigationMatch['group'] }}</span>
                            </a>
                        @endforeach
                    @endif

                    @if ($events->isNotEmpty())
                        <p class="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#71877f] dark:text-[#8ea39a]">{{ __('Événements') }}</p>
                        @foreach ($events as $event)
                            <a
                                data-search-result
                                wire:key="event-result-{{ md5($event['href'].$event['title']) }}"
                                href="{{ $event['href'] }}"
                                wire:navigate
                                role="option"
                                aria-selected="false"
                                class="group flex items-center gap-3 rounded-lg px-3 py-3 transition hover:bg-[#f1f8f5] aria-selected:bg-[#f1f8f5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:hover:bg-[#12251f] dark:aria-selected:bg-[#12251f] dark:focus-visible:ring-emerald-400"
                            >
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                    <flux:icon :name="$event['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-[#0b1a16] dark:text-[#e8f2ef]">{{ $event['title'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-[#587068] dark:text-[#a6b9b1]">{{ $event['detail'] }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-medium text-amber-800 dark:text-amber-300">{{ $event['type'] }}</span>
                            </a>
                        @endforeach
                    @endif

                    @if ($courses->isNotEmpty())
                        <p class="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#71877f] dark:text-[#8ea39a]">{{ __('Formations') }}</p>
                        @foreach ($courses as $course)
                            <a
                                data-search-result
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
                                data-search-result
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

                    @if ($navigationMatches->isEmpty() && $events->isEmpty() && $courses->isEmpty() && $modules->isEmpty())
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

        {{-- Actions rapides (Thème + Notifications) --}}
        <div class="flex shrink-0 items-center gap-2">
            <flux:tooltip content="{{ __('Changer le thème') }}">
                <button
                    type="button"
                    x-data
                    aria-label="{{ __('Changer le thème clair ou sombre') }}"
                    x-on:click="$flux.dark = !$flux.dark"
                    class="relative inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-[#cfe3dc] bg-white text-[#20362f] shadow-[0_2px_10px_rgba(16,42,33,0.04)] transition hover:border-emerald-700 hover:bg-[#f4faf7] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#1b362e] dark:bg-[#0b1814] dark:text-[#d5e1dc] dark:hover:border-emerald-500 dark:hover:bg-[#11241e] dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400"
                >
                    <flux:icon.sun x-show="!$flux.dark" class="size-4.5" />
                    <flux:icon.moon x-show="$flux.dark" class="size-4.5" />
                </button>
            </flux:tooltip>

            <flux:modal.trigger name="dashboard-notifications">
                <flux:tooltip content="{{ __('Notifications') }}" position="bottom" align="center">
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        aria-label="Notifications{{ $unreadCount > 0 ? ', '.$unreadCount.' non lue(s)' : '' }}"
                        class="relative inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-[#cfe3dc] bg-white text-[#20362f] shadow-[0_2px_10px_rgba(16,42,33,0.04)] transition hover:border-emerald-700 hover:bg-[#f4faf7] hover:text-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:border-[#1b362e] dark:bg-[#0b1814] dark:text-[#d5e1dc] dark:hover:border-emerald-500 dark:hover:bg-[#11241e] dark:hover:text-emerald-300 dark:focus-visible:ring-emerald-400"
                    >
                        <flux:icon.bell class="size-4.5" />
                        @if ($unreadCount > 0)
                            <span class="absolute -right-1.5 -top-1.5 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-emerald-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-[#f4faf8] dark:bg-emerald-400 dark:text-[#06100d] dark:ring-[#050d0b]">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>
                </flux:tooltip>
            </flux:modal.trigger>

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

</div>
