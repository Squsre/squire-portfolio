<?php
declare(strict_types=1);

use App\Core\Security;

$navItems = [
    'dashboard'  => ['label' => 'داشبورد',        'url' => admin_url('dashboard'),  'icon' => '◧'],
    'portfolio'  => ['label' => 'نمونه‌کارها',     'url' => admin_url('portfolio'),  'icon' => '◈'],
    'posts'      => ['label' => 'مقالات',          'url' => admin_url('posts'),      'icon' => '▤'],
    'categories' => ['label' => 'دسته‌بندی‌ها',    'url' => admin_url('categories'), 'icon' => '❏'],
    'skills'     => ['label' => 'مهارت‌ها',        'url' => admin_url('skills'),     'icon' => '◍'],
    'settings'   => ['label' => 'تنظیمات سایت',    'url' => admin_url('settings'),   'icon' => '⚙'],
];

$cssVersion = is_file(SRC_PATH . '/assets/admin.css') ? (string) filemtime(SRC_PATH . '/assets/admin.css') : '1';
$jsVersion  = is_file(SRC_PATH . '/assets/admin.js') ? (string) filemtime(SRC_PATH . '/assets/admin.js') : '1';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — پنل مدیریت</title>
<link rel="stylesheet" href="/assets/admin.css?v=<?= e($cssVersion) ?>">
</head>
<body class="admin">
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark">W</span>
            <span class="brand-text">
                <strong>پنل مدیریت</strong>
                <small>وب‌سایت شخصی</small>
            </span>
        </div>

        <nav class="nav">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="nav-link <?= $active === $key ? 'is-active' : '' ?>" href="<?= e($item['url']) ?>">
                    <span class="nav-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <a class="btn btn-ghost btn-sm" href="/" target="_blank" rel="noopener">مشاهده سایت ↗</a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-title">
                <h1><?= e($title) ?></h1>
                <span class="crumb">مدیریت محتوا</span>
            </div>

            <div class="topbar-actions">
                <span class="who">
                    <span class="who-dot" aria-hidden="true"></span>
                    <?= e($admin['name'] ?? '') ?>
                </span>
                <form method="post" action="<?= e(admin_url('logout')) ?>" class="inline-form">
                    <?= Security::csrfField() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">خروج</button>
                </form>
            </div>
        </header>

        <?php if ($flashes !== []): ?>
            <div class="flashes">
                <?php foreach ($flashes as $flash): ?>
                    <div class="flash flash-<?= e($flash['type']) ?>" role="status">
                        <span class="flash-dot" aria-hidden="true"></span>
                        <span><?= e($flash['message']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <main class="content">
            <?= $content ?>
        </main>
    </div>
</div>
<script src="/assets/admin.js?v=<?= e($jsVersion) ?>" defer></script>
</body>
</html>