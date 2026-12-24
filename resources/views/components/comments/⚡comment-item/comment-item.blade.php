@php
    $itemRating = data_get($comment->metadata, 'rating');
    $numericRating = is_numeric($itemRating) ? max(1, min(5, (int) $itemRating)) : null;
@endphp

<article
    class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 text-sm dark:border-white/[0.08] dark:bg-[#0c1815] @if ($comment->parent_id) mt-3 ml-5 border-l-2 border-l-emerald-600/40 bg-[#f8fbf9] pl-4 lg:ml-10 dark:border-l-emerald-400/40 dark:bg-[#08120e] @endif">
    <footer class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-user-avatar :user="$comment->user" size="size-9" alt="{{ $comment->user?->name ?? 'Utilisateur anonyme' }}" />

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-[#0b1f1a] dark:text-white">
                        {{ $comment->user?->name ?? 'Anonyme' }}
                    </span>
                    @if ($isAuthor)
                        <span class="rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:text-emerald-300">
                            {{ __('Vous') }}
                        </span>
                    @endif
                </div>
                <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                    <flux:tooltip content="{{ $comment->created_at?->format('d M Y, H:i') }}">
                        <time pubdate datetime="{{ $comment->created_at?->toIso8601String() }}">
                            {{ $comment->time_ago }}
                        </time>
                    </flux:tooltip>
                </p>
            </div>
        </div>

        @if ($numericRating !== null && ! $comment->parent_id)
            <div class="inline-flex items-center gap-1 rounded-xs border border-amber-500/25 bg-amber-500/10 px-2 py-1">
                @for ($star = 1; $star <= 5; $star++)
                    <flux:icon.star variant="solid"
                        class="size-3.5 {{ $star <= $numericRating ? 'text-amber-500' : 'text-zinc-300 dark:text-zinc-600' }}" />
                @endfor
                <span class="ml-1 font-mono text-[11px] font-bold tabular-nums text-amber-800 dark:text-amber-300">{{ $numericRating }}/5</span>
            </div>
        @endif
    </footer>

    <div class="prose prose-sm prose-emerald mt-3.5 max-w-none leading-relaxed text-[#345448] dark:prose-invert dark:text-[#b8cdc4]">
        {!! str($comment->content_html)->sanitizeHtml() !!}
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-emerald-950/[0.06] pt-3 dark:border-white/[0.06]">
        <button type="button" wire:click="like" wire:loading.attr="disabled" wire:target="like"
            class="inline-flex h-7 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:text-emerald-300">
            <flux:icon.hand-thumb-up class="size-3.5 text-emerald-600 dark:text-emerald-400" />
            <span>{{ __('Utile') }}</span>
            @if ($comment->likes_count > 0)
                <span class="rounded-xs bg-emerald-600/15 px-1.5 py-0.5 font-mono text-[10px] font-bold tabular-nums text-emerald-800 dark:text-emerald-300">
                    {{ $comment->likes_count }}
                </span>
            @endif
        </button>

        <button type="button" @click="$wire.showReplyForm = !$wire.showReplyForm"
            class="inline-flex h-7 items-center gap-1.5 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] px-2.5 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-800 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4] dark:hover:text-emerald-300">
            <flux:icon.chat-bubble-left class="size-3.5 text-emerald-600 dark:text-emerald-400" />
            <span>{{ __('Répondre') }}</span>
        </button>
    </div>

    {{-- Formulaire de réponse --}}
    <div x-show="$wire.showReplyForm" x-cloak x-collapse class="mt-3.5">
        <div class="flex items-start gap-3 rounded-xs border border-emerald-950/[0.08] bg-[#f8fbf9] p-3.5 dark:border-white/[0.08] dark:bg-[#08120e]">
            <x-user-avatar :user="auth()->user()" size="size-8" />
            <div class="min-w-0 flex-1 space-y-2.5">
                <flux:textarea wire:model="replyContent" rows="2" placeholder="{{ __('Écrivez une réponse…') }}" />
                <flux:error name="replyContent" />
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$wire.showReplyForm = false"
                        class="h-8 rounded-xs border border-emerald-950/[0.1] px-3 text-xs font-semibold text-[#5c7d71] hover:text-[#0b1f1a] dark:border-white/[0.1] dark:text-[#8ea99e] dark:hover:text-white">
                        {{ __('Annuler') }}
                    </button>
                    <flux:button variant="primary" size="sm" type="button" wire:click="addReply"
                        wire:loading.attr="disabled" wire:target="addReply" class="rounded-xs">
                        {{ __('Publier') }}
                    </flux:button>
                </div>
            </div>
        </div>
    </div>

    {{-- Réponses --}}
    @if ($comment->approvedReplies->isNotEmpty())
        <div class="mt-3 space-y-2.5">
            @foreach ($comment->approvedReplies as $reply)
                <livewire:comments.comment-item :comment="$reply" :commentableType="$commentableType" :commentableId="$commentableId"
                    :key="'reply-' . $reply->id" />
            @endforeach
        </div>
    @endif
</article>
