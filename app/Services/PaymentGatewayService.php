<?php

namespace App\Services;

use App\Models\PaymentCoupon;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PaymentGatewayService
{
    /**
     * @return array<string, array{label: string, short: string, number: string, instructions: string, color: string}>
     */
    public function mobileMoneyProviders(): array
    {
        $accountName = (string) config('services.mobile_money.account_name', 'GauDev Academy');

        return [
            'mpesa' => [
                'label' => 'Vodacom M-Pesa (RDC)',
                'short' => 'M-Pesa',
                'number' => (string) config('services.mobile_money.mpesa_number', '+243 81 000 0000'),
                'instructions' => __('Envoyez le montant exact via *1122# ou l’app M-Pesa vers :number (:name), puis indiquez l’ID de transaction.', [
                    'number' => (string) config('services.mobile_money.mpesa_number', '+243 81 000 0000'),
                    'name' => $accountName,
                ]),
                'color' => 'rose',
            ],
            'airtel_money' => [
                'label' => 'Airtel Money (RDC)',
                'short' => 'Airtel Money',
                'number' => (string) config('services.mobile_money.airtel_number', '+243 99 000 0000'),
                'instructions' => __('Composez *501# pour transférer vers :number (:name), puis renseignez la référence SMS reçue.', [
                    'number' => (string) config('services.mobile_money.airtel_number', '+243 99 000 0000'),
                    'name' => $accountName,
                ]),
                'color' => 'red',
            ],
            'orange_money' => [
                'label' => 'Orange Money (RDC)',
                'short' => 'Orange Money',
                'number' => (string) config('services.mobile_money.orange_number', '+243 89 000 0000'),
                'instructions' => __('Transférez via *144# vers :number (:name) et saisissez le code de confirmation Orange Money.', [
                    'number' => (string) config('services.mobile_money.orange_number', '+243 89 000 0000'),
                    'name' => $accountName,
                ]),
                'color' => 'amber',
            ],
            'africell_money' => [
                'label' => 'Africell Money (RDC)',
                'short' => 'Africell Money',
                'number' => (string) config('services.mobile_money.africell_number', '+243 90 000 0000'),
                'instructions' => __('Effectuez le transfert Africell Money vers :number (:name) puis collez la référence reçue.', [
                    'number' => (string) config('services.mobile_money.africell_number', '+243 90 000 0000'),
                    'name' => $accountName,
                ]),
                'color' => 'violet',
            ],
        ];
    }

    public function isStripeConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /**
     * Preview a promo coupon without consuming a usage count.
     *
     * @return array{valid: bool, coupon: ?PaymentCoupon, discount: float, final_amount: float, message: string}
     */
    public function previewCoupon(?string $code, User $user, string $targetType, float $baseAmount): array
    {
        $normalized = strtoupper(trim((string) $code));

        if ($normalized === '') {
            return [
                'valid' => false,
                'coupon' => null,
                'discount' => 0.0,
                'final_amount' => max(0.0, round($baseAmount, 2)),
                'message' => '',
            ];
        }

        $coupon = PaymentCoupon::query()->where('code', $normalized)->first();

        if (! $coupon || ! $coupon->isValidFor($user, $targetType, $baseAmount)) {
            return [
                'valid' => false,
                'coupon' => null,
                'discount' => 0.0,
                'final_amount' => max(0.0, round($baseAmount, 2)),
                'message' => __('Ce code promo est invalide, expiré ou ne s’applique pas à cet achat.'),
            ];
        }

        $discount = $coupon->calculateDiscount($baseAmount);

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'final_amount' => max(0.0, round($baseAmount - $discount, 2)),
            'message' => __('Réduction appliquée : -:discount', ['discount' => number_format($discount, 2, ',', ' ')]),
        ];
    }

    /**
     * Lock and consume a promo coupon atomically inside an active DB transaction.
     *
     * @return array{coupon: ?PaymentCoupon, discount: float, final_amount: float}
     */
    public function lockAndConsumeCoupon(
        ?string $code,
        User $user,
        string $targetType,
        float $baseAmount,
        string $errorField = 'couponCode',
    ): array {
        $normalized = strtoupper(trim((string) $code));

        if ($normalized === '') {
            return [
                'coupon' => null,
                'discount' => 0.0,
                'final_amount' => max(0.0, round($baseAmount, 2)),
            ];
        }

        $coupon = PaymentCoupon::query()
            ->where('code', $normalized)
            ->lockForUpdate()
            ->first();

        if (! $coupon || ! $coupon->isValidFor($user, $targetType, $baseAmount)) {
            throw ValidationException::withMessages([
                $errorField => __('Ce code promo est invalide, expiré ou déjà utilisé.'),
            ]);
        }

        $discount = $coupon->calculateDiscount($baseAmount);
        $coupon->increment('used_count');

        return [
            'coupon' => $coupon,
            'discount' => $discount,
            'final_amount' => max(0.0, round($baseAmount - $discount, 2)),
        ];
    }

    /**
     * Create a Stripe Checkout Session when Stripe is configured.
     *
     * @param  array<string, string>  $metadata
     * @return array{id: string, url: string}|null
     */
    public function createStripeCheckoutSession(
        User $user,
        string $title,
        float $amount,
        string $currency,
        string $successUrl,
        string $cancelUrl,
        array $metadata = [],
    ): ?array {
        $secret = (string) config('services.stripe.secret');

        if ($secret === '' || $amount <= 0) {
            return null;
        }

        $unitAmount = (int) round($amount * 100);
        $payload = [
            'mode' => 'payment',
            'customer_email' => $user->email,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'line_items[0][price_data][currency]' => strtolower($currency ?: 'usd'),
            'line_items[0][price_data][product_data][name]' => $title,
            'line_items[0][price_data][unit_amount]' => (string) max(50, $unitAmount),
            'line_items[0][quantity]' => '1',
        ];

        foreach ($metadata as $key => $value) {
            $payload["metadata[{$key}]"] = (string) $value;
        }

        try {
            $response = Http::withToken($secret)
                ->asForm()
                ->timeout(15)
                ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

            if (! $response->successful()) {
                Log::warning('Stripe Checkout session creation failed.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $data = $response->json();

            if (! is_string($data['id'] ?? null) || ! is_string($data['url'] ?? null)) {
                return null;
            }

            return [
                'id' => $data['id'],
                'url' => $data['url'],
            ];
        } catch (Throwable $exception) {
            Log::warning('Stripe Checkout session exception.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Retrieve a Stripe Checkout Session to confirm payment status.
     *
     * @return array<string, mixed>|null
     */
    public function retrieveStripeSession(string $sessionId): ?array
    {
        $secret = (string) config('services.stripe.secret');

        if ($secret === '' || trim($sessionId) === '') {
            return null;
        }

        try {
            $response = Http::withToken($secret)
                ->timeout(15)
                ->get('https://api.stripe.com/v1/checkout/sessions/'.urlencode($sessionId));

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();

            return is_array($data) ? $data : null;
        } catch (Throwable $exception) {
            Log::warning('Stripe session lookup failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
