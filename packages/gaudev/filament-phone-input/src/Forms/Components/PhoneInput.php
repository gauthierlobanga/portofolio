<?php

namespace Gaudev\FilamentPhoneInput\Forms\Components;

use Closure;
use Filament\Forms\Components\Concerns\CanBeReadOnly;
use Filament\Forms\Components\Concerns\HasExtraInputAttributes;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\RawJs;
use Gaudev\FilamentPhoneInput\PhoneInputNumberType;
use Gaudev\FilamentPhoneInput\Rules\PhoneNumberRule;
use Gaudev\FilamentPhoneInput\Support\PhoneNumberFormatter;
use libphonenumber\PhoneNumberType;

class PhoneInput extends Field
{
    use CanBeReadOnly;
    use HasExtraInputAttributes;

    protected string $view = 'filament-phone-input::components.phone-input';

    protected string|Closure|null $countryFieldName = null;

    protected string|Closure|null $explicitCountryStatePath = null;

    protected bool $countryStatePathIsAbsolute = false;

    protected string|Closure|null $defaultCountry = null;

    protected string|Closure|null $initialCountry = null;

    protected ?Closure $ipLookupCallback = null;

    protected bool|Closure $lookupCountryByIp = false;

    protected string|Closure|null $ipLookupUrl = null;

    protected bool|string|Closure|null $rememberCountryCookie = null;

    protected array|string|Closure|null $onlyCountries = null;

    /** @var array<string>|string|Closure|null */
    protected array|string|Closure|null $validationCountries = null;

    /** @var array<string>|string|Closure|null */
    protected array|string|Closure|null $excludedCountries = null;

    /** @var array<string>|string|Closure|null */
    protected array|string|Closure|null $countryOrder = null;

    /** @var array<string>|Closure */
    protected array|Closure $types = [];

    protected bool|Closure $isLenient = false;

    protected bool|Closure $shouldValidatePhone = false;

    protected string|Closure|null $outputFormat = null;

    protected string|Closure|null $numberDisplayFormat = null;

    protected bool|Closure $formatOnDisplay = true;

    protected string|PhoneInputNumberType|Closure|false $focusNumberFormat = false;

    protected string|RawJs|Closure|null $customPlaceholder = null;

    protected string|Closure|null $locale = null;

    protected string|Closure|null $placeholderText = null;

    protected string|Closure|null $placeholderNumberPolicy = null;

    protected string|Closure|null $placeholderNumberType = null;

    protected string|Closure|null $countrySelectorMode = null;

    protected string|Closure|null $countryNameLocale = null;

    /** @var array<string, mixed>|Closure */
    protected array|Closure $uiTranslations = [];

    /** @var array<string, mixed>|Closure */
    protected array|Closure $customOptions = [];

    protected bool|Closure $isCountrySearchEnabled = true;

    protected bool|Closure $areFlagsVisible = true;

    protected bool|Closure $isDialCodeSeparate = true;

    protected bool|Closure $isStrictMode = true;

    protected bool|Closure $isFormatAsYouTypeEnabled = true;

    protected bool|Closure $isDropdownWidthMatched = true;

    protected bool|Closure $allowNumberExtensions = false;

    protected bool|Closure $allowPhonewords = false;

    protected string|Closure|null $containerClass = null;

    protected string|Closure|null $dropdownContainer = null;

    protected string|Closure|null $fullscreenContainer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->afterStateHydrated(function (PhoneInput $component, mixed $state, Get $get, Set $set): void {
            $countryStatePath = $component->getCountryStatePath();
            $country = $get($countryStatePath, true);
            $parts = app(PhoneNumberFormatter::class)->split(
                is_string($state) ? $state : null,
                is_string($country) ? $country : $component->getDefaultCountry(),
            );

            $component->state($parts['number']);
            $set($countryStatePath, $parts['country'], true);
        });

        $this->dehydrateStateUsing(function (PhoneInput $component, mixed $state, Get $get): ?string {
            $country = $get($component->getCountryStatePath(), true);

            return app(PhoneNumberFormatter::class)->format(
                is_string($state) ? $state : null,
                is_string($country) ? $country : $component->getDefaultCountry(),
                $component->getOutputFormat(),
            );
        });

        $this->rule(function (PhoneInput $component): PhoneNumberRule {
            return new PhoneNumberRule(
                $component->getCountryStatePath(),
                $component->getValidationCountries(),
                $component->getExcludedCountries(),
                $component->getTypes(),
                $component->isLenient(),
            );
        }, fn (PhoneInput $component): bool => (bool) $component->evaluate($component->shouldValidatePhone));
    }

    public function countryField(string|Closure $name): static
    {
        $this->countryFieldName = $name;
        $this->explicitCountryStatePath = null;
        $this->countryStatePathIsAbsolute = false;

        return $this;
    }

    public function countryStatePath(string|Closure $path, bool $isAbsolute = false): static
    {
        $this->explicitCountryStatePath = $path;
        $this->countryStatePathIsAbsolute = $isAbsolute;

        return $this;
    }

    public function getCountryFieldName(): string
    {
        return (string) ($this->evaluate($this->countryFieldName) ?? 'phone_country');
    }

    public function getCountryStatePath(): string
    {
        $explicitPath = $this->evaluate($this->explicitCountryStatePath);

        if (is_string($explicitPath) && $explicitPath !== '') {
            if ($this->countryStatePathIsAbsolute) {
                return $explicitPath;
            }

            return $this->siblingStatePath($explicitPath);
        }

        return $this->siblingStatePath($this->getCountryFieldName());
    }

    public function defaultCountry(string|Closure|null $country = null): static
    {
        $this->defaultCountry = $country;

        return $this;
    }

    public function initialCountry(string|Closure|null $country): static
    {
        $this->initialCountry = $country;

        return $this;
    }

    public function getDefaultCountry(): string
    {
        $country = $this->evaluate($this->initialCountry) ?? $this->evaluate($this->defaultCountry);

        if (blank($country) && $this->ipLookupCallback !== null) {
            $country = $this->evaluate($this->ipLookupCallback);
        }

        $country ??= config('filament-phone-input.default_country', 'US');

        return app(PhoneNumberFormatter::class)->country(is_string($country) ? $country : null);
    }

    public function lookupCountryByIp(bool|Closure $condition = true, string|Closure|null $url = null): static
    {
        $this->lookupCountryByIp = $condition;
        $this->ipLookupUrl = $url;

        return $this;
    }

    public function ipLookup(bool|Closure $condition = true, string|Closure|null $url = null): static
    {
        if ($condition instanceof Closure) {
            return $this->ipLookupCallback($condition);
        }

        return $this->lookupCountryByIp($condition, $url);
    }

    public function ipLookupCallback(Closure $callback): static
    {
        $this->ipLookupCallback = $callback;
        $this->lookupCountryByIp = true;

        return $this;
    }

    public function enableIpLookup(bool|Closure $condition = true): static
    {
        $this->lookupCountryByIp = $condition;

        return $this;
    }

    public function disableLookup(): static
    {
        $this->lookupCountryByIp = false;

        return $this;
    }

    public function disableIpLookup(bool|Closure $condition = true): static
    {
        $this->lookupCountryByIp = fn (PhoneInput $component): bool => ! $component->evaluate($condition);

        return $this;
    }

    public function rememberCountryInCookie(string|Closure|null $name = 'phone_country'): static
    {
        $this->rememberCountryCookie = $name;

        return $this;
    }

    public function cookieName(string|Closure|null $name = null): static
    {
        return $this->rememberCountryInCookie($name);
    }

    public function cookie(bool|string|Closure|null $name = true): static
    {
        $this->rememberCountryCookie = $name === true ? 'phone_country' : $name;

        return $this;
    }

    /** @param array<string>|string|Closure|null $countries */
    public function country(array|string|Closure|null $countries): static
    {
        return $this->onlyCountries($countries);
    }

    /** @param array<string>|string|Closure|null $countries */
    public function onlyCountries(array|string|Closure|null $countries): static
    {
        $this->onlyCountries = $countries;
        $this->shouldValidatePhone = true;

        return $this;
    }

    /** @param array<string>|string|Closure|null $countries */
    public function countries(array|string|Closure|null $countries): static
    {
        return $this->onlyCountries($countries);
    }

    /** @param array<string>|string|Closure|null $countries */
    public function excludedCountries(array|string|Closure|null $countries): static
    {
        $this->excludedCountries = $countries;
        $this->shouldValidatePhone = true;

        return $this;
    }

    /** @param array<string>|string|Closure|null $countries */
    public function excludeCountries(array|string|Closure|null $countries): static
    {
        return $this->excludedCountries($countries);
    }

    /** @param array<string>|string|Closure|null $countries */
    public function countryOrder(array|string|Closure|null $countries): static
    {
        $this->countryOrder = $countries;

        return $this;
    }

    /** @param array<string>|string|Closure|null $countries */
    public function preferredCountries(array|string|Closure|null $countries): static
    {
        return $this->countryOrder($countries);
    }

    public function type(string|PhoneNumberType|array|Closure $types): static
    {
        $this->types = $types;
        $this->shouldValidatePhone = true;

        return $this;
    }

    public function validateFor(
        string|array|Closure $country = 'AUTO',
        string|PhoneNumberType|array|Closure|null $type = null,
        bool|Closure $lenient = false,
    ): static {
        $this->shouldValidatePhone = true;
        $this->validationCountries = $country;
        $this->types = $type ?? [];
        $this->isLenient = $lenient;

        return $this;
    }

    public function lenient(bool|Closure $condition = true): static
    {
        $this->isLenient = $condition;
        $this->shouldValidatePhone = true;

        return $this;
    }

    public function validatePhone(bool|Closure $condition = true): static
    {
        $this->shouldValidatePhone = $condition;

        return $this;
    }

    public function validationNumberTypes(string|PhoneNumberType|array|Closure $types): static
    {
        return $this->type($types);
    }

    public function outputFormat(string|PhoneInputNumberType|Closure $format): static
    {
        $this->outputFormat = $format;

        return $this;
    }

    public function formatAs(string|PhoneInputNumberType|Closure $format): static
    {
        return $this->outputFormat($format);
    }

    public function numberFormat(string|PhoneInputNumberType|Closure $format): static
    {
        return $this->outputFormat($format);
    }

    public function inputFormat(string|PhoneInputNumberType|Closure $format): static
    {
        return $this->outputFormat($format);
    }

    public function inputNumberFormat(string|PhoneInputNumberType|Closure $format): static
    {
        return $this->outputFormat($format);
    }

    public function getOutputFormat(): string
    {
        $format = $this->evaluate($this->outputFormat) ?? config('filament-phone-input.output_format', 'E164');

        return $format instanceof PhoneInputNumberType ? $format->value : (string) $format;
    }

    public function getDisplayFormat(): string
    {
        $format = $this->evaluate($this->numberDisplayFormat) ?? config('filament-phone-input.number_display_format', 'NATIONAL');

        return $format instanceof PhoneInputNumberType ? $format->value : (string) $format;
    }

    public function getIntlDisplayFormat(): string
    {
        $format = $this->getDisplayFormat();

        return in_array($format, ['E164', 'INTERNATIONAL', 'NATIONAL'], true)
            ? $format
            : 'INTERNATIONAL';
    }

    public function getFocusFormat(): ?string
    {
        $format = $this->evaluate($this->focusNumberFormat);

        return $format instanceof PhoneInputNumberType ? $format->value : (is_string($format) ? $format : null);
    }

    public function shouldFormatOnDisplay(): bool
    {
        return (bool) $this->evaluate($this->formatOnDisplay);
    }

    public function displayFormat(string|PhoneInputNumberType|Closure $format): static
    {
        $this->numberDisplayFormat = $format;

        return $this;
    }

    public function numberDisplayFormat(string|PhoneInputNumberType|Closure $format): static
    {
        return $this->displayFormat($format);
    }

    public function displayNumberFormat(string|PhoneInputNumberType|Closure $format): static
    {
        return $this->displayFormat($format);
    }

    public function formatOnDisplay(bool|Closure $condition = true): static
    {
        $this->formatOnDisplay = $condition;

        return $this;
    }

    public function focusNumberFormat(string|PhoneInputNumberType|Closure|false $format = false): static
    {
        $this->focusNumberFormat = $format;

        return $this;
    }

    public function placeholder(string|Closure|null $placeholder): static
    {
        $this->placeholderText = $placeholder;

        return parent::placeholder($placeholder);
    }

    public function placeholderNumberPolicy(string|Closure $policy): static
    {
        $this->placeholderNumberPolicy = $policy;

        return $this;
    }

    public function autoPlaceholder(string|Closure $policy = 'POLITE'): static
    {
        $this->placeholderNumberPolicy = $policy;

        return $this;
    }

    public function customPlaceholder(string|RawJs|Closure|null $placeholder): static
    {
        $this->customPlaceholder = $placeholder;

        return $this;
    }

    public function getCustomPlaceholderExpression(): ?string
    {
        $placeholder = $this->evaluate($this->customPlaceholder);

        if ($placeholder instanceof RawJs) {
            return $placeholder->toHtml();
        }

        if (is_string($placeholder)) {
            return RawJs::from($placeholder)->toHtml();
        }

        return null;
    }

    public function placeholderNumberType(string|Closure $type): static
    {
        $this->placeholderNumberType = $type;

        return $this;
    }

    public function countrySelectorMode(string|Closure $mode): static
    {
        $this->countrySelectorMode = $mode;

        return $this;
    }

    public function disableCountrySelector(bool|Closure $condition = true): static
    {
        $this->countrySelectorMode = fn (PhoneInput $component): string => $component->evaluate($condition) ? 'OFF' : 'AUTO';

        return $this;
    }

    public function allowDropdown(bool|Closure $condition = true): static
    {
        $this->countrySelectorMode = fn (PhoneInput $component): string => $component->evaluate($condition) ? 'AUTO' : 'OFF';

        return $this;
    }

    public function useFullscreenPopup(bool|Closure $condition = true): static
    {
        $this->countrySelectorMode = fn (PhoneInput $component): string => $component->evaluate($condition) ? 'FULLSCREEN' : 'DROPDOWN';

        return $this;
    }

    public function disallowDropdown(): static
    {
        $this->countrySelectorMode = 'OFF';

        return $this;
    }

    public function showFlags(bool|Closure $condition = true): static
    {
        $this->areFlagsVisible = $condition;

        return $this;
    }

    public function searchable(bool|Closure $condition = true): static
    {
        $this->isCountrySearchEnabled = $condition;

        return $this;
    }

    public function countrySearch(bool|Closure $condition = true): static
    {
        return $this->searchable($condition);
    }

    public function separateDialCode(bool|Closure $condition = true): static
    {
        $this->isDialCodeSeparate = $condition;

        return $this;
    }

    public function showSelectedDialCode(bool|Closure $condition = true): static
    {
        return $this->separateDialCode($condition);
    }

    public function strictMode(bool|Closure $condition = true): static
    {
        $this->isStrictMode = $condition;

        return $this;
    }

    public function formatAsYouType(bool|Closure $condition = true): static
    {
        $this->isFormatAsYouTypeEnabled = $condition;

        return $this;
    }

    public function autoFormat(bool|Closure $condition = true): static
    {
        return $this->formatAsYouType($condition);
    }

    public function matchDropdownWidth(bool|Closure $condition = true): static
    {
        $this->isDropdownWidthMatched = $condition;

        return $this;
    }

    public function fixDropdownWidth(bool|Closure $condition = true): static
    {
        return $this->matchDropdownWidth($condition);
    }

    public function countryNameLocale(string|Closure $locale): static
    {
        $this->countryNameLocale = $locale;

        return $this;
    }

    public function locale(string|Closure $locale): static
    {
        $this->locale = $locale;
        $this->countryNameLocale = $locale;

        return $this;
    }

    /** @param array<string, mixed>|Closure $translations */
    public function uiTranslations(array|Closure $translations): static
    {
        $this->uiTranslations = $translations;

        return $this;
    }

    /** @param array<string, mixed>|Closure $translations */
    public function i18n(array|Closure $translations): static
    {
        return $this->uiTranslations($translations);
    }

    /** @param array<string, mixed>|Closure $options */
    public function customOptions(array|Closure $options): static
    {
        $this->customOptions = $options;

        return $this;
    }

    public function containerClass(string|Closure|null $class): static
    {
        $this->containerClass = $class;

        return $this;
    }

    public function customContainer(string|Closure|null $class): static
    {
        return $this->containerClass($class);
    }

    public function dropdownContainer(string|Closure|null $selector): static
    {
        $this->dropdownContainer = $selector;

        return $this;
    }

    public function dropdownParent(string|Closure|null $selector): static
    {
        return $this->dropdownContainer($selector);
    }

    public function fullscreenContainer(string|Closure|null $selector): static
    {
        $this->fullscreenContainer = $selector;

        return $this;
    }

    public function allowNumberExtensions(bool|Closure $condition = true): static
    {
        $this->allowNumberExtensions = $condition;

        return $this;
    }

    public function allowPhonewords(bool|Closure $condition = true): static
    {
        $this->allowPhonewords = $condition;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getIntlTelInputOptions(): array
    {
        $options = [
            'countrySearch' => (bool) $this->evaluate($this->isCountrySearchEnabled),
            'countrySelectorMode' => $this->evaluate($this->countrySelectorMode) ?? config('filament-phone-input.country_selector_mode', 'AUTO'),
            'countryNameLocale' => $this->evaluate($this->countryNameLocale) ?? $this->evaluate($this->locale) ?? config('filament-phone-input.country_name_locale'),
            'formatAsYouType' => (bool) $this->evaluate($this->isFormatAsYouTypeEnabled),
            'initialCountry' => mb_strtolower($this->getDefaultCountry()),
            'numberDisplayFormat' => $this->getIntlDisplayFormat(),
            'placeholderNumberPolicy' => $this->evaluate($this->placeholderNumberPolicy) ?? config('filament-phone-input.placeholder_number_policy', 'POLITE'),
            'placeholderNumberType' => $this->evaluate($this->placeholderNumberType) ?? config('filament-phone-input.placeholder_number_type', 'MOBILE'),
            'separateDialCode' => (bool) $this->evaluate($this->isDialCodeSeparate),
            'showFlags' => (bool) $this->evaluate($this->areFlagsVisible),
            'strictMode' => (bool) $this->evaluate($this->isStrictMode),
            'matchDropdownWidth' => (bool) $this->evaluate($this->isDropdownWidthMatched),
            'uiTranslations' => $this->evaluate($this->uiTranslations) ?: config('filament-phone-input.ui_translations', []),
            'classNames' => [
                'container' => trim('gfi-phone '.(string) ($this->evaluate($this->containerClass) ?? '')),
                'input' => 'gfi-phone-input',
                'countrySelector' => 'gfi-phone-country-selector',
                'countrySelectorContainer' => 'gfi-phone-country-selector-container',
            ],
            'allowNumberExtensions' => (bool) $this->evaluate($this->allowNumberExtensions),
            'allowPhonewords' => (bool) $this->evaluate($this->allowPhonewords),
        ];

        $onlyCountries = $this->getOnlyCountries();

        if ($onlyCountries !== null) {
            $options['onlyCountries'] = array_map(mb_strtolower(...), $onlyCountries);
        }

        if ($excludedCountries = $this->getExcludedCountries()) {
            $options['excludeCountries'] = array_map(mb_strtolower(...), $excludedCountries);
        }

        if ($countryOrder = $this->getCountryOrder()) {
            $options['countryOrder'] = array_map(mb_strtolower(...), $countryOrder);
        }

        if ($this->evaluate($this->lookupCountryByIp) && $this->ipLookupCallback === null) {
            $options['initialCountry'] = '';
        }

        if ($this->getTypes() !== []) {
            $options['allowedNumberTypes'] = $this->getTypes();
        }

        if ($this->evaluate($this->allowNumberExtensions) || $this->evaluate($this->allowPhonewords)) {
            $options['strictMode'] = false;
        }

        if ($dropdownContainer = $this->evaluate($this->dropdownContainer)) {
            $options['dropdownParentSelector'] = $dropdownContainer;
        }

        if ($fullscreenContainer = $this->evaluate($this->fullscreenContainer)) {
            $options['fullscreenParentSelector'] = $fullscreenContainer;
        }

        return array_replace($options, $this->evaluate($this->customOptions) ?? []);
    }

    public function shouldLookupCountryByIp(): bool
    {
        return $this->ipLookupCallback === null && (bool) $this->evaluate($this->lookupCountryByIp);
    }

    public function getIpLookupUrl(): string
    {
        return (string) ($this->evaluate($this->ipLookupUrl) ?? config('filament-phone-input.ip_lookup_url'));
    }

    public function getPlaceholderText(): ?string
    {
        $placeholder = $this->evaluate($this->placeholderText);

        return is_string($placeholder) ? $placeholder : null;
    }

    public function getRememberCountryCookie(): ?string
    {
        $name = $this->evaluate($this->rememberCountryCookie);

        if ($name === false) {
            return null;
        }

        $name ??= config('filament-phone-input.remember_country_cookie');

        if ($name === true) {
            return 'phone_country';
        }

        return is_string($name) && $name !== '' ? $name : null;
    }

    /** @return list<string>|null */
    public function getOnlyCountries(): ?array
    {
        return $this->normalizeCountryList($this->evaluate($this->onlyCountries));
    }

    /** @return list<string> */
    public function getExcludedCountries(): array
    {
        return $this->normalizeCountryList($this->evaluate($this->excludedCountries)) ?? [];
    }

    /** @return list<string> */
    public function getCountryOrder(): array
    {
        return $this->normalizeCountryList($this->evaluate($this->countryOrder)) ?? [];
    }

    /** @return list<string> */
    public function getValidationCountries(): array
    {
        $countries = $this->normalizeCountryList($this->evaluate($this->validationCountries));

        if ($countries === null || in_array('AUTO', $countries, true)) {
            return $this->getOnlyCountries() ?? [];
        }

        return $countries;
    }

    /** @return list<string> */
    public function getTypes(): array
    {
        $types = $this->evaluate($this->types);
        $types = is_array($types) ? $types : [$types];

        return array_values(array_filter(array_map(
            static fn (mixed $type): ?string => $type instanceof PhoneNumberType
                ? $type->name
                : (is_string($type) ? mb_strtoupper($type) : null),
            $types,
        )));
    }

    public function isLenient(): bool
    {
        return (bool) $this->evaluate($this->isLenient);
    }

    private function siblingStatePath(string $path): string
    {
        $segments = explode('.', $this->getStatePath());
        array_pop($segments);
        $segments[] = $path;

        return implode('.', $segments);
    }

    /** @return list<string>|null */
    private function normalizeCountryList(mixed $countries): ?array
    {
        if ($countries === null) {
            return null;
        }

        $countries = is_array($countries) ? $countries : explode(',', (string) $countries);
        $countries = array_map(static fn (mixed $country): string => mb_strtoupper(trim((string) $country)), $countries);

        return array_values(array_filter(array_unique($countries)));
    }
}
