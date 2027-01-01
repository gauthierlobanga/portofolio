<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CampusGroupConversation extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'campus_group_id',
        'participant_one_id',
        'participant_two_id',
        'last_message_at',
        'ephemeral_ttl_seconds',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ephemeral_ttl_seconds' => 'integer',
            'last_message_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CampusGroup::class, 'campus_group_id');
    }

    public function participantOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_one_id');
    }

    public function participantTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_two_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CampusGroupMessage::class, 'campus_group_conversation_id');
    }

    /** @return HasOne<CampusGroupMessage, $this> */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(CampusGroupMessage::class, 'campus_group_conversation_id')->latestOfMany('created_at');
    }

    /** @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeForParticipant(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $participantQuery) use ($user): void {
            $participantQuery
                ->where('participant_one_id', $user->getKey())
                ->orWhere('participant_two_id', $user->getKey());
        });
    }

    public function otherParticipant(User $user): ?User
    {
        if ((string) $this->participant_one_id === (string) $user->getKey()) {
            return $this->participantTwo;
        }

        if ((string) $this->participant_two_id === (string) $user->getKey()) {
            return $this->participantOne;
        }

        return null;
    }

    public function isAccessibleBy(User $user): bool
    {
        if (! $user->is_active
            || ! $user->hasVerifiedEmail()
            || ! in_array((string) $user->getKey(), [(string) $this->participant_one_id, (string) $this->participant_two_id], true)) {
            return false;
        }

        $group = $this->group;
        $participantOne = $this->participantOne;
        $participantTwo = $this->participantTwo;

        return $group !== null
            && $participantOne instanceof User
            && $participantTwo instanceof User
            && $participantOne->is_active
            && $participantOne->hasVerifiedEmail()
            && $participantTwo->is_active
            && $participantTwo->hasVerifiedEmail()
            && $group->hasActiveMember($user)
            && $group->hasActiveMember($participantOne)
            && $group->hasActiveMember($participantTwo);
    }
}
