<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Représente le suivi et la progression d'un utilisateur sur un module spécifique.
 *
 * @property int $id
 * @property string $user_id
 * @property string $formation_module_id
 * @property string $status
 * @property Carbon|null $completed_at
 * @property-read User $user
 * @property-read FormationModule $module
 */
class UserModuleProgress extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'formation_module_id',
        'status',
        'started_at',
        'score',
        'completed_at',
        'last_accessed_at',
        'last_accessed_project_id',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'started_at' => 'datetime',
        'score' => 'decimal:2',
        'last_accessed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(FormationModule::class, 'formation_module_id');
    }

    public function lastAccessedProject(): BelongsTo
    {
        return $this->belongsTo(ModuleProject::class, 'last_accessed_project_id');
    }
}
