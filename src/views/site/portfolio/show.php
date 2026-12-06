<?php
declare(strict_types=1);

use App\Core\Seo;

/** @var array<string, mixed> $item */
/** @var list<array<string, mixed>> $gallery */
/** @var list<string> $tags */
/** @var array<string, mixed> $links */
/** @var list<array<string, mixed>> $related */
/** @var string $categoryLabel */
/** @var string $contentHtml */
/** @var Seo $seo */

$linkLabels = [
    'demo'       => 'سایت / دمو',
    'github'     => 'گیت‌هاب',
    'cafebazaar' => 'کافه‌بازار',
    'myket'      => 'مایکت',
];
?>
<div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="/">خانه</a><span class="sep">/</span>
        <a href="/portfolio">نمونه‌کارها</a><span class="sep">/</span>
        <a href="/portfolio/<?= e((string) $item['category']) ?>"><?= e($categoryLabel) ?></a><span class="sep">/</span>
        <span><?= e((string) $item['title']) ?></span>
    </nav>

    <article class="article-wrap">
        <header class="article-head">
            <span class="eyebrow"><?= e($categoryLabel) ?></span>
            <h1><?= e((string) $item['title']) ?></h1>

            <div class="article-meta">
                <span class="status <?= $item['status'] === 'in_progress' ? 'status--wip' : '' ?>">
                    <?= $item['status'] === 'completed' ? 'تکمیل‌شده' : 'در حال توسعه' ?>
                </span>
                <span><?= e(site_date((string) $item['created_at'])) ?></span>
                <span><?= e(fa_num(count($gallery))) ?> تصویر در گالری</span>
            </div>
        </header>

        <?php if (!empty($item['cover_image'])): ?>
            <img class="article-cover"
                 src="<?= e('/' . ltrim((string) $item['cover_image'], '/')) ?>"
                 alt="<?= e((string) $item['title']) ?>"
                 width="1200" height="675" decoding="async">
        <?php endif; ?>

        <?php if (!empty($item['summary'])): ?>
            <p class="article-lead"><?= e((string) $item['summary']) ?></p>
        <?php endif; ?>

        <div class="prose">
            <?= $contentHtml ?>
        </div>

        <?php if ($tags !== []): ?>
            <div class="chips article-chips">
                <?php foreach ($tags as $tag): ?>
                    <span class="chip"><?= e($tag) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($links !== []): ?>
            <section class="section" aria-labelledby="project-links">
                <div class="section-head">
                    <div>
                        <h2 class="section-title" id="project-links">لینک‌های پروژه</h2>
                        <p class="section-sub">دسترسی به نسخه اجرایی و مخزن کد</p>
                    </div>
                </div>

                <ul class="link-list">
                    <?php foreach ($links as $key => $url): ?>
                        <?php if (!is_string($url) || $url === '') { continue; } ?>
                        <li>
                            <span><?= e($linkLabels[(string) $key] ?? (string) $key) ?></span>
                            <a class="btn btn-primary btn-sm" href="<?= e($url) ?>" target="_blank" rel="noopener nofollow">مشاهده ↗</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </article>

    <?php if ($gallery !== []): ?>
        <section class="section" aria-labelledby="project-gallery">
            <div class="section-head">
                <div>
                    <h2 class="section-title" id="project-gallery">گالری تصاویر</h2>
                    <p class="section-sub"><?= e(fa_num(count($gallery))) ?> تصویر</p>
                </div>
            </div>

            <div class="gallery">
                <?php foreach ($gallery as $image): ?>
                    <img src="<?= e('/' . ltrim((string) $image['image_path'], '/')) ?>"
                         alt="<?= e((string) ($image['alt_text'] ?: $item['title'])) ?>"
                         width="800" height="600" loading="lazy" decoding="async">
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($related !== []): ?>
        <section class="section" aria-labelledby="related-projects">
            <div class="section-head">
                <div>
                    <h2 class="section-title" id="related-projects">پروژه‌های مرتبط</h2>
                    <p class="section-sub">سایر پروژه‌های دسته <?= e($categoryLabel) ?></p>
                </div>
                <a class="section-link" href="/portfolio/<?= e((string) $item['category']) ?>">همه این دسته ↗</a>
            </div>

            <div class="grid">
                <?php foreach ($related as $entry): ?>
                    <article class="card">
                        <?php if (!empty($entry['cover_image'])): ?>
                            <a class="card-media" href="/portfolio/<?= e((string) $entry['slug']) ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?= e('/' . ltrim((string) $entry['cover_image'], '/')) ?>"
                                     alt="<?= e((string) $entry['title']) ?>"
                                     width="640" height="400" loading="lazy" decoding="async">
                            </a>
                        <?php endif; ?>

                        <div class="card-body">
                            <h3><a href="/portfolio/<?= e((string) $entry['slug']) ?>"><?= e((string) $entry['title']) ?></a></h3>
                            <p><?= e((string) ($entry['summary'] ?? '')) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <p class="article-back"><a class="btn btn-sm" href="/portfolio">بازگشت به نمونه‌کارها</a></p>
</div>
