<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningReleaseStep extends Model
{
    use HasUuids;

    protected $fillable = [
        'position',
        'target',
        'route_path',
        'title',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<LearningRelease, $this> */
    public function release(): BelongsTo
    {
        return $this->belongsTo(LearningRelease::class, 'learning_release_id');
    }

    public function safeRoutePath(): ?string
    {
        if (! is_string($this->route_path) || ! str_starts_with($this->route_path, '/')) {
            return null;
        }

        if (str_starts_with($this->route_path, '//') || str_contains($this->route_path, '\\')) {
            return null;
        }

        return filter_var($this->route_path, FILTER_VALIDATE_URL) === false
            ? $this->route_path
            : null;
    }
}
