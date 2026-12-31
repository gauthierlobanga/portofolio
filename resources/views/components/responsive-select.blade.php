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
    $labelId = $id . '-label';
    $listboxId = $id . '-listbox';
    $ariaLabel = $attributes->get('aria-label');
@endphp

<div x-data="{
    open: false,
    openAbove: false,
    closeAfterMorph: false,
    selectedValue: @js($selectedValue),
    activeIndex: 0,
    search: '',
    menuMaxHeight: '320px',
    positionStyle: '',
    repositionFrame: null,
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

        this.boundReposition = (event) => {
            const eventTarget = event.target;
            const isMenuScroll = eventTarget instanceof Node && this.$refs.menu?.contains(eventTarget);

            if (!this.open || isMenuScroll || this.repositionFrame !== null) {
                return;
            }

            this.repositionFrame = window.requestAnimationFrame(() => {
                this.repositionFrame = null;

                if (this.open) {
                    this.positionMenu();
                }
            });
        };

        window.addEventListener('resize', this.boundReposition);
        window.addEventListener('scroll', this.boundReposition, true);

        this.removeMorphedHook = window.Livewire?.hook('morphed', ({ el }) => {
            if (!this.closeAfterMorph || !this.$el.isConnected || (el !== this.$el && !el.contains(this.$el))) {
                return;
            }

            this.closeAfterMorph = false;
            this.closeMenu();

            this.$nextTick(() => {
                if (!this.open && this.$refs.menu) {
                    this.$refs.menu.style.display = 'none';
                }
            });
        });
    },
    destroy() {
        window.removeEventListener('resize', this.boundReposition);
        window.removeEventListener('scroll', this.boundReposition, true);
        this.removeMorphedHook?.();

        if (this.repositionFrame !== null) {
            window.cancelAnimationFrame(this.repositionFrame);
        }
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

        if (!trigger) {
            return;
        }

        const triggerRect = trigger.getBoundingClientRect();
        const menu = this.$refs.menu;
        const listbox = menu?.querySelector('[role=listbox]');
        const searchPanel = menu?.querySelector('[data-gaudev-select-search-panel]');
        const menuStyles = menu ? window.getComputedStyle(menu) : null;
        const menuBorderHeight = menuStyles
            ? Number.parseFloat(menuStyles.borderTopWidth) + Number.parseFloat(menuStyles.borderBottomWidth)
            : 0;
        const searchPanelHeight = searchPanel?.offsetHeight ?? (this.searchable ? 53 : 0);
        const listboxContentHeight = listbox?.scrollHeight || (this.filteredOptions.length * 40) + 12;
        const desiredHeight = Math.min(
            320,
            Math.max(48, listboxContentHeight + searchPanelHeight + menuBorderHeight),
        );
        const menuGap = 4;
        const viewportMargin = 12;
        const viewportWidth = Math.max(0, window.innerWidth - (viewportMargin * 2));
        const availableBelow = Math.max(0, window.innerHeight - triggerRect.bottom - menuGap - viewportMargin);
        const availableAbove = Math.max(0, triggerRect.top - menuGap - viewportMargin);
        const minimumUsefulHeight = Math.min(desiredHeight, 160);

        this.openAbove = availableBelow < minimumUsefulHeight && availableAbove > availableBelow;

        const availableHeight = this.openAbove ? availableAbove : availableBelow;
        const maxHeight = Math.max(48, Math.min(320, availableHeight, Math.max(48, window.innerHeight - (viewportMargin * 2))));
        const listboxMaxHeight = Math.max(48, maxHeight - (this.searchable ? 64 : 16));
        const panelMaxHeight = listboxMaxHeight + searchPanelHeight + menuBorderHeight;
        const panelHeight = Math.min(desiredHeight, panelMaxHeight);
        const width = Math.min(triggerRect.width, viewportWidth);
        const left = Math.max(viewportMargin, Math.min(triggerRect.left, window.innerWidth - width - viewportMargin));
        const preferredTop = this.openAbove ? triggerRect.top - panelHeight - menuGap : triggerRect.bottom + menuGap;
        const top = Math.max(viewportMargin, Math.min(preferredTop, window.innerHeight - panelHeight - viewportMargin));

        this.menuMaxHeight = `${maxHeight}px`;
        this.positionStyle = `left: ${left}px; top: ${top}px; width: ${width}px; max-height: ${maxHeight}px;`;
    },
    closeMenu(restoreFocus = false) {
        if (this.repositionFrame !== null) {
            window.cancelAnimationFrame(this.repositionFrame);
            this.repositionFrame = null;
        }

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
                this.closeAfterUpdate(update, restoreFocus);
            }
        }

        if (this.action) {
            const update = this.wire.$call(this.action, ...this.arguments, option.value);

            this.closeAfterUpdate(update, restoreFocus);
        }
    },
    closeAfterUpdate(update, restoreFocus = false) {
        this.closeAfterMorph = true;

        if (update && typeof update.finally === 'function') {
            update.finally(() => {
                this.closeAfterMorph = false;
                this.closeMenu(restoreFocus);

                this.$nextTick(() => {
                    if (!this.open && this.$refs.menu) {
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
        if (!this.open && !['ArrowDown', 'ArrowUp'].includes(event.key)) {
            return;
        }

        const focusIsWithinSelect = this.$refs.trigger?.contains(event.target) || this.$refs.menu?.contains(event.target);

        if (!focusIsWithinSelect) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();

            if (!this.open) {
                this.openMenu();
            } else {
                this.moveActive(1);
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();

            if (!this.open) {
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
}" x-modelable="selectedValue" x-on:click.outside="closeMenu()" x-on:keydown="handleKeydown($event)"
    {{ $attributes->except('aria-label')->class(['relative w-full min-w-0'])->merge(['wire:key' => 'responsive-select-' . $id]) }}>
    @if ($label)
        <label id="{{ $labelId }}" for="{{ $id }}"
            class="mb-1.5 block text-sm font-semibold text-[#20362f] dark:text-[#d5e1dc]">{{ $label }}</label>
    @endif

    <button id="{{ $id }}" x-ref="trigger" type="button" role="combobox" aria-haspopup="listbox"
        aria-controls="{{ $listboxId }}"
        @if ($label) aria-labelledby="{{ $labelId }}"
        @elseif ($ariaLabel)
            aria-label="{{ $ariaLabel }}" @endif
        :aria-expanded="open ? 'true' : 'false'"
        :aria-activedescendant="open && filteredOptions.length ? '{{ $id }}-option-' + activeIndex : null"
        x-on:click="toggle()"
        class="group flex min-h-11 w-full min-w-0 items-center justify-between gap-3 rounded-sm border border-emerald-950/12 bg-white px-3.5 py-2 text-left text-sm font-medium text-[#10251d] outline-none transition duration-150 hover:border-emerald-600/50 focus-visible:border-emerald-700 focus-visible:ring-2 focus-visible:ring-emerald-500/20 dark:border-white/10 dark:bg-white/10 dark:text-[#e8f2ef] dark:hover:border-emerald-400/50 dark:focus-visible:border-emerald-400 dark:focus-visible:ring-emerald-400/20">
        <span class="min-w-0 flex-1 truncate text-left"
            x-text="selectedOption ? selectedOption.label : @js($placeholder)"></span>
        <svg aria-hidden="true"
            class="size-4 shrink-0 text-[#71877f] transition duration-150 group-hover:text-emerald-700 dark:text-[#8aa39c] dark:group-hover:text-emerald-300"
            :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none">
            <path d="m5.5 7.5 4.5 4.5 4.5-4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                stroke-linejoin="round" />
        </svg>
    </button>

    <div x-cloak x-show="open" x-transition id="{{ $listboxId }}-panel" x-ref="menu" :style="positionStyle"
        :class="openAbove ? 'origin-bottom' : 'origin-top'"
        class="fixed z-[130] min-w-0 overflow-hidden rounded-sm border border-emerald-950/12 bg-white ring-1 ring-emerald-950/[0.04] dark:border-white/10 dark:bg-[#0c1814] dark:ring-white/[0.05]">
        @if ($searchable)
            <div data-gaudev-select-search-panel class="border-b border-emerald-950/[0.08] p-2 dark:border-white/[0.08]">
                <div class="relative">
                    <svg aria-hidden="true"
                        class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#849990] dark:text-[#758d83]"
                        viewBox="0 0 20 20" fill="none">
                        <circle cx="8.8" cy="8.8" r="5.8" stroke="currentColor" stroke-width="1.6" />
                        <path d="m13.2 13.2 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                    </svg>
                    <input data-gaudev-select-search x-ref="search" x-model="search" x-on:input="activeIndex = 0; $nextTick(() => positionMenu())" type="search"
                        autocomplete="off" aria-label="{{ __('Rechercher une option') }}"
                        placeholder="{{ __('Rechercher…') }}"
                        class="min-h-9 w-full min-w-0 rounded-xs border border-emerald-950/[0.08] !bg-[#f7fbf9] py-1.5 pl-9 pr-3 text-sm text-[#10251d] outline-none transition placeholder:text-[#849990] focus:!border-emerald-600/55 focus:!bg-white focus:outline-none dark:border-white/[0.08] dark:!bg-[#07110d] dark:text-[#e8f2ef] dark:placeholder:text-[#758d83] dark:focus:!border-emerald-400/50 dark:focus:!bg-[#0a1612]" />
                </div>
            </div>
        @endif

        <div id="{{ $listboxId }}" role="listbox"
            @if ($label) aria-labelledby="{{ $labelId }}" @else aria-label="{{ $ariaLabel ?? $placeholder }}" @endif
            :style="`max-height: max(3rem, calc(${menuMaxHeight} - ${searchable ? '4rem' : '1rem'}))`"
            class="overflow-y-auto overscroll-contain p-1.5">
            <template x-for="(option, index) in filteredOptions" :key="option.value">
                <button type="button" role="option" tabindex="-1" :id="'{{ $id }}-option-' + index"
                    :data-option-index="index" :aria-selected="selectedValue === option.value ? 'true' : 'false'"
                    x-on:mouseenter="activeIndex = index" x-on:click.stop="choose(option, true)"
                    :class="[
                        activeIndex === index ?
                        'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300' :
                        'text-[#20362f] hover:bg-emerald-50/70 dark:text-[#d5e1dc] dark:hover:bg-white/[5%]',
                        selectedValue === option.value ? 'font-semibold' : 'font-medium'
                    ]"
                    class="flex min-h-10 w-full min-w-0 items-center gap-3 rounded-lg px-3 py-2 text-left text-sm transition duration-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 dark:focus-visible:ring-emerald-400">
                    <span class="min-w-0 flex-1 whitespace-normal break-words [overflow-wrap:anywhere]"
                        x-text="option.label"></span>
                    <svg x-show="selectedValue === option.value" aria-hidden="true"
                        class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400" viewBox="0 0 20 20"
                        fill="none">
                        <path d="m4.5 10.5 3.7 3.7 7.3-8" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </template>

            <p x-show="filteredOptions.length === 0"
                class="px-3 py-4 text-center text-sm text-[#71877f] dark:text-[#8aa39c]">
                {{ __('Aucune option trouvée.') }}</p>
        </div>
    </div>
</div>
