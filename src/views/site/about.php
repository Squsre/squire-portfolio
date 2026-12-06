<?php
declare(strict_types=1);

use App\Core\Markdown;
use App\Core\Seo;
use App\Core\Settings;

/** @var array<string, string> $profile */
/** @var array<string, list<array<string, mixed>>> $skills */
/** @var list<array{name: string, url: string}> $socials */
/** @var string|null $resumeUrl */
/** @var Seo $seo */

$rawName = trim((string) ($profile['profile.full_name'] ?? ''));
$name    = ($rawName === '' || $rawName === 'نام و نام خانوادگی') ? Settings::personName() : $rawName;
$job     = trim((string) ($profile['profile.job_title'] ?? '')) ?: 'توسعه‌دهنده بک‌اند، هوش مصنوعی و محصولات دیجیتال';
$longBio = trim((string) ($profile['profile.long_bio'] ?? ''));
$email   = trim((string) ($profile['profile.contact_email'] ?? '')) ?: 'hello@squire.ir';
$place   = trim((string) ($profile['profile.location'] ?? '')) ?: 'ایران';
$validSocials = site_valid_socials();
?>
<div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="/">خانه</a><span class="sep">/</span><span>درباره من و رزومه</span>
    </nav>

    <article class="section">
        <header class="article-head">
            <span class="eyebrow">رزومه و معرفی</span>
            <h1><?= e($name) ?></h1>

            <div class="article-meta">
                <span><?= e($job) ?></span>
                <span><?= e($place) ?></span>
                <span><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></span>
            </div>
        </header>

        <?php if ($longBio !== ''): ?>
            <div class="prose">
                <?= Markdown::toHtml($longBio) ?>
            </div>
        <?php else: ?>
            <div class="prose">
                <p>
                    من <strong><?= e($name) ?></strong> هستم؛ توسعه‌دهنده بک‌اند، مهندس هوش مصنوعی و سازنده محصولات دیجیتال. تمرکز اصلی من طراحی معماری‌های امن و مقیاس‌پذیر، سرویس‌های هوشمند و رابط‌های کاربری سریع و استاندارد است.
                </p>
            </div>
        <?php endif; ?>

        <div class="article-actions">
            <?php if ($resumeUrl !== null): ?>
                <a class="btn btn-primary" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود فایل PDF رزومه ↗</a>
            <?php endif; ?>
            <a class="btn btn-dark" href="/portfolio">مشاهده نمونه‌کارها</a>
            <a class="btn" href="mailto:<?= e($email) ?>">تماس مستقیم</a>
        </div>
    </article>

    <?php if ($skills !== []): ?>
        <section class="dark-band" aria-labelledby="about-skills">
            <div class="dark-band-head">
                <div>
                    <h2 id="about-skills">مهارت‌های <span class="text-orange">تخصصی</span></h2>
                </div>
                <p>سطح تسلط فنی بر اساس حوزه‌های توسعه</p>
            </div>

            <div class="skill-grid">
                <?php foreach ($skills as $group => $items): ?>
                    <div class="skill-card">
                        <h3><?= e(SITE_SKILL_CATEGORIES[$group] ?? $group) ?></h3>

                        <?php foreach ($items as $skill): ?>
                            <div class="skill-row">
                                <span><?= e((string) $skill['name']) ?></span>
                                <progress max="100" value="<?= e((string) $skill['level']) ?>"
                                          aria-label="<?= e((string) $skill['name']) ?>"></progress>
                                <span class="skill-level"><?= e(fa_num((int) $skill['level'])) ?>٪</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($validSocials !== [] || $email !== ''): ?>
        <section class="contact-band" aria-labelledby="about-contact">
            <div>
                <h2 id="about-contact">ارتباط با <span class="text-orange">من</span></h2>
                <p>از طریق شبکه‌های اجتماعی یا ایمیل در دسترس هستم.</p>
            </div>

            <div class="contact-actions">
                <?php if ($validSocials !== []): ?>
                    <ul class="social-icon-list social-icon-list--light">
                        <?php foreach ($validSocials as $social): ?>
                            <li>
                                <a class="social-icon-btn"
                                   href="<?= e($social['url']) ?>"
                                   target="_blank"
                                   rel="noopener nofollow"
                                   aria-label="<?= e($social['name']) ?>"
                                   title="<?= e($social['name']) ?>">
                                    <?= site_social_svg($social['key']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($email !== ''): ?>
                    <a class="btn btn-primary" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
