<div class="relative w-full min-w-0 max-w-full" :class="open ? 'z-[120]' : ''" x-data="{
    countries: @js($countries),
    numberModel: @js($numberModel),
    countryModel: @js($countryModel),
    number: @js($initialNumber),
    selectedIso: @js($initialCountry),
    disabled: @js($disabled),
    search: '',
    open: false,
    activeIndex: 0,
    get selectedCountry() {
        return this.countries.find((country) => country.iso2 === this.selectedIso) ?? this.countries[0] ?? null;
    },
    get filteredCountries() {
        const query = this.normalize(this.search.trim());

        if (!query) {
            return this.countries;
        }

        return this.countries.filter((country) =>
            [country.name, country.iso2, country.calling_code].some((value) => this.normalize(value).includes(query)),
        );
    },
    normalize(value) {
        return String(value ?? '').toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    },
    choose(country) {
        this.selectedIso = country.iso2;
        this.closeMenu();
    },
    closeMenu() {
        this.open = false;
        this.search = '';
        this.activeIndex = 0;
    },
    moveActive(direction) {
        const count = this.filteredCountries.length;

        if (count === 0) {
            return;
        }

        this.activeIndex = Math.max(0, Math.min(count - 1, this.activeIndex + direction));
        this.scrollActiveOptionIntoView();
    },
    scrollActiveOptionIntoView() {
        this.$nextTick(() => {
            const list = this.$refs.countryList;
            const option = list?.querySelector('[data-phone-option-active=true]');

            if (!list || !option) {
                return;
            }

            const listRect = list.getBoundingClientRect();
            const optionRect = option.getBoundingClientRect();

            if (optionRect.top < listRect.top) {
                list.scrollTop -= listRect.top - optionRect.top;
            } else if (optionRect.bottom > listRect.bottom) {
                list.scrollTop += optionRect.bottom - listRect.bottom;
            }
        });
    },
    openMenu() {
        if (this.disabled) {
            return;
        }

        this.open = true;
        this.search = '';
        const selectedIndex = this.filteredCountries.findIndex((country) => country.iso2 === this.selectedIso);
        this.activeIndex = Math.max(0, selectedIndex);
        this.$nextTick(() => {
            this.$refs.search?.focus({ preventScroll: true });
            this.scrollActiveOptionIntoView();
        });
    },
}" x-init="$wire.$set(countryModel, selectedIso, false);
$wire.$set(numberModel, number, false)" x-on:click.outside="closeMenu()"
    x-on:keydown.escape.window="closeMenu()">
    <div data-phone-shell
        class="flex min-h-11 w-full min-w-0 max-w-full overflow-visible rounded-sm border border-emerald-950/[0.08] bg-white transition focus-within:border-emerald-600/60 focus-within:ring-2 focus-within:ring-emerald-500/15 dark:border-white/[0.08] dark:bg-white/10 dark:focus-within:border-emerald-400/60 dark:focus-within:ring-emerald-400/15">
        <button type="button"
            class="flex min-w-24 shrink-0 items-center gap-1.5 border-e border-emerald-950/[0.07] px-2.5 text-xs font-medium text-[#14251d] transition hover:bg-emerald-50/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 disabled:cursor-not-allowed dark:border-white/[0.08] dark:text-zinc-100 dark:hover:bg-white/10 dark:focus-visible:ring-emerald-400"
            aria-label="{{ __('Choisir un pays') }}" aria-haspopup="listbox" x-bind:aria-expanded="open.toString()"
            x-on:click="open ? closeMenu() : openMenu()" x-on:keydown.arrow-down.prevent="openMenu()"
            x-on:keydown.arrow-up.prevent="openMenu()" x-bind:disabled="disabled">
            <template x-if="selectedCountry?.flag_url">
                <img class="size-4 shrink-0 object-cover" x-bind:src="selectedCountry.flag_url"
                    x-bind:alt="selectedCountry.name" />
            </template>
            <span class="tabular-nums" x-text="selectedCountry?.calling_code ?? ''"></span>
            <svg class="ms-auto size-3.5 shrink-0 text-[#5c7268] transition-transform dark:text-zinc-400"
                x-bind:class="{ 'rotate-180': open }" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                    stroke-linejoin="round" />
            </svg>
        </button>

        <input id="{{ $id }}" type="tel" inputmode="tel" autocomplete="tel-national" maxlength="40"
            class="min-w-0 max-w-full flex-1 rounded-e-xl border-0 bg-transparent px-3 py-2.5 text-sm text-[#14251d] outline-none placeholder:text-zinc-400 focus:ring-0 disabled:cursor-not-allowed dark:text-white dark:placeholder:text-zinc-500"
            placeholder="{{ $placeholder }}" x-bind:value="number"
            x-on:input="number = $event.target.value; $wire.$set(numberModel, number, false)"
            x-bind:disabled="disabled" aria-invalid="{{ $errors->has($numberModel) ? 'true' : 'false' }}" />
    </div>

    <div data-phone-dropdown x-cloak x-show="open" x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-100" x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-1 opacity-0"
        class="absolute left-0 top-[calc(100%+0.375rem)] z-[120] w-full min-w-[min(20rem,calc(100vw-2rem))] overflow-hidden rounded-sm border border-emerald-950/[0.08] bg-white dark:border-white/[0.08] dark:bg-[#0c1814]"
        role="listbox" aria-label="{{ __('Pays et indicatifs') }}">
        <div class="border-b border-emerald-950/[0.06] p-2.5 dark:border-white/[0.06]">
            <div class="relative">
                <svg class="pointer-events-none absolute inset-s-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400"
                    viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <circle cx="8.8" cy="8.8" r="5.8" stroke="currentColor" stroke-width="1.6" />
                    <path d="m13.2 13.2 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                </svg>
                <input data-gaudev-select-search x-ref="search" x-model="search" x-on:input="activeIndex = 0"
                    x-on:keydown.arrow-down.prevent="moveActive(1)" x-on:keydown.arrow-up.prevent="moveActive(-1)"
                    x-on:keydown.enter.prevent="if (filteredCountries[activeIndex]) { choose(filteredCountries[activeIndex]); $wire.$set(countryModel, selectedIso, false); open = false; }"
                    type="search" autocomplete="off" placeholder="{{ __('Rechercher un pays ou un indicatif…') }}"
                    class="h-10 w-full rounded-xs border border-emerald-950/[0.08] !bg-[#f7faf9] ps-9 pe-3 text-sm text-[#14251d] outline-none placeholder:text-zinc-400 focus:!border-emerald-600/55 focus:!bg-white focus:outline-none dark:border-white/[0.08] dark:!bg-[#07110d] dark:text-white dark:placeholder:text-zinc-500 dark:focus:!border-emerald-400/50 dark:focus:!bg-[#0a1612]" />
            </div>
        </div>

        <div x-ref="countryList" class="max-h-72 overflow-y-auto overscroll-contain touch-pan-y p-1.5">
            <template x-for="(country, index) in filteredCountries" x-bind:key="country.iso2">
                <button type="button" x-bind:data-phone-option-active="(index === activeIndex).toString()"
                    x-bind:aria-selected="(country.iso2 === selectedIso).toString()"
                    x-bind:class="{
                        'bg-emerald-50 text-emerald-950 dark:bg-emerald-950/60 dark:text-emerald-200': country.iso2 ===
                            selectedIso,
                        'bg-[#f2f7f4] dark:bg-white/10': index === activeIndex && country.iso2 !== selectedIso,
                    }"
                    class="flex min-h-10 w-full items-center gap-3 rounded-lg px-2.5 py-2 text-left text-sm text-[#14251d] transition hover:bg-[#f2f7f4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600 dark:text-zinc-100 dark:hover:bg-white/10 dark:focus-visible:ring-emerald-400"
                    x-on:mouseenter="activeIndex = index"
                    x-on:click="choose(country); $wire.$set(countryModel, country.iso2, false); open = false"
                    role="option">
                    <img class="size-5 shrink-0 object-cover" x-bind:src="country.flag_url"
                        x-bind:alt="country.name" loading="lazy" />
                    <span class="min-w-0 flex-1 truncate font-medium" x-text="country.name"></span>
                    <span class="shrink-0 tabular-nums text-zinc-500 dark:text-zinc-400"
                        x-text="country.calling_code"></span>
                </button>
            </template>

            <p x-show="filteredCountries.length === 0"
                class="px-3 py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Aucun pays trouvé.') }}
            </p>
        </div>
    </div>
</div>
