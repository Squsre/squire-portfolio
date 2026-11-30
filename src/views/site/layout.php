<?php
declare(strict_types=1);

use App\Core\Seo;
use App\Core\Settings;
use App\Core\Theme;

/** @var Seo $seo */
/** @var string $content */

$siteName    = Settings::siteName();
$personName  = Settings::personName();
$shortBio    = Settings::get('profile.short_bio');
$resumeUrl   = site_resume_url();
$socials     = Settings::socialLinks();
$theme        = Theme::resolve();
$defaultTheme = Theme::configured();
$themes       = Theme::all();
$counts       = site_category_counts();

$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$isCurrent = static function (string $prefix) use ($currentPath): bool {
    $prefix = rtrim($prefix, '/');

    if ($prefix === '') {
        return $currentPath === '/';
    }

    return $currentPath === $prefix || str_starts_with($currentPath, $prefix . '/');
};

$cssVersion = is_file(SRC_PATH . '/assets/site.css') ? (string) filemtime(SRC_PATH . '/assets/site.css') : '1';
$jsVersion  = is_file(SRC_PATH . '/assets/theme.js') ? (string) filemtime(SRC_PATH . '/assets/theme.js') : '1';
$monogram   = mb_strtoupper(mb_substr($personName, 0, 1), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="<?= e($theme) ?>" data-theme-default="<?= e($defaultTheme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $seo->render() ?>

    <link rel="preload" href="/assets/fonts/Vazirmatn-Regular.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/site.css?v=<?= e($cssVersion) ?>">
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
</head>
<body class="site">
<a class="skip-link" href="#main">پرش به محتوای اصلی</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="site-brand" href="/" aria-label="<?= e($siteName) ?>">
            <span class="brand-monogram" aria-hidden="true"><?= e($monogram) ?></span>
            <span class="brand-text">
                <span><?= e($siteName) ?></span>
                <small><?= e(Settings::get('profile.job_title', 'رزومه و نمونه‌کار')) ?></small>
            </span>
        </a>

        <nav class="site-nav" id="site-nav" aria-label="ناوبری اصلی">
            <a class="nav-link <?= $isCurrent('/') && $currentPath === '/' ? 'is-current' : '' ?>" href="/">خانه</a>
            <a class="nav-link <?= $isCurrent('/about') ? 'is-current' : '' ?>" href="/about">درباره من</a>

            <details class="nav-drop">
                <summary class="nav-link <?= $isCurrent('/portfolio') ? 'is-current' : '' ?>">نمونه‌کارها</summary>
                <div class="nav-drop-panel">
                    <a href="/portfolio">همه نمونه‌کارها</a>
                    <?php foreach (SITE_PORTFOLIO_CATEGORIES as $key => $label): ?>
                        <a href="/portfolio/<?= e($key) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </details>

            <a class="nav-link <?= $isCurrent('/blog') ? 'is-current' : '' ?>" href="/blog">وبلاگ</a>
        </nav>

        <div class="header-tools">
            <details class="theme-switch">
                <summary aria-label="تغییر تم سایت">
                    <span class="theme-dot" aria-hidden="true"></span>
                    <span>تم</span>
                </summary>

                <div class="theme-menu" role="group" aria-label="انتخاب تم">
                    <?php foreach ($themes as $key => $meta): ?>
                        <button type="button" class="theme-option"
                                data-theme-option="<?= e($key) ?>"
                                aria-pressed="<?= $key === $theme ? 'true' : 'false' ?>">
                            <span class="swatch swatch--<?= e($key) ?>" aria-hidden="true"></span>
                            <span class="theme-option-text">
                                <span><?= e($meta['label']) ?></span>
                                <small><?= e($meta['hint']) ?></small>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </details>

            <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false"
                    aria-controls="site-nav" aria-label="باز و بستن منو">
                <span class="nav-toggle-bars" aria-hidden="true"></span>
            </button>
        </div>
    </div>
</header>

<main id="main" class="container site-main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <h3>درباره</h3>
                <p><?= e($shortBio !== '' ? $shortBio : $siteName) ?></p>

                <?php if ($resumeUrl !== null): ?>
                    <a class="btn btn-gold btn-sm" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود رزومه PDF</a>
                <?php endif; ?>
            </div>

            <div class="footer-col">
                <h3>دسترسی سریع</h3>
                <ul class="footer-links">
                    <li><a href="/">صفحه اصلی</a></li>
                    <li><a href="/about">درباره من</a></li>
                    <li><a href="/portfolio">نمونه‌کارها</a></li>
                    <li><a href="/blog">وبلاگ</a></li>
                    <li><a href="/sitemap.xml">نقشه سایت</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>دسته‌های نمونه‌کار</h3>
                <ul class="footer-links">
                    <?php foreach (SITE_PORTFOLIO_CATEGORIES as $key => $label): ?>
                        <li>
                            <a href="/portfolio/<?= e($key) ?>"><?= e($label) ?></a>
                            <small class="footer-count">(<?= e(fa_num($counts[$key] ?? 0)) ?>)</small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="footer-col">
                <h3>ارتباط</h3>
                <?php if ($socials !== []): ?>
                    <ul class="social-list">
                        <?php foreach ($socials as $social): ?>
                            <li>
                                <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener nofollow"><?= e(mb_substr($social['name'], 0, 30)) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php $email = Settings::get('profile.contact_email'); ?>
                <?php if ($email !== ''): ?>
                    <p class="footer-mail"><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© <?= e(site_year()) ?> — <?= e($siteName) ?>. تمام حقوق محفوظ است.</p>
            <p><?= e(Settings::get('profile.location', '')) ?></p>
        </div>
    </div>
</footer>
<script src="/assets/theme.js?v=<?= e($jsVersion) ?>" defer></script>
</body>
</html>