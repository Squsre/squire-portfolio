<?php
declare(strict_types=1);

use App\Core\Markdown;
use App\Core\Seo;

/** @var array<string, string> $profile */
/** @var array<string, list<array<string, mixed>>> $skills */
/** @var list<array{name: string, url: string}> $socials */
/** @var string|null $resumeUrl */
/** @var Seo $seo */

$name    = $profile['profile.full_name'] ?? '';
$job     = $profile['profile.job_title'] ?? '';
$longBio = $profile['profile.long_bio'] ?? '';
$email   = $profile['profile.contact_email'] ?? '';
$place   = $profile['profile.location'] ?? '';
?>
<nav class="breadcrumb" aria-label="مسیر صفحه">
    <a href="/">خانه</a><span class="sep">/</span><span>درباره من</span>
</nav>

<article class="section">
    <header class="article-head">
        <span class="eyebrow">رزومه</span>
        <h1><?= e($name !== '' ? $name : 'درباره من') ?></h1>

        <div class="article-meta">
            <?php if ($job !== ''): ?><span><?= e($job) ?></span><?php endif; ?>
            <?php if ($place !== ''): ?><span><?= e($place) ?></span><?php endif; ?>
            <?php if ($email !== ''): ?><span><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></span><?php endif; ?>
        </div>
    </header>

    <?php if ($longBio !== ''): ?>
        <div class="prose">
            <?= Markdown::toHtml($longBio) ?>
        </div>
    <?php endif; ?>

    <div class="hero-actions article-actions">
        <?php if ($resumeUrl !== null): ?>
            <a class="btn btn-primary" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود فایل PDF رزومه</a>
        <?php endif; ?>
        <a class="btn btn-gold" href="/portfolio">مشاهده نمونه‌کارها</a>
    </div>
</article>

<?php if ($skills !== []): ?>
    <section class="section" aria-labelledby="about-skills">
        <div class="section-head">
            <div class="titles">
                <h2 class="section-title" id="about-skills">مهارت‌ها</h2>
                <p class="section-sub">دسته‌بندی‌شده بر اساس حوزه تخصص</p>
            </div>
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

<?php if ($socials !== []): ?>
    <section class="section" aria-labelledby="about-contact">
        <div class="section-head">
            <div class="titles">
                <h2 class="section-title" id="about-contact">ارتباط با من</h2>
                <p class="section-sub">از طریق شبکه‌های زیر در دسترس هستم</p>
            </div>
        </div>

        <ul class="social-list">
            <?php foreach ($socials as $social): ?>
                <li><a href="<?= e($social['url']) ?>" target="_blank" rel="noopener nofollow"><?= e(mb_substr($social['name'], 0, 30)) ?></a></li>
            <?php endforeach; ?>
            <?php if ($email !== ''): ?>
                <li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
            <?php endif; ?>
        </ul>
    </section>
<?php endif; ?>