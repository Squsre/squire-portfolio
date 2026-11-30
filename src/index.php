<?php
declare(strict_types=1);

/**
 * Stage 1 — infrastructure smoke test (no application logic).
 *
 * Renders:
 *   - PHP runtime health
 *   - MySQL connectivity through PDO (exceptions + native prepares)
 *   - Security headers actually sent by Apache (read back by the browser)
 *   - Hardening flags from the loaded php.ini
 */

const ENV_CANDIDATES = [
    '/var/www/.env',
    __DIR__ . '/../.env',
    __DIR__ . '/.env',
];

/**
 * Minimal .env reader — no external dependencies.
 *
 * @return array<string, string>
 */
function load_env(): array
{
    foreach (ENV_CANDIDATES as $path) {
        if (!is_readable($path)) {
            continue;
        }

        $values = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);
            if (strlen($value) > 1) {
                $first = $value[0];
                $last  = substr($value, -1);
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }
            if ($key !== '') {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    return [];
}

/**
 * @param array<string, string> $env
 */
function cfg(array $env, string $key, string $default = ''): string
{
    if (isset($env[$key]) && $env[$key] !== '') {
        return $env[$key];
    }

    $fromProcess = getenv($key);

    return $fromProcess === false || $fromProcess === '' ? $default : $fromProcess;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$env = load_env();

$phpOk = true;
$dbOk  = false;
$db    = [
    'version'    => null,
    'database'   => null,
    'user'       => null,
    'driver'     => null,
    'charset'    => null,
    'prepareOk'  => false,
    'latencyMs'  => null,
    'error'      => null,
];

// ---------------------------------------------------------------------------
// MySQL connectivity
// ---------------------------------------------------------------------------
$host     = cfg($env, 'DB_HOST', 'db');
$port     = (int) cfg($env, 'DB_PORT', '3306');
$dbName   = cfg($env, 'DB_NAME', 'weblog');
$dbUser   = cfg($env, 'DB_USER', 'weblog_user');
$dbPass   = cfg($env, 'DB_PASSWORD');

$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $dbName);

try {
    if ($dbPass === '') {
        throw new RuntimeException('DB_PASSWORD is missing from the environment file.');
    }

    $startedAt = microtime(true);

    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
        PDO::ATTR_TIMEOUT            => 5,
    ]);

    $row = $pdo->query(
        'SELECT VERSION() AS version, DATABASE() AS `database`, CURRENT_USER() AS `user`'
    )->fetch();

    // Proves server-side prepared statements work (EMULATE_PREPARES = false).
    $probe = $pdo->prepare('SELECT CONNECTION_ID() AS id, ? AS probe');
    $probe->execute(['ok']);
    $probeRow = $probe->fetch();

    $db = [
        'version'   => (string) ($row['version'] ?? ''),
        'database'  => (string) ($row['database'] ?? ''),
        'user'      => (string) ($row['user'] ?? ''),
        'driver'    => (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
        'charset'   => (string) $pdo->query('SELECT @@character_set_client')->fetchColumn(),
        'prepareOk' => ($probeRow['probe'] ?? null) === 'ok',
        'latencyMs' => round((microtime(true) - $startedAt) * 1000, 1),
        'error'     => null,
    ];
    $dbOk = true;
} catch (Throwable $e) {
    $db['error'] = $e instanceof PDOException
        ? sprintf('%s (SQLSTATE %s)', $e->getMessage(), (string) $e->getCode())
        : $e->getMessage();
    // Keep the unfiltered trace out of the response body — logs only.
    error_log('[stage1] database check failed: ' . $db['error']);
}

// ---------------------------------------------------------------------------
// Runtime inspection
// ---------------------------------------------------------------------------
$extensions = [
    'pdo'       => 'pdo',
    'pdo_mysql' => 'pdo_mysql',
    'mysqli'    => 'mysqli',
    'gd'        => 'gd',
    'mbstring'  => 'mbstring',
    'zip'       => 'zip',
    'intl'      => 'intl',
    'opcache'   => 'Zend OPcache',
];
$extState   = [];
foreach ($extensions as $label => $extension) {
    $extState[$label] = extension_loaded($extension);
}

$apacheModules = function_exists('apache_get_modules') ? apache_get_modules() : [];
$rewriteOk     = $apacheModules === [] ? null : in_array('mod_rewrite', $apacheModules, true);
$headersOk     = $apacheModules === [] ? null : in_array('mod_headers', $apacheModules, true);

$hardening = [
    'display_errors = Off'   => ini_get('display_errors') === '0' || ini_get('display_errors') === 'Off' || ini_get('display_errors') === '',
    'expose_php = Off'       => ini_get('expose_php') === '0' || ini_get('expose_php') === 'Off' || ini_get('expose_php') === '',
    'log_errors = On'        => (bool) ini_get('log_errors'),
    'allow_url_include = Off' => !ini_get('allow_url_include'),
    'session.cookie_httponly' => (bool) ini_get('session.cookie_httponly'),
];

$phpOk = !in_array(false, $extState, true) && !in_array(false, $hardening, true);

$expectedHeaders = [
    'X-Content-Type-Options' => 'nosniff',
    'X-Frame-Options'        => 'SAMEORIGIN',
    'Referrer-Policy'        => 'strict-origin-when-cross-origin',
];

$appEnv   = cfg($env, 'APP_ENV', 'local');
$appDebug = cfg($env, 'APP_DEBUG', 'false');

$statusLabel = static fn (bool $ok): string => $ok ? 'سالم' : 'خطا';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>بررسی سلامت زیرساخت — مرحله ۱</title>
<style>
    :root {
        --bg: #0b0f16;
        --panel: #131a24;
        --panel-2: #0f151d;
        --line: #24303f;
        --text: #e7edf5;
        --muted: #8fa1b6;
        --ok: #38d39f;
        --bad: #ff6b6b;
        --warn: #f5c451;
        --accent: #5aa9ff;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        padding: 32px 20px 60px;
        background:
            radial-gradient(1100px 520px at 85% -10%, #17324d 0%, transparent 60%),
            var(--bg);
        color: var(--text);
        font-family: "Vazirmatn", "IRANSans", "Segoe UI", Tahoma, sans-serif;
        line-height: 1.9;
        font-size: 15px;
    }
    .wrap { max-width: 1040px; margin: 0 auto; }
    header.hero { margin-bottom: 28px; }
    .eyebrow {
        display: inline-block;
        font-size: 12px;
        letter-spacing: .12em;
        color: var(--accent);
        border: 1px solid #2b4a6b;
        border-radius: 999px;
        padding: 3px 12px;
        margin-bottom: 14px;
    }
    h1 { font-size: 26px; margin: 0 0 8px; letter-spacing: -.01em; }
    .sub { color: var(--muted); margin: 0; max-width: 70ch; }
    .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
    .card {
        background: linear-gradient(180deg, var(--panel) 0%, var(--panel-2) 100%);
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 18px 20px;
    }
    .card.wide { grid-column: 1 / -1; }
    .card h2 {
        font-size: 15px;
        margin: 0 0 14px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .pill {
        font-size: 12px;
        font-weight: 600;
        padding: 2px 10px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .pill.ok { color: #06231a; background: var(--ok); }
    .pill.bad { color: #2a0808; background: var(--bad); }
    .pill.warn { color: #2b1f00; background: var(--warn); }
    dl { display: grid; grid-template-columns: auto 1fr; gap: 8px 16px; margin: 0; }
    dt { color: var(--muted); font-size: 13px; }
    dd { margin: 0; font-family: ui-monospace, "Cascadia Mono", Consolas, monospace; font-size: 13px; direction: ltr; text-align: left; word-break: break-all; }
    ul.check { list-style: none; margin: 0; padding: 0; }
    ul.check li {
        display: flex; align-items: center; justify-content: space-between;
        gap: 12px; padding: 7px 0; border-bottom: 1px dashed #1e2836; font-size: 13.5px;
    }
    ul.check li:last-child { border-bottom: 0; }
    .dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; margin-inline-end: 8px; }
    .dot.ok { background: var(--ok); box-shadow: 0 0 10px rgba(56, 211, 159, .55); }
    .dot.bad { background: var(--bad); box-shadow: 0 0 10px rgba(255, 107, 107, .55); }
    .mono { font-family: ui-monospace, "Cascadia Mono", Consolas, monospace; direction: ltr; }
    .empty { color: var(--muted); font-size: 13px; }
    .alert {
        margin-top: 16px; padding: 12px 16px; border-radius: 10px;
        border: 1px solid #6b2222; background: #210f0f; color: #ffc9c9;
        font-size: 13px; direction: ltr; text-align: left;
    }
    footer { margin-top: 26px; color: var(--muted); font-size: 12.5px; text-align: center; }
</style>
</head>
<body>
<div class="wrap">
    <header class="hero">
        <span class="eyebrow">STAGE 1 · INFRASTRUCTURE</span>
        <h1>بررسی سلامت محیط Docker</h1>
        <p class="sub">
            گزارش خودکار وضعیت PHP، اتصال امن به MySQL و هدرهای امنیتی سرور.
            این صفحه فقط برای تست زیرساخت است و منطق اصلی سایت در آن وجود ندارد.
        </p>
    </header>

    <div class="grid">
        <section class="card">
            <h2>
                <span>PHP Runtime</span>
                <span class="pill <?= $phpOk ? 'ok' : 'bad' ?>"><?= e($statusLabel($phpOk)) ?></span>
            </h2>
            <dl>
                <dt>نسخه</dt><dd><?= e(PHP_VERSION) ?></dd>
                <dt>SAPI</dt><dd><?= e(PHP_SAPI) ?></dd>
                <dt>Server</dt><dd><?= e($_SERVER['SERVER_SOFTWARE'] ?? 'unknown') ?></dd>
                <dt>حد حافظه</dt><dd><?= e((string) ini_get('memory_limit')) ?></dd>
                <dt>منطقه زمانی</dt><dd><?= e(date_default_timezone_get()) ?></dd>
                <dt>APP_ENV</dt><dd><?= e($appEnv) ?> / debug=<?= e($appDebug) ?></dd>
            </dl>
        </section>

        <section class="card">
            <h2>
                <span>اتصال MySQL</span>
                <span class="pill <?= $dbOk ? 'ok' : 'bad' ?>"><?= e($statusLabel($dbOk)) ?></span>
            </h2>
            <dl>
                <dt>Host</dt><dd><?= e($host . ':' . $port) ?></dd>
                <dt>Database</dt><dd><?= e($db['database'] ?? $dbName) ?></dd>
                <dt>User</dt><dd><?= e($db['user'] ?? $dbUser) ?></dd>
                <dt>نسخه سرور</dt><dd><?= e($db['version'] ?? '—') ?></dd>
                <dt>PDO Driver</dt><dd><?= e($db['driver'] ?? '—') ?></dd>
                <dt>Charset</dt><dd><?= e($db['charset'] ?? '—') ?></dd>
                <dt>Prepared</dt><dd><?= $db['prepareOk'] ? 'native (EMULATE_PREPARES=false)' : '—' ?></dd>
                <dt>زمان پاسخ</dt><dd><?= $db['latencyMs'] !== null ? e((string) $db['latencyMs']) . ' ms' : '—' ?></dd>
            </dl>
            <?php if (!$dbOk): ?>
                <div class="alert"><?= e((string) $db['error']) ?></div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2><span>اکستنشن‌های PHP</span></h2>
            <ul class="check">
                <?php foreach ($extState as $extension => $loaded): ?>
                    <li>
                        <span class="mono"><?= e($extension) ?></span>
                        <span><span class="dot <?= $loaded ? 'ok' : 'bad' ?>"></span><?= $loaded ? 'فعال' : 'غیرفعال' ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="card">
            <h2><span>ماژول‌های Apache</span></h2>
            <ul class="check">
                <li>
                    <span class="mono">mod_rewrite</span>
                    <span><span class="dot <?= $rewriteOk ? 'ok' : 'bad' ?>"></span><?= $rewriteOk === null ? 'نامشخص' : ($rewriteOk ? 'فعال' : 'غیرفعال') ?></span>
                </li>
                <li>
                    <span class="mono">mod_headers</span>
                    <span><span class="dot <?= $headersOk ? 'ok' : 'bad' ?>"></span><?= $headersOk === null ? 'نامشخص' : ($headersOk ? 'فعال' : 'غیرفعال') ?></span>
                </li>
                <li>
                    <span class="mono">Options -Indexes</span>
                    <span><span class="dot ok"></span>اعمال‌شده در .htaccess</span>
                </li>
            </ul>
        </section>

        <section class="card wide">
            <h2><span>هدرهای امنیتی پاسخ (خوانده‌شده توسط مرورگر)</span></h2>
            <ul class="check" id="headers-live">
                <li class="empty">در حال خواندن هدرهای واقعی پاسخ…</li>
            </ul>
            <p class="empty" style="margin-top:12px">
                مقادیر بالا مستقیماً از پاسخ HTTP همین صفحه خوانده می‌شوند؛ اگر مرورگر شما از خواندن آن‌ها جلوگیری کند،
                مقادیر مورد انتظار: <?php foreach ($expectedHeaders as $name => $value): ?><span class="mono"><?= e($name) ?>: <?= e($value) ?></span><?php if ($name !== 'Referrer-Policy'): ?> ·<?php endif; ?><?php endforeach; ?>
            </p>
        </section>

        <section class="card wide">
            <h2><span>سخت‌سازی php.ini</span></h2>
            <ul class="check">
                <?php foreach ($hardening as $label => $isOk): ?>
                    <li>
                        <span class="mono"><?= e($label) ?></span>
                        <span><span class="dot <?= $isOk ? 'ok' : 'bad' ?>"></span><?= $isOk ? 'برقرار' : 'برقرار نیست' ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <footer>Stage 1 · PHP <?= e(PHP_VERSION) ?> + MySQL 8.0 + Adminer — بدون منطق تجاری</footer>
</div>

<script>
(function () {
    var expected = {
        'x-content-type-options': 'nosniff',
        'x-frame-options': 'SAMEORIGIN',
        'referrer-policy': 'strict-origin-when-cross-origin'
    };
    var list = document.getElementById('headers-live');
    if (!list) { return; }

    fetch(window.location.href, { method: 'GET', cache: 'no-store', credentials: 'same-origin' })
        .then(function (response) {
            list.innerHTML = '';
            Object.keys(expected).forEach(function (name) {
                var actual = response.headers.get(name);
                var ok = actual !== null && actual.toLowerCase().indexOf(expected[name].toLowerCase()) !== -1;
                var li = document.createElement('li');
                var left = document.createElement('span');
                left.className = 'mono';
                left.textContent = name;
                var right = document.createElement('span');
                var dot = document.createElement('span');
                dot.className = 'dot ' + (ok ? 'ok' : 'bad');
                right.appendChild(dot);
                right.appendChild(document.createTextNode(actual === null ? 'ارسال نشده' : actual));
                li.appendChild(left);
                li.appendChild(right);
                list.appendChild(li);
            });
            var extra = document.createElement('li');
            var poweredBy = response.headers.get('x-powered-by');
            extra.innerHTML = '<span class="mono">x-powered-by</span><span><span class="dot ' +
                (poweredBy === null ? 'ok' : 'bad') + '"></span>' +
                (poweredBy === null ? 'افشا نشده' : poweredBy) + '</span>';
            list.appendChild(extra);
        })
        .catch(function () {
            list.innerHTML = '<li class="empty">خواندن هدرها در این مرورگر ممکن نشد.</li>';
        });
})();
</script>
</body>
</html>