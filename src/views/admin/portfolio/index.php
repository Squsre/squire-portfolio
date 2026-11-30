<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $items */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var string $category */
/** @var string $status */
/** @var string $sort */
/** @var array<string, string> $categories */
/** @var array<string, string> $statuses */

$pageUrl = static function (int $target) use ($search, $category, $status, $sort): string {
    $query = array_filter([
        'q'        => $search,
        'category' => $category,
        'status'   => $status,
        'sort'     => $sort,
        'page'     => $target > 1 ? $target : null,
    ], static fn ($value): bool => $value !== null && $value !== '');

    return admin_url('portfolio') . ($query === [] ? '' : '?' . http_build_query($query));
};
?>
<section class="card">
    <div class="card-head">
        <h2>نمونه‌کارها <span class="muted small">(<?= e((string) $total) ?> مورد)</span></h2>
        <a class="btn btn-primary btn-sm" href="<?= e(admin_url('portfolio/create')) ?>">+ نمونه‌کار جدید</a>
    </div>

    <form class="filters" method="get" action="<?= e(admin_url('portfolio')) ?>">
        <label class="field grow">
            <span class="field-label">جستجو</span>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="عنوان یا خلاصه…">
        </label>

        <label class="field">
            <span class="field-label">دسته‌بندی</span>
            <select name="category">
                <option value="">همه</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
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

        <label class="field">
            <span class="field-label">مرتب‌سازی</span>
            <select name="sort">
                <?php
                $sortOptions = [
                    'order'    => 'ترتیب نمایش',
                    'newest'   => 'جدیدترین',
                    'title'    => 'عنوان (الفبا)',
                    'featured' => 'ویژه‌ها اول',
                ];
                ?>
                <?php foreach ($sortOptions as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit" class="btn btn-ghost">اعمال فیلتر</button>
        <a class="btn btn-ghost" href="<?= e(admin_url('portfolio')) ?>">پاک‌سازی</a>
    </form>

    <?php if ($items === []): ?>
        <div class="empty">
            <strong>نمونه‌کاری یافت نشد</strong>
            با فیلترهای دیگر امتحان کنید یا اولین نمونه‌کار را بسازید.
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>پروژه</th>
                    <th>دسته</th>
                    <th>وضعیت</th>
                    <th>ترتیب</th>
                    <th>آخرین تغییر</th>
                    <th>عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div class="cell-title">
                                <?php if (!empty($item['cover_image'])): ?>
                                    <img class="thumb" src="<?= e('/' . (string) $item['cover_image']) ?>" alt="">
                                <?php else: ?>
                                    <span class="thumb" aria-hidden="true"></span>
                                <?php endif; ?>
                                <div>
                                    <div>
                                        <?= e((string) $item['title']) ?>
                                        <?php if ((int) $item['is_featured'] === 1): ?>
                                            <span class="badge badge-featured">ویژه</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="muted small mono">/<?= e((string) $item['slug']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-<?= e((string) $item['category']) ?>"><?= e($categories[(string) $item['category']] ?? '') ?></span></td>
                        <td><span class="badge badge-<?= e((string) $item['status']) ?>"><?= e($statuses[(string) $item['status']] ?? '') ?></span></td>
                        <td class="mono"><?= e((string) $item['sort_order']) ?></td>
                        <td class="muted small nowrap"><?= e(fa_date((string) $item['updated_at'])) ?></td>
                        <td class="nowrap">
                            <div class="actions">
                                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('portfolio/' . (int) $item['id'] . '/edit')) ?>">ویرایش</a>
                                <a class="btn btn-ghost btn-sm" href="/portfolio/<?= e((string) $item['slug']) ?>" target="_blank" rel="noopener">سایت</a>
                                <form method="post"
                                      action="<?= e(admin_url('portfolio/' . (int) $item['id'] . '/delete')) ?>"
                                      data-confirm="نمونه‌کار «<?= e((string) $item['title']) ?>» همراه با تصاویرش حذف شود؟">
                                    <?= App\Core\Security::csrfField() ?>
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