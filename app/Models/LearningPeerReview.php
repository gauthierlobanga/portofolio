<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningPeerReview extends Model
{
    use HasUuids;

    protected $fillable = [
        'reviewer_id',
        'reviewed_user_id',
        'module_project_id',
        'submission_id',
        'score',
        'feedback',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ModuleProject::class, 'module_project_id');
    }

    /** @return BelongsTo<UserProjectSubmission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(UserProjectSubmission::class, 'submission_id');
    }
}
