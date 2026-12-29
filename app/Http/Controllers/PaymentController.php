<?php

namespace App\Http\Controllers;

use App\Actions\Formations\ChangeFormationModulePurchaseStatus;
use App\Actions\Subscriptions\ActivateUserSubscription;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function stripeSuccess(
        Request $request,
        PaymentGatewayService $gateway,
        ActivateUserSubscription $activateSubscription,
    ): RedirectResponse {
        abort_unless($request->hasValidSignatureWhileIgnoring(['session_id']), 403);

        $sessionId = (string) $request->query('session_id', '');
        $type = (string) $request->query('type', '');
        $recordId = (string) $request->query('record', '');
        $user = Auth::user();

        abort_unless($user instanceof User && $sessionId !== '' && $recordId !== '', 403);

        $session = $gateway->retrieveStripeSession($sessionId);

        if (! $session || ($session['payment_status'] ?? null) !== 'paid') {
            return redirect()->route('dashboard.billing')
                ->with('payment_error', __('Le paiement Stripe n’a pas encore été confirmé.'));
        }

        if ($type === 'subscription') {
            $subscription = UserSubscription::query()
                ->whereKey($recordId)
                ->where('user_id', $user->getKey())
                ->firstOrFail();

            if ($subscription->stripe_session_id === $sessionId) {
                $activateSubscription($subscription, UserSubscription::STATUS_ACTIVE, __('Activé automatiquement via Stripe Checkout'));
            }

            return redirect()->route('premium.index')
                ->with('payment_success', __('Votre abonnement Premium est maintenant actif !'));
        }

        if ($type === 'formation') {
            $registration = FormationRegistration::query()
                ->whereKey($recordId)
                ->where('user_id', $user->getKey())
                ->firstOrFail();

            if ($registration->payment_reference === $sessionId) {
                $registration->forceFill([
                    'payment_status' => FormationRegistration::PAYMENT_PAID,
                    'status' => FormationRegistration::STATUS_APPROVED,
                    'approved_at' => $registration->approved_at ?? now(),
                ])->save();
            }

            return redirect()->route('dashboard.billing')
                ->with('payment_success', __('Paiement de formation confirmé via Stripe.'));
        }

        if ($type === 'module') {
            $purchase = FormationModulePurchase::query()
                ->whereKey($recordId)
                ->where('user_id', $user->getKey())
                ->firstOrFail();

            if ($purchase->payment_reference === $sessionId) {
                app(ChangeFormationModulePurchaseStatus::class)($purchase, FormationModulePurchase::STATUS_PAID);
            }

            return redirect()->route('dashboard.billing')
                ->with('payment_success', __('Module payant débloqué via Stripe.'));
        }

        abort(404);
    }

    public function invoice(Request $request, string $type, string $id): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        [$title, $itemSubtitle, $reference, $invoiceNumber, $amount, $discount, $currency, $statusLabel, $methodLabel, $issuedAt, $owner, $couponCode, $isPaid] = match ($type) {
            'subscription' => (function () use ($id, $user): array {
                $sub = UserSubscription::query()->with(['plan', 'user', 'coupon'])->findOrFail($id);
                abort_unless((string) $sub->user_id === (string) $user->getKey() || $user->canAccessTrainerDashboard(), 403);

                return [
                    __('Abonnement Premium — :plan', ['plan' => $sub->plan?->name ?? __('GauDev Premium')]),
                    __('Abonnement plateforme · Accès complet'),
                    $sub->payment_reference ?: '—',
                    $sub->invoice_number ?: 'INV-SUB-'.substr((string) $sub->getKey(), 0, 8),
                    (float) $sub->amount,
                    (float) ($sub->discount_amount ?? 0),
                    $sub->currency ?: 'USD',
                    UserSubscription::statusOptions()[$sub->status] ?? $sub->status,
                    strtoupper((string) ($sub->payment_provider ?: $sub->payment_method)),
                    $sub->approved_at ?? $sub->created_at,
                    $sub->user,
                    $sub->coupon?->code,
                    $sub->status === UserSubscription::STATUS_ACTIVE,
                ];
            })(),
            'formation' => (function () use ($id, $user): array {
                $reg = FormationRegistration::query()->with(['formation', 'user', 'coupon'])->findOrFail($id);
                abort_unless((string) $reg->user_id === (string) $user->getKey() || $user->canAccessTrainerDashboard(), 403);

                return [
                    __('Formation — :title', ['title' => $reg->formation?->title ?? __('Formation GauDev')]),
                    $reg->formation?->delivery_mode === 'presential' ? __('Session en présentiel') : __('Formation en ligne'),
                    $reg->payment_reference ?: '—',
                    $reg->invoice_number ?: 'INV-FRM-'.substr((string) $reg->getKey(), 0, 8),
                    (float) ($reg->amount ?? 0),
                    (float) ($reg->discount_amount ?? 0),
                    $reg->currency ?: 'USD',
                    FormationRegistration::paymentStatusOptions()[$reg->payment_status] ?? $reg->payment_status,
                    strtoupper((string) ($reg->payment_provider ?: $reg->payment_method ?: 'MANUAL')),
                    $reg->approved_at ?? $reg->created_at,
                    $reg->user,
                    $reg->coupon?->code,
                    $reg->payment_status === FormationRegistration::PAYMENT_PAID,
                ];
            })(),
            'module' => (function () use ($id, $user): array {
                $purchase = FormationModulePurchase::query()->with(['module.formation', 'user', 'coupon'])->findOrFail($id);
                abort_unless((string) $purchase->user_id === (string) $user->getKey() || $user->canAccessTrainerDashboard(), 403);
                $module = $purchase->module;
                $formation = $module?->formation;

                return [
                    __('Module — :module (:formation)', [
                        'module' => $module?->title ?? __('Module'),
                        'formation' => $formation?->title ?? '',
                    ]),
                    __('Module individuel · Accès numérique'),
                    $purchase->payment_reference ?: '—',
                    $purchase->invoice_number ?: 'INV-MOD-'.substr((string) $purchase->getKey(), 0, 8),
                    (float) $purchase->amount,
                    (float) ($purchase->discount_amount ?? 0),
                    $purchase->currency ?: 'USD',
                    FormationModulePurchase::statusOptions()[$purchase->status] ?? $purchase->status,
                    strtoupper((string) ($purchase->payment_provider ?: $purchase->payment_method ?: 'MANUAL')),
                    $purchase->approved_at ?? $purchase->created_at,
                    $purchase->user,
                    $purchase->coupon?->code,
                    $purchase->status === FormationModulePurchase::STATUS_PAID,
                ];
            })(),
            default => abort(404),
        };

        return view('pages.payments.invoice', [
            'itemTitle' => $title,
            'itemSubtitle' => $itemSubtitle,
            'reference' => $reference,
            'invoiceNumber' => $invoiceNumber,
            'amount' => $amount,
            'discount' => $discount,
            'currency' => $currency,
            'statusLabel' => $statusLabel,
            'methodLabel' => $methodLabel,
            'issuedAt' => $issuedAt,
            'owner' => $owner,
            'couponCode' => $couponCode,
            'isPaid' => $isPaid,
        ]);
    }
}
