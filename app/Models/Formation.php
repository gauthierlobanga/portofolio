<?php

namespace App\Models;

use App\Concerns\HasLocalizedContent;
use App\Support\ExternalUrl;
use App\Traits\HasComments;
use Database\Factories\FormationFactory;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Scout\Attributes\SearchUsingFullText;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;
use Spatie\Feed\Feedable;
use Spatie\Feed\FeedItem;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\File;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;
use Spatie\Tags\HasTags;

/**
 * @use HasFactory<FormationFactory>
 *
 * @property-read User|null $user
 */
class Formation extends Model implements Feedable, HasMedia, HasRichContent, Sitemapable
{
    use HasComments, HasUuids;

    /** @use HasFactory<FormationFactory> */
    use HasFactory;

    use HasLocalizedContent;
    use HasTags, InteractsWithMedia, Searchable, SoftDeletes;
    use InteractsWithRichContent;

    public function currentPrice(): float
    {
        $price = (float) ($this->price ?? 0);
        $promotion = $this->promotional_price;

        if ($promotion === null || (float) $promotion < 0 || (float) $promotion >= $price
            || ($this->promotion_starts_at !== null && $this->promotion_starts_at->isFuture())
            || ($this->promotion_ends_at !== null && $this->promotion_ends_at->isPast())) {
            return $price;
        }

        return (float) $promotion;
    }

    /**
     * Indique que les clés primaires sont de type string (UUID)
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indique que les clés primaires ne sont pas auto-incrémentées
     *
     * @var bool
     */
    public $incrementing = false;

    protected $fillable = [
        'title',
        'slug',
        'subtitle',
        'excerpt',
        'content',
        'location',
        'delivery_mode',
        'status',
        'niveau',
        'is_active',
        'start_date',
        'end_date',
        'published_at',
        'meta',
        'meta_title',
        'meta_description',
        'sort_order',
        'formation_category_id',
        'user_id',
        'views_count',
        'duration',
        'price',
        'promotional_price',
        'promotion_starts_at',
        'promotion_ends_at',
        'currency',
        'capacity',
        'registration_deadline',
        'requires_registration_approval',
        'requires_admission_test',
        'admission_assessment_id',
        'online_url',
        'payment_instructions',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'published_at' => 'datetime',
        'meta' => 'array',
        'excerpt' => 'array',
        'content' => 'array',
        'price' => 'decimal:2',
        'promotional_price' => 'decimal:2',
        'promotion_starts_at' => 'datetime',
        'promotion_ends_at' => 'datetime',
        'capacity' => 'integer',
        'registration_deadline' => 'date',
        'requires_registration_approval' => 'boolean',
        'requires_admission_test' => 'boolean',
    ];

    public function setUpRichContent(): void
    {
        $this->registerRichContent('content')
            ->fileAttachmentsDisk('media');

        $this->registerRichContent('excerpt')
            ->fileAttachmentsDisk('media');
    }

    /**
     * Define the columns used by Scout's database search engine.
     *
     * @return array<string, mixed>
     */
    #[SearchUsingFullText(['title', 'subtitle', 'excerpt', 'content', 'location', 'niveau'])]
    #[SearchUsingPrefix(['slug'])]
    public function toSearchableArray(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'subtitle' => $this->subtitle,
            'excerpt' => $this->getRawOriginal('excerpt'),
            'content' => $this->getRawOriginal('content'),
            'location' => $this->location,
            'niveau' => $this->niveau,
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Convertit un article en élément de flux.
     */
    public function toFeedItem(): FeedItem
    {
        return FeedItem::create()
            ->id($this->id)
            ->title($this->title)
            ->summary($this->getPlainTextContent(200) ?: $this->title)
            ->updated($this->updated_at)
            ->link(route('formations.show', $this->slug)) // Votre route de détail
            ->authorName($this->user->name ?? 'Gauthier Lobanga')
            ->authorEmail($this->user->email ?? 'gauthierlobanga914@gmail.com');
    }

    /**
     * Méthode statique qui retourne les éléments du flux.
     */
    /**
     * @return Collection<int, self>
     */
    public static function getFeedItems(): Collection
    {
        return self::published()
            ->latest('published_at')
            ->take(20) // Limite pour éviter les flux trop volumineux
            ->get();
    }

    /** @return Url|string|array<string, mixed> */
    public function toSitemapTag(): Url|string|array
    {
        return Url::create(route('formations.show', $this->slug))
            ->setLastModificationDate($this->updated_at)
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
            ->setPriority(0.8);
    }

    // --------------------------------------------------------------
    // Boot
    // --------------------------------------------------------------
    protected static function booted(): void
    {
        static::creating(function (Formation $formation): void {
            if (empty($formation->slug)) {
                $formation->slug = Str::slug($formation->title ?: 'formation');
            }
        });

        static::updating(function (Formation $formation): void {
            if ($formation->isDirty('title') && empty($formation->slug)) {
                $formation->slug = Str::slug($formation->title ?: 'formation');
            }
        });

        static::saving(function (Formation $formation): void {
            if (! $formation->requires_admission_test) {
                return;
            }

            $isConfiguredAdmissionAssessment = filled($formation->admission_assessment_id)
                && Assessment::query()
                    ->whereKey($formation->admission_assessment_id)
                    ->where('formation_id', $formation->getKey())
                    ->whereNull('formation_module_id')
                    ->where('type', 'admission')
                    ->where('is_active', true)
                    ->exists();

            if (! $isConfiguredAdmissionAssessment) {
                throw ValidationException::withMessages([
                    'admission_assessment_id' => 'Sélectionnez un test d’admission actif, rattaché directement à cette formation.',
                ]);
            }
        });
    }

    // --------------------------------------------------------------
    // Scopes
    // --------------------------------------------------------------
    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'planned')
            ->where('is_active', true)
            ->where('start_date', '>', now());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOngoing(Builder $query): Builder
    {
        return $query->where('status', 'ongoing')
            ->where('is_active', true)
            ->where('start_date', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed')
            ->where('is_active', true)
            ->whereNotNull('end_date')
            ->where('end_date', '<', now());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForCategory(Builder $query, string $categoryId): Builder
    {
        return $query->where('formation_category_id', $categoryId);
    }

    // --------------------------------------------------------------
    // Relations
    // --------------------------------------------------------------
    /** @return BelongsTo<FormationCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FormationCategory::class, 'formation_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<FormationRegistration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(FormationRegistration::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'formation_bookmarks', 'formation_id', 'user_id')
            ->withTimestamps();
    }

    public function isBookmarkedBy(?User $user): bool
    {
        return $user !== null
            && $this->bookmarkedBy()->where('users.id', $user->getKey())->exists();
    }

    /** @return HasMany<FormationModule, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(FormationModule::class)->orderBy('sort_order');
    }

    /** @return HasMany<FormationChapter, $this> */
    public function chapters(): HasMany
    {
        return $this->hasMany(FormationChapter::class)->orderBy('sort_order');
    }

    /** @return HasManyThrough<ModuleProject, FormationModule, $this> */
    public function projects(): HasManyThrough
    {
        return $this->hasManyThrough(ModuleProject::class, FormationModule::class);
    }

    /** @return HasMany<Assessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'formation_id');
    }

    /** @return BelongsTo<Assessment, $this> */
    public function admissionAssessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'admission_assessment_id');
    }

    public function hasPassedAdmissionTest(?User $user): bool
    {
        if (! $this->requires_admission_test) {
            return true;
        }

        if (! $user || blank($this->admission_assessment_id)) {
            return false;
        }

        return UserAssessmentAttempt::query()
            ->where('assessment_id', $this->admission_assessment_id)
            ->whereBelongsTo($user, 'user')
            ->where('status', 'graded')
            ->where('passed', true)
            ->whereHas('assessment', fn ($query) => $query
                ->where('formation_id', $this->getKey())
                ->whereNull('formation_module_id')
                ->where('type', 'admission'))
            ->exists();
    }

    /** @return HasManyThrough<Assessment, FormationModule, $this> */
    public function moduleAssessments(): HasManyThrough
    {
        return $this->hasManyThrough(Assessment::class, FormationModule::class);
    }

    /** @return array<string, string> */
    public static function deliveryModes(): array
    {
        return [
            'online' => 'En ligne',
            'in_person' => 'En présentiel',
            'hybrid' => 'Hybride',
        ];
    }

    /** @return array<string, string> */
    public static function currencyOptions(?string $currentCurrency = null): array
    {
        $options = [
            'USD' => 'USD ($)',
            'CDF' => 'CDF (FC)',
        ];

        $currentCurrency = strtoupper(trim((string) $currentCurrency));

        if ($currentCurrency !== '' && ! array_key_exists($currentCurrency, $options)) {
            $options[$currentCurrency] = "{$currentCurrency} (historique)";
        }

        return $options;
    }

    public function getDeliveryModeLabelAttribute(): string
    {
        return self::deliveryModes()[$this->delivery_mode] ?? 'Non précisé';
    }

    public function acceptsRegistrations(): bool
    {
        if (! $this->is_active || $this->status === 'completed') {
            return false;
        }

        return ! $this->registration_deadline
            || $this->registration_deadline->isToday()
            || $this->registration_deadline->isFuture();
    }

    public function registrationSeatsTaken(): int
    {
        return $this->registrations()
            ->activeForCapacity()
            ->count();
    }

    public function availableRegistrationSeats(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->registrationSeatsTaken());
    }

    public function hasOnlineAccess(): bool
    {
        return in_array($this->delivery_mode, ['online', 'hybrid'], true);
    }

    public function safeOnlineUrl(): ?string
    {
        return ExternalUrl::forHttp($this->online_url);
    }

    public function canAccessLearningContent(?User $user): bool
    {
        if (! $user || ! $user->hasVerifiedEmail()) {
            return false;
        }

        if ($user->hasActivePremiumSubscription()) {
            return true;
        }

        return $this->hasPassedAdmissionTest($user)
            && $this->registrations()
                ->whereBelongsTo($user, 'user')
                ->withActiveAccess()
                ->exists();
    }

    public function canAccessModuleContent(FormationModule $module, ?User $user): bool
    {
        if ($module->formation_id !== $this->getKey() || ! $module->is_active) {
            return false;
        }

        if (! $this->canAccessLearningContent($user)) {
            return false;
        }

        if ($user?->hasActivePremiumSubscription()) {
            return true;
        }

        if ((float) ($this->price ?? 0) > 0 || ! $module->is_paid) {
            return true;
        }

        return $module->purchases()
            ->whereBelongsTo($user, 'user')
            ->where('status', FormationModulePurchase::STATUS_PAID)
            ->exists();
    }

    // --------------------------------------------------------------
    // Media
    // --------------------------------------------------------------
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')
            ->singleFile()
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('gallery')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('videos')
            ->useDisk('local')
            ->acceptsFile(function (File $file) {
                // Accepte tout fichier dont le type MIME commence par "video/"
                return str_starts_with($file->mimeType, 'video/');
            });

        $this->addMediaCollection('documents')
            ->useDisk('local')
            ->acceptsMimeTypes(['application/pdf']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('cover', 'gallery')
            ->width(150)
            ->height(150)
            ->fit(Fit::Crop, 150, 150)
            ->format('webp')
            ->quality(85)
            ->sharpen(10);

        $this->addMediaConversion('card')
            ->performOnCollections('cover', 'gallery')
            ->width(400)
            ->height(300)
            ->fit(Fit::Crop, 400, 300)
            ->format('webp')
            ->quality(90)
            ->sharpen(10);

        $this->addMediaConversion('large')
            ->performOnCollections('cover', 'gallery')
            ->width(1200)
            ->height(800)
            ->fit(Fit::Contain, 1200, 800)
            ->format('webp')
            ->quality(90)
            ->sharpen(10);
    }

    /**
     * Récupère la vidéo associée à un chapitre ou une leçon.
     */
    public function getVideoForTarget(string $targetId): ?Media
    {
        return $this->getMedia('videos')->first(
            fn (Media $media) => $media->getCustomProperty('target_id') === $targetId
        );
    }

    // --------------------------------------------------------------
    // Accesseurs
    // --------------------------------------------------------------
    /** @return Attribute<non-falsy-string|null, never> */
    public function coverUrl(): Attribute
    {
        return Attribute::get(fn () => $this->getFirstMediaUrl('cover', 'card') ?: null);
    }

    /** @return Attribute<non-falsy-string|null, never> */
    public function thumbUrl(): Attribute
    {
        return Attribute::get(fn () => $this->getFirstMediaUrl('cover', 'thumb') ?: null);
    }

    /** @return Attribute<non-falsy-string|null, never> */
    public function largeUrl(): Attribute
    {
        return Attribute::get(fn () => $this->getFirstMediaUrl('cover', 'large') ?: null);
    }

    /** @return Attribute<list<string>, never> */
    public function galleryUrls(): Attribute
    {
        return Attribute::get(function (): array {
            return array_values(
                $this->getMedia('gallery')
                    ->map(static fn (Media $media): string => $media->getUrl('card'))
                    ->all(),
            );
        });
    }

    // --------------------------------------------------------------
    // Méthodes utilitaires
    // --------------------------------------------------------------
    public function getPlainTextContent(int $limit = 200): string
    {
        $content = $this->content;
        if (is_array($content)) {
            $text = $this->extractTextFromTiptap($content);
        } else {
            $text = strip_tags((string) $content);
        }

        return Str::limit($text, $limit);
    }

    public function getPlainTextExcerpt(int $limit = 200): string
    {
        $excerpt = $this->excerpt;
        if (is_array($excerpt)) {
            $text = $this->extractTextFromTiptap($excerpt);
        } else {
            $text = strip_tags((string) $excerpt);
        }

        return Str::limit($text, $limit);
    }

    public function setContentAttribute(mixed $value): void
    {
        if (is_null($value) || $value === '') {
            $value = ['type' => 'doc', 'content' => []];
        }
        if (is_string($value)) {
            $value = ['type' => 'doc', 'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $value]]],
            ]];
        }

        $this->attributes['content'] = json_encode($value);
    }

    public function setExcerptAttribute(mixed $value): void
    {
        if (is_null($value) || $value === '') {
            $value = ['type' => 'doc', 'content' => []];
        }
        if (is_string($value)) {
            $value = ['type' => 'doc', 'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $value]]],
            ]];
        }

        $this->attributes['excerpt'] = json_encode($value);
    }

    /** @return Attribute<non-falsy-string|null, never> */
    public function duration(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->start_date) {
                return null;
            }
            $end = $this->end_date ?? now();

            return $this->start_date->format('d/m/Y').' - '.$end->format('d/m/Y');
        });
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function extractTextFromTiptap(array $node): string
    {
        $text = '';
        if (isset($node['text'])) {
            $text .= $node['text'];
        }
        if (isset($node['content'])) {
            foreach ($node['content'] as $child) {
                $text .= $this->extractTextFromTiptap($child);
            }
        }

        return $text;
    }

    public function chaptersCount(): int
    {
        $content = $this->content;
        if (! is_array($content)) {
            return 0;
        }
        $nodes = $content['content'] ?? [];

        return count(array_filter(
            $nodes,
            fn ($node) => ($node['type'] ?? '') === 'heading' && ($node['attrs']['level'] ?? 0) === 2
        ));
    }
}
