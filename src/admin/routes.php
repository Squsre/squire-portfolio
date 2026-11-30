<?php
declare(strict_types=1);

use App\Core\Router;

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dashboard.php';
require_once __DIR__ . '/portfolio.php';
require_once __DIR__ . '/posts.php';
require_once __DIR__ . '/categories.php';
require_once __DIR__ . '/skills.php';
require_once __DIR__ . '/settings.php';

/**
 * Registers every admin route under the unpredictable base path.
 */
return static function (Router $router): void {
    $base = ADMIN_BASE;

    $get  = static fn (string $path, callable $handler): Router => $router->get($path, Closure::fromCallable($handler));
    $post = static fn (string $path, callable $handler): Router => $router->post($path, Closure::fromCallable($handler));

    // --- Authentication -----------------------------------------------------
    $get($base, 'admin_dashboard');
    $get($base . '/dashboard', 'admin_dashboard');
    $get($base . '/login', 'admin_login_form');
    $post($base . '/login', 'admin_login_submit');
    $post($base . '/logout', 'admin_logout_submit');

    // --- Portfolio ----------------------------------------------------------
    $get($base . '/portfolio', 'admin_portfolio_index');
    $get($base . '/portfolio/create', 'admin_portfolio_create');
    $post($base . '/portfolio/create', 'admin_portfolio_store');
    $get($base . '/portfolio/{id}/edit', 'admin_portfolio_edit');
    $post($base . '/portfolio/{id}/edit', 'admin_portfolio_update');
    $post($base . '/portfolio/{id}/delete', 'admin_portfolio_delete');
    $post($base . '/portfolio/{id}/gallery/{image}/delete', 'admin_portfolio_gallery_delete');
    $post($base . '/portfolio/{id}/gallery/{image}/alt', 'admin_portfolio_gallery_alt');

    // --- Posts --------------------------------------------------------------
    $get($base . '/posts', 'admin_posts_index');
    $get($base . '/posts/create', 'admin_posts_create');
    $post($base . '/posts/create', 'admin_posts_store');
    $get($base . '/posts/{id}/edit', 'admin_posts_edit');
    $post($base . '/posts/{id}/edit', 'admin_posts_update');
    $post($base . '/posts/{id}/delete', 'admin_posts_delete');

    // --- Blog categories ----------------------------------------------------
    $get($base . '/categories', 'admin_categories_index');
    $post($base . '/categories', 'admin_categories_store');
    $post($base . '/categories/{id}', 'admin_categories_update');
    $post($base . '/categories/{id}/delete', 'admin_categories_delete');

    // --- Skills -------------------------------------------------------------
    $get($base . '/skills', 'admin_skills_index');
    $post($base . '/skills', 'admin_skills_store');
    $post($base . '/skills/{id}', 'admin_skills_update');
    $post($base . '/skills/{id}/delete', 'admin_skills_delete');

    // --- Settings -----------------------------------------------------------
    $get($base . '/settings', 'admin_settings_index');
    $post($base . '/settings/profile', 'admin_settings_profile');
    $post($base . '/settings/social', 'admin_settings_social');
    $post($base . '/settings/resume', 'admin_settings_resume');
    $post($base . '/settings/resume/delete', 'admin_settings_resume_delete');
    $post($base . '/settings/password', 'admin_settings_password');
};