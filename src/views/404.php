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
<title>صفحه پیدا نشد</title>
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
    .box { padding: 24px; }
    .code { font-size: 64px; font-weight: 700; color: #5aa9ff; line-height: 1; }
    p { color: #8fa1b6; }
    a { color: #38d39f; text-decoration: none; }
</style>
</head>
<body>
<div class="box">
    <div class="code">404</div>
    <p>صفحه‌ای که دنبال آن هستید وجود ندارد.</p>
    <p><a href="/">بازگشت به خانه</a></p>
</div>
</body>
</html>