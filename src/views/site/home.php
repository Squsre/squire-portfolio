<?php
declare(strict_types=1);

use App\Core\Seo;
use App\Core\Settings;

/** @var array<string, string> $profile */
/** @var array<string, list<array<string, mixed>>> $skills */
/** @var list<array<string, mixed>> $featured */
/** @var list<array<string, mixed>> $posts */
/** @var array<string, int> $counts */
/** @var string|null $resumeUrl */
/** @var Seo $seo */

$name     = $profile['profile.full_name'] ?? '';
$jobTitle = $profile['profile.job_title'] ?? '';
$bio      = $profile['profile.short_bio'] ?? '';
$socials  = Settings::socialLinks();
$monogram = mb_substr($name !== '' ? $name : 'و', 0, 1);
?>
<section class="hero">
    <div class="hero-inner">
        <div>
            <?php if ($jobTitle !== ''): ?>
                <span class="eyebrow"><?= e($jobTitle) ?></span>
            <?php endif; ?>

            <h1><?= e($name !== '' ? $name : $seo->titleText()) ?></h1>

            <?php if ($bio !== ''): ?>
                <p class="lead"><?= e($bio) ?></p>
            <?php endif; ?>

            <div class="hero-actions">
                <a class="btn btn-primary" href="/portfolio">مشاهده نمونه‌کارها</a>
                <?php if ($resumeUrl !== null): ?>
                    <a class="btn btn-gold" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود رزومه PDF</a>
                <?php endif; ?>
                <a class="btn" href="/about">درباره من</a>
            </div>

            <?php if ($socials !== []): ?>
                <ul class="social-list hero-socials">
                    <?php foreach ($socials as $social): ?>
                        <li>
                            <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener nofollow"><?= e(mb_substr($social['name'], 0, 30)) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="hero-mark" aria-hidden="true">
            <span><?= e($monogram) ?></span>
            <small>رزومه</small>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="categories-title">
    <div class="section-head">
        <div class="titles">
            <h2 class="section-title" id="categories-title">دسته‌بندی نمونه‌کارها</h2>
            <p class="section-sub">دسترسی سریع به حوزه‌های کاری</p>
        </div>
        <a class="section-link" href="/portfolio">همه پروژه‌ها</a>
    </div>

    <div class="cat-grid">
        <?php foreach (SITE_PORTFOLIO_CATEGORIES as $key => $label): ?>
            <a class="cat-card" href="/portfolio/<?= e($key) ?>">
                <span>
                    <strong><?= e($label) ?></strong><br>
                    <small><?= e(fa_num($counts[$key] ?? 0)) ?> پروژه</small>
                </span>
                <span class="cat-count" aria-hidden="true"><?= e(fa_num($counts[$key] ?? 0)) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($featured !== []): ?>
    <section class="section" aria-labelledby="featured-title">
        <div class="section-head">
            <div class="titles">
                <h2 class="section-title" id="featured-title">نمونه‌کارهای منتخب</h2>
                <p class="section-sub">پروژه‌هایی که بیشترین تمرکز را روی آن‌ها داشته‌ام</p>
            </div>
            <a class="section-link" href="/portfolio">آرشیو کامل</a>
        </div>

        <div class="grid grid--three">
            <?php foreach ($featured as $item): ?>
                <article class="card">
                    <?php if (!empty($item['cover_image'])): ?>
                        <a class="card-media" href="/portfolio/<?= e((string) $item['slug']) ?>" tabindex="-1" aria-hidden="true">
                            <img src="<?= e('/' . ltrim((string) $item['cover_image'], '/')) ?>"
                                 alt="<?= e((string) $item['title']) ?>"
                                 width="640" height="360" loading="lazy" decoding="async">
                        </a>
                    <?php endif; ?>

                    <div class="card-body">
                        <span class="tag"><?= e(SITE_PORTFOLIO_CATEGORIES[(string) $item['category']] ?? '') ?></span>
                        <h3><a href="/portfolio/<?= e((string) $item['slug']) ?>"><?= e((string) $item['title']) ?></a></h3>
                        <p><?= e((string) ($item['summary'] ?? '')) ?></p>

                        <div class="card-meta">
                            <span class="status <?= $item['status'] === 'in_progress' ? 'status--wip' : '' ?>">
                                <?= $item['status'] === 'completed' ? 'تکمیل‌شده' : 'در حال توسعه' ?>
                            </span>
                            <?php $tags = json_decode((string) ($item['tech_tags'] ?? '[]'), true); ?>
                            <?php if (is_array($tags)): ?>
                                <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                    <span class="tag"><?= e((string) $tag) ?></span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($skills !== []): ?>
    <section class="section" aria-labelledby="skills-title">
        <div class="section-head">
            <div class="titles">
                <h2 class="section-title" id="skills-title">مهارت‌ها</h2>
                <p class="section-sub">سطح تسلط بر اساس دسته‌بندی</p>
            </div>
            <a class="section-link" href="/about">جزئیات بیشتر</a>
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

<?php if ($posts !== []): ?>
    <section class="section" aria-labelledby="posts-title">
        <div class="section-head">
            <div class="titles">
                <h2 class="section-title" id="posts-title">آخرین نوشته‌ها</h2>
                <p class="section-sub">یادداشت‌هایی از کار و تجربه</p>
            </div>
            <a class="section-link" href="/blog">همه مقالات</a>
        </div>

        <div class="post-grid">
            <?php foreach ($posts as $post): ?>
                <article class="card">
                    <?php if (!empty($post['cover_image'])): ?>
                        <a class="card-media" href="/blog/<?= e((string) $post['slug']) ?>" tabindex="-1" aria-hidden="true">
                            <img src="<?= e('/' . ltrim((string) $post['cover_image'], '/')) ?>"
                                 alt="<?= e((string) $post['title']) ?>"
                                 width="640" height="360" loading="lazy" decoding="async">
                        </a>
                    <?php endif; ?>

                    <div class="card-body">
                        <?php if (!empty($post['category'])): ?>
                            <span class="tag"><?= e((string) $post['category']) ?></span>
                        <?php endif; ?>

                        <h3><a href="/blog/<?= e((string) $post['slug']) ?>"><?= e((string) $post['title']) ?></a></h3>
                        <p><?= e((string) ($post['excerpt'] ?? '')) ?></p>

                        <div class="card-meta">
                            <span><?= e(site_date((string) ($post['published_at'] ?? ''))) ?></span>
                            <span><?= e(fa_num((int) $post['reading_time'])) ?> دقیقه مطالعه</span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($featured === [] && $posts === [] && $skills === []): ?>
    <div class="empty-state">
        <strong>محتوای سایت در حال آماده‌سازی است</strong>
        به‌زودی نمونه‌کارها و مقالات در همین صفحه منتشر می‌شوند.
    </div>
<?php endif; ?>