<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Front-end theme registry and resolution order:
 *
 *   1. the visitor's cookie (set by the switcher),
 *   2. `site.active_theme` from the admin panel,
 *   3. the built-in default.
 *
 * Styles are plain CSS custom properties keyed by [data-theme="…"], so switching
 * never needs an inline style or an unsafe CSP rule.
 */
final class Theme
{
    public const DEFAULT = 'emerald-white';

    public const COOKIE = 'theme';

    /** Cookie lifetime: one year. */
    public const COOKIE_TTL = 31536000;

    public const THEMES = [
        'emerald-white' => [
            'label' => 'سفید و سبز زمردی',
            'hint'  => 'تم اصلی',
        ],
        'emerald-dark' => [
            'label' => 'زمردی شب',
            'hint'  => 'حالت تیره',
        ],
        'royal-ivory' => [
            'label' => 'سفید و سرمه‌ای رویال',
            'hint'  => 'کلاسیک سرد',
        ],
        'monochrome-classic' => [
            'label' => 'سفید و ذغالی',
            'hint'  => 'ادیتوریال',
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