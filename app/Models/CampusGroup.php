<?php

namespace App\Models;

use Database\Factories\CampusGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class CampusGroup extends Model
{
    /** @use HasFactory<CampusGroupFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids;

    protected $fillable = ['created_by', 'name', 'description', 'avatar_path', 'cover_path', 'starts_at', 'is_active', 'visibility', 'join_policy'];

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    public const JOIN_POLICY_OPEN = 'open';

    public const JOIN_POLICY_APPROVAL = 'approval';

    /** @return array<string, string> */
    public static function visibilityOptions(): array
    {
        return [
            self::VISIBILITY_PUBLIC => __('Visible par les étudiants Campus'),
            self::VISIBILITY_PRIVATE => __('Privé · membres uniquement'),
        ];
    }

    /** @return array<string, string> */
    public static function joinPolicyOptions(): array
    {
        return [
            self::JOIN_POLICY_OPEN => __('Adhésion immédiate'),
            self::JOIN_POLICY_APPROVAL => __('Validation par un responsable'),
        ];
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (): bool => Cache::forget('home_public_campus_groups'));
        static::deleted(fn (): bool => Cache::forget('home_public_campus_groups'));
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

    public function activeMembers(): BelongsToMany
    {
        return $this->members()->wherePivot('status', 'active');
    }

    public function pendingMembers(): BelongsToMany
    {
        return $this->members()->wherePivot('status', 'pending');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(CommunityPost::class, 'campus_group_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(CampusGroupUpdate::class, 'campus_group_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(CampusGroupInvitation::class, 'campus_group_id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(CampusGroupResource::class, 'campus_group_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(CampusGroupActivityLog::class, 'campus_group_id');
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(CampusCohort::class, 'campus_group_id');
    }

    public function academicSessions(): HasMany
    {
        return $this->hasMany(CampusAcademicSession::class, 'campus_group_id');
    }

    public function canManage(User $user): bool
    {
        return (string) $this->created_by === (string) $user->getKey()
            || $user->canAccessTrainerDashboard();
    }

    public function hasActiveMember(User $user): bool
    {
        return $this->members()
            ->whereKey($user->getKey())
            ->wherePivot('status', 'active')
            ->exists();
    }

    public function canBeViewedBy(?User $user): bool
    {
        if ($user && $this->canManage($user)) {
            return true;
        }

        if ($user && $this->hasActiveMember($user)) {
            return true;
        }

        return $this->visibility === self::VISIBILITY_PUBLIC && $this->is_active;
    }

    public function avatarUrl(): ?string
    {
        return filled($this->avatar_path)
            ? route('campus.groups.assets', ['group' => $this->getKey(), 'asset' => 'avatar'])
            : null;
    }

    public function coverUrl(): ?string
    {
        return filled($this->cover_path)
            ? route('campus.groups.assets', ['group' => $this->getKey(), 'asset' => 'cover'])
            : null;
    }
}
