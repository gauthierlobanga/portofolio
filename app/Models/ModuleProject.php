<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Représente un projet pratique associé à un module de formation.
 *
 * @property string $id
 * @property string $formation_module_id
 * @property string $title
 * @property string|null $description
 * @property-read FormationModule $module
 * @property-read Collection|UserProjectSubmission[] $submissions
 */
class ModuleProject extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids;

    protected $fillable = [
        'formation_module_id',
        'title',
        'slug',
        'description',
        'activity_type',
        'correction_content',
        'correction_is_public',
        'deadline_days',
        'points',
        'is_mandatory',
        'is_final_evidence',
        'deliverables',
        'rubric_id',
        'repository_required',
        'sandbox_enabled',
    ];

    protected $casts = [
        'deadline_days' => 'integer',
        'points' => 'integer',
        'is_mandatory' => 'boolean',
        'is_final_evidence' => 'boolean',
        'deliverables' => 'array',
        'repository_required' => 'boolean',
        'sandbox_enabled' => 'boolean',
        'correction_is_public' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ModuleProject $project): void {
            if (blank($project->slug)) {
                $project->slug = (Str::slug($project->title) ?: 'projet').'-'.Str::lower(Str::random(8));
            }
        });

        static::saving(function (ModuleProject $project): void {
            if ($project->correction_is_public && blank(trim(strip_tags((string) $project->correction_content)))) {
                throw ValidationException::withMessages([
                    'correction_content' => 'Ajoutez une correction pédagogique avant de la publier.',
                ]);
            }
        });
    }

    /** @return array<string, string> */
    public static function activityTypes(): array
    {
        return [
            'project' => 'Projet',
            'tp' => 'TP',
            'td' => 'TD',
            'exercise' => 'Exercice',
        ];
    }

    public function hasPublicCorrection(): bool
    {
        return $this->correction_is_public
            && filled(trim(strip_tags((string) $this->correction_content)));
    }

    /** @return BelongsTo<FormationModule, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    /** @return HasMany<UserProjectSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(UserProjectSubmission::class);
    }

    /** @return BelongsTo<ProjectRubric, $this> */
    public function rubric(): BelongsTo
    {
        return $this->belongsTo(ProjectRubric::class, 'rubric_id');
    }
}
