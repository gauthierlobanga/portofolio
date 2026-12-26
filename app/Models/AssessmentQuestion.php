<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $type
 * @property int $points
 * @property string|null $accepted_answers
 */
class AssessmentQuestion extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids;

    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';

    public const TYPE_TEXT = 'text';

    public const TYPE_CODE_EDITOR = 'code_editor';

    protected static array $typeAliases = [
        'qcm' => self::TYPE_MULTIPLE_CHOICE,
        'code' => self::TYPE_CODE_EDITOR,
    ];

    protected $fillable = [
        'assessment_id',
        'question_text',
        'type',
        'allows_multiple_answers',
        'allows_justification',
        'requires_justification',
        'points',
        'sort_order',
        'accepted_answers',
        'code_test_input',
        'expected_output',
        'skill',
        'difficulty',
        'objective',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'allows_multiple_answers' => 'boolean',
            'allows_justification' => 'boolean',
            'requires_justification' => 'boolean',
            'weight' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $question): void {
            if (! $question->allows_justification) {
                $question->requires_justification = false;
            }

            if (! in_array($question->type, [self::TYPE_MULTIPLE_CHOICE, 'qcm'], true)) {
                $question->allows_multiple_answers = false;
            }
        });
    }

    /** @return BelongsTo<Assessment, $this> */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function setTypeAttribute(string $value): void
    {
        $this->attributes['type'] = self::$typeAliases[$value] ?? $value;
    }

    /** @return HasMany<AssessmentOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(AssessmentOption::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
