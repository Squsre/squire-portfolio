<?php
declare(strict_types=1);

use App\Core\Seo;

/** @var list<array<string, mixed>> $items */
/** @var int $total */
/** @var string|null $activeCat */
/** @var array<string, string> $categories */
/** @var int $page */
/** @var Seo $seo */

$basePath = $activeCat !== null ? '/portfolio/' . $activeCat : '/portfolio';
$pages    = max(1, (int) ceil($total / 12));
$title    = $activeCat !== null ? 'نمونه‌کارها — ' . $categories[$activeCat] : 'نمونه‌کارها';
?>
<nav class="breadcrumb" aria-label="مسیر صفحه">
    <a href="/">خانه</a><span>/</span>
    <?php if ($activeCat !== null): ?>
        <a href="/portfolio">نمونه‌کارها</a><span>/</span><span><?= e($categories[$activeCat]) ?></span>
    <?php else: ?>
        <span>نمونه‌کارها</span>
    <?php endif; ?>
</nav>

<header class="section-head">
    <h1 class="section-title"><?= e($title) ?></h1>
    <span class="section-link"><?= e((string) $total) ?> پروژه</span>
</header>

<div class="chips">
    <a class="chip <?= $activeCat === null ? 'is-active' : '' ?>" href="/portfolio">همه</a>
    <?php foreach ($categories as $key => $label): ?>
        <a class="chip <?= $activeCat === $key ? 'is-active' : '' ?>" href="/portfolio/<?= e($key) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($items === []): ?>
    <div class="empty-state">
        <p>هنوز پروژه‌ای در این بخش منتشر نشده است.</p>
    </div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($items as $item): ?>
            <article class="card">
                <?php if (!empty($item['cover_image'])): ?>
                    <a href="/portfolio/<?= e((string) $item['slug']) ?>">
                        <img src="<?= e('/' . ltrim((string) $item['cover_image'], '/')) ?>" alt="<?= e((string) $item['title']) ?>" loading="lazy">
                    </a>
                <?php endif; ?>
                <div class="card-body">
                    <h2 class="card-title"><a href="/portfolio/<?= e((string) $item['slug']) ?>"><?= e((string) $item['title']) ?></a></h2>
                    <p><?= e((string) ($item['summary'] ?? '')) ?></p>
                    <div class="card-meta">
                        <span class="tag"><?= e($categories[(string) $item['category']] ?? '') ?></span>
                        <span><?= $item['status'] === 'completed' ? 'تکمیل‌شده' : 'در حال توسعه' ?></span>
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