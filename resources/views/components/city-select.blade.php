@props([
    'label' => null,
    'description' => null,
    'placeholder' => null,
    'required' => false,
    'name' => null,
    'value' => '',
    'country' => '',
    'countryModel' => null,
    'allowCustom' => true,
    'disabled' => false,
    'bare' => false,
])

@php
    $wireModel = $attributes->wire('model');
    $wireModelProp = $wireModel?->value();
    $isLive = $wireModel?->hasModifier('live') ?? false;
    $resolvedName = $name ?? $wireModelProp;
    $hasError = $resolvedName && isset($errors) && $errors->has($resolvedName);
    $placeholderText = $placeholder ?? __('Choisir ou rechercher une ville');
    $useFieldWrapper = ! $bare && ($label !== null || $description !== null || $resolvedName !== null);
    $triggerId = $attributes->get('id') ?? ($resolvedName ? 'city-select-'.\Illuminate\Support\Str::slug($resolvedName).'-'.uniqid() : 'city-select-'.uniqid());

    $initialCities = app(\App\Services\WorldLocationService::class)->citiesForCountry((string) $country, '', 60);
    $endpointUrl = route('locations.cities');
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
            loading: false,
            search: '',
            activeIndex: 0,
            searchTimer: null,
            disabled: @js((bool) $disabled),
            allowCustom: @js((bool) $allowCustom),
            endpoint: @js($endpointUrl),
            placeholder: @js($placeholderText),
            countryModel: @js($countryModel),
            currentCountry: @js((string) ($country ?? '')),
            cities: @js($initialCities),
            @if ($wireModelProp)
                selected: $wire.entangle(@js($wireModelProp)){{ $isLive ? '.live' : '' }},
            @else
                selected: @js((string) ($value ?? '')),
            @endif
            init() {
                if (this.countryModel && this.$wire) {
                    this.$wire.$watch(this.countryModel, (nextCountry) => {
                        this.onCountryChanged(String(nextCountry ?? ''));
                    });
                }
            },
            handleCountryEvent(detail) {
                if (! detail) {
                    return;
                }
                if (this.countryModel && detail.model && detail.model !== this.countryModel) {
                    return;
                }
                const next = String(detail.name || detail.value || detail.iso2 || '').trim();
                this.onCountryChanged(next);
            },
            onCountryChanged(nextCountry) {
                const normalizedNext = nextCountry.trim();
                if (normalizedNext === this.currentCountry.trim()) {
                    return;
                }
                this.currentCountry = normalizedNext;
                this.search = '';
                this.cities = [];
                this.fetchCities('');
            },
            scheduleFetch() {
                clearTimeout(this.searchTimer);
                this.activeIndex = 0;
                this.searchTimer = setTimeout(() => {
                    this.fetchCities(this.search);
                }, 160);
            },
            async fetchCities(query) {
                const country = String(this.currentCountry ?? '').trim();
                if (! country) {
                    this.cities = [];
                    this.loading = false;
                    return;
                }
                this.loading = true;
                try {
                    const url = new URL(this.endpoint, window.location.origin);
                    url.searchParams.set('country', country);
                    if (query && query.trim() !== '') {
                        url.searchParams.set('q', query.trim());
                    }
                    const response = await fetch(url.toString(), {
                        headers: { Accept: 'application/json' },
                    });
                    if (response.ok) {
                        const data = await response.json();
                        this.cities = Array.isArray(data.cities) ? data.cities : [];
                    }
                } catch (e) {
                } finally {
                    this.loading = false;
                }
            },
            get showCustomOption() {
                const term = this.search.trim();
                if (! this.allowCustom || term === '') {
                    return false;
                }
                const lower = term.toLowerCase();
                return ! this.cities.some((c) => String(c.name).toLowerCase() === lower);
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
                    if (this.cities.length === 0 && String(this.currentCountry ?? '').trim() !== '') {
                        this.fetchCities('');
                    }
                    this.$nextTick(() => {
                        this.$refs.search?.focus();
                        this.$refs.list?.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' });
                    });
                }
            },
            choose(cityName) {
                this.selected = String(cityName ?? '').trim();
                this.open = false;
                this.search = '';
            },
            moveActive(delta) {
                const total = this.cities.length;
                if (! total) {
                    return;
                }
                this.activeIndex = (this.activeIndex + delta + total) % total;
                this.$nextTick(() => {
                    this.$refs.list?.querySelector('[data-highlighted=true]')?.scrollIntoView({ block: 'nearest' });
                });
            }
        }"
        @world-country-changed.window="handleCountryEvent($event.detail)"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        :class="open ? 'z-[120]' : ''"
        {{ $attributes->except(['class', 'label', 'description', 'placeholder', 'required', 'name', 'value', 'country', 'countryModel', 'country-model', 'allowCustom', 'allow-custom', 'disabled', 'bare', 'wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.defer', 'id'])->class(['relative w-full min-w-0']) }}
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
            <span class="flex min-w-0 flex-1 items-center gap-2">
                <flux:icon.map-pin class="size-4 shrink-0 text-emerald-700/75 dark:text-emerald-300/80" aria-hidden="true" />
                <span
                    class="min-w-0 flex-1 truncate"
                    :class="String(selected ?? '').trim() ? 'font-medium text-emerald-950 dark:text-white' : 'font-normal text-emerald-950/45 dark:text-white/45'"
                    x-text="String(selected ?? '').trim() || placeholder"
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
                        x-on:input="scheduleFetch()"
                        x-on:keydown.arrow-down.prevent="moveActive(1)"
                        x-on:keydown.arrow-up.prevent="moveActive(-1)"
                        x-on:keydown.enter.prevent="if (cities[activeIndex]) { choose(cities[activeIndex].name); } else if (showCustomOption) { choose(search); }"
                        type="search"
                        autocomplete="off"
                        placeholder="{{ __('Rechercher une ville…') }}"
                        class="w-full rounded-xs border border-emerald-950/[0.08] !bg-[#f7faf9] py-1.5 pl-8 pr-2.5 text-xs text-[#14251d] outline-none placeholder:text-zinc-400 focus:!border-emerald-600/55 focus:!bg-white focus:outline-none dark:border-white/[0.08] dark:!bg-[#07110d] dark:text-[#e8f2ef] dark:placeholder:text-zinc-500 dark:focus:!border-emerald-400/50 dark:focus:!bg-[#0a1612]"
                    />
                </div>
            </div>

            <div x-ref="list" class="max-h-60 overflow-y-auto p-1">
                <div x-show="loading" class="px-3 py-3 text-center text-xs text-emerald-700/80 dark:text-emerald-300/80">
                    {{ __('Recherche des villes…') }}
                </div>

                <template x-if="! loading && showCustomOption">
                    <button
                        type="button"
                        @click="choose(search)"
                        class="mb-1 flex !min-h-0 w-full items-center gap-2 rounded-xs border border-dashed border-emerald-600/30 bg-emerald-500/[0.05] px-2.5 py-1.5 text-left text-xs font-medium text-emerald-800 transition hover:bg-emerald-500/10 dark:border-emerald-400/30 dark:text-emerald-300"
                    >
                        <flux:icon.plus class="size-3.5 shrink-0" />
                        <span class="truncate">{{ __('Utiliser') }} « <span x-text="search.trim()"></span> »</span>
                    </button>
                </template>

                <template x-for="(city, idx) in cities" :key="city.id + '-' + city.name">
                    <button
                        type="button"
                        role="option"
                        :data-active="(String(selected ?? '').trim().toLowerCase() === String(city.name).toLowerCase()).toString()"
                        :data-highlighted="(idx === activeIndex).toString()"
                        :aria-selected="(String(selected ?? '').trim().toLowerCase() === String(city.name).toLowerCase()).toString()"
                        @mouseenter="activeIndex = idx"
                        @click="choose(city.name)"
                        class="flex !min-h-0 w-full min-w-0 items-center justify-between gap-2 rounded-xs px-2.5 py-1.5 text-left text-xs transition"
                        :class="(String(selected ?? '').trim().toLowerCase() === String(city.name).toLowerCase())
                            ? 'bg-emerald-500/15 font-semibold text-emerald-800 dark:text-emerald-300'
                            : (idx === activeIndex
                                ? 'bg-emerald-950/[0.05] text-emerald-950 dark:bg-white/[0.07] dark:text-white'
                                : 'text-[#20362f] hover:bg-emerald-950/[0.04] dark:text-[#d5e1dc] dark:hover:bg-white/[0.05]')"
                    >
                        <span class="truncate" x-text="city.name"></span>
                        <flux:icon.check x-show="String(selected ?? '').trim().toLowerCase() === String(city.name).toLowerCase()" class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    </button>
                </template>

                <div x-show="! loading && cities.length === 0 && ! showCustomOption" class="px-3 py-4 text-center text-xs text-zinc-500 dark:text-zinc-400">
                    <span x-text="String(currentCountry ?? '').trim() ? @js(__('Aucune ville trouvée. Saisissez le nom ci-dessus.')) : @js(__('Sélectionnez d’abord un pays.'))"></span>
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
