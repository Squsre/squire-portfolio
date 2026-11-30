<?php
declare(strict_types=1);

/**
 * Front controller.
 *
 * Phase 2 exposes only the diagnostics page, the (unlinked) admin entry point
 * and the SEO route skeletons; real pages arrive in phase 3.
 */

require __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Core\Router;
use App\Core\Security;

Security::startSession();
Security::securityHeaders();

$router = new Router(static function (string $path): void {
    http_response_code(404);
    view('404', ['path' => $path]);
});

$adminPath = env('ADMIN_PATH', '/manage-portal');

// ---------------------------------------------------------------------------
// Diagnostics (phase 1 acceptance page, now served by the router)
// ---------------------------------------------------------------------------
$health = static function (): void {
    view('health');
};

$router->get('/', $health);
$router->get('/health', $health);

// ---------------------------------------------------------------------------
// Admin entry point — the real path comes from .env and is unpredictable.
// /admin intentionally stays a 404 so scanners cannot find the panel.
// ---------------------------------------------------------------------------
$router->get($adminPath, static function (): void {
    view('admin');
});

$router->get('/admin', static function (): void {
    http_response_code(404);
    view('404', ['path' => '/admin']);
});

$router->get('/admin/{rest}', static function (): void {
    http_response_code(404);
    view('404', ['path' => '/admin']);
});

// ---------------------------------------------------------------------------
// SEO routes — wired to the database now, rendered in phase 3.
// ---------------------------------------------------------------------------
$router->get('/portfolio/{slug}', static function (array $params): void {
    $statement = Database::connection()->prepare(
        'SELECT title, slug FROM portfolio_items WHERE slug = :slug LIMIT 1'
    );
    $statement->execute(['slug' => (string) $params['slug']]);
    $item = $statement->fetch();

    if (!is_array($item)) {
        http_response_code(404);
        view('404', ['path' => '/portfolio/' . $params['slug']]);

        return;
    }

    view('placeholder', ['heading' => (string) $item['title'], 'kind' => 'portfolio']);
});

$router->get('/blog/category/{slug}', static function (array $params): void {
    $statement = Database::connection()->prepare(
        'SELECT name, slug FROM blog_categories WHERE slug = :slug LIMIT 1'
    );
    $statement->execute(['slug' => (string) $params['slug']]);
    $category = $statement->fetch();

    if (!is_array($category)) {
        http_response_code(404);
        view('404', ['path' => '/blog/category/' . $params['slug']]);

        return;
    }

    view('placeholder', ['heading' => (string) $category['name'], 'kind' => 'category']);
});

$router->get('/blog/{slug}', static function (array $params): void {
    $statement = Database::connection()->prepare(
        "SELECT title, slug FROM posts WHERE slug = :slug AND status = 'published' LIMIT 1"
    );
    $statement->execute(['slug' => (string) $params['slug']]);
    $post = $statement->fetch();

    if (!is_array($post)) {
        http_response_code(404);
        view('404', ['path' => '/blog/' . $params['slug']]);

        return;
    }

    view('placeholder', ['heading' => (string) $post['title'], 'kind' => 'post']);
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