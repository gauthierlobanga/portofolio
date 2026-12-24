<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" novalidate class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Confirmer la suppression du compte ?') }}</flux:heading>

            <flux:subheading>
                {{ __('Cette action est définitive. Toutes les données de votre compte seront supprimées. Saisissez votre mot de passe pour confirmer.') }}
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Mot de passe')" type="password" viewable />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Annuler') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                {{ __('Supprimer définitivement') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
