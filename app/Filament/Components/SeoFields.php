<?php

namespace App\Filament\Components;

use App\Support\SeoMetadata;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

class SeoFields
{
    /**
     * @param  string|array<string>  $descriptionSourceFields
     * @return array<int, Hidden|TextInput|Textarea>
     */
    public static function make(
        string $titleSourceField = 'title',
        string|array $descriptionSourceFields = 'excerpt',
        string $legacyTitleSuffix = '',
        int $legacyDescriptionLimit = 160,
        ?Closure $descriptionGenerator = null,
        ?Closure $legacyDescriptionGenerator = null,
    ): array {
        return [
            Hidden::make('seo_meta_title_generated')
                ->dehydrated(false),

            Hidden::make('seo_meta_description_generated')
                ->dehydrated(false),

            TextInput::make('meta_title')
                ->label('Titre SEO')
                ->maxLength(60)
                ->live(onBlur: true)
                ->helperText('Généré automatiquement depuis le titre, modifiable.')
                ->afterStateHydrated(function (TextInput $component, Get $get, Set $set, ?string $state) use ($titleSourceField, $legacyTitleSuffix): void {
                    $source = $get($titleSourceField);
                    $generatedTitle = SeoMetadata::title($source);
                    $isGenerated = SeoMetadata::matchesGeneratedTitle($state, $source, $legacyTitleSuffix);

                    if ($isGenerated || ! filled($state)) {
                        $state = $generatedTitle;
                        $component->state($state);
                    } elseif (Str::length($state) > 60) {
                        $state = SeoMetadata::title($state);
                        $component->state($state);
                    }

                    $set('seo_meta_title_generated', $generatedTitle);
                }),

            Textarea::make('meta_description')
                ->label('Description SEO')
                ->maxLength(160)
                ->rows(3)
                ->live(onBlur: true)
                ->helperText('Générée automatiquement depuis le résumé, modifiable.')
                ->afterStateHydrated(function (Textarea $component, Get $get, Set $set, ?string $state) use ($descriptionSourceFields, $legacyDescriptionLimit, $descriptionGenerator, $legacyDescriptionGenerator): void {
                    $source = self::descriptionSource($get, $descriptionSourceFields);
                    $generatedDescription = self::generatedDescription($get, $descriptionSourceFields, $descriptionGenerator);
                    $isGenerated = self::isGeneratedDescription(
                        $state,
                        $source,
                        $legacyDescriptionLimit,
                        $get,
                        $descriptionGenerator,
                        $legacyDescriptionGenerator,
                    );

                    if ($isGenerated || ! filled($state)) {
                        $state = $generatedDescription;
                        $component->state($state);
                    } elseif (Str::length($state) > 160) {
                        $state = SeoMetadata::description($state);
                        $component->state($state);
                    }

                    $set('seo_meta_description_generated', $generatedDescription);
                }),
        ];
    }

    public static function updateTitle(Get $get, Set $set, ?string $title): void
    {
        if ($get('meta_title') === $get('seo_meta_title_generated')) {
            $generatedTitle = SeoMetadata::title($title);
            $set('seo_meta_title_generated', $generatedTitle);
            $set('meta_title', $generatedTitle);
        }
    }

    /**
     * @param  string|array<string>  $descriptionSourceFields
     */
    public static function updateDescription(
        Get $get,
        Set $set,
        string|array $descriptionSourceFields = 'excerpt',
        ?Closure $descriptionGenerator = null,
    ): void {
        if ($get('meta_description') === $get('seo_meta_description_generated')) {
            $generatedDescription = self::generatedDescription($get, $descriptionSourceFields, $descriptionGenerator);
            $set('seo_meta_description_generated', $generatedDescription);
            $set('meta_description', $generatedDescription);
        }
    }

    /**
     * @param  string|array<string>  $sourceFields
     */
    private static function descriptionSource(Get $get, string|array $sourceFields): mixed
    {
        foreach ((array) $sourceFields as $sourceField) {
            $source = $get($sourceField);

            if (filled($source)) {
                return $source;
            }
        }

        return null;
    }

    /**
     * @param  string|array<string>  $sourceFields
     */
    private static function generatedDescription(Get $get, string|array $sourceFields, ?Closure $generator): string
    {
        return SeoMetadata::description($generator ? $generator($get) : self::descriptionSource($get, $sourceFields));
    }

    private static function isGeneratedDescription(
        ?string $value,
        mixed $source,
        int $legacyLimit,
        Get $get,
        ?Closure $generator,
        ?Closure $legacyGenerator,
    ): bool {
        if (SeoMetadata::matchesGeneratedDescription($value, $source, $legacyLimit)) {
            return true;
        }

        foreach ([$generator, $legacyGenerator] as $descriptionGenerator) {
            if ($descriptionGenerator === null) {
                continue;
            }

            $generatedDescription = SeoMetadata::description($descriptionGenerator($get));

            if (filled($value) && $value === $generatedDescription) {
                return true;
            }
        }

        return false;
    }
}
