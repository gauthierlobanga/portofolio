<?php

namespace App\Models;

use Database\Factories\CompetitionReviewRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionReviewRequest extends Model
{
    /** @use HasFactory<CompetitionReviewRequestFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids;

    protected $fillable = [
        'announcement_registration_id',
        'submitted_by',
        'reviewed_by',
        'request_type',
        'message',
        'response',
        'status',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(AnnouncementRegistration::class, 'announcement_registration_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
