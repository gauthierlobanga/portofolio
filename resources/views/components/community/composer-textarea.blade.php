@props([
    'label' => null,
    'rows' => 4,
    'placeholder' => '',
    'maxlength' => 5000,
    'errorName' => null,
    'required' => false,
    'hint' => null,
    'mentionGroupId' => null,
])

@php
    $wireModel = $attributes->wire('model');
    $resolvedErrorName = $errorName ?? $wireModel?->value();
    $searchUrl = route('community.mentions.search', array_filter(['group_id' => $mentionGroupId]));
@endphp

<div x-data="{
        suggestions: [],
        showMentions: false,
        mentionStart: -1,
        selectedIndex: 0,
        loading: false,
        debounceTimer: null,
        requestController: null,
        searchUrl: @js($searchUrl),
        checkMention() {
            const el = this.$refs.textarea;
            if (!el) {
                return;
            }
            const cursor = el.selectionStart ?? 0;
            const textBefore = el.value.slice(0, cursor);
            const match = textBefore.match(/(?:^|\s)@([^\s@\n]{0,30})$/);

            if (!match) {
                this.closeMentions();
                return;
            }

            const atPos = textBefore.lastIndexOf('@');
            this.mentionStart = atPos;
            const query = match[1] || '';

            clearTimeout(this.debounceTimer);
            this.requestController?.abort();
            this.requestController = null;
            this.loading = false;
            this.suggestions = [];
            this.showMentions = false;
            this.debounceTimer = setTimeout(() => this.fetchMembers(query), 120);
        },
        async fetchMembers(query) {
            this.requestController?.abort();
            const requestController = new AbortController();
            this.requestController = requestController;
            this.loading = true;
            try {
                const url = new URL(this.searchUrl, window.location.origin);
                url.searchParams.set('q', query);
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: requestController.signal,
                });
                if (!res.ok) {
                    this.closeMentions();
                    return;
                }
                const data = await res.json();
                const members = Array.isArray(data.members) ? data.members : [];
                const normalizedQuery = query.trim().toLocaleLowerCase();
                const includeAll = normalizedQuery === '' || 'all'.startsWith(normalizedQuery);
                const allMembersOption = {
                    id: 'all',
                    name: 'all',
                    title: @js($mentionGroupId ? __('Tous les membres du groupe') : __('Toute la communauté · notifier tous les membres')),
                    initials: 'ALL',
                    avatar: null,
                    type: 'all',
                    is_trainer: false,
                };
                this.suggestions = includeAll ? [allMembersOption, ...members] : members;
                this.selectedIndex = 0;
                this.showMentions = this.suggestions.length > 0;
            } catch (e) {
                if (e.name !== 'AbortError') {
                    this.closeMentions();
                }
            } finally {
                if (this.requestController === requestController) {
                    this.requestController = null;
                    this.loading = false;
                }
            }
        },
        selectMember(member) {
            const el = this.$refs.textarea;
            if (!el || this.mentionStart < 0) {
                return;
            }
            const cursor = el.selectionStart ?? el.value.length;
            const before = el.value.slice(0, this.mentionStart);
            const after = el.value.slice(cursor);
            const inserted = member.type === 'all' ? '@all ' : `@${member.name} `;

            el.value = before + inserted + after;
            const nextPos = before.length + inserted.length;
            el.setSelectionRange(nextPos, nextPos);
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.focus();

            this.$dispatch('member-mentioned', { member });
            this.closeMentions();
        },
        triggerAtButton() {
            const el = this.$refs.textarea;
            if (!el) {
                return;
            }
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? start;
            const needsSpace = start > 0 && !/\s/.test(el.value.slice(start - 1, start));
            const prefix = needsSpace ? ' @' : '@';

            el.value = el.value.slice(0, start) + prefix + el.value.slice(end);
            const nextPos = start + prefix.length;
            el.setSelectionRange(nextPos, nextPos);
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.focus();
            this.checkMention();
        },
        insertEmoji(emoji) {
            const el = this.$refs.textarea;
            if (!el) {
                return;
            }
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? start;
            el.value = el.value.slice(0, start) + emoji + el.value.slice(end);
            const nextPos = start + emoji.length;
            el.setSelectionRange(nextPos, nextPos);
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.focus();
        },
        handleKeydown(event) {
            if (!this.showMentions || this.suggestions.length === 0) {
                return;
            }
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.selectedIndex = (this.selectedIndex + 1) % this.suggestions.length;
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.selectedIndex = (this.selectedIndex - 1 + this.suggestions.length) % this.suggestions.length;
            } else if (event.key === 'Enter' || event.key === 'Tab') {
                event.preventDefault();
                this.selectMember(this.suggestions[this.selectedIndex]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                this.closeMentions();
            }
        },
        closeMentions() {
            clearTimeout(this.debounceTimer);
            this.requestController?.abort();
            this.requestController = null;
            this.loading = false;
            this.showMentions = false;
            this.suggestions = [];
            this.mentionStart = -1;
            this.selectedIndex = 0;
        }
    }"
    @emoji-selected="insertEmoji($event.detail.emoji)"
    @click.outside="closeMentions()"
    class="relative min-w-0 space-y-1.5">
    @if ($label)
        <label class="block text-xs font-semibold text-[#173d31] dark:text-[#d5e7df]">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-sm border border-emerald-950/[0.12] bg-white transition-colors focus-within:border-emerald-600/60 dark:border-white/[0.12] dark:bg-[#08120e] dark:focus-within:border-emerald-400/50">
        <textarea
            x-ref="textarea"
            rows="{{ $rows }}"
            maxlength="{{ $maxlength }}"
            placeholder="{{ $placeholder }}"
            @if ($required) required @endif
            @input="checkMention()"
            @click="checkMention()"
            @keydown="handleKeydown($event)"
            {{ $attributes->merge([
                'class' => 'block w-full resize-y border-0 bg-transparent px-3.5 py-2.5 text-sm leading-relaxed text-[#0b1f1a] placeholder-[#6b8b7f] focus:outline-none focus:ring-0 dark:text-[#eaf5f1] dark:placeholder-[#7d998e]',
            ]) }}></textarea>

        {{-- Live @mention autocomplete dropdown --}}
        <div x-show="showMentions" x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="absolute bottom-full left-0 z-50 mb-1.5 w-full max-w-sm overflow-hidden rounded-sm border border-emerald-600/25 bg-white dark:border-emerald-400/25 dark:bg-[#0c1815]">
            <div class="flex items-center justify-between border-b border-emerald-950/[0.08] bg-[#f8fbf9] px-3 py-1.5 dark:border-white/[0.08] dark:bg-[#08120e]">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                    {{ __('Mentionner un membre') }}
                </span>
                <span class="text-[10px] text-[#5c7d71] dark:text-[#8ea99e]">↑↓ · ↵</span>
            </div>

            <ul class="max-h-56 divide-y divide-emerald-950/[0.05] overflow-y-auto dark:divide-white/[0.05]" role="listbox">
                <template x-for="(member, index) in suggestions" :key="member.id">
                    <li>
                        <button type="button"
                            @click="selectMember(member)"
                            @mouseenter="selectedIndex = index"
                            :class="selectedIndex === index ? 'bg-emerald-500/[0.1] dark:bg-emerald-400/[0.12]' : 'hover:bg-[#f8fbf9] dark:hover:bg-[#08120e]'"
                            class="flex w-full items-center gap-2.5 px-3 py-2 text-left transition-colors">
                            <template x-if="member.type === 'all'">
                                <span class="grid size-7 shrink-0 place-items-center rounded-xs bg-sky-500/12 text-sky-800 dark:bg-sky-400/15 dark:text-sky-300">
                                    <flux:icon.users class="size-4" />
                                </span>
                            </template>
                            <template x-if="member.type !== 'all' && member.avatar">
                                <img :src="member.avatar" :alt="member.name" class="size-7 shrink-0 rounded-xs object-cover" />
                            </template>
                            <template x-if="member.type !== 'all' && !member.avatar">
                                <span class="grid size-7 shrink-0 place-items-center rounded-xs bg-emerald-600/15 text-[11px] font-bold text-emerald-800 dark:bg-emerald-400/20 dark:text-emerald-300"
                                    x-text="member.initials"></span>
                            </template>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="truncate text-xs font-semibold text-[#0b1f1a] dark:text-white" x-text="member.name"></span>
                                    <template x-if="member.type === 'all'">
                                        <span class="rounded-xs bg-sky-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-sky-800 dark:text-sky-300">{{ __('Tous') }}</span>
                                    </template>
                                    <template x-if="member.is_trainer">
                                        <span class="rounded-xs border border-emerald-600/20 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:border-emerald-400/20 dark:text-emerald-300">
                                            {{ __('Formateur') }}
                                        </span>
                                    </template>
                                </div>
                                <p class="truncate text-[11px] text-[#5c7d71] dark:text-[#8ea99e]" x-text="member.title"></p>
                            </div>
                        </button>
                    </li>
                </template>
            </ul>
        </div>

        {{-- Built-in composer toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-emerald-950/[0.06] bg-[#f8fbf9] px-2.5 py-1.5 dark:border-white/[0.06] dark:bg-[#0c1815]">
            <div class="flex flex-wrap items-center gap-1.5">
                <x-community.emoji-picker />

                <button type="button"
                    @click="triggerAtButton()"
                    title="{{ __('Mentionner un membre avec @') }}"
                    class="inline-flex h-7 items-center gap-1 rounded-xs border border-emerald-950/[0.08] bg-white px-2 text-xs font-medium text-[#345448] transition-colors hover:border-emerald-600/35 hover:text-emerald-700 dark:border-white/[0.08] dark:bg-[#0c1815] dark:text-[#b8cdc4] dark:hover:border-emerald-400/35 dark:hover:text-emerald-300">
                    <span class="font-mono text-xs font-bold text-emerald-600 dark:text-emerald-400">@</span>
                    <span>{{ __('Taguer un membre') }}</span>
                </button>
            </div>

            @if ($hint)
                <span class="text-[11px] text-[#5c7d71] dark:text-[#8ea99e]">{{ $hint }}</span>
            @endif
        </div>
    </div>

    @if ($resolvedErrorName)
        @error($resolvedErrorName)
            <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror
    @endif
</div>
