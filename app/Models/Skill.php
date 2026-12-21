<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Scout\Searchable;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Skill extends Model implements HasMedia
{
    /** @use HasFactory<Factory> */
    use HasFactory;

    use HasLocalizedContent;
    use InteractsWithMedia;
    use Searchable;

    protected $fillable = ['name', 'level', 'category', 'skill_category_id', 'logo_url'];

    protected $casts = [
        'level' => 'integer',
    ];

    // --------------------------------------------------------------
    // Relations
    // --------------------------------------------------------------
    /** @return BelongsTo<SkillCategory, $this> */
    public function categorySkill(): BelongsTo
    {
        return $this->belongsTo(SkillCategory::class, 'skill_category_id');
    }

    /** @return BelongsToMany<FormationModule, $this> */
    public function formationModules(): BelongsToMany
    {
        return $this->belongsToMany(FormationModule::class, 'formation_module_skill')->withTimestamps();
    }

    /** @return BelongsToMany<Project, $this> */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }

    /** @return BelongsToMany<Certification, $this> */
    public function certifications(): BelongsToMany
    {
        return $this->belongsToMany(Certification::class)->withTimestamps();
    }

    // --------------------------------------------------------------
    // Accesseurs / Mutateurs utiles
    // --------------------------------------------------------------
    /** @return Attribute<string|null, never> */
    public function icon(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                $localIcon = $this->getFirstMediaUrl('icon');

                if ($localIcon !== '') {
                    return $localIcon;
                }

                return $this->sanitizedLogoUrl();
            },
        );
    }

    public function sanitizedLogoUrl(): ?string
    {
        if (! is_string($this->logo_url) || trim($this->logo_url) === '') {
            return null;
        }

        $url = trim($this->logo_url);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['https', 'http'], true) ? $url : null;
    }

    /** @return Attribute<string|null, never> */
    public function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMediaUrl('image') ?: null,
        );
    }

    /** @return Attribute<string, never> */
    public function color(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->categorySkill->color ?? '#6b7280', // gris par défaut
        );
    }

    // --------------------------------------------------------------
    // Media Library
    // --------------------------------------------------------------
    public function registerMediaCollections(): void
    {
        // Icône (SVG ou PNG)
        $this->addMediaCollection('icon')
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['image/png', 'image/webp', 'image/svg+xml'])
            ->withResponsiveImages();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Miniature 150x150
        $this->addMediaConversion('icon')
            ->performOnCollections('icon')
            ->withResponsiveImages()
            ->width(150)
            ->height(150)
            ->fit(Fit::Crop, 150, 150)
            ->format('webp')
            ->quality(90)
            ->sharpen(10)
            ->optimize();

        // Icône miniature 64x64
        $this->addMediaConversion('icon_thumb')
            ->performOnCollections('icon')
            ->width(64)
            ->height(64)
            ->fit(Fit::Crop, 64, 64)
            ->format('webp')
            ->quality(80);
    }

    // --------------------------------------------------------------
    // Laravel Scout
    // --------------------------------------------------------------
    /** @return array<string, string> */
    public function toSearchableArray(): array
    {
        return [
            'name' => $this->name,
            'category' => $this->category,
        ];
    }
}
