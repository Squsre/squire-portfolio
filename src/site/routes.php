<?php
declare(strict_types=1);

use App\Core\Router;

require_once __DIR__ . '/pages.php';

/**
 * Public, SEO friendly routes. Order matters: literal category routes are
 * registered before the {slug} wildcard so /portfolio/game is a category page.
 */
return static function (Router $router): void {
    $get = static fn (string $path, callable $handler): Router => $router->get($path, Closure::fromCallable($handler));

    $get('/', 'site_home');
    $get('/about', 'site_about');
    $get('/resume', 'site_resume_redirect');

    $get('/portfolio', 'site_portfolio_index');

    foreach (array_keys(SITE_PORTFOLIO_CATEGORIES) as $category) {
        $router->get('/portfolio/' . $category, static function () use ($category): void {
            site_portfolio_category(['category' => $category]);
        });
    }

    $get('/portfolio/{slug}', 'site_portfolio_show');

    $get('/blog', 'site_blog_index');
    $get('/blog/category/{slug}', 'site_blog_category');
    $get('/blog/{slug}', 'site_blog_show');

    $get('/sitemap.xml', 'site_sitemap');
    $get('/robots.txt', 'site_robots');
};