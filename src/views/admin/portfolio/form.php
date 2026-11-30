<?php
declare(strict_types=1);

use App\Core\Security;

/** @var array<string, mixed>|null $item */
/** @var list<array<string, mixed>> $gallery */
/** @var array<string, string> $categories */
/** @var array<string, string> $statuses */
/** @var array<string, string> $linkFields */
/** @var list<string> $errors */
/** @var array<string, mixed> $old */

$isEdit = $item !== null;
$action = $isEdit ? admin_url('portfolio/' . (int) $item['id'] . '/edit') : admin_url('portfolio/create');

$value = static function (string $key, string $default = '') use ($item, $old): string {
    if (array_key_exists($key, $old)) {
        $raw = $old[$key];

        return is_string($raw) ? $raw : $default;
    }

    if ($item !== null && array_key_exists($key, $item) && $item[$key] !== null) {
        return (string) $item[$key];
    }

    return $default;
};

$tagsValue = $value('tech_tags');

if ($tagsValue !== '' && str_starts_with($tagsValue, '[')) {
    $decoded   = json_decode($tagsValue, true);
    $tagsValue = is_array($decoded) ? implode(', ', array_map('strval', $decoded)) : '';
}

$storedLinks = [];

if ($item !== null && !empty($item['links'])) {
    $decoded = json_decode((string) $item['links'], true);
    $storedLinks = is_array($decoded) ? $decoded : [];
}

$linkValue = static function (string $key) use ($old, $storedLinks): string {
    $posted = $old['link_' . $key] ?? null;

    if (is_string($posted)) {
        return $posted;
    }

    return isset($storedLinks[$key]) && is_string($storedLinks[$key]) ? $storedLinks[$key] : '';
};

$customLinks = [];

foreach ($storedLinks as $name => $url) {
    if (!array_key_exists($name, $linkFields) && is_string($url)) {
        $customLinks[] = ['name' => (string) $name, 'url' => $url];
    }
}

$postedNames = $old['link_name'] ?? [];
$postedUrls  = $old['link_url'] ?? [];

if (is_array($postedNames) && $postedNames !== []) {
    $customLinks = [];

    foreach ($postedNames as $index => $name) {
        $customLinks[] = [
            'name' => is_string($name) ? $name : '',
            'url'  => is_string($postedUrls[$index] ?? '') ? (string) $postedUrls[$index] : '',
        ];
    }
}

$coverValue = $value('cover_image');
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
        <h2><?= $isEdit ? 'ویرایش نمونه‌کار' : 'نمونه‌کار جدید' ?></h2>
        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('portfolio')) ?>">بازگشت به لیست</a>
    </div>

    <div class="card-body">
        <div class="form-grid">
            <label class="field full">
                <span class="field-label">عنوان پروژه *</span>
                <input type="text" name="title" required maxlength="190"
                       value="<?= e($value('title')) ?>"
                       data-slug-source data-slug-target="#portfolio-slug"
                       placeholder="مثلاً: پلتفرم فروشگاهی چندفروشندگی">
            </label>

            <label class="field">
                <span class="field-label">اسلاگ (SEO)</span>
                <input type="text" id="portfolio-slug" name="slug" dir="ltr" maxlength="190"
                       value="<?= e($value('slug')) ?>" placeholder="auto-generated-slug">
                <span class="field-help">خالی بگذارید تا از عنوان ساخته شود؛ یکتا بودن به‌صورت خودکار بررسی می‌شود.</span>
            </label>

            <label class="field">
                <span class="field-label">دسته‌بندی *</span>
                <select name="category" required>
                    <?php foreach ($categories as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $value('category', 'website') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span class="field-label">وضعیت پروژه</span>
                <select name="status">
                    <?php foreach ($statuses as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $value('status', 'completed') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span class="field-label">ترتیب نمایش</span>
                <input type="number" name="sort_order" min="0" max="9999" value="<?= e($value('sort_order', '0')) ?>">
                <span class="field-help">عدد کوچک‌تر زودتر نمایش داده می‌شود.</span>
            </label>

            <label class="field full">
                <span class="field-label">خلاصه کوتاه</span>
                <textarea name="summary" maxlength="500" rows="3" placeholder="در دو یا سه خط، ارزش اصلی پروژه را بگویید."><?= e($value('summary')) ?></textarea>
            </label>

            <label class="field full">
                <span class="field-label">توضیحات کامل (Markdown)</span>
                <textarea name="description" rows="12" placeholder="## چالش&#10;&#10;متن…"><?= e($value('description')) ?></textarea>
                <span class="field-help">HTML خام پذیرفته نمی‌شود؛ Markdown به‌صورت امن رندر می‌شود (تیتر، لیست، لینک، کد).</span>
            </label>

            <div class="field full">
                <span class="field-label">تگ‌های تکنولوژی</span>
                <input type="text" name="tech_tags" value="<?= e($tagsValue) ?>" placeholder="PHP, Docker, Godot, Kotlin">
                <span class="field-help">با کاما جدا کنید.</span>
            </div>

            <div class="section-title full">تصویر شاخص (WebP)</div>

            <div class="field full">
                <?php if ($coverValue !== ''): ?>
                    <div class="cell-title mb-8">
                        <img class="thumb-lg" src="<?= e('/' . ltrim($coverValue, '/')) ?>" alt="تصویر شاخص فعلی">
                        <label class="check">
                            <input type="checkbox" name="remove_cover" value="1">
                            حذف تصویر شاخص فعلی
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
                <span class="field-help">حداکثر ۸MB؛ به‌صورت خودکار به WebP (کیفیت ۸۲) تبدیل و در صورت بزرگ بودن تا عرض ۱۶۰۰ پیکسل کوچک می‌شود.</span>
            </div>

            <div class="section-title full">لینک‌های پروژه</div>

            <?php foreach ($linkFields as $key => $label): ?>
                <label class="field">
                    <span class="field-label"><?= e($label) ?></span>
                    <input type="url" name="link_<?= e($key) ?>" dir="ltr" value="<?= e($linkValue($key)) ?>" placeholder="https://…">
                </label>
            <?php endforeach; ?>

            <div class="field full" data-repeat>
                <span class="field-label">لینک‌های دلخواه</span>
                <div data-repeat-list>
                    <?php foreach ($customLinks as $link): ?>
                        <div class="cell-title mb-8" data-repeat-row>
                            <input type="text" name="link_name[]" value="<?= e($link['name']) ?>" placeholder="نام (مثلاً گوگل‌پلی)">
                            <input type="url" name="link_url[]" dir="ltr" value="<?= e($link['url']) ?>" placeholder="https://…">
                            <button type="button" class="btn btn-danger btn-sm" data-repeat-remove>حذف</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="actions">
                    <button type="button" class="btn btn-ghost btn-sm" data-repeat-add>+ افزودن لینک</button>
                </div>
                <template data-repeat-template>
                    <div class="cell-title mb-8" data-repeat-row>
                        <input type="text" name="link_name[]" placeholder="نام لینک">
                        <input type="url" name="link_url[]" dir="ltr" placeholder="https://…">
                        <button type="button" class="btn btn-danger btn-sm" data-repeat-remove>حذف</button>
                    </div>
                </template>
            </div>

            <div class="section-title full">سئو و نمایش</div>

            <label class="field">
                <span class="field-label">عنوان سئو (meta title)</span>
                <input type="text" name="meta_title" maxlength="190" value="<?= e($value('meta_title')) ?>">
            </label>

            <label class="field">
                <span class="field-label">توضیح سئو (meta description)</span>
                <input type="text" name="meta_description" maxlength="320" value="<?= e($value('meta_description')) ?>">
            </label>

            <label class="check field full">
                <input type="checkbox" name="is_featured" value="1" <?= $value('is_featured') === '1' ? 'checked' : '' ?>>
                نمایش به‌عنوان پروژه ویژه در صفحه اصلی
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'ذخیره تغییرات' : 'ایجاد نمونه‌کار' ?></button>
            <a class="btn btn-ghost" href="<?= e(admin_url('portfolio')) ?>">انصراف</a>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
    <section class="card" id="gallery">
        <div class="card-head">
            <h2>گالری تصاویر <span class="muted small">(<?= e((string) count($gallery)) ?>)</span></h2>
        </div>

        <div class="card-body">
            <?php if ($gallery === []): ?>
                <p class="muted small mt-0">هنوز تصویری در گالری نیست.</p>
            <?php else: ?>
                <div class="gallery-grid mb-16">
                    <?php foreach ($gallery as $image): ?>
                        <div class="gallery-card">
                            <img src="<?= e('/' . ltrim((string) $image['image_path'], '/')) ?>" alt="">
                            <div class="gallery-body">
                                <form method="post"
                                      action="<?= e(admin_url('portfolio/' . (int) $item['id'] . '/gallery/' . (int) $image['id'] . '/alt')) ?>">
                                    <?= Security::csrfField() ?>
                                    <input type="text" name="alt_text" maxlength="190"
                                           value="<?= e((string) $image['alt_text']) ?>" placeholder="متن جایگزین (alt)">
                                    <button type="submit" class="btn btn-ghost btn-sm btn-block">ذخیره alt</button>
                                </form>
                                <form method="post"
                                      action="<?= e(admin_url('portfolio/' . (int) $item['id'] . '/gallery/' . (int) $image['id'] . '/delete')) ?>"
                                      data-confirm="این تصویر از گالری و از دیسک حذف شود؟">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="btn btn-danger btn-sm btn-block">حذف تصویر</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <form method="post" action="<?= e(admin_url('portfolio/' . (int) $item['id'] . '/edit')) ?>"
          enctype="multipart/form-data" class="card">
        <?= Security::csrfField() ?>
        <input type="hidden" name="title" value="<?= e((string) $item['title']) ?>">
        <input type="hidden" name="slug" value="<?= e((string) $item['slug']) ?>">
        <input type="hidden" name="category" value="<?= e((string) $item['category']) ?>">
        <input type="hidden" name="status" value="<?= e((string) $item['status']) ?>">
        <input type="hidden" name="sort_order" value="<?= e((string) $item['sort_order']) ?>">
        <input type="hidden" name="summary" value="<?= e((string) $item['summary']) ?>">
        <input type="hidden" name="description" value="<?= e((string) $item['description']) ?>">
        <input type="hidden" name="tech_tags" value="<?= e($tagsValue) ?>">
        <input type="hidden" name="meta_title" value="<?= e((string) $item['meta_title']) ?>">
        <input type="hidden" name="meta_description" value="<?= e((string) $item['meta_description']) ?>">
        <?php if ((int) $item['is_featured'] === 1): ?>
            <input type="hidden" name="is_featured" value="1">
        <?php endif; ?>
        <?php foreach ($linkFields as $key => $label): ?>
            <input type="hidden" name="link_<?= e($key) ?>" value="<?= e($linkValue($key)) ?>">
        <?php endforeach; ?>

        <div class="card-head">
            <h2>افزودن تصویر به گالری</h2>
        </div>
        <div class="card-body">
            <div class="field">
                <input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
                <span class="field-help">هر فایل به‌صورت جداگانه به WebP تبدیل می‌شود و متن alt اولیه از نام فایل ساخته می‌شود.</span>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">آپلود به گالری</button>
            </div>
        </div>
    </form>
<?php endif; ?>