<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class RewardTransaction extends Model
{
    use HasFactory, HasUuids;

    public const ACTION_MODULE_COMPLETED = 'module_completed';

    public const ACTION_ASSESSMENT_PASSED = 'assessment_passed';

    public const ACTION_PROJECT_APPROVED = 'project_approved';

    public const ACTION_CERTIFICATE_EARNED = 'certificate_earned';

    public const ACTION_DAILY_STREAK = 'daily_streak';

    public const ACTION_STREAK_BONUS = 'streak_bonus';

    public const ACTION_COMMUNITY_CONTRIBUTION = 'community_contribution';

    public const ACTION_REDEMPTION = 'redemption';

    public const ACTION_ADMIN_ADJUSTMENT = 'admin_adjustment';

    protected $fillable = [
        'user_id',
        'points',
        'balance_after',
        'action_type',
        'idempotency_key',
        'source_type',
        'source_id',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
