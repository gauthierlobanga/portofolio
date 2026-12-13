<flux:main
    wire:poll.visible.10s="refreshMessages"
    x-data
    x-init="$nextTick(() => { $refs.messageList.scrollTop = $refs.messageList.scrollHeight })"
    x-on:campus-private-message-sent.window="$nextTick(() => { $refs.messageList.scrollTop = $refs.messageList.scrollHeight })"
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
                <flux:badge color="emerald" icon="bolt">{{ __('Synchronisé en direct') }}</flux:badge>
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
                            <p class="whitespace-pre-line break-words text-sm leading-6">{{ $message->body }}</p>
                            <div @class([
                                'mt-1 flex flex-wrap items-center gap-2 text-[11px]',
                                'justify-end text-emerald-100' => $isOwnMessage,
                                'text-[#64776f] dark:text-[#91a89f]' => ! $isOwnMessage,
                            ])>
                                <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->translatedFormat('H:i') }}</time>
                                @if ($isOwnMessage)
                                    <span>{{ $message->read_at ? __('Lu') : __('Envoyé') }}</span>
                                @endif
                            </div>
                        </div>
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

            <form wire:submit="sendMessage" class="border-t border-[#d7e4dd] p-3 dark:border-white/10 sm:p-4">
                <div class="flex items-end gap-2">
                    <flux:field class="min-w-0 flex-1">
                        <flux:label class="sr-only">{{ __('Votre message') }}</flux:label>
                        <flux:textarea wire:model="messageBody" rows="2" maxlength="5000" :placeholder="__('Écrivez un message privé…')" />
                        <flux:error name="messageBody" />
                    </flux:field>
                    <flux:button type="submit" variant="primary" icon="paper-airplane" aria-label="{{ __('Envoyer le message') }}" wire:loading.attr="disabled" wire:target="sendMessage" />
                </div>
                <p class="mt-2 text-right text-xs text-[#64776f] dark:text-[#91a89f]">{{ __('Maximum :count caractères', ['count' => 5000]) }}</p>
            </form>
        </section>
    </div>
</flux:main>
