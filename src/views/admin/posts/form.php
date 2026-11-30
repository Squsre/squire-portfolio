<?php
declare(strict_types=1);

use App\Core\Security;

/** @var array<string, mixed>|null $post */
/** @var list<array<string, mixed>> $categories */
/** @var array<string, string> $statuses */
/** @var list<string> $errors */
/** @var array<string, mixed> $old */

$isEdit = $post !== null;
$action = $isEdit ? admin_url('posts/' . (int) $post['id'] . '/edit') : admin_url('posts/create');

$value = static function (string $key, string $default = '') use ($post, $old): string {
    if (array_key_exists($key, $old)) {
        $raw = $old[$key];

        return is_string($raw) ? $raw : $default;
    }

    if ($post !== null && array_key_exists($key, $post) && $post[$key] !== null) {
        return (string) $post[$key];
    }

    return $default;
};

$tagsValue = $value('tags');

if ($tagsValue !== '' && str_starts_with($tagsValue, '[')) {
    $decoded   = json_decode($tagsValue, true);
    $tagsValue = is_array($decoded) ? implode(', ', array_map('strval', $decoded)) : '';
}

$categoryId = (int) $value('category_id', '0');
?>
<?php if ($errors !== []): ?>
    <div class="flashes">
        <?php foreach ($errors as $error): ?>
            <div class="flash flash-error" role="alert">
                <span class="flash-dot" aria-hidden="true"></span>
                <span><?= e($error) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="card">
    <?= Security::csrfField() ?>

    <div class="card-head">
        <h2><?= $isEdit ? 'ویرایش مقاله' : 'مقاله جدید' ?></h2>
        <div class="actions">
            <?php if ($isEdit && $post['status'] === 'published'): ?>
                <span class="badge badge-published"><?= e((string) $post['views']) ?> بازدید</span>
            <?php endif; ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts')) ?>">بازگشت به لیست</a>
        </div>
    </div>

    <div class="card-body">
        <div class="form-grid">
            <label class="field full">
                <span class="field-label">عنوان مقاله *</span>
                <input type="text" name="title" required maxlength="190"
                       value="<?= e($value('title')) ?>"
                       data-slug-source data-slug-target="#post-slug"
                       placeholder="مثلاً: چطور یک API امن با PHP بسازیم">
            </label>

            <label class="field">
                <span class="field-label">اسلاگ (SEO)</span>
                <input type="text" id="post-slug" name="slug" dir="ltr" maxlength="190"
                       value="<?= e($value('slug')) ?>" placeholder="auto-generated-slug">
            </label>

            <label class="field">
                <span class="field-label">دسته‌بندی</span>
                <select name="category_id">
                    <option value="0">بدون دسته‌بندی</option>
                    <?php foreach ($categories as $item): ?>
                        <option value="<?= e((string) $item['id']) ?>" <?= $categoryId === (int) $item['id'] ? 'selected' : '' ?>>
                            <?= e((string) $item['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span class="field-label">وضعیت</span>
                <select name="status">
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $value('status', 'draft') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span class="field-label">زمان مطالعه (دقیقه)</span>
                <input type="number" name="reading_time" min="1" max="600" value="<?= e($value('reading_time', '0')) ?>">
                <span class="field-help">صفر بگذارید تا خودکار از حجم محتوا محاسبه شود.</span>
            </label>

            <label class="field full">
                <span class="field-label">خلاصه مقاله</span>
                <textarea name="excerpt" rows="3" maxlength="500" placeholder="خلاصه‌ای برای کارت مقاله و توضیحات متا."><?= e($value('excerpt')) ?></textarea>
            </label>

            <label class="field full">
                <span class="field-label">محتوای کامل (Markdown)</span>
                <textarea name="content" rows="18" placeholder="## مقدمه&#10;&#10;متن مقاله…"><?= e($value('content')) ?></textarea>
                <span class="field-help">پشتیبانی از تیتر، لیست، نقل‌قول، کد و لینک. HTML خام حذف/خنثی می‌شود.</span>
            </label>

            <div class="field full">
                <span class="field-label">تگ‌ها</span>
                <input type="text" name="tags" value="<?= e($tagsValue) ?>" placeholder="PHP, امنیت, Docker">
                <span class="field-help">با کاما جدا کنید.</span>
            </div>

            <div class="section-title full">تصویر شاخص (WebP)</div>

            <div class="field full">
                <?php if ($value('cover_image') !== ''): ?>
                    <div class="cell-title mb-8">
                        <img class="thumb-lg" src="<?= e('/' . ltrim($value('cover_image'), '/')) ?>" alt="تصویر شاخص فعلی">
                        <label class="check">
                            <input type="checkbox" name="remove_cover" value="1">
                            حذف تصویر شاخص فعلی
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
                <span class="field-help">حداکثر ۸MB؛ تبدیل خودکار به WebP با عرض حداکثر ۱۶۰۰ پیکسل.</span>
            </div>

            <div class="section-title full">سئو</div>

            <label class="field">
                <span class="field-label">عنوان سئو</span>
                <input type="text" name="meta_title" maxlength="190" value="<?= e($value('meta_title')) ?>">
            </label>

            <label class="field">
                <span class="field-label">توضیح سئو</span>
                <input type="text" name="meta_description" maxlength="320" value="<?= e($value('meta_description')) ?>">
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'ذخیره تغییرات' : 'ایجاد مقاله' ?></button>
            <a class="btn btn-ghost" href="<?= e(admin_url('posts')) ?>">انصراف</a>
        </div>
    </div>
</form>