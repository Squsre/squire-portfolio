<?php
declare(strict_types=1);

use App\Core\Security;
use App\Core\Settings;

/** @var App\Core\Seo $seo */
/** @var string $content */

$siteName   = Settings::siteName();
$resumePath = Settings::get('resume.pdf_path');
$resumeUrl  = $resumePath !== '' ? App\Core\Url::media($resumePath) : null;
$socials    = Settings::socialLinks();
$nonce      = Security::cspNonce();
$cssVersion = is_file(SRC_PATH . '/assets/site.css') ? (string) filemtime(SRC_PATH . '/assets/site.css') : '1';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $seo->render() ?>

    <link rel="stylesheet" href="/assets/site.css?v=<?= e($cssVersion) ?>">
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
</head>
<body class="site">
<a class="skip-link" href="#main">پرش به محتوای اصلی</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="site-brand" href="/">
            <span class="brand-dot" aria-hidden="true"></span>
            <span><?= e($siteName) ?></span>
        </a>

        <nav class="site-nav" aria-label="ناوبری اصلی">
            <a href="/">خانه</a>
            <a href="/about">درباره من</a>
            <a href="/portfolio">نمونه‌کارها</a>
            <a href="/blog">وبلاگ</a>
            <?php if ($resumeUrl !== null): ?>
                <a class="nav-cta" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود رزومه</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="main" class="container site-main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <p class="footer-copy">© <?= e(date('Y')) ?> <?= e($siteName) ?></p>

        <?php if ($socials !== []): ?>
            <ul class="social-list">
                <?php foreach ($socials as $social): ?>
                    <li>
                        <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener nofollow"><?= e(mb_substr($social['name'], 0, 30)) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p class="footer-meta"><a href="/sitemap.xml">نقشه سایت</a></p>
    </div>
</footer>
</body>
</html>