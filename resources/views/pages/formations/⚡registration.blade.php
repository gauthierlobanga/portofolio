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
        $this->registrationDetails['telephone_country'] = app(PhoneInputService::class)->defaultCountry(session('country'));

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
        $phoneParts = app(PhoneInputService::class)->split($user->telephone, session('country'));
        $this->registrationDetails = [
            ...$this->registrationDetails,
            'first_name' => $user->first_name ?: ($nameParts[0] ?? ''),
            'last_name' => $user->last_name ?: ($nameParts[1] ?? ''),
            'telephone' => $phoneParts['number'],
            'telephone_country' => $phoneParts['country'],
        ];
        $this->paymentPreference = (float) ($formation->price ?? 0) > 0 ? 'full' : 'free';
        $this->couponCode = strtoupper((string) request()->query('coupon', ''));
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
            (float) ($this->formation->price ?? 0),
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

        $isPaidFormation = (float) ($this->formation->price ?? 0) > 0;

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
            (float) ($this->formation->price ?? 0),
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

        if ((float) ($this->formation->price ?? 0) > 0) {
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

<main class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-white">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
        <a href="{{ route('formations.show', $formation->slug) }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-zinc-600 transition hover:text-emerald-700 dark:text-zinc-300 dark:hover:text-emerald-300">
            <flux:icon.arrow-left class="size-4" /> {{ __('Retour à la formation') }}
        </a>

        <header class="mt-7 max-w-3xl">
            <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-700 dark:text-emerald-400"><span class="h-px w-7 bg-current"></span>{{ __('Inscription') }}</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">{{ __('Finalisez votre inscription') }}</h1>
            <p class="mt-3 text-base leading-7 text-zinc-600 dark:text-zinc-400">{{ __('Complétez vos informations et vérifiez le récapitulatif avant de confirmer votre demande.') }}</p>
        </header>

        @if (session('status'))
            <div role="status" class="mt-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">{{ session('status') }}</div>
        @endif

        <form wire:submit="submitRegistration" class="mt-8 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <section class="space-y-6">
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-7">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.identification class="size-5" /></span>
                        <div><h2 class="text-lg font-semibold">{{ __('Vos informations') }}</h2><p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Ces informations serviront à préparer votre suivi de formation.') }}</p></div>
                    </div>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <flux:input wire:model="registrationDetails.first_name" label="{{ __('Prénom') }}" autocomplete="given-name" required />
                        <flux:input wire:model="registrationDetails.last_name" label="{{ __('Nom') }}" autocomplete="family-name" required />
                        <flux:field>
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
                        <flux:input wire:model="registrationDetails.city" label="{{ __('Ville') }}" autocomplete="address-level2" required />
                        <flux:input wire:model="registrationDetails.country" label="{{ __('Pays') }}" autocomplete="country-name" required />
                        <x-responsive-select id="registration-level" :label="__('Votre niveau actuel')" model="registrationDetails.level" :live="false" :value="$registrationDetails['level'] ?? ''" :placeholder="__('Choisir un niveau')" :options="['beginner' => __('Débutant'), 'intermediate' => __('Intermédiaire'), 'advanced' => __('Avancé')]" />
                        <x-responsive-select id="registration-situation" :label="__('Votre situation')" model="registrationDetails.situation" :live="false" :value="$registrationDetails['situation'] ?? ''" :placeholder="__('Choisir votre situation')" :options="['student' => __('Étudiant(e)'), 'employee' => __('Salarié(e)'), 'freelance' => __('Indépendant(e)'), 'job_seeker' => __('En recherche d’emploi'), 'other' => __('Autre')]" />
                        <div class="sm:col-span-2"><x-responsive-select id="registration-discovery-source" :label="__('Comment avez-vous connu cette formation ?')" model="registrationDetails.discovery_source" :live="false" :value="$registrationDetails['discovery_source'] ?? ''" :options="['' => __('Je préfère ne pas préciser'), 'search' => __('Recherche web'), 'social' => __('Réseaux sociaux'), 'recommendation' => __('Recommandation'), 'blog' => __('Blog ou vidéo'), 'other' => __('Autre')]" /></div>
                        <div class="sm:col-span-2"><flux:textarea wire:model="registrationDetails.objective" label="{{ __('Votre objectif') }}" description="{{ __('Facultatif, 500 caractères maximum.') }}" rows="3" maxlength="500" placeholder="{{ __('Qu’aimeriez-vous construire ou apprendre ?') }}" /></div>
                    </div>

                    <div class="mt-5 space-y-3 rounded-xl bg-zinc-50 p-4 dark:bg-zinc-950/70">
                        <flux:checkbox wire:model="registrationDetails.has_computer" label="{{ __('Je dispose d’un ordinateur et d’une connexion internet.') }}" />
                        <flux:checkbox wire:model="registrationDetails.accessibility_needs" label="{{ __('Je souhaite parler d’un besoin d’adaptation avec le formateur.') }}" />
                    </div>
                </div>

                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-7">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.clipboard-document-check class="size-5" /></span>
                        <div><h2 class="text-lg font-semibold">{{ __('Modalités et confirmation') }}</h2><p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Choisissez vos modalités et confirmez les informations transmises.') }}</p></div>
                    </div>

                    @if ((float) ($formation->price ?? 0) > 0)
                        <fieldset class="mt-6 space-y-3">
                            <legend class="mb-3 text-sm font-semibold">{{ __('Préférence de règlement') }}</legend>
                            @foreach (['full' => [__('Paiement complet'), __('Le montant total sera réglé depuis votre espace paiements.')], 'deposit' => [__('Acompte à la réservation'), __('Les modalités seront confirmées par l’équipe.')], 'on_site' => [__('Paiement sur place'), __('À confirmer avec l’équipe avant la session.')]] as $method => [$methodTitle, $methodDescription])
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $paymentPreference === $method ? 'border-emerald-600 bg-emerald-50/70 dark:border-emerald-500 dark:bg-emerald-950/30' : 'border-zinc-200 dark:border-zinc-800' }}">
                                    <input type="radio" wire:model="paymentPreference" value="{{ $method }}" class="mt-1 size-4 accent-emerald-700">
                                    <span><span class="block font-semibold">{{ $methodTitle }}</span><span class="mt-1 block text-sm leading-5 text-zinc-600 dark:text-zinc-400">{{ $methodDescription }}</span></span>
                                </label>
                            @endforeach
                        </fieldset>
                    @else
                        <div class="mt-6 rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-950 dark:bg-emerald-950/30 dark:text-emerald-100">{{ __('Cette formation est gratuite.') }}</div>
                    @endif

                    <flux:textarea class="mt-5" wire:model="registrationMessage" label="{{ __('Message complémentaire') }}" description="{{ __('Facultatif : attentes ou contraintes à signaler.') }}" rows="3" maxlength="2000" />

                    <div class="mt-5 space-y-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
                        <flux:checkbox wire:model="termsAccepted" label="{{ __('J’accepte les conditions de participation.') }}" />
                        <p class="-mt-2 ml-7 text-xs text-zinc-500 dark:text-zinc-400"><a class="underline underline-offset-2" href="{{ route('terms') }}" target="_blank" rel="noopener">{{ __('Lire les conditions d’utilisation') }}</a></p>
                        <flux:checkbox wire:model="privacyAccepted" label="{{ __('J’ai lu la politique de confidentialité et accepte l’utilisation de mes données pour gérer mon inscription.') }}" />
                        <p class="-mt-2 ml-7 text-xs text-zinc-500 dark:text-zinc-400"><a class="underline underline-offset-2" href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('Lire la politique de confidentialité') }}</a></p>
                        <flux:checkbox wire:model="newsletterOptIn" label="{{ __('Je souhaite recevoir la newsletter GauDev. Je pourrai me désinscrire à tout moment.') }}" />
                    </div>
                </div>
            </section>

            <aside class="space-y-5 lg:sticky lg:top-6">
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                    <h2 class="text-lg font-semibold">{{ __('Récapitulatif') }}</h2>
                    <div class="mt-5 flex gap-4 border-b border-zinc-200 pb-5 dark:border-zinc-800">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><flux:icon.academic-cap class="size-6" /></span>
                        <div class="min-w-0"><p class="font-semibold">{{ $formation->localized('title') }}</p><p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __($formation->delivery_mode_label) }}</p></div>
                    </div>

                    @if ((float) ($formation->price ?? 0) > 0)
                        <div class="mt-5">
                            <label for="formation-coupon" class="text-sm font-semibold">{{ __('Code promo ou récompense') }}</label>
                            <div class="mt-2 flex gap-2">
                                <input id="formation-coupon" type="text" wire:model.live.debounce.350ms="couponCode" autocomplete="off" placeholder="RWD-MRRMDQ" class="min-w-0 flex-1 rounded-xl border border-zinc-300 bg-white px-3 py-2.5 text-sm uppercase outline-none ring-emerald-600 transition focus:ring-2 dark:border-zinc-700 dark:bg-zinc-950">
                                <button type="button" wire:click="$refresh" class="rounded-xl border border-zinc-300 px-3 text-sm font-semibold hover:border-emerald-600 dark:border-zinc-700" aria-label="{{ __('Vérifier le code promo') }}"><flux:icon.arrow-path class="size-4" /></button>
                            </div>
                            @if (filled($couponCode))
                                <p class="mt-2 text-sm {{ $this->couponPreview['valid'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">{{ $this->couponPreview['message'] ?: ($this->couponPreview['valid'] ? __('Code appliqué.') : '') }}</p>
                            @endif
                            <flux:error name="couponCode" />
                            @if ($this->personalCoupons->isNotEmpty())
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($this->personalCoupons as $coupon)
                                        <button type="button" wire:key="personal-coupon-{{ $coupon->getKey() }}" wire:click="applyCoupon('{{ $coupon->code }}')" class="rounded-full bg-emerald-50 px-3 py-1.5 font-mono text-xs font-semibold text-emerald-800 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-200">{{ $coupon->code }}</button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-zinc-600 dark:text-zinc-400">{{ __('Formation') }}</dt><dd class="text-right font-medium">{{ (float) ($formation->price ?? 0) > 0 ? \Illuminate\Support\Number::currency((float) $formation->price, $formation->currency ?: 'EUR', locale: app()->getLocale()) : __('Gratuit') }}</dd></div>
                        @if ((float) ($formation->price ?? 0) > 0 && $this->couponPreview['valid'])
                            <div class="flex justify-between gap-4 text-emerald-700 dark:text-emerald-300"><dt>{{ __('Réduction') }}</dt><dd>−{{ \Illuminate\Support\Number::currency($this->couponPreview['discount'], $formation->currency ?: 'EUR', locale: app()->getLocale()) }}</dd></div>
                            <div class="flex justify-between gap-4 border-t border-zinc-200 pt-3 dark:border-zinc-800"><dt class="font-semibold">{{ __('À régler') }}</dt><dd class="text-right font-bold">{{ \Illuminate\Support\Number::currency($this->couponPreview['final_amount'], $formation->currency ?: 'EUR', locale: app()->getLocale()) }}</dd></div>
                        @endif
                    </dl>

                    <p class="mt-5 flex gap-2 rounded-xl bg-zinc-50 p-3 text-xs leading-5 text-zinc-600 dark:bg-zinc-950 dark:text-zinc-400"><flux:icon.shield-check class="mt-0.5 size-4 shrink-0 text-emerald-700 dark:text-emerald-300" />{{ (float) ($formation->price ?? 0) > 0 ? __('Votre demande est enregistrée avant le paiement. Le règlement sécurisé et son suivi sont accessibles depuis votre espace paiements.') : ($formation->requires_registration_approval ? __('Le formateur confirmera votre accès après examen de l’inscription.') : __('Votre accès sera disponible dès la confirmation de votre inscription gratuite.')) }}</p>
                    <flux:error name="registration" />
                    <button type="submit" wire:loading.attr="disabled" wire:target="submitRegistration" class="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400">
                        <span wire:loading.remove wire:target="submitRegistration">{{ (float) ($formation->price ?? 0) > 0 ? __('Continuer vers le paiement') : __('Confirmer mon inscription') }}</span>
                        <span wire:loading wire:target="submitRegistration">{{ __('Envoi en cours…') }}</span>
                        <flux:icon.arrow-right wire:loading.remove wire:target="submitRegistration" class="size-4" />
                    </button>
                </div>
            </aside>
        </form>
    </div>
</main>
