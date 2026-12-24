@php
    $assetBaseUrl = rtrim(config('filament-phone-input.asset_base_url'), '/');
@endphp

@once
    <link rel="stylesheet" href="{{ $assetBaseUrl }}/css/intlTelInput.css">
    <script src="{{ $assetBaseUrl }}/js/intlTelInput.min.js" defer></script>

    <style>
        .gfi-phone-field {
            --iti-border-color: var(--app-control-border, #d2dfd8);
            --iti-country-selector-bg: transparent;
            --iti-icon-color: #64796f;
            --iti-hover-color: transparent;
            --iti-spacer-horizontal: 1rem;
            width: 100%;
            min-width: 0;
            color: var(--app-control-text, #14251d);
        }

        .gfi-phone-field > input.gfi-phone-input {
            box-sizing: border-box;
            display: block;
            width: 100%;
            min-width: 0;
            min-height: 2.5rem;
            border: 1px solid var(--app-control-border, #d2dfd8);
            border-radius: .625rem;
            background: var(--app-control-background, #fff);
            padding: .5rem .75rem;
            color: var(--app-control-text, #14251d);
            font: inherit;
        }

        .gfi-phone-field > input.gfi-phone-input:focus {
            border-color: #059669;
            outline: none;
            box-shadow: 0 0 0 3px var(--app-control-focus, rgb(16 185 129 / 16%));
        }

        :is(.dark, .fi-dark) .gfi-phone-field > input.gfi-phone-input {
            color-scheme: dark;
        }

        .gfi-phone-field .iti {
            display: flex;
            align-items: stretch;
            width: 100%;
            height: 2.5rem;
            min-height: 2.5rem;
            min-width: 0;
            border: 0;
            border-radius: .5rem;
            background: var(--app-control-background, #fff);
            box-shadow: 0 1px 2px rgb(0 0 0 / 5%), 0 0 0 1px rgb(17 24 39 / 10%);
            transition: box-shadow 150ms ease, background-color 150ms ease;
        }

        .gfi-phone-field .iti:focus-within {
            background: transparent;
            box-shadow: 0 0 0 2px rgb(5 150 105 / 70%);
        }

        .gfi-phone-field .iti input {
            box-sizing: border-box;
            display: block;
            width: 100%;
            height: 100%;
            min-height: 0;
            min-width: 0;
            border: 0 !important;
            border-radius: .5rem;
            background: transparent !important;
            padding-block: .375rem !important;
            color: inherit;
            box-shadow: none !important;
            font: inherit;
            line-height: 1.25rem;
        }

        .gfi-phone-field .iti__country-container {
            z-index: 30;
            border-right: 1px solid var(--iti-border-color);
            padding: .125rem .25rem .125rem .125rem;
        }

        .gfi-phone-field .iti__selected-country {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: .375rem;
            width: 7rem;
            min-width: 7rem;
            height: 100%;
            min-height: 0;
            border-radius: .375rem;
            background: transparent !important;
            padding-inline: .375rem;
            color: inherit;
            box-shadow: none !important;
            transition: color 150ms ease, background-color 150ms ease;
        }

        .gfi-phone-field .iti__selected-country:hover,
        .gfi-phone-field .iti__selected-country:active,
        .gfi-phone-field .iti__selected-country[aria-expanded='true'] {
            background: transparent !important;
        }

        .gfi-phone-field .iti__selected-country-primary {
            display: contents;
        }

        .gfi-phone-field .iti__selected-country .iti__flag {
            order: 1;
            flex: 0 0 auto;
        }

        .gfi-phone-field .iti__selected-dial-code {
            order: 2;
            margin: 0;
            padding: 0;
            color: #46665a;
            font-size: .875rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }

        .gfi-phone-field .iti__arrow {
            order: 3;
            flex: 0 0 auto;
            margin-left: auto;
        }

        .gfi-phone-field .iti__selected-country:focus-visible {
            outline: 2px solid rgb(5 150 105 / 55%);
            outline-offset: -3px;
        }

        .gfi-phone-country-selector {
            max-width: min(30rem, calc(100vw - 1rem));
            overflow: hidden;
            border: 1px solid #dce5df !important;
            border-radius: .625rem !important;
            background: #fff !important;
            box-shadow: 0 8px 20px rgb(15 23 42 / 10%) !important;
        }

        .gfi-phone-country-selector .iti__search-input {
            box-sizing: border-box;
            width: calc(100% - 1rem);
            min-height: 3rem;
            margin: .5rem;
            border: 1px solid #dce8e1;
            border-radius: .5rem;
            background-color: #f4f8f6;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%2383978e' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-4-4'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: .75rem center;
            background-size: 1.125rem;
            padding: .5rem .75rem .5rem 2.5rem;
            color: #14251d;
            font-size: .875rem;
            line-height: 1.25rem;
            outline: none;
            box-shadow: none;
        }

        .gfi-phone-country-selector .iti__search-input:focus {
            border-color: #059669;
            background-color: #f4f8f6;
            box-shadow: 0 0 0 2px rgb(16 185 129 / 12%);
        }

        .gfi-phone-country-selector .iti__country-list {
            max-height: min(22rem, 50vh);
            overflow-x: hidden;
            overscroll-behavior: contain;
            border-top: 1px solid #e5ece8;
            padding: .375rem .375rem .375rem;
        }

        .gfi-phone-country-selector .iti__country {
            min-height: 3rem;
            border-radius: .375rem;
            padding: .625rem .75rem;
            font-size: .9375rem;
            line-height: 1.25rem;
            transition: background-color 100ms ease, color 100ms ease;
        }

        .gfi-phone-country-selector .iti__country-name {
            font-weight: 600;
        }

        .gfi-phone-country-selector .iti__dial-code {
            margin-left: auto;
            padding-left: .75rem;
            font-variant-numeric: tabular-nums;
        }

        .gfi-phone-country-selector .iti__country.iti__highlight,
        .gfi-phone-country-selector .iti__country:hover {
            background: #f0f7f3;
            color: #075b43;
        }

        .gfi-phone-country-selector .iti__dial-code {
            color: #60796e;
            font-variant-numeric: tabular-nums;
        }

        :is(.dark, .fi-dark) .gfi-phone-field {
            --iti-border-color: rgb(255 255 255 / 16%);
            --iti-country-selector-bg: transparent;
            --iti-icon-color: #a8bbb1;
            --iti-hover-color: transparent;
            color: #e8f2ef;
        }

        :is(.dark, .fi-dark) .gfi-phone-field .iti {
            background: #091410;
            box-shadow: 0 1px 2px rgb(0 0 0 / 20%), 0 0 0 1px rgb(255 255 255 / 14%);
        }

        :is(.dark, .fi-dark) .gfi-phone-field .iti:focus-within {
            background: transparent;
            box-shadow: 0 0 0 2px rgb(0 201 154 / 75%);
        }

        :is(.dark, .fi-dark) .gfi-phone-field .iti__selected-dial-code {
            color: #a8c3b5;
        }

        :is(.dark, .fi-dark) .gfi-phone-country-selector {
            border-color: #263b32 !important;
            background: #08160f !important;
            color: #e8f2ef;
            box-shadow: 0 10px 24px rgb(0 0 0 / 30%) !important;
        }

        :is(.dark, .fi-dark) .gfi-phone-country-selector .iti__search-input {
            border-color: #153c2e;
            background-color: #0b1b14;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%238aa39a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-4-4'/%3E%3C/svg%3E");
            color: #e8f2ef;
        }

        :is(.dark, .fi-dark) .gfi-phone-country-selector .iti__search-input:focus {
            border-color: #00c99a;
            background-color: #0b1b14;
            box-shadow: 0 0 0 2px rgb(0 201 154 / 15%);
        }

        :is(.dark, .fi-dark) .gfi-phone-country-selector .iti__country-list {
            border-top-color: #1c362b;
        }

        :is(.dark, .fi-dark) .gfi-phone-country-selector .iti__country.iti__highlight,
        :is(.dark, .fi-dark) .gfi-phone-country-selector .iti__country:hover {
            background: rgb(52 211 153 / 10%);
            color: #d1fae5;
        }

        :is(.dark, .fi-dark) .gfi-phone-country-selector .iti__dial-code {
            color: #8aa99a;
        }

        @media (max-width: 640px) {
            .gfi-phone-country-selector {
                max-width: calc(100vw - 2rem);
            }

            .gfi-phone-country-selector .iti__country-list {
                max-height: min(22rem, 50vh);
            }
        }
    </style>
@endonce

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div wire:ignore {{ $getExtraAttributeBag()->class(['gfi-phone-field']) }} x-data="{
        instance: null,
        input: null,
        statePath: @js($getStatePath()),
        countryPath: @js($getCountryStatePath()),
        selectedCountry: @js($get($getCountryStatePath(), true)),
        outputFormat: @js($getOutputFormat()),
        focusFormat: @js($getFocusFormat()),
        formatOnDisplay: @js($shouldFormatOnDisplay()),
        customPlaceholder: {!! $getCustomPlaceholderExpression() ?? 'null' !!},
        options: @js($getIntlTelInputOptions()),
        assetBaseUrl: @js($assetBaseUrl),
        lookupCountryByIp: @js($shouldLookupCountryByIp()),
        ipLookupUrl: @js($getIpLookupUrl()),
        cookieName: @js($getRememberCountryCookie()),
        onInput: null,
        onCountryChange: null,
        onFocus: null,
        onBlur: null,
        async init() {
            this.input = this.$refs.phone;
            const initialDisplayValue = this.input.value;

            const libraryLoaded = await this.waitForLibrary();

            if (!libraryLoaded) {
                console.error('Filament Phone Input: intl-tel-input assets could not be loaded.');
                return;
            }
    
            const rememberedCountry = this.readCountryCookie();
    
            if (rememberedCountry && !this.input.value.startsWith('+')) {
                this.options.initialCountry = rememberedCountry.toLowerCase();
            } else if (this.selectedCountry) {
                this.options.initialCountry = this.selectedCountry.toLowerCase();
            }
    
            if (this.lookupCountryByIp && !rememberedCountry && !this.selectedCountry) {
                this.options.initialCountry = '';
                this.options.initialCountryLookup = async () => {
                    const response = await fetch(this.ipLookupUrl, { headers: { Accept: 'application/json' } });
    
                    if (!response.ok) {
                        throw new Error('Country lookup failed.');
                    }
    
                    const location = await response.json();
    
                    return location.country_code ?? location.countryCode ?? location.country;
                };
            }
    
            if (this.options.dropdownParentSelector) {
                this.options.dropdownParent = document.querySelector(this.options.dropdownParentSelector);
                delete this.options.dropdownParentSelector;
            }
    
            if (this.options.fullscreenParentSelector) {
                this.options.fullscreenParent = document.querySelector(this.options.fullscreenParentSelector);
                delete this.options.fullscreenParentSelector;
            }

            if (this.customPlaceholder) {
                this.options.customPlaceholder = this.customPlaceholder;
            }
    
            if (@js(config('filament-phone-input.load_utils', true))) {
                this.options.loadUtils = () => import(`${this.assetBaseUrl}/js/utils.js`);
            }
    
            this.instance = window.intlTelInput(this.input, this.options);
            this.onInput = () => this.syncValue();
            this.onCountryChange = () => this.syncCountry();
            this.onFocus = () => this.applyFocusFormat();
            this.onBlur = () => this.restoreDisplayFormat();
            this.input.addEventListener('input', this.onInput);
            this.input.addEventListener('focus', this.onFocus);
            this.input.addEventListener('blur', this.onBlur);
            this.input.addEventListener('countrychange', this.onCountryChange);
            this.instance.promise?.then(() => {
                if (!this.formatOnDisplay) {
                    this.input.value = initialDisplayValue;
                }

                this.syncValue();
            });
            this.syncCountry();
        },
        async waitForLibrary() {
            const deadline = Date.now() + 5000;

            while (typeof window.intlTelInput !== 'function' && Date.now() < deadline) {
                await new Promise((resolve) => window.setTimeout(resolve, 50));
            }

            return typeof window.intlTelInput === 'function';
        },
        applyFocusFormat() {
            if (!this.instance || !this.focusFormat) return;

            try {
                this.input.value = this.instance.getNumber(this.focusFormat);
            } catch (_) {
                // Keep the current display if formatting utilities are unavailable.
            }
        },
        restoreDisplayFormat() {
            if (!this.instance) return;

            this.syncValue();

            if (!this.focusFormat) return;

            try {
                const number = this.instance.getNumber('E164');

                if (number) {
                    this.instance.setNumber(number);
                }
            } catch (_) {
                // Keep the current display if formatting utilities are unavailable.
            }
        },
        syncValue() {
            if (!this.instance) return;
    
            let value = this.input.value.trim();
    
            if (!value) {
                value = '';
            } else {
                try {
                    value = this.instance.getNumber(this.outputFormat) || value;
                } catch (_) {
                    // Keep partial input in Livewire so normal server-side validation can explain it.
                }
            }
    
            this.$wire.$set(this.statePath, value, false);
            this.syncCountry();
        },
        syncCountry() {
            const selectedCountry = this.instance?.getSelectedCountry();
            const country = selectedCountry?.iso2;
    
            if (!country) return;

            this.syncCountryTooltip(selectedCountry);
    
            this.selectedCountry = country.toUpperCase();
            this.$wire.$set(this.countryPath, this.selectedCountry, false);
    
            if (this.cookieName) {
                const secure = window.location.protocol === 'https:' ? '; Secure' : '';
                document.cookie = `${this.cookieName}=${this.selectedCountry}; Max-Age=2592000; Path=/; SameSite=Lax${secure}`;
            }
        },
        syncCountryTooltip(country) {
            const selectedCountry = this.$el.querySelector('.iti__selected-country');

            if (!selectedCountry || !country?.name) return;

            const content = `${country.name} (+${country.dialCode})`;

            if (selectedCountry._tippy) {
                selectedCountry._tippy.setContent(content);

                return;
            }

            selectedCountry.removeAttribute('title');
            selectedCountry.setAttribute('x-tooltip', `{ content: ${JSON.stringify(content)}, theme: $store.theme, allowHTML: false }`);

            if (window.Alpine?.initTree) {
                window.Alpine.initTree(selectedCountry);
            } else {
                selectedCountry.setAttribute('title', content);
            }
        },
        readCountryCookie() {
            if (!this.cookieName) return null;
    
            const prefix = `${this.cookieName}=`;
            const cookie = document.cookie.split('; ').find((value) => value.startsWith(prefix));
    
            return cookie ? decodeURIComponent(cookie.substring(prefix.length)).toUpperCase() : null;
        },
        destroy() {
            this.input?.removeEventListener('input', this.onInput);
            this.input?.removeEventListener('focus', this.onFocus);
            this.input?.removeEventListener('blur', this.onBlur);
            this.input?.removeEventListener('countrychange', this.onCountryChange);
            this.instance?.destroy();
        },
    }">
        @php
            $inputAttributes = $getExtraInputAttributeBag()
                ->merge([
                    ...$getAccessibilityAttributes(),
                    'autofocus' => $isAutofocused(),
                    'autocomplete' => 'tel',
                    'disabled' => $isDisabled(),
                    'id' => $getId(),
                    'inputmode' => 'tel',
                    'placeholder' => $getPlaceholderText() ?? __('filament-phone-input::phone.placeholder'),
                    'readonly' => $isReadOnly(),
                    'required' => $isRequired() && ! $isDisabled() && ! $isReadOnly(),
                    'type' => 'tel',
                    $applyStateBindingModifiers('wire:model') => $getStatePath(),
                ], escape: false)
                ->class(['fi-input', 'gfi-phone-input']);
        @endphp

        <input x-ref="phone" {{ $inputAttributes }}>
    </div>
</x-dynamic-component>
