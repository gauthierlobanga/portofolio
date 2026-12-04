@props([
    'id',
    'options' => [],
    'value' => '',
    'placeholder' => 'Sélectionner une option',
    'label' => null,
    'model' => null,
    'live' => true,
    'action' => null,
    'arguments' => [],
    'searchable' => false,
])

@php
    $normalizedOptions = [];

    foreach ($options as $optionValue => $optionLabel) {
        $normalizedOptions[] = [
            'value' => (string) $optionValue,
            'label' => (string) $optionLabel,
        ];
    }

    $selectedValue = (string) ($value ?? '');
    $labelId = $id.'-label';
    $listboxId = $id.'-listbox';
    $ariaLabel = $attributes->get('aria-label');
@endphp

<div
    x-data="{
        open: false,
        openAbove: false,
        closeAfterMorph: false,
        selectedValue: @js($selectedValue),
        activeIndex: 0,
        search: '',
        menuMaxHeight: '320px',
        positionStyle: '',
        options: @js($normalizedOptions),
        searchable: @js((bool) $searchable),
        model: @js($model),
        action: @js($action),
        arguments: @js(array_values($arguments)),
        live: @js((bool) $live),
        wire: $wire,
        get filteredOptions() {
            const query = this.search.trim().toLocaleLowerCase();

            return this.options.filter((option) => option.label.toLocaleLowerCase().includes(query));
        },
        get selectedOption() {
            return this.options.find((option) => option.value === this.selectedValue) ?? null;
        },
        init() {
            if (this.model) {
                this.wire.$watch(this.model, (value) => {
                    this.selectedValue = String(value ?? '');
                });
            }

            this.boundReposition = () => {
                if (this.open) {
                    this.positionMenu();
                }
            };

            window.addEventListener('resize', this.boundReposition);
            window.addEventListener('scroll', this.boundReposition, true);

            this.removeMorphedHook = window.Livewire?.hook('morphed', ({ el }) => {
                if (! this.closeAfterMorph || ! this.$el.isConnected || (el !== this.$el && ! el.contains(this.$el))) {
                    return;
                }

                this.closeAfterMorph = false;
                this.closeMenu();

                this.$nextTick(() => {
                    if (! this.open && this.$refs.menu) {
                        this.$refs.menu.style.display = 'none';
                    }
                });
            });
        },
        destroy() {
            window.removeEventListener('resize', this.boundReposition);
            window.removeEventListener('scroll', this.boundReposition, true);
            this.removeMorphedHook?.();
        },
        toggle() {
            this.open ? this.closeMenu() : this.openMenu();
        },
        openMenu() {
            this.search = '';

            const selectedIndex = this.filteredOptions.findIndex((option) => option.value === this.selectedValue);

            this.activeIndex = selectedIndex >= 0 ? selectedIndex : 0;
            this.positionMenu();
            this.open = true;
            this.$nextTick(() => {
                if (this.searchable) {
                    this.$refs.search?.focus();
                }

                this.positionMenu();
                this.scrollActiveOptionIntoView();
            });
        },
        positionMenu() {
            const trigger = this.$refs.trigger;

            if (! trigger) {
                return;
            }

            const triggerRect = trigger.getBoundingClientRect();
            const viewportMargin = 12;
            const viewportWidth = Math.max(0, window.innerWidth - (viewportMargin * 2));
            const desiredHeight = Math.min(320, Math.max(72, (this.filteredOptions.length * 44) + (this.searchable ? 68 : 16)));
            const availableBelow = Math.max(0, window.innerHeight - triggerRect.bottom - 8 - viewportMargin);
            const availableAbove = Math.max(0, triggerRect.top - 8 - viewportMargin);
            const minimumUsefulHeight = Math.min(desiredHeight, 160);

            this.openAbove = availableBelow < minimumUsefulHeight && availableAbove > availableBelow;

            const availableHeight = this.openAbove ? availableAbove : availableBelow;
            const maxHeight = Math.max(48, Math.min(320, availableHeight, Math.max(48, window.innerHeight - (viewportMargin * 2))));
            const panelHeight = Math.min(desiredHeight, maxHeight);
            const width = Math.min(triggerRect.width, viewportWidth);
            const left = Math.max(viewportMargin, Math.min(triggerRect.left, window.innerWidth - width - viewportMargin));
            const preferredTop = this.openAbove ? triggerRect.top - panelHeight - 8 : triggerRect.bottom + 8;
            const top = Math.max(viewportMargin, Math.min(preferredTop, window.innerHeight - panelHeight - viewportMargin));

            this.menuMaxHeight = `${maxHeight}px`;
            this.positionStyle = `left: ${left}px; top: ${top}px; width: ${width}px; max-height: ${maxHeight}px;`;
        },
        closeMenu(restoreFocus = false) {
            this.open = false;
            this.search = '';

            if (restoreFocus) {
                this.$nextTick(() => this.$refs.trigger.focus());
            }
        },
        moveActive(direction) {
            const options = this.filteredOptions;

            if (options.length === 0) {
                return;
            }

            this.activeIndex = (this.activeIndex + direction + options.length) % options.length;
            this.scrollActiveOptionIntoView();
        },
        setActive(index) {
            if (index < 0 || index >= this.filteredOptions.length) {
                return;
            }

            this.activeIndex = index;
            this.scrollActiveOptionIntoView();
        },
        chooseActive() {
            const option = this.filteredOptions[this.activeIndex];

            if (option) {
                this.choose(option, true);
            }
        },
        choose(option, restoreFocus = false) {
            this.selectedValue = option.value;
            this.closeMenu(restoreFocus);

            if (this.model) {
                const update = this.wire.$set(this.model, option.value, this.live);

                if (this.live) {
                    this.closeAfterUpdate(update);
                }
            }

            if (this.action) {
                const update = this.wire.$call(this.action, ...this.arguments, option.value);

                this.closeAfterUpdate(update);
            }
        },
        closeAfterUpdate(update) {
            this.closeAfterMorph = true;

            if (update && typeof update.finally === 'function') {
                update.finally(() => {
                    this.closeAfterMorph = false;
                    this.closeMenu();

                    this.$nextTick(() => {
                        if (! this.open && this.$refs.menu) {
                            this.$refs.menu.style.display = 'none';
                        }
                    });
                });
            } else {
                this.closeAfterMorph = false;
                this.closeMenu();
            }
        },
        handleKeydown(event) {
            if (! this.open && ! ['ArrowDown', 'ArrowUp'].includes(event.key)) {
                return;
            }

            const focusIsWithinSelect = this.$refs.trigger?.contains(event.target) || this.$refs.menu?.contains(event.target);

            if (! focusIsWithinSelect) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();

                if (! this.open) {
                    this.openMenu();
                } else {
                    this.moveActive(1);
                }
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();

                if (! this.open) {
                    this.openMenu();
                    this.setActive(this.filteredOptions.length - 1);
                } else {
                    this.moveActive(-1);
                }
            } else if (event.key === 'Enter' && this.open) {
                event.preventDefault();
                this.chooseActive();
            } else if (event.key === ' ' && event.target === this.$refs.trigger) {
                event.preventDefault();
                this.open ? this.chooseActive() : this.openMenu();
            } else if (event.key === 'Escape' && this.open) {
                event.preventDefault();
                this.closeMenu(true);
            } else if (event.key === 'Home' && this.open && event.target === this.$refs.trigger) {
                event.preventDefault();
                this.setActive(0);
            } else if (event.key === 'End' && this.open && event.target === this.$refs.trigger) {
                event.preventDefault();
                this.setActive(this.filteredOptions.length - 1);
            } else if (event.key === 'Tab' && this.open) {
                this.closeMenu();
            }
        },
        scrollActiveOptionIntoView() {
            this.$nextTick(() => {
                const activeOption = Array.from(this.$refs.menu?.querySelectorAll('[data-option-index]') ?? [])
                    .find((option) => Number(option.dataset.optionIndex) === this.activeIndex);

                activeOption?.scrollIntoView({ block: 'nearest' });
            });
        },
    }"
    x-on:click.outside="closeMenu()"
    x-on:keydown="handleKeydown($event)"
    {{ $attributes->except('aria-label')->class(['relative w-full min-w-0'])->merge(['wire:key' => 'responsive-select-'.$id]) }}
>
    @if ($label)
        <label id="{{ $labelId }}" for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-[#20362f] dark:text-[#d5e1dc]">{{ $label }}</label>
    @endif

    <button
        id="{{ $id }}"
        x-ref="trigger"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        aria-controls="{{ $listboxId }}"
        @if ($label)
            aria-labelledby="{{ $labelId }}"
        @elseif ($ariaLabel)
            aria-label="{{ $ariaLabel }}"
        @endif
        :aria-expanded="open ? 'true' : 'false'"
        :aria-activedescendant="open && filteredOptions.length ? '{{ $id }}-option-' + activeIndex : null"
        x-on:click="toggle()"
        class="group flex min-h-12 w-full min-w-0 items-center justify-between gap-3 rounded-xl border border-[#c7d9d1] bg-white px-3.5 py-2.5 text-left text-sm font-medium text-[#20362f] shadow-sm outline-none transition duration-150 hover:border-emerald-600 hover:shadow-md focus-visible:border-emerald-700 focus-visible:ring-4 focus-visible:ring-emerald-700/15 dark:border-[#29453b] dark:bg-[#091410] dark:text-[#d5e1dc] dark:hover:border-emerald-500 dark:focus-visible:border-emerald-400 dark:focus-visible:ring-emerald-400/15"
    >
        <span class="min-w-0 flex-1 truncate text-left" x-text="selectedOption ? selectedOption.label : @js($placeholder)"></span>
        <svg aria-hidden="true" class="size-4 shrink-0 text-[#71877f] transition duration-150 group-hover:text-emerald-700 dark:text-[#8aa39c] dark:group-hover:text-emerald-300" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none">
            <path d="m5.5 7.5 4.5 4.5 4.5-4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition
        id="{{ $listboxId }}-panel"
        x-ref="menu"
        :style="positionStyle"
        class="fixed z-[100] min-w-0 overflow-hidden rounded-2xl border border-[#c7d9d1] bg-white/95 p-1.5 shadow-[0_18px_48px_-18px_rgba(5,30,20,0.38)] backdrop-blur-xl dark:border-[#29453b] dark:bg-[#0b1712]/95 dark:shadow-[0_18px_48px_-18px_rgba(0,0,0,0.85)]"
    >
        @if ($searchable)
            <div class="border-b border-[#e3eee9] p-1.5 dark:border-[#1a332c]">
                <div class="relative">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#849990] dark:text-[#758d83]" viewBox="0 0 20 20" fill="none">
                        <circle cx="8.8" cy="8.8" r="5.8" stroke="currentColor" stroke-width="1.6" />
                        <path d="m13.2 13.2 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                    </svg>
                <input
                    x-ref="search"
                    x-model="search"
                    x-on:input="activeIndex = 0; positionMenu()"
                    type="search"
                    autocomplete="off"
                    aria-label="{{ __('Rechercher une option') }}"
                    placeholder="{{ __('Rechercher…') }}"
                    class="min-h-10 w-full min-w-0 rounded-xl border border-transparent bg-[#f4faf7] py-2 pl-10 pr-3 text-sm text-[#20362f] outline-none transition placeholder:text-[#849990] focus:border-emerald-600 focus:bg-white focus:ring-2 focus:ring-emerald-700/15 dark:bg-[#07110d] dark:text-[#e7f0ec] dark:placeholder:text-[#758d83] dark:focus:border-emerald-500 dark:focus:bg-[#0b1712]"
                />
                </div>
            </div>
        @endif

        <div id="{{ $listboxId }}" role="listbox" @if ($label) aria-labelledby="{{ $labelId }}" @else aria-label="{{ $ariaLabel ?? $placeholder }}" @endif :style="`max-height: max(3rem, calc(${menuMaxHeight} - ${searchable ? '4rem' : '1rem'}))`" class="overflow-y-auto overscroll-contain p-1">
            <template x-for="(option, index) in filteredOptions" :key="option.value">
                <button
                    type="button"
                    role="option"
                    tabindex="-1"
                    :id="'{{ $id }}-option-' + index"
                    :data-option-index="index"
                    :aria-selected="selectedValue === option.value ? 'true' : 'false'"
                    x-on:mouseenter="activeIndex = index"
                    x-on:click.stop="choose(option)"
                    :class="[
                        activeIndex === index ? 'bg-emerald-50 text-emerald-950 dark:bg-emerald-950/50 dark:text-emerald-100' : 'text-[#20362f] hover:bg-[#f4faf7] dark:text-[#d5e1dc] dark:hover:bg-[#12251f]',
                        selectedValue === option.value ? 'font-semibold' : 'font-medium'
                    ]"
                    class="flex min-h-11 w-full min-w-0 items-center gap-3 rounded-xl px-3 py-2 text-left text-sm transition duration-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 dark:focus-visible:ring-emerald-400"
                >
                    <span class="min-w-0 flex-1 whitespace-normal break-words [overflow-wrap:anywhere]" x-text="option.label"></span>
                    <svg x-show="selectedValue === option.value" aria-hidden="true" class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" viewBox="0 0 20 20" fill="none">
                        <path d="m4.5 10.5 3.7 3.7 7.3-8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </template>

            <p x-show="filteredOptions.length === 0" class="px-3 py-4 text-center text-sm text-[#71877f] dark:text-[#8aa39c]">{{ __('Aucune option trouvée.') }}</p>
        </div>
    </div>
</div>
