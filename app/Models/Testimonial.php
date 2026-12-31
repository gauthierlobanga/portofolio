<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use App\Support\ExternalUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Testimonial extends Model implements HasMedia
{
    use HasFactory, HasLocalizedContent, HasUuids, InteractsWithMedia, SoftDeletes;

    /**
     * Indique que les clés primaires sont de type string (UUID)
     */
    protected $keyType = 'string';

    /**
     * Indique que les clés primaires ne sont pas auto-incrémentées
     */
    public $incrementing = false;

    protected $fillable = [
        'name', 'role', 'type', 'company', 'content', 'is_active',
        'profile_url', 'video_url', 'impact_metric', 'rating', 'platform',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ========== MEDIA COLLECTIONS ==========

    /**
     * registerMediaCollections.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('company_logo')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml']);
    }

    // ========== MEDIA CONVERSIONS ==========

    /**
     * registerMediaConversions.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        // Miniature (150x150) – pour les listes, aperçus
        $this->addMediaConversion('thumb')
            ->performOnCollections('photo')
            ->width(150)
            ->height(150)
            ->fit(Fit::Crop, 150, 150)
            ->format('webp')
            ->quality(90)
            ->sharpen(10)
            ->optimize();

        // Photo principale (400x400) – pour la page témoignage, carte détaillée
        // Le nom 'webp' est conservé pour compatibilité avec l'accessor
        $this->addMediaConversion('webp')
            ->performOnCollections('photo')
            ->width(400)
            ->height(400)
            ->fit(Fit::Crop, 400, 400)
            ->format('webp')
            ->quality(90)
            ->sharpen(10)
            ->optimize();
    }

    // ========== SCOPES ==========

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
        return $query->orderBy('created_at', 'desc');
    }

    // ========== ACCESSORS ==========

    /**
     * getPhotoUrlAttribute.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('photo', 'webp') ?: $this->getFirstMediaUrl('photo');
    }

    /**
     * getPhotoThumbUrlAttribute.
     */
    public function getPhotoThumbUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('photo', 'thumb');
    }

    /**
     * getFullNameAttribute.
     */
    public function getFullNameAttribute(): string
    {
        return $this->name.($this->role ? ' ('.$this->role.')' : '');
    }

    public function safeVideoUrl(): ?string
    {
        return ExternalUrl::forHttp($this->video_url);
    }

    public function safeProfileUrl(): ?string
    {
        return ExternalUrl::forHttp($this->profile_url);
    }

    public function companyLogoUrl(): ?string
    {
        return $this->getFirstMediaUrl('company_logo') ?: null;
    }

    /**
     * getExcerptAttribute.
     */
    public function getExcerptAttribute(): string
    {
        return Str::limit($this->content, 150);
    }
}
