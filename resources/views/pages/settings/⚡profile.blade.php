<?php

use App\Concerns\ProfileValidationRules;
use App\Services\PhoneInputService;
use App\Services\WebRiskUrlReputation;
use App\ValueObjects\UserPreferences;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Propaganistas\LaravelPhone\Rules\Phone;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Paramètres du profil')] class extends Component {
    use ProfileValidationRules;
    use WithFileUploads;

    public string $name = '';

    public string $firstName = '';

    public string $lastName = '';

    public string $telephone = '';

    public string $telephoneCountry = 'CD';

    public string $professionalTitle = '';

    public string $bio = '';

    public string $githubUrl = '';

    public string $linkedinUrl = '';

    public string $xUrl = '';

    public string $websiteUrl = '';

    public string $careerGoal = '';

    public string $emailFrequency = 'daily';

    public bool $publicLearningProfile = false;

    public $avatarUpload = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();
        $user->loadMissing('media');

        $this->name = (string) $user->name;
        $this->firstName = (string) ($user->getAttributes()['first_name'] ?? '');
        $this->lastName = (string) ($user->getAttributes()['last_name'] ?? '');
        $this->telephone = (string) ($user->getAttributes()['telephone'] ?? '');
        $phoneParts = app(PhoneInputService::class)->split($this->telephone, session('country'));
        $this->telephone = $phoneParts['number'];
        $this->telephoneCountry = $phoneParts['country'];
        $this->email = (string) $user->email;
        $this->professionalTitle = (string) ($user->getAttributes()['professional_title'] ?? '');
        $this->bio = (string) ($user->getAttributes()['bio'] ?? '');

        $links = is_array($user->social_links) ? $user->social_links : [];
        $this->githubUrl = (string) ($links['github'] ?? '');
        $this->linkedinUrl = (string) ($links['linkedin'] ?? '');
        $this->xUrl = (string) ($links['x'] ?? ($links['twitter'] ?? ''));
        $this->websiteUrl = (string) ($links['website'] ?? '');

        $this->careerGoal = (string) $user->getPreference(UserPreferences::KEY_LEARNING_CAREER_GOAL, UserPreferences::DEFAULT_LEARNING_CAREER_GOAL);
        $this->emailFrequency = (string) $user->getPreference(UserPreferences::KEY_EMAIL_FREQUENCY, 'daily');
        $this->publicLearningProfile = (bool) $user->public_learning_profile;
    }

    public string $email = '';

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate(
            [...$this->profileRules($user->id), 'firstName' => ['nullable', 'string', 'max:100'], 'lastName' => ['nullable', 'string', 'max:100'], 'telephone' => ['nullable', 'string', 'max:30', new Phone()->countryField('telephoneCountry')], 'telephoneCountry' => app(PhoneInputService::class)->countryRules('telephone'), 'professionalTitle' => ['nullable', 'string', 'max:120'], 'bio' => ['nullable', 'string', 'max:600'], 'githubUrl' => ['nullable', 'url:http,https', 'max:255'], 'linkedinUrl' => ['nullable', 'url:http,https', 'max:255'], 'xUrl' => ['nullable', 'url:http,https', 'max:255'], 'websiteUrl' => ['nullable', 'url:http,https', 'max:255'], 'careerGoal' => ['nullable', 'string', 'max:200'], 'emailFrequency' => ['required', 'in:immediate,daily,weekly,never'], 'publicLearningProfile' => ['required', 'boolean'], 'avatarUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            [],
            [
                'professionalTitle' => __('titre professionnel'),
                'githubUrl' => 'GitHub',
                'linkedinUrl' => 'LinkedIn',
                'xUrl' => 'X / Twitter',
                'websiteUrl' => __('site web'),
                'avatarUpload' => __('photo de profil'),
            ],
        );

        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'githubUrl' => $validated['githubUrl'] ?? null,
            'linkedinUrl' => $validated['linkedinUrl'] ?? null,
            'xUrl' => $validated['xUrl'] ?? null,
            'websiteUrl' => $validated['websiteUrl'] ?? null,
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $firstName = trim((string) ($validated['firstName'] ?? ''));
        $lastName = trim((string) ($validated['lastName'] ?? ''));

        if ($firstName !== '' || $lastName !== '' || filled($user->first_name) || filled($user->last_name)) {
            $user->first_name = $firstName !== '' ? $firstName : null;
            $user->last_name = $lastName !== '' ? $lastName : null;
        }

        $user->telephone = app(PhoneInputService::class)->normalize($validated['telephone'] ?? null, $validated['telephoneCountry'] ?? null);

        if ($user->canAccessTrainerDashboard()) {
            $user->professional_title = trim((string) ($validated['professionalTitle'] ?? '')) ?: null;
            $user->bio = trim((string) ($validated['bio'] ?? '')) ?: null;

            $socialLinks = array_filter(
                [
                    'github' => trim((string) ($validated['githubUrl'] ?? '')),
                    'linkedin' => trim((string) ($validated['linkedinUrl'] ?? '')),
                    'x' => trim((string) ($validated['xUrl'] ?? '')),
                    'website' => trim((string) ($validated['websiteUrl'] ?? '')),
                ],
                fn(string $url): bool => $url !== '',
            );
            $user->social_links = $socialLinks !== [] ? $socialLinks : null;
        } else {
            $user->public_learning_profile = (bool) $validated['publicLearningProfile'];
        }

        $preferences = is_array($user->getAttributes()['preferences'] ?? null) ? $user->getAttributes()['preferences'] : (is_string($user->getAttributes()['preferences'] ?? null) ? (json_decode($user->getAttributes()['preferences'], true) ?: []) : []);
        $preferences[UserPreferences::KEY_EMAIL_FREQUENCY] = $validated['emailFrequency'];
        $careerGoal = trim((string) ($validated['careerGoal'] ?? ''));
        if ($careerGoal !== '') {
            $preferences[UserPreferences::KEY_LEARNING_CAREER_GOAL] = $careerGoal;
        }
        $user->preferences = $preferences;

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($this->avatarUpload) {
            $user
                ->addMedia($this->avatarUpload->getRealPath())
                ->usingFileName($this->avatarUpload->getClientOriginalName() ?: 'avatar.webp')
                ->toMediaCollection('avatar');
            $this->avatarUpload = null;
            $user->refresh();
        }

        Flux::toast(variant: 'success', text: __('Profil mis à jour.'));
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        $user->clearMediaCollection('avatar');
        $this->avatarUpload = null;

        Flux::toast(variant: 'success', text: __('Photo de profil supprimée.'));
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
        return Auth::user() instanceof MustVerifyEmail && !Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function isTrainer(): bool
    {
        return (bool) Auth::user()?->canAccessTrainerDashboard();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return !Auth::user() instanceof MustVerifyEmail || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<x-pages::settings.layout :heading="__('Profil')" :subheading="$this->isTrainer
    ? __('Gérez votre fiche formateur, votre biographie, vos réseaux sociaux et vos préférences.')
    : __('Gérez votre identité d’apprenant, votre photo et vos objectifs d’apprentissage.')">
    <form wire:submit="updateProfileInformation" novalidate class="w-full space-y-6" data-no-global-animations>
        {{-- Photo de profil --}}
        <div
            class="flex flex-col gap-4 rounded-xl border border-zinc-200/45 bg-zinc-50/40 p-4 dark:border-zinc-800/45 dark:bg-zinc-900/30 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <x-user-avatar :user="auth()->user()" size="size-16" shape="rounded-2xl" class="ring-1 ring-emerald-500/20" />
                <div>
                    <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Photo de profil') }}</p>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('Affichée sur vos formations, questions-réponses, commentaires et certificat.') }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label
                    class="inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3 text-xs font-semibold text-zinc-800 transition hover:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
                    <flux:icon.camera class="size-4" />
                    <span>{{ __('Changer la photo') }}</span>
                    <input type="file" wire:model="avatarUpload" accept="image/png,image/jpeg,image/webp"
                        class="sr-only">
                </label>
                @if (auth()->user()->hasMedia('avatar'))
                    <flux:button type="button" size="sm" variant="ghost" wire:click="removeAvatar">
                        {{ __('Retirer') }}</flux:button>
                @endif
            </div>
        </div>
        <flux:error name="avatarUpload" />
        @if ($avatarUpload)
            <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">
                {{ __('Nouvelle photo prête à être enregistrée :') }} {{ $avatarUpload->getClientOriginalName() }}</p>
        @endif

        {{-- Identité --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input wire:model="name" :label="__('Nom affiché')" type="text" required autofocus
                autocomplete="name" class="sm:col-span-2" />
            <flux:input wire:model="firstName" :label="__('Prénom')" type="text" autocomplete="given-name" />
            <flux:input wire:model="lastName" :label="__('Nom de famille')" type="text" autocomplete="family-name" />
            <flux:field>
                <flux:label for="profile-telephone">{{ __('Téléphone / WhatsApp') }}</flux:label>
                <x-phone-input number-model="telephone" country-model="telephoneCountry" :number="$telephone"
                    :country="$telephoneCountry" id="profile-telephone" :placeholder="__('Saisir un numéro')" />
                <flux:error name="telephone" />
            </flux:field>
        </div>
        @if ($this->isTrainer)
            {{-- Fiche formateur : titre, bio et réseaux sociaux --}}
            <div
                class="space-y-4 rounded-xl border border-zinc-200/45 bg-zinc-50/40 p-4 dark:border-zinc-800/45 dark:bg-zinc-900/30">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">
                            {{ __('Profil Formateur & Réseaux professionnels') }}</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __('Affichés sur votre fiche formateur et vos cours.') }}</p>
                    </div>
                    <flux:badge color="emerald" size="sm">{{ __('Formateur') }}</flux:badge>
                </div>

                <flux:input wire:model="professionalTitle" :label="__('Titre ou rôle professionnel')" type="text"
                    :placeholder="__('Ex : Software Engineer, Formateur Laravel…')" />

                <flux:field>
                    <flux:label>{{ __('Courte biographie') }}</flux:label>
                    <flux:textarea wire:model="bio" rows="3" maxlength="600"
                        :placeholder="__('Présentez votre parcours, vos spécialités et votre approche pédagogique…')" />
                    <flux:error name="bio" />
                </flux:field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="githubUrl" label="GitHub" type="url"
                        placeholder="https://github.com/..." />
                    <flux:input wire:model="linkedinUrl" label="LinkedIn" type="url"
                        placeholder="https://linkedin.com/in/..." />
                    <flux:input wire:model="xUrl" label="X / Twitter" type="url" placeholder="https://x.com/..." />
                    <flux:input wire:model="websiteUrl" :label="__('Portfolio / Site web')" type="url"
                        placeholder="https://..." />
                </div>
            </div>
        @endif

        {{-- Préférences pédagogiques --}}
        <div
            class="space-y-4 rounded-xl border border-zinc-200/45 bg-zinc-50/40 p-4 dark:border-zinc-800/45 dark:bg-zinc-900/30">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">
                    {{ $this->isTrainer ? __('Préférences de suivi & notifications') : __('Espace Apprenant & Notifications') }}
                </h3>
                @if (!$this->isTrainer)
                    <flux:badge color="sky" size="sm">{{ __('Apprenant') }}</flux:badge>
                @endif
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                @if (!$this->isTrainer)
                    <flux:input wire:model="careerGoal" :label="__('Objectif principal d’apprentissage')" type="text"
                        :placeholder="__('Ex : Devenir développeur Full-Stack Laravel')" />
                @endif
                <x-listbox-select wire:model="emailFrequency"
                    class="w-full {{ $this->isTrainer ? 'sm:col-span-2' : '' }}" :label="__('Fréquence des e-mails de suivi')" :options="[
                        'immediate' => __('En temps réel'),
                        'daily' => __('Résumé quotidien'),
                        'weekly' => __('Résumé hebdomadaire'),
                        'never' => __('Désactivé'),
                    ]" />
            </div>
            @if (!$this->isTrainer)
                <flux:checkbox wire:model="publicLearningProfile"
                    :label="__('Afficher mon profil d’apprentissage dans la communauté')" />
                <p class="pl-7 text-xs leading-5 text-zinc-600 dark:text-zinc-400">
                    {{ __('Si vous activez cette option, votre nom, votre avatar, votre objectif, vos formations, certificats et projets épinglés seront visibles. Votre e-mail et votre téléphone resteront privés.') }}
                </p>
            @endif
        </div>

        <div>
            <flux:input wire:model="email" :label="__('Adresse e-mail')" type="email" required
                autocomplete="email" />

            @if ($this->hasUnverifiedEmail)
                <div>
                    <flux:text class="mt-4">
                        {{ __('Votre adresse e-mail n’est pas encore vérifiée.') }}

                        <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                            {{ __('Renvoyer l’e-mail de vérification') }}
                        </flux:link>
                    </flux:text>

                    @if (session('status') === 'verification-link-sent')
                        <flux:text class="mt-2 font-medium text-emerald-600! dark:text-emerald-400!">
                            {{ __('Un nouveau lien de vérification vient de vous être envoyé.') }}
                        </flux:text>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <div class="flex w-full items-center justify-end sm:w-auto">
                <flux:button variant="primary" type="submit" class="w-full sm:w-auto"
                    data-test="update-profile-button">
                    {{ __('Enregistrer les modifications') }}
                </flux:button>
            </div>
        </div>
    </form>

    @if ($this->showDeleteUser)
        <div class="mt-12 pt-8 border-t border-zinc-200/40 dark:border-zinc-800/40">
            <livewire:pages::settings.delete-user-form />
        </div>
    @endif
</x-pages::settings.layout>
