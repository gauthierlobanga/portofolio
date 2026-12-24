<?php

namespace App\Models;

use Database\Factories\CompetitionRewardMeetingFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionRewardMeeting extends Model
{
    /** @use HasFactory<CompetitionRewardMeetingFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'competition_reward_claim_id',
        'trainer_id',
        'starts_at',
        'modality',
        'meeting_url',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CompetitionRewardClaim::class, 'competition_reward_claim_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }
}
