<flux:main
    wire:poll.visible.10s="refreshMessages"
    x-data="campusPrivateConversation(@js([
        'channel' => 'campus-group-conversations.'.$conversation->getKey(),
        'userId' => (string) $currentUser->getKey(),
        'csrfToken' => csrf_token(),
        'viewOnceExpired' => __('Cette image a déjà été consultée ou a expiré.'),
        'viewOnceDenied' => __('Impossible d’ouvrir cette image. Vérifiez votre accès au groupe.'),
        'viewOnceConnection' => __('La connexion a échoué. L’image à vue unique reste protégée.'),
    ]))"
    x-init="$nextTick(() => { $refs.messageList.scrollTop = $refs.messageList.scrollHeight })"
    x-on:campus-private-message-sent.window="stopTyping(); $nextTick(() => { $refs.messageList.scrollTop = $refs.messageList.scrollHeight })"
    x-on:campus-private-message-arrived.window="$nextTick(() => { $refs.messageList.scrollTop = $refs.messageList.scrollHeight })"
    x-on:campus-private-message-search-updated.window="$nextTick(() => { $refs.messageList.scrollTop = $refs.messageList.scrollHeight })"
    x-on:emoji-selected.window="insertEmoji($event.detail.emoji)"
    x-on:keydown.escape.window="$wire.clearSelection()"
    x-on:keydown.shift.window="$wire.selectionMode && haptic('light')"
    x-on:keydown.ctrl.a.window.prevent="$wire.selectionMode ? $wire.selectAllVisibleMessages() : null"
    x-on:keydown.meta.a.window.prevent="$wire.selectionMode ? $wire.selectAllVisibleMessages() : null"
    data-private-messages-page
    class="private-messages-page relative isolate flex h-dvh min-h-0 min-w-0 flex-col overflow-hidden bg-[#edf5f1] !p-0 font-sans text-[#10231c] dark:bg-[#07100d] dark:text-[#e8f2ef]">
    <div class="relative mx-auto flex h-full min-h-0 w-full max-w-[110rem] flex-1 flex-col overflow-hidden bg-white shadow-[0_18px_70px_-44px_rgba(16,55,39,0.38)] dark:bg-[#09130f] sm:border-x sm:border-[#d7e4dd] dark:sm:border-white/[0.06] lg:my-3 lg:h-[calc(100dvh-1.5rem)] lg:rounded-lg lg:border lg:shadow-[0_24px_90px_-48px_rgba(0,0,0,0.72)]">
        <header class="relative z-10 flex shrink-0 items-center gap-2 border-b border-[#d7e4dd] bg-white px-2 py-2 dark:border-white/[0.08] dark:bg-[#0b1511] sm:gap-4 sm:px-5 sm:py-3">
            <a href="{{ route('dashboard.community.groups.show', ['group' => $group->getKey(), 'onglet' => 'messages']) }}" wire:navigate
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-[#d7e4dd] bg-white text-sm font-medium text-[#36574a] transition hover:border-emerald-600/40 hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-200 sm:w-auto sm:px-3.5"
                aria-label="{{ __('Retour au groupe') }}" title="{{ __('Retour au groupe') }}">
                <flux:icon.arrow-left class="size-4" aria-hidden="true" />
                <span class="hidden sm:inline">{{ __('Groupe') }}</span>
            </a>

            <span class="relative shrink-0">
                <x-user-avatar :user="$recipient" size="size-9 sm:size-12" shape="rounded-full" :alt="$recipient->name" />
                <span class="absolute bottom-0 right-0 size-3 rounded-full border-2 border-white bg-emerald-500 dark:border-[#0b1511]" aria-hidden="true"></span>
            </span>

            <div class="min-w-0 flex-1">
                <h1 class="max-w-[9.5rem] truncate text-[14px] font-semibold tracking-[-0.02em] sm:max-w-none sm:text-base">{{ $recipient->name }}</h1>
                <p x-cloak x-show="!typing" class="mt-0.5 max-w-[9.5rem] truncate text-[11px] text-[#6d8178] dark:text-[#91a89f] sm:max-w-none sm:text-xs">
                    {{ $group->name }} · {{ __('Membre actif') }}
                </p>
                <p x-cloak x-show="typing" x-transition.opacity class="mt-0.5 truncate text-xs font-medium text-emerald-700 dark:text-emerald-300" role="status" aria-live="polite">
                    {{ __(':name écrit…', ['name' => $recipient->name]) }}
                </p>
            </div>

            <button type="button" x-data aria-label="{{ __('Changer le thème') }}"
                x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
                x-bind:aria-pressed="$flux.dark" x-on:click="$flux.dark = !$flux.dark"
                class="grid size-10 shrink-0 place-items-center rounded-lg border border-[#d7e4dd] bg-white text-[#526c60] transition hover:border-emerald-600/35 hover:bg-emerald-50 hover:text-emerald-800 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-200">
                <flux:icon.sun variant="mini" class="size-4 dark:hidden" aria-hidden="true" />
                <flux:icon.moon variant="mini" class="hidden size-4 dark:block" aria-hidden="true" />
            </button>

            <button type="button" wire:click="toggleConversationPin"
                aria-label="{{ __('Épingler la conversation') }}" title="{{ __('Épingler la conversation') }}"
                class="hidden size-10 shrink-0 place-items-center rounded-lg border border-[#d7e4dd] bg-white text-[#526c60] transition hover:border-emerald-600/35 hover:bg-emerald-50 hover:text-emerald-800 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-200 sm:grid">
                <flux:icon.bookmark class="size-4" aria-hidden="true" />
            </button>

            <flux:dropdown align="end" class="hidden sm:block">
                <button type="button" aria-label="{{ __('Options de confidentialité') }}" title="{{ __('Options de confidentialité') }}"
                    class="grid size-9 shrink-0 place-items-center rounded-xl border border-[#d7e4dd] bg-white text-[#526c60] transition hover:border-emerald-600/35 hover:bg-emerald-50 hover:text-emerald-800 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-200 sm:size-10">
                    <flux:icon.cog-6-tooth class="size-4" aria-hidden="true" />
                </button>
                <flux:menu>
                    <flux:menu.checkbox wire:click="toggleConversationNotifications" :checked="$notificationsEnabled">
                        {{ __('Notifications') }}
                    </flux:menu.checkbox>
                    <flux:menu.checkbox wire:click="togglePresenceVisible" :checked="$presenceVisible">
                        {{ __('Afficher ma présence') }}
                    </flux:menu.checkbox>
                    <flux:menu.separator />
                    <flux:menu.radio.group wire:model.live="conversationFolder">
                        <flux:menu.radio value="inbox">{{ __('Boîte principale') }}</flux:menu.radio>
                        <flux:menu.radio value="work">{{ __('Travail') }}</flux:menu.radio>
                        <flux:menu.radio value="personal">{{ __('Personnel') }}</flux:menu.radio>
                        <flux:menu.radio value="archive">{{ __('Archivées') }}</flux:menu.radio>
                    </flux:menu.radio.group>
                </flux:menu>
            </flux:dropdown>

            <flux:dropdown align="end" class="sm:hidden">
                <button type="button" aria-label="{{ __('Gérer la conversation') }}" title="{{ __('Gérer la conversation') }}"
                    class="grid size-10 shrink-0 place-items-center rounded-lg border border-[#d7e4dd] bg-white text-[#526c60] transition hover:border-emerald-600/35 hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-200">
                    <flux:icon.ellipsis-horizontal class="size-4" aria-hidden="true" />
                </button>
                <flux:menu>
                    <flux:menu.heading>{{ __('Préférences de conversation') }}</flux:menu.heading>
                    <flux:menu.checkbox wire:click="toggleConversationNotifications" :checked="$notificationsEnabled">
                        {{ __('Notifications') }}
                    </flux:menu.checkbox>
                    <flux:menu.checkbox wire:click="togglePresenceVisible" :checked="$presenceVisible">
                        {{ __('Afficher ma présence') }}
                    </flux:menu.checkbox>
                    <flux:menu.radio.group wire:model.live="ephemeralDuration">
                        <flux:menu.radio value="off">{{ __('Conservation : jamais') }}</flux:menu.radio>
                        <flux:menu.radio value="1h">{{ __('Conservation : 1 heure') }}</flux:menu.radio>
                        <flux:menu.radio value="24h">{{ __('Conservation : 24 heures') }}</flux:menu.radio>
                        <flux:menu.radio value="7d">{{ __('Conservation : 7 jours') }}</flux:menu.radio>
                        <flux:menu.radio value="30d">{{ __('Conservation : 30 jours') }}</flux:menu.radio>
                    </flux:menu.radio.group>
                    <flux:menu.radio.group wire:model.live="conversationFolder">
                        <flux:menu.radio value="inbox">{{ __('Boîte principale') }}</flux:menu.radio>
                        <flux:menu.radio value="work">{{ __('Travail') }}</flux:menu.radio>
                        <flux:menu.radio value="personal">{{ __('Personnel') }}</flux:menu.radio>
                        <flux:menu.radio value="archive">{{ __('Archivées') }}</flux:menu.radio>
                    </flux:menu.radio.group>
                </flux:menu>
            </flux:dropdown>

            <div class="hidden shrink-0 items-center gap-2 sm:flex" title="{{ __('Durée de conservation des nouveaux messages') }}">
                <span class="hidden text-xs font-medium text-[#6d8178] dark:text-[#91a89f] xl:inline">{{ __('Expiration') }}</span>
                <span class="relative block w-[7.4rem] sm:w-44">
                    <x-listbox-select
                        wire:model.live="ephemeralDuration"
                        :aria-label="__('Durée des messages éphémères')"
                        :placeholder="__('Expiration')"
                        :options="[
                            ['value' => 'off', 'label' => __('Jamais'), 'description' => __('Les messages restent disponibles.')],
                            ['value' => '1h', 'label' => __('1 heure'), 'description' => __('Suppression après 1 heure.')],
                            ['value' => '24h', 'label' => __('24 heures'), 'description' => __('Suppression après 24 heures.')],
                            ['value' => '7d', 'label' => __('7 jours'), 'description' => __('Suppression après 7 jours.')],
                            ['value' => '30d', 'label' => __('30 jours'), 'description' => __('Suppression après 30 jours.')],
                        ]" />
                </span>
            </div>
        </header>

        <div class="relative z-[1] flex shrink-0 items-center gap-2 border-b border-emerald-900/[0.06] bg-[#f5faf7] px-4 py-2 text-xs text-[#456357] dark:border-white/[0.05] dark:bg-[#0d1a14] dark:text-[#a9c0b5] sm:px-6">
            <span class="grid size-7 shrink-0 place-items-center rounded-md bg-emerald-700/[0.08] text-emerald-800 dark:bg-emerald-300/[0.08] dark:text-emerald-300">
                <flux:icon.lock-closed class="size-3.5" aria-hidden="true" />
            </span>
            <p class="min-w-0 flex-1 leading-5">{{ __('Fil privé réservé aux deux membres actifs de ce groupe.') }}</p>
            <span class="hidden items-center gap-1.5 whitespace-nowrap text-[11px] font-medium text-emerald-800 dark:text-emerald-300 sm:inline-flex">
                <flux:icon.bolt class="size-3.5" aria-hidden="true" />
                {{ __('Synchronisé en direct') }}
            </span>
            <span x-cloak x-show="!online" class="inline-flex items-center gap-1.5 whitespace-nowrap text-[11px] font-bold text-amber-700 dark:text-amber-300">
                <flux:icon.wifi class="size-3.5" aria-hidden="true" />
                {{ __('Hors ligne') }}
            </span>
        </div>

        <div class="relative z-[1] shrink-0 border-b border-[#e1ebe5] bg-white px-3 py-2 dark:border-white/[0.06] dark:bg-[#0b1511] sm:px-5 sm:py-2.5">
            <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center gap-2.5 sm:flex-nowrap sm:gap-3">
            <label for="campus-private-message-search" class="sr-only">{{ __('Rechercher dans cette conversation') }}</label>
            <div class="flex min-w-0 basis-full items-center gap-2.5 rounded-lg border border-[#d7e4dd] bg-[#fbfdfc] px-3 transition focus-within:border-emerald-600/50 focus-within:ring-4 focus-within:ring-emerald-600/[0.08] dark:border-white/10 dark:bg-[#101b16] dark:focus-within:border-emerald-400/45 dark:focus-within:ring-emerald-400/[0.08] sm:basis-auto sm:flex-1">
                <flux:icon.magnifying-glass class="size-4 shrink-0 text-[#789087] dark:text-[#91a89f]" aria-hidden="true" />
                <input id="campus-private-message-search" type="search" autocomplete="off" maxlength="120"
                    wire:model.live.debounce.300ms="messageSearch"
                    aria-controls="campus-private-message-list"
                    placeholder="{{ __('Rechercher un message…') }}"
                    class="h-10 min-w-0 flex-1 border-0 bg-transparent text-sm text-[#17261f] outline-none placeholder:text-[#81938a] focus:ring-0 dark:text-[#e8f2ef] dark:placeholder:text-[#91a89f]">
                @if (filled(trim($messageSearch)))
                    <span wire:loading wire:target="messageSearch" class="shrink-0 text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Recherche…') }}</span>
                    <span wire:loading.remove wire:target="messageSearch" role="status" aria-live="polite"
                        class="hidden shrink-0 text-xs text-[#64776f] dark:text-[#91a89f] sm:inline">{{ __('Messages trouvés : :count', ['count' => $messages->count()]) }}</span>
                    <button type="button" wire:click="$set('messageSearch', '')"
                        class="grid size-8 shrink-0 place-items-center rounded-lg text-[#64776f] transition hover:bg-emerald-50 hover:text-emerald-800 dark:text-[#91a89f] dark:hover:bg-white/[0.07] dark:hover:text-emerald-300"
                        aria-label="{{ __('Effacer la recherche') }}" title="{{ __('Effacer la recherche') }}">
                        <flux:icon.x-mark class="size-4" aria-hidden="true" />
                    </button>
                @endif
            </div>
            <select wire:model.live="messageSearchFilter"
                aria-label="{{ __('Filtrer les messages') }}"
                class="h-10 w-full min-w-0 rounded-lg border border-[#d7e4dd] bg-[#fbfdfc] px-3 text-xs font-semibold text-[#526c60] outline-none dark:border-white/10 dark:bg-[#101b16] dark:text-[#c1d3ca] sm:w-40 sm:max-w-40 sm:flex-none">
                <option value="all">{{ __('Tout') }}</option>
                <option value="participant">{{ __('Participant') }}</option>
                <option value="media">{{ __('Médias') }}</option>
                <option value="link">{{ __('Liens') }}</option>
                <option value="reaction">{{ __('Réactions') }}</option>
                <option value="poll">{{ __('Sondages') }}</option>
                <option value="event">{{ __('Événements') }}</option>
            </select>
            <input type="date" wire:model.live="messageSearchDate"
                aria-label="{{ __('Filtrer par date') }}"
                class="h-10 w-full min-w-0 flex-1 rounded-lg border border-[#d7e4dd] bg-[#fbfdfc] px-3 text-xs text-[#526c60] outline-none dark:border-white/10 dark:bg-[#101b16] dark:text-[#c1d3ca] sm:w-40 sm:flex-none">
            </div>
        </div>

        @if ($selectionMode)
            <div class="relative z-[3] flex shrink-0 items-center gap-2 border-b border-emerald-700/15 bg-emerald-50/95 px-3 py-2 backdrop-blur-xl dark:border-emerald-300/10 dark:bg-[#102018]/95 sm:px-5"
                role="toolbar" aria-label="{{ __('Actions sur les messages sélectionnés') }}">
                <button type="button" wire:click="clearSelection"
                    class="grid size-9 shrink-0 place-items-center rounded-xl text-[#526c60] transition hover:bg-white dark:text-[#b8cdc4] dark:hover:bg-white/[0.07]"
                    aria-label="{{ __('Quitter la sélection') }}">
                    <flux:icon.x-mark class="size-4" aria-hidden="true" />
                </button>
                <p class="min-w-0 flex-1 text-sm font-semibold text-[#294238] dark:text-[#d9e7df]">
                    {{ __(':count sélectionné(s)', ['count' => count($selectedMessageIds)]) }}
                </p>
                <button type="button" wire:click="selectAllVisibleMessages" class="hidden min-h-9 items-center rounded-lg px-2 text-xs font-semibold text-emerald-800 hover:bg-white dark:text-emerald-300 dark:hover:bg-white/[0.07] sm:inline-flex">
                    {{ __('Tout') }}
                </button>
                <button type="button" wire:click="replyToSelectedMessage" :disabled="{{ count($selectedMessageIds) !== 1 ? 'true' : 'false' }}"
                    class="grid size-9 place-items-center rounded-xl text-[#526c60] transition hover:bg-white disabled:opacity-40 dark:text-[#b8cdc4] dark:hover:bg-white/[0.07]"
                    aria-label="{{ __('Répondre') }}" title="{{ __('Répondre') }}">
                    <flux:icon.arrow-uturn-left class="size-4" aria-hidden="true" />
                </button>
                <button type="button" wire:click="pinSelectedMessages"
                    class="grid size-9 place-items-center rounded-xl text-[#526c60] transition hover:bg-white dark:text-[#b8cdc4] dark:hover:bg-white/[0.07]"
                    aria-label="{{ __('Épingler') }}" title="{{ __('Épingler') }}">
                    <flux:icon.bookmark class="size-4" aria-hidden="true" />
                </button>
                <button type="button" wire:click="markSelectedUnread"
                    class="grid size-9 place-items-center rounded-xl text-[#526c60] transition hover:bg-white dark:text-[#b8cdc4] dark:hover:bg-white/[0.07]"
                    aria-label="{{ __('Marquer comme non lu') }}" title="{{ __('Marquer comme non lu') }}">
                    <flux:icon.eye-slash class="size-4" aria-hidden="true" />
                </button>
                <button type="button" wire:click="exportSelectedMessages"
                    class="grid size-9 place-items-center rounded-xl text-[#526c60] transition hover:bg-white dark:text-[#b8cdc4] dark:hover:bg-white/[0.07]"
                    aria-label="{{ __('Exporter') }}" title="{{ __('Exporter') }}">
                    <flux:icon.arrow-down-tray class="size-4" aria-hidden="true" />
                </button>
                <button type="button"
                    x-on:click="$dispatch('gaudev-confirm', {
                        componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                        method: 'deleteSelectedMessages',
                        params: [],
                        kicker: @js(__('Sélection multiple')),
                        title: @js(__('Supprimer les messages sélectionnés ?')),
                        message: @js(__('Les messages qui vous appartiennent seront supprimés pour tous les participants.')),
                        confirmLabel: @js(__('Supprimer')),
                        cancelLabel: @js(__('Annuler')),
                        variant: 'danger',
                        icon: 'trash',
                    })"
                    class="grid size-9 place-items-center rounded-xl text-rose-700 transition hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-400/10"
                    aria-label="{{ __('Supprimer') }}" title="{{ __('Supprimer') }}">
                    <flux:icon.trash class="size-4" aria-hidden="true" />
                </button>
            </div>
        @endif

        <div class="relative flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f7faf8] dark:bg-[#09130f]">
            <div class="pointer-events-none absolute inset-0 opacity-20 dark:opacity-[0.06]" style="background-image: radial-gradient(#719583 0.7px, transparent 0.7px); background-size: 28px 28px;"></div>

            <div id="campus-private-message-list" x-ref="messageList" role="log" aria-label="{{ __('Historique des messages') }}" aria-live="polite"
                class="private-message-stream relative z-[1] flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto overscroll-contain px-3 py-4 sm:gap-4 sm:px-6 sm:py-7 lg:px-10">
                @forelse ($messages as $message)
                    @php
                        $isOwnMessage = (string) $message->sender_id === (string) $currentUser->getKey();
                        $previousMessage = $loop->first ? null : $messages->get($loop->index - 1);
                        $showDateDivider = $previousMessage?->created_at?->toDateString() !== $message->created_at?->toDateString();
                        $messageReactions = $reactionSummaries[(string) $message->getKey()] ?? collect();
                        $isSelected = in_array((string) $message->getKey(), $selectedMessageIds, true);
                        $pollSummary = $pollSummaries[(string) $message->getKey()] ?? [
                            'counts' => [],
                            'total' => 0,
                            'my_votes' => [],
                            'is_closed' => false,
                        ];
                        $eventSummary = $eventSummaries[(string) $message->getKey()] ?? [
                            'counts' => ['yes' => 0, 'maybe' => 0, 'no' => 0, 'waitlist' => 0],
                            'my_response' => null,
                        ];
                    @endphp

                    @if ($showDateDivider)
                        <div class="mx-auto flex w-full max-w-7xl justify-center py-1" aria-hidden="true">
                            <span class="rounded-md border border-[#dbe6e0] bg-white/90 px-3 py-1 text-[10px] font-semibold tracking-wide text-[#63776d] dark:border-white/[0.08] dark:bg-[#132019]/95 dark:text-[#a5b9af]">
                                {{ $message->created_at?->isToday() ? __('Aujourd’hui') : ($message->created_at?->isYesterday() ? __('Hier') : $message->created_at?->translatedFormat('j F Y')) }}
                            </span>
                        </div>
                    @endif

                    <article wire:key="campus-private-message-{{ $message->getKey() }}"
                        x-on:contextmenu.prevent="$wire.enterSelectionMode('{{ $message->getKey() }}')"
                        x-on:touchstart.passive="beginSwipe($event); beginLongPress('{{ $message->getKey() }}')"
                        x-on:touchend="cancelLongPress(); completeSwipe($event, '{{ $message->getKey() }}')"
                        x-on:touchcancel="cancelLongPress"
                        x-on:click.self="if ($wire.selectionMode) $wire.toggleSelectedMessage('{{ $message->getKey() }}')"
                        @class([
                        'group mx-auto flex w-full max-w-7xl items-end gap-2.5',
                        'justify-end' => $isOwnMessage,
                        'rounded-2xl ring-2 ring-emerald-500/35 ring-offset-2 ring-offset-transparent' => $isSelected,
                    ])>
                        @if ($selectionMode)
                            <button type="button" wire:click="toggleSelectedMessage('{{ $message->getKey() }}')"
                                class="grid size-8 shrink-0 place-items-center rounded-full border shadow-sm transition"
                                @class([
                                    'border-emerald-600 bg-emerald-600 text-white' => $isSelected,
                                    'border-[#b8c8bf] bg-white text-transparent dark:border-white/20 dark:bg-[#101b16]' => ! $isSelected,
                                ])
                                aria-label="{{ $isSelected ? __('Désélectionner le message') : __('Sélectionner le message') }}">
                                <flux:icon.check class="size-4" aria-hidden="true" />
                            </button>
                        @endif
                        @unless ($isOwnMessage)
                            <x-user-avatar :user="$message->sender" size="size-7 sm:size-8" shape="rounded-full" :alt="$message->sender?->name ?? __('Membre')" />
                        @endunless

                        <div @class([
                            'flex min-w-0 max-w-[92%] flex-col sm:max-w-[76%] lg:max-w-[68%]',
                            'items-end' => $isOwnMessage,
                            'items-start' => ! $isOwnMessage,
                        ])>
                            <div @class([
                                'min-w-0 border px-3.5 py-2.5 shadow-[0_4px_16px_-12px_rgba(20,50,35,0.3)] sm:px-4 sm:py-3',
                                'w-full sm:w-[23rem]' => in_array($message->type, [\App\Models\CampusGroupMessage::TYPE_POLL, \App\Models\CampusGroupMessage::TYPE_EVENT], true),
                                'rounded-lg rounded-br-sm border-emerald-700 bg-emerald-700 text-white! dark:border-emerald-600 dark:bg-[#075e46]' => $isOwnMessage,
                                'rounded-lg rounded-bl-sm border-[#dce8e2] bg-[#fbfdfc] text-[#17261f] dark:border-white/[0.08] dark:bg-[#17221c] dark:text-[#e7efeb]' => ! $isOwnMessage,
                            ])>
                                @if ($message->replyTo)
                                    <div @class([
                                        'mb-2.5 border-l-[3px] px-2.5 py-1.5 text-xs',
                                        'rounded-r-lg border-white/80 bg-black/10 text-white/90' => $isOwnMessage,
                                        'rounded-r-lg border-emerald-600 bg-emerald-50/90 text-[#36574a] dark:border-emerald-300 dark:bg-black/15 dark:text-[#c1d3ca]' => ! $isOwnMessage,
                                    ])>
                                        <p @class([
                                            'font-semibold',
                                            'text-white!' => $isOwnMessage,
                                            'text-[#36574a] dark:text-[#c1d3ca]' => ! $isOwnMessage,
                                        ])>{{ $message->replyTo->sender?->name ?? __('Membre') }}</p>
                                        <p @class([
                                            'mt-0.5 line-clamp-2 break-words',
                                            'text-white/90!' => $isOwnMessage,
                                            'text-[#36574a] dark:text-[#c1d3ca]' => ! $isOwnMessage,
                                        ])>{{ $message->replyTo->deleted_for_everyone_at ? __('Message supprimé') : (filled($message->replyTo->body) ? \Illuminate\Support\Str::limit($message->replyTo->body, 120) : __('Image partagée')) }}</p>
                                    </div>
                                @endif

                                @if ($message->deleted_for_everyone_at)
                                    <p class="text-sm italic text-current/75">{{ __('Ce message a été supprimé pour tous.') }}</p>
                                @else
                                    @if ($message->is_view_once)
                                        @if ($message->viewed_at)
                                            <p class="inline-flex items-center gap-2 text-sm italic text-current/75"><flux:icon.eye class="size-4" />{{ __('Image à vue unique consultée') }}</p>
                                        @elseif ($isOwnMessage)
                                            <p class="inline-flex items-center gap-2 text-sm italic text-current/75"><flux:icon.eye class="size-4" />{{ __('Image envoyée en vue unique') }}</p>
                                        @else
                                            <button type="button" x-on:click="openViewOnce('{{ route('dashboard.community.groups.messages.view-once', ['message' => $message->getKey()]) }}')"
                                                class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-current/20 px-3 py-2 text-sm font-semibold transition hover:bg-black/5 dark:hover:bg-white/5">
                                                <flux:icon.eye class="size-4" aria-hidden="true" />
                                                {{ __('Ouvrir l’image une fois') }}
                                            </button>
                                        @endif
                                    @elseif ($message->media_path)
                                        @if ($message->media_kind === 'image' || ($message->media_kind === null && str_starts_with((string) $message->media_mime_type, 'image/')))
                                            <a href="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" target="_blank" rel="noopener"
                                                class="mb-2 block overflow-hidden rounded-xl border border-white/20">
                                                <img src="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" alt="{{ __('Image partagée par :name', ['name' => $message->sender?->name ?? __('Membre')]) }}" loading="lazy" class="max-h-80 w-full max-w-sm object-contain">
                                            </a>
                                        @elseif ($message->media_kind === 'video' || ($message->media_kind === null && str_starts_with((string) $message->media_mime_type, 'video/')))
                                            <video controls preload="metadata" class="mb-2 max-h-80 w-full max-w-sm rounded-xl border border-white/20 bg-black">
                                                <source src="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" type="{{ $message->media_mime_type }}">
                                            </video>
                                        @elseif ($message->media_kind === 'audio' || ($message->media_kind === null && str_starts_with((string) $message->media_mime_type, 'audio/')))
                                            <div class="mb-2 min-w-52">
                                                <audio controls preload="metadata" class="h-10 w-full min-w-52">
                                                    <source src="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" type="{{ $message->media_mime_type }}">
                                                </audio>
                                                @if (filled($message->media_transcript))
                                                    <p class="mt-1 text-xs opacity-75">{{ $message->media_transcript }}</p>
                                                @endif
                                            </div>
                                        @else
                                            <a href="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" target="_blank" rel="noopener"
                                                class="mb-2 flex min-h-12 items-center gap-3 rounded-xl border border-white/20 bg-black/[0.04] px-3 py-2 text-sm font-semibold dark:bg-white/[0.04]">
                                                <flux:icon.document class="size-5 shrink-0" aria-hidden="true" />
                                                <span class="min-w-0 flex-1 truncate">{{ __('Document partagé') }}</span>
                                                <span class="text-[10px] opacity-70">{{ number_format(($message->media_size ?? 0) / 1024, 0) }} Ko</span>
                                            </a>
                                        @endif
                                    @endif

                                    @if ($message->type === \App\Models\CampusGroupMessage::TYPE_TEXT && filled($message->body))
                                        <p @class([
                                            'whitespace-pre-line break-words text-[14px] leading-[1.55] sm:text-[15px]',
                                            'text-white!' => $isOwnMessage,
                                            'text-[#17261f] dark:text-[#e7efeb]' => ! $isOwnMessage,
                                        ])>{{ $message->body }}</p>
                                    @elseif ($message->type === \App\Models\CampusGroupMessage::TYPE_POLL)
                                        <section class="mt-1 w-full min-w-0 space-y-3" aria-label="{{ __('Sondage') }}">
                                            <div class="flex items-start gap-2.5">
                                                <span @class([
                                                    'grid size-9 shrink-0 place-items-center rounded-xl',
                                                    'bg-white/15 text-white' => $isOwnMessage,
                                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200' => ! $isOwnMessage,
                                                ])>
                                                    <flux:icon.chart-bar class="size-4" aria-hidden="true" />
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <p @class([
                                                        'text-[10px] font-bold uppercase tracking-[0.14em]',
                                                        'text-emerald-100' => $isOwnMessage,
                                                        'text-emerald-800 dark:text-emerald-300' => ! $isOwnMessage,
                                                    ])>{{ __('Sondage') }}</p>
                                                    <p @class([
                                                        'mt-1 break-words text-sm font-semibold leading-5',
                                                        'text-white!' => $isOwnMessage,
                                                        'text-[#17261f] dark:text-[#edf7f2]' => ! $isOwnMessage,
                                                    ])>{{ $message->body }}</p>
                                                    <p @class([
                                                        'mt-1 text-[11px]',
                                                        'text-white/80!' => $isOwnMessage,
                                                        'text-[#687d72] dark:text-[#a3b6ac]' => ! $isOwnMessage,
                                                    ])>
                                                        {{ __('Votes :count', ['count' => $pollSummary['total']]) }}
                                                        @if ($message->poll_allows_multiple)
                                                            · {{ __('Plusieurs choix possibles') }}
                                                        @endif
                                                        @if ($message->poll_anonymous)
                                                            · {{ __('Anonyme') }}
                                                        @endif
                                                        @if ($message->poll_quorum)
                                                            · {{ __('Quorum : :count', ['count' => $message->poll_quorum]) }}
                                                        @endif
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="space-y-2">
                                                @foreach ($message->poll_options ?? [] as $optionIndex => $optionLabel)
                                                    @php
                                                        $voteCount = $pollSummary['counts'][$optionIndex] ?? 0;
                                                        $votePercentage = $pollSummary['total'] > 0
                                                            ? (int) floor($voteCount * 100 / $pollSummary['total'])
                                                            : 0;
                                                        $hasVoted = in_array($optionIndex, $pollSummary['my_votes'], true);
                                                        $showPollResults = ! $message->poll_results_visible_after_close || $pollSummary['is_closed'];
                                                    @endphp
                                                    @if (! $pollSummary['is_closed'])
                                                        <button type="button"
                                                            wire:click="togglePollVote('{{ $message->getKey() }}', {{ $optionIndex }})"
                                                            aria-pressed="{{ $hasVoted ? 'true' : 'false' }}"
                                                            @class([
                                                                'relative block min-h-11 w-full overflow-hidden rounded-xl border px-3 py-2 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400',
                                                                'border-white/30 bg-white/10 text-white! hover:bg-white/15' => $isOwnMessage,
                                                                'border-[#d7e4dd] bg-[#f7faf8] text-[#17261f]! hover:border-emerald-600/50 dark:border-white/10 dark:bg-[#101b16] dark:text-[#e7efeb]!' => ! $isOwnMessage,
                                                                'ring-2 ring-emerald-300/70' => $hasVoted,
                                                            ])>
                                                            <span @class([
                                                                'pointer-events-none absolute inset-y-0 left-0 transition-[width]',
                                                                'bg-white/15' => $isOwnMessage,
                                                                'bg-emerald-500/10 dark:bg-emerald-400/10' => ! $isOwnMessage,
                                                            ]) style="width: {{ $votePercentage }}%"></span>
                                                            <span class="relative flex items-center justify-between gap-3">
                                                                <span class="flex min-w-0 items-center gap-2">
                                                                    @if ($hasVoted)
                                                                        <flux:icon.check @class([
                                                                            'size-3.5 shrink-0',
                                                                            'text-emerald-100' => $isOwnMessage,
                                                                            'text-emerald-700 dark:text-emerald-300' => ! $isOwnMessage,
                                                                        ]) aria-hidden="true" />
                                                                    @endif
                                                                    <span class="break-words text-sm font-medium">{{ $optionLabel }}</span>
                                                                </span>
                                                                <span @class([
                                                                    'shrink-0 text-xs tabular-nums',
                                                                    'text-white/75!' => $isOwnMessage,
                                                                    'text-[#60766b] dark:text-[#b2c2ba]' => ! $isOwnMessage,
                                                                ])>{{ $showPollResults ? $voteCount.' · '.$votePercentage.'%' : __('Masqué') }}</span>
                                                            </span>
                                                        </button>
                                                    @else
                                                        <div @class([
                                                            'relative block min-h-11 overflow-hidden rounded-xl border px-3 py-2',
                                                            'border-white/30 bg-white/10 text-white!' => $isOwnMessage,
                                                            'border-[#d7e4dd] bg-[#f7faf8] text-[#17261f]! dark:border-white/10 dark:bg-[#101b16] dark:text-[#e7efeb]!' => ! $isOwnMessage,
                                                        ])>
                                                            <span @class([
                                                                'pointer-events-none absolute inset-y-0 left-0',
                                                                'bg-white/15' => $isOwnMessage,
                                                                'bg-emerald-500/10 dark:bg-emerald-400/10' => ! $isOwnMessage,
                                                            ]) style="width: {{ $votePercentage }}%"></span>
                                                            <span class="relative flex items-center justify-between gap-3">
                                                                <span class="break-words text-sm font-medium">{{ $optionLabel }}</span>
                                                                <span @class([
                                                                    'shrink-0 text-xs tabular-nums',
                                                                    'text-white/75!' => $isOwnMessage,
                                                                    'text-[#60766b] dark:text-[#b2c2ba]' => ! $isOwnMessage,
                                                                ])>{{ $showPollResults ? $voteCount.' · '.$votePercentage.'%' : __('Masqué') }}</span>
                                                            </span>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>

                                            <div @class([
                                                'flex flex-wrap items-center justify-between gap-2 border-t pt-2.5 text-[11px]',
                                                'border-white/15 text-white/75!' => $isOwnMessage,
                                                'border-[#dfe8e3] text-[#687d72] dark:border-white/[0.07] dark:text-[#a3b6ac]' => ! $isOwnMessage,
                                            ])>
                                                <span>
                                                    @if ($pollSummary['is_closed'])
                                                        {{ __('Sondage clôturé') }}
                                                    @elseif ($message->poll_closes_at)
                                                        {{ __('Clôture le :date', ['date' => $message->poll_closes_at->translatedFormat('j M · H:i')]) }}
                                                    @else
                                                        {{ __('Vote modifiable tant que le sondage reste ouvert.') }}
                                                    @endif
                                                </span>
                                                @if ($isOwnMessage && ! $pollSummary['is_closed'])
                                                    <button type="button"
                                                        x-on:click="$dispatch('gaudev-confirm', {
                                                            componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                            method: 'closePoll',
                                                            params: ['{{ $message->getKey() }}'],
                                                            kicker: @js(__('Clôture du sondage')),
                                                            title: @js(__('Clôturer ce sondage ?')),
                                                            message: @js(__('Les participants ne pourront plus voter après la clôture.')),
                                                            confirmLabel: @js(__('Clôturer')),
                                                            cancelLabel: @js(__('Annuler')),
                                                            variant: 'danger',
                                                            icon: 'lock-closed',
                                                        })"
                                                        class="font-semibold underline decoration-current/40 underline-offset-2 hover:decoration-current">
                                                        {{ __('Clôturer') }}
                                                    </button>
                                                @endif
                                                <button type="button" wire:click="exportPollResults('{{ $message->getKey() }}')"
                                                    class="font-semibold underline decoration-current/40 underline-offset-2 hover:decoration-current">
                                                    {{ __('Exporter CSV') }}
                                                </button>
                                            </div>
                                        </section>
                                    @elseif ($message->type === \App\Models\CampusGroupMessage::TYPE_EVENT)
                                        <section class="mt-1 w-full min-w-0 space-y-3" aria-label="{{ __('Événement') }}">
                                            <div class="flex items-start gap-2.5">
                                                <span @class([
                                                    'grid size-9 shrink-0 place-items-center rounded-xl',
                                                    'bg-white/15 text-white' => $isOwnMessage,
                                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200' => ! $isOwnMessage,
                                                ])>
                                                    <flux:icon.calendar-days class="size-4" aria-hidden="true" />
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <p @class([
                                                        'text-[10px] font-bold uppercase tracking-[0.14em]',
                                                        'text-emerald-100' => $isOwnMessage,
                                                        'text-emerald-800 dark:text-emerald-300' => ! $isOwnMessage,
                                                    ])>{{ __('Événement') }}</p>
                                                    <h3 @class([
                                                        'mt-1 break-words text-sm font-semibold leading-5',
                                                        'text-white!' => $isOwnMessage,
                                                        'text-[#17261f] dark:text-[#edf7f2]' => ! $isOwnMessage,
                                                    ])>{{ $message->body }}</h3>
                                                    @if (filled($message->event_description))
                                                        <p @class([
                                                            'mt-1.5 whitespace-pre-line break-words text-sm leading-5',
                                                            'text-white/85!' => $isOwnMessage,
                                                            'text-[#52685d] dark:text-[#b8c8bf]' => ! $isOwnMessage,
                                                        ])>{{ $message->event_description }}</p>
                                                    @endif
                                                </div>
                                            </div>

                                            <div @class([
                                                'space-y-1.5 rounded-xl border px-3 py-2.5 text-xs',
                                                'border-white/20 bg-black/10 text-white/90!' => $isOwnMessage,
                                                'border-[#dfe8e3] bg-[#f7faf8] text-[#52685d] dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-[#b8c8bf]' => ! $isOwnMessage,
                                            ])>
                                                <p class="flex items-start gap-2">
                                                    <flux:icon.clock class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                                    <span>
                                                        {{ $message->event_starts_at?->translatedFormat('l j F Y · H:i') }}
                                                        @if ($message->event_ends_at)
                                                            <span class="opacity-70"> — {{ $message->event_ends_at->translatedFormat('H:i') }}</span>
                                                        @endif
                                                    </span>
                                                </p>
                                                <p class="flex items-start gap-2">
                                                    <flux:icon.signal class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                                    <span>{{ $eventFormats[$message->event_format] ?? __('Format à confirmer') }}</span>
                                                </p>
                                                @if (filled($message->event_location))
                                                    <p class="flex items-start gap-2 break-words">
                                                        <flux:icon.map-pin class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                                        @if (\Illuminate\Support\Str::startsWith($message->event_location, ['https://', 'http://']))
                                                            <a href="{{ $message->event_location }}" target="_blank" rel="noopener noreferrer"
                                                                class="break-all underline decoration-current/40 underline-offset-2 hover:decoration-current">{{ $message->event_location }}</a>
                                                        @else
                                                            <span>{{ $message->event_location }}</span>
                                                        @endif
                                                    </p>
                                                @endif
                                                @if (filled($message->event_meeting_url))
                                                    <p class="flex items-start gap-2 break-words">
                                                        <flux:icon.video-camera class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                                        <a href="{{ $message->event_meeting_url }}" target="_blank" rel="noopener noreferrer"
                                                            class="break-all underline decoration-current/40 underline-offset-2 hover:decoration-current">{{ __('Rejoindre la visioconférence') }}</a>
                                                    </p>
                                                @endif
                                                @if ($message->event_capacity !== null)
                                                    <p class="flex items-start gap-2">
                                                        <flux:icon.users class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                                        <span>{{ __(':accepted / :capacity participants', ['accepted' => $eventSummary['counts']['yes'], 'capacity' => $message->event_capacity]) }}
                                                            @if ($message->event_waitlist && $eventSummary['counts']['waitlist'] > 0)
                                                                · {{ __('Liste d’attente : :count', ['count' => $eventSummary['counts']['waitlist']]) }}
                                                            @endif
                                                        </span>
                                                    </p>
                                                @endif
                                            </div>

                                            <div class="space-y-2">
                                                <p @class([
                                                    'text-xs font-semibold',
                                                    'text-white!' => $isOwnMessage,
                                                    'text-[#294238] dark:text-[#d9e7df]' => ! $isOwnMessage,
                                                ])>{{ __('Qui participe ?') }}</p>
                                                <div class="grid grid-cols-3 gap-1.5">
                                                    @foreach (['yes' => __('Oui'), 'maybe' => __('Peut-être'), 'no' => __('Non')] as $response => $label)
                                                        <button type="button"
                                                            wire:click="respondToEvent('{{ $message->getKey() }}', '{{ $response }}')"
                                                            aria-pressed="{{ $eventSummary['my_response'] === $response ? 'true' : 'false' }}"
                                                            @class([
                                                                'flex min-h-10 min-w-0 flex-col items-center justify-center rounded-xl border px-1.5 py-1 text-center transition',
                                                                'border-emerald-300/70 bg-white/15 text-white ring-1 ring-emerald-200/50' => $isOwnMessage && $eventSummary['my_response'] === $response,
                                                                'border-white/25 bg-white/5 text-white/90 hover:bg-white/10' => $isOwnMessage && $eventSummary['my_response'] !== $response,
                                                                'border-emerald-600/50 bg-emerald-50 text-emerald-900 ring-1 ring-emerald-600/15 dark:border-emerald-300/40 dark:bg-emerald-400/10 dark:text-emerald-100' => ! $isOwnMessage && $eventSummary['my_response'] === $response,
                                                                'border-[#d7e4dd] bg-white/90 text-[#526c60] hover:border-emerald-600/40 dark:border-white/10 dark:bg-[#101b16] dark:text-[#b8cdc4]' => ! $isOwnMessage && $eventSummary['my_response'] !== $response,
                                                            ])>
                                                            <span class="truncate text-[11px] font-semibold">{{ $label }}</span>
                                                            <span class="text-[10px] tabular-nums opacity-75">{{ $eventSummary['counts'][$response] }}</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                                <flux:error name="eventResponse" />
                                                <p @class([
                                                    'text-[10px]',
                                                    'text-white/70!' => $isOwnMessage,
                                                    'text-[#687d72] dark:text-[#a3b6ac]' => ! $isOwnMessage,
                                                ])>{{ __('Votre réponse peut être modifiée à tout moment.') }}</p>
                                                <button type="button" wire:click="exportEventCalendar('{{ $message->getKey() }}')"
                                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-current/20 px-2.5 text-xs font-semibold transition hover:bg-black/[0.04] dark:hover:bg-white/[0.04]">
                                                    <flux:icon.calendar-days class="size-3.5" aria-hidden="true" />
                                                    {{ __('Ajouter au calendrier') }}
                                                </button>
                                            </div>
                                        </section>
                                    @endif
                                @endif

                                <div @class([
                                    'mt-1.5 flex flex-wrap items-center gap-1.5 text-[10px] sm:text-[11px]',
                                    'justify-end text-emerald-50/80' => $isOwnMessage,
                                    'text-[#708278] dark:text-[#9bada4]' => ! $isOwnMessage,
                                ])>
                                    @unless ($isOwnMessage)
                                    <span class="text-[#708278] dark:text-[#9bada4]">{{ $message->sender?->name }}</span>
                                    @endunless
                                    <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->translatedFormat('H:i') }}</time>
                                    @if ($message->edited_at)
                                        <span>{{ __('Modifié') }}</span>
                                    @endif
                                    @if ($isOwnMessage)
                                        <span aria-label="{{ $message->read_at ? __('Lu') : __('Envoyé') }}"
                                            title="{{ $message->read_at ? __('Lu') : __('Envoyé') }}"
                                            @class([
                                                'ml-0.5 font-bold tracking-[-0.18em] transition-colors duration-200',
                                                'text-sky-300' => $message->read_at,
                                                'text-emerald-100' => ! $message->read_at,
                                            ])>{{ $message->read_at ? '✓✓' : '✓' }}</span>
                                    @endif
                                </div>
                            </div>

                            @if (! $message->deleted_for_everyone_at && $messageReactions->isNotEmpty())
                                <div @class([
                                    'relative z-[1] -mt-2 flex max-w-full flex-wrap gap-1 px-2',
                                    'justify-end' => $isOwnMessage,
                                    'justify-start' => ! $isOwnMessage,
                                ])>
                                    @foreach ($messageReactions as $reaction)
                                        <button type="button" wire:click="toggleReaction('{{ $message->getKey() }}', '{{ $reaction['emoji'] }}')"
                                            aria-label="{{ __('Réagir avec :emoji, :count réactions', ['emoji' => $reaction['emoji'], 'count' => $reaction['count']]) }}"
                                            aria-pressed="{{ $reaction['selected'] ? 'true' : 'false' }}"
                                            @class([
                                                'inline-flex h-7 min-w-9 items-center justify-center gap-1 rounded-full border px-2 text-xs font-semibold shadow-sm backdrop-blur transition-colors',
                                                'border-emerald-600/45 bg-white text-emerald-800 ring-1 ring-emerald-600/10 dark:border-emerald-400/45 dark:bg-[#12251c] dark:text-emerald-200 dark:ring-emerald-400/10' => $reaction['selected'],
                                                'border-[#d7e4dd] bg-white/95 text-[#345448] hover:border-emerald-600/50 dark:border-white/10 dark:bg-[#0c1815]/95 dark:text-[#b8cdc4]' => ! $reaction['selected'],
                                            ])>
                                            <span>{{ $reaction['emoji'] }}</span><span>{{ $reaction['count'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            @unless ($message->deleted_for_everyone_at)
                                <div class="mt-1 flex max-w-full flex-wrap items-center gap-1 rounded-xl px-1 py-0.5 text-xs opacity-100 transition-opacity sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                                    <div class="flex items-center gap-0.5 rounded-full border border-[#d7e4dd] bg-white/85 p-0.5 dark:border-white/10 dark:bg-[#0c1815]/85">
                                        @foreach (['👍', '❤️', '😂', '🎉', '👀'] as $quickReaction)
                                            <button type="button" wire:click="toggleReaction('{{ $message->getKey() }}', '{{ $quickReaction }}')"
                                                aria-label="{{ __('Réagir avec :emoji', ['emoji' => $quickReaction]) }}"
                                                class="grid size-7 place-items-center rounded-full transition hover:bg-emerald-50 dark:hover:bg-white/10">{{ $quickReaction }}</button>
                                        @endforeach
                                    </div>

                                    <button type="button" wire:click="replyToMessage('{{ $message->getKey() }}')" aria-label="{{ __('Répondre') }}" title="{{ __('Répondre') }}"
                                        class="grid size-8 place-items-center rounded-full border border-[#d7e4dd] bg-white/90 text-[#526c60] transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/10 dark:bg-[#0c1815]/90 dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                                        <flux:icon.arrow-uturn-left class="size-3.5" aria-hidden="true" />
                                    </button>
                                    @if (filled($message->body))
                                        <button type="button" x-on:click="copyMessage(@js($message->body))"
                                            aria-label="{{ __('Copier') }}" title="{{ __('Copier') }}"
                                            class="grid size-8 place-items-center rounded-full border border-[#d7e4dd] bg-white/90 text-[#526c60] transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/10 dark:bg-[#0c1815]/90 dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                                            <flux:icon.clipboard class="size-3.5" aria-hidden="true" />
                                        </button>
                                        <button type="button" x-on:click="shareMessage(@js($message->body))"
                                            aria-label="{{ __('Partager') }}" title="{{ __('Partager') }}"
                                            class="grid size-8 place-items-center rounded-full border border-[#d7e4dd] bg-white/90 text-[#526c60] transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/10 dark:bg-[#0c1815]/90 dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                                            <flux:icon.arrow-up-tray class="size-3.5" aria-hidden="true" />
                                        </button>
                                    @endif
                                    @if ($isOwnMessage && $message->type === \App\Models\CampusGroupMessage::TYPE_TEXT && filled($message->body) && $message->created_at?->greaterThanOrEqualTo(now()->subMinutes(15)))
                                        <button type="button" wire:click="editMessage('{{ $message->getKey() }}')" aria-label="{{ __('Modifier') }}" title="{{ __('Modifier') }}"
                                            class="grid size-8 place-items-center rounded-full border border-[#d7e4dd] bg-white/90 text-[#526c60] transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/10 dark:bg-[#0c1815]/90 dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                                            <flux:icon.pencil class="size-3.5" aria-hidden="true" />
                                        </button>
                                    @endif
                                    @if ($isOwnMessage)
                                        <button type="button"
                                            x-on:click="$dispatch('gaudev-confirm', {
                                                componentId: $el.closest('[wire\\:id]')?.getAttribute('wire:id'),
                                                method: 'deleteMessageForEveryone',
                                                params: ['{{ $message->getKey() }}'],
                                                kicker: @js(__('Suppression du message')),
                                                title: @js(__('Supprimer ce message ?')),
                                                message: @js(__('Ce message sera supprimé pour tous les participants. Cette action est irréversible.')),
                                                confirmLabel: @js(__('Supprimer pour tous')),
                                                cancelLabel: @js(__('Annuler')),
                                                variant: 'danger',
                                                icon: 'trash',
                                            })"
                                            aria-label="{{ __('Supprimer pour tous') }}" title="{{ __('Supprimer pour tous') }}"
                                            class="grid size-8 place-items-center rounded-full border border-rose-200 bg-white/90 text-rose-700 transition hover:bg-rose-50 dark:border-rose-300/20 dark:bg-[#0c1815]/90 dark:text-rose-300 dark:hover:bg-rose-400/10">
                                            <flux:icon.trash class="size-3.5" aria-hidden="true" />
                                        </button>
                                    @endif
                                </div>
                            @endunless
                        </div>
                    </article>
                @empty
                    @if (filled(trim($messageSearch)))
                        <div class="m-auto max-w-sm px-5 py-10 text-center" role="status">
                            <span class="mx-auto grid size-14 place-items-center rounded-2xl border border-[#dce8e2] bg-white/90 text-[#71877c] shadow-sm dark:border-white/10 dark:bg-[#17221d] dark:text-[#a5b9af]">
                                <flux:icon.magnifying-glass class="size-6" aria-hidden="true" />
                            </span>
                            <h2 class="mt-4 text-base font-semibold tracking-tight">{{ __('Aucun message trouvé') }}</h2>
                            <p class="mt-1.5 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Essayez un autre mot-clé ou effacez votre recherche pour retrouver la conversation.') }}</p>
                            <button type="button" wire:click="$set('messageSearch', '')"
                                class="mt-4 inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 dark:bg-emerald-500 dark:text-[#062118] dark:hover:bg-emerald-400">
                                {{ __('Effacer la recherche') }}
                            </button>
                        </div>
                    @else
                        <div class="m-auto max-w-sm px-5 py-10 text-center">
                            <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-lg shadow-emerald-900/15 dark:shadow-emerald-950/40">
                                <flux:icon.chat-bubble-left-right class="size-7" aria-hidden="true" />
                            </span>
                            <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-300">{{ __('Échange privé') }}</p>
                            <h2 class="mt-2 text-lg font-semibold tracking-tight">{{ __('Commencez la conversation') }}</h2>
                            <p class="mt-2 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Envoyez un premier message à :name. Seuls les membres actifs de :group peuvent accéder à cet échange.', ['name' => $recipient->name, 'group' => $group->name]) }}</p>
                        </div>
                    @endif
                @endforelse
            </div>
        </div>

        <form wire:submit="sendMessage"
            x-on:submit="if (!online) { queueOfflineMessage($wire.messageBody); $wire.messageBody = ''; $event.preventDefault(); }"
            class="private-message-composer relative z-[2] shrink-0 border-t border-[#d7e4dd] bg-white/95 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur-xl dark:border-white/[0.08] dark:bg-[#0b1511]/95 sm:px-5 sm:pt-4">
            @if ($suggestedReplies !== [])
                <div class="mb-2 flex max-w-full gap-2 overflow-x-auto pb-1" aria-label="{{ __('Réponses suggérées') }}">
                    @foreach ($suggestedReplies as $suggestedReply)
                        <button type="button" wire:click="$set('messageBody', @js($suggestedReply))"
                            class="shrink-0 rounded-full border border-emerald-700/15 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:border-emerald-600/40 hover:bg-emerald-100 dark:border-emerald-300/15 dark:bg-emerald-400/[0.07] dark:text-emerald-200 dark:hover:bg-emerald-400/[0.12]">
                            {{ $suggestedReply }}
                        </button>
                    @endforeach
                </div>
            @endif
            @if ($editingMessageId !== null)
                <div class="mb-2.5 flex items-center justify-between gap-3 rounded-xl border border-amber-700/15 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-300/15 dark:bg-amber-400/[0.08] dark:text-amber-100 sm:text-sm">
                    <span class="inline-flex min-w-0 items-center gap-2"><flux:icon.pencil class="size-4 shrink-0" />{{ __('Vous modifiez votre message. Modifiable pendant 15 minutes après l’envoi.') }}</span>
                    <button type="button" wire:click="cancelEdit" class="grid size-8 shrink-0 place-items-center rounded-full hover:bg-amber-900/5 dark:hover:bg-white/5" aria-label="{{ __('Annuler la modification') }}"><flux:icon.x-mark class="size-4" /></button>
                </div>
            @elseif ($replyingToMessage)
                <div class="mb-2.5 flex items-start justify-between gap-3 rounded-xl border border-emerald-700/15 bg-emerald-50 px-3 py-2 text-xs text-[#345448] dark:border-emerald-300/15 dark:bg-emerald-400/[0.06] dark:text-[#b8cdc4] sm:text-sm">
                    <div class="min-w-0 border-l-2 border-emerald-600 pl-2.5 dark:border-emerald-300">
                        <p class="font-semibold">{{ __('Réponse à :name', ['name' => $replyingToMessage->sender?->name ?? __('Membre')]) }}</p>
                        <p class="mt-0.5 truncate text-xs">{{ $replyingToMessage->deleted_for_everyone_at ? __('Message supprimé') : (filled($replyingToMessage->body) ? \Illuminate\Support\Str::limit($replyingToMessage->body, 140) : __('Image partagée')) }}</p>
                    </div>
                    <button type="button" wire:click="cancelReply" class="grid size-8 shrink-0 place-items-center rounded-full hover:bg-emerald-900/5 dark:hover:bg-white/5" aria-label="{{ __('Annuler la réponse') }}"><flux:icon.x-mark class="size-4" /></button>
                </div>
            @endif

            @if ($attachment instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                <div class="mb-2.5 flex items-center gap-3 rounded-xl border border-emerald-700/15 bg-emerald-50/80 p-2 dark:border-emerald-300/15 dark:bg-emerald-400/[0.05]">
                    @if (str_starts_with((string) $attachment->getMimeType(), 'image/'))
                        <img src="{{ $attachment->temporaryUrl() }}" alt="{{ __('Aperçu de l’image à envoyer') }}" class="size-12 shrink-0 rounded-lg object-cover">
                    @else
                        <span class="grid size-12 shrink-0 place-items-center rounded-lg bg-white text-emerald-700 shadow-sm dark:bg-[#101b16] dark:text-emerald-300">
                            @if (str_starts_with((string) $attachment->getMimeType(), 'audio/'))
                                <flux:icon.microphone class="size-5" aria-hidden="true" />
                            @elseif (str_starts_with((string) $attachment->getMimeType(), 'video/'))
                                <flux:icon.video-camera class="size-5" aria-hidden="true" />
                            @else
                                <flux:icon.document class="size-5" aria-hidden="true" />
                            @endif
                        </span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ $attachment->getClientOriginalName() }}</p>
                        <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ number_format($attachment->getSize() / 1024, 0) }} Ko</p>
                    </div>
                    <label class="inline-flex items-center gap-1.5 text-xs text-[#456357] dark:text-[#b8cdc4]">
                        <input type="checkbox" wire:model="attachmentViewOnce" class="size-4 rounded border-emerald-950/20 text-emerald-700 focus:ring-emerald-600 dark:border-white/20 dark:bg-[#08120e]">
                        <span>{{ __('Vue unique') }}</span>
                    </label>
                    <button type="button" wire:click="removeAttachment" class="grid size-8 shrink-0 place-items-center rounded-full text-[#64776f] hover:bg-white dark:text-[#91a89f] dark:hover:bg-white/10" aria-label="{{ __('Retirer l’image jointe') }}"><flux:icon.x-mark class="size-4" /></button>
                </div>
            @endif

            <div class="flex items-end gap-2 rounded-lg border border-[#d7e4dd] bg-[#f8fbf9] p-1.5 transition focus-within:border-emerald-600/55 focus-within:ring-4 focus-within:ring-emerald-600/[0.08] dark:border-white/[0.1] dark:bg-[#101b16] dark:focus-within:border-emerald-400/45 dark:focus-within:ring-emerald-400/[0.08] sm:gap-2 sm:p-2">
                <div class="flex shrink-0 items-center gap-0.5 pb-0.5">
                    <x-community.emoji-picker />
                    @if ($editingMessageId === null)
                        <label for="campus-private-message-image" title="{{ __('Joindre une image') }}" aria-label="{{ __('Joindre une image') }}"
                            class="grid size-10 cursor-pointer place-items-center rounded-xl text-[#62786d] transition hover:bg-white hover:text-emerald-800 dark:text-[#a4b8ae] dark:hover:bg-white/[0.07] dark:hover:text-emerald-300">
                            <flux:icon.paper-clip class="size-5" aria-hidden="true" />
                        </label>
                        <input id="campus-private-message-image" type="file" wire:model="attachment" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,audio/mpeg,audio/wav,audio/mp4,audio/ogg,application/pdf,.doc,.docx,.txt" class="sr-only">
                        <input id="campus-private-message-voice" type="file" wire:model="attachment" accept="audio/webm,audio/mp4,audio/mpeg" class="sr-only">
                        <flux:dropdown align="start" class="sm:hidden">
                            <button type="button"
                                class="grid size-10 place-items-center rounded-xl text-[#62786d] transition hover:bg-white hover:text-emerald-800 dark:text-[#a4b8ae] dark:hover:bg-white/[0.07] dark:hover:text-emerald-300"
                                aria-label="{{ __('Plus d’actions') }}" title="{{ __('Plus d’actions') }}">
                                <flux:icon.plus class="size-5" aria-hidden="true" />
                            </button>
                            <flux:menu>
                                <flux:menu.item wire:click="openPollComposer" icon="chart-bar">{{ __('Créer un sondage') }}</flux:menu.item>
                                <flux:menu.item wire:click="openEventComposer" icon="calendar-days">{{ __('Créer un événement') }}</flux:menu.item>
                                <flux:menu.item x-on:click="toggleVoiceRecording()" icon="microphone">{{ __('Message vocal') }}</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                        <button type="button" x-on:click="toggleVoiceRecording()" x-on:contextmenu.prevent="toggleVoiceRecording()"
                            :aria-label="mediaRecorder?.state === 'recording' ? @js(__('Arrêter l’enregistrement vocal')) : @js(__('Enregistrer un message vocal'))"
                            :class="mediaRecorder?.state === 'recording' ? 'bg-rose-500 text-white animate-pulse' : ''"
                            class="hidden size-10 place-items-center rounded-xl text-[#62786d] transition hover:bg-white hover:text-emerald-800 dark:text-[#a4b8ae] dark:hover:bg-white/[0.07] dark:hover:text-emerald-300 sm:grid"
                            title="{{ __('Message vocal') }}">
                            <flux:icon.microphone class="size-5" aria-hidden="true" />
                        </button>
                        <button type="button" wire:click="openPollComposer" aria-label="{{ __('Créer un sondage') }}" title="{{ __('Créer un sondage') }}"
                            class="hidden size-10 place-items-center rounded-xl text-[#62786d] transition hover:bg-white hover:text-emerald-800 dark:text-[#a4b8ae] dark:hover:bg-white/[0.07] dark:hover:text-emerald-300 sm:grid">
                            <flux:icon.chart-bar class="size-5" aria-hidden="true" />
                        </button>
                        <button type="button" wire:click="openEventComposer" aria-label="{{ __('Créer un événement') }}" title="{{ __('Créer un événement') }}"
                            class="hidden size-10 place-items-center rounded-xl text-[#62786d] transition hover:bg-white hover:text-emerald-800 dark:text-[#a4b8ae] dark:hover:bg-white/[0.07] dark:hover:text-emerald-300 sm:grid">
                            <flux:icon.calendar-days class="size-5" aria-hidden="true" />
                        </button>
                    @endif
                </div>

                <flux:field class="min-w-0 flex-1">
                    <flux:label class="sr-only">{{ __('Votre message') }}</flux:label>
                    <textarea x-ref="messageInput" wire:model="messageBody" x-on:input="broadcastTyping()" rows="1" maxlength="5000"
                        placeholder="{{ __('Écrivez un message…') }}"
                        class="block max-h-36 min-h-10 w-full resize-y border-0 bg-transparent px-1.5 py-2 text-sm leading-6 text-[#17261f] placeholder-[#7d8e85] focus:outline-none focus:ring-0 dark:text-[#e8f2ef] dark:placeholder-[#91a89f] sm:px-2 sm:text-[15px]"></textarea>
                    <flux:error name="messageBody" />
                </flux:field>

                <span wire:loading wire:target="attachment" class="hidden shrink-0 self-center text-xs text-[#64776f] sm:inline dark:text-[#91a89f]">{{ __('Chargement…') }}</span>
                <button type="submit" wire:loading.attr="disabled" wire:target="sendMessage,attachment"
                    aria-label="{{ $editingMessageId !== null ? __('Enregistrer le message') : __('Envoyer le message') }}"
                    title="{{ $editingMessageId !== null ? __('Enregistrer') : __('Envoyer') }}"
                    class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-700 text-white shadow-sm shadow-emerald-950/15 transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:text-[#062118] dark:hover:bg-emerald-400 sm:size-11">
                    <span wire:loading.remove wire:target="sendMessage,attachment"><flux:icon.paper-airplane class="size-4" aria-hidden="true" /></span>
                    <span wire:loading wire:target="sendMessage,attachment"><flux:icon.arrow-path class="size-4 animate-spin" aria-hidden="true" /></span>
                </button>
            </div>

            <flux:error name="attachment" />
            <p x-cloak x-show="viewOnceError" x-text="viewOnceError" class="mt-2 text-xs text-rose-700 dark:text-rose-300" role="alert"></p>
            <div class="mt-1.5 flex items-center justify-between gap-3 px-1 text-[10px] text-[#829188] dark:text-[#82968c]">
                <span wire:loading wire:target="attachment" class="sm:hidden">{{ __('Chargement de l’image…') }}</span>
                <span class="ml-auto">{{ __('Messages privés · :count caractères max.', ['count' => 5000]) }}</span>
            </div>
        </form>

        <flux:modal wire:model="showPollComposer" class="w-full max-w-xl">
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Créer un sondage') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Posez une question et recueillez les votes des deux participants.') }}</flux:text>
                </div>

                <flux:field>
                    <flux:label>{{ __('Question') }}</flux:label>
                    <flux:input wire:model="pollQuestion" maxlength="180" :placeholder="__('Ex. Quel créneau vous convient ?')" />
                    <flux:error name="pollQuestion" />
                </flux:field>

                <div class="space-y-3">
                    <flux:label>{{ __('Options') }}</flux:label>
                    @foreach ($pollOptions as $index => $option)
                        <div wire:key="poll-option-{{ $index }}" class="flex items-start gap-2">
                            <flux:field class="min-w-0 flex-1">
                                <flux:label class="sr-only">{{ __('Option :number', ['number' => $index + 1]) }}</flux:label>
                                <flux:input wire:model="pollOptions.{{ $index }}" maxlength="80"
                                    :placeholder="__('Option :number', ['number' => $index + 1])" />
                                <flux:error name="pollOptions.{{ $index }}" />
                            </flux:field>
                            @if (count($pollOptions) > 2)
                                <button type="button" wire:click="removePollOption({{ $index }})"
                                    class="mt-1 grid size-9 shrink-0 place-items-center rounded-lg text-[#64776f] transition hover:bg-rose-50 hover:text-rose-700 dark:text-[#91a89f] dark:hover:bg-rose-400/10 dark:hover:text-rose-300"
                                    aria-label="{{ __('Supprimer l’option :number', ['number' => $index + 1]) }}">
                                    <flux:icon.x-mark class="size-4" aria-hidden="true" />
                                </button>
                            @endif
                        </div>
                    @endforeach
                    <flux:error name="pollOptions" />
                    @if (count($pollOptions) < 4)
                        <flux:button type="button" variant="ghost" icon="plus" wire:click="addPollOption">
                            {{ __('Ajouter une option') }}
                        </flux:button>
                    @endif
                </div>

                <flux:checkbox wire:model="pollAllowsMultiple" :label="__('Autoriser plusieurs réponses par participant')" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>{{ __('Mode de vote') }}</flux:label>
                        <flux:select wire:model.live="pollMode">
                            <flux:select.option value="single">{{ __('Choix unique') }}</flux:select.option>
                            <flux:select.option value="multiple">{{ __('Choix multiples') }}</flux:select.option>
                            <flux:select.option value="ranked">{{ __('Classement') }}</flux:select.option>
                        </flux:select>
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Quorum (facultatif)') }}</flux:label>
                        <flux:input wire:model="pollQuorum" type="number" min="1" max="1000" :placeholder="__('Nombre de votes')" />
                        <flux:error name="pollQuorum" />
                    </flux:field>
                </div>
                <div class="grid gap-2 sm:grid-cols-3">
                    <flux:checkbox wire:model="pollRequired" :label="__('Réponse obligatoire')" />
                    <flux:checkbox wire:model="pollAnonymous" :label="__('Votes anonymes')" />
                    <flux:checkbox wire:model="pollResultsVisibleAfterClose" :label="__('Résultats après clôture')" />
                </div>

                <flux:field>
                    <flux:label>{{ __('Date limite (facultative)') }}</flux:label>
                    <flux:input wire:model="pollClosesAt" type="datetime-local" />
                    <flux:error name="pollClosesAt" />
                </flux:field>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">{{ __('Annuler') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="button" variant="primary" wire:click="createPollMessage" wire:loading.attr="disabled" wire:target="createPollMessage">
                        {{ __('Publier le sondage') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>

        <flux:modal wire:model="showEventComposer" class="w-full max-w-xl">
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Créer un événement') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Partagez les informations pratiques et recueillez les réponses de présence.') }}</flux:text>
                </div>

                <flux:field>
                    <flux:label>{{ __('Titre') }}</flux:label>
                    <flux:input wire:model="eventTitle" maxlength="180" :placeholder="__('Ex. Révision du projet')" />
                    <flux:error name="eventTitle" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Description (facultative)') }}</flux:label>
                    <flux:textarea wire:model="eventDescription" rows="3" maxlength="5000" />
                    <flux:error name="eventDescription" />
                </flux:field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>{{ __('Début') }}</flux:label>
                        <flux:input wire:model="eventStartsAt" type="datetime-local" />
                        <flux:error name="eventStartsAt" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Fin (facultative)') }}</flux:label>
                        <flux:input wire:model="eventEndsAt" type="datetime-local" />
                        <flux:error name="eventEndsAt" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:label>{{ __('Format') }}</flux:label>
                    <flux:select wire:model="eventFormat">
                        <flux:select.option value="online">{{ __('En ligne') }}</flux:select.option>
                        <flux:select.option value="in_person">{{ __('En présentiel') }}</flux:select.option>
                        <flux:select.option value="hybrid">{{ __('Hybride') }}</flux:select.option>
                    </flux:select>
                    <flux:error name="eventFormat" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Lieu ou lien') }}</flux:label>
                    <flux:input wire:model="eventLocation" maxlength="255" :placeholder="__('Adresse, salle ou lien de réunion')" />
                    <flux:error name="eventLocation" />
                </flux:field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>{{ __('Visioconférence') }}</flux:label>
                        <flux:input wire:model="eventMeetingUrl" type="url" maxlength="255" :placeholder="__('https://meet.example.com/...')" />
                        <flux:error name="eventMeetingUrl" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Capacité') }}</flux:label>
                        <flux:input wire:model="eventCapacity" type="number" min="1" max="10000" :placeholder="__('Participants maximum')" />
                        <flux:error name="eventCapacity" />
                    </flux:field>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:checkbox wire:model="eventWaitlist" :label="__('Activer la liste d’attente')" />
                    <flux:field>
                        <flux:label>{{ __('Rappel') }}</flux:label>
                        <flux:input wire:model="eventReminderAt" type="datetime-local" />
                        <flux:error name="eventReminderAt" />
                    </flux:field>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">{{ __('Annuler') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="button" variant="primary" wire:click="createEventMessage" wire:loading.attr="disabled" wire:target="createEventMessage">
                        {{ __('Publier l’événement') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    </div>

    <div x-cloak x-show="viewOnceOpen" x-transition.opacity x-on:keydown.escape.window="closeViewOnce()" x-on:click.self="closeViewOnce()" class="fixed inset-0 z-[100] grid place-items-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="{{ __('Image à vue unique') }}">
        <button type="button" x-on:click="closeViewOnce()" class="absolute right-4 top-4 grid size-10 place-items-center rounded-full border border-white/30 bg-black/50 text-white" aria-label="{{ __('Fermer l’image') }}">
            <flux:icon.x-mark class="size-5" />
        </button>
        <img :src="viewOnceImageUrl" alt="{{ __('Image privée consultée une seule fois') }}" class="max-h-[85dvh] max-w-full rounded-xl object-contain">
    </div>
</flux:main>
