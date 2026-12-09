<?php

namespace Gaudev\FilamentPhoneInput\Infolists\Components;

use Closure;
use Filament\Infolists\Components\TextEntry;
use Gaudev\FilamentPhoneInput\PhoneInputNumberType;
use Gaudev\FilamentPhoneInput\Support\PhoneNumberFormatter;

class PhoneEntry extends TextEntry
{
    protected string|PhoneInputNumberType|Closure $displayFormat = PhoneInputNumberType::INTERNATIONAL;

    protected string|Closure|null $countryStatePath = null;

    public function displayFormat(string|PhoneInputNumberType|Closure $format): static
    {
        $this->displayFormat = $format;

        return $this;
    }

    public function countryStatePath(string|Closure|null $path): static
    {
        $this->countryStatePath = $path;

        return $this;
    }

    public function countryColumn(string|Closure|null $path): static
    {
        return $this->countryStatePath($path);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->formatStateUsing(function (mixed $state, mixed $record): ?string {
            $countryPath = $this->evaluate($this->countryStatePath);
            $country = is_string($countryPath) ? data_get($record, $countryPath) : null;
            $format = $this->evaluate($this->displayFormat);

            return app(PhoneNumberFormatter::class)->format(
                is_string($state) ? $state : null,
                is_string($country) ? $country : null,
                $format,
            );
        });
    }
}
