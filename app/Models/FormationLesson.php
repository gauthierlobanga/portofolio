<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormationLesson extends Model
{
    use HasUuids;

    protected $fillable = [
        'formation_chapter_id',
        'formation_module_id',
        'title',
        'slug',
        'summary',
        'content',
        'video_url',
        'duration_seconds',
        'transcript_path',
        'subtitle_path',
        'download_urls',
        'is_preview',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'download_urls' => 'array',
            'is_preview' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(FormationChapter::class, 'formation_chapter_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(FormationLessonProgress::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(FormationLessonBookmark::class);
    }
}
