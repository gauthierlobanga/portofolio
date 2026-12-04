<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Représente la soumission d'un projet par un utilisateur pour évaluation.
 *
 * @property int $id
 * @property string $user_id
 * @property string $module_project_id
 * @property string $status
 * @property string|null $grade
 * @property string|null $feedback
 * @property string|null $submission_url
 * @property string|null $notes
 * @property Carbon|null $submitted_at
 * @property Carbon|null $graded_at
 * @property-read User $user
 * @property-read ModuleProject $project
 */
class UserProjectSubmission extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public const EVIDENCE_MIME_TYPES = [
        'image/jpeg', 'image/png', 'image/webp', 'application/pdf',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain', 'text/x-php', 'text/x-python', 'text/javascript', 'application/zip',
        'application/x-zip-compressed',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_GRADED = 'graded';

    public const STATUS_REJECTED = 'rejected';

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected $fillable = [
        'user_id',
        'module_project_id',
        'status',
        'attempt_number',
        'grade',
        'feedback',
        'submission_url',
        'source_code',
        'notes',
        'submitted_at',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
            'attempt_number' => 'integer',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'En attente',
            self::STATUS_SUBMITTED => 'Soumis',
            self::STATUS_GRADED => 'Noté',
            self::STATUS_REJECTED => 'À reprendre',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('evidence')
            ->useDisk('local')
            ->acceptsMimeTypes(self::EVIDENCE_MIME_TYPES);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ModuleProject::class, 'module_project_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(UserProjectSubmissionVersion::class, 'user_project_submission_id')
            ->orderByDesc('attempt_number');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(UserProjectSubmissionReview::class, 'user_project_submission_id')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }
}
