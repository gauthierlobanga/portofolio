<?php

namespace App\Support;

use Illuminate\Support\Str;

final class SeoMetadata
{
    public static function title(mixed $value): string
    {
        return Str::limit(Str::squish(self::plainText($value)), 60, '');
    }

    public static function description(mixed $value): string
    {
        return Str::limit(Str::squish(self::plainText($value)), 160, '');
    }

    public static function matchesGeneratedTitle(?string $value, mixed $source, string $legacySuffix = ''): bool
    {
        $source = Str::squish(self::plainText($source));

        if (! filled($value) || $source === '') {
            return false;
        }

        $generatedTitles = [
            $source,
            self::title($source),
            Str::limit($source, 60),
        ];

        if ($legacySuffix !== '') {
            $legacyTitle = $source.$legacySuffix;
            $generatedTitles[] = $legacyTitle;
            $generatedTitles[] = Str::limit($legacyTitle, 60);
            $generatedTitles[] = Str::limit($legacyTitle, 60, '');
        }

        return in_array(Str::squish($value), array_map(Str::squish(...), $generatedTitles), true);
    }

    public static function matchesGeneratedDescription(?string $value, mixed $source, int $legacyLimit = 160): bool
    {
        $source = Str::squish(self::plainText($source));

        if (! filled($value) || $source === '') {
            return false;
        }

        $generatedDescriptions = [
            $source,
            self::description($source),
            Str::limit($source, $legacyLimit),
            Str::limit($source, $legacyLimit, ''),
        ];

        return in_array(Str::squish($value), array_map(Str::squish(...), $generatedDescriptions), true);
    }

    private static function plainText(mixed $value): string
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return self::plainText($decoded);
            }

            if (json_last_error() === JSON_ERROR_NONE && is_string($decoded)) {
                return $decoded;
            }

            $value = preg_replace('/<\/?\s*(?:br|p|div|h[1-6]|li|blockquote)\b[^>]*>/i', ' ', $value) ?? $value;

            return html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (! is_array($value)) {
            return '';
        }

        if (isset($value['text']) && is_string($value['text'])) {
            return $value['text'];
        }

        if (isset($value['content']) && is_array($value['content'])) {
            return self::plainText($value['content']);
        }

        if (! array_is_list($value)) {
            return '';
        }

        return implode(' ', array_filter(
            array_map(fn (mixed $part): string => self::plainText($part), $value),
            fn (string $part): bool => $part !== '',
        ));
    }
}
