<?php

namespace App\Models;

use Database\Factories\AnnouncementRegistrationLinkFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncementRegistrationLink extends Model
{
    /** @use HasFactory<AnnouncementRegistrationLinkFactory> */
    use HasFactory, HasUuids;

    protected $table = 'announcement_registration_links';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'announcement_id',
        'token_hash',
        'expires_at',
        'used_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function statusLabel(): string
    {
        if ($this->used_at !== null) {
            return 'Utilisé';
        }

        return $this->expires_at->isPast() ? 'Expiré' : 'Actif';
    }

    public function canBeRevoked(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
