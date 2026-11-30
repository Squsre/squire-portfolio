<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * SEO friendly slugs that keep Persian letters intact.
 */
final class Slug
{
    /** Tables allowed to be checked for uniqueness. */
    private const UNIQUE_TABLES = ['portfolio_items', 'posts', 'blog_categories'];

    public static function make(string $value, string $fallback = 'item'): string
    {
        $value = trim($value);
        $value = str_replace(["\u{200c}", "\u{200f}", "\u{200e}"], '-', $value); // ZWNJ / marks
        $value = mb_strtolower($value, 'UTF-8');

        // Letters (Latin + Arabic/Persian), digits and hyphens survive.
        $value = preg_replace('/[^\p{L}\p{Nd}]+/u', '-', $value) ?? '';
        $value = preg_replace('/-+/', '-', $value) ?? '';
        $value = trim($value, '-');

        if ($value === '') {
            $value = $fallback;
        }

        return mb_substr($value, 0, 150, 'UTF-8');
    }

    /**
     * Ensure the slug is free; appends -2, -3, … when needed.
     */
    public static function unique(PDO $pdo, string $table, string $slug, ?int $ignoreId = null): string
    {
        if (!in_array($table, self::UNIQUE_TABLES, true)) {
            throw new \InvalidArgumentException('Slug uniqueness is not allowed for this table.');
        }

        $candidate = $slug;
        $suffix    = 1;

        while (true) {
            $sql    = "SELECT COUNT(*) FROM `{$table}` WHERE slug = :slug";
            $params = ['slug' => $candidate];

            if ($ignoreId !== null) {
                $sql .= ' AND id <> :id';
                $params['id'] = $ignoreId;
            }

            $statement = $pdo->prepare($sql);
            $statement->execute($params);

            if ((int) $statement->fetchColumn() === 0) {
                return $candidate;
            }

            $suffix++;
            $candidate = mb_substr($slug, 0, 140, 'UTF-8') . '-' . $suffix;
        }
    }
}