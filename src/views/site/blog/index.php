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
$heading  = $category !== null ? 'دسته‌بندی: ' . (string) $category['name'] : 'وبلاگ';
?>
<nav class="breadcrumb" aria-label="مسیر صفحه">
    <a href="/">خانه</a><span>/</span>
    <?php if ($category !== null): ?>
        <a href="/blog">وبلاگ</a><span>/</span><span><?= e((string) $category['name']) ?></span>
    <?php else: ?>
        <span>وبلاگ</span>
    <?php endif; ?>
</nav>

<header class="section-head">
    <h1 class="section-title"><?= e($heading) ?></h1>
    <span class="section-link"><?= e((string) $total) ?> مقاله</span>
</header>

<?php if ($category !== null && !empty($category['description'])): ?>
    <p class="lead"><?= e((string) $category['description']) ?></p>
<?php endif; ?>

<div class="chips">
    <a class="chip <?= $category === null ? 'is-active' : '' ?>" href="/blog">همه</a>
    <?php foreach ($categories as $item): ?>
        <a class="chip <?= $category !== null && (int) $item['id'] === (int) $category['id'] ? 'is-active' : '' ?>"
           href="/blog/category/<?= e((string) $item['slug']) ?>">
            <?= e((string) $item['name']) ?>
            <span class="muted">(<?= e((string) $item['posts']) ?>)</span>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($posts === []): ?>
    <div class="empty-state"><p>هنوز مقاله‌ای در این بخش منتشر نشده است.</p></div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($posts as $post): ?>
            <article class="card">
                <?php if (!empty($post['cover_image'])): ?>
                    <a href="/blog/<?= e((string) $post['slug']) ?>">
                        <img src="<?= e('/' . ltrim((string) $post['cover_image'], '/')) ?>" alt="<?= e((string) $post['title']) ?>" loading="lazy">
                    </a>
                <?php endif; ?>
                <div class="card-body">
                    <h2 class="card-title"><a href="/blog/<?= e((string) $post['slug']) ?>"><?= e((string) $post['title']) ?></a></h2>
                    <p><?= e((string) ($post['excerpt'] ?? '')) ?></p>
                    <div class="card-meta">
                        <?php if (!empty($post['category'])): ?>
                            <span class="tag"><?= e((string) $post['category']) ?></span>
                        <?php endif; ?>
                        <span><?= e(site_date((string) ($post['published_at'] ?? ''))) ?></span>
                        <span><?= e((string) $post['reading_time']) ?> دقیقه مطالعه</span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="صفحه‌بندی">
            <?php for ($index = 1; $index <= $pages; $index++): ?>
                <?php if ($index === $page): ?>
                    <span class="is-current"><?= e((string) $index) ?></span>
                <?php else: ?>
                    <a href="<?= e(site_page_url($basePath, $index)) ?>"><?= e((string) $index) ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>