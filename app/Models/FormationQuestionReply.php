<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormationQuestionReply extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['formation_question_id', 'user_id', 'body', 'is_best_answer', 'is_hidden'];

    protected function casts(): array
    {
        return ['is_best_answer' => 'boolean', 'is_hidden' => 'boolean'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(FormationQuestion::class, 'formation_question_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function votes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'formation_question_reply_votes')->withTimestamps();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class, 'formation_question_reply_id');
    }
}
