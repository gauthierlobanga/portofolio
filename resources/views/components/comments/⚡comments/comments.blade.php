<div class="space-y-6">
    {{-- Review Intelligence Summary --}}
    <div class="grid gap-5 rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:p-6 lg:grid-cols-[minmax(15rem,0.82fr)_minmax(0,1.4fr)] dark:border-white/[0.08] dark:bg-[#0c1815]">
        <div class="flex flex-col justify-between gap-4 border-b border-emerald-950/[0.08] pb-5 lg:border-b-0 lg:border-r lg:pb-0 lg:pr-6 dark:border-white/[0.08]">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-400">
                    {{ __('Avis vérifiés de la communauté') }}
                </p>
                <div class="mt-3 flex items-baseline gap-3">
                    <span class="text-4xl font-bold tracking-tight tabular-nums text-[#0b1f1a] dark:text-white">
                        {{ $averageRating ? number_format($averageRating, 1, ',', ' ') : '—' }}
                    </span>
                    <span class="text-xs font-medium text-[#5c7d71] dark:text-[#8ea99e]">/ 5</span>
                </div>
                <div class="mt-2 flex items-center gap-1" aria-label="Note moyenne {{ $averageRating }} sur 5">
                    @for ($star = 1; $star <= 5; $star++)
                        <flux:icon.star variant="solid"
                            class="size-4 {{ $star <= round($averageRating) ? 'text-amber-500' : 'text-zinc-200 dark:text-zinc-700' }}" />
                    @endfor
                </div>
                <p class="mt-2 text-xs text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ $ratedCommentsCount }} {{ $ratedCommentsCount === 1 ? __('avis noté') : __('avis notés') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($ratedCommentsCount > 0)
                    <span class="inline-flex items-center gap-1.5 rounded-xs border border-emerald-600/25 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                        <flux:icon.hand-thumb-up class="size-3.5" />
                        {{ $this->recommendationRate }} % {{ __('recommandent') }}
                    </span>
                @endif
                @guest
                    <a href="{{ route('login') }}" wire:navigate
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        {{ __('Connectez-vous pour laisser un avis') }}
                        <flux:icon.arrow-right class="size-3.5" />
                    </a>
                @endguest
            </div>
        </div>

        {{-- Interactive Star Distribution Bars --}}
        <div class="flex flex-col justify-center space-y-2">
            @foreach ($this->ratingBreakdown as $row)
                @php
                    $isSelected = $ratingFilter === (string) $row['star'];
                @endphp
                <button type="button" wire:click="setRatingFilter('{{ $row['star'] }}')"
                    wire:key="rating-bar-{{ $row['star'] }}"
                    class="group flex w-full items-center gap-3 rounded-xs px-2 py-1 text-left text-xs transition-colors {{ $isSelected ? 'bg-emerald-500/10 ring-1 ring-emerald-600/30' : 'hover:bg-[#f8fbf9] dark:hover:bg-[#08120e]' }}">
                    <span class="inline-flex w-11 shrink-0 items-center gap-1 font-semibold tabular-nums text-[#0b1f1a] dark:text-white">
                        {{ $row['star'] }}
                        <flux:icon.star variant="solid" class="size-3 text-amber-500" />
                    </span>
                    <span class="relative h-2 flex-1 overflow-hidden rounded-xs bg-emerald-950/[0.08] dark:bg-white/[0.08]">
                        <span class="block h-full rounded-xs transition-all duration-300 {{ $isSelected ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-amber-500/85' }}"
                            style="width: {{ $row['percentage'] }}%"></span>
                    </span>
                    <span class="w-16 shrink-0 text-right font-mono text-[11px] tabular-nums text-[#5c7d71] dark:text-[#8ea99e]">
                        {{ $row['percentage'] }} % ({{ $row['count'] }})
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Composer --}}
    @auth
        @php
            $ratingLabels = [
                1 => __('1 ★ — À améliorer'),
                2 => __('2 ★ — Moyen'),
                3 => __('3 ★ — Satisfaisant'),
                4 => __('4 ★ — Très bon'),
                5 => __('5 ★ — Excellent'),
            ];
        @endphp
        <form wire:submit="addComment"
            class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 sm:p-6 dark:border-white/[0.08] dark:bg-[#0c1815]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-[#0b1f1a] dark:text-white">{{ __('Partagez votre retour d’expérience') }}</h3>
                    <p class="mt-0.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">{{ __('Aidez les prochains apprenants avec un avis précis et constructif.') }}</p>
                </div>
                <span class="rounded-xs border border-amber-500/25 bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:text-amber-300">
                    {{ $ratingLabels[$rating] ?? '5 ★' }}
                </span>
            </div>

            <div class="mt-4 flex items-center gap-1.5" role="radiogroup" aria-label="{{ __('Votre note sur cinq') }}">
                @for ($star = 1; $star <= 5; $star++)
                    <button type="button" role="radio" aria-checked="{{ $rating === $star ? 'true' : 'false' }}"
                        aria-label="{{ $star }} sur 5" wire:click="$set('rating', {{ $star }})"
                        class="grid size-8 place-items-center rounded-xs border transition-colors {{ $star <= $rating ? 'border-amber-500/35 bg-amber-500/10 text-amber-500' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-zinc-300 hover:text-amber-400 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-zinc-600' }}">
                        <flux:icon.star variant="solid" class="size-4" />
                    </button>
                @endfor
            </div>
            <flux:error name="rating" />

            <div class="mt-4">
                <label for="comment" class="sr-only">{{ __('Votre avis') }}</label>
                <flux:textarea id="comment" wire:model="newComment" rows="3"
                    placeholder="{{ __('Ce que vous avez apprécié, les points forts du programme, votre progression…') }}" />
                <flux:error name="newComment" />
            </div>

            <div class="mt-3.5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="inline-flex items-center gap-1.5 text-xs text-[#5c7d71] dark:text-[#8ea99e]">
                    <flux:icon.shield-check class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                    {{ __('Les avis sont modérés avant leur publication.') }}
                </p>
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="addComment"
                    class="rounded-xs">
                    <span wire:loading.remove wire:target="addComment">{{ __('Publier mon avis') }}</span>
                    <span wire:loading wire:target="addComment">{{ __('Publication…') }}</span>
                </flux:button>
            </div>
        </form>
    @else
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-sm border border-emerald-950/[0.08] bg-white p-4 sm:p-5 dark:border-white/[0.08] dark:bg-[#0c1815]">
            <div class="flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
                    <flux:icon.chat-bubble-bottom-center-text class="size-4" />
                </span>
                <p class="text-sm text-[#4f6d63] dark:text-[#9cb2a9]">
                    {{ __('Connectez-vous pour partager votre expérience et laisser un avis.') }}
                </p>
            </div>
            <a href="{{ route('login') }}" wire:navigate
                class="inline-flex h-9 items-center gap-1.5 rounded-xs bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#05120d]">
                {{ __('Se connecter') }}
                <flux:icon.arrow-right class="size-3.5" />
            </a>
        </div>
    @endauth

    {{-- Filter & Sort Toolbar --}}
    @if ($comments->isNotEmpty())
        <div class="flex flex-col gap-3 rounded-sm border border-emerald-950/[0.08] bg-white p-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.08] dark:bg-[#0c1815]">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ([
                    ['key' => 'all', 'label' => __('Tous')],
                    ['key' => '5', 'label' => '5 ★'],
                    ['key' => '4', 'label' => '4 ★'],
                    ['key' => '3', 'label' => '3 ★'],
                    ['key' => 'low', 'label' => '≤ 2 ★'],
                ] as $pill)
                    <button type="button" wire:key="review-filter-{{ $pill['key'] }}"
                        wire:click="setRatingFilter('{{ $pill['key'] }}')"
                        class="inline-flex h-8 items-center rounded-xs border px-2.5 text-xs font-semibold transition-colors {{ $ratingFilter === $pill['key'] ? 'border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#05120d]' : 'border-emerald-950/[0.08] bg-[#f8fbf9] text-[#345448] hover:border-emerald-600/35 dark:border-white/[0.08] dark:bg-[#08120e] dark:text-[#b8cdc4]' }}">
                        {{ $pill['label'] }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2" role="search" aria-label="{{ __('Rechercher et trier les avis') }}">
                <div class="w-full sm:w-64">
                    <x-public-search-field id="reviews-search" :label="__('Rechercher un avis')"
                        :placeholder="__('Rechercher un avis…')" target="search,sortBy,ratingFilter,setRatingFilter" />
                </div>
                <div class="w-full sm:w-40">
                    <flux:select wire:model.live="sortBy" size="sm">
                        <flux:select.option value="recent">{{ __('Plus récents') }}</flux:select.option>
                        <flux:select.option value="helpful">{{ __('Plus utiles') }}</flux:select.option>
                        <flux:select.option value="highest">{{ __('Mieux notés') }}</flux:select.option>
                    </flux:select>
                </div>
            </div>
        </div>
    @endif

    {{-- Review List --}}
    @if ($comments->isEmpty())
        <div class="rounded-sm border border-dashed border-emerald-950/[0.15] bg-white px-5 py-10 text-center text-sm text-[#4f6d63] dark:border-white/[0.15] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
            <flux:icon.chat-bubble-left-ellipsis class="mx-auto mb-2 size-6 text-emerald-600/60 dark:text-emerald-400/60" />
            {{ __('Aucun avis publié pour le moment.') }}
        </div>
    @elseif ($this->filteredComments->isEmpty())
        <div class="rounded-sm border border-dashed border-emerald-950/[0.15] bg-white px-5 py-8 text-center text-sm text-[#4f6d63] dark:border-white/[0.15] dark:bg-[#0c1815] dark:text-[#9cb2a9]">
            <p>{{ __('Aucun avis ne correspond à vos filtres actuels.') }}</p>
            <button type="button" wire:click="resetFilters"
                class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                {{ __('Réinitialiser les filtres') }}
            </button>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->filteredComments as $comment)
                <livewire:comments.comment-item :comment="$comment" :commentableType="$commentableType"
                    :commentableId="$commentableId" :key="'review-' . $comment->id . '-' . $sortBy . '-' . $ratingFilter" />
            @endforeach
        </div>
    @endif
</div>
