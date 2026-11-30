<?php
declare(strict_types=1);

use App\Core\Security;

$nonce = Security::cspNonce();
$kindLabel = match ($kind ?? '') {
    'portfolio' => 'نمونه‌کار',
    'category'  => 'دسته‌بندی وبلاگ',
    'post'      => 'نوشته',
    default     => 'صفحه',
};
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($heading ?? '') ?></title>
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
    .box { padding: 28px 32px; max-width: 560px; }
    .tag { color: #5aa9ff; font-size: 12px; letter-spacing: .1em; }
    h1 { font-size: 22px; margin: 10px 0; }
    p { color: #8fa1b6; font-size: 14px; }
</style>
</head>
<body>
<div class="box">
    <div class="tag"><?= e($kindLabel) ?></div>
    <h1><?= e($heading ?? '') ?></h1>
    <p>مسیر سئو محور با موفقیت resolve شد؛ قالب نمایش این صفحه در مرحله ۳ پیاده‌سازی می‌شود.</p>
</div>
</body>
</html>