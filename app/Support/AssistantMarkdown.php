<?php

namespace App\Support;

use Illuminate\Support\Str;

class AssistantMarkdown
{
    /**
     * Render untrusted AI/assistant Markdown into safe, richly formatted HTML.
     *
     * Raw HTML is stripped and unsafe URLs (e.g. javascript:) are disallowed.
     *
     * @param  array<int, array<string, mixed>>  $sources
     */
    public static function toHtml(string $markdown, array $sources = [], bool $linkCitations = false, bool $directLinks = false): string
    {
        $normalized = self::normalize(trim($markdown));

        if ($normalized === '') {
            return '';
        }

        // Remove dangerous raw script/style blocks before CommonMark parses HTML blocks,
        // so safe text following an inline tag on the same line is preserved.
        $normalized = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $normalized) ?? $normalized;
        $normalized = trim($normalized);

        if ($normalized === '') {
            return '';
        }

        $html = Str::markdown($normalized, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 16,
        ]);

        $html = self::enhanceCodeBlocks($html);
        $html = self::enhanceCallouts($html);

        return self::decorateCitations($html, $sources, $linkCitations, $directLinks);
    }

    /**
     * Detect whether an assistant message is a service unavailability / fallback notice.
     */
    public static function isUnavailableNotice(string $text): bool
    {
        return Str::contains($text, [
            'momentanément indisponible',
            'pas encore configuré',
            'pas pu générer une réponse',
            'pas pu joindre le service',
            'solde ou son quota ne permet pas',
            'limite temporairement les requêtes',
        ]);
    }

    /**
     * Normalize common LLM formatting quirks outside fenced code blocks so CommonMark
     * produces crisp headings, lists, and paragraph spacing.
     */
    private static function normalize(string $markdown): string
    {
        $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
        $lines = explode("\n", $markdown);
        $result = [];
        $inFence = false;
        $totalLines = count($lines);

        for ($i = 0; $i < $totalLines; $i++) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if (preg_match('/^(`{3,}|~{3,})/', $trimmed) === 1) {
                $inFence = ! $inFence;
                $result[] = $line;

                continue;
            }

            if ($inFence) {
                $result[] = $line;

                continue;
            }

            // Convert Unicode bullet lines ("• item") into Markdown list items.
            if (preg_match('/^(\s*)•\s+(.+)$/u', $line, $bulletMatches) === 1) {
                $line = $bulletMatches[1].'- '.$bulletMatches[2];
                $trimmed = trim($line);
            }

            // Promote standalone bold label lines (e.g. "**Étape à suivre :**") to ### headings.
            if (preg_match('/^\*\*([^*\n]{2,90}?)\s*:?\*\*\s*:?\s*$/u', $trimmed, $headingMatches) === 1) {
                $headingText = rtrim(trim($headingMatches[1]), ': ');
                $previous = $result !== [] ? trim($result[count($result) - 1]) : '';

                if ($previous !== '') {
                    $result[] = '';
                }

                $result[] = '### '.$headingText;
                $next = $i + 1 < $totalLines ? trim($lines[$i + 1]) : '';

                if ($next !== '') {
                    $result[] = '';
                }

                continue;
            }

            // Ensure a blank line before a list item or heading when directly following prose.
            $isListItem = preg_match('/^(?:[-*+]|\d+[.)])\s+/', $trimmed) === 1;
            $isHeading = preg_match('/^#{1,6}\s+/', $trimmed) === 1;

            if ($result !== [] && ($isListItem || $isHeading)) {
                $previous = trim($result[count($result) - 1]);
                $prevIsList = preg_match('/^(?:[-*+]|\d+[.)]|•)\s+/', $previous) === 1;

                if ($previous !== '' && ! $prevIsList && $isHeading) {
                    $result[] = '';
                } elseif ($previous !== '' && ! $prevIsList && $isListItem && ! str_starts_with($previous, '#')) {
                    $result[] = '';
                }
            }

            $result[] = $line;
        }

        return implode("\n", $result);
    }

    /**
     * Wrap fenced code blocks with a subtle header bar (language label + copy button).
     */
    private static function enhanceCodeBlocks(string $html): string
    {
        return preg_replace_callback(
            '/<pre><code(?:\s+class="language-([a-z0-9_+-]+)")?>(.*?)<\/code><\/pre>/is',
            static function (array $matches): string {
                $lang = $matches[1] !== '' ? strtolower($matches[1]) : 'code';
                $code = $matches[2];
                $classAttr = $matches[1] !== '' ? ' class="language-'.e($lang).'"' : '';

                return '<div class="assistant-code-block">'
                    .'<div class="assistant-code-header">'
                    .'<span class="assistant-code-lang">'.e($lang).'</span>'
                    .'<button type="button" class="assistant-code-copy" data-copy-code aria-label="Copier le code">Copier</button>'
                    .'</div>'
                    .'<pre><code'.$classAttr.'>'.$code.'</code></pre>'
                    .'</div>';
            },
            $html,
        ) ?? $html;
    }

    /**
     * Transform GitHub-style blockquote alerts (e.g. > [!NOTE]) into soft callout cards.
     */
    private static function enhanceCallouts(string $html): string
    {
        $labels = [
            'NOTE' => 'Note',
            'TIP' => 'Astuce',
            'IMPORTANT' => 'Important',
            'WARNING' => 'Attention',
            'CAUTION' => 'Précaution',
        ];

        return preg_replace_callback(
            '/<blockquote>\s*<p>\s*\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]\s*(?:<br\s*\/?>)?\s*(.*?)<\/blockquote>/is',
            static function (array $matches) use ($labels): string {
                $type = strtoupper($matches[1]);
                $variant = strtolower($type);
                $label = $labels[$type] ?? $type;
                $body = trim($matches[2]);
                $bodyHtml = str_starts_with(strtolower($body), '</p>')
                    ? ltrim(substr($body, 4))
                    : '<p>'.$body;

                return '<div class="assistant-callout assistant-callout-'.$variant.'">'
                    .'<div class="assistant-callout-title">'.e($label).'</div>'
                    .'<div class="assistant-callout-body">'.$bodyHtml.'</div>'
                    .'</div>';
            },
            $html,
        ) ?? $html;
    }

    /**
     * Check whether a resource URL is safe to render in an anchor href.
     */
    public static function isSafeUrl(?string $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $trimmed = trim($url);

        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return false;
        }

        // Allow root-relative paths but block protocol-relative URLs (e.g. //evil.com).
        if (str_starts_with($trimmed, '/')) {
            return ! str_starts_with($trimmed, '//');
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    /**
     * Style inline source citation markers like [1] outside code/pre elements.
     *
     * @param  array<int, array<string, mixed>>  $sources
     */
    private static function decorateCitations(string $html, array $sources, bool $linkCitations, bool $directLinks = false): string
    {
        $sourceList = array_values($sources);
        $sourceCount = count($sourceList);
        $parts = preg_split('/(<pre\b[^>]*>.*?<\/pre>|<code\b[^>]*>.*?<\/code>|<[^>]+>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $html;
        }

        $insideCode = false;

        foreach ($parts as $index => $part) {
            if ($part === '' || str_starts_with($part, '<')) {
                if (preg_match('/^<(pre|code)\b/i', $part) === 1 && ! str_contains($part, '</')) {
                    $insideCode = true;
                } elseif (preg_match('/^<\/(pre|code)>/i', $part) === 1) {
                    $insideCode = false;
                }

                continue;
            }

            if ($insideCode) {
                continue;
            }

            $parts[$index] = preg_replace_callback('/\[(\d{1,2})\]/', static function (array $matches) use ($sourceList, $sourceCount, $linkCitations, $directLinks): string {
                $number = (int) $matches[1];

                if ($number < 1) {
                    return $matches[0];
                }

                if ($linkCitations && $sourceCount >= $number) {
                    $source = $sourceList[$number - 1] ?? [];
                    $url = is_string($source['url'] ?? null) ? $source['url'] : null;
                    $title = is_string($source['title'] ?? null) ? trim($source['title']) : "source {$number}";

                    if ($directLinks && self::isSafeUrl($url)) {
                        return sprintf(
                            '<a href="%1$s" wire:navigate class="assistant-cite" title="Ouvrir : %2$s" aria-label="Ouvrir : %2$s">[%3$d]</a>',
                            e($url),
                            e($title),
                            $number,
                        );
                    }

                    return sprintf(
                        '<a href="#assistant-source-%1$d" class="assistant-cite" aria-label="Voir la source %1$d">[%1$d]</a>',
                        $number,
                    );
                }

                return sprintf('<span class="assistant-cite">[%d]</span>', $number);
            }, $part) ?? $part;
        }

        return implode('', $parts);
    }
}
