<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS posts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                author_id BIGINT UNSIGNED NOT NULL,
                category_id INT UNSIGNED NULL DEFAULT NULL,
                title VARCHAR(190) NOT NULL,
                slug VARCHAR(190) NOT NULL,
                excerpt VARCHAR(500) NULL DEFAULT NULL,
                content LONGTEXT NULL DEFAULT NULL,
                cover_image VARCHAR(255) NULL DEFAULT NULL,
                tags JSON NULL DEFAULT NULL,
                reading_time SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
                meta_title VARCHAR(190) NULL DEFAULT NULL,
                meta_description VARCHAR(320) NULL DEFAULT NULL,
                views INT UNSIGNED NOT NULL DEFAULT 0,
                published_at DATETIME NULL DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_posts_slug (slug),
                KEY idx_posts_status_published (status, published_at DESC),
                KEY idx_posts_category (category_id),
                KEY idx_posts_author (author_id),
                CONSTRAINT fk_posts_author
                    FOREIGN KEY (author_id) REFERENCES admins (id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_posts_category
                    FOREIGN KEY (category_id) REFERENCES blog_categories (id)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS posts');
    },
];