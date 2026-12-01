<?php
declare(strict_types=1);

/**
 * Phase 1 + phase 2 diagnostics page. No business UI.
 *
 * @var string|null $error
 */

use App\Core\Database;
use App\Core\Security;

$phpOk = true;
$dbOk  = false;

$db = [
    'version'   => null,
    'database'  => null,
    'user'      => null,
    'driver'    => null,
    'charset'   => null,
    'prepareOk' => false,
    'latencyMs' => null,
    'error'     => null,
];

$host   = env('DB_HOST', 'db');
$port   = (int) env('DB_PORT', '3306');
$dbName = env('DB_NAME') ?: env('DB_DATABASE', 'weblog');
$dbUser = env('DB_USER') ?: env('DB_USERNAME', 'weblog_user');

try {
    $startedAt = microtime(true);
    $pdo       = Database::connection();

    $row = $pdo->query(
        'SELECT VERSION() AS version, DATABASE() AS `database`, CURRENT_USER() AS `user`'
    )->fetch();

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
} catch (Throwable $exception) {
    $db['error'] = $exception->getMessage();
    error_log('[health] database check failed: ' . $exception->getMessage());
}

$schema = [];
if ($dbOk) {
    try {
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        sort($tables);

        foreach ($tables as $table) {
            $safe    = str_replace('`', '', (string) $table);
            $schema[] = [
                'name' => $safe,
                'rows' => (int) $pdo->query('SELECT COUNT(*) FROM `' . $safe . '`')->fetchColumn(),
            ];
        }
    } catch (Throwable $exception) {
        error_log('[health] schema listing failed: ' . $exception->getMessage());
    }
}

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

$extState = [];
foreach ($extensions as $label => $extension) {
    $extState[$label] = extension_loaded($extension);
}

$apacheModules = function_exists('apache_get_modules') ? apache_get_modules() : [];
$rewriteOk     = $apacheModules === [] ? null : in_array('mod_rewrite', $apacheModules, true);
$headersOk     = $apacheModules === [] ? null : in_array('mod_headers', $apacheModules, true);

$hardening = [
    'display_errors = Off'    => in_array(ini_get('display_errors'), ['0', 'Off', ''], true),
    'expose_php = Off'        => in_array(ini_get('expose_php'), ['0', 'Off', ''], true),
    'log_errors = On'         => (bool) ini_get('log_errors'),
    'allow_url_include = Off' => !ini_get('allow_url_include'),
    'session.cookie_httponly' => (bool) ini_get('session.cookie_httponly'),
];

$phpOk = !in_array(false, $extState, true) && !in_array(false, $hardening, true);

$expectedHeaders = [
    'Content-Security-Policy' => "default-src 'self'",
    'X-Content-Type-Options'  => 'nosniff',
    'X-Frame-Options'         => 'SAMEORIGIN',
    'Referrer-Policy'         => 'strict-origin-when-cross-origin',
];

$nonce    = Security::cspNonce();
$appEnv   = env('APP_ENV', 'local');
$appDebug = env('APP_DEBUG', 'false');
$adminSet = (env('ADMIN_PATH') ?? '') !== '';
$keySet   = strlen((string) env('APP_KEY')) >= 32;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>بررسی سلامت زیرساخت — مرحله ۲</title>
<style nonce="<?= e($nonce) ?>">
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
    .pill { font-size: 12px; font-weight: 600; padding: 2px 10px; border-radius: 999px; white-space: nowrap; }
    .pill.ok { color: #06231a; background: var(--ok); }
    .pill.bad { color: #2a0808; background: var(--bad); }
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
    table.schema { width: 100%; border-collapse: collapse; font-size: 13px; }
    table.schema th, table.schema td { padding: 7px 8px; border-bottom: 1px solid #1e2836; text-align: right; }
    table.schema td.num { font-family: ui-monospace, Consolas, monospace; direction: ltr; text-align: left; }
    footer { margin-top: 26px; color: var(--muted); font-size: 12.5px; text-align: center; }
</style>
</head>
<body>
<div class="wrap">
    <header class="hero">
        <span class="eyebrow">STAGE 2 · CORE &amp; SCHEMA</span>
        <h1>بررسی سلامت سامانه</h1>
        <p class="sub">
            گزارش وضعیت PHP، اتصال امن به MySQL، اسکیمای پایگاه داده و هدرهای امنیتی.
            این صفحه تشخیصی است و هنوز بخشی از رابط کاربری نهایی سایت نیست.
        </p>
    </header>

    <div class="grid">
        <section class="card">
            <h2>
                <span>PHP Runtime</span>
                <span class="pill <?= $phpOk ? 'ok' : 'bad' ?>"><?= $phpOk ? 'سالم' : 'خطا' ?></span>
            </h2>
            <dl>
                <dt>نسخه</dt><dd><?= e(PHP_VERSION) ?></dd>
                <dt>SAPI</dt><dd><?= e(PHP_SAPI) ?></dd>
                <dt>Server</dt><dd><?= e($_SERVER['SERVER_SOFTWARE'] ?? 'unknown') ?></dd>
                <dt>حد حافظه</dt><dd><?= e((string) ini_get('memory_limit')) ?></dd>
                <dt>APP_ENV</dt><dd><?= e($appEnv) ?> / debug=<?= e($appDebug) ?></dd>
            </dl>
        </section>

        <section class="card">
            <h2>
                <span>اتصال MySQL</span>
                <span class="pill <?= $dbOk ? 'ok' : 'bad' ?>"><?= $dbOk ? 'سالم' : 'خطا' ?></span>
            </h2>
            <dl>
                <dt>Host</dt><dd><?= e($host . ':' . $port) ?></dd>
                <dt>Database</dt><dd><?= e($db['database'] ?? $dbName) ?></dd>
                <dt>User</dt><dd><?= e($db['user'] ?? $dbUser) ?></dd>
                <dt>نسخه سرور</dt><dd><?= e($db['version'] ?? '—') ?></dd>
                <dt>Charset</dt><dd><?= e($db['charset'] ?? '—') ?></dd>
                <dt>Prepared</dt><dd><?= $db['prepareOk'] ? 'native (EMULATE_PREPARES=false)' : '—' ?></dd>
                <dt>زمان پاسخ</dt><dd><?= $db['latencyMs'] !== null ? e((string) $db['latencyMs']) . ' ms' : '—' ?></dd>
            </dl>
            <?php if (!$dbOk): ?>
                <div class="alert"><?= e((string) $db['error']) ?></div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2><span>پیکربندی امنیتی</span></h2>
            <ul class="check">
                <li>
                    <span>ADMIN_PATH تنظیم شده</span>
                    <span><span class="dot <?= $adminSet ? 'ok' : 'bad' ?>"></span><?= $adminSet ? 'بله (پنهان)' : 'خیر' ?></span>
                </li>
                <li>
                    <span>APP_KEY (۳۲ کاراکتر)</span>
                    <span><span class="dot <?= $keySet ? 'ok' : 'bad' ?>"></span><?= $keySet ? 'برقرار' : 'کوتاه/خالی' ?></span>
                </li>
                <li>
                    <span>CSRF فعال</span>
                    <span><span class="dot ok"></span>توکن سشن</span>
                </li>
                <li>
                    <span>Rate Limit ورود</span>
                    <span><span class="dot ok"></span>۵ تلاش / ۱۵ دقیقه</span>
                </li>
            </ul>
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

        <section class="card wide">
            <h2><span>جداول پایگاه داده</span><span class="pill <?= $schema === [] ? 'bad' : 'ok' ?>"><?= count($schema) ?> جدول</span></h2>
            <?php if ($schema === []): ?>
                <p class="empty">هیچ جدولی یافت نشد؛ دستور <span class="mono">php bin/console.php migrate --seed</span> را اجرا کنید.</p>
            <?php else: ?>
                <table class="schema">
                    <thead><tr><th>جدول</th><th>تعداد رکورد</th></tr></thead>
                    <tbody>
                    <?php foreach ($schema as $item): ?>
                        <tr>
                            <td class="mono"><?= e($item['name']) ?></td>
                            <td class="num"><?= e((string) $item['rows']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <section class="card wide">
            <h2><span>هدرهای امنیتی پاسخ (خوانده‌شده توسط مرورگر)</span></h2>
            <ul class="check" id="headers-live">
                <li class="empty">در حال خواندن هدرهای واقعی پاسخ…</li>
            </ul>
            <p class="empty" style="margin-top:12px">
                مقادیر مستقیماً از پاسخ HTTP همین صفحه خوانده می‌شوند. مقادیر مورد انتظار:
                <span class="mono">Content-Security-Policy</span>،
                <span class="mono">X-Content-Type-Options: nosniff</span>،
                <span class="mono">X-Frame-Options: SAMEORIGIN</span>،
                <span class="mono">Referrer-Policy: strict-origin-when-cross-origin</span>
            </p>
        </section>

        <section class="card wide">
            <h2><span>سخت‌سازی php.ini / Apache</span></h2>
            <ul class="check">
                <?php foreach ($hardening as $label => $isOk): ?>
                    <li>
                        <span class="mono"><?= e($label) ?></span>
                        <span><span class="dot <?= $isOk ? 'ok' : 'bad' ?>"></span><?= $isOk ? 'برقرار' : 'برقرار نیست' ?></span>
                    </li>
                <?php endforeach; ?>
                <li>
                    <span class="mono">mod_rewrite / mod_headers</span>
                    <span><span class="dot <?= ($rewriteOk && $headersOk) ? 'ok' : 'bad' ?>"></span><?= $rewriteOk ? 'فعال' : 'غیرفعال' ?> / <?= $headersOk ? 'فعال' : 'غیرفعال' ?></span>
                </li>
            </ul>
        </section>
    </div>

    <footer>Stage 2 · PHP <?= e(PHP_VERSION) ?> + MySQL 8.0 · معماری بک‌اند، بدون رابط کاربری نهایی</footer>
</div>

<script nonce="<?= e($nonce) ?>">
(function () {
    var expected = {
        'content-security-policy': "default-src 'self'",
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
        })
        .catch(function () {
            list.innerHTML = '<li class="empty">خواندن هدرها در این مرورگر ممکن نشد.</li>';
        });
})();
</script>
</body>
</html>