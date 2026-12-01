<?php
declare(strict_types=1);

/** @var array<string, mixed> $stats */
/** @var list<array<string, mixed>> $latestPosts */
/** @var list<array<string, mixed>> $latestPortfolio */
/** @var array<string, mixed> $resume */
/** @var string $theme */

$categoryLabels = [
    'website'  => 'وب‌سایت',
    'app'      => 'اپلیکیشن',
    'game'     => 'بازی',
    'software' => 'نرم‌افزار',
];
?>
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">کل نمونه‌کارها</div>
        <div class="stat-value"><?= e((string) $stats['portfolio_total']) ?></div>
        <div class="stat-split">
            <?php foreach ($stats['portfolio_by_category'] as $key => $count): ?>
                <span><?= e($categoryLabels[$key] ?? $key) ?> <b><?= e((string) $count) ?></b></span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">مقالات</div>
        <div class="stat-value"><?= e((string) ($stats['posts_published'] + $stats['posts_draft'])) ?></div>
        <div class="stat-split">
            <span>منتشرشده <b><?= e((string) $stats['posts_published']) ?></b></span>
            <span>پیش‌نویس <b><?= e((string) $stats['posts_draft']) ?></b></span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">مجموع بازدید مقالات</div>
        <div class="stat-value"><?= e(number_format((int) $stats['views'])) ?></div>
        <div class="stat-note">بر اساس فیلد views</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">دسته‌بندی‌ها / مهارت‌ها</div>
        <div class="stat-value"><?= e((string) $stats['categories']) ?> / <?= e((string) $stats['skills']) ?></div>
        <div class="stat-note"><?= e((string) $stats['featured']) ?> نمونه‌کار ویژه</div>
    </div>
</div>

<div class="dash-grid">
    <div>
        <section class="card">
            <div class="card-head">
                <h2>آخرین مقالات</h2>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts')) ?>">همه مقالات</a>
            </div>
            <?php if ($latestPosts === []): ?>
                <div class="empty">
                    <strong>هنوز مقاله‌ای ثبت نشده است</strong>
                    اولین مقاله را بسازید تا در وبلاگ نمایش داده شود.
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                        <tr>
                            <th>عنوان</th>
                            <th>دسته</th>
                            <th>وضعیت</th>
                            <th>بازدید</th>
                            <th>آخرین تغییر</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($latestPosts as $post): ?>
                            <tr>
                                <td>
                                    <div class="cell-title">
                                        <span><?= e((string) $post['title']) ?></span>
                                    </div>
                                </td>
                                <td class="muted"><?= e((string) ($post['category'] ?? '—')) ?></td>
                                <td><span class="badge badge-<?= e((string) $post['status']) ?>"><?= $post['status'] === 'published' ? 'منتشرشده' : 'پیش‌نویس' ?></span></td>
                                <td class="mono"><?= e((string) $post['views']) ?></td>
                                <td class="muted small nowrap"><?= e(fa_date((string) $post['updated_at'])) ?></td>
                                <td class="nowrap">
                                    <div class="actions">
                                        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts/' . (int) $post['id'] . '/edit')) ?>">ویرایش</a>
                                        <?php if ($post['status'] === 'published'): ?>
                                            <a class="btn btn-ghost btn-sm" href="/blog/<?= e((string) $post['slug']) ?>" target="_blank" rel="noopener">مشاهده</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>آخرین نمونه‌کارها</h2>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('portfolio')) ?>">همه نمونه‌کارها</a>
            </div>
            <?php if ($latestPortfolio === []): ?>
                <div class="empty">
                    <strong>هنوز نمونه‌کاری ثبت نشده است</strong>
                    پروژه‌های خود را اضافه کنید تا در صفحه نمونه‌کارها دیده شوند.
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                        <tr>
                            <th>پروژه</th>
                            <th>دسته</th>
                            <th>وضعیت</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($latestPortfolio as $item): ?>
                            <tr>
                                <td>
                                    <div class="cell-title">
                                        <?php if (!empty($item['cover_image'])): ?>
                                            <img class="thumb" src="<?= e('/' . (string) $item['cover_image']) ?>" alt="">
                                        <?php endif; ?>
                                        <div>
                                            <div><?= e((string) $item['title']) ?></div>
                                            <?php if ((int) $item['is_featured'] === 1): ?>
                                                <span class="badge badge-featured">ویژه</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= e((string) $item['category']) ?>"><?= e($categoryLabels[(string) $item['category']] ?? '') ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= e((string) $item['status']) ?>"><?= $item['status'] === 'completed' ? 'تکمیل‌شده' : 'در حال توسعه' ?></span>
                                </td>
                                <td class="nowrap">
                                    <div class="actions">
                                        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('portfolio/' . (int) $item['id'] . '/edit')) ?>">ویرایش</a>
                                        <a class="btn btn-ghost btn-sm" href="/portfolio/<?= e((string) $item['slug']) ?>" target="_blank" rel="noopener">مشاهده</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div>
        <section class="card">
            <div class="card-head"><h2>وضعیت رزومه</h2></div>
            <div class="card-body">
                <?php if ($resume['exists']): ?>
                    <p class="small mt-0">
                        فایل PDF آپلود شده است.
                        <br>
                        <span class="muted">آخرین جایگزینی: <?= e(fa_date((string) $resume['updated'])) ?></span>
                    </p>
                    <div class="actions">
                        <a class="btn btn-primary btn-sm" href="<?= e((string) $resume['url']) ?>" target="_blank" rel="noopener">دانلود / تست</a>
                        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('settings')) ?>#resume">مدیریت</a>
                    </div>
                <?php else: ?>
                    <p class="small mt-0">هنوز رزومه‌ای آپلود نشده است. از صفحه تنظیمات فایل PDF را بارگذاری کنید.</p>
                    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('settings')) ?>#resume">آپلود رزومه</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>تم فعال سایت</h2></div>
            <div class="card-body">
                <p class="mono muted-mono"><?= e($theme) ?></p>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('settings')) ?>#profile">تغییر تم</a>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>دسترسی سریع</h2></div>
            <div class="card-body">
                <div class="actions">
                    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('portfolio/create')) ?>">نمونه‌کار جدید</a>
                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts/create')) ?>">مقاله جدید</a>
                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('skills')) ?>">مهارت جدید</a>
                </div>
            </div>
        </section>
    </div>
</div>