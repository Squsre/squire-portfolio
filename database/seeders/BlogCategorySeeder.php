<?php
declare(strict_types=1);

/**
 * Initial blog categories (slug friendly for SEO URLs).
 */
return [
    'label' => 'BlogCategorySeeder',
    'run'   => static function (PDO $pdo): void {
        $categories = [
            ['برنامه‌نویسی',    'programming',    'مقاله‌های فنی درباره PHP، معماری نرم‌افزار و پایگاه داده.'],
            ['توسعه بازی',      'game-development', 'یادداشت‌هایی از ساخت بازی، موتورها و بهینه‌سازی.'],
            ['موبایل',          'mobile',         'تجربه‌های طراحی و توسعه اپلیکیشن‌های موبایل.'],
            ['ابزارها و نکته‌ها', 'tools-and-tips', 'ابزارهای توسعه‌دهنده، ترفندها و میان‌برهای روزمره.'],
        ];

        $statement = $pdo->prepare(
            'INSERT INTO blog_categories (name, slug, description)
             VALUES (:name, :slug, :description)
             ON DUPLICATE KEY UPDATE slug = slug'
        );

        foreach ($categories as [$name, $slug, $description]) {
            $statement->execute([
                'name'        => $name,
                'slug'        => $slug,
                'description' => $description,
            ]);
        }
    },
];