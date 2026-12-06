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
            ['profile.full_name',    'امیرحسین رحمتی',                'profile'],
            ['profile.job_title',    'توسعه‌دهنده بک‌اند، هوش مصنوعی و محصولات دیجیتال', 'profile'],
            ['profile.short_bio',    'طراحی و پیاده‌سازی سیستم‌های بک‌اند، سرویس‌های هوش مصنوعی و محصولات دیجیتال با تمرکز بر امنیت، مقیاس‌پذیری و تجربه کاربری.', 'profile'],
            ['profile.long_bio',     'من امیرحسین رحمتی هستم؛ توسعه‌دهنده بک‌اند، مهندس هوش مصنوعی و سازنده محصولات دیجیتال. تمرکز اصلی من طراحی معماری‌های امن و مقیاس‌پذیر با PHP، Python و MySQL و ترکیب آن‌ها با تجربه‌های کاربری مدرن و سریع است.', 'profile'],
            ['profile.location',     'ایران',                          'profile'],
            ['profile.contact_email', 'hello@squire.ir',                'profile'],

            // --- Resume ----------------------------------------------------
            ['resume.pdf_path',      '',                               'resume'],
            ['resume.updated_at',    '',                               'resume'],

            // --- Social links ---------------------------------------------
            ['social.telegram',      'https://t.me/your_username',     'social'],
            ['social.youtube',       'https://youtube.com/@yourchannel', 'social'],
            ['social.instagram',     'https://instagram.com/your_username', 'social'],
            ['social.bale',          'https://ble.ir/your_username',   'social'],
            ['social.github',        'https://github.com/Squsre',      'social'],

            // --- SEO -------------------------------------------------------
            ['seo.default_title',    'امیرحسین رحمتی | توسعه‌دهنده بک‌اند، هوش مصنوعی و محصولات دیجیتال', 'seo'],
            ['seo.default_description', 'وب‌سایت شخصی امیرحسین رحمتی (squire.ir) — توسعه بک‌اند، هوش مصنوعی، محصولات دیجیتال، نمونه‌کارها، سوابق کاری و مقالات فنی.', 'seo'],
            ['seo.keywords',         'امیرحسین رحمتی, squire, برنامه‌نویس بک‌اند, هوش مصنوعی, PHP, محصولات دیجیتال, نمونه‌کار', 'seo'],
            ['seo.og_image',         '',                               'seo'],

            // --- Site / theme ----------------------------------------------
            ['site.title',           'امیرحسین رحمتی',                'site'],
            ['site.active_theme',    'emerald-dark',                   'site'],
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