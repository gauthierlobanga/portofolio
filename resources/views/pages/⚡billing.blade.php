<?php

use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\PaymentCoupon;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\PaymentGatewayService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app.sidebar')] #[Title('Paiements, Coupons & Factures')] class extends Component
{
    public ?string $checkoutTargetType = null;

    public ?string $checkoutRecordId = null;

    public string $paymentMethod = 'mobile_money';

    public string $paymentProvider = 'mpesa';

    public string $paymentReference = '';

    public string $couponCode = '';

    public bool $showPaymentModal = false;

    #[Computed]
    public function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    #[Computed]
    public function subscriptions(): Collection
    {
        return $this->user->subscriptions()->with('plan')->latest()->get();
    }

    #[Computed]
    public function formationRegistrations(): Collection
    {
        return $this->user->formationRegistrations()
            ->with('formation')
            ->where(function ($query): void {
                $query->where('amount', '>', 0)
                    ->orWhere('payment_status', '!=', FormationRegistration::PAYMENT_FREE);
            })
            ->latest()
            ->get();
    }

    #[Computed]
    public function modulePurchases(): Collection
    {
        return $this->user->formationModulePurchases()
            ->with('module.formation')
            ->latest()
            ->get();
    }

    #[Computed]
    public function personalCoupons(): Collection
    {
        return $this->user->personalCoupons()
            ->where('is_active', true)
            ->latest()
            ->get();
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

    public function openPaymentModal(string $type, string $recordId): void
    {
        abort_unless(in_array($type, ['formation', 'module'], true), 404);

        $this->checkoutTargetType = $type;
        $this->checkoutRecordId = $recordId;
        $this->paymentReference = '';
        $this->couponCode = '';
        $this->resetValidation();
        $this->showPaymentModal = true;
    }

    public function submitUnifiedPayment(PaymentGatewayService $gateway): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);

        $allowedMethods = ['mobile_money', 'bank_transfer'];
        if ($gateway->isStripeConfigured()) {
            $allowedMethods[] = 'stripe';
        }

        $isStripe = $this->paymentMethod === 'stripe';

        $validated = $this->validate([
            'paymentMethod' => ['required', 'in:'.implode(',', $allowedMethods)],
            'paymentProvider' => [$this->paymentMethod === 'mobile_money' ? 'required' : 'nullable', 'in:mpesa,airtel_money,orange_money,africell_money,bank,stripe'],
            'paymentReference' => [$isStripe ? 'nullable' : 'required', 'string', 'max:255'],
            'couponCode' => ['nullable', 'string', 'max:64'],
        ], [
            'paymentReference.required' => __('Saisissez votre référence de transaction.'),
        ]);

        if ($this->checkoutTargetType === 'formation') {
            $record = DB::transaction(function () use ($user, $validated, $gateway): FormationRegistration {
                $registration = FormationRegistration::query()
                    ->with('formation')
                    ->where('user_id', $user->getKey())
                    ->lockForUpdate()
                    ->findOrFail($this->checkoutRecordId);

                if ($registration->payment_status === FormationRegistration::PAYMENT_PAID) {
                    throw ValidationException::withMessages(['paymentReference' => __('Cette formation est déjà réglée.')]);
                }

                $baseAmount = (float) ($registration->amount ?: $registration->formation?->price ?? 0);
                $pricing = $gateway->lockAndConsumeCoupon(
                    $validated['couponCode'] ?? null,
                    $user,
                    PaymentCoupon::TARGET_FORMATION,
                    $baseAmount,
                );

                $registration->forceFill([
                    'coupon_id' => $pricing['coupon']?->getKey(),
                    'discount_amount' => $pricing['discount'],
                    'amount' => $pricing['final_amount'],
                    'payment_method' => $validated['paymentMethod'],
                    'payment_provider' => $validated['paymentMethod'] === 'mobile_money' ? $validated['paymentProvider'] : $validated['paymentMethod'],
                    'payment_reference' => $validated['paymentMethod'] === 'stripe' ? $registration->payment_reference : trim((string) $validated['paymentReference']),
                    'payment_status' => $pricing['final_amount'] <= 0 ? FormationRegistration::PAYMENT_PAID : FormationRegistration::PAYMENT_PENDING,
                    'status' => $pricing['final_amount'] <= 0 ? FormationRegistration::STATUS_APPROVED : $registration->status,
                    'approved_at' => $pricing['final_amount'] <= 0 ? ($registration->approved_at ?? now()) : $registration->approved_at,
                ])->save();

                return $registration;
            });

            if ($validated['paymentMethod'] === 'stripe' && (float) $record->amount > 0 && $gateway->isStripeConfigured()) {
                $successBase = URL::temporarySignedRoute('payments.stripe.success', now()->addHours(2), [
                    'type' => 'formation',
                    'record' => $record->getKey(),
                ]);
                $session = $gateway->createStripeCheckoutSession(
                    $user,
                    $record->formation?->title ?? __('Formation GauDev'),
                    (float) $record->amount,
                    (string) $record->currency,
                    $successBase.'&session_id={CHECKOUT_SESSION_ID}',
                    route('dashboard.billing'),
                    ['formation_registration_id' => (string) $record->getKey()],
                );

                if ($session !== null) {
                    $record->forceFill(['payment_reference' => $session['id']])->save();
                    $this->redirect($session['url']);

                    return;
                }
            }
        } elseif ($this->checkoutTargetType === 'module') {
            $record = DB::transaction(function () use ($user, $validated, $gateway): FormationModulePurchase {
                $purchase = FormationModulePurchase::query()
                    ->with('module')
                    ->where('user_id', $user->getKey())
                    ->lockForUpdate()
                    ->findOrFail($this->checkoutRecordId);

                if ($purchase->status === FormationModulePurchase::STATUS_PAID) {
                    throw ValidationException::withMessages(['paymentReference' => __('Ce module est déjà débloqué.')]);
                }

                $baseAmount = (float) ($purchase->amount ?: $purchase->module?->price ?? 0);
                $pricing = $gateway->lockAndConsumeCoupon(
                    $validated['couponCode'] ?? null,
                    $user,
                    PaymentCoupon::TARGET_MODULE,
                    $baseAmount,
                );

                $purchase->forceFill([
                    'coupon_id' => $pricing['coupon']?->getKey(),
                    'discount_amount' => $pricing['discount'],
                    'amount' => $pricing['final_amount'],
                    'payment_method' => $validated['paymentMethod'],
                    'payment_provider' => $validated['paymentMethod'] === 'mobile_money' ? $validated['paymentProvider'] : $validated['paymentMethod'],
                    'payment_reference' => $validated['paymentMethod'] === 'stripe' ? $purchase->payment_reference : trim((string) $validated['paymentReference']),
                    'status' => $pricing['final_amount'] <= 0 ? FormationModulePurchase::STATUS_PAID : FormationModulePurchase::STATUS_PENDING,
                ])->save();

                return $purchase;
            });

            if ($validated['paymentMethod'] === 'stripe' && (float) $record->amount > 0 && $gateway->isStripeConfigured()) {
                $successBase = URL::temporarySignedRoute('payments.stripe.success', now()->addHours(2), [
                    'type' => 'module',
                    'record' => $record->getKey(),
                ]);
                $session = $gateway->createStripeCheckoutSession(
                    $user,
                    $record->module?->title ?? __('Module GauDev'),
                    (float) $record->amount,
                    (string) $record->currency,
                    $successBase.'&session_id={CHECKOUT_SESSION_ID}',
                    route('dashboard.billing'),
                    ['module_purchase_id' => (string) $record->getKey()],
                );

                if ($session !== null) {
                    $record->forceFill(['payment_reference' => $session['id']])->save();
                    $this->redirect($session['url']);

                    return;
                }
            }
        }

        $this->showPaymentModal = false;
        unset($this->formationRegistrations, $this->modulePurchases, $this->personalCoupons);
        Flux::toast(heading: __('Paiement mis à jour'), text: __('Vos informations de règlement ont été enregistrées.'), variant: 'success');
    }
}; ?>

<flux:main data-no-global-animations class="min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 dark:bg-[#050d0b] sm:px-6 sm:py-8 lg:px-8">
<div class="mx-auto flex w-full min-w-0 max-w-7xl flex-col gap-6 sm:gap-8">
    <header class="flex min-w-0 flex-col gap-4 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700 dark:text-emerald-300">{{ __('Centre de facturation unifié') }}</p>
            <h1 class="mt-1 break-words text-2xl font-semibold text-zinc-950 dark:text-white">{{ __('Paiements, Coupons & Factures') }}</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Retrouvez en un seul endroit vos abonnements Premium, inscriptions payantes, modules et reçus téléchargeables.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2 sm:shrink-0">
            <flux:button :href="route('premium.index')" wire:navigate variant="primary" size="sm" class="w-full sm:w-auto">{{ __('Passer au Premium') }}</flux:button>
            <flux:button :href="route('dashboard.rewards')" wire:navigate variant="outline" size="sm" class="w-full sm:w-auto">{{ __('Mes points & cadeaux') }}</flux:button>
        </div>
    </header>

    @if (session('payment_error'))
        <flux:callout variant="warning" icon="exclamation-triangle" heading="{{ __('Paiement') }}" text="{{ session('payment_error') }}" />
    @endif

    @if ($this->personalCoupons->isNotEmpty())
        <section class="rounded-2xl border border-[#cfe3dc] bg-white p-6 dark:border-[#1a332c] dark:bg-[#0c1815]">
            <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Mes codes promo personnels') }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->personalCoupons as $coupon)
                    <div wire:key="coupon-{{ $coupon->getKey() }}" class="flex items-center justify-between rounded-xl border border-dashed border-emerald-500/40 bg-emerald-50/40 p-3.5 dark:bg-emerald-950/20">
                        <div>
                            <p class="font-mono text-sm font-bold text-emerald-800 dark:text-emerald-300">{{ $coupon->code }}</p>
                            <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $coupon->name }} · -{{ number_format((float) $coupon->discount_value, 0) }}{{ $coupon->discount_type === 'percent' ? '%' : ' '.$coupon->currency }}</p>
                        </div>
                        <flux:badge size="sm" color="emerald">
                            {{ $coupon->used_count }}/{{ $coupon->max_uses ?? '∞' }}
                        </flux:badge>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
        <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Abonnements Premium') }}</h2>
        <div class="mt-4 space-y-3">
            @forelse ($this->subscriptions as $subscription)
                <div wire:key="bill-sub-{{ $subscription->getKey() }}" class="flex min-w-0 flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="break-words font-semibold text-zinc-950 dark:text-white">{{ $subscription->plan?->name ?? 'GauDev Premium' }}</p>
                        <p class="mt-0.5 break-words text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $subscription->invoice_number }} · {{ number_format((float) $subscription->amount, 2, ',', ' ') }} {{ $subscription->currency }} · {{ strtoupper((string) ($subscription->payment_provider ?: $subscription->payment_method)) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                        <flux:badge size="sm" color="{{ $subscription->status === \App\Models\UserSubscription::STATUS_ACTIVE ? 'emerald' : 'amber' }}">
                            {{ \App\Models\UserSubscription::statusOptions()[$subscription->status] ?? $subscription->status }}
                        </flux:badge>
                        <flux:button :href="route('payments.invoice', ['type' => 'subscription', 'id' => $subscription->getKey()])" target="_blank" size="sm" variant="ghost">
                            {{ __('Facture') }}
                        </flux:button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-zinc-500">{{ __('Aucun abonnement enregistré.') }}</p>
            @endforelse
        </div>
    </section>

    <div class="grid min-w-0 gap-6 lg:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
            <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Formations payantes') }}</h2>
            <div class="mt-4 space-y-3">
                @forelse ($this->formationRegistrations as $registration)
                    <div wire:key="bill-reg-{{ $registration->getKey() }}" class="flex min-w-0 flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-zinc-950 dark:text-white">{{ $registration->formation?->title }}</p>
                            <p class="mt-0.5 break-words text-xs text-zinc-500 dark:text-zinc-400">
                                {{ number_format((float) ($registration->amount ?? 0), 2, ',', ' ') }} {{ $registration->currency }} · {{ $registration->payment_reference ?: __('Référence en attente') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                            <flux:badge size="sm" color="{{ $registration->payment_status === \App\Models\FormationRegistration::PAYMENT_PAID ? 'emerald' : 'amber' }}">
                                {{ \App\Models\FormationRegistration::paymentStatusOptions()[$registration->payment_status] ?? $registration->payment_status }}
                            </flux:badge>
                            @if ($registration->payment_status !== \App\Models\FormationRegistration::PAYMENT_PAID)
                                <flux:button wire:click="openPaymentModal('formation', '{{ $registration->getKey() }}')" size="sm" variant="primary">{{ __('Payer') }}</flux:button>
                            @endif
                            <flux:button :href="route('payments.invoice', ['type' => 'formation', 'id' => $registration->getKey()])" target="_blank" size="sm" variant="ghost">{{ __('Facture') }}</flux:button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">{{ __('Aucune inscription payante.') }}</p>
                @endforelse
            </div>
        </section>

        <section class="min-w-0 rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815] sm:p-6">
            <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ __('Modules individuels') }}</h2>
            <div class="mt-4 space-y-3">
                @forelse ($this->modulePurchases as $purchase)
                    <div wire:key="bill-mod-{{ $purchase->getKey() }}" class="flex min-w-0 flex-col gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-zinc-950 dark:text-white">{{ $purchase->module?->title }}</p>
                            <p class="mt-0.5 break-words text-xs text-zinc-500 dark:text-zinc-400">
                                {{ number_format((float) $purchase->amount, 2, ',', ' ') }} {{ $purchase->currency }} · {{ $purchase->payment_reference ?: '—' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                            <flux:badge size="sm" color="{{ $purchase->status === \App\Models\FormationModulePurchase::STATUS_PAID ? 'emerald' : 'amber' }}">
                                {{ \App\Models\FormationModulePurchase::statusOptions()[$purchase->status] ?? $purchase->status }}
                            </flux:badge>
                            @if ($purchase->status !== \App\Models\FormationModulePurchase::STATUS_PAID)
                                <flux:button wire:click="openPaymentModal('module', '{{ $purchase->getKey() }}')" size="sm" variant="primary">{{ __('Régler') }}</flux:button>
                            @endif
                            <flux:button :href="route('payments.invoice', ['type' => 'module', 'id' => $purchase->getKey()])" target="_blank" size="sm" variant="ghost">{{ __('Facture') }}</flux:button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">{{ __('Aucun achat de module.') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    <flux:modal wire:model="showPaymentModal" class="max-w-lg">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Finaliser le paiement') }}</flux:heading>

            <flux:field>
                <flux:label>{{ __('Code promo (optionnel)') }}</flux:label>
                <flux:input wire:model="couponCode" placeholder="EX: RWD-AB12CD" />
                <flux:error name="couponCode" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Moyen de paiement') }}</flux:label>
                <flux:select wire:model.live="paymentMethod">
                    <option value="mobile_money">{{ __('Mobile Money RDC') }}</option>
                    <option value="bank_transfer">{{ __('Virement bancaire') }}</option>
                    @if ($this->stripeAvailable)
                        <option value="stripe">{{ __('Carte bancaire (Stripe)') }}</option>
                    @endif
                </flux:select>
            </flux:field>

            @if ($paymentMethod === 'mobile_money')
                <flux:field>
                    <flux:label>{{ __('Opérateur') }}</flux:label>
                    <flux:select wire:model.live="paymentProvider">
                        @foreach ($this->mobileMoneyProviders as $providerKey => $provider)
                            <option value="{{ $providerKey }}">{{ $provider['label'] }}</option>
                        @endforeach
                    </flux:select>
                </flux:field>
                @if (isset($this->mobileMoneyProviders[$paymentProvider]))
                    <p class="rounded-lg bg-zinc-50 p-3 text-xs text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                        {{ $this->mobileMoneyProviders[$paymentProvider]['instructions'] }}
                    </p>
                @endif
            @endif

            @if ($paymentMethod !== 'stripe')
                <flux:field>
                    <flux:label>{{ __('Référence de transaction') }}</flux:label>
                    <flux:input wire:model="paymentReference" placeholder="EX: MP261205.9981" />
                    <flux:error name="paymentReference" />
                </flux:field>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                <flux:button wire:click="$set('showPaymentModal', false)" variant="ghost">{{ __('Fermer') }}</flux:button>
                <flux:button wire:click="submitUnifiedPayment" variant="primary">{{ __('Envoyer') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
</flux:main>
