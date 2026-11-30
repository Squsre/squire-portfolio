<?php
declare(strict_types=1);

use App\Core\Seo;

/** @var array<string, mixed> $post */
/** @var list<string> $tags */
/** @var string $contentHtml */
/** @var Seo $seo */

$categoryName = (string) ($post['category_name'] ?? '');
$categorySlug = (string) ($post['category_slug'] ?? '');
?>
<nav class="breadcrumb" aria-label="مسیر صفحه">
    <a href="/">خانه</a><span>/</span>
    <a href="/blog">وبلاگ</a>
    <?php if ($categoryName !== '' && $categorySlug !== ''): ?>
        <span>/</span><a href="/blog/category/<?= e($categorySlug) ?>"><?= e($categoryName) ?></a>
    <?php endif; ?>
    <span>/</span><span><?= e((string) $post['title']) ?></span>
</nav>

<article>
    <header class="article-head">
        <h1><?= e((string) $post['title']) ?></h1>
        <div class="article-meta">
            <?php if ($categoryName !== ''): ?>
                <a class="tag" href="/blog/category/<?= e($categorySlug) ?>"><?= e($categoryName) ?></a>
            <?php endif; ?>
            <span><?= e(site_date((string) ($post['published_at'] ?? $post['created_at']))) ?></span>
            <span><?= e((string) $post['reading_time']) ?> دقیقه مطالعه</span>
            <span><?= e(number_format((int) $post['views'])) ?> بازدید</span>
        </div>
    </header>

    <?php if (!empty($post['cover_image'])): ?>
        <img class="article-cover" src="<?= e('/' . ltrim((string) $post['cover_image'], '/')) ?>"
             alt="<?= e((string) $post['title']) ?>">
    <?php endif; ?>

    <div class="prose">
        <?= $contentHtml ?>
    </div>

    <?php if ($tags !== []): ?>
        <div class="chips mt-24">
            <?php foreach ($tags as $tag): ?>
                <span class="chip"><?= e($tag) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</article>

<p class="mt-24"><a class="btn" href="/blog">بازگشت به وبلاگ</a></p>