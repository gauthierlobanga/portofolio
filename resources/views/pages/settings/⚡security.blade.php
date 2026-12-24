<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Title;
use Livewire\Component;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

new #[Title('Paramètres de sécurité')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;

    #[Locked]
    public bool $canManagePasskeys;

    #[Locked]
    public array $passkeys = [];

    public bool $showDeleteModal = false;

    #[Locked]
    public ?string $deletingPasskeyId = null;

    #[Locked]
    public string $deletingPasskeyName = '';

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        $this->canManagePasskeys = Features::canManagePasskeys();

        if ($this->canManagePasskeys) {
            $this->loadPasskeys();
        }
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }

    /**
     * Load the user's passkeys.
     */
    public function loadPasskeys(): void
    {
        if (! Features::canManagePasskeys()) {
            $this->passkeys = [];

            return;
        }

        $this->passkeys = auth()->user()->passkeys()
            ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
            ->latest()
            ->get()
            ->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at_diff' => $passkey->created_at->diffForHumans(),
                'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Show the delete confirmation modal.
     */
    public function confirmDelete(string $passkeyId): void
    {
        abort_unless(Features::canManagePasskeys(), 403);

        $passkey = auth()->user()->passkeys()->findOrFail($passkeyId);

        $this->deletingPasskeyId = $passkey->id;
        $this->deletingPasskeyName = $passkey->name;
        $this->showDeleteModal = true;
    }

    /**
     * Delete the passkey.
     */
    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        if (! Features::canManagePasskeys() || ! $this->deletingPasskeyId) {
            return;
        }

        $passkey = auth()->user()->passkeys()->findOrFail($this->deletingPasskeyId);

        $deletePasskey(auth()->user(), $passkey);

        $this->closeDeleteModal();
        $this->loadPasskeys();
    }

    /**
     * Close the delete confirmation modal.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPasskeyId = null;
        $this->deletingPasskeyName = '';
    }

    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }
}; ?>

<div>
<x-pages::settings.layout :heading="__('Mot de passe')" :subheading="__('Utilisez un mot de passe long et difficile à deviner pour protéger votre compte.')">
    <form method="POST" wire:submit="updatePassword" novalidate class="w-full space-y-6">
        <flux:input
            wire:model="current_password"
            :label="__('Mot de passe actuel')"
            type="password"
            required
            autocomplete="current-password"
            viewable
        />
        <flux:input
            wire:model="password"
            :label="__('Nouveau mot de passe')"
            type="password"
            required
            autocomplete="new-password"
            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
            viewable
        />
        <flux:input
            wire:model="password_confirmation"
            :label="__('Confirmer le mot de passe')"
            type="password"
            required
            autocomplete="new-password"
            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
            viewable
        />

        <div class="flex items-center gap-4 pt-2">
            <div class="flex w-full items-center justify-end sm:w-auto">
                <flux:button variant="primary" type="submit" class="w-full sm:w-auto" data-test="update-password-button">
                    {{ __('Mettre à jour le mot de passe') }}
                </flux:button>
            </div>
        </div>
    </form>

    @if ($canManageTwoFactor)
        <section class="mt-12 pt-8 border-t border-zinc-200/80 dark:border-zinc-800/80">
            <flux:heading size="lg">{{ __('Authentification à deux facteurs') }}</flux:heading>
            <flux:subheading>{{ __('Ajoutez une seconde étape de vérification à la connexion.') }}</flux:subheading>

            <div class="mt-6 flex flex-col w-full mx-auto space-y-6 text-sm" wire:cloak>
                @if ($twoFactorEnabled)
                    <div class="space-y-4">
                        <flux:text>
                            {{ __('Un code temporaire généré par votre application d’authentification vous sera demandé à chaque connexion.') }}
                        </flux:text>

                        <div class="flex justify-start">
                            <flux:button
                                variant="danger"
                                wire:click="disable"
                            >
                                {{ __('Désactiver la double authentification') }}
                            </flux:button>
                        </div>

                        <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />
                    </div>
                @else
                    <div class="space-y-4">
                        <flux:text variant="subtle">
                            {{ __('À chaque connexion, un code temporaire généré par votre application d’authentification vous sera demandé.') }}
                        </flux:text>

                        <flux:modal.trigger name="two-factor-setup-modal">
                            <flux:button
                                variant="primary"
                                wire:click="$dispatch('start-two-factor-setup')"
                            >
                                {{ __('Activer la double authentification') }}
                            </flux:button>
                        </flux:modal.trigger>

                        <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($canManagePasskeys)
        <section class="mt-12 pt-8 border-t border-zinc-200/80 dark:border-zinc-800/80">
            <flux:heading size="lg">{{ __('Clés d’accès') }}</flux:heading>
            <flux:subheading>{{ __('Gérez les clés d’accès qui vous permettent de vous connecter sans mot de passe.') }}</flux:subheading>
            <p class="mt-1 max-w-2xl text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                {{ __('Votre empreinte, votre visage ou le code de votre appareil reste sur celui-ci. GauDev ne reçoit ni ne stocke vos données biométriques.') }}
            </p>

            <div class="mt-6 flex flex-col w-full mx-auto space-y-6 text-sm" wire:cloak>
                <div class="overflow-hidden rounded-2xl border border-zinc-200/80 bg-zinc-50/50 dark:border-zinc-800/80 dark:bg-zinc-900/50">
                    @forelse ($passkeys as $passkey)
                        <div class="flex items-center justify-between p-4 transition-colors hover:bg-white dark:hover:bg-zinc-800/50 {{ ! $loop->last ? 'border-b border-zinc-200/80 dark:border-zinc-800/80' : '' }}">
                            <div class="flex items-center gap-4">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm ring-1 ring-black/5 dark:bg-zinc-800 dark:ring-white/10">
                                    <flux:icon.key class="size-5 text-zinc-500 dark:text-zinc-400" />
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2.5">
                                        <p class="font-medium tracking-tight">{{ $passkey['name'] }}</p>
                                        @if ($passkey['authenticator'])
                                            <flux:badge size="sm" class="bg-white dark:bg-zinc-800">{{ $passkey['authenticator'] }}</flux:badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ __('Ajoutée :time', ['time' => $passkey['created_at_diff']]) }}
                                        @if ($passkey['last_used_at_diff'])
                                            <span class="mx-1.5 opacity-40">/</span>
                                            {{ __('Utilisée pour la dernière fois :time', ['time' => $passkey['last_used_at_diff']]) }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <flux:button
                                variant="ghost"
                                size="sm"
                                icon="trash"
                                icon:variant="outline"
                                wire:click="confirmDelete(@js($passkey['id']))"
                                aria-label="{{ __('Supprimer la clé d’accès :name', ['name' => $passkey['name']]) }}"
                                class="text-red-500 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/50"
                            />
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center p-8 text-center">
                            <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-white shadow-sm ring-1 ring-black/5 dark:bg-zinc-800 dark:ring-white/10">
                                <flux:icon.key class="size-7 text-zinc-400 dark:text-zinc-500" />
                            </div>
                            <p class="font-medium text-zinc-900 dark:text-white">{{ __('Aucune clé d’accès enregistrée') }}</p>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Ajoutez une clé d’accès pour vous connecter sans mot de passe.') }}</p>
                        </div>
                    @endforelse
                </div>

                <div class="pt-2">
                    <x-passkey-registration />
                </div>
            </div>
        </section>
    @endif
</x-pages::settings.layout>

<flux:modal
    name="delete-passkey-modal"
    class="max-w-md md:min-w-md"
    @close="closeDeleteModal"
    wire:model="showDeleteModal"
>
    <div class="space-y-6">
        <div class="space-y-2">
            <flux:heading size="lg">{{ __('Supprimer cette clé d’accès ?') }}</flux:heading>
            <flux:text>
                {{ __('La clé « :name » ne pourra plus être utilisée pour vous connecter.', ['name' => $deletingPasskeyName]) }}
            </flux:text>
        </div>

        <div class="flex justify-end gap-3">
            <flux:button
                variant="outline"
                wire:click="closeDeleteModal"
            >
                {{ __('Annuler') }}
            </flux:button>
            <flux:button
                variant="danger"
                wire:click="deletePasskey"
            >
                {{ __('Supprimer la clé d’accès') }}
            </flux:button>
        </div>
    </div>
</flux:modal>
</div>
