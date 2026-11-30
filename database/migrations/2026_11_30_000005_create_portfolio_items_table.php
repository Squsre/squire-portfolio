<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS portfolio_items (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(190) NOT NULL,
                slug VARCHAR(190) NOT NULL,
                category ENUM('website', 'app', 'game', 'software') NOT NULL,
                summary VARCHAR(500) NULL DEFAULT NULL,
                description LONGTEXT NULL DEFAULT NULL,
                cover_image VARCHAR(255) NULL DEFAULT NULL,
                tech_tags JSON NULL DEFAULT NULL,
                links JSON NULL DEFAULT NULL,
                status ENUM('completed', 'in_progress') NOT NULL DEFAULT 'completed',
                is_featured TINYINT(1) NOT NULL DEFAULT 0,
                meta_title VARCHAR(190) NULL DEFAULT NULL,
                meta_description VARCHAR(320) NULL DEFAULT NULL,
                sort_order SMALLINT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_portfolio_slug (slug),
                KEY idx_portfolio_category (category, sort_order),
                KEY idx_portfolio_featured (is_featured, sort_order),
                KEY idx_portfolio_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS portfolio_items');
    },
];