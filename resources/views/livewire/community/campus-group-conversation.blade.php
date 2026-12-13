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
    class="min-h-dvh min-w-0 bg-[#f4faf8] px-3 py-5 text-[#10231c] dark:bg-[#050d0b] dark:text-[#e8f2ef] sm:px-6 sm:py-7 lg:px-10">
    <div class="mx-auto flex min-h-[calc(100dvh-4rem)] w-full max-w-5xl flex-col gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3 border border-[#d7e4dd] bg-white p-4 dark:border-white/10 dark:bg-[#0c1815] sm:p-5">
            <div class="flex min-w-0 items-center gap-3">
                <x-user-avatar :user="$recipient" size="size-12" shape="rounded-full" :alt="$recipient->name" />
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold">{{ $recipient->name }}</p>
                    <p class="truncate text-sm text-[#64776f] dark:text-[#91a89f]">{{ $group->name }} · {{ __('Membre actif') }}</p>
                </div>
            </div>
            <flux:button :href="route('dashboard.community.groups.show', ['group' => $group->getKey(), 'onglet' => 'messages'])" wire:navigate variant="outline" icon="arrow-left">
                {{ __('Retour au groupe') }}
            </flux:button>
        </header>

        <flux:callout variant="secondary" icon="lock-closed" :heading="__('Conversation privée entre deux membres actifs')">
            <flux:callout.text>{{ __('Seuls vous deux pouvez ouvrir ce fil. L’accès est suspendu si l’un de vous quitte le groupe ou perd son adhésion active.') }}</flux:callout.text>
        </flux:callout>

        <section class="flex min-h-0 flex-1 flex-col border border-[#d7e4dd] bg-white dark:border-white/10 dark:bg-[#0c1815]" aria-label="{{ __('Conversation avec :name', ['name' => $recipient->name]) }}">
            <div class="flex items-center justify-between gap-3 border-b border-[#d7e4dd] px-4 py-3 dark:border-white/10 sm:px-6">
                <div>
                    <h1 class="font-semibold">{{ __('Messages privés') }}</h1>
                    <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Dans le groupe :group', ['group' => $group->name]) }}</p>
                </div>
                <div class="flex flex-wrap items-end justify-end gap-3">
                    <label class="grid gap-1 text-right">
                        <span class="text-[11px] font-medium text-[#64776f] dark:text-[#91a89f]">{{ __('Messages éphémères') }}</span>
                        <select wire:change="updateEphemeralDuration($event.target.value)" aria-label="{{ __('Durée des messages éphémères') }}" class="max-w-40 border border-[#d7e4dd] bg-white px-2 py-1.5 text-xs text-[#10231c] focus:border-emerald-600 focus:outline-none dark:border-white/10 dark:bg-[#08120e] dark:text-[#e8f2ef]">
                            <option value="off" @selected($selectedEphemeralDuration === 'off')>{{ __('Désactivés') }}</option>
                            <option value="1h" @selected($selectedEphemeralDuration === '1h')>{{ __('Après 1 heure') }}</option>
                            <option value="24h" @selected($selectedEphemeralDuration === '24h')>{{ __('Après 24 heures') }}</option>
                            <option value="7d" @selected($selectedEphemeralDuration === '7d')>{{ __('Après 7 jours') }}</option>
                            <option value="30d" @selected($selectedEphemeralDuration === '30d')>{{ __('Après 30 jours') }}</option>
                        </select>
                    </label>
                    <div class="flex flex-col items-end gap-1">
                    <flux:badge color="emerald" icon="bolt">{{ __('Synchronisé en direct') }}</flux:badge>
                    <p x-cloak x-show="typing" x-transition.opacity class="text-xs font-medium text-emerald-700 dark:text-emerald-300" role="status" aria-live="polite">
                        {{ __(':name écrit…', ['name' => $recipient->name]) }}
                    </p>
                    </div>
                </div>
            </div>

            <div x-ref="messageList" class="flex max-h-[65dvh] min-h-72 flex-1 flex-col gap-3 overflow-y-auto p-4 sm:p-6">
                @forelse ($messages as $message)
                    @php($isOwnMessage = (string) $message->sender_id === (string) $currentUser->getKey())
                    <article wire:key="campus-private-message-{{ $message->getKey() }}" @class([
                        'flex max-w-[88%] items-end gap-2 sm:max-w-[75%]',
                        'ml-auto flex-row-reverse' => $isOwnMessage,
                    ])>
                        @unless ($isOwnMessage)
                            <x-user-avatar :user="$message->sender" size="size-8" shape="rounded-full" :alt="$message->sender?->name ?? __('Membre')" />
                        @endunless
                        <div @class([
                            'min-w-0 border px-3.5 py-2.5 sm:px-4',
                            'border-emerald-700 bg-emerald-700 text-white dark:border-emerald-600 dark:bg-emerald-700' => $isOwnMessage,
                            'border-[#d7e4dd] bg-[#f4faf8] text-[#10231c] dark:border-white/10 dark:bg-[#111f1a] dark:text-[#e8f2ef]' => ! $isOwnMessage,
                        ])>
                            @if ($message->replyTo)
                                <div @class([
                                    'mb-2 border-l-2 px-2 py-1.5 text-xs',
                                    'border-white/60 bg-black/10 text-white/85' => $isOwnMessage,
                                    'border-emerald-700 bg-white/70 text-[#345448] dark:border-emerald-300 dark:bg-black/10 dark:text-[#b8cdc4]' => ! $isOwnMessage,
                                ])>
                                    <p class="font-semibold">{{ $message->replyTo->sender?->name ?? __('Membre') }}</p>
                                    <p class="mt-0.5 line-clamp-2 break-words">{{ $message->replyTo->deleted_for_everyone_at ? __('Message supprimé') : (filled($message->replyTo->body) ? \Illuminate\Support\Str::limit($message->replyTo->body, 120) : __('Image partagée')) }}</p>
                                </div>
                            @endif
                            @if ($message->deleted_for_everyone_at)
                                <p class="text-sm italic text-current/75">{{ __('Ce message a été supprimé pour tous.') }}</p>
                            @else
                            @if ($message->is_view_once)
                                @if ($message->viewed_at)
                                    <p class="text-sm italic text-current/75">{{ __('Image à vue unique consultée') }}</p>
                                @elseif ($isOwnMessage)
                                    <p class="text-sm italic text-current/75">{{ __('Image envoyée en vue unique') }}</p>
                                @else
                                    <button type="button" x-on:click="openViewOnce('{{ route('dashboard.community.groups.messages.view-once', ['message' => $message->getKey()]) }}')" class="inline-flex items-center gap-2 border border-current/20 px-3 py-2 text-sm font-medium hover:bg-black/5 dark:hover:bg-white/5">
                                        <flux:icon.eye class="size-4" aria-hidden="true" />
                                        {{ __('Ouvrir l’image une fois') }}
                                    </button>
                                @endif
                            @elseif ($message->media_path)
                                <a href="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" target="_blank" rel="noopener" class="mb-2 block overflow-hidden border border-white/15">
                                    <img src="{{ route('dashboard.community.groups.messages.media', ['message' => $message->getKey()]) }}" alt="{{ __('Image partagée par :name', ['name' => $message->sender?->name ?? __('Membre')]) }}" loading="lazy" class="max-h-80 w-full max-w-sm object-contain">
                                </a>
                            @endif
                            @if (filled($message->body))
                                <p class="whitespace-pre-line break-words text-sm leading-6">{{ $message->body }}</p>
                            @endif
                            @endif
                            <div @class([
                                'mt-1 flex flex-wrap items-center gap-2 text-[11px]',
                                'justify-end text-emerald-100' => $isOwnMessage,
                                'text-[#64776f] dark:text-[#91a89f]' => ! $isOwnMessage,
                            ])>
                                <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->translatedFormat('H:i') }}</time>
                                @if ($message->edited_at)
                                    <span>{{ __('Modifié') }}</span>
                                @endif
                                @if ($isOwnMessage)
                                    <span>{{ $message->read_at ? __('Lu') : __('Envoyé') }}</span>
                                @endif
                            </div>
                            @if ($isOwnMessage && ! $message->deleted_for_everyone_at)
                                <button type="button" wire:click="deleteMessageForEveryone('{{ $message->getKey() }}')" wire:confirm="{{ __('Supprimer ce message pour tous les participants ?') }}" class="mt-1 text-[11px] underline decoration-current/40 underline-offset-2 hover:no-underline">
                                    {{ __('Supprimer pour tous') }}
                                </button>
                            @endif
                        </div>
                        @unless ($message->deleted_for_everyone_at)
                            <div class="flex max-w-full flex-wrap items-center gap-1.5 text-xs">
                                @foreach ($reactionSummaries[(string) $message->getKey()] ?? [] as $reaction)
                                    <button type="button" wire:click="toggleReaction('{{ $message->getKey() }}', '{{ $reaction['emoji'] }}')" aria-label="{{ __('Réagir avec :emoji, :count réactions', ['emoji' => $reaction['emoji'], 'count' => $reaction['count']]) }}" aria-pressed="{{ $reaction['selected'] ? 'true' : 'false' }}" @class([
                                        'inline-flex h-7 items-center gap-1 border px-2 transition-colors',
                                        'border-emerald-600 bg-emerald-50 text-emerald-800 dark:border-emerald-400 dark:bg-emerald-400/10 dark:text-emerald-200' => $reaction['selected'],
                                        'border-[#d7e4dd] bg-white text-[#345448] hover:border-emerald-600/50 dark:border-white/10 dark:bg-[#0c1815] dark:text-[#b8cdc4]' => ! $reaction['selected'],
                                    ])>
                                        <span>{{ $reaction['emoji'] }}</span><span>{{ $reaction['count'] }}</span>
                                    </button>
                                @endforeach
                                <div class="flex items-center gap-0.5">
                                    @foreach (['👍', '❤️', '😂', '🎉', '👀'] as $quickReaction)
                                        <button type="button" wire:click="toggleReaction('{{ $message->getKey() }}', '{{ $quickReaction }}')" aria-label="{{ __('Réagir avec :emoji', ['emoji' => $quickReaction]) }}" class="grid size-7 place-items-center border border-transparent hover:border-[#d7e4dd] hover:bg-white dark:hover:border-white/10 dark:hover:bg-[#0c1815]">{{ $quickReaction }}</button>
                                    @endforeach
                                </div>
                                <button type="button" wire:click="replyToMessage('{{ $message->getKey() }}')" class="inline-flex h-7 items-center border border-transparent px-2 text-[#64776f] underline-offset-2 hover:border-[#d7e4dd] hover:bg-white hover:underline dark:text-[#91a89f] dark:hover:border-white/10 dark:hover:bg-[#0c1815]">
                                    {{ __('Répondre') }}
                                </button>
                                @if ($isOwnMessage && filled($message->body) && $message->created_at?->greaterThanOrEqualTo(now()->subMinutes(15)))
                                    <button type="button" wire:click="editMessage('{{ $message->getKey() }}')" class="inline-flex h-7 items-center border border-transparent px-2 text-[#64776f] underline-offset-2 hover:border-[#d7e4dd] hover:bg-white hover:underline dark:text-[#91a89f] dark:hover:border-white/10 dark:hover:bg-[#0c1815]">
                                        {{ __('Modifier') }}
                                    </button>
                                @endif
                            </div>
                        @endunless
                    </article>
                @empty
                    <div class="m-auto max-w-md py-8 text-center">
                        <span class="mx-auto grid size-12 place-items-center border border-emerald-700/20 bg-emerald-50 text-emerald-700 dark:border-emerald-300/20 dark:bg-emerald-400/10 dark:text-emerald-300">
                            <flux:icon.chat-bubble-left-right class="size-5" />
                        </span>
                        <h2 class="mt-3 font-semibold">{{ __('Commencez la conversation') }}</h2>
                        <p class="mt-1 text-sm leading-6 text-[#64776f] dark:text-[#91a89f]">{{ __('Échangez en privé avec :name, membre du groupe :group.', ['name' => $recipient->name, 'group' => $group->name]) }}</p>
                    </div>
                @endforelse
            </div>

            <form wire:submit="sendMessage" x-on:emoji-selected="insertEmoji($event.detail.emoji)" class="border-t border-[#d7e4dd] p-3 dark:border-white/10 sm:p-4">
                @if ($editingMessageId !== null)
                    <div class="mb-3 flex items-center justify-between gap-3 border border-amber-700/20 bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:border-amber-300/20 dark:bg-amber-400/10 dark:text-amber-100">
                        <span>{{ __('Vous modifiez votre message. La modification est disponible pendant 15 minutes après l’envoi.') }}</span>
                        <flux:button type="button" wire:click="cancelEdit" variant="ghost" icon="x-mark" aria-label="{{ __('Annuler la modification') }}" />
                    </div>
                @elseif ($replyingToMessage)
                    <div class="mb-3 flex items-start justify-between gap-3 border border-emerald-700/20 bg-emerald-50 px-3 py-2 text-sm text-[#345448] dark:border-emerald-300/20 dark:bg-emerald-400/5 dark:text-[#b8cdc4]">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ __('Réponse à :name', ['name' => $replyingToMessage->sender?->name ?? __('Membre')]) }}</p>
                            <p class="mt-0.5 truncate text-xs">{{ $replyingToMessage->deleted_for_everyone_at ? __('Message supprimé') : (filled($replyingToMessage->body) ? \Illuminate\Support\Str::limit($replyingToMessage->body, 140) : __('Image partagée')) }}</p>
                        </div>
                        <flux:button type="button" wire:click="cancelReply" variant="ghost" icon="x-mark" aria-label="{{ __('Annuler la réponse') }}" />
                    </div>
                @endif
                @if ($attachment instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && str_starts_with((string) $attachment->getMimeType(), 'image/'))
                    <div class="mb-3 flex items-center gap-3 border border-emerald-700/20 bg-emerald-50 p-2.5 dark:border-emerald-300/20 dark:bg-emerald-400/5">
                        <img src="{{ $attachment->temporaryUrl() }}" alt="{{ __('Aperçu de l’image à envoyer') }}" class="size-14 shrink-0 object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $attachment->getClientOriginalName() }}</p>
                            <p class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ number_format($attachment->getSize() / 1024, 0) }} Ko</p>
                        </div>
                        <flux:button type="button" wire:click="removeAttachment" variant="ghost" icon="x-mark" aria-label="{{ __('Retirer l’image jointe') }}" />
                    </div>
                    <label class="mb-3 flex items-center gap-2 text-sm text-[#345448] dark:text-[#b8cdc4]">
                        <input type="checkbox" wire:model="attachmentViewOnce" class="size-4 border-emerald-950/20 text-emerald-700 focus:ring-emerald-600 dark:border-white/20 dark:bg-[#08120e]">
                        <span>{{ __('Image à vue unique') }}</span>
                    </label>
                @endif
                <div class="border border-[#d7e4dd] bg-white focus-within:border-emerald-600/60 dark:border-white/10 dark:bg-[#08120e] dark:focus-within:border-emerald-400/50">
                    <flux:field>
                        <flux:label class="sr-only">{{ __('Votre message') }}</flux:label>
                        <textarea x-ref="messageInput" wire:model="messageBody" x-on:input="broadcastTyping()" rows="2" maxlength="5000" placeholder="{{ __('Écrivez un message privé…') }}" class="block w-full resize-y border-0 bg-transparent px-3.5 py-2.5 text-sm leading-relaxed text-[#10231c] placeholder-[#64776f] focus:outline-none focus:ring-0 dark:text-[#e8f2ef] dark:placeholder-[#91a89f]"></textarea>
                        <flux:error name="messageBody" />
                    </flux:field>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#d7e4dd]/70 bg-[#f8fbf9] px-2.5 py-1.5 dark:border-white/[0.06] dark:bg-[#0c1815]">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-community.emoji-picker />
                            @if ($editingMessageId === null)
                                <label for="campus-private-message-image" class="inline-flex h-7 cursor-pointer items-center gap-1.5 border border-emerald-950/[0.08] bg-white px-2 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                                    <flux:icon.paper-clip class="size-3.5" aria-hidden="true" />
                                    <span>{{ __('Joindre une image') }}</span>
                                </label>
                                <input id="campus-private-message-image" type="file" wire:model="attachment" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only">
                            @endif
                            <span wire:loading wire:target="attachment" class="text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Chargement de l’image…') }}</span>
                        </div>
                        <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="sendMessage,attachment">
                            {{ $editingMessageId !== null ? __('Enregistrer') : __('Envoyer') }}
                        </flux:button>
                    </div>
                </div>
                <flux:error name="attachment" />
                <p x-cloak x-show="viewOnceError" x-text="viewOnceError" class="mt-2 text-sm text-rose-700 dark:text-rose-300" role="alert"></p>
                <p class="mt-2 text-right text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Maximum :count caractères', ['count' => 5000]) }}</p>
            </form>
        </section>
    </div>
    <div x-cloak x-show="viewOnceOpen" x-transition.opacity x-on:keydown.escape.window="closeViewOnce()" x-on:click.self="closeViewOnce()" class="fixed inset-0 z-[100] grid place-items-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="{{ __('Image à vue unique') }}">
        <button type="button" x-on:click="closeViewOnce()" class="absolute right-4 top-4 grid size-10 place-items-center border border-white/30 bg-black/50 text-white" aria-label="{{ __('Fermer l’image') }}">
            <flux:icon.x-mark class="size-5" />
        </button>
        <img :src="viewOnceImageUrl" alt="{{ __('Image privée consultée une seule fois') }}" class="max-h-[85dvh] max-w-full object-contain">
    </div>
</flux:main>
