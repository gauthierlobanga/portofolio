<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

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
        'deadline_days',
        'points',
        'is_mandatory',
        'is_final_evidence',
    ];

    protected $casts = [
        'deadline_days' => 'integer',
        'points' => 'integer',
        'is_mandatory' => 'boolean',
        'is_final_evidence' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ModuleProject $project): void {
            if (blank($project->slug)) {
                $project->slug = (Str::slug($project->title) ?: 'projet').'-'.Str::lower(Str::random(8));
            }
        });
    }

    public function module()
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function submissions()
    {
        return $this->hasMany(UserProjectSubmission::class);
    }
}
