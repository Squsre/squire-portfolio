<?php
declare(strict_types=1);

use App\Core\Security;

/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var string $status */
/** @var int $category */
/** @var list<array<string, mixed>> $categories */
/** @var array<string, string> $statuses */

$pageUrl = static function (int $target) use ($search, $status, $category): string {
    $query = array_filter([
        'q'        => $search,
        'status'   => $status,
        'category' => $category > 0 ? $category : null,
        'page'     => $target > 1 ? $target : null,
    ], static fn ($value): bool => $value !== null && $value !== '');

    return admin_url('posts') . ($query === [] ? '' : '?' . http_build_query($query));
};
?>
<section class="card">
    <div class="card-head">
        <h2>مقالات <span class="muted small">(<?= e((string) $total) ?> مورد)</span></h2>
        <a class="btn btn-primary btn-sm" href="<?= e(admin_url('posts/create')) ?>">+ مقاله جدید</a>
    </div>

    <form class="filters" method="get" action="<?= e(admin_url('posts')) ?>">
        <label class="field grow">
            <span class="field-label">جستجو</span>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="عنوان یا خلاصه…">
        </label>

        <label class="field">
            <span class="field-label">دسته‌بندی</span>
            <select name="category">
                <option value="0">همه</option>
                <?php foreach ($categories as $item): ?>
                    <option value="<?= e((string) $item['id']) ?>" <?= $category === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= e((string) $item['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span class="field-label">وضعیت</span>
            <select name="status">
                <option value="">همه</option>
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit" class="btn btn-ghost">اعمال فیلتر</button>
        <a class="btn btn-ghost" href="<?= e(admin_url('posts')) ?>">پاک‌سازی</a>
    </form>

    <?php if ($posts === []): ?>
        <div class="empty">
            <strong>مقاله‌ای یافت نشد</strong>
            فیلترها را تغییر دهید یا مقاله جدیدی بنویسید.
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
                    <th>زمان مطالعه</th>
                    <th>آخرین تغییر</th>
                    <th>عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($posts as $post): ?>
                    <tr>
                        <td>
                            <div class="cell-title">
                                <?php if (!empty($post['cover_image'])): ?>
                                    <img class="thumb" src="<?= e('/' . (string) $post['cover_image']) ?>" alt="">
                                <?php else: ?>
                                    <span class="thumb" aria-hidden="true"></span>
                                <?php endif; ?>
                                <div>
                                    <div><?= e((string) $post['title']) ?></div>
                                    <div class="muted small mono">/<?= e((string) $post['slug']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="muted"><?= e((string) ($post['category'] ?? '—')) ?></td>
                        <td><span class="badge badge-<?= e((string) $post['status']) ?>"><?= e($statuses[(string) $post['status']] ?? '') ?></span></td>
                        <td class="mono"><?= e((string) $post['views']) ?></td>
                        <td class="mono"><?= e((string) $post['reading_time']) ?>′</td>
                        <td class="muted small nowrap"><?= e(fa_date((string) $post['updated_at'])) ?></td>
                        <td class="nowrap">
                            <div class="actions">
                                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts/' . (int) $post['id'] . '/edit')) ?>">ویرایش</a>
                                <?php if ($post['status'] === 'published'): ?>
                                    <a class="btn btn-ghost btn-sm" href="/blog/<?= e((string) $post['slug']) ?>" target="_blank" rel="noopener">سایت</a>
                                <?php endif; ?>
                                <form method="post"
                                      action="<?= e(admin_url('posts/' . (int) $post['id'] . '/delete')) ?>"
                                      data-confirm="مقاله «<?= e((string) $post['title']) ?>» حذف شود؟">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pager">
                <?php for ($index = 1; $index <= $pages; $index++): ?>
                    <?php if ($index === $page): ?>
                        <span class="is-current"><?= e((string) $index) ?></span>
                    <?php else: ?>
                        <a href="<?= e($pageUrl($index)) ?>"><?= e((string) $index) ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>