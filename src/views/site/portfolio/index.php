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
$heading  = $activeCat !== null ? 'نمونه‌کارها — ' . $categories[$activeCat] : 'نمونه‌کارها';
$counts   = site_category_counts();
?>
<div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="/">خانه</a><span class="sep">/</span>
        <?php if ($activeCat !== null): ?>
            <a href="/portfolio">نمونه‌کارها</a><span class="sep">/</span><span><?= e($categories[$activeCat]) ?></span>
        <?php else: ?>
            <span>نمونه‌کارها</span>
        <?php endif; ?>
    </nav>

    <div class="section-head">
        <div>
            <h1 class="section-title"><?= e($heading) ?></h1>
            <p class="section-sub"><?= e(fa_num($total)) ?> پروژه در این بخش</p>
        </div>
        <a class="section-link" href="/about">درباره من ↗</a>
    </div>

    <div class="chips" role="navigation" aria-label="فیلتر دسته‌بندی">
        <a class="chip <?= $activeCat === null ? 'is-active' : '' ?>" href="/portfolio">
            همه <small>(<?= e(fa_num(array_sum($counts))) ?>)</small>
        </a>
        <?php foreach ($categories as $key => $label): ?>
            <a class="chip <?= $activeCat === $key ? 'is-active' : '' ?>" href="/portfolio/<?= e($key) ?>">
                <?= e($label) ?> <small>(<?= e(fa_num($counts[$key] ?? 0)) ?>)</small>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($items === []): ?>
        <div class="empty-state">
            <strong>هنوز پروژه‌ای در این بخش منتشر نشده است</strong>
            به‌زودی نمونه‌کارهای تازه در همین صفحه اضافه می‌شوند.
        </div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($items as $item): ?>
                <article class="card">
                    <?php if (!empty($item['cover_image'])): ?>
                        <a class="card-media" href="/portfolio/<?= e((string) $item['slug']) ?>" tabindex="-1" aria-hidden="true">
                            <img src="<?= e('/' . ltrim((string) $item['cover_image'], '/')) ?>"
                                 alt="<?= e((string) $item['title']) ?>"
                                 width="640" height="400" loading="lazy" decoding="async">
                        </a>
                    <?php endif; ?>

                    <div class="card-body">
                        <span class="tag"><?= e($categories[(string) $item['category']] ?? '') ?></span>
                        <h2><a href="/portfolio/<?= e((string) $item['slug']) ?>"><?= e((string) $item['title']) ?></a></h2>
                        <p><?= e((string) ($item['summary'] ?? '')) ?></p>

                        <div class="card-meta">
                            <span class="status <?= $item['status'] === 'in_progress' ? 'status--wip' : '' ?>">
                                <?= $item['status'] === 'completed' ? 'تکمیل‌شده' : 'در حال توسعه' ?>
                            </span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pager" aria-label="صفحه‌بندی نمونه‌کارها">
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
