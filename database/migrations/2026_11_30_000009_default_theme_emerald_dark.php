<?php
declare(strict_types=1);

/**
 * Data migration: the site default is now the dark emerald theme.
 * Runs once, keeps 'emerald-white' selectable from the admin panel.
 */
return [
    'up' => static function (PDO $pdo): void {
        $statement = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, setting_group)
             VALUES (:key, :value, :group)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );

        $statement->execute(['key' => 'site.active_theme', 'value' => 'emerald-dark', 'group' => 'site']);
    },
    'down' => static function (PDO $pdo): void {
        $statement = $pdo->prepare(
            'UPDATE site_settings SET setting_value = :value WHERE setting_key = :key'
        );

        $statement->execute(['value' => 'emerald-white', 'key' => 'site.active_theme']);
    },
];