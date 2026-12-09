<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Assessment extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids;

    protected static function booted(): void
    {
        static::creating(function (Assessment $assessment): void {
            $assessment->attempts_limit ??= $assessment->type === 'exam' ? 2 : 3;
        });

        static::saving(function (Assessment $assessment): void {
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
        'attempts_limit',
        'passing_score',
        'is_active',
    ];

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(UserAssessmentAttempt::class);
    }
}
