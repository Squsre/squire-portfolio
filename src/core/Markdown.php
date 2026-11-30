<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Deliberately small Markdown renderer.
 *
 * Raw HTML is never accepted: the whole document is HTML-escaped first and then
 * a fixed whitelist of Markdown constructs is re-introduced, so stored content
 * cannot inject script/style/event handlers (XSS safe by construction).
 *
 * Supported: headings (#..####), bold, italic, inline code, fenced code,
 * links (http/https/relative only), unordered/ordered lists, blockquotes and
 * paragraphs.
 */
final class Markdown
{
    public static function toHtml(string $markdown): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $markdown));

        if ($text === '') {
            return '';
        }

        $lines = explode("\n", $text);
        $count = count($lines);
        $html  = [];
        $index = 0;

        while ($index < $count) {
            $line = $lines[$index];

            if (trim($line) === '') {
                $index++;
                continue;
            }

            // Fenced code block
            if (preg_match('/^```\s*([\w+-]*)\s*$/', $line, $match) === 1) {
                $language = $match[1] !== '' ? ' class="language-' . self::escape($match[1]) . '"' : '';
                $buffer   = [];
                $index++;

                while ($index < $count && !str_starts_with(trim($lines[$index]), '```')) {
                    $buffer[] = $lines[$index];
                    $index++;
                }

                $index++; // closing fence
                $html[] = '<pre><code' . $language . '>' . self::escape(implode("\n", $buffer)) . '</code></pre>';
                continue;
            }

            // Heading
            if (preg_match('/^(#{1,4})\s+(.*)$/', $line, $match) === 1) {
                $level  = strlen($match[1]);
                $html[] = '<h' . $level . '>' . self::inline($match[2]) . '</h' . $level . '>';
                $index++;
                continue;
            }

            // Blockquote
            if (preg_match('/^>\s?(.*)$/', $line, $match) === 1) {
                $buffer = [];

                while ($index < $count && preg_match('/^>\s?(.*)$/', $lines[$index], $inner) === 1) {
                    $buffer[] = self::inline($inner[1]);
                    $index++;
                }

                $html[] = '<blockquote>' . implode('<br>', $buffer) . '</blockquote>';
                continue;
            }

            // Unordered list
            if (preg_match('/^[-*]\s+(.*)$/', $line, $match) === 1) {
                $items = [];

                while ($index < $count && preg_match('/^[-*]\s+(.*)$/', $lines[$index], $inner) === 1) {
                    $items[] = '<li>' . self::inline($inner[1]) . '</li>';
                    $index++;
                }

                $html[] = '<ul>' . implode('', $items) . '</ul>';
                continue;
            }

            // Ordered list
            if (preg_match('/^\d+\.\s+(.*)$/', $line, $match) === 1) {
                $items = [];

                while ($index < $count && preg_match('/^\d+\.\s+(.*)$/', $lines[$index], $inner) === 1) {
                    $items[] = '<li>' . self::inline($inner[1]) . '</li>';
                    $index++;
                }

                $html[] = '<ol>' . implode('', $items) . '</ol>';
                continue;
            }

            // Paragraph
            $buffer = [];

            while ($index < $count && trim($lines[$index]) !== '') {
                $current = $lines[$index];

                if (preg_match('/^(#{1,4}\s|```|>|[-*]\s|\d+\.\s)/', $current) === 1 && $buffer !== []) {
                    break;
                }

                $buffer[] = self::inline($current);
                $index++;
            }

            $html[] = '<p>' . implode('<br>', $buffer) . '</p>';
        }

        return implode("\n", $html);
    }

    /**
     * Plain text excerpt for listings / meta descriptions.
     */
    public static function toText(string $markdown, int $limit = 160): string
    {
        $text = preg_replace('/```.*?```/s', ' ', $markdown) ?? $markdown;
        $text = preg_replace('/[#>*_`\-]+/', ' ', $text) ?? $text;
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit) . '…' : $text;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function inline(string $text): string
    {
        $text = self::escape($text);

        // Inline code first, so its content is not re-formatted.
        $text = preg_replace_callback(
            '/`([^`]+)`/',
            static fn (array $m): string => '<code>' . $m[1] . '</code>',
            $text
        ) ?? $text;

        // Links — only http(s) or site-relative targets are kept.
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)\)/u',
            static function (array $m): string {
                $rawUrl = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');

                if (preg_match('#^(https?://|/)#i', $rawUrl) !== 1) {
                    return $m[0];
                }

                $href = htmlspecialchars($rawUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                return '<a href="' . $href . '" rel="nofollow noopener" target="_blank">' . $m[1] . '</a>';
            },
            $text
        ) ?? $text;

        $text = preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/u', '<em>$1</em>', $text) ?? $text;

        return $text;
    }
}