<?php
declare(strict_types=1);

/**
 * Base site settings. INSERT IGNORE keeps manual edits made in the admin panel
 * from being overwritten by later seed runs.
 */
return [
    'label' => 'SiteSettingsSeeder',
    'run'   => static function (PDO $pdo): void {
        $settings = [
            // --- Profile ---------------------------------------------------
            ['profile.full_name',    'نام و نام خانوادگی',            'profile'],
            ['profile.job_title',    'توسعه‌دهنده فول‌استک و بازی‌ساز', 'profile'],
            ['profile.short_bio',    'برنامه‌نویس بک‌اند، توسعه‌دهنده بازی و سازنده تجربه‌های وب.', 'profile'],
            ['profile.long_bio',     'من با PHP، Python و موتورهای بازیسازی کار می‌کنم؛ تمرکز اصلی‌ام ساخت محصولات پایدار، امن و سریع است. این متن نمونه است و از پنل مدیریت قابل ویرایش خواهد بود.', 'profile'],
            ['profile.location',     'ایران',                          'profile'],
            ['profile.contact_email', 'hello@example.local',            'profile'],

            // --- Resume ----------------------------------------------------
            ['resume.pdf_path',      '',                               'resume'],
            ['resume.updated_at',    '',                               'resume'],

            // --- Social links ---------------------------------------------
            ['social.telegram',      'https://t.me/your_username',     'social'],
            ['social.youtube',       'https://youtube.com/@yourchannel', 'social'],
            ['social.instagram',     'https://instagram.com/your_username', 'social'],
            ['social.bale',          'https://ble.ir/your_username',   'social'],
            ['social.github',        'https://github.com/your_username', 'social'],

            // --- SEO -------------------------------------------------------
            ['seo.default_title',    'وب‌سایت شخصی | رزومه و نمونه‌کار', 'seo'],
            ['seo.default_description', 'رزومه، نمونه‌کارها و نوشته‌های فنی درباره برنامه‌نویسی، توسعه بازی و ساخت محصولات وب.', 'seo'],
            ['seo.keywords',         'برنامه‌نویس, توسعه‌دهنده, PHP, بازی‌سازی, نمونه‌کار', 'seo'],
            ['seo.og_image',         '',                               'seo'],

            // --- Site / theme ----------------------------------------------
            ['site.title',           'وب‌سایت شخصی',                   'site'],
            ['site.active_theme',    'emerald-white',                  'site'],
            ['site.posts_per_page',  '9',                              'site'],
        ];

        $statement = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, setting_group)
             VALUES (:key, :value, :group)
             ON DUPLICATE KEY UPDATE setting_key = setting_key'
        );

        foreach ($settings as [$key, $value, $group]) {
            $statement->execute(['key' => $key, 'value' => $value, 'group' => $group]);
        }
    },
];