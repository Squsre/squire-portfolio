<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

/**
 * File based seeder runner.
 *
 * Each file in database/seeders returns:
 *   ['label' => string, 'run' => callable(PDO)]
 * Seeders must be idempotent so they can run on every deploy.
 */
final class Seeder
{
    private PDO $pdo;

    private string $path;

    public function __construct(?PDO $pdo = null, ?string $path = null)
    {
        $this->pdo  = $pdo ?? Database::connection();
        $this->path = rtrim($path ?? DB_SEEDERS_PATH, '/\\');
    }

    /**
     * @return list<string> labels of executed seeders
     */
    public function run(): array
    {
        $files = glob($this->path . '/*.php');

        if ($files === false || $files === []) {
            return [];
        }

        sort($files, SORT_STRING);
        $ran = [];

        foreach ($files as $file) {
            $seeder = require $file;

            if (!is_array($seeder) || !isset($seeder['run']) || !is_callable($seeder['run'])) {
                throw new RuntimeException('Invalid seeder file: ' . basename($file));
            }

            try {
                ($seeder['run'])($this->pdo);
            } catch (Throwable $exception) {
                throw new RuntimeException(
                    'Seeder failed: ' . basename($file) . ' — ' . $exception->getMessage(),
                    0,
                    $exception
                );
            }

            $ran[] = (string) ($seeder['label'] ?? basename($file, '.php'));
        }

        return $ran;
    }
}