<?php
declare(strict_types=1);

/**
 * Phase 5 acceptance test — classic multi-theme UI, RTL, Jalali dates.
 *
 *   docker exec weblog-web php /var/www/tests/phase5_test.php
 *
 * Creates its own fixtures (and removes them again), checks that every public
 * page renders without a 500, that the four themes are wired end-to-end, that
 * CSP rules are respected (no inline styles, no raw <script>), that Jalali
 * conversion is correct, and finally re-runs phases 2, 3 and 4.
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
use App\Core\Jalali;
use App\Core\Storage;
use App\Core\Theme;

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
        echo PHP_EOL, str_repeat('═', 74), PHP_EOL;
        echo sprintf('RESULT: %d passed, %d failed', $this->passed, count($this->failures)), PHP_EOL;

        foreach ($this->failures as $failure) {
            echo '  · ', $failure, PHP_EOL;
        }

        echo str_repeat('═', 74), PHP_EOL;

        return $this->failures === [] ? 0 : 1;
    }
}

/**
 * @param array<string, string> $headers
 * @return array{status: int, headers: array<string, string>, body: string}
 */
function ui_http_get(string $path, array $headers = []): array
{
    $socket = @fsockopen('127.0.0.1', 80, $errno, $errstr, 8);

    if ($socket === false) {
        return ['status' => 0, 'headers' => [], 'body' => 'connection failed: ' . $errstr];
    }

    $request = array_merge([
        "GET {$path} HTTP/1.1",
        'Host: localhost',
        'Connection: close',
        'User-Agent: phase5-test',
    ], $headers);

    fwrite($socket, implode("\r\n", $request) . "\r\n\r\n");
    $raw = stream_get_contents($socket);
    fclose($socket);

    [$head, $body] = array_pad(explode("\r\n\r\n", (string) $raw, 2), 2, '');
    $lines         = explode("\r\n", $head);
    $status        = 0;

    if (preg_match('#^HTTP/\d\.\d\s+(\d{3})#', $lines[0] ?? '', $m) === 1) {
        $status = (int) $m[1];
    }

    $responseHeaders = [];

    foreach (array_slice($lines, 1) as $line) {
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $responseHeaders[strtolower(trim($name))] ??= trim($value);
        }
    }

    return ['status' => $status, 'headers' => $responseHeaders, 'body' => $body];
}

function ui_attr(string $html, string $pattern): string
{
    return preg_match($pattern, $html, $m) === 1 ? $m[1] : '';
}

function ui_webp(string $dir): array
{
    $image = imagecreatetruecolor(1200, 700);
    imagefilledrectangle($image, 0, 0, 1200, 700, imagecolorallocate($image, 11, 61, 46));
    imagefilledellipse($image, 820, 260, 460, 460, imagecolorallocate($image, 197, 160, 89));
    imagefilledrectangle($image, 0, 560, 1200, 700, imagecolorallocate($image, 4, 57, 39));

    $png = sys_get_temp_dir() . '/ui-fixture-' . bin2hex(random_bytes(4)) . '.png';
    imagepng($image, $png, 6);
    unset($image);

    $result = (new ImageProcessor($dir))->processFile($png);
    @unlink($png);

    return $result;
}

$t    = new TestRunner();
$pdo  = Database::connection();
$base = rtrim((string) env('APP_URL', 'http://localhost:8080'), '/');

echo 'Phase 5 test suite — classic multi-theme UI', PHP_EOL;

$portfolioId = 0;
$postId      = 0;
$coverFiles  = [];
$originalTheme = (string) $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'site.active_theme'")->fetchColumn();

try {
    // -----------------------------------------------------------------------
    $t->section('Theme system');

    $t->equals('default theme is emerald-dark', 'emerald-dark', Theme::DEFAULT);
    $t->equals('configured theme is emerald-dark', 'emerald-dark', Theme::configured());

    $registered = array_keys(Theme::all());
    $t->equals('exactly two themes are registered', 2, count($registered));
    foreach (['emerald-dark', 'emerald-white'] as $theme) {
        $t->ok('theme registered: ' . $theme, in_array($theme, $registered, true));
    }
    $t->ok('legacy themes removed', !in_array('royal-ivory', $registered, true) && !in_array('monochrome-classic', $registered, true));

    $css = ui_http_get('/assets/site.css');
    $t->equals('site.css served', 200, $css['status']);
    $themeBlocks = preg_match_all('/\[data-theme="[a-z-]+"\]\s*\{/', $css['body']);
    $t->equals('css defines exactly two theme blocks', 2, $themeBlocks);
    $t->ok('css defines orange & charcoal signature tokens', str_contains($css['body'], '#f97316') && str_contains($css['body'], '#171717'));
    $t->ok('css defines dark theme tokens', str_contains($css['body'], '[data-theme="emerald-dark"]'));
    $t->ok('css has no royal-ivory block', !str_contains($css['body'], 'royal-ivory'));
    $t->ok('css has no monochrome block', !str_contains($css['body'], 'monochrome-classic'));
    $t->ok('css uses the local Vazirmatn font', str_contains($css['body'], 'Vazirmatn-Regular.woff2'));
    $t->ok('css defines overflow-x hidden for mobile safety', str_contains($css['body'], 'overflow-x: hidden'));
    $t->ok('css has redesigned hero and pill navbar rules', str_contains($css['body'], '.hero-top h1') && str_contains($css['body'], '.header-pill'));

    $js = ui_http_get('/assets/theme.js');
    $t->equals('theme.js served', 200, $js['status']);
    $t->ok('switcher persists in localStorage', str_contains($js['body'], 'localStorage'));
    $t->ok('switcher persists in cookie', str_contains($js['body'], 'document.cookie'));
    $t->ok('switcher has no inline event handlers', !str_contains($js['body'], 'onclick='));

    $home = ui_http_get('/');
    $t->equals('GET / -> 200', 200, $home['status']);
    $t->equals('html carries the default dark theme', 'emerald-dark', ui_attr($home['body'], '#data-theme="([a-z-]+)"#'));
    $t->equals('theme switcher offers exactly 2 options', 2, substr_count($home['body'], 'data-theme-option="'));
    $t->ok('CSS is linked locally', str_contains($home['body'], '/assets/site.css'));
    $t->ok('font is preloaded locally', str_contains($home['body'], '/assets/fonts/Vazirmatn-Regular.woff2'));

    // Cookie drives the server-rendered theme (no flash, no JS needed).
    $light = ui_http_get('/', ['Cookie: theme=emerald-white']);
    $t->equals('cookie switches the rendered theme', 'emerald-white', ui_attr($light['body'], '#data-theme="([a-z-]+)"#'));

    $bogus = ui_http_get('/', ['Cookie: theme=not-a-theme']);
    $t->equals('unknown cookie falls back to the dark default', 'emerald-dark', ui_attr($bogus['body'], '#data-theme="([a-z-]+)"#'));

    $legacy = ui_http_get('/', ['Cookie: theme=royal-ivory']);
    $t->equals('removed theme cookie is ignored', 'emerald-dark', ui_attr($legacy['body'], '#data-theme="([a-z-]+)"#'));

    // Configured theme (admin setting) is used when no cookie exists.
    $pdo->prepare("UPDATE site_settings SET setting_value = 'emerald-white' WHERE setting_key = 'site.active_theme'")->execute();
    $lightConfigured = ui_http_get('/');
    $t->equals('configured theme overrides the default', 'emerald-white', ui_attr($lightConfigured['body'], '#data-theme="([a-z-]+)"#'));
    $pdo->prepare('UPDATE site_settings SET setting_value = :theme WHERE setting_key = :key')
        ->execute(['theme' => $originalTheme, 'key' => 'site.active_theme']);

    // -----------------------------------------------------------------------
    $t->section('Jalali (Solar Hijri) conversion');

    $pairs = [
        '2024-03-20' => [1403, 1, 1],
        '2024-03-19' => [1402, 12, 29],
        '1979-02-11' => [1357, 11, 22],
        '2023-03-21' => [1402, 1, 1],
        '2025-03-21' => [1404, 1, 1],
    ];

    foreach ($pairs as $gregorian => [$jy, $jm, $jd]) {
        $converted = Jalali::fromGregorian(
            (int) substr($gregorian, 0, 4),
            (int) substr($gregorian, 5, 2),
            (int) substr($gregorian, 8, 2)
        );

        $t->equals(
            $gregorian . ' -> ' . $jy . '-' . $jm . '-' . $jd,
            [$jy, $jm, $jd],
            $converted
        );
    }

    $t->equals('month names are Persian', 'فروردین', Jalali::MONTHS[1]);
    $t->ok('formatted date contains a Persian month', str_contains(Jalali::format('2024-03-20', 'j F Y'), 'فروردین'));
    $t->ok('fa_num converts digits', fa_num(1403) === '۱۴۰۳' && fa_num('09') === '۰۹');

    // -----------------------------------------------------------------------
    $t->section('Fixtures for detail pages');

    $cover = ui_webp(UPLOADS_PATH);
    $coverFiles[] = $cover['path'];

    $pdo->prepare(
        'INSERT INTO portfolio_items
            (title, slug, category, summary, description, cover_image, tech_tags, links, status, is_featured, meta_title, meta_description, sort_order, created_at, updated_at)
         VALUES
            (:title, :slug, :category, :summary, :description, :cover, :tags, :links, :status, 1, "", "", 1, :created, NOW())'
    )->execute([
        'title'       => 'UI Test Project',
        'slug'        => 'ui-test-project',
        'category'    => 'website',
        'summary'     => 'خلاصه تستی رابط کاربری',
        'description' => "## توضیح\n\nمتن تستی برای بررسی تایپوگرافی.",
        'cover'       => $cover['path'],
        'tags'        => json_encode(['PHP', 'Docker'], JSON_UNESCAPED_UNICODE),
        'links'       => json_encode(['demo' => 'https://example.com'], JSON_UNESCAPED_UNICODE),
        'status'      => 'completed',
        'created'     => date('Y-m-d H:i:s', strtotime('2024-03-20 10:00:00')),
    ]);
    $portfolioId = (int) $pdo->lastInsertId();

    $adminId    = (int) $pdo->query('SELECT id FROM admins LIMIT 1')->fetchColumn();
    $categoryId = (int) $pdo->query("SELECT id FROM blog_categories WHERE slug = 'programming' LIMIT 1")->fetchColumn();

    $pdo->prepare(
        "INSERT INTO posts
            (author_id, category_id, title, slug, excerpt, content, cover_image, tags, reading_time, status, views, published_at, created_at, updated_at)
         VALUES
            (:author, :category, :title, :slug, :excerpt, :content, :cover, :tags, 6, 'published', 17, :published, :created, NOW())"
    )->execute([
        'author'    => $adminId,
        'category'  => $categoryId > 0 ? $categoryId : null,
        'title'     => 'UI Test Post',
        'slug'      => 'ui-test-post',
        'excerpt'   => 'خلاصه تستی مقاله رابط کاربری',
        'content'   => "## تیتر\n\nمتن **تست**.\n\n<script>alert('xss')</script>",
        'cover'     => $cover['path'],
        'tags'      => json_encode(['PHP'], JSON_UNESCAPED_UNICODE),
        'published' => date('Y-m-d H:i:s', strtotime('2024-03-20 12:00:00')),
        'created'   => date('Y-m-d H:i:s', strtotime('2024-03-20 12:00:00')),
        'created'   => date('Y-m-d H:i:s', strtotime('2024-03-20 12:00:00')),
    ]);
    $postId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO skills (name, category, level, sort_order) VALUES (:name, :category, 80, 1)')
        ->execute(['name' => 'UI Test Skill', 'category' => 'backend']);

    $t->ok('fixtures created', $portfolioId > 0 && $postId > 0);

    // -----------------------------------------------------------------------
    $t->section('Public pages render (200, no 5xx)');

    $routes = [
        '/', '/about', '/portfolio', '/portfolio/website', '/portfolio/app',
        '/portfolio/game', '/portfolio/software', '/portfolio/ui-test-project',
        '/blog', '/blog/category/programming', '/blog/ui-test-post',
        '/sitemap.xml', '/robots.txt',
    ];

    foreach ($routes as $route) {
        $response = ui_http_get($route);
        $ok = $response['status'] === 200
            && !str_contains($response['body'], 'Internal Server Error')
            && !str_contains($response['body'], 'Fatal error')
            && !str_contains($response['body'], 'Warning:');

        $t->ok('GET ' . $route . ' -> ' . $response['status'], $ok);
    }

    // -----------------------------------------------------------------------
    $t->section('CSP safety and markup quality');

    $pages = [
        '/' => $home['body'],
        '/about' => ui_http_get('/about')['body'],
        '/portfolio' => ui_http_get('/portfolio')['body'],
        '/portfolio/ui-test-project' => ui_http_get('/portfolio/ui-test-project')['body'],
        '/blog' => ui_http_get('/blog')['body'],
        '/blog/ui-test-post' => ui_http_get('/blog/ui-test-post')['body'],
    ];

    foreach ($pages as $path => $html) {
        $t->ok('no inline style attribute on ' . $path, substr_count($html, 'style="') === 0, (string) substr_count($html, 'style="'));
    }

    $postHtml = $pages['/blog/ui-test-post'];
    $t->ok('markdown content escapes raw <script>', !str_contains($postHtml, "<script>alert('xss')</script>"));
    $t->ok('escaped script text is visible', str_contains($postHtml, '&lt;script&gt;'));

    // -----------------------------------------------------------------------
    $t->section('Persian encoding (UTF-8, no mojibake)');

    foreach ($pages as $path => $html) {
        $t->ok('valid UTF-8 on ' . $path, mb_check_encoding($html, 'UTF-8'));
        $t->ok(
            'no double-encoded text on ' . $path,
            !str_contains($html, "\xC3\x98") && !str_contains($html, "\xC3\x99") && !str_contains($html, "\xC3\x83"),
            'mojibake bytes found'
        );
        $t->ok('html declares charset=utf-8 on ' . $path, stripos($html, 'charset="utf-8"') !== false || stripos($html, 'charset=utf-8') !== false);
    }

    $t->ok('css file is valid UTF-8', mb_check_encoding($css['body'], 'UTF-8'));
    $t->ok('theme.js is valid UTF-8', mb_check_encoding($js['body'], 'UTF-8'));

    $contentType = strtolower((string) ($home['headers']['content-type'] ?? ''));
    $t->ok('response header declares UTF-8', str_contains($contentType, 'charset=utf-8'), $contentType);

    $csp = (string) ($home['headers']['content-security-policy'] ?? '');
    $t->ok('CSP header present', $csp !== '');
    $t->ok('CSP forbids inline scripts', !str_contains($csp, "script-src 'unsafe-inline'"));
    $t->ok('CSP forbids inline styles', !str_contains($csp, "style-src 'unsafe-inline'"));
    $t->ok('CSP allows self-hosted assets', str_contains($csp, "script-src 'self'") && str_contains($csp, "style-src 'self'"));

    $t->ok('header exposes the pill navbar and theme switcher', str_contains($home['body'], 'class="header-pill"') && str_contains($home['body'], 'class="theme-switch"'));
    $t->ok('home has unique h1', substr_count($home['body'], '<h1') === 1);
    $t->ok('home renders hero, services, timeline, and why-me sections', str_contains($home['body'], 'class="hero-stage"') && str_contains($home['body'], 'class="dark-band"') && str_contains($home['body'], 'class="timeline-list"') && str_contains($home['body'], 'class="why-band"'));
    $t->ok('footer has four columns', substr_count($home['body'], 'class="footer-col"') === 4);
    $t->ok('footer shows the Jalali year', preg_match('/© [۰-۹]{4}/u', $home['body']) === 1);
    $t->ok('posts use Jalali month names', str_contains($pages['/blog/ui-test-post'], 'فروردین'));
    $t->ok('posts show Persian digits for the year', str_contains($pages['/blog/ui-test-post'], '۱۴۰۳'));

    // -----------------------------------------------------------------------
    $t->section('SEO layer still intact (phase 4)');

    $t->ok('home keeps canonical', str_contains($home['body'], 'rel="canonical"'));
    $t->ok('home keeps og:locale fa_IR', str_contains($home['body'], 'og:locale" content="fa_IR"'));
    $t->ok('home keeps JSON-LD', str_contains($home['body'], 'application/ld+json'));
    $t->ok('post keeps BlogPosting schema', str_contains($postHtml, 'BlogPosting'));

    // -----------------------------------------------------------------------
    $t->section('Regression: phases 2, 3 and 4');

    foreach ([
        'phase2' => '/var/www/tests/phase2_test.php',
        'phase3' => '/var/www/tests/phase3_test.php',
        'phase4' => '/var/www/tests/phase4_test.php',
    ] as $label => $script) {
        $output = [];
        $code   = 0;
        exec('php ' . escapeshellarg($script) . ' 2>&1', $output, $code);
        $text    = implode("\n", $output);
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

    if ($postId > 0) {
        $pdo->prepare('DELETE FROM posts WHERE id = :id')->execute(['id' => $postId]);
    }

    $pdo->exec("DELETE FROM skills WHERE name LIKE 'UI Test%'");

    foreach ($coverFiles as $file) {
        Storage::delete($file);
    }

    $pdo->prepare('UPDATE site_settings SET setting_value = :theme WHERE setting_key = :key')
        ->execute(['theme' => $originalTheme, 'key' => 'site.active_theme']);

    echo '  INFO  fixtures removed, theme setting restored', PHP_EOL;
}

exit($t->summary());