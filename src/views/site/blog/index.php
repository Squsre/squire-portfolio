<?php
declare(strict_types=1);

use App\Core\Seo;

/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var array<string, mixed>|null $category */
/** @var list<array<string, mixed>> $categories */
/** @var int $page */
/** @var Seo $seo */

$basePath = $category !== null ? '/blog/category/' . (string) $category['slug'] : '/blog';
$pages    = max(1, (int) ceil($total / 9));
$heading  = $category !== null ? (string) $category['name'] : 'وبلاگ';
?>
<div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="/">خانه</a><span class="sep">/</span>
        <?php if ($category !== null): ?>
            <a href="/blog">وبلاگ</a><span class="sep">/</span><span><?= e($heading) ?></span>
        <?php else: ?>
            <span>وبلاگ</span>
        <?php endif; ?>
    </nav>

    <div class="section-head">
        <div>
            <h1 class="section-title"><?= e($category !== null ? 'دسته‌بندی: ' . $heading : 'وبلاگ فنی') ?></h1>
            <p class="section-sub"><?= e(fa_num($total)) ?> مقاله منتشرشده</p>
        </div>
        <a class="section-link" href="/about">درباره نویسنده ↗</a>
    </div>

    <?php if ($category !== null && !empty($category['description'])): ?>
        <p class="lead section-lead"><?= e((string) $category['description']) ?></p>
    <?php endif; ?>

    <div class="chips" role="navigation" aria-label="فیلتر دسته‌بندی مقالات">
        <a class="chip <?= $category === null ? 'is-active' : '' ?>" href="/blog">همه</a>
        <?php foreach ($categories as $entry): ?>
            <a class="chip <?= $category !== null && (int) $entry['id'] === (int) $category['id'] ? 'is-active' : '' ?>"
               href="/blog/category/<?= e((string) $entry['slug']) ?>">
                <?= e((string) $entry['name']) ?> <small>(<?= e(fa_num((int) $entry['posts'])) ?>)</small>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($posts === []): ?>
        <div class="empty-state">
            <strong>هنوز مقاله‌ای در این بخش منتشر نشده است</strong>
            به‌زودی نوشته‌های تازه در همین صفحه قرار می‌گیرند.
        </div>
    <?php else: ?>
        <div class="post-grid">
            <?php foreach ($posts as $post): ?>
                <article class="card">
                    <?php if (!empty($post['cover_image'])): ?>
                        <a class="card-media" href="/blog/<?= e((string) $post['slug']) ?>" tabindex="-1" aria-hidden="true">
                            <img src="<?= e('/' . ltrim((string) $post['cover_image'], '/')) ?>"
                                 alt="<?= e((string) $post['title']) ?>"
                                 width="640" height="400" loading="lazy" decoding="async">
                        </a>
                    <?php endif; ?>

                    <div class="card-body">
                        <?php if (!empty($post['category'])): ?>
                            <span class="tag"><?= e((string) $post['category']) ?></span>
                        <?php endif; ?>

                        <h2><a href="/blog/<?= e((string) $post['slug']) ?>"><?= e((string) $post['title']) ?></a></h2>
                        <p><?= e((string) ($post['excerpt'] ?? '')) ?></p>

                        <div class="card-meta">
                            <span><?= e(site_date((string) ($post['published_at'] ?? ''))) ?></span>
                            <span><?= e(fa_num((int) $post['reading_time'])) ?> دقیقه مطالعه</span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pager" aria-label="صفحه‌بندی مقالات">
                <?php for ($index = 1; $index <= $pages; $index++): ?>
                    <?php if ($index === $page): ?>
                        <span class="is-current" aria-current="page"><?= e(fa_num($index)) ?></span>
                    <?php else: ?>
                        <a href="<?= e(site_page_url($basePath, $index)) ?>"><?= e(fa_num($index)) ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
