<?php

namespace App\Models;

use Database\Factories\CompetitionRewardClaimFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitionRewardClaim extends Model
{
    /** @use HasFactory<CompetitionRewardClaimFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids;

    protected $fillable = [
        'announcement_registration_id',
        'announcement_id',
        'user_id',
        'formation_id',
        'formation_registration_id',
        'mentoring_mode',
        'availability',
        'status',
        'confirmed_by',
        'requested_at',
        'oral_verified_at',
        'confirmed_at',
        'completed_at',
        'trainer_note',
    ];

    protected function casts(): array
    {
        return ['requested_at' => 'datetime', 'oral_verified_at' => 'datetime', 'confirmed_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(AnnouncementRegistration::class, 'announcement_registration_id');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function formationRegistration(): BelongsTo
    {
        return $this->belongsTo(FormationRegistration::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(CompetitionRewardMeeting::class, 'competition_reward_claim_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
