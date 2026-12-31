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

    public bool $publicTrainerProfile = false;

    public string $trainerDomainsInput = '';

    public string $trainerSkillsInput = '';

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
        $trainerAttributes = $user->getAttributes();
        $this->publicTrainerProfile = (bool) ($trainerAttributes['trainer_profile_public'] ?? false);
        $trainerDomains = array_key_exists('trainer_domains', $trainerAttributes) ? $user->trainer_domains : [];
        $trainerSkills = array_key_exists('trainer_skills', $trainerAttributes) ? $user->trainer_skills : [];
        $this->trainerDomainsInput = implode("\n", is_array($trainerDomains) ? $trainerDomains : []);
        $this->trainerSkillsInput = implode("\n", is_array($trainerSkills) ? $trainerSkills : []);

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
            [...$this->profileRules($user->id), 'firstName' => ['nullable', 'string', 'max:100'], 'lastName' => ['nullable', 'string', 'max:100'], 'telephone' => ['nullable', 'string', 'max:30', new Phone()->countryField('telephoneCountry')], 'telephoneCountry' => app(PhoneInputService::class)->countryRules('telephone'), 'professionalTitle' => ['nullable', 'string', 'max:120'], 'bio' => ['nullable', 'string', 'max:600'], 'trainerDomainsInput' => ['nullable', 'string', 'max:1000'], 'trainerSkillsInput' => ['nullable', 'string', 'max:1200'], 'publicTrainerProfile' => ['required', 'boolean'], 'githubUrl' => ['nullable', 'url:https', 'max:255'], 'linkedinUrl' => ['nullable', 'url:https', 'max:255'], 'xUrl' => ['nullable', 'url:https', 'max:255'], 'websiteUrl' => ['nullable', 'url:https', 'max:255'], 'careerGoal' => ['nullable', 'string', 'max:200'], 'emailFrequency' => ['required', 'in:immediate,daily,weekly,never'], 'publicLearningProfile' => ['required', 'boolean'], 'avatarUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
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
            $user->trainer_domains = $this->parseTrainerProfileList((string) ($validated['trainerDomainsInput'] ?? ''));
            $user->trainer_skills = $this->parseTrainerProfileList((string) ($validated['trainerSkillsInput'] ?? ''));
            $user->trainer_profile_public = (bool) $validated['publicTrainerProfile'];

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

    /**
     * @return list<string>
     */
    private function parseTrainerProfileList(string $value): array
    {
        return collect(preg_split('/[\r\n,]+/', $value) ?: [])
            ->map(static fn (string $item): string => trim($item))
            ->filter()
            ->unique(static fn (string $item): string => mb_strtolower($item))
            ->values()
            ->all();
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
        <section class="overflow-hidden border border-zinc-200/70 bg-white dark:border-zinc-800/70 dark:bg-zinc-900/40" aria-labelledby="profile-photo-heading">
            <div class="relative h-24 overflow-hidden border-b border-emerald-950/[0.06] bg-[linear-gradient(115deg,#dff1e8,#e7f3f0_55%,#d9e9e6)] dark:border-white/[0.06] dark:bg-[linear-gradient(115deg,#103b2d,#102923_55%,#132b35)] sm:h-28">
                <div aria-hidden="true" class="absolute inset-0 opacity-50 [background-image:linear-gradient(to_right,rgba(20,90,65,.08)_1px,transparent_1px),linear-gradient(to_bottom,rgba(20,90,65,.08)_1px,transparent_1px)] [background-size:24px_24px]"></div>
                <p class="absolute right-3 top-3 border border-emerald-900/10 bg-white/70 px-2 py-1 text-[0.62rem] font-semibold uppercase tracking-[0.14em] text-emerald-900/70 dark:border-white/10 dark:bg-[#07140f]/60 dark:text-emerald-100/70 sm:right-4 sm:top-4">{{ __('Espace membre') }}</p>
            </div>
            <div class="relative -mt-10 px-4 pb-4 sm:-mt-12 sm:px-5 sm:pb-5">
                <div class="grid grid-cols-[auto_minmax(0,1fr)] items-end gap-x-3 gap-y-2 sm:flex sm:gap-4">
                    <div class="relative shrink-0">
                        @if ($avatarUpload)
                            <img src="{{ $avatarUpload->temporaryUrl() }}" alt="{{ __('Aperçu de votre nouvelle photo de profil') }}" class="size-20 rounded-full border-4 border-white/90 bg-transparent object-cover shadow-sm dark:border-zinc-900/90 sm:size-24">
                        @else
                            <x-user-avatar :user="auth()->user()" size="size-20 sm:size-24" shape="rounded-full" class="border-4 border-white/90 bg-transparent object-cover shadow-sm dark:border-zinc-900/90" />
                        @endif
                        <label for="profile-avatar-upload" class="absolute bottom-0 right-0 grid size-9 cursor-pointer place-items-center rounded-full border border-white bg-emerald-700 text-white shadow-sm transition-colors hover:bg-emerald-800 focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-emerald-600 dark:border-zinc-900" aria-label="{{ __('Choisir une photo de profil') }}">
                            <flux:icon.camera class="size-4" aria-hidden="true" />
                        </label>
                        <input id="profile-avatar-upload" type="file" wire:model="avatarUpload" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </div>
                    <div class="min-w-0 pb-1 sm:flex-1">
                        <h3 id="profile-photo-heading" class="wrap-anywhere text-base font-semibold leading-snug tracking-tight text-zinc-950 dark:text-white">{{ $name ?: __('Votre profil') }}</h3>
                        <p class="mt-1 wrap-anywhere text-sm leading-5 text-zinc-600 dark:text-zinc-400">{{ $professionalTitle ?: ($this->isTrainer ? __('Formateur') : __('Membre de la communauté')) }}</p>
                    </div>
                    @if (auth()->user()->hasMedia('avatar'))
                        <flux:button type="button" size="sm" variant="ghost" wire:click="removeAvatar" class="col-start-2 justify-self-start sm:col-auto sm:justify-self-auto sm:mb-1">
                            {{ __('Retirer la photo') }}</flux:button>
                    @endif
                </div>
                <p class="mt-3 text-xs leading-5 text-zinc-600 dark:text-zinc-400">{{ __('Choisissez une photo nette : elle accompagnera votre nom dans la communauté, vos formations et vos échanges.') }}</p>
                @if ($avatarUpload)
                    <div class="mt-3 flex items-start gap-2.5 border border-emerald-700/15 bg-emerald-950/[0.035] px-3 py-2.5 text-xs leading-5 text-[#345347] dark:border-emerald-300/15 dark:bg-emerald-300/[0.04] dark:text-[#c4d8ce]" role="status" aria-live="polite">
                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center border border-emerald-700/15 bg-emerald-700/[0.06] text-emerald-800 dark:border-emerald-300/15 dark:bg-emerald-300/[0.06] dark:text-emerald-200">
                            <flux:icon.check class="size-3" aria-hidden="true" />
                        </span>
                        <p><span class="font-semibold text-[#173d2e] dark:text-[#e1eee6]">{{ __('Votre nouvel aperçu est prêt.') }}</span> {{ __('Enregistrez le profil pour mettre à jour votre photo dans la communauté.') }}</p>
                    </div>
                @endif
            </div>
        </section>
        <flux:error name="avatarUpload" />

        {{-- Identité --}}
        <div class="grid gap-4 sm:grid-cols-2 [&>*]:min-w-0">
            <flux:input wire:model="name" :label="__('Nom affiché')" type="text" required autofocus
                autocomplete="name" class="sm:col-span-2" />
            <flux:input wire:model="firstName" :label="__('Prénom')" type="text" autocomplete="given-name" />
            <flux:input wire:model="lastName" :label="__('Nom de famille')" type="text" autocomplete="family-name" />
            <flux:field class="min-w-0">
                <flux:label for="profile-telephone">{{ __('Téléphone / WhatsApp') }}</flux:label>
                <x-phone-input number-model="telephone" country-model="telephoneCountry" :number="$telephone"
                    :country="$telephoneCountry" id="profile-telephone" :placeholder="__('Saisir un numéro')" class="w-full min-w-0 max-w-full" />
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
                    <flux:field>
                        <flux:label>{{ __('Domaines d’expertise') }}</flux:label>
                        <flux:textarea wire:model="trainerDomainsInput" rows="3" maxlength="1000"
                            :placeholder="__('Laravel&#10;Développement web')" />
                        <flux:description>{{ __('Un domaine par ligne. Les virgules sont aussi acceptées.') }}</flux:description>
                        <flux:error name="trainerDomainsInput" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Compétences') }}</flux:label>
                        <flux:textarea wire:model="trainerSkillsInput" rows="3" maxlength="1200"
                            :placeholder="__('Livewire&#10;Architecture logicielle')" />
                        <flux:description>{{ __('Une compétence par ligne. Les virgules sont aussi acceptées.') }}</flux:description>
                        <flux:error name="trainerSkillsInput" />
                    </flux:field>
                </div>

                @if ($this->isTrainer)
                    <div class="space-y-2">
                        <flux:checkbox wire:model="publicTrainerProfile"
                            :label="__('Publier ma fiche dans Nos formateurs')" />
                        <p class="pl-7 text-xs leading-5 text-zinc-600 dark:text-zinc-400">
                            {{ __('Seuls votre nom, votre titre, votre biographie, votre photo, vos domaines, vos compétences et vos liens professionnels seront affichés. Votre adresse e-mail et votre téléphone restent privés.') }}
                        </p>
                    </div>
                @endif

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
