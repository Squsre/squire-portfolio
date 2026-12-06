<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Read-only access to site_settings for the public site.
 *
 * (The admin panel keeps its own write helpers; this class is the shared,
 * cached reader used by pages, SEO and structured data.)
 */
final class Settings
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    /**
     * @return array<string, string>
     */
    public static function all(bool $refresh = false): array
    {
        if (self::$cache !== null && !$refresh) {
            return self::$cache;
        }

        $settings = [];

        try {
            foreach (Database::connection()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
                $settings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (\Throwable $exception) {
            error_log('[settings] ' . $exception->getMessage());
        }

        self::$cache = $settings;

        return $settings;
    }

    public static function get(string $key, string $default = ''): string
    {
        $value = self::all()[$key] ?? '';

        return $value === '' ? $default : $value;
    }

    public static function siteName(): string
    {
        $title = self::get('site.title');

        if ($title === '' || $title === 'وب‌سایت شخصی') {
            return 'امیرحسین رحمتی';
        }

        return $title;
    }

    public static function personName(): string
    {
        $name = self::get('profile.full_name');

        if ($name === '' || $name === 'نام و نام خانوادگی') {
            return 'امیرحسین رحمتی';
        }

        return $name;
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    public static function socialLinks(): array
    {
        $labels = [
            'social.telegram'  => 'تلگرام',
            'social.youtube'   => 'یوتیوب',
            'social.instagram' => 'اینستاگرام',
            'social.bale'      => 'بله',
            'social.github'    => 'گیت‌هاب',
        ];

        $links = [];

        foreach ($labels as $key => $label) {
            $url = self::get($key);

            if ($url !== '') {
                $links[] = ['name' => $label, 'url' => $url];
            }
        }

        $extra = json_decode(self::get('social.extra', '[]'), true);

        if (is_array($extra)) {
            foreach ($extra as $item) {
                $name = is_array($item) ? (string) ($item['name'] ?? '') : '';
                $url  = is_array($item) ? (string) ($item['url'] ?? '') : '';

                if ($name !== '' && $url !== '') {
                    $links[] = ['name' => $name, 'url' => $url];
                }
            }
        }

        return $links;
    }

    public static function indexingDisabled(): bool
    {
        return Env::bool('SEO_NOINDEX', false);
    }
}