<?php
declare(strict_types=1);

use App\Core\Security;

/** @var array<string, string> $settings */
/** @var array<string, string> $themes */
/** @var array<string, string> $socials */
/** @var array<int, array{name: string, url: string}> $extraLinks */
/** @var array<string, mixed> $resume */

$get = static fn (string $key, string $default = ''): string => (string) ($settings[$key] ?? $default);
?>
<div class="actions mb-16">
    <a class="btn btn-ghost btn-sm" href="#profile">پروفایل و سئو</a>
    <a class="btn btn-ghost btn-sm" href="#social">شبکه‌های اجتماعی</a>
    <a class="btn btn-ghost btn-sm" href="#resume">رزومه PDF</a>
    <a class="btn btn-ghost btn-sm" href="#password">رمز عبور</a>
</div>

<section class="card" id="profile">
    <div class="card-head">
        <h2>پروفایل، سئو و تم</h2>
        <span class="hint">در صفحه اصلی سایت استفاده می‌شود</span>
    </div>

    <form method="post" action="<?= e(admin_url('settings/profile')) ?>">
        <?= Security::csrfField() ?>
        <div class="card-body">
            <div class="form-grid">
                <label class="field">
                    <span class="field-label">نام نمایشی</span>
                    <input type="text" name="full_name" value="<?= e($get('profile.full_name')) ?>" maxlength="100">
                </label>

                <label class="field">
                    <span class="field-label">عنوان شغلی</span>
                    <input type="text" name="job_title" value="<?= e($get('profile.job_title')) ?>" maxlength="120">
                </label>

                <label class="field">
                    <span class="field-label">ایمیل تماس</span>
                    <input type="email" name="contact_email" dir="ltr" value="<?= e($get('profile.contact_email')) ?>">
                </label>

                <label class="field">
                    <span class="field-label">موقعیت مکانی</span>
                    <input type="text" name="location" value="<?= e($get('profile.location')) ?>" maxlength="80">
                </label>

                <label class="field full">
                    <span class="field-label">بیوگرافی کوتاه</span>
                    <textarea name="short_bio" rows="2" maxlength="300"><?= e($get('profile.short_bio')) ?></textarea>
                </label>

                <label class="field full">
                    <span class="field-label">بیوگرافی کامل</span>
                    <textarea name="long_bio" rows="7"><?= e($get('profile.long_bio')) ?></textarea>
                </label>

                <div class="section-title full">سئوی پیش‌فرض</div>

                <label class="field full">
                    <span class="field-label">عنوان پیش‌فرض (title)</span>
                    <input type="text" name="seo_title" value="<?= e($get('seo.default_title')) ?>" maxlength="190">
                </label>

                <label class="field full">
                    <span class="field-label">توضیح پیش‌فرض (description)</span>
                    <textarea name="seo_description" rows="3" maxlength="320"><?= e($get('seo.default_description')) ?></textarea>
                </label>

                <div class="section-title full">تم سایت</div>

                <label class="field">
                    <span class="field-label">تم فعال</span>
                    <select name="theme">
                        <?php foreach ($themes as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $get('site.active_theme', 'emerald-white') === $key ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-help">تم انتخابی در مرحله طراحی قالب عمومی اعمال می‌شود.</span>
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">ذخیره پروفایل و سئو</button>
            </div>
        </div>
    </form>
</section>

<section class="card" id="social">
    <div class="card-head"><h2>شبکه‌های اجتماعی</h2></div>

    <form method="post" action="<?= e(admin_url('settings/social')) ?>">
        <?= Security::csrfField() ?>
        <div class="card-body">
            <div class="form-grid">
                <?php foreach ($socials as $key => $label): ?>
                    <label class="field">
                        <span class="field-label"><?= e($label) ?></span>
                        <input type="url" name="social_<?= e(str_replace('social.', '', $key)) ?>" dir="ltr"
                               value="<?= e($get($key)) ?>" placeholder="https://…">
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="section-title">لینک‌های اضافی</div>

            <div data-repeat>
                <div data-repeat-list>
                    <?php foreach ($extraLinks as $link): ?>
                        <div class="cell-title mb-8" data-repeat-row>
                            <input type="text" name="extra_name[]" value="<?= e((string) $link['name']) ?>" placeholder="نام شبکه">
                            <input type="url" name="extra_url[]" dir="ltr" value="<?= e((string) $link['url']) ?>" placeholder="https://…">
                            <button type="button" class="btn btn-danger btn-sm" data-repeat-remove>حذف</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="actions mt-8">
                    <button type="button" class="btn btn-ghost btn-sm" data-repeat-add>+ افزودن شبکه</button>
                </div>
                <template data-repeat-template>
                    <div class="cell-title mb-8" data-repeat-row>
                        <input type="text" name="extra_name[]" placeholder="نام شبکه">
                        <input type="url" name="extra_url[]" dir="ltr" placeholder="https://…">
                        <button type="button" class="btn btn-danger btn-sm" data-repeat-remove>حذف</button>
                    </div>
                </template>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">ذخیره شبکه‌های اجتماعی</button>
            </div>
        </div>
    </form>
</section>

<section class="card" id="resume">
    <div class="card-head">
        <h2>رزومه PDF</h2>
        <?php if ($resume['exists']): ?>
            <span class="badge badge-completed">آپلود شده</span>
        <?php else: ?>
            <span class="badge badge-draft">آپلود نشده</span>
        <?php endif; ?>
    </div>

    <div class="card-body">
        <?php if ($resume['exists']): ?>
            <p class="small mt-0">
                فایل فعلی: <span class="mono"><?= e((string) $resume['path']) ?></span>
                <br>
                <span class="muted">آخرین جایگزینی: <?= e(fa_date((string) $resume['updated'])) ?></span>
            </p>
            <div class="actions mb-16">
                <a class="btn btn-ghost btn-sm" href="<?= e((string) $resume['url']) ?>" target="_blank" rel="noopener">دانلود / تست</a>
            </div>
        <?php else: ?>
            <p class="small mt-0 muted">هنوز فایلی آپلود نشده است.</p>
        <?php endif; ?>

        <form method="post" action="<?= e(admin_url('settings/resume')) ?>" enctype="multipart/form-data">
            <?= Security::csrfField() ?>
            <label class="field mb-16">
                <span class="field-label"><?= $resume['exists'] ? 'جایگزینی فایل رزومه' : 'بارگذاری فایل رزومه' ?></span>
                <input type="file" name="resume" accept="application/pdf">
                <span class="field-help">فقط PDF واقعی (بررسی MIME و امضای %PDF-) تا ۱۰ مگابایت. فایل قبلی پس از جایگزینی حذف می‌شود.</span>
            </label>

            <div class="actions">
                <button type="submit" class="btn btn-primary">آپلود رزومه</button>
            </div>
        </form>

        <?php if ($resume['exists']): ?>
            <form method="post" action="<?= e(admin_url('settings/resume/delete')) ?>"
                  data-confirm="فایل رزومه فعلی حذف شود؟">
                <?= Security::csrfField() ?>
                <div class="form-actions">
                    <button type="submit" class="btn btn-danger">حذف رزومه فعلی</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="card" id="password">
    <div class="card-head"><h2>تغییر رمز عبور</h2></div>

    <form method="post" action="<?= e(admin_url('settings/password')) ?>" autocomplete="off">
        <?= Security::csrfField() ?>
        <div class="card-body">
            <div class="form-grid">
                <label class="field">
                    <span class="field-label">رمز عبور فعلی</span>
                    <input type="password" name="current_password" dir="ltr" required>
                </label>

                <label class="field">
                    <span class="field-label">رمز عبور جدید</span>
                    <input type="password" name="password" dir="ltr" required minlength="12">
                    <span class="field-help">حداقل ۱۲ کاراکتر، شامل حرف و عدد.</span>
                </label>

                <label class="field">
                    <span class="field-label">تکرار رمز عبور جدید</span>
                    <input type="password" name="password_confirm" dir="ltr" required minlength="12">
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">ذخیره رمز جدید</button>
            </div>
        </div>
    </form>
</section>