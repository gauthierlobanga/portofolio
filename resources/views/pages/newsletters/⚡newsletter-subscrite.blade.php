<?php

use App\Actions\Newsletter\SubscribeToNewsletter;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Attributes\Layout;

new #[Layout('layouts::main')] class extends Component
{
    #[Validate('required|email:rfc|max:254')]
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
        <form wire:submit="submit" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <div class="min-w-0">
                <flux:input type="email" wire:model="email" autocomplete="email" label="{{ __('Votre adresse e-mail') }}" placeholder="vous@exemple.com" />
                <flux:error name="email" />
            </div>
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit"
                class="min-h-11 justify-center gap-2 rounded-xl! px-5 shadow-sm shadow-emerald-950/10 transition hover:-translate-y-px">
                <flux:icon.arrow-path class="size-4 animate-spin" wire:loading wire:target="submit" />
                <span wire:loading.remove wire:target="submit">{{ __('S’abonner') }} <flux:icon.arrow-right class="ml-1 inline size-4" /></span>
                <span wire:loading wire:target="submit">{{ __('Envoi en cours…') }}</span>
            </flux:button>
        </form>
    @endif
</div>
