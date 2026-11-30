<?php
declare(strict_types=1);

use App\Core\Security;

$cssVersion = is_file(SRC_PATH . '/assets/admin.css') ? (string) filemtime(SRC_PATH . '/assets/admin.css') : '1';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>ورود به پنل مدیریت</title>
<link rel="stylesheet" href="/assets/admin.css?v=<?= e($cssVersion) ?>">
</head>
<body class="auth">
<div class="auth-card">
    <div class="auth-head">
        <span class="brand-mark">W</span>
        <h1>ورود به پنل مدیریت</h1>
        <p>برای ادامه، ایمیل و رمز عبور حساب مدیر را وارد کنید.</p>
    </div>

    <?php if ($flashes !== []): ?>
        <div class="flashes">
            <?php foreach ($flashes as $flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>" role="status">
                    <span class="flash-dot" aria-hidden="true"></span>
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(admin_login_url()) ?>" class="auth-form" autocomplete="off">
        <?= Security::csrfField() ?>

        <label class="field">
            <span class="field-label">ایمیل</span>
            <input type="email" name="email" dir="ltr" required autofocus
                   value="<?= e((string) ($_POST['email'] ?? '')) ?>" placeholder="admin@example.local">
        </label>

        <label class="field">
            <span class="field-label">رمز عبور</span>
            <input type="password" name="password" dir="ltr" required placeholder="••••••••••">
        </label>

        <button type="submit" class="btn btn-primary btn-block">ورود</button>
    </form>

    <p class="auth-foot">پس از ۵ تلاش ناموفق، ورود از این IP برای ۱۵ دقیقه قفل می‌شود.</p>
</div>
</body>
</html>