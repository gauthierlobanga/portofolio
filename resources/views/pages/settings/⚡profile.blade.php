<?php

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Paramètres du profil')] class extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    public bool $publicLearningProfile = false;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->publicLearningProfile = (bool) Auth::user()->public_learning_profile;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            ...$this->profileRules($user->id),
            'publicLearningProfile' => ['required', 'boolean'],
        ]);

        $publicLearningProfile = $validated['publicLearningProfile'];
        unset($validated['publicLearningProfile']);
        $user->fill($validated);
        $user->public_learning_profile = $publicLearningProfile;

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profil mis à jour.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<x-pages::settings.layout :heading="__('Profil')" :subheading="__('Modifiez votre compte et choisissez si votre parcours apparaît dans la communauté.')">
    <form wire:submit="updateProfileInformation" class="w-full space-y-6" data-no-global-animations>
        <flux:input wire:model="name" :label="__('Nom complet')" type="text" required autofocus autocomplete="name" />

        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900/60">
            <flux:checkbox wire:model="publicLearningProfile" :label="__('Afficher mon profil d’apprentissage dans la communauté')" />
            <p class="mt-2 pl-7 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ __('Si vous activez cette option, votre nom, votre avatar, les formations approuvées que vous suivez, les compétences associées et les projets épinglés seront visibles. Votre adresse e-mail et votre téléphone resteront privés.') }}</p>
        </div>

        <div>
            <flux:input wire:model="email" :label="__('Adresse e-mail')" type="email" required autocomplete="email" />

            @if ($this->hasUnverifiedEmail)
                <div>
                    <flux:text class="mt-4">
                        {{ __('Votre adresse e-mail n’est pas encore vérifiée.') }}

                        <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                            {{ __('Renvoyer l’e-mail de vérification') }}
                        </flux:link>
                    </flux:text>

                    @if (session('status') === 'verification-link-sent')
                        <flux:text class="mt-2 font-medium !text-emerald-600 dark:!text-emerald-400">
                            {{ __('Un nouveau lien de vérification vient de vous être envoyé.') }}
                        </flux:text>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <div class="flex w-full items-center justify-end sm:w-auto">
                <flux:button variant="primary" type="submit" class="w-full sm:w-auto" data-test="update-profile-button">
                    {{ __('Enregistrer les modifications') }}
                </flux:button>
            </div>
        </div>
    </form>

    @if ($this->showDeleteUser)
        <div class="mt-12 pt-8 border-t border-zinc-200/80 dark:border-zinc-800/80">
            <livewire:pages::settings.delete-user-form />
        </div>
    @endif
</x-pages::settings.layout>
