<?php

namespace App\Livewire;

use App\Actions\Newsletter\SubscribeToNewsletter;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

class NewsletterSubscribe extends Component
{
    #[Validate('required|email:rfc|max:254', message: 'Veuillez entrer une adresse e-mail valide.', as: 'adresse e-mail')]
    public string $email = '';

    #[Locked]
    public string $source = 'formulaire';

    #[Locked]
    public string $origin = 'post_show';

    #[Locked]
    public string $variant = 'default';

    public bool $subscribed = false;

    /**
     * Handle the newsletter subscription form submission.
     *
     * Validates the input, creates a newsletter record with a confirmation token,
     * resets the email field and sets the subscribed flag to true, then shows a toast.
     */
    public function submit(SubscribeToNewsletter $subscribeToNewsletter): void
    {
        $this->email = Str::lower(trim($this->email));
        $this->validate();

        $subscribeToNewsletter($this->email, $this->source, $this->origin);

        $this->reset('email');
        $this->subscribed = true;

        Flux::toast(
            heading: 'Demande prise en compte',
            text: 'Si cette adresse peut être inscrite, un courriel de confirmation sera envoyé.',
            variant: 'success',
        );
    }

    /**
     * Render the Livewire component view.
     *
     * @return View|string
     */
    public function render(): View
    {
        return view('livewire.newsletter-subscribe');
    }
}
