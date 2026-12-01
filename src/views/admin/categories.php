<?php
declare(strict_types=1);

use App\Core\Security;

/** @var list<array<string, mixed>> $categories */
/** @var array<string, mixed>|null $editing */

$isEditing = $editing !== null;
$action    = $isEditing ? admin_url('categories/' . (int) $editing['id']) : admin_url('categories');
?>
<div class="split-grid">
    <form method="post" action="<?= e($action) ?>" class="card">
        <?= Security::csrfField() ?>

        <div class="card-head">
            <h2><?= $isEditing ? 'ویرایش دسته‌بندی' : 'دسته‌بندی جدید' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('categories')) ?>">انصراف</a>
            <?php endif; ?>
        </div>

        <div class="card-body">
            <label class="field mb-16">
                <span class="field-label">نام دسته *</span>
                <input type="text" name="name" required maxlength="100"
                       value="<?= e((string) ($editing['name'] ?? '')) ?>"
                       data-slug-source data-slug-target="#category-slug"
                       placeholder="مثلاً: امنیت وب">
            </label>

            <label class="field mb-16">
                <span class="field-label">اسلاگ</span>
                <input type="text" id="category-slug" name="slug" dir="ltr" maxlength="190"
                       value="<?= e((string) ($editing['slug'] ?? '')) ?>" placeholder="web-security">
            </label>

            <label class="field mb-16">
                <span class="field-label">توضیحات سئو</span>
                <textarea name="description" rows="4" maxlength="320"
                          placeholder="توضیح کوتاه برای متای دسته‌بندی"><?= e((string) ($editing['description'] ?? '')) ?></textarea>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEditing ? 'ذخیره تغییرات' : 'ایجاد دسته‌بندی' ?></button>
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card-head">
            <h2>دسته‌بندی‌های موجود <span class="muted small">(<?= e((string) count($categories)) ?>)</span></h2>
        </div>

        <?php if ($categories === []): ?>
            <div class="empty">
                <strong>دسته‌بندی‌ای وجود ندارد</strong>
                اولین دسته را از فرم کناری بسازید.
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th>نام</th>
                        <th>اسلاگ</th>
                        <th>مقالات</th>
                        <th>عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td>
                                <div><?= e((string) $category['name']) ?></div>
                                <?php if (!empty($category['description'])): ?>
                                    <div class="muted small"><?= e((string) $category['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mono small">/<?= e((string) $category['slug']) ?></td>
                            <td class="mono"><?= e((string) $category['posts']) ?></td>
                            <td class="nowrap">
                                <div class="actions">
                                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('categories?edit=' . (int) $category['id'])) ?>">ویرایش</a>
                                    <form method="post"
                                          action="<?= e(admin_url('categories/' . (int) $category['id'] . '/delete')) ?>"
                                          data-confirm="دسته «<?= e((string) $category['name']) ?>» حذف شود؟ مقالات آن بدون دسته‌بندی خواهند شد.">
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
        <?php endif; ?>
    </section>
</div>