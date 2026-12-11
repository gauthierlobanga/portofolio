@props([
    'label' => null,
    'description' => null,
    'placeholder' => null,
    'required' => false,
    'name' => null,
    'value' => '',
    'valueField' => 'name',
    'disabled' => false,
    'bare' => false,
])

@php
    $wireModel = $attributes->wire('model');
    $wireModelProp = $wireModel?->value();
    $isLive = $wireModel?->hasModifier('live') ?? false;
    $resolvedName = $name ?? $wireModelProp;
    $hasError = $resolvedName && isset($errors) && $errors->has($resolvedName);
    $placeholderText = $placeholder ?? __('Choisir un pays');
    $useFieldWrapper = ! $bare && ($label !== null || $description !== null || $resolvedName !== null);
    $triggerId = $attributes->get('id') ?? ($resolvedName ? 'country-select-'.\Illuminate\Support\Str::slug($resolvedName).'-'.uniqid() : 'country-select-'.uniqid());

    $countries = app(\App\Services\WorldLocationService::class)->countries();
    $normalizedField = $valueField === 'iso2' ? 'iso2' : 'name';
    $mappedOptions = array_map(static fn (array $country): array => [
        'value' => $normalizedField === 'iso2' ? $country['iso2'] : $country['name'],
        'iso2' => $country['iso2'],
        'name' => $country['name'],
        'flag_url' => $country['flag_url'],
    ], $countries);
@endphp

@if ($useFieldWrapper)
<flux:field class="min-w-0">
    @if ($label)
        <flux:label :for="$triggerId">{{ $label }}</flux:label>
    @endif

    @if ($description)
        <flux:description>{{ $description }}</flux:description>
    @endif
@endif

    <div
        x-data="{
            open: false,
            dropUp: false,
            search: '',
            activeIndex: 0,
            disabled: @js((bool) $disabled),
            options: @js($mappedOptions),
            placeholder: @js($placeholderText),
            modelName: @js($wireModelProp),
            @if ($wireModelProp)
                selected: $wire.entangle(@js($wireModelProp)){{ $isLive ? '.live' : '' }},
            @else
                selected: @js((string) ($value ?? '')),
            @endif
            normalizeText(str) {
                return String(str ?? '')
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLowerCase()
                    .trim();
            },
            get filteredOptions() {
                const q = this.normalizeText(this.search);
                if (! q) {
                    return this.options;
                }
                return this.options.filter((opt) =>
                    this.normalizeText(opt.name).includes(q) || this.normalizeText(opt.iso2).includes(q)
                );
            },
            get selectedOption() {
                const raw = this.normalizeText(this.selected);
                if (! raw) {
                    return null;
                }
                return this.options.find((opt) =>
                    this.normalizeText(opt.value) === raw ||
                    this.normalizeText(opt.iso2) === raw ||
                    this.normalizeText(opt.name) === raw
                ) ?? null;
            },
            positionPopover() {
                this.$nextTick(() => {
                    const trigger = this.$refs.trigger;
                    if (! trigger) {
                        return;
                    }
                    const rect = trigger.getBoundingClientRect();
                    this.dropUp = (window.innerHeight - rect.bottom) < 280 && rect.top > 280;
                });
            },
            toggle() {
                if (this.disabled) {
                    return;
                }
                this.open = ! this.open;
                if (this.open) {
                    this.search = '';
                    this.activeIndex = 0;
                    this.positionPopover();
                    this.$nextTick(() => {
                        this.$refs.search?.focus();
                        this.$refs.list?.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' });
                    });
                }
            },
            choose(opt) {
                this.selected = opt.value;
                this.open = false;
                this.search = '';
                window.dispatchEvent(new CustomEvent('world-country-changed', {
                    detail: {
                        value: opt.value,
                        iso2: opt.iso2,
                        name: opt.name,
                        model: this.modelName,
                    },
                }));
            },
            moveActive(delta) {
                const list = this.filteredOptions;
                if (! list.length) {
                    return;
                }
                this.activeIndex = (this.activeIndex + delta + list.length) % list.length;
                this.$nextTick(() => {
                    this.$refs.list?.querySelector('[data-highlighted=true]')?.scrollIntoView({ block: 'nearest' });
                });
            }
        }"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        :class="open ? 'z-[120]' : ''"
        {{ $attributes->except(['class', 'label', 'description', 'placeholder', 'required', 'name', 'value', 'valueField', 'value-field', 'disabled', 'bare', 'wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.defer', 'id'])->class(['relative w-full min-w-0']) }}
    >
        @if (! $wireModelProp && $resolvedName)
            <input type="hidden" name="{{ $resolvedName }}" :value="selected ?? ''" />
        @endif

        <button
            id="{{ $triggerId }}"
            x-ref="trigger"
            data-picker-trigger
            type="button"
            @click="toggle()"
            :disabled="disabled"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            class="{{ \Illuminate\Support\Arr::toCssClasses([
                'flex h-10 !min-h-0 w-full min-w-0 items-center justify-between gap-2 rounded-xs border bg-white px-3 text-left text-sm leading-[1.375rem] transition focus:outline-none focus-visible:outline-none focus:ring-1 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-white/[0.06]',
                'border-red-500/70 text-emerald-950 focus:border-red-500 focus:ring-red-500/20 dark:border-red-400/70 dark:text-white' => $hasError,
                'border-emerald-950/[0.09] text-emerald-950 hover:border-emerald-700/30 focus:border-emerald-600/60 focus:ring-emerald-600/15 dark:border-white/[0.09] dark:text-white dark:hover:border-white/20 dark:focus:border-emerald-400/60 dark:focus:ring-emerald-400/15' => ! $hasError,
            ]) }}"
        >
            <span class="flex min-w-0 flex-1 items-center gap-2.5">
                <template x-if="selectedOption?.flag_url">
                    <img :src="selectedOption.flag_url" :alt="selectedOption.iso2" class="h-3.5 w-5 shrink-0 rounded-[2px] object-cover ring-1 ring-black/10 dark:ring-white/10" loading="lazy" />
                </template>
                <template x-if="! selectedOption?.flag_url">
                    <flux:icon.globe-alt class="size-4 shrink-0 text-emerald-700/75 dark:text-emerald-300/80" aria-hidden="true" />
                </template>
                <span
                    class="min-w-0 flex-1 truncate"
                    :class="(selectedOption || String(selected ?? '').trim()) ? 'font-medium text-emerald-950 dark:text-white' : 'font-normal text-emerald-950/45 dark:text-white/45'"
                    x-text="selectedOption ? selectedOption.name : (String(selected ?? '').trim() || placeholder)"
                ></span>
            </span>

            <flux:icon.chevron-up-down class="size-4 shrink-0 text-emerald-950/45 dark:text-white/50" />
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-120"
            x-transition:enter-start="opacity-0 translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-90"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-1"
            role="listbox"
            data-picker-popover
            :class="dropUp ? 'bottom-full mb-1' : 'top-full mt-1'"
            class="absolute inset-x-0 z-[130] w-full min-w-0 overflow-hidden rounded-xs border border-emerald-950/[0.08] bg-white dark:border-white/[0.09] dark:bg-[#0c1814]"
        >
            <div class="border-b border-emerald-950/[0.06] p-2 dark:border-white/[0.06]">
                <div class="relative">
                    <flux:icon.magnifying-glass class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-zinc-400 dark:text-zinc-500" aria-hidden="true" />
                    <input
                        data-gaudev-select-search
                        x-ref="search"
                        x-model="search"
                        x-on:input="activeIndex = 0"
                        x-on:keydown.arrow-down.prevent="moveActive(1)"
                        x-on:keydown.arrow-up.prevent="moveActive(-1)"
                        x-on:keydown.enter.prevent="if (filteredOptions[activeIndex]) { choose(filteredOptions[activeIndex]); }"
                        type="search"
                        autocomplete="off"
                        placeholder="{{ __('Rechercher un pays…') }}"
                        class="w-full rounded-xs border border-emerald-950/[0.08] !bg-[#f7faf9] py-1.5 pl-8 pr-2.5 text-xs text-[#14251d] outline-none placeholder:text-zinc-400 focus:!border-emerald-600/55 focus:!bg-white focus:outline-none dark:border-white/[0.08] dark:!bg-[#07110d] dark:text-[#e8f2ef] dark:placeholder:text-zinc-500 dark:focus:!border-emerald-400/50 dark:focus:!bg-[#0a1612]"
                    />
                </div>
            </div>

            <div x-ref="list" class="max-h-60 overflow-y-auto overscroll-contain touch-pan-y p-1">
                <template x-for="(opt, idx) in filteredOptions" :key="opt.iso2">
                    <button
                        type="button"
                        role="option"
                        :data-active="(selectedOption && selectedOption.iso2 === opt.iso2).toString()"
                        :data-highlighted="(idx === activeIndex).toString()"
                        :aria-selected="(selectedOption && selectedOption.iso2 === opt.iso2).toString()"
                        @mouseenter="activeIndex = idx"
                        @click="choose(opt)"
                        class="flex !min-h-0 w-full min-w-0 items-center justify-between gap-2 rounded-xs px-2.5 py-1.5 text-left text-xs transition"
                        :class="(selectedOption && selectedOption.iso2 === opt.iso2)
                            ? 'bg-emerald-500/15 font-semibold text-emerald-800 dark:text-emerald-300'
                            : (idx === activeIndex
                                ? 'bg-emerald-950/[0.05] text-emerald-950 dark:bg-white/[0.07] dark:text-white'
                                : 'text-[#20362f] hover:bg-emerald-950/[0.04] dark:text-[#d5e1dc] dark:hover:bg-white/[0.05]')"
                    >
                        <span class="flex min-w-0 flex-1 items-center gap-2.5">
                            <template x-if="opt.flag_url">
                                <img :src="opt.flag_url" :alt="opt.iso2" class="h-3.5 w-5 shrink-0 rounded-[2px] object-cover ring-1 ring-black/10 dark:ring-white/10" loading="lazy" />
                            </template>
                            <span class="truncate" x-text="opt.name"></span>
                        </span>
                        <span class="flex shrink-0 items-center gap-1.5">
                            <span class="font-mono text-[10px] text-zinc-400 dark:text-zinc-500" x-text="opt.iso2"></span>
                            <flux:icon.check x-show="selectedOption && selectedOption.iso2 === opt.iso2" class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        </span>
                    </button>
                </template>

                <div x-show="filteredOptions.length === 0" class="px-3 py-4 text-center text-xs text-zinc-500 dark:text-zinc-400">
                    {{ __('Aucun pays trouvé.') }}
                </div>
            </div>
        </div>
    </div>

@if ($useFieldWrapper)
    @if ($resolvedName && isset($errors))
        <flux:error :name="$resolvedName" />
    @endif
</flux:field>
@endif
