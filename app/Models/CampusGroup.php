<?php

namespace App\Models;

use Database\Factories\CampusGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class CampusGroup extends Model
{
    /** @use HasFactory<CampusGroupFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids;

    protected $fillable = ['created_by', 'name', 'description', 'avatar_path', 'cover_path', 'starts_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'campus_group_members')
            ->withPivot(['status', 'joined_at'])
            ->withTimestamps();
    }

    public function avatarUrl(): ?string
    {
        return filled($this->avatar_path) ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function coverUrl(): ?string
    {
        return filled($this->cover_path) ? Storage::disk('public')->url($this->cover_path) : null;
    }
}
