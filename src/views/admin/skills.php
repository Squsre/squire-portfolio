<?php
declare(strict_types=1);

use App\Core\Security;

/** @var list<array<string, mixed>> $skills */
/** @var array<string, list<array<string, mixed>>> $byCategory */
/** @var array<string, string> $categories */
/** @var array<string, mixed>|null $editing */

$isEditing = $editing !== null;
$action    = $isEditing ? admin_url('skills/' . (int) $editing['id']) : admin_url('skills');
$level     = (int) ($editing['level'] ?? 50);
?>
<div class="split-grid">
    <form method="post" action="<?= e($action) ?>" class="card">
        <?= Security::csrfField() ?>

        <div class="card-head">
            <h2><?= $isEditing ? 'ویرایش مهارت' : 'مهارت جدید' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('skills')) ?>">انصراف</a>
            <?php endif; ?>
        </div>

        <div class="card-body">
            <label class="field mb-16">
                <span class="field-label">نام مهارت *</span>
                <input type="text" name="name" required maxlength="100"
                       value="<?= e((string) ($editing['name'] ?? '')) ?>" placeholder="مثلاً: PHP 8">
            </label>

            <label class="field mb-16">
                <span class="field-label">دسته‌بندی</span>
                <select name="category">
                    <?php foreach ($categories as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= (string) ($editing['category'] ?? 'backend') === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field mb-16">
                <span class="field-label">سطح تسلط: <span class="mono"><?= e((string) $level) ?>%</span></span>
                <input type="range" name="level" min="0" max="100" step="1" value="<?= e((string) $level) ?>">
                <span class="field-help">عدد بین ۰ تا ۱۰۰؛ در نمودار مهارت‌ها استفاده می‌شود.</span>
            </label>

            <label class="field mb-16">
                <span class="field-label">ترتیب نمایش</span>
                <input type="number" name="sort_order" min="0" max="9999" value="<?= e((string) ($editing['sort_order'] ?? 0)) ?>">
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEditing ? 'ذخیره تغییرات' : 'افزودن مهارت' ?></button>
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card-head">
            <h2>مهارت‌ها <span class="muted small">(<?= e((string) count($skills)) ?>)</span></h2>
        </div>

        <?php if ($skills === []): ?>
            <div class="empty">
                <strong>مهارتی ثبت نشده است</strong>
                از فرم کناری اولین مهارت را اضافه کنید.
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th>مهارت</th>
                        <th>دسته</th>
                        <th>سطح</th>
                        <th>ترتیب</th>
                        <th>عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($skills as $skill): ?>
                        <tr>
                            <td><?= e((string) $skill['name']) ?></td>
                            <td class="muted"><?= e($categories[(string) $skill['category']] ?? (string) $skill['category']) ?></td>
                            <td>
                                <div class="cell-title">
                                    <span class="mono small"><?= e((string) $skill['level']) ?>%</span>
                                    <span class="badge badge-completed"><?= (int) $skill['level'] >= 70 ? 'ماهر' : ((int) $skill['level'] >= 40 ? 'متوسط' : 'مقدماتی') ?></span>
                                </div>
                            </td>
                            <td class="mono"><?= e((string) $skill['sort_order']) ?></td>
                            <td class="nowrap">
                                <div class="actions">
                                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('skills?edit=' . (int) $skill['id'])) ?>">ویرایش</a>
                                    <form method="post"
                                          action="<?= e(admin_url('skills/' . (int) $skill['id'] . '/delete')) ?>"
                                          data-confirm="مهارت «<?= e((string) $skill['name']) ?>» حذف شود؟">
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