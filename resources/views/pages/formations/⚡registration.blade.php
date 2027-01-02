<?php

use App\Actions\Analytics\TrackPortfolioEvent;
use App\Actions\Formations\NotifyFormationTeamOfRegistration;
use App\Actions\Formations\RegisterForFormation;
use App\Actions\Newsletter\SubscribeToNewsletter;
use App\Exceptions\Formations\FormationRegistrationException;
use App\Models\Formation;
use App\Models\FormationRegistration;
use App\Models\PaymentCoupon;
use App\Models\User;
use App\Notifications\FormationRegistrationSubmitted;
use App\Services\PhoneInputService;
use App\Services\PaymentGatewayService;
use App\Services\WorldLocationService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Propaganistas\LaravelPhone\Rules\Phone;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::main')] #[Title('Inscription à une formation')] class extends Component
{
    public Formation $formation;

    public array $registrationDetails = [
        'first_name' => '',
        'last_name' => '',
        'telephone' => '',
        'telephone_country' => 'CD',
        'city' => '',
        'country' => '',
        'level' => 'beginner',
        'situation' => 'student',
        'discovery_source' => '',
        'objective' => '',
        'has_computer' => true,
        'accessibility_needs' => false,
    ];

    public string $registrationMessage = '';

    public string $paymentPreference = 'full';

    public string $couponCode = '';

    public bool $termsAccepted = false;

    public bool $privacyAccepted = false;

    public bool $newsletterOptIn = false;

    public function mount(Formation $formation): void
    {
        abort_unless($formation->is_active && $formation->published_at?->isPast(), 404);

        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->hasVerifiedEmail(), 403);

        $this->formation = $formation;
        $locations = app(WorldLocationService::class);
        $detectedLocation = $locations->detectLocation(null, session('country'));
        $this->registrationDetails['telephone_country'] = app(PhoneInputService::class)->defaultCountry($detectedLocation['country_iso2'] ?: session('country'));

        if ($user->hasActivePremiumSubscription() || $formation->canAccessLearningContent($user)) {
            $this->redirectRoute('formations.learn', ['formation' => $formation->slug], navigate: true);

            return;
        }

        if (! $formation->hasPassedAdmissionTest($user)) {
            session()->flash('status', __('Réussissez le test d’admission pour continuer votre inscription.'));
            $this->redirectRoute('formations.show', ['formation' => $formation->slug], navigate: true);

            return;
        }

        if (! $formation->acceptsRegistrations()) {
            abort(403, __('Les inscriptions à cette formation sont fermées.'));
        }

        $existingRegistration = $formation->registrations()
            ->whereBelongsTo($user, 'user')
            ->first();

        if ($existingRegistration?->isOpen()) {
            if ($existingRegistration->payment_status === FormationRegistration::PAYMENT_PENDING && (float) $existingRegistration->amount > 0) {
                $this->redirectRoute('dashboard.billing', [
                    'checkout' => 'formation',
                    'record' => $existingRegistration->getKey(),
                ], navigate: true);

                return;
            }

            $this->redirectRoute('formations.suivi', navigate: true);

            return;
        }

        $nameParts = preg_split('/\s+/u', trim($user->name), 2, PREG_SPLIT_NO_EMPTY) ?: [];
        $phoneParts = app(PhoneInputService::class)->split($user->telephone, $detectedLocation['country_iso2'] ?: session('country'));
        $this->registrationDetails = [
            ...$this->registrationDetails,
            'first_name' => $user->first_name ?: ($nameParts[0] ?? ''),
            'last_name' => $user->last_name ?: ($nameParts[1] ?? ''),
            'telephone' => $phoneParts['number'],
            'telephone_country' => $phoneParts['country'],
            'country' => $detectedLocation['country_name'] !== '' ? $detectedLocation['country_name'] : $this->registrationDetails['country'],
            'city' => $detectedLocation['city_name'] ?? $this->registrationDetails['city'],
        ];
        $this->paymentPreference = $formation->currentPrice() > 0 ? 'full' : 'free';
        $this->couponCode = strtoupper((string) request()->query('coupon', ''));
    }

    public function updatedRegistrationDetailsCountry(mixed $value): void
    {
        $countryName = trim((string) $value);
        $locations = app(WorldLocationService::class);

        if ($countryName === '') {
            $this->registrationDetails['city'] = '';

            return;
        }

        $resolved = $locations->resolveCountry($countryName);
        if ($resolved !== null) {
            session(['country' => mb_strtoupper((string) $resolved->iso2)]);

            if (trim((string) ($this->registrationDetails['telephone'] ?? '')) === '') {
                $this->registrationDetails['telephone_country'] = mb_strtoupper((string) $resolved->iso2);
            }
        }

        if (
            trim((string) ($this->registrationDetails['city'] ?? '')) !== ''
            && ! $locations->cityBelongsToCountry((string) $this->registrationDetails['city'], $countryName)
        ) {
            $this->registrationDetails['city'] = '';
        }
    }

    #[Computed]
    public function couponPreview(): array
    {
        /** @var User $user */
        $user = Auth::user();

        return app(PaymentGatewayService::class)->previewCoupon(
            $this->couponCode,
            $user,
            PaymentCoupon::TARGET_FORMATION,
            $this->formation->currentPrice(),
        );
    }

    #[Computed]
    public function personalCoupons(): \Illuminate\Database\Eloquent\Collection
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->personalCoupons()
            ->where('is_active', true)
            ->latest()
            ->get();
    }

    public function updatedCouponCode(): void
    {
        $this->couponCode = strtoupper(trim($this->couponCode));
        $this->resetValidation('couponCode');
        unset($this->couponPreview);
    }

    public function applyCoupon(string $code): void
    {
        $this->couponCode = strtoupper(trim($code));
        $this->updatedCouponCode();
    }

    public function submitRegistration(
        RegisterForFormation $register,
        TrackPortfolioEvent $trackPortfolioEvent,
        PaymentGatewayService $gateway,
    ): void {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->hasVerifiedEmail(), 403);

        if ($user->hasActivePremiumSubscription()) {
            $this->redirectRoute('formations.learn', ['formation' => $this->formation->slug], navigate: true);

            return;
        }

        abort_unless($this->formation->hasPassedAdmissionTest($user), 403);

        $isPaidFormation = $this->formation->currentPrice() > 0;

        try {
            $validated = $this->validate([
                'registrationDetails.first_name' => ['required', 'string', 'max:100'],
                'registrationDetails.last_name' => ['required', 'string', 'max:100'],
                'registrationDetails.telephone' => [
                    'nullable',
                    'string',
                    'max:40',
                    (new Phone)->countryField('registrationDetails.telephone_country'),
                ],
                'registrationDetails.telephone_country' => app(PhoneInputService::class)->countryRules('registrationDetails.telephone'),
                'registrationDetails.city' => ['required', 'string', 'max:120'],
                'registrationDetails.country' => ['required', 'string', 'max:100'],
                'registrationDetails.level' => ['required', 'in:beginner,intermediate,advanced'],
                'registrationDetails.situation' => ['required', 'in:student,employee,freelance,job_seeker,other'],
                'registrationDetails.discovery_source' => ['nullable', 'in:search,social,recommendation,blog,other'],
                'registrationDetails.objective' => ['nullable', 'string', 'max:500'],
                'registrationDetails.has_computer' => ['required', 'boolean'],
                'registrationDetails.accessibility_needs' => ['required', 'boolean'],
                'registrationMessage' => ['nullable', 'string', 'max:2000'],
                'paymentPreference' => [$isPaidFormation ? 'required' : 'nullable', 'in:'.($isPaidFormation ? 'full,deposit,on_site' : 'free')],
                'couponCode' => ['nullable', 'string', 'max:64'],
                'termsAccepted' => ['accepted'],
                'privacyAccepted' => ['accepted'],
                'newsletterOptIn' => ['boolean'],
            ], [
                'registrationDetails.first_name.required' => __('Indiquez votre prénom.'),
                'registrationDetails.last_name.required' => __('Indiquez votre nom de famille.'),
                'registrationDetails.city.required' => __('Indiquez votre ville.'),
                'registrationDetails.country.required' => __('Indiquez votre pays.'),
                'registrationDetails.level.required' => __('Sélectionnez votre niveau actuel.'),
                'registrationDetails.situation.required' => __('Sélectionnez votre situation actuelle.'),
                'paymentPreference.required' => __('Choisissez une préférence de règlement.'),
                'termsAccepted.accepted' => __('Vous devez accepter les conditions de participation.'),
                'privacyAccepted.accepted' => __('Vous devez accepter la politique de confidentialité pour gérer votre inscription.'),
            ]);
        } catch (ValidationException $exception) {
            Flux::toast(heading: __('Formulaire incomplet'), text: __('Vérifiez les champs obligatoires avant de continuer.'), variant: 'warning');

            throw $exception;
        }

        $pricing = $gateway->previewCoupon(
            $validated['couponCode'] ?? null,
            $user,
            PaymentCoupon::TARGET_FORMATION,
            $this->formation->currentPrice(),
        );

        if (filled($validated['couponCode']) && ! $pricing['valid']) {
            throw ValidationException::withMessages(['couponCode' => $pricing['message']]);
        }

        $validatedDetails = $validated['registrationDetails'];
        $validatedDetails['telephone'] = app(PhoneInputService::class)->normalize(
            $validatedDetails['telephone'] ?? null,
            $validatedDetails['telephone_country'] ?? null,
        );
        $details = [
            'first_name' => trim($validatedDetails['first_name']),
            'last_name' => trim($validatedDetails['last_name']),
            'telephone' => $validatedDetails['telephone'],
            'city' => trim($validatedDetails['city']),
            'country' => trim($validatedDetails['country']),
            'level' => $validatedDetails['level'],
            'situation' => $validatedDetails['situation'],
            'discovery_source' => $validatedDetails['discovery_source'] ?: null,
            'objective' => trim((string) $validatedDetails['objective']) ?: null,
            'has_computer' => (bool) $validatedDetails['has_computer'],
            'accessibility_needs' => (bool) $validatedDetails['accessibility_needs'],
            'payment_preference' => $validated['paymentPreference'],
            'newsletter_opt_in' => (bool) $validated['newsletterOptIn'],
            'privacy_accepted_at' => now()->toIso8601String(),
        ];

        try {
            $registration = $register(
                $this->formation,
                $user,
                $validated['registrationMessage'],
                (bool) $validated['termsAccepted'],
                null,
                $details,
            );
        } catch (FormationRegistrationException $exception) {
            $this->addError('registration', $exception->getMessage());
            Flux::toast(heading: __('Inscription impossible'), text: $exception->getMessage(), variant: 'danger');

            return;
        }

        $user->forceFill([
            'first_name' => $details['first_name'],
            'last_name' => $details['last_name'],
            'telephone' => $details['telephone'],
        ])->save();

        if ($details['newsletter_opt_in']) {
            try {
                app(SubscribeToNewsletter::class)($user->email, 'compte', 'inscription_formation');
            } catch (Throwable $exception) {
                Log::warning('La demande de newsletter liée à une inscription n’a pas pu être confirmée.', [
                    'user_id' => $user->getKey(),
                    'exception' => $exception::class,
                ]);
            }
        }

        $user->notify(new FormationRegistrationSubmitted($registration));
        $trackPortfolioEvent('formation_registration', $registration->formation, ['status' => $registration->status]);
        app(NotifyFormationTeamOfRegistration::class)($registration);

        if ($registration->status === FormationRegistration::STATUS_WAITLISTED) {
            Flux::toast(heading: __('Inscription en liste d’attente'), text: __('Votre demande a été ajoutée à la liste d’attente.'), variant: 'success');
            $this->redirectRoute('formations.suivi', navigate: true);

            return;
        }

        if ($this->formation->currentPrice() > 0) {
            $checkout = [
                'checkout' => 'formation',
                'record' => $registration->getKey(),
            ];

            if (filled($this->couponCode)) {
                $checkout['coupon'] = strtoupper(trim($this->couponCode));
            }

            Flux::toast(heading: __('Inscription enregistrée'), text: __('Finalisez le paiement pour activer votre accès à la formation.'), variant: 'success');
            $this->redirectRoute('dashboard.billing', $checkout, navigate: true);

            return;
        }

        if ($registration->status === FormationRegistration::STATUS_APPROVED) {
            Flux::toast(heading: __('Inscription confirmée'), text: __('Votre accès à la formation est maintenant ouvert.'), variant: 'success');
            $this->redirectRoute('formations.learn', ['formation' => $this->formation->slug], navigate: true);

            return;
        }

        Flux::toast(heading: __('Demande envoyée'), text: __('Le formateur confirmera votre accès après examen de votre inscription.'), variant: 'success');
        $this->redirectRoute('formations.suivi', navigate: true);
    }
};
?>

<main class="min-h-screen bg-[#f4faf8] text-zinc-950 dark:bg-[#050d0b] dark:text-white">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
        <a href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition hover:text-emerald-700 dark:text-[#9cb2a9] dark:hover:text-emerald-300">
            <flux:icon.arrow-left class="size-4" /> {{ __('Retour à la formation') }}
        </a>

        <header class="mt-7 max-w-3xl">
            <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400"><span class="h-px w-7 bg-current"></span>{{ __('Inscription') }}</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Finalisez votre inscription') }}</h1>
            <p class="mt-3 text-base leading-7 text-zinc-600 dark:text-[#9cb2a9]">{{ __('Complétez vos informations et vérifiez le récapitulatif avant de confirmer votre demande.') }}</p>
        </header>

        @if (session('status'))
            <div role="status" class="mt-6 rounded-xs border border-amber-500/30 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-400/25 dark:bg-amber-950/30 dark:text-amber-100">{{ session('status') }}</div>
        @endif

        <form wire:submit="submitRegistration" novalidate class="mt-8 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <section class="min-w-0 space-y-6">
                @if ($errors->any())
                    <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('Certains champs sont à corriger')">
                        <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
                    </flux:callout>
                @endif
                <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                    <div class="flex items-start gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.identification class="size-5" /></span>
                        <div><h2 class="text-lg font-semibold">{{ __('Vos informations') }}</h2><p class="mt-1 text-sm text-zinc-600 dark:text-[#9cb2a9]">{{ __('Ces informations serviront à préparer votre suivi de formation.') }}</p></div>
                    </div>

                    <div class="mt-6 grid min-w-0 gap-5 sm:grid-cols-2">
                        <flux:field class="min-w-0">
                            <flux:label>{{ __('Prénom') }}</flux:label>
                            <flux:input wire:model="registrationDetails.first_name" autocomplete="given-name" required class="rounded-xs! shadow-none!" />
                            <flux:error name="registrationDetails.first_name" />
                        </flux:field>
                        <flux:field class="min-w-0">
                            <flux:label>{{ __('Nom') }}</flux:label>
                            <flux:input wire:model="registrationDetails.last_name" autocomplete="family-name" required class="rounded-xs! shadow-none!" />
                            <flux:error name="registrationDetails.last_name" />
                        </flux:field>
                        <flux:field class="min-w-0">
                            <flux:label for="formation-registration-telephone">{{ __('Téléphone / WhatsApp') }}</flux:label>
                            <x-phone-input
                                number-model="registrationDetails.telephone"
                                country-model="registrationDetails.telephone_country"
                                :number="$registrationDetails['telephone']"
                                :country="$registrationDetails['telephone_country']"
                                id="formation-registration-telephone"
                                :placeholder="__('Saisir un numéro')"
                            />
                            <flux:error name="registrationDetails.telephone" />
                        </flux:field>
                        <div class="min-w-0">
                            <x-country-select
                                wire:model.live="registrationDetails.country"
                                :label="__('Pays')"
                                required
                            />
                        </div>
                        <div class="min-w-0">
                            <x-city-select
                                wire:model="registrationDetails.city"
                                country-model="registrationDetails.country"
                                :country="$registrationDetails['country'] ?? ''"
                                :label="__('Ville')"
                                required
                            />
                        </div>
                        <div class="min-w-0">
                            <x-responsive-select id="registration-level" :label="__('Votre niveau actuel')" model="registrationDetails.level" :live="false" :value="$registrationDetails['level'] ?? ''" :placeholder="__('Choisir un niveau')" :options="['beginner' => __('Débutant'), 'intermediate' => __('Intermédiaire'), 'advanced' => __('Avancé')]" />
                            <flux:error name="registrationDetails.level" />
                        </div>
                        <div class="min-w-0">
                            <x-responsive-select id="registration-situation" :label="__('Votre situation')" model="registrationDetails.situation" :live="false" :value="$registrationDetails['situation'] ?? ''" :placeholder="__('Choisir votre situation')" :options="['student' => __('Étudiant(e)'), 'employee' => __('Salarié(e)'), 'freelance' => __('Indépendant(e)'), 'job_seeker' => __('En recherche d’emploi'), 'other' => __('Autre')]" />
                            <flux:error name="registrationDetails.situation" />
                        </div>
                        <div class="min-w-0 sm:col-span-2"><x-responsive-select id="registration-discovery-source" :label="__('Comment avez-vous connu cette formation ?')" model="registrationDetails.discovery_source" :live="false" :value="$registrationDetails['discovery_source'] ?? ''" :options="['' => __('Je préfère ne pas préciser'), 'search' => __('Recherche web'), 'social' => __('Réseaux sociaux'), 'recommendation' => __('Recommandation'), 'blog' => __('Blog ou vidéo'), 'other' => __('Autre')]" /></div>
                        <div class="min-w-0 sm:col-span-2"><flux:textarea wire:model="registrationDetails.objective" label="{{ __('Votre objectif') }}" description="{{ __('Facultatif, 500 caractères maximum.') }}" rows="3" maxlength="500" placeholder="{{ __('Qu’aimeriez-vous construire ou apprendre ?') }}" class="rounded-xs! shadow-none!" /></div>
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        <flux:checkbox
                            variant="cards"
                            wire:model="registrationDetails.has_computer"
                            icon="computer-desktop"
                            :label="__('Équipement informatique')"
                            :description="__('Je dispose d’un ordinateur et d’une connexion internet.')"
                            class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                        />
                        <flux:checkbox
                            variant="cards"
                            wire:model="registrationDetails.accessibility_needs"
                            icon="adjustments-horizontal"
                            :label="__('Accessibilité')"
                            :description="__('Je souhaite parler d’un besoin d’adaptation avec le formateur.')"
                            class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                        />
                    </div>
                </div>

                <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-7">
                    <div class="flex items-start gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.clipboard-document-check class="size-5" /></span>
                        <div><h2 class="text-lg font-semibold">{{ __('Modalités et confirmation') }}</h2><p class="mt-1 text-sm text-zinc-600 dark:text-[#9cb2a9]">{{ __('Choisissez vos modalités et confirmez les informations transmises.') }}</p></div>
                    </div>

                    @if ($formation->currentPrice() > 0)
                        <div class="mt-6">
                            <flux:radio.group
                                wire:model="paymentPreference"
                                :label="__('Préférence de règlement')"
                                :description="__('Choisissez la modalité de paiement souhaitée pour votre inscription.')"
                                variant="cards"
                                class="grid grid-cols-1 gap-3 sm:grid-cols-3"
                            >
                                <flux:radio
                                    value="full"
                                    icon="credit-card"
                                    :label="__('Paiement complet')"
                                    :description="__('Le montant total sera réglé depuis votre espace paiements.')"
                                    class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                                />
                                <flux:radio
                                    value="deposit"
                                    icon="clock"
                                    :label="__('Acompte à la réservation')"
                                    :description="__('Les modalités seront confirmées par l’équipe.')"
                                    class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                                />
                                <flux:radio
                                    value="on_site"
                                    icon="banknotes"
                                    :label="__('Paiement sur place')"
                                    :description="__('À confirmer avec l’équipe avant la session.')"
                                    class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                                />
                            </flux:radio.group>
                            <flux:error name="paymentPreference" />
                        </div>
                    @else
                        <div class="mt-6 rounded-xs border border-emerald-600/20 bg-emerald-50/70 p-4 text-sm font-medium text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-950/30 dark:text-emerald-100">{{ __('Cette formation est gratuite.') }}</div>
                    @endif

                    <div class="mt-5">
                        <flux:textarea wire:model="registrationMessage" label="{{ __('Message complémentaire') }}" description="{{ __('Facultatif : attentes ou contraintes à signaler.') }}" rows="3" maxlength="2000" class="rounded-xs! shadow-none!" />
                    </div>

                    <div class="mt-5 space-y-3">
                        <div class="space-y-1.5">
                            <flux:checkbox
                                variant="cards"
                                wire:model="termsAccepted"
                                icon="document-text"
                                :label="__('Conditions de participation')"
                                :description="__('J’accepte les conditions de participation.')"
                                class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                            />
                            <div class="flex items-center justify-between gap-2 px-1">
                                <a class="inline-flex items-center gap-1 text-xs font-medium text-emerald-700 underline underline-offset-2 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300" href="{{ route('terms') }}" target="_blank" rel="noopener">{{ __('Lire les conditions d’utilisation') }}</a>
                                <flux:error name="termsAccepted" />
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <flux:checkbox
                                variant="cards"
                                wire:model="privacyAccepted"
                                icon="shield-check"
                                :label="__('Confidentialité & données')"
                                :description="__('J’ai lu la politique de confidentialité et accepte l’utilisation de mes données pour gérer mon inscription.')"
                                class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                            />
                            <div class="flex items-center justify-between gap-2 px-1">
                                <a class="inline-flex items-center gap-1 text-xs font-medium text-emerald-700 underline underline-offset-2 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300" href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('Lire la politique de confidentialité') }}</a>
                                <flux:error name="privacyAccepted" />
                            </div>
                        </div>

                        <flux:checkbox
                            variant="cards"
                            wire:model="newsletterOptIn"
                            icon="envelope"
                            :label="__('Newsletter GauDev (facultatif)')"
                            :description="__('Je souhaite recevoir la newsletter GauDev. Je pourrai me désinscrire à tout moment.')"
                            class="rounded-xs! after:rounded-xs! shadow-none! border-emerald-950/[0.08]! dark:border-white/[0.08]!"
                        />
                    </div>
                </div>
            </section>

            <aside class="space-y-5 lg:sticky lg:top-6">
                <div class="rounded-sm border border-emerald-950/[0.08] bg-white p-5 dark:border-white/[0.08] dark:bg-[#0c1815] sm:p-6">
                    <h2 class="text-lg font-semibold">{{ __('Récapitulatif') }}</h2>
                    <div class="mt-5 flex gap-4 border-b border-emerald-950/[0.07] pb-5 dark:border-white/[0.07]">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xs border border-emerald-600/20 bg-emerald-500/[0.07] text-emerald-800 dark:border-emerald-400/20 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.academic-cap class="size-5" /></span>
                        <div class="min-w-0"><p class="font-semibold">{{ $formation->localized('title') }}</p><p class="mt-1 text-sm text-zinc-600 dark:text-[#9cb2a9]">{{ __($formation->delivery_mode_label) }}</p></div>
                    </div>

                    @if ($formation->currentPrice() > 0)
                        <div class="mt-5">
                            <label for="formation-coupon" class="text-sm font-semibold">{{ __('Code promo ou récompense') }}</label>
                            <div class="mt-2 flex gap-2">
                                <flux:input id="formation-coupon" type="text" wire:model.live.debounce.350ms="couponCode" autocomplete="off" placeholder="RWD-MRRMDQ" copyable class="min-w-0 flex-1 rounded-xs! uppercase shadow-none!" />
                                <button type="button" wire:click="$refresh" class="inline-flex h-10 items-center justify-center rounded-xs border border-emerald-950/[0.1] px-3 text-sm font-semibold transition hover:border-emerald-600/40 dark:border-white/[0.1] dark:hover:border-white/25" aria-label="{{ __('Vérifier le code promo') }}"><flux:icon.arrow-path class="size-4" /></button>
                            </div>
                            @if (filled($couponCode))
                                <p class="mt-2 text-sm {{ $this->couponPreview['valid'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">{{ $this->couponPreview['message'] ?: ($this->couponPreview['valid'] ? __('Code appliqué.') : '') }}</p>
                            @endif
                            <flux:error name="couponCode" />
                            @if ($this->personalCoupons->isNotEmpty())
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($this->personalCoupons as $coupon)
                                        <button type="button" wire:key="personal-coupon-{{ $coupon->getKey() }}" wire:click="applyCoupon('{{ $coupon->code }}')" class="rounded-xs border border-emerald-600/20 bg-emerald-50 px-2.5 py-1 font-mono text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-400/20 dark:bg-emerald-950/50 dark:text-emerald-200">{{ $coupon->code }}</button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-zinc-600 dark:text-[#9cb2a9]">{{ __('Formation') }}</dt><dd class="text-right font-medium">{{ $formation->currentPrice() > 0 ? \Illuminate\Support\Number::currency($formation->currentPrice(), $formation->currency ?: 'USD', locale: app()->getLocale()) : __('Gratuit') }}</dd></div>
                        @if ($formation->currentPrice() < (float) $formation->price)
                            <div class="flex justify-between gap-4 text-emerald-700 dark:text-emerald-300"><dt>{{ __('Tarif promotionnel appliqué') }}</dt><dd class="line-through">{{ \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency ?: 'USD') }}</dd></div>
                        @endif
                        @if ($formation->currentPrice() > 0 && $this->couponPreview['valid'])
                            <div class="flex justify-between gap-4 text-emerald-700 dark:text-emerald-300"><dt>{{ __('Réduction') }}</dt><dd>−{{ \Illuminate\Support\Number::currency($this->couponPreview['discount'], $formation->currency ?: 'USD', locale: app()->getLocale()) }}</dd></div>
                            <div class="flex justify-between gap-4 border-t border-emerald-950/[0.07] pt-3 dark:border-white/[0.07]"><dt class="font-semibold">{{ __('À régler') }}</dt><dd class="text-right font-bold">{{ \Illuminate\Support\Number::currency($this->couponPreview['final_amount'], $formation->currency ?: 'USD', locale: app()->getLocale()) }}</dd></div>
                        @endif
                    </dl>

                    <p class="mt-5 flex gap-2 rounded-xs border border-emerald-950/[0.06] bg-[#f8fbf9] p-3 text-xs leading-5 text-zinc-600 dark:border-white/[0.07] dark:bg-[#08120e] dark:text-[#9cb2a9]"><flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />{{ $formation->currentPrice() > 0 ? __('Votre demande est enregistrée avant le paiement. Le règlement sécurisé et son suivi sont accessibles depuis votre espace paiements.') : ($formation->requires_registration_approval ? __('Le formateur confirmera votre accès après examen de l’inscription.') : __('Votre accès sera disponible dès la confirmation de votre inscription gratuite.')) }}</p>
                    <flux:error name="registration" />
                    <flux:button type="submit" variant="primary" color="emerald" wire:loading.attr="disabled" wire:target="submitRegistration" class="mt-5 min-h-11 w-full rounded-xs!">
                        <span wire:loading.remove wire:target="submitRegistration" class="inline-flex items-center gap-2">{{ $formation->currentPrice() > 0 ? __('Continuer vers le paiement') : __('Confirmer mon inscription') }} <flux:icon.arrow-right class="size-4" /></span>
                        <span wire:loading wire:target="submitRegistration">{{ __('Envoi en cours…') }}</span>
                    </flux:button>
                </div>
            </aside>
        </form>
    </div>
</main>
