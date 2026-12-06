<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Front-end theme registry and resolution order:
 *
 *   1. the visitor's cookie (set by the switcher),
 *   2. `site.active_theme` from the admin panel,
 *   3. the built-in default (emerald-dark).
 *
 * Styles are plain CSS custom properties keyed by [data-theme="…"], so switching
 * never needs an inline style or an unsafe CSP rule.
 *
 * Only two themes are supported on purpose: the dark emerald default and one
 * light counterpart.
 */
final class Theme
{
    public const DEFAULT = 'emerald-dark';

    public const COOKIE = 'theme';

    /** Cookie lifetime: one year. */
    public const COOKIE_TTL = 31536000;

    public const THEMES = [
        'emerald-dark' => [
            'label' => 'ذغالی و نارنجی',
            'hint'  => 'طرح اصلی',
        ],
        'emerald-white' => [
            'label' => 'حالت شب کامل',
            'hint'  => 'تیره یکدست',
        ],
    ];

    /**
     * @return array<string, array{label: string, hint: string}>
     */
    public static function all(): array
    {
        return self::THEMES;
    }

    public static function is(string $theme): bool
    {
        return array_key_exists($theme, self::THEMES);
    }

    /**
     * Theme configured in the admin panel (site_settings).
     */
    public static function configured(): string
    {
        $configured = Settings::get('site.active_theme', self::DEFAULT);

        return self::is($configured) ? $configured : self::DEFAULT;
    }

    /**
     * Theme a visitor should see for this request.
     */
    public static function resolve(): string
    {
        $cookie = $_COOKIE[self::COOKIE] ?? null;

        if (is_string($cookie) && self::is($cookie)) {
            return $cookie;
        }

        return self::configured();
    }

    public static function label(string $theme): string
    {
        return self::THEMES[$theme]['label'] ?? $theme;
    }
}