<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Singleton PDO wrapper.
 *
 * Every query in the application goes through prepared statements: emulation is
 * disabled so MySQL prepares server-side and never concatenates user input.
 */
final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host   = Env::get('DB_HOST', 'db');
        $port   = Env::int('DB_PORT', 3306);
        $name   = Env::get('DB_NAME');
        if ($name === null || $name === '') {
            $name = Env::get('DB_DATABASE', 'weblog');
        }
        $user   = Env::get('DB_USER');
        if ($user === null || $user === '') {
            $user = Env::get('DB_USERNAME', 'weblog_user');
        }
        $secret = Env::get('DB_PASSWORD', '');

        if ($secret === null || $secret === '') {
            throw new RuntimeException('DB_PASSWORD is not configured.');
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);

        try {
            self::$connection = new PDO($dsn, $user, $secret, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
                PDO::ATTR_PERSISTENT         => false,
                PDO::ATTR_TIMEOUT            => 5,
            ]);
        } catch (PDOException $exception) {
            error_log('[db] connection failed: ' . $exception->getMessage());

            throw new RuntimeException('Database connection failed.', 0, $exception);
        }

        return self::$connection;
    }

    /**
     * Used by tests to force a fresh connection (e.g. after config changes).
     */
    public static function reset(): void
    {
        self::$connection = null;
    }

    public static function isConnected(): bool
    {
        try {
            return (int) self::connection()->query('SELECT 1')->fetchColumn() === 1;
        } catch (\Throwable) {
            return false;
        }
    }
}