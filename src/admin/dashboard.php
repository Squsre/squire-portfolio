<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Storage;

function admin_dashboard(): void
{
    require_admin();

    $pdo = Database::connection();

    $portfolioByCategory = [
        'website'  => 0,
        'app'      => 0,
        'game'     => 0,
        'software' => 0,
    ];

    foreach ($pdo->query('SELECT category, COUNT(*) AS total FROM portfolio_items GROUP BY category')->fetchAll() as $row) {
        $portfolioByCategory[(string) $row['category']] = (int) $row['total'];
    }

    $portfolioTotal = array_sum($portfolioByCategory);

    $postsByStatus = ['draft' => 0, 'published' => 0];

    foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM posts GROUP BY status')->fetchAll() as $row) {
        $postsByStatus[(string) $row['status']] = (int) $row['total'];
    }

    $stats = [
        'portfolio_total'      => $portfolioTotal,
        'portfolio_by_category' => $portfolioByCategory,
        'posts_published'      => $postsByStatus['published'],
        'posts_draft'          => $postsByStatus['draft'],
        'categories'           => (int) $pdo->query('SELECT COUNT(*) FROM blog_categories')->fetchColumn(),
        'skills'               => (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
        'views'                => (int) $pdo->query('SELECT COALESCE(SUM(views), 0) FROM posts')->fetchColumn(),
        'featured'             => (int) $pdo->query('SELECT COUNT(*) FROM portfolio_items WHERE is_featured = 1')->fetchColumn(),
    ];

    $latestPosts = $pdo->query(
        "SELECT p.id, p.title, p.slug, p.status, p.views, p.updated_at, c.name AS category
           FROM posts p
           LEFT JOIN blog_categories c ON c.id = p.category_id
          ORDER BY p.updated_at DESC, p.id DESC
          LIMIT 5"
    )->fetchAll();

    $latestPortfolio = $pdo->query(
        'SELECT id, title, slug, category, status, is_featured, cover_image, updated_at
           FROM portfolio_items
          ORDER BY updated_at DESC, id DESC
          LIMIT 5'
    )->fetchAll();

    $resumePath = setting('resume.pdf_path');
    $resume     = [
        'path'     => $resumePath,
        'exists'   => $resumePath !== '' && Storage::absolutePath($resumePath) !== null,
        'url'      => $resumePath !== '' ? Storage::url($resumePath) : null,
        'updated'  => setting('resume.updated_at'),
    ];

    render_admin('dashboard', 'داشبورد', 'dashboard', [
        'stats'           => $stats,
        'latestPosts'     => $latestPosts,
        'latestPortfolio' => $latestPortfolio,
        'resume'          => $resume,
        'theme'           => setting('site.active_theme', 'emerald-white'),
        'admin'           => require_admin(),
    ]);
}