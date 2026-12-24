<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectRubric extends Model
{
    use HasUuids;

    protected $fillable = [
        'formation_id',
        'title',
        'description',
    ];

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(ProjectRubricCriterion::class)->orderBy('sort_order');
    }
}
