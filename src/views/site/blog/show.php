<?php
declare(strict_types=1);

use App\Core\Seo;

/** @var array<string, mixed> $post */
/** @var list<string> $tags */
/** @var list<array<string, mixed>> $related */
/** @var string $contentHtml */
/** @var Seo $seo */

$categoryName = (string) ($post['category_name'] ?? '');
$categorySlug = (string) ($post['category_slug'] ?? '');
?>
<div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="/">خانه</a><span class="sep">/</span>
        <a href="/blog">وبلاگ</a>
        <?php if ($categoryName !== '' && $categorySlug !== ''): ?>
            <span class="sep">/</span><a href="/blog/category/<?= e($categorySlug) ?>"><?= e($categoryName) ?></a>
        <?php endif; ?>
        <span class="sep">/</span><span><?= e((string) $post['title']) ?></span>
    </nav>

    <article class="section article-wrap">
        <header class="article-head">
            <?php if ($categoryName !== ''): ?>
                <span class="eyebrow"><?= e($categoryName) ?></span>
            <?php endif; ?>

            <h1><?= e((string) $post['title']) ?></h1>

            <div class="article-meta">
                <?php if ($categoryName !== ''): ?>
                    <a href="/blog/category/<?= e($categorySlug) ?>"><?= e($categoryName) ?></a>
                <?php endif; ?>
                <span><?= e(site_date((string) ($post['published_at'] ?? $post['created_at']))) ?></span>
                <span><?= e(fa_num((int) $post['reading_time'])) ?> دقیقه مطالعه</span>
                <span><?= e(fa_num((int) $post['views'])) ?> بازدید</span>
            </div>
        </header>

        <?php if (!empty($post['cover_image'])): ?>
            <img class="article-cover"
                 src="<?= e('/' . ltrim((string) $post['cover_image'], '/')) ?>"
                 alt="<?= e((string) $post['title']) ?>"
                 width="1200" height="675" decoding="async">
        <?php endif; ?>

        <?php if (!empty($post['excerpt'])): ?>
            <p class="article-lead"><?= e((string) $post['excerpt']) ?></p>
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
    </article>

    <?php if ($related !== []): ?>
        <section class="section" aria-labelledby="related-posts">
            <div class="section-head">
                <div>
                    <h2 class="section-title" id="related-posts">مقالات مرتبط</h2>
                    <p class="section-sub">پیشنهاد برای ادامه مطالعه</p>
                </div>
                <a class="section-link" href="/blog">همه مقالات ↗</a>
            </div>

            <div class="post-grid">
                <?php foreach ($related as $entry): ?>
                    <article class="card">
                        <?php if (!empty($entry['cover_image'])): ?>
                            <a class="card-media" href="/blog/<?= e((string) $entry['slug']) ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?= e('/' . ltrim((string) $entry['cover_image'], '/')) ?>"
                                     alt="<?= e((string) $entry['title']) ?>"
                                     width="640" height="400" loading="lazy" decoding="async">
                            </a>
                        <?php endif; ?>

                        <div class="card-body">
                            <h3><a href="/blog/<?= e((string) $entry['slug']) ?>"><?= e((string) $entry['title']) ?></a></h3>
                            <p><?= e((string) ($entry['excerpt'] ?? '')) ?></p>
                            <div class="card-meta">
                                <span><?= e(site_date((string) ($entry['published_at'] ?? ''))) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <p class="article-back"><a class="btn btn-sm" href="/blog">بازگشت به وبلاگ</a></p>
</div>
