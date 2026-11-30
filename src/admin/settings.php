<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Flash;
use App\Core\PdfProcessor;
use App\Core\Security;
use App\Core\Storage;

const SITE_THEMES = [
    'emerald-white' => 'زمردی روشن (پیش‌فرض)',
    'midnight-blue' => 'آبی نیمه‌شب',
    'sand-warm'     => 'شنی گرم',
];

const SOCIAL_FIELDS = [
    'social.telegram'  => 'تلگرام',
    'social.youtube'   => 'یوتیوب',
    'social.instagram' => 'اینستاگرام',
    'social.bale'      => 'بله',
    'social.github'    => 'گیت‌هاب',
];

function admin_settings_index(): void
{
    require_admin();

    $settings = settings_all(true);
    $extra    = json_decode($settings['social.extra'] ?? '[]', true);
    $extra    = is_array($extra) ? $extra : [];

    $resumePath = $settings['resume.pdf_path'] ?? '';

    render_admin('settings', 'تنظیمات سایت', 'settings', [
        'settings'   => $settings,
        'themes'     => SITE_THEMES,
        'socials'    => SOCIAL_FIELDS,
        'extraLinks' => $extra,
        'resume'     => [
            'path'    => $resumePath,
            'exists'  => $resumePath !== '' && Storage::absolutePath($resumePath) !== null,
            'url'     => $resumePath !== '' ? Storage::url($resumePath) : null,
            'updated' => $settings['resume.updated_at'] ?? '',
        ],
    ]);
}

function admin_settings_profile(): void
{
    require_admin();
    verify_csrf_or_abort();

    $theme = post_string('theme', 'emerald-white');

    if (!array_key_exists($theme, SITE_THEMES)) {
        $theme = 'emerald-white';
    }

    $email = post_string('contact_email');

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        Flash::error('ایمیل تماس معتبر نیست.');
        redirect(admin_url('settings'));
    }

    $fields = [
        'profile.full_name'         => post_string('full_name'),
        'profile.job_title'         => post_string('job_title'),
        'profile.short_bio'         => post_string('short_bio'),
        'profile.long_bio'          => (string) ($_POST['long_bio'] ?? ''),
        'profile.contact_email'     => $email,
        'profile.location'          => post_string('location'),
        'seo.default_title'         => post_string('seo_title'),
        'seo.default_description'   => post_string('seo_description'),
        'site.active_theme'         => $theme,
    ];

    foreach ($fields as $key => $value) {
        save_setting($key, $value, str_starts_with($key, 'seo.') ? 'seo' : (str_starts_with($key, 'site.') ? 'site' : 'profile'));
    }

    Flash::success('اطلاعات پروفایل و سئو ذخیره شد.');
    redirect(admin_url('settings') . '#profile');
}

function admin_settings_social(): void
{
    require_admin();
    verify_csrf_or_abort();

    foreach (SOCIAL_FIELDS as $key => $label) {
        $value = post_string('social_' . str_replace('social.', '', $key));

        if ($value !== '' && filter_var($value, FILTER_VALIDATE_URL) === false) {
            Flash::error('لینک ' . $label . ' معتبر نیست (باید با http/https شروع شود).');
            redirect(admin_url('settings') . '#social');
        }

        save_setting($key, $value, 'social');
    }

    $names = $_POST['extra_name'] ?? [];
    $urls  = $_POST['extra_url'] ?? [];
    $extra = [];

    if (is_array($names) && is_array($urls)) {
        foreach ($names as $index => $name) {
            $name = is_string($name) ? trim($name) : '';
            $url  = is_string($urls[$index] ?? '') ? trim((string) $urls[$index]) : '';

            if ($name === '' || $url === '') {
                continue;
            }

            if (filter_var($url, FILTER_VALIDATE_URL) === false) {
                Flash::error('لینک «' . $name . '» معتبر نیست.');
                redirect(admin_url('settings') . '#social');
            }

            $extra[] = ['name' => mb_substr($name, 0, 60), 'url' => $url];
        }
    }

    save_setting('social.extra', json_encode(array_slice($extra, 0, 12), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'social');

    Flash::success('شبکه‌های اجتماعی ذخیره شد.');
    redirect(admin_url('settings') . '#social');
}

function admin_settings_resume(): void
{
    require_admin();
    verify_csrf_or_abort();

    $files = normalized_files('resume');

    if ($files === []) {
        Flash::error('فایلی انتخاب نشده است.');
        redirect(admin_url('settings') . '#resume');
    }

    try {
        $processed = (new PdfProcessor())->processUpload($files[0]);
    } catch (Throwable $exception) {
        Flash::error('آپلود رزومه انجام نشد: ' . $exception->getMessage());
        redirect(admin_url('settings') . '#resume');
    }

    $previous = setting('resume.pdf_path');

    save_setting('resume.pdf_path', $processed['path'], 'resume');
    save_setting('resume.updated_at', date('Y-m-d H:i:s'), 'resume');

    if ($previous !== '' && $previous !== $processed['path']) {
        Storage::delete($previous);
    }

    Flash::success('رزومه PDF با موفقیت جایگزین شد.');
    redirect(admin_url('settings') . '#resume');
}

function admin_settings_resume_delete(): void
{
    require_admin();
    verify_csrf_or_abort();

    $current = setting('resume.pdf_path');

    if ($current !== '') {
        Storage::delete($current);
    }

    save_setting('resume.pdf_path', '', 'resume');
    save_setting('resume.updated_at', '', 'resume');

    Flash::success('رزومه فعلی حذف شد.');
    redirect(admin_url('settings') . '#resume');
}

function admin_settings_password(): void
{
    $admin = require_admin();
    verify_csrf_or_abort();

    $current  = (string) ($_POST['current_password'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    $pdo       = Database::connection();
    $statement = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
    $statement->execute(['id' => (int) $admin['id']]);
    $hash = (string) $statement->fetchColumn();

    if (!password_verify($current, $hash)) {
        Flash::error('رمز عبور فعلی نادرست است.');
        redirect(admin_url('settings') . '#password');
    }

    if (mb_strlen($password) < 12) {
        Flash::error('رمز عبور جدید باید حداقل ۱۲ کاراکتر باشد.');
        redirect(admin_url('settings') . '#password');
    }

    if ($password !== $confirm) {
        Flash::error('تکرار رمز عبور جدید مطابقت ندارد.');
        redirect(admin_url('settings') . '#password');
    }

    if (preg_match('/[A-Za-z]/', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
        Flash::error('رمز عبور جدید باید حداقل یک حرف و یک عدد داشته باشد.');
        redirect(admin_url('settings') . '#password');
    }

    $newHash = password_hash($password, PASSWORD_ARGON2ID);

    $update = $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
    $update->execute(['hash' => $newHash, 'id' => (int) $admin['id']]);

    Security::regenerateSession();

    Flash::success('رمز عبور با موفقیت تغییر کرد. نشست شما بازنشانی شد.');
    redirect(admin_url('settings') . '#password');
}