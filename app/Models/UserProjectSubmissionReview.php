<?php

namespace App\Models;

use Database\Factories\UserProjectSubmissionReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProjectSubmissionReview extends Model
{
    /** @use HasFactory<UserProjectSubmissionReviewFactory> */
    use HasFactory;

    protected $fillable = [
        'user_project_submission_id',
        'reviewer_id',
        'status',
        'grade',
        'feedback',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'grade' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(UserProjectSubmission::class, 'user_project_submission_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
