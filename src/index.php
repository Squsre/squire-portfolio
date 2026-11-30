<?php
declare(strict_types=1);

/**
 * Front controller.
 *
 * Phase 2 exposes only the diagnostics page, the (unlinked) admin entry point
 * and the SEO route skeletons; real pages arrive in phase 3.
 */

require __DIR__ . '/bootstrap.php';

use App\Core\Router;
use App\Core\Security;

Security::startSession();
Security::securityHeaders();

$router = new Router(static function (string $path): void {
    http_response_code(404);
    view('404', ['path' => $path]);
});

// ---------------------------------------------------------------------------
// Diagnostics (internal status page — always noindex)
// ---------------------------------------------------------------------------
$router->get('/health', static function (): void {
    view('health');
});

// ---------------------------------------------------------------------------
// Public site (SEO routes: home, about, portfolio, blog, sitemap, robots)
// ---------------------------------------------------------------------------
(require SRC_PATH . '/site/routes.php')($router);

// ---------------------------------------------------------------------------
// Admin panel — every route lives under the unpredictable ADMIN_PATH.
// /admin intentionally stays a 404 so scanners cannot find the panel.
// ---------------------------------------------------------------------------
require SRC_PATH . '/admin/bootstrap.php';

(require SRC_PATH . '/admin/routes.php')($router);

$router->get('/admin', static function (): void {
    http_response_code(404);
    view('404', ['path' => '/admin']);
});

$router->get('/admin/{rest}', static function (): void {
    http_response_code(404);
    view('404', ['path' => '/admin']);
});

// ---------------------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------------------
try {
    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
} catch (Throwable $exception) {
    error_log('[fatal] ' . $exception->getMessage() . ' @ ' . $exception->getFile() . ':' . $exception->getLine());

    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');

    echo env('APP_DEBUG') === 'true'
        ? 'Internal Server Error: ' . $exception->getMessage()
        : 'Internal Server Error';
}
