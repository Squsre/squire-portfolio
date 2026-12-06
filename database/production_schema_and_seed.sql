-- ============================================================================
-- Weblog / Portfolio — Production Schema & Base Seed (phpMyAdmin ready)
-- Charset: utf8mb4 / Collation: utf8mb4_unicode_ci
--
-- Notes:
--   1. Select your target database (e.g. squireir_weblog) in phpMyAdmin before
--      importing. No CREATE DATABASE or USE statements are included.
--   2. No personal credentials or real password hashes are present in this
--      public file. The bootstrap admin row is locked ('!LOCKED...') until you
--      run `php bin/console.php seed` or update `admins.password_hash` with a
--      valid password_hash(..., PASSWORD_ARGON2ID) value.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+03:30';
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Schema
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(190) NOT NULL,
    `batch` INT UNSIGNED NOT NULL DEFAULT 1,
    `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_migrations_name` (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ip` VARCHAR(45) NOT NULL,
    `email` VARCHAR(190) NULL DEFAULT NULL,
    `success` TINYINT(1) NOT NULL DEFAULT 0,
    `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_login_attempts_ip_time` (`ip`, `attempted_at`),
    KEY `idx_login_attempts_time` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(120) NOT NULL,
    `setting_value` LONGTEXT NULL DEFAULT NULL,
    `setting_group` VARCHAR(60) NOT NULL DEFAULT 'general',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_site_settings_key` (`setting_key`),
    KEY `idx_site_settings_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `skills` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `category` VARCHAR(60) NOT NULL,
    `level` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `sort_order` SMALLINT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_skills_category` (`category`, `sort_order`),
    KEY `idx_skills_sort` (`sort_order`),
    CONSTRAINT `chk_skills_level` CHECK (`level` BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `portfolio_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(190) NOT NULL,
    `slug` VARCHAR(190) NOT NULL,
    `category` ENUM('website', 'app', 'game', 'software') NOT NULL,
    `summary` VARCHAR(500) NULL DEFAULT NULL,
    `description` LONGTEXT NULL DEFAULT NULL,
    `cover_image` VARCHAR(255) NULL DEFAULT NULL,
    `tech_tags` JSON NULL DEFAULT NULL,
    `links` JSON NULL DEFAULT NULL,
    `status` ENUM('completed', 'in_progress') NOT NULL DEFAULT 'completed',
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `meta_title` VARCHAR(190) NULL DEFAULT NULL,
    `meta_description` VARCHAR(320) NULL DEFAULT NULL,
    `sort_order` SMALLINT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_portfolio_slug` (`slug`),
    KEY `idx_portfolio_category` (`category`, `sort_order`),
    KEY `idx_portfolio_featured` (`is_featured`, `sort_order`),
    KEY `idx_portfolio_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `portfolio_images` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `portfolio_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(190) NULL DEFAULT NULL,
    `sort_order` SMALLINT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_portfolio_images_item` (`portfolio_id`, `sort_order`),
    CONSTRAINT `fk_portfolio_images_item`
        FOREIGN KEY (`portfolio_id`) REFERENCES `portfolio_items` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(190) NOT NULL,
    `description` VARCHAR(320) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_blog_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `posts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `author_id` BIGINT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NULL DEFAULT NULL,
    `title` VARCHAR(190) NOT NULL,
    `slug` VARCHAR(190) NOT NULL,
    `excerpt` VARCHAR(500) NULL DEFAULT NULL,
    `content` LONGTEXT NULL DEFAULT NULL,
    `cover_image` VARCHAR(255) NULL DEFAULT NULL,
    `tags` JSON NULL DEFAULT NULL,
    `reading_time` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    `meta_title` VARCHAR(190) NULL DEFAULT NULL,
    `meta_description` VARCHAR(320) NULL DEFAULT NULL,
    `views` INT UNSIGNED NOT NULL DEFAULT 0,
    `published_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_posts_slug` (`slug`),
    KEY `idx_posts_status_published` (`status`, `published_at` DESC),
    KEY `idx_posts_category` (`category_id`),
    KEY `idx_posts_author` (`author_id`),
    CONSTRAINT `fk_posts_author`
        FOREIGN KEY (`author_id`) REFERENCES `admins` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_posts_category`
        FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Applied migrations bookkeeping
-- ----------------------------------------------------------------------------

INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('2026_11_30_000001_create_admins_table', 1),
    ('2026_11_30_000002_create_login_attempts_table', 1),
    ('2026_11_30_000003_create_site_settings_table', 1),
    ('2026_11_30_000004_create_skills_table', 1),
    ('2026_11_30_000005_create_portfolio_items_table', 1),
    ('2026_11_30_000006_create_portfolio_images_table', 1),
    ('2026_11_30_000007_create_blog_categories_table', 1),
    ('2026_11_30_000008_create_posts_table', 1),
    ('2026_11_30_000009_default_theme_emerald_dark', 1)
ON DUPLICATE KEY UPDATE `migration` = `migration`;

-- ----------------------------------------------------------------------------
-- Base site settings (emerald-dark default theme)
-- ----------------------------------------------------------------------------

INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
    ('profile.full_name',     'امیرحسین رحمتی',                                   'profile'),
    ('profile.job_title',     'توسعه‌دهنده بک‌اند، هوش مصنوعی و محصولات دیجیتال',   'profile'),
    ('profile.short_bio',     'طراحی و پیاده‌سازی سیستم‌های بک‌اند، سرویس‌های هوش مصنوعی و محصولات دیجیتال با تمرکز بر امنیت، مقیاس‌پذیری و تجربه کاربری.', 'profile'),
    ('profile.long_bio',      'من امیرحسین رحمتی هستم؛ توسعه‌دهنده بک‌اند، مهندس هوش مصنوعی و سازنده محصولات دیجیتال. تمرکز اصلی من طراحی معماری‌های امن و مقیاس‌پذیر با PHP، Python و MySQL و ترکیب آن‌ها با تجربه‌های کاربری مدرن و سریع است.', 'profile'),
    ('profile.location',      'ایران',                                           'profile'),
    ('profile.contact_email', 'hello@squire.ir',                                 'profile'),
    ('resume.pdf_path',       '',                                                'resume'),
    ('resume.updated_at',     '',                                                'resume'),
    ('social.telegram',       'https://t.me/your_username',                      'social'),
    ('social.youtube',        'https://youtube.com/@yourchannel',                'social'),
    ('social.instagram',      'https://instagram.com/your_username',             'social'),
    ('social.bale',           'https://ble.ir/your_username',                    'social'),
    ('social.github',         'https://github.com/Squsre',                       'social'),
    ('seo.default_title',     'امیرحسین رحمتی | توسعه‌دهنده بک‌اند، هوش مصنوعی و محصولات دیجیتال', 'seo'),
    ('seo.default_description', 'وب‌سایت شخصی امیرحسین رحمتی (squire.ir) — توسعه بک‌اند، هوش مصنوعی، محصولات دیجیتال، نمونه‌کارها، سوابق کاری و مقالات فنی.', 'seo'),
    ('seo.keywords',          'امیرحسین رحمتی, squire, برنامه‌نویس بک‌اند, هوش مصنوعی, PHP, محصولات دیجیتال, نمونه‌کار', 'seo'),
    ('seo.og_image',          '',                                                'seo'),
    ('site.title',            'امیرحسین رحمتی',                                   'site'),
    ('site.active_theme',     'emerald-dark',                                    'site'),
    ('site.posts_per_page',   '9',                                               'site')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;

-- ----------------------------------------------------------------------------
-- Initial blog categories
-- ----------------------------------------------------------------------------

INSERT INTO `blog_categories` (`name`, `slug`, `description`) VALUES
    ('برنامه‌نویسی',     'programming',      'مقاله‌های فنی درباره PHP، معماری نرم‌افزار و پایگاه داده.'),
    ('توسعه بازی',       'game-development', 'یادداشت‌هایی از ساخت بازی، موتورها و بهینه‌سازی.'),
    ('موبایل',           'mobile',           'تجربه‌های طراحی و توسعه اپلیکیشن‌های موبایل.'),
    ('ابزارها و نکته‌ها', 'tools-and-tips',   'ابزارهای توسعه‌دهنده، ترفندها و میان‌برهای روزمره.')
ON DUPLICATE KEY UPDATE `slug` = `slug`;

-- ----------------------------------------------------------------------------
-- Locked bootstrap admin placeholder (NO real password hash in public SQL)
-- Replace password_hash via PHP password_hash(..., PASSWORD_ARGON2ID) or seeder.
-- ----------------------------------------------------------------------------

INSERT INTO `admins` (`name`, `email`, `password_hash`) VALUES
    ('مدیر سایت', 'admin@squire.ir', '!LOCKED_SET_ARGON2ID_HASH_BEFORE_LOGIN')
ON DUPLICATE KEY UPDATE `email` = `email`;

SET FOREIGN_KEY_CHECKS = 1;
