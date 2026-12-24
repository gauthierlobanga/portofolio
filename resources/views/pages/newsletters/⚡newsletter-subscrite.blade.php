<?php

use App\Actions\Newsletter\SubscribeToNewsletter;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Attributes\Layout;

new #[Layout('layouts::main')] class extends Component
{
    #[Validate('required|email:rfc|max:254', message: 'Veuillez entrer une adresse e-mail valide.', as: 'adresse e-mail')]
    public string $email = '';

    public bool $subscribed = false;

    public function submit(SubscribeToNewsletter $subscribeToNewsletter): void
    {
        $this->validate();

        $subscribeToNewsletter($this->email, 'formulaire', 'newsletter_page');

        $this->reset('email');
        $this->subscribed = true;
    }
};
?>

<div class="mx-auto max-w-2xl">
    @if($subscribed)
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 font-medium text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-100">{{ __('Merci ! Si cette adresse peut être inscrite, un courriel de confirmation vous sera envoyé.') }}</div>
    @else
        <form wire:submit="submit" novalidate class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <div class="min-w-0">
                <flux:input type="email" wire:model="email" autocomplete="email" label="{{ __('Votre adresse e-mail') }}" placeholder="vous@exemple.com" />
                <flux:error name="email" />
            </div>
            <flux:button type="submit" variant="primary" :loading="false" wire:loading.attr="disabled" wire:target="submit"
                class="min-h-11 justify-center rounded-xl! px-5 shadow-sm shadow-emerald-950/10 transition hover:-translate-y-px">
                <span wire:loading.remove wire:target="submit"
                    class="inline-flex items-center justify-center gap-2">
                    <span>{{ __('S’abonner') }}</span>
                    <flux:icon.arrow-right class="size-4 shrink-0" />
                </span>
                <span wire:loading.inline-flex wire:target="submit"
                    class="items-center justify-center gap-2">
                    <flux:icon.arrow-path class="size-4 shrink-0 animate-spin" />
                    <span>{{ __('Envoi en cours…') }}</span>
                </span>
            </flux:button>
        </form>
    @endif
</div>
