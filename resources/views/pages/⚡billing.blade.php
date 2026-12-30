<?php

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\PaymentCoupon;
use App\Models\User;
use App\Models\UserSubscription;
use App\Notifications\FormationModulePurchaseAdminAlert;
use App\Notifications\FormationModulePurchaseSubmitted;
use App\Services\PaymentGatewayService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app.sidebar')] #[Title('Paiements, Coupons & Factures')] class extends Component {
    public ?string $checkoutTargetType = null;

    public ?string $checkoutRecordId = null;

    public string $paymentMethod = 'mobile_money';

    public string $paymentProvider = 'mpesa';

    public string $paymentReference = '';

    public string $couponCode = '';

    public bool $showPaymentModal = false;

    public string $statusFilter = 'all';

    public string $selectedTransactionKey = '';

    public function mount(): void
    {
        $targetType = request()->query('checkout');
        $recordId = request()->query('record');

        if (!in_array($targetType, ['formation', 'module'], true) || !is_string($recordId) || blank($recordId)) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->hasVerifiedEmail(), 403);

        $recordExists = $targetType === 'formation' ? FormationRegistration::query()->where('user_id', $user->getKey())->whereKey($recordId)->exists() : FormationModulePurchase::query()->where('user_id', $user->getKey())->whereKey($recordId)->exists();

        abort_unless($recordExists, 404);

        $this->openPaymentModal($targetType, $recordId);
        $this->couponCode = strtoupper(mb_substr(trim((string) request()->query('coupon', '')), 0, 64));
    }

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
        return $this->user
            ->formationRegistrations()
            ->with('formation')
            ->where(function ($query): void {
                $query->where('amount', '>', 0)->orWhere('payment_status', '!=', FormationRegistration::PAYMENT_FREE);
            })
            ->latest()
            ->get();
    }

    #[Computed]
    public function modulePurchases(): Collection
    {
        return $this->user->formationModulePurchases()->with('module.formation')->latest()->get();
    }

    #[Computed]
    public function personalCoupons(): Collection
    {
        return $this->user->personalCoupons()->where('is_active', true)->latest()->get();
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

        $requiresPaymentReference = !$isStripe;

        abort_unless(in_array($this->checkoutTargetType, ['formation', 'module'], true), 404);

        $registrationIdToIgnore = $this->checkoutTargetType === 'formation'
            ? FormationRegistration::query()
                ->where('user_id', $user->getKey())
                ->whereKey($this->checkoutRecordId)
                ->value('id')
            : null;

        abort_if($this->checkoutTargetType === 'formation' && $registrationIdToIgnore === null, 404);

        if ($requiresPaymentReference && $this->checkoutTargetType === 'formation' && filled($this->couponCode)) {
            $registration = FormationRegistration::query()->with('formation')->where('user_id', $user->getKey())->findOrFail($this->checkoutRecordId);
            $preview = $gateway->previewCoupon(mb_substr(trim($this->couponCode), 0, 64), $user, PaymentCoupon::TARGET_FORMATION, (float) ($registration->formation?->price ?? ($registration->amount ?? 0)));
            $requiresPaymentReference = !($preview['valid'] && $preview['final_amount'] <= 0);
        }

        if ($requiresPaymentReference && $this->checkoutTargetType === 'module' && filled($this->couponCode)) {
            $purchase = FormationModulePurchase::query()
                ->where('user_id', $user->getKey())
                ->whereKey($this->checkoutRecordId)
                ->firstOrFail();
            $preview = $gateway->previewCoupon(
                mb_substr(trim($this->couponCode), 0, 64),
                $user,
                PaymentCoupon::TARGET_MODULE,
                (float) $purchase->amount,
            );
            $requiresPaymentReference = !($preview['valid'] && $preview['final_amount'] <= 0);
        }

        $validated = $this->validate(
            [
                'paymentMethod' => ['required', 'in:' . implode(',', $allowedMethods)],
                'paymentProvider' => [$this->paymentMethod === 'mobile_money' ? 'required' : 'nullable', 'in:mpesa,airtel_money,orange_money,africell_money,bank,stripe'],
                'paymentReference' => [
                    $requiresPaymentReference ? 'required' : 'nullable',
                    'string',
                    'max:255',
                    function (string $attribute, mixed $value, \Closure $fail) use ($registrationIdToIgnore, $requiresPaymentReference): void {
                        if (! $requiresPaymentReference || $this->checkoutTargetType !== 'formation' || ! is_string($value)) {
                            return;
                        }

                        if (FormationRegistration::paymentReferenceIsUsed($value, $registrationIdToIgnore)) {
                            $fail(__('Cette référence de transaction a déjà été utilisée pour une autre inscription.'));
                        }
                    },
                ],
                'couponCode' => ['nullable', 'string', 'max:64'],
            ],
            [
                'paymentReference.required' => __('Saisissez votre référence de transaction.'),
            ],
        );

        if ($this->checkoutTargetType === 'formation') {
            try {
                $record = DB::transaction(function () use ($user, $validated, $gateway, $requiresPaymentReference): FormationRegistration {
                $registration = FormationRegistration::query()->with('formation')->where('user_id', $user->getKey())->lockForUpdate()->findOrFail($this->checkoutRecordId);

                if ($registration->payment_status === FormationRegistration::PAYMENT_PAID) {
                    throw ValidationException::withMessages(['paymentReference' => __('Cette formation est déjà réglée.')]);
                }

                $baseAmount = (float) ($registration->amount ?: $registration->formation?->price ?? 0);
                $pricing = $gateway->lockAndConsumeCoupon($validated['couponCode'] ?? null, $user, PaymentCoupon::TARGET_FORMATION, $baseAmount);

                $registration
                    ->forceFill([
                        'coupon_id' => $pricing['coupon']?->getKey(),
                        'discount_amount' => $pricing['discount'],
                        'amount' => $pricing['final_amount'],
                        'payment_method' => $validated['paymentMethod'],
                        'payment_provider' => $validated['paymentMethod'] === 'mobile_money' ? $validated['paymentProvider'] : $validated['paymentMethod'],
                        'payment_reference' => $validated['paymentMethod'] === 'stripe'
                            ? null
                            : ($requiresPaymentReference ? trim((string) $validated['paymentReference']) : null),
                        'payment_status' => $pricing['final_amount'] <= 0 ? FormationRegistration::PAYMENT_PAID : FormationRegistration::PAYMENT_PENDING,
                        'status' => $pricing['final_amount'] <= 0 ? FormationRegistration::STATUS_APPROVED : $registration->status,
                        'approved_at' => $pricing['final_amount'] <= 0 ? $registration->approved_at ?? now() : $registration->approved_at,
                    ])
                    ->save();

                return $registration;
                });
            } catch (QueryException $exception) {
                if (str_contains($exception->getMessage(), 'formation_registrations_payment_reference_fingerprint_unique')) {
                    throw ValidationException::withMessages([
                        'paymentReference' => __('Cette référence de transaction a déjà été utilisée pour une autre inscription.'),
                    ]);
                }

                throw $exception;
            }

            if ($validated['paymentMethod'] === 'stripe' && (float) $record->amount > 0 && $gateway->isStripeConfigured()) {
                $successBase = URL::temporarySignedRoute('payments.stripe.success', now()->addHours(2), [
                    'type' => 'formation',
                    'record' => $record->getKey(),
                ]);
                $session = $gateway->createStripeCheckoutSession($user, $record->formation?->title ?? __('Formation GauDev'), (float) $record->amount, (string) $record->currency, $successBase . '&session_id={CHECKOUT_SESSION_ID}', route('dashboard.billing'), ['formation_registration_id' => (string) $record->getKey()]);

                if ($session !== null) {
                    $record->forceFill(['payment_reference' => $session['id']])->save();
                    $this->redirect($session['url']);

                    return;
                }
            }
        } elseif ($this->checkoutTargetType === 'module') {
            $record = DB::transaction(function () use ($user, $validated, $gateway): FormationModulePurchase {
                $purchase = FormationModulePurchase::query()->with('module.formation')->where('user_id', $user->getKey())->lockForUpdate()->findOrFail($this->checkoutRecordId);

                if ($purchase->status === FormationModulePurchase::STATUS_PAID) {
                    throw ValidationException::withMessages(['paymentReference' => __('Ce module est déjà débloqué.')]);
                }

                $module = $purchase->module;
                $formation = $module?->formation;

                abort_unless(
                    $module instanceof FormationModule
                    && $module->is_active
                    && $module->is_paid
                    && (float) ($module->price ?? 0) > 0
                    && $formation instanceof Formation
                    && $formation->is_active
                    && $formation->published_at?->isPast()
                    && (float) ($formation->price ?? 0) <= 0
                    && $formation->canAccessLearningContent($user),
                    403,
                );
                abort_if(!$module->prerequisitesSatisfiedFor((string) $user->getKey()), 403);

                $baseAmount = (float) ($purchase->amount ?: $purchase->module?->price ?? 0);
                $pricing = $gateway->lockAndConsumeCoupon($validated['couponCode'] ?? null, $user, PaymentCoupon::TARGET_MODULE, $baseAmount);

                $purchase
                    ->forceFill([
                        'coupon_id' => $pricing['coupon']?->getKey(),
                        'discount_amount' => $pricing['discount'],
                        'amount' => $pricing['final_amount'],
                        'payment_method' => $validated['paymentMethod'],
                        'payment_provider' => $validated['paymentMethod'] === 'mobile_money' ? $validated['paymentProvider'] : $validated['paymentMethod'],
                        'payment_reference' => $validated['paymentMethod'] === 'stripe' ? $purchase->payment_reference : trim((string) $validated['paymentReference']),
                        'status' => $pricing['final_amount'] <= 0 ? FormationModulePurchase::STATUS_PAID : FormationModulePurchase::STATUS_PENDING,
                    ])
                    ->save();

                return $purchase;
            });

            if ($validated['paymentMethod'] === 'stripe' && (float) $record->amount > 0 && $gateway->isStripeConfigured()) {
                $successBase = URL::temporarySignedRoute('payments.stripe.success', now()->addHours(2), [
                    'type' => 'module',
                    'record' => $record->getKey(),
                ]);
                $session = $gateway->createStripeCheckoutSession($user, $record->module?->title ?? __('Module GauDev'), (float) $record->amount, (string) $record->currency, $successBase . '&session_id={CHECKOUT_SESSION_ID}', route('dashboard.billing'), ['module_purchase_id' => (string) $record->getKey()]);

                if ($session !== null) {
                    $record->forceFill(['payment_reference' => $session['id']])->save();
                    $this->redirect($session['url']);

                    return;
                }

                $this->addError('paymentMethod', __('Le paiement par carte n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.'));

                return;
            }

            if ($record->status === FormationModulePurchase::STATUS_PENDING && $validated['paymentMethod'] !== 'stripe') {
                $record->load(['module.formation', 'user']);
                $user->notify(new FormationModulePurchaseSubmitted($record));

                User::query()
                    ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'Manager']))
                    ->get()
                    ->each(fn (User $admin): mixed => $admin->notify(new FormationModulePurchaseAdminAlert($record)));
            }
        }

        $this->showPaymentModal = false;
        unset($this->subscriptions, $this->formationRegistrations, $this->modulePurchases, $this->personalCoupons, $this->unifiedTransactions);
        Flux::toast(heading: __('Paiement mis à jour'), text: __('Vos informations de règlement ont été enregistrées.'), variant: 'success');
    }

    public function setStatusFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'paid', 'pending', 'refunded', 'failed'], true)) {
            $this->statusFilter = $filter;
            $this->selectedTransactionKey = '';
        }
    }

    public function selectTransaction(string $key): void
    {
        $this->selectedTransactionKey = $key;
    }

    /**
     * @return SupportCollection<int, array{
     *     key: string,
     *     type: string,
     *     record_id: string,
     *     title: string,
     *     context: string,
     *     date_label: string,
     *     created_label: string,
     *     mode_label: string,
     *     provider_label: string,
     *     reference: string,
     *     invoice_number: string,
     *     amount: float,
     *     discount: float,
     *     currency: string,
     *     formatted_amount: string,
     *     status_bucket: string,
     *     status_label: string,
     *     is_paid: bool,
     *     can_pay: bool,
     *     is_presential: bool,
     *     sort_ts: int,
     *     invoice_url: string
     * }>
     */
    #[Computed]
    public function unifiedTransactions(): SupportCollection
    {
        $items = collect();

        foreach ($this->subscriptions as $subscription) {
            $rawStatus = (string) $subscription->status;
            $bucket = $this->resolveStatusBucket($rawStatus, $rawStatus === UserSubscription::STATUS_ACTIVE);
            $currency = $subscription->currency ?: 'USD';
            $amount = (float) $subscription->amount;
            $provider = strtoupper((string) ($subscription->payment_provider ?: $subscription->payment_method ?: 'MANUAL'));

            $items->push([
                'key' => 'subscription:' . $subscription->getKey(),
                'type' => 'subscription',
                'record_id' => (string) $subscription->getKey(),
                'title' => $subscription->plan?->localized('name') ?? __('GauDev Premium'),
                'context' => __('Abonnement Premium'),
                'date_label' => ($subscription->approved_at ?? $subscription->created_at)?->translatedFormat('d M Y') ?? '—',
                'created_label' => $subscription->created_at?->translatedFormat('d/m/Y à H:i') ?? '—',
                'mode_label' => $this->humanizePaymentMode($subscription->payment_method),
                'provider_label' => $provider,
                'reference' => $subscription->payment_reference ?: '—',
                'invoice_number' => $subscription->invoice_number ?: 'INV-SUB-' . substr((string) $subscription->getKey(), 0, 8),
                'amount' => $amount,
                'discount' => (float) ($subscription->discount_amount ?? 0),
                'currency' => $currency,
                'formatted_amount' => \Illuminate\Support\Number::currency($amount, $currency),
                'status_bucket' => $bucket,
                'status_label' => UserSubscription::statusOptions()[$rawStatus] ?? ucfirst($rawStatus),
                'is_paid' => $bucket === 'paid',
                'can_pay' => false,
                'is_presential' => false,
                'sort_ts' => ($subscription->approved_at ?? $subscription->created_at)?->timestamp ?? 0,
                'invoice_url' => route('payments.invoice', ['type' => 'subscription', 'id' => $subscription->getKey()]),
            ]);
        }

        foreach ($this->formationRegistrations as $registration) {
            $rawStatus = (string) $registration->payment_status;
            $isPaid = $rawStatus === FormationRegistration::PAYMENT_PAID;
            $bucket = $this->resolveStatusBucket($rawStatus, $isPaid);
            $currency = $registration->currency ?: 'USD';
            $amount = (float) ($registration->amount ?? 0);
            $provider = strtoupper((string) ($registration->payment_provider ?: $registration->payment_method ?: 'EN ATTENTE'));
            $isPresential = $registration->formation?->delivery_mode === 'presential';

            $items->push([
                'key' => 'formation:' . $registration->getKey(),
                'type' => 'formation',
                'record_id' => (string) $registration->getKey(),
                'title' => $registration->formation?->localized('title') ?? __('Formation GauDev'),
                'context' => $isPresential ? __('Présentiel') : __('En ligne'),
                'date_label' => ($registration->approved_at ?? $registration->created_at)?->translatedFormat('d M Y') ?? '—',
                'created_label' => $registration->created_at?->translatedFormat('d/m/Y à H:i') ?? '—',
                'mode_label' => $this->humanizePaymentMode($registration->payment_method),
                'provider_label' => $provider,
                'reference' => $registration->payment_reference ?: __('En attente'),
                'invoice_number' => $registration->invoice_number ?: 'INV-FRM-' . substr((string) $registration->getKey(), 0, 8),
                'amount' => $amount,
                'discount' => (float) ($registration->discount_amount ?? 0),
                'currency' => $currency,
                'formatted_amount' => \Illuminate\Support\Number::currency($amount, $currency),
                'status_bucket' => $bucket,
                'status_label' => FormationRegistration::paymentStatusOptions()[$rawStatus] ?? ucfirst($rawStatus),
                'is_paid' => $isPaid,
                'can_pay' => !$isPaid,
                'is_presential' => $isPresential,
                'sort_ts' => ($registration->approved_at ?? $registration->created_at)?->timestamp ?? 0,
                'invoice_url' => route('payments.invoice', ['type' => 'formation', 'id' => $registration->getKey()]),
            ]);
        }

        foreach ($this->modulePurchases as $purchase) {
            $rawStatus = (string) $purchase->status;
            $isPaid = $rawStatus === FormationModulePurchase::STATUS_PAID;
            $bucket = $this->resolveStatusBucket($rawStatus, $isPaid);
            $currency = $purchase->currency ?: 'USD';
            $amount = (float) $purchase->amount;
            $provider = strtoupper((string) ($purchase->payment_provider ?: $purchase->payment_method ?: 'EN ATTENTE'));

            $items->push([
                'key' => 'module:' . $purchase->getKey(),
                'type' => 'module',
                'record_id' => (string) $purchase->getKey(),
                'title' => $purchase->module?->localized('title') ?? __('Module individuel'),
                'context' => $purchase->module?->formation?->localized('title') ?? __('Module en ligne'),
                'date_label' => $purchase->created_at?->translatedFormat('d M Y') ?? '—',
                'created_label' => $purchase->created_at?->translatedFormat('d/m/Y à H:i') ?? '—',
                'mode_label' => $this->humanizePaymentMode($purchase->payment_method),
                'provider_label' => $provider,
                'reference' => $purchase->payment_reference ?: '—',
                'invoice_number' => $purchase->invoice_number ?: 'INV-MOD-' . substr((string) $purchase->getKey(), 0, 8),
                'amount' => $amount,
                'discount' => (float) ($purchase->discount_amount ?? 0),
                'currency' => $currency,
                'formatted_amount' => \Illuminate\Support\Number::currency($amount, $currency),
                'status_bucket' => $bucket,
                'status_label' => FormationModulePurchase::statusOptions()[$rawStatus] ?? ucfirst($rawStatus),
                'is_paid' => $isPaid,
                'can_pay' => !$isPaid,
                'is_presential' => false,
                'sort_ts' => $purchase->created_at?->timestamp ?? 0,
                'invoice_url' => route('payments.invoice', ['type' => 'module', 'id' => $purchase->getKey()]),
            ]);
        }

        return $items->sortByDesc('sort_ts')->values();
    }

    /**
     * @return SupportCollection<int, array<string, mixed>>
     */
    #[Computed]
    public function filteredTransactions(): SupportCollection
    {
        if ($this->statusFilter === 'all') {
            return $this->unifiedTransactions;
        }

        return $this->unifiedTransactions->where('status_bucket', $this->statusFilter)->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function activeTransaction(): ?array
    {
        $list = $this->filteredTransactions;
        if ($list->isEmpty()) {
            return null;
        }

        if ($this->selectedTransactionKey !== '') {
            $match = $list->firstWhere('key', $this->selectedTransactionKey);
            if ($match !== null) {
                return $match;
            }
        }

        return $list->first();
    }

    /**
     * @return array{title: string, context: string, amount_label: string, currency: string}|null
     */
    #[Computed]
    public function checkoutSummary(): ?array
    {
        if ($this->checkoutRecordId === null || $this->checkoutTargetType === null) {
            return null;
        }

        if ($this->checkoutTargetType === 'formation') {
            $reg = $this->formationRegistrations->firstWhere('id', $this->checkoutRecordId);
            if ($reg !== null) {
                $currency = $reg->currency ?: 'USD';
                $amount = (float) ($reg->amount ?: $reg->formation?->price ?? 0);

                return [
                    'title' => $reg->formation?->localized('title') ?? __('Formation GauDev'),
                    'context' => $reg->formation?->delivery_mode === 'presential' ? __('Session en présentiel') : __('Formation en ligne'),
                    'amount_label' => \Illuminate\Support\Number::currency($amount, $currency),
                    'currency' => $currency,
                ];
            }
        }

        if ($this->checkoutTargetType === 'module') {
            $purchase = $this->modulePurchases->firstWhere('id', $this->checkoutRecordId);
            if ($purchase !== null) {
                $currency = $purchase->currency ?: 'USD';
                $amount = (float) ($purchase->amount ?: $purchase->module?->price ?? 0);

                return [
                    'title' => $purchase->module?->localized('title') ?? __('Module GauDev'),
                    'context' => $purchase->module?->formation?->localized('title') ?? __('Module individuel'),
                    'amount_label' => \Illuminate\Support\Number::currency($amount, $currency),
                    'currency' => $currency,
                ];
            }
        }

        return null;
    }

    protected function resolveStatusBucket(string $rawStatus, bool $isPaid): string
    {
        if ($isPaid) {
            return 'paid';
        }

        $lower = mb_strtolower($rawStatus);
        if (str_contains($lower, 'refund') || str_contains($lower, 'rembours')) {
            return 'refunded';
        }

        if (in_array($lower, ['failed', 'rejected', 'cancelled', 'expired', 'echoue', 'rejete'], true)) {
            return 'failed';
        }

        return 'pending';
    }

    protected function humanizePaymentMode(?string $method): string
    {
        return match ($method) {
            'mobile_money' => __('Mobile money'),
            'stripe' => __('Carte bancaire'),
            'bank_transfer' => __('Virement bancaire'),
            default => __('Paiement en attente'),
        };
    }
}; ?>

@php
    $allTx = $this->unifiedTransactions;
    $paidTx = $allTx->where('status_bucket', 'paid');
    $pendingTx = $allTx->where('status_bucket', 'pending');
    $refundedTx = $allTx->where('status_bucket', 'refunded');
    $failedTx = $allTx->where('status_bucket', 'failed');

    $primaryCurrency = $paidTx->first()['currency'] ?? ($allTx->first()['currency'] ?? 'USD');
    $totalPaidPrimary = $paidTx->where('currency', $primaryCurrency)->sum('amount');
    $totalPaidLabel = \Illuminate\Support\Number::currency((float) $totalPaidPrimary, $primaryCurrency);
    $activeTx = $this->activeTransaction;
    $checkout = $this->checkoutSummary;
@endphp

<flux:main data-no-global-animations x-data x-init="(() => {
    const url = new URL(window.location.href);
    let changed = false;
    ['checkout', 'record', 'coupon'].forEach((parameter) => {
        if (url.searchParams.has(parameter)) {
            url.searchParams.delete(parameter);
            changed = true;
        }
    });
    if (changed) {
        window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
    }
})()"
    class="min-h-dvh w-full min-w-0 overflow-x-clip bg-[#f4faf8] px-3 py-5 dark:bg-[#050d0b] sm:px-6 sm:py-8 lg:px-8">
    <div class="mx-auto flex w-full min-w-0 max-w-7xl flex-col gap-6">
        {{-- En-tête Paiements --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <nav class="flex items-center gap-1.5 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                    <a href="{{ route('dashboard') }}" wire:navigate
                        class="hover:text-emerald-600 dark:hover:text-emerald-400">{{ __('Mon espace') }}</a>
                    <span>/</span>
                    <span class="text-zinc-900 dark:text-zinc-200">{{ __('Paiements') }}</span>
                </nav>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                    {{ __('Paiements') }}</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Retrouvez vos règlements, vos reçus et l’état de vos réservations.') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                <flux:button :href="route('support')" wire:navigate icon="question-mark-circle" variant="outline"
                    size="sm">
                    {{ __('Un problème de paiement ?') }}
                </flux:button>
                <flux:button :href="route('premium.index')" wire:navigate icon="sparkles" variant="primary"
                    size="sm">
                    {{ __('Passer au Premium') }}
                </flux:button>
            </div>
        </header>

        @if (session('payment_error'))
            <flux:callout variant="warning" icon="exclamation-triangle" heading="{{ __('Paiement') }}"
                text="{{ session('payment_error') }}" />
        @endif

        {{-- 3 KPIs harmonisés x-stat-card --}}
        <section class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('Total réglé')" :value="$totalPaidLabel" :badge="$paidTx->count() . ' ' . __('validé(s)')" icon="document-check" tone="emerald"
                :series="[1, 3, 2, 5, 4, max(2, $paidTx->count())]" />
            <x-stat-card :label="__('En attente')" :value="$pendingTx->count() . ' ' . __('paiement(s)')" :badge="$pendingTx->isNotEmpty() ? __('À finaliser') : __('À jour')" icon="clock" tone="amber"
                :series="[0, 2, 1, 2, 1, max(1, $pendingTx->count())]" />
            <x-stat-card :label="__('Reçus disponibles')" :value="(string) $allTx->count()" :badge="__('PDF & Impression')" icon="document-text" tone="blue"
                :series="[1, 2, 3, 4, 4, max(2, $allTx->count())]" />
        </section>

        {{-- Codes promo personnels --}}
        @if ($this->personalCoupons->isNotEmpty())
            <section class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.12em] text-zinc-700 dark:text-zinc-200">
                        {{ __('Mes codes promo personnels') }}</h2>
                    <a href="{{ route('dashboard.rewards') }}" wire:navigate
                        class="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400">
                        {{ __('Mes points & cadeaux') }} →
                    </a>
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->personalCoupons as $coupon)
                        <div wire:key="coupon-{{ $coupon->getKey() }}"
                            class="flex items-center justify-between rounded-xl border border-dashed border-emerald-500/40 bg-emerald-50/40 px-3.5 py-2.5 dark:bg-emerald-950/20">
                            <div class="min-w-0">
                                <p class="font-mono text-sm font-bold text-emerald-800 dark:text-emerald-300">
                                    {{ $coupon->code }}</p>
                                <p class="truncate text-xs text-zinc-600 dark:text-zinc-400">{{ $coupon->name }} ·
                                    -{{ $coupon->discount_type === 'percent' ? \Illuminate\Support\Number::format((float) $coupon->discount_value, precision: 0).'%' : \Illuminate\Support\Number::currency((float) $coupon->discount_value, $coupon->currency ?: 'USD') }}
                                </p>
                            </div>
                            <flux:badge size="sm" color="emerald">
                                {{ $coupon->used_count }}/{{ $coupon->max_uses ?? '∞' }}</flux:badge>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Filtres statuts --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([
        'all' => ['label' => __('Tous'), 'count' => $allTx->count()],
        'paid' => ['label' => __('Payés'), 'count' => $paidTx->count()],
        'pending' => ['label' => __('En attente'), 'count' => $pendingTx->count()],
        'refunded' => ['label' => __('Remboursés'), 'count' => $refundedTx->count()],
        'failed' => ['label' => __('Échoués'), 'count' => $failedTx->count()],
    ] as $filterKey => $filterMeta)
                @php $activeFilter = $statusFilter === $filterKey; @endphp
                <button type="button" wire:click="setStatusFilter('{{ $filterKey }}')"
                    class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-1.5 text-xs font-semibold transition {{ $activeFilter
                        ? 'border-emerald-500/60 bg-emerald-500/15 text-emerald-700 dark:border-emerald-500/50 dark:bg-emerald-500/15 dark:text-emerald-300'
                        : 'border-[#cfe3dc] bg-white text-zinc-600 hover:border-emerald-400/50 hover:text-zinc-950 dark:border-[#1a332c] dark:bg-[#0c1815] dark:text-zinc-300 dark:hover:text-white' }}">
                    <span>{{ $filterMeta['label'] }}</span>
                    <span
                        class="rounded-md px-1.5 py-0.5 text-2xs tabular-nums {{ $activeFilter ? 'bg-emerald-500/20 text-emerald-800 dark:text-emerald-200' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400' }}">
                        {{ $filterMeta['count'] }}
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Master-Detail Split --}}
        <div
            class="grid min-w-0 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_25rem]">
            {{-- Liste unifiée des transactions (Master) --}}
            <section class="min-w-0 space-y-3">
                @forelse ($this->filteredTransactions as $tx)
                    @php
                        $isSelected = $activeTx !== null && $activeTx['key'] === $tx['key'];
                        $badgeColor = match ($tx['status_bucket']) {
                            'paid' => 'emerald',
                            'refunded' => 'blue',
                            'failed' => 'rose',
                            default => 'amber',
                        };
                    @endphp
                    <div wire:key="tx-{{ $tx['key'] }}" wire:click="selectTransaction('{{ $tx['key'] }}')"
                        role="button" tabindex="0"
                        class="group flex min-w-0 cursor-pointer flex-col items-start justify-between gap-3 rounded-2xl border p-4 transition sm:flex-row sm:items-center sm:gap-4 sm:p-4.5 {{ $isSelected
                            ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-500/35 dark:border-emerald-500/80 dark:bg-emerald-950/25'
                            : 'border-[#cfe3dc] bg-white hover:border-emerald-400/60 dark:border-[#1a332c] dark:bg-[#0c1815] dark:hover:border-emerald-600/50' }}">
                        <div class="flex w-full min-w-0 items-center gap-3.5 sm:w-auto sm:flex-1">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $isSelected ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400' }}">
                                @if ($tx['is_presential'])
                                    <flux:icon.map-pin class="size-5" />
                                @elseif ($tx['type'] === 'subscription')
                                    <flux:icon.sparkles class="size-5" />
                                @else
                                    <flux:icon.play-circle class="size-5" />
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-zinc-950 dark:text-white">
                                    {{ $tx['title'] }}</p>
                                <p class="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $tx['date_label'] }} · {{ $tx['context'] }} · {{ $tx['mode_label'] }}
                                </p>
                            </div>
                        </div>

                        <div class="flex w-full shrink-0 items-center justify-between gap-2.5 border-t border-zinc-100 pt-2.5 sm:w-auto sm:justify-end sm:border-0 sm:pt-0 dark:border-zinc-800/70">
                            <span
                                class="text-sm font-semibold tabular-nums text-zinc-950 dark:text-white">{{ $tx['formatted_amount'] }}</span>
                            <flux:badge size="sm" :color="$badgeColor">{{ $tx['status_label'] }}</flux:badge>
                        </div>
                    </div>
                @empty
                    <div
                        class="rounded-2xl border border-dashed border-[#cfe3dc] bg-white p-10 text-center dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            {{ __('Aucune transaction dans cette catégorie.') }}</p>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __('Vos paiements de formations, modules et abonnements apparaîtront ici.') }}</p>
                    </div>
                @endforelse
            </section>

            {{-- Panneau DÉTAIL sticky (Detail) --}}
            <aside class="flex min-w-0 flex-col gap-4 lg:sticky lg:top-6">
                @if ($activeTx !== null)
                    @php
                        $detailBadgeColor = match ($activeTx['status_bucket']) {
                            'paid' => 'emerald',
                            'refunded' => 'blue',
                            'failed' => 'rose',
                            default => 'amber',
                        };
                    @endphp
                    <div
                        class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-500 dark:text-zinc-400">{{ __('Détail') }}</span>
                            <flux:badge size="sm" :color="$detailBadgeColor">{{ $activeTx['status_label'] }}
                            </flux:badge>
                        </div>

                        <h2 class="mt-3 text-lg font-bold tracking-tight text-zinc-950 dark:text-white">
                            {{ $activeTx['title'] }}</h2>
                        <p class="mt-0.5 font-mono text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $activeTx['invoice_number'] }}</p>

                        <dl class="mt-5 space-y-3 border-y border-zinc-100 py-4 text-xs dark:border-zinc-800/80">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Référence') }}</dt>
                                <dd class="font-mono font-semibold text-zinc-900 dark:text-zinc-100">
                                    {{ $activeTx['reference'] }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Date') }}</dt>
                                <dd class="font-semibold text-zinc-900 dark:text-zinc-100">
                                    {{ $activeTx['date_label'] }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Mode') }}</dt>
                                <dd class="font-semibold text-zinc-900 dark:text-zinc-100">
                                    {{ $activeTx['mode_label'] }} · {{ $activeTx['provider_label'] }}</dd>
                            </div>
                            @if ($activeTx['discount'] > 0)
                                <div
                                    class="flex items-center justify-between gap-3 text-emerald-700 dark:text-emerald-400">
                                    <dt>{{ __('Remise appliquée') }}</dt>
                                    <dd class="font-semibold tabular-nums">
                                        -{{ \Illuminate\Support\Number::currency((float) $activeTx['discount'], $activeTx['currency']) }}</dd>
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-3 pt-1">
                                <dt class="font-medium text-zinc-600 dark:text-zinc-300">{{ __('Montant') }}</dt>
                                <dd class="text-sm font-bold tabular-nums text-zinc-950 dark:text-white">
                                    {{ $activeTx['formatted_amount'] }}</dd>
                            </div>
                        </dl>

                        {{-- Timeline 3 étapes --}}
                        <ol class="mt-5 space-y-3.5 text-xs">
                            <li class="flex items-start gap-2.5">
                                <flux:icon.check-circle
                                    class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                    aria-hidden="true" />
                                <div>
                                    <p class="font-semibold text-zinc-900 dark:text-white">{{ __('Commande créée') }}
                                    </p>
                                    <p class="text-zinc-500 dark:text-zinc-400">{{ $activeTx['created_label'] }}</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-2.5">
                                @if ($activeTx['is_paid'])
                                    <flux:icon.check-circle
                                        class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                        aria-hidden="true" />
                                @elseif ($activeTx['status_bucket'] === 'failed')
                                    <flux:icon.exclamation-circle
                                        class="mt-0.5 size-4 shrink-0 text-rose-600 dark:text-rose-400"
                                        aria-hidden="true" />
                                @else
                                    <flux:icon.clock class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400"
                                        aria-hidden="true" />
                                @endif
                                <div>
                                    <p class="font-semibold text-zinc-900 dark:text-white">
                                        {{ $activeTx['is_paid'] ? __('Paiement reçu') : ($activeTx['status_bucket'] === 'failed' ? __('Paiement non abouti') : __('Paiement en vérification')) }}
                                    </p>
                                    <p class="text-zinc-500 dark:text-zinc-400">
                                        {{ $activeTx['is_paid'] ? __('Confirmé par :provider', ['provider' => $activeTx['provider_label']]) : __('En attente de confirmation ou de référence') }}
                                    </p>
                                </div>
                            </li>
                            <li class="flex items-start gap-2.5">
                                @if ($activeTx['is_paid'])
                                    <flux:icon.document-check
                                        class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                        aria-hidden="true" />
                                @else
                                    <flux:icon.clock class="mt-0.5 size-4 shrink-0 text-zinc-400 dark:text-zinc-500"
                                        aria-hidden="true" />
                                @endif
                                <div>
                                    <p class="font-semibold text-zinc-900 dark:text-white">{{ __('Reçu émis') }}</p>
                                    <p class="text-zinc-500 dark:text-zinc-400">
                                        {{ __('Disponible en PDF imprimable') }}</p>
                                </div>
                            </li>
                        </ol>

                        <div class="mt-6 flex flex-col gap-2">
                            @if ($activeTx['can_pay'])
                                <flux:button
                                    wire:click="openPaymentModal('{{ $activeTx['type'] }}', '{{ $activeTx['record_id'] }}')"
                                    variant="primary" class="w-full">
                                    {{ __('Régler maintenant') }}
                                </flux:button>
                            @endif

                            <flux:button :href="$activeTx['invoice_url']" target="_blank"
                                :variant="$activeTx['can_pay'] ? 'outline' : 'primary'" class="w-full">
                                {{ __('Télécharger le reçu') }}
                            </flux:button>

                            <flux:button :href="route('support')" wire:navigate variant="ghost" class="w-full">
                                {{ __('Signaler un problème') }}
                            </flux:button>
                        </div>
                    </div>
                @endif

                {{-- Encart facture entreprise --}}
                <div class="rounded-2xl border border-[#cfe3dc] bg-white p-5 dark:border-[#1a332c] dark:bg-[#0c1815]">
                    <p class="text-sm font-semibold text-zinc-950 dark:text-white">
                        {{ __('Une facture au nom d’une entreprise ?') }}</p>
                    <p class="mt-1.5 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                        {{ __('Indiquez-nous la raison sociale et l’adresse à faire figurer : nous vous renvoyons le document corrigé.') }}
                    </p>
                    <a href="{{ route('support') }}" wire:navigate
                        class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        {{ __('Demander une facture') }} →
                    </a>
                </div>
            </aside>
        </div>

        {{-- Modal Checkout : Finaliser votre inscription --}}
        <flux:modal wire:model="showPaymentModal" class="w-[calc(100vw-1rem)] max-w-4xl">
            <div class="min-w-0 space-y-6">
                <div>
                    <p
                        class="text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                        {{ __('Paiement sécurisé') }}</p>
                    <h2 class="mt-1 text-xl font-bold tracking-tight text-zinc-950 dark:text-white sm:text-2xl">
                        {{ __('Finaliser votre inscription') }}</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('Choisissez votre mode de paiement. Vous recevrez une confirmation par e-mail.') }}</p>
                </div>

                <div class="grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <div class="min-w-0 space-y-5">
                        {{-- Étape 1 : Vos informations --}}
                        <div class="rounded-2xl border border-zinc-200 p-4 dark:border-zinc-800">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="flex size-6 items-center justify-center rounded-full bg-emerald-500/15 text-xs font-bold text-emerald-700 dark:text-emerald-300">1</span>
                                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">
                                    {{ __('Vos informations') }}</h3>
                            </div>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-zinc-400">
                                        {{ __('Nom complet') }}</p>
                                    <p class="mt-0.5 text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ $this->user->name }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-zinc-400">
                                        {{ __('Adresse e-mail') }}</p>
                                    <p class="mt-0.5 truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ $this->user->email }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Étape 2 : Mode de paiement (Flux UI radio cards) --}}
                        <div class="space-y-4 rounded-2xl border border-zinc-200 p-4 dark:border-zinc-800">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="flex size-6 items-center justify-center rounded-full bg-emerald-500/15 text-xs font-bold text-emerald-700 dark:text-emerald-300">2</span>
                                <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">
                                    {{ __('Mode de paiement') }}</h3>
                            </div>

                            <flux:radio.group wire:model.live="paymentMethod" :label="__('Choisissez un moyen de règlement')" variant="cards" class="flex-col">
                                <flux:radio
                                    value="mobile_money"
                                    icon="device-phone-mobile"
                                    :label="__('Mobile Money RDC')"
                                    :description="__('Payez depuis votre téléphone, sans frais cachés.')"
                                />
                                @if ($this->stripeAvailable)
                                    <flux:radio
                                        value="stripe"
                                        icon="credit-card"
                                        :label="__('Carte bancaire (Stripe)')"
                                        :description="__('Visa, Mastercard : paiement immédiat et sécurisé.')"
                                    />
                                @endif
                                <flux:radio
                                    value="bank_transfer"
                                    icon="building-library"
                                    :label="__('Virement bancaire')"
                                    :description="__('Accès activé dès réception du virement.')"
                                />
                            </flux:radio.group>

                            @if ($paymentMethod === 'mobile_money')
                                <flux:radio.group wire:model.live="paymentProvider" :label="__('Opérateur Mobile Money')" variant="cards" class="grid grid-cols-1 sm:grid-cols-2">
                                    @foreach ($this->mobileMoneyProviders as $providerKey => $provider)
                                        <flux:radio
                                            value="{{ $providerKey }}"
                                            :label="$provider['label']"
                                            :description="$provider['number'] ?? null"
                                        />
                                    @endforeach
                                </flux:radio.group>

                                <flux:field>
                                    <flux:label>{{ __('Référence de transaction') }}</flux:label>
                                    <flux:input wire:model="paymentReference" placeholder="EX: MP261205.9981" />
                                    @if ($checkoutTargetType === 'formation')
                                        <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ __('Une référence ne peut être associée qu’à une seule inscription à une formation.') }}</p>
                                    @endif
                                    <flux:error name="paymentReference" />
                                </flux:field>

                                @if (isset($this->mobileMoneyProviders[$paymentProvider]))
                                    <flux:callout variant="secondary" color="emerald" icon="information-circle" :heading="__('Instructions opérateur')">
                                        <flux:callout.text>{{ $this->mobileMoneyProviders[$paymentProvider]['instructions'] }}</flux:callout.text>
                                    </flux:callout>
                                @endif
                            @elseif ($paymentMethod !== 'stripe')
                                <flux:field>
                                    <flux:label>{{ __('Référence de virement') }}</flux:label>
                                    <flux:input wire:model="paymentReference" placeholder="EX: VIR-2026-0042" />
                                    @if ($checkoutTargetType === 'formation')
                                        <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ __('Une référence ne peut être associée qu’à une seule inscription à une formation.') }}</p>
                                    @endif
                                    <flux:error name="paymentReference" />
                                </flux:field>
                            @endif
                        </div>

                        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                            <flux:button wire:click="$set('showPaymentModal', false)" variant="ghost" class="w-full sm:w-auto">
                                {{ __('Fermer') }}</flux:button>
                            <flux:button wire:click="submitUnifiedPayment" icon="lock-closed" variant="primary" class="w-full sm:w-auto">
                                {{ $checkout ? __('Payer :amount', ['amount' => $checkout['amount_label']]) : __('Envoyer') }}
                            </flux:button>
                        </div>
                    </div>

                    {{-- Colonne Récapitulatif --}}
                    <aside class="min-w-0 space-y-4">
                        <div
                            class="rounded-2xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-900/60">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-400">
                                {{ __('Récapitulatif') }}</p>
                            @if ($checkout)
                                <div class="mt-3">
                                    <span
                                        class="inline-block rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">{{ $checkout['context'] }}</span>
                                    <p class="mt-1.5 text-sm font-bold text-zinc-950 dark:text-white">
                                        {{ $checkout['title'] }}</p>
                                </div>
                                <div
                                    class="mt-4 flex items-center justify-between border-t border-zinc-200 pt-3 text-sm font-bold text-zinc-950 dark:border-zinc-800 dark:text-white">
                                    <span>{{ __('Total') }}</span>
                                    <span class="tabular-nums">{{ $checkout['amount_label'] }}</span>
                                </div>
                            @endif

                            <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                                <flux:field>
                                    <flux:label>{{ __('Code promo (optionnel)') }}</flux:label>
                                    <flux:input wire:model="couponCode" placeholder="EX: RWD-AB12CD" copyable />
                                    <flux:error name="couponCode" />
                                </flux:field>

                                @if ($this->personalCoupons->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($this->personalCoupons->take(3) as $promo)
                                            <button type="button"
                                                wire:click="$set('couponCode', '{{ $promo->code }}')"
                                                class="rounded-md border border-emerald-500/40 bg-emerald-500/10 px-2 py-0.5 font-mono text-[11px] font-semibold text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-300">
                                                {{ $promo->code }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <flux:callout variant="success" color="emerald" icon="lock-closed" :heading="__('Paiement sécurisé & chiffré')">
                            <flux:callout.text>{{ __('Vos transactions sont vérifiées et archivées dans votre espace apprenant avec reçu officiel.') }}</flux:callout.text>
                        </flux:callout>
                    </aside>
                </div>
            </div>
        </flux:modal>
    </div>
</flux:main>
