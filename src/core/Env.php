<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal, dependency-free .env reader.
 *
 * Supports:
 *   KEY=value
 *   KEY="quoted value"
 *   # comments and blank lines
 *
 * Process environment variables win over the file, which keeps the container
 * behaviour predictable (docker compose injects the same values).
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    private static bool $loaded = false;

    private static ?string $sourceFile = null;

    /**
     * @param list<string> $paths
     */
    public static function load(array $paths): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        foreach ($paths as $path) {
            if (!@is_file($path) || !@is_readable($path)) {
                continue;
            }

            self::$sourceFile = $path;

            foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                $line = trim($line);

                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }

                [$key, $value] = explode('=', $line, 2);
                $key   = trim($key);
                $value = trim($value);

                if ($key === '') {
                    continue;
                }

                if (strlen($value) > 1) {
                    $first = $value[0];
                    $last  = substr($value, -1);
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }

                self::$values[$key] = $value;
            }

            return;
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);

        if ($value !== false && $value !== '') {
            return $value;
        }

        return self::$values[$key] ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key);

        return $value === null || !is_numeric($value) ? $default : (int) $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null) {
            return $default;
        }

        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::$values;
    }

    public static function source(): ?string
    {
        return self::$sourceFile;
    }
}