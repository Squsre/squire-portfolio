<?php
declare(strict_types=1);

use App\Core\Seo;

/** @var array<string, string> $profile */
/** @var array<string, list<array<string, mixed>>> $skills */
/** @var list<array<string, mixed>> $featured */
/** @var list<array<string, mixed>> $posts */
/** @var string|null $resumeUrl */
/** @var Seo $seo */

$name     = $profile['profile.full_name'] ?? '';
$jobTitle = $profile['profile.job_title'] ?? '';
$bio      = $profile['profile.short_bio'] ?? '';
$socials  = App\Core\Settings::socialLinks();
?>
<section class="hero">
    <h1><?= e($name !== '' ? $name : $seo->titleText()) ?></h1>

    <?php if ($jobTitle !== ''): ?>
        <p class="job-title"><?= e($jobTitle) ?></p>
    <?php endif; ?>

    <?php if ($bio !== ''): ?>
        <p class="lead"><?= e($bio) ?></p>
    <?php endif; ?>

    <div class="hero-actions">
        <a class="btn btn-primary" href="/portfolio">مشاهده نمونه‌کارها</a>
        <a class="btn" href="/about">درباره من</a>
        <?php if ($resumeUrl !== null): ?>
            <a class="btn" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود رزومه (PDF)</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($skills !== []): ?>
    <section class="section" id="skills">
        <div class="section-head">
            <h2 class="section-title">مهارت‌ها</h2>
            <a class="section-link" href="/about">جزئیات بیشتر</a>
        </div>

        <?php foreach ($skills as $group => $items): ?>
            <div class="skill-group">
                <h3><?= e(SITE_SKILL_CATEGORIES[$group] ?? $group) ?></h3>

                <?php foreach ($items as $skill): ?>
                    <div class="skill-row">
                        <span><?= e((string) $skill['name']) ?></span>
                        <progress max="100" value="<?= e((string) $skill['level']) ?>" aria-label="<?= e((string) $skill['name']) ?>"></progress>
                        <span class="skill-level"><?= e((string) $skill['level']) ?>٪</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php if ($featured !== []): ?>
    <section class="section" id="portfolio">
        <div class="section-head">
            <h2 class="section-title">نمونه‌کارهای منتخب</h2>
            <a class="section-link" href="/portfolio">همه نمونه‌کارها</a>
        </div>

        <div class="grid">
            <?php foreach ($featured as $item): ?>
                <article class="card">
                    <?php if (!empty($item['cover_image'])): ?>
                        <a href="/portfolio/<?= e((string) $item['slug']) ?>">
                            <img src="<?= e('/' . ltrim((string) $item['cover_image'], '/')) ?>" alt="<?= e((string) $item['title']) ?>" loading="lazy">
                        </a>
                    <?php endif; ?>
                    <div class="card-body">
                        <h3><a href="/portfolio/<?= e((string) $item['slug']) ?>"><?= e((string) $item['title']) ?></a></h3>
                        <p><?= e((string) ($item['summary'] ?? '')) ?></p>
                        <div class="card-meta">
                            <span class="tag"><?= e(SITE_PORTFOLIO_CATEGORIES[$item['category']] ?? $item['category']) ?></span>
                            <?php if ((string) $item['status'] === 'in_progress'): ?>
                                <span>در حال توسعه</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($posts !== []): ?>
    <section class="section" id="blog">
        <div class="section-head">
            <h2 class="section-title">آخرین نوشته‌ها</h2>
            <a class="section-link" href="/blog">همه مقالات</a>
        </div>

        <ul class="post-list">
            <?php foreach ($posts as $post): ?>
                <li class="post-item">
                    <div>
                        <h3><a href="/blog/<?= e((string) $post['slug']) ?>"><?= e((string) $post['title']) ?></a></h3>
                        <p><?= e((string) ($post['excerpt'] ?? '')) ?></p>
                    </div>
                    <span class="post-date"><?= e(site_date((string) ($post['published_at'] ?? ''))) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($socials !== []): ?>
    <section class="section" id="contact">
        <div class="section-head">
            <h2 class="section-title">در شبکه‌های اجتماعی</h2>
        </div>

        <ul class="social-list">
            <?php foreach ($socials as $social): ?>
                <li><a href="<?= e($social['url']) ?>" target="_blank" rel="noopener nofollow"><?= e(mb_substr($social['name'], 0, 30)) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>