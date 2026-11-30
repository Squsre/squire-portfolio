<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

/**
 * File based migration runner.
 *
 * Each file in database/migrations returns:
 *   ['up' => callable(PDO), 'down' => callable(PDO)]
 * and is applied once, in filename order, recorded in `migrations`.
 */
final class Migrator
{
    private PDO $pdo;

    private string $path;

    public function __construct(?PDO $pdo = null, ?string $path = null)
    {
        $this->pdo  = $pdo ?? Database::connection();
        $this->path = rtrim($path ?? DB_MIGRATIONS_PATH, '/\\');
    }

    /**
     * @return array{applied: list<string>, batch: int}
     */
    public function migrate(): array
    {
        $this->ensureMigrationsTable();

        $applied = $this->appliedMigrations();
        $batch   = $this->nextBatch();
        $ran     = [];

        foreach ($this->migrationFiles() as $file) {
            $name = $this->migrationName($file);

            if (in_array($name, $applied, true)) {
                continue;
            }

            $migration = $this->load($file);

            try {
                ($migration['up'])($this->pdo);
            } catch (Throwable $exception) {
                throw new RuntimeException('Migration failed: ' . $name . ' — ' . $exception->getMessage(), 0, $exception);
            }

            $statement = $this->pdo->prepare('INSERT INTO migrations (migration, batch) VALUES (:migration, :batch)');
            $statement->execute(['migration' => $name, 'batch' => $batch]);

            $ran[] = $name;
        }

        return ['applied' => $ran, 'batch' => $batch];
    }

    /**
     * @return list<array{name: string, applied: bool, batch: int|null}>
     */
    public function status(): array
    {
        $this->ensureMigrationsTable();

        $rows = $this->pdo
            ->query('SELECT migration, batch FROM migrations')
            ->fetchAll();

        $applied = [];
        foreach ($rows as $row) {
            $applied[(string) $row['migration']] = (int) $row['batch'];
        }

        $status = [];

        foreach ($this->migrationFiles() as $file) {
            $name = $this->migrationName($file);

            $status[] = [
                'name'    => $name,
                'applied' => isset($applied[$name]),
                'batch'   => $applied[$name] ?? null,
            ];
        }

        return $status;
    }

    /**
     * Development helper: drop every table in the current schema.
     *
     * @return list<string> dropped tables
     */
    public function fresh(): array
    {
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            $tables = $this->pdo
                ->query('SHOW TABLES')
                ->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $this->pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string) $table) . '`');
            }
        } finally {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        return array_map('strval', $tables);
    }

    /**
     * @return list<string>
     */
    public function tables(): array
    {
        return array_map(
            'strval',
            $this->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    private function ensureMigrationsTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                migration VARCHAR(190) NOT NULL,
                batch INT UNSIGNED NOT NULL DEFAULT 1,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_migrations_name (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @return list<string>
     */
    private function appliedMigrations(): array
    {
        return array_map(
            'strval',
            $this->pdo->query('SELECT migration FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    private function nextBatch(): int
    {
        $max = $this->pdo->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn();

        return (int) $max + 1;
    }

    /**
     * @return list<string>
     */
    private function migrationFiles(): array
    {
        $files = glob($this->path . '/*.php');

        if ($files === false || $files === []) {
            return [];
        }

        sort($files, SORT_STRING);

        return array_values($files);
    }

    private function migrationName(string $file): string
    {
        return basename($file, '.php');
    }

    /**
     * @return array{up: callable, down: callable}
     */
    private function load(string $file): array
    {
        $migration = require $file;

        if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
            throw new RuntimeException('Invalid migration file: ' . basename($file));
        }

        if (!isset($migration['down']) || !is_callable($migration['down'])) {
            $migration['down'] = static function (PDO $pdo): void {
                // irreversible by design
            };
        }

        return $migration;
    }
}