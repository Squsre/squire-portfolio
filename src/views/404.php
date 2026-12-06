<?php
declare(strict_types=1);

use App\Core\Theme;

$theme      = Theme::resolve();
$cssVersion = is_file(SRC_PATH . '/assets/site.css') ? (string) filemtime(SRC_PATH . '/assets/site.css') : '1';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="<?= e($theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>صفحه پیدا نشد | squire.ir</title>
<link rel="stylesheet" href="/assets/site.css?v=<?= e($cssVersion) ?>">
<link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
</head>
<body class="site">
<main class="container site-main">
    <div class="error-card">
        <div class="error-code">۴۰۴</div>
        <h1>صفحه‌ای که دنبال آن هستید وجود ندارد</h1>
        <p class="lead">نشانی واردشده ممکن است جابه‌جا شده یا حذف شده باشد.</p>
        <p><a class="btn btn-primary" href="/">بازگشت به صفحه اصلی</a></p>
    </div>
</main>
</body>
</html>
