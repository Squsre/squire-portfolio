<?php
declare(strict_types=1);

use App\Core\Flash;
use App\Core\Security;

function admin_login_form(): void
{
    require_guest();

    $flashes = Flash::pull();

    require VIEWS_PATH . '/admin/login.php';
}

function admin_login_submit(): void
{
    require_guest();

    if (!Security::verifyCsrf($_POST['_token'] ?? null)) {
        Flash::error('اعتبار فرم منقضی شده است؛ صفحه را دوباره بارگذاری کنید.');
        redirect(admin_login_url());
    }

    $email    = post_string('email');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        Flash::error('ایمیل و رمز عبور را کامل وارد کنید.');
        redirect(admin_login_url());
    }

    $result = Security::attemptLogin($email, $password);

    if ($result['ok']) {
        Security::rotateCsrfToken();
        Flash::success('خوش آمدید ' . (current_admin()['name'] ?? '') . '.');
        redirect(admin_url('dashboard'));
    }

    if (($result['reason'] ?? '') === 'rate_limited') {
        $minutes = max(1, (int) ceil(($result['retry_after'] ?? 0) / 60));
        Flash::error('به دلیل تلاش‌های ناموفق متوالی، ورود از این IP موقتاً قفل شده است. تا ' . $minutes . ' دقیقه دیگر دوباره تلاش کنید.');
        redirect(admin_login_url());
    }

    Flash::error('ایمیل یا رمز عبور نادرست است.');
    redirect(admin_login_url());
}

function admin_logout_submit(): void
{
    verify_csrf_or_abort();
    Security::logout();
    Flash::success('با موفقیت خارج شدید.');
    redirect(admin_login_url());
}