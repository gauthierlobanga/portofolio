<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\ValidationException;
use Laravel\Scout\Attributes\SearchUsingFullText;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Représente un module pédagogique appartenant à une formation.
 *
 * @property string $id
 * @property string $formation_id
 * @property string $title
 * @property string|null $slug
 * @property string|null $description
 * @property int $sort_order
 * @property array<int, mixed>|null $objectives
 * @property-read Formation $formation
 * @property-read Collection|ModuleProject[] $projects
 * @property-read Collection|UserModuleProgress[] $userProgress
 */
class FormationModule extends Model implements HasMedia
{
    use HasFactory, HasLocalizedContent, HasUuids, InteractsWithMedia, Searchable;

    public const VIDEO_MIME_TYPES = ['video/mp4', 'video/webm', 'video/ogg'];

    protected $fillable = [
        'formation_id',
        'title',
        'slug',
        'description',
        'sort_order',
        'is_active',
        'is_paid',
        'price',
        'prerequisite_module_id',
        'objectives',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_paid' => 'boolean',
            'price' => 'decimal:2',
            'objectives' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Always eager-load these relationships to avoid lazy-loading when the app
     * disables it globally. This prevents LazyLoadingViolationException when
     * templates or other code access $module->projects without explicitly
     * eager-loading them.
     *
     * Note: If performance becomes a concern, consider removing this and
     * eager-loading 'projects' only where needed (e.g., with('projects')).
     */
    protected $with = ['projects'];

    /**
     * Define the lesson fields available to Scout's database search engine.
     *
     * @return array<string, mixed>
     */
    #[SearchUsingFullText(['title', 'description'])]
    #[SearchUsingPrefix(['slug'])]
    public function toSearchableArray(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_active;
    }

    protected static function booted(): void
    {
        static::saving(function (FormationModule $module): void {
            if ($module->is_paid && ((float) ($module->price ?? 0)) <= 0) {
                throw ValidationException::withMessages([
                    'price' => 'Un module payant doit avoir un prix supérieur à zéro.',
                ]);
            }

            if (! $module->is_paid) {
                $module->price = null;
            }

            $prerequisiteModuleId = (string) ($module->prerequisite_module_id ?? '');
            $visitedModuleIds = [];

            while ($prerequisiteModuleId !== '') {
                if ($module->getKey() !== null && $prerequisiteModuleId === (string) $module->getKey()) {
                    throw ValidationException::withMessages([
                        'prerequisite_module_id' => 'Un module ne peut pas être son propre prérequis.',
                    ]);
                }

                if (isset($visitedModuleIds[$prerequisiteModuleId])) {
                    throw ValidationException::withMessages([
                        'prerequisite_module_id' => 'Les prérequis de modules ne peuvent pas former une boucle.',
                    ]);
                }

                $visitedModuleIds[$prerequisiteModuleId] = true;
                $prerequisite = static::query()->find($prerequisiteModuleId);

                if (! $prerequisite || $prerequisite->formation_id !== $module->formation_id) {
                    throw ValidationException::withMessages([
                        'prerequisite_module_id' => 'Le prérequis doit appartenir à la même formation.',
                    ]);
                }

                $prerequisiteModuleId = (string) ($prerequisite->prerequisite_module_id ?? '');
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('videos')
            ->singleFile()
            ->useDisk('local')
            ->acceptsMimeTypes(self::VIDEO_MIME_TYPES);
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function prerequisiteModule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'prerequisite_module_id');
    }

    /** @param SupportCollection<array-key, mixed>|null $completedModuleIds */
    public function prerequisitesSatisfiedFor(string $userId, ?SupportCollection $completedModuleIds = null): bool
    {
        if (! $this->prerequisite_module_id) {
            return true;
        }

        $prerequisite = $this->relationLoaded('prerequisiteModule')
            ? $this->getRelation('prerequisiteModule')
            : $this->prerequisiteModule()->first();

        if (! $prerequisite || $prerequisite->formation_id !== $this->formation_id) {
            return false;
        }

        if (! $prerequisite->is_active) {
            return true;
        }

        if ($completedModuleIds !== null) {
            return $completedModuleIds->has((string) $prerequisite->getKey());
        }

        return $prerequisite->userProgress()
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->exists();
    }

    public function dependentModules(): HasMany
    {
        return $this->hasMany(self::class, 'prerequisite_module_id');
    }

    /** @return HasMany<ModuleProject, $this> */
    public function projects(): HasMany
    {
        return $this->hasMany(ModuleProject::class);
    }

    public function userProgress(): HasMany
    {
        return $this->hasMany(UserModuleProgress::class);
    }

    /** @return HasMany<Assessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'formation_module_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(FormationModulePurchase::class, 'formation_module_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'formation_module_skill')->withTimestamps();
    }

    /** @return HasMany<FormationChapter, $this> */
    public function chapters(): HasMany
    {
        return $this->hasMany(FormationChapter::class)->orderBy('sort_order');
    }
}
