<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Jalali;
use App\Core\Markdown;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Url;

const SITE_PORTFOLIO_CATEGORIES = [
    'website'  => 'وب‌سایت',
    'app'      => 'اپلیکیشن',
    'game'     => 'بازی',
    'software' => 'نرم‌افزار',
];

const SITE_POSTS_PER_PAGE = 9;

const SITE_SKILL_CATEGORIES = [
    'backend'  => 'بک‌اند',
    'frontend' => 'فرانت‌اند',
    'game'     => 'توسعه بازی',
    'mobile'   => 'موبایل',
    'tools'    => 'ابزارها',
];

/**
 * Render a public page inside the site layout.
 *
 * @param array<string, mixed> $data
 */
function render_site(string $view, Seo $seo, array $data = []): void
{
    $content = '';

    ob_start();
    view('site/' . $view, $data + ['seo' => $seo]);
    $content = (string) ob_get_clean();

    require VIEWS_PATH . '/site/layout.php';
}

function site_not_found(string $path = '/'): void
{
    http_response_code(404);
    view('404', ['path' => $path]);
    exit;
}

/**
 * @return list<array<string, mixed>>
 */
function site_skills_grouped(): array
{
    $rows = Database::connection()
        ->query('SELECT name, category, level, sort_order FROM skills ORDER BY sort_order, id')
        ->fetchAll();

    $grouped = [];

    foreach ($rows as $row) {
        $grouped[(string) $row['category']][] = $row;
    }

    return $grouped;
}

/**
 * @return list<array<string, mixed>>
 */
function site_featured_portfolio(int $limit = 6): array
{
    $pdo = Database::connection();

    $items = $pdo->query(
        'SELECT id, title, slug, category, summary, cover_image, tech_tags, status, is_featured, sort_order
           FROM portfolio_items
          WHERE is_featured = 1
          ORDER BY sort_order, id DESC
          LIMIT ' . max(1, $limit)
    )->fetchAll();

    if ($items !== []) {
        return $items;
    }

    return $pdo->query(
        'SELECT id, title, slug, category, summary, cover_image, tech_tags, status, is_featured, sort_order
           FROM portfolio_items
          ORDER BY sort_order, id DESC
          LIMIT ' . max(1, $limit)
    )->fetchAll();
}

/**
 * @return list<array<string, mixed>>
 */
function site_latest_posts(int $limit = 5): array
{
    return Database::connection()->query(
        "SELECT p.id, p.title, p.slug, p.excerpt, p.cover_image, p.reading_time, p.published_at, p.updated_at,
                c.name AS category, c.slug AS category_slug
           FROM posts p
           LEFT JOIN blog_categories c ON c.id = p.category_id
          WHERE p.status = 'published'
          ORDER BY p.published_at DESC, p.id DESC
          LIMIT " . max(1, $limit)
    )->fetchAll();
}

/**
 * @return array{0: list<array<string, mixed>>, 1: int}
 */
function site_portfolio_list(?string $category = null, int $page = 1, int $perPage = 12): array
{
    $pdo    = Database::connection();
    $where  = [];
    $params = [];

    if ($category !== null) {
        $where[]            = 'category = :category';
        $params['category'] = $category;
    }

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    $count = $pdo->prepare('SELECT COUNT(*) FROM portfolio_items' . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $offset    = max(0, ($page - 1) * $perPage);
    $statement = $pdo->prepare(
        'SELECT id, title, slug, category, summary, cover_image, tech_tags, status, is_featured, sort_order, updated_at
           FROM portfolio_items' . $whereSql .
        ' ORDER BY sort_order, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $statement->execute($params);

    return [$statement->fetchAll(), $total];
}

/**
 * @return array{0: list<array<string, mixed>>, 1: int}
 */
function site_post_list(?int $categoryId = null, int $page = 1, int $perPage = SITE_POSTS_PER_PAGE): array
{
    $pdo    = Database::connection();
    $where  = ["p.status = 'published'"];
    $params = [];

    if ($categoryId !== null) {
        $where[]              = 'p.category_id = :category';
        $params['category']   = $categoryId;
    }

    $whereSql = ' WHERE ' . implode(' AND ', $where);

    $count = $pdo->prepare('SELECT COUNT(*) FROM posts p' . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $offset    = max(0, ($page - 1) * $perPage);
    $statement = $pdo->prepare(
        'SELECT p.id, p.title, p.slug, p.excerpt, p.cover_image, p.reading_time, p.published_at, p.updated_at, p.views,
                c.name AS category, c.slug AS category_slug
           FROM posts p
           LEFT JOIN blog_categories c ON c.id = p.category_id' . $whereSql .
        ' ORDER BY p.published_at DESC, p.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $statement->execute($params);

    return [$statement->fetchAll(), $total];
}

function site_page_param(string $key = 'page'): int
{
    $page = (int) ($_GET[$key] ?? 1);

    return max(1, $page);
}

/**
 * Page URL that keeps the clean base path (page 1 = bare URL).
 */
function site_page_url(string $path, int $page): string
{
    return $page > 1 ? $path . '?page=' . $page : $path;
}

/**
 * Persian digits for every number rendered on the public site.
 */
function fa_num(string|int|float $value): string
{
    return str_replace(
        ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        (string) $value
    );
}

/**
 * Jalali date for public display (Persian digits, Persian month names).
 */
function site_date(?string $value, string $pattern = 'j F Y'): string
{
    $formatted = Jalali::format($value, $pattern);

    return $formatted === '' ? '' : fa_num($formatted);
}

function site_year(): string
{
    return fa_num(Jalali::year());
}

/**
 * Portfolio item count per category (for the home page shortcuts).
 *
 * @return array<string, int>
 */
function site_category_counts(): array
{
    $counts = array_fill_keys(array_keys(SITE_PORTFOLIO_CATEGORIES), 0);

    foreach (Database::connection()->query('SELECT category, COUNT(*) AS total FROM portfolio_items GROUP BY category') as $row) {
        $key = (string) $row['category'];

        if (array_key_exists($key, $counts)) {
            $counts[$key] = (int) $row['total'];
        }
    }

    return $counts;
}

/**
 * @return list<array<string, mixed>>
 */
function site_related_portfolio(int $excludeId, string $category, int $limit = 3): array
{
    $statement = Database::connection()->prepare(
        'SELECT id, title, slug, category, summary, cover_image, status
           FROM portfolio_items
          WHERE id <> :id AND category = :category
          ORDER BY sort_order, id DESC
          LIMIT ' . max(1, $limit)
    );
    $statement->execute(['id' => $excludeId, 'category' => $category]);

    return $statement->fetchAll();
}

/**
 * @return list<array<string, mixed>>
 */
function site_related_posts(int $excludeId, ?int $categoryId, int $limit = 3): array
{
    $sql    = "SELECT id, title, slug, excerpt, cover_image, reading_time, published_at
                 FROM posts
                WHERE status = 'published' AND id <> :id";
    $params = ['id' => $excludeId];

    if ($categoryId !== null && $categoryId > 0) {
        $sql .= ' AND category_id = :category';
        $params['category'] = $categoryId;
    }

    $sql .= ' ORDER BY published_at DESC, id DESC LIMIT ' . max(1, $limit);

    $statement = Database::connection()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function site_resume_url(): ?string
{
    $path = Settings::get('resume.pdf_path');

    return $path === '' ? null : Url::media($path);
}

// ---------------------------------------------------------------------------
// Home
// ---------------------------------------------------------------------------
function site_home(): void
{
    $homePath = '/';

    $seo = Seo::make()
        ->title(Settings::siteName() . ' — ' . Settings::get('profile.job_title', 'رزومه و نمونه‌کار'), false)
        ->description(Settings::get('profile.short_bio', Settings::get('seo.default_description')))
        ->canonical($homePath)
        ->type('website')
        ->schema(Seo::websiteSchema())
        ->schema(Seo::personSchema())
        ->schema([
            '@type'      => 'ProfilePage',
            '@id'        => Url::to('/#profilepage'),
            'url'        => Url::to('/'),
            'name'       => Settings::personName(),
            'inLanguage' => Seo::LANGUAGE,
            'mainEntity' => ['@id' => Url::to('/#person')],
        ]);

    render_site('home', $seo, [
        'profile'   => Settings::all(),
        'skills'    => site_skills_grouped(),
        'featured'  => site_featured_portfolio(3),
        'counts'    => site_category_counts(),
        'posts'     => site_latest_posts(5),
        'resumeUrl' => site_resume_url(),
    ]);
}

// ---------------------------------------------------------------------------
// About / resume
// ---------------------------------------------------------------------------
function site_about(): void
{
    $seo = Seo::make()
        ->title('درباره من و رزومه')
        ->description(Settings::get('profile.long_bio', Settings::get('profile.short_bio')))
        ->canonical('/about')
        ->schema(Seo::personSchema())
        ->schema([
            '@type'      => 'ProfilePage',
            '@id'        => Url::to('/about#profilepage'),
            'url'        => Url::to('/about'),
            'name'       => Settings::personName(),
            'inLanguage' => Seo::LANGUAGE,
            'mainEntity' => ['@id' => Url::to('/#person')],
        ]);

    render_site('about', $seo, [
        'profile'   => Settings::all(),
        'skills'    => site_skills_grouped(),
        'socials'   => Settings::socialLinks(),
        'resumeUrl' => site_resume_url(),
    ]);
}

function site_resume_redirect(): void
{
    header('Location: ' . Url::to('/about'), true, 301);
    exit;
}

// ---------------------------------------------------------------------------
// Portfolio
// ---------------------------------------------------------------------------
function site_portfolio_index(): void
{
    [$items, $total] = site_portfolio_list(null, site_page_param());

    $seo = Seo::make()
        ->title('نمونه‌کارها')
        ->description('مجموعه پروژه‌های انجام‌شده در حوزه وب‌سایت، اپلیکیشن، بازی و نرم‌افزار.')
        ->canonical('/portfolio')
        ->schema(Seo::breadcrumbSchema(['خانه' => '/', 'نمونه‌کارها' => '/portfolio']));

    // Paginated views stay crawlable but are not indexed (duplicate content).
    if (site_page_param() > 1) {
        $seo->noindex();
    }

    render_site('portfolio/index', $seo, [
        'items'      => $items,
        'total'      => $total,
        'activeCat'  => null,
        'categories' => SITE_PORTFOLIO_CATEGORIES,
        'page'       => site_page_param(),
    ]);
}

function site_portfolio_category(array $params): void
{
    $category = (string) ($params['category'] ?? '');

    if (!array_key_exists($category, SITE_PORTFOLIO_CATEGORIES)) {
        site_not_found('/portfolio/' . $category);
    }

    $label = SITE_PORTFOLIO_CATEGORIES[$category];

    [$items, $total] = site_portfolio_list($category, site_page_param());

    $seo = Seo::make()
        ->title('نمونه‌کارهای ' . $label)
        ->description('پروژه‌های دسته ' . $label . ' — ' . (string) $total . ' مورد.')
        ->canonical('/portfolio/' . $category)
        ->schema(Seo::breadcrumbSchema([
            'خانه'        => '/',
            'نمونه‌کارها'  => '/portfolio',
            $label        => '/portfolio/' . $category,
        ]));

    if (site_page_param() > 1) {
        $seo->noindex();
    }

    render_site('portfolio/index', $seo, [
        'items'      => $items,
        'total'      => $total,
        'activeCat'  => $category,
        'categories' => SITE_PORTFOLIO_CATEGORIES,
        'page'       => site_page_param(),
    ]);
}

function site_portfolio_show(array $params): void
{
    $slug = (string) ($params['slug'] ?? '');

    $statement = Database::connection()->prepare(
        'SELECT * FROM portfolio_items WHERE slug = :slug LIMIT 1'
    );
    $statement->execute(['slug' => $slug]);
    $item = $statement->fetch();

    if (!is_array($item)) {
        site_not_found('/portfolio/' . $slug);
    }

    $gallery = Database::connection()->prepare(
        'SELECT image_path, alt_text FROM portfolio_images WHERE portfolio_id = :id ORDER BY sort_order, id'
    );
    $gallery->execute(['id' => (int) $item['id']]);

    $tags  = json_decode((string) ($item['tech_tags'] ?? '[]'), true);
    $links = json_decode((string) ($item['links'] ?? '[]'), true);
    $tags  = is_array($tags) ? array_map('strval', $tags) : [];
    $links = is_array($links) ? $links : [];

    $categoryLabel = SITE_PORTFOLIO_CATEGORIES[(string) $item['category']] ?? '';

    $seo = Seo::make()
        ->title((string) $item['title'])
        ->description((string) ($item['meta_description'] ?: $item['summary'] ?: Markdown::toText((string) $item['description'], 200)))
        ->canonical('/portfolio/' . (string) $item['slug'])
        ->image($item['cover_image'] !== null ? (string) $item['cover_image'] : null)
        ->type('article')
        ->schema([
            '@type'         => 'CreativeWork',
            '@id'           => Url::to('/portfolio/' . (string) $item['slug'] . '#work'),
            'name'          => (string) $item['title'],
            'description'   => Seo::plain((string) ($item['summary'] ?: Markdown::toText((string) $item['description'], 300))),
            'url'           => Url::to('/portfolio/' . (string) $item['slug']),
            'image'         => Url::media($item['cover_image'] !== null ? (string) $item['cover_image'] : null),
            'dateCreated'   => date('c', strtotime((string) $item['created_at'])),
            'datePublished' => date('c', strtotime((string) $item['created_at'])),
            'dateModified'  => date('c', strtotime((string) $item['updated_at'])),
            'inLanguage'    => Seo::LANGUAGE,
            'genre'         => $categoryLabel,
            'keywords'      => implode(', ', $tags),
            'author'        => ['@id' => Url::to('/#person')],
            'sameAs'        => array_values(array_filter(array_map('strval', $links))),
        ])
        ->schema(Seo::breadcrumbSchema([
            'خانه'        => '/',
            'نمونه‌کارها'  => '/portfolio',
            $categoryLabel => '/portfolio/' . (string) $item['category'],
            (string) $item['title'] => '/portfolio/' . (string) $item['slug'],
        ]));

    render_site('portfolio/show', $seo, [
        'item'          => $item,
        'gallery'       => $gallery->fetchAll(),
        'tags'          => $tags,
        'links'         => $links,
        'categoryLabel' => $categoryLabel,
        'contentHtml'   => Markdown::toHtml((string) $item['description']),
        'related'       => site_related_portfolio((int) $item['id'], (string) $item['category']),
    ]);
}

// ---------------------------------------------------------------------------
// Blog
// ---------------------------------------------------------------------------
function site_blog_index(): void
{
    [$posts, $total] = site_post_list(null, site_page_param());

    $seo = Seo::make()
        ->title('وبلاگ')
        ->description('یادداشت‌ها و مقاله‌های فنی درباره برنامه‌نویسی، توسعه بازی و ساخت محصول.')
        ->canonical('/blog')
        ->schema(Seo::breadcrumbSchema(['خانه' => '/', 'وبلاگ' => '/blog']));

    if (site_page_param() > 1) {
        $seo->noindex();
    }

    render_site('blog/index', $seo, [
        'posts'      => $posts,
        'total'      => $total,
        'category'   => null,
        'categories' => site_blog_categories(),
        'page'       => site_page_param(),
    ]);
}

/**
 * @return list<array<string, mixed>>
 */
function site_blog_categories(): array
{
    return Database::connection()->query(
        "SELECT c.id, c.name, c.slug, COUNT(p.id) AS posts
           FROM blog_categories c
           LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
          GROUP BY c.id, c.name, c.slug
          ORDER BY c.name"
    )->fetchAll();
}

function site_blog_category(array $params): void
{
    $slug = (string) ($params['slug'] ?? '');

    $statement = Database::connection()->prepare('SELECT * FROM blog_categories WHERE slug = :slug LIMIT 1');
    $statement->execute(['slug' => $slug]);
    $category = $statement->fetch();

    if (!is_array($category)) {
        site_not_found('/blog/category/' . $slug);
    }

    [$posts, $total] = site_post_list((int) $category['id'], site_page_param());

    $seo = Seo::make()
        ->title('دسته‌بندی: ' . (string) $category['name'])
        ->description((string) ($category['description'] ?: 'مقاله‌های دسته ' . (string) $category['name']))
        ->canonical('/blog/category/' . (string) $category['slug'])
        ->schema(Seo::breadcrumbSchema([
            'خانه'   => '/',
            'وبلاگ'  => '/blog',
            (string) $category['name'] => '/blog/category/' . (string) $category['slug'],
        ]));

    if (site_page_param() > 1) {
        $seo->noindex();
    }

    render_site('blog/index', $seo, [
        'posts'      => $posts,
        'total'      => $total,
        'category'   => $category,
        'categories' => site_blog_categories(),
        'page'       => site_page_param(),
    ]);
}

function site_blog_show(array $params): void
{
    $slug = (string) ($params['slug'] ?? '');

    $pdo       = Database::connection();
    $statement = $pdo->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug, a.name AS author_name
           FROM posts p
           LEFT JOIN blog_categories c ON c.id = p.category_id
           LEFT JOIN admins a ON a.id = p.author_id
          WHERE p.slug = :slug AND p.status = 'published'
          LIMIT 1"
    );
    $statement->execute(['slug' => $slug]);
    $post = $statement->fetch();

    if (!is_array($post)) {
        site_not_found('/blog/' . $slug);
    }

    // Safe view counter: prepared statement, published rows only.
    $increment = $pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = :id AND status = 'published'");
    $increment->execute(['id' => (int) $post['id']]);
    $post['views'] = (int) $post['views'] + 1;

    $tags = json_decode((string) ($post['tags'] ?? '[]'), true);
    $tags = is_array($tags) ? array_map('strval', $tags) : [];

    $canonical = '/blog/' . (string) $post['slug'];

    $seo = Seo::make()
        ->title((string) $post['title'])
        ->description((string) ($post['meta_description'] ?: $post['excerpt'] ?: Markdown::toText((string) $post['content'], 200)))
        ->canonical($canonical)
        ->image($post['cover_image'] !== null ? (string) $post['cover_image'] : null)
        ->type('article')
        ->schema([
            '@type'            => 'BlogPosting',
            '@id'              => Url::to($canonical . '#article'),
            'headline'         => (string) $post['title'],
            'description'      => Seo::plain((string) ($post['excerpt'] ?: Markdown::toText((string) $post['content'], 300))),
            'image'            => Url::media($post['cover_image'] !== null ? (string) $post['cover_image'] : null),
            'url'              => Url::to($canonical),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => Url::to($canonical)],
            'inLanguage'       => Seo::LANGUAGE,
            'datePublished'    => date('c', strtotime((string) ($post['published_at'] ?? $post['created_at']))),
            'dateModified'     => date('c', strtotime((string) $post['updated_at'])),
            'author'           => [
                '@type' => 'Person',
                '@id'   => Url::to('/#person'),
                'name'  => (string) ($post['author_name'] ?? Settings::personName()),
                'url'   => Url::to('/about'),
            ],
            'publisher'        => ['@id' => Url::to('/#person')],
            'articleSection'   => (string) ($post['category_name'] ?? ''),
            'keywords'         => implode(', ', $tags),
            'wordCount'        => str_word_count(strip_tags((string) $post['content'])),
        ])
        ->schema(Seo::breadcrumbSchema(array_filter([
            'خانه'  => '/',
            'وبلاگ' => '/blog',
            (string) ($post['category_name'] ?? '') => $post['category_slug'] !== null ? '/blog/category/' . (string) $post['category_slug'] : '',
            (string) $post['title'] => $canonical,
        ], static fn (string $url): bool => $url !== '')));

    render_site('blog/show', $seo, [
        'post'        => $post,
        'tags'        => $tags,
        'contentHtml' => Markdown::toHtml((string) $post['content']),
        'related'     => site_related_posts((int) $post['id'], isset($post['category_id']) ? (int) $post['category_id'] : null),
    ]);
}

// ---------------------------------------------------------------------------
// sitemap.xml / robots.txt
// ---------------------------------------------------------------------------
function site_sitemap_xml(): string
{
    $pdo = Database::connection();

    $dom                     = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput        = true;
    $dom->preserveWhiteSpace  = false;

    $urlset = $dom->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset');
    $dom->appendChild($urlset);

    $addUrl = static function (string $path, ?string $lastmod = null, string $changefreq = 'weekly', string $priority = '0.6') use ($dom, $urlset): void {
        $url = $dom->createElement('url');
        $url->appendChild($dom->createElement('loc', htmlspecialchars(Url::canonical($path), ENT_XML1 | ENT_QUOTES, 'UTF-8')));

        if ($lastmod !== null && $lastmod !== '') {
            $timestamp = strtotime($lastmod);
            $url->appendChild($dom->createElement('lastmod', date('c', $timestamp === false ? time() : $timestamp)));
        }

        $url->appendChild($dom->createElement('changefreq', $changefreq));
        $url->appendChild($dom->createElement('priority', $priority));
        $urlset->appendChild($url);
    };

    $newestPortfolio = $pdo->query('SELECT MAX(updated_at) FROM portfolio_items')->fetchColumn();
    $newestPost      = $pdo->query("SELECT MAX(updated_at) FROM posts WHERE status = 'published'")->fetchColumn();
    $newestAny       = max((string) $newestPortfolio, (string) $newestPost);

    $addUrl('/', $newestAny !== '' ? $newestAny : null, 'daily', '1.0');
    $addUrl('/about', null, 'monthly', '0.8');
    $addUrl('/portfolio', (string) ($newestPortfolio ?: ''), 'weekly', '0.9');
    $addUrl('/blog', (string) ($newestPost ?: ''), 'daily', '0.9');

    foreach (array_keys(SITE_PORTFOLIO_CATEGORIES) as $category) {
        $lastmod = $pdo->prepare('SELECT MAX(updated_at) FROM portfolio_items WHERE category = :category');
        $lastmod->execute(['category' => $category]);
        $value = $lastmod->fetchColumn();

        $addUrl('/portfolio/' . $category, is_string($value) ? $value : null, 'weekly', '0.7');
    }

    foreach ($pdo->query('SELECT slug, updated_at FROM portfolio_items ORDER BY updated_at DESC') as $row) {
        $addUrl('/portfolio/' . (string) $row['slug'], (string) $row['updated_at'], 'monthly', '0.7');
    }

    foreach ($pdo->query(
        "SELECT c.slug, MAX(p.updated_at) AS lastmod
           FROM blog_categories c
           JOIN posts p ON p.category_id = c.id AND p.status = 'published'
          GROUP BY c.slug"
    ) as $row) {
        $addUrl('/blog/category/' . (string) $row['slug'], (string) $row['lastmod'], 'weekly', '0.6');
    }

    foreach ($pdo->query(
        "SELECT slug, updated_at FROM posts WHERE status = 'published' ORDER BY published_at DESC"
    ) as $row) {
        $addUrl('/blog/' . (string) $row['slug'], (string) $row['updated_at'], 'monthly', '0.8');
    }

    return (string) $dom->saveXML();
}

function site_sitemap(): void
{
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex');

    echo site_sitemap_xml();
}

function site_robots_txt(): string
{
    $adminPath = '/' . ltrim((string) env('ADMIN_PATH', '/manage-portal'), '/');
    $lines     = ['User-agent: *'];

    if (Settings::indexingDisabled()) {
        $lines[] = 'Disallow: /';
    } else {
        $lines[] = 'Allow: /';
        $lines[] = 'Disallow: ' . $adminPath;
        $lines[] = 'Disallow: /core/';
        $lines[] = 'Disallow: /views/';
        $lines[] = 'Disallow: /health';
        $lines[] = 'Disallow: /uploads/resume/';
        $lines[] = 'Disallow: /*?page=';
    }

    $lines[] = '';
    $lines[] = 'Sitemap: ' . Url::to('/sitemap.xml');
    $lines[] = '';

    return implode("\n", $lines);
}

function site_robots(): void
{
    header('Content-Type: text/plain; charset=UTF-8');

    echo site_robots_txt();
}