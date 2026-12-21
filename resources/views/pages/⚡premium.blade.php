<?php

use App\Actions\Subscriptions\ActivateUserSubscription;
use App\Models\PlanAbonnement;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\PhoneInputService;
use App\Services\PaymentGatewayService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Propaganistas\LaravelPhone\Rules\Phone;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::main')] #[Title('Abonnement Premium — GauDev')] class extends Component
{
    public string $billingCycle = 'all';

    public ?string $selectedPlanId = null;

    public string $paymentMethod = UserSubscription::METHOD_MOBILE_MONEY;

    public string $paymentProvider = 'mpesa';

    public string $phoneNumber = '';

    public string $phoneNumberCountry = 'CD';

    public string $paymentReference = '';

    public string $couponCode = '';

    public bool $termsAccepted = false;

    public bool $showCheckoutModal = false;

    public function mount(): void
    {
        $user = Auth::user();
        $this->phoneNumberCountry = app(PhoneInputService::class)->defaultCountry(session('country'));

        if ($user instanceof User && filled($user->telephone)) {
            $phoneParts = app(PhoneInputService::class)->split($user->telephone, $this->phoneNumberCountry);
            $this->phoneNumber = $phoneParts['number'];
            $this->phoneNumberCountry = $phoneParts['country'];
        }
    }

    #[Computed]
    public function plans(): Collection
    {
        $query = PlanAbonnement::query()->active();

        if (in_array($this->billingCycle, [PlanAbonnement::CYCLE_MONTHLY, PlanAbonnement::CYCLE_SEMIANNUAL, PlanAbonnement::CYCLE_YEARLY], true)) {
            $query->where('billing_cycle', $this->billingCycle);
        }

        return $query->get();
    }

    #[Computed]
    public function selectedPlan(): ?PlanAbonnement
    {
        if (blank($this->selectedPlanId)) {
            return null;
        }

        return PlanAbonnement::query()->active()->find($this->selectedPlanId);
    }

    #[Computed]
    public function activeSubscription(): ?UserSubscription
    {
        $user = Auth::user();

        return $user instanceof User ? $user->activeSubscription() : null;
    }

    #[Computed]
    public function pendingSubscription(): ?UserSubscription
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return $user->subscriptions()
            ->with('plan')
            ->where('status', UserSubscription::STATUS_PENDING)
            ->latest()
            ->first();
    }

    /**
     * @return array<string, array{label: string, short: string, number: string, instructions: string, color: string}>
     */
    #[Computed]
    public function mobileMoneyProviders(): array
    {
        return app(PaymentGatewayService::class)->mobileMoneyProviders();
    }

    #[Computed]
    public function stripeAvailable(): bool
    {
        return app(PaymentGatewayService::class)->isStripeConfigured();
    }

    /**
     * @return array{valid: bool, coupon: ?\App\Models\PaymentCoupon, discount: float, final_amount: float, message: string}
     */
    #[Computed]
    public function couponPreview(): array
    {
        $plan = $this->selectedPlan;
        $user = Auth::user();

        if (! $plan instanceof PlanAbonnement || ! $user instanceof User) {
            return [
                'valid' => false,
                'coupon' => null,
                'discount' => 0.0,
                'final_amount' => (float) ($plan?->price ?? 0),
                'message' => '',
            ];
        }

        return app(PaymentGatewayService::class)->previewCoupon(
            $this->couponCode,
            $user,
            \App\Models\PaymentCoupon::TARGET_SUBSCRIPTION,
            (float) $plan->price,
        );
    }

    public function openCheckout(string $planId): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            session()->put('url.intended', route('premium.index'));
            $this->redirectRoute('login', navigate: true);

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            Flux::toast(
                heading: __('Email à vérifier'),
                text: __('Vérifiez votre adresse email avant de souscrire à GauDev Premium.'),
                variant: 'warning',
            );

            return;
        }

        $plan = PlanAbonnement::query()->active()->findOrFail($planId);
        $this->selectedPlanId = (string) $plan->getKey();
        $this->paymentReference = '';
        $this->termsAccepted = false;
        $this->resetValidation();
        $this->showCheckoutModal = true;
    }

    public function submitSubscription(PaymentGatewayService $gateway, ActivateUserSubscription $activate): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);

        $plan = PlanAbonnement::query()->active()->findOrFail($this->selectedPlanId);
        $allowedMethods = [UserSubscription::METHOD_MOBILE_MONEY, UserSubscription::METHOD_BANK_TRANSFER];

        if ($gateway->isStripeConfigured()) {
            $allowedMethods[] = UserSubscription::METHOD_STRIPE;
        }

        $isStripe = $this->paymentMethod === UserSubscription::METHOD_STRIPE;

        $validated = $this->validate([
            'paymentMethod' => ['required', 'in:'.implode(',', $allowedMethods)],
            'paymentProvider' => [$this->paymentMethod === UserSubscription::METHOD_MOBILE_MONEY ? 'required' : 'nullable', 'in:mpesa,airtel_money,orange_money,africell_money,bank,stripe'],
            'phoneNumber' => [
                $this->paymentMethod === UserSubscription::METHOD_MOBILE_MONEY ? 'required' : 'nullable',
                'string',
                'max:32',
                (new Phone)->countryField('phoneNumberCountry'),
            ],
            'phoneNumberCountry' => app(PhoneInputService::class)->countryRules('phoneNumber'),
            'paymentReference' => [$isStripe ? 'nullable' : 'required', 'string', 'max:255'],
            'couponCode' => ['nullable', 'string', 'max:64'],
            'termsAccepted' => ['accepted'],
        ], [
            'paymentReference.required' => __('Saisissez la référence de votre transaction Mobile Money ou virement.'),
            'phoneNumber.required' => __('Indiquez le numéro utilisé pour le paiement Mobile Money.'),
            'termsAccepted.accepted' => __('Acceptez les conditions d’abonnement pour continuer.'),
        ]);

        $validated['phoneNumber'] = app(PhoneInputService::class)->normalize(
            $validated['phoneNumber'] ?? null,
            $validated['phoneNumberCountry'] ?? null,
        );

        $subscription = DB::transaction(function () use ($user, $plan, $validated, $gateway): UserSubscription {
            $pendingExists = UserSubscription::query()
                ->where('user_id', $user->getKey())
                ->where('status', UserSubscription::STATUS_PENDING)
                ->lockForUpdate()
                ->exists();

            if ($pendingExists) {
                throw ValidationException::withMessages([
                    'paymentReference' => __('Vous avez déjà une demande d’abonnement en cours de vérification.'),
                ]);
            }

            $pricing = $gateway->lockAndConsumeCoupon(
                $validated['couponCode'] ?? null,
                $user,
                \App\Models\PaymentCoupon::TARGET_SUBSCRIPTION,
                (float) $plan->price,
            );

            $provider = $validated['paymentMethod'] === UserSubscription::METHOD_MOBILE_MONEY
                ? $validated['paymentProvider']
                : ($validated['paymentMethod'] === UserSubscription::METHOD_STRIPE ? 'stripe' : 'bank');

            return UserSubscription::query()->create([
                'user_id' => $user->getKey(),
                'plan_abonnement_id' => $plan->getKey(),
                'coupon_id' => $pricing['coupon']?->getKey(),
                'status' => UserSubscription::STATUS_PENDING,
                'payment_method' => $validated['paymentMethod'],
                'payment_provider' => $provider,
                'payment_reference' => $validated['paymentMethod'] === UserSubscription::METHOD_STRIPE
                    ? null
                    : trim((string) $validated['paymentReference']),
                'phone_number' => trim((string) ($validated['phoneNumber'] ?? '')) ?: null,
                'amount' => $pricing['final_amount'],
                'discount_amount' => $pricing['discount'],
                'currency' => $plan->currency ?: 'USD',
                'invoice_number' => 'INV-SUB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            ]);
        });

        // If 100% covered by promo coupon, activate right away!
        if ((float) $subscription->amount <= 0) {
            $activate($subscription, UserSubscription::STATUS_ACTIVE, __('Activé automatiquement (coupon 100 %)'));
            $this->showCheckoutModal = false;
            unset($this->activeSubscription, $this->pendingSubscription);
            Flux::toast(heading: __('Premium activé'), text: __('Votre abonnement Premium est actif dès maintenant sans blocage.'), variant: 'success');

            return;
        }

        if ($validated['paymentMethod'] === UserSubscription::METHOD_STRIPE && $gateway->isStripeConfigured()) {
            $successBase = URL::temporarySignedRoute('payments.stripe.success', now()->addHours(2), [
                'type' => 'subscription',
                'record' => $subscription->getKey(),
            ]);

            $session = $gateway->createStripeCheckoutSession(
                $user,
                __('Abonnement :plan', ['plan' => $plan->localized('name')]),
                (float) $subscription->amount,
                (string) $subscription->currency,
                $successBase.'&session_id={CHECKOUT_SESSION_ID}',
                route('premium.index'),
                [
                    'subscription_id' => (string) $subscription->getKey(),
                    'user_id' => (string) $user->getKey(),
                ],
            );

            if ($session !== null) {
                $subscription->forceFill([
                    'stripe_session_id' => $session['id'],
                    'payment_reference' => $session['id'],
                ])->save();

                $this->redirect($session['url']);

                return;
            }
        }

        $this->showCheckoutModal = false;
        unset($this->activeSubscription, $this->pendingSubscription);
        Flux::toast(
            heading: __('Demande enregistrée'),
            text: __('Votre référence de paiement a été transmise. Votre accès Premium sera activé après vérification.'),
            variant: 'success',
        );
    }

    public function cancelPendingSubscription(ActivateUserSubscription $activate): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $pending = $this->pendingSubscription;

        if ($pending instanceof UserSubscription && (string) $pending->user_id === (string) $user->getKey()) {
            $activate($pending, UserSubscription::STATUS_CANCELLED, __('Annulé par l’utilisateur'));
            unset($this->pendingSubscription);
            Flux::toast(heading: __('Demande annulée'), text: __('Votre demande d’abonnement en attente a été annulée.'), variant: 'success');
        }
    }
}; ?>

<section class="min-h-screen w-full min-w-0 overflow-x-clip bg-[#f4faf8] py-8 dark:bg-[#050d0b] sm:py-12">
    <div class="mx-auto w-full min-w-0 max-w-6xl space-y-8 px-4 sm:space-y-10 sm:px-6 lg:px-8">
        <header class="relative min-w-0 overflow-hidden rounded-3xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-10 lg:p-12">
            <div class="pointer-events-none absolute -right-20 -top-20 size-72 rounded-full bg-emerald-400/15 blur-3xl" aria-hidden="true"></div>
            <div class="max-w-3xl space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                    <flux:icon.sparkles class="size-4" /> {{ __('GauDev Premium') }}
                </span>
                <h1 class="site-public-hero-title text-balance font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ __('Un seul pass pour accéder à toutes nos formations sans blocage') }}
                </h1>
                <p class="site-public-hero-subtitle text-zinc-600 dark:text-zinc-400">
                    {{ __('Débloquez immédiatement chaque formation payante, les modules avancés, les supports PDF et les évaluations certificatives. Paiement flexible via Mobile Money RDC ou Stripe.') }}
                </p>
            </div>

            @if (session('payment_success'))
                <div class="mt-6">
                    <flux:callout variant="success" icon="check-circle" heading="{{ __('Paiement confirmé') }}" text="{{ session('payment_success') }}" />
                </div>
            @endif

            @if ($this->activeSubscription)
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-emerald-500/30 bg-emerald-50/70 p-4 dark:bg-emerald-950/30">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl bg-emerald-600 text-white">
                            <flux:icon.check-badge class="size-5" />
                        </span>
                        <div>
                            <p class="font-semibold text-zinc-950 dark:text-white">
                                {{ __('Votre pass :plan est actif', ['plan' => $this->activeSubscription->plan?->name ?? 'Premium']) }}
                            </p>
                            <p class="text-xs text-zinc-600 dark:text-zinc-400">
                                {{ __('Accès illimité jusqu’au :date', ['date' => $this->activeSubscription->ends_at?->translatedFormat('d F Y') ?? '—']) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <flux:button :href="route('formations.index')" wire:navigate variant="primary" size="sm">
                            {{ __('Explorer les formations') }}
                        </flux:button>
                        <flux:button :href="route('payments.invoice', ['type' => 'subscription', 'id' => $this->activeSubscription->getKey()])" target="_blank" size="sm" variant="outline">
                            {{ __('Voir la facture') }}
                        </flux:button>
                    </div>
                </div>
            @elseif ($this->pendingSubscription)
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-500/30 bg-amber-50/70 p-4 dark:bg-amber-950/30">
                    <div>
                        <p class="font-semibold text-zinc-950 dark:text-white">
                            {{ __('Vérification en cours : :plan', ['plan' => $this->pendingSubscription->plan?->localized('name') ?? __('Premium')]) }}
                        </p>
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">
                            {{ __('Référence : :ref · Montant : :amount :currency', [
                                'ref' => $this->pendingSubscription->payment_reference ?: '—',
                                'amount' => \Illuminate\Support\Number::currency((float) $this->pendingSubscription->amount, $this->pendingSubscription->currency ?: 'USD'),
                                'currency' => $this->pendingSubscription->currency,
                            ]) }}
                        </p>
                    </div>
                    <flux:button wire:click="cancelPendingSubscription" variant="ghost" size="sm">
                        {{ __('Annuler la demande') }}
                    </flux:button>
                </div>
            @endif
        </header>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="inline-flex max-w-full flex-wrap rounded-xl border border-[#cfe3dc] bg-white p-1 dark:border-[#1a332c] dark:bg-[#0c1815]">
                @foreach (['all' => __('Tous les plans'), \App\Models\PlanAbonnement::CYCLE_MONTHLY => __('Mensuels'), \App\Models\PlanAbonnement::CYCLE_SEMIANNUAL => __('Semestriels'), \App\Models\PlanAbonnement::CYCLE_YEARLY => __('Annuels')] as $cycle => $label)
                    <button type="button" wire:click="$set('billingCycle', '{{ $cycle }}')"
                        class="rounded-lg px-3.5 py-1.5 text-xs font-medium transition sm:px-4 sm:text-sm {{ $billingCycle === $cycle ? 'bg-emerald-600 text-white' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @auth
                <a href="{{ route('dashboard.billing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline dark:text-emerald-300">
                    <flux:icon.credit-card class="size-4" /> {{ __('Gérer mes paiements & factures') }}
                </a>
            @endauth
        </div>

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($this->plans as $plan)
                <article wire:key="premium-plan-{{ $plan->getKey() }}"
                    class="flex flex-col justify-between rounded-2xl border {{ $plan->is_featured ? 'border-emerald-500 ring-1 ring-emerald-500/30' : 'border-[#cfe3dc] dark:border-[#1a332c]' }} bg-white p-6 dark:bg-[#0c1815]">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-xl font-semibold text-zinc-950 dark:text-white">{{ $plan->localized('name') }}</h2>
                                @if (filled($plan->localized('tagline')))
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $plan->localized('tagline') }}</p>
                                @endif
                            </div>
                            @if (filled($plan->localized('badge_label')))
                                <flux:badge color="{{ $plan->is_featured ? 'emerald' : 'zinc' }}" size="sm">{{ $plan->localized('badge_label') }}</flux:badge>
                            @endif
                        </div>

                        <div class="mt-5 flex items-baseline gap-1.5">
                            <span class="text-3xl font-bold tracking-tight text-zinc-950 dark:text-white">
                                {{ \Illuminate\Support\Number::currency((float) $plan->price, $plan->currency ?: 'USD') }}
                            </span>
                            <span class="text-sm text-zinc-500 dark:text-zinc-400">/ {{ $plan->cycleLabel() }}</span>
                        </div>

                        @if ($plan->discount_percent > 0)
                            <p class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">
                                {{ __('Économisez :percent % par rapport au tarif mensuel', ['percent' => $plan->discount_percent]) }}
                            </p>
                        @endif

                        @if (filled($plan->localized('description')))
                            <p class="mt-4 text-sm leading-6 text-zinc-600 dark:text-zinc-400">{{ $plan->localized('description') }}</p>
                        @endif

                        @if (! empty($plan->localized('features')))
                            <ul class="mt-5 space-y-2.5 text-sm text-zinc-700 dark:text-zinc-300">
                                @foreach ((array) $plan->localized('features') as $feature)
                                    <li class="flex items-start gap-2">
                                        <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="mt-6 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                        <flux:button wire:click="openCheckout('{{ $plan->getKey() }}')" variant="{{ $plan->is_featured ? 'primary' : 'outline' }}" class="w-full">
                            {{ $this->activeSubscription ? __('Renouveler / Prolonger') : __('Choisir ce pass') }}
                        </flux:button>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-zinc-300 bg-white p-10 text-center dark:border-zinc-700 dark:bg-[#0c1815]">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Aucun plan Premium actif n’est encore configuré.') }}</p>
                </div>
            @endforelse
        </div>
    </div>

    <flux:modal wire:model="showCheckoutModal" class="max-w-xl">
        @if ($this->selectedPlan)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">{{ __('Souscrire à :plan', ['plan' => $this->selectedPlan->localized('name')]) }}</flux:heading>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ \Illuminate\Support\Number::currency((float) $this->selectedPlan->price, $this->selectedPlan->currency ?: 'USD') }} / {{ $this->selectedPlan->cycleLabel() }}
                    </p>
                </div>

                <flux:field>
                    <flux:label>{{ __('Code promo (optionnel)') }}</flux:label>
                    <flux:input wire:model.live.debounce.350ms="couponCode" placeholder="EX: RWD-AB12CD" copyable />
                    @if (filled($couponCode) && $this->couponPreview['message'] !== '')
                        <p class="mt-1 text-xs font-medium {{ $this->couponPreview['valid'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ $this->couponPreview['message'] }}
                            @if ($this->couponPreview['valid'])
                                — {{ __('Total à payer :amount', ['amount' => \Illuminate\Support\Number::currency((float) $this->couponPreview['final_amount'], $this->selectedPlan->currency ?: 'USD')]) }}
                            @endif
                        </p>
                    @endif
                    <flux:error name="couponCode" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Mode de paiement') }}</flux:label>
                    <flux:select wire:model.live="paymentMethod">
                        <option value="{{ \App\Models\UserSubscription::METHOD_MOBILE_MONEY }}">{{ __('Mobile Money RDC (M-Pesa, Airtel, Orange, Africell)') }}</option>
                        <option value="{{ \App\Models\UserSubscription::METHOD_BANK_TRANSFER }}">{{ __('Virement bancaire / Espèces') }}</option>
                        @if ($this->stripeAvailable)
                            <option value="{{ \App\Models\UserSubscription::METHOD_STRIPE }}">{{ __('Carte bancaire (Stripe Checkout)') }}</option>
                        @endif
                    </flux:select>
                </flux:field>

                @if ($paymentMethod === \App\Models\UserSubscription::METHOD_MOBILE_MONEY)
                    <div class="space-y-3 rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <flux:field>
                            <flux:label>{{ __('Opérateur Mobile Money') }}</flux:label>
                            <flux:select wire:model.live="paymentProvider">
                                @foreach ($this->mobileMoneyProviders as $providerKey => $provider)
                                    <option value="{{ $providerKey }}">{{ $provider['label'] }}</option>
                                @endforeach
                            </flux:select>
                        </flux:field>

                        @if (isset($this->mobileMoneyProviders[$paymentProvider]))
                            <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-300">
                                {{ $this->mobileMoneyProviders[$paymentProvider]['instructions'] }}
                            </p>
                        @endif

                        <flux:field>
                            <flux:label for="premium-phone-number">{{ __('Votre numéro Mobile Money') }}</flux:label>
                            <x-phone-input
                                number-model="phoneNumber"
                                country-model="phoneNumberCountry"
                                :number="$phoneNumber"
                                :country="$phoneNumberCountry"
                                id="premium-phone-number"
                                :placeholder="__('Saisir un numéro')"
                            />
                            <flux:error name="phoneNumber" />
                        </flux:field>
                    </div>
                @endif

                @if ($paymentMethod !== \App\Models\UserSubscription::METHOD_STRIPE)
                    <flux:field>
                        <flux:label>{{ __('Référence de transaction') }}</flux:label>
                        <flux:input wire:model="paymentReference" placeholder="EX: MP261205.1145.A9021" />
                        <flux:error name="paymentReference" />
                    </flux:field>
                @endif

                <label class="flex items-start gap-2.5 text-sm text-zinc-700 dark:text-zinc-300">
                    <input type="checkbox" wire:model="termsAccepted" class="mt-1 rounded border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                    <span>{{ __('J’accepte les conditions d’abonnement GauDev Premium et confirme l’exactitude des informations de paiement.') }}</span>
                </label>
                <flux:error name="termsAccepted" />

                <div class="flex justify-end gap-2 pt-2">
                    <flux:button wire:click="$set('showCheckoutModal', false)" variant="ghost">{{ __('Annuler') }}</flux:button>
                    <flux:button wire:click="submitSubscription" variant="primary">
                        {{ $paymentMethod === \App\Models\UserSubscription::METHOD_STRIPE ? __('Payer par carte (Stripe)') : __('Valider ma demande') }}
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</section>
