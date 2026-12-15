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
    data-private-messages-page
    class="private-messages-page relative isolate flex h-dvh min-h-0 min-w-0 flex-col overflow-hidden bg-[#edf5f1] !p-0 text-[#10231c] dark:bg-[#07100d] dark:text-[#e8f2ef]">
    <div class="relative mx-auto flex h-full min-h-0 w-full max-w-[110rem] flex-1 flex-col overflow-hidden bg-white shadow-[0_18px_70px_-44px_rgba(16,55,39,0.38)] dark:bg-[#09130f] sm:border-x sm:border-[#d7e4dd] dark:sm:border-white/[0.06] lg:my-3 lg:h-[calc(100dvh-1.5rem)] lg:rounded-2xl lg:border lg:shadow-[0_24px_90px_-48px_rgba(0,0,0,0.72)]">
        <header class="relative z-10 flex shrink-0 items-center gap-3 border-b border-[#d7e4dd] bg-white/95 px-3 py-3 backdrop-blur-xl dark:border-white/[0.08] dark:bg-[#0b1511]/95 sm:gap-4 sm:px-5 sm:py-3.5">
            <a href="{{ route('dashboard.community.groups.show', ['group' => $group->getKey(), 'onglet' => 'messages']) }}" wire:navigate
                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-[#d7e4dd] bg-white px-2.5 text-sm font-medium text-[#36574a] transition hover:border-emerald-600/40 hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-200 sm:px-3.5"
                aria-label="{{ __('Retour au groupe') }}" title="{{ __('Retour au groupe') }}">
                <flux:icon.arrow-left class="size-4" aria-hidden="true" />
                <span class="hidden sm:inline">{{ __('Groupe') }}</span>
            </a>

            <span class="relative shrink-0">
                <x-user-avatar :user="$recipient" size="size-11 sm:size-12" shape="rounded-full" :alt="$recipient->name" />
                <span class="absolute bottom-0 right-0 size-3 rounded-full border-2 border-white bg-emerald-500 dark:border-[#0b1511]" aria-hidden="true"></span>
            </span>

            <div class="min-w-0 flex-1">
                <h1 class="truncate text-[15px] font-semibold tracking-[-0.02em] sm:text-base">{{ $recipient->name }}</h1>
                <p x-cloak x-show="!typing" class="mt-0.5 truncate text-xs text-[#6d8178] dark:text-[#91a89f]">
                    {{ $group->name }} · {{ __('Membre actif') }}
                </p>
                <p x-cloak x-show="typing" x-transition.opacity class="mt-0.5 truncate text-xs font-medium text-emerald-700 dark:text-emerald-300" role="status" aria-live="polite">
                    {{ __(':name écrit…', ['name' => $recipient->name]) }}
                </p>
            </div>

            <button type="button" x-data aria-label="{{ __('Changer le thème') }}"
                x-bind:aria-label="$flux.dark ? '{{ __('Passer en mode clair') }}' : '{{ __('Passer en mode sombre') }}'"
                x-bind:aria-pressed="$flux.dark" x-on:click="$flux.dark = !$flux.dark"
                class="grid size-9 shrink-0 place-items-center rounded-xl border border-[#d7e4dd] bg-white text-[#526c60] transition hover:border-emerald-600/35 hover:bg-emerald-50 hover:text-emerald-800 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/[0.08] dark:hover:text-emerald-200 sm:size-10">
                <flux:icon.sun variant="mini" class="size-4 dark:hidden" aria-hidden="true" />
                <flux:icon.moon variant="mini" class="hidden size-4 dark:block" aria-hidden="true" />
            </button>

            <label class="flex shrink-0 items-center gap-2" title="{{ __('Durée de conservation des nouveaux messages') }}">
                <span class="hidden text-xs font-medium text-[#6d8178] dark:text-[#91a89f] xl:inline">{{ __('Expiration') }}</span>
                <span class="relative block w-[7.4rem] sm:w-44">
                    <flux:icon.clock class="pointer-events-none absolute left-2.5 top-1/2 z-[1] size-3.5 -translate-y-1/2 text-[#6d8178] dark:text-[#91a89f]" aria-hidden="true" />
                    <select wire:change="updateEphemeralDuration($event.target.value)" aria-label="{{ __('Durée des messages éphémères') }}"
                        class="h-10 w-full rounded-xl border border-[#d7e4dd] bg-[#f7faf8] py-1.5 pl-8 pr-7 text-[11px] font-medium text-[#36574a] outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/15 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#c1d3ca] dark:focus:border-emerald-400 dark:focus:ring-emerald-400/15 sm:text-xs">
                        <option value="off" @selected($selectedEphemeralDuration === 'off')>{{ __('Jamais') }}</option>
                        <option value="1h" @selected($selectedEphemeralDuration === '1h')>{{ __('1 heure') }}</option>
                        <option value="24h" @selected($selectedEphemeralDuration === '24h')>{{ __('24 heures') }}</option>
                        <option value="7d" @selected($selectedEphemeralDuration === '7d')>{{ __('7 jours') }}</option>
                        <option value="30d" @selected($selectedEphemeralDuration === '30d')>{{ __('30 jours') }}</option>
                    </select>
                </span>
            </label>
        </header>

        <div class="relative z-[1] flex shrink-0 items-center gap-2 border-b border-emerald-900/[0.06] bg-emerald-50/75 px-4 py-2 text-xs text-[#456357] dark:border-white/[0.05] dark:bg-emerald-400/[0.045] dark:text-[#a9c0b5] sm:px-6">
            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-emerald-700/10 text-emerald-800 dark:bg-emerald-300/10 dark:text-emerald-300">
                <flux:icon.lock-closed class="size-3.5" aria-hidden="true" />
            </span>
            <p class="min-w-0 flex-1 leading-5">{{ __('Fil privé réservé aux deux membres actifs de ce groupe.') }}</p>
            <span class="hidden items-center gap-1.5 whitespace-nowrap text-[11px] font-medium text-emerald-800 dark:text-emerald-300 sm:inline-flex">
                <flux:icon.bolt class="size-3.5" aria-hidden="true" />
                {{ __('Synchronisé en direct') }}
            </span>
        </div>

        <div class="relative flex min-h-0 flex-1 flex-col overflow-hidden bg-gradient-to-br from-[#f6faf8] via-[#eef6f2] to-[#e8f2ed] dark:from-[#0b1511] dark:via-[#09130f] dark:to-[#07100d]">
            <div class="pointer-events-none absolute inset-0 opacity-35 dark:opacity-[0.09]" style="background-image: radial-gradient(#719583 0.75px, transparent 0.75px); background-size: 24px 24px;"></div>

            <div x-ref="messageList" role="log" aria-label="{{ __('Historique des messages') }}" aria-live="polite"
                class="relative z-[1] flex min-h-0 flex-1 flex-col gap-3.5 overflow-y-auto overscroll-contain px-3 py-5 sm:gap-4 sm:px-6 sm:py-7 lg:px-10">
                @forelse ($messages as $message)
                    @php
                        $isOwnMessage = (string) $message->sender_id === (string) $currentUser->getKey();
                        $previousMessage = $loop->first ? null : $messages->get($loop->index - 1);
                        $showDateDivider = $previousMessage?->created_at?->toDateString() !== $message->created_at?->toDateString();
                    @endphp

                    @if ($showDateDivider)
                        <div class="flex justify-center py-1" aria-hidden="true">
                            <span class="rounded-full border border-white/80 bg-white/85 px-3 py-1 text-[10px] font-semibold tracking-wide text-[#63776d] shadow-sm backdrop-blur dark:border-white/[0.08] dark:bg-[#17221d]/90 dark:text-[#a5b9af]">
                                {{ $message->created_at?->isToday() ? __('Aujourd’hui') : ($message->created_at?->isYesterday() ? __('Hier') : $message->created_at?->translatedFormat('j F Y')) }}
                            </span>
                        </div>
                    @endif

                    <article wire:key="campus-private-message-{{ $message->getKey() }}" @class([
                        'group flex w-full items-end gap-2.5',
                        'justify-end' => $isOwnMessage,
                    ])>
                        @unless ($isOwnMessage)
                            <x-user-avatar :user="$message->sender" size="size-7 sm:size-8" shape="rounded-full" :alt="$message->sender?->name ?? __('Membre')" />
                        @endunless

                        <div @class([
                            'flex min-w-0 max-w-[88%] flex-col sm:max-w-[76%] lg:max-w-[68%]',
                            'items-end' => $isOwnMessage,
                            'items-start' => ! $isOwnMessage,
                        ])>
                            <div @class([
                                'min-w-0 border px-3.5 py-2.5 shadow-[0_4px_16px_-12px_rgba(20,50,35,0.45)] sm:px-4 sm:py-3',
                                'rounded-2xl rounded-br-md border-emerald-700 bg-emerald-700 text-white dark:border-emerald-600 dark:bg-[#075e46]' => $isOwnMessage,
                                'rounded-2xl rounded-bl-md border-[#dce8e2] bg-white/95 text-[#17261f] dark:border-white/[0.08] dark:bg-[#202b27] dark:text-[#e7efeb]' => ! $isOwnMessage,
                            ])>
                                @if ($message->replyTo)
                                    <div @class([
                                        'mb-2.5 border-l-[3px] px-2.5 py-1.5 text-xs',
                                        'rounded-r-lg border-white/80 bg-black/10 text-white/90' => $isOwnMessage,
                                        'rounded-r-lg border-emerald-600 bg-emerald-50/90 text-[#36574a] dark:border-emerald-300 dark:bg-black/15 dark:text-[#c1d3ca]' => ! $isOwnMessage,
                                    ])>
                                        <p class="font-semibold">{{ $message->replyTo->sender?->name ?? __('Membre') }}</p>
                                        <p class="mt-0.5 line-clamp-2 break-words opacity-80">{{ $message->replyTo->deleted_for_everyone_at ? __('Message supprimé') : (filled($message->replyTo->body) ? \Illuminate\Support\Str::limit($message->replyTo->body, 120) : __('Image partagée')) }}</p>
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
                                        <a href="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" target="_blank" rel="noopener"
                                            class="mb-2 block overflow-hidden rounded-xl border border-white/20">
                                            <img src="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" alt="{{ __('Image partagée par :name', ['name' => $message->sender?->name ?? __('Membre')]) }}" loading="lazy" class="max-h-80 w-full max-w-sm object-contain">
                                        </a>
                                    @endif

                                    @if (filled($message->body))
                                        <p class="whitespace-pre-line break-words text-[14px] leading-[1.55] sm:text-[15px]">{{ $message->body }}</p>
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
                                        <span aria-label="{{ $message->read_at ? __('Lu') : __('Envoyé') }}" title="{{ $message->read_at ? __('Lu') : __('Envoyé') }}" class="ml-0.5 font-bold tracking-[-0.18em] text-emerald-100">{{ $message->read_at ? '✓✓' : '✓' }}</span>
                                    @endif
                                </div>
                            </div>

                            @unless ($message->deleted_for_everyone_at)
                                <div class="mt-1 flex max-w-full flex-wrap items-center gap-1 rounded-xl px-1 py-0.5 text-xs opacity-100 transition-opacity sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                                    @foreach ($reactionSummaries[(string) $message->getKey()] ?? [] as $reaction)
                                        <button type="button" wire:click="toggleReaction('{{ $message->getKey() }}', '{{ $reaction['emoji'] }}')"
                                            aria-label="{{ __('Réagir avec :emoji, :count réactions', ['emoji' => $reaction['emoji'], 'count' => $reaction['count']]) }}"
                                            aria-pressed="{{ $reaction['selected'] ? 'true' : 'false' }}"
                                            @class([
                                                'inline-flex h-7 items-center gap-1 rounded-full border px-2 transition-colors',
                                                'border-emerald-600 bg-emerald-50 text-emerald-800 dark:border-emerald-400 dark:bg-emerald-400/10 dark:text-emerald-200' => $reaction['selected'],
                                                'border-[#d7e4dd] bg-white/90 text-[#345448] hover:border-emerald-600/50 dark:border-white/10 dark:bg-[#0c1815]/90 dark:text-[#b8cdc4]' => ! $reaction['selected'],
                                            ])>
                                            <span>{{ $reaction['emoji'] }}</span><span>{{ $reaction['count'] }}</span>
                                        </button>
                                    @endforeach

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
                                    @if ($isOwnMessage && filled($message->body) && $message->created_at?->greaterThanOrEqualTo(now()->subMinutes(15)))
                                        <button type="button" wire:click="editMessage('{{ $message->getKey() }}')" aria-label="{{ __('Modifier') }}" title="{{ __('Modifier') }}"
                                            class="grid size-8 place-items-center rounded-full border border-[#d7e4dd] bg-white/90 text-[#526c60] transition hover:border-emerald-600/40 hover:text-emerald-800 dark:border-white/10 dark:bg-[#0c1815]/90 dark:text-[#b8cdc4] dark:hover:text-emerald-300">
                                            <flux:icon.pencil class="size-3.5" aria-hidden="true" />
                                        </button>
                                    @endif
                                    @if ($isOwnMessage)
                                        <button type="button" wire:click="deleteMessageForEveryone('{{ $message->getKey() }}')" wire:confirm="{{ __('Supprimer ce message pour tous les participants ?') }}"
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
                    <div class="m-auto max-w-sm px-5 py-10 text-center">
                        <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white shadow-lg shadow-emerald-900/15 dark:shadow-emerald-950/40">
                            <flux:icon.chat-bubble-left-right class="size-7" aria-hidden="true" />
                        </span>
                        <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-300">{{ __('Échange privé') }}</p>
                        <h2 class="mt-2 text-lg font-semibold tracking-tight">{{ __('Commencez la conversation') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Envoyez un premier message à :name. Seuls les membres actifs de :group peuvent accéder à cet échange.', ['name' => $recipient->name, 'group' => $group->name]) }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        <form wire:submit="sendMessage" x-on:emoji-selected="insertEmoji($event.detail.emoji)" class="relative z-[2] shrink-0 border-t border-[#d7e4dd] bg-white/95 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur-xl dark:border-white/[0.08] dark:bg-[#0b1511]/95 sm:px-5 sm:pt-4">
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

            @if ($attachment instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && str_starts_with((string) $attachment->getMimeType(), 'image/'))
                <div class="mb-2.5 flex items-center gap-3 rounded-xl border border-emerald-700/15 bg-emerald-50/80 p-2 dark:border-emerald-300/15 dark:bg-emerald-400/[0.05]">
                    <img src="{{ $attachment->temporaryUrl() }}" alt="{{ __('Aperçu de l’image à envoyer') }}" class="size-12 shrink-0 rounded-lg object-cover">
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

            <div class="flex items-end gap-2 rounded-2xl border border-[#d7e4dd] bg-[#f8fbf9] p-1.5 shadow-[0_3px_14px_-10px_rgba(16,55,39,0.55)] transition focus-within:border-emerald-600/55 focus-within:ring-4 focus-within:ring-emerald-600/[0.08] dark:border-white/[0.1] dark:bg-[#101b16] dark:focus-within:border-emerald-400/45 dark:focus-within:ring-emerald-400/[0.08] sm:gap-2 sm:p-2">
                <div class="flex shrink-0 items-center gap-0.5 pb-0.5">
                    <x-community.emoji-picker />
                    @if ($editingMessageId === null)
                        <label for="campus-private-message-image" title="{{ __('Joindre une image') }}" aria-label="{{ __('Joindre une image') }}"
                            class="grid size-10 cursor-pointer place-items-center rounded-xl text-[#62786d] transition hover:bg-white hover:text-emerald-800 dark:text-[#a4b8ae] dark:hover:bg-white/[0.07] dark:hover:text-emerald-300">
                            <flux:icon.paper-clip class="size-5" aria-hidden="true" />
                        </label>
                        <input id="campus-private-message-image" type="file" wire:model="attachment" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only">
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
    </div>

    <div x-cloak x-show="viewOnceOpen" x-transition.opacity x-on:keydown.escape.window="closeViewOnce()" x-on:click.self="closeViewOnce()" class="fixed inset-0 z-[100] grid place-items-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="{{ __('Image à vue unique') }}">
        <button type="button" x-on:click="closeViewOnce()" class="absolute right-4 top-4 grid size-10 place-items-center rounded-full border border-white/30 bg-black/50 text-white" aria-label="{{ __('Fermer l’image') }}">
            <flux:icon.x-mark class="size-5" />
        </button>
        <img :src="viewOnceImageUrl" alt="{{ __('Image privée consultée une seule fois') }}" class="max-h-[85dvh] max-w-full rounded-xl object-contain">
    </div>
</flux:main>
