<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @property-read Formation|null $formation
 * @property-read FormationModule|null $module
 * @property string|null $formation_id
 * @property string|null $formation_module_id
 * @property Carbon|null $opens_at
 * @property Carbon|null $closes_at
 */
class Assessment extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids;

    protected static function booted(): void
    {
        static::creating(function (Assessment $assessment): void {
            $assessment->attempts_limit ??= 2;
        });

        static::saving(function (Assessment $assessment): void {
            $assessment->attempts_limit = min(2, max(1, (int) ($assessment->attempts_limit ?? 2)));

            if ($assessment->opens_at !== null
                && $assessment->closes_at !== null
                && $assessment->closes_at->lessThanOrEqualTo($assessment->opens_at)) {
                throw ValidationException::withMessages([
                    'closes_at' => 'La fermeture doit être postérieure à l’ouverture de l’évaluation.',
                ]);
            }

            if ($assessment->formation_module_id) {
                $module = FormationModule::query()->find($assessment->formation_module_id);

                if ($module && $assessment->formation_id && $assessment->formation_id !== $module->formation_id) {
                    throw ValidationException::withMessages([
                        'formation_module_id' => 'Le module choisi doit appartenir à la formation de cette évaluation.',
                    ]);
                }

                if ($module) {
                    $assessment->formation_id ??= $module->formation_id;
                }
            }

            $requiredFormation = Formation::query()
                ->where('admission_assessment_id', $assessment->getKey())
                ->where('requires_admission_test', true)
                ->first();

            if ($requiredFormation
                && (! $assessment->is_active
                    || $assessment->type !== 'admission'
                    || $assessment->formation_module_id !== null
                    || $assessment->formation_id !== $requiredFormation->getKey())) {
                throw ValidationException::withMessages([
                    'type' => 'Cette évaluation est actuellement requise par une formation. Désactivez d’abord cette exigence avant de la modifier ou de la désactiver.',
                ]);
            }
        });

        static::deleting(function (Assessment $assessment): void {
            $isRequiredAdmissionAssessment = Formation::query()
                ->where('admission_assessment_id', $assessment->getKey())
                ->where('requires_admission_test', true)
                ->exists();

            if ($isRequiredAdmissionAssessment) {
                throw ValidationException::withMessages([
                    'assessment' => 'Cette évaluation est encore requise par une formation. Désactivez d’abord le test sur cette formation.',
                ]);
            }
        });
    }

    protected $fillable = [
        'formation_id',
        'formation_module_id',
        'title',
        'description',
        'type',
        'duration_minutes',
        'opens_at',
        'closes_at',
        'attempts_limit',
        'passing_score',
        'is_active',
        'randomize_questions',
        'secure_mode',
        'adaptive_enabled',
        'allow_backtracking',
        'time_limit_per_question',
        'question_pool_count',
        'feedback_mode',
        'retake_price',
        'retake_currency',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'availability_notified_at' => 'datetime',
            'is_active' => 'boolean',
            'randomize_questions' => 'boolean',
            'secure_mode' => 'boolean',
            'adaptive_enabled' => 'boolean',
            'allow_backtracking' => 'boolean',
            'time_limit_per_question' => 'integer',
            'question_pool_count' => 'integer',
            'retake_price' => 'decimal:2',
        ];
    }

    public function availabilityState(?\DateTimeInterface $at = null): string
    {
        $at = $at === null ? now() : Carbon::instance($at);
        $requiresSchedule = $this->requiresScheduledWindow();

        if ($requiresSchedule && ($this->opens_at === null || $this->closes_at === null)) {
            return 'unscheduled';
        }

        if ($this->opens_at !== null && $this->opens_at->greaterThan($at)) {
            return 'upcoming';
        }

        if ($this->closes_at !== null && $this->closes_at->lessThanOrEqualTo($at)) {
            return 'closed';
        }

        return 'available';
    }

    public function isAvailableFor(?User $user, ?\DateTimeInterface $at = null): bool
    {
        if ($this->availabilityState($at) !== 'available') {
            return false;
        }

        return ! $this->requiresRegisteredParticipants() || $this->hasActiveParticipant($user);
    }

    public function initialAttemptsLimit(): int
    {
        return $this->type === 'exam' ? 2 : min(2, max(1, (int) $this->attempts_limit));
    }

    public function requiresRegisteredParticipants(): bool
    {
        if ($this->type === 'admission') {
            return false;
        }

        return $this->requiresScheduledWindow();
    }

    public function requiresScheduledWindow(): bool
    {
        $formation = $this->formationForAvailability();

        return $formation?->delivery_mode === 'in_person';
    }

    public function hasActiveParticipant(?User $user): bool
    {
        $formation = $this->formationForAvailability();

        return $user !== null
            && $formation !== null
            && $formation->registrations()
                ->whereBelongsTo($user, 'user')
                ->withActiveAccess()
                ->exists();
    }

    private function formationForAvailability(): ?Formation
    {
        $formation = $this->formation;

        if ($formation instanceof Formation) {
            return $formation;
        }

        return $this->module?->formation;
    }

    /** @return BelongsTo<Formation, $this> */
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    /** @return BelongsTo<FormationModule, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    /** @return HasMany<AssessmentQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(UserAssessmentAttempt::class);
    }
}
