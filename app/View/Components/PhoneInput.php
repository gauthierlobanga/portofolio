<?php

namespace App\View\Components;

use App\Services\PhoneInputService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class PhoneInput extends Component
{
    public array $countries;

    public string $initialNumber;

    public string $initialCountry;

    public string $id;

    public string $placeholder;

    public function __construct(
        public string $numberModel,
        public string $countryModel,
        ?string $number = null,
        ?string $country = null,
        ?string $id = null,
        ?string $placeholder = null,
        public bool $disabled = false,
    ) {
        $phoneInput = app(PhoneInputService::class);
        $parts = $phoneInput->split($number, $country ?? session('country'));

        $this->initialNumber = $parts['number'];
        $this->initialCountry = $parts['country'];
        $this->countries = $phoneInput->countries();
        $this->id = $id ?: 'phone-input-'.Str::uuid();
        $this->placeholder = $placeholder ?? __('Saisir un numéro');
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.phone-input');
    }
}
