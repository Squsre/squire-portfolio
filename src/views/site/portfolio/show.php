<?php
declare(strict_types=1);

use App\Core\Seo;

/** @var array<string, mixed> $item */
/** @var list<array<string, mixed>> $gallery */
/** @var list<string> $tags */
/** @var array<string, mixed> $links */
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
<nav class="breadcrumb" aria-label="مسیر صفحه">
    <a href="/">خانه</a><span>/</span>
    <a href="/portfolio">نمونه‌کارها</a><span>/</span>
    <a href="/portfolio/<?= e((string) $item['category']) ?>"><?= e($categoryLabel) ?></a><span>/</span>
    <span><?= e((string) $item['title']) ?></span>
</nav>

<article>
    <header class="article-head">
        <h1><?= e((string) $item['title']) ?></h1>
        <div class="article-meta">
            <span class="tag"><?= e($categoryLabel) ?></span>
            <span><?= $item['status'] === 'completed' ? 'تکمیل‌شده' : 'در حال توسعه' ?></span>
            <span><?= e(site_date((string) $item['created_at'])) ?></span>
        </div>
    </header>

    <?php if (!empty($item['cover_image'])): ?>
        <img class="article-cover" src="<?= e('/' . ltrim((string) $item['cover_image'], '/')) ?>"
             alt="<?= e((string) $item['title']) ?>">
    <?php endif; ?>

    <?php if (!empty($item['summary'])): ?>
        <p class="lead"><?= e((string) $item['summary']) ?></p>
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

    <?php if ($links !== []): ?>
        <section class="section mt-24">
            <h2 class="section-title">لینک‌های پروژه</h2>
            <ul class="post-list">
                <?php foreach ($links as $key => $url): ?>
                    <?php if (!is_string($url) || $url === '') { continue; } ?>
                    <li class="post-item">
                        <span><?= e($linkLabels[(string) $key] ?? (string) $key) ?></span>
                        <a href="<?= e($url) ?>" target="_blank" rel="noopener nofollow">مشاهده</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</article>

<?php if ($gallery !== []): ?>
    <section class="section mt-24">
        <h2 class="section-title">گالری تصاویر</h2>
        <div class="gallery">
            <?php foreach ($gallery as $image): ?>
                <img src="<?= e('/' . ltrim((string) $image['image_path'], '/')) ?>"
                     alt="<?= e((string) ($image['alt_text'] ?: $item['title'])) ?>" loading="lazy">
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<p class="mt-24"><a class="btn" href="/portfolio">بازگشت به نمونه‌کارها</a></p>