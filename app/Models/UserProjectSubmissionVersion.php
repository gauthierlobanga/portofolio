<?php

namespace App\Models;

use Database\Factories\UserProjectSubmissionVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProjectSubmissionVersion extends Model
{
    /** @use HasFactory<UserProjectSubmissionVersionFactory> */
    use HasFactory;

    protected $fillable = [
        'user_project_submission_id',
        'attempt_number',
        'submission_url',
        'source_code',
        'notes',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(UserProjectSubmission::class, 'user_project_submission_id');
    }
}
