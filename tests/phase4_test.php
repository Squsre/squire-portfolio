<?php
declare(strict_types=1);

/**
 * Phase 4 acceptance test — Persian technical SEO.
 *
 *   docker exec weblog-web php /var/www/tests/phase4_test.php
 *
 * Verifies meta tags, canonical URLs, Open Graph/Twitter, JSON-LD, the dynamic
 * sitemap/robots, APP_URL switching, 404 behaviour for drafts and unknown slugs,
 * and finally re-runs the phase 2 + phase 3 suites for regressions.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$srcDir = is_file(dirname(__DIR__) . '/src/bootstrap.php')
    ? dirname(__DIR__) . '/src'
    : dirname(__DIR__) . '/html';

require $srcDir . '/bootstrap.php';
require $srcDir . '/site/pages.php';

use App\Core\Database;
use App\Core\ImageProcessor;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Storage;
use App\Core\Url;

final class TestRunner
{
    private int $passed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function section(string $title): void
    {
        echo PHP_EOL, '── ', $title, ' ', str_repeat('─', max(0, 56 - mb_strlen($title))), PHP_EOL;
    }

    public function ok(string $label, bool $condition, string $detail = ''): bool
    {
        if ($condition) {
            $this->passed++;
            echo '  PASS  ', $label, $detail !== '' ? '  (' . $detail . ')' : '', PHP_EOL;

            return true;
        }

        $this->failures[] = $label . ($detail !== '' ? ' — ' . $detail : '');
        echo '  FAIL  ', $label, $detail !== '' ? '  (' . $detail . ')' : '', PHP_EOL;

        return false;
    }

    public function equals(string $label, mixed $expected, mixed $actual): bool
    {
        return $this->ok(
            $label,
            $expected === $actual,
            'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }

    public function summary(): int
    {
        echo PHP_EOL, str_repeat('═', 72), PHP_EOL;
        echo sprintf('RESULT: %d passed, %d failed', $this->passed, count($this->failures)), PHP_EOL;

        foreach ($this->failures as $failure) {
            echo '  · ', $failure, PHP_EOL;
        }

        echo str_repeat('═', 72), PHP_EOL;

        return $this->failures === [] ? 0 : 1;
    }
}

/**
 * @return array{status: int, headers: array<string, string>, body: string}
 */
function seo_http_get(string $path): array
{
    $socket = @fsockopen('127.0.0.1', 80, $errno, $errstr, 8);

    if ($socket === false) {
        return ['status' => 0, 'headers' => [], 'body' => 'connection failed: ' . $errstr];
    }

    fwrite($socket, "GET {$path} HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\nUser-Agent: phase4-test\r\n\r\n");
    $raw = stream_get_contents($socket);
    fclose($socket);

    [$head, $body] = array_pad(explode("\r\n\r\n", (string) $raw, 2), 2, '');
    $lines         = explode("\r\n", $head);
    $status        = 0;

    if (preg_match('#^HTTP/\d\.\d\s+(\d{3})#', $lines[0] ?? '', $m) === 1) {
        $status = (int) $m[1];
    }

    $headers = [];
    $chunked = false;

    foreach (array_slice($lines, 1) as $line) {
        if (stripos($line, 'Transfer-Encoding: chunked') === 0) {
            $chunked = true;
        }

        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] ??= trim($value);
        }
    }

    if ($chunked) {
        $decoded = '';
        $offset  = 0;

        while ($offset < strlen($body)) {
            $lineEnd = strpos($body, "\r\n", $offset);

            if ($lineEnd === false) {
                break;
            }

            $length = hexdec(substr($body, $offset, $lineEnd - $offset));

            if ($length <= 0) {
                break;
            }

            $decoded .= substr($body, $lineEnd + 2, (int) $length);
            $offset = $lineEnd + 2 + (int) $length + 2;
        }

        $body = $decoded;
    }

    return ['status' => $status, 'headers' => $headers, 'body' => $body];
}

/**
 * @return array<string, mixed>|null
 */
function seo_json_ld(string $html): ?array
{
    if (preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m) !== 1) {
        return null;
    }

    $decoded = json_decode($m[1], true);

    return is_array($decoded) ? $decoded : null;
}

/**
 * @param array<string, mixed>|null $graph
 * @return array<string, mixed>|null
 */
function seo_graph_type(?array $graph, string $type): ?array
{
    foreach ($graph['@graph'] ?? [] as $node) {
        $nodeType = $node['@type'] ?? null;

        if ($nodeType === $type || (is_array($nodeType) && in_array($type, $nodeType, true))) {
            return $node;
        }
    }

    return null;
}

function seo_meta(string $html, string $attribute, string $name): ?string
{
    $pattern = '#<meta ' . preg_quote($attribute, '#') . '="' . preg_quote($name, '#') . '" content="([^"]*)"#';

    return preg_match($pattern, $html, $m) === 1 ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') : null;
}

function seo_canonical(string $html): ?string
{
    return preg_match('#<link rel="canonical" href="([^"]+)"#', $html, $m) === 1
        ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')
        : null;
}

function seo_make_webp(string $targetDir, int $width = 640, int $height = 400): array
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 15, 118, 110));
    imagefilledellipse($image, (int) ($width / 2), (int) ($height / 2), 180, 180, imagecolorallocate($image, 236, 253, 245));

    $png = sys_get_temp_dir() . '/seo-fixture-' . bin2hex(random_bytes(4)) . '.png';
    imagepng($image, $png, 6);
    unset($image);

    $result = (new ImageProcessor($targetDir))->processFile($png);

    @unlink($png);

    return $result;
}

$t    = new TestRunner();
$pdo  = Database::connection();
$base = rtrim((string) env('APP_URL', 'http://localhost:8080'), '/');
$adminPath = '/' . ltrim((string) env('ADMIN_PATH', '/manage-portal'), '/');

echo 'Phase 4 test suite — Persian technical SEO', PHP_EOL;
echo 'APP_URL: ', $base, PHP_EOL;

$portfolioId = 0;
$postId      = 0;
$draftId     = 0;
$coverFiles  = [];

try {
    // -----------------------------------------------------------------------
    $t->section('Home page meta + structured data');

    $home = seo_http_get('/');
    $t->equals('GET / -> 200', 200, $home['status']);
    $t->ok('html lang="fa" dir="rtl"', str_contains($home['body'], 'lang="fa"') && str_contains($home['body'], 'dir="rtl"'));

    $title = preg_match('#<title>(.*?)</title>#s', $home['body'], $m) === 1 ? trim($m[1]) : '';
    $t->ok('title is present and not empty', $title !== '', $title);
    $t->ok('title length is sane (10..120)', mb_strlen($title) >= 10 && mb_strlen($title) <= 120, (string) mb_strlen($title));

    $description = seo_meta($home['body'], 'name', 'description');
    $t->ok('meta description is present', $description !== null && $description !== '');
    $t->ok('description length <= 158', $description !== null && mb_strlen($description) <= 158, (string) mb_strlen((string) $description));

    $t->equals('robots is index,follow', 'index, follow, max-image-preview:large', seo_meta($home['body'], 'name', 'robots'));
    $t->equals('canonical points to APP_URL root', $base . '/', seo_canonical($home['body']));
    $t->equals('og:locale is fa_IR', 'fa_IR', seo_meta($home['body'], 'property', 'og:locale'));
    $t->equals('og:type is website', 'website', seo_meta($home['body'], 'property', 'og:type'));
    $t->equals('og:url equals canonical', $base . '/', seo_meta($home['body'], 'property', 'og:url'));
    $t->equals('twitter card is summary_large_image', 'summary_large_image', seo_meta($home['body'], 'name', 'twitter:card'));
    $t->ok('og:site_name present', seo_meta($home['body'], 'property', 'og:site_name') !== null);

    $homeLd = seo_json_ld($home['body']);
    $t->ok('home contains parseable JSON-LD', $homeLd !== null);

    if ($homeLd !== null) {
        $person = seo_graph_type($homeLd, 'Person');
        $t->ok('JSON-LD has Person', $person !== null);
        $t->ok('Person has name + url', isset($person['name'], $person['url']));
        $t->ok('Person exposes social sameAs', isset($person['sameAs']) && $person['sameAs'] !== []);
        $t->ok('JSON-LD has ProfilePage', seo_graph_type($homeLd, 'ProfilePage') !== null);
        $t->ok('JSON-LD has WebSite', seo_graph_type($homeLd, 'WebSite') !== null);
    }

    // -----------------------------------------------------------------------
    $t->section('About / resume page');

    $about = seo_http_get('/about');
    $t->equals('GET /about -> 200', 200, $about['status']);
    $t->equals('about canonical', $base . '/about', seo_canonical($about['body']));
    $t->ok('about has ProfilePage schema', seo_graph_type(seo_json_ld($about['body']), 'ProfilePage') !== null);

    $resume = seo_http_get('/resume');
    $t->equals('GET /resume -> 301', 301, $resume['status']);
    $t->ok('resume redirects to /about', str_contains((string) ($resume['headers']['location'] ?? ''), '/about'));

    // -----------------------------------------------------------------------
    $t->section('Listing pages, canonical and pagination policy');

    $portfolio = seo_http_get('/portfolio');
    $t->equals('GET /portfolio -> 200', 200, $portfolio['status']);
    $t->equals('portfolio canonical', $base . '/portfolio', seo_canonical($portfolio['body']));
    $t->equals('portfolio robots index', 'index, follow, max-image-preview:large', seo_meta($portfolio['body'], 'name', 'robots'));

    $category = seo_http_get('/portfolio/game');
    $t->equals('GET /portfolio/game -> 200', 200, $category['status']);
    $t->equals('category canonical', $base . '/portfolio/game', seo_canonical($category['body']));

    $t->equals('unknown portfolio category/slug -> 404', 404, seo_http_get('/portfolio/not-a-real-category')['status']);

    $blogPage2 = seo_http_get('/blog?page=2');
    $t->equals('GET /blog?page=2 -> 200', 200, $blogPage2['status']);
    $t->equals('paginated page is noindex,follow', 'noindex, nofollow', seo_meta($blogPage2['body'], 'name', 'robots'));

    // -----------------------------------------------------------------------
    $t->section('Fixtures: one portfolio item, one published post, one draft');

    $cover = seo_make_webp(UPLOADS_PATH);
    $coverFiles[] = $cover['path'];

    $insertPortfolio = $pdo->prepare(
        'INSERT INTO portfolio_items
            (title, slug, category, summary, description, cover_image, tech_tags, links, status, is_featured, meta_title, meta_description, sort_order)
         VALUES
            (:title, :slug, :category, :summary, :description, :cover, :tags, :links, :status, 1, :meta_title, :meta_description, 1)'
    );
    $insertPortfolio->execute([
        'title'            => 'Seo Test Project',
        'slug'             => 'seo-test-project',
        'category'         => 'game',
        'summary'          => 'خلاصه تستی سئو برای نمونه‌کار',
        'description'      => "## توضیح\n\nمتن تستی نمونه‌کار.",
        'cover'            => $cover['path'],
        'tags'             => json_encode(['PHP', 'Godot'], JSON_UNESCAPED_UNICODE),
        'links'            => json_encode(['demo' => 'https://example.com/demo'], JSON_UNESCAPED_UNICODE),
        'status'           => 'completed',
        'meta_title'       => 'Seo Meta Title',
        'meta_description' => 'توضیح متای تستی نمونه‌کار برای بررسی طول و محتوا.',
    ]);
    $portfolioId = (int) $pdo->lastInsertId();

    $categoryRow = $pdo->query("SELECT id FROM blog_categories WHERE slug = 'programming' LIMIT 1")->fetchColumn();

    $insertPost = $pdo->prepare(
        "INSERT INTO posts
            (author_id, category_id, title, slug, excerpt, content, cover_image, tags, reading_time, status, meta_title, meta_description, published_at)
         VALUES
            (:author, :category, :title, :slug, :excerpt, :content, :cover, :tags, 4, 'published', '', '', NOW())"
    );
    $insertPost->execute([
        'author'   => (int) $pdo->query('SELECT id FROM admins LIMIT 1')->fetchColumn(),
        'category' => $categoryRow === false ? null : (int) $categoryRow,
        'title'    => 'Seo Test Post',
        'slug'     => 'seo-test-post',
        'excerpt'  => 'خلاصه تستی مقاله برای سئو',
        'content'  => "## تیتر\n\nمتن مقاله تستی.",
        'cover'    => $cover['path'],
        'tags'     => json_encode(['PHP', 'SEO'], JSON_UNESCAPED_UNICODE),
    ]);
    $postId = (int) $pdo->lastInsertId();

    $insertDraft = $pdo->prepare(
        "INSERT INTO posts (author_id, title, slug, excerpt, content, reading_time, status, created_at)
         VALUES (:author, 'Seo Test Draft', 'seo-test-draft', 'پیش‌نویس تستی', 'متن پیش‌نویس', 1, 'draft', NOW())"
    );
    $insertDraft->execute(['author' => (int) $pdo->query('SELECT id FROM admins LIMIT 1')->fetchColumn()]);
    $draftId = (int) $pdo->lastInsertId();

    $t->ok('fixtures created', $portfolioId > 0 && $postId > 0 && $draftId > 0);

    // -----------------------------------------------------------------------
    $t->section('Portfolio detail page');

    $work = seo_http_get('/portfolio/seo-test-project');
    $t->equals('GET /portfolio/{slug} -> 200', 200, $work['status']);
    $t->equals('work canonical', $base . '/portfolio/seo-test-project', seo_canonical($work['body']));
    $t->equals('work og:type is article', 'article', seo_meta($work['body'], 'property', 'og:type'));

    $ogImage = seo_meta($work['body'], 'property', 'og:image');
    $t->ok('og:image is an absolute WebP URL', $ogImage !== null && str_starts_with((string) $ogImage, $base . '/uploads/') && str_ends_with((string) $ogImage, '.webp'), (string) $ogImage);

    $workLd = seo_json_ld($work['body']);
    $creativeWork = seo_graph_type($workLd, 'CreativeWork');
    $t->ok('JSON-LD has CreativeWork', $creativeWork !== null);
    $t->ok('CreativeWork has name/datePublished/inLanguage', isset($creativeWork['name'], $creativeWork['datePublished']) && ($creativeWork['inLanguage'] ?? '') === 'fa-IR');
    $t->ok('CreativeWork image is absolute', str_starts_with((string) ($creativeWork['image'] ?? ''), $base . '/'));
    $t->ok('JSON-LD has BreadcrumbList', seo_graph_type($workLd, 'BreadcrumbList') !== null);
    $t->ok('breadcrumb starts at home', (seo_graph_type($workLd, 'BreadcrumbList')['itemListElement'][0]['item'] ?? '') === $base . '/');

    $t->ok('page shows the project title', str_contains($work['body'], 'Seo Test Project'));
    $t->ok('page shows tech tags', str_contains($work['body'], 'Godot'));

    // -----------------------------------------------------------------------
    $t->section('Blog list, published post and draft handling');

    $blog = seo_http_get('/blog');
    $t->equals('GET /blog -> 200', 200, $blog['status']);
    $t->equals('blog canonical', $base . '/blog', seo_canonical($blog['body']));
    $t->ok('published post listed', str_contains($blog['body'], 'Seo Test Post'));
    $t->ok('draft post is NOT listed', !str_contains($blog['body'], 'Seo Test Draft'));

    $post = seo_http_get('/blog/seo-test-post');
    $t->equals('GET /blog/{slug} -> 200', 200, $post['status']);
    $t->equals('post canonical', $base . '/blog/seo-test-post', seo_canonical($post['body']));
    $t->equals('post og:type is article', 'article', seo_meta($post['body'], 'property', 'og:type'));

    $postLd   = seo_json_ld($post['body']);
    $blogPosting = seo_graph_type($postLd, 'BlogPosting');
    $t->ok('JSON-LD has BlogPosting', $blogPosting !== null);
    $t->ok('BlogPosting headline matches', ($blogPosting['headline'] ?? '') === 'Seo Test Post');
    $t->ok('BlogPosting inLanguage is fa-IR', ($blogPosting['inLanguage'] ?? '') === 'fa-IR');
    $t->ok('BlogPosting has author Person', is_array($blogPosting['author'] ?? null) && ($blogPosting['author']['@type'] ?? '') === 'Person');
    $t->ok('BlogPosting has datePublished + dateModified', isset($blogPosting['datePublished'], $blogPosting['dateModified']));
    $t->ok('BlogPosting has articleSection', ($blogPosting['articleSection'] ?? '') !== '');
    $t->ok('post page renders a category link', str_contains($post['body'], '/blog/category/'));

    $t->equals('draft post -> 404', 404, seo_http_get('/blog/seo-test-draft')['status']);
    $t->equals('unknown slug -> 404', 404, seo_http_get('/blog/definitely-not-here')['status']);

    // View counter (safe increment)
    $viewsBefore = (int) $pdo->query('SELECT views FROM posts WHERE id = ' . $postId)->fetchColumn();
    seo_http_get('/blog/seo-test-post');
    seo_http_get('/blog/seo-test-post');
    $viewsAfter = (int) $pdo->query('SELECT views FROM posts WHERE id = ' . $postId)->fetchColumn();
    $t->equals('view counter increments per request', $viewsBefore + 2, $viewsAfter);

    // -----------------------------------------------------------------------
    $t->section('sitemap.xml');

    $sitemap = seo_http_get('/sitemap.xml');
    $t->equals('GET /sitemap.xml -> 200', 200, $sitemap['status']);
    $t->ok(
        'content-type is application/xml with charset',
        str_contains(strtolower((string) ($sitemap['headers']['content-type'] ?? '')), 'application/xml')
            && str_contains(strtolower((string) ($sitemap['headers']['content-type'] ?? '')), 'utf-8'),
        (string) ($sitemap['headers']['content-type'] ?? '')
    );

    $xml = simplexml_load_string($sitemap['body']);

    if ($xml === false) {
        $t->ok('sitemap is valid XML', false, 'SimpleXML failed');
    } else {
        $t->ok('sitemap is valid XML', true);

        $locs = [];

        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }

        foreach (['/', '/about', '/portfolio', '/portfolio/game', '/blog', '/blog/seo-test-post', '/portfolio/seo-test-project'] as $expected) {
            $t->ok('sitemap contains ' . $expected, in_array($base . $expected, $locs, true));
        }

        $t->ok('sitemap excludes the draft post', !in_array($base . '/blog/seo-test-draft', $locs, true));
        $t->ok('sitemap has lastmod on content URLs', (string) $xml->url[0]->lastmod !== '');
    }

    // -----------------------------------------------------------------------
    $t->section('robots.txt');

    $robots = seo_http_get('/robots.txt');
    $t->equals('GET /robots.txt -> 200', 200, $robots['status']);
    $t->ok('content-type is text/plain', str_contains(strtolower((string) ($robots['headers']['content-type'] ?? '')), 'text/plain'));
    $t->ok('has User-agent: *', str_contains($robots['body'], 'User-agent: *'));
    $t->ok('has Allow: /', str_contains($robots['body'], 'Allow: /'));
    $t->ok('disallows the admin path', str_contains($robots['body'], 'Disallow: ' . $adminPath), $adminPath);
    $t->ok('disallows internal folders', str_contains($robots['body'], 'Disallow: /core/') && str_contains($robots['body'], 'Disallow: /views/'));
    $t->ok('references the sitemap', str_contains($robots['body'], 'Sitemap: ' . $base . '/sitemap.xml'));

    // -----------------------------------------------------------------------
    $t->section('APP_URL switch (temporary, in-process)');

    $original = (string) env('APP_URL');
    putenv('APP_URL=https://example.com');
    Settings::all(true);

    $t->equals('Url::base follows APP_URL', 'https://example.com', Url::base());
    $t->equals('base_url follows APP_URL', 'https://example.com/', base_url('/'));
    $t->equals('canonical_url strips query + trailing slash', 'https://example.com/blog/guide', canonical_url('/blog/guide/?utm=1'));
    $t->equals('Url::media builds absolute uploads URL', 'https://example.com/uploads/a.webp', Url::media('uploads/a.webp'));

    $seoSwitched = Seo::make()->title('تست')->canonical('/blog')->render();
    $t->ok('rendered canonical uses the new domain', str_contains($seoSwitched, 'https://example.com/blog'));

    $t->ok('sitemap regenerates with the new domain', str_contains(site_sitemap_xml(), 'https://example.com/'));
    $t->ok('robots regenerates with the new sitemap URL', str_contains(site_robots_txt(), 'Sitemap: https://example.com/sitemap.xml'));

    putenv('APP_URL=' . $original);
    Settings::all(true);
    $t->ok('APP_URL restored', base_url('/') === $base . '/');

    // SEO_NOINDEX switch
    putenv('SEO_NOINDEX=true');
    $t->ok('SEO_NOINDEX forces noindex on public pages', str_contains(Seo::make()->render(), 'noindex, nofollow'));
    $t->ok('SEO_NOINDEX blocks crawling in robots.txt', str_contains(site_robots_txt(), 'Disallow: /'));
    putenv('SEO_NOINDEX');
    $t->ok('indexing switch restored', str_contains(Seo::make()->render(), 'index, follow'));

    // -----------------------------------------------------------------------
    $t->section('No 5xx on public routes');

    foreach (['/', '/about', '/portfolio', '/portfolio/website', '/portfolio/app', '/portfolio/game', '/portfolio/software', '/portfolio/seo-test-project', '/blog', '/blog/category/programming', '/blog/seo-test-post', '/sitemap.xml', '/robots.txt', '/health'] as $route) {
        $response = seo_http_get($route);
        $t->ok('GET ' . $route . ' -> ' . $response['status'], $response['status'] >= 200 && $response['status'] < 500 && !str_contains($response['body'], 'Internal Server Error'));
    }

    $missing = seo_http_get('/does-not-exist');
    $t->equals('unknown URL -> 404', 404, $missing['status']);
    $t->ok('404 page is noindex', str_contains($missing['body'], 'noindex'));

    // -----------------------------------------------------------------------
    $t->section('Regression: phase 2 and phase 3 suites');

    foreach ([
        'phase2' => '/var/www/tests/phase2_test.php',
        'phase3' => '/var/www/tests/phase3_test.php',
    ] as $label => $script) {
        $output = [];
        $code   = 0;
        exec('php ' . escapeshellarg($script) . ' 2>&1', $output, $code);
        $text = implode("\n", $output);

        $summary = '';
        foreach ($output as $line) {
            if (str_contains($line, 'RESULT:')) {
                $summary = trim($line);
            }
        }

        $t->ok($label . ' suite exits 0', $code === 0, 'exit ' . $code);
        $t->ok($label . ' suite has no failures', str_contains($text, '0 failed'), $summary);
    }
} finally {
    if ($portfolioId > 0) {
        $pdo->prepare('DELETE FROM portfolio_items WHERE id = :id')->execute(['id' => $portfolioId]);
    }

    foreach ([$postId, $draftId] as $id) {
        if ($id > 0) {
            $pdo->prepare('DELETE FROM posts WHERE id = :id')->execute(['id' => $id]);
        }
    }

    foreach ($coverFiles as $file) {
        Storage::delete($file);
    }

    echo '  INFO  fixtures and generated images removed', PHP_EOL;
}

exit($t->summary());