<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class Faq extends Model
{
    use HasFactory, HasLocalizedContent, HasUuids, SoftDeletes;

    protected $fillable = ['question', 'answer', 'is_active', 'sort_order'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // Scopes
    /**
     * scopeActive.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * scopeOrdered.

     *

     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('question');
    }

    // Accessors
    /**
     * getFormattedQuestionAttribute.
     */
    public function getFormattedQuestionAttribute(): string
    {
        return ucfirst((string) $this->localized('question'));
    }

    /**
     * getFormattedAnswerAttribute.
     */
    public function getFormattedAnswerAttribute(): string
    {
        $answer = (string) $this->localized('answer');

        if (preg_match('/<\s*[a-z][^>]*>/i', $answer) === 1) {
            $config = (new HtmlSanitizerConfig)->allowSafeElements();

            return (new HtmlSanitizer($config))->sanitize($answer);
        }

        return nl2br(e($answer));
    }
}
