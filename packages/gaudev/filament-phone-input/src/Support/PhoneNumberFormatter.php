<?php

namespace Gaudev\FilamentPhoneInput\Support;

use Gaudev\FilamentPhoneInput\PhoneInputNumberType;
use Propaganistas\LaravelPhone\PhoneNumber;
use Throwable;

class PhoneNumberFormatter
{
    /**
     * @return array{number: string, country: string}
     */
    public function split(?string $number, ?string $fallbackCountry = null): array
    {
        $fallbackCountry = $this->country($fallbackCountry);
        $number = trim((string) $number);

        if ($number === '') {
            return ['number' => '', 'country' => $fallbackCountry];
        }

        try {
            $phoneNumber = new PhoneNumber($number, $fallbackCountry);
            $country = $phoneNumber->getCountry();

            if (is_string($country) && PhoneNumber::isValidCountry($country)) {
                return [
                    'number' => $phoneNumber->formatNational(),
                    'country' => mb_strtoupper($country),
                ];
            }
        } catch (Throwable) {
        }

        return ['number' => $number, 'country' => $fallbackCountry];
    }

    public function format(?string $number, ?string $country = null, string|PhoneInputNumberType $format = PhoneInputNumberType::E164): ?string
    {
        $number = trim((string) $number);

        if ($number === '') {
            return null;
        }

        $phoneNumber = new PhoneNumber($number, $this->country($country));

        $format = $format instanceof PhoneInputNumberType ? $format->value : mb_strtoupper($format);

        return match ($format) {
            'NATIONAL' => $phoneNumber->formatNational(),
            'INTERNATIONAL' => $phoneNumber->formatInternational(),
            'RFC3966' => $phoneNumber->formatRFC3966(),
            default => $phoneNumber->formatE164(),
        };
    }

    public function country(?string $country = null): string
    {
        $country = mb_strtoupper(trim((string) ($country ?: config('filament-phone-input.default_country', 'US'))));

        return PhoneNumber::isValidCountry($country)
            ? $country
            : 'US';
    }
}
