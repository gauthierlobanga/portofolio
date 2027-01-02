<?php

namespace App\Services;

use App\Models\Formation;
use App\Models\FormationModulePurchase;
use App\Models\FormationRegistration;
use App\Models\PaymentCoupon;
use App\Models\PlanAbonnement;
use App\Models\RewardCatalogItem;
use App\Models\RewardRedemption;
use App\Models\RewardTransaction;
use App\Models\User;
use App\Models\UserSubscription;
use App\Notifications\RewardPointsEarnedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class RewardService
{
    public const POINTS_MODULE_COMPLETED = 100;

    public const POINTS_ASSESSMENT_PASSED = 150;

    public const POINTS_FINAL_EXAM_PASSED = 250;

    public const POINTS_PROJECT_APPROVED = 120;

    public const POINTS_CERTIFICATE_EARNED = 300;

    public const POINTS_DAILY_STREAK = 15;

    public const POINTS_WEEKLY_STREAK_BONUS = 50;

    /**
     * @return array<string, int>
     */
    public static function tierThresholds(): array
    {
        return [
            'bronze' => 0,
            'silver' => 500,
            'gold' => 1500,
            'platinum' => 3500,
        ];
    }

    public static function resolveTierForPoints(int $lifetimePoints): string
    {
        $thresholds = self::tierThresholds();

        if ($lifetimePoints >= $thresholds['platinum']) {
            return 'platinum';
        }

        if ($lifetimePoints >= $thresholds['gold']) {
            return 'gold';
        }

        if ($lifetimePoints >= $thresholds['silver']) {
            return 'silver';
        }

        return 'bronze';
    }

    /**
     * @return array{current_tier: string, current_label: string, next_tier: ?string, next_label: ?string, next_threshold: ?int, points_remaining: int, progress_percent: int}
     */
    public function tierProgress(User $user): array
    {
        $lifetime = (int) ($user->getAttributes()['reward_points_lifetime'] ?? 0);
        $current = self::resolveTierForPoints($lifetime);
        $thresholds = self::tierThresholds();
        $labels = [
            'bronze' => __('Bronze'),
            'silver' => __('Argent'),
            'gold' => __('Or'),
            'platinum' => __('Platine'),
        ];

        $next = match ($current) {
            'bronze' => 'silver',
            'silver' => 'gold',
            'gold' => 'platinum',
            default => null,
        };

        if ($next === null) {
            return [
                'current_tier' => $current,
                'current_label' => $labels[$current],
                'next_tier' => null,
                'next_label' => null,
                'next_threshold' => null,
                'points_remaining' => 0,
                'progress_percent' => 100,
            ];
        }

        $floor = $thresholds[$current];
        $ceiling = $thresholds[$next];
        $span = max(1, $ceiling - $floor);
        $percent = (int) min(100, max(0, round((($lifetime - $floor) / $span) * 100)));

        return [
            'current_tier' => $current,
            'current_label' => $labels[$current],
            'next_tier' => $next,
            'next_label' => $labels[$next],
            'next_threshold' => $ceiling,
            'points_remaining' => max(0, $ceiling - $lifetime),
            'progress_percent' => $percent,
        ];
    }

    /**
     * @return list<string>
     */
    public function activeCatalogItemIds(User $user): array
    {
        return $this->activeRewardRedemptionsQuery($user)
            ->distinct()
            ->pluck('reward_catalog_item_id')
            ->map(fn ($id): string => (string) $id)
            ->all();
    }

    public function awardPoints(
        User $user,
        int $points,
        string $actionType,
        string $description,
        ?Model $source = null,
        ?string $idempotencyKey = null,
        bool $recordDailyStreak = false,
    ): ?RewardTransaction {
        if ($points <= 0) {
            return null;
        }

        $transaction = DB::transaction(function () use (
            $user,
            $points,
            $actionType,
            $description,
            $source,
            $idempotencyKey,
            $recordDailyStreak,
        ): ?RewardTransaction {
            $lockedUser = User::query()->lockForUpdate()->find($user->getKey());

            if (! $lockedUser instanceof User) {
                return null;
            }

            if ($idempotencyKey !== null && RewardTransaction::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                return null;
            }

            $balance = (int) ($lockedUser->getAttributes()['reward_points_balance'] ?? 0) + $points;
            $lifetime = (int) ($lockedUser->getAttributes()['reward_points_lifetime'] ?? 0) + $points;

            $mainTx = RewardTransaction::query()->create([
                'user_id' => $lockedUser->getKey(),
                'points' => $points,
                'balance_after' => $balance,
                'action_type' => $actionType,
                'idempotency_key' => $idempotencyKey,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'description' => $description,
            ]);

            $streakDays = (int) ($lockedUser->getAttributes()['learning_streak_days'] ?? 0);
            $longestStreak = (int) ($lockedUser->getAttributes()['longest_streak_days'] ?? 0);
            $lastActivityRaw = $lockedUser->getAttributes()['last_learning_activity_date'] ?? null;
            $lastActivity = $lastActivityRaw ? Carbon::parse($lastActivityRaw)->startOfDay() : null;
            $today = now()->startOfDay();

            if ($recordDailyStreak && ($lastActivity === null || $lastActivity->lt($today))) {
                $streakDays = ($lastActivity !== null && $lastActivity->isSameDay($today->copy()->subDay()))
                    ? $streakDays + 1
                    : 1;
                $longestStreak = max($longestStreak, $streakDays);

                $balance += self::POINTS_DAILY_STREAK;
                $lifetime += self::POINTS_DAILY_STREAK;

                RewardTransaction::query()->create([
                    'user_id' => $lockedUser->getKey(),
                    'points' => self::POINTS_DAILY_STREAK,
                    'balance_after' => $balance,
                    'action_type' => RewardTransaction::ACTION_DAILY_STREAK,
                    'idempotency_key' => 'daily_streak:'.$lockedUser->getKey().':'.$today->toDateString(),
                    'description' => __('Bonus de connexion & apprentissage quotidien (:days j)', ['days' => $streakDays]),
                ]);

                if ($streakDays % 7 === 0) {
                    $balance += self::POINTS_WEEKLY_STREAK_BONUS;
                    $lifetime += self::POINTS_WEEKLY_STREAK_BONUS;

                    RewardTransaction::query()->create([
                        'user_id' => $lockedUser->getKey(),
                        'points' => self::POINTS_WEEKLY_STREAK_BONUS,
                        'balance_after' => $balance,
                        'action_type' => RewardTransaction::ACTION_STREAK_BONUS,
                        'idempotency_key' => 'streak_bonus:'.$lockedUser->getKey().':'.$streakDays.':'.$today->toDateString(),
                        'description' => __('Palier de série régulière atteint (:days jours d’affilée)', ['days' => $streakDays]),
                    ]);
                }

                $lockedUser->forceFill([
                    'last_learning_activity_date' => $today->toDateString(),
                    'learning_streak_days' => $streakDays,
                    'longest_streak_days' => $longestStreak,
                ]);
            }

            $lockedUser->forceFill([
                'reward_points_balance' => $balance,
                'reward_points_lifetime' => $lifetime,
                'reward_tier' => self::resolveTierForPoints($lifetime),
            ])->save();

            return $mainTx;
        });

        if ($transaction instanceof RewardTransaction) {
            DB::afterCommit(function () use ($user, $transaction): void {
                try {
                    $user->notify(new RewardPointsEarnedNotification($transaction));
                } catch (Throwable $exception) {
                    Log::warning('Les points sont enregistrés, mais leur notification a échoué.', [
                        'transaction_id' => $transaction->getKey(),
                        'exception' => $exception::class,
                    ]);
                }
            });
        }

        return $transaction;
    }

    public function redeem(User $user, RewardCatalogItem $item): RewardRedemption
    {
        return DB::transaction(function () use ($user, $item): RewardRedemption {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedItem = RewardCatalogItem::query()->lockForUpdate()->findOrFail($item->getKey());

            $activeRedemption = $this->activeRewardRedemptionsQuery($lockedUser)
                ->where('reward_catalog_item_id', $lockedItem->getKey())
                ->with(['grantedCoupon', 'grantedSubscription'])
                ->latest('fulfilled_at')
                ->first();

            if ($activeRedemption instanceof RewardRedemption) {
                $expiresAt = $activeRedemption->grantedCoupon?->expires_at
                    ?? $activeRedemption->grantedSubscription?->ends_at;

                $message = $expiresAt !== null
                    ? __('Cette récompense est déjà active jusqu’au :date. Choisissez une autre récompense.', ['date' => $expiresAt->translatedFormat('d M Y')])
                    : __('Vous avez déjà débloqué cette récompense permanente. Choisissez une autre récompense.');

                throw ValidationException::withMessages(['reward' => $message]);
            }

            if (! $lockedItem->hasAvailableStock()) {
                throw ValidationException::withMessages([
                    'reward' => __('Cette récompense n’est plus disponible pour le moment.'),
                ]);
            }

            $formationForReward = null;

            if ($lockedItem->reward_type === RewardCatalogItem::TYPE_FORMATION_ACCESS) {
                $formationForReward = $lockedItem->formation_id !== null
                    ? Formation::query()->find($lockedItem->formation_id)
                    : null;

                if (! $formationForReward instanceof Formation || ! $formationForReward->acceptsRegistrations()) {
                    throw ValidationException::withMessages([
                        'reward' => __('Cette formation n’accepte plus les inscriptions.'),
                    ]);
                }

                $alreadyRegistered = $formationForReward->registrations()
                    ->where('user_id', $lockedUser->getKey())
                    ->withActiveAccess()
                    ->exists();

                if ($alreadyRegistered) {
                    throw ValidationException::withMessages([
                        'reward' => __('Votre compte possède déjà un accès actif à cette formation. Choisissez une autre récompense.'),
                    ]);
                }

                if ($formationForReward->capacity !== null
                    && $formationForReward->registrationSeatsTaken() >= $formationForReward->capacity) {
                    throw ValidationException::withMessages([
                        'reward' => __('Toutes les places de cette cohorte sont déjà réservées. Choisissez une autre récompense.'),
                    ]);
                }
            }

            $balance = (int) ($lockedUser->getAttributes()['reward_points_balance'] ?? 0);

            if ($balance < $lockedItem->points_cost) {
                throw ValidationException::withMessages([
                    'reward' => __('Solde de points insuffisant pour débloquer cette récompense.'),
                ]);
            }

            $newBalance = $balance - $lockedItem->points_cost;

            $lockedUser->forceFill([
                'reward_points_balance' => $newBalance,
            ])->save();

            $lockedItem->increment('redeemed_count');

            $code = 'RWD-'.strtoupper(Str::random(8));

            RewardTransaction::query()->create([
                'user_id' => $lockedUser->getKey(),
                'points' => -$lockedItem->points_cost,
                'balance_after' => $newBalance,
                'action_type' => RewardTransaction::ACTION_REDEMPTION,
                'source_type' => $lockedItem->getMorphClass(),
                'source_id' => $lockedItem->getKey(),
                'description' => __('Échange de récompense : :title', ['title' => $lockedItem->title]),
            ]);

            $redemptionData = [
                'user_id' => $lockedUser->getKey(),
                'reward_catalog_item_id' => $lockedItem->getKey(),
                'points_spent' => $lockedItem->points_cost,
                'status' => RewardRedemption::STATUS_FULFILLED,
                'code' => $code,
                'fulfilled_at' => now(),
                'notes' => __('Récompense activée automatiquement.'),
            ];

            switch ($lockedItem->reward_type) {
                case RewardCatalogItem::TYPE_FORMATION_ACCESS:
                    if ($formationForReward instanceof Formation) {
                        $registration = FormationRegistration::withTrashed()
                            ->where('formation_id', $lockedItem->formation_id)
                            ->where('user_id', $lockedUser->getKey())
                            ->first();

                        $payload = [
                            'formation_id' => $lockedItem->formation_id,
                            'user_id' => $lockedUser->getKey(),
                            'status' => FormationRegistration::STATUS_APPROVED,
                            'payment_status' => FormationRegistration::PAYMENT_PAID,
                            'amount' => 0,
                            'currency' => $formationForReward->currency,
                            'payment_method' => 'points',
                            'payment_provider' => 'rewards',
                            'payment_reference' => $code,
                            'terms_accepted_at' => now(),
                            'approved_at' => now(),
                            'cancelled_at' => null,
                        ];

                        if ($registration) {
                            if ($registration->trashed()) {
                                $registration->restore();
                            }

                            $registration->fill($payload)->save();
                        } else {
                            $registration = FormationRegistration::query()->create($payload);
                        }

                        $redemptionData['granted_registration_id'] = $registration->getKey();
                    }
                    break;

                case RewardCatalogItem::TYPE_MODULE_ACCESS:
                    if ($lockedItem->formation_module_id !== null) {
                        $purchase = FormationModulePurchase::query()->updateOrCreate(
                            [
                                'formation_module_id' => $lockedItem->formation_module_id,
                                'user_id' => $lockedUser->getKey(),
                            ],
                            [
                                'status' => FormationModulePurchase::STATUS_PAID,
                                'amount' => 0,
                                'currency' => 'USD',
                                'payment_method' => 'points',
                                'payment_provider' => 'rewards',
                                'payment_reference' => $code,
                                'terms_accepted_at' => now(),
                                'approved_at' => now(),
                            ],
                        );

                        $redemptionData['granted_module_purchase_id'] = $purchase->getKey();
                    }
                    break;

                case RewardCatalogItem::TYPE_DISCOUNT_COUPON:
                    $percent = max(5, min(100, (int) ($lockedItem->discount_percent ?? 20)));
                    $coupon = PaymentCoupon::query()->create([
                        'code' => 'RWD-'.strtoupper(Str::random(6)),
                        'name' => $lockedItem->title,
                        'discount_type' => PaymentCoupon::TYPE_PERCENT,
                        'discount_value' => $percent,
                        'applies_to' => PaymentCoupon::TARGET_ALL,
                        'max_uses' => 1,
                        'used_count' => 0,
                        'user_id' => $lockedUser->getKey(),
                        'starts_at' => now(),
                        'expires_at' => now()->addDays(90),
                        'is_active' => true,
                    ]);

                    $redemptionData['granted_coupon_id'] = $coupon->getKey();
                    $redemptionData['code'] = $coupon->code;
                    break;

                case RewardCatalogItem::TYPE_SUBSCRIPTION_DAYS:
                    $days = max(1, (int) ($lockedItem->subscription_days ?? 14));
                    $plan = PlanAbonnement::query()->active()->first();

                    if ($plan instanceof PlanAbonnement) {
                        $currentActive = $lockedUser->subscriptions()
                            ->currentlyActive()
                            ->latest('ends_at')
                            ->first();

                        $startsAt = $currentActive?->ends_at && $currentActive->ends_at->isFuture()
                            ? $currentActive->ends_at
                            : now();

                        $subscription = UserSubscription::query()->create([
                            'user_id' => $lockedUser->getKey(),
                            'plan_abonnement_id' => $plan->getKey(),
                            'status' => UserSubscription::STATUS_ACTIVE,
                            'payment_method' => UserSubscription::METHOD_POINTS,
                            'payment_provider' => 'rewards',
                            'payment_reference' => $code,
                            'amount' => 0,
                            'discount_amount' => 0,
                            'currency' => $plan->currency,
                            'starts_at' => $startsAt,
                            'ends_at' => $startsAt->copy()->addDays($days),
                            'approved_at' => now(),
                            'payment_notes' => __('Pass Premium offert via GauDev Rewards (:days jours)', ['days' => $days]),
                        ]);

                        $redemptionData['granted_subscription_id'] = $subscription->getKey();
                    }
                    break;

                case RewardCatalogItem::TYPE_PDF_RESOURCE:
                default:
                    // Unlocks direct access to the linked formation's PDF support via RewardRedemption
                    break;
            }

            return RewardRedemption::query()->create($redemptionData);
        });
    }

    /**
     * Return fulfilled rewards that still grant an active or permanent benefit.
     *
     * @return Builder<RewardRedemption>
     */
    private function activeRewardRedemptionsQuery(User $user): Builder
    {
        return RewardRedemption::query()
            ->where('user_id', $user->getKey())
            ->where('status', RewardRedemption::STATUS_FULFILLED)
            ->where(function (Builder $query): void {
                $query->where(function (Builder $coupon): void {
                    $coupon->whereNotNull('granted_coupon_id')
                        ->whereHas('grantedCoupon', fn (Builder $couponQuery): Builder => $couponQuery
                            ->where('is_active', true)
                            ->where(fn (Builder $uses): Builder => $uses
                                ->whereNull('max_uses')
                                ->orWhereColumn('used_count', '<', 'max_uses'))
                            ->where(fn (Builder $expiry): Builder => $expiry
                                ->whereNull('expires_at')
                                ->orWhere('expires_at', '>', now())));
                })->orWhere(function (Builder $subscription): void {
                    $subscription->whereNotNull('granted_subscription_id')
                        ->whereHas('grantedSubscription', fn (Builder $subscriptionQuery): Builder => $subscriptionQuery
                            ->where('status', UserSubscription::STATUS_ACTIVE)
                            ->where(fn (Builder $expiry): Builder => $expiry
                                ->whereNull('ends_at')
                                ->orWhere('ends_at', '>', now())));
                })->orWhere(function (Builder $permanent): void {
                    $permanent->whereNull('granted_coupon_id')
                        ->whereNull('granted_subscription_id');
                });
            });
    }

    public function userHasPdfRewardAccess(User $user, Formation $formation, ?int $mediaId = null): bool
    {
        return RewardRedemption::query()
            ->where('user_id', $user->getKey())
            ->where('status', RewardRedemption::STATUS_FULFILLED)
            ->whereHas('catalogItem', function ($query) use ($formation, $mediaId): void {
                $query->where('reward_type', RewardCatalogItem::TYPE_PDF_RESOURCE)
                    ->where('formation_id', $formation->getKey());

                if ($mediaId !== null) {
                    $query->where(function ($mediaQuery) use ($mediaId): void {
                        $mediaQuery->whereNull('media_id')->orWhere('media_id', $mediaId);
                    });
                }
            })
            ->exists();
    }
}
