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
    <a href="/">خانه</a><span>/</span><span>درباره من</span>
</nav>

<article>
    <header class="article-head">
        <h1><?= e($name !== '' ? $name : 'درباره من') ?></h1>
        <?php if ($job !== ''): ?>
            <div class="article-meta">
                <span><?= e($job) ?></span>
                <?php if ($place !== ''): ?><span><?= e($place) ?></span><?php endif; ?>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($longBio !== ''): ?>
        <div class="prose">
            <?= Markdown::toHtml($longBio) ?>
        </div>
    <?php endif; ?>

    <?php if ($resumeUrl !== null): ?>
        <p class="hero-actions mt-24">
            <a class="btn btn-primary" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود رزومه (PDF)</a>
            <?php if ($email !== ''): ?>
                <a class="btn" href="mailto:<?= e($email) ?>">ارسال ایمیل</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</article>

<?php if ($skills !== []): ?>
    <section class="section mt-40">
        <h2 class="section-title">مهارت‌ها</h2>

        <?php foreach ($skills as $group => $items): ?>
            <div class="skill-group">
                <h3><?= e(SITE_SKILL_CATEGORIES[$group] ?? $group) ?></h3>
                <?php foreach ($items as $skill): ?>
                    <div class="skill-row">
                        <span><?= e((string) $skill['name']) ?></span>
                        <progress max="100" value="<?= e((string) $skill['level']) ?>"></progress>
                        <span class="skill-level"><?= e((string) $skill['level']) ?>٪</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php if ($socials !== []): ?>
    <section class="section">
        <h2 class="section-title">ارتباط با من</h2>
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