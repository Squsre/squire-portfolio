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

/**
 * Filter configured social links to valid http(s) URLs only (skip empty or '#').
 *
 * @return list<array{name: string, url: string, key: string}>
 */
function site_valid_socials(): array
{
    $valid = [];

    foreach (Settings::socialLinks() as $item) {
        $name = trim((string) ($item['name'] ?? ''));
        $url  = trim((string) ($item['url'] ?? ''));

        if ($name === '' || $url === '' || $url === '#') {
            continue;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            continue;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $lowerName = mb_strtolower($name, 'UTF-8');

        $key = match (true) {
            str_contains($host, 'github.com') || str_contains($lowerName, 'گیت') || str_contains($lowerName, 'github') => 'github',
            str_contains($host, 't.me') || str_contains($host, 'telegram') || str_contains($lowerName, 'تلگرام') || str_contains($lowerName, 'telegram') => 'telegram',
            str_contains($host, 'linkedin.com') || str_contains($lowerName, 'لینکدین') || str_contains($lowerName, 'linkedin') => 'linkedin',
            str_contains($host, 'x.com') || str_contains($host, 'twitter.com') || str_contains($lowerName, 'توییتر') || $lowerName === 'x' => 'x',
            str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be') || str_contains($lowerName, 'یوتیوب') || str_contains($lowerName, 'youtube') => 'youtube',
            str_contains($host, 'instagram.com') || str_contains($lowerName, 'اینستاگرام') || str_contains($lowerName, 'instagram') => 'instagram',
            str_contains($host, 'ble.ir') || str_contains($host, 'bale.ai') || str_contains($lowerName, 'بله') || str_contains($lowerName, 'bale') => 'bale',
            default => 'link',
        };

        $valid[] = ['name' => $name, 'url' => $url, 'key' => $key];
    }

    return $valid;
}

/**
 * Clean inline SVG icon (20x20) for social platforms and email.
 */
function site_social_svg(string $key): string
{
    return match ($key) {
        'github' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844a9.59 9.59 0 0 1 2.504.337c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0 0 22 12.017C22 6.484 17.522 2 12 2Z"/></svg>',
        'telegram' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M21.94 4.66a1.5 1.5 0 0 0-1.56-.22L2.88 11.46a1.4 1.4 0 0 0 .08 2.62l4.46 1.51 1.72 5.36a1.1 1.1 0 0 0 1.84.42l2.63-2.55 4.46 3.29a1.45 1.45 0 0 0 2.27-.86l2.74-15.14a1.5 1.5 0 0 0-.14-1.45ZM9.82 14.95l-.62 3.16-1.03-3.21 9.9-6.52-8.25 6.57Z"/></svg>',
        'linkedin' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z"/></svg>',
        'x' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.55 12 3.55 12 3.55s-7.5 0-9.38.5A3.02 3.02 0 0 0 .5 6.19 31.6 31.6 0 0 0 0 12a31.6 31.6 0 0 0 .5 5.81 3.02 3.02 0 0 0 2.12 2.14c1.88.5 9.38.5 9.38.5s7.5 0 9.38-.5a3.02 3.02 0 0 0 2.12-2.14A31.6 31.6 0 0 0 24 12a31.6 31.6 0 0 0-.5-5.81ZM9.55 15.57V8.43L15.82 12l-6.27 3.57Z"/></svg>',
        'instagram' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>',
        'bale' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>',
        'email' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
        default => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
    };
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