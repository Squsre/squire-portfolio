<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Single source of truth for absolute URLs.
 *
 * Everything SEO related (canonical, Open Graph, JSON-LD, sitemap, robots) is
 * built here, so switching APP_URL in .env moves the whole site to the real
 * domain without touching a single template.
 */
final class Url
{
    public static function base(): string
    {
        $url = trim((string) Env::get('APP_URL', 'http://localhost:8080'));

        if ($url === '' || preg_match('#^https?://#i', $url) !== 1) {
            $url = 'http://localhost:8080';
        }

        return rtrim($url, '/');
    }

    /**
     * Absolute URL for a site-relative path (already absolute URLs pass through).
     */
    public static function to(string $path = '/'): string
    {
        $path = trim($path);

        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        if ($path === '' || $path === '/') {
            return self::base() . '/';
        }

        return self::base() . '/' . ltrim($path, '/');
    }

    /**
     * Canonical URL: no query string, no fragment, no duplicate slashes and a
     * single trailing slash policy (none, except the root).
     */
    public static function canonical(string $path = '/'): string
    {
        $path = (string) (parse_url($path, PHP_URL_PATH) ?? '/');
        $path = rawurldecode($path);
        $path = preg_replace('#/+#', '/', '/' . ltrim($path, '/')) ?? '/';

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return self::to($path);
    }

    /**
     * Absolute URL for a stored upload path (e.g. "uploads/2026/11/x.webp").
     */
    public static function media(?string $relativePath): ?string
    {
        if ($relativePath === null) {
            return null;
        }

        $relativePath = trim($relativePath);

        if ($relativePath === '') {
            return null;
        }

        return self::to($relativePath);
    }
}