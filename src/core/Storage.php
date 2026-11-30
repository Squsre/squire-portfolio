<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Filesystem helpers for anything stored under src/uploads.
 *
 * Every deletion is resolved against the uploads root first, so a database value
 * like "../../src/index.php" can never remove files outside uploads.
 */
final class Storage
{
    public static function absolutePath(string $relativePath): ?string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');

        if ($relativePath === '' || !str_starts_with($relativePath, 'uploads/') || str_contains($relativePath, '..')) {
            return null;
        }

        $root = realpath(UPLOADS_PATH);
        $path = realpath(UPLOADS_PATH . '/' . substr($relativePath, strlen('uploads/')));

        if ($root === false || $path === false) {
            return null;
        }

        $root = rtrim(str_replace('\\', '/', $root), '/');

        return str_starts_with(str_replace('\\', '/', $path), $root . '/') ? $path : null;
    }

    public static function delete(string $relativePath): bool
    {
        $absolute = self::absolutePath($relativePath);

        if ($absolute === null || !is_file($absolute)) {
            return false;
        }

        return @unlink($absolute);
    }

    public static function url(string $relativePath): string
    {
        return '/' . ltrim(str_replace('\\', '/', $relativePath), '/');
    }
}