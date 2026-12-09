<?php

namespace App\Models;

use Database\Factories\CampusProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampusProject extends Model
{
    /** @use HasFactory<CampusProjectFactory> */
    use HasFactory, \Illuminate\Database\Eloquent\Concerns\HasUuids;

    protected $fillable = [
        'user_id',
        'academic_supervisor_id',
        'technical_supervisor_id',
        'title',
        'abstract',
        'phase',
        'status',
        'milestones',
        'defense_at',
        'similarity_percent',
        'submission_url',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'milestones' => 'array',
            'defense_at' => 'datetime',
            'similarity_percent' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function academicSupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'academic_supervisor_id');
    }

    public function technicalSupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technical_supervisor_id');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(CampusMeeting::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(CampusJournalEntry::class);
    }

    public function progressPercentage(): int
    {
        $milestones = collect($this->milestones ?? []);

        if ($milestones->isEmpty()) {
            return 0;
        }

        return (int) round($milestones->filter(fn (array $milestone): bool => ($milestone['completed'] ?? false) === true)->count() / $milestones->count() * 100);
    }
}
