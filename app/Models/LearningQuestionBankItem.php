<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningQuestionBankItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'learning_question_bank_id',
        'assessment_question_id',
        'skill',
        'difficulty',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'integer',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(LearningQuestionBank::class, 'learning_question_bank_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'assessment_question_id');
    }
}
