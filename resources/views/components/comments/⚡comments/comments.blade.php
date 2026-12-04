<div class="space-y-6">
    <div class="flex flex-col gap-3 border-b border-zinc-200 pb-5 sm:flex-row sm:items-end sm:justify-between dark:border-zinc-800">
        <div>
            <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('Avis de la communauté') }}</p>
            <div class="mt-2 flex items-center gap-3">
                <span class="text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $averageRating ?: '—' }}</span>
                <div>
                    <div class="flex text-amber-500" aria-label="Note moyenne {{ $averageRating }} sur 5">
                        @for ($star = 1; $star <= 5; $star++)
                            <span aria-hidden="true" class="text-lg">{{ $star <= round($averageRating) ? '★' : '☆' }}</span>
                        @endfor
                    </div>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $ratedCommentsCount }} {{ $ratedCommentsCount === 1 ? 'avis noté' : 'avis notés' }}</p>
                </div>
            </div>
        </div>
        @guest
            <a href="{{ route('login') }}" wire:navigate class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 dark:text-emerald-300">{{ __('Connectez-vous pour laisser un avis') }}</a>
        @endguest
    </div>

    @auth
    <form wire:submit="addComment" class="rounded-2xl border border-zinc-200 bg-zinc-50/80 p-4 sm:p-5 dark:border-zinc-800 dark:bg-zinc-900/60">
        <label class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Votre note') }}</label>
        <div class="mt-2 flex items-center gap-1" role="radiogroup" aria-label="{{ __('Votre note sur cinq') }}">
            @for ($star = 1; $star <= 5; $star++)
                <button type="button" role="radio" aria-checked="{{ $rating === $star ? 'true' : 'false' }}" aria-label="{{ $star }} sur 5"
                    wire:click="$set('rating', {{ $star }})"
                    class="rounded-md px-1 text-2xl leading-none {{ $star <= $rating ? 'text-amber-500' : 'text-zinc-300 dark:text-zinc-600' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">★</button>
            @endfor
        </div>
        @error('rating') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        <label for="comment" class="sr-only">{{ __('Votre avis') }}</label>
        <flux:textarea id="comment" wire:model="newComment" rows="3" class="mt-3 w-full rounded-xl border-zinc-200 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="{{ __('Partagez votre expérience…') }}" />
        @error('newComment') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror
        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Les avis sont modérés avant leur publication.') }}</p>
            <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="addComment">{{ __('Publier mon avis') }}</flux:button>
        </div>
    </form>
    @else
        <p class="rounded-2xl border border-zinc-200 bg-zinc-50 p-4 text-sm text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900/60 dark:text-zinc-400">{{ __('Connectez-vous pour partager votre expérience et laisser un avis.') }}</p>
    @endauth

    @if ($comments->isEmpty())
        <p class="rounded-xl border border-dashed border-zinc-300 px-5 py-8 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">{{ __('Aucun avis publié pour le moment.') }}</p>
    @else
        @foreach ($comments as $comment)
            <livewire:comments.comment-item :comment="$comment" :commentableType="$commentableType" :commentableId="$commentableId" :key="$comment->id" />
        @endforeach
    @endif
</div>
