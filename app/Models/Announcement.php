<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids;

    /**
     * Indique que les clés primaires sont de type string (UUID)
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indique que les clés primaires ne sont pas auto-incrémentées
     *
     * @var bool
     */
    public $incrementing = false;

    protected $table = 'announcements';

    protected $fillable = [
        'target_audience',
        'type',
        'event_type',
        'event_format',
        'event_location',
        'event_starts_at',
        'event_ends_at',
        'requires_paid_registration',
        'price',
        'currency',
        'payment_instructions',
        'formation_id',
        'title',
        'message',
        'action_url',
        'action_text',
        'starts_at',
        'ends_at',
        'notifications_dispatched_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'notifications_dispatched_at' => 'datetime',
            'is_active' => 'boolean',
            'requires_paid_registration' => 'boolean',
            'price' => 'decimal:2',
        ];
    }

    public static function eventTypes(): array
    {
        return [
            'mentorat' => 'Mentorat',
            'atelier' => 'Atelier pratique',
            'visioconference' => 'Formation en visioconférence',
            'presentation' => 'Présentation',
            'formation_speciale' => 'Formation spéciale',
        ];
    }

    public static function eventFormats(): array
    {
        return [
            'in_person' => 'En présentiel',
            'online' => 'En visioconférence',
            'hybrid' => 'Hybride',
        ];
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(AnnouncementRegistration::class);
    }

    public function registrationFor(User $user): ?AnnouncementRegistration
    {
        return $this->registrations()
            ->where(function (Builder $query) use ($user): void {
                $query->where('user_id', $user->getKey())
                    ->orWhereRaw('LOWER(email) = ?', [mb_strtolower(trim($user->email))]);
            })
            ->latest('created_at')
            ->first();
    }

    public function registrationLinks(): HasMany
    {
        return $this->hasMany(AnnouncementRegistrationLink::class);
    }

    public function isVisibleTo(User $user): bool
    {
        return match ($this->target_audience) {
            'all' => true,
            'vendors' => $user->canAccessTrainerDashboard(),
            'buyers' => $user->hasActiveFormationRegistration(),
            default => false,
        };
    }

    public function acceptsRegistrations(): bool
    {
        return $this->is_active
            && ! $this->starts_at?->isFuture()
            && ! $this->ends_at?->isPast()
            && ! $this->event_starts_at?->isPast();
    }

    /**
     * scopeActive.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            });
    }

    /**
     * scopeForVendors.
     */
    public function scopeForVendors(Builder $query): Builder
    {
        return $query->whereIn('target_audience', ['all', 'vendors']);
    }

    /**
     * scopeForBuyers.
     */
    public function scopeForBuyers(Builder $query): Builder
    {
        return $query->whereIn('target_audience', ['all', 'buyers']);
    }
}
