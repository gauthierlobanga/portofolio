<?php

namespace Gaudev\FilamentPhoneInput\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Propaganistas\LaravelPhone\PhoneNumber;
use Propaganistas\LaravelPhone\Rules\Phone;
use Throwable;

class PhoneNumberRule implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    protected array $data = [];

    /**
     * @param  list<string>  $countries
     * @param  list<string>  $excludedCountries
     * @param  list<string>  $types
     */
    public function __construct(
        protected ?string $countryStatePath = null,
        protected array $countries = [],
        protected array $excludedCountries = [],
        protected array $types = [],
        protected bool $lenient = false,
    ) {
        $this->countries = array_map(mb_strtoupper(...), $countries);
        $this->excludedCountries = array_map(mb_strtoupper(...), $excludedCountries);
    }

    public function setData(array $data)
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $country = $this->countryStatePath
            ? (Arr::get($this->data, $this->countryStatePath) ?? Arr::get($this->data, preg_replace('/^data\./', '', $this->countryStatePath)))
            : null;
        $country = is_string($country) ? mb_strtoupper($country) : null;

        if ($country !== null && $this->excludedCountries !== [] && in_array($country, $this->excludedCountries, true)) {
            $fail('filament-phone-input::validation.phone');

            return;
        }

        if ($this->countries !== [] && $country !== null && ! in_array($country, $this->countries, true)) {
            $fail('filament-phone-input::validation.phone');

            return;
        }

        try {
            $phone = new PhoneNumber((string) $value, $country);

            if ($this->excludedCountries !== [] && in_array(mb_strtoupper($phone->getCountry() ?? ''), $this->excludedCountries, true)) {
                $fail('filament-phone-input::validation.phone');

                return;
            }
        } catch (Throwable) {
            $fail('filament-phone-input::validation.phone');

            return;
        }

        $rule = new Phone;

        if ($this->countryStatePath !== null) {
            $rule->countryField((string) preg_replace('/^data\./', '', $this->countryStatePath));
        }

        if ($this->countries !== []) {
            $rule->country($this->countries);
        }

        if ($this->types !== []) {
            $rule->type($this->types);
        }

        if ($this->lenient) {
            $rule->lenient();
        }

        $rule->setData($this->data)->validate($attribute, $value, $fail);
    }
}
