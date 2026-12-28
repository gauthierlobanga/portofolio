<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $title
 * @property string|null $description
 * @property-read Collection<int, FormationLesson> $lessons
 */
class FormationChapter extends Model
{
    use HasUuids;

    protected $fillable = [
        'formation_id',
        'formation_module_id',
        'title',
        'description',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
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

    /** @return HasMany<FormationLesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(FormationLesson::class)->orderBy('sort_order');
    }
}
