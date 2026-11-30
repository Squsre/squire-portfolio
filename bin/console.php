<?php
declare(strict_types=1);

/**
 * Project CLI.
 *
 * Usage:
 *   php bin/console.php migrate            # apply pending migrations
 *   php bin/console.php migrate --seed     # apply migrations, then seed
 *   php bin/console.php seed               # run all seeders (idempotent)
 *   php bin/console.php fresh              # drop everything, migrate, seed
 *   php bin/console.php status             # tables, migration state, row counts
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$srcDir = is_file(dirname(__DIR__) . '/src/bootstrap.php')
    ? dirname(__DIR__) . '/src'
    : dirname(__DIR__) . '/html';

if (!is_file($srcDir . '/bootstrap.php')) {
    fwrite(STDERR, 'Unable to locate src/bootstrap.php' . PHP_EOL);
    exit(1);
}

require $srcDir . '/bootstrap.php';

use App\Core\Database;
use App\Core\Migrator;
use App\Core\Seeder;

$argv    = $_SERVER['argv'] ?? [];
$command = $argv[1] ?? 'help';
$flags   = array_slice($argv, 2);

$out = static function (string $line = ''): void {
    echo $line, PHP_EOL;
};

try {
    $pdo = Database::connection();
} catch (Throwable $exception) {
    fwrite(STDERR, 'Database unavailable: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

$migrator = new Migrator($pdo);
$seeder   = new Seeder($pdo);

switch ($command) {
    case 'migrate':
        $result = $migrator->migrate();

        if ($result['applied'] === []) {
            $out('Nothing to migrate — schema is up to date.');
        } else {
            foreach ($result['applied'] as $migration) {
                $out('  migrated  ' . $migration);
            }
            $out(sprintf('Applied %d migration(s) in batch %d.', count($result['applied']), $result['batch']));
        }

        if (in_array('--seed', $flags, true)) {
            $out('');
            foreach ($seeder->run() as $label) {
                $out('  seeded    ' . $label);
            }
        }
        break;

    case 'seed':
        foreach ($seeder->run() as $label) {
            $out('  seeded    ' . $label);
        }
        $out('Seeding finished.');
        break;

    case 'fresh':
        $dropped = $migrator->fresh();
        $out(sprintf('Dropped %d table(s): %s', count($dropped), implode(', ', $dropped) ?: '—'));

        $result = $migrator->migrate();
        foreach ($result['applied'] as $migration) {
            $out('  migrated  ' . $migration);
        }

        foreach ($seeder->run() as $label) {
            $out('  seeded    ' . $label);
        }
        break;

    case 'status':
        $out('Tables:');
        foreach ($migrator->tables() as $table) {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '', $table) . '`')->fetchColumn();
            $out(sprintf('  %-20s %d row(s)', $table, $count));
        }

        $out('');
        $out('Migrations:');
        foreach ($migrator->status() as $migration) {
            $out(sprintf(
                '  [%s] %s%s',
                $migration['applied'] ? 'x' : ' ',
                $migration['name'],
                $migration['batch'] !== null ? ' (batch ' . $migration['batch'] . ')' : ''
            ));
        }
        break;

    default:
        $out('Weblog console');
        $out('');
        $out('  php bin/console.php migrate [--seed]');
        $out('  php bin/console.php seed');
        $out('  php bin/console.php fresh');
        $out('  php bin/console.php status');
        exit($command === 'help' ? 0 : 1);
}