<?php
declare(strict_types=1);

return [
    'up' => static function (PDO $pdo): void {
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS portfolio_images (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                portfolio_id INT UNSIGNED NOT NULL,
                image_path VARCHAR(255) NOT NULL,
                alt_text VARCHAR(190) NULL DEFAULT NULL,
                sort_order SMALLINT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_portfolio_images_item (portfolio_id, sort_order),
                CONSTRAINT fk_portfolio_images_item
                    FOREIGN KEY (portfolio_id) REFERENCES portfolio_items (id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec('DROP TABLE IF EXISTS portfolio_images');
    },
];