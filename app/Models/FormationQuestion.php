<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormationQuestion extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['formation_module_id', 'user_id', 'title', 'body', 'ai_answer', 'ai_answered_at', 'is_resolved', 'is_hidden'];

    protected function casts(): array
    {
        return [
            'ai_answered_at' => 'datetime',
            'is_resolved' => 'boolean',
            'is_hidden' => 'boolean',
        ];
    }

    public function hasTrainerReply(): bool
    {
        $this->loadMissing(['module.formation', 'replies.user']);
        $trainerId = (string) ($this->module?->formation?->user_id ?? '');

        return $this->replies->contains(
            fn (FormationQuestionReply $reply): bool => ((string) $reply->user_id === $trainerId && $trainerId !== '')
                || (bool) $reply->user?->canAccessTrainerDashboard(),
        );
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(FormationQuestionReply::class)->where('is_hidden', false)->oldest();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class, 'formation_question_id');
    }
}
