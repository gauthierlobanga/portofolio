<?php

namespace App\Http\Controllers;

use App\Actions\Formations\ChangeFormationModulePurchaseStatus;
use App\Actions\Subscriptions\ActivateUserSubscription;
use App\Models\ExamRetakePurchase;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use JsonException;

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

        if ($type === 'exam_retake') {
            $purchase = ExamRetakePurchase::query()->where('user_id', $user->getKey())->findOrFail($recordId);
            if ($purchase->stripe_session_id !== $sessionId
                || ! $this->stripePaymentMatches($session, (float) $purchase->amount, $purchase->currency)) {
                return redirect()->route('dashboard.billing')->with('payment_error', __('Paiement de reprise non confirmé.'));
            }
            $this->confirmExamRetake($purchase);

            return redirect()->route('assessments.exams.show', $purchase->assessment_id)
                ->with('status', __('Votre reprise est disponible.'));
        }

        if ($type === 'subscription') {
            $subscription = UserSubscription::query()
                ->whereKey($recordId)
                ->where('user_id', $user->getKey())
                ->firstOrFail();

            if ($subscription->stripe_session_id !== $sessionId
                || ! $this->stripePaymentMatches($session, (float) $subscription->amount, (string) $subscription->currency)) {
                return redirect()->route('dashboard.billing')
                    ->with('payment_error', __('Les détails du paiement Stripe ne correspondent pas à cette demande.'));
            }

            if ($subscription->status === UserSubscription::STATUS_PENDING) {
                $activateSubscription($subscription, UserSubscription::STATUS_ACTIVE, __('Activé automatiquement via Stripe Checkout'));
            } elseif ($subscription->status !== UserSubscription::STATUS_ACTIVE) {
                return redirect()->route('dashboard.billing')
                    ->with('payment_error', __('Cette demande de paiement n’est plus en attente. Contactez l’assistance pour vérification.'));
            }

            return redirect()->route('premium.index')
                ->with('payment_success', __('Votre abonnement Premium est maintenant actif !'));
        }

        if ($type === 'formation') {
            $registration = FormationRegistration::query()
                ->whereKey($recordId)
                ->where('user_id', $user->getKey())
                ->firstOrFail();

            if ($registration->payment_reference !== $sessionId
                || ! $this->stripePaymentMatches($session, (float) $registration->amount, (string) $registration->currency)) {
                return redirect()->route('dashboard.billing')
                    ->with('payment_error', __('Les détails du paiement Stripe ne correspondent pas à cette demande.'));
            }

            if ($registration->payment_status !== FormationRegistration::PAYMENT_PAID
                || $registration->status !== FormationRegistration::STATUS_APPROVED) {
                if ($registration->payment_status !== FormationRegistration::PAYMENT_PENDING
                    || $registration->status !== FormationRegistration::STATUS_PENDING) {
                    return redirect()->route('dashboard.billing')
                        ->with('payment_error', __('Cette demande de paiement n’est plus en attente. Contactez l’assistance pour vérification.'));
                }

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

            if ($purchase->payment_reference !== $sessionId
                || ! $this->stripePaymentMatches($session, (float) $purchase->amount, (string) $purchase->currency)) {
                return redirect()->route('dashboard.billing')
                    ->with('payment_error', __('Les détails du paiement Stripe ne correspondent pas à cette demande.'));
            }

            if ($purchase->status !== FormationModulePurchase::STATUS_PAID) {
                if ($purchase->status !== FormationModulePurchase::STATUS_PENDING) {
                    return redirect()->route('dashboard.billing')
                        ->with('payment_error', __('Cette demande de paiement n’est plus en attente. Contactez l’assistance pour vérification.'));
                }

                app(ChangeFormationModulePurchaseStatus::class)($purchase, FormationModulePurchase::STATUS_PAID);
            }

            return redirect()->route('dashboard.billing')
                ->with('payment_success', __('Module payant débloqué via Stripe.'));
        }

        abort(404);
    }

    public function stripeWebhook(
        Request $request,
        ActivateUserSubscription $activateSubscription,
        ChangeFormationModulePurchaseStatus $changeModulePurchaseStatus,
    ): JsonResponse {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '') {
            return response()->json(['message' => __('Le webhook Stripe n’est pas configuré.')], 503);
        }

        $payload = $request->getContent();

        if (! $this->hasValidStripeWebhookSignature($payload, $request->header('Stripe-Signature'), $secret)) {
            return response()->json(['message' => __('Signature Stripe invalide.')], 403);
        }

        try {
            $event = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['message' => __('Événement Stripe invalide.')], 400);
        }

        if (! is_array($event)) {
            return response()->json(['message' => __('Événement Stripe invalide.')], 400);
        }

        $eventType = $event['type'] ?? null;
        $eventData = $event['data'] ?? null;
        $session = is_array($eventData) ? ($eventData['object'] ?? null) : null;

        if (! is_string($eventType) || ! is_array($session)) {
            return response()->json(['message' => __('Événement Stripe invalide.')], 400);
        }

        if (! in_array($eventType, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            return response()->json(['received' => true, 'processed' => false]);
        }

        if (($session['payment_status'] ?? null) !== 'paid') {
            return response()->json(['received' => true, 'processed' => false]);
        }

        $sessionId = $session['id'] ?? null;

        if (! is_string($sessionId) || trim($sessionId) === '') {
            return response()->json(['message' => __('Session Stripe invalide.')], 400);
        }

        $sessionId = trim($sessionId);

        $processed = $this->completeStripeCheckout(
            $session,
            $sessionId,
            $activateSubscription,
            $changeModulePurchaseStatus,
        );

        if (! $processed) {
            Log::warning('A paid Stripe Checkout session could not be matched to a pending GauDev payment.', [
                'session_id' => $sessionId,
            ]);
        }

        return response()->json(['received' => true, 'processed' => $processed]);
    }

    public function invoice(Request $request, string $type, string $id): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        [$title, $itemSubtitle, $reference, $invoiceNumber, $amount, $discount, $currency, $statusLabel, $methodLabel, $issuedAt, $owner, $couponCode, $isPaid] = match ($type) {
            'subscription' => (function () use ($id, $user): array {
                $sub = UserSubscription::query()->with(['plan', 'user', 'coupon'])->findOrFail($id);
                abort_unless((string) $sub->user_id === (string) $user->getKey() || $user->isAdmin(), 403);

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
                abort_unless((string) $reg->user_id === (string) $user->getKey() || $user->isAdmin(), 403);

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
                abort_unless((string) $purchase->user_id === (string) $user->getKey() || $user->isAdmin(), 403);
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

    private function hasValidStripeWebhookSignature(string $payload, ?string $header, string $secret): bool
    {
        if (! is_string($header) || trim($header) === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($name === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            }

            if ($name === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || abs(now()->getTimestamp() - $timestamp) > 300) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expectedSignature, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function completeStripeCheckout(
        array $session,
        string $sessionId,
        ActivateUserSubscription $activateSubscription,
        ChangeFormationModulePurchaseStatus $changeModulePurchaseStatus,
    ): bool {
        $retake = ExamRetakePurchase::query()->where('stripe_session_id', $sessionId)->first();
        if ($retake instanceof ExamRetakePurchase) {
            if (! $this->stripePaymentMatches($session, (float) $retake->amount, $retake->currency)) {
                return false;
            }
            $this->confirmExamRetake($retake);

            return true;
        }

        $subscription = UserSubscription::query()
            ->where('stripe_session_id', $sessionId)
            ->where('payment_provider', 'stripe')
            ->first();

        if ($subscription instanceof UserSubscription) {
            if (! $this->stripePaymentMatches($session, (float) $subscription->amount, (string) $subscription->currency)) {
                return false;
            }

            if ($subscription->status === UserSubscription::STATUS_ACTIVE) {
                return true;
            }

            if ($subscription->status !== UserSubscription::STATUS_PENDING) {
                return false;
            }

            $activateSubscription($subscription, UserSubscription::STATUS_ACTIVE, __('Activé automatiquement via Stripe Checkout'));

            return true;
        }

        $registration = FormationRegistration::query()
            ->where('payment_reference', $sessionId)
            ->where('payment_method', 'stripe')
            ->first();

        if ($registration instanceof FormationRegistration) {
            return DB::transaction(function () use ($registration, $session, $sessionId): bool {
                $lockedRegistration = FormationRegistration::query()
                    ->lockForUpdate()
                    ->find($registration->getKey());

                if (! $lockedRegistration instanceof FormationRegistration
                    || $lockedRegistration->payment_reference !== $sessionId
                    || $lockedRegistration->payment_method !== 'stripe'
                    || ! $this->stripePaymentMatches($session, (float) $lockedRegistration->amount, (string) $lockedRegistration->currency)) {
                    return false;
                }

                if ($lockedRegistration->payment_status === FormationRegistration::PAYMENT_PAID
                    && $lockedRegistration->status === FormationRegistration::STATUS_APPROVED) {
                    return true;
                }

                if ($lockedRegistration->payment_status !== FormationRegistration::PAYMENT_PENDING
                    || $lockedRegistration->status !== FormationRegistration::STATUS_PENDING) {
                    return false;
                }

                $lockedRegistration->forceFill([
                    'payment_status' => FormationRegistration::PAYMENT_PAID,
                    'status' => FormationRegistration::STATUS_APPROVED,
                    'approved_at' => $lockedRegistration->approved_at ?? now(),
                ])->save();

                return true;
            });
        }

        $modulePurchase = FormationModulePurchase::query()
            ->where('payment_reference', $sessionId)
            ->where('payment_method', 'stripe')
            ->where('payment_provider', 'stripe')
            ->first();

        if (! $modulePurchase instanceof FormationModulePurchase
            || ! $this->stripePaymentMatches($session, (float) $modulePurchase->amount, (string) $modulePurchase->currency)) {
            return false;
        }

        if ($modulePurchase->status === FormationModulePurchase::STATUS_PAID) {
            return true;
        }

        if ($modulePurchase->status !== FormationModulePurchase::STATUS_PENDING) {
            return false;
        }

        $changeModulePurchaseStatus($modulePurchase, FormationModulePurchase::STATUS_PAID);

        return true;
    }

    private function confirmExamRetake(ExamRetakePurchase $purchase): void
    {
        ExamRetakePurchase::query()->whereKey($purchase->getKey())
            ->where('status', ExamRetakePurchase::PENDING)
            ->update(['status' => ExamRetakePurchase::PAID, 'paid_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function stripePaymentMatches(array $session, float $amount, string $currency): bool
    {
        $sessionAmount = $session['amount_total'] ?? null;
        $sessionCurrency = $session['currency'] ?? null;

        return is_int($sessionAmount)
            && $sessionAmount === max(50, (int) round($amount * 100))
            && is_string($sessionCurrency)
            && strtolower($sessionCurrency) === strtolower($currency !== '' ? $currency : 'usd');
    }
}
