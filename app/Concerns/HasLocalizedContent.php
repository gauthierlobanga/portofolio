<?php

namespace App\Concerns;

use App\Models\LocalizedContentTranslation;
use App\Models\User;
use App\ValueObjects\UserPreferences;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Filament\Forms\Components\RichEditor\RichContentAttribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait HasLocalizedContent
{
    protected static function bootHasLocalizedContent(): void
    {
        static::addGlobalScope('localizedContentTranslations', function (Builder $query): void {
            $query->with('localizedContentTranslations');
        });
    }

    public function initializeHasLocalizedContent(): void
    {
        $this->makeHidden('localizedContentTranslations');
    }

    /**
     * @return MorphMany<LocalizedContentTranslation, $this>
     */
    public function localizedContentTranslations(): MorphMany
    {
        return $this->morphMany(LocalizedContentTranslation::class, 'translatable');
    }

    public function localized(string $attribute, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $allowedAttributes = $this->getLocalizedContentAttributes();

        if (! in_array($attribute, $allowedAttributes, true)) {
            return $this->getAttribute($attribute);
        }

        foreach (array_unique([$locale, app()->getFallbackLocale()]) as $candidateLocale) {
            if (! in_array($candidateLocale, UserPreferences::AVAILABLE_LANGUAGES, true)) {
                continue;
            }

            $translation = $this->translationFor($candidateLocale);
            $value = $translation?->data[$attribute] ?? null;

            if ($translation?->status === LocalizedContentTranslation::STATUS_PUBLISHED
                && $translation->published_at !== null
                && $value !== null
                && $value !== '') {
                return $value;
            }
        }

        return $this->getAttribute($attribute);
    }

    public function renderLocalizedRichContent(string $attribute): string
    {
        if (! $this instanceof HasRichContent) {
            return nl2br(e((string) $this->localized($attribute)));
        }

        $richContentAttribute = $this->getRichContentAttribute($attribute);

        if (! $richContentAttribute instanceof RichContentAttribute) {
            return nl2br(e((string) $this->localized($attribute)));
        }

        $content = $this->localized($attribute);

        if (blank($content)) {
            return '';
        }

        return $richContentAttribute
            ->getRenderer()
            ->content($content)
            ->toHtml();
    }

    public function localizedPlainText(string $attribute, ?int $limit = null): string
    {
        if ($this instanceof HasRichContent
            && $this->getRichContentAttribute($attribute) instanceof RichContentAttribute) {
            $content = $this->localized($attribute);

            if (blank($content)) {
                return '';
            }

            $text = Str::squish($this->getRichContentAttribute($attribute)
                ->getRenderer()
                ->content($content)
                ->toText());

            return $limit === null ? $text : Str::limit($text, $limit, '');
        }

        $value = $this->localized($attribute);
        $text = is_scalar($value) ? Str::squish(strip_tags((string) $value)) : '';

        return $limit === null ? $text : Str::limit($text, $limit, '');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveLocalizedContent(string $locale, array $data, bool $publish = false, ?User $translator = null): LocalizedContentTranslation
    {
        if (! in_array($locale, UserPreferences::AVAILABLE_LANGUAGES, true)) {
            throw ValidationException::withMessages([
                'locale' => __('La langue demandée n’est pas prise en charge.'),
            ]);
        }

        $allowedAttributes = $this->getLocalizedContentAttributes();
        $unsupportedAttributes = array_diff(array_keys($data), $allowedAttributes);

        if ($unsupportedAttributes !== []) {
            throw ValidationException::withMessages([
                'data' => __('Certains champs ne peuvent pas être traduits pour ce contenu.'),
            ]);
        }

        $translation = $this->localizedContentTranslations()->updateOrCreate(
            ['locale' => $locale],
            [
                'data' => Arr::only($data, $allowedAttributes),
                'status' => $publish
                    ? LocalizedContentTranslation::STATUS_PUBLISHED
                    : LocalizedContentTranslation::STATUS_DRAFT,
                'translated_by' => $translator?->getKey(),
                'published_at' => $publish ? now() : null,
            ],
        );

        $this->unsetRelation('localizedContentTranslations');

        return $translation;
    }

    private function translationFor(string $locale): ?LocalizedContentTranslation
    {
        if ($this->relationLoaded('localizedContentTranslations')) {
            return $this->getRelation('localizedContentTranslations')
                ->firstWhere('locale', $locale);
        }

        return $this->localizedContentTranslations()
            ->where('locale', $locale)
            ->first();
    }

    /**
     * @return list<string>
     */
    protected function getLocalizedContentAttributes(): array
    {
        $models = config('localized_content.models', []);
        $attributes = is_array($models) ? ($models[static::class] ?? []) : [];
        $keys = is_array($attributes) ? array_keys($attributes) : [];

        return array_values(array_filter($keys, 'is_string'));
    }
}
