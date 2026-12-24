<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusGroupInvitation extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'campus_group_id',
        'created_by',
        'invited_user_id',
        'token_hash',
        'expires_at',
        'max_uses',
        'uses_count',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'max_uses' => 'integer',
            'uses_count' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CampusGroup::class, 'campus_group_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invitedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_user_id');
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at?->isFuture() === true
            && $this->uses_count < $this->max_uses;
    }
}
