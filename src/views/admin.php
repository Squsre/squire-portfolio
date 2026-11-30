<?php
declare(strict_types=1);

use App\Core\Security;

$nonce = Security::cspNonce();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>پنل مدیریت</title>
<style nonce="<?= e($nonce) ?>">
    body {
        margin: 0;
        min-height: 100vh;
        display: grid;
        place-items: center;
        background: #0b0f16;
        color: #e7edf5;
        font-family: "Vazirmatn", "IRANSans", "Segoe UI", Tahoma, sans-serif;
        text-align: center;
    }
    .box { padding: 28px 32px; border: 1px solid #24303f; border-radius: 14px; background: #131a24; max-width: 520px; }
    h1 { font-size: 20px; margin: 0 0 10px; }
    p { color: #8fa1b6; font-size: 14px; margin: 6px 0; }
</style>
</head>
<body>
<div class="box">
    <h1>پنل مدیریت</h1>
    <p>این مسیر پنهان ادمین است و در مرحله ۳ با فرم ورود و داشبورد تکمیل می‌شود.</p>
    <p>هسته امنیتی، نشست، CSRF و محدودسازی تلاش ورود از قبل فعال است.</p>
</div>
</body>
</html>