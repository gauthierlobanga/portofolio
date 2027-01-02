<?php

namespace App\Http\Controllers\Assessments;

use App\Actions\Assessments\ExamRetakeAccess;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\ExamRetakePurchase;
use App\Models\PaymentCoupon;
use App\Models\User;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class ExamRetakeCheckoutController extends Controller
{
    public function start(Request $request, Assessment $assessment, ExamRetakeAccess $access): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);
        $request->validate(['accepted_rules' => ['accepted']]);
        $access->start($assessment, $user);

        return redirect()->route('assessments.take', $assessment);
    }

    public function __invoke(Request $request, Assessment $assessment, ExamRetakeAccess $access, PaymentGatewayService $gateway): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);
        $data = $request->validate([
            'coupon' => ['nullable', 'string', 'max:64'],
            'method' => ['required', 'in:stripe,manual'],
            'reference' => ['nullable', 'required_if:method,manual', 'string', 'max:120'],
        ]);

        $purchase = DB::transaction(function () use ($assessment, $user, $data, $access, $gateway): ExamRetakePurchase {
            $locked = Assessment::query()->lockForUpdate()->whereKey($assessment->getKey())->firstOrFail();
            abort_unless($access->eligible($locked, $user) && (float) $locked->retake_price > 0, 403);
            abort_if(ExamRetakePurchase::query()->where('user_id', $user->getKey())
                ->where('assessment_id', $locked->getKey())->whereNull('attempt_id')
                ->whereIn('status', [ExamRetakePurchase::PENDING, ExamRetakePurchase::PAID])->exists(), 409, __('Une demande de reprise existe déjà.'));
            $pricing = $gateway->lockAndConsumeCoupon($data['coupon'] ?? null, $user, PaymentCoupon::TARGET_FORMATION, (float) $locked->retake_price, 'coupon');

            if ($data['method'] === 'stripe' && $pricing['final_amount'] > 0 && $pricing['final_amount'] < 0.50) {
                throw ValidationException::withMessages([
                    'method' => __('Le montant restant est inférieur au minimum du paiement par carte. Choisissez le paiement manuel.'),
                ]);
            }

            return ExamRetakePurchase::query()->create([
                'user_id' => $user->getKey(), 'assessment_id' => $locked->getKey(),
                'coupon_id' => $pricing['coupon']?->getKey(),
                'amount' => $pricing['final_amount'], 'discount_amount' => $pricing['discount'],
                'currency' => $locked->retake_currency ?: 'USD',
                'status' => $pricing['final_amount'] <= 0 ? ExamRetakePurchase::PAID : ExamRetakePurchase::PENDING,
                'paid_at' => $pricing['final_amount'] <= 0 ? now() : null,
                'payment_method' => $data['method'],
                'payment_reference' => $data['reference'] ?? null,
            ]);
        }, attempts: 3);

        if ($purchase->status === ExamRetakePurchase::PAID) {
            return redirect()->route('assessments.exams.show', $assessment)->with('status', __('Reprise disponible.'));
        }

        if ($data['method'] === 'stripe') {
            $success = URL::temporarySignedRoute('payments.stripe.success', now()->addHours(2), [
                'type' => 'exam_retake', 'record' => $purchase->getKey(),
            ]);
            $session = $gateway->createStripeCheckoutSession($user, __('Reprise :title', ['title' => $assessment->title]),
                (float) $purchase->amount, $purchase->currency, $success.'&session_id={CHECKOUT_SESSION_ID}',
                route('assessments.exams.show', $assessment), ['exam_retake_purchase_id' => (string) $purchase->getKey()]);
            if ($session !== null) {
                $purchase->update(['stripe_session_id' => $session['id'], 'stripe_checkout_url' => $session['url']]);

                return redirect()->away($session['url']);
            }
            $purchase->cancelPending('failed');

            return back()->withErrors(['method' => __('Le paiement par carte n’a pas pu démarrer. Réessayez.')]);
        }

        return redirect()->route('assessments.exams.show', $assessment)->with('status', __('Demande envoyée pour validation du paiement.'));
    }
}
