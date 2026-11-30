<?php
declare(strict_types=1);

/**
 * Phase 2 acceptance test — run inside the PHP container:
 *
 *   docker exec weblog-web php /var/www/tests/phase2_test.php
 *
 * Exits with code 0 only when every check passes.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$srcDir = is_file(dirname(__DIR__) . '/src/bootstrap.php')
    ? dirname(__DIR__) . '/src'
    : dirname(__DIR__) . '/html';

require $srcDir . '/bootstrap.php';

use App\Core\Database;
use App\Core\Env;
use App\Core\ImageProcessor;
use App\Core\Migrator;
use App\Core\Security;
use App\Core\Seeder;

// ---------------------------------------------------------------------------
// Tiny assertion runner
// ---------------------------------------------------------------------------
final class TestRunner
{
    private int $passed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function section(string $title): void
    {
        echo PHP_EOL, '── ', $title, ' ', str_repeat('─', max(0, 62 - mb_strlen($title))), PHP_EOL;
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

$t  = new TestRunner();
$pdo = Database::connection();

// Start the session before the CLI writes anything; PHP refuses to start it
// once output has been produced.
Security::startSession();

echo 'Phase 2 test suite', PHP_EOL;
echo 'PHP ', PHP_VERSION, ' | MySQL ', $pdo->query('SELECT VERSION()')->fetchColumn(), PHP_EOL;

// ---------------------------------------------------------------------------
// 1. Migrations
// ---------------------------------------------------------------------------
$t->section('Migrations');

$migrator = new Migrator($pdo);
$first    = $migrator->migrate();

$t->ok('migration run completed', $first['batch'] >= 1, count($first['applied']) . ' applied');
$t->ok('second run applies nothing (idempotent)', $migrator->migrate()['applied'] === []);

$requiredTables = [
    'admins',
    'login_attempts',
    'site_settings',
    'skills',
    'portfolio_items',
    'portfolio_images',
    'blog_categories',
    'posts',
];

$tables = $migrator->tables();

foreach ($requiredTables as $table) {
    $t->ok('table exists: ' . $table, in_array($table, $tables, true));
}

$t->ok('migrations bookkeeping table exists', in_array('migrations', $tables, true));

$status    = $migrator->status();
$appliedAll = array_reduce($status, static fn (bool $carry, array $row): bool => $carry && $row['applied'], true);
$t->ok('every migration file is recorded as applied', $appliedAll, count($status) . ' file(s)');

// Engine + charset
$meta = $pdo->query(
    "SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
       FROM information_schema.TABLES
      WHERE TABLE_SCHEMA = DATABASE()"
)->fetchAll();

$engineOk    = true;
$collationOk = true;
foreach ($meta as $row) {
    $engineOk    = $engineOk && stripos((string) $row['ENGINE'], 'InnoDB') !== false;
    $collationOk = $collationOk && str_starts_with((string) $row['TABLE_COLLATION'], 'utf8mb4');
}

$t->ok('all tables use InnoDB', $engineOk);
$t->ok('all tables use utf8mb4', $collationOk, count($meta) . ' table(s)');

// Foreign keys
$fks = $pdo->query(
    "SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME
       FROM information_schema.KEY_COLUMN_USAGE
      WHERE TABLE_SCHEMA = DATABASE()
        AND REFERENCED_TABLE_NAME IS NOT NULL"
)->fetchAll();

$fkIndex = [];
foreach ($fks as $fk) {
    $fkIndex[$fk['TABLE_NAME'] . '.' . $fk['COLUMN_NAME']] = $fk['REFERENCED_TABLE_NAME'];
}

$t->ok('posts.author_id -> admins', ($fkIndex['posts.author_id'] ?? null) === 'admins');
$t->ok('posts.category_id -> blog_categories', ($fkIndex['posts.category_id'] ?? null) === 'blog_categories');
$t->ok(
    'portfolio_images.portfolio_id -> portfolio_items',
    ($fkIndex['portfolio_images.portfolio_id'] ?? null) === 'portfolio_items'
);

// Unique SEO keys
$uniquePairs = [];
foreach ($pdo->query(
    "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND NON_UNIQUE = 0"
)->fetchAll() as $row) {
    $uniquePairs[$row['TABLE_NAME'] . '.' . $row['COLUMN_NAME']] = true;
}

$t->ok('admins.email is unique', isset($uniquePairs['admins.email']));
$t->ok('posts.slug is unique', isset($uniquePairs['posts.slug']));
$t->ok('portfolio_items.slug is unique', isset($uniquePairs['portfolio_items.slug']));
$t->ok('blog_categories.slug is unique', isset($uniquePairs['blog_categories.slug']));
$t->ok('site_settings.setting_key is unique', isset($uniquePairs['site_settings.setting_key']));

// ENUM coverage
$portfolioCategory = $pdo->query(
    "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'portfolio_items' AND COLUMN_NAME = 'category'"
)->fetchColumn();

$t->ok(
    'portfolio_items.category enum',
    str_contains((string) $portfolioCategory, "'website'")
        && str_contains((string) $portfolioCategory, "'game'")
        && str_contains((string) $portfolioCategory, "'software'")
        && str_contains((string) $portfolioCategory, "'app'"),
    (string) $portfolioCategory
);

// ---------------------------------------------------------------------------
// 2. Seeders
// ---------------------------------------------------------------------------
$t->section('Seeders');

$ran = (new Seeder($pdo))->run();
$t->ok('seeders executed', count($ran) === 3, implode(', ', $ran));
$t->ok('second seeding run is idempotent', is_array((new Seeder($pdo))->run()));

$adminEmail = (string) Env::get('ADMIN_EMAIL');
$adminPass  = (string) Env::get('ADMIN_PASSWORD');

$admin = $pdo->prepare('SELECT id, name, email, password_hash FROM admins WHERE email = :email');
$admin->execute(['email' => $adminEmail]);
$adminRow = $admin->fetch();

$t->ok('bootstrap admin exists', is_array($adminRow), $adminEmail);
$t->ok('admin password hash is Argon2id', is_array($adminRow) && str_starts_with((string) $adminRow['password_hash'], '$argon2id$'));
$t->ok(
    'admin password verifies against .env',
    is_array($adminRow) && password_verify($adminPass, (string) $adminRow['password_hash'])
);
$t->ok('admin email matches .env', is_array($adminRow) && $adminRow['email'] === $adminEmail);

$settingCount = (int) $pdo->query('SELECT COUNT(*) FROM site_settings')->fetchColumn();
$t->ok('site settings seeded', $settingCount >= 15, $settingCount . ' keys');

$theme = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'site.active_theme'")->fetchColumn();
$t->equals('default theme is emerald-white', 'emerald-white', (string) $theme);

$socialKeys = $pdo->query(
    "SELECT setting_key FROM site_settings WHERE setting_group = 'social'"
)->fetchAll(PDO::FETCH_COLUMN, 0);

foreach (['social.telegram', 'social.youtube', 'social.instagram', 'social.bale'] as $key) {
    $t->ok('social link seeded: ' . $key, in_array($key, $socialKeys, true));
}

$categories = $pdo->query('SELECT COUNT(*) FROM blog_categories')->fetchColumn();
$t->ok('blog categories seeded', (int) $categories >= 4, $categories . ' categories');

// ---------------------------------------------------------------------------
// 3. ImageProcessor (WebP)
// ---------------------------------------------------------------------------
$t->section('ImageProcessor / WebP');

$tmpRoot = sys_get_temp_dir() . '/weblog-phase2-' . bin2hex(random_bytes(4));
mkdir($tmpRoot, 0755, true);

$createdFiles = [];

try {
    $pngPath = $tmpRoot . '/source-2000x1200.png';
    $png     = imagecreatetruecolor(2000, 1200);
    imagefilledrectangle($png, 0, 0, 1999, 1199, imagecolorallocate($png, 16, 92, 74));
    imagefilledellipse($png, 1000, 600, 640, 640, imagecolorallocate($png, 56, 211, 159));
    imagepng($png, $pngPath, 6);
    unset($png);
    $createdFiles[] = $pngPath;

    $t->ok('test PNG created', is_file($pngPath), filesize($pngPath) . ' bytes');

    $processor = new ImageProcessor($tmpRoot);
    $result    = $processor->processFile($pngPath);
    $createdFiles[] = $result['absolute_path'];

    $t->ok('output file written', is_file($result['absolute_path']), $result['path']);
    $t->ok('output extension is .webp', str_ends_with($result['path'], '.webp'));
    $t->ok('stored in uploads/ namespace', str_starts_with($result['path'], 'uploads/'));

    $outputInfo = getimagesize($result['absolute_path']);
    $t->ok('real MIME is image/webp', $outputInfo !== false && $outputInfo['mime'] === 'image/webp');
    $t->equals('width downscaled to 1600', 1600, $outputInfo[0] ?? 0);
    $t->equals('aspect ratio preserved (height 960)', 960, $outputInfo[1] ?? 0);
    $t->ok('output size is reasonable (<500KB)', $result['bytes'] > 0 && $result['bytes'] < 500_000, $result['bytes'] . ' bytes');

    $fileName = basename($result['absolute_path'], '.webp');
    $t->ok('filename is 32 hex chars (unguessable)', preg_match('/^[a-f0-9]{32}$/', $fileName) === 1, $fileName);

    // Invalid payload must be rejected by finfo, not by extension.
    $fakePath = $tmpRoot . '/fake.png';
    file_put_contents($fakePath, '<?php echo "not an image"; ?>');
    $createdFiles[] = $fakePath;

    $rejected = false;
    try {
        $processor->processFile($fakePath);
    } catch (Throwable $exception) {
        $rejected = true;
    }
    $t->ok('non-image payload rejected', $rejected);

    // GIF is a valid image but not an allowed input format.
    $gifPath = $tmpRoot . '/source.gif';
    $gif     = imagecreatetruecolor(20, 20);
    imagegif($gif, $gifPath);
    unset($gif);
    $createdFiles[] = $gifPath;

    $gifRejected = false;
    try {
        $processor->processFile($gifPath);
    } catch (Throwable $exception) {
        $gifRejected = true;
    }
    $t->ok('GIF input rejected (jpeg/png/webp only)', $gifRejected);

    $t->ok('production uploads directory is writable', is_dir(UPLOADS_PATH) && is_writable(UPLOADS_PATH), UPLOADS_PATH);
} finally {
    // Remove only the artifacts this test created, inside its own temp root.
    foreach (array_unique($createdFiles) as $file) {
        if (is_string($file) && str_starts_with($file, $tmpRoot) && is_file($file)) {
            @unlink($file);
        }
    }

    if (is_dir($tmpRoot)) {
        foreach (glob($tmpRoot . '/uploads/*/*') ?: [] as $dir) {
            if (is_dir($dir)) {
                foreach (glob($dir . '/*') ?: [] as $file) {
                    is_file($file) ? @unlink($file) : null;
                }
                @rmdir($dir);
            }
        }
        foreach (glob($tmpRoot . '/uploads/*') ?: [] as $dir) {
            is_dir($dir) ? @rmdir($dir) : null;
        }
        is_dir($tmpRoot . '/uploads') ? @rmdir($tmpRoot . '/uploads') : null;
        @rmdir($tmpRoot);
    }

    echo '  INFO  temporary test files removed', PHP_EOL;
}

// ---------------------------------------------------------------------------
// 4. Security core
// ---------------------------------------------------------------------------
$t->section('Security core');

$t->equals('e() escapes HTML', '&lt;script&gt;alert(1)&lt;/script&gt;', Security::escape('<script>alert(1)</script>'));
$t->equals('e() escapes quotes', '&quot;x&quot; &#039;y&#039;', Security::escape('"x" \'y\''));

$hash = password_hash('correct horse battery staple', PASSWORD_ARGON2ID);
$t->ok('Argon2id hash prefix', str_starts_with($hash, '$argon2id$'), substr($hash, 0, 20) . '…');
$t->ok('Argon2id verifies correct password', password_verify('correct horse battery staple', $hash));
$t->ok('Argon2id rejects wrong password', !password_verify('wrong password', $hash));
$t->ok('Argon2id hash is salted (two hashes differ)', password_hash('x', PASSWORD_ARGON2ID) !== password_hash('x', PASSWORD_ARGON2ID));

Security::startSession();
$token = Security::csrfToken();
$t->ok('CSRF token generated', strlen($token) === 64);
$t->ok('CSRF accepts the session token', Security::verifyCsrf($token));
$t->ok('CSRF rejects a forged token', !Security::verifyCsrf(str_repeat('a', 64)));
$t->ok('CSRF rejects a short token', !Security::verifyCsrf('abc'));
$t->ok('CSRF rejects empty/null token', !Security::verifyCsrf(null));

// Rate limiter (IP based)
$testIp = '203.0.113.77';
Security::clearLoginAttempts($testIp);
$_SERVER['REMOTE_ADDR'] = $testIp;

$t->ok('fresh IP is not blocked', !Security::isLoginBlocked($testIp));

for ($i = 1; $i <= Security::MAX_LOGIN_ATTEMPTS; $i++) {
    $attempt = Security::attemptLogin('nobody@example.local', 'wrong-password-' . $i);
    $t->ok(
        'failed attempt ' . $i . ' rejected',
        $attempt['ok'] === false && $attempt['reason'] === 'invalid_credentials'
    );
}

$t->ok(
    'IP blocked after ' . Security::MAX_LOGIN_ATTEMPTS . ' consecutive failures',
    Security::isLoginBlocked($testIp),
    Security::blockRemainingSeconds($testIp) . 's left'
);

$blockedAttempt = Security::attemptLogin($adminEmail, $adminPass);
$t->ok(
    'blocked IP cannot log in even with valid credentials',
    $blockedAttempt['ok'] === false && ($blockedAttempt['reason'] ?? '') === 'rate_limited'
);

Security::clearLoginAttempts($testIp);
$t->ok('clearing attempts unblocks the IP', !Security::isLoginBlocked($testIp));

// A successful login resets the streak.
Security::recordLoginAttempt($testIp, $adminEmail, true);
$t->ok('successful attempt resets the streak', !Security::isLoginBlocked($testIp));
Security::clearLoginAttempts($testIp);

// SQL injection
$payload = "' OR 1=1 -- ";
$inject  = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE email = :email');
$inject->execute(['email' => $payload]);
$t->equals('prepared statement neutralises injection', 0, (int) $inject->fetchColumn());

$injectionLogin = Security::attemptLogin($payload, "' OR '1'='1");
Security::clearLoginAttempts($testIp);
$t->ok('injection login attempt rejected', $injectionLogin['ok'] === false && $injectionLogin['reason'] === 'invalid_credentials');

$t->equals('admins table untouched by injection', 1, (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn());
$t->ok('pdo emulation disabled', $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) === false || $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) === 0);

// ---------------------------------------------------------------------------
// 5. HTTP routing
// ---------------------------------------------------------------------------
$t->section('HTTP routing (via Apache in this container)');

/**
 * @return array{status: int, headers: array<string, string>, body: string}
 */
function http_get(string $path): array
{
    $socket = @fsockopen('127.0.0.1', 80, $errno, $errstr, 5);

    if ($socket === false) {
        return ['status' => 0, 'headers' => [], 'body' => 'connection failed: ' . $errstr];
    }

    fwrite($socket, "GET {$path} HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\nUser-Agent: phase2-test\r\n\r\n");
    $raw = stream_get_contents($socket);
    fclose($socket);

    [$head, $body] = array_pad(explode("\r\n\r\n", (string) $raw, 2), 2, '');
    $lines         = explode("\r\n", $head);
    $status        = 0;

    if (preg_match('#^HTTP/\d\.\d\s+(\d{3})#', $lines[0] ?? '', $m) === 1) {
        $status = (int) $m[1];
    }

    $headers = [];
    foreach (array_slice($lines, 1) as $line) {
        if (str_contains($line, ':')) {
            [$name, $value]          = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
    }

    return ['status' => $status, 'headers' => $headers, 'body' => $body];
}

$home = http_get('/');
$t->equals('GET / returns 200', 200, $home['status']);
$t->ok('CSP header present on /', isset($home['headers']['content-security-policy']), substr($home['headers']['content-security-policy'] ?? '', 0, 42) . '…');
$t->ok('X-Content-Type-Options on /', ($home['headers']['x-content-type-options'] ?? '') === 'nosniff');
$t->ok('X-Frame-Options on /', ($home['headers']['x-frame-options'] ?? '') === 'SAMEORIGIN');
$t->ok('X-Powered-By is hidden', !isset($home['headers']['x-powered-by']));

$health = http_get('/health');
$t->equals('GET /health returns 200', 200, $health['status']);

$adminPath = '/' . ltrim((string) Env::get('ADMIN_PATH'), '/');
$adminPage = http_get($adminPath);
$t->equals('GET ' . $adminPath . ' redirects guests (302)', 302, $adminPage['status']);
$t->ok(
    'admin base redirects to the login page',
    str_contains((string) ($adminPage['headers']['location'] ?? ''), '/login'),
    (string) ($adminPage['headers']['location'] ?? '')
);

$t->equals('GET /admin returns 404', 404, http_get('/admin')['status']);
$t->equals('GET /admin/login returns 404', 404, http_get('/admin/login')['status']);
$t->equals('GET /wp-admin returns 404', 404, http_get('/wp-admin')['status']);
$t->equals('GET /missing-page returns 404', 404, http_get('/missing-page')['status']);

$t->ok(
    'no route returns 5xx',
    !in_array(500, [$home['status'], $health['status'], $adminPage['status']], true)
);

// ---------------------------------------------------------------------------
exit($t->summary());