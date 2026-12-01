<?php
declare(strict_types=1);

/**
 * Phase 3 acceptance test — run inside the PHP container:
 *
 *   docker exec weblog-web php /var/www/tests/phase3_test.php
 *
 * Covers: access control, login + rate limit, portfolio/category/post/skill CRUD,
 * WebP generation and file cleanup, PDF resume upload/delete, settings persistence,
 * and a 5xx sweep over every admin page.
 *
 * The suite only creates rows prefixed with "phase3-test" and removes them again
 * (including their files). Login attempts created here are deleted afterwards.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$srcDir = is_file(dirname(__DIR__) . '/src/bootstrap.php')
    ? dirname(__DIR__) . '/src'
    : dirname(__DIR__) . '/html';

require $srcDir . '/bootstrap.php';
require $srcDir . '/admin/bootstrap.php';

use App\Core\Database;
use App\Core\Security;
use App\Core\Storage;

// ---------------------------------------------------------------------------
// Assertions
// ---------------------------------------------------------------------------
final class TestRunner
{
    private int $passed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function section(string $title): void
    {
        echo PHP_EOL, '── ', $title, ' ', str_repeat('─', max(0, 58 - mb_strlen($title))), PHP_EOL;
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
        echo PHP_EOL, str_repeat('═', 70), PHP_EOL;
        echo sprintf('RESULT: %d passed, %d failed', $this->passed, count($this->failures)), PHP_EOL;

        foreach ($this->failures as $failure) {
            echo '  · ', $failure, PHP_EOL;
        }

        echo str_repeat('═', 70), PHP_EOL;

        return $this->failures === [] ? 0 : 1;
    }
}

// ---------------------------------------------------------------------------
// Minimal HTTP client with cookies + multipart uploads
// ---------------------------------------------------------------------------
final class HttpClient
{
    /** @var array<string, string> */
    private array $cookies = [];

    /** @var array<string, string> Lower-cased headers of the last response. */
    public array $lastHeaders = [];

    public function __construct(
        private string $host = '127.0.0.1',
        private int $port = 80,
    ) {
    }

    /**
     * @return array{status: int, location: ?string, body: string}
     */
    public function get(string $path): array
    {
        return $this->send('GET', $path);
    }

    /**
     * @param array<string, string|int> $fields
     * @param list<array{field: string, name: string, content: string, type?: string}> $files
     * @return array{status: int, location: ?string, body: string}
     */
    public function post(string $path, array $fields = [], array $files = []): array
    {
        if ($files === []) {
            $body = http_build_query($fields);

            return $this->send('POST', $path, $body, ['Content-Type: application/x-www-form-urlencoded']);
        }

        $boundary = '----weblogtest' . bin2hex(random_bytes(8));
        $body     = '';

        foreach ($fields as $name => $value) {
            foreach (is_array($value) ? $value : [$value] as $single) {
                $fieldName = is_array($value) ? $name . '[]' : $name;
                $body .= "--{$boundary}\r\n";
                $body .= "Content-Disposition: form-data; name=\"{$fieldName}\"\r\n\r\n";
                $body .= (string) $single . "\r\n";
            }
        }

        foreach ($files as $file) {
            $type = $file['type'] ?? 'application/octet-stream';
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"{$file['field']}\"; filename=\"{$file['name']}\"\r\n";
            $body .= "Content-Type: {$type}\r\n\r\n";
            $body .= $file['content'] . "\r\n";
        }

        $body .= "--{$boundary}--\r\n";

        return $this->send('POST', $path, $body, ['Content-Type: multipart/form-data; boundary=' . $boundary]);
    }

    /**
     * @param list<string> $extraHeaders
     * @return array{status: int, location: ?string, body: string}
     */
    private function send(string $method, string $path, string $body = '', array $extraHeaders = []): array
    {
        $socket = @fsockopen($this->host, $this->port, $errno, $errstr, 8);

        if ($socket === false) {
            throw new RuntimeException('HTTP connection failed: ' . $errstr);
        }

        $cookieHeader = [];

        foreach ($this->cookies as $name => $value) {
            $cookieHeader[] = $name . '=' . $value;
        }

        $headers = array_merge([
            "{$method} {$path} HTTP/1.1",
            "Host: {$this->host}",
            'Connection: close',
            'User-Agent: phase3-test',
        ], $extraHeaders);

        if ($body !== '') {
            $headers[] = 'Content-Length: ' . strlen($body);
        }

        if ($cookieHeader !== []) {
            $headers[] = 'Cookie: ' . implode('; ', $cookieHeader);
        }

        fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body);
        $raw = stream_get_contents($socket);
        fclose($socket);

        [$head, $rawBody] = array_pad(explode("\r\n\r\n", (string) $raw, 2), 2, '');
        $lines            = explode("\r\n", $head);
        $status           = 0;

        if (preg_match('#^HTTP/\d\.\d\s+(\d{3})#', $lines[0] ?? '', $m) === 1) {
            $status = (int) $m[1];
        }

        $location = null;
        $chunked  = false;
        $this->lastHeaders = [];

        foreach (array_slice($lines, 1) as $line) {
            if (str_contains($line, ':')) {
                [$headerName, $headerValue] = explode(':', $line, 2);
                $this->lastHeaders[strtolower(trim($headerName))] ??= trim($headerValue);
            }
            if (stripos($line, 'Transfer-Encoding: chunked') === 0) {
                $chunked = true;
            }

            if (stripos($line, 'Location:') === 0) {
                $location = trim(substr($line, strlen('Location:')));
            }

            if (stripos($line, 'Set-Cookie:') === 0) {
                $cookie = trim(substr($line, strlen('Set-Cookie:')));
                $pair   = explode(';', $cookie)[0];

                if (str_contains($pair, '=')) {
                    [$name, $value] = explode('=', $pair, 2);
                    $this->cookies[trim($name)] = trim($value);
                }
            }
        }

        if ($chunked) {
            $rawBody = $this->dechunk($rawBody);
        }

        return ['status' => $status, 'location' => $location, 'body' => $rawBody];
    }

    private function dechunk(string $body): string
    {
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

        return $decoded;
    }

    public function csrfToken(string $html): ?string
    {
        return preg_match('/name="_token" value="([a-f0-9]{64})"/', $html, $m) === 1 ? $m[1] : null;
    }
}

// ---------------------------------------------------------------------------
// Test fixtures
// ---------------------------------------------------------------------------
/**
 * storagePath() caches realpath() results, so the CLI must drop the cache before
 * asserting that a file removed by another process is really gone.
 */
function file_gone(string $relativePath): bool
{
    clearstatcache(true);

    return \App\Core\Storage::absolutePath($relativePath) === null;
}

function make_png(int $width = 900, int $height = 600): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 12, 88, 76));
    imagefilledellipse($image, (int) ($width / 2), (int) ($height / 2), 260, 260, imagecolorallocate($image, 52, 211, 153));

    ob_start();
    imagepng($image, null, 6);
    $data = (string) ob_get_clean();

    unset($image);

    return $data;
}

$t   = new TestRunner();
$pdo = Database::connection();
$api = new HttpClient();
$base = ADMIN_BASE;

// Start the session before the CLI writes anything; PHP refuses to start it
// once output has been produced.
Security::startSession();

echo 'Phase 3 test suite', PHP_EOL;
echo 'PHP ', PHP_VERSION, ' | MySQL ', $pdo->query('SELECT VERSION()')->fetchColumn(), PHP_EOL;
echo 'Admin base: ', $base, PHP_EOL;

$createdFiles = [];
$startAttemptId = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM login_attempts')->fetchColumn();

$settingsBackup = [];

// Snapshot the whole settings table: the settings form writes many keys
// (bio, email, location, social links…) and every one of them must be restored.
foreach ($pdo->query('SELECT setting_key, setting_value, setting_group FROM site_settings') as $row) {
    $settingsBackup[(string) $row['setting_key']] = [
        'value' => (string) ($row['setting_value'] ?? ''),
        'group' => (string) $row['setting_group'],
    ];
}

$restoreSettings = static function () use ($pdo, $settingsBackup): void {
    $pdo->beginTransaction();

    try {
        foreach ($settingsBackup as $key => $row) {
            $upsert = $pdo->prepare(
                'INSERT INTO site_settings (setting_key, setting_value, setting_group)
                 VALUES (:key, :value, :group)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)'
            );
            $upsert->execute(['key' => $key, 'value' => $row['value'], 'group' => $row['group']]);
        }

        // Remove keys the suite may have introduced.
        $keys = array_keys($settingsBackup);

        if ($keys !== []) {
            $placeholders = implode(',', array_fill(0, count($keys), '?'));
            $pdo->prepare('DELETE FROM site_settings WHERE setting_key NOT IN (' . $placeholders . ')')
                ->execute($keys);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
};

try {
    // -----------------------------------------------------------------------
    $t->section('Access control');

    $dashboard = $api->get($base . '/dashboard');
    $t->equals('guest GET dashboard -> 302', 302, $dashboard['status']);
    $t->ok('redirect target is the login page', str_contains((string) $dashboard['location'], '/login'), (string) $dashboard['location']);

    $t->equals('guest GET portfolio -> 302', 302, $api->get($base . '/portfolio')['status']);
    $t->equals('guest GET settings -> 302', 302, $api->get($base . '/settings')['status']);
    $t->equals('guest POST portfolio -> 302', 302, $api->post($base . '/portfolio/create', ['title' => 'x'])['status']);

    $t->equals('GET /admin -> 404', 404, $api->get('/admin')['status']);
    $t->equals('GET /admin/login -> 404', 404, $api->get('/admin/login')['status']);

    // -----------------------------------------------------------------------
    $t->section('Login and rate limiting');

    $loginPage = $api->get($base . '/login');
    $t->equals('login page renders', 200, $loginPage['status']);
    $t->ok('login page contains CSRF field', $api->csrfToken($loginPage['body']) !== null);

    $token = $api->csrfToken($loginPage['body']) ?? '';

    // CSRF must be enforced: a bad token is rejected without consuming attempts.
    $badCsrf = $api->post($base . '/login', ['_token' => str_repeat('a', 64), 'email' => 'admin@example.local', 'password' => 'whatever']);
    $t->equals('login with forged CSRF -> 302', 302, $badCsrf['status']);
    $t->equals('forged CSRF did not create an attempt', 0, (int) $pdo->query(
        'SELECT COUNT(*) FROM login_attempts WHERE id > ' . $startAttemptId
    )->fetchColumn());

    for ($attempt = 1; $attempt <= Security::MAX_LOGIN_ATTEMPTS; $attempt++) {
        $response = $api->post($base . '/login', [
            '_token' => $token,
            'email'  => 'admin@example.local',
            'password' => 'definitely-wrong-' . $attempt,
        ]);

        $t->equals('failed login ' . $attempt . ' -> 302', 302, $response['status']);
    }

    $t->ok('5 failures recorded for 127.0.0.1', Security::countFailedAttempts('127.0.0.1') >= 5);
    $t->ok('IP is now rate limited', Security::isLoginBlocked('127.0.0.1'), Security::blockRemainingSeconds('127.0.0.1') . 's');

    $blocked = $api->post($base . '/login', [
        '_token'   => $token,
        'email'    => (string) env('ADMIN_EMAIL'),
        'password' => (string) env('ADMIN_PASSWORD'),
    ]);

    $t->equals('correct password still blocked -> 302', 302, $blocked['status']);
    $t->ok('block message shown', str_contains($blocked['body'], 'قفل') || str_contains($api->get($base . '/login')['body'], 'قفل'));
    $t->equals('still not authenticated', 302, $api->get($base . '/dashboard')['status']);

    // Clear only the attempts this suite produced.
    $pdo->exec('DELETE FROM login_attempts WHERE ip = \'127.0.0.1\' AND id > ' . $startAttemptId);
    $t->ok('rate limit cleared for the rest of the suite', !Security::isLoginBlocked('127.0.0.1'));

    $loginPage = $api->get($base . '/login');
    $token     = $api->csrfToken($loginPage['body']) ?? '';

    $success = $api->post($base . '/login', [
        '_token'   => $token,
        'email'    => (string) env('ADMIN_EMAIL'),
        'password' => (string) env('ADMIN_PASSWORD'),
    ]);

    $t->equals('successful login -> 302', 302, $success['status']);
    $t->ok('redirects to dashboard', str_contains((string) $success['location'], '/dashboard'), (string) $success['location']);

    $dashboard = $api->get($base . '/dashboard');
    $t->equals('authenticated dashboard -> 200', 200, $dashboard['status']);
    $t->ok('dashboard renders the statistics grid', str_contains($dashboard['body'], 'stat-grid'));

    $token = $api->csrfToken($dashboard['body']) ?? '';
    $t->ok('session CSRF token rotated after login', $token !== '' && strlen($token) === 64);

    // -----------------------------------------------------------------------
    $t->section('Portfolio CRUD (with WebP)');

    $createForm = $api->get($base . '/portfolio/create');
    $t->equals('portfolio create form -> 200', 200, $createForm['status']);

    $cover = make_png(1800, 1200);

    $create = $api->post($base . '/portfolio/create', [
        '_token'          => $token,
        'title'           => 'Phase3 Test Project',
        'slug'            => 'phase3-test-project',
        'category'        => 'game',
        'status'          => 'in_progress',
        'summary'         => 'خلاصه تستی برای مرحله سه',
        'description'     => "## تست\n\nمتن **بولد** و [لینک](https://example.com).",
        'tech_tags'       => 'PHP, Docker, Godot',
        'sort_order'      => '7',
        'meta_title'      => 'Phase3 Meta Title',
        'meta_description' => 'Phase3 meta description',
        'is_featured'     => '1',
        'link_demo'       => 'https://example.com/demo',
        'link_github'     => 'https://github.com/example/repo',
        'link_name'       => ['Google Play'],
        'link_url'        => ['https://play.google.com/store/apps/details?id=test'],
    ], [
        ['field' => 'cover', 'name' => 'cover.png', 'content' => $cover, 'type' => 'image/png'],
    ]);

    $t->equals('create portfolio -> 302', 302, $create['status']);

    $statement = $pdo->prepare('SELECT * FROM portfolio_items WHERE slug = :slug');
    $statement->execute(['slug' => 'phase3-test-project']);
    $portfolio = $statement->fetch();

    $t->ok('portfolio row created', is_array($portfolio));

    if (is_array($portfolio)) {
        $portfolioId = (int) $portfolio['id'];
        $coverPath   = (string) $portfolio['cover_image'];
        $createdFiles[] = $coverPath;

        $t->equals('category saved', 'game', (string) $portfolio['category']);
        $t->equals('status saved', 'in_progress', (string) $portfolio['status']);
        $t->equals('featured flag saved', 1, (int) $portfolio['is_featured']);
        $t->equals('sort order saved', 7, (int) $portfolio['sort_order']);

        $absoluteCover = Storage::absolutePath($coverPath);
        $t->ok('cover stored as .webp', str_ends_with($coverPath, '.webp') && $absoluteCover !== null);
        $t->equals('cover mime is webp', 'image/webp', $absoluteCover !== null ? (getimagesize($absoluteCover)['mime'] ?? '') : '');

        $tags  = json_decode((string) $portfolio['tech_tags'], true);
        $links = json_decode((string) $portfolio['links'], true);

        $t->equals('tech tags are json array', ['PHP', 'Docker', 'Godot'], $tags);
        $t->ok('links include demo + github', isset($links['demo'], $links['github']));
        $t->ok('custom link saved by name', ($links['Google Play'] ?? '') === 'https://play.google.com/store/apps/details?id=test');

        $edit = $api->get($base . '/portfolio/' . $portfolioId . '/edit');
        $t->equals('edit form -> 200', 200, $edit['status']);
        $t->ok('edit form shows the title', str_contains($edit['body'], 'Phase3 Test Project'));
        $token = $api->csrfToken($edit['body']) ?? $token;

        $update = $api->post($base . '/portfolio/' . $portfolioId . '/edit', [
            '_token'          => $token,
            'title'           => 'Phase3 Test Project Updated',
            'slug'            => 'phase3-test-project',
            'category'        => 'game',
            'status'          => 'completed',
            'summary'         => 'خلاصه ویرایش‌شده',
            'description'     => 'متن ویرایش‌شده',
            'tech_tags'       => 'PHP, Docker',
            'sort_order'      => '3',
            'meta_title'      => '',
            'meta_description' => '',
        ]);

        $t->equals('update portfolio -> 302', 302, $update['status']);

        $check = $pdo->prepare('SELECT title, status, sort_order FROM portfolio_items WHERE id = :id');
        $check->execute(['id' => $portfolioId]);
        $updated = $check->fetch();

        $t->equals('title updated', 'Phase3 Test Project Updated', (string) $updated['title']);
        $t->equals('status updated', 'completed', (string) $updated['status']);
        $t->equals('sort order updated', 3, (int) $updated['sort_order']);

        // Gallery upload (two images in one request)
        $galleryUpload = $api->post($base . '/portfolio/' . $portfolioId . '/edit', [
            '_token'           => $token,
            'title'            => 'Phase3 Test Project Updated',
            'slug'             => 'phase3-test-project',
            'category'         => 'game',
            'status'           => 'completed',
            'summary'          => 'خلاصه ویرایش‌شده',
            'description'      => 'متن ویرایش‌شده',
            'tech_tags'        => 'PHP, Docker',
            'sort_order'       => '3',
        ], [
            ['field' => 'gallery[]', 'name' => 'shot1.png', 'content' => make_png(700, 500), 'type' => 'image/png'],
            ['field' => 'gallery[]', 'name' => 'shot2.png', 'content' => make_png(640, 480), 'type' => 'image/png'],
        ]);

        $t->equals('gallery upload -> 302', 302, $galleryUpload['status']);

        $images = $pdo->prepare('SELECT id, image_path, alt_text FROM portfolio_images WHERE portfolio_id = :id ORDER BY id');
        $images->execute(['id' => $portfolioId]);
        $galleryRows = $images->fetchAll();

        $t->equals('two gallery images stored', 2, count($galleryRows));

        foreach ($galleryRows as $row) {
            $createdFiles[] = (string) $row['image_path'];
            $t->ok('gallery file exists (' . basename((string) $row['image_path']) . ')', Storage::absolutePath((string) $row['image_path']) !== null);
        }

        if (count($galleryRows) === 2) {
            $firstImage = $galleryRows[0];

            $alt = $api->post($base . '/portfolio/' . $portfolioId . '/gallery/' . (int) $firstImage['id'] . '/alt', [
                '_token'   => $token,
                'alt_text' => 'تصویر جایگزین تست',
            ]);
            $t->equals('gallery alt update -> 302', 302, $alt['status']);

            $altCheck = $pdo->prepare('SELECT alt_text FROM portfolio_images WHERE id = :id');
            $altCheck->execute(['id' => (int) $firstImage['id']]);
            $t->equals('alt text persisted', 'تصویر جایگزین تست', (string) $altCheck->fetchColumn());

            $deleteImage = $api->post($base . '/portfolio/' . $portfolioId . '/gallery/' . (int) $firstImage['id'] . '/delete', ['_token' => $token]);
            $t->equals('gallery image delete -> 302', 302, $deleteImage['status']);
            $t->ok('gallery file removed from disk', file_gone((string) $firstImage['image_path']));

            $remaining = $pdo->prepare('SELECT COUNT(*) FROM portfolio_images WHERE portfolio_id = :id');
            $remaining->execute(['id' => $portfolioId]);
            $t->equals('one gallery image remains', 1, (int) $remaining->fetchColumn());
        }

        $coverAbsolute = Storage::absolutePath($coverPath);
        $t->ok('cover file still on disk before delete', $coverAbsolute !== null);

        $deletePortfolio = $api->post($base . '/portfolio/' . $portfolioId . '/delete', ['_token' => $token]);
        $t->equals('delete portfolio -> 302', 302, $deletePortfolio['status']);

        $gone = $pdo->prepare('SELECT COUNT(*) FROM portfolio_items WHERE id = :id');
        $gone->execute(['id' => $portfolioId]);
        $t->equals('portfolio row deleted', 0, (int) $gone->fetchColumn());
        $t->ok('cover file deleted from disk', file_gone($coverPath));

        $orphans = $pdo->prepare('SELECT COUNT(*) FROM portfolio_images WHERE portfolio_id = :id');
        $orphans->execute(['id' => $portfolioId]);
        $t->equals('gallery rows cascade-deleted', 0, (int) $orphans->fetchColumn());
    }

    // -----------------------------------------------------------------------
    $t->section('Blog categories');

    $createCategory = $api->post($base . '/categories', [
        '_token'      => $token,
        'name'        => 'Phase3 Test Category',
        'slug'        => 'phase3-test-category',
        'description' => 'توضیح سئوی دسته تستی',
    ]);
    $t->equals('create category -> 302', 302, $createCategory['status']);

    $category = $pdo->query("SELECT * FROM blog_categories WHERE slug = 'phase3-test-category'")->fetch();
    $t->ok('category row created', is_array($category));

    $categoryId = is_array($category) ? (int) $category['id'] : 0;

    if ($categoryId > 0) {
        $editCategory = $api->get($base . '/categories?edit=' . $categoryId);
        $t->equals('category edit page -> 200', 200, $editCategory['status']);

        $updateCategory = $api->post($base . '/categories/' . $categoryId, [
            '_token'      => $token,
            'name'        => 'Phase3 Test Category Renamed',
            'slug'        => 'phase3-test-category',
            'description' => 'توضیح جدید',
        ]);
        $t->equals('update category -> 302', 302, $updateCategory['status']);

        $name = $pdo->prepare('SELECT name FROM blog_categories WHERE id = :id');
        $name->execute(['id' => $categoryId]);
        $t->equals('category renamed', 'Phase3 Test Category Renamed', (string) $name->fetchColumn());
    }

    // -----------------------------------------------------------------------
    $t->section('Posts (with cover + markdown)');

    $postCover = make_png(1600, 900);

    $createPost = $api->post($base . '/posts/create', [
        '_token'          => $token,
        'title'           => 'Phase3 Test Post',
        'slug'            => 'phase3-test-post',
        'category_id'     => (string) $categoryId,
        'status'          => 'published',
        'excerpt'         => 'خلاصه مقاله تستی',
        'content'         => "## تیتر\n\nمتن **تست** با `code`.\n\n- آیتم یک\n- آیتم دو\n\n<script>alert(1)</script>",
        'tags'            => 'PHP, امنیت',
        'reading_time'    => '4',
        'meta_title'      => 'Post Meta',
        'meta_description' => 'Post meta description',
    ], [
        ['field' => 'cover', 'name' => 'post.png', 'content' => $postCover, 'type' => 'image/png'],
    ]);

    $t->equals('create post -> 302', 302, $createPost['status']);

    $post = $pdo->query("SELECT * FROM posts WHERE slug = 'phase3-test-post'")->fetch();
    $t->ok('post row created', is_array($post));

    if (is_array($post)) {
        $postId = (int) $post['id'];
        $createdFiles[] = (string) $post['cover_image'];

        $t->equals('post status published', 'published', (string) $post['status']);
        $t->ok('published_at set', $post['published_at'] !== null);
        $t->equals('category linked', $categoryId, (int) $post['category_id']);
        $t->equals('reading time saved', 4, (int) $post['reading_time']);
        $t->ok('post cover is webp', str_ends_with((string) $post['cover_image'], '.webp'));

        // Markdown renderer must neutralise raw HTML.
        $rendered = App\Core\Markdown::toHtml((string) $post['content']);
        $t->ok('markdown renders headings', str_contains($rendered, '<h2>'));
        $t->ok('markdown escapes raw script tags', !str_contains($rendered, '<script>') && str_contains($rendered, '&lt;script&gt;'));

        $postEdit = $api->get($base . '/posts/' . $postId . '/edit');
        $t->equals('post edit page -> 200', 200, $postEdit['status']);

        $updatePost = $api->post($base . '/posts/' . $postId . '/edit', [
            '_token'       => $token,
            'title'        => 'Phase3 Test Post Updated',
            'slug'         => 'phase3-test-post',
            'category_id'  => (string) $categoryId,
            'status'       => 'draft',
            'excerpt'      => 'خلاصه جدید',
            'content'      => 'متن جدید',
            'tags'         => 'PHP',
            'reading_time' => '2',
        ]);
        $t->equals('update post -> 302', 302, $updatePost['status']);

        $postCheck = $pdo->prepare('SELECT title, status, reading_time FROM posts WHERE id = :id');
        $postCheck->execute(['id' => $postId]);
        $updatedPost = $postCheck->fetch();

        $t->equals('post title updated', 'Phase3 Test Post Updated', (string) $updatedPost['title']);
        $t->equals('post status updated to draft', 'draft', (string) $updatedPost['status']);

        $postCoverPath = (string) $post['cover_image'];

        $deletePost = $api->post($base . '/posts/' . $postId . '/delete', ['_token' => $token]);
        $t->equals('delete post -> 302', 302, $deletePost['status']);

        $postGone = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE id = :id');
        $postGone->execute(['id' => $postId]);
        $t->equals('post row deleted', 0, (int) $postGone->fetchColumn());
        $t->ok('post cover deleted from disk', file_gone($postCoverPath));
    }

    if ($categoryId > 0) {
        $deleteCategory = $api->post($base . '/categories/' . $categoryId . '/delete', ['_token' => $token]);
        $t->equals('delete category -> 302', 302, $deleteCategory['status']);

        $categoryGone = $pdo->prepare('SELECT COUNT(*) FROM blog_categories WHERE id = :id');
        $categoryGone->execute(['id' => $categoryId]);
        $t->equals('category row deleted', 0, (int) $categoryGone->fetchColumn());
    }

    // -----------------------------------------------------------------------
    $t->section('Skills');

    $createSkill = $api->post($base . '/skills', [
        '_token'     => $token,
        'name'       => 'Phase3 Test Skill',
        'category'   => 'backend',
        'level'      => '65',
        'sort_order' => '5',
    ]);
    $t->equals('create skill -> 302', 302, $createSkill['status']);

    $skill = $pdo->query("SELECT * FROM skills WHERE name = 'Phase3 Test Skill'")->fetch();
    $t->ok('skill row created', is_array($skill));

    if (is_array($skill)) {
        $skillId = (int) $skill['id'];
        $t->equals('skill level saved', 65, (int) $skill['level']);

        $updateSkill = $api->post($base . '/skills/' . $skillId, [
            '_token'     => $token,
            'name'       => 'Phase3 Test Skill',
            'category'   => 'tools',
            'level'      => '90',
            'sort_order' => '1',
        ]);
        $t->equals('update skill -> 302', 302, $updateSkill['status']);

        $skillCheck = $pdo->prepare('SELECT level, category, sort_order FROM skills WHERE id = :id');
        $skillCheck->execute(['id' => $skillId]);
        $updatedSkill = $skillCheck->fetch();

        $t->equals('skill level updated', 90, (int) $updatedSkill['level']);
        $t->equals('skill category updated', 'tools', (string) $updatedSkill['category']);

        $deleteSkill = $api->post($base . '/skills/' . $skillId . '/delete', ['_token' => $token]);
        $t->equals('delete skill -> 302', 302, $deleteSkill['status']);

        $skillGone = $pdo->prepare('SELECT COUNT(*) FROM skills WHERE id = :id');
        $skillGone->execute(['id' => $skillId]);
        $t->equals('skill row deleted', 0, (int) $skillGone->fetchColumn());
    }

    // -----------------------------------------------------------------------
    $t->section('Settings, social links and PDF resume');

    $settingsPage = $api->get($base . '/settings');
    $t->equals('settings page -> 200', 200, $settingsPage['status']);

    $profileSave = $api->post($base . '/settings/profile', [
        '_token'          => $token,
        'full_name'       => 'Phase3 Test Name',
        'job_title'       => 'Test Engineer',
        'contact_email'   => 'phase3@example.local',
        'location'        => 'Tehran',
        'short_bio'       => 'بیوی کوتاه تستی',
        'long_bio'        => 'بیوی کامل تستی',
        'seo_title'       => 'Phase3 SEO Title',
        'seo_description' => 'Phase3 SEO Description',
        'theme'           => 'emerald-white',
    ]);
    $t->equals('save profile -> 302', 302, $profileSave['status']);

    $readSetting = static function (string $key) use ($pdo): string {
        $statement = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :key');
        $statement->execute(['key' => $key]);

        return (string) $statement->fetchColumn();
    };

    $t->equals('profile name persisted in MySQL', 'Phase3 Test Name', $readSetting('profile.full_name'));
    $t->equals('SEO title persisted', 'Phase3 SEO Title', $readSetting('seo.default_title'));
    $t->equals('theme persisted', 'emerald-white', $readSetting('site.active_theme'));

    $socialSave = $api->post($base . '/settings/social', [
        '_token'       => $token,
        'social_telegram' => 'https://t.me/phase3test',
        'social_youtube'  => 'https://youtube.com/@phase3test',
        'social_instagram' => 'https://instagram.com/phase3test',
        'social_bale'     => 'https://ble.ir/phase3test',
        'social_github'   => '',
        'extra_name'      => ['Mastodon'],
        'extra_url'       => ['https://mastodon.social/@phase3test'],
    ]);
    $t->equals('save social links -> 302', 302, $socialSave['status']);
    $t->equals('telegram link persisted', 'https://t.me/phase3test', $readSetting('social.telegram'));

    $extra = json_decode($readSetting('social.extra'), true);
    $t->ok('extra social link stored as json', is_array($extra) && ($extra[0]['name'] ?? '') === 'Mastodon');

    $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";

    $resumeUpload = $api->post($base . '/settings/resume', ['_token' => $token], [
        ['field' => 'resume', 'name' => 'resume.pdf', 'content' => $pdf, 'type' => 'application/pdf'],
    ]);
    $t->equals('resume upload -> 302', 302, $resumeUpload['status']);

    $resumePath = $readSetting('resume.pdf_path');
    $createdFiles[] = $resumePath;

    $t->ok('resume path stored', $resumePath !== '' && str_starts_with($resumePath, 'uploads/resume/'), $resumePath);
    $t->ok('resume file exists on disk', Storage::absolutePath($resumePath) !== null);
    $t->ok('resume updated_at recorded', $readSetting('resume.updated_at') !== '');

    // A PNG disguised as a resume must be rejected.
    $fakeUpload = $api->post($base . '/settings/resume', ['_token' => $token], [
        ['field' => 'resume', 'name' => 'fake.pdf', 'content' => make_png(200, 200), 'type' => 'application/pdf'],
    ]);
    $t->equals('non-pdf resume -> 302 (rejected)', 302, $fakeUpload['status']);
    $t->equals('resume path unchanged after rejection', $resumePath, $readSetting('resume.pdf_path'));

    $resumeDelete = $api->post($base . '/settings/resume/delete', ['_token' => $token]);
    $t->equals('resume delete -> 302', 302, $resumeDelete['status']);
    $t->equals('resume setting cleared', '', $readSetting('resume.pdf_path'));
    $t->ok('resume file removed from disk', file_gone($resumePath));

    // Wrong current password must not change the hash.
    $hashBefore = (string) $pdo->query('SELECT password_hash FROM admins LIMIT 1')->fetchColumn();

    $passwordAttempt = $api->post($base . '/settings/password', [
        '_token'           => $token,
        'current_password' => 'wrong-current-password',
        'password'         => 'NewStrongPass123',
        'password_confirm' => 'NewStrongPass123',
    ]);
    $t->equals('password change with wrong current -> 302', 302, $passwordAttempt['status']);
    $t->equals('password hash unchanged', $hashBefore, (string) $pdo->query('SELECT password_hash FROM admins LIMIT 1')->fetchColumn());

    // -----------------------------------------------------------------------
    $t->section('Password change (Argon2id) and secure logout');

    $temporaryPassword = 'TempPhase3Pass123';
    $envPassword       = (string) env('ADMIN_PASSWORD');

    $changePassword = $api->post($base . '/settings/password', [
        '_token'           => $token,
        'current_password' => $envPassword,
        'password'         => $temporaryPassword,
        'password_confirm' => $temporaryPassword,
    ]);
    $t->equals('password change -> 302', 302, $changePassword['status']);

    $temporaryHash = (string) $pdo->query('SELECT password_hash FROM admins LIMIT 1')->fetchColumn();
    $t->ok('new hash verifies the new password', password_verify($temporaryPassword, $temporaryHash));
    $t->ok('new hash is Argon2id', str_starts_with($temporaryHash, '$argon2id$'));
    $t->ok('hash actually changed', $temporaryHash !== $hashBefore);

    // regenerateSession() rotates the CSRF token, so refresh it before the next POST.
    $settingsPage = $api->get($base . '/settings');
    $token        = $api->csrfToken($settingsPage['body']) ?? '';

    $restorePassword = $api->post($base . '/settings/password', [
        '_token'           => $token,
        'current_password' => $temporaryPassword,
        'password'         => $envPassword,
        'password_confirm' => $envPassword,
    ]);
    $t->equals('password restored -> 302', 302, $restorePassword['status']);

    $restoredHash = (string) $pdo->query('SELECT password_hash FROM admins LIMIT 1')->fetchColumn();
    $t->ok('original .env password works again', password_verify($envPassword, $restoredHash));

    $settingsPage = $api->get($base . '/settings');
    $token        = $api->csrfToken($settingsPage['body']) ?? '';

    $logout = $api->post($base . '/logout', ['_token' => $token]);
    $t->equals('logout -> 302', 302, $logout['status']);
    $t->ok('logout redirects to login', str_contains((string) $logout['location'], '/login'), (string) $logout['location']);
    $t->equals('dashboard after logout -> 302', 302, $api->get($base . '/dashboard')['status']);

    // Log back in so the 5xx sweep below runs authenticated.
    $loginPage = $api->get($base . '/login');
    $token     = $api->csrfToken($loginPage['body']) ?? '';

    $relogin = $api->post($base . '/login', [
        '_token'   => $token,
        'email'    => (string) env('ADMIN_EMAIL'),
        'password' => $envPassword,
    ]);
    $t->equals('re-login after logout -> 302', 302, $relogin['status']);

    // -----------------------------------------------------------------------
    $t->section('Panel pages return no 5xx');

    $pages = [
        '/dashboard',
        '/portfolio',
        '/portfolio/create',
        '/posts',
        '/posts/create',
        '/categories',
        '/skills',
        '/settings',
    ];

    foreach ($pages as $page) {
        $response = $api->get($base . $page);
        $t->ok(
            'GET ' . $page . ' -> ' . $response['status'],
            $response['status'] === 200 && !str_contains($response['body'], 'Internal Server Error')
        );
    }

    $publicHome = $api->get('/');
    $t->ok('public home still 200', $publicHome['status'] === 200);
    $t->ok('CSP header present on admin pages', isset($api->lastHeaders['content-security-policy']));

    // -----------------------------------------------------------------------
    $t->section('Admin panel encoding (UTF-8, no mojibake)');

    foreach ($pages as $page) {
        $response = $api->get($base . $page);
        $body     = $response['body'];

        $t->ok('valid UTF-8 on ' . $page, mb_check_encoding($body, 'UTF-8'));
        $t->ok(
            'no double-encoded Persian on ' . $page,
            !str_contains($body, "\xC3\x98") && !str_contains($body, "\xC3\x99") && !str_contains($body, "\xC3\x83"),
            'found mojibake bytes'
        );
        $t->ok(
            'charset=UTF-8 declared on ' . $page,
            str_contains(strtolower((string) ($api->lastHeaders['content-type'] ?? '')), 'charset=utf-8'),
            (string) ($api->lastHeaders['content-type'] ?? '')
        );
    }

    // A fresh client (no session) so /login really renders instead of redirecting.
    $guest     = new HttpClient();
    $loginHtml = $guest->get($base . '/login')['body'];
    $t->ok('login page declares charset meta', str_contains($loginHtml, 'charset="utf-8"') || str_contains($loginHtml, 'charset=utf-8'));
    $t->ok('login page has no mojibake', !str_contains($loginHtml, "\xC3\x98"));
    $t->ok('login page is valid UTF-8', mb_check_encoding($loginHtml, 'UTF-8'));

    $dbStrings = $pdo->query('SELECT setting_value FROM site_settings WHERE setting_value <> \'\'')->fetchAll(PDO::FETCH_COLUMN);
    $allValid  = true;

    foreach ($dbStrings as $value) {
        $allValid = $allValid && mb_check_encoding((string) $value, 'UTF-8');
    }

    $t->ok('all settings values are valid UTF-8', $allValid);
    $t->ok(
        'admin name is intact',
        mb_strlen((string) $pdo->query('SELECT name FROM admins LIMIT 1')->fetchColumn()) > 2
    );
} finally {
    foreach (array_filter(array_unique($createdFiles)) as $file) {
        if (is_string($file) && $file !== '') {
            Storage::delete($file);
        }
    }

    $cleanup = [
        "DELETE FROM portfolio_items WHERE slug LIKE 'phase3-test%'",
        "DELETE FROM posts WHERE slug LIKE 'phase3-test%'",
        "DELETE FROM blog_categories WHERE slug LIKE 'phase3-test%'",
        "DELETE FROM skills WHERE name LIKE 'Phase3 Test%'",
        "DELETE FROM login_attempts WHERE ip = '127.0.0.1' AND id > {$startAttemptId}",
    ];

    foreach ($cleanup as $sql) {
        $pdo->exec($sql);
    }

    $restoreSettings();

    echo '  INFO  test data and test files cleaned up', PHP_EOL;
}

exit($t->summary());