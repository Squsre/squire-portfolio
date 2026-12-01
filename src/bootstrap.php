<?php
declare(strict_types=1);

/**
 * Shared bootstrap for web (front controller) and CLI (bin/console.php).
 *
 * Responsibilities:
 *   - resolve project paths
 *   - register the PSR-4-ish autoloader for App\Core
 *   - load the .env file once
 *   - expose a few tiny global helpers used by views
 */

if (defined('WEBLOG_BOOTSTRAPPED')) {
    return;
}
define('WEBLOG_BOOTSTRAPPED', true);

define('SRC_PATH', __DIR__);
define('APP_ROOT', dirname(__DIR__));
define('DB_MIGRATIONS_PATH', APP_ROOT . '/database/migrations');
define('DB_SEEDERS_PATH', APP_ROOT . '/database/seeders');
define('UPLOADS_PATH', SRC_PATH . '/uploads');
define('VIEWS_PATH', SRC_PATH . '/views');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\Core\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = SRC_PATH . '/core/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

App\Core\Env::load([
    dirname(__DIR__) . '/.env',
    __DIR__ . '/.env',
]);

$appTimezone = App\Core\Env::get('APP_TIMEZONE');
if (is_string($appTimezone) && $appTimezone !== '' && in_array($appTimezone, timezone_identifiers_list(), true)) {
    date_default_timezone_set($appTimezone);
}

if (!function_exists('e')) {
    /**
     * HTML-escape any value for safe output (XSS defence).
     */
    function e(mixed $value): string
    {
        return App\Core\Security::escape($value);
    }
}

if (!function_exists('env')) {
    function env(string $key, ?string $default = null): ?string
    {
        return App\Core\Env::get($key, $default);
    }
}

if (!function_exists('base_url')) {
    /**
     * Absolute URL for a site path, built from APP_URL.
     */
    function base_url(string $path = '/'): string
    {
        return App\Core\Url::to($path);
    }
}

if (!function_exists('canonical_url')) {
    /**
     * Clean canonical URL (no query string, no duplicate/trailing slashes).
     */
    function canonical_url(string $path = '/'): string
    {
        return App\Core\Url::canonical($path);
    }
}

if (!function_exists('view')) {
    /**
     * Render a plain-PHP view from src/views.
     *
     * @param array<string, mixed> $data
     */
    function view(string $name, array $data = []): void
    {
        $file = VIEWS_PATH . '/' . $name . '.php';

        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $name);
        }

        extract($data, EXTR_SKIP);
        require $file;
    }
}